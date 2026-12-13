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
//       trim=an + annee = bulletin ANNUEL (13/12/2026) : trimestres en
//       colonnes, moyenne annuelle, décision automatique (pas de conseil).
//       vh = jeton du QR de vérification : sert CE bulletin sans connexion
//       (secondaire/commun/verif_bulletin_contenu.php).
require_once __DIR__ . '/../../../../config/config.php';
require_once __DIR__ . '/../../../../noyau/connexion.php';
require_once __DIR__ . '/../../../../noyau/fonctions.php';
require_once __DIR__ . '/_arabe_lib.php';

$id_classe = (int) ($_GET['classe'] ?? 0);
$annuel    = ($_GET['trim'] ?? '') === 'an';
$id_trim   = $annuel ? 0 : (int) ($_GET['trim'] ?? 0);
$id_eleve  = (int) ($_GET['eleve'] ?? 0);
if ($annuel) {
    $an = db_one("SELECT id, libelle FROM annee_scolaire WHERE id=?", [(int) ($_GET['annee'] ?? 0)]);
    $trim = $an ? ['id' => 0, 'ordre' => 0, 'libelle' => 'Annuel', 'id_annee' => (int) $an['id'], 'annee_lib' => $an['libelle']] : null;
} else {
    $trim = db_one("SELECT t.*, a.libelle AS annee_lib FROM trimestre t JOIN annee_scolaire a ON a.id=t.id_annee WHERE t.id=?", [$id_trim]);
}
$acces_public = $trim && ar_acces_public_bulletin($id_eleve, $annuel, $annuel ? (int) $trim['id_annee'] : $id_trim, (string) ($_GET['vh'] ?? ''));
if (!$acces_public) exiger_role(['ADMIN', 'PROVISEUR', 'FONDATEUR', 'CENSEUR', 'ENSEIGNANT']);
if (!sec_piste_arabe()) exit('Piste arabe non ouverte.');
$classe = db_one("SELECT c.*, n.libelle_ar FROM classe c LEFT JOIN niveau n ON n.code_niveau=c.code_niveau WHERE c.id=?", [$id_classe]);
if (!$trim || !$classe) exit('Classe ou trimestre introuvable.');
$id_annee = (int) $trim['id_annee'];
if (!$acces_public) ar_exiger_acces_classe($id_classe, $id_annee);

require_once __DIR__ . '/../../pdf/fpdf.php';
require_once __DIR__ . '/../../pdf/header_pdf.php';
require_once __DIR__ . '/../../../../bd/lib/pdf_arabe.php';
require_once __DIR__ . '/../../pdf/qrcode.php';
require_once __DIR__ . '/_pdf_bulletin_lib.php';
require_once __DIR__ . '/_pdf_bulletin_bas.php';

$res = $annuel ? ar_resultats_bulletin_annuel($id_classe, $id_annee) : ar_resultats_trimestre($id_classe, $id_trim, $id_annee);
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
if ($annuel) { foreach ($res['sequences'] as $s) precharger_absences_trimestre($id_classe, $val_annee, (int) $s['id_trim']); }
else precharger_absences_trimestre($id_classe, $val_annee, $id_trim);

try {
    $pdf = new PDF_BULLETIN_AR('P', 'mm', 'A4');
    $pdf->SetAutoPageBreak(false);
    // Amiri Gras (police du bulletin arabe du primaire) : arabe gras et bien lisible.
    if (isset(ar_polices_disponibles()['amiri'])) $pdf->ar_police = 'amiri';
    $pdf->SetMargins(8, 8, 8);
    $pdf->SetTitle(u('Bulletin arabe - ' . $classe['designation'] . ' - ' . ($annuel ? 'Annuel ' . $val_annee : $trim['libelle'])));
    $ctx = ['etab' => $etab, 'classe' => $classe, 'trim' => $trim, 'profs' => $profs, 'val_annee' => $val_annee,
            'signature' => !$acces_public && ($_GET['signature'] ?? '0') === '1',
            'qr' => true, 'public' => $acces_public,
            'modele' => max(1, min(9, (int) ($_GET['modele'] ?? 9)))];
    foreach ($ids as $eid) dessiner_bulletin_arabe($pdf, $res, (int) $eid, $ctx);
    // Nom du fichier : classe, période et, pour un élève, son NOM (le
    // matricule du collège est trop long, demande du 13/12/2026).
    $slug = fn(string $t) => trim(preg_replace('/[^A-Za-z0-9]+/', '_', iconv('UTF-8', 'ASCII//TRANSLIT', $t) ?: ''), '_');
    $el = $id_eleve ? $res['eleves'][$id_eleve] : null;
    $nom = 'bulletin_arabe_' . ($slug($classe['designation']) ?: 'classe') . ($annuel ? '_annuel' : '_T' . (int) $trim['ordre'])
         . ($el ? '_' . ($slug($el['nom'] . ' ' . ($el['prenom'] ?? '')) ?: $id_eleve) : '') . '.pdf';
    $pdf->Output(($_GET['dl'] ?? '') === '1' ? 'D' : 'I', $nom);
} catch (\Throwable $ex) {
    if (function_exists('pdf_erreur_generation')) pdf_erreur_generation($ex);
    error_log('[bulletin arabe] ' . $ex->getMessage());
    http_response_code(500);
    exit('Erreur pendant la génération du bulletin arabe.');
}
