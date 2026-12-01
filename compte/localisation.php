<?php
// compte/localisation.php — POST action=activer|desactiver (+ csrf, retour) :
// active ou désactive la demande de localisation à la connexion sur CE
// navigateur (cookie, voir localisation_definir_desactivee(), noyau/fonctions.php
// — 30/11/2026), puis revient sur la page d'origine (Mon compte).
// Jeton vérifié directement (pas csrf_verifier()) : ce réglage personnel doit
// rester possible même en lecture seule (visite association, licence expirée).
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../noyau/connexion.php';
require_once __DIR__ . '/../noyau/fonctions.php';
ecole_session_demarrer();

$retour = (string) ($_POST['retour'] ?? '');
// Retour : uniquement un chemin LOCAL (« /… », jamais « //hote » ni « http:… »).
if ($retour === '' || $retour[0] !== '/' || str_starts_with($retour, '//') || str_contains($retour, '\\')
    || preg_match('/[\r\n]/', $retour)) {
    $retour = APP_URL . '/noyau/dashboard.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && hash_equals((string) ($_SESSION['csrf'] ?? ''), (string) ($_POST['csrf'] ?? ''))) {
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'activer' || $action === 'desactiver') {
        localisation_definir_desactivee($action === 'desactiver');
        if (function_exists('flash_set')) {
            flash_set('succes', $action === 'activer'
                ? 'Localisation réactivée : elle vous sera proposée à la prochaine connexion.'
                : 'Localisation désactivée sur ce navigateur : elle ne vous sera plus demandée pendant 3 mois.');
        }
    }
}
header('Location: ' . $retour . '#carte-localisation');
exit;
