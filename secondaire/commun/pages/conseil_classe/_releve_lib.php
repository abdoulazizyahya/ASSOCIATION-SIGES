<?php
/**
 * Mise en page commune des relevés de notes (pdf_releve.php, trimestre ;
 * pdf_releve_annuel.php, année) : largeur des colonnes et nom des matières
 * écrit de bas en haut dans l'en-tête.
 */

/**
 * Largeurs des colonnes (mm). Toutes les matières tiennent TOUJOURS dans la
 * largeur utile : avant, au-delà d'une vingtaine de matières, les dernières
 * colonnes, la moyenne, le rang et les observations sortaient de la feuille
 * (notes « manquantes » sur le relevé). On rétrécit d'abord les
 * observations, puis les noms et matricules, enfin les colonnes de notes.
 * @return array{no:float, mat_id:float, nom:float, moy:float, rang:float, obs:float, sub:float, f_note:float}
 */
function releve_largeurs(int $nb_mat, float $uw): array {
    $w = ['no' => 8, 'mat_id' => 20, 'nom' => 45, 'moy' => 11, 'rang' => 13, 'obs' => 26];
    $mini = ['obs' => 14, 'nom' => 36, 'mat_id' => 16];
    $sub_min = 8;
    if ($nb_mat > 0) {
        $manque = $sub_min * $nb_mat - ($uw - array_sum($w));
        foreach ($mini as $k => $m) {
            if ($manque <= 0) break;
            $r = min($manque, $w[$k] - $m);
            $w[$k] -= $r; $manque -= $r;
        }
    }
    $w['sub'] = $nb_mat > 0 ? ($uw - array_sum($w)) / $nb_mat : 0;
    $w['f_note'] = $w['sub'] < 8 ? max(5.5, $w['sub'] * 0.85) : 7;   // police des notes adaptée à la colonne
    return $w;
}

/** Plus grande taille (pas de 0.25) pour que $txt tienne dans $largeur. */
function releve_taille_ajustee(FPDF $pdf, string $txt, string $style, float $largeur, float $max, float $min): float {
    for ($t = $max; $t > $min; $t -= 0.25) {
        $pdf->SetFont('Arial', $style, $t);
        if ($pdf->GetStringWidth($txt) <= $largeur) return $t;
    }
    return $min;
}

/**
 * Découpe d'un nom de matière pour un texte vertical : [taille, lignes].
 * $long = longueur disponible (hauteur de la cellule), $epais = épaisseur
 * disponible (largeur de la colonne). Préférence : 1 ligne (7 → 6pt),
 * 2 lignes coupées entre deux mots de la façon la plus équilibrée
 * (7 → 5pt), 3 lignes en dernier recours, puis 1 ligne très réduite.
 */
function releve_lignes_matiere(FPDF $pdf, string $txt, float $long, float $epais): array {
    $mots = preg_split('/\s+/', trim($txt));
    $nb = count($mots);
    $coupes = function (int $n) use ($mots, $nb): array {
        if ($n === 1) return [[implode(' ', $mots)]];
        $res = [];
        if ($n === 2) {
            for ($i = 1; $i < $nb; $i++) $res[] = [implode(' ', array_slice($mots, 0, $i)), implode(' ', array_slice($mots, $i))];
        } else {
            for ($i = 1; $i < $nb - 1; $i++) for ($j = $i + 1; $j < $nb; $j++)
                $res[] = [implode(' ', array_slice($mots, 0, $i)), implode(' ', array_slice($mots, $i, $j - $i)), implode(' ', array_slice($mots, $j))];
        }
        return $res;
    };
    foreach ([[1, 7, 6], [2, 7, 5], [3, 6.5, 4.5], [1, 5.75, 3.5]] as [$n, $t_max, $t_min]) {
        $choix = $coupes($n);
        if (!$choix) continue;
        for ($t = $t_max; $t >= $t_min; $t -= 0.25) {
            if ($t * 0.26 + ($n - 1) * $t * 0.37 > $epais) continue;   // bloc plus épais que la colonne
            $pdf->SetFont('Arial', 'B', $t);
            $mieux = null; $l_mieux = INF;
            foreach ($choix as $lignes) {
                $l = max(array_map(fn($s) => $pdf->GetStringWidth($s), $lignes));
                if ($l < $l_mieux) { $l_mieux = $l; $mieux = $lignes; }
            }
            if ($l_mieux <= $long) return [$t, $mieux];
        }
    }
    return [3.5, [$txt]];
}

/**
 * Nom de matière écrit de bas en haut, centré dans sa cellule
 * ($x, $y, $w × $h), sans jamais l'agrandir ni déborder. $txt déjà en
 * Windows-1252 ; couleur de texte et fond déjà réglés par l'appelant.
 */
function releve_nom_matiere_vertical(FPDF $pdf, float $x, float $y, float $w, float $h, string $txt): void {
    [$t, $lignes] = releve_lignes_matiere($pdf, $txt, $h - 2, $w - 1.2);
    $pdf->SetFont('Arial', 'B', $t);
    $lh = $t * 0.37; $cap = $t * 0.26;
    // Texte tourné de 90° : les lettres « montent » vers la gauche de leur
    // ligne de base ; la 1re ligne est la plus à gauche (lue en premier).
    $xb = $x + ($w - ($cap + (count($lignes) - 1) * $lh)) / 2 + $cap;
    foreach ($lignes as $i => $s) {
        $pdf->TextWithDirection($xb + $i * $lh, $y + $h - ($h - $pdf->GetStringWidth($s)) / 2, $s, 'U');
    }
}
