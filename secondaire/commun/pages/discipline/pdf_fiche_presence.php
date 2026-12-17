<?php
/**
 * FICHE DE PRESENCE — grille hebdomadaire vierge (une ligne par élève, une
 * case par heure de cours LUNDI..VENDREDI) à imprimer et remplir à la main
 * en salle de classe. Modèle fourni par l'utilisateur (PDF joint, paysage
 * A4) : semaine "SEMAINE DU .......... AU .........." laissée en blanc
 * (aucune saisie en base — c'est une fiche VIERGE), MERCREDI limité à 5
 * créneaux (T1-T5) contre 9 pour les autres jours (demi-journée).
 * GET : classe (0 = toutes les classes accessibles), dl (0|1),
 *       vh+va = accès public via le QR de vérification (voir plus bas).
 */
require_once __DIR__ . '/../../../../config/config.php';
require_once __DIR__ . '/../../../../noyau/connexion.php';
require_once __DIR__ . '/../../../../noyau/fonctions.php';
require_once __DIR__ . '/../../pdf/verif_fiche_presence_lib.php';

// Accès public via le QR imprimé sur la fiche (jeton "vh" = hash de
// vérification déjà calculé pour CETTE classe et CETTE année précises, voir
// secondaire/commun/verif/document_classe.php) : la personne qui scanne (parent, surveillant...)
// n'a pas forcément de compte dans le système. En dehors de ce cas, connexion
// + contrôle de rôle normal exigés (même règle que secondaire/commun/pages/discipline/index.php).
$vh_verif      = (string)($_GET['vh'] ?? '');
$va_verif      = (int)($_GET['va'] ?? 0);
$id_classe_pub = (int)($_GET['classe'] ?? 0);
$acces_public  = $vh_verif !== '' && $id_classe_pub > 0 && $va_verif > 0
    && hash_equals(fiche_presence_verif_hash($id_classe_pub, $va_verif), $vh_verif);

if ($acces_public) {
    $id_annee  = $va_verif;
    $val_annee = (string) db_val("SELECT libelle FROM annee_scolaire WHERE id=?", [$id_annee]);
    $classe_unique = db_one("SELECT * FROM classe WHERE id=?", [$id_classe_pub]);
    if (!$classe_unique) die('Classe introuvable.');
    $classes_a_generer = [$classe_unique];
    $id_classe_demande = $id_classe_pub;
} else {
    exiger_connexion();
    $role      = role_connecte();
    $annee_act = get_annee_active();
    $id_annee  = (int)($annee_act['id'] ?? 0);
    $val_annee = $annee_act['libelle'] ?? '';

    // ── Accès : même règle que secondaire/commun/pages/discipline/index.php ───────────────
    $classes_access = sec_classes_vie_scolaire();
    $ids_ok = array_map('intval', array_column($classes_access, 'id'));
    if (empty($ids_ok)) die('Acces non autorise.');

    $id_classe_demande = (int)($_GET['classe'] ?? 0);
    if ($id_classe_demande > 0) {
        $classes_a_generer = array_values(array_filter($classes_access, fn($c) => (int)$c['id'] === $id_classe_demande));
        if (empty($classes_a_generer)) die('Acces refuse a cette classe.');
    } else {
        $classes_a_generer = $classes_access; // toutes les classes accessibles
    }
}

$etab = get_etablissement();
$dl   = ($_GET['dl'] ?? '0') === '1';

require_once __DIR__ . '/../../pdf/fpdf.php';
require_once __DIR__ . '/../../pdf/header_pdf.php';
require_once __DIR__ . '/../../pdf/pages_par_classe.php';   // pages numérotées par classe, pied réduit

// ── Découpage des colonnes (identique pour chaque page) ─────────────────
$jours = ['LUNDI' => 9, 'MARDI' => 9, 'MERCREDI' => 5, 'JEUDI' => 9, 'VENDREDI' => 9];
$nb_sub = array_sum($jours); // 41

// En-tête complet (établissement, titre, effectifs, semaine) : 1re page de
// la classe seulement ; les pages suivantes ne reprennent que l'en-tête du tableau.
function dessiner_entete_fiche(FPDF $pdf, array $etab, array $classe, string $val_annee, float $ml, float $uw, array $stats): void {
    pdf_entete($pdf, $etab, $pdf->GetPageWidth(), $ml);

    // Effectifs en haut à droite, à côté du titre (au-dessus de « Classe : »).
    $y_titre = $pdf->GetY();
    pdf_tableau_effectifs($pdf, $stats, $ml + $uw - 36, $y_titre);
    $pdf->SetXY($ml, $y_titre);
    $pdf->SetFont('Arial', 'B', 15);
    $pdf->Cell($uw, 6.5, pdf_u('FICHE DE PRESENCE'), 0, 1, 'C');
    $pdf->SetFont('Arial', 'I', 9);
    $pdf->Cell($uw, 5, pdf_u('ATTENDANCE RECORD'), 0, 1, 'C');
    $pdf->Ln(1);

    $pdf->SetFont('Arial', 'B', 9);
    $pdf->Cell($uw / 2, 5, pdf_u('Annee scolaire: ' . $val_annee), 0, 0, 'L');
    $pdf->Cell($uw / 2, 5, pdf_u('Classe : ' . ($classe['designation'] ?? '')), 0, 1, 'R');
    $pdf->Ln(1);

    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell($uw, 6, pdf_u('SEMAINE DU ' . str_repeat('.', 30) . ' AU ' . str_repeat('.', 30)), 0, 1, 'C');
    $pdf->Ln(0.5);
}

// Texte coupé à la largeur de la case (police courante).
function fiche_ajuster(FPDF $pdf, string $t, float $w): string {
    $t = trim($t);
    while ($t !== '' && $pdf->GetStringWidth(pdf_u($t)) > $w - 1.5) $t = mb_substr($t, 0, -1);
    return $t;
}

// En-tête du tableau (2 lignes : jours puis T1…T9), répété sur chaque page.
function dessiner_entete_tableau_fiche(FPDF $pdf, float $ml, array $jours, float $w_no, float $w_nom, float $w_total, float $w_sub, float $h_hdr1, float $h_hdr2): void {
    $y_hdr = $pdf->GetY();
    $h_hdr = $h_hdr1 + $h_hdr2;
    $pdf->SetFillColor(179, 224, 255);
    $pdf->SetTextColor(15, 45, 90);
    $pdf->SetDrawColor(0, 0, 0);

    $x = $ml;
    foreach ([['N°', $w_no], ['ID. UNIQUE', FICHE_W_NIU], ['NOMS ET PRENOMS', $w_nom], ['NE(E) LE', FICHE_W_DATE], ['LIEU', FICHE_W_LIEU]] as [$lbl, $w]) {
        $pdf->SetXY($x, $y_hdr);
        $pdf->SetFont('Arial', 'B', $w < 20 ? 6.5 : 8);
        $pdf->Cell($w, $h_hdr, pdf_u($lbl), 1, 0, 'C', true);
        $x += $w;
    }
    foreach ($jours as $jour => $nb) {
        $w_jour = $w_sub * $nb;
        $pdf->SetXY($x, $y_hdr);
        $pdf->SetFont('Arial', 'B', 7.5);
        $pdf->Cell($w_jour, $h_hdr1, pdf_u($jour), 1, 0, 'C', true);
        for ($t = 1; $t <= $nb; $t++) {
            $pdf->SetXY($x + ($t - 1) * $w_sub, $y_hdr + $h_hdr1);
            $pdf->SetFont('Arial', 'B', 6);
            $pdf->Cell($w_sub, $h_hdr2, 'T' . $t, 1, 0, 'C', true);
        }
        $x += $w_jour;
    }
    $pdf->SetXY($x, $y_hdr);
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->Cell($w_total, $h_hdr, pdf_u('TOTAL'), 1, 0, 'C', true);

    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetXY($ml, $y_hdr + $h_hdr);
}

$pdf = new FPDF_PagesParClasse('L', 'mm', 'A4');
$pdf->SetMargins(8, 8, 8);
$pdf->SetAutoPageBreak(false);
$pw = $pdf->GetPageWidth();
$ph = $pdf->GetPageHeight();
$ml = 8;
$uw = $pw - 2 * $ml;

const FICHE_W_NIU = 20, FICHE_W_DATE = 15, FICHE_W_LIEU = 20;
$w_no = 7; $w_nom = 42; $w_total = 10;
$w_sub = ($uw - $w_no - FICHE_W_NIU - $w_nom - FICHE_W_DATE - FICHE_W_LIEU - $w_total) / $nb_sub;
$h_hdr1 = 6; $h_hdr2 = 6;
$h_row  = 6;

foreach ($classes_a_generer as $classe) {
    $eleves = db_all(
        "SELECT e.id, e.niu, e.nom, e.prenom, e.date_naiss, e.lieu_naiss, e.sexe, i.statut AS statut_insc FROM eleve e
         JOIN inscription i ON i.id_eleve=e.id AND i.id_classe=? AND i.id_annee=?
         WHERE e.statut='actif' ORDER BY e.nom, e.prenom",
        [$classe['id'], $id_annee]
    );

    $pdf->nouvelleClasse();
    $pdf->AddPage();
    pdf_filigrane($pdf, $etab, $pw, $ph);
    dessiner_entete_fiche($pdf, $etab, $classe, $val_annee, $ml, $uw, pdf_effectifs_classe($eleves));
    dessiner_entete_tableau_fiche($pdf, $ml, $jours, $w_no, $w_nom, $w_total, $w_sub, $h_hdr1, $h_hdr2);

    $n = 1;
    foreach ($eleves as $el) {
        // Marge basse de 10 mm : place du pied de page réduit (pdf_pied_par_classe()).
        if ($pdf->GetY() + $h_row > $ph - 10) {
            pdf_pied_par_classe($pdf, $val_annee, $pw, $ph, $ml);
            $pdf->AddPage();
            pdf_filigrane($pdf, $etab, $pw, $ph);
            $pdf->SetY($ml);   // page suivante : en-tête du tableau seulement
            dessiner_entete_tableau_fiche($pdf, $ml, $jours, $w_no, $w_nom, $w_total, $w_sub, $h_hdr1, $h_hdr2);
        }
        $x = $ml; $y = $pdf->GetY();
        $pdf->SetFont('Arial', '', 7.5);
        $pdf->SetXY($x, $y);
        $pdf->Cell($w_no, $h_row, (string)$n, 1, 0, 'C');
        $x += $w_no;
        $pdf->SetFont('Arial', '', 6.5);
        $pdf->SetXY($x, $y);
        $pdf->Cell(FICHE_W_NIU, $h_row, pdf_u(fiche_ajuster($pdf, niu_eleve($el), FICHE_W_NIU)), 1, 0, 'C');
        $x += FICHE_W_NIU;
        $pdf->SetFont('Arial', '', 7.5);
        pdf_cellule_nom($pdf, $x, $y, $w_nom, $h_row, pdf_u(strtoupper($el['nom']) . ' ' . ($el['prenom'] ?? '')), pdf_est_redoublant($el));
        $x += $w_nom;
        $pdf->SetFont('Arial', '', 6.5);
        $pdf->SetXY($x, $y);
        $pdf->Cell(FICHE_W_DATE, $h_row, $el['date_naiss'] ? date('d/m/Y', strtotime($el['date_naiss'])) : '', 1, 0, 'C');
        $x += FICHE_W_DATE;
        $pdf->SetXY($x, $y);
        $pdf->Cell(FICHE_W_LIEU, $h_row, pdf_u(fiche_ajuster($pdf, (string) ($el['lieu_naiss'] ?? ''), FICHE_W_LIEU)), 1, 0, 'L');
        $x += FICHE_W_LIEU;
        $pdf->SetFont('Arial', '', 7.5);
        for ($i = 0; $i < $nb_sub; $i++) {
            $pdf->SetXY($x, $y);
            $pdf->Cell($w_sub, $h_row, '', 1, 0, 'C');
            $x += $w_sub;
        }
        $pdf->SetXY($x, $y);
        $pdf->Cell($w_total, $h_row, '', 1, 1, 'C');
        $n++;
    }
    if (empty($eleves)) {
        $pdf->SetX($ml);
        $pdf->Cell($uw, 8, pdf_u('Aucun eleve inscrit.'), 1, 1, 'C');
    }

    // Plus de QR de vérification sur cette fiche vierge (22/10/2026). Le
    // lien public (vh/va) reste valable pour les fiches déjà imprimées.
    pdf_pied_par_classe($pdf, $val_annee, $pw, $ph, $ml);
}

$mode   = $dl ? 'D' : 'I';
$suffix = $id_classe_demande ? preg_replace('/\W+/', '_', $classes_a_generer[0]['designation'] ?? 'classe') : 'toutes_classes';
$pdf->Output($mode, 'fiche_presence_' . $suffix . '.pdf');
