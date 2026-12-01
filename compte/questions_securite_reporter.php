<?php
// compte/questions_securite_reporter.php — bouton « Plus tard » du bandeau
// questions de sécurité (noyau/layout/header.php). Depuis le 01/12/2026 : le
// bandeau ne revient plus — choix mémorisé sur ce navigateur pour ce compte
// (questions_securite_cookie(), noyau/fonctions.php) ; les questions restent
// configurables depuis Mon compte. Pas de CSRF (aucune écriture en base,
// juste une préférence d'affichage).
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../noyau/connexion.php';
require_once __DIR__ . '/../noyau/fonctions.php';
exiger_connexion();

$_SESSION['questions_securite_reportees'] = true;
if (!headers_sent()) {
    setcookie(questions_securite_cookie(), '1', [
        'expires'  => time() + 5 * 365 * 86400,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

$retour = (string) ($_GET['retour'] ?? 'noyau/dashboard.php');
// Anti-redirection ouverte : uniquement un chemin relatif interne.
if ($retour === '' || str_starts_with($retour, '//') || str_contains($retour, '://') || str_starts_with($retour, '/')) {
    $retour = 'noyau/dashboard.php';
}
rediriger($retour);
