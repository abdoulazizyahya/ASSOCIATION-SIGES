<?php
// secondaire/commun/pages/billets/pdf.php — impression des billets.
// A4 portrait, 4 billets par page : une ligne par billet, souche à gauche
// (gardée par l'école), volet à droite (remis à l'intéressé).
// ?id=12 ou ?ids=12,13,14. Primaire et secondaire.
require_once __DIR__ . '/../../../../config/config.php';
require_once __DIR__ . '/../../../../noyau/connexion.php';
require_once __DIR__ . '/../../../../noyau/fonctions.php';
require_once __DIR__ . '/_billets_lib.php';
exiger_role(billets_roles());

$ids = array_slice(array_values(array_unique(array_filter(array_map('intval',
    explode(',', (string) ($_GET['ids'] ?? $_GET['id'] ?? '')))))), 0, 200);
$billets = [];
foreach ($ids as $id) if ($b = billet_charger($id)) $billets[] = $b;
if (!$billets) die('Billet introuvable.');

require_once __DIR__ . '/../../pdf/fpdf.php';
require_once __DIR__ . '/../../pdf/header_pdf.php';
$etab = etab_pour_pdf(get_etablissement());

$pdf = new FPDF('P', 'mm', 'A4');
require_once __DIR__ . '/../../../../noyau/partage/apparence_docs.php'; app_appliquer_doc($pdf, 'documents');
$pdf->SetMargins(0, 0, 0);
$pdf->SetAutoPageBreak(false);

const BIL_PAR_PAGE = 4;
$pw = $pdf->GetPageWidth(); $ph = $pdf->GetPageHeight();
$wc = $pw / 2; $hc = $ph / BIL_PAR_PAGE;   // 105 × 74,25 mm
$dfr = fn(?string $d) => $d ? date('d/m/Y', strtotime($d)) : '';
$logo = !empty($etab['logo']) ? __DIR__ . '/../../../../assets/uploads/' . $etab['logo'] : '';
if ($logo && !is_file($logo)) $logo = '';
$ecole = mb_strtoupper((string) ($etab['nom_fr'] ?? ''));

// Texte coupé à la largeur donnée (police courante).
$couper = function (string $t, float $w) use ($pdf): string {
    $t = trim($t);
    while ($t !== '' && $pdf->GetStringWidth(pdf_u($t)) > $w) $t = mb_substr($t, 0, -1);
    return $t;
};

$billet = function (array $b, float $x0, float $y0, string $partie) use ($pdf, $wc, $hc, $dfr, $logo, $ecole, $couper) {
    $T = BILLET_TYPES[$b['type']] ?? BILLET_TYPES['sortie'];
    $hex = ltrim($T['couleur'], '#');
    $rgb = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    $m = 5; $x = $x0 + $m; $w = $wc - 2 * $m; $y = $y0 + 4;

    // En-tête : logo + nom de l'école
    $xt = $x;
    if ($logo) { try { $pdf->Image($logo, $x, $y, 0, 9); $xt = $x + 11; } catch (\Throwable $e) {} }
    $pdf->SetFont('Arial', 'B', 7.5); $pdf->SetTextColor(0, 0, 0);
    $pdf->SetXY($xt, $y + 0.5);
    $pdf->Cell($w - ($xt - $x), 4, pdf_u($couper($ecole, $w - ($xt - $x))), 0, 2, 'L');
    $pdf->SetFont('Arial', '', 6.5); $pdf->SetTextColor(90, 90, 90);
    $pdf->Cell($w - ($xt - $x), 3.5, pdf_u('Année scolaire ' . $b['annee']), 0, 0, 'L');
    $y += 10.5;

    // Bandeau : type, partie, numéro
    $pdf->SetFillColor(...$rgb);
    $pdf->Rect($x, $y, $w, 5.5, 'F');
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Arial', 'B', 7.5);
    $pdf->SetXY($x + 1, $y);
    $pdf->Cell($w - 30, 5.5, pdf_u(mb_strtoupper($T['libelle']) . ' — ' . $partie), 0, 0, 'L');
    $pdf->Cell(28, 5.5, pdf_u('N° ' . $b['numero']), 0, 0, 'R');
    $pdf->SetTextColor(0, 0, 0);
    $y += 7;

    // Lignes
    $eleve = $T['pour'] === 'eleve';
    $lignes = [[$eleve ? 'Élève' : 'Nom', $b['nom']]];
    // Billets d'avant le 17/12/2026 : le matricule y avait pu être enregistré.
    if ($eleve && ed_secondaire()) $b['identifiant'] = niu_eleve(db_one("SELECT niu FROM eleve WHERE id=?", [(int) $b['id_eleve']]) ?: []);
    if ($b['classe'] || $b['identifiant']) {
        $lignes[] = [$eleve ? 'Classe' : 'Fonction', trim($b['classe'] . ($b['identifiant'] ? '   ' . ($eleve ? (ed_secondaire() ? 'Id. unique ' : 'NIU/Mat. ') : 'Mat. ') . $b['identifiant'] : ''))];
    }
    $lignes[] = [$b['type'] === 'autorisation' ? 'Période' : 'Date', $b['type'] === 'autorisation' && $b['date_fin'] && $b['date_fin'] !== $b['date_billet']
        ? 'du ' . $dfr($b['date_billet']) . ' au ' . $dfr($b['date_fin']) : $dfr($b['date_billet'])];
    $lignes[] = [$T['heure'], trim(($b['heure'] ?: '') . ($T['heure2'] !== '' && $b['heure2'] ? '  —  ' . $T['heure2'] . ' ' . $b['heure2'] : ''))];
    if ($T['personne'] !== '') $lignes[] = [$T['personne'], (string) $b['personne']];
    $lignes[] = ['Motif', (string) $b['motif']];
    $wl = 25;
    foreach ($lignes as [$lib, $val]) {
        $pdf->SetXY($x, $y);
        $pdf->SetFont('Arial', '', 7); $pdf->SetTextColor(90, 90, 90);
        $pdf->Cell($wl, 4.6, pdf_u($couper($lib, $wl - 1)), 0, 0, 'L');
        $pdf->SetFont('Arial', 'B', 7.5); $pdf->SetTextColor(0, 0, 0);
        $val = trim($val);
        if ($val === '') pdf_ligne_pointillee($pdf, $x + $wl, $y + 3.8, $x + $w, $y + 3.8);
        else $pdf->Cell($w - $wl, 4.6, pdf_u($couper($val, $w - $wl)), 0, 0, 'L');
        $y += 4.9;
    }

    // Signatures
    $ys = $y0 + $hc - 13;
    $pdf->SetFont('Arial', '', 6.5); $pdf->SetTextColor(90, 90, 90);
    $pdf->SetXY($x, $ys);
    $pdf->Cell($w / 2, 3.5, pdf_u('Le ' . $dfr(substr((string) $b['cree_le'], 0, 10)) . ', ' . lieu_edition_documents()), 0, 0, 'L');
    $pdf->Cell($w / 2, 3.5, pdf_u($partie === 'VOLET' ? ($eleve ? 'Visa du parent' : 'Visa de l\'intéressé(e)') : 'Émis par ' . $b['cree_par']), 0, 0, 'R');
    $pdf->SetFont('Arial', 'B', 7.5); $pdf->SetTextColor(0, 0, 0);
    $pdf->SetXY($x, $ys + 4);
    $pdf->Cell($w / 2, 4, pdf_u($couper($b['signataire'] ?: ed_titre_chef(), $w / 2)), 0, 0, 'L');

    // Signature numérique du chef (si le propriétaire l'a décidée pour les billets),
    // position réglable depuis l'aperçu, la même sur la souche et le volet.
    if (($_GET['signature'] ?? '0') === '1' && !$b['annule']) {
        signature_poser($pdf, signature_chemin('chef_etablissement'), 'billet', 'chef_etablissement', $x0, $y0, $wc, $hc,
            ['x_pct' => 32, 'y_pct' => 80, 'w_pct' => 16, 'h_pct' => null]);
    }

    if ($b['annule']) {
        $pdf->SetTextColor(200, 0, 0); $pdf->SetFont('Arial', 'B', 18);
        $pdf->SetXY($x0, $y0 + $hc / 2 - 4); $pdf->Cell($wc, 8, pdf_u('ANNULÉ'), 0, 0, 'C');
        $pdf->SetTextColor(0, 0, 0);
    }
};

// Traits de découpe : seulement autour des lignes utilisées, le reste reste blanc.
$decoupe = function (int $n) use ($pdf, $pw, $wc, $hc) {
    $pdf->SetDrawColor(150, 150, 150);
    pdf_ligne_pointillee($pdf, $wc, 2, $wc, $n * $hc - 2, 1.5, 1.2);
    for ($r = 1; $r <= $n && $r < BIL_PAR_PAGE; $r++) pdf_ligne_pointillee($pdf, 2, $r * $hc, $pw - 2, $r * $hc, 1.5, 1.2);
    $pdf->SetDrawColor(0, 0, 0);
};

foreach (array_chunk($billets, BIL_PAR_PAGE) as $page) {
    $pdf->AddPage();
    foreach ($page as $r => $b) {
        $billet($b, 0, $r * $hc, 'SOUCHE');
        $billet($b, $wc, $r * $hc, 'VOLET');
    }
    $decoupe(count($page));
}

$nom = count($billets) === 1 ? 'billet_' . $billets[0]['numero'] : 'billets_' . count($billets);
$pdf->Output('I', $nom . '.pdf');
