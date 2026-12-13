<?php
// =====================================================================
//  bd/lib/pdf_arabe.php — texte ARABE dans les PDF FPDF (12/12/2026)
//  Bulletins en arabe des écoles islamiques (langue « arabe / français »).
//
//  FPDF n'écrit que des polices 8 bits sans mise en forme : l'arabe est donc
//  préparé ici avant d'être dessiné —
//    1. formes contextuelles : chaque lettre prend sa forme isolée, initiale,
//       médiane ou finale (Unicode « Arabic Presentation Forms-B »,
//       U+FE80–U+FEFC), ligatures lam-alef ; voyelles brèves retirées ;
//    2. ordre visuel : le texte arabe se lit de droite à gauche, les nombres
//       et mots latins restent de gauche à droite ;
//    3. encodage 8 bits propre aux polices arabes (font/arabe/<code>.php,
//       générées par bd/secondaire/outils/generer_police_arabe.php) :
//       ASCII inchangé, formes arabes en 128–252, « ، ؛ ؟ » en 253–255.
//  Police au choix de l'école (AR_POLICES, Apparence des documents).
//  Le trait PdfTexteArabe (à ajouter à la classe FPDF d'un document) fait
//  tout cela automatiquement : un texte UTF-8 qui contient de l'arabe est
//  dessiné avec la police arabe, à la taille courante ; les autres textes ne
//  changent pas. Texte arabe copiable (table ToUnicode de la police).
// =====================================================================

// Formes d'une lettre : [isolée, finale, initiale, médiane] (null = forme
// absente : la lettre ne se lie pas à la suivante).
const AR_FORMES = [
    0x0621 => [0xFE80, null, null, null],      // ء
    0x0622 => [0xFE81, 0xFE82, null, null],    // آ
    0x0623 => [0xFE83, 0xFE84, null, null],    // أ
    0x0624 => [0xFE85, 0xFE86, null, null],    // ؤ
    0x0625 => [0xFE87, 0xFE88, null, null],    // إ
    0x0626 => [0xFE89, 0xFE8A, 0xFE8B, 0xFE8C], // ئ
    0x0627 => [0xFE8D, 0xFE8E, null, null],    // ا
    0x0628 => [0xFE8F, 0xFE90, 0xFE91, 0xFE92], // ب
    0x0629 => [0xFE93, 0xFE94, null, null],    // ة
    0x062A => [0xFE95, 0xFE96, 0xFE97, 0xFE98], // ت
    0x062B => [0xFE99, 0xFE9A, 0xFE9B, 0xFE9C], // ث
    0x062C => [0xFE9D, 0xFE9E, 0xFE9F, 0xFEA0], // ج
    0x062D => [0xFEA1, 0xFEA2, 0xFEA3, 0xFEA4], // ح
    0x062E => [0xFEA5, 0xFEA6, 0xFEA7, 0xFEA8], // خ
    0x062F => [0xFEA9, 0xFEAA, null, null],    // د
    0x0630 => [0xFEAB, 0xFEAC, null, null],    // ذ
    0x0631 => [0xFEAD, 0xFEAE, null, null],    // ر
    0x0632 => [0xFEAF, 0xFEB0, null, null],    // ز
    0x0633 => [0xFEB1, 0xFEB2, 0xFEB3, 0xFEB4], // س
    0x0634 => [0xFEB5, 0xFEB6, 0xFEB7, 0xFEB8], // ش
    0x0635 => [0xFEB9, 0xFEBA, 0xFEBB, 0xFEBC], // ص
    0x0636 => [0xFEBD, 0xFEBE, 0xFEBF, 0xFEC0], // ض
    0x0637 => [0xFEC1, 0xFEC2, 0xFEC3, 0xFEC4], // ط
    0x0638 => [0xFEC5, 0xFEC6, 0xFEC7, 0xFEC8], // ظ
    0x0639 => [0xFEC9, 0xFECA, 0xFECB, 0xFECC], // ع
    0x063A => [0xFECD, 0xFECE, 0xFECF, 0xFED0], // غ
    0x0641 => [0xFED1, 0xFED2, 0xFED3, 0xFED4], // ف
    0x0642 => [0xFED5, 0xFED6, 0xFED7, 0xFED8], // ق
    0x0643 => [0xFED9, 0xFEDA, 0xFEDB, 0xFEDC], // ك
    0x0644 => [0xFEDD, 0xFEDE, 0xFEDF, 0xFEE0], // ل
    0x0645 => [0xFEE1, 0xFEE2, 0xFEE3, 0xFEE4], // م
    0x0646 => [0xFEE5, 0xFEE6, 0xFEE7, 0xFEE8], // ن
    0x0647 => [0xFEE9, 0xFEEA, 0xFEEB, 0xFEEC], // ه
    0x0648 => [0xFEED, 0xFEEE, null, null],    // و
    0x0649 => [0xFEEF, 0xFEF0, null, null],    // ى
    0x064A => [0xFEF1, 0xFEF2, 0xFEF3, 0xFEF4], // ي
];
// Lam + alef : [isolée, finale].
const AR_LAM_ALEF = [0x0622 => [0xFEF5, 0xFEF6], 0x0623 => [0xFEF7, 0xFEF8], 0x0625 => [0xFEF9, 0xFEFA], 0x0627 => [0xFEFB, 0xFEFC]];
// Ponctuation arabe : octet de la police.
const AR_PONCTUATION = [0x060C => 253, 0x061B => 254, 0x061F => 255];

// Polices arabes proposées (Paramètres → Apparence des documents → Bulletins) :
// code → [nom, style]. Fichiers secondaire/commun/pdf/font/arabe/<code>[_b].php
// + .z, générés par bd/secondaire/outils/generer_police_arabe.php.
const AR_POLICES = [   // code → [nom, style]
    'amiri'        => ['Amiri', 'Naskh classique, élégant (style des livres imprimés)'],
    'notonaskh'    => ['Noto Naskh', 'Naskh moderne, très lisible'],
    'scheherazade' => ['Scheherazade', 'Naskh traditionnel, lettres amples'],
    'lateef'       => ['Lateef', "Naskh d'Afrique de l'Ouest, aéré"],
    'harmattan'    => ['Harmattan', "Écriture d'Afrique de l'Ouest (style ajami), simple"],
    'notosans'     => ['Noto Sans', 'Sans empattement, neutre et net'],
    'notokufi'     => ['Noto Kufi', 'Koufi géométrique, pour les titres'],
    'ibmplex'      => ['IBM Plex Sans', 'Moderne, sobre (style administratif)'],
    'tajawal'      => ['Tajawal', 'Moderne et arrondi, compact'],
    'almarai'      => ['Almarai', 'Moderne, très lisible à petite taille'],
    'alarabiya'    => ['AlArabiya', "Police d'origine du système (lettres grasses, compactes)"],
];
const AR_POLICE_DEFAUT = 'amiri';

function ar_dossier_polices(): string {
    return __DIR__ . '/../../secondaire/commun/pdf/font/arabe/';
}

/**
 * [échelle, centre] d'une police arabe (mesurés par le générateur sur ses
 * lettres) : taille relative pour un corps de lettre homogène entre polices,
 * milieu vertical des lettres (em) pour les centrer dans les cases.
 */
function ar_metriques(string $code): array {
    static $cache = [];
    return $cache[$code] ??= (function (string $f) {
        $echelle = 1.0; $centre = 0.3;
        if (is_file($f)) include $f;
        return [(float) $echelle, (float) $centre];
    })(ar_dossier_polices() . $code . '.php');
}

/** Polices réellement disponibles (fichiers générés présents). */
function ar_polices_disponibles(): array {
    return array_filter(AR_POLICES, fn($c) => is_file(ar_dossier_polices() . $c . '.php'), ARRAY_FILTER_USE_KEY);
}

/**
 * Police arabe des PDF de l'école : réglage « police_ar » des bulletins
 * (Apparence des documents) ; ?app_apercu=1&app_police_ar=… pour l'aperçu.
 */
function police_arabe_courante(): string {
    $dispo = ar_polices_disponibles();
    $c = '';
    if (!empty($_GET['app_apercu']) && isset($_GET['app_police_ar'])) $c = (string) $_GET['app_police_ar'];
    elseif (function_exists('get_etablissement') || is_file(__DIR__ . '/../../noyau/partage/apparence_docs.php')) {
        try {
            require_once __DIR__ . '/../../noyau/partage/apparence_docs.php';
            $c = (string) (app_reglages('bulletins')['police_ar'] ?? '');
        } catch (\Throwable $e) { $c = ''; }
    }
    if (isset($dispo[$c])) return $c;
    return isset($dispo[AR_POLICE_DEFAUT]) ? AR_POLICE_DEFAUT : (string) array_key_first($dispo);
}

function ar_contient(string $s): bool {
    return (bool) @preg_match('/[\x{0600}-\x{06FF}]/u', $s);
}

/** Texte UTF-8 → formes contextuelles, ordre logique conservé (UTF-8). */
function ar_formes(string $s): string {
    $cp = mb_str_split(preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $s));   // voyelles brèves, tatweel
    $cp = array_map('mb_ord', $cp);
    $cp = array_map(fn($c) => ($c >= 0x0660 && $c <= 0x0669) ? $c - 0x0660 + 0x30 : $c, $cp);   // chiffres arabes → 0-9
    $n = count($cp);
    $lie_suivante = fn(int $c) => isset(AR_FORMES[$c]) && AR_FORMES[$c][2] !== null;   // a une forme initiale
    $forme = [];
    for ($i = 0; $i < $n; $i++) {
        $c = $cp[$i];
        if (!isset(AR_FORMES[$c])) { $forme[] = $c; continue; }
        $prec = $i > 0 && $lie_suivante($cp[$i - 1]);
        if ($c === 0x0644 && isset($cp[$i + 1], AR_LAM_ALEF[$cp[$i + 1]])) {   // lam-alef
            $forme[] = AR_LAM_ALEF[$cp[$i + 1]][$prec ? 1 : 0];
            $i++;
            continue;
        }
        $suiv = $lie_suivante($c) && isset($cp[$i + 1], AR_FORMES[$cp[$i + 1]]);
        $f = AR_FORMES[$c];
        $forme[] = $prec && $suiv ? $f[3] : ($prec ? ($f[1] ?? $f[0]) : ($suiv ? $f[2] : $f[0]));
    }
    return implode('', array_map('mb_chr', $forme));
}

/**
 * Texte UTF-8 → morceaux dans l'ordre VISUEL (de gauche à droite), chacun
 * [texte UTF-8, latin?]. Paragraphe de droite à gauche : les suites
 * « gauche-à-droite » (chiffres, mots latins et ce qui les relie : « 17.77 »,
 * « Mémorisation », « A & F ») gardent leur sens, le reste est inversé
 * caractère par caractère, parenthèses en miroir.
 */
function ar_morceaux(string $s): array {
    $l = '0-9A-Za-z\x{00C0}-\x{024F}';
    // Suite latine : commence par une lettre ou un chiffre, finit par une
    // lettre, un chiffre, « % », « . » ou une parenthèse complète (« Lecture (a) »).
    $fin = "(?:[$l%.]|\\([$l .,&+\\-']*\\))";
    $morceaux = preg_split("/([$l](?:[$l .,:\\/%&+\\-']*$fin)*)/u", ar_formes($s), -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
    $sortie = [];
    foreach (array_reverse($morceaux) as $m) {
        if (preg_match("/^[$l]/u", $m)) { $sortie[] = [$m, true]; continue; }
        $sortie[] = [strtr(implode('', array_reverse(mb_str_split($m))), ['(' => ')', ')' => '(', '[' => ']', ']' => '[', '<' => '>', '>' => '<']), false];
    }
    return $sortie;
}

/** Texte UTF-8 → formes contextuelles dans l'ordre visuel (UTF-8). */
function ar_mettre_en_forme(string $s): string {
    return implode('', array_column(ar_morceaux($s), 0));
}

/** Texte visuel (UTF-8) → octets des polices arabes (encodage propre). */
function ar_encoder(string $visuel): string {
    static $table = null;
    if ($table === null) {
        $table = [];
        for ($u = 0xFE80; $u <= 0xFEFC; $u++) $table[$u] = chr(128 + $u - 0xFE80);
        foreach (AR_PONCTUATION as $u => $o) $table[$u] = chr($o);
    }
    $o = '';
    foreach (mb_str_split($visuel) as $ch) {
        $u = mb_ord($ch);
        if ($u < 128) $o .= $ch;
        elseif (isset($table[$u])) $o .= $table[$u];
        else {   // lettre latine accentuée : sans l'accent
            $t = @iconv('UTF-8', 'ASCII//TRANSLIT', $ch);
            $o .= ($t !== false && $t !== '' && ord($t[0]) < 128) ? $t : '?';
        }
    }
    return $o;
}

function ar_preparer(string $s): string {
    return ar_encoder(ar_mettre_en_forme($s));
}

/**
 * À ajouter à la classe FPDF d'un document (« use PdfTexteArabe; »).
 * Un texte UTF-8 contenant de l'arabe est dessiné morceau par morceau :
 * l'arabe avec la police arabe de l'école, les nombres et mots latins avec la police
 * courante (accents compris), à la même taille ; tout autre texte est laissé
 * tel quel (déjà encodé cp1252 par l'appelant).
 */
trait PdfTexteArabe
{
    public ?string $ar_police = null;   // police arabe imposée (sinon : réglage de l'école)
    private array $ar_charges = [];
    private string $ar_absents = '';
    private string $ar_code = '';   // ASCII absent de la police arabe

    /** Exécute $f avec la police arabe choisie par l'école (même taille, gras conservé). */
    private function ar_avec_police(callable $f)
    {
        $code = $this->ar_police ?? police_arabe_courante();
        $this->ar_code = $code;
        $famille = 'Arabe' . $code;
        if (!isset($this->ar_charges[$code])) {
            $dir = ar_dossier_polices();
            $this->AddFont($famille, '', $code . '.php', $dir);
            $this->AddFont($famille, 'B', (is_file($dir . $code . '_b.php') ? $code . '_b' : $code) . '.php', $dir);
            $this->ar_charges[$code] = true;
        }
        [$fam, $st, $t] = [$this->FontFamily, $this->FontStyle, $this->FontSizePt];
        $this->SetFont($famille, str_contains($st, 'B') ? 'B' : '', $t * ar_metriques($code)[0]);
        $this->ar_absents = (string) ($this->CurrentFont['absents'] ?? '');
        $r = $f();
        $this->SetFont($fam, $st, $t);
        return $r;
    }

    /** Morceaux visuels prêts à dessiner : [octets, latin?, largeur]. */
    private function ar_preparer_morceaux(string $s): array
    {
        $out = [];
        $latin = function (string $m) use (&$out) {
            $o = mb_convert_encoding($m, 'Windows-1252', 'UTF-8');
            $out[] = [$o, true, parent::GetStringWidth($o)];
        };
        foreach (ar_morceaux($s) as [$m, $est_latin]) {
            if ($est_latin) { $latin($m); continue; }
            $this->ar_avec_police(fn() => null);   // charge la police (et ses caractères absents)
            // Ponctuation ASCII absente de la police arabe (« : », « / »…) : police latine.
            $parts = $this->ar_absents === '' ? [$m]
                : preg_split('/([' . preg_quote($this->ar_absents, '/') . ']+)/u', $m, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
            foreach ($parts as $p) {
                if ($this->ar_absents !== '' && strspn($p, $this->ar_absents) === strlen($p)) { $latin($p); continue; }
                $o = $this->ar_avec_police(fn() => $this->ar_sans_ligature_absente(ar_encoder($p)));
                $out[] = [$o, false, $this->ar_avec_police(fn() => parent::GetStringWidth($o))];
            }
        }
        return $out;
    }

    /**
     * Ligature lam-alef absente de la police (لأ, لإ, لآ chez certaines
     * polices) : les deux lettres liées, alef à gauche, lam à droite.
     * À appeler avec la police arabe active.
     */
    private function ar_sans_ligature_absente(string $o): string
    {
        $cw = $this->CurrentFont['cw'] ?? [];
        $b = fn(int $u) => chr(128 + $u - 0xFE80);
        $sep = [0xFEF5 => [0xFE82, 0xFEDF], 0xFEF6 => [0xFE82, 0xFEE0], 0xFEF7 => [0xFE84, 0xFEDF], 0xFEF8 => [0xFE84, 0xFEE0],
                0xFEF9 => [0xFE88, 0xFEDF], 0xFEFA => [0xFE88, 0xFEE0], 0xFEFB => [0xFE8E, 0xFEDF], 0xFEFC => [0xFE8E, 0xFEE0]];
        $r = [];
        foreach ($sep as $lig => [$alef, $lam]) if (empty($cw[$b($lig)])) $r[$b($lig)] = $b($alef) . $b($lam);
        return $r ? strtr($o, $r) : $o;
    }

    function GetStringWidth($s)
    {
        if (!is_string($s) || !ar_contient($s)) return parent::GetStringWidth($s);
        return array_sum(array_column($this->ar_preparer_morceaux($s), 2));
    }

    function Cell($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = '', $fill = false, $link = '')
    {
        if (!is_string($txt) || !ar_contient($txt)) { parent::Cell($w, $h, $txt, $border, $ln, $align, $fill, $link); return; }
        if ($w == 0) $w = $this->w - $this->rMargin - $this->x;
        [$x, $y] = [$this->x, $this->y];
        $morceaux = $this->ar_preparer_morceaux($txt);
        $larg = array_sum(array_column($morceaux, 2));
        parent::Cell($w, $h, '', $border, 0, '', $fill, $link);   // cadre, fond, saut de page
        [$x, $y] = $this->y < $y ? [$this->lMargin, $this->y] : [$x, $y];
        $dx = match ($align) { 'C' => ($w - $larg) / 2, 'L' => $this->cMargin, default => $w - $this->cMargin - $larg };
        $cx = $x + $dx;
        $cm = $this->cMargin;
        $this->cMargin = 0;
        foreach ($morceaux as [$o, $latin, $lm]) {
            $this->SetXY($cx, $y);
            if ($latin) { parent::Cell($lm, $h, $o, 0, 0, 'L'); }
            else $this->ar_avec_police(function () use ($cx, $y, $lm, $h, $o) {
                // Lettres arabes centrées dans la case (FPDF centre sur 0,3 em)
                $this->SetXY($cx, $y + (ar_metriques($this->ar_code)[1] - 0.3) * $this->FontSize);
                parent::Cell($lm, $h, $o, 0, 0, 'L');
            });
            $cx += $lm;
        }
        $this->cMargin = $cm;
        // Position finale comme Cell() : à droite, sous la cellule, ou ligne suivante.
        if ($ln == 1) { $this->SetXY($this->lMargin, $y + $h); }
        elseif ($ln == 2) { $this->SetXY($x, $y + $h); }
        else { $this->SetXY($x + $w, $y); }
    }

    function Text($x, $y, $txt)
    {
        if (!is_string($txt) || !ar_contient($txt)) { parent::Text($x, $y, $txt); return; }
        foreach ($this->ar_preparer_morceaux($txt) as [$o, $latin, $lm]) {
            $latin ? parent::Text($x, $y, $o) : $this->ar_avec_police(fn() => parent::Text($x, $y, $o));
            $x += $lm;
        }
    }

    // Plusieurs lignes : coupure dans l'ordre logique (mots), puis chaque
    // ligne dessinée par Cell() — une ligne sans arabe est reconvertie dans
    // l'encodage habituel du document (cp1252). Alignement à droite par défaut.
    function MultiCell($w, $h, $txt, $border = 0, $align = 'J', $fill = false)
    {
        if (!is_string($txt) || !ar_contient($txt)) { parent::MultiCell($w, $h, $txt, $border, $align, $fill); return; }
        if ($w == 0) $w = $this->w - $this->rMargin - $this->x;
        $dispo = $w - 2 * $this->cMargin;
        $lignes = [];
        foreach (explode("\n", str_replace("\r", '', $txt)) as $para) {
            $cour = '';
            foreach (preg_split('/ +/u', $para) as $mot) {
                $essai = $cour === '' ? $mot : "$cour $mot";
                if ($cour !== '' && $this->GetStringWidth($essai) > $dispo) { $lignes[] = $cour; $cour = $mot; }
                else $cour = $essai;
            }
            $lignes[] = $cour;
        }
        $al = in_array($align, ['L', 'C', 'R'], true) ? $align : 'R';
        $x = $this->x;
        $n = count($lignes);
        foreach ($lignes as $i => $l) {
            $b = 0;
            if ($border) {
                $b = $border == 1 ? 'LR' : str_replace(['T', 'B'], '', (string) $border);
                if ($i === 0 && ($border == 1 || str_contains((string) $border, 'T'))) $b .= 'T';
                if ($i === $n - 1 && ($border == 1 || str_contains((string) $border, 'B'))) $b .= 'B';
            }
            $this->SetX($x);
            $this->Cell($w, $h, ar_contient($l) ? $l : mb_convert_encoding($l, 'Windows-1252', 'UTF-8'), $b, 2, $al, $fill);
        }
        $this->x = $this->lMargin;
    }
}
