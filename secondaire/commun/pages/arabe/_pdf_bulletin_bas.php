<?php
// secondaire/commun/pages/arabe/_pdf_bulletin_bas.php — partie basse du
// bulletin trimestriel arabe (sous le tableau des notes) : 8 modèles au
// choix (13/12/2026), ?modele=1..8 dans pdf_bulletin.php. Tous gardent les
// libellés sur UNE ligne (français à gauche, arabe à droite) et finissent
// par les cadres de signature ; ar_bas_modele() retourne la position du
// cadre du chef d'établissement (signature numérique).
//   1 Bande de résultats + 3 tableaux (Discipline | Travail | Profil)
//   2 Carte « Résultat » à gauche + Discipline / Travail / Profil à droite 
//   3 Grille bilingue à deux colonnes (12 indicateurs)
//   4 Résultats + graphique élève / classe par groupe de matières
//   5 Décision du conseil de classe (cases à cocher)
//   6 Échelle de position 0–20 (élève, classe, premier, dernier)
//   7 Résultats + cadre « Appréciation de l'enseignant » à lignes
//   8 Grand format minimaliste, grands cadres de signature
//   9 PAR DÉFAUT — modèle 2 compact (maquette abz.png) : tableau des matières réduit,
//     Résultat + Profil à gauche, Discipline | Travail + 2 signatures à droite

/** Données de la partie basse, communes aux 8 modèles. */
function ar_donnees_bas(array $res, int $eid, array $seqs, array $trim, array $classe, string $val_annee, array $e): array {
    $moy = $res['moy'][$eid] ?? null;
    $annuel = !empty($res['annuel']);
    $abs = $annuel ? eleve_absence_annuelle((string) $e['matricule'], (int) $classe['id'], (int) $trim['id_annee'])
                   : eleve_absence_trimestre((string) $e['matricule'], (int) $trim['id'], (int) $classe['id'], $val_annee);
    $abs_nj = (int) round($abs['non_jus']);
    // Non classé (moins de la moitié des matières composées) ou trimestre
    // annulé : rang remplacé par « N.C » / « Annulé », ni distinction ni décision.
    $classe_ok = !empty($res['classable'][$eid]);
    $rang = $res['rang'][$eid] ?? (!empty($res['annule'][$eid]) ? 'Annulé' : ($moy !== null ? 'N.C' : null));
    $fel = $classe_ok && pv_felicitation($moy, $abs_nj) === 'Oui';
    $enc = $classe_ok && !$fel && pv_encouragement($moy, $abs_nj) === 'Oui';          // distinctions exclusives : la plus haute
    $th  = $classe_ok && !$fel && !$enc && pv_tableau_honneur($moy, $abs_nj) === 'Oui';
    $dist = $fel ? ['Félicitations', 'تهنئة'] : ($enc ? ['Encouragements', 'تشجيع'] : ($th ? ["Tableau d'honneur", 'لوحة الشرف'] : ['—', '—']));
    $coef_tot = array_sum(array_map(fn($m) => (int) $m['coef'], $res['matieres']));
    $ev = [];
    foreach ($seqs as $s) $ev[] = ['num' => $s['numero'], 'moy' => $res['moy_seq'][$eid][(int) $s['id']] ?? null, 'rang' => $res['rang_seq'][$eid][(int) $s['id']] ?? null];
    $grp = [];
    foreach ($res['groupes'] as $g) {
        $cl = array_values(array_filter(array_map(fn($k) => ar_groupe_eleve($res, (int) $k, $g['mats'])[0], array_keys($res['eleves'])), fn($v) => $v !== null));
        $grp[] = ['fr' => $g['fr'], 'ar' => $g['ar'], 'eleve' => ar_groupe_eleve($res, $eid, $g['mats'])[0], 'classe' => $cl ? array_sum($cl) / count($cl) : null];
    }
    return [
        'moy' => $moy, 'rang' => $rang, 'n' => $res['profil']['classes'],
        'appr_ar' => ar_appreciation($moy) ?: '—', 'appr_fr' => $moy === null ? '' : mention_appreciation($moy, false),
        'dist' => $dist, 'fel' => $fel, 'enc' => $enc, 'th' => $th,
        'abs_j' => (int) round($abs['jus']), 'abs_nj' => $abs_nj,
        'points' => $res['points'][$eid] ?? null, 'coef_tot' => $coef_tot, 'pts_max' => 20 * $coef_tot,
        'ev' => $ev, 'profil' => $res['profil'], 'groupes' => $grp,
        // Bulletin annuel : lignes « Moy. trim. n » et décision automatique
        // (pas de conseil de classe arabe : moyenne annuelle >= 10 -> admis).
        'annuel' => $annuel,
        'ev_lib' => $annuel ? ['Moy. trim. ', 'معدل الثلاثي '] : ['Moy. éval. ', 'معدل التقويم '],
        'ev_court' => $annuel ? ['Trim. ', 'الثلاثي '] : ['Éval. ', 'التقويم '],
        'decision' => !$annuel || $moy === null ? null
            : (!$classe_ok ? ['Non classé', 'غير مصنف']
            : (round($moy, 2) >= 10 ? [strtoupper((string) $e['sexe']) === 'F' ? 'Admise' : 'Admis', 'ناجح']
                                    : ['Redouble', 'يعيد السنة'])),
    ];
}

function ar_rang_txt(int|string|null $r): string { return is_string($r) ? $r : ($r ? $r . ($r === 1 ? 'er' : 'e') : '—'); }
/** « 3e / 40 », ou « N.C » / « Annulé » seul (élève non classé). */
function ar_rang_sur(array $d): string { return ar_rang_txt($d['rang']) . (is_int($d['rang']) ? ' / ' . $d['n'] : ''); }
function ar_rouge(?float $v): ?array { return $v !== null && $v < 10 ? AR_ROUGE : null; }

/** Cadres de signature (intitulé sur une ligne) ; retourne [x, y, w] du cadre du chef. */
function ar_bas_signatures(PDF_BULLETIN_AR $pdf, float $X0, float $W, float $y, string $chef, string $lieu, ?array $titres = null): array {
    $titres ??= [['Le parent', 'ولي الأمر'], ["L'enseignant(e)", 'الأستاذ'], [$chef, 'مدير المؤسسة']];
    $n = count($titres); $ws = $W / $n; $hs = max(12, 287 - $y - 7);
    $pdf->SetFillColor(...AR_C_ENTETE);
    foreach ($titres as $i => [$f, $a]) {
        $pdf->lib($X0 + $i * $ws, $y, $ws, 7, $f, $a, true, 9.5, 13);
        $pdf->Rect($X0 + $i * $ws, $y + 7, $ws, $hs);
    }
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetXY($X0 + ($n - 1) * $ws, $y + 7.8);
    $pdf->Cell($ws - 2, 4, u($lieu . ', le ' . date('d/m/Y')), 0, 0, 'R');
    // [x, y, w] du cadre du chef, puis x, bas et hauteur du PREMIER cadre (QR de vérification).
    return [$X0 + ($n - 1) * $ws, $y + 7, $ws, $X0, $y + 7 + $hs, $hs];
}

/** Tableau titre + lignes « libellé FR / AR | valeur », hauteur totale imposée. */
function ar_bas_tableau(PDF_BULLETIN_AR $pdf, float $x, float $y, float $w, float $wv, float $h, string $fr, string $ar, array $lignes,
                        float $t_val = 11.5, ?array $fond = null): void {
    $ht = 6.5;
    $pdf->SetFillColor(...AR_C_ENTETE);
    $pdf->lib($x, $y, $w, $ht, $fr, $ar, true, 9.5, 13, 'C');
    $hl = ($h - $ht) / max(1, count($lignes));
    foreach ($lignes as $j => $l) {
        [$lf, $la, $v] = $l; $rgb = $l[3] ?? null;
        $yy = $y + $ht + $j * $hl;
        $pdf->SetFillColor(...($fond ?? AR_C_SOUS));
        $pdf->lib($x, $yy, $w - $wv, $hl, $lf, $la, true, 8.5, 12);
        $pdf->val($x + $w - $wv, $yy, $wv, $hl, $v, 'B', $t_val, 'C', false, true, $rgb);
    }
}

/** Case « titre sur une ligne » + grande valeur (+ petite précision à droite). */
function ar_bas_tuile(PDF_BULLETIN_AR $pdf, float $x, float $y, float $w, float $ht, float $hv, string $fr, string $ar, string $v,
                      string $sous = '', float $t = 17, ?array $rgb = null): void {
    $pdf->SetFillColor(...AR_C_ENTETE);
    $pdf->lib($x, $y, $w, $ht, $fr, $ar, true, 9.5, 13);
    $pdf->SetFillColor(...AR_C_TOTAL);
    $pdf->Rect($x, $y + $ht, $w, $hv, 'DF');
    $ws = $sous !== '' ? min($w * 0.42, 22) : 0;
    $pdf->val($x, $y + $ht, $w - $ws, $hv, $v, 'B', $t, 'C', false, false, $rgb);
    if ($sous !== '') $pdf->val($x + $w - $ws - 1, $y + $ht, $ws, $hv, $sous, 'B', 9, 'L', false, false, [70, 70, 70]);
}

function ar_bas_tuiles4(PDF_BULLETIN_AR $pdf, array $d, float $X0, float $W, float $y, float $ht = 6.5, float $hv = 10): float {
    $t = [['MOYENNE', 'المعدل', $d['moy'] === null ? '—' : nb($d['moy']), '/ 20', 46, 20, ar_rouge($d['moy'])],
          ['RANG', 'الترتيب', ar_rang_txt($d['rang']), is_int($d['rang']) ? 'sur ' . $d['n'] : '', 40, 17, null],
          ['APPRÉCIATION', 'التقدير', $d['appr_ar'], $d['appr_fr'], 56, 17, null],
          ['DISTINCTION', 'التنويه', $d['dist'][1], $d['dist'][0] === '—' ? '' : $d['dist'][0], 52, 16, null]];
    $x = $X0;
    foreach ($t as [$f, $a, $v, $s, $w, $tt, $rgb]) { ar_bas_tuile($pdf, $x, $y, $w * $W / 194, $ht, $hv, $f, $a, $v, $s, $tt, $rgb); $x += $w * $W / 194; }
    $pdf->SetLineWidth(0.5); $pdf->Rect($X0, $y, $W, $ht + $hv); $pdf->SetLineWidth(0.2);
    return $y + $ht + $hv;
}

function ar_lignes_discipline(array $d): array {
    return [['Abs. justifiées', 'غياب مبرر', $d['abs_j'] . ' h'], ['Abs. non just.', 'غياب غير مبرر', $d['abs_nj'] . ' h'],
            ['Total absences', 'مجموع الغياب', ($d['abs_j'] + $d['abs_nj']) . ' h']];
}
function ar_lignes_travail(array $d): array {
    $l = [];
    foreach ($d['ev'] as $v) $l[] = [$d['ev_lib'][0] . $v['num'], $d['ev_lib'][1] . $v['num'], $v['moy'] === null ? '—' : nb($v['moy']) . ($v['rang'] ? ' (' . $v['rang'] . 'e)' : ''), ar_rouge($v['moy'])];
    $l[] = ['Total points', 'مجموع النقاط', $d['points'] === null ? '—' : nb($d['points']) . ' / ' . $d['pts_max']];
    $l[] = ['Coefficients', 'المعاملات', (string) $d['coef_tot']];
    return $l;
}
function ar_lignes_profil(array $d): array {
    $p = $d['profil'];
    return [['Moy. de la classe', 'معدل القسم', nb($p['moy_classe']) ?: '—'], ['Moy. du premier', 'معدل الأول', nb($p['premier']) ?: '—'],
            ['Moy. du dernier', 'معدل الأخير', nb($p['dernier']) ?: '—'], ['Élèves classés', 'عدد المرتبين', $p['classes'] . ' / ' . $p['effectif']],
            ['Taux de réussite', 'نسبة النجاح', $p['taux'] === null ? '—' : nb($p['taux'], 1) . ' %']];
}

/** Carte « Résultat » (modèles 2 et 9) : moyenne en grand, rang, appréciation, distinction. */
function ar_bas_carte(PDF_BULLETIN_AR $pdf, array $d, float $X0, float $y, float $wc, float $h): void {
    $pdf->SetFillColor(...AR_C_ENTETE);
    $pdf->lib($X0, $y, $wc, 8, !empty($d['annuel']) ? 'RÉSULTAT ANNUEL' : 'RÉSULTAT', !empty($d['annuel']) ? 'النتيجة السنوية' : 'نتيجة الثلاثي', true, 10.5, 14, 'C');
    $pdf->SetFillColor(...AR_C_TOTAL);
    $pdf->Rect($X0, $y + 8, $wc, $h - 8, 'DF');
    $pdf->val($X0, $y + 9, $wc, 15, $d['moy'] === null ? '—' : nb($d['moy']), 'B', 30, 'C', false, false, ar_rouge($d['moy']));
    $pdf->val($X0, $y + 22, $wc, 5, 'sur 20', 'B', 9, 'C', false, false, [70, 70, 70]);
    $pdf->Line($X0 + 4, $y + 28, $X0 + $wc - 4, $y + 28);
    $pdf->lib($X0 + 2, $y + 29, $wc - 4, 7, 'Rang : ' . ar_rang_sur($d), 'الترتيب', false, 11, 13);
    $pdf->val($X0, $y + 37, $wc, 9, $d['appr_ar'], 'B', 20);
    if (!empty($d['decision'])) {          // bulletin annuel : décision automatique
        $pdf->SetFillColor(...($d['decision'][1] === 'ناجح' ? [220, 252, 231] : [254, 226, 226]));
        $pdf->lib($X0 + 2, $y + 45.5, $wc - 4, 6, 'Décision : ' . $d['decision'][0], 'القرار : ' . $d['decision'][1], true, 9.5, 12.5);
    } else {
        $pdf->val($X0, $y + 45.5, $wc, 5, $d['appr_fr'] . ($d['dist'][0] !== '—' ? '  ·  ' . $d['dist'][0] : ''), 'B', 9, 'C', false, false, [70, 70, 70]);
    }
    $pdf->SetLineWidth(0.6); $pdf->Rect($X0, $y, $wc, $h); $pdf->SetLineWidth(0.2);
}

/** Dessine la partie basse selon le modèle ; retourne [x, y, w] du cadre de signature du chef. */
function ar_bas_modele(PDF_BULLETIN_AR $pdf, int $modele, array $d, float $X0, float $W, float $y, string $chef, string $lieu): array {
    switch ($modele) {

    // ── 9. Maquette abz.png : à gauche Résultat + Profil de la classe ;
    //       à droite Discipline | Travail puis signatures Enseignant | Principal ──
    case 9:
        $wc = 64; $hc = 52; $xr = $X0 + $wc + 2; $wr = $W - $wc - 2; $bas = 287;
        ar_bas_carte($pdf, $d, $X0, $y, $wc, $hc);
        $p = $d['profil'];
        ar_bas_tableau($pdf, $X0, $y + $hc + 2, $wc, 19, $bas - ($y + $hc + 2), 'PROFIL DE LA CLASSE', 'ملخص القسم', [
            ['Moy. gén. classe', 'معدل القسم', nb($p['moy_classe']) ?: '—'],
            ['Moy. du premier', 'معدل الأول', nb($p['premier']) ?: '—'],
            ['Moy. du dernier', 'معدل الأخير', nb($p['dernier']) ?: '—'],
            ['Effectif', 'العدد', (string) $p['effectif']],
            ['Élèves classés', 'عدد المرتبين', $p['classes'] . ' / ' . $p['effectif']],
            ['Taux de réussite', 'نسبة النجاح', $p['taux'] === null ? '—' : nb($p['taux'], 1) . ' %']], 13);
        $ht = 30;
        ar_bas_tableau($pdf, $xr, $y, $wr / 2, 15, $ht, 'DISCIPLINE', 'الانضباط', ar_lignes_discipline($d), 13);
        ar_bas_tableau($pdf, $xr + $wr / 2, $y, $wr / 2, 24, $ht, 'TRAVAIL', 'العمل', array_slice(ar_lignes_travail($d), 0, 3), 12);
        return ar_bas_signatures($pdf, $xr, $wr, $y + $ht + 2, $chef, $lieu, [["L'enseignant(e)", 'الأستاذ'], [$chef, 'مدير المؤسسة']]);

    // ── 2. Carte « Résultat » à gauche, Discipline / Travail / Profil à droite ──
    case 2:
        $h = 52; $wc = 64;
        ar_bas_carte($pdf, $d, $X0, $y, $wc, $h);
        $xr = $X0 + $wc + 2; $wr = $W - $wc - 2;
        ar_bas_tableau($pdf, $xr, $y, $wr / 2, 15, 26, 'DISCIPLINE', 'الانضباط', ar_lignes_discipline($d));
        ar_bas_tableau($pdf, $xr + $wr / 2, $y, $wr / 2, 24, 26, 'TRAVAIL', 'العمل', array_slice(ar_lignes_travail($d), 0, 3), 11);
        // Profil de la classe : un seul bloc, 2 colonnes × 3 lignes.
        $p = $d['profil'];
        $pr = [[['Moy. gén. classe', 'معدل القسم', nb($p['moy_classe']) ?: '—'],
                ['Moy. du premier', 'معدل الأول', nb($p['premier']) ?: '—'],
                ['Moy. du dernier', 'معدل الأخير', nb($p['dernier']) ?: '—']],
               [['Effectif', 'العدد', (string) $p['effectif']],
                ['Élèves classés', 'عدد المرتبين', $p['classes'] . ' / ' . $p['effectif']],
                ['Taux de réussite', 'نسبة النجاح', $p['taux'] === null ? '—' : nb($p['taux'], 1) . ' %']]];
        $pdf->SetFillColor(...AR_C_ENTETE);
        $pdf->lib($xr, $y + 27, $wr, 6.5, 'PROFIL DE LA CLASSE', 'ملخص القسم', true, 9.5, 13, 'C');
        $hl = (25 - 6.5) / 3; $wcol = $wr / 2;
        foreach ($pr as $c => $lignes) foreach ($lignes as $j => [$lf, $la, $v]) {
            $xx = $xr + $c * $wcol; $yy = $y + 33.5 + $j * $hl;
            $pdf->SetFillColor(...AR_C_SOUS);
            $pdf->lib($xx, $yy, $wcol - 19, $hl, $lf, $la, true, 8.5, 12);
            $pdf->val($xx + $wcol - 19, $yy, 19, $hl, $v, 'B', 11.5);
        }
        return ar_bas_signatures($pdf, $X0, $W, $y + $h + 2.5, $chef, $lieu);

    // ── 3. Grille bilingue à deux colonnes ──
    case 3:
        $pdf->SetFillColor(...AR_C_ENTETE);
        $pdf->lib($X0, $y, $W, 7.5, 'RÉSULTATS ET VIE SCOLAIRE DU TRIMESTRE', 'النتائج والحياة المدرسية', true, 11, 14, 'C');
        $p = $d['profil'];
        $g = [['Moyenne', 'المعدل', ($d['moy'] === null ? '—' : nb($d['moy']) . ' / 20'), ar_rouge($d['moy'])],
              ['Rang', 'الترتيب', ar_rang_sur($d)],
              ['Appréciation', 'التقدير', $d['appr_ar']],
              ['Distinction', 'التنويه', $d['dist'][1]],
              ['Total points', 'مجموع النقاط', $d['points'] === null ? '—' : nb($d['points']) . ' / ' . $d['pts_max']],
              ['Coefficients', 'المعاملات', (string) $d['coef_tot']]];
        $dr = [];
        foreach ($d['ev'] as $v) $dr[] = [$d['ev_lib'][0] . $v['num'], $d['ev_lib'][1] . $v['num'], $v['moy'] === null ? '—' : nb($v['moy']) . ($v['rang'] ? ' (' . $v['rang'] . 'e)' : '')];
        $dr[] = ['Abs. justifiées', 'غياب مبرر', $d['abs_j'] . ' h'];
        $dr[] = ['Abs. non justifiées', 'غياب غير مبرر', $d['abs_nj'] . ' h'];
        $dr[] = ['Moy. de la classe', 'معدل القسم', nb($p['moy_classe']) ?: '—'];
        $dr[] = ['Taux de réussite', 'نسبة النجاح', $p['taux'] === null ? '—' : nb($p['taux'], 1) . ' %'];
        $hl = 7; $wc = $W / 2;
        foreach ([$g, array_slice($dr, 0, 6)] as $c => $lignes) {
            foreach ($lignes as $j => $l) {
                $yy = $y + 7.5 + $j * $hl; $xx = $X0 + $c * $wc;
                $pdf->SetFillColor(...($c === 0 && $j < 3 ? AR_C_TOTAL : AR_C_SOUS));
                $pdf->lib($xx, $yy, $wc - 30, $hl, $l[0], $l[1], true, 10, 13);
                $pdf->val($xx + $wc - 30, $yy, 30, $hl, $l[2], 'B', $c === 0 && $j < 3 ? 14 : 12, 'C', false, true, $l[3] ?? null);
            }
        }
        $pdf->SetLineWidth(0.5); $pdf->Rect($X0, $y, $W, 7.5 + 6 * $hl); $pdf->Line($X0 + $wc, $y + 7.5, $X0 + $wc, $y + 7.5 + 6 * $hl); $pdf->SetLineWidth(0.2);
        return ar_bas_signatures($pdf, $X0, $W, $y + 7.5 + 6 * $hl + 2.5, $chef, $lieu);

    // ── 4. Résultats + graphique élève / classe par groupe ──
    case 4:
        $y2 = ar_bas_tuiles4($pdf, $d, $X0, $W, $y, 6.5, 9.5) + 2;
        $wg = 116; $hg = 34;
        $pdf->SetFillColor(...AR_C_ENTETE);
        $pdf->lib($X0, $y2, $wg, 6.5, 'MOYENNE PAR GROUPE : ÉLÈVE / CLASSE', 'المعدل حسب المجموعة', true, 9, 12, 'C');
        $pdf->Rect($X0, $y2 + 6.5, $wg, $hg - 6.5);
        $n = max(1, count($d['groupes'])); $hb = ($hg - 6.5 - 4) / $n; $xl = $X0 + 30; $wl = $wg - 34;
        foreach ([0, 5, 10, 15, 20] as $k => $v) {
            $xx = $xl + $wl * $v / 20;
            $pdf->SetDrawColor(200, 200, 200); $pdf->Line($xx, $y2 + 8, $xx, $y2 + $hg - 2.5); $pdf->SetDrawColor(0, 0, 0);
        }
        $pdf->SetDrawColor(200, 30, 30); $pdf->Line($xl + $wl / 2, $y2 + 8, $xl + $wl / 2, $y2 + $hg - 2.5); $pdf->SetDrawColor(0, 0, 0);
        foreach ($d['groupes'] as $i => $g) {
            $yy = $y2 + 8.5 + $i * $hb;
            $pdf->val($X0 + 1, $yy, 28, $hb, $g['ar'] ?: $g['fr'], 'B', 12, 'R', false, false);
            foreach ([['eleve', [26, 60, 107], 0], ['classe', [190, 190, 190], 1]] as [$cle, $rgb, $k]) {
                $v = $g[$cle]; if ($v === null) continue;
                $pdf->SetFillColor(...$rgb);
                $pdf->Rect($xl, $yy + 0.6 + $k * ($hb / 2 - 0.4), max(0.5, $wl * $v / 20), $hb / 2 - 1, 'F');
                $pdf->val($xl + $wl * $v / 20 + 0.5, $yy + $k * ($hb / 2 - 0.4), 12, $hb / 2, nb($v), 'B', 7.5, 'L', false, false);
            }
        }
        $pdf->SetFillColor(26, 60, 107); $pdf->Rect($X0 + 31, $y2 + $hg - 2.3, 3, 2, 'F');
        $pdf->val($X0 + 34.5, $y2 + $hg - 3, 20, 3.4, 'Élève', 'B', 7, 'L', false, false);
        $pdf->SetFillColor(190, 190, 190); $pdf->Rect($X0 + 52, $y2 + $hg - 2.3, 3, 2, 'F');
        $pdf->val($X0 + 55.5, $y2 + $hg - 3, 30, 3.4, 'Moyenne de la classe', 'B', 7, 'L', false, false);
        $lg = array_merge(array_slice(ar_lignes_discipline($d), 0, 2), array_slice(ar_lignes_profil($d), 0, 2), [ar_lignes_profil($d)[4]]);
        ar_bas_tableau($pdf, $X0 + $wg + 2, $y2, $W - $wg - 2, 17, $hg, 'DISCIPLINE ET CLASSE', 'الانضباط والقسم', $lg, 10.5);
        return ar_bas_signatures($pdf, $X0, $W, $y2 + $hg + 2.5, $chef, $lieu);

    // ── 5. Décision du conseil de classe (cases à cocher) ──
    case 5:
        $h = 44;
        ar_bas_tableau($pdf, $X0, $y, 66, 25, $h, "TRAVAIL DE L'ÉLÈVE", 'عمل التلميذ', [
            ['Moyenne', 'المعدل', $d['moy'] === null ? '—' : nb($d['moy']) . ' / 20', ar_rouge($d['moy'])],
            ['Rang', 'الترتيب', ar_rang_sur($d)],
            ['Appréciation', 'التقدير', $d['appr_ar']],
            ['Total points', 'مجموع النقاط', $d['points'] === null ? '—' : nb($d['points'])],
            ['Moy. de la classe', 'معدل القسم', nb($d['profil']['moy_classe']) ?: '—']], 12.5, AR_C_TOTAL);
        ar_bas_tableau($pdf, $X0 + 66, $y, 58, 13, $h, 'DISCIPLINE', 'الانضباط', ar_lignes_discipline($d), 12);
        $xd = $X0 + 124; $wd = $W - 124;
        $pdf->SetFillColor(...AR_C_ENTETE);
        $pdf->lib($xd, $y, $wd, 6.5, 'DÉCISION DU CONSEIL', 'قرار مجلس القسم', true, 9, 12, 'C');
        $cases = [['Félicitations', 'تهنئة', $d['fel']], ['Encouragements', 'تشجيع', $d['enc']], ["Tableau d'honneur", 'لوحة الشرف', $d['th']],
                  ['Avertissement', 'إنذار', $d['moy'] !== null && $d['moy'] < 8], ['Blâme', 'توبيخ', false]];
        $hc = ($h - 6.5) / count($cases);
        foreach ($cases as $j => [$f, $a, $coche]) {
            $yy = $y + 6.5 + $j * $hc;
            $pdf->SetFillColor(...AR_C_SOUS);
            $pdf->Rect($xd, $yy, $wd, $hc, 'D');
            $pdf->Rect($xd + 2, $yy + ($hc - 4) / 2, 4, 4, $coche ? 'DF' : 'D');
            if ($coche) { $pdf->SetLineWidth(0.6); $pdf->Line($xd + 2.7, $yy + $hc / 2, $xd + 3.8, $yy + $hc / 2 + 1.3); $pdf->Line($xd + 3.8, $yy + $hc / 2 + 1.3, $xd + 5.5, $yy + $hc / 2 - 1.6); $pdf->SetLineWidth(0.2); }
            $pdf->lib($xd + 7, $yy, $wd - 7, $hc, $f, $a, false, 9.5, 12.5);
            $pdf->Rect($xd + 7, $yy, $wd - 7, $hc);
        }
        return ar_bas_signatures($pdf, $X0, $W, $y + $h + 2.5, $chef, $lieu);

    // ── 6. Échelle de position 0–20 ──
    case 6:
        $y2 = ar_bas_tuiles4($pdf, $d, $X0, $W, $y, 6.5, 9.5) + 2;
        $hs = 24;
        $pdf->SetFillColor(...AR_C_ENTETE);
        $pdf->lib($X0, $y2, $W, 6, "POSITION DE L'ÉLÈVE DANS LA CLASSE", 'موقع التلميذ في القسم', true, 9, 12, 'C');
        $pdf->Rect($X0, $y2 + 6, $W, $hs - 6);
        $xl = $X0 + 8; $wl = $W - 16; $yb = $y2 + 12.5;
        foreach ([[0, 10, [245, 200, 200]], [10, 12, [255, 230, 180]], [12, 14, [255, 245, 190]], [14, 20, [200, 235, 205]]] as [$a, $b, $rgb]) {
            $pdf->SetFillColor(...$rgb); $pdf->Rect($xl + $wl * $a / 20, $yb, $wl * ($b - $a) / 20, 3, 'F');
        }
        $pdf->Rect($xl, $yb, $wl, 3);
        foreach ([0, 5, 10, 15, 20] as $v) $pdf->val($xl + $wl * $v / 20 - 4, $yb + 3, 8, 3, (string) $v, 'B', 7, 'C', false, false);
        $p = $d['profil'];
        $marques = [[$p['dernier'], 'Dernier', [120, 120, 120], -1], [$p['moy_classe'], 'Classe', [26, 60, 107], -1], [$p['premier'], 'Premier', [30, 130, 70], -1], [$d['moy'], 'ÉLÈVE', [200, 30, 30], 1]];
        foreach ($marques as [$v, $l, $rgb, $sens]) {
            if ($v === null) continue;
            $xx = $xl + $wl * $v / 20;
            $pdf->SetFillColor(...$rgb); $pdf->SetDrawColor(...$rgb);
            $pdf->Rect($xx - 0.4, $yb - 1, 0.8, 5, 'F');
            $pdf->val($xx - 15, $sens < 0 ? $yb - 5 : $yb + 6.5, 30, 4, $l . ' ' . nb($v), 'B', $sens > 0 ? 9 : 7, 'C', false, false, $rgb);
            $pdf->SetDrawColor(0, 0, 0);
        }
        $y3 = $y2 + $hs + 2;
        $cases = [['Abs. just.', 'مبرر', $d['abs_j'] . ' h'], ['Abs. non just.', 'غير مبرر', $d['abs_nj'] . ' h']];
        foreach ($d['ev'] as $v) $cases[] = [$d['ev_court'][0] . $v['num'], $d['ev_court'][1] . $v['num'], $v['moy'] === null ? '—' : nb($v['moy'])];
        $cases[] = ['Points', 'النقاط', $d['points'] === null ? '—' : nb($d['points'], 1)];
        $cases[] = ['Réussite', 'النجاح', $p['taux'] === null ? '—' : nb($p['taux'], 0) . ' %'];
        $wcase = $W / count($cases);
        foreach ($cases as $k => [$f, $a, $v]) {
            $pdf->SetFillColor(...AR_C_SOUS);
            $pdf->lib($X0 + $k * $wcase, $y3, $wcase, 6, $f, $a, true, 8.5, 11);
            $pdf->val($X0 + $k * $wcase, $y3 + 6, $wcase, 7, $v, 'B', 12);
        }
        return ar_bas_signatures($pdf, $X0, $W, $y3 + 13 + 2.5, $chef, $lieu);

    // ── 7. Résultats + appréciation de l'enseignant à lignes ──
    case 7:
        $h = 40; $wg = 84;
        ar_bas_tableau($pdf, $X0, $y, $wg, 34, $h, "RÉSULTATS DE L'ÉLÈVE", 'نتائج التلميذ', [
            ['Moyenne', 'المعدل', $d['moy'] === null ? '—' : nb($d['moy']) . ' / 20', ar_rouge($d['moy'])],
            ['Rang', 'الترتيب', ar_rang_sur($d)],
            ['Appréciation', 'التقدير', $d['appr_ar']],
            ['Distinction', 'التنويه', $d['dist'][1]]], 14, AR_C_TOTAL);
        $xo = $X0 + $wg + 2; $wo = $W - $wg - 2;
        $pdf->SetFillColor(...AR_C_ENTETE);
        $pdf->lib($xo, $y, $wo, 6.5, "APPRÉCIATION DE L'ENSEIGNANT", 'ملاحظات الأستاذ', true, 9.5, 13, 'C');
        $pdf->Rect($xo, $y + 6.5, $wo, $h - 6.5);
        $pdf->SetDrawColor(180, 180, 180);
        for ($yy = $y + 13; $yy < $y + $h - 2; $yy += 6.5) $pdf->Line($xo + 4, $yy, $xo + $wo - 4, $yy);
        $pdf->SetDrawColor(0, 0, 0);
        $y3 = $y + $h + 2;
        $p = $d['profil'];
        $cases = [['Abs. just.', 'غياب مبرر', $d['abs_j'] . ' h'], ['Abs. non just.', 'غياب غير مبرر', $d['abs_nj'] . ' h'],
                  ['Moy. classe', 'معدل القسم', nb($p['moy_classe'])], ['Réussite', 'النجاح', $p['taux'] === null ? '—' : nb($p['taux'], 0) . ' %']];
        $wcase = $W / count($cases);
        foreach ($cases as $k => [$f, $a, $v]) {
            $pdf->SetFillColor(...AR_C_SOUS);
            $pdf->lib($X0 + $k * $wcase, $y3, $wcase - 15, 7.5, $f, $a, true, 9, 12);
            $pdf->val($X0 + ($k + 1) * $wcase - 15, $y3, 15, 7.5, $v, 'B', 12);
        }
        return ar_bas_signatures($pdf, $X0, $W, $y3 + 7.5 + 2.5, $chef, $lieu);

    // ── 8. Grand format minimaliste ──
    case 8:
        $h = 22; $t = [['MOYENNE', 'المعدل', $d['moy'] === null ? '—' : nb($d['moy']), '/ 20', 32, ar_rouge($d['moy'])],
                       ['RANG', 'الترتيب', ar_rang_txt($d['rang']), is_int($d['rang']) ? 'sur ' . $d['n'] : '', 26, null],
                       ['APPRÉCIATION', 'التقدير', $d['appr_ar'], $d['appr_fr'], 24, null]];
        $wt = $W / 3;
        foreach ($t as $k => [$f, $a, $v, $s, $tt, $rgb]) ar_bas_tuile($pdf, $X0 + $k * $wt, $y, $wt, 7, $h - 7, $f, $a, $v, $s, $tt, $rgb);
        $pdf->SetLineWidth(0.6); $pdf->Rect($X0, $y, $W, $h); $pdf->SetLineWidth(0.2);
        $y2 = $y + $h + 2; $p = $d['profil'];
        $faits = [['Distinction', 'التنويه', $d['dist'][1]], ['Absences', 'الغياب', ($d['abs_j'] + $d['abs_nj']) . ' h (' . $d['abs_nj'] . ' NJ)'],
                  ['Total points', 'النقاط', $d['points'] === null ? '—' : nb($d['points']) . ' / ' . $d['pts_max']],
                  ['Moy. classe', 'معدل القسم', nb($p['moy_classe'])], ['1er / dernier', 'الأول / الأخير', nb($p['premier']) . ' / ' . nb($p['dernier'])],
                  ['Réussite', 'النجاح', $p['taux'] === null ? '—' : nb($p['taux'], 1) . ' %']];
        $wf = $W / 3;
        foreach ($faits as $k => [$f, $a, $v]) {
            $xx = $X0 + ($k % 3) * $wf; $yy = $y2 + intdiv($k, 3) * 7;
            $pdf->SetFillColor(...AR_C_SOUS);
            $pdf->lib($xx, $yy, $wf - 30, 7, $f, $a, true, 9, 12);
            $pdf->val($xx + $wf - 30, $yy, 30, 7, $v, 'B', 11.5);
        }
        return ar_bas_signatures($pdf, $X0, $W, $y2 + 14 + 3, $chef, $lieu,
            [['Le parent', 'ولي الأمر'], [$chef, 'مدير المؤسسة']]);

    // ── 1. Bande de résultats + Discipline | Travail | Profil (défaut) ──
    default:
        $y2 = ar_bas_tuiles4($pdf, $d, $X0, $W, $y) + 2;
        ar_bas_tableau($pdf, $X0, $y2, 58, 15, 33.5, 'DISCIPLINE', 'الانضباط', ar_lignes_discipline($d));
        ar_bas_tableau($pdf, $X0 + 58, $y2, 74, 24, 33.5, 'TRAVAIL', 'العمل', ar_lignes_travail($d));
        ar_bas_tableau($pdf, $X0 + 132, $y2, 62, 16, 33.5, 'PROFIL DE LA CLASSE', 'ملخص القسم', ar_lignes_profil($d));
        return ar_bas_signatures($pdf, $X0, $W, $y2 + 33.5 + 2.5, $chef, $lieu);
    }
}
