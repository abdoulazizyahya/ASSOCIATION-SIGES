<?php
// =====================================================================
//  bd/secondaire/outils/generer_police_arabe.php (outil de développement)
//  Polices ARABES des PDF FPDF (bulletin arabe des écoles islamiques,
//  12/12/2026) : secondaire/commun/pdf/font/arabe/<code>[_b].php + .z
//
//  Le texte arabe est mis en forme par bd/lib/pdf_arabe.php : chaque lettre
//  prend sa forme isolée / initiale / médiane / finale (Unicode « Arabic
//  Presentation Forms-B », U+FE80–FEFC). Beaucoup de polices modernes ne
//  donnent ces formes QUE par leurs règles OpenType (table GSUB : isol,
//  init, medi, fina, ligatures lam-alef) : cet outil les y lit, puis écrit
//  une police réduite (sous-ensemble : ASCII + formes arabes + « ، ؛ ؟ »)
//  où les formes U+FE80–FEFC sont adressées directement (table cmap
//  refaite). Résultat : ~30 à 80 Ko par police, utilisable par FPDF
//  (encodage propre, voir pdf_arabe.php) ET par le navigateur (aperçu des
//  polices dans Paramètres → Apparence des documents).
//
//  Polices libres (SIL Open Font License 1.1, sauf AlArabiya : GPL avec
//  exception police). Une police modifiée ne garde pas son nom réservé :
//  la police produite s'appelle « SIGES Arabe <nom> » (table name refaite,
//  mentions de copyright et de licence conservées) ; LICENCES.txt liste
//  les auteurs et licences.
//
//  Usage : php bd/secondaire/outils/generer_police_arabe.php [code …]
//  (télécharge les polices sources dans un dossier temporaire)
// =====================================================================
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("Outil en ligne de commande uniquement.\n"); }
$racine = realpath(__DIR__ . '/../../..') . '/';
require_once $racine . 'bd/lib/pdf_arabe.php';   // AR_FORMES, AR_LAM_ALEF, AR_PONCTUATION, AR_POLICES

$gf = 'https://raw.githubusercontent.com/google/fonts/main/ofl/';
$noto = 'https://raw.githubusercontent.com/notofonts/notofonts.github.io/main/fonts/';
// code → [source normale, source grasse|null, licence]
const OFL = 'SIL Open Font License 1.1 (https://openfontlicense.org)';
$sources = [
    'alarabiya'    => ['tcpdf:aealarabiya.z', null, 'GPL 2 avec exception police (Arabeyes)'],
    'amiri'        => [$gf . 'amiri/Amiri-Regular.ttf', $gf . 'amiri/Amiri-Bold.ttf', OFL],
    'notonaskh'    => [$noto . 'NotoNaskhArabic/hinted/ttf/NotoNaskhArabic-Regular.ttf', $noto . 'NotoNaskhArabic/hinted/ttf/NotoNaskhArabic-Bold.ttf', OFL],
    'scheherazade' => [$gf . 'scheherazadenew/ScheherazadeNew-Regular.ttf', $gf . 'scheherazadenew/ScheherazadeNew-Bold.ttf', OFL],
    'lateef'       => [$gf . 'lateef/Lateef-Regular.ttf', $gf . 'lateef/Lateef-Bold.ttf', OFL],
    'harmattan'    => [$gf . 'harmattan/Harmattan-Regular.ttf', $gf . 'harmattan/Harmattan-Bold.ttf', OFL],
    'notosans'     => [$noto . 'NotoSansArabic/hinted/ttf/NotoSansArabic-Regular.ttf', $noto . 'NotoSansArabic/hinted/ttf/NotoSansArabic-Bold.ttf', OFL],
    'notokufi'     => [$noto . 'NotoKufiArabic/hinted/ttf/NotoKufiArabic-Regular.ttf', $noto . 'NotoKufiArabic/hinted/ttf/NotoKufiArabic-Bold.ttf', OFL],
    'ibmplex'      => [$gf . 'ibmplexsansarabic/IBMPlexSansArabic-Regular.ttf', $gf . 'ibmplexsansarabic/IBMPlexSansArabic-Bold.ttf', OFL],
    'tajawal'      => [$gf . 'tajawal/Tajawal-Regular.ttf', $gf . 'tajawal/Tajawal-Bold.ttf', OFL],
    'almarai'      => [$gf . 'almarai/Almarai-Regular.ttf', $gf . 'almarai/Almarai-Bold.ttf', OFL],
];
$voulus = array_slice($argv, 1) ?: array_keys($sources);
$dst = $racine . 'secondaire/commun/pdf/font/arabe/';
@mkdir($dst, 0775, true);
$cache = sys_get_temp_dir() . '/siges_polices_arabes/';
@mkdir($cache, 0775, true);

function telecharger(string $src, string $cache, string $racine): string {
    if (str_starts_with($src, 'tcpdf:')) return gzuncompress(file_get_contents($racine . 'primaire/pdf/tcpdf/fonts/' . substr($src, 6)));
    $f = $cache . basename($src);
    if (!is_file($f)) {
        $b = @file_get_contents($src);
        if ($b === false || strlen($b) < 1000) throw new Exception("téléchargement impossible : $src");
        file_put_contents($f, $b);
    }
    return file_get_contents($f);
}

// ── Lecture TrueType ───────────────────────────────────────────────────
final class Ttf
{
    public array $t = [];   // tag → [offset, longueur]
    public function __construct(public string $b)
    {
        if (substr($b, 0, 4) !== "\x00\x01\x00\x00" && substr($b, 0, 4) !== 'true') throw new Exception('pas une police TrueType (contours quadratiques)');
        $n = $this->u16(4);
        for ($i = 0; $i < $n; $i++) { $o = 12 + 16 * $i; $this->t[substr($b, $o, 4)] = [$this->u32($o + 8), $this->u32($o + 12)]; }
        foreach (['head', 'hhea', 'hmtx', 'maxp', 'cmap', 'loca', 'glyf', 'post'] as $req) if (!isset($this->t[$req])) throw new Exception("table $req absente");
    }
    public function u16(int $o): int { return unpack('n', $this->b, $o)[1]; }
    public function s16(int $o): int { $v = $this->u16($o); return $v >= 0x8000 ? $v - 0x10000 : $v; }
    public function u32(int $o): int { return unpack('N', $this->b, $o)[1]; }
    public function tab(string $tag): string { return isset($this->t[$tag]) ? substr($this->b, $this->t[$tag][0], $this->t[$tag][1]) : ''; }
    public function o(string $tag): int { return $this->t[$tag][0]; }

    public function nb_glyphes(): int { return $this->u16($this->o('maxp') + 4); }
    public function upm(): int { return $this->u16($this->o('head') + 18); }
    public function avance(int $g): int {
        $nh = $this->u16($this->o('hhea') + 34);
        return $this->u16($this->o('hmtx') + 4 * min($g, $nh - 1));
    }
    public function lsb(int $g): int {
        $nh = $this->u16($this->o('hhea') + 34);
        return $g < $nh ? $this->s16($this->o('hmtx') + 4 * $g + 2) : $this->s16($this->o('hmtx') + 4 * $nh + 2 * ($g - $nh));
    }
    public function glyphe(int $g): string {
        $long = $this->s16($this->o('head') + 50) === 1;
        $l = $this->o('loca');
        [$a, $z] = $long ? [$this->u32($l + 4 * $g), $this->u32($l + 4 * $g + 4)] : [2 * $this->u16($l + 2 * $g), 2 * $this->u16($l + 2 * $g + 2)];
        return substr($this->b, $this->o('glyf') + $a, $z - $a);
    }
    /** Glyphes dont un glyphe composé dépend. */
    public static function composants(string $d): array {
        if ($d === '' || unpack('n', $d)[1] < 0x8000) return [];
        $out = []; $p = 10;
        do {
            [$fl, $g] = array_values(unpack('n2', $d, $p)); $out[] = $g; $p += 4;
            $p += ($fl & 1) ? 4 : 2;
            $p += ($fl & 8) ? 2 : (($fl & 0x40) ? 4 : (($fl & 0x80) ? 8 : 0));
        } while ($fl & 0x20);
        return $out;
    }
    public static function renumeroter(string $d, array $nv): string {
        if ($d === '' || unpack('n', $d)[1] < 0x8000) return $d;
        $p = 10;
        do {
            [$fl, $g] = array_values(unpack('n2', $d, $p));
            $d = substr_replace($d, pack('n', $nv[$g]), $p + 2, 2); $p += 4;
            $p += ($fl & 1) ? 4 : 2;
            $p += ($fl & 8) ? 2 : (($fl & 0x40) ? 4 : (($fl & 0x80) ? 8 : 0));
        } while ($fl & 0x20);
        return $d;
    }
    /** cmap Unicode → glyphe. */
    public function cmap(): array {
        $c = $this->o('cmap'); $nt = $this->u16($c + 2); $sub = null;
        for ($i = 0; $i < $nt; $i++) {
            $pid = $this->u16($c + 4 + 8 * $i); $eid = $this->u16($c + 6 + 8 * $i); $off = $c + $this->u32($c + 8 + 8 * $i);
            $fmt = $this->u16($off);
            if ($pid == 3 && $eid == 10 && $fmt == 12) { $sub = $off; break; }
            if (($pid == 3 && $eid == 1 || $pid == 0) && $fmt == 4) $sub ??= $off;
        }
        if ($sub === null) throw new Exception('cmap Unicode absente');
        $map = [];
        if ($this->u16($sub) == 12) {
            $n = $this->u32($sub + 12);
            for ($i = 0; $i < $n; $i++) { $o = $sub + 16 + 12 * $i; $a = $this->u32($o); $z = min($this->u32($o + 4), 0xFFFF); $g0 = $this->u32($o + 8);
                for ($cc = $a; $cc <= $z; $cc++) $map[$cc] = $g0 + $cc - $a; }
        } else {
            $seg = $this->u16($sub + 6) / 2; $e0 = $sub + 14; $s0 = $e0 + 2 * $seg + 2; $d0 = $s0 + 2 * $seg; $r0 = $d0 + 2 * $seg;
            for ($i = 0; $i < $seg; $i++) {
                $e = $this->u16($e0 + 2 * $i); $s = $this->u16($s0 + 2 * $i); $dl = $this->u16($d0 + 2 * $i); $ro = $this->u16($r0 + 2 * $i);
                for ($cc = $s; $cc <= $e && $cc != 0xFFFF; $cc++) {
                    $g = $ro == 0 ? ($cc + $dl) & 0xFFFF : $this->u16($r0 + 2 * $i + $ro + 2 * ($cc - $s));
                    if ($ro && $g) $g = ($g + $dl) & 0xFFFF;
                    if ($g) $map[$cc] = $g;
                }
            }
        }
        return $map;
    }

    // ── GSUB : substitutions simples (isol/init/medi/fina) et ligatures ──
    private ?array $lookups = null; private array $feat = [];
    private function gsub(): void {
        if ($this->lookups !== null) return;
        $this->lookups = [];
        if (!isset($this->t['GSUB'])) return;
        $g = $this->o('GSUB');
        $fl = $g + $this->u16($g + 6); $ll = $g + $this->u16($g + 8);
        for ($i = 0, $n = $this->u16($fl); $i < $n; $i++) {
            $tag = substr($this->b, $fl + 2 + 6 * $i, 4); $fo = $fl + $this->u16($fl + 6 + 6 * $i);
            for ($j = 0, $m = $this->u16($fo + 2); $j < $m; $j++) $this->feat[$tag][$this->u16($fo + 4 + 2 * $j)] = true;
        }
        for ($i = 0, $n = $this->u16($ll); $i < $n; $i++) {
            $lo = $ll + $this->u16($ll + 2 + 2 * $i);
            $type = $this->u16($lo); $subs = [];
            for ($j = 0, $m = $this->u16($lo + 4); $j < $m; $j++) {
                $so = $lo + $this->u16($lo + 6 + 2 * $j); $t = $type;
                if ($type == 7) { $t = $this->u16($so + 2); $so += $this->u32($so + 4); }
                $subs[] = [$t, $so];
            }
            $this->lookups[$i] = $subs;
        }
    }
    private function couverture(int $o, int $gid): ?int {
        if ($this->u16($o) == 1) {
            $n = $this->u16($o + 2);
            for ($i = 0; $i < $n; $i++) if ($this->u16($o + 4 + 2 * $i) == $gid) return $i;
        } else {
            for ($i = 0, $n = $this->u16($o + 2); $i < $n; $i++) {
                $r = $o + 4 + 6 * $i; $a = $this->u16($r); $z = $this->u16($r + 2);
                if ($gid >= $a && $gid <= $z) return $this->u16($r + 4) + $gid - $a;
            }
        }
        return null;
    }
    /** Applique les substitutions simples d'une fonctionnalité (« init »…). */
    public function appliquer(string $tag, int $gid): int {
        $this->gsub();
        $ids = array_keys($this->feat[$tag] ?? []); sort($ids);
        foreach ($ids as $li) foreach ($this->lookups[$li] ?? [] as [$t, $so]) {
            if ($t != 1) continue;
            $k = $this->couverture($so + $this->u16($so + 2), $gid);
            if ($k === null) continue;
            $gid = $this->u16($so) == 1 ? ($gid + $this->s16($so + 4)) & 0xFFFF : $this->u16($so + 6 + 2 * $k);
            break;
        }
        return $gid;
    }
    public function a_fonctionnalite(string $tag): bool { $this->gsub(); return !empty($this->feat[$tag]); }
    /** Ligature [premier, second] (rlig, liga, calt, ccmp), null si aucune. */
    public function ligature(int $a, int $b): ?int {
        $this->gsub();
        foreach (['rlig', 'liga', 'calt', 'ccmp', 'dlig'] as $tag) foreach (array_keys($this->feat[$tag] ?? []) as $li) foreach ($this->lookups[$li] ?? [] as [$t, $so]) {
            if ($t != 4) continue;
            $k = $this->couverture($so + $this->u16($so + 2), $a);
            if ($k === null || $k >= $this->u16($so + 4)) continue;
            $ls = $so + $this->u16($so + 6 + 2 * $k);
            for ($i = 0, $n = $this->u16($ls); $i < $n; $i++) {
                $lg = $ls + $this->u16($ls + 2 + 2 * $i);
                if ($this->u16($lg + 2) == 2 && $this->u16($lg + 4) == $b) return $this->u16($lg);
            }
        }
        return null;
    }
}

// ── Écriture d'une police réduite ──────────────────────────────────────
function table_nom(array $noms): string {
    $recs = ''; $str = ''; $n = 0;
    foreach ($noms as $id => $v) {
        $u = mb_convert_encoding($v, 'UTF-16BE', 'UTF-8');
        $recs .= pack('n6', 3, 1, 0x409, $id, strlen($u), strlen($str)); $str .= $u; $n++;
    }
    return pack('n3', 0, $n, 6 + 12 * $n) . $recs . $str;
}
function table_cmap(array $map): string {   // format 4, plateforme 3/1
    ksort($map);
    $segs = []; $prec = null;
    foreach ($map as $c => $g) {
        if ($prec && $c == $prec[1] + 1 && $g - $c == $prec[2]) { $prec[1] = $c; $segs[count($segs) - 1] = $prec; continue; }
        $prec = [$c, $c, $g - $c]; $segs[] = $prec;
    }
    $segs[] = [0xFFFF, 0xFFFF, 1];
    $n = count($segs); $p = 1; $e = 0; while ($p * 2 <= $n) { $p *= 2; $e++; }
    $f = pack('n4', 2 * $n, 2 * $p, $e, 2 * $n - 2 * $p);
    foreach ($segs as $s) $f .= pack('n', $s[1]); $f .= pack('n', 0);
    foreach ($segs as $s) $f .= pack('n', $s[0]);
    foreach ($segs as $s) $f .= pack('n', $s[2] & 0xFFFF);
    foreach ($segs as $s) $f .= pack('n', 0);
    $sub = pack('n3', 4, 6 + strlen($f), 0) . $f;
    return pack('n2', 0, 1) . pack('n2N', 3, 1, 12) . $sub;
}
/** Octet de l'encodage siges-arabe → point de code (ASCII, formes U+FE80–FEFC, ponctuation). */
function code_vers(): array {
    $cv = [];
    for ($i = 32; $i < 128; $i++) $cv[$i] = $i;
    for ($u = 0xFE80; $u <= 0xFEFC; $u++) $cv[128 + $u - 0xFE80] = $u;
    foreach (AR_PONCTUATION as $u => $o) $cv[$o] = $u;
    return $cv;
}
/** Table post v2 : noms des glyphes (premier point de code qui y mène). */
function post_v2(string $post_src, array $carte, int $ng): string {
    static $ascii = null;
    $ascii ??= array_merge(explode(' ', 'space exclam quotedbl numbersign dollar percent ampersand quotesingle parenleft parenright asterisk plus comma hyphen period slash '
        . 'zero one two three four five six seven eight nine colon semicolon less equal greater question at'), range('A', 'Z'),
        explode(' ', 'bracketleft backslash bracketright asciicircum underscore grave'), range('a', 'z'), explode(' ', 'braceleft bar braceright asciitilde'));
    ksort($carte);
    $noms = [0 => '.notdef'];
    foreach ($carte as $u => $g) if (!isset($noms[$g])) $noms[$g] = $u >= 32 && $u <= 126 ? $ascii[$u - 32] : sprintf('uni%04X', $u);
    $idx = ''; $chaines = ''; $k = 258;
    for ($g = 0; $g < $ng; $g++) {
        $n = $noms[$g] ?? "glyph$g";
        if ($n === '.notdef') { $idx .= pack('n', 0); continue; }
        $idx .= pack('n', $k++); $chaines .= chr(strlen($n)) . $n;
    }
    return pack('N', 0x00020000) . substr($post_src, 4, 28) . pack('n', $ng) . $idx . $chaines;
}
/** cmap élargie : octets 128–255 lus en cp1252 ou en Latin-1 → même glyphe arabe que /Differences. */
function cmap_compat(array $carte, array $base): array {
    $plus = $carte;
    foreach (code_vers() as $o => $u) {
        if ($o < 128 || !isset($carte[$u])) continue;
        $cp = mb_convert_encoding(chr($o), 'UTF-8', 'Windows-1252');
        $alts = [$o, ($cp === '' || $cp === '?') ? $o : mb_ord($cp, 'UTF-8')];
        foreach ($alts as $alt) if (!isset($carte[$alt])) $plus[$alt] = $carte[$u];
    }
    return $plus;
}
function somme(string $d): int {
    $d .= str_repeat("\0", (4 - strlen($d) % 4) % 4); $s = 0;
    foreach (unpack('N*', $d) as $v) $s = ($s + $v) & 0xFFFFFFFF;
    return $s;
}
function assembler(array $tables): string {
    ksort($tables, SORT_STRING);
    $n = count($tables); $p = 1; $e = 0; while ($p * 2 <= $n) { $p *= 2; $e++; }
    $out = pack('Nn4', 0x00010000, $n, 16 * $p, $e, 16 * $n - 16 * $p);
    $off = 12 + 16 * $n; $corps = '';
    foreach ($tables as $tag => $d) {
        $out .= $tag . pack('N3', somme($d), $off + strlen($corps), strlen($d));
        $corps .= $d . str_repeat("\0", (4 - strlen($d) % 4) % 4);
    }
    $f = $out . $corps;
    $ho = 12 + 16 * $n; foreach ($tables as $tag => $d) { if ($tag === 'head') break; $ho += strlen($d) + (4 - strlen($d) % 4) % 4; }
    return substr_replace($f, pack('N', (0xB1B0AFBA - somme($f)) & 0xFFFFFFFF), $ho + 8, 4);
}

/** Police réduite + définition FPDF. Renvoie [fichier .php, rapport]. */
function produire(string $code, bool $gras, string $ttf_bin, string $licence, string $dst): string {
    $f = new Ttf($ttf_bin);
    $cm = $f->cmap();
    $base = [];   // point de code de la police produite → glyphe source
    for ($c = 32; $c < 127; $c++) if (isset($cm[$c])) $base[$c] = $cm[$c];
    foreach (AR_PONCTUATION as $u => $_) if (isset($cm[$u])) $base[$u] = $cm[$u];
    $manque = [];
    $tags = [0 => 'isol', 1 => 'fina', 2 => 'init', 3 => 'medi'];
    foreach (AR_FORMES as $lettre => $formes) {
        foreach ($formes as $i => $pf) {
            if ($pf === null) continue;
            if (isset($cm[$pf])) { $base[$pf] = $cm[$pf]; continue; }
            if (!isset($cm[$lettre])) { $manque[] = sprintf('%X', $pf); continue; }
            $g = $f->appliquer($tags[$i], $cm[$lettre]);
            if ($i > 0 && $g === $cm[$lettre] && $f->a_fonctionnalite($tags[$i])) $manque[] = sprintf('%X?', $pf);   // forme non trouvée : forme de base
            $base[$pf] = $g;
        }
    }
    foreach (AR_LAM_ALEF as $alef => [$isol, $fina]) {
        foreach ([$isol => 'init', $fina => 'medi'] as $pf => $forme_lam) {
            if (isset($cm[$pf])) { $base[$pf] = $cm[$pf]; continue; }
            if (!isset($cm[0x0644], $cm[$alef])) { $manque[] = sprintf('%X', $pf); continue; }
            $lam = $f->appliquer($forme_lam, $cm[0x0644]); $al = $f->appliquer('fina', $cm[$alef]);
            $g = $f->ligature($lam, $al) ?? $f->ligature($cm[0x0644], $cm[$alef]) ?? $f->ligature($lam, $cm[$alef]);
            if ($g === null) { $manque[] = sprintf('%X', $pf); continue; }
            $base[$pf] = $g;
        }
    }
    // Glyphes gardés (avec les composants des glyphes composés)
    $garde = [0 => true];
    $pile = array_values($base);
    while ($pile) { $g = array_pop($pile); if (isset($garde[$g])) continue; $garde[$g] = true; foreach (Ttf::composants($f->glyphe($g)) as $c) $pile[] = $c; }
    foreach (array_keys($garde) as $g) foreach (Ttf::composants($f->glyphe($g)) as $c) $garde[$c] = true;
    $ordre = array_keys($garde); sort($ordre);
    $nv = array_flip($ordre);
    $glyf = ''; $loca = ''; $hmtx = '';
    foreach ($ordre as $g) {
        $loca .= pack('N', strlen($glyf));
        $d = Ttf::renumeroter($f->glyphe($g), $nv);
        $glyf .= $d . str_repeat("\0", (4 - strlen($d) % 4) % 4);
        $hmtx .= pack('n', $f->avance($g)) . pack('n', $f->lsb($g) & 0xFFFF);
    }
    $loca .= pack('N', strlen($glyf));
    $head = $f->tab('head'); $head = substr_replace($head, pack('N', 0), 8, 4); $head = substr_replace($head, pack('n', 1), 50, 2);
    $hhea = substr_replace($f->tab('hhea'), pack('n', count($ordre)), 34, 2);
    $maxp = substr_replace($f->tab('maxp'), pack('n', count($ordre)), 4, 2);
    $carte = []; foreach ($base as $c => $g) $carte[$c] = $nv[$g];
    // Compatibilité Nitro / Foxit (13/12/2026, correctif d'abord appliqué à
    // la main aux .z existants) :
    // 1. table « post » VERSION 2 avec le nom de chaque glyphe (uniFE8D, A,
    //    zero…) : ces visionneuses cherchent les glyphes de /Differences par
    //    leur NOM dans la police ; une post v3 (sans noms) donnait des carrés ;
    // 2. cmap (3,1) : les points de code qu'elles déduisent de l'octet sans
    //    lire /Differences (cp1252 et Latin-1, 128–255) mènent aussi au glyphe
    //    arabe. NE PAS passer la police en « symbolique » (Flags 4, cmap 3,0) :
    //    cela casse le moteur PDF de Windows.
    $post = post_v2($f->tab('post'), $carte, count($ordre));
    $carte = cmap_compat($carte, $base);
    $nom_police = AR_POLICES[$code][0];
    $ps = 'SIGESArabe-' . ucfirst($code) . ($gras ? '-Bold' : '');
    // Copyright d'origine (name ID 0) conservé
    $copyright = '';
    if (isset($f->t['name'])) {
        $no = $f->o('name'); $so = $no + $f->u16($no + 4);
        for ($i = 0, $n = $f->u16($no + 2); $i < $n; $i++) {
            $r = $no + 6 + 12 * $i;
            if ($f->u16($r + 6) === 0 && $f->u16($r) === 3) { $copyright = mb_convert_encoding(substr($f->b, $so + $f->u16($r + 10), $f->u16($r + 8)), 'UTF-8', 'UTF-16BE'); break; }
        }
    }
    $tables = [
        'head' => $head, 'hhea' => $hhea, 'maxp' => $maxp, 'hmtx' => $hmtx, 'loca' => $loca, 'glyf' => $glyf,
        'cmap' => table_cmap($carte), 'post' => $post,
        'name' => table_nom([0 => $copyright, 1 => "SIGES Arabe $nom_police", 2 => $gras ? 'Bold' : 'Regular', 3 => "$ps;SIGES", 4 => "SIGES Arabe $nom_police" . ($gras ? ' Bold' : ''), 5 => 'Version 1.0', 6 => $ps,
                            13 => "Sous-ensemble (formes arabes adressées directement) de la police $nom_police, pour les bulletins SIGES. Licence : $licence."]),
    ];
    foreach (['OS/2', 'cvt ', 'fpgm', 'prep', 'gasp'] as $t) if (isset($f->t[$t])) $tables[$t] = $f->tab($t);
    $sortie = assembler($tables);

    // Définition FPDF (encodage propre de pdf_arabe.php)
    $k = 1000 / $f->upm(); $hd = $f->o('head');
    $os2 = $f->t['OS/2'][0] ?? null;
    $asc = $os2 ? $f->s16($os2 + 68) : $f->s16($f->o('hhea') + 4);
    $desc = $os2 ? $f->s16($os2 + 70) : $f->s16($f->o('hhea') + 6);
    $cap = ($os2 && $f->u16($os2) >= 2) ? $f->s16($os2 + 88) : $asc;
    $code_vers = code_vers();   // octet → point de code
    $cw = []; $absents = '';
    for ($i = 0; $i < 256; $i++) {
        $u = $code_vers[$i] ?? null;
        $w = ($u !== null && isset($base[$u])) ? (int) round($f->avance($base[$u]) * $k) : 0;
        if ($u !== null && $u >= 32 && $u < 127 && !isset($base[$u])) $absents .= chr($u);
        $cw[] = "chr($i)=>$w";
    }
    $diff = []; $uv = [];
    foreach ($code_vers as $o => $u) { if ($o >= 128) $diff[] = ($o === 128 ? '128 ' : '') . sprintf('/uni%04X', $u); $uv[] = "$o=>$u"; }
    $bb = array_map(fn($o) => (int) round($f->s16($hd + $o) * $k), [36, 38, 40, 42]);
    // Taille et centrage harmonisés (lettres arabes, boîtes des glyphes) :
    // corps médian ramené à celui d'AlArabiya (0,57 em), étendue courante
    // (hampes et jambages, 15e–85e centiles) limitée à 0,95 em pour tenir
    // dans les cases du bulletin ; $centre = milieu de cette étendue.
    $bas = []; $haut = [];
    foreach ($base as $u => $g) {
        if ($u < 0xFE80) continue;
        $d = $f->glyphe($g); if (strlen($d) < 10) continue;
        $bas[] = unpack('n', $d, 4)[1]; $haut[] = unpack('n', $d, 8)[1];
    }
    $bas = array_map(fn($v) => ($v >= 0x8000 ? $v - 0x10000 : $v) / $f->upm(), $bas); sort($bas);
    $haut = array_map(fn($v) => ($v >= 0x8000 ? $v - 0x10000 : $v) / $f->upm(), $haut); sort($haut);
    $q = fn(array $a, float $p) => $a[(int) (count($a) * $p)];
    $corps = $q($haut, .5) - $q($bas, .5); $etendue = $q($haut, .85) - $q($bas, .15);
    $echelle = round(max(0.8, min(1.4, 0.57 / $corps, 0.95 / $etendue)), 2);
    $centre = round(($q($haut, .85) + $q($bas, .15)) / 2, 3);
    $fichier = $code . ($gras ? '_b' : '');
    $php = "<?php\n// SIGES Arabe $nom_police" . ($gras ? ' (gras)' : '') . " — police ARABE des PDF FPDF, encodage propre (bd/lib/pdf_arabe.php).\n"
         . "// GÉNÉRÉ par bd/secondaire/outils/generer_police_arabe.php — ne pas éditer. Licence : $licence.\n"
         . "\$type='TrueType';\n\$name='$ps';\n"
         . "\$desc=array('Ascent'=>" . (int) round($asc * $k) . ",'Descent'=>" . (int) round($desc * $k) . ",'CapHeight'=>" . (int) round($cap * $k)
         . ",'Flags'=>32,'FontBBox'=>'[" . implode(' ', $bb) . "]','ItalicAngle'=>0,'StemV'=>" . ($gras ? 120 : 70) . ",'MissingWidth'=>0);\n"
         . "\$up=" . (int) round($f->s16($f->o('post') + 8) * $k) . ";\n\$ut=" . (int) round($f->s16($f->o('post') + 10) * $k) . ";\n"
         . "\$cw=array(" . implode(',', $cw) . ");\n"
         . "\$enc='siges-arabe';\n\$diff='" . implode(' ', $diff) . "';\n\$uv=array(" . implode(',', $uv) . ");\n"
         . "\$absents=" . var_export($absents, true) . ";   // ASCII absent : dessiné avec la police latine\n"
         . "\$echelle=$echelle;   // taille relative, pour un corps de lettre homogène entre polices\n"
         . "\$centre=$centre;   // milieu vertical des lettres arabes (em), pour les centrer dans les cases\n"
         . "\$file='$fichier.z';\n\$originalsize=" . strlen($sortie) . ";\n\$subsetted=false;\n";
    file_put_contents($dst . "$fichier.php", $php);
    file_put_contents($dst . "$fichier.z", gzcompress($sortie, 9));
    return sprintf("%-22s %3d glyphes, %3d Ko%s%s", $fichier, count($ordre), round(filesize($dst . "$fichier.z") / 1024),
        $manque ? ' — formes manquantes : ' . implode(' ', $manque) : '', $absents !== '' ? ' — ASCII absent : ' . strlen($absents) : '');
}

$licences = "Polices arabes des PDF de SIGES (secondaire/commun/pdf/font/arabe/)\n"
          . "Sous-ensembles renommés « SIGES Arabe … » produits par bd/secondaire/outils/generer_police_arabe.php.\n\n";
foreach ($voulus as $code) {
    if (!isset($sources[$code], AR_POLICES[$code])) { echo "$code : police inconnue\n"; continue; }
    [$reg, $bold, $lic] = $sources[$code];
    try {
        echo produire($code, false, telecharger($reg, $cache, $racine), $lic, $dst), "\n";
        if ($bold) echo produire($code, true, telecharger($bold, $cache, $racine), $lic, $dst), "\n";
        elseif (is_file($dst . $code . '_b.php')) { unlink($dst . $code . '_b.php'); unlink($dst . $code . '_b.z'); }
    } catch (Throwable $e) { echo "$code : ERREUR ", $e->getMessage(), "\n"; }
}
foreach ($sources as $code => [$reg, , $lic]) {
    if (!isset(AR_POLICES[$code])) continue;
    $licences .= "- " . AR_POLICES[$code][0] . " ($code) : $lic\n  Source : " . (str_starts_with($reg, 'tcpdf:') ? 'TCPDF (primaire/pdf/tcpdf/fonts/aealarabiya)' : dirname($reg) . '/') . "\n";
}
file_put_contents($dst . 'LICENCES.txt', $licences);
