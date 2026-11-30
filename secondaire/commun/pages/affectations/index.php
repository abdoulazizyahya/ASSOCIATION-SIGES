<?php
// secondaire/commun/pages/affectations/index.php — Pédagogie → Affectations
// (30/11/2026) : « Enseignants par classe » et « Professeurs principaux »,
// sortis du menu Matières (demande explicite). Même code que les anciens
// onglets de secondaire/commun/pages/matieres/liste.php, qui l'affiche ici en
// mode « Affectations » (SEC_PAGE_AFFECTATIONS) : un seul code à maintenir.
// Un ancien lien matieres/liste.php?onglet=enseignants|pp est renvoyé ici.
const SEC_PAGE_AFFECTATIONS = true;
require __DIR__ . '/../matieres/liste.php';
