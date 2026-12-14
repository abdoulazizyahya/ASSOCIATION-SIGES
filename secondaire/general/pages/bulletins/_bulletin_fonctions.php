<?php
// Fonctions du bulletin trimestriel APC (secondaire général), sorties de pdf.php
// pour que le rendu d'un élève (_bulletin_corps.php) puisse être répété pour
// toute une classe sans les redéclarer (30/10/2026).

// Intitulé de compétence limité à 150 caractères sur le bulletin (« ... » s'il est coupé) :
// les textes longs des modèles (jusqu'à 600) ne changent pas la hauteur des lignes.
function comp_court(string $s, int $max = 150): string {
    $s = trim(preg_replace('/\s+/u', ' ', $s));
    if (mb_strlen($s) <= $max) return $s;
    $s = mb_substr($s, 0, $max - 3);
    $p = mb_strrpos($s, ' ');
    if ($p !== false && $p > $max - 30) $s = mb_substr($s, 0, $p);   // coupe sur un mot
    return rtrim($s, " ,;:.-") . '...';
}

function note_eff_comp(int $eid, int $id_comp, array $ni, array $nc, int $nb_ins): ?float {
    if (isset($ni[$eid][$id_comp])) return $ni[$eid][$id_comp];
    $cnt = $nc[$id_comp] ?? 0;
    if ($nb_ins > 0 && $cnt >= ceil($nb_ins / 2)) return 0.0; // absent = 0
    return null;
}

function mat_avg_comp(int $eid, array $comps, array $ni, array $nc, int $nb_ins): ?float {
    $tot = 0; $cnt = 0;
    foreach ($comps as $c) {
        // Classe mixte : matière d'une autre série jamais comptée ; seuil du
        // zéro automatique sur l'effectif du groupe qui la suit.
        $m = (int)($c['id_matiere'] ?? 0);
        if ($m && sec_hors_serie($eid, $m)) continue;
        if (isset($c['exclus'][$eid]) && !isset($ni[$eid][(int)$c['id']])) continue;   // absence justifiée
        $v = note_eff_comp($eid, (int)$c['id'], $ni, $nc, $m ? sec_effectif_groupe($eid, $m, $nb_ins) : $nb_ins);
        if ($v !== null) { $tot += $v; $cnt++; }
    }
    return $cnt > 0 ? $tot / $cnt : null;
}

function fmt_note_b(?float $v): string {
    if ($v === null) return '';
    $s = rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
    // Zéro de tête sur la partie entière (demande explicite) : "4" -> "04",
    // "8.75" -> "08.75" — appliqué à toutes les notes/NxC/moyennes du bulletin.
    [$int, $dec] = array_pad(explode('.', $s, 2), 2, null);
    $int = str_pad($int, 2, '0', STR_PAD_LEFT);
    return $dec !== null ? "$int.$dec" : $int;
}

// appreciation_moyenne_apc() : noyau/fonctions.php (partagée avec le bulletin annuel).

function mention_gen_b(float $a): string {
    return mention_appreciation($a);   // grille d'appréciation (12/12/2026), FR ou EN selon le bulletin
}

function rang_eleve_b(float $avg, array $avgs_sorted): int {
    $r = 1; foreach ($avgs_sorted as $a) { if ($a > $avg) $r++; else break; } return $r;
}

function moy_eleve_bull(int $eid, array $discs, array $competences_par_mat, array $ni, array $nc, int $nb_ins, array $mats_avec_notes, int $nb_mats_an, array $annules = []): array {
    // Même calcul que le conseil de classe et les statistiques (14/12/2026) :
    // absences justifiées exclues, « non classé » si l'élève a lui-même
    // composé moins de la moitié des matières (les zéros automatiques ne
    // comptent pas), trimestre annulé = ni moyenne ni rang.
    [$moy, $classe_ok, $coef] = pv_moy_generale_comp($eid, $discs, $competences_par_mat, $ni, $nc, $nb_ins, $mats_avec_notes, $nb_mats_an, $annules);
    return [$moy, $classe_ok, $coef];
}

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

function cell_rang(FPDF $pdf, float $w, float $h, ?int $rang, string $suffixe, int $border, string $align, float $taille, bool $bold = true, string $sans_rang = '-'): void {
    $x = $pdf->GetX(); $y = $pdf->GetY();
    $style = $bold ? 'B' : '';
    if ($border) { $pdf->Rect($x, $y, $w, $h); }
    if ($rang === null) {
        $pdf->SetFont('Arial', $style, $taille);
        $pdf->SetXY($x, $y);
        $pdf->Cell($w, $h, u($sans_rang), 0, 0, $align);   // « - », « Non classé » ou « Annulé »
        $pdf->SetXY($x + $w, $y);
        return;
    }

    $part1 = (string)$rang;
    $ord = rang_suffixe($rang);   // « e », ou « st/nd/rd/th » (section anglophone)
    $taille_e = round($taille * 0.62, 2);
    $pdf->SetFont('Arial', $style, $taille);
    $w1 = $pdf->GetStringWidth($part1);
    $w2 = $pdf->GetStringWidth(u($suffixe));
    $pdf->SetFont('Arial', $style, $taille_e);
    $we = $pdf->GetStringWidth($ord);
    $total = $w1 + $we + $w2;
    if ($align === 'C')     { $x0 = $x + ($w - $total) / 2; }
    elseif ($align === 'R') { $x0 = $x + $w - $total - 1.2; }
    else                    { $x0 = $x + 1.2; }

    $pdf->SetFont('Arial', $style, $taille);
    $pdf->SetXY($x0, $y);
    $pdf->Cell($w1, $h, $part1, 0, 0, 'L');

    $raise = $taille * 0.12; // décalage vertical approximatif (mm)
    $pdf->SetXY($x0 + $w1, $y - $raise);
    $pdf->SetFont('Arial', $style, $taille_e);
    $pdf->Cell($we, $h, $ord, 0, 0, 'L');

    $pdf->SetXY($x0 + $w1 + $we, $y);
    $pdf->SetFont('Arial', $style, $taille);
    $pdf->Cell($w2, $h, u($suffixe), 0, 0, 'L');

    $pdf->SetXY($x + $w, $y);
}

function cell2l_taille_ajustee(FPDF $pdf, string $texte, string $style, float $largeur_max, float $taille_max, float $taille_min): float {
    $taille = $taille_max;
    $pdf->SetFont('Arial', $style, $taille);
    while ($taille > $taille_min && $pdf->GetStringWidth(u($texte)) > $largeur_max) {
        $taille -= 0.25;
        $pdf->SetFont('Arial', $style, $taille);
    }
    return $taille;
}

function cell2l(FPDF $pdf, float $w, float $h, string $fr, string $en, string $align = 'L', bool $fill = false, float $taille_fr = 6, float $taille_en = 4.3, ?array $fill_color = null, bool $tight = false): void {
    [$fr, $en] = bl($fr, $en);   // section anglophone : l'anglais à la place du français
    $x = $pdf->GetX(); $y = $pdf->GetY();
    if ($fill) { $fill_color = $fill_color ?? couleur_pdf('bandeau_section'); $pdf->SetFillColor($fill_color[0], $fill_color[1], $fill_color[2]); $pdf->Rect($x, $y, $w, $h, 'F'); }
    $pdf->Rect($x, $y, $w, $h);
    // Marge de sécurité (offset 0.8+0.4 + cMargin interne de Cell()) — même
    // principe que fpdf_texte_ajuste() ailleurs dans ce fichier.
    $dispo = $w - 2.4;
    if ($en === '') {
        $taille_fr = cell2l_taille_ajustee($pdf, $fr, 'B', $dispo, $taille_fr, 5.5);
        $pdf->SetFont('Arial', 'B', $taille_fr);
        $pdf->SetXY($x + 0.8, $y);
        $pdf->Cell($w - 1.2, $h, u($fr), 0, 0, $align);
    } else {
        $taille_fr = cell2l_taille_ajustee($pdf, $fr, 'B', $dispo, $taille_fr, 5.5);
        $taille_en = cell2l_taille_ajustee($pdf, $en, 'I', $dispo, $taille_en, 4.5);
        // Interligne FR/EN resserré (demande explicite) : quasiment plus de
        // marge morte entre les 2 lignes, pour laisser le plus de place
        // possible au texte lui-même. $tight (demande explicite, case
        // d'identification élève) va plus loin : répartition stricte 50/50
        // sans aucun décalage haut, pour 2 lignes de MÊME taille de police.
        if ($tight) {
            [$y_fr, $h_fr, $y_en, $h_en] = [$y, $h * 0.5, $y + $h * 0.5, $h * 0.5];
        } else {
            [$y_fr, $h_fr, $y_en, $h_en] = [$y + $h * 0.02, $h * 0.52, $y + $h * 0.54, $h * 0.44];
            // Jamais plus grand que la demi-ligne (1 pt = 0.3528 mm) : sinon le
            // français et l'anglais se chevauchent (30/10/2026).
            $taille_fr = min($taille_fr, max(5.5, $h_fr / 0.3528 * 1.15));
            $taille_en = min($taille_en, max(4.5, $h_en / 0.3528 * 1.15));
        }
        $pdf->SetFont('Arial', 'B', $taille_fr);
        $pdf->SetXY($x + 0.8, $y_fr);
        $pdf->Cell($w - 1.2, $h_fr, u($fr), 0, 0, $align);
        $pdf->SetFont('Arial', 'I', $taille_en);
        $pdf->SetXY($x + 0.8, $y_en);
        $pdf->Cell($w - 1.2, $h_en, u($en), 0, 0, $align);
    }
    $pdf->SetXY($x + $w, $y);
}

function comp_wrap_lignes(FPDF $pdf, string $texte, float $largeur, float $taille, string $style = ''): int {
    $pdf->SetFont('Arial', $style, $taille);
    $mots = preg_split('/\s+/u', trim($texte));
    $lignes = 1; $cur = '';
    foreach ($mots as $mot) {
        $essai = $cur === '' ? $mot : $cur . ' ' . $mot;
        if ($pdf->GetStringWidth(u($essai)) > $largeur - 2.4 && $cur !== '') {
            $lignes++; $cur = $mot;
        } else {
            $cur = $essai;
        }
    }
    return max(1, $lignes);
}

// Compétence rédigée en arabe avec son intitulé français (migration v49,
// 13/12/2026) : le bulletin l'affiche en deux parties, le français puis
// l'arabe, en gras et agrandi de COMP_AR_ECHELLE (police arabe de l'école).
const COMP_AR_ECHELLE = 1.4;
const COMP_AR_ECART   = 0.2;   // espace entre le français et l'arabe (en lignes)

/** [français, arabe] si la compétence est en arabe et traduite, sinon null. */
function comp_fr_ar(?array $c): ?array {
    $ar = trim((string) ($c['libelle'] ?? ''));
    $fr = trim((string) ($c['libelle_fr'] ?? ''));
    if ($fr === '' || !ar_contient($ar)) return null;
    return [comp_court($fr), $ar];
}

/**
 * Nombre de lignes (de hauteur ordinaire) occupées par une compétence :
 * une ligne arabe agrandie compte pour COMP_AR_ECHELLE ligne (non arrondi).
 */
function comp_nb_lignes(FPDF $pdf, array $c, float $largeur, float $taille): float {
    $bi = comp_fr_ar($c);
    if (!$bi) return comp_wrap_lignes($pdf, (string) ($c['libelle'] ?? ''), $largeur, $taille);
    $n_fr = comp_wrap_lignes($pdf, $bi[0], $largeur, $taille);
    $n_ar = comp_wrap_lignes($pdf, $bi[1], $largeur, $taille * COMP_AR_ECHELLE, 'B');
    $pdf->SetFont('Arial', '', $taille);
    return $n_fr + COMP_AR_ECART + $n_ar * COMP_AR_ECHELLE;
}

/**
 * Dessine l'intitulé d'une compétence à la position courante, sur la
 * largeur $w, avec une hauteur de ligne $h (police courante = $taille).
 * Arabe traduit : français à gauche, puis arabe gras agrandi à droite.
 */
function comp_dessiner(FPDF $pdf, ?array $c, float $w, float $h, float $taille, string $defaut = ''): void {
    $bi = comp_fr_ar($c);
    if (!$bi) {
        $txt = $c ? (string) ($c['libelle'] ?? '') : $defaut;
        $pdf->MultiCell($w, $h, u($txt), 0, ar_contient($txt) ? 'R' : 'L', false);   // arabe seul : à droite
        return;
    }
    $x = $pdf->GetX();
    $pdf->MultiCell($w, $h, u($bi[0]), 0, 'L', false);
    $pdf->SetXY($x, $pdf->GetY() + $h * COMP_AR_ECART);
    $pdf->SetFont('Arial', 'B', $taille * COMP_AR_ECHELLE);
    $pdf->MultiCell($w, $h * COMP_AR_ECHELLE, $bi[1], 0, 'R', false);
    $pdf->SetFont('Arial', '', $taille);
}

