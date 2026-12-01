<?php
// Localisation facultative après connexion (01/12/2026) : « Plus tard » retenu
// 3 mois (au lieu de 5 ans), « Autoriser » retenu aussi — la carte ne revient
// plus à chaque connexion quand le navigateur n'a accordé l'accès qu'une fois.
require __DIR__ . '/_amorce.php';

function geo_appel(array $a): array {
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/_geo_position_appel.php') . ' ' . escapeshellarg(base64_encode(json_encode($a)));
    $out = (string) shell_exec($cmd . ' 2>&1');
    $p = strrpos($out, '@@RES@@');
    if ($p === false) { echo "    sortie inattendue :\n" . substr($out, -800) . "\n"; return ['reponse' => '', 'cookie' => null, 'demande_close' => false]; }
    return json_decode(substr($out, $p + 7), true);
}

egal(90 * 86400, LOCALISATION_DUREE, 'choix retenu 3 mois');

// ── Choix lu depuis le cookie ──
unset($_COOKIE[LOCALISATION_COOKIE]);
egal('', localisation_choix(), 'aucun cookie : rien de retenu');
$_COOKIE[LOCALISATION_COOKIE] = 'plus_tard';
ok(localisation_desactivee() && !localisation_autorisee(), '« plus_tard » : désactivée');
$_COOKIE[LOCALISATION_COOKIE] = 'autorise';
ok(localisation_autorisee() && !localisation_desactivee(), '« autorise » : autorisée');
$_COOKIE[LOCALISATION_COOKIE] = 'non';
egal('plus_tard', localisation_choix(), 'ancien cookie « non » (5 ans) : converti en « plus_tard » (3 mois)');
egal('plus_tard', $_COOKIE[LOCALISATION_COOKIE] ?? null, 'ancien cookie réécrit');
$_COOKIE[LOCALISATION_COOKIE] = 'nimporte';
egal('', localisation_choix(), 'valeur inconnue : ignorée');
localisation_definir_desactivee(false);
ok(!isset($_COOKIE[LOCALISATION_COOKIE]), 'réactiver (Mon compte) : choix effacé, la carte reviendra');

// ── Script de la carte après connexion ──
$_SESSION['audit_gps'] = ['id' => 0, 'jeton' => 'j'];
unset($_COOKIE[LOCALISATION_COOKIE]);
$s = audit_gps_script();
ok(str_contains($s, 'deja=false') && str_contains($s, 'Partager votre position'), 'rien de retenu : carte proposée');
ok(str_contains($s, 'pos(true)') && str_contains($s, 'plus_tard:1'), 'carte : « Autoriser » et « Plus tard » signalés au serveur');
$_COOKIE[LOCALISATION_COOKIE] = 'autorise';
ok(str_contains(audit_gps_script(), 'deja=true'), '« Autoriser » retenu : position demandée directement, sans la carte');
$_COOKIE[LOCALISATION_COOKIE] = 'plus_tard';
egal('', audit_gps_script(), '« Plus tard » retenu : rien du tout');
ok(!isset($_SESSION['audit_gps']), '« Plus tard » retenu : demande close pour cette connexion');

// ── Réponse du serveur au clic (noyau/ajax/geo_position.php) ──
$r = geo_appel(['post' => ['plus_tard' => '1']]);
ok($r['cookie'] === 'plus_tard' && $r['demande_close'], 'clic « Plus tard » : retenu 3 mois, demande close');
$r = geo_appel(['post' => ['autorise' => '1', 'refus' => 'echec']]);
ok($r['cookie'] === 'autorise' && $r['demande_close'], 'clic « Autoriser » : retenu, même si le navigateur n\'a pas donné de position');
$r = geo_appel(['post' => ['refus' => 'refus']]);
ok($r['cookie'] === null && $r['demande_close'], 'refus du navigateur sans clic : rien de retenu (le navigateur garde son refus)');
$r = geo_appel(['post' => ['plus_tard' => '1', 'jeton' => 'mauvais']]);
ok($r['cookie'] === null && str_contains($r['reponse'], 'false'), 'jeton invalide : rien de retenu');
unset($_COOKIE[LOCALISATION_COOKIE], $_SESSION['audit_gps']);
