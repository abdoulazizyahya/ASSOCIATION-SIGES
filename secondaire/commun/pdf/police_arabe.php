<?php
// Police arabe des PDF servie au navigateur (12/12/2026) : aperçu des polices
// dans Paramètres → Apparence des documents → Bulletins (choix de la police
// arabe). ?f=<code>[&b=1] → police TrueType réduite (font/arabe/<code>.z).
// Fichier public (une police n'a rien de confidentiel), mis en cache.
require_once __DIR__ . '/../../../bd/lib/pdf_arabe.php';

$code = (string) ($_GET['f'] ?? '');
if (!isset(AR_POLICES[$code])) { http_response_code(404); exit; }
$fichier = ar_dossier_polices() . $code . (!empty($_GET['b']) && is_file(ar_dossier_polices() . $code . '_b.z') ? '_b' : '') . '.z';
$ttf = is_file($fichier) ? @gzuncompress((string) file_get_contents($fichier)) : false;
if ($ttf === false) { http_response_code(404); exit; }
header('Content-Type: font/ttf');
header('Cache-Control: public, max-age=604800');
header('Content-Length: ' . strlen($ttf));
echo $ttf;
