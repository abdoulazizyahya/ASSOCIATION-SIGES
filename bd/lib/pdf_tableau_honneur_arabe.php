<?php
// =====================================================================
//  bd/lib/pdf_tableau_honneur_arabe.php — certificat de TABLEAU D'HONNEUR
//  de la piste arabe, primaire ET secondaire (15/12/2026).
//
//  Reproduction du modèle fourni par l'école (ada.pdf, « TH arabe ») :
//  A4 paysage, double cadre bleu/turquoise, en-tête latin | بسم الله + logo |
//  en-tête arabe, photo à gauche, bannière « لوحة الشرف » en amande turquoise,
//  cases تهانينا / تشجيع, motif, deux paragraphes (latin à gauche, arabe à
//  droite), encadrés turquoise MOYENNE / RANG, signatures ENSEIGNANT /
//  DIRECTEUR, sceau doré en bas à droite. Toujours en arabe : seul le
//  côté latin change selon la langue choisie —
//    'fr' : arabe / français (défaut)   'en' : arabe / anglais   'ar' : arabe seul.
//
//  Dessin seulement : l'appelant (primaire/pdf/certificat_tableau_honneur_arabe.php,
//  secondaire/commun/pages/arabe/pdf_certificat.php) fournit les données,
//  ajoute la page, le filigrane, puis le QR et la signature aux positions
//  rendues par th_ar_dessiner(). À inclure après fpdf.php et bd/lib/pdf_arabe.php.
// =====================================================================

require_once __DIR__ . '/pdf_arabe.php';

const TH_AR_BLEU      = [0, 32, 128];     // bleu nuit des libellés
const TH_AR_ROUGE     = [220, 0, 0];
const TH_AR_TURQUOISE = [45, 231, 218];   // fond de la bannière et des encadrés
const TH_AR_CADRE     = [0, 112, 192];

/** Langue du côté latin : 'fr', 'en' ou 'ar' (arabe seul). */
function th_ar_langue(?string $l, string $defaut = 'fr'): string {
    return in_array($l, ['fr', 'en', 'ar'], true) ? $l : $defaut;
}

/** « الفصل الأول » → « للفصل الأول » (لائحة الشرف للفصل الأول). */
function th_ar_pour(string $periode_ar): string {
    $p = trim($periode_ar);
    return str_starts_with($p, 'ال') ? 'لل' . mb_substr($p, 2) : 'ل' . $p;
}

class PDF_TH_ARABE extends FPDF
{
    use PdfTexteArabe;

    /** Texte prêt pour Cell() : arabe en UTF-8, le reste en Windows-1252. */
    function t(string $s): string {
        return ar_contient($s) ? $s : mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
    }

    function couleur(array $c): void { $this->SetTextColor(...$c); }

    /** Échelle horizontale du texte (100 = normale). */
    function echelle(int $pct): void { $this->_out($pct . ' Tz'); }

    // ── Tracés vectoriels (FPDF n'a ni arrondis, ni pointillés, ni courbes) ──
    private function p(float $x, float $y): string {
        return sprintf('%.2F %.2F', $x * $this->k, ($this->h - $y) * $this->k);
    }

    function thArrondi(float $x, float $y, float $w, float $h, float $r, string $op = 'S'): void {
        $c = 0.5523 * $r;
        $o = $this->p($x + $r, $y) . ' m ';
        $o .= $this->p($x + $w - $r, $y) . ' l ';
        $o .= $this->p($x + $w - $r + $c, $y) . ' ' . $this->p($x + $w, $y + $r - $c) . ' ' . $this->p($x + $w, $y + $r) . ' c ';
        $o .= $this->p($x + $w, $y + $h - $r) . ' l ';
        $o .= $this->p($x + $w, $y + $h - $r + $c) . ' ' . $this->p($x + $w - $r + $c, $y + $h) . ' ' . $this->p($x + $w - $r, $y + $h) . ' c ';
        $o .= $this->p($x + $r, $y + $h) . ' l ';
        $o .= $this->p($x + $r - $c, $y + $h) . ' ' . $this->p($x, $y + $h - $r + $c) . ' ' . $this->p($x, $y + $h - $r) . ' c ';
        $o .= $this->p($x, $y + $r) . ' l ';
        $o .= $this->p($x, $y + $r - $c) . ' ' . $this->p($x + $r - $c, $y) . ' ' . $this->p($x + $r, $y) . ' c h ' . $op;
        $this->_out($o);
    }

    /** Pointillés en mm (null = trait plein). */
    function thTirets(?float $trait, float $blanc = 0): void {
        $this->_out($trait === null ? '[] 0 d' : sprintf('[%.2F %.2F] 0 d', $trait * $this->k, $blanc * $this->k));
    }

    /** Bannière en amande à pointes (bord bleu nuit, fond turquoise). */
    function thAmande(float $x1, float $x2, float $ym, float $demi_h): void {
        $l = $x2 - $x1; $yt = $ym - $demi_h; $yb = $ym + $demi_h; $xm = ($x1 + $x2) / 2;
        $o = $this->p($x1, $ym) . ' m ';
        $o .= $this->p($x1 + $l * 0.06, $yt + $demi_h * 0.15) . ' ' . $this->p($x1 + $l * 0.18, $yt) . ' ' . $this->p($xm, $yt) . ' c ';
        $o .= $this->p($x2 - $l * 0.18, $yt) . ' ' . $this->p($x2 - $l * 0.06, $yt + $demi_h * 0.15) . ' ' . $this->p($x2, $ym) . ' c ';
        $o .= $this->p($x2 - $l * 0.06, $yb - $demi_h * 0.15) . ' ' . $this->p($x2 - $l * 0.18, $yb) . ' ' . $this->p($xm, $yb) . ' c ';
        $o .= $this->p($x1 + $l * 0.18, $yb) . ' ' . $this->p($x1 + $l * 0.06, $yb - $demi_h * 0.15) . ' ' . $this->p($x1, $ym) . ' c h B';
        $this->_out($o);
        // Petites pointes horizontales aux deux bouts, comme sur le modèle.
        $this->Line($x1 - 3, $ym, $x1 + 4, $ym);
        $this->Line($x2 - 4, $ym, $x2 + 3, $ym);
    }

    /** Sceau doré (soleil à rayons) du coin bas droit du modèle. */
    function thSceau(float $cx, float $cy, float $r): void {
        $n = 36; $o = '';
        for ($i = 0; $i < 2 * $n; $i++) {
            $a = M_PI * $i / $n; $rr = $i % 2 ? $r * 0.62 : $r;
            $o .= $this->p($cx + $rr * cos($a), $cy + $rr * sin($a)) . ($i ? ' l ' : ' m ');
        }
        $this->SetFillColor(240, 200, 30); $this->SetDrawColor(200, 150, 0); $this->SetLineWidth(0.1);
        $this->_out($o . 'h B');
        foreach ([[0.55, [255, 230, 120]], [0.42, [240, 200, 30]], [0.30, [255, 236, 150]]] as [$k, $c]) {
            $this->SetFillColor(...$c);
            $this->Ellipse_($cx, $cy, $r * $k);
        }
    }

    private function Ellipse_(float $cx, float $cy, float $r): void {
        $c = 0.5523 * $r;
        $o = $this->p($cx + $r, $cy) . ' m ';
        $o .= $this->p($cx + $r, $cy + $c) . ' ' . $this->p($cx + $c, $cy + $r) . ' ' . $this->p($cx, $cy + $r) . ' c ';
        $o .= $this->p($cx - $c, $cy + $r) . ' ' . $this->p($cx - $r, $cy + $c) . ' ' . $this->p($cx - $r, $cy) . ' c ';
        $o .= $this->p($cx - $r, $cy - $c) . ' ' . $this->p($cx - $c, $cy - $r) . ' ' . $this->p($cx, $cy - $r) . ' c ';
        $o .= $this->p($cx + $c, $cy - $r) . ' ' . $this->p($cx + $r, $cy - $c) . ' ' . $this->p($cx + $r, $cy) . ' c h f';
        $this->_out($o);
    }

    /** Écrit $s à (x, y) sans case, retourne la largeur écrite. */
    function ecrire(float $x, float $y, float $h, string $s, array $couleur, string $police = 'Times', string $style = 'B', float $taille = 10): float {
        $this->SetFont($police, $style, $taille);
        $tt = $this->t($s);
        $w = $this->GetStringWidth($tt);
        $this->couleur($couleur);
        $this->SetXY($x, $y);
        $this->Cell($w, $h, $tt, 0, 0, 'L');
        return $w;
    }

    function largeur(string $s, string $style, float $taille): float {
        $this->SetFont('Times', $style, $taille);
        return $this->GetStringWidth($this->t($s));
    }

    /** Ligne centrée dans [x, x+w], police réduite si elle déborde. */
    function centre(float $x, float $y, float $w, float $h, string $s, string $style, float $taille, array $couleur = [0, 0, 0]): void {
        if (trim($s) === '') return;
        $tt = $this->t($s);
        $this->SetFont('Times', $style, $taille);
        while ($taille > 4 && $this->GetStringWidth($tt) > $w - 0.5) { $taille -= 0.25; $this->SetFont('Times', $style, $taille); }
        $this->couleur($couleur);
        $this->SetXY($x, $y);
        $this->Cell($w, $h, $tt, 0, 0, 'C');
    }

    /**
     * Paragraphe riche justifié. $runs : [[texte, couleur, bloc?], ...] ; un
     * bloc (nom, classe) ne se coupe pas ; "\n" force un retour à la ligne.
     * $rtl : mots posés de droite à gauche (paragraphe arabe). Retourne le Y de fin.
     */
    function paragraphe(float $x, float $y, float $w, float $lh, array $runs, float $taille, bool $rtl = false, float $retrait = 0): float {
        $this->SetFont('Times', 'B', $taille);
        $mots = [];   // [texte, couleur] ou null (retour forcé)
        foreach ($runs as $r) {
            [$txt, $coul] = $r; $bloc = $r[2] ?? false;
            foreach (preg_split("/(\n)/u", $txt, -1, PREG_SPLIT_DELIM_CAPTURE) as $morceau) {
                if ($morceau === "\n") { $mots[] = null; continue; }
                if ($bloc) { if (trim($morceau) !== '') $mots[] = [trim($morceau), $coul]; continue; }
                foreach (preg_split('/\s+/u', $morceau, -1, PREG_SPLIT_NO_EMPTY) as $m) $mots[] = [$m, $coul];
            }
        }
        $esp = $this->GetStringWidth(' ');
        $lignes = []; $cour = []; $larg = 0; $premiere = true;
        $dispo = fn() => $w - ($premiere ? $retrait : 0);
        foreach ($mots as $m) {
            if ($m === null) { $lignes[] = [$cour, true, $premiere]; $cour = []; $larg = 0; $premiere = false; continue; }
            $lm = $this->GetStringWidth($this->t($m[0]));
            if ($cour && $larg + $esp + $lm > $dispo()) {
                $lignes[] = [$cour, false, $premiere]; $cour = []; $larg = 0; $premiere = false;
            }
            $larg += ($cour ? $esp : 0) + $lm;
            $cour[] = [$m[0], $m[1], $lm];
        }
        if ($cour) $lignes[] = [$cour, true, $premiere];

        foreach ($lignes as [$ligne, $fin, $prem]) {
            if (!$ligne) { $y += $lh; continue; }
            $w_l = $w - ($prem ? $retrait : 0);
            $somme = array_sum(array_column($ligne, 2));
            $n = count($ligne);
            $gap = (!$fin && $n > 1) ? ($w_l - $somme) / ($n - 1) : $esp;
            $pos = 0;
            foreach ($ligne as [$txt, $coul, $lm]) {
                $xm = $rtl ? $x + $w - ($prem ? $retrait : 0) - $pos - $lm : $x + ($prem ? $retrait : 0) + $pos;
                $this->SetFont('Times', 'B', $taille);
                $this->couleur($coul);
                $this->SetXY($xm, $y);
                $this->Cell($lm, $lh, $this->t($txt), 0, 0, 'L');
                $pos += $lm + $gap;
            }
            $y += $lh;
        }
        $this->SetTextColor(0);
        return $y;
    }
}

/**
 * Dessine UNE page de certificat sur la page courante (déjà ajoutée, filigrane
 * déjà posé). $d :
 *   langue          'fr' | 'en' | 'ar'
 *   entete_g        lignes latines [[texte, style, taille], ...] (colonne gauche)
 *   ecole_g         nom latin de l'école
 *   entete_d        lignes arabes [[texte, taille], ...] (colonne droite)
 *   ecole_d         nom arabe de l'école
 *   logo, photo     chemins (photo null : silhouette)
 *   nom, nom_ar     nom de l'élève (latin, arabe éventuel)
 *   classe, annee   « CE2 B », « 2025/2026 »
 *   annuel          bool ; periode_lat (« 1er Trimestre » / « First Term »), periode_ar (« الفصل الأول »)
 *   moy, rang, effectif, felicitations, encouragement
 *   ens_lat, ens_ar, chef_lat, chef_ar   libellés des signatures
 * Retourne ['qr' => [x, y, taille], 'signature' => [x, y, largeur]].
 */
function th_ar_dessiner(PDF_TH_ARABE $pdf, array $d): array
{
    $lg = th_ar_langue($d['langue'] ?? 'fr');
    $pw = 297; $ph = 210;
    $tr = [
        'fr' => ['fel' => 'Félicitations/', 'enc' => 'Encouragement /', 'motif' => 'POUR SON TRAVAIL TRÈS SATISFAISANT ET SA CONDUITE EXEMPLAIRE /',
                 'titre' => "TABLEAU D'HONNEUR", 'moy' => 'MOYENNE/', 'rang' => 'RANG/'],
        'en' => ['fel' => 'Congratulations/', 'enc' => 'Encouragement /', 'motif' => 'FOR HIS/HER VERY SATISFACTORY WORK AND EXEMPLARY CONDUCT /',
                 'titre' => 'ROLL OF HONOUR', 'moy' => 'AVERAGE/', 'rang' => 'RANK/'],
        'ar' => ['fel' => '', 'enc' => '', 'motif' => '', 'titre' => '', 'moy' => '', 'rang' => ''],
    ][$lg];

    // ── Cadre : trait bleu, bande turquoise en pointillés, trait bleu ──────
    $pdf->SetDrawColor(...TH_AR_CADRE);
    $pdf->SetLineWidth(0.45); $pdf->thArrondi(5.5, 5.5, $pw - 11, $ph - 11, 5);
    $pdf->SetDrawColor(0, 176, 240);
    $pdf->SetLineWidth(1.3); $pdf->thTirets(0.45, 0.35); $pdf->thArrondi(7, 7, $pw - 14, $ph - 14, 4.2);
    $pdf->thTirets(null);
    $pdf->SetDrawColor(...TH_AR_CADRE);
    $pdf->SetLineWidth(0.35); $pdf->thArrondi(8.6, 8.6, $pw - 17.2, $ph - 17.2, 3.5);
    $pdf->SetLineWidth(0.2); $pdf->SetDrawColor(0);

    // ── En-tête : latin | بسم الله + logo | arabe ─────────────────────────
    $y = 12;
    foreach ($d['entete_g'] ?? [] as [$t, $st, $tl]) {
        $pdf->centre(16, $y, 100, 3.3, $t, $st, $tl);
        $y += 3.3;
    }
    $pdf->centre(10, max($y + 1.5, 43), 114, 4.5, mb_strtoupper((string) ($d['ecole_g'] ?? '')), 'B', 8.5);

    $y = 12;
    foreach ($d['entete_d'] ?? [] as [$t, $tl]) {
        $pdf->centre(187, $y, 92, 4.1, $t, 'B', $tl);
        $y += 4.1;
    }
    $pdf->centre(178, max($y + 1, 44), 110, 6, (string) ($d['ecole_d'] ?? ''), 'B', 14);

    $pdf->centre(93.5, 8.5, 110, 10, 'بسم الله الرحمن الرحيم', 'B', 27);
    if (!empty($d['logo']) && is_file($d['logo'])) {
        if (function_exists('pdf_logo_cadre')) pdf_logo_cadre($pdf, $d['logo'], 134.5, 19, 28, 28);
        else $pdf->Image($d['logo'], 134.5, 19, 28, 28);
    }

    // ── Photo ──────────────────────────────────────────────────────────────
    $px = 30; $py = 53; $pwd = 37; $phd = 39;
    if (!empty($d['photo']) && is_file($d['photo'])) $pdf->Image($d['photo'], $px + 0.6, $py + 0.6, $pwd - 1.2, $phd - 1.2);
    $pdf->SetDrawColor(...TH_AR_CADRE); $pdf->SetLineWidth(0.6);
    $pdf->Rect($px, $py, $pwd, $phd);
    $pdf->SetLineWidth(0.2); $pdf->SetDrawColor(0);

    // ── Bannière « لوحة الشرف » ────────────────────────────────────────────
    $pdf->SetFillColor(...TH_AR_TURQUOISE); $pdf->SetDrawColor(10, 40, 110); $pdf->SetLineWidth(0.5);
    $pdf->thAmande(84, 212, 65, 10.5);
    $pdf->SetLineWidth(0.2); $pdf->SetDrawColor(0);
    $img = __DIR__ . '/../../assets/img/pdf/tableau_honneur/banniere_arabe_calligraphie.png';
    $y_img = $tr['titre'] !== '' ? 55.6 : 57;
    if (is_file($img)) $pdf->Image($img, 101, $y_img, 94, $tr['titre'] !== '' ? 14 : 16.5);
    if ($tr['titre'] !== '') {
        $pdf->SetFont('Times', 'B', 13);
        $tt = $pdf->t($tr['titre']);
        $w = $pdf->GetStringWidth($tt) * 0.82;
        $pdf->couleur(TH_AR_ROUGE);
        $pdf->echelle(82);
        $pdf->SetXY(148 - $w / 2, 68.3);
        $pdf->Cell($w / 0.82, 5.5, $tt, 0, 0, 'L');
        $pdf->echelle(100);
    }

    // ── Cases Félicitations / Encouragement ─────────────────────────────────
    $case = function (float $x, bool $coche) use ($pdf) {
        $f = __DIR__ . '/../../assets/img/pdf/' . ($coche ? 'case_cochee.jpg' : 'case_a_cocher.jpg');
        if (is_file($f)) $pdf->Image($f, $x, 78.3, 5.5, 5.5);
    };
    $groupe = function (float $x, string $lat, string $ar, array $c, bool $coche) use ($pdf, $case) {
        $w = $lat !== '' ? $pdf->ecrire($x, 77, 7.5, $lat, $c, 'Times', 'B', 17) : 0;
        $w += $pdf->ecrire($x + $w + 1.5, 76.6, 7.5, $ar, $c, 'Times', 'B', 21);
        $case($x + $w + 6, $coche);
    };
    if ($lg === 'ar') {
        $groupe(100, '', 'تهانينا', TH_AR_ROUGE, (bool) $d['felicitations']);
        $groupe(185, '', 'تشجيع', TH_AR_BLEU, (bool) $d['encouragement']);
    } else {
        $groupe(75, $tr['fel'], 'تهانينا', TH_AR_ROUGE, (bool) $d['felicitations']);
        $groupe(183, $tr['enc'], 'تشجيع', TH_AR_BLEU, (bool) $d['encouragement']);
    }

    // ── Motif : latin bleu / arabe rouge ────────────────────────────────────
    $motif_ar = 'لعمله المرضي للغاية وسلوكه المثالي';
    $w_lat = $tr['motif'] !== '' ? $pdf->largeur($tr['motif'], 'B', 8.5) : 0;
    $w_ar = $pdf->largeur($motif_ar, 'B', 16);
    $x0 = 69 + (212 - $w_lat - 1.5 - $w_ar) / 2;
    if ($w_lat) $pdf->ecrire($x0, 87, 6, $tr['motif'], TH_AR_BLEU, 'Times', 'B', 8.5);
    $pdf->ecrire($x0 + $w_lat + 1.5, 86.6, 6, $motif_ar, TH_AR_ROUGE, 'Times', 'B', 16);

    // ── Paragraphes ─────────────────────────────────────────────────────────
    $R = TH_AR_ROUGE; $N = [0, 0, 0];
    $nom = mb_strtoupper(trim((string) $d['nom']));
    $nom_ar = trim((string) ($d['nom_ar'] ?? '')) ?: $nom;
    $per_ar = !empty($d['annuel']) ? 'السنوية' : th_ar_pour((string) $d['periode_ar']);
    $runs_ar = [
        ['يتم تسجيل الطالب (ة) ', $N], [$nom_ar, $R, true], [' من فصل ', $N], [(string) $d['classe'], $R, true],
        ["\nبقرار من مجلس الفصل في لائحة الشرف " . $per_ar, $N],
        ["\nمن العام الدراسي ", $N], [(string) $d['annee'], $R, true],
        ["\nإن هذا الاعتراف المرموق باستحقاق الفرد هو أيضا وقبل كل شيء دعوة للتميز.", $N],
    ];
    $y_par = 98.5;
    if ($lg === 'ar') {
        $pdf->paragraphe(55, $y_par, 186, 7.4, $runs_ar, 18, true);
    } else {
        $pdf->paragraphe(150, $y_par - 0.5, 131, 6.3, $runs_ar, 15, true);
        if ($lg === 'en') {
            $per = !empty($d['annuel']) ? 'annual ROLL OF HONOUR for the school year '
                : 'ROLL OF HONOUR of the ' . $d['periode_lat'] . ' for the school year ';
            $runs = [['The student ', $N], [$nom, $R], [' of class ', $N], [(string) $d['classe'], $R],
                     [' is entered, by decision of the class council, on the ' . $per, $N], [(string) $d['annee'] . '.', $R],
                     ["\nThis prestigious recognition of his/her MERIT is also, and above all, a call to EXCELLENCE.", $N]];
        } else {
            $per = !empty($d['annuel']) ? "annuel pour le compte de l'année scolaire "
                : 'du ' . $d['periode_lat'] . " pour le compte de l'année scolaire ";
            $runs = [["L'élève ", $N], [$nom, $R], [' de la classe de ', $N], [(string) $d['classe'], $R],
                     [" est inscrit(e) sur décision du conseil de classe au TABLEAU D'HONNEUR " . $per, $N], [(string) $d['annee'] . '.', $R],
                     ["\nCette reconnaissance prestigieuse de son MERITE est aussi et surtout un appel à l'EXCELLENCE.", $N]];
        }
        $pdf->paragraphe(16, $y_par, 124, 5.4, $runs, 10, false, 7);
    }

    // ── Encadrés MOYENNE / RANG ─────────────────────────────────────────────
    $etiquette = function (float $cx, float $y, string $lat, string $ar) use ($pdf) {
        $wl = $lat !== '' ? $pdf->largeur($lat, 'B', 11) : 0;
        $wa = $pdf->largeur($ar, 'B', 19);
        $x = $cx - ($wl + $wa) / 2;
        if ($wl) $pdf->ecrire($x, $y, 6, $lat, TH_AR_BLEU, 'Times', 'B', 11);
        $pdf->ecrire($x + $wl + 0.5, $y - 1, 6, $ar, TH_AR_ROUGE, 'Times', 'B', 19);
    };
    $boite = function (float $x, float $y) use ($pdf) {
        $pdf->SetFillColor(...TH_AR_TURQUOISE); $pdf->SetDrawColor(...TH_AR_CADRE); $pdf->SetLineWidth(0.7);
        $pdf->Rect($x, $y, 35, 10, 'DF');
        $pdf->SetLineWidth(0.2); $pdf->SetDrawColor(0);
    };
    $etiquette(47.5, 138.5, $tr['moy'], 'المعدل');
    $boite(30, 144.5);
    $pdf->SetFont('Times', 'B', 15); $pdf->SetTextColor(0);
    $pdf->SetXY(30, 144.5); $pdf->Cell(35, 10, number_format((float) $d['moy'], 2, '.', '') . '/20', 0, 0, 'C');

    $etiquette(46.5, 163, $tr['rang'], 'الترتيب');
    $boite(29, 169);
    $rang = (int) $d['rang']; $eff = (int) $d['effectif'];
    $suffixe = $lg === 'fr' ? 'e'   // « 1e/55 », comme sur le modèle
        : ($lg === 'en' ? (in_array($rang % 100, [11, 12, 13], true) ? 'th' : ([1 => 'st', 2 => 'nd', 3 => 'rd'][$rang % 10] ?? 'th')) : '');
    $pdf->SetFont('Times', 'B', 15); $w1 = $pdf->GetStringWidth((string) $rang);
    $pdf->SetFont('Times', 'B', 9); $ws = $suffixe !== '' ? $pdf->GetStringWidth($suffixe) : 0;
    $pdf->SetFont('Times', 'B', 15); $w2 = $pdf->GetStringWidth('/' . $eff);
    $x = 29 + (35 - $w1 - $ws - $w2) / 2;
    $pdf->SetXY($x, 169); $pdf->Cell($w1, 10, (string) $rang, 0, 0, 'L');
    if ($ws) { $pdf->SetFont('Times', 'B', 9); $pdf->SetXY($x + $w1, 167.6); $pdf->Cell($ws, 8, $suffixe, 0, 0, 'L'); }
    $pdf->SetFont('Times', 'B', 15); $pdf->SetXY($x + $w1 + $ws, 169); $pdf->Cell($w2, 10, '/' . $eff, 0, 0, 'L');

    // ── Signatures ──────────────────────────────────────────────────────────
    $signature = function (float $x, string $lat, string $ar) use ($pdf, $lg) {
        $wl = 0;
        if ($lg !== 'ar' && $lat !== '') {
            $wl = $pdf->ecrire($x, 147, 6, $lat . '/', TH_AR_BLEU, 'Times', 'BU', 10);
        }
        $wa = $pdf->ecrire($x + $wl + 0.5, 145.8, 6, $ar, TH_AR_ROUGE, 'Times', 'B', 19);
        return $wl + $wa;
    };
    $signature(86, (string) ($d['ens_lat'] ?? ''), (string) ($d['ens_ar'] ?? 'المعلم'));
    $x_chef = 192;
    $w_chef = $signature($x_chef, (string) ($d['chef_lat'] ?? ''), (string) ($d['chef_ar'] ?? 'المدير (ة)'));

    // Sceau doré.
    $pdf->thSceau(277, 190, 8);
    $pdf->SetDrawColor(0); $pdf->SetFillColor(255); $pdf->SetTextColor(0); $pdf->SetLineWidth(0.2);

    if (function_exists('siges_copyright')) {
        $pdf->SetFont('Times', '', 6); $pdf->SetTextColor(130);
        $pdf->SetXY(10, 198.5); $pdf->Cell($pw - 20, 3, $pdf->t(siges_copyright()), 0, 0, 'C');
        $pdf->SetTextColor(0);
    }

    return ['qr' => [138, 171, 22], 'signature' => [$x_chef + max(0, ($w_chef - 40) / 2), 155, 40]];
}
