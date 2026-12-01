<?php
// tests/_page_saisie_seq.php — exécute UNE page réelle (saisie des notes,
// absences aux évaluations ou Paramètres) dans un processus à part, pour
// tests/t_saisie_seq_enseignant.php (secondaire) et t_saisie_seq_primaire.php.
// Argument : JSON en base64 (escapeshellarg() retire les « " » sous Windows) :
//   code, role, page, get, post, mode,
//   mat     (secondaire : matricule d'un compte `utilisateur` de ce rôle),
//   session (primaire : $_SESSION['user'] fourni tel quel),
//   setup   ([[sql, params], …] exécutés dans la transaction),
//   note    (secondaire : [id_eleve, id_mat, id_seq] → valeur de `note`),
//   check   ([sql, params] → valeur lue avant l'annulation).
// Tout se passe dans une transaction ANNULÉE ; `etablissement` (MyISAM au
// primaire, hors transaction) retrouve son réglage d'origine à la fin.
// La sortie se termine par « @@RES@@{json} ».
require __DIR__ . '/_amorce.php';
$__a = json_decode(base64_decode($argv[1]), true);
ecole($__a['code'], $__a['role']);
if (!empty($__a['mat'])) {
    $__u = db_one("SELECT * FROM utilisateur WHERE role=? AND matricule_ens=? LIMIT 1", [$__a['role'], $__a['mat']]);
    $_SESSION['user_id'] = $__u['id'];
    $_SESSION['user'] = ['id' => $__u['id'], 'nom' => $__u['nom'], 'prenom' => $__u['prenom'], 'role' => $__a['role'],
                         'login' => $__u['login'], 'matricule_ens' => $__u['matricule_ens'], 'compte_systeme' => false];
}
if (!empty($__a['session'])) {
    $_SESSION['user_id'] = $__a['session']['id'];
    $_SESSION['user'] = $__a['session'];
}
$__mode_origine = db_val("SELECT saisie_seq_enseignant FROM etablissement LIMIT 1");
global $link;
mysqli_begin_transaction($link);
foreach ($__a['setup'] ?? [] as [$__sql, $__p]) db_exec($__sql, $__p);
if (in_array($__a['mode'] ?? '', ['active', 'trimestre', 'toutes'], true)) {
    mysqli_query($link, "UPDATE etablissement SET saisie_seq_enseignant='{$__a['mode']}'");
}
unset($GLOBALS['_db_cache_globales']);   // relire etablissement (réglage)
$_SESSION['csrf'] = 'jeton_test';
unset($_SESSION['flash']);
$_GET = $__a['get'] ?? [];
$_POST = $__a['post'] ?? [];
if ($_POST) { $_POST['csrf'] = 'jeton_test'; $_SERVER['REQUEST_METHOD'] = 'POST'; }
register_shutdown_function(function () use ($__a, $__mode_origine) {
    global $link;
    $html = '';
    while (ob_get_level()) $html = ob_get_clean() . $html;
    $note = null;
    if (!empty($__a['note'])) $note = db_val("SELECT valeur FROM note WHERE id_eleve=? AND id_matiere=? AND id_seq=?", $__a['note']);
    if (!empty($__a['check'])) $note = db_val($__a['check'][0], $__a['check'][1]);
    $res = ['flash' => $_SESSION['flash'] ?? null, 'note' => $note, 'html' => $html,
            'mode' => db_val("SELECT saisie_seq_enseignant FROM etablissement LIMIT 1")];
    mysqli_rollback($link);
    if (in_array($__mode_origine, ['active', 'trimestre', 'toutes'], true)) {   // MyISAM : hors transaction
        mysqli_query($link, "UPDATE etablissement SET saisie_seq_enseignant='$__mode_origine'");
    }
    echo "\n@@RES@@" . json_encode($res, JSON_INVALID_UTF8_SUBSTITUTE) . "\n";
});
ob_start();
require __DIR__ . '/../' . $__a['page'];
