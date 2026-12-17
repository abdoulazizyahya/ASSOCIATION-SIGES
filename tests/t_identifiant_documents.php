<?php
// Documents imprimables (17/12/2026) : au secondaire, l'identifiant unique (NIU)
// remplace partout le matricule ; « Prénom » vide n'est jamais imprimé.
require __DIR__ . '/_amorce.php';
require_once 'noyau/partage/gabarits.php';

$fautes = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('secondaire', FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    $p = str_replace('\\', '/', (string) $f);
    if (!preg_match('#/[^/]*(pdf|excel|carte|recu|certificat|fiche_eleve|liste_eleves|prive_)[^/]*\.php$|/pdf/[^/]+\.php$#', $p)
        || preg_match('#/enseignants/|/emploi_temps/|/personnel/|fpdf|bulletin_paie|pdf_stats#', $p)) continue;
    foreach (file($p) as $n => $l) {
        // valeur imprimée : Cell / Text / setCellValue… contenant le matricule d'un élève
        if (preg_match('/(Cell|Text|Write|setCellValue\w*|ligne\w*|champ|Output)\s*\(.*\$(el|e|l|i|eleve|paiement)\[\'matricule\'\]/', $l)) $fautes[] = "$p:" . ($n + 1);
    }
}
egal([], $fautes, 'secondaire : aucun document n\'imprime le matricule');

ok(prenom_separe('Yahya') && !prenom_separe('') && !prenom_separe(null) && !prenom_separe(' - '), 'prénom vide ou « - » = non séparé');
$sec = null;
foreach (assoc_all("SELECT code FROM etablissement WHERE type_enseignement='secondaire' AND actif=1 ORDER BY id") as $e) if ($sec = ecole($e['code'])) break;
if (!$sec) passer('aucune école secondaire locale');
$v = gab_vars_eleve(['nom' => 'ABDOUL-AZIZ YAHYA', 'prenom' => '', 'matricule' => 'MAT-1', 'niu' => 'NIU-9']);
egal(['ABDOUL-AZIZ YAHYA', 'NIU-9', 'NIU-9'], [$v['nom_complet'], $v['identifiant'], $v['matricule']], 'modèle dessiné : identifiant unique à la place du matricule');
$v = gab_vars_eleve(['nom' => 'X', 'matricule' => 'MAT-1', 'niu' => '']);
egal('', $v['identifiant'], 'sans identifiant unique : vide, jamais le matricule');
egal('', verif_identifiant_eleve_html(['matricule' => 'MAT-1', 'niu' => '']), 'page de vérification : pas de matricule');
egal('NIU-9', valeur_colonne_resultat('niu', ['matricule' => 'MAT-1', 'niu' => 'NIU-9'], 1), 'résultats : vrai identifiant unique');
