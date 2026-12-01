<?php
// noyau/ajax/geo_position.php — reçoit la position GPS envoyée par le
// navigateur et la reporte sur la ligne « connexion » du journal d'audit
// (audit_gps_enregistrer(), bd/lib/audit.php — 31/10/2026).
// Localisation FACULTATIVE depuis le 30/11/2026 (voir audit_gps_script(),
// noyau/fonctions.php) :
//  - demande après connexion (jeton de session $_SESSION['audit_gps']) :
//    toute réponse (position, refus, échec) clôt la demande ; « plus_tard »
//    désactive en plus la demande sur ce navigateur, « autorise » retient
//    l'accord (cookie 3 mois, 01/12/2026 — voir localisation_definir()) ;
//  - mode=actualiser (Mon compte > Réinitialiser ma position, jeton CSRF) :
//    remplace la position de la connexion en cours et retient l'accord.
// Réponse JSON : {ok, ...}.
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../connexion.php';
require_once __DIR__ . '/../fonctions.php';
require_once __DIR__ . '/../../bd/lib/audit.php';
ecole_session_demarrer();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function _geo_repondre(array $r, int $code = 200): void {
    http_response_code($code);
    echo json_encode($r);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') _geo_repondre(['ok' => false], 405);

$position = isset($_POST['lat'], $_POST['lon']) && is_numeric($_POST['lat']) && is_numeric($_POST['lon']);

// ── Mon compte : « Réinitialiser ma position » ──────────────────────────
if (($_POST['mode'] ?? '') === 'actualiser') {
    if (!hash_equals((string) ($_SESSION['csrf'] ?? ''), (string) ($_POST['csrf'] ?? ''))) _geo_repondre(['ok' => false], 400);
    $id_ligne = (int) ($_SESSION['audit_connexion_id'] ?? 0);
    localisation_definir('autorise');   // réinitialiser = position partagée volontairement : retenu 3 mois (01/12/2026)
    unset($_SESSION['audit_gps']);
    session_write_close();
    if (!$position) _geo_repondre(['ok' => false]);
    if (!$id_ligne) _geo_repondre(['ok' => false, 'sans_ligne' => true]);
    $ok = audit_gps_enregistrer($id_ligne, (float) $_POST['lat'], (float) $_POST['lon'], (int) ($_POST['precision'] ?? 0), true);
    _geo_repondre(['ok' => $ok]);
}

// ── Demande après connexion ─────────────────────────────────────────────
$g = $_SESSION['audit_gps'] ?? null;
if (!is_array($g) || !hash_equals((string) ($g['jeton'] ?? ''), (string) ($_POST['jeton'] ?? ''))) {
    _geo_repondre(['ok' => false], 400);
}
unset($_SESSION['audit_gps']);   // une seule demande par connexion, quelle que soit la réponse
if (!empty($_POST['plus_tard'])) {
    localisation_definir('plus_tard');   // ne plus demander sur ce navigateur pendant 3 mois (réactivable dans Mon compte)
} elseif (!empty($_POST['autorise'])) {
    localisation_definir('autorise');    // « Autoriser » retenu 3 mois : la carte ne revient plus (01/12/2026)
}
session_write_close();   // le géocodage peut prendre 1-3 s : ne pas bloquer les autres pages

$ok = $position && audit_gps_enregistrer((int) $g['id'], (float) $_POST['lat'], (float) $_POST['lon'], (int) ($_POST['precision'] ?? 0));
_geo_repondre(['ok' => $ok]);
