<?php
// tests/_carte_pdf.php — génère UNE planche de cartes (secondaire/commun/pdf/cartes.php)
// dans un processus à part, pour tests/t_cartes_modeles.php (cartes.php ne
// s'inclut qu'une fois par processus). Argument : JSON en base64 {code, get}.
// Sortie : le PDF brut.
require __DIR__ . '/_amorce.php';
$__a = json_decode(base64_decode($argv[1]), true);
ecole($__a['code']);
$_GET = $__a['get'];
if (isset($__a['dispo'])) $_SESSION['cartes_dispo_brouillon'] = $__a['dispo'];   // disposition du concepteur (dispo_brouillon=1)
ob_start();
// Le mode « carte seule » se termine par exit : la sortie est encodée à l'arrêt
// (un octet 0x1A coupe une sortie binaire lue par shell_exec sous Windows).
register_shutdown_function(function () { if (ob_get_level()) { $b = ob_get_clean(); while (ob_get_level()) ob_end_clean(); echo '@@PDF@@' . base64_encode((string) $b); } });
include __DIR__ . '/../secondaire/commun/pdf/cartes.php';
