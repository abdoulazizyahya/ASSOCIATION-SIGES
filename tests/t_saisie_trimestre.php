<?php
// Saisie des notes par trimestre (09/12/2026) : onglet « Saisie par
// trimestre » (toutes les évaluations du trimestre côte à côte) et
// enregistrement automatique d'une case (AJAX save_cellule). Technique (LTM)
// et modèle « Matières » du général (LYBILAM). Pages réelles exécutées dans
// un processus à part (tests/_page_saisie_seq.php), transaction annulée.
require __DIR__ . '/_amorce.php';

function page_trim(array $a): array {
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/_page_saisie_seq.php') . ' ' . escapeshellarg(base64_encode(json_encode($a)));
    $out = (string) shell_exec($cmd . ' 2>&1');
    $p = strrpos($out, '@@RES@@');
    if ($p === false) { echo "    sortie inattendue :\n" . substr($out, -1500) . "\n"; return ['flash' => null, 'note' => null, 'html' => '', 'json' => null]; }
    $r = json_decode(substr($out, $p + 7), true);
    $r['json'] = preg_match('/\{"ok":.*?\}/', substr($out, 0, $p), $m) ? json_decode($m[0], true) : null;
    return $r;
}

$ecoles = [
    ['LTM',     'secondaire/technique/pages/notes/index.php'],
    ['LYBILAM', 'secondaire/general/pages/notes_matieres/index.php'],
];
$testees = 0;
foreach ($ecoles as [$code, $page]) {
    echo " ── $code ($page)\n";
    if (!ecole($code)) { echo "  – $code absente\n"; continue; }
    $an = get_annee_active(); $ida = (int) $an['id']; $va = (string) $an['libelle'];
    $act = db_one("SELECT s.* FROM sequence s WHERE s.active=1 LIMIT 1");
    if (!$act) { echo "  – aucune séquence active\n"; continue; }
    $meme  = db_one("SELECT id FROM sequence WHERE id_trim=? AND id<>? LIMIT 1", [$act['id_trim'], $act['id']]);
    $autre = db_one("SELECT s.id FROM sequence s JOIN trimestre t ON t.id=s.id_trim WHERE t.id_annee=? AND s.id_trim<>? ORDER BY t.ordre, s.ordre LIMIT 1", [$ida, $act['id_trim']]);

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
    $seq = (int) $act['id'];
    $hors = (int) db_val("SELECT e.id FROM eleve e WHERE e.id NOT IN (SELECT id_eleve FROM inscription WHERE id_classe=? AND id_annee=?) LIMIT 1", [$cl, $ida]);

    $ens = fn(string $mode, array $post, array $get = [], ?array $note = null, array $setup = []) => page_trim([
        'code' => $code, 'role' => 'ENSEIGNANT', 'mat' => $mat, 'mode' => $mode, 'page' => $page,
        'get' => $get, 'post' => $post, 'note' => $note, 'setup' => $setup]);
    $cell = fn(int $s, string $v, int $e = 0) => ['action' => 'save_cellule', 'id_seq' => $s, 'id_mat' => $im, 'id_cl' => $cl, 'id_eleve' => $e ?: $el, 'valeur' => $v];

    // ── Enregistrement automatique d'une case ──
    $r = $ens('active', $cell($seq, '12,75'), [], [$el, $im, $seq]);
    ok(($r['json']['ok'] ?? false) === true && (float) $r['note'] === 12.75, 'case : note enregistrée (virgule acceptée)');
    $r = $ens('active', $cell($seq, '25'), [], [$el, $im, $seq]);
    ok(($r['json']['ok'] ?? false) && (float) $r['note'] === 20.0, 'case : note bornée à 20');
    $r = $ens('active', $cell($seq, 'abc'), [], [$el, $im, $seq]);
    ok(($r['json']['ok'] ?? true) === false && $r['note'] === null, 'case : valeur non numérique refusée');
    $r = $ens('active', $cell($seq, ''), [], [$el, $im, $seq],
              [["INSERT INTO note (id_eleve,id_matiere,id_seq,valeur) VALUES (?,?,?,?)", [$el, $im, $seq, 11]]]);
    ok(($r['json']['ok'] ?? false) && $r['note'] === null, 'case vidée : note effacée');
    if ($autre) {
        $r = $ens('trimestre', $cell((int) $autre['id'], '10'), [], [$el, $im, (int) $autre['id']]);
        ok(($r['json']['ok'] ?? true) === false && $r['note'] === null, 'case : évaluation fermée à l\'enseignant refusée');
        $r = page_trim(['code' => $code, 'role' => 'ADMIN', 'mode' => 'active', 'page' => $page, 'get' => [],
                        'post' => $cell((int) $autre['id'], '10'), 'note' => [$el, $im, (int) $autre['id']]]);
        ok(($r['json']['ok'] ?? false) && (float) $r['note'] === 10.0, 'case (admin) : toute évaluation de l\'année');
    }
    if ($hors) {
        $r = $ens('active', $cell($seq, '10', $hors), [], [$hors, $im, $seq]);
        ok(($r['json']['ok'] ?? true) === false && $r['note'] === null, 'case : élève d\'une autre classe refusé');
    }
    $im2 = (int) db_val("SELECT id_mat FROM discipline WHERE IDClasses=? AND id_mat NOT IN (SELECT id_mat FROM dispenser WHERE IDClasses=? AND matricule_ens=? AND val_annee=?) LIMIT 1", [$cl, $cl, $mat, $va]);
    if ($im2) {
        $r = $ens('toutes', ['action' => 'save_cellule', 'id_seq' => $seq, 'id_mat' => $im2, 'id_cl' => $cl, 'id_eleve' => $el, 'valeur' => '9'], [], [$el, $im2, $seq]);
        ok(($r['json']['ok'] ?? true) === false && $r['note'] === null, 'case : matière d\'un autre enseignant refusée');
    }

    // ── Onglet « Saisie par trimestre » ──
    // trim_t dans l'adresse : ignoré, toujours le trimestre actif
    $r = $ens('toutes', [], ['onglet' => 'trimestre', 'classe_t' => $cl, 'mat_t' => $im, 'trim_t' => $autre['id'] ?? 0]);
    ok(!str_contains($r['html'], 'name="trim_t"'), 'trimestre : aucun choix de trimestre proposé');
    if ($autre) ok(!str_contains($r['html'], 'data-seq="' . $autre['id'] . '"'), "trimestre : évaluations d'un autre trimestre jamais affichées (même en mode « toutes »)");
    $nb_col = preg_match_all('/name="notes\[(\d+)\]\[' . $el . '\]"/', $r['html'], $m);
    $nb_trim = (int) db_val("SELECT COUNT(*) FROM sequence WHERE id_trim=?", [$act['id_trim']]);
    ok(str_contains($r['html'], 'id="tbl-notes-trim"') && !preg_match('/(Fatal error|Warning:|Deprecated:|Notice:)/', $r['html']), 'trimestre : tableau affiché, sans erreur PHP');
    egal($nb_trim, $nb_col, "trimestre (mode trimestre) : $nb_trim colonne(s) saisissable(s) par élève");
    if ($meme) {
        $r = $ens('active', [], ['onglet' => 'trimestre', 'classe_t' => $cl, 'mat_t' => $im]);
        ok(str_contains($r['html'], 'name="notes[' . $seq . '][' . $el . ']"') && !str_contains($r['html'], 'name="notes[' . $meme['id'] . '][' . $el . ']"')
           && str_contains($r['html'], 'data-seq="' . $meme['id'] . '" data-eleve="' . $el . '"'),
           'trimestre (mode séquence active) : l\'autre évaluation est affichée en lecture seule');

        $chk = ["SELECT GROUP_CONCAT(FORMAT(valeur,2) ORDER BY id_seq) FROM note WHERE id_eleve=? AND id_matiere=? AND id_seq IN (?,?)", [$el, $im, $seq, (int) $meme['id']]];
        $r = page_trim(['code' => $code, 'role' => 'ENSEIGNANT', 'mat' => $mat, 'mode' => 'trimestre', 'page' => $page, 'get' => [],
                        'post' => ['action' => 'save_trimestre', 'id_cl' => $cl, 'id_mat' => $im, 'id_trim' => $act['id_trim'],
                                   'notes' => [$seq => [$el => '14'], (int) $meme['id'] => [$el => '8,5']]], 'check' => $chk]);
        $att = $seq < (int) $meme['id'] ? '14.00,8.50' : '8.50,14.00';
        ok(($r['flash']['type'] ?? '') === 'succes' && (string) $r['note'] === $att, 'trimestre : les 2 évaluations enregistrées en une fois (' . $r['note'] . ')');
        $r = page_trim(['code' => $code, 'role' => 'ENSEIGNANT', 'mat' => $mat, 'mode' => 'active', 'page' => $page, 'get' => [],
                        'post' => ['action' => 'save_trimestre', 'id_cl' => $cl, 'id_mat' => $im, 'id_trim' => $act['id_trim'],
                                   'notes' => [$seq => [$el => '14'], (int) $meme['id'] => [$el => '8,5']]], 'check' => $chk]);
        ok((string) $r['note'] === '14.00', 'trimestre (mode séquence active) : évaluation fermée ignorée, l\'autre enregistrée');
    }
    if ($autre) {
        $r = page_trim(['code' => $code, 'role' => 'ADMIN', 'mode' => 'active', 'page' => $page, 'get' => [],
                        'post' => ['action' => 'save_trimestre', 'id_cl' => $cl, 'id_mat' => $im,
                                   'notes' => [(int) $autre['id'] => [$el => '7']]], 'note' => [$el, $im, (int) $autre['id']]]);
        ok($r['note'] === null, "trimestre (admin) : évaluation d'un autre trimestre ignorée à l'enregistrement");
    }
}
ok($testees > 0, 'au moins une école testée');

