<?php
// compte/questions_securite_reporter.php — « Plus tard » des questions de
// sécurité : rappel reporté de 3 semaines. Pas de CSRF (préférence d'affichage).
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../noyau/connexion.php';
require_once __DIR__ . '/../noyau/fonctions.php';
exiger_connexion();

questions_securite_reporter();

$retour = (string) ($_GET['retour'] ?? 'noyau/dashboard.php');
// Anti-redirection ouverte : uniquement un chemin relatif interne.
if ($retour === '' || str_starts_with($retour, '//') || str_contains($retour, '://') || str_starts_with($retour, '/')) {
    $retour = 'noyau/dashboard.php';
}
rediriger($retour);
