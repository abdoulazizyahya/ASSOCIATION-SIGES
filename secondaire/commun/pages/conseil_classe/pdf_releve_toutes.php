<?php
/**
 * RELEVE DE NOTES — TOUTES LES MATIERES d'une classe (16/12/2026) : une ligne
 * par élève, une colonne par matière, pour une séquence ou un trimestre.
 *   mode=vierge : cases vides, à remplir à la main ;
 *   mode=rempli : notes saisies (séquence) ou moyennes par matière (trimestre),
 *                 moyenne générale et rang — mêmes calculs que les bulletins.
 * Administration et professeur principal : toutes les matières de la classe.
 * Autre enseignant : seulement les matières qu'il y enseigne, sans moyenne
 * générale ni rang.
 * GET : classe, per (t<ID> trimestre | s<ID> séquence), mode, vides (0-40), dl (0|1).
 */
require_once __DIR__ . '/../../../../config/config.php';
require_once __DIR__ . '/../../../../noyau/connexion.php';
require_once __DIR__ . '/../../../../noyau/fonctions.php';
require_once __DIR__ . '/_releve_toutes_lib.php';
exiger_connexion();

$role     = role_connecte();
$is_admin = in_array($role, ['ADMIN', 'PROVISEUR', 'FONDATEUR', 'CENSEUR'], true) || $role === 'MEMBRE_ASSOCIATION';
$mat_ens  = sec_vue_enseignant() ? (int) get_matricule_ens_connecte() : 0;
if (!$is_admin && !$mat_ens) die('Accès non autorisé.');

$annee_act = get_annee_active();
$id_annee  = (int) ($annee_act['id'] ?? 0);
$val_annee = (string) ($annee_act['libelle'] ?? '');
$id_classe = (int) ($_GET['classe'] ?? 0);
$classe    = db_one("SELECT * FROM classe WHERE id=? AND archivee=0", [$id_classe]);
if (!$classe) die('Classe introuvable.');
$complet = $is_admin || (bool) db_val(
    "SELECT COUNT(*) FROM enseignat_principal WHERE matricule_ens=? AND IDClasses=? AND val_annee=?", [$mat_ens, $id_classe, $val_annee]);

$rempli   = ($_GET['mode'] ?? '') === 'rempli';
$vides    = max(0, min(40, (int) ($_GET['vides'] ?? 0)));
$periodes = rvt_periodes($id_annee);
$cle      = rvt_periode($periodes, (string) ($_GET['per'] ?? ''), $rempli, $id_classe);
if ($cle === '') die('Aucun trimestre pour cette année.');
$per = $periodes[$cle];
bulletin_fixer_langue($id_classe);   // section anglophone : document en anglais

// ── Matières (colonnes) ───────────────────────────────────────────────
$disciplines = db_all(
    "SELECT d.id_mat, d.coef, m.libelle AS matiere FROM discipline d
     JOIN matiere m ON m.id=d.id_mat AND m.actif=1
     WHERE d.IDClasses=? ORDER BY d.id_groupe, d.ordre" . sec_ordre_num() . ", m.libelle", [$id_classe]);
if (!$complet) {
    $siennes = array_map('intval', array_column(
        db_all("SELECT id_mat FROM dispenser WHERE IDClasses=? AND val_annee=? AND matricule_ens=?", [$id_classe, $val_annee, $mat_ens]), 'id_mat'));
    $disciplines = array_values(array_filter($disciplines, fn($d) => in_array((int) $d['id_mat'], $siennes, true)));
}
if (!$disciplines) die('Aucune matière accessible dans cette classe.');

$eleves = db_all(
    "SELECT e.id, e.nom, e.prenom, e.sexe, i.statut AS statut_insc FROM eleve e
     JOIN inscription i ON i.id_eleve=e.id AND i.id_classe=? AND i.id_annee=?
     WHERE e.statut='actif' ORDER BY e.nom, e.prenom", [$id_classe, $id_annee]);

// ── Notes : même moteur que les bulletins. Séquence : seules ses évaluations
// sont gardées. Chargé aussi pour un relevé vierge (matières des autres séries). ──
$d = pv_charger_donnees_comp($id_classe, $per['id_trim'], $id_annee);
if ($per['id_seq']) {
    $d['mats_avec_notes'] = [];
    foreach ($d['competences_par_mat'] as $id_mat => $unites) {
        $unites = array_values(array_filter($unites, fn($un) => (int) ($un['id_seq'] ?? 0) === $per['id_seq']));
        $d['competences_par_mat'][$id_mat] = $unites;
        foreach ($unites as $un) if (($d['notes_count'][(int) $un['id']] ?? 0) > 0) { $d['mats_avec_notes'][] = $id_mat; break; }
    }
    $d['nb_mats_avec_notes'] = count($d['mats_avec_notes']);
}
$notes = []; $moys = [];
if ($rempli) {
    foreach ($eleves as $el) {
        $eid = (int) $el['id'];
        foreach ($disciplines as $di) {
            $notes[$eid][(int) $di['id_mat']] = pv_moy_matiere_comp($eid, $d['competences_par_mat'][$di['id_mat']] ?? [], $d['notes_idx'], $d['notes_count'], $d['nb_inscrits']);
        }
        if (!$complet) continue;
        [$m, $classable] = pv_moy_generale_comp($eid, $d['disciplines'], $d['competences_par_mat'], $d['notes_idx'], $d['notes_count'],
            $d['nb_inscrits'], $d['mats_avec_notes'], $d['nb_mats_avec_notes'], $d['annules']);
        if ($classable && $m !== null) $moys[$eid] = $m;
    }
    arsort($moys);
}
$rangs = []; $r = 0;
foreach ($moys as $eid => $m) $rangs[$eid] = ++$r;
$stats_eleves = $eleves;
for ($i = 0; $i < $vides; $i++) $eleves[] = ['id' => 0, 'nom' => '', 'prenom' => '', 'sexe' => '', 'statut_insc' => ''];

// ── PDF (paysage) ─────────────────────────────────────────────────────
require_once __DIR__ . '/../../pdf/fpdf.php';
require_once __DIR__ . '/../../pdf/header_pdf.php';
require_once __DIR__ . '/../../pdf/pages_par_classe.php';
require_once __DIR__ . '/_releve_lib.php';
$etab = get_etablissement();
$pdf  = new FPDF_PagesParClasse('L', 'mm', 'A4');
$pdf->SetMargins(8, 8, 8);
$pdf->SetAutoPageBreak(false);
$pw = $pdf->GetPageWidth(); $ph = $pdf->GetPageHeight();
$ml = 8; $uw = $pw - 2 * $ml;

// Largeurs : les matières se partagent la place ; peu de matières = noms plus larges.
$w_no = 8; $w_sexe = 9; $w_moy = $complet ? 14 : 0; $w_rang = $complet ? 12 : 0;
$nb    = count($disciplines);
$fixes = $w_no + $w_sexe + $w_moy + $w_rang;
$w_nom = max(42, min(62, $uw - $fixes - 9 * $nb));
$w_sub = min(30, ($uw - $fixes - $w_nom) / $nb);
$w_nom = min(95, $uw - $fixes - $w_sub * $nb);
$h_row = $rempli ? 5.4 : 6.2;
$h_h1 = 28; $h_h2 = 5;
$f_note = $w_sub < 8 ? max(5.5, $w_sub * 0.85) : 7.5;

$titre_per = $per['id_seq'] ? mb_strtoupper($per['libelle']) . ' — ' . trimestre_titre($per['trim']) : trimestre_titre($per['trim']);

$entete_tableau = function () use ($pdf, $ml, $disciplines, $complet, $w_no, $w_nom, $w_sexe, $w_sub, $w_moy, $w_rang, $h_h1, $h_h2) {
    $pdf->SetFillColor(26, 60, 107); $pdf->SetTextColor(255, 255, 255); $pdf->SetDrawColor(0, 0, 0);
    $y = $pdf->GetY(); $x = $ml; $h = $h_h1 + $h_h2;
    $fixe = function (string $lib, float $w) use ($pdf, &$x, $y, $h) {
        $lib = pdf_u($lib);
        $pdf->SetFont('Arial', 'B', releve_taille_ajustee($pdf, $lib, 'B', $w - 1, 7.5, 5));
        $pdf->SetXY($x, $y); $pdf->Cell($w, $h, $lib, 1, 0, 'C', true);
        $x += $w;
    };
    $fixe('N°', $w_no); $fixe(bt('NOM ET PRENOMS', 'NAMES'), $w_nom); $fixe(bt('SEXE', 'SEX'), $w_sexe);
    foreach ($disciplines as $di) {
        $pdf->Rect($x, $y, $w_sub, $h_h1, 'DF');
        releve_nom_matiere_vertical($pdf, $x, $y, $w_sub, $h_h1, pdf_u($di['matiere']));
        $pdf->SetXY($x, $y + $h_h1); $pdf->SetFont('Arial', 'B', 7);
        $pdf->Cell($w_sub, $h_h2, (string) $di['coef'], 1, 0, 'C', true);
        $x += $w_sub;
    }
    if ($complet) { $fixe(bt('MOY /20', 'AVG /20'), $w_moy); $fixe(bt('RANG', 'RANK'), $w_rang); }
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetXY($ml, $y + $h);
};

$pdf->nouvelleClasse();
$pdf->AddPage();
pdf_filigrane($pdf, $etab, $pw, $ph);
pdf_entete($pdf, $etab, $pw, $ml);
pdf_bandeau($pdf, 'RELEVE DE NOTES — ' . $titre_per, 'GRADE REPORT', $pw, $ml);
$y0 = $pdf->GetY();
pdf_tableau_effectifs($pdf, pdf_effectifs_classe($stats_eleves), $ml + $uw - 36, $y0);
$pdf->SetXY($ml, $y0 + 3);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(110, 5, pdf_u(bt('CLASSE : ', 'CLASS: ') . $classe['designation']), 0, 0, 'L');
$pdf->Cell(110, 5, pdf_u(bt('ANNEE SCOLAIRE : ', 'SCHOOL YEAR: ') . $val_annee), 0, 0, 'L');
$pdf->SetXY($ml, $y0 + 13);
$entete_tableau();

$nouvelle_page = function () use ($pdf, $val_annee, $pw, $ph, $ml, $etab) {
    pdf_pied_par_classe($pdf, $val_annee, $pw, $ph, $ml);
    $pdf->AddPage();
    pdf_filigrane($pdf, $etab, $pw, $ph);
    $pdf->SetXY($ml, $ml);
};
$fmt = fn(?float $v): string => $v === null ? '' : number_format($v, 2, ',', '');
foreach ($eleves as $n => $el) {
    if ($pdf->GetY() + $h_row > $ph - 10) { $nouvelle_page(); $entete_tableau(); }
    $eid = (int) $el['id'];
    $y = $pdf->GetY(); $x = $ml;
    $pdf->SetFont('Arial', '', 7.5);
    $pdf->SetXY($x, $y); $pdf->Cell($w_no, $h_row, (string) ($n + 1), 1, 0, 'C'); $x += $w_no;
    $nom = pdf_u(trim(mb_strtoupper((string) $el['nom']) . ' ' . ($el['prenom'] ?? '')));
    $red = pdf_est_redoublant($el);
    $pdf->SetFont('Arial', '', releve_taille_ajustee($pdf, $nom, '', $w_nom - ($red ? 6 : 2), 7.5, 5));
    pdf_cellule_nom($pdf, $x, $y, $w_nom, $h_row, $nom, $red); $x += $w_nom;
    $pdf->SetFont('Arial', '', 7.5);
    $pdf->SetXY($x, $y); $pdf->Cell($w_sexe, $h_row, strtoupper(substr((string) $el['sexe'], 0, 1)), 1, 0, 'C');
    $pdf->SetFont('Arial', '', $f_note);
    foreach ($disciplines as $di) {
        $id_mat = (int) $di['id_mat'];
        $hors = $eid && sec_hors_serie($eid, $id_mat);   // classe mixte : matière d'une autre série
        if ($hors) $pdf->SetFillColor(222, 222, 222);
        $pdf->Cell($w_sub, $h_row, $hors ? '' : $fmt($notes[$eid][$id_mat] ?? null), 1, 0, 'C', $hors);
    }
    if ($complet) {
        $pdf->SetFont('Arial', 'B', 7.5);
        $pdf->Cell($w_moy, $h_row, $fmt($moys[$eid] ?? null), 1, 0, 'C');
        $pdf->Cell($w_rang, $h_row, isset($rangs[$eid]) ? pdf_u($rangs[$eid] . rang_suffixe($rangs[$eid])) : '', 1, 0, 'C');
    }
    $pdf->SetXY($ml, $y + $h_row);
}
if (!$eleves) { $pdf->SetFont('Arial', 'I', 8); $pdf->Cell($uw, 8, pdf_u(bt('Aucun élève inscrit.', 'No student enrolled.')), 1, 1, 'C'); }

if ($rempli) {
    if ($pdf->GetY() + 6 > $ph - 10) $nouvelle_page();
    $pdf->Ln(1); $pdf->SetFont('Arial', 'I', 7);
    $pdf->Cell($uw, 4, pdf_u(bt(
        'Case vide : pas de note. Absence non justifiée : 0 dès que la moitié de la classe a une note (même règle que les bulletins).',
        'Empty cell: no mark. Unjustified absence: 0 once half the class has a mark (same rule as the report cards).')), 0, 1, 'L');
}
pdf_pied_par_classe($pdf, $val_annee, $pw, $ph, $ml);

$suffixe = preg_replace('/\W+/u', '_', $classe['designation'] . '_' . $per['libelle']);
$pdf->Output(($_GET['dl'] ?? '0') === '1' ? 'D' : 'I', 'releve_' . ($rempli ? 'rempli' : 'vierge') . '_toutes_matieres_' . $suffixe . '.pdf');
