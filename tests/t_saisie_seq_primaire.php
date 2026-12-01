<?php
// Évaluations ouvertes à la saisie au PRIMAIRE (migration v72, 01/12/2026) :
// réglage Paramètres > Évaluations — évaluation active / trimestre actif /
// toute l'année. Pistes française et arabe, absences aux évaluations.
// Pages réelles dans un processus à part (tests/_page_saisie_seq.php), dans
// une transaction annulée ; l'enseignant reçoit une affectation temporaire.
require __DIR__ . '/_amorce.php';
require_once 'primaire/notes_apc.php';
require_once 'primaire/notes_apc_arabe.php';

function page_prim(array $a): array {
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/_page_saisie_seq.php') . ' ' . escapeshellarg(base64_encode(json_encode($a)));
    $out = (string) shell_exec($cmd . ' 2>&1');
    $p = strrpos($out, '@@RES@@');
    if ($p === false) { echo "    sortie inattendue :\n" . substr($out, -1500) . "\n"; return ['flash' => null, 'note' => null, 'html' => '', 'mode' => null]; }
    return json_decode(substr($out, $p + 7), true);
}
function refus(array $r): bool { return ($r['flash']['type'] ?? '') === 'erreur'; }

// ── École : évaluation active, compte enseignant, classe avec compétence FR et matière arabe à barème ──
$ctx = null;
foreach (assoc_all("SELECT code FROM etablissement WHERE actif=1 AND type_enseignement='primaire' ORDER BY id") as $e) {
    ecole($e['code']);
    $va  = (string) (get_annee_active()['val_annee'] ?? '');
    $act = get_sequence_active();
    if (!$va || empty($act['id_seq'])) continue;
    $ens = db_one("SELECT u.id_user, u.login_user, u.matricule_ens FROM user u JOIN enseignant e ON e.matricule_ens=u.matricule_ens WHERE e.id_fonction='ENSEIGNANT' LIMIT 1");
    $dir = db_one("SELECT u.id_user, u.login_user, u.matricule_ens FROM user u JOIN enseignant e ON e.matricule_ens=u.matricule_ens WHERE e.id_fonction='DIRECTEUR' LIMIT 1");
    if (!$ens || !$dir) continue;
    foreach (db_all("SELECT IDClasses FROM inscrire WHERE val_annee=? GROUP BY IDClasses HAVING COUNT(*) >= 1", [$va]) as $r) {
        $cl = (int) $r['IDClasses'];
        $comps = array_values(array_filter(competences_classe($cl, $va), fn($c) => (float) $c['total_points'] > 0));
        $mats  = array_values(array_filter(matieres_classe_arabe_avec_bareme($cl, $va), fn($m) => $m['bareme'] && (float) $m['bareme']['total_points'] > 0));
        $el = (int) db_val("SELECT e.id_eleve FROM eleve e JOIN inscrire i ON i.id_eleve=e.id_eleve WHERE i.IDClasses=? AND i.val_annee=? AND e.statut='actif' LIMIT 1", [$cl, $va]);
        if ($comps && $mats && $el) { $ctx = compact('va', 'act', 'ens', 'dir', 'cl', 'el') + ['code' => $e['code'], 'comp' => $comps[0], 'mat' => $mats[0]]; break 2; }
    }
}
if (!$ctx) passer('aucune école primaire avec évaluation active, enseignant, compétence et matière arabe à barème');
extract($ctx);
ok(prim_saisie_seq_dispo(), "$code : colonne saisie_seq_enseignant présente");
$A = (int) $act['id_seq'];
$B = (int) db_val("SELECT id_seq FROM sequence WHERE id_trim=? AND id_seq<>? ORDER BY id_seq LIMIT 1", [$act['id_trim'], $A]);
$C = (int) db_val("SELECT s.id_seq FROM sequence s JOIN trimestre t ON t.id_trim=s.id_trim WHERE t.id_annee=? AND s.id_trim<>? ORDER BY s.id_seq LIMIT 1", [$va, $act['id_trim']]);
$id_comp = (int) $comp['id_comp']; $id_mat = (int) $mat['id_mat'];
echo "  ($code, classe $cl, élève $el, compétence $id_comp, matière arabe $id_mat ; évaluation active $A, même trimestre $B, autre trimestre $C)\n";

// ── Fonction : liste selon le mode et le rôle ──
$nb_trim = (int) db_val("SELECT COUNT(*) FROM sequence WHERE id_trim=?", [$act['id_trim']]);
$nb_an   = (int) db_val("SELECT COUNT(*) FROM sequence s JOIN trimestre t ON t.id_trim=s.id_trim WHERE t.id_annee=?", [$va]);
$sess = fn(array $u, string $role) => ['id' => $u['id_user'], 'matricule_ens' => $u['matricule_ens'], 'nom' => '', 'prenom' => '',
                                         'role' => $role, 'login' => $u['login_user'], 'compte_systeme' => false];
$origine = db_val("SELECT saisie_seq_enseignant FROM etablissement LIMIT 1");
foreach ([['ENSEIGNANT', $ens, ['active' => 1, 'trimestre' => $nb_trim, 'toutes' => $nb_an]],
          ['DIRECTEUR', $dir, ['active' => $nb_trim, 'trimestre' => $nb_trim, 'toutes' => $nb_an]]] as [$role, $u, $attendus]) {
    $_SESSION['user'] = $sess($u, $role);
    foreach ($attendus as $m => $n) {
        db_exec("UPDATE etablissement SET saisie_seq_enseignant=?", [$m]);
        unset($GLOBALS['_db_cache_globales']);
        egal($n, count(prim_sequences_saisie($va)), "$role, mode $m : $n évaluation(s) ouverte(s)");
    }
}
db_exec("UPDATE etablissement SET saisie_seq_enseignant=?", [$origine]);
unset($GLOBALS['_db_cache_globales']);

// ── Pages réelles ──
$affect = [["INSERT IGNORE INTO enseignat_classe (matricule_ens, IDClasses, val_annee) VALUES (?,?,?)", [$ens['matricule_ens'], $cl, $va]],
           ["INSERT IGNORE INTO enseignat_classe_arabe (matricule_ens, IDClasses, val_annee) VALUES (?,?,?)", [$ens['matricule_ens'], $cl, $va]]];
$fr = 'primaire/pages/notes/index.php';
$ar = 'primaire/pages/notes_arabe/index.php';
$crit_fr = []; foreach (['orale', 'ecrite', 'pratique', 'savoir_etre'] as $k) $crit_fr[$k] = (float) $comp[$k] > 0 ? '1' : '';
$crit_ar = []; foreach (['orale', 'ecrite', 'pratique'] as $k) $crit_ar[$k] = (float) $mat['bareme'][$k] > 0 ? '1' : '';
$chk_fr = fn(int $s) => ["SELECT note_total_points FROM composer_sequence WHERE id_eleve=? AND id_comp=? AND IDClasses=? AND id_seq=? AND val_annee=?", [$el, $id_comp, $cl, $s, $va]];
$chk_ar = fn(int $s) => ["SELECT note_total_points FROM composer_sequence_arabe WHERE id_eleve=? AND id_mat=? AND classe=? AND id_seq=?", [$el, $id_mat, $cl, $s]];
$vide_fr = fn(int $s) => ["DELETE FROM composer_sequence WHERE id_eleve=? AND id_comp=? AND IDClasses=? AND id_seq=? AND val_annee=?", [$el, $id_comp, $cl, $s, $va]];
$vide_ar = fn(int $s) => ["DELETE FROM composer_sequence_arabe WHERE id_eleve=? AND id_mat=? AND classe=? AND id_seq=?", [$el, $id_mat, $cl, $s]];

$run = function (string $role, string $mode, string $page, array $get, array $post = [], ?array $check = null, array $setup = [])
       use ($code, $sess, $ens, $dir, $affect) {
    $u = $role === 'ENSEIGNANT' ? $ens : $dir;
    return page_prim(['code' => $code, 'role' => $role, 'session' => $sess($u, $role), 'mode' => $mode, 'page' => $page,
                      'get' => $get, 'post' => $post, 'check' => $check, 'setup' => array_merge($affect, $setup)]);
};
// Piste française : saisie par classe / par élève
$classe_fr = fn(int $s) => ['action' => 'save_classe', 'id_cl' => $cl, 'id_seq' => $s, 'id_comp' => $id_comp, 'notes' => [$el => $crit_fr]];
$eleve_fr  = fn(int $s) => ['action' => 'save_eleve', 'id_cl' => $cl, 'id_seq' => $s, 'id_eleve' => $el, 'notes' => [$id_comp => $crit_fr]];
$classe_ar = fn(int $s) => ['action' => 'save_classe', 'id_cl' => $cl, 'id_seq' => $s, 'id_mat' => $id_mat, 'notes' => [$el => $crit_ar]];
$eleve_ar  = fn(int $s) => ['action' => 'save_eleve', 'id_cl' => $cl, 'id_seq' => $s, 'id_eleve' => $el, 'notes' => [$id_mat => $crit_ar]];

foreach ([['française', $fr, $classe_fr, $eleve_fr, $chk_fr, $vide_fr, 'comp_c', $id_comp],
          ['arabe', $ar, $classe_ar, $eleve_ar, $chk_ar, $vide_ar, 'mat_c', $id_mat]] as [$piste, $page, $pc, $pe, $chk, $vide, $cle_mat, $val_mat]) {
    echo "  ── piste $piste\n";
    $ok_note = fn(array $r) => !refus($r) && $r['note'] !== null;
    $ko_note = fn(array $r) => refus($r) && $r['note'] === null;
    // Enseignant, « évaluation active »
    ok($ok_note($run('ENSEIGNANT', 'active', $page, ['onglet' => 'classe'], $pc($A), $chk($A), [$vide($A)])), 'enseignant, bloqué : évaluation active acceptée');
    if ($B) ok($ko_note($run('ENSEIGNANT', 'active', $page, ['onglet' => 'classe'], $pc($B), $chk($B), [$vide($B)])), 'enseignant, bloqué : autre évaluation du trimestre refusée');
    $r = $run('ENSEIGNANT', 'active', $page, ['onglet' => 'classe', 'classe_c' => $cl, $cle_mat => $val_mat, 'seq_c' => $B ?: $C]);
    $nb_opt = preg_match('/<select name="seq_c".*?<\/select>/s', $r['html'], $sel) ? substr_count($sel[0], '<option') : 0;
    ok($nb_opt <= 1 && (bool) preg_match('/name="id_seq"\s+value="' . $A . '"/', $r['html']),
       "enseignant, bloqué : aucun autre choix ($nb_opt option), formulaire sur l'évaluation active même si une autre est demandée");
    // Enseignant, « trimestre actif »
    if ($B) {
        ok($ok_note($run('ENSEIGNANT', 'trimestre', $page, ['onglet' => 'classe'], $pc($B), $chk($B), [$vide($B)])), 'enseignant, trimestre : autre évaluation du trimestre acceptée');
        $r = $run('ENSEIGNANT', 'trimestre', $page, ['onglet' => 'classe', 'classe_c' => $cl, $cle_mat => $val_mat, 'seq_c' => $B]);
        ok(str_contains($r['html'], 'name="seq_c"') && (bool) preg_match('/name="id_seq"\s+value="' . $B . '"/', $r['html']), 'enseignant, trimestre : liste affichée, évaluation choisie retenue');
    }
    if ($C) {
        ok($ko_note($run('ENSEIGNANT', 'trimestre', $page, ['onglet' => 'classe'], $pc($C), $chk($C), [$vide($C)])), 'enseignant, trimestre : évaluation d\'un autre trimestre refusée');
        // Enseignant, « toutes »
        ok($ok_note($run('ENSEIGNANT', 'toutes', $page, ['onglet' => 'classe'], $pc($C), $chk($C), [$vide($C)])), 'enseignant, toutes : autre trimestre accepté (par classe)');
        ok($ok_note($run('ENSEIGNANT', 'toutes', $page, ['onglet' => 'eleve'], $pe($C), $chk($C), [$vide($C)])), 'enseignant, toutes : autre trimestre accepté (par élève)');
        ok($ko_note($run('ENSEIGNANT', 'active', $page, ['onglet' => 'eleve'], $pe($C), $chk($C), [$vide($C)])), 'enseignant, bloqué : autre trimestre refusé (par élève)');
        $r = $run('ENSEIGNANT', 'toutes', $page, ['onglet' => 'eleve', 'classe_e' => $cl, 'eleve_e' => $el, 'seq_e' => $C]);
        ok(str_contains($r['html'], 'name="seq_e"') && (bool) preg_match('/name="id_seq"\s+value="' . $C . '"/', $r['html']), 'enseignant, toutes : onglet élève, liste et évaluation choisie');
        // Copie vers une évaluation fermée
        $cle_copie = $piste === 'arabe' ? 'id_mat' : 'id_comp';
        $r = $run('ENSEIGNANT', 'trimestre', $page, ['onglet' => 'copie'], ['action' => 'exec_copie', 'id_cl' => $cl, 'id_seq_src' => $A, 'id_seq_dst' => $C, $cle_copie => $val_mat, 'ajust' => '0']);
        ok(refus($r), 'enseignant, trimestre : copie vers un autre trimestre refusée');
        // Direction : au moins le trimestre actif, toute l'année si « toutes »
        if ($B) ok($ok_note($run('DIRECTEUR', 'active', $page, ['onglet' => 'classe'], $pc($B), $chk($B), [$vide($B)])), 'directeur, bloqué : garde le trimestre actif');
        ok($ko_note($run('DIRECTEUR', 'trimestre', $page, ['onglet' => 'classe'], $pc($C), $chk($C), [$vide($C)])), 'directeur, trimestre : autre trimestre refusé (règle du 17/08)');
        ok($ok_note($run('DIRECTEUR', 'toutes', $page, ['onglet' => 'classe'], $pc($C), $chk($C), [$vide($C)])), 'directeur, toutes : autre trimestre accepté');
    }
}

// ── Absences aux évaluations ──
echo "  ── absences aux évaluations\n";
if ($C) {
    $abs = [['française', 'primaire/pages/notes/absence_justifiee.php', 'id_comp', $id_comp, 'absence_justifiee', 'id_comp', $vide_fr],
            ['arabe', 'primaire/pages/notes_arabe/absence_justifiee.php', 'id_mat', $id_mat, 'absence_justifiee_arabe', 'id_mat', $vide_ar]];
    foreach ($abs as [$piste, $page, $champ, $val, $table, $col, $vide]) {
        $post = ['id_classe' => $cl, $champ => $val, 'id_seq' => $C, 'justifie' => [$el => '1'], 'raison' => [$el => 'test']];
        $chk  = ["SELECT justifie FROM $table WHERE id_eleve=? AND $col=? AND id_seq=?", [$el, $val, $C]];
        $nettoie = [$vide($C), ["DELETE FROM $table WHERE id_eleve=? AND $col=? AND id_seq=?", [$el, $val, $C]]];
        $r = $run('ENSEIGNANT', 'toutes', $page, [], $post, $chk, $nettoie);
        egal(1, (int) $r['note'], "$piste, enseignant, toutes : absence justifiée sur un autre trimestre enregistrée");
        $r = $run('ENSEIGNANT', 'active', $page, [], $post, $chk, $nettoie);
        ok($r['note'] === null, "$piste, enseignant, bloqué : absence sur un autre trimestre ignorée");
        $r = $run('ENSEIGNANT', 'toutes', $page, ['classe' => $cl, $piste === 'arabe' ? 'mat' : 'comp' => $val, 'seq' => $C], []);
        ok(str_contains($r['html'], 'name="seq"') && !str_contains($r['html'], 'Fatal error'), "$piste, enseignant, toutes : liste des évaluations affichée");
    }
}

// ── Paramètres : le directeur change le réglage, l'enseignant ne peut pas ──
echo "  ── Paramètres\n";
$p = 'primaire/pages/parametres/index.php';
foreach (['toutes', 'active', 'trimestre'] as $m) {
    $r = $run('DIRECTEUR', $m === 'trimestre' ? 'active' : 'trimestre', $p, ['onglet' => 'evaluations'], ['action' => 'saisie_seq_enseignant', 'saisie_seq_enseignant' => $m]);
    egal($m, $r['mode'], "directeur : réglage passé à « $m »");
}
$r = $run('ENSEIGNANT', 'trimestre', $p, [], ['action' => 'saisie_seq_enseignant', 'saisie_seq_enseignant' => 'toutes']);
egal('trimestre', $r['mode'], 'enseignant : modification refusée');
$r = $run('DIRECTEUR', 'active', $p, ['onglet' => 'evaluations'], []);
ok(str_contains($r['html'], 'Saisie des notes par les enseignants') && (bool) preg_match('/value="active"\s+checked/', $r['html']) && !str_contains($r['html'], 'Fatal error'),
   'carte affichée, réglage courant coché, sans erreur');
egal($origine, db_val("SELECT saisie_seq_enseignant FROM etablissement LIMIT 1"), "réglage d'origine (« $origine ») rétabli après les tests");
