<?php
// secondaire/commun/pages/arabe/_piste_ar.php — amorce des pages
// Statistiques / Documents de classe / Résultat annuel de la piste arabe
// (13/12/2026). Ces pages sont celles de la piste française, réutilisées
// telles quelles : chaque enveloppe de ce dossier active la piste arabe
// (sec_piste_ar_activer(), noyau/fonctions.php) puis inclut la page
// française — ses moyennes viennent alors des notes arabes (note_arabe,
// discipline_arabe). Seul le conseil de classe n'a pas d'équivalent arabe :
// décisions de fin d'année automatiques (moyenne annuelle ≥ 10 : admis).
require_once __DIR__ . '/../../../../config/config.php';
require_once __DIR__ . '/../../../../noyau/connexion.php';
require_once __DIR__ . '/../../../../noyau/fonctions.php';
exiger_connexion();
if (!sec_piste_arabe()) {
    if (preg_match('/^(pdf|excel|resultat_)/', basename($_SERVER['SCRIPT_NAME'] ?? ''))) die('Piste arabe non disponible.');
    flash_set('erreur', "La piste arabe n'est pas ouverte pour cet établissement.");
    rediriger('noyau/dashboard.php');
}
sec_piste_ar_activer();
