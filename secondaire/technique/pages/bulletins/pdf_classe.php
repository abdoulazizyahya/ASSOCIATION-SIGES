<?php
/**
 * PDF de tous les bulletins d'une classe (un élève par page)
 * GET : classe, trim|seq, annee, ordre (alpha|merite), dl (0|1)
 */
require_once __DIR__ . '/../../../../config/config.php';
require_once __DIR__ . '/../../../../noyau/connexion.php';
require_once __DIR__ . '/../../../../noyau/fonctions.php';
// Technique ANGLOPHONE (12/12/2026) : même bulletin par matière que le général
// (anglais à gauche, présentation commune, B.P. / adresse / e-mail) — même
// requête, mêmes données (discipline, notes par séquence).
if (langue_enseignement_courante() === 'anglophone') {
    header('Location: ' . APP_URL . '/secondaire/general/pages/bulletins_matieres/pdf_classe.php' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''), true, 302);
    exit;
}
exiger_connexion();
bulletin_fixer_langue((int) ($_GET['classe'] ?? 0));   // section anglophone : anglais / traduction française

function uc(string $s): string {
	//return utf8_decode($s);
	if (ar_contient($s)) return $s;   // arabe : gardé en UTF-8, dessiné par PdfTexteArabe
	return mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
}

// Incruste la photo de l'élève au centre de l'image QR déjà générée (demande
// explicite) — voir secondaire/technique/pages/bulletins/pdf.php pour le jumeau
// (qr_incruster_photo(), même logique).
function qr_incruster_photo_c($qr_img, string $photo_path): void {
    if ($photo_path === '' || !is_file($photo_path)) return;
    $photo = @imagecreatefromstring(file_get_contents($photo_path));
    if (!$photo) return;

    $w = imagesx($qr_img); $h = imagesy($qr_img);
    $logo_size = (int)round($w * 0.22);
    $pad = (int)round($w * 0.012);
    $box = $logo_size + $pad * 2;
    $bx = (int)(($w - $box) / 2);
    $by = (int)(($h - $box) / 2);

    $blanc = imagecolorallocate($qr_img, 255, 255, 255);
    imagefilledrectangle($qr_img, $bx, $by, $bx + $box - 1, $by + $box - 1, $blanc);

    $pw = imagesx($photo); $ph = imagesy($photo);
    $cote = min($pw, $ph);
    $sx = (int)(($pw - $cote) / 2); $sy = (int)(($ph - $cote) / 2);
    imagecopyresampled($qr_img, $photo, $bx + $pad, $by + $pad, $sx, $sy, $logo_size, $logo_size, $cote, $cote);
}

// Ajuste un texte à une largeur de cellule donnée : réduit d'abord la taille
// de police par petits pas (jamais en dessous de $taille_min), puis, si ça
// ne suffit toujours pas, tronque mot par mot depuis la fin (jamais au
// milieu d'un mot) en ajoutant une ellipse. Retourne [taille_a_utiliser,
// texte_final] — à l'appelant de faire SetFont() avec la taille retournée
// avant d'écrire la cellule. Voir secondaire/technique/pages/bulletins/pdf.php pour le jumeau de
// cette fonction (même logique, gardées séparées car chaque fichier a sa
// propre fonction d'encodage : u() ici s'appelle uc()).
function fpdf_texte_ajuste_c(FPDF $pdf, string $texte, float $largeur_max, float $taille_max, float $taille_min = 4.0): array {
    $marge = 1.2;
    $tient = function (string $t) use ($pdf, $largeur_max, $marge): bool {
        return $pdf->GetStringWidth(uc($t)) <= $largeur_max - $marge;
    };

    $taille = $taille_max;
    $pdf->SetFont('Arial', '', $taille);
    while ($taille > $taille_min && !$tient($texte)) {
        $taille -= 0.25;
        $pdf->SetFont('Arial', '', $taille);
    }
    if (!$tient($texte)) {
        $mots = explode(' ', $texte);
        while (count($mots) > 1 && !$tient(implode(' ', $mots) . '…')) {
            array_pop($mots);
        }
        $texte = implode(' ', $mots);
        while (mb_strlen($texte) > 1 && !$tient($texte . '…')) {
            $texte = mb_substr($texte, 0, -1);
        }
        $texte .= '…';
    }
    return [$taille, $texte];
}

// Case à cocher façon PV (voir secondaire/technique/pages/bulletins/pdf.php pour le jumeau).
function checkbox_ltm_c(FPDF $pdf, float $x, float $y, bool $checked, float $s = 3): void {
    $pdf->SetDrawColor(0, 0, 0);
    $pdf->Rect($x, $y, $s, $s);
    if ($checked) {
        $pdf->SetLineWidth(0.35);
        $pdf->Line($x + 0.4, $y + 0.4, $x + $s - 0.4, $y + $s - 0.4);
        $pdf->Line($x + $s - 0.4, $y + 0.4, $x + 0.4, $y + $s - 0.4);
        $pdf->SetLineWidth(0.2);
    }
}

// Dessine un rang avec le "e" ordinal en exposant (demande explicite) —
// voir secondaire/technique/pages/bulletins/pdf.php pour le jumeau (cell_rang(), même logique).
function cell_rang_c(FPDF $pdf, float $w, float $h, ?int $rang, string $suffixe, int $border, string $align, float $taille, bool $bold = true): void {
    $x = $pdf->GetX(); $y = $pdf->GetY();
    $style = $bold ? 'B' : '';
    if ($border) { $pdf->Rect($x, $y, $w, $h); }
    if ($rang === null) {
        $pdf->SetFont('Arial', $style, $taille);
        $pdf->SetXY($x, $y);
        $pdf->Cell($w, $h, '-', 0, 0, $align);
        $pdf->SetXY($x + $w, $y);
        return;
    }

    $part1 = (string)$rang;
    $taille_e = round($taille * 0.62, 2);
    $pdf->SetFont('Arial', $style, $taille);
    $w1 = $pdf->GetStringWidth($part1);
    $w2 = $pdf->GetStringWidth(uc($suffixe));
    $pdf->SetFont('Arial', $style, $taille_e);
    $ord = rang_suffixe((int) $rang);
    $we = $pdf->GetStringWidth($ord);
    $total = $w1 + $we + $w2;
    if ($align === 'C')     { $x0 = $x + ($w - $total) / 2; }
    elseif ($align === 'R') { $x0 = $x + $w - $total - 1.2; }
    else                    { $x0 = $x + 1.2; }

    $pdf->SetFont('Arial', $style, $taille);
    $pdf->SetXY($x0, $y);
    $pdf->Cell($w1, $h, $part1, 0, 0, 'L');

    $raise = $taille * 0.12;
    $pdf->SetXY($x0 + $w1, $y - $raise);
    $pdf->SetFont('Arial', $style, $taille_e);
    $pdf->Cell($we, $h, $ord, 0, 0, 'L');

    $pdf->SetXY($x0 + $w1 + $we, $y);
    $pdf->SetFont('Arial', $style, $taille);
    $pdf->Cell($w2, $h, uc($suffixe), 0, 0, 'L');

    $pdf->SetXY($x + $w, $y);
}

// Réduit par petits pas la taille de police d'un texte (dans le style donné)
// jusqu'à ce qu'il tienne dans $largeur_max — voir secondaire/technique/pages/bulletins/pdf.php
// pour le jumeau (cell2l_taille_ajustee(), même logique).
function cell2l_taille_ajustee_c(FPDF $pdf, string $texte, string $style, float $largeur_max, float $taille_max, float $taille_min): float {
    $taille = $taille_max;
    $pdf->SetFont('Arial', $style, $taille);
    while ($taille > $taille_min && $pdf->GetStringWidth(uc($texte)) > $largeur_max) {
        $taille -= 0.25;
        $pdf->SetFont('Arial', $style, $taille);
    }
    return $taille;
}

// Cellule à 2 lignes bilingue FR (gras) / EN (italique) — voir
// secondaire/technique/pages/bulletins/pdf.php pour le jumeau (cell2l(), même logique).
// $taille_fr/$taille_en sont des MAXIMUMS (demande explicite) — réduits
// automatiquement si besoin par cell2l_taille_ajustee_c().
function cell2l_c(FPDF $pdf, float $w, float $h, string $fr, string $en, string $align = 'L', bool $fill = false, float $taille_fr = 6, float $taille_en = 4.3, ?array $fill_color = null, bool $tight = false): void {
    [$fr, $en] = bl($fr, $en);   // section anglophone : l'anglais à la place du français
    $fill_color ??= couleur_pdf('bandeau_section');
    $x = $pdf->GetX(); $y = $pdf->GetY();
    if ($fill) { $pdf->SetFillColor($fill_color[0], $fill_color[1], $fill_color[2]); $pdf->Rect($x, $y, $w, $h, 'F'); }
    $pdf->Rect($x, $y, $w, $h);
    $dispo = $w - 2.4;
    if ($en === '') {
        $taille_fr = cell2l_taille_ajustee_c($pdf, $fr, 'B', $dispo, $taille_fr, 5.5);
        $pdf->SetFont('Arial', 'B', $taille_fr);
        $pdf->SetXY($x + 0.8, $y);
        $pdf->Cell($w - 1.2, $h, uc($fr), 0, 0, $align);
    } else {
        $taille_fr = cell2l_taille_ajustee_c($pdf, $fr, 'B', $dispo, $taille_fr, 5.5);
        $taille_en = cell2l_taille_ajustee_c($pdf, $en, 'I', $dispo, $taille_en, 4.5);
        // Interligne FR/EN resserré (demande explicite) — voir
        // secondaire/technique/pages/bulletins/pdf.php pour le jumeau (même logique). $tight :
        // répartition stricte 50/50 sans décalage haut (case identification
        // élève, FR/EN de même taille, demande explicite).
        if ($tight) {
            [$y_fr, $h_fr, $y_en, $h_en] = [$y, $h * 0.5, $y + $h * 0.5, $h * 0.5];
        } else {
            [$y_fr, $h_fr, $y_en, $h_en] = [$y + $h * 0.02, $h * 0.52, $y + $h * 0.54, $h * 0.44];
        }
        $pdf->SetFont('Arial', 'B', $taille_fr);
        $pdf->SetXY($x + 0.8, $y_fr);
        $pdf->Cell($w - 1.2, $h_fr, uc($fr), 0, 0, $align);
        $pdf->SetFont('Arial', 'I', $taille_en);
        $pdf->SetXY($x + 0.8, $y_en);
        $pdf->Cell($w - 1.2, $h_en, uc($en), 0, 0, $align);
    }
    $pdf->SetXY($x + $w, $y);
}

// Libellé abrégé harmonisé d'une séquence — voir secondaire/technique/pages/bulletins/pdf.php pour
// le jumeau (libelle_seq_court(), même logique, utilisé aussi bien dans
// l'en-tête du tableau de notes que dans la ligne "Rappel" — demande
// explicite d'harmonisation).
function libelle_seq_court_c(?array $s): string {
    if (!$s) return '';
    $mot = (stripos($s['libelle'] ?? '', 'valuation') !== false) ? 'EVAL' : 'SEQ';
    if (bulletin_ar()) return ($mot === 'EVAL' ? 'التقويم ' : 'المرحلة ') . (int)$s['ordre'];
    return bulletin_en() ? $mot . ' ' . (int)$s['ordre'] : (int)$s['ordre'] . 'e ' . $mot;   // 1e SEQ / SEQ 1
}

$role     = role_connecte();
$is_admin = in_array($role, ['SUPERADMIN', 'ADMIN', 'PROVISEUR', 'CENSEUR']);
$is_ens   = sec_vue_enseignant();   // ENSEIGNANT, ou SG qui a des cours (17/10/2026)
$mat_ens  = $is_ens ? get_matricule_ens_connecte() : null;

if (!$is_admin && !$is_ens) die('Acces non autorise.');

$id_classe = (int)($_GET['classe'] ?? 0);
$id_trim   = (int)($_GET['trim']   ?? 0);
$id_seq    = (int)($_GET['seq']    ?? 0);
$id_annee  = (int)($_GET['annee']  ?? 0);
$ordre     = in_array($_GET['ordre'] ?? '', ['alpha', 'merite']) ? $_GET['ordre'] : 'alpha';
$dl        = ($_GET['dl'] ?? '0') === '1';

if (!$id_classe) die('Classe manquante.');
if (!$id_trim && !$id_seq) die('Periode manquante.');

$annee_act = get_annee_active();
$val_annee = $annee_act['libelle'] ?? '';

// Sécurité PP
if ($is_ens && $mat_ens) {
    $ok = db_val(
        "SELECT COUNT(*) FROM enseignat_principal WHERE matricule_ens=? AND IDClasses=? AND val_annee=?",
        [$mat_ens, $id_classe, $val_annee]
    );
    if (!$ok) die('Acces refuse.');
}

// Élèves de la classe
// e.* (au lieu de e.id, e.nom, e.prenom) : la boucle de génération plus bas
// réutilise directement cette ligne comme "$eleve" au lieu de la recharger
// par un SELECT * FROM eleve WHERE id=? à CHAQUE élève (N requêtes en trop —
// mesuré : 94 requêtes identiques pour une classe de 94, voir audit N+1).
$eleves = db_all(
    "SELECT e.* FROM eleve e
     JOIN inscription i ON i.id_eleve=e.id AND i.id_classe=? AND i.id_annee=?
     WHERE e.statut='actif' ORDER BY e.nom, e.prenom",
    [$id_classe, $id_annee]
);
if (empty($eleves)) die('Aucun eleve dans cette classe.');

// Séquences
$is_seq_mode = ($id_seq > 0 && !$id_trim);
if ($is_seq_mode) {
    $seq_ref    = db_one("SELECT s.*, t.libelle AS trimestre, t.id AS id_trim FROM sequence s JOIN trimestre t ON t.id=s.id_trim WHERE s.id=?", [$id_seq]);
    $id_trim    = (int)($seq_ref['id_trim'] ?? 0);
    $seqs_trim  = [$seq_ref];
    // Même format que secondaire/technique/pages/bulletins/pdf.php (demande explicite d'harmonisation) —
    // le mot "BULLETIN SCOLAIRE DU " est déjà ajouté par le titre plus bas.
    $titre_bull = ($seq_ref['trimestre'] ?? '') . ' - ' . ($seq_ref['libelle'] ?? '');
} else {
    $trim_info  = db_one("SELECT * FROM trimestre WHERE id=?", [$id_trim]);
    $seqs_trim  = db_all("SELECT s.*, t.libelle AS trimestre FROM sequence s JOIN trimestre t ON t.id=s.id_trim WHERE s.id_trim=? ORDER BY s.ordre", [$id_trim]);
    $titre_bull = mb_strtoupper($trim_info['libelle'] ?? '');
}
$nb_seqs = count($seqs_trim);
$seq_ids = array_column($seqs_trim, 'id');
$in_ph_s = $nb_seqs > 0 ? implode(',', array_fill(0, $nb_seqs, '?')) : '0';

require_once __DIR__ . '/../../../commun/pdf/fpdf.php';
require_once __DIR__ . '/../../../commun/pdf/header_pdf.php'; // pour pdf_filigrane()
require_once __DIR__ . '/../../../../bd/lib/pdf_arabe.php';   // bulletin en arabe (école islamique, 12/12/2026)

// Sous-classe FPDF ajoutant les rectangles à coins arrondis (cadre de page,
// bandeau du titre) — voir secondaire/technique/pages/bulletins/pdf.php pour le jumeau (même
// classe, dupliquée ici car ce fichier n'inclut pas l'autre), nécessaire pour
// que les deux bulletins (individuel et par classe) aient exactement la même
// forme (demande explicite). Déclarée après le require de fpdf.php : une
// classe qui hérite d'une classe non encore chargée provoque une erreur fatale.
class PDF_LTM_C extends FPDF
{
    use PdfTexteArabe;   // texte arabe (bulletin arabe des écoles islamiques)

    function RoundedRect($x, $y, $w, $h, $r, $style = '')
    {
        $k = $this->k;
        $hp = $this->h;
        if ($style === 'F') { $op = 'f'; }
        elseif ($style === 'FD' || $style === 'DF') { $op = 'B'; }
        else { $op = 'S'; }
        $myArc = 4 / 3 * (sqrt(2) - 1);
        $this->_out(sprintf('%.2F %.2F m', ($x + $r) * $k, ($hp - $y) * $k));
        $xc = $x + $w - $r; $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - $y) * $k));
        $this->_arcLTM($xc + $r * $myArc, $yc - $r, $xc + $r, $yc - $r * $myArc, $xc + $r, $yc);
        $xc = $x + $w - $r; $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', ($x + $w) * $k, ($hp - $yc) * $k));
        $this->_arcLTM($xc + $r, $yc + $r * $myArc, $xc + $r * $myArc, $yc + $r, $xc, $yc + $r);
        $xc = $x + $r; $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - ($y + $h)) * $k));
        $this->_arcLTM($xc - $r * $myArc, $yc + $r, $xc - $r, $yc + $r * $myArc, $xc - $r, $yc);
        $xc = $x + $r; $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $x * $k, ($hp - $yc) * $k));
        $this->_arcLTM($xc - $r, $yc - $r * $myArc, $xc - $r * $myArc, $yc - $r, $xc, $yc - $r);
        $this->_out($op);
    }

    private function _arcLTM($x1, $y1, $x2, $y2, $x3, $y3)
    {
        $h = $this->h;
        $this->_out(sprintf(
            '%.2F %.2F %.2F %.2F %.2F %.2F c ',
            $x1 * $this->k, ($h - $y1) * $this->k,
            $x2 * $this->k, ($h - $y2) * $this->k,
            $x3 * $this->k, ($h - $y3) * $this->k
        ));
    }
}

$etab = get_etablissement();

// Données communes de la classe
$disciplines = db_all(
    "SELECT d.id_mat, d.coef, d.ordre, m.libelle AS matiere, m.libelle_en AS matiere_en,
            g.libelle_groupe_comp AS groupe_lib, d.id_groupe,
            " . (db_colonne_existe('matiere', 'libelle_ar') ? "m.libelle_ar AS matiere_ar, g.libelle_ar AS groupe_ar," : '') . "
            TRIM(CONCAT(e.nom_ens,' ',COALESCE(e.prenom_ens,''))) AS enseignant
     FROM discipline d JOIN matiere m ON m.id=d.id_mat AND m.actif=1
     LEFT JOIN groupe g ON g.id_groupe_comp=d.id_groupe
     LEFT JOIN dispenser disp ON disp.id_mat=d.id_mat AND disp.IDClasses=d.IDClasses AND disp.val_annee=?
     LEFT JOIN enseignant e ON e.matricule_ens=" . sec_sql_enseignant_trimestre($val_annee, (int) db_val("SELECT ordre FROM trimestre WHERE id=?", [(int) $id_trim])) . "   -- enseignant DE CE TRIMESTRE (remplacements, v22)
     WHERE d.IDClasses=? ORDER BY " . sec_tri_disciplines() . ", m.libelle",
    [$val_annee, $id_classe]
);

$pp = db_one(
    "SELECT e.nom_ens, e.prenom_ens FROM enseignat_principal ep JOIN enseignant e ON e.matricule_ens=ep.matricule_ens WHERE ep.IDClasses=? AND ep.val_annee=? LIMIT 1",
    [$id_classe, $val_annee]
);
$nom_pp = $pp ? trim($pp['nom_ens'] . ' ' . ($pp['prenom_ens'] ?? '')) : '-';

$all_enrolled = db_all(
    "SELECT el.id FROM eleve el JOIN inscription i ON i.id_eleve=el.id AND i.id_classe=? AND i.id_annee=? WHERE el.statut='actif'",
    [$id_classe, $id_annee]
);
$enrolled_ids = array_column($all_enrolled, 'id');
$nb_inscrits  = count($enrolled_ids);
sec_series_charger($id_classe, $id_annee); // classe mixte : matières par série

// Notes brutes
$all_notes_raw = [];
if ($nb_seqs > 0) {
    $params_n = array_merge([$id_annee, $id_classe], $seq_ids);
    $all_notes_raw = db_all(
        "SELECT n.id_eleve, n.id_matiere, n.id_seq, n.valeur
         FROM note n
         JOIN inscription i ON i.id_eleve=n.id_eleve AND i.id_annee=? AND i.id_classe=?
         JOIN eleve el ON el.id=n.id_eleve AND el.statut='actif'
         WHERE n.id_seq IN ($in_ph_s)",
        $params_n
    );
}
$notes_idx = [];
foreach ($all_notes_raw as $row) {
    $notes_idx[(int)$row['id_eleve']][(int)$row['id_matiere']][(int)$row['id_seq']] = (float)$row['valeur'];
}

// Absences justifiées
$abs_just = [];
if ($nb_seqs > 0) {
    $all_abs = db_all(
        "SELECT id_eleve, id_matiere, id_seq FROM absence_justifiee WHERE id_seq IN ($in_ph_s) AND justifie=1",
        $seq_ids
    );
    foreach ($all_abs as $row) {
        $abs_just[(int)$row['id_eleve']][(int)$row['id_matiere']][(int)$row['id_seq']] = 1;
    }
}

// Nombre de notes par (matière, seq)
$notes_count = [];
foreach ($all_notes_raw as $row) {
    $m = (int)$row['id_matiere']; $s = (int)$row['id_seq'];
    $notes_count[$m][$s] = ($notes_count[$m][$s] ?? 0) + 1;
}

// Note effective (eid, mat, seq)
function note_eff_c(int $eid, int $id_mat, int $sid, array $ni, array $aj, array $nc, int $nb_ins): array {
    if (sec_hors_serie($eid, $id_mat)) return [null, true]; // classe mixte : matière d'une autre série
    if (isset($ni[$eid][$id_mat][$sid])) return [$ni[$eid][$id_mat][$sid], false];
    if (isset($aj[$eid][$id_mat][$sid])) return [null, true];
    $cnt = $nc[$id_mat][$sid] ?? 0;
    $nb_ins = sec_effectif_groupe($eid, $id_mat, $nb_ins); // classe mixte : effectif du groupe
    if ($nb_ins > 0 && $cnt >= ceil($nb_ins / 2)) return [0.0, false];
    return [null, false];
}

// Moyenne matière pour un élève
function mat_avg_c(int $eid, int $id_mat, array $seq_ids, array $ni, array $aj, array $nc, int $nb_ins): ?float {
    $tot = 0; $cnt = 0;
    foreach ($seq_ids as $sid) {
        [$v, $ex] = note_eff_c($eid, $id_mat, $sid, $ni, $aj, $nc, $nb_ins);
        if ($ex) continue;
        if ($v !== null) { $tot += $v; $cnt++; }
    }
    return $cnt > 0 ? $tot / $cnt : null;
}

// Matières avec notes (pour seuil classement)
$mats_avec_notes = [];
foreach ($disciplines as $d) {
    foreach ($seq_ids as $sid) {
        if (($notes_count[$d['id_mat']][$sid] ?? 0) > 0) { $mats_avec_notes[] = $d['id_mat']; break; }
    }
}
$nb_man = count($mats_avec_notes);




function checkbox_ltm(FPDF $pdf, float $x, float $y, bool $checked, float $s = 3): void {
    $pdf->SetDrawColor(0, 0, 0);
    $pdf->Rect($x, $y, $s, $s);
    if ($checked) {
        $pdf->SetLineWidth(0.35);
        $pdf->Line($x + 0.4, $y + 0.4, $x + $s - 0.4, $y + $s - 0.4);
        $pdf->Line($x + $s - 0.4, $y + 0.4, $x + 0.4, $y + $s - 0.4);
        $pdf->SetLineWidth(0.2);
    }
}

function moy_eleve_c(int $eid, array $discs, array $sq, array $ni, array $aj, array $nc, int $nb_ins, array $man, int $nman): array {
    $tot = 0; $coef = 0; $nd = 0;
    foreach ($discs as $d) {
        if (!in_array($d['id_mat'], $man)) continue;
        if (sec_hors_serie($eid, (int)$d['id_mat'])) { $nman--; continue; } // classe mixte
        $avg = mat_avg_c($eid, $d['id_mat'], $sq, $ni, $aj, $nc, $nb_ins);
        if ($avg !== null) { $tot += $avg * $d['coef']; $coef += $d['coef']; $nd++; }
    }
    $moy = $coef > 0 ? $tot / $coef : null;
    $ok  = $nman > 0 && $nd >= ceil($nman / 2);
    return [$moy, $ok, $coef];
}

// Moyennes classe
$all_moys = [];
foreach ($enrolled_ids as $eid) {
    [$m, $ok] = moy_eleve_c($eid, $disciplines, $seq_ids, $notes_idx, $abs_just, $notes_count, $nb_inscrits, $mats_avec_notes, $nb_man);
    if ($ok && $m !== null) $all_moys[$eid] = $m;
}
arsort($all_moys);
$moy_premier    = !empty($all_moys) ? max($all_moys) : null;
$moy_dernier    = !empty($all_moys) ? min($all_moys) : null;
$moy_classe_all = !empty($all_moys) ? array_sum($all_moys) / count($all_moys) : null;
$nb_classes_c   = count($all_moys);
$nb_admis       = count(array_filter($all_moys, fn($m) => $m >= 10));
$taux_reussite  = $nb_classes_c > 0 ? round($nb_admis / $nb_classes_c * 100, 2) : 0;

// Tri par mérite
if ($ordre === 'merite') {
    usort($eleves, function ($a, $b) use ($all_moys) {
        $ma = $all_moys[$a['id']] ?? 0;
        $mb = $all_moys[$b['id']] ?? 0;
        return $mb <=> $ma;
    });
}

// Stats par matière
$mat_stats = [];
foreach ($disciplines as $d) {
    $avgs = [];
    foreach ($enrolled_ids as $eid) {
        $avg = mat_avg_c($eid, $d['id_mat'], $seq_ids, $notes_idx, $abs_just, $notes_count, $nb_inscrits);
        if ($avg !== null) $avgs[] = $avg;
    }
    rsort($avgs);
    $mat_stats[$d['id_mat']] = empty($avgs)
        ? ['min' => null, 'avg' => null, 'max' => null, 'avgs_sorted' => []]
        : ['min' => min($avgs), 'avg' => array_sum($avgs) / count($avgs), 'max' => max($avgs), 'avgs_sorted' => $avgs];
}

// Grouper disciplines
$grouped = [];
$disciplines = sec_bulletin_regrouper($disciplines, (int) $id_classe);   // par groupe ou par catégorie (Paramètres, 30/11/2026)
foreach ($disciplines as $d) $grouped[$d['groupe_lib']][] = $d;
$ordre_g = ['ENSEIGNEMENT GÉNÉRAL', 'ENSEIGNEMENT PROFESSIONNEL', 'AUTRES ENSEIGNEMENTS'];
$g_tries = [];
foreach ($ordre_g as $gl) {
    foreach ($grouped as $k => $v) {
        if (stripos($k, str_replace('ENSEIGNEMENT ', '', $gl)) !== false || $k === $gl) {
            $g_tries[$k] = $v; break;
        }
    }
}
foreach ($grouped as $k => $v) if (!isset($g_tries[$k])) $g_tries[$k] = $v;

// Helpers
$fmt = function (?float $v): string {
    if ($v === null) return '';
    $s = rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
    // Zéro de tête sur la partie entière (demande explicite) : "4" -> "04",
    // "8.75" -> "08.75" — appliqué à toutes les notes/NxC/moyennes du bulletin,
    // identique à secondaire/technique/pages/bulletins/pdf.php (fmt_note_b()).
    [$int, $dec] = array_pad(explode('.', $s, 2), 2, null);
    $int = str_pad($int, 2, '0', STR_PAD_LEFT);
    return $dec !== null ? "$int.$dec" : $int;
};
// Texte complet, jamais abrégé/coupé (cohérent avec secondaire/technique/pages/bulletins/pdf.php) :
// la largeur de cMEN a été vérifiée pour accueillir ces libellés sur 2 lignes.
$mention_mat = fn(?float $a): string => $a === null ? '' : (bulletin_en() ? mention_mat_en($a) : (bulletin_ar() ? mention_mat_ar($a) : null)) ?? ($a >= 14 ? "Compétences TB\nacquises" : ($a >= 12 ? "Compétences\nbien acquises" : ($a >= 10 ? "Compétences\nacquises" : "Compétences\nnon acquises")));
$lettre_grp  = fn(?float $a): string => $a === null ? '' : ($a >= 16 ? 'A' : ($a >= 14 ? 'B' : ($a >= 12 ? 'C+' : ($a >= 10 ? 'C' : ($a >= 8 ? 'D' : 'E')))));
$mention_gen = fn(?float $a): string => $a === null ? '' : mention_appreciation($a);   // grille d'appréciation (12/12/2026)
$rang_eleve  = function (float $avg, array $sorted): int { $r = 1; foreach ($sorted as $a) { if ($a > $avg) $r++; else break; } return $r; };

// Constantes mise en page
$ml = 8; $mr = 8;
$h_bas = 7;
// cMEN réduite au profit de cENS (demande explicite) — vérifié : tient toujours.
$cD   = 52; $cCF = 9; $cNXC = 13; $cRG = 9; $cMEN = 22; $cMIN = 9; $cMOY = 9; $cMAX = 9;
if ($is_seq_mode) {
    $cNOT = 15;
    $cENS = 194 - $cD - $cNOT - $cCF - $cNXC - $cRG - $cMEN - $cMIN - $cMOY - $cMAX; // 43
} else {
    // cENS absorbe toujours exactement le reste (pas de plancher forcé sur
    // cENS seul) : cEval rétrécit si besoin pour que la ligne ne dépasse
    // jamais la largeur imprimable, quel que soit le nombre de séquences.
    $cTR        = 11;
    $cENS_min   = 12;
    $reste_fixe = $cD + $cTR + $cCF + $cNXC + $cRG + $cMEN + $cMIN + $cMOY + $cMAX + $cENS_min;
    $cEval      = $nb_seqs > 0 ? min(10, max(0, floor((194 - $reste_fixe) / $nb_seqs))) : 10;
    $cENS       = 194 - $cD - $cEval * $nb_seqs - $cTR - $cCF - $cNXC - $cRG - $cMEN - $cMIN - $cMOY - $cMAX;
}

$pdf = new PDF_LTM_C('P', 'mm', 'A4');
require_once __DIR__ . '/../../../../noyau/partage/apparence_docs.php'; app_appliquer_doc($pdf, 'bulletins');   // Apparence des documents
require_once __DIR__ . '/../../../../noyau/partage/gabarits.php';
$gab_bul = gab_bulletin_actif();
$pdf->SetMargins($ml, $ml, $mr);
// Marge de saut de page alignée sur le cadre extérieur (4mm) — voir
// secondaire/technique/pages/bulletins/pdf.php pour l'explication (le copyright, dessiné tout en
// bas juste au-dessus du cadre, déclenchait sinon un saut de page automatique).
$pdf->SetAutoPageBreak(true, 4);
$pw   = $pdf->GetPageWidth();
$uw   = $pw - $ml - $mr;
$col3 = $uw / 3;

// Préchargement groupé pour tout le lot (au lieu de 3 requêtes PAR ÉLÈVE
// dans la boucle ci-dessous) : la désignation de la classe est constante
// pour toute la page (un seul $id_classe/$id_annee), et statuts
// d'inscription + tuteurs se récupèrent chacun en UNE requête groupée
// (WHERE ... IN (...) / WHERE id_classe=?) au lieu d'une par élève — mesuré :
// 94+94+94 requêtes en trop pour une classe de 94 (voir audit N+1).
$ids_eleves_c = array_column($eleves, 'id');
$classe_designation_c = (string) db_val("SELECT designation FROM classe WHERE id=?", [$id_classe]);
// Précharge les heures d'absence du trimestre pour toute la classe en 1
// requête GROUP BY au lieu d'1 par élève (eleve_absence_trimestre(), appelée
// plus bas dans la boucle) — voir fonctions.php::precharger_absences_trimestre().
precharger_absences_trimestre($id_classe, $val_annee, $id_trim);
$insc_statut_par_eleve_c = [];
foreach (db_all("SELECT id_eleve, statut FROM inscription WHERE id_classe=? AND id_annee=?", [$id_classe, $id_annee]) as $r) {
    $insc_statut_par_eleve_c[(int)$r['id_eleve']] = $r['statut'];
}
$tuteur_par_eleve_c = [];
if ($ids_eleves_c) {
    $in_ph_e = implode(',', array_fill(0, count($ids_eleves_c), '?'));
    // ORDER BY id : même choix "premier tuteur" que l'ancien
    // "LIMIT 1" sans ORDER BY (convention déjà utilisée par primaire/pdf/cartes.php
    // pour ce même regroupement).
    foreach (db_all("SELECT * FROM tuteur WHERE id_eleve IN ($in_ph_e) ORDER BY id", $ids_eleves_c) as $t) {
        $eid_t = (int)$t['id_eleve'];
        if (!isset($tuteur_par_eleve_c[$eid_t])) $tuteur_par_eleve_c[$eid_t] = $t;
    }
}

// Moyennes de séquence de TOUTE la classe (classement "rappel séquences"),
// pour chacune des 2 séquences du trimestre — ce calcul ne dépend d'aucun
// élève en particulier (juste $sid/$disciplines/notes, tous constants pour
// tout le lot), mais était refait à l'identique DANS la boucle par élève plus
// bas : piège de classement quadratique (94 élèves × 94 relus à chaque fois
// pour une classe de 94 — mesuré : ~2s perdues rien que là). Calculé UNE
// seule fois ici, par séquence, puis simplement relu par élève ci-dessous.
$moys_s_par_seq_c = [null, null];
foreach ([0, 1] as $idx) {
    $s = $seqs_trim[$idx] ?? null;
    if (!$s) continue;
    $sid = (int)$s['id'];
    $moys_s = [];
    foreach ($enrolled_ids as $eid) {
        $tp2 = 0; $tc2 = 0;
        foreach ($disciplines as $d) {
            [$v2, $ex2] = note_eff_c($eid, $d['id_mat'], $sid, $notes_idx, $abs_just, $notes_count, $nb_inscrits);
            if (!$ex2 && $v2 !== null) { $tp2 += $v2 * $d['coef']; $tc2 += $d['coef']; }
        }
        if ($tc2 > 0) $moys_s[] = $tp2 / $tc2;
    }
    rsort($moys_s);
    $moys_s_par_seq_c[$idx] = $moys_s;
}

foreach ($eleves as $el) {
    $id_eleve = (int)$el['id'];
    // Classe mixte : seules les matières que l'élève suit (communes + sa série).
    $g_tries_el = [];
    foreach ($g_tries as $glb => $mats) {
        $mats = array_values(array_filter($mats, fn($d) => !sec_hors_serie($id_eleve, (int)$d['id_mat'])));
        if ($mats) $g_tries_el[$glb] = $mats;
    }
    $nb_mats_el = array_sum(array_map('count', $g_tries_el));
    $eleve    = $el; // déjà chargé en entier (e.* dans la requête $eleves ci-dessus)
    if (!isset($insc_statut_par_eleve_c[$id_eleve])) continue;
    $insc = ['classe' => $classe_designation_c, 'statut' => $insc_statut_par_eleve_c[$id_eleve]];
    $tuteur = $tuteur_par_eleve_c[$id_eleve] ?? null;
    $contacts_parents = $tuteur ? trim(($tuteur['nom'] ?? '') . ' ' . ($tuteur['prenom'] ?? '') . ' ' . ($tuteur['telephone'] ?? '')) : '';

    // Calculs élève
    [$moy_gen, $est_classe] = moy_eleve_c($id_eleve, $disciplines, $seq_ids, $notes_idx, $abs_just, $notes_count, $nb_inscrits, $mats_avec_notes, $nb_man);
    $rang_gen = null;
    if ($est_classe && $moy_gen !== null) {
        $rang_gen = 1;
        foreach ($all_moys as $m) { if ($m > $moy_gen) $rang_gen++; else break; }
    }

    // Moyennes séquences rappel
    $mr1 = null; $mr2 = null; $rr1 = null; $rr2 = null;
    $mp1 = null; $mp2 = null; $md1 = null; $md2 = null;
    foreach ([0, 1] as $idx) {
        $s = $seqs_trim[$idx] ?? null;
        if (!$s) continue;
        $sid = (int)$s['id'];
        $tp = 0; $tc = 0;
        foreach ($disciplines as $d) {
            [$v, $ex] = note_eff_c($id_eleve, $d['id_mat'], $sid, $notes_idx, $abs_just, $notes_count, $nb_inscrits);
            if (!$ex && $v !== null) { $tp += $v * $d['coef']; $tc += $d['coef']; }
        }
        if ($tc > 0) { if ($idx === 0) $mr1 = $tp/$tc; else $mr2 = $tp/$tc; }
        // Moyennes classe seq — déjà précalculées pour toute la classe
        // avant la boucle (voir $moys_s_par_seq_c ci-dessus), plus besoin de
        // reparcourir les $enrolled_ids ici pour chaque élève.
        $moys_s = $moys_s_par_seq_c[$idx] ?? [];
        $ref = ($idx === 0) ? $mr1 : $mr2;
        if ($ref !== null) {
            $rr = 1; foreach ($moys_s as $m) { if ($m > $ref) $rr++; else break; }
            if ($idx === 0) $rr1 = $rr; else $rr2 = $rr;
        }
        if ($idx === 0) { $mp1 = !empty($moys_s) ? max($moys_s) : null; $md1 = !empty($moys_s) ? min($moys_s) : null; }
        if ($idx === 1) { $mp2 = !empty($moys_s) ? max($moys_s) : null; $md2 = !empty($moys_s) ? min($moys_s) : null; }
    }

    // ── NOUVELLE PAGE ─────────────────────────────────────────────
    $pdf->AddPage();
    $y0 = $ml;

    pdf_filigrane($pdf, $etab, $pw, $pdf->GetPageHeight());

    // Cadre extérieur à coins arrondis — identique à secondaire/technique/pages/bulletins/pdf.php
    // (demande explicite : les deux bulletins doivent avoir exactement la même forme).
    $pdf->SetDrawColor(0, 0, 0);
    $pdf->SetLineWidth(0.4);
    $pdf->RoundedRect(4, 4, $pw - 8, $pdf->GetPageHeight() - 8, 4, 'D');
    $pdf->SetLineWidth(0.2);

    // Haut du bulletin dessiné par l'école (concepteur, 11/11/2026) — voir pdf.php.
    $qr_dans_gab = false;
    if ($gab_bul) {
        $qr_dans_gab = gab_bulletin_secondaire($pdf, $gab_bul, $ml, $y0, $uw, $eleve, $insc, (int) $nb_inscrits, $titre_bull, $trim_info, (string) $nom_pp, (string) $contacts_parents, (string) $val_annee, $etab,
            fn() => gab_qr_bulletin_secondaire((int) $id_eleve, $is_seq_mode ? 'seq' : 'trim', (int) ($is_seq_mode ? $id_seq : $id_trim), $eleve));
        $pdf->SetXY($ml, $y0 + (float) $gab_bul['hauteur'] + 1);
    } else {
    // En-tête bilingue
    $pdf->SetXY(bulletin_en() ? $ml + $col3 * 2 : $ml, $y0);   // section anglophone : français à droite
    $pdf->SetFont('Arial', '', 6.5);
    $pdf->MultiCell($col3, 3.5, uc(
        "REPUBLIQUE DU CAMEROUN\nPaix - Travail - Patrie\n***************\n" .
        ($etab['region_fr'] ?? '') . "\n" .
        ($etab['departement_fr'] ?? '') . "\n" .
        ($etab['arrondissement_fr'] ?? '') . "\n" .
        mb_strtoupper($etab['nom_fr'] ?? '') . "\n" .
        "B.P. " . ($etab['boite_postale'] ?? '') . " " . ($etab['ville'] ?? '') . "  Tel.: " . ($etab['telephone'] ?? '') . "\n" .
        ($etab['email'] ?? '')
    ), 0, 'C');

    // Logo agrandi et centré horizontalement ET verticalement (demande
    // explicite, était calé en haut) — identique à secondaire/technique/pages/bulletins/pdf.php.
    $logo_path = !empty($etab['logo']) ? __DIR__ . '/../../../../assets/uploads/' . $etab['logo'] : '';
    $logo_bande_h = 25; // hauteur du bloc en-tête (y0=8 à 33, voir plus bas)
    $logo_w = 28;
    $logo_h = $logo_w;
    if ($logo_path && is_file($logo_path)) {
        $dim = @getimagesize($logo_path);
        if ($dim && $dim[0] > 0) $logo_h = $logo_w * $dim[1] / $dim[0];
    }
    $logo_x = $ml + $col3 + ($col3 - $logo_w) / 2;
    $logo_y = $y0 + ($logo_bande_h - $logo_h) / 2;
    if ($logo_path && is_file($logo_path)) {
        $pdf->Image($logo_path, $logo_x, $logo_y+5, $logo_w);
    } else {
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetXY($logo_x, $y0 + ($logo_bande_h - 16) / 2);
        $pdf->Cell($logo_w, 16, uc($etab['sigle'] ?? ''), 1, 0, 'C');
    }

    $xr = $ml + $col3 * 2;
    $pdf->SetXY(bulletin_en() ? $ml : $xr, $y0);
    $pdf->SetFont('Arial', '', 6.5);
    $pdf->MultiCell($col3, 3.5, uc(bulletin_ar()
        ? "الجمهورية الكاميرونية\nسلام - عمل - وطن\n***************\n" .
          ($etab['region_fr'] ?? '') . "\n" . ($etab['departement_fr'] ?? '') . "\n" . ($etab['arrondissement_fr'] ?? '') . "\n" .
          mb_strtoupper($etab['nom_fr'] ?? '') . "\n" .
          "ص.ب. " . ($etab['boite_postale'] ?? '') . " " . ($etab['ville'] ?? '') . "  الهاتف: " . ($etab['telephone'] ?? '') . "\n" .
          ($etab['email'] ?? '')
        : "REPUBLIC OF CAMEROON\nPeace - Work - Fatherland\n***************\n" .
        ($etab['region_en'] ?? '') . "\n" .
        ($etab['division_en'] ?? '') . "\n" .
        ($etab['subdivision_en'] ?? '') . "\n" .
        mb_strtoupper($etab['nom_en'] ?? '') . "\n" .
        "P.O. BOX. " . ($etab['boite_postale'] ?? '') . " " . ($etab['ville'] ?? '') . "  Phone: " . ($etab['telephone'] ?? '') . "\n" .
        ($etab['email'] ?? '')
    ),
    0, 'C');

    $pdf->SetY(max($pdf->GetY(), 33));
    $pdf->SetFont('Arial', 'I', 7);
    $pdf->SetX($ml);
    $pdf->Cell($uw, 4, uc('IMMATRICULATION : ' . ($etab['immatriculation'] ?? '')), 0, 1, 'C');

    // Titre en bandeau pilule — identique à secondaire/technique/pages/bulletins/pdf.php (était un
    // simple rectangle sans remplissage, autre différence de forme corrigée).
    $y_titre = $pdf->GetY();
    $h_titre = 8;
    pdf_fill($pdf, 'bandeau_titre');
    pdf_draw($pdf, 'bordure_marque');
    $pdf->SetLineWidth(0.3);
    $pdf->RoundedRect($ml, $y_titre, $uw, $h_titre, $h_titre / 2, 'FD');
    $pdf->SetXY($ml, $y_titre-1);
    $pdf->SetFont('Arial', 'BI', 12);
    $pdf->SetTextColor(26, 60, 107);
    // Section anglophone : titre anglais en grand, français en dessous.
    [$titre_l1, $titre_l2] = bl('BULLETIN SCOLAIRE DU ' . $titre_bull, (([1 => 'First ', 2 => 'Second ', 3 => 'Third '][(int) ($trim_info['ordre'] ?? 0)] ?? '') . 'Term Report'));
    if (bulletin_ar()) {   // bulletin arabe : titre arabe, français en dessous
        $titre_l1 = $is_seq_mode ? 'كشف نقاط ' . libelle_seq_court_c($seq_ref)
            : 'كشف نقاط الفصل ' . ([1 => 'الأول', 2 => 'الثاني', 3 => 'الثالث'][(int) ($trim_info['ordre'] ?? 0)] ?? '');
        $titre_l2 = 'Bulletin scolaire du ' . mb_strtolower($titre_bull);
    }
    $pdf->Cell($uw, $h_titre, uc($titre_l1), 0, 1, 'C');
    $pdf->SetFont('Arial', 'I', 11);
	$pdf->ln(-1.7);
	$pdf->Cell($uw, $h_titre * 0.35, uc(bulletin_en() || bulletin_ar() ? $titre_l2 : 'Term Report '), 2, 1, 'C');
	$pdf->SetTextColor(0, 0, 0);
	$pdf->SetLineWidth(0.2);
	$pdf->SetFont('Arial', 'B', 9);
	$pdf->SetX($ml);
	$pdf->Cell($uw, 5, uc(bt('Année scolaire : ', 'School year: ') . $val_annee), 0, 1, 'C');

    // Infos élève
    $pdf->Ln(0.5);

    $photo_w = 26; $photo_h = 29.5;
    $x_photo = $ml; $y_photo = $pdf->GetY();
    $x_info  = $ml + $photo_w; $w_info = $uw - $photo_w;

    // Photo de l'élève si disponible, sinon avatar par défaut selon le sexe —
    // identique à secondaire/technique/pages/bulletins/pdf.php (demande explicite).
    $photo_path_c  = !empty($eleve['photo']) ? photo_sec_fichier_tmp((int) $eleve['id']) : '';
    $photo_reelle_c = $photo_path_c && is_file($photo_path_c);
    if (!$photo_reelle_c) {
        $avatar_fichier_c = (strtoupper($eleve['sexe'] ?? '') === 'F') ? 'fille.png' : 'garcon.png';
        $photo_path_c = __DIR__ . '/../../../../assets/img/avatars/' . $avatar_fichier_c;
    }
    $pdf->SetDrawColor(0, 0, 0);
    $pdf->Rect($x_photo, $y_photo, $photo_w, $photo_h);
    if (is_file($photo_path_c)) {
        $pdf->Image($photo_path_c, $x_photo + 0.5, $y_photo + 0.5, $photo_w - 1, $photo_h - 1);
    }

    $gris = [230, 230, 230];
    $pdf->SetFillColor(230, 230, 230);
    $pdf->SetFont('Arial', 'B', 7);

    $wL1 = [24, 34, 18, 14, 18, 60]; // somme = 168 = $w_info
	$pdf->SetXY($x_info, $y_photo);
	cell2l_c($pdf, 30, 5.5, 'CLASSE :', 'Class', 'L', true, 8, 7.5, $gris, true);
	$pdf->SetFont('Arial', 'I', 8);
	$pdf->Cell(45, 5.5, uc($insc['classe'] ?? ''), 1, 0, 'L');
	cell2l_c($pdf, $wL1[2], 5.5, 'EFFECTIF :', 'Size', 'L', true, 8, 7.5, $gris, true);
	$pdf->SetFont('Arial', 'I', 8);
	$pdf->Cell($wL1[3], 5.5, (string)$nb_inscrits, 1, 0, 'C');
	cell2l_c($pdf, 41, 5.5, 'IDENTIFIANT UNIQUE (NIU) :', 'ID No.', 'L', true, 8, 7.5, $gris, true);
	$pdf->SetFont('Arial', 'I', 8);

	$pdf->Cell(20, 5.5, niu_eleve($eleve), 1, 1, 'C');
	$pdf->ln(0.5);
	$pdf->SetX($x_info);
	//$pdf->SetFont('Arial', 'B', 17);
	cell2l_c($pdf, 30, 5.5, 'NOM ET PRENOMS :', 'Name', 'L', true, 8, 7.5, $gris, true);
	//	cell2l($pdf, 26, 5.5, 'NOM ET PRENOMS :', 'Name', 'L', true, 28, 7.5, $gris, true);
	$pdf->SetFont('Arial', 'BI', 9);
	$pdf->Cell(110, 5.5, uc(mb_strtoupper($eleve['nom']) . ' ' . ($eleve['prenom'] ?? '')), 1, 0, 'L');
	cell2l_c($pdf, 16, 5.5, 'GENRE :', 'Gender', 'L', true, 8, 7.5, $gris, true);
	$pdf->SetFont('Arial', 'I', 8);
	$pdf->Cell(12, 5.5, $eleve['sexe'] ?? '', 1, 1, 'C');

	$pdf->ln(0.5);
	$pdf->SetX($x_info);
	cell2l_c($pdf, 18, 5.5, 'NE(E) LE :', 'Born on', 'L', true, 8, 7.5, $gris, true);
	$pdf->SetFont('Arial', 'I', 8);
	$dnaiss = $eleve['date_naiss'] ? date('d/m/Y', strtotime($eleve['date_naiss'])) : '';
	$pdf->Cell(22, 5.5, $dnaiss, 1, 0, 'C');
	$pdf->SetFont('Arial', 'B', 8);
	$pdf->Cell(10, 5.5, bt('A/at', 'At/' . chr(224)), 1, 0, 'C', true);
	$pdf->SetFont('Arial', 'I', 8);
	$pdf->Cell(64, 5.5, uc($eleve['lieu_naiss'] ?? ''), 1, 0, 'L');
	cell2l_c($pdf, 26, 5.5, 'REDOUBLANT :', 'Repeater', 'L', true, 8, 7.5, $gris, true);
	$is_redoub = (strtolower($insc['statut'] ?? '') === 'redoublant');
	$y_row3 = $pdf->GetY();
	$x_row3 = $pdf->GetX();
	$pdf->Cell(28, 5.5, '', 1, 1, 'L');
	$pdf->SetFont('Arial', 'I', 8);
	$pdf->SetXY($x_row3 + 1, $y_row3 + 1);
	$pdf->Cell(7, 3, bt('Oui', 'Yes'), 0, 0, 'L');
	checkbox_ltm($pdf, $x_row3 + 8, $y_row3 + 1, $is_redoub);
	$pdf->SetXY($x_row3 + 15, $y_row3 + 1);
	$pdf->Cell(7, 3, bt('Non', 'No'), 0, 0, 'L');
	checkbox_ltm($pdf, $x_row3 + 23, $y_row3 + 1, !$is_redoub);

	//$pdf->ln(20);
	$pdf->SetXY($x_info, $y_row3 + 6);
	//$pdf->ln();
	cell2l_c($pdf, 30, 5.5, 'PROF PRINCIPAL :', 'Class Teacher', 'L', true, 8, 7.5, $gris, true);
	$pdf->SetFont('Arial', 'I', 8);
	$pdf->Cell(138, 5.5, uc($nom_pp), 1, 1, 'L');

	$pdf->ln(0.5);
	$pdf->SetX($x_info);
	cell2l_c($pdf, 42, 5.5, 'NOM ET CONTACTS DES PARENTS :', "Parent's Name & Contact", 'L', true, 8, 7.5, $gris, true);
	$pdf->SetFont('Arial', '', 7);
	$pdf->Cell(126, 5.5, uc($contacts_parents), 1, 1, 'L');

	$pdf->SetY(max($pdf->GetY(), $y_photo + $photo_h));
    }   // fin du haut du bulletin standard

    // En-tête tableau disciplines
    $pdf->Ln(1);
    $y_table0 = $pdf->GetY();

    // $decs/$h_dec déclarés ici (avant le tableau, au lieu de juste avant la
    // section décision) pour pouvoir calculer $row_h ci-dessous — voir
    // secondaire/technique/pages/bulletins/pdf.php pour le jumeau (même logique).
    // Hauteur harmonisée de toute la section DISCIPLINES/TRAVAIL/PROFIL/
    // RESULTATS DE L'ELEVE (bandeau inclus, Rappel/Eval, MOYENNE/RANG) —
    // demande explicite. $h_bas ne sert plus que pour DECISION/OBSERVATIONS.
    $h_ligne = 5;
    $h_dec = 3.2;
    $decs = [
        ['Satisfaisant, doit persévérer', 'Satisfactory, must persevere'],
        ['Travail en baisse', 'Work falling'],
        ['Travail insuffisant', 'Insufficient work'],
        ['Attention à la conduite', 'Watch out for behavior'],
        ["Trop d'absences", 'too much absences'],
        ["Risque l'exclusion définitive", 'Risk the definitive exclusion'],
        ['Exclusion', 'Exclusion'],
    ];
    // 13 = marge bas + place réservée à la mention copyright.
    $bas_dispo_c = $pdf->GetPageHeight() - 13;

    // Hauteur de ligne du tableau ajustée dynamiquement (demande explicite :
    // le bulletin d'un élève ne doit jamais dépasser une seule page) — voir
    // secondaire/technique/pages/bulletins/pdf.php pour le détail du calcul (même logique).
    // (Le bandeau utilise désormais aussi $h_ligne — hauteur harmonisée,
    // demande explicite — d'où 6*$h_ligne. $h_bas ne reste utilisé que pour
    // l'en-tête DECISION/OBSERVATIONS.)
    $footer_fixe_c  = 1 + 6 * $h_ligne + 1 + $h_bas + count($decs) * $h_dec;
    $n_lignes_tab_c = $nb_mats_el + count($g_tries_el);
    $row_h = $n_lignes_tab_c > 0
        ? max(3.2, min(4.5, ($bas_dispo_c - $y_table0 - 5.5 - $footer_fixe_c) / $n_lignes_tab_c))
        : 4.5;

    $pdf->SetFont('Arial', 'B', 6.5);
    pdf_fill($pdf, 'entete_tableau_classe');
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetX($ml);
    $pdf->Cell($cD, 5.5, bt('DISCIPLINES', 'SUBJECTS'), 1, 0, 'C', true);
    if ($is_seq_mode) {
        $slib = $seqs_trim[0]['libelle'] ?? 'Eval';
        $pdf->Cell($cNOT, 5.5, uc($slib), 1, 0, 'C', true);
    } else {
        foreach ($seqs_trim as $i => $s) {
            $pdf->Cell($cEval, 5.5, uc(libelle_seq_court_c($s)), 1, 0, 'C', true);
        }
        $pdf->Cell($cTR, 5.5, bt('TRIM', 'TERM'), 1, 0, 'C', true);
    }
    $pdf->Cell($cCF,  5.5, bt('COEF', 'COEF'),     1, 0, 'C', true);
    $pdf->Cell($cNXC, 5.5, '(NXC)',    1, 0, 'C', true);
    $pdf->Cell($cRG,  5.5, bt('RANG', 'RANK'),     1, 0, 'C', true);
    $pdf->Cell($cMEN, 5.5, bt('MENTIONS', 'REMARKS'), 1, 0, 'C', true);
    $pdf->Cell($cMIN, 5.5, 'MIN',      1, 0, 'C', true);
    $pdf->Cell($cMOY, 5.5, bt('MOY', 'AVG'),      1, 0, 'C', true);
    $pdf->Cell($cMAX, 5.5, 'MAX',      1, 0, 'C', true);
    $pdf->Cell($cENS, 5.5, uc(bt('ENSEIGNANTS', 'TEACHERS')), 1, 1, 'C', true);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFillColor(255, 255, 255);

    // Lignes par groupe
    foreach ($g_tries_el as $glb => $mats) {
        $grp_pts = 0; $grp_coef = 0;

        foreach ($mats as $d) {
            $id_mat = (int)$d['id_mat'];
            $avg    = mat_avg_c($id_eleve, $id_mat, $seq_ids, $notes_idx, $abs_just, $notes_count, $nb_inscrits);
            $stat   = $mat_stats[$id_mat] ?? ['min' => null, 'avg' => null, 'max' => null, 'avgs_sorted' => []];
            $rg     = ($avg !== null && !empty($stat['avgs_sorted'])) ? $rang_eleve($avg, $stat['avgs_sorted']) : null;
            $nxc    = $avg !== null ? $avg * $d['coef'] : null;
            $men    = $mention_mat($avg);

            if ($avg !== null) { $grp_pts += $avg * $d['coef']; $grp_coef += $d['coef']; }

            $bg = ($avg !== null && $avg < 10) ? couleur_pdf('ligne_echec') : [255, 255, 255];
            $pdf->SetFillColor(...$bg);
            // Nom de la matière/compétence : taille agrandie par défaut (8pt)
            // pour les noms courts, réduite automatiquement (jusqu'à 5.5pt)
            // pour les noms longs afin de ne jamais déborder (demande
            // explicite) — identique à secondaire/technique/pages/bulletins/pdf.php.
            [, $mat_lib_c] = fpdf_texte_ajuste_c($pdf, sec_libelle_matiere_bulletin($d), $cD, 8.0, 5.5);
            $pdf->SetX($ml);
            $pdf->Cell($cD, $row_h, uc($mat_lib_c), 1, 0, 'L', true);
            $pdf->SetFont('Arial', '', 6.5);

            // Valeurs de notes agrandies pour la lisibilité (demande
            // explicite), sauf MENTIONS et ENSEIGNANTS qui restent inchangées.
            if ($is_seq_mode) {
                $sid0 = $seq_ids[0] ?? 0;
                [$nv, $ex] = note_eff_c($id_eleve, $id_mat, $sid0, $notes_idx, $abs_just, $notes_count, $nb_inscrits);
                $ns = $ex ? 'Abs.J' : ($nv !== null ? $fmt($nv) : '');
                $pdf->SetFont('Arial', 'B', 8);
                if ($avg !== null && $avg < 10) $pdf->SetTextColor(180, 0, 0);
                elseif ($avg !== null)          $pdf->SetTextColor(0, 100, 0);
                $pdf->Cell($cNOT, $row_h, $ns, 1, 0, 'C', true);
                $pdf->SetTextColor(0, 0, 0);
                $pdf->SetFont('Arial', '', 6.5);
            } else {
                $pdf->SetFont('Arial', 'B', 8);
                foreach ($seq_ids as $sid) {
                    [$nv, $ex] = note_eff_c($id_eleve, $id_mat, $sid, $notes_idx, $abs_just, $notes_count, $nb_inscrits);
                    $ns = $ex ? 'Abs.J' : ($nv !== null ? $fmt($nv) : '');
                    $pdf->Cell($cEval, $row_h, $ns, 1, 0, 'C', true);
                }
                if ($avg !== null) {
                    $avg >= 10 ? $pdf->SetTextColor(0, 100, 0) : $pdf->SetTextColor(180, 0, 0);
                }
                $pdf->Cell($cTR, $row_h, $avg !== null ? $fmt($avg) : '', 1, 0, 'C', true);
                $pdf->SetTextColor(0, 0, 0);
                $pdf->SetFont('Arial', '', 6.5);
            }

            // Pas de note = matière non comptée dans les totaux : coefficient
            // laissé vide (cohérent avec secondaire/technique/pages/bulletins/pdf.php).
            $pdf->SetFont('Arial', 'B', 8);
            $pdf->Cell($cCF,  $row_h, $avg !== null ? (string)$d['coef'] : '', 1, 0, 'C', true);
            $pdf->Cell($cNXC, $row_h, $nxc !== null ? $fmt($nxc) : '', 1, 0, 'C', true);
            $pdf->Cell($cRG,  $row_h, $rg !== null ? (string)$rg : '', 1, 0, 'C', true);
            $pdf->SetFont('Arial', '', 6.5);

            if ($men === '') {
                // Pas de mention : Cell() normale à la hauteur exacte de la
                // ligne (une MultiCell vide dessinerait un cadre plus court
                // que le reste de la ligne, aspect "fragmenté").
                $pdf->Cell($cMEN, $row_h, '', 1, 0, 'C', true);
            } else {
                $xm = $pdf->GetX(); $ym = $pdf->GetY();
                // $men contient toujours exactement 2 lignes (\n) : hauteur de
                // ligne = row_h/2 pile pour que le total corresponde à la
                // hauteur des cellules voisines. Taille inchangée (demande
                // explicite : colonne MENTIONS exclue de l'agrandissement).
                $pdf->MultiCell($cMEN, $row_h / 2, uc($men), 1, 'C', true);
                $pdf->SetXY($xm + $cMEN, $ym);
            }

            $pdf->SetFont('Arial', 'B', 7.5);
            $pdf->Cell($cMIN, $row_h, $stat['min'] !== null ? $fmt($stat['min']) : '', 1, 0, 'C', true);
            $pdf->Cell($cMOY, $row_h, $stat['avg'] !== null ? $fmt($stat['avg']) : '', 1, 0, 'C', true);
            $pdf->Cell($cMAX, $row_h, $stat['max'] !== null ? $fmt($stat['max']) : '', 1, 0, 'C', true);
            $pdf->SetFont('Arial', '', 6.5);
            // Nom de l'enseignant : réduit la taille de police si besoin
            // (jusqu'à 4pt) avant de tronquer mot par mot en dernier recours.
            // Taille inchangée (demande explicite : colonne ENSEIGNANTS
            // exclue de l'agrandissement).
            [$taille_ens, $ens_lib] = fpdf_texte_ajuste_c($pdf, $d['enseignant'] ?? '', $cENS, 5.5, 4.0);
            $pdf->Cell($cENS, $row_h, uc($ens_lib), 1, 1, 'L', true);
        }

        // Total groupe
        $gm = $grp_coef > 0 ? $grp_pts / $grp_coef : null;
        $pdf->SetFont('Arial', 'BI', 6.5);
        pdf_fill($pdf, 'ligne_total_groupe');
        $pdf->SetX($ml);
        $groupe_ar = (string) ($mats[0]['groupe_ar'] ?? '');
        $pdf->Cell($cD, $row_h, uc(bulletin_ar() && $groupe_ar !== '' ? 'مجموع ' . $groupe_ar : 'TOTAL ' . mb_strtoupper($glb)), 1, 0, 'L', true);
        if ($is_seq_mode) {
            $pdf->Cell($cNOT, $row_h, '', 1, 0, 'C', true);
        } else {
            $pdf->Cell($cEval * $nb_seqs, $row_h, '', 1, 0, 'C', true);
            $pdf->SetFont('Arial', 'BI', 8);
            $pdf->SetTextColor(0, 0, 180);
            $pdf->Cell($cTR, $row_h, $gm !== null ? $fmt($gm) : '', 1, 0, 'C', true);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->SetFont('Arial', 'BI', 6.5);
        }
        $pdf->SetFont('Arial', 'BI', 8);
        $pdf->Cell($cCF,  $row_h, (string)$grp_coef, 1, 0, 'C', true);
        $pdf->Cell($cNXC, $row_h, $grp_pts > 0 ? $fmt($grp_pts) : '', 1, 0, 'C', true);
        $pdf->SetFont('Arial', 'BI', 6.5);
        $pdf->Cell($cRG + $cMEN + $cMIN + $cMOY + $cMAX, $row_h, '', 1, 0, 'C', true);
        $pdf->SetFont('Arial', 'BI', 8);
        $pdf->Cell($cENS, $row_h, $lettre_grp($gm), 1, 1, 'C', true);
        $pdf->SetFillColor(255, 255, 255);
    }

    // Section bas : reproduit le modèle fourni par l'utilisateur (même
    // structure que secondaire/technique/pages/bulletins/pdf.php — voir ce fichier pour le détail
    // des proportions, gardées identiques ici pour la cohérence visuelle).
    $pdf->Ln(1);
    $y_bas = $pdf->GetY();
    // TRAVAIL agrandi (demande explicite : "Tableau d'honneur" trop à
    // l'étroit) au détriment de PROFIL DE LA CLASSE, dont les libellés
    // tiennent déjà largement à taille max avec moins de place (vérifié).
    $wBl = 70; $wBm = 54; $wBr = $uw - $wBl - $wBm; // 70, inchangé

    // Heures d'absence RÉELLES du trimestre, lues dans la table `absence`
    // (fonctions.php::eleve_absence_trimestre(), même fonction partagée que
    // secondaire/technique/pages/bulletins/pdf.php).
    $abs_reelle_c = eleve_absence_trimestre($el['matricule'] ?? '', $id_trim, $id_classe, $val_annee);
    $heur_jus_c   = (int) $abs_reelle_c['jus'];
    $heur_nj_c    = (int) $abs_reelle_c['non_jus'];

    // Mentions automatiques — seuils configurables par l'administrateur
    // (secondaire/commun/pages/parametres/index.php, onglet "Mentions"), mêmes fonctions
    // partagées que secondaire/technique/pages/bulletins/pdf.php (fonctions.php::bulletin_*).
    $reglage_mention_c = get_reglage_mention_bulletin($id_annee);
    $tab_honneur_c = bulletin_tableau_honneur($moy_gen ?? 0, $heur_nj_c, $reglage_mention_c) === 'Oui';
    $encourag_c    = bulletin_encouragement($moy_gen ?? 0, $heur_nj_c, $reglage_mention_c) === 'Oui';
    $felicit_c     = bulletin_felicitation($moy_gen ?? 0, $heur_nj_c, $reglage_mention_c) === 'Oui';
    $avert_cond_c  = bulletin_avert_conduite($heur_nj_c, $reglage_mention_c) === 'OUI';
    $avert_trav_c  = bulletin_avert_travail($moy_gen ?? 0, $reglage_mention_c) === 'Oui';
    $blame_cond_c  = bulletin_blame_conduite($heur_nj_c, $reglage_mention_c) === 'OUI';
    $blame_trav_c  = bulletin_blame_travail($moy_gen ?? 0, $reglage_mention_c) === 'Oui';

    // Hauteur harmonisée avec toutes les lignes de cette section, y compris
    // Rappel/Eval et MOYENNE (demande explicite) — même hauteur $h_ligne,
    // même plafond de police (9/7) que les libellés juste en dessous.
    $w_dis = 36; $w_trav = $wBl - $w_dis; // 36 / 34
    $pdf->SetXY($ml, $y_bas);
    cell2l_c($pdf, $w_dis,  $h_ligne, 'DISCIPLINES', 'Disciplines', 'C', true, 9, 7);
    cell2l_c($pdf, $w_trav, $h_ligne, 'TRAVAIL',     'Work',        'C', true, 9, 7);
    cell2l_c($pdf, $wBm,    $h_ligne, 'PROFIL DE LA CLASSE',   'Class profile',   'C', true, 9, 7);
    cell2l_c($pdf, $wBr,    $h_ligne, "RESULTATS DE L'ELEVE", 'Student results', 'C', true, 9, 7);
    $pdf->Ln($h_ligne);

    $w_dis_lbl = 26; $w_dis_val = $w_dis - $w_dis_lbl;   // 26 / 10
    $w_tr_chk  = 6;  $w_tr_lbl  = $w_trav - $w_tr_chk;   // 6 / 28
    // Colonne valeur réduite (demande explicite : trop large pour des
    // nombres courts comme "14.32" ou "45%", vérifié) au profit du libellé.
    $w_pr_lbl  = round($wBm * 0.72); $w_pr_val = $wBm - $w_pr_lbl; // ~39 / 15

    $left_rows = [
        ['Absences Jus.', 'Justified Abs.', (string)$heur_jus_c, "Tableau d'honneur", 'Roll of honor', true,  $tab_honneur_c],
        ['Absences NJ.',  'Unjustified Abs', (string)$heur_nj_c,  'Encouragement',     'Encouragement', true,  $encourag_c],
        ['Exclusion(jrs)', 'Exclu.', '---',        'Félicitations',     'Congratulation', false, $felicit_c],
        ['Avert. conduite', 'Warning Behavior', null, 'Avert. Travail', 'Warning Work', false, $avert_trav_c, $avert_cond_c],
        ['Blâme conduite',  'Blame Behavior',   null, 'Blâme Travail',  'Blame Work', false, $blame_trav_c, $blame_cond_c],
    ];
    $prof_rows = [
        ['Moy. de la classe', 'Class Average',     $fmt($moy_classe_all)],
        ['Moy. du premier',   'Average of First',  $fmt($moy_premier)],
        ['Moy. du dernier',   'Average of Last',   $fmt($moy_dernier)],
        ['Effectif Classé',   'Classified Enroll.', (string)$nb_classes_c],
        ['Taux de réussite',  'Success Rate',      $taux_reussite . '%'],
    ];
    // Taille des libellés DISCIPLINES/TRAVAIL/PROFIL agrandie (demande
    // explicite), auto-ajustée par cell2l_c() donc jamais en débordement.
    foreach ($left_rows as $i => $lr) {
        $y0r = $pdf->GetY();
        $pdf->SetXY($ml, $y0r);
        cell2l_c($pdf, $w_dis_lbl, $h_ligne, $lr[0], $lr[1], 'L', false, 9, 7);
        if ($lr[2] === null) {
            $pdf->Cell($w_dis_val, $h_ligne, '', 1, 0, 'C');
            checkbox_ltm_c($pdf, $ml + $w_dis_lbl + $w_dis_val / 2 - 1.25, $y0r + $h_ligne / 2 - 1.25, $lr[7] ?? false, 2.5);
        } else {
            // Nombre d'heures d'absence : en gras, taille agrandie (demande explicite).
            $pdf->SetFont('Arial', $lr[5] ? 'B' : '', $lr[5] ? 8.5 : 7.5);
            $pdf->Cell($w_dis_val, $h_ligne, $lr[2], 1, 0, 'C');
            $pdf->SetFont('Arial', '', 6.5);
        }
        checkbox_ltm_c($pdf, $pdf->GetX() + 1.5, $y0r + $h_ligne / 2 - 1.25, $lr[6], 2.5);
        $pdf->SetX($pdf->GetX() + $w_tr_chk);
        cell2l_c($pdf, $w_tr_lbl, $h_ligne, $lr[3], $lr[4], 'L', false, 9, 7);

        $pr = $prof_rows[$i];
        $pdf->SetXY($ml + $wBl, $y0r);
        cell2l_c($pdf, $w_pr_lbl, $h_ligne, $pr[0], $pr[1], 'L', false, 9, 7);
        // Moyennes du profil de classe : en gras, taille agrandie mais auto-
        // ajustée (colonne réduite, demande explicite : ne doit jamais déborder).
        $taille_pr_c = cell2l_taille_ajustee_c($pdf, $pr[2], 'B', $w_pr_val - 2.4, 8.5, 6);
        $pdf->SetFont('Arial', 'B', $taille_pr_c);
        $pdf->Cell($w_pr_val, $h_ligne, $pr[2], 1, 0, 'C');
        $pdf->SetFont('Arial', '', 6.5);
        $pdf->Ln($h_ligne);
    }

    // RESULTATS DE L'ELEVE : tableau "Rappel" + bloc Moyenne/Rang
    $xR     = $ml + $wBl + $wBm;
    $w_rap  = round($wBr * 0.68);
    $w_moy  = $wBr - $w_rap;
    // Colonne Rappel élargie (demande explicite : "Moy premier"/"Moy
    // Dernier" à l'étroit) — vérifié pour atteindre la taille max (9pt).
    $w_rlbl = round($w_rap * 0.5);
    // En mode séquentiel, pas de 2e évaluation à rappeler : une seule colonne
    // pleine largeur plutôt que 2 colonnes dont la 2e resterait vide avec un
    // en-tête "Eval 2" factice (demande explicite) — voir secondaire/technique/pages/bulletins/pdf.php.
    $w_reval = $is_seq_mode ? ($w_rap - $w_rlbl) : ($w_rap - $w_rlbl) / 2;

    $y_res0 = $y_bas + $h_ligne; // hauteur harmonisée avec le bandeau
    $pdf->SetXY($xR, $y_res0);
    cell2l_c($pdf, $w_rlbl, $h_ligne, 'Rappel', 'Recall', 'C', false, 9, 7);
    // Même libellé abrégé que l'en-tête du tableau de notes ci-dessus (demande
    // explicite d'harmonisation) — $seqs_trim[0]/[1] sont les 2 mêmes séquences.
    $pdf->SetFont('Arial', 'B', 7);
    $pdf->Cell($w_reval, $h_ligne, uc(libelle_seq_court_c($seqs_trim[0] ?? null) ?: 'Eval 1'), 1, $is_seq_mode ? 1 : 0, 'C');
    if (!$is_seq_mode) {
        $pdf->Cell($w_reval, $h_ligne, uc(libelle_seq_court_c($seqs_trim[1] ?? null) ?: 'Eval 2'), 1, 1, 'C');
    }
    $pdf->SetFont('Arial', '', 6.5);

    // 'rang' = rendu via cell_rang_c() ("e" en exposant, demande explicite).
    foreach ([
        ['Moy',          'Avg',       'num',  $fmt($mr1), $fmt($mr2), true],
        ['Rang',         'Rank',      'rang', $rr1, $rr2, false],
        ['Moy premier',  'Avg First', 'num',  $fmt($mp1), $fmt($mp2), false],
        ['Moy Dernier',  'Avg Last',  'num',  $fmt($md1), $fmt($md2), false],
    ] as $rr) {
        [$fr, $en, $type, $v1, $v2, $bold] = $rr;
        $pdf->SetX($xR);
        cell2l_c($pdf, $w_rlbl, $h_ligne, $fr, $en, 'L', false, 9, 7);
        $taille = $bold ? 9 : 8;
        if ($type === 'rang') {
            cell_rang_c($pdf, $w_reval, $h_ligne, $v1, '', 1, 'C', $taille);
            if (!$is_seq_mode) { cell_rang_c($pdf, $w_reval, $h_ligne, $v2, '', 1, 'C', $taille); }
        } else {
            $pdf->SetFont('Arial', 'B', $taille);
            $pdf->Cell($w_reval, $h_ligne, $v1, 1, 0, 'C');
            if (!$is_seq_mode) { $pdf->Cell($w_reval, $h_ligne, $v2, 1, 0, 'C'); }
        }
        $pdf->Ln($h_ligne);
        $pdf->SetFont('Arial', '', 6.5);
    }

    $moy_str  = $moy_gen !== null ? $fmt($moy_gen) . ' / 20' : '- / 20';
    // Chaîne brute utilisée uniquement pour calculer la taille de police —
    // le rendu réel passe par cell_rang_c() (superscript, demande explicite).
    $rang_str = $rang_gen !== null ? $rang_gen . 'e / ' . $nb_classes_c : '-';
    $mention_str = $mention_gen($moy_gen);
    $xM = $xR + $w_rap;
    // Toutes les cellules à $h_ligne — hauteur harmonisée avec Rappel/Eval
    // juste à côté et avec le reste de la section (demande explicite).
    $hM1 = $h_ligne; $hM2 = $h_ligne; $hM3 = $h_ligne; $hM4 = $h_ligne; $hM5 = $h_ligne;

    $pdf->SetXY($xM, $y_res0);
    cell2l_c($pdf, $w_moy, $hM1, bt('MOYENNE', 'AVERAGE'), '', 'C', true, 10, 4);
    $pdf->Ln($hM1); $pdf->SetX($xM);
    // Valeur MOYENNE agrandie mais auto-ajustée (demande explicite : ne doit
    // jamais déborder la cellule).
    $taille_moy_c = cell2l_taille_ajustee_c($pdf, $moy_str, 'B', $w_moy - 2.4, 14, 8);
    $pdf->SetFont('Arial', 'B', $taille_moy_c);
    $pdf->SetTextColor(0, 130, 0);
    $pdf->Cell($w_moy, $hM2, uc($moy_str), 1, 1, 'C');
    $pdf->SetTextColor(0, 0, 0);

    $pdf->SetX($xM);
    cell2l_c($pdf, $w_moy, $hM3, bt('RANG', 'RANK'), '', 'C', true, 10, 4);
    $pdf->Ln($hM3); $pdf->SetX($xM);
    $taille_rang_c = cell2l_taille_ajustee_c($pdf, $rang_str, 'B', $w_moy - 2.4, 12, 7);
    cell_rang_c($pdf, $w_moy, $hM4, $rang_gen, ' / ' . $nb_classes_c, 1, 'C', $taille_rang_c);
    $pdf->Ln($hM4); $pdf->SetX($xM);

    $pdf->SetX($xM);
    $pdf->SetFont('Arial', 'B', 8.5);
    $pdf->SetTextColor(0, 130, 0);
    $pdf->Cell($w_moy, $hM5, uc($mention_str), 1, 1, 'C');
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('Arial', '', 6.5);

    $pdf->SetY(max($y_res0 + 4 * $h_ligne, $y_bas + 6 * $h_ligne));

    // Décision du conseil
    $pdf->Ln(1);
    $yd = $pdf->GetY();
    $wDec = $uw * 0.55; $wObs = $uw - $wDec;
    $pdf->SetXY($ml, $yd);
    // Police agrandie (demande explicite : c'est la partie la plus importante du bulletin).
    cell2l_c($pdf, $wDec, $h_bas, 'DECISION DU CONSEIL DE CLASSE ET DE DISCIPLINE', 'Decision of the class advice and discipline', 'C', true, 10.5, 8.5);
    cell2l_c($pdf, $wObs, $h_bas, "OBSERVATIONS DU CHEF D'ETABLISSEMENT", "Principal's remarks", 'C', true, 10.5, 8.5);
    $pdf->Ln($h_bas);
    // $decs/$h_dec déjà déclarés avant le tableau (voir plus haut).
    $yd2 = $pdf->GetY();
    // Le cadre OBSERVATIONS occupe tout l'espace restant jusqu'au bas de page
    // (proportionnel à ce qu'il reste, pas une hauteur fixe). Le QR code de
    // vérification est désormais dessiné À L'INTÉRIEUR de ce même cadre (voir
    // plus bas), donc plus besoin de réserver de place en dessous. Ne descend
    // jamais sous la hauteur de la liste DECISION. $bas_dispo_c déjà déclaré
    // avant le tableau.
    $h_obs_box_c = max(count($decs) * $h_dec, $bas_dispo_c - $yd2);
    foreach ($decs as $i => $dec) {
        $y_row = $yd2 + $i * $h_dec;
        // Mêmes règles automatiques que secondaire/technique/pages/bulletins/pdf.php.
        $checked = ($i === 0 && $moy_gen !== null && $moy_gen >= 10)
                || ($i === 2 && $moy_gen !== null && $moy_gen < 8)
                || ($i === 3 && ($avert_cond_c || $blame_cond_c));
        // Case à cocher réduite au minimum lisible (demande explicite).
        checkbox_ltm_c($pdf, $ml + 1.2, $y_row + $h_dec / 2 - 1, $checked, 2);
        $pdf->SetXY($ml + 5.5, $y_row);
        $pdf->SetFont('Arial', 'B', 7.5);
        $dec = bl($dec[0], $dec[1]);
        $txt_fr = uc($dec[0] . (bulletin_ar() ? '' : ' / '));
        $w_fr   = $pdf->GetStringWidth($txt_fr) + (bulletin_ar() ? 2 : 0);   // arabe : écart avant le français
        $pdf->Cell($w_fr, $h_dec, $txt_fr, 0, 0, 'L');
        // Texte anglais agrandi (demande explicite) — même taille que le
        // français, seul le style (italique) les distingue.
        $pdf->SetFont('Arial', 'I', 7.5);
        $pdf->Cell($wDec - 7.5 - $w_fr, $h_dec, uc($dec[1]), 0, 1, 'L');
        $pdf->Rect($ml, $y_row, $wDec, $h_dec);
    }
    // Dernière cellule (vide) qui complète la liste DECISION jusqu'au bas du
    // cadre OBSERVATIONS d'en face, pour que les deux colonnes finissent à la
    // même hauteur — c'est DANS cette dernière cellule, aligné à droite,
    // qu'est dessiné le QR code de vérification (demande explicite), et non
    // plus dans le cadre OBSERVATIONS.
    $y_fill_c   = $yd2 + count($decs) * $h_dec;
    $h_rempli_c = $h_obs_box_c - count($decs) * $h_dec;
    if ($h_rempli_c > 0.01) {
        $pdf->Rect($ml, $y_fill_c, $wDec, $h_rempli_c);
    }

    // QR code de vérification d'authenticité — dans la dernière cellule de
    // DECISION, aligné à droite, avec la photo de l'élève incrustée au
    // centre. Plus de légende "Scannez..." sous le QR (supprimée, demande explicite).
    require_once __DIR__ . '/../../../commun/pdf/verif_lib.php';
    require_once __DIR__ . '/../../../commun/pdf/qrcode.php';

    if ($h_rempli_c > 15 && !$qr_dans_gab) {
        $verif_url_c = bulletin_verif_url(
            $id_eleve,
            $is_seq_mode ? 'seq' : 'trim',
            $is_seq_mode ? $id_seq : $id_trim,
            id_affichage_eleve($eleve)
        );
        $photo_path_c = !empty($eleve['photo']) ? photo_sec_fichier_tmp((int) $eleve['id']) : '';

        // Cache disque déterministe (au lieu d'un tempnam() régénéré puis
        // supprimé à CHAQUE élève, à CHAQUE génération du PDF de classe) :
        // mesuré, le rendu QR (encodage + correction d'erreur 'qr-h') coûte
        // à lui seul ~190ms/élève, soit la quasi-totalité du temps de la
        // page (~18s sur ~33s pour 94 élèves) — un simple bug de comptage de
        // requêtes ne l'aurait jamais révélé (aucune requête SQL ici).
        // Nom dérivé du contenu exact encodé dans le QR ($verif_url_c, déjà
        // déterministe : id_eleve+vue+période+matricule+secret HMAC — voir
        // primaire/pdf/verif_lib.php::bulletin_verif_url()) + de la date de
        // modification de la photo incrustée, pour qu'un changement de photo
        // invalide automatiquement l'ancien cache (garde-fou : jamais servir
        // un QR périmé).
        $qr_cache_dir_c = __DIR__ . '/../../../../assets/uploads/qr_cache/';
        if (!is_dir($qr_cache_dir_c)) @mkdir($qr_cache_dir_c, 0775, true);
        $qr_photo_mtime_c = ($photo_path_c !== '' && is_file($photo_path_c)) ? filemtime($photo_path_c) : 0;
        $qr_tmp_c = $qr_cache_dir_c . 'qr_' . md5($verif_url_c . '|' . $qr_photo_mtime_c) . '.png';
        if (!is_file($qr_tmp_c)) {
            $qr_gen_c = new QRCode($verif_url_c, ['s' => 'qr-h']); // qr-h = correction d'erreur élevée (impression papier)
            $qr_img_c = $qr_gen_c->render_image();
            qr_incruster_photo_c($qr_img_c, $photo_path_c);
            imagepng($qr_img_c, $qr_tmp_c);
        }

        $qr_size_c = min(26, $wDec - 6, $h_rempli_c - 4);
        $qr_x_c    = $ml + $wDec - $qr_size_c - 3; // aligné à droite
        // Aligné en bas, à 2mm de la ligne finale du tableau (demande
        // explicite) — identique à secondaire/technique/pages/bulletins/pdf.php.
        $qr_y_c    = $y_fill_c + $h_rempli_c - $qr_size_c - 2;
        $pdf->Image($qr_tmp_c, $qr_x_c, $qr_y_c, $qr_size_c, $qr_size_c, 'PNG');
    }

    $pdf->SetFont('Arial', '', 6);
    $pdf->SetXY($ml + $wDec, $yd2);
    $pdf->MultiCell($wObs, $h_obs_box_c, '', 1, 'L');

    // Signature — remontée et centrée (demande explicite). Décalage fixe
    // (pas proportionnel à $h_obs_box_c, qui peut désormais être grand) pour
    // que le bloc reste en haut du cadre quelle que soit sa hauteur réelle.
    // Police agrandie (demande explicite).
    $pdf->SetFont('Arial', '', 8.5);
    $pdf->SetXY($ml + $wDec, $yd2 + 6);
    $pdf->Cell($wObs, 5.5, uc((get_etablissement()['ville'] ?? '') . bt(', le ', ', on ') . date('d-m-Y') . '.'), 0, 1, 'C');
    $pdf->SetX($ml + $wDec);
    $pdf->SetFont('Arial', 'I', 7.5);
    $pdf->Cell($wObs, 4.5, bt('On', 'Le'), 0, 1, 'C');
    $pdf->Ln(2.5);
    $pdf->SetX($ml + $wDec);
    $pdf->SetFont('Arial', 'B', 8.5);
    $pdf->Cell($wObs, 5.5, uc(mb_strtoupper(bt(titre_chef_etablissement(), titre_chef_etablissement('en'))) . ','), 0, 1, 'C');
    $pdf->SetX($ml + $wDec);
    $pdf->SetFont('Arial', 'I', 7.5);
    $pdf->Cell($wObs, 4.5, uc(bt(titre_chef_etablissement('en'), titre_chef_etablissement())), 0, 1, 'C');

    // Signature numérique (uniquement si demandée à l'impression — jamais
    // automatique — et si l'admin en a configuré une dans les paramètres).
    if (($_GET['signature'] ?? '0') === '1') {
        $sig_w = 22;
        $ph = $pdf->GetPageHeight();
        $sx = $ml + $wDec + ($wObs - $sig_w) / 2;
        $sy = $pdf->GetY() + 0.5;
        pdf_signature_appliquer($pdf, 'bulletin_trimestriel_classe', 'chef_etablissement', 0, 0, $pw, $ph, [
            'x_pct' => $sx / $pw * 100, 'y_pct' => $sy / $ph * 100, 'w_pct' => $sig_w / $pw * 100, 'h_pct' => null,
        ]);
    }

    // Mention copyright en bas de page, centrée, à l'intérieur du cadre
    // extérieur (demande explicite) — identique à secondaire/technique/pages/bulletins/pdf.php.
    $pdf->SetFont('Arial', '', 6.5);
    $pdf->SetXY($ml, $pdf->GetPageHeight() - 9);
    $pdf->Cell($uw, 4, uc(siges_copyright()), 0, 1, 'C');
}

// Sortie
$mode   = $dl ? 'D' : 'I';
$cl_db  = db_one("SELECT designation FROM classe WHERE id=?", [$id_classe]);
$suffix = preg_replace('/\W+/', '_', $cl_db['designation'] ?? 'classe');
$pdf->Output($mode, 'bulletins_' . $suffix . '.pdf');