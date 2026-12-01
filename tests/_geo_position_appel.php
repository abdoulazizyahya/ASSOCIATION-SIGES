<?php
// tests/_geo_position_appel.php — appelle noyau/ajax/geo_position.php dans un
// processus à part, pour tests/t_localisation.php. Argument : JSON en base64
// {post, cookie}. Aucune position envoyée : rien n'est écrit dans le journal.
// Sortie : « @@RES@@{json} » avec la réponse et le cookie retenu.
require __DIR__ . '/_amorce.php';
$__a = json_decode(base64_decode($argv[1]), true);
$_SESSION['audit_gps'] = ['id' => 0, 'jeton' => 'jeton_test'];
if (isset($__a['cookie'])) $_COOKIE[LOCALISATION_COOKIE] = $__a['cookie'];
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = ($__a['post'] ?? []) + ['jeton' => 'jeton_test'];
register_shutdown_function(function () {
    $rep = '';
    while (ob_get_level()) $rep = ob_get_clean() . $rep;
    echo "\n@@RES@@" . json_encode(['reponse' => $rep, 'cookie' => $_COOKIE[LOCALISATION_COOKIE] ?? null,
                                    'demande_close' => !isset($_SESSION['audit_gps'])]) . "\n";
});
ob_start();
require __DIR__ . '/../noyau/ajax/geo_position.php';
