<?php
// secondaire/commun/pages/arabe/_pdf_bulletin_lib.php — dessin du bulletin
// trimestriel arabe (piste arabe du secondaire, 13/12/2026), séparé de
// pdf_bulletin.php (contrôles d'accès, données, sortie). À inclure après
// fpdf.php, header_pdf.php, bd/lib/pdf_arabe.php et _arabe_lib.php.
//
// Lisibilité (demande du 13/12/2026) : grandes tailles de police, arabe
// toujours en GRAS avec la police Amiri Gras (celle du bulletin arabe du
// primaire, imposée par pdf_bulletin.php), et matière sur DEUX colonnes
// séparées : « Matière » (français) puis « المادة » (arabe).

/** Texte prêt pour Cell() : l'arabe reste en UTF-8 (PdfTexteArabe), le reste en Windows-1252. */
function u(?string $s): string {
    $s = (string) $s;
    return ar_contient($s) ? $s : mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
}
function nb(?float $v, int $d = 2): string { return $v === null ? '' : number_format($v, $d, '.', ''); }

class PDF_BULLETIN_AR extends FPDF
{
    use PdfTexteArabe;

    /** Police réduite (pas de 0,25 pt) jusqu'à ce que $t tienne dans $w ; retourne la taille. */
    function ajuster(string $t, string $style, float $taille, float $w, float $min = 5): float
    {
        $this->SetFont('Arial', $style, $taille);
        while ($taille > $min && $this->GetStringWidth($t) > $w) { $taille -= 0.25; $this->SetFont('Arial', $style, $taille); }
        return $taille;
    }

    /** Case bilingue (en-têtes, libellés) : arabe gras au-dessus, français dessous. */
    function bi(float $x, float $y, float $w, float $h, string $ar, string $fr, string $al = 'C', bool $fill = false,
                bool $cadre = true, float $t_ar = 11, float $t_fr = 7.5): void
    {
        if ($fill || $cadre) $this->Rect($x, $y, $w, $h, $fill && $cadre ? 'DF' : ($fill ? 'F' : 'D'));
        $fr = u($fr); $ar = u($ar);
        $t_ar = $ar !== '' ? $this->ajuster($ar, 'B', $t_ar, $w - 1.6) : 0;
        $t_fr = $fr !== '' ? $this->ajuster($fr, 'B', $t_fr, $w - 1.6) : 0;
        $lh_ar = $t_ar * 0.42; $lh_fr = $t_fr * 0.40;
        $ya = $y + ($h - $lh_ar - $lh_fr) / 2;
        if ($ar !== '') { $this->SetFont('Arial', 'B', $t_ar); $this->SetXY($x, $ya); $this->Cell($w, $lh_ar, $ar, 0, 0, $al); }
        if ($fr !== '') { $this->SetFont('Arial', 'B', $t_fr); $this->SetXY($x, $ya + $lh_ar); $this->Cell($w, $lh_fr, $fr, 0, 0, $al); }
    }

    /** Valeur dans une case (taille réduite si besoin) ; l'arabe est toujours en gras. */
    function val(float $x, float $y, float $w, float $h, string $t, string $style = 'B', float $taille = 10.5, string $al = 'C',
                 bool $fill = false, bool $cadre = true, ?array $rgb = null): void
    {
        if ($fill || $cadre) $this->Rect($x, $y, $w, $h, $fill && $cadre ? 'DF' : ($fill ? 'F' : 'D'));
        if ($t === '') return;
        if (ar_contient($t)) $style = 'B';
        $t = u($t);
        $this->ajuster($t, $style, $taille, $w - 1.4);
        if ($rgb) $this->SetTextColor(...$rgb);
        $this->SetXY($x + ($al === 'L' ? 0.8 : 0), $y);
        $this->Cell($w - ($al === 'C' ? 0 : 1.6), $h, $t, 0, 0, $al);
        $this->SetTextColor(0, 0, 0);
    }
    /** Libellé sur UNE ligne : français (gauche) et arabe (droite), tailles réduites si besoin. */
    function lib(float $x, float $y, float $w, float $h, string $fr, string $ar, bool $fill = false,
                 float $t_fr = 9, float $t_ar = 12.5, string $al = 'LR'): void
    {
        $this->Rect($x, $y, $w, $h, $fill ? 'DF' : 'D');
        $fr = u($fr);
        $this->SetFont('Arial', 'B', $t_ar); $w_ar = $this->GetStringWidth($ar);
        $this->SetFont('Arial', 'B', $t_fr); $w_fr = $this->GetStringWidth($fr);
        $dispo = $w - 6;                       // marges + espace minimal entre les deux langues
        if ($w_ar + $w_fr > $dispo) {          // trop long : réduction proportionnelle
            $r = $dispo / ($w_ar + $w_fr);
            $t_ar = max(7, $t_ar * $r); $t_fr = max(5.5, $t_fr * $r);
        }
        if ($al === 'C') {                     // titre centré : « FRANÇAIS   عربي »
            $this->SetFont('Arial', 'B', $t_ar); $w_ar = $this->GetStringWidth($ar);
            $this->SetFont('Arial', 'B', $t_fr); $w_fr = $this->GetStringWidth($fr);
            $x0 = $x + ($w - $w_fr - $w_ar - 4) / 2;
            $this->SetXY($x0, $y); $this->Cell($w_fr + 1, $h, $fr, 0, 0, 'L');
            $this->SetFont('Arial', 'B', $t_ar);
            $this->SetXY($x0 + $w_fr + 3, $y); $this->Cell($w_ar + 1, $h, $ar, 0, 0, 'L');
            return;
        }
        $this->SetFont('Arial', 'B', $t_fr); $this->SetXY($x + 1, $y); $this->Cell($w - 2, $h, $fr, 0, 0, 'L');
        $this->SetFont('Arial', 'B', $t_ar); $this->SetXY($x + 1, $y); $this->Cell($w - 2, $h, $ar, 0, 0, 'R');
    }
}

const AR_C_ENTETE = [214, 227, 241];
const AR_C_GROUPE = [226, 239, 218];
const AR_C_SOUS   = [244, 246, 248];
const AR_C_TOTAL  = [255, 242, 204];
const AR_ROUGE    = [200, 30, 30];

function dessiner_bulletin_arabe(PDF_BULLETIN_AR $pdf, array $res, int $eid, array $ctx): void
{
    [$etab, $classe, $trim, $val_annee] = [$ctx['etab'], $ctx['classe'], $ctx['trim'], $ctx['val_annee']];
    $e = $res['eleves'][$eid];
    $seqs = $res['sequences'];
    $pdf->AddPage();
    $pw = 210; $ph = 297; $X0 = 8; $W = 194;
    $pdf->SetLineWidth(0.6); $pdf->RoundedRect(5, 5, 200, 287, 4); $pdf->SetLineWidth(0.2);
    pdf_filigrane($pdf, $etab, $pw, $ph);
    $rouge = fn(?float $v) => $v !== null && $v < 10 ? AR_ROUGE : null;
    // Bulletin ANNUEL (ar_resultats_bulletin_annuel) : colonnes = trimestres.
    $annuel = !empty($res['annuel']);
    [$col_ar, $col_fr] = $annuel ? ['الثلاثي ', 'Trim. '] : ['التقويم ', 'Éval. '];

    // ── Bismillah, en-tête FR | logo | AR ─────────────────────────────
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->SetXY(55, 6); $pdf->Cell(100, 7, 'بسم الله الرحمن الرحيم', 0, 0, 'C');
    $col = 74; $y = 13;
    $fr = [['REPUBLIQUE DU CAMEROUN', 'B', 9], ['Paix - Travail - Patrie', 'BI', 8], [$etab['region_fr'] ?? '', 'B', 8],
           [$etab['departement_fr'] ?? '', 'B', 8], [mb_strtoupper($etab['nom_fr'] ?? ''), 'B', 10.5],
           [trim('B.P. ' . ($etab['boite_postale'] ?? '') . ' ' . ($etab['ville'] ?? '') . ' - Tél. : ' . ($etab['telephone'] ?? '')), 'B', 7.5]];
    foreach ($fr as [$t, $st, $tl]) {
        if (trim($t) === '') continue;
        $tt = u($t); $pdf->ajuster($tt, $st, $tl, $col - 2);
        $pdf->SetXY($X0, $y); $pdf->Cell($col, 4.3, $tt, 0, 0, 'C'); $y += 4.3;
    }
    $y = 13;
    $nom_ar = trim((string) ($etab['nom_ar'] ?? '')) ?: mb_strtoupper($etab['nom_fr'] ?? '');
    $ar = [['جمهورية الكاميرون', 13], ['سلام - عمل - وطن', 11], ['وزارة التعليم الثانوي', 11], [$nom_ar, 14],
           [trim('ص.ب ' . ($etab['boite_postale'] ?? '') . ' ' . ($etab['ville'] ?? '') . ' - هاتف: ' . ($etab['telephone'] ?? '')), 9.5]];
    foreach ($ar as [$t, $tl]) {
        $tt = u($t); $pdf->ajuster($tt, 'B', $tl, $col - 2);
        $pdf->SetXY($X0 + $W - $col, $y); $pdf->Cell($col, 5.2, $tt, 0, 0, 'C'); $y += 5.2;
    }
    $logo = !empty($etab['logo']) ? __DIR__ . '/../../../../assets/uploads/' . $etab['logo'] : '';
    if ($logo && is_file($logo)) pdf_logo_cadre($pdf, $logo, 92, 14, 26, 26);

    // ── Bandeau titre + année scolaire ─────────────────────────────────
    $yt = 42;
    $pdf->SetFillColor(...AR_C_ENTETE);
    $pdf->RoundedRect(52, $yt, 106, 14, 5, 'DF');
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->SetXY(52, $yt + 0.6); $pdf->Cell(106, 7.5, $annuel ? 'كشف الدرجات السنوي' : 'كشف الدرجات - ' . ar_libelle_trimestre((int) $trim['ordre']), 0, 0, 'C');
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetXY(52, $yt + 8.2); $pdf->Cell(106, 5, u($annuel ? 'BULLETIN ANNUEL DE NOTES' : 'BULLETIN DE NOTES - ' . mb_strtoupper($trim['libelle'])), 0, 0, 'C');
    $pdf->bi($X0, $yt, 43, 14, 'السنة الدراسية : ' . $val_annee, 'Année scolaire : ' . $val_annee, 'C', false, false, 11, 8.5);

    // ── Identification de l'élève + photo ──────────────────────────────
    // Modèle 9 (défaut) : identité en plus grand (13/12/2026).
    $cpt = (int) ($ctx['modele'] ?? 9) === 9;
    $yi = 59; $hl = $cpt ? 9.5 : 8; $wl = 30; $wid = $W - 30;
    $nom = mb_strtoupper((string) $e['nom']) . ' ' . (string) ($e['prenom'] ?? '');
    $naiss = ($e['date_naiss'] ? date('d/m/Y', strtotime($e['date_naiss'])) : '') . (!empty($e['lieu_naiss']) ? ' à ' . $e['lieu_naiss'] : '');
    $redoublant = strtolower((string) ($e['statut'] ?? '')) === 'redoublant';
    $classe_txt = $classe['designation'] . (!empty($classe['libelle_ar']) ? '  -  ' . $classe['libelle_ar'] : '');
    $lignes = [
        [['اسم التلميذ', 'Nom et prénom', $nom, $wid - 52], ['الجنس', 'Sexe', strtoupper((string) $e['sexe']) === 'F' ? 'أنثى' : 'ذكر', 52]],
        [['تاريخ الميلاد', 'Né(e) le', $naiss, $wid - 52], ['الرقم', 'Id. unique', ar_niu_ministere($e), 52]],
        [['القسم', 'Classe', $classe_txt, $wid - 52 - ($cpt ? 34 : 44)], ['العدد', 'Effectif', (string) $res['profil']['effectif'], $cpt ? 34 : 44], ['معيد', 'Redoublant', $redoublant ? 'نعم' : 'لا', 52]],
    ];
    $pdf->SetFillColor(...AR_C_SOUS);
    foreach ($lignes as $i => $cases) {
        $x = $X0; $y = $yi + $i * $hl;
        foreach ($cases as $k => [$l_ar, $l_fr, $v, $w]) {
            $wlab = $k === 0 ? $wl : 24;
            $pdf->bi($x, $y, $wlab, $hl, $l_ar, $l_fr, 'C', true, true, $cpt ? 13 : 11, $cpt ? 8 : 6.5);
            $pdf->val($x + $wlab, $y, $w - $wlab, $hl, $v, 'B', $cpt ? 14.5 : 12, 'C');
            $x += $w;
        }
    }
    $px = $X0 + $wid + 2; $pwid = $W - $wid - 2; $phh = 3 * $hl;
    $pdf->Rect($px, $yi, $pwid, $phh);
    $photo = function_exists('photo_sec_fichier_tmp') ? photo_sec_fichier_tmp($eid) : '';
    if (!$photo || !is_file($photo)) $photo = __DIR__ . '/../../../../assets/img/avatars/' . (strtoupper((string) $e['sexe']) === 'F' ? 'fille.png' : 'garcon.png');
    if (is_file($photo)) { try { pdf_logo_cadre($pdf, $photo, $px + 0.5, $yi + 0.5, $pwid - 1, $phh - 1); } catch (\Throwable $ex) {} }

    // ── Tableau : Matière | المادة | évaluations | Moy | Coef | M×C | Rang | Min | Max | التقدير ──
    $ns = max(1, count($seqs));
    $w_fr = 31; $w_ar = 31; $w_seqs = 26; $w_seq = $w_seqs / $ns;
    $w_moy = 15; $w_coef = 10; $w_pts = 15; $w_rang = 13; $w_min = 13; $w_max = 13;
    $w_app = $W - $w_fr - $w_ar - $w_seqs - $w_moy - $w_coef - $w_pts - $w_rang - $w_min - $w_max;
    $x_ar = $X0 + $w_fr; $x_seq = $x_ar + $w_ar; $x_moy = $x_seq + $w_seqs; $x_coef = $x_moy + $w_moy; $x_pts = $x_coef + $w_coef;
    $x_rang = $x_pts + $w_pts; $x_min = $x_rang + $w_rang; $x_max = $x_min + $w_min; $x_app = $x_max + $w_max;
    $y = $yi + 3 * $hl + 2.5; $h_ent = 10;
    $nb_mat = count($res['matieres']); $nb_grp = count($res['groupes']);
    // Modèle 9 (maquette abz.png, 13/12/2026) : tableau compact (police des
    // matières et hauteur des lignes réduites), la place va aux résultats.
    $t_mat_fr = $cpt ? 8.5 : 9.5; $t_mat_ar = $cpt ? 14 : 16.5; $t_app = $cpt ? 13.5 : 16; $t_grp_ar = $cpt ? 13 : 15;
    $h_grp = $cpt ? 5 : 6; $h_sous = $cpt ? 5 : 6; $h_tot = $cpt ? 6.5 : 7.5;
    $h_row = $cpt ? 5.2 : max(5.6, min(7, (202 - $y - $h_ent - $nb_grp * ($h_grp + $h_sous) - $h_tot) / max(1, $nb_mat)));

    // Plus faible / plus forte moyenne de la classe (matière, groupe, générale).
    $min_max = function (array $v): array { $v = array_values(array_filter($v, fn($x) => $x !== null)); return $v ? [min($v), max($v)] : [null, null]; };
    $mm_mat = function (int $id_mat) use ($res, $min_max) { return $min_max(array_map(fn($l) => $l[$id_mat] ?? null, $res['moy_mat'])); };
    $mm_grp = function (array $ids) use ($res, $min_max) { return $min_max(array_map(fn($k) => ar_groupe_eleve($res, (int) $k, $ids)[0], array_keys($res['eleves']))); };

    $pdf->SetFillColor(...AR_C_ENTETE);
    $pdf->val($X0, $y, $w_fr, $h_ent, 'Matière', 'B', 10.5, 'C', true);
    $pdf->val($x_ar, $y, $w_ar, $h_ent, 'المادة', 'B', 16, 'C', true);
    foreach ($seqs as $k => $s) $pdf->bi($x_seq + $k * $w_seq, $y, $w_seq, $h_ent, $col_ar . $s['numero'], $col_fr . $s['numero'], 'C', true, true, 11, 6.5);
    if (!$seqs) $pdf->bi($x_seq, $y, $w_seqs, $h_ent, trim($col_ar), $annuel ? 'Trimestres' : 'Évaluations', 'C', true);
    $pdf->bi($x_moy, $y, $w_moy, $h_ent, 'المعدل', $annuel ? 'Moy. an.' : 'Moy.', 'C', true, true, 12);
    $pdf->bi($x_coef, $y, $w_coef, $h_ent, 'المعامل', 'Coef.', 'C', true, true, 12);
    $pdf->bi($x_pts, $y, $w_pts, $h_ent, 'المجموع', 'M x C', 'C', true, true, 12);
    $pdf->bi($x_rang, $y, $w_rang, $h_ent, 'الترتيب', 'Rang', 'C', true, true, 12);
    $pdf->bi($x_min, $y, $w_min, $h_ent, 'الأدنى', 'Min', 'C', true, true, 12);
    $pdf->bi($x_max, $y, $w_max, $h_ent, 'الأعلى', 'Max', 'C', true, true, 12);
    $pdf->bi($x_app, $y, $w_app, $h_ent, 'التقدير', 'Appréciation', 'C', true, true, 13);
    $y += $h_ent;

    $mats = array_column($res['matieres'], null, 'id');
    $n_classes = $res['profil']['classes'];
    foreach ($res['groupes'] as $g) {
        // Bande du groupe : français à gauche, arabe à droite.
        $pdf->SetFillColor(...AR_C_GROUPE);
        $pdf->Rect($X0, $y, $W, $h_grp, 'DF');
        $pdf->val($X0, $y, $W / 2, $h_grp, $g['fr'] !== '' ? $g['fr'] : 'Sans groupe', 'B', 10.5, 'L', false, false);
        if ($g['ar'] !== '') $pdf->val($X0 + $W / 2, $y, $W / 2, $h_grp, $g['ar'], 'B', $t_grp_ar, 'R', false, false);
        $y += $h_grp;
        foreach ($g['mats'] as $id_mat) {
            $m = $mats[$id_mat];
            $moy = $res['moy_mat'][$eid][$id_mat] ?? null;
            [$mn, $mx] = $mm_mat((int) $id_mat);
            $pdf->val($X0, $y, $w_fr, $h_row, (string) $m['libelle_fr'], 'B', $t_mat_fr, 'L');
            $pdf->val($x_ar, $y, $w_ar, $h_row, (string) ($m['libelle_ar'] ?: ''), 'B', $t_mat_ar, 'R');
            foreach ($seqs as $k => $s) {
                $n = $res['notes'][$eid][$id_mat][(int) $s['id']] ?? null;
                // ABS = absent (compté zéro) ; ABJ = absence justifiée (matière ignorée).
                if (isset($res['abs'][$eid][$id_mat][(int) $s['id']])) $pdf->val($x_seq + $k * $w_seq, $y, $w_seq, $h_row, 'ABS', 'B', 9.5, 'C', false, true, AR_ROUGE);
                elseif (isset($res['just'][$eid][$id_mat][(int) $s['id']])) $pdf->val($x_seq + $k * $w_seq, $y, $w_seq, $h_row, 'ABJ', 'B', 9.5, 'C', false, true, [90, 90, 90]);
                else $pdf->val($x_seq + $k * $w_seq, $y, $w_seq, $h_row, nb($n), 'B', 11, 'C', false, true, $rouge($n));
            }
            if (!$seqs) $pdf->val($x_seq, $y, $w_seqs, $h_row, '');
            $pdf->SetFillColor(...AR_C_SOUS);
            $pdf->val($x_moy, $y, $w_moy, $h_row, nb($moy), 'B', 12, 'C', true, true, $rouge($moy));
            $pdf->val($x_coef, $y, $w_coef, $h_row, (string) (int) $m['coef'], 'B', 11.5);
            $pdf->val($x_pts, $y, $w_pts, $h_row, $moy === null ? '' : nb($moy * (int) $m['coef']), 'B', 11);
            $rg = $res['rang_mat'][$eid][$id_mat] ?? null;
            $pdf->val($x_rang, $y, $w_rang, $h_row, $rg ? $rg . '/' . $n_classes : '', 'B', 9.5);
            $pdf->val($x_min, $y, $w_min, $h_row, nb($mn), 'B', 10);
            $pdf->val($x_max, $y, $w_max, $h_row, nb($mx), 'B', 10);
            $pdf->val($x_app, $y, $w_app, $h_row, ar_appreciation($moy), 'B', $t_app);
            $y += $h_row;
        }
        // Sous-total du groupe.
        [$gm, $gp, $gc] = ar_groupe_eleve($res, $eid, $g['mats']);
        [$gmn, $gmx] = $mm_grp($g['mats']);
        $gc_tot = array_sum(array_map(fn($i) => (int) $mats[$i]['coef'], $g['mats']));
        $pdf->SetFillColor(...AR_C_SOUS);
        $pdf->Rect($X0, $y, $W, $h_sous, 'DF');
        $pdf->val($X0, $y, $w_fr, $h_sous, 'Total ' . ($g['fr'] !== '' ? $g['fr'] : 'groupe'), 'B', 9, 'L');
        $pdf->val($x_ar, $y, $w_ar + $w_seqs, $h_sous, 'مجموع ' . ($g['ar'] !== '' ? $g['ar'] : 'المجموعة'), 'B', 14, 'R');
        $pdf->val($x_moy, $y, $w_moy, $h_sous, nb($gm), 'B', 11.5, 'C', false, true, $rouge($gm));
        $pdf->val($x_coef, $y, $w_coef, $h_sous, (string) $gc_tot, 'B', 11);
        $pdf->val($x_pts, $y, $w_pts, $h_sous, $gc ? nb($gp) : '', 'B', 10.5);
        $pdf->val($x_rang, $y, $w_rang, $h_sous, '');
        $pdf->val($x_min, $y, $w_min, $h_sous, nb($gmn), 'B', 9.5);
        $pdf->val($x_max, $y, $w_max, $h_sous, nb($gmx), 'B', 9.5);
        $pdf->val($x_app, $y, $w_app, $h_sous, ar_appreciation($gm), 'B', 14);
        $y += $h_sous;
    }
    // Total général : moyenne de chaque évaluation sous ses colonnes.
    $moy = $res['moy'][$eid] ?? null;
    $pdf->SetFillColor(...AR_C_TOTAL);
    $pdf->Rect($X0, $y, $W, $h_tot, 'DF');
    $pdf->val($X0, $y, $w_fr, $h_tot, 'TOTAL GÉNÉRAL', 'B', 10, 'L');
    $pdf->val($x_ar, $y, $w_ar, $h_tot, 'المجموع العام', 'B', 15, 'R');
    foreach ($seqs as $k => $s) $pdf->val($x_seq + $k * $w_seq, $y, $w_seq, $h_tot, nb($res['moy_seq'][$eid][(int) $s['id']] ?? null), 'B', 10.5);
    $pdf->val($x_moy, $y, $w_moy, $h_tot, nb($moy), 'B', 12.5, 'C', false, true, $rouge($moy));
    $pdf->val($x_coef, $y, $w_coef, $h_tot, (string) array_sum(array_map(fn($m) => (int) $m['coef'], $res['matieres'])), 'B', 11.5);
    $pdf->val($x_pts, $y, $w_pts, $h_tot, nb($res['points'][$eid] ?? null), 'B', 10.5);
    $pdf->val($x_rang, $y, $w_rang, $h_tot, isset($res['rang'][$eid]) ? $res['rang'][$eid] . '/' . $n_classes : (!empty($res['annule'][$eid]) ? 'Annulé' : ($moy !== null ? 'N.C' : '')), 'B', 10.5);
    $pdf->val($x_min, $y, $w_min, $h_tot, nb($res['profil']['dernier']), 'B', 10);
    $pdf->val($x_max, $y, $w_max, $h_tot, nb($res['profil']['premier']), 'B', 10);
    $pdf->val($x_app, $y, $w_app, $h_tot, ar_appreciation($moy), 'B', 16);
    $y += $h_tot + 2.5;

    // ══ Partie basse : 8 modèles (voir _pdf_bulletin_bas.php), ?modele=1..8 ══
    $chef = trim((string) ($etab['chef_etablissement'] ?? '')) ?: "Le chef d'établissement";
    $lieu = ($etab['lieu_edition'] ?? '') ?: ($etab['ville'] ?? '');
    $d = ar_donnees_bas($res, $eid, $seqs, $trim, $classe, $val_annee, $e);
    $sig = ar_bas_modele($pdf, (int) ($ctx['modele'] ?? 9), $d, $X0, $W, $y, $chef, $lieu);
    [$xs_chef, $ys_chef, $ws] = $sig;
    // QR de vérification (13/12/2026) : en bas à gauche du premier cadre de
    // signature ; il mène à verif/bulletin.php (vue ar_trim / ar_annee).
    if (!empty($ctx['qr'])) ar_bulletin_qr($pdf, $eid, $e, $annuel, $annuel ? (int) $trim['id_annee'] : (int) $trim['id'], $sig[3], $sig[4], $sig[5]);
    // Signature numérique du chef d'établissement : seulement si demandée à
    // l'impression (?signature=1) et configurée ; position réglable
    // (ouvrirPositionSignatureLocale, type « bulletin_trimestriel_arabe »).
    if (!empty($ctx['signature']) && function_exists('pdf_signature_appliquer')) {
        $sig_w = 26; $sx = $xs_chef + ($ws - $sig_w) / 2; $sy = $ys_chef + 5;
        pdf_signature_appliquer($pdf, 'bulletin_trimestriel_arabe', 'chef_etablissement', 0, 0, $pw, $ph, [
            'x_pct' => $sx / $pw * 100, 'y_pct' => $sy / $ph * 100, 'w_pct' => $sig_w / $pw * 100, 'h_pct' => null,
        ]);
    }
    if (!empty($ctx['public'])) {          // ouvert depuis le QR : tampon d'authenticité
        $pdf->SetFont('Arial', 'B', 7); $pdf->SetTextColor(22, 128, 61);
        $pdf->SetXY(8, 288.5); $pdf->Cell(60, 3, u('AUTHENTIQUE - vérifié par QR code'), 0, 0, 'L');
        $pdf->SetTextColor(0, 0, 0);
    }
    pdf_copyright($pdf, $pw, $ph, 6);
}

/**
 * QR de vérification du bulletin arabe, avec la photo de l'élève au centre
 * (comme les bulletins français), dans le coin bas-gauche du cadre
 * [$x, bas = $y_bas, largeur $w] ; taille adaptée à la place disponible.
 */
function ar_bulletin_qr(PDF_BULLETIN_AR $pdf, int $eid, array $e, bool $annuel, int $id_periode, float $x, float $y_bas, float $h_dispo): void {
    if (!class_exists('QRCode') || !function_exists('imagepng')) return;
    $taille = max(10, min(19, $h_dispo - 6));
    require_once __DIR__ . '/../../pdf/verif_lib.php';
    $url = bulletin_verif_url($eid, ar_bulletin_verif_vue($annuel), $id_periode, id_affichage_eleve($e));
    $base = tempnam(sys_get_temp_dir(), 'arqr_'); $png = $base . '.png';
    try {
        $img = (new QRCode($url, ['s' => 'qr-h']))->render_image();
        $photo = function_exists('photo_sec_fichier_tmp') ? photo_sec_fichier_tmp($eid) : '';
        if ($photo && is_file($photo)) ar_qr_incruster_photo($img, $photo);
        imagepng($img, $png);
        $pdf->Image($png, $x + 1.5, $y_bas - $taille - 1.5, $taille, $taille, 'PNG', $url);   // cliquable dans le PDF
    } catch (\Throwable $ex) {
        error_log('[bulletin arabe QR] ' . $ex->getMessage());
    } finally {
        foreach ([$base, $png] as $f) if (is_file($f)) @unlink($f);
    }
}

/** Photo de l'élève au centre du QR (correction d'erreur élevée « qr-h »). */
function ar_qr_incruster_photo($qr_img, string $photo_path): void {
    $photo = @imagecreatefromstring((string) file_get_contents($photo_path));
    if (!$photo) return;
    $w = imagesx($qr_img); $h = imagesy($qr_img);
    $logo = (int) round($w * 0.22); $pad = (int) round($w * 0.012); $box = $logo + 2 * $pad;
    $bx = (int) (($w - $box) / 2); $by = (int) (($h - $box) / 2);
    imagefilledrectangle($qr_img, $bx, $by, $bx + $box - 1, $by + $box - 1, imagecolorallocate($qr_img, 255, 255, 255));
    $cote = min(imagesx($photo), imagesy($photo));
    imagecopyresampled($qr_img, $photo, $bx + $pad, $by + $pad, (int) ((imagesx($photo) - $cote) / 2), (int) ((imagesy($photo) - $cote) / 2), $logo, $logo, $cote, $cote);
}
