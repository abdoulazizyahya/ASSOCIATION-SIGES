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
//  Modèle 1 (principal) = celui de l'école ; 4 autres modèles arabes au choix
//  (TH_AR_MODELES) : Émeraude et or, Nuit et or (mihrab), Moderne, Parchemin.
//
//  Mode latin ($d['latin'] = true, 16/12/2026) : les mêmes modèles pour le
//  tableau d'honneur français ou anglais — même forme, mêmes couleurs, aucun
//  texte arabe (« langue » = fr ou en). Le texte latin prend alors la place du
//  texte arabe ; l'année scolaire remplace la بسملة. Appelants :
//  primaire/pdf/_certificat_tableau_honneur_latin.php et
//  secondaire/commun/pages/tableau_honneur/_pdf_certificat_latin.php.
//
//  Dessin seulement : l'appelant (primaire/pdf/certificat_tableau_honneur_arabe.php,
//  secondaire/commun/pages/arabe/_pdf_certificat_arabe.php) fournit les données
//  (dont le filigrane, « fond »), ajoute la page, puis pose le QR et la
//  signature aux positions rendues par th_ar_dessiner_modele().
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

    private function amandeChemin(float $x1, float $x2, float $ym, float $demi_h): string {
        $l = $x2 - $x1; $yt = $ym - $demi_h; $yb = $ym + $demi_h; $xm = ($x1 + $x2) / 2;
        $o = $this->p($x1, $ym) . ' m ';
        $o .= $this->p($x1 + $l * 0.06, $yt + $demi_h * 0.15) . ' ' . $this->p($x1 + $l * 0.18, $yt) . ' ' . $this->p($xm, $yt) . ' c ';
        $o .= $this->p($x2 - $l * 0.18, $yt) . ' ' . $this->p($x2 - $l * 0.06, $yt + $demi_h * 0.15) . ' ' . $this->p($x2, $ym) . ' c ';
        $o .= $this->p($x2 - $l * 0.06, $yb - $demi_h * 0.15) . ' ' . $this->p($x2 - $l * 0.18, $yb) . ' ' . $this->p($xm, $yb) . ' c ';
        $o .= $this->p($x1 + $l * 0.18, $yb) . ' ' . $this->p($x1 + $l * 0.06, $yb - $demi_h * 0.15) . ' ' . $this->p($x1, $ym) . ' c h ';
        return $o;
    }

    /** Tout ce qui suit est découpé à l'intérieur de l'amande, jusqu'à thFinDecoupe(). */
    function thDecoupeAmande(float $x1, float $x2, float $ym, float $demi_h): void {
        $this->_out('q ' . $this->amandeChemin($x1, $x2, $ym, $demi_h) . 'W n');
    }
    function thFinDecoupe(): void { $this->_out('Q'); }

    /** Bannière en amande à pointes (bord bleu nuit, fond turquoise). */
    function thAmande(float $x1, float $x2, float $ym, float $demi_h): void {
        $this->_out($this->amandeChemin($x1, $x2, $ym, $demi_h) . 'B');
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

    /** Polygone : $pts = [[x, y], ...] ; $op 'S' (trait), 'f' (fond), 'B' (les deux). */
    function thPoly(array $pts, string $op = 'f'): void {
        $o = '';
        foreach ($pts as $i => [$x, $y]) $o .= $this->p($x, $y) . ($i ? ' l ' : ' m ');
        $this->_out($o . 'h ' . $op);
    }

    /** Étoile à $n branches (8 : étoile islamique), centrée en ($cx, $cy). */
    function thEtoile(float $cx, float $cy, float $r, int $n = 8, float $ratio = 0.72, string $op = 'f'): void {
        $pts = [];
        for ($i = 0; $i < 2 * $n; $i++) {
            $a = -M_PI / 2 + M_PI * $i / $n; $rr = $i % 2 ? $r * $ratio : $r;
            $pts[] = [$cx + $rr * cos($a), $cy + $rr * sin($a)];
        }
        $this->thPoly($pts, $op);
    }

    function thCercle(float $cx, float $cy, float $r, string $op = 'f'): void {
        $c = 0.5523 * $r;
        $o = $this->p($cx + $r, $cy) . ' m ';
        $o .= $this->p($cx + $r, $cy + $c) . ' ' . $this->p($cx + $c, $cy + $r) . ' ' . $this->p($cx, $cy + $r) . ' c ';
        $o .= $this->p($cx - $c, $cy + $r) . ' ' . $this->p($cx - $r, $cy + $c) . ' ' . $this->p($cx - $r, $cy) . ' c ';
        $o .= $this->p($cx - $r, $cy - $c) . ' ' . $this->p($cx - $c, $cy - $r) . ' ' . $this->p($cx, $cy - $r) . ' c ';
        $o .= $this->p($cx + $c, $cy - $r) . ' ' . $this->p($cx + $r, $cy - $c) . ' ' . $this->p($cx + $r, $cy) . ' c h ' . $op;
        $this->_out($o);
    }

    /** Dégradé vertical de $c1 (haut) à $c2 (bas). */
    function thDegradeV(float $x, float $y, float $w, float $h, array $c1, array $c2): void {
        $n = max(1, (int) ceil($h / 0.6));
        for ($i = 0; $i < $n; $i++) {
            $t = $n > 1 ? $i / ($n - 1) : 0;
            $this->SetFillColor(...array_map(fn($a, $b) => (int) round($a + ($b - $a) * $t), $c1, $c2));
            $this->Rect($x, $y + $h * $i / $n, $w, $h / $n + 0.05, 'F');
        }
    }

    /** Chemin libre : liste d'opérations ['m', x, y] | ['l', x, y] | ['c', x1, y1, x2, y2, x3, y3]. */
    function thChemin(array $ops, string $op = 'S'): void {
        $o = '';
        foreach ($ops as $e) {
            $o .= match ($e[0]) {
                'm' => $this->p($e[1], $e[2]) . ' m ',
                'l' => $this->p($e[1], $e[2]) . ' l ',
                'c' => $this->p($e[1], $e[2]) . ' ' . $this->p($e[3], $e[4]) . ' ' . $this->p($e[5], $e[6]) . ' c ',
            };
        }
        $this->_out($o . $op);
    }

    /** Titre aux lettres arc-en-ciel (couleurs de la calligraphie arabe), centré sur $cx. */
    function thArcEnCiel(float $cx, float $y, float $h, string $s, float $taille): void {
        $pal = [[226, 20, 110], [220, 40, 20], [235, 120, 0], [200, 160, 0], [40, 140, 30], [0, 110, 190], [70, 40, 200], [140, 0, 170]];
        $this->SetFont('Times', 'B', $taille);
        $tt = $this->t($s); $n = strlen($tt);
        $x = $cx - $this->GetStringWidth($tt) / 2;
        for ($i = 0; $i < $n; $i++) {
            $p = $i / max(1, $n - 1) * (count($pal) - 1); $a = (int) floor($p); $b = min($a + 1, count($pal) - 1);
            $this->SetTextColor(...array_map(fn($u, $v) => (int) round($u + ($v - $u) * ($p - $a)), $pal[$a], $pal[$b]));
            $w = $this->GetStringWidth($tt[$i]);
            $this->SetXY($x, $y); $this->Cell($w, $h, $tt[$i], 0, 0, 'L');
            $x += $w;
        }
        $this->SetTextColor(0);
    }

    /** Rang « 1er/15 » (suffixe en exposant) centré dans [x, x+w]. $t : ['n', 'suf', 'eff']. */
    function rangTexte(float $x, float $y, float $w, float $h, array $t, float $taille, array $c, bool $avec_eff = true): void {
        $this->couleur($c);
        $n = (string) $t['n']; $suf = (string) $t['suf']; $eff = $avec_eff ? '/' . $t['eff'] : '';
        $this->SetFont('Times', 'B', $taille); $w1 = $this->GetStringWidth($n); $w3 = $eff !== '' ? $this->GetStringWidth($eff) : 0;
        $this->SetFont('Times', 'B', $taille * 0.6); $w2 = $suf !== '' ? $this->GetStringWidth($suf) : 0;
        $x0 = $x + ($w - $w1 - $w2 - $w3) / 2;
        $this->SetFont('Times', 'B', $taille); $this->SetXY($x0, $y); $this->Cell($w1, $h, $n, 0, 0, 'L');
        if ($w2) { $this->SetFont('Times', 'B', $taille * 0.6); $this->SetXY($x0 + $w1, $y - $taille * 0.09); $this->Cell($w2, $h * 0.8, $suf, 0, 0, 'L'); }
        if ($w3) { $this->SetFont('Times', 'B', $taille); $this->SetXY($x0 + $w1 + $w2, $y); $this->Cell($w3, $h, $eff, 0, 0, 'L'); }
        $this->SetTextColor(0);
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
    function paragraphe(float $x, float $y, float $w, float $lh, array $runs, float $taille, bool $rtl = false, float $retrait = 0,
                        string $align = 'J', array $palette = [], string $style = 'B'): float {
        $palette += ['N' => [0, 0, 0], 'A' => TH_AR_ROUGE];
        foreach ($runs as &$r) if (is_string($r[1])) $r[1] = $palette[$r[1]] ?? [0, 0, 0];
        unset($r);
        $this->SetFont('Times', $style, $taille);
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
            $gap = ($align === 'J' && !$fin && $n > 1) ? ($w_l - $somme) / ($n - 1) : $esp;
            $pos = $align === 'C' ? ($w_l - $somme - $gap * ($n - 1)) / 2 : 0;
            foreach ($ligne as [$txt, $coul, $lm]) {
                $xm = $rtl ? $x + $w - ($prem ? $retrait : 0) - $pos - $lm : $x + ($prem ? $retrait : 0) + $pos;
                $this->SetFont('Times', $style, $taille);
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

/** Modèles proposés : 1 = modèle de l'école (principal, par défaut). */
const TH_AR_MODELES = [
    1 => "Officiel — modèle de l'école",
    2 => 'Émeraude et or',
    3 => 'Nuit et or (mihrab)',
    4 => 'Moderne',
    5 => 'Parchemin',
];

function th_ar_modele($m): int {
    $m = (int) $m;
    return isset(TH_AR_MODELES[$m]) ? $m : 1;
}

/** Taille d'un texte à l'emplacement arabe : le latin, plus large à corps égal, est réduit. */
function th_ar_taille(string $s, float $taille): float {
    return ar_contient($s) ? $taille : $taille * 0.72;
}

/**
 * Textes communs à tous les modèles, selon la langue. Les couleurs des
 * paragraphes sont symboliques : 'N' (texte) et 'A' (accent : nom, classe, année).
 */
function th_ar_textes(array $d): array
{
    $lg = th_ar_langue($d['langue'] ?? 'fr');
    $annuel = !empty($d['annuel']);
    $nom = mb_strtoupper(trim((string) $d['nom']));
    $nom_ar = trim((string) ($d['nom_ar'] ?? ''));
    $classe = (string) $d['classe']; $annee = (string) $d['annee'];
    $per_ar = $annuel ? 'السنوية' : th_ar_pour((string) $d['periode_ar']);
    $rang = (int) $d['rang'];
    $t = [
        'lg' => $lg, 'nom' => $nom, 'nom_ar' => $nom_ar, 'classe' => $classe, 'annee' => $annee,
        'titre_ar' => 'لوحة الشرف', 'motif_ar' => 'لعمله المرضي للغاية وسلوكه المثالي',
        'moy_ar' => 'المعدل', 'rang_ar' => 'الترتيب', 'fel_ar' => 'تهانينا', 'enc_ar' => 'تشجيع',
        'moy' => number_format((float) $d['moy'], 2, '.', ''),
        'rang' => ['n' => $rang, 'eff' => (int) $d['effectif'],
                   'suf' => $lg === 'fr' ? 'e' : ($lg === 'en' ? (in_array($rang % 100, [11, 12, 13], true) ? 'th' : ([1 => 'st', 2 => 'nd', 3 => 'rd'][$rang % 10] ?? 'th')) : '')],
        'ens_lat' => $lg === 'ar' ? '' : (string) ($d['ens_lat'] ?? ''), 'ens_ar' => (string) ($d['ens_ar'] ?? 'المعلم'),
        'chef_lat' => $lg === 'ar' ? '' : (string) ($d['chef_lat'] ?? ''), 'chef_ar' => (string) ($d['chef_ar'] ?? 'المدير (ة)'),
        'runs_ar' => [
            ['يتم تسجيل الطالب (ة) ', 'N'], [$nom_ar ?: $nom, 'A', true], [' من فصل ', 'N'], [$classe, 'A', true],
            ["\nبقرار من مجلس الفصل في لائحة الشرف " . $per_ar, 'N'],
            ["\nمن العام الدراسي ", 'N'], [$annee, 'A', true],
            ["\nإن هذا الاعتراف المرموق باستحقاق الفرد هو أيضا وقبل كل شيء دعوة للتميز.", 'N'],
        ],
    ];
    if ($lg === 'en') {
        $per = $annuel ? 'annual ROLL OF HONOUR for the school year ' : 'ROLL OF HONOUR of the ' . $d['periode_lat'] . ' for the school year ';
        $t += ['titre_lat' => 'ROLL OF HONOUR', 'fel_lat' => 'Congratulations', 'enc_lat' => 'Encouragement',
               'motif_lat' => 'FOR HIS/HER VERY SATISFACTORY WORK AND EXEMPLARY CONDUCT', 'moy_lat' => 'AVERAGE', 'rang_lat' => 'RANK',
               'runs_lat' => [['The student ', 'N'], [$nom, 'A'], [' of class ', 'N'], [$classe, 'A'],
                              [' is entered, by decision of the class council, on the ' . $per, 'N'], [$annee . '.', 'A'],
                              ["\nThis prestigious recognition of his/her MERIT is also, and above all, a call to EXCELLENCE.", 'N']]];
    } elseif ($lg === 'fr') {
        $per = $annuel ? "annuel pour le compte de l'année scolaire " : 'du ' . $d['periode_lat'] . " pour le compte de l'année scolaire ";
        $t += ['titre_lat' => "TABLEAU D'HONNEUR", 'fel_lat' => 'Félicitations', 'enc_lat' => 'Encouragement',
               'motif_lat' => 'POUR SON TRAVAIL TRÈS SATISFAISANT ET SA CONDUITE EXEMPLAIRE', 'moy_lat' => 'MOYENNE', 'rang_lat' => 'RANG',
               'runs_lat' => [["L'élève ", 'N'], [$nom, 'A'], [' de la classe de ', 'N'], [$classe, 'A'],
                              [" est inscrit(e) sur décision du conseil de classe au TABLEAU D'HONNEUR " . $per, 'N'], [$annee . '.', 'A'],
                              ["\nCette reconnaissance prestigieuse de son MERITE est aussi et surtout un appel à l'EXCELLENCE.", 'N']]];
    } else {
        $t += ['titre_lat' => '', 'fel_lat' => '', 'enc_lat' => '', 'motif_lat' => '', 'moy_lat' => '', 'rang_lat' => '', 'runs_lat' => []];
    }
    // Mention la plus haute obtenue.
    [$t['mention_ar'], $t['mention_lat']] = !empty($d['felicitations']) ? [$t['fel_ar'], mb_strtoupper($t['fel_lat'])]
        : (!empty($d['encouragement']) ? [$t['enc_ar'], mb_strtoupper($t['enc_lat'])] : [$t['titre_ar'], $t['titre_lat']]);

    $t['latin'] = !empty($d['latin']) && $lg !== 'ar';
    if ($t['latin']) {
        // Le latin prend la place de l'arabe ; plus de seconde langue, sauf sous le titre.
        foreach (['moy', 'rang', 'ens', 'chef', 'motif', 'mention', 'fel', 'enc', 'titre'] as $c) {
            $t[$c . '_ar'] = in_array($c, ['fel', 'enc'], true) ? mb_strtoupper($t[$c . '_lat']) : $t[$c . '_lat'];
            $t[$c . '_lat'] = '';
        }
        $t['titre_lat'] = $lg === 'en' ? "TABLEAU D'HONNEUR" : 'ROLL OF HONOUR';
        $t['nom_ar'] = '';
        $t['runs_ar'] = array_map(fn($r) => [str_replace('son MERITE', 'son MÉRITE', $r[0])] + $r, $t['runs_lat']);
        if ($lg === 'fr' && $rang === 1) $t['rang']['suf'] = 'er';
    }
    return $t;
}

/** Fond de page de l'appelant (filigrane de l'école), à la largeur et position voulues. */
function th_ar_fond(PDF_TH_ARABE $pdf, array $d, float $largeur = 150, ?float $x = null, ?float $y = null): void {
    if (isset($d['fond']) && is_callable($d['fond'])) ($d['fond'])($pdf, $largeur, $x, $y);
}

/**
 * En-tête : latin (colonne centrée sur cg) | بسم الله + logo | arabe (cd).
 * $o : y, cg, wg, cd, wd, lh, lh_ar, y_ecole, c_lat, c_ar, c_bism, bism [cx, y, taille] | null, logo [x, y, côté] | null.
 */
function th_ar_entete(PDF_TH_ARABE $pdf, array $d, array $o = []): void
{
    $o += ['y' => 12, 'cg' => 66, 'wg' => 100, 'cd' => 233, 'wd' => 92, 'lh' => 3.3, 'lh_ar' => 4.1, 'y_ecole' => 43,
           'c_lat' => [0, 0, 0], 'c_ar' => [0, 0, 0], 'c_bism' => [0, 0, 0], 'bism' => [148.5, 8.5, 27], 'logo' => [134.5, 19, 28],
           't_ecole' => 8.5, 't_ecole_ar' => 14];
    $latin = !empty($d['latin']);
    if ($latin) { $o['lh_ar'] = $o['lh']; $o['t_ecole_ar'] = $o['t_ecole']; }
    $y = $o['y'];
    foreach ($d['entete_g'] ?? [] as [$t, $st, $tl]) {
        $pdf->centre($o['cg'] - $o['wg'] / 2, $y, $o['wg'], $o['lh'], $t, $st, $tl, $o['c_lat']);
        $y += $o['lh'];
    }
    $pdf->centre($o['cg'] - $o['wg'] * 0.57, max($y + 1.5, $o['y_ecole']), $o['wg'] * 1.14, 4.5,
                 mb_strtoupper((string) ($d['ecole_g'] ?? '')), 'B', $o['t_ecole'], $o['c_lat']);
    $y = $o['y'];
    foreach ($d['entete_d'] ?? [] as [$t, $tl]) {
        $pdf->centre($o['cd'] - $o['wd'] / 2, $y, $o['wd'], $o['lh_ar'], $t, 'B', $tl, $o['c_ar']);
        $y += $o['lh_ar'];
    }
    $pdf->centre($o['cd'] - $o['wd'] * 0.6, $latin ? max($y + 1.5, $o['y_ecole']) : max($y + 1, $o['y_ecole'] + 1), $o['wd'] * 1.2, $latin ? 4.5 : 6,
                 $latin ? mb_strtoupper((string) ($d['ecole_d'] ?? '')) : (string) ($d['ecole_d'] ?? ''), 'B', $o['t_ecole_ar'], $o['c_ar']);
    if ($o['bism'] && $latin) {
        [$bx, $by, $bt] = $o['bism'];
        $pdf->centre($bx - 24, $by + 1, 48, 8, (($d['langue'] ?? 'fr') === 'en' ? 'School Year ' : 'Année scolaire ') . $d['annee'], 'B', min(11, $bt * 0.48), $o['c_bism']);
    } elseif ($o['bism']) {
        [$bx, $by, $bt] = $o['bism'];
        $pdf->centre($bx - 55, $by, 110, 10, 'بسم الله الرحمن الرحيم', 'B', $bt, $o['c_bism']);
    }
    if ($o['logo'] && !empty($d['logo']) && is_file($d['logo'])) {
        [$lx, $ly, $lt] = $o['logo'];
        if (function_exists('pdf_logo_cadre')) pdf_logo_cadre($pdf, $d['logo'], $lx, $ly, $lt, $lt);
        else $pdf->Image($d['logo'], $lx, $ly, $lt, $lt);
    }
    $pdf->SetTextColor(0);
}

/** Photo de l'élève dans un cadre (double si $c2). */
function th_ar_photo(PDF_TH_ARABE $pdf, array $d, float $x, float $y, float $w, float $h, array $c1, ?array $c2 = null, float $ep = 0.6): void
{
    if (!empty($d['photo']) && is_file($d['photo'])) $pdf->Image($d['photo'], $x + 0.6, $y + 0.6, $w - 1.2, $h - 1.2);
    $pdf->SetDrawColor(...$c1); $pdf->SetLineWidth($ep); $pdf->Rect($x, $y, $w, $h);
    if ($c2) { $pdf->SetDrawColor(...$c2); $pdf->SetLineWidth(0.3); $pdf->Rect($x - 1.3, $y - 1.3, $w + 2.6, $h + 2.6); }
    $pdf->SetLineWidth(0.2); $pdf->SetDrawColor(0);
}

/** Signataire : arabe au-dessus, latin dessous, centrés sur $cx. */
function th_ar_signataire(PDF_TH_ARABE $pdf, float $cx, float $y, string $ar, string $lat, array $c_ar, array $c_lat, float $t_ar = 16, float $t_lat = 9): void
{
    $pdf->centre($cx - 35, $y, 70, 7, $ar, 'B', th_ar_taille($ar, $t_ar), $c_ar);
    if ($lat !== '') $pdf->centre($cx - 35, $y + 7, 70, 4.5, $lat, 'B', $t_lat, $c_lat);
    $pdf->SetTextColor(0);
}

function th_ar_copyright(PDF_TH_ARABE $pdf, float $y, float $x = 10, float $w = 277, int $gris = 130): void
{
    if (!function_exists('siges_copyright')) return;
    $pdf->SetFont('Times', '', 6); $pdf->SetTextColor($gris);
    $pdf->SetXY($x, $y); $pdf->Cell($w, 3, $pdf->t(siges_copyright()), 0, 0, 'C');
    $pdf->SetTextColor(0);
}

/** Dessine la page avec le modèle choisi (1 à 5). */
function th_ar_dessiner_modele(PDF_TH_ARABE $pdf, array $d, int $modele = 1): array
{
    return match (th_ar_modele($modele)) {
        2 => th_ar_modele_emeraude($pdf, $d),
        3 => th_ar_modele_nuit($pdf, $d),
        4 => th_ar_modele_moderne($pdf, $d),
        5 => th_ar_modele_parchemin($pdf, $d),
        default => th_ar_dessiner($pdf, $d),
    };
}

/**
 * MODÈLE 1 (principal) — reproduction du modèle de l'école (ada.pdf). $d :
 *   langue          'fr' | 'en' | 'ar'
 *   fond            callable($pdf, $largeur, $x, $y) : filigrane de l'école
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
 *   latin           bool : aucun texte arabe (entete_d / ecole_d = autre langue officielle ; *_ar inutiles)
 * Chaque modèle retourne ['qr' => [x, y, taille], 'signature' => [x, y, largeur]].
 */
function th_ar_dessiner(PDF_TH_ARABE $pdf, array $d): array
{
    $T = th_ar_textes($d); $lg = $T['lg'];
    $pw = 297; $ph = 210;
    th_ar_fond($pdf, $d);

    // ── Cadre : trait bleu, bande turquoise en pointillés, trait bleu ──────
    $pdf->SetDrawColor(...TH_AR_CADRE);
    $pdf->SetLineWidth(0.45); $pdf->thArrondi(5.5, 5.5, $pw - 11, $ph - 11, 5);
    $pdf->SetDrawColor(0, 176, 240);
    $pdf->SetLineWidth(1.3); $pdf->thTirets(0.45, 0.35); $pdf->thArrondi(7, 7, $pw - 14, $ph - 14, 4.2);
    $pdf->thTirets(null);
    $pdf->SetDrawColor(...TH_AR_CADRE);
    $pdf->SetLineWidth(0.35); $pdf->thArrondi(8.6, 8.6, $pw - 17.2, $ph - 17.2, 3.5);
    $pdf->SetLineWidth(0.2); $pdf->SetDrawColor(0);

    th_ar_entete($pdf, $d);
    th_ar_photo($pdf, $d, 30, 53, 37, 39, TH_AR_CADRE);

    // ── Bannière « لوحة الشرف » : calligraphie (fond transparent) tenue
    // DANS l'amande — découpage de sécurité, rien ne déborde du cadre. ─────
    [$bx1, $bx2, $bym, $bdh] = [82, 214, 65, 11];
    $pdf->SetFillColor(...TH_AR_TURQUOISE); $pdf->SetDrawColor(10, 40, 110); $pdf->SetLineWidth(0.5);
    $pdf->thAmande($bx1, $bx2, $bym, $bdh);
    $pdf->SetLineWidth(0.2); $pdf->SetDrawColor(0);
    $img = __DIR__ . '/../../assets/img/pdf/tableau_honneur/banniere_arabe_calligraphie.png';
    $avec_sous_titre = $T['titre_lat'] !== '';
    $pdf->thDecoupeAmande($bx1, $bx2, $bym, $bdh - 0.4);
    if ($T['latin']) {
        $pdf->thArcEnCiel(148, 56.6, 11.5, $T['titre_ar'], 27);
    } elseif (is_file($img)) {
        [$iw, $ih] = $avec_sous_titre ? [88, 13] : [92, 16];   // proportions du modèle (calligraphie élargie)
        $pdf->Image($img, 148 - $iw / 2, $avec_sous_titre ? 54.6 : 56.8, $iw, $ih);
    }
    if ($avec_sous_titre) {
        $pdf->SetFont('Times', 'B', 12);
        $tt = $pdf->t($T['titre_lat']);
        $w = $pdf->GetStringWidth($tt) * 0.85;
        $pdf->couleur(TH_AR_ROUGE);
        $pdf->echelle(85);
        $pdf->SetXY(148 - $w / 2, 67.9);
        $pdf->Cell($w / 0.85, 5.2, $tt, 0, 0, 'L');
        $pdf->echelle(100);
    }
    $pdf->thFinDecoupe();
    $pdf->SetTextColor(0);

    // ── Cases Félicitations / Encouragement ─────────────────────────────────
    $case = function (float $x, bool $coche) use ($pdf) {
        $f = __DIR__ . '/../../assets/img/pdf/' . ($coche ? 'case_cochee.jpg' : 'case_a_cocher.jpg');
        if (is_file($f)) $pdf->Image($f, $x, 79.3, 5.5, 5.5);
    };
    $groupe = function (float $x, string $lat, string $ar, array $c, bool $coche) use ($pdf, $case) {
        $w = $lat !== '' ? $pdf->ecrire($x, 78, 7.5, $lat, $c, 'Times', 'B', 17) : 0;
        $w += $pdf->ecrire($x + $w + 1.5, 77.6, 7.5, $ar, $c, 'Times', 'B', 21);
        $case($x + $w + 6, $coche);
    };
    if ($T['latin']) {
        foreach ([[80, $T['fel_ar'], TH_AR_ROUGE, 'felicitations'], [180, $T['enc_ar'], TH_AR_BLEU, 'encouragement']] as [$x, $lib, $c, $cle]) {
            $case($x + $pdf->ecrire($x, 78, 7.5, $lib, $c, 'Times', 'B', 17) + 4, (bool) $d[$cle]);
        }
    } elseif ($lg === 'ar') {
        $groupe(100, '', $T['fel_ar'], TH_AR_ROUGE, (bool) $d['felicitations']);
        $groupe(185, '', $T['enc_ar'], TH_AR_BLEU, (bool) $d['encouragement']);
    } else {
        $groupe(75, $T['fel_lat'] . '/', $T['fel_ar'], TH_AR_ROUGE, (bool) $d['felicitations']);
        $groupe(183, $T['enc_lat'] . ' /', $T['enc_ar'], TH_AR_BLEU, (bool) $d['encouragement']);
    }

    // ── Motif : latin bleu / arabe rouge ────────────────────────────────────
    $motif_lat = $T['motif_lat'] !== '' ? $T['motif_lat'] . ' /' : '';
    $w_lat = $motif_lat !== '' ? $pdf->largeur($motif_lat, 'B', 8.5) : 0;
    $t_motif = $T['latin'] ? 12 : 16;
    $w_ar = $pdf->largeur($T['motif_ar'], 'B', $t_motif);
    $x0 = 69 + (212 - $w_lat - 1.5 - $w_ar) / 2;
    if ($w_lat) $pdf->ecrire($x0, 88, 6, $motif_lat, TH_AR_BLEU, 'Times', 'B', 8.5);
    $pdf->ecrire($x0 + $w_lat + 1.5, 87.6, 6, $T['motif_ar'], $T['latin'] ? TH_AR_BLEU : TH_AR_ROUGE, 'Times', 'B', $t_motif);

    // ── Paragraphes ─────────────────────────────────────────────────────────
    $y_par = 99;
    if ($T['latin']) {
        $pdf->paragraphe(48, $y_par, 201, 6.3, $T['runs_ar'], 13.5, false, 8);
    } elseif ($lg === 'ar') {
        $pdf->paragraphe(55, $y_par, 186, 7.4, $T['runs_ar'], 18, true);
    } else {
        $pdf->paragraphe(150, $y_par - 0.5, 131, 6.3, $T['runs_ar'], 15, true);
        $pdf->paragraphe(16, $y_par, 124, 5.4, $T['runs_lat'], 10, false, 7);
    }

    // ── Encadrés MOYENNE / RANG ─────────────────────────────────────────────
    $etiquette = function (float $cx, float $y, string $lat, string $ar) use ($pdf) {
        $lat = $lat !== '' ? $lat . '/' : '';
        $wl = $lat !== '' ? $pdf->largeur($lat, 'B', 11) : 0;
        $ta = th_ar_taille($ar, 19);
        $wa = $pdf->largeur($ar, 'B', $ta);
        $x = $cx - ($wl + $wa) / 2;
        if ($wl) $pdf->ecrire($x, $y, 6, $lat, TH_AR_BLEU, 'Times', 'B', 11);
        $pdf->ecrire($x + $wl + 0.5, $y - 1, 6, $ar, TH_AR_ROUGE, 'Times', 'B', $ta);
    };
    $boite = function (float $x, float $y) use ($pdf) {
        $pdf->SetFillColor(...TH_AR_TURQUOISE); $pdf->SetDrawColor(...TH_AR_CADRE); $pdf->SetLineWidth(0.7);
        $pdf->Rect($x, $y, 35, 10, 'DF');
        $pdf->SetLineWidth(0.2); $pdf->SetDrawColor(0);
    };
    $etiquette(47.5, 138.5, $T['moy_lat'], $T['moy_ar']);
    $boite(30, 144.5);
    $pdf->SetFont('Times', 'B', 15); $pdf->SetTextColor(0);
    $pdf->SetXY(30, 144.5); $pdf->Cell(35, 10, $T['moy'] . '/20', 0, 0, 'C');
    $etiquette(46.5, 163, $T['rang_lat'], $T['rang_ar']);
    $boite(29, 169);
    $pdf->rangTexte(29, 169, 35, 10, $T['rang'], 15, [0, 0, 0]);

    // ── Signatures ──────────────────────────────────────────────────────────
    $signature = function (float $x, string $lat, string $ar) use ($pdf, $T) {
        if ($T['latin']) return $pdf->ecrire($x, 146, 6, $ar, TH_AR_BLEU, 'Times', 'BU', 12.5);
        $wl = $lat !== '' ? $pdf->ecrire($x, 147, 6, $lat . '/', TH_AR_BLEU, 'Times', 'BU', 10) : 0;
        return $wl + $pdf->ecrire($x + $wl + 0.5, 145.8, 6, $ar, TH_AR_ROUGE, 'Times', 'B', 19);
    };
    $signature(86, $T['ens_lat'], $T['ens_ar']);
    $x_chef = 192;
    $w_chef = $signature($x_chef, $T['chef_lat'], $T['chef_ar']);

    $pdf->thSceau(277, 190, 8);
    $pdf->SetDrawColor(0); $pdf->SetFillColor(255); $pdf->SetTextColor(0); $pdf->SetLineWidth(0.2);
    th_ar_copyright($pdf, 198.5);

    return ['qr' => [138, 171, 22], 'signature' => [$x_chef + max(0, ($w_chef - 40) / 2), 155, 40]];
}

/** MODÈLE 2 — « Émeraude et or » : cadre royal, étoiles islamiques aux coins, médaillons. */
function th_ar_modele_emeraude(PDF_TH_ARABE $pdf, array $d): array
{
    $T = th_ar_textes($d); $lg = $T['lg'];
    $E = [0, 95, 70]; $G = [196, 154, 60]; $Gc = [244, 228, 180];
    th_ar_fond($pdf, $d, 140);

    $pdf->SetDrawColor(...$E); $pdf->SetLineWidth(2.4); $pdf->Rect(6, 6, 285, 198);
    $pdf->SetDrawColor(...$G); $pdf->SetLineWidth(0.8); $pdf->Rect(9, 9, 279, 192);
    $pdf->SetLineWidth(0.3); $pdf->Rect(10.8, 10.8, 275.4, 188.4);
    foreach ([[12, 12], [285, 12], [12, 198], [285, 198]] as [$cx, $cy]) {
        $pdf->SetFillColor(...$G); $pdf->thEtoile($cx, $cy, 7, 8, 0.72);
        $pdf->SetFillColor(...$E); $pdf->thEtoile($cx, $cy, 4.3, 8, 0.72);
        $pdf->SetFillColor(...$Gc); $pdf->thCercle($cx, $cy, 1.4);
    }
    $pdf->SetLineWidth(0.2);

    th_ar_entete($pdf, $d, ['y' => 15, 'cg' => 72, 'wg' => 96, 'cd' => 226, 'wd' => 90, 'y_ecole' => 44,
                            'c_lat' => $E, 'c_ar' => $E, 'c_bism' => $E, 'bism' => [148.5, 13, 24], 'logo' => [136, 23, 25]]);

    // Titre
    $pdf->centre(60, 49, 177, 15, $T['titre_ar'], 'B', th_ar_taille($T['titre_ar'], 42), $G);
    if ($T['titre_lat'] !== '') $pdf->centre(60, 64.5, 177, 6, $T['titre_lat'], 'B', 15, $E);
    $pdf->SetDrawColor(...$G); $pdf->SetLineWidth(0.5);
    $pdf->Line(103, 73.5, 142, 73.5); $pdf->Line(155, 73.5, 194, 73.5);
    $pdf->SetFillColor(...$G); $pdf->thPoly([[148.5, 71], [151.5, 73.5], [148.5, 76], [145.5, 73.5]]);
    $pdf->SetLineWidth(0.2);

    // Ruban de la mention
    $pdf->SetFillColor(...$E);
    $pdf->thPoly([[96, 78.5], [201, 78.5], [196, 83.5], [201, 88.5], [96, 88.5], [101, 83.5]]);
    $mention = $T['mention_ar'] . ($lg !== 'ar' && $T['mention_lat'] !== '' ? '  —  ' . $T['mention_lat'] : '');
    $pdf->centre(103, 79.2, 91, 8.6, $mention, 'B', 13, $Gc);

    // Photo (gauche) et QR (droite), cadres or
    th_ar_photo($pdf, $d, 22, 58, 34, 40, $G, $E, 0.8);
    $pdf->SetDrawColor(...$G); $pdf->SetLineWidth(0.8); $pdf->Rect(244.5, 60.5, 29, 29); $pdf->SetLineWidth(0.2);

    // Texte centré : arabe puis latin
    $pal = ['N' => [40, 40, 40], 'A' => $E];
    if ($T['latin']) {
        $pdf->paragraphe(62, 95, 173, 7, $T['runs_ar'], 13.5, false, 0, 'C', $pal);
    } elseif ($lg === 'ar') {
        $pdf->paragraphe(62, 94, 173, 7.4, $T['runs_ar'], 17, true, 0, 'C', $pal);
    } else {
        $y = $pdf->paragraphe(62, 93, 173, 6.4, $T['runs_ar'], 15, true, 0, 'C', $pal);
        $pdf->paragraphe(62, $y + 1.5, 173, 4.9, $T['runs_lat'], 10, false, 0, 'C', $pal, '');
    }

    // Médaillons moyenne / rang
    $medaillon = function (float $cx, float $cy, string $ar, string $lat, callable $valeur) use ($pdf, $E, $G, $Gc) {
        $pdf->SetFillColor(...$G); $pdf->thEtoile($cx, $cy, 17.5, 16, 0.9);
        $pdf->SetFillColor(...$E); $pdf->thCercle($cx, $cy, 14);
        $pdf->SetDrawColor(...$Gc); $pdf->SetLineWidth(0.35); $pdf->thCercle($cx, $cy, 12.3, 'S'); $pdf->SetLineWidth(0.2);
        if (ar_contient($ar)) $pdf->centre($cx - 12, $cy - 10.5, 24, 6, $ar, 'B', 13, $Gc);
        else $pdf->centre($cx - 9.5, $cy - 9.5, 19, 5, $ar, 'B', 8, $Gc);
        $valeur($cx, $cy);
        if ($lat !== '') $pdf->centre($cx - 12, $cy + 5.5, 24, 4, $lat, 'B', 7, $Gc);
    };
    $medaillon(42, 165, $T['moy_ar'], $T['latin'] ? '/ 20' : $T['moy_lat'], function ($cx, $cy) use ($pdf, $T) {
        $pdf->centre($cx - 13, $cy - 3.8, 26, 8, $T['moy'], 'B', 17, [255, 255, 255]);
    });
    $medaillon(255, 165, $T['rang_ar'], $T['rang_lat'], function ($cx, $cy) use ($pdf, $T) {
        $pdf->rangTexte($cx - 13, $cy - 3.8, 26, 8, $T['rang'], 16, [255, 255, 255]);
    });

    th_ar_signataire($pdf, 100, 151, $T['ens_ar'], $T['ens_lat'], $E, $G);
    th_ar_signataire($pdf, 197, 151, $T['chef_ar'], $T['chef_lat'], $E, $G);
    $pdf->SetDrawColor(...$G); $pdf->SetLineWidth(0.3);
    $pdf->Line(76, 185, 124, 185); $pdf->Line(173, 185, 221, 185);
    $pdf->SetLineWidth(0.2); $pdf->SetDrawColor(0);
    th_ar_copyright($pdf, 195.5, 20, 257);
    return ['qr' => [245.5, 61.5, 27], 'signature' => [177, 165, 40]];
}

/** MODÈLE 3 — « Nuit et or » : bandeau bleu nuit, arc de mihrab doré, étoile de mention. */
function th_ar_modele_nuit(PDF_TH_ARABE $pdf, array $d): array
{
    $T = th_ar_textes($d); $lg = $T['lg'];
    $N = [18, 32, 74]; $G = [201, 162, 39]; $B = [255, 255, 255];
    th_ar_fond($pdf, $d, 120, 88.5, 75);

    $pdf->SetDrawColor(...$N); $pdf->SetLineWidth(1.8); $pdf->Rect(5, 5, 287, 200);
    $pdf->SetDrawColor(...$G); $pdf->SetLineWidth(0.6); $pdf->Rect(7.5, 7.5, 282, 195);
    // Bandeau d'en-tête
    $pdf->SetFillColor(...$N); $pdf->Rect(7.5, 7.5, 282, 41, 'F');
    $pdf->SetDrawColor(...$G); $pdf->SetLineWidth(0.8); $pdf->Line(7.5, 48.5, 289.5, 48.5);
    $pdf->SetFillColor(...$B); $pdf->thCercle(148.5, 37, 14.5);
    $pdf->SetDrawColor(...$G); $pdf->SetLineWidth(0.8); $pdf->thCercle(148.5, 37, 14.5, 'S'); $pdf->SetLineWidth(0.2);
    th_ar_entete($pdf, $d, ['y' => 11, 'cg' => 66, 'wg' => 100, 'cd' => 231, 'wd' => 92, 'y_ecole' => 40, 'lh_ar' => 3.6,
                            'c_lat' => $B, 'c_ar' => $G, 'c_bism' => $G, 'bism' => [148.5, 8.5, 21], 'logo' => [137, 25.5, 23]]);

    // Arc de mihrab
    $arc = function (float $m) use ($pdf) {
        $pdf->thChemin([['m', 72 + $m, 152], ['l', 72 + $m, 84], ['c', 72 + $m, 68, 118, 64 + $m, 148.5, 56 + $m],
                        ['c', 179, 64 + $m, 225 - $m, 68, 225 - $m, 84], ['l', 225 - $m, 152]], 'S');
    };
    $pdf->SetDrawColor(...$G); $pdf->SetLineWidth(0.9); $arc(0);
    $pdf->SetLineWidth(0.3); $arc(2.2);
    $pdf->SetLineWidth(0.9); $pdf->Line(66, 152, 231, 152); $pdf->SetLineWidth(0.2);

    if ($T['latin']) $pdf->centre(98, 66.5, 101, 11, $T['titre_ar'], 'B', 23, $N);
    else $pdf->centre(85, 64, 127, 14, $T['titre_ar'], 'B', 36, $N);
    if ($T['titre_lat'] !== '') $pdf->centre(85, 78, 127, 5.5, $T['titre_lat'], 'B', 12, $G);
    $mention = $T['mention_ar'] . ($lg !== 'ar' && $T['mention_lat'] !== '' ? '  —  ' . $T['mention_lat'] : '');
    $pdf->centre(95, 84.5, 107, 7, $mention, 'B', 12, $N);
    $pdf->SetFillColor(...$G); $pdf->thEtoile(96, 88, 2.4); $pdf->thEtoile(201, 88, 2.4);

    $pal = ['N' => [30, 30, 30], 'A' => $N];
    if ($T['latin']) {
        $pdf->paragraphe(80, 97, 137, 6.6, $T['runs_ar'], 12.5, false, 0, 'C', $pal);
    } elseif ($lg === 'ar') {
        $pdf->paragraphe(80, 96, 137, 7, $T['runs_ar'], 15.5, true, 0, 'C', $pal);
    } else {
        $y = $pdf->paragraphe(79, 94, 139, 5.9, $T['runs_ar'], 13.5, true, 0, 'C', $pal);
        $pdf->paragraphe(79, $y + 1, 139, 4.5, $T['runs_lat'], 9.2, false, 0, 'C', $pal, '');
    }

    // Colonne gauche : photo + moyenne ; droite : étoile de mention + rang
    th_ar_photo($pdf, $d, 22, 58, 34, 40, $G, $N, 0.8);
    $carte = function (float $x, string $ar, string $lat, callable $valeur) use ($pdf, $N, $G, $B) {
        $pdf->SetFillColor(...$N); $pdf->thArrondi($x, 108, 44, 28, 3, 'f');
        $pdf->SetDrawColor(...$G); $pdf->SetLineWidth(0.6); $pdf->thArrondi($x + 1.2, 109.2, 41.6, 25.6, 2.4, 'S'); $pdf->SetLineWidth(0.2);
        $pdf->centre($x, 109.5, 44, 7, $ar, 'B', th_ar_taille($ar, 15), $G);
        $valeur($x);
        if ($lat !== '') $pdf->centre($x, 129.3, 44, 4, $lat, 'B', 7.5, $B);
    };
    $carte(17, $T['moy_ar'], $T['moy_lat'], function ($x) use ($pdf, $T, $B) {
        $pdf->centre($x, $T['latin'] ? 119.5 : 117.5, 44, 10, $T['moy'] . '/20', 'B', 17, $B);
    });
    $carte(236, $T['rang_ar'], $T['rang_lat'], function ($x) use ($pdf, $T, $B) {
        $pdf->rangTexte($x, $T['latin'] ? 119.5 : 117.5, 44, 10, $T['rang'], 17, $B);
    });
    $pdf->SetFillColor(...$G); $pdf->thEtoile(258, 78, 19, 8, 0.76);
    $pdf->SetFillColor(...$N); $pdf->thCercle(258, 78, 12.5);
    $pdf->centre(246, $T['latin'] ? 74 : 71.5, 24, 8, $T['mention_ar'], 'B', 14, $G);
    if ($lg !== 'ar') $pdf->centre(246, 79.5, 24, 4, $T['mention_lat'], 'B', 5.5, $B);

    th_ar_signataire($pdf, 52, 158, $T['ens_ar'], $T['ens_lat'], $N, $G);
    th_ar_signataire($pdf, 245, 158, $T['chef_ar'], $T['chef_lat'], $N, $G);
    th_ar_copyright($pdf, 197.5);
    return ['qr' => [138.5, 160, 21], 'signature' => [225, 172, 40]];
}

/** MODÈLE 4 — « Moderne » : bande latérale en dégradé, puces de mention, deux colonnes. */
function th_ar_modele_moderne(PDF_TH_ARABE $pdf, array $d): array
{
    $T = th_ar_textes($d); $lg = $T['lg'];
    $T1 = [0, 133, 133]; $T2 = [0, 66, 92]; $O = [240, 140, 20]; $Gr = [90, 90, 90]; $B = [255, 255, 255];
    th_ar_fond($pdf, $d, 115, 131, 62);

    // Bande latérale
    $pdf->thDegradeV(5, 5, 78, 200, $T1, $T2);
    $pdf->SetFillColor(...$B); $pdf->thCercle(44, 25, 15);
    if (!empty($d['logo']) && is_file($d['logo'])) {
        if (function_exists('pdf_logo_cadre')) pdf_logo_cadre($pdf, $d['logo'], 33, 14, 22, 22);
        else $pdf->Image($d['logo'], 33, 14, 22, 22);
    }
    $pdf->SetFillColor(...$B); $pdf->Rect(24, 46, 40, 46, 'F');
    if (!empty($d['photo']) && is_file($d['photo'])) $pdf->Image($d['photo'], 25.2, 47.2, 37.6, 43.6);
    $pdf->centre(9, 94.5, 70, 6, $T['nom_ar'] ?: $T['nom'], 'B', $T['nom_ar'] ? 14 : 10.5, $B);
    if ($T['nom_ar']) $pdf->centre(9, 100.5, 70, 4.5, $T['nom'], 'B', 8.5, [210, 240, 240]);
    $pdf->SetDrawColor(...$B); $pdf->SetLineWidth(0.3); $pdf->Line(24, 107.5, 64, 107.5); $pdf->SetLineWidth(0.2);
    $pdf->centre(9, 110, 70, 7, $T['moy_ar'] . ($T['moy_lat'] !== '' ? ' / ' . $T['moy_lat'] : ''), 'B', $T['latin'] ? 11 : 13, [210, 240, 240]);
    $pdf->centre(9, 117, 70, 12, $T['moy'] . '/20', 'B', 26, $B);
    $pdf->centre(9, 132, 70, 7, $T['rang_ar'] . ($T['rang_lat'] !== '' ? ' / ' . $T['rang_lat'] : ''), 'B', $T['latin'] ? 11 : 13, [210, 240, 240]);
    $pdf->rangTexte(9, 139, 70, 12, $T['rang'], 24, $B);
    $pdf->SetFillColor(...$B); $pdf->Rect(29.5, 163, 29, 29, 'F');

    // Zone principale
    $pdf->SetDrawColor(...$T1); $pdf->SetLineWidth(0.5); $pdf->Rect(87, 5, 205, 200); $pdf->SetLineWidth(0.2);
    $pdf->SetFillColor(...$O); $pdf->thPoly([[262, 205], [292, 205], [292, 175]]);
    $pdf->SetFillColor(...$T1); $pdf->thPoly([[272, 205], [292, 205], [292, 185]]);
    th_ar_entete($pdf, $d, ['y' => 18, 'cg' => 126, 'wg' => 74, 'cd' => 253, 'wd' => 70, 'y_ecole' => 44, 'lh' => 3.1, 'lh_ar' => 3.8,
                            't_ecole' => 7.5, 't_ecole_ar' => 12,
                            'c_lat' => $Gr, 'c_ar' => $T2, 'c_bism' => $T2, 'bism' => [189.5, 7, 20], 'logo' => null]);
    $pdf->centre(90, 51, 199, 16, $T['titre_ar'], 'B', th_ar_taille($T['titre_ar'], 42), $T1);
    if ($T['titre_lat'] !== '') $pdf->centre(90, 67, 199, 5.5, $T['titre_lat'], 'B', 12, $Gr);
    $pdf->SetFillColor(...$O); $pdf->Rect(174.5, 74, 30, 1.3, 'F');

    // Puces de mention
    $puce = function (float $x, string $ar, string $lat, bool $actif) use ($pdf, $O, $Gr, $B) {
        if ($actif) { $pdf->SetFillColor(...$O); $pdf->thArrondi($x, 78.5, 70, 9, 4.5, 'f'); }
        else { $pdf->SetDrawColor(...$Gr); $pdf->SetLineWidth(0.3); $pdf->thArrondi($x, 78.5, 70, 9, 4.5, 'S'); $pdf->SetLineWidth(0.2); }
        $pdf->centre($x + 2, 79, 66, 8, $ar . ($lat !== '' ? '  |  ' . $lat : ''), 'B', 12, $actif ? $B : $Gr);
    };
    $puce(112, $T['fel_ar'], $T['fel_lat'], (bool) $d['felicitations']);
    $puce(197, $T['enc_ar'], $T['enc_lat'], (bool) $d['encouragement']);
    $pdf->centre(90, $T['latin'] ? 91 : 89.5, 199, 6, $T['motif_ar'], 'B', $T['latin'] ? 10.5 : 13, $T2);
    if ($T['motif_lat'] !== '') $pdf->centre(90, 95, 199, 4, $T['motif_lat'], 'B', 7.5, $Gr);

    $pal = ['N' => [45, 45, 45], 'A' => $T1];
    if ($T['latin']) {
        $pdf->paragraphe(105, 104, 169, 7, $T['runs_ar'], 13, false, 0, 'C', $pal);
    } elseif ($lg === 'ar') {
        $pdf->paragraphe(110, 104, 160, 7, $T['runs_ar'], 16, true, 0, 'C', $pal);
    } else {
        $pdf->paragraphe(193, 103, 94, 6, $T['runs_ar'], 13.5, true, 0, 'J', $pal);
        $pdf->paragraphe(93, 104, 94, 5, $T['runs_lat'], 9.8, false, 5, 'J', $pal);
        $pdf->SetDrawColor(220, 220, 220); $pdf->Line(190, 104, 190, 140); $pdf->SetDrawColor(0);
    }

    th_ar_signataire($pdf, 135, 155, $T['ens_ar'], $T['ens_lat'], $T2, $Gr, 15, 8.5);
    th_ar_signataire($pdf, 238, 155, $T['chef_ar'], $T['chef_lat'], $T2, $Gr, 15, 8.5);
    $pdf->SetDrawColor(...$Gr); $pdf->SetLineWidth(0.25);
    $pdf->Line(110, 186, 160, 186); $pdf->Line(213, 186, 263, 186);
    $pdf->SetLineWidth(0.2); $pdf->SetDrawColor(0);
    th_ar_copyright($pdf, 199, 90, 170);
    return ['qr' => [30.5, 164, 27], 'signature' => [218, 166, 40]];
}

/** MODÈLE 5 — « Parchemin » : diplôme ivoire et bordeaux, frise de losanges, rosette. */
function th_ar_modele_parchemin(PDF_TH_ARABE $pdf, array $d): array
{
    $T = th_ar_textes($d); $lg = $T['lg'];
    $Bd = [128, 20, 32]; $G = [184, 134, 11]; $Br = [80, 55, 30];
    $pdf->SetFillColor(246, 236, 212); $pdf->Rect(0, 0, 297, 210, 'F');
    $pdf->SetFillColor(255, 255, 255); $pdf->Rect(14.5, 14.5, 268, 181, 'F');   // intérieur blanc : le filigrane s'y fond
    th_ar_fond($pdf, $d, 135);

    $pdf->SetDrawColor(...$Bd); $pdf->SetLineWidth(1.2); $pdf->Rect(6, 6, 285, 198);
    $pdf->SetDrawColor(...$G); $pdf->SetLineWidth(0.4); $pdf->Rect(8, 8, 281, 194);
    $pdf->SetDrawColor(...$Bd); $pdf->SetLineWidth(0.6); $pdf->Rect(14.5, 14.5, 268, 181);
    $pdf->SetLineWidth(0.2);
    // Frise de losanges dorés entre les cadres
    $pdf->SetFillColor(...$G);
    $losange = fn($cx, $cy) => $pdf->thPoly([[$cx, $cy - 1.6], [$cx + 1.6, $cy], [$cx, $cy + 1.6], [$cx - 1.6, $cy]]);
    for ($x = 18; $x <= 279; $x += 6.5) { $losange($x, 11.25); $losange($x, 198.75); }
    for ($y = 18; $y <= 192; $y += 6.5) { $losange(11.25, $y); $losange(285.75, $y); }
    foreach ([[11.25, 11.25], [285.75, 11.25], [11.25, 198.75], [285.75, 198.75]] as [$cx, $cy]) {
        $pdf->SetFillColor(...$Bd); $pdf->thCercle($cx, $cy, 2.6);
        $pdf->SetFillColor(...$G); $pdf->thCercle($cx, $cy, 1.1);
    }

    th_ar_entete($pdf, $d, ['y' => 19, 'cg' => 72, 'wg' => 96, 'cd' => 226, 'wd' => 88, 'y_ecole' => 45, 'lh' => 3.1, 'lh_ar' => 3.6,
                            'c_lat' => $Br, 'c_ar' => $Br, 'c_bism' => $Bd, 'bism' => [148.5, 16, 22], 'logo' => [137.5, 26, 22]]);

    $pdf->centre(60, 50, 177, 15, $T['titre_ar'], 'B', th_ar_taille($T['titre_ar'], 40), $Bd);
    if ($T['titre_lat'] !== '') $pdf->centre(60, 64.5, 177, 6, $T['titre_lat'], 'BI', 14, $G);
    $pdf->SetDrawColor(...$G); $pdf->SetLineWidth(0.4); $pdf->Line(108, 72.5, 189, 72.5); $pdf->SetLineWidth(0.2);
    $pdf->SetFillColor(...$G); $pdf->thCercle(108, 72.5, 0.9); $pdf->thCercle(189, 72.5, 0.9);
    $pdf->thPoly([[148.5, 70.5], [150.5, 72.5], [148.5, 74.5], [146.5, 72.5]]);

    // Diplôme : formule, nom en grand, période
    $formule = $lg === 'en' ? 'The Administration certifies that the student' : "La Direction certifie que l'élève";
    if ($T['latin']) {
        $pdf->centre(40, 77.5, 217, 7, $formule, 'I', 14, $Br);
        $y = 87;
    } else {
        $pdf->centre(40, 76, 217, 7, 'تشهد إدارة المدرسة بأن الطالب (ة)', 'B', 14, $Br);
        $y = 83;
        if ($lg !== 'ar') {
            $pdf->centre(40, $y, 217, 4.5, $formule, 'I', 10, $Br);
            $y += 4.8;
        }
    }
    if ($T['nom_ar']) { $pdf->centre(40, $y, 217, 10, $T['nom_ar'], 'B', 24, $Bd); $y += 10; }
    $pdf->centre($T['latin'] ? 52 : 40, $y, $T['latin'] ? 193 : 217, 8, $T['nom'], 'B', $T['nom_ar'] ? 15 : ($T['latin'] ? 22 : 20), $Bd); $y += $T['latin'] ? 12 : 9;
    $per_ar = !empty($d['annuel']) ? 'السنوية' : th_ar_pour((string) $d['periode_ar']);
    $pal = ['N' => $Br, 'A' => $Bd];
    if (!$T['latin']) $y = $pdf->paragraphe(40, $y, 217, 6.4, [['من فصل ', 'N'], [$T['classe'], 'A', true],
        [' قد سجل (ت) بقرار من مجلس الفصل في لائحة الشرف ' . $per_ar . ' من العام الدراسي ', 'N'], [$T['annee'], 'A', true],
        ["\n" . $T['motif_ar'], 'N']], 14, true, 0, 'C', $pal);
    if ($T['latin']) {
        $suite = array_slice($T['runs_ar'], 2);   // sans « L'élève NOM », déjà écrit en grand
        $suite[0][0] = ltrim($suite[0][0]);
        $suite[] = ["\n" . $T['motif_ar'], 'A'];
        $pdf->paragraphe(45, $y, 207, 6.6, $suite, 13, false, 0, 'C', $pal, 'I');
    } elseif ($lg !== 'ar') {
        $suite = $T['runs_lat'];
        array_splice($suite, 0, 2);           // sans « L'élève NOM », déjà écrit en grand
        $suite[0][0] = ltrim($suite[0][0]);
        $pdf->paragraphe(40, $y + 0.5, 217, 4.7, $suite, 9.8, false, 0, 'C', $pal, 'I');
    }

    // Mention, moyenne, rosette du rang
    $mention = $T['mention_ar'] . ($lg !== 'ar' && $T['mention_lat'] !== '' ? '  •  ' . $T['mention_lat'] : '');
    $pdf->centre(80, 140, 137, 7, $mention, 'B', 14, $G);
    $pdf->SetFillColor(...$Bd); $pdf->thArrondi(112, 148.5, 73, 11, 5.5, 'f');
    $ivoire = [252, 247, 233];
    if ($T['moy_lat'] !== '') $pdf->ecrire(116, 149, 10, $T['moy_lat'], $ivoire, 'Times', 'B', 8.5);
    $pdf->centre($T['latin'] ? 146 : 130, 149, 37, 10, $T['moy'] . '/20', 'B', 15, [255, 255, 255]);
    if ($T['latin']) {
        $pdf->ecrire(118, 149, 10, $T['moy_ar'], $ivoire, 'Times', 'B', 11);
    } else {
        $w_ar = $pdf->largeur($T['moy_ar'], 'B', 14);
        $pdf->ecrire(181 - $w_ar, 148.6, 10, $T['moy_ar'], $ivoire, 'Times', 'B', 14);
    }

    $pdf->SetFillColor(...$Bd);
    $pdf->thPoly([[47, 168], [53, 168], [48, 193], [44.5, 189.5], [41, 193]]);
    $pdf->thPoly([[57, 168], [63, 168], [69, 193], [65.5, 189.5], [62, 193]]);
    $pdf->SetFillColor(...$G); $pdf->thEtoile(55, 166, 17, 24, 0.86);
    $pdf->SetFillColor(...$Bd); $pdf->thCercle(55, 166, 12.5);
    $pdf->SetDrawColor(...$G); $pdf->SetLineWidth(0.35); $pdf->thCercle(55, 166, 11, 'S'); $pdf->SetLineWidth(0.2);
    $pdf->centre(43, $T['latin'] ? 157.5 : 156.5, 24, 6, $T['rang_ar'], 'B', th_ar_taille($T['rang_ar'], 12), [240, 210, 140]);
    $pdf->rangTexte(43, 162, 24, 8, $T['rang'], 15, [255, 255, 255]);
    if ($T['rang_lat'] !== '') $pdf->centre(43, 170, 24, 4, $T['rang_lat'], 'B', 6.5, [240, 210, 140]);

    // Photo (droite) et QR (gauche), en haut
    th_ar_photo($pdf, $d, 248, 52, 28, 34, $Bd, $G, 0.7);
    $pdf->SetDrawColor(...$Bd); $pdf->SetLineWidth(0.6); $pdf->Rect(21, 53, 27, 27); $pdf->SetLineWidth(0.2);

    th_ar_signataire($pdf, 128, 165, $T['ens_ar'], $T['ens_lat'], $Bd, $Br, 15, 8.5);
    th_ar_signataire($pdf, 228, 165, $T['chef_ar'], $T['chef_lat'], $Bd, $Br, 15, 8.5);
    th_ar_copyright($pdf, 191, 20, 257, 150);
    return ['qr' => [22, 54, 25], 'signature' => $T['latin'] ? [213, 172, 30] : [208, 177, 40]];
}
