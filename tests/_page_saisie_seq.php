<?php
// tests/_page_saisie_seq.php — exécute UNE page réelle (saisie des notes ou
// Paramètres) dans un processus à part, pour tests/t_saisie_seq_enseignant.php.
// Argument unique : JSON {code, role, mat, mode, page, get, post, note:[id_eleve,id_mat,id_seq]}.
// Tout se passe dans une transaction ANNULÉE à la fin ; la sortie se termine
// par une ligne « @@RES@@{json} » (message flash, note trouvée, HTML, réglage).
require __DIR__ . '/_amorce.php';
$__a = json_decode(base64_decode($argv[1]), true);   // base64 : escapeshellarg() retire les « " » sous Windows
ecole($__a['code'], $__a['role']);
if (!empty($__a['mat'])) {
    $__u = db_one("SELECT * FROM utilisateur WHERE role=? AND matricule_ens=? LIMIT 1", [$__a['role'], $__a['mat']]);
    $_SESSION['user_id'] = $__u['id'];
    $_SESSION['user'] = ['id' => $__u['id'], 'nom' => $__u['nom'], 'prenom' => $__u['prenom'], 'role' => $__a['role'],
                         'login' => $__u['login'], 'matricule_ens' => $__u['matricule_ens'], 'compte_systeme' => false];
}
global $link;
mysqli_begin_transaction($link);
if (!empty($__a['mode'])) db_exec("UPDATE etablissement SET saisie_seq_enseignant=?", [$__a['mode']]);
unset($GLOBALS['_db_cache_globales']);   // relire etablissement (réglage)
$_SESSION['csrf'] = 'jeton_test';
unset($_SESSION['flash']);
$_GET = $__a['get'] ?? [];
$_POST = $__a['post'] ?? [];
if ($_POST) { $_POST['csrf'] = $_POST['csrf_token'] = 'jeton_test'; $_SERVER['REQUEST_METHOD'] = 'POST'; }
register_shutdown_function(function () use ($__a) {
    global $link;
    $html = ob_get_level() ? ob_get_clean() : '';
    $note = null;
    if (!empty($__a['note'])) {
        $note = db_val("SELECT valeur FROM note WHERE id_eleve=? AND id_matiere=? AND id_seq=?", $__a['note']);
    }
    $res = ['flash' => $_SESSION['flash'] ?? null, 'note' => $note, 'html' => $html,
            'mode' => db_val("SELECT saisie_seq_enseignant FROM etablissement LIMIT 1")];
    mysqli_rollback($link);
    echo "\n@@RES@@" . json_encode($res, JSON_INVALID_UTF8_SUBSTITUTE) . "\n";
});
ob_start();
require __DIR__ . '/../' . $__a['page'];
