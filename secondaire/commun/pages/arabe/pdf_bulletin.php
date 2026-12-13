<?php
// secondaire/commun/pages/arabe/pdf_bulletin.php — bulletin TRIMESTRIEL de
// la piste arabe du secondaire (13/12/2026), présentation du bulletin arabe
// du primaire (primaire/pdf/bulletin_trimestriel_arabe.php) : Bismillah,
// en-tête français à gauche / arabe à droite et logo au centre, bandeau
// « كشف الدرجات », identification de l'élève, tableau des matières arabes
// regroupées (GROUPE A, B, C…) avec les notes de chaque évaluation, la
// moyenne, le coefficient, les points, le rang et l'appréciation, sous-total
// par groupe, puis discipline / résultats / profil de la classe et
// signatures. Libellés en arabe, traduction française en petit dessous.
// Texte arabe : FPDF + PdfTexteArabe (bd/lib/pdf_arabe.php), police arabe
// choisie dans Apparence des documents.
//
// GET : classe + trim (+ eleve = un seul élève ; sinon toute la classe,
//       ordre=alpha pour l'ordre alphabétique, sinon ordre de mérite).
require_once __DIR__ . '/../../../../config/config.php';
require_once __DIR__ . '/../../../../noyau/connexion.php';
require_once __DIR__ . '/../../../../noyau/fonctions.php';
require_once __DIR__ . '/_arabe_lib.php';
exiger_role(['ADMIN', 'PROVISEUR', 'FONDATEUR', 'CENSEUR', 'ENSEIGNANT']);
if (!sec_piste_arabe()) exit('Piste arabe non ouverte.');

$id_classe = (int) ($_GET['classe'] ?? 0);
$id_trim   = (int) ($_GET['trim'] ?? 0);
$id_eleve  = (int) ($_GET['eleve'] ?? 0);
$trim = db_one("SELECT t.*, a.libelle AS annee_lib FROM trimestre t JOIN annee_scolaire a ON a.id=t.id_annee WHERE t.id=?", [$id_trim]);
$classe = db_one("SELECT c.*, n.libelle_ar FROM classe c LEFT JOIN niveau n ON n.code_niveau=c.code_niveau WHERE c.id=?", [$id_classe]);
if (!$trim || !$classe) exit('Classe ou trimestre introuvable.');
$id_annee = (int) $trim['id_annee'];
ar_exiger_acces_classe($id_classe, $id_annee);

require_once __DIR__ . '/../../pdf/fpdf.php';
require_once __DIR__ . '/../../pdf/header_pdf.php';
require_once __DIR__ . '/../../../../bd/lib/pdf_arabe.php';
require_once __DIR__ . '/_pdf_bulletin_lib.php';
require_once __DIR__ . '/_pdf_bulletin_bas.php';

$res = ar_resultats_trimestre($id_classe, $id_trim, $id_annee);
if (!$res['matieres']) exit("Aucune matière arabe dans cette classe.");
if (!$res['eleves']) exit("Aucun élève inscrit dans cette classe.");
$ids = array_keys($res['eleves']);
if ($id_eleve) {
    if (!isset($res['eleves'][$id_eleve])) exit("Cet élève n'est pas inscrit dans cette classe.");
    $ids = [$id_eleve];
} elseif (($_GET['ordre'] ?? '') !== 'alpha') {
    usort($ids, fn($a, $b) => [$res['rang'][$a] ?? PHP_INT_MAX, $res['eleves'][$a]['nom']] <=> [$res['rang'][$b] ?? PHP_INT_MAX, $res['eleves'][$b]['nom']]);
}
$etab = get_etablissement();
$profs = ar_enseignants_classe($id_classe, $id_annee);
$val_annee = (string) $trim['annee_lib'];
precharger_absences_trimestre($id_classe, $val_annee, $id_trim);

try {
    $pdf = new PDF_BULLETIN_AR('P', 'mm', 'A4');
    $pdf->SetAutoPageBreak(false);
    // Amiri Gras (police du bulletin arabe du primaire) : arabe gras et bien lisible.
    if (isset(ar_polices_disponibles()['amiri'])) $pdf->ar_police = 'amiri';
    $pdf->SetMargins(8, 8, 8);
    $pdf->SetTitle(u('Bulletin arabe - ' . $classe['designation'] . ' - ' . $trim['libelle']));
    $ctx = ['etab' => $etab, 'classe' => $classe, 'trim' => $trim, 'profs' => $profs, 'val_annee' => $val_annee,
            'signature' => ($_GET['signature'] ?? '0') === '1',
            'modele' => max(1, min(9, (int) ($_GET['modele'] ?? 9)))];
    foreach ($ids as $eid) dessiner_bulletin_arabe($pdf, $res, (int) $eid, $ctx);
    $nom = 'bulletin_arabe_' . preg_replace('/[^A-Za-z0-9]+/', '_', iconv('UTF-8', 'ASCII//TRANSLIT', $classe['designation']) ?: 'classe')
         . '_T' . (int) $trim['ordre'] . ($id_eleve ? '_' . $res['eleves'][$id_eleve]['matricule'] : '') . '.pdf';
    $pdf->Output(($_GET['dl'] ?? '') === '1' ? 'D' : 'I', $nom);
} catch (\Throwable $ex) {
    if (function_exists('pdf_erreur_generation')) pdf_erreur_generation($ex);
    error_log('[bulletin arabe] ' . $ex->getMessage());
    http_response_code(500);
    exit('Erreur pendant la génération du bulletin arabe.');
}
