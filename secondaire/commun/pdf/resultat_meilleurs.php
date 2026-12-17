<?php
// ── PDF : Meilleurs élèves (palmarès de l'établissement, toutes classes) ──
// GET : annee, n, cols, align, dl (0|1), signature (0|1). Réservé à
// l'administration — voir secondaire/commun/pages/statistiques/resultat_annuel.php (onglet
// "Meilleurs élèves") et fonctions.php::calc_resultat_annuel_comp().
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../noyau/connexion.php';
require_once __DIR__ . '/../../../noyau/fonctions.php';
exiger_role(['ADMIN', 'PROVISEUR', 'FONDATEUR', 'CENSEUR']);

require_once __DIR__ . '/fpdf.php';
require_once __DIR__ . '/header_pdf.php';

$id_annee = (int)($_GET['annee'] ?? 0);
$n        = max(1, (int)($_GET['n'] ?? 10));
$cols     = explode(',', $_GET['cols'] ?? '');
$aligns   = explode(',', $_GET['align'] ?? '');
$dl       = ($_GET['dl'] ?? '0') === '1';

$etab  = get_etablissement();
$annee = db_one("SELECT * FROM annee_scolaire WHERE id=?", [$id_annee]) ?? ['libelle' => '—'];
bulletin_fixer_langue(0);   // toutes classes : en anglais pour une école anglophone (ou ?langue=en)

// Le Top N est TOUJOURS sélectionné au mérite d'abord (calc_resultat_annuel_comp
// renvoie déjà par moyenne annuelle décroissante, non-classables en fin) —
// aucun tri d'affichage ne change cette sélection, seul l'ordre d'un
// éventuel export "alpha" ré-ordonnerait l'itération ci-dessous (non
// applicable ici, le PDF n'a pas cette option, contrairement à l'écran).
$rows = array_slice(calc_resultat_annuel_comp($id_annee, 0), 0, $n);

$short_labels = [
    'no' => 'N°', 'niu' => bt('Identifiant unique', 'Unique ID'), 'nom' => bt('Nom et Prénoms', 'Names'), 'date' => bt('Date naiss.', 'Date of birth'),
    'lieu' => bt('Lieu naiss.', 'Place of birth'), 'sexe' => bt('Sexe', 'Sex'), 'classe' => bt('Classe', 'Class'),
    't1' => 'T1', 't2' => 'T2', 't3' => 'T3', 'abs' => bt('Abs.NJ(h)', 'Unj.Abs(h)'), 'moy_an' => bt('Moy.Ann.', 'Ann.Avg'),
    'rang' => bt('Rang', 'Rank'), 'decision' => bt('Décision', 'Decision'), 'classe_suiv' => bt('Cl. suivante', 'Next class'), 'obs' => bt('Notes', 'Remarks'),
];
$largeurs = [
    'no' => 8, 'niu' => 24, 'nom' => 40, 'date' => 20, 'lieu' => 24, 'sexe' => 10, 'classe' => 20,
    't1' => 15, 't2' => 15, 't3' => 15, 'abs' => 18, 'moy_an' => 17, 'rang' => 13,
    'decision' => 22, 'classe_suiv' => 22, 'obs' => 28,
];
$def_cols = colonnes_resultat_classe(true);
$sel = [];
foreach ($cols as $i => $k) {
    if (!isset($def_cols[$k])) continue;
    $al = in_array($aligns[$i] ?? '', ['L', 'C', 'R'], true) ? $aligns[$i] : 'L';
    $sel[$k] = [$short_labels[$k] ?? $def_cols[$k], $largeurs[$k] ?? 20, $al];
}
if (empty($sel)) {
    foreach ($def_cols as $k => $lbl) { $sel[$k] = [$short_labels[$k] ?? $lbl, $largeurs[$k] ?? 20, 'L']; }
}

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 15);
$pdf->AddPage();
$pw = $pdf->GetPageWidth();
$uw_tbl = $pw - 20;

pdf_filigrane($pdf, $etab, $pw, $pdf->GetPageHeight());
pdf_entete($pdf, $etab, $pw);
pdf_bandeau($pdf, "MEILLEURS ELEVES DE L'ETABLISSEMENT", 'SCHOOL HONOUR LIST', $pw);

$total = count($rows);
$nb_m  = count(array_filter($rows, fn($r) => $r['sexe'] === 'M'));
$nb_f  = $total - $nb_m;

$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(0, 5, pdf_u(bulletin_en() ? 'School year: ' . $annee['libelle'] . "    Top $n student(s) — all classes" : "Année scolaire : " . $annee['libelle'] . "    Top $n élève(s) — toutes classes confondues"), 0, 1, 'L');
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(0, 4.5, pdf_u(bulletin_en() ? "Total shown: $total student(s)   Boys: $nb_m   Girls: $nb_f" : "Total affiché : $total élève(s)   Garçons : $nb_m   Filles : $nb_f"), 0, 1, 'L');
$pdf->Ln(1);

$total_naturel = array_sum(array_map(fn($c) => $c[1], $sel));
$echelle = $total_naturel > 0 ? $uw_tbl / $total_naturel : 1;
foreach ($sel as $k => &$c) { $c[1] = floor($c[1] * $echelle * 10) / 10; }
unset($c);
$derniere_cle = array_key_last($sel);
$sel[$derniere_cle][1] += $uw_tbl - array_sum(array_map(fn($c) => $c[1], $sel));

$pdf->SetFillColor(30, 79, 216);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Arial', 'B', 7.5);
foreach ($sel as $col) { $pdf->Cell($col[1], 6, pdf_u($col[0]), 1, 0, 'C', true); }
$pdf->Ln();
$pdf->SetTextColor(0);

$fill = false; $no = 1;
foreach ($rows as $row) {
    $pdf->SetFillColor(253, 245, 224);
    $pdf->SetFont('Arial', '', 7);
    foreach ($sel as $k => $col) {
        $val = valeur_colonne_resultat($k, $row, $no);
        $pdf->Cell($col[1], 5.5, pdf_u($val), 'B', 0, $col[2], $fill);
    }
    $pdf->Ln(); $fill = !$fill; $no++;
}

$pdf->Ln(10);
if ($pdf->GetY() > $pdf->GetPageHeight() - 30) $pdf->AddPage();
$w_sign = $uw_tbl * 0.35;
$x_sign = $pw - 25 - $w_sign;
pdf_fait_a_bilingue($pdf, $x_sign, $w_sign, lieu_edition_documents($etab), 'R', 9);
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetX($x_sign);
$pdf->Cell($w_sign, 5, pdf_u(strtoupper(bt($etab['chef_etablissement'] ?? 'LE PROVISEUR', $etab['chef_etablissement_en'] ?? 'THE PRINCIPAL'))), 0, 1, 'R');

if (($_GET['signature'] ?? '0') === '1') {
    $sig_w = 24;
    $ph = $pdf->GetPageHeight();
    $sx = $x_sign + ($w_sign - $sig_w) / 2;
    $sy = $pdf->GetY() + 1;
    pdf_signature_appliquer($pdf, 'resultat_meilleurs', 'chef_etablissement', 0, 0, $pw, $ph, [
        'x_pct' => $sx / $pw * 100, 'y_pct' => $sy / $ph * 100, 'w_pct' => $sig_w / $pw * 100, 'h_pct' => null,
    ]);
}

$pdf->Output($dl ? 'D' : 'I', 'meilleurs_eleves_' . date('Ymd') . '.pdf');
