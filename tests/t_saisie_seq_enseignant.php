<?php
// Séquences ouvertes à la saisie des enseignants (secondaire v40, 01/12/2026) :
// réglage Paramètres > Évaluations — séquence active seule / trimestre actif /
// toutes les séquences de l'année. Technique (LTM) et modèle « Matières » du
// général (LYBILAM). Les pages réelles tournent dans un processus à part
// (tests/_page_saisie_seq.php), dans une transaction annulée.
require __DIR__ . '/_amorce.php';

function page_seq(array $a): array {
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/_page_saisie_seq.php') . ' ' . escapeshellarg(base64_encode(json_encode($a)));
    $out = (string) shell_exec($cmd . ' 2>&1');
    $p = strrpos($out, '@@RES@@');
    if ($p === false) { echo "    sortie inattendue :\n" . substr($out, -1500) . "\n"; return ['flash' => null, 'note' => null, 'html' => '', 'mode' => null]; }
    return json_decode(substr($out, $p + 7), true);
}
function erreur(array $r): bool { return ($r['flash']['type'] ?? '') === 'erreur'; }

$ecoles = [
    ['LTM',     'secondaire/technique/pages/notes/index.php'],
    ['LYBILAM', 'secondaire/general/pages/notes_matieres/index.php'],
];
$testees = 0;
foreach ($ecoles as [$code, $page]) {
    echo " ── $code ($page)\n";
    if (!ecole($code)) { echo "  – $code absente\n"; continue; }
    ok(sec_saisie_seq_dispo(), "$code : colonne saisie_seq_enseignant présente");
    $an = get_annee_active(); $ida = (int) $an['id']; $va = (string) $an['libelle'];
    $act = db_one("SELECT s.*, t.libelle AS trim_lib FROM sequence s JOIN trimestre t ON t.id=s.id_trim WHERE s.active=1 LIMIT 1");
    if (!$act) { echo "  – aucune séquence active\n"; continue; }
    $meme = db_one("SELECT id FROM sequence WHERE id_trim=? AND id<>? LIMIT 1", [$act['id_trim'], $act['id']]);
    $autre = db_one("SELECT s.id FROM sequence s JOIN trimestre t ON t.id=s.id_trim WHERE t.id_annee=? AND s.id_trim<>? ORDER BY t.ordre, s.ordre LIMIT 1", [$ida, $act['id_trim']]);
    $nb_trim = (int) db_val("SELECT COUNT(*) FROM sequence WHERE id_trim=?", [$act['id_trim']]);
    $nb_an   = (int) db_val("SELECT COUNT(*) FROM sequence s JOIN trimestre t ON t.id=s.id_trim WHERE t.id_annee=?", [$ida]);

    // ── Fonction : liste des séquences ouvertes selon le mode ──
    test_transaction(function () use ($ida, $act, $nb_trim, $nb_an) {
        foreach (['active' => 1, 'trimestre' => $nb_trim, 'toutes' => $nb_an] as $m => $n) {
            db_exec("UPDATE etablissement SET saisie_seq_enseignant=?", [$m]);
            unset($GLOBALS['_db_cache_globales']);
            egal($m, sec_mode_saisie_seq_ens(), "mode lu : $m");
            egal($n, count(sec_sequences_saisie_ens($ida, $act)), "mode $m : $n séquence(s) ouverte(s)");
        }
    });

    // ── Enseignant + classe + matière + élève ──
    $cands = db_all("SELECT d.matricule_ens, d.IDClasses, d.id_mat FROM dispenser d
                     JOIN utilisateur u ON u.matricule_ens=d.matricule_ens AND u.role='ENSEIGNANT'
                     JOIN discipline di ON di.IDClasses=d.IDClasses AND di.id_mat=d.id_mat
                     WHERE d.val_annee=?", [$va]);
    $d = null; $el = null;
    foreach ($cands as $c) {
        if (!est_technique() && !sec_modele_matieres((int) $c['IDClasses'])) continue;
        $el = db_val("SELECT e.id FROM eleve e JOIN inscription i ON i.id_eleve=e.id AND i.id_annee=? AND i.id_classe=? WHERE e.statut='actif' LIMIT 1", [$ida, $c['IDClasses']]);
        if ($el) { $d = $c; break; }
    }
    if (!$d) { echo "  – aucun enseignant affecté dans une classe concernée\n"; continue; }
    $testees++;
    [$mat, $cl, $im, $el] = [(string) $d['matricule_ens'], (int) $d['IDClasses'], (int) $d['id_mat'], (int) $el];
    echo "    enseignant $mat, classe $cl, matière $im, élève $el ; séquence active {$act['id']}, même trimestre " . ($meme['id'] ?? '—') . ", autre trimestre " . ($autre['id'] ?? '—') . "\n";

    $ens = fn(string $mode, array $post, array $get = [], int $seq = 0) => page_seq([
        'code' => $code, 'role' => 'ENSEIGNANT', 'mat' => $mat, 'mode' => $mode, 'page' => $page,
        'get' => $get, 'post' => $post, 'note' => $seq ? [$el, $im, $seq] : null]);
    $classe = fn(int $seq) => ['action' => 'save_classe', 'id_seq' => $seq, 'id_mat' => $im, 'id_cl' => $cl, 'notes' => [$el => '13,5']];
    $eleve  = fn(int $seq) => ['action' => 'save_eleve', 'id_seq' => $seq, 'id_cl' => $cl, 'id_eleve' => $el, 'notes' => [$im => '14']];

    // Mode « séquence active » (bloqué)
    $r = $ens('active', $classe((int) $act['id']), [], (int) $act['id']);
    ok(!erreur($r) && (float) $r['note'] === 13.5, 'bloqué : saisie par classe sur la séquence active acceptée');
    if ($autre) {
        $r = $ens('active', $classe((int) $autre['id']), [], (int) $autre['id']);
        ok(erreur($r) && $r['note'] === null, 'bloqué : séquence d\'un autre trimestre refusée (' . ($r['flash']['msg'] ?? '') . ')');
        $r = $ens('active', $eleve((int) $autre['id']), ['onglet' => 'eleve'], (int) $autre['id']);
        ok(erreur($r) && $r['note'] === null, 'bloqué : saisie par élève sur un autre trimestre refusée');
        $r = $ens('active', ['action' => 'exec_copie', 'id_cl' => $cl, 'id_seq_src' => $act['id'], 'id_seq_dst' => $autre['id'], 'id_mat' => $im, 'ajust' => '0'], ['onglet' => 'copie']);
        ok(erreur($r), 'bloqué : copie vers une séquence fermée refusée');
    }
    if ($meme) {
        $r = $ens('active', $classe((int) $meme['id']), [], (int) $meme['id']);
        ok(erreur($r) && $r['note'] === null, 'bloqué : autre séquence du même trimestre refusée');
    }
    $r = $ens('active', [], ['onglet' => 'classe', 'classe_c' => $cl, 'mat_c' => $im]);
    ok(!str_contains($r['html'], 'name="seq_c" class="form-select'), 'bloqué : pas de liste de séquences pour l\'enseignant');
    ok(str_contains($r['html'], 'name="id_seq" value="' . $act['id'] . '"'), 'bloqué : formulaire sur la séquence active');
    $r = $ens('active', [], ['onglet' => 'classe', 'classe_c' => $cl, 'mat_c' => $im, 'seq_c' => $autre['id'] ?? 0]);
    ok(str_contains($r['html'], 'name="id_seq" value="' . $act['id'] . '"'), 'bloqué : seq_c forcé dans l\'adresse ignoré');

    // Mode « trimestre actif »
    if ($meme) {
        $r = $ens('trimestre', $classe((int) $meme['id']), [], (int) $meme['id']);
        ok(!erreur($r) && (float) $r['note'] === 13.5, 'trimestre : autre séquence du trimestre actif acceptée');
        $r = $ens('trimestre', [], ['onglet' => 'classe', 'classe_c' => $cl, 'mat_c' => $im, 'seq_c' => $meme['id']]);
        ok(str_contains($r['html'], 'name="seq_c" class="form-select') && str_contains($r['html'], 'name="id_seq" value="' . $meme['id'] . '"'),
           'trimestre : liste des séquences affichée, séquence choisie retenue');
    }
    if ($autre) {
        $r = $ens('trimestre', $classe((int) $autre['id']), [], (int) $autre['id']);
        ok(erreur($r) && $r['note'] === null, 'trimestre : séquence d\'un autre trimestre refusée');
    }

    // Mode « toutes les séquences »
    if ($autre) {
        $r = $ens('toutes', $classe((int) $autre['id']), [], (int) $autre['id']);
        ok(!erreur($r) && (float) $r['note'] === 13.5, 'toutes : séquence d\'un autre trimestre acceptée (par classe)');
        $r = $ens('toutes', $eleve((int) $autre['id']), ['onglet' => 'eleve'], (int) $autre['id']);
        ok(!erreur($r) && (float) $r['note'] === 14.0, 'toutes : séquence d\'un autre trimestre acceptée (par élève)');
        $r = $ens('toutes', [], ['onglet' => 'eleve', 'classe_e' => $cl, 'eleve_e' => $el, 'seq_e' => $autre['id']]);
        $ok_liste = str_contains($r['html'], 'name="seq_e" class="form-select');
        $ok_seq   = (bool) preg_match('/name="id_seq"\s+value="' . $autre['id'] . '"/', $r['html']);
        ok($ok_liste && $ok_seq, 'toutes : onglet élève, liste affichée et séquence choisie retenue');
    }
    // Matière non affectée : toujours refusée, quel que soit le mode
    $im2 = (int) db_val("SELECT id_mat FROM discipline WHERE IDClasses=? AND id_mat NOT IN (SELECT id_mat FROM dispenser WHERE IDClasses=? AND matricule_ens=? AND val_annee=?) LIMIT 1", [$cl, $cl, $mat, $va]);
    if ($im2) {
        $r = page_seq(['code' => $code, 'role' => 'ENSEIGNANT', 'mat' => $mat, 'mode' => 'toutes', 'page' => $page, 'get' => [],
                       'post' => ['action' => 'save_classe', 'id_seq' => $act['id'], 'id_mat' => $im2, 'id_cl' => $cl, 'notes' => [$el => '9']],
                       'note' => [$el, $im2, (int) $act['id']]]);
        ok(erreur($r) && $r['note'] === null, 'toutes : matière d\'un autre enseignant toujours refusée');
    }

    // Administration : toujours libre, même en mode bloqué
    if ($autre) {
        $r = page_seq(['code' => $code, 'role' => 'ADMIN', 'mode' => 'active', 'page' => $page, 'get' => [],
                       'post' => $classe((int) $autre['id']), 'note' => [$el, $im, (int) $autre['id']]]);
        ok(!erreur($r) && (float) $r['note'] === 13.5, 'admin : saisie sur n\'importe quelle séquence, même en mode bloqué');
    }

    // Paramètres : l'admin change le réglage, l'enseignant ne peut pas
    $p = 'secondaire/commun/pages/parametres/index.php';
    foreach (['toutes', 'trimestre', 'active'] as $m) {
        $r = page_seq(['code' => $code, 'role' => 'ADMIN', 'mode' => $m === 'active' ? 'toutes' : 'active', 'page' => $p, 'get' => ['onglet' => 'evaluations'],
                       'post' => ['action' => 'saisie_seq_enseignant', 'saisie_seq_enseignant' => $m]]);
        egal($m, $r['mode'], "Paramètres (ADMIN) : réglage passé à « $m »");
    }
    $r = page_seq(['code' => $code, 'role' => 'PROVISEUR', 'mode' => 'active', 'page' => $p, 'get' => [],
                   'post' => ['action' => 'saisie_seq_enseignant', 'saisie_seq_enseignant' => 'toutes']]);
    if ($r['mode'] !== null) egal('toutes', $r['mode'], 'Paramètres (PROVISEUR) : réglage modifiable');
    $r = page_seq(['code' => $code, 'role' => 'ENSEIGNANT', 'mat' => $mat, 'mode' => 'active', 'page' => $p, 'get' => [],
                   'post' => ['action' => 'saisie_seq_enseignant', 'saisie_seq_enseignant' => 'toutes']]);
    egal('active', $r['mode'], 'Paramètres (ENSEIGNANT) : modification refusée');
    $r = page_seq(['code' => $code, 'role' => 'ADMIN', 'mode' => 'trimestre', 'page' => $p, 'get' => ['onglet' => 'evaluations'], 'post' => []]);
    ok(str_contains($r['html'], 'Saisie des notes par les enseignants') && preg_match('/value="trimestre"\s+checked/', $r['html']),
       'Paramètres : carte affichée, mode courant coché');
    ok(!str_contains($r['html'], 'Fatal error') && !str_contains($r['html'], 'Warning:'), 'Paramètres : aucune erreur PHP à l\'affichage');
}
if (!$testees) passer('aucune école avec enseignant affecté');
