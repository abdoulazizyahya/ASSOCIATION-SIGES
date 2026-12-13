<?php
// secondaire/commun/pages/arabe/pdf_certificat.php — certificats du tableau
// d'honneur, piste arabe : page française tableau_honneur/pdf_certificat.php
// sur les moyennes arabes (voir _piste_ar.php). Pas d'exiger_connexion() ici :
// la page française autorise l'accès public par le QR (jeton « vh »).
require_once __DIR__ . '/../../../../config/config.php';
require_once __DIR__ . '/../../../../noyau/connexion.php';
require_once __DIR__ . '/../../../../noyau/fonctions.php';
if (!sec_piste_arabe()) die('Piste arabe non disponible.');
sec_piste_ar_activer();
require __DIR__ . '/../tableau_honneur/pdf_certificat.php';
