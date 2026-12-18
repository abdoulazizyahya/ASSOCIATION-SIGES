<?php
// Application Android (17/12/2026) : APK livrées, choix selon le site, assetlinks.json.
require __DIR__ . '/_amorce.php';
require_once 'noyau/pwa.php';
$hote = $_SERVER['HTTP_HOST'] ?? null;
foreach (PWA_APK as $site => $a) {
    $z = new ZipArchive();
    ok($z->open('assets/app/' . $a['fichier']) === true && $z->locateName('AndroidManifest.xml') !== false, "$site : APK lisible");
    $adr = (string) $z->getFromName('resources.arsc');
    ok(strpos($adr, $site) !== false || strpos($adr, mb_convert_encoding($site, 'UTF-16LE')) !== false, "$site : l'APK ouvre bien ce site");
    $_SERVER['HTTP_HOST'] = $site;
    ok((pwa_apk()['nom'] ?? '') === $a['nom'] || (string) assoc_param('apk_fichier', '') !== '', "$site : propose sa propre APK");
}
$_SERVER['HTTP_HOST'] = 'localhost:8080';
ok(count(pwa_apks()) >= 2, 'ordinateur local : toutes les APK proposées');
$d = sys_get_temp_dir() . '/zz_wk_' . getmypid(); mkdir($d);
egal('inutile', pwa_assetlinks_installer($d, 'inconnu.example'), 'assetlinks : inutile pour un site sans application');
egal('ok', pwa_assetlinks_installer($d, 'promeducam.beero.cm'), 'assetlinks : écrit pour promeducam');
egal('ok', pwa_assetlinks_installer($d, 'siges.beero.cm'), 'assetlinks : écrit pour siges');
$f = "$d/.well-known/assetlinks.json"; $un = file_get_contents($f); pwa_assetlinks_installer($d, 'siges.beero.cm');
egal($un, file_get_contents($f), 'assetlinks : pas de doublon');
file_put_contents($f, '[{"relation":["x"],"target":{"package_name":"autre.app"}}]'); pwa_assetlinks_installer($d, 'siges.beero.cm');
egal(2, count(json_decode(file_get_contents($f), true)), 'assetlinks : autre application conservée');
unlink($f); unlink("$d/.well-known/.htaccess"); rmdir("$d/.well-known"); rmdir($d);
if ($hote === null) unset($_SERVER['HTTP_HOST']); else $_SERVER['HTTP_HOST'] = $hote;
