<?php
// ════════════════════════════════════════════════════════════════════
// CARTES SCOLAIRES — modèles 1 à 5 (18/12/2026), validés sur maquettes :
//   1 « Officiel illustré »   (refonte, même esprit que le modèle 7)
//   2 « Bandeau institutionnel »
//   3 « Panneau latéral »
//   4 « Sécurité guilloché »
//   5 « Vague élégante »
// Chaque modèle a un RECTO complet (en-tête officiel ou nom de l'école,
// photo et toutes les informations de l'élève) et un VERSO assorti
// (contact du parent, consignes, coordonnées de l'école).
// Couleurs : tirées du logo de l'école (ou couleur choisie dans Apparence
// des documents). Réglages de l'école : position du QR, bloc signature
// (titre du chef d'établissement, signature numérique), date affichée.
//
// Repère de dessin : la carte CR80 (85,6 × 54 mm) ; tout est mis à
// l'échelle du format choisi. Comme pour le modèle 7, les fonds (dégradés,
// vagues, guilloches, ombres) sont calculés une fois en image via GD puis
// mis en cache ; textes, photo et QR restent vectoriels par-dessus.
// Dépend de carte_modele7.php (c7_*) et de cartes.php (carte_photo_path,
// carte_qr_tmp).
// ════════════════════════════════════════════════════════════════════

require_once __DIR__ . '/cartes_dispositions.php';

const CM_VERSION = 'cm5';
const CM_W = 85.6;
const CM_H = 54.0;

/**
 * Décors du fond rattachés à un bloc (cadre par défaut, mm) : ils suivent
 * le bloc quand l'école le déplace, l'agrandit ou le masque (concepteur).
 */
const CM_DECOR = [
    1 => ['recto' => ['filigrane' => [51, 17.5, 30, 33], 'drapeau_g' => [2.2, 12.4, 4.6, 3.0], 'drapeau_d' => [78.8, 12.4, 4.6, 3.0], 'photo' => [3.6, 22.8, 19.8, 26.2]],
          'verso' => ['filigrane' => [22.8, 15, 40, 34], 'drapeau_g' => [2.2, 4.2, 4.6, 3.0], 'drapeau_d' => [78.8, 4.2, 4.6, 3.0]]],
    2 => ['recto' => ['logo' => [36.8, 2.2, 12, 12], 'titre' => [20, 20, 47, 2.6], 'photo' => [3.4, 23.6, 19.6, 25.6], 'drapeau' => [0, 0, 1.2, 54]],
          'verso' => ['logo' => [4.0, 1.2, 9.6, 9.6], 'titre' => [20, 13.4, 47, 2.6], 'drapeau' => [0, 0, 1.2, 54]]],
    3 => ['recto' => ['logo' => [7.6, 1.6, 11, 11], 'photo' => [4.2, 14, 17.8, 23.6], 'nom_ecole' => [28.7, 11.2, 54, 5], 'drapeau' => [78.6, 0, 7, 7]],
          'verso' => ['logo' => [6.9, 2.8, 12.4, 12.4], 'titre' => [29, 4.6, 52.6, 7.4], 'drapeau' => [78.6, 0, 7, 7]]],
    4 => ['recto' => ['logo' => [37.2, 1.8, 11.2, 11.2], 'drapeau' => [0, 0, 85.6, 1]],
          'verso' => ['filigrane' => [17, 17, 34, 30], 'drapeau' => [0, 0, 85.6, 1]]],
    5 => ['recto' => ['filigrane' => [39.6, 25, 26, 26], 'logo' => [37.4, 0.2, 10.8, 10.8], 'photo' => [4.0, 16.8, 19.6, 26.2], 'drapeau' => [38.8, 15, 8, 0.6]],
          'verso' => ['filigrane' => [19, 18, 34, 30], 'drapeau' => [38.8, 51.4, 8, 0.6]]],
];

/** Contexte de dessin d'une carte (repère CR80 → page). */
final class CmCarte {
    public array $d;                 // dispositions de la face (concepteur)
    public ?array $coul = null;      // couleur imposée aux textes du bloc en cours
    public array $tx = [];           // textes remplacés du bloc en cours
    public string $bloc = '';
    public float $bx, $by, $bsx, $bsy, $bs;   // repère de la carte entière
    public function __construct(
        public FPDF $pdf, public float $x, public float $y, public float $sx, public float $sy, public float $s,
        public array $P, public array $o, public int $m, public string $face,
    ) {
        $this->d = cm_dispo($m, $face);
        [$this->bx, $this->by, $this->bsx, $this->bsy, $this->bs] = [$x, $y, $sx, $sy, $s];
    }
    public function X(float $mm): float { return $this->x + $mm * $this->sx; }
    public function Y(float $mm): float { return $this->y + $mm * $this->sy; }

    /**
     * Dessine un bloc ($bb = cadre par défaut en mm) avec le réglage de
     * l'école : décalage, taille (ancrée au coin haut gauche), masquage,
     * couleur et textes. Le repère est simplement déplacé : tout le code de
     * dessin du bloc reste inchangé.
     */
    public function bloc(string $id, array $bb, callable $f): void {
        cm_plan($this->face, $id, $bb);
        $r = $this->d['blocs'][$id] ?? [];
        if (!empty($r['masque'])) return;
        $sv = [$this->x, $this->y, $this->sx, $this->sy, $this->s, $this->coul, $this->tx, $this->bloc];
        $k = (float) ($r['k'] ?? 1);
        $this->x = $this->bx + ($bb[0] * (1 - $k) + (float) ($r['dx'] ?? 0)) * $this->bsx;
        $this->y = $this->by + ($bb[1] * (1 - $k) + (float) ($r['dy'] ?? 0)) * $this->bsy;
        $this->sx = $this->bsx * $k; $this->sy = $this->bsy * $k; $this->s = $this->bs * $k;
        $this->coul = !empty($r['c']) && preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $r['c'], $mm) ? [hexdec($mm[1]), hexdec($mm[2]), hexdec($mm[3])] : null;
        $this->tx = (array) ($r['t'] ?? []);
        $this->bloc = $id;
        try { $f(); } finally { [$this->x, $this->y, $this->sx, $this->sy, $this->s, $this->coul, $this->tx, $this->bloc] = $sv; }
    }
    /** Texte du bloc en cours : celui de l'école s'il est saisi, sinon le texte par défaut. */
    public function t(string $cle, string $defaut): string {
        if ($this->bloc !== '') cm_plan($this->face, $this->bloc, [], [$cle => $defaut]);
        $v = trim((string) ($this->tx[$cle] ?? ''));
        return $v !== '' ? $v : $defaut;
    }
    /** Transformation d'un décor du fond (null si son bloc est masqué). */
    public function decor(string $id): ?CmTf {
        $r = $this->d['blocs'][$id] ?? [];
        return !empty($r['masque']) ? null : CmTf::de(CM_DECOR[$this->m][$this->face][$id] ?? [0, 0, 0, 0], $r);
    }
}

/** Impression avec verso (fixé par cartes.php) : sert à replier sur le recto ce qui est réglé « au verso ». */
function cm_avec_verso(?bool $v = null): bool {
    static $val = false;
    if ($v !== null) $val = $v;
    return $val;
}

// ── Réglages ─────────────────────────────────────────────────────────
function cm_options(): array {
    static $o = null;
    if ($o !== null) return $o;
    $r = app_reglages_apercu('cartes') ?? app_reglages('cartes');
    $o = app_cartes_options_propre($r);
    $o['couleur'] = (string) ($r['couleur'] ?? '');
    $o['sig_image'] = ((string) ($_GET['signature'] ?? (!empty($r['signature']) ? '1' : '0'))) === '1';
    return $o;
}

/** Où va chaque élément : face ('recto'|'verso') ou null. */
function cm_places(array $o): array {
    $v = cm_avec_verso();
    $qr  = $o['qr'] === 'aucun' ? null : (($o['qr'] === 'verso' && $v) ? 'verso' : 'recto');
    $sig = $o['bloc_signature'] === 'aucun' ? null : (($o['bloc_signature'] === 'verso' && $v) ? 'verso' : 'recto');
    $date = $o['date_mode'] === 'aucune' ? null : ($sig ?? $qr ?? 'recto');
    return ['qr' => $qr, 'qr_haut' => $o['qr'] === 'haut_droite', 'sig' => $sig, 'date' => $date];
}

/** Libellé de date [fr, en] ou null. */
function cm_date(array $o, array $annee): ?array {
    if ($o['date_mode'] === 'aucune') return null;
    $d = $o['date_valeur'] !== '' ? date('d/m/Y', strtotime($o['date_valeur'])) : null;
    if ($o['date_mode'] === 'delivrance') {
        $d ??= date('d/m/Y');
        return ['Délivrée le ' . $d, 'Issued on ' . $d];
    }
    if ($d === null) {
        $fin = preg_match('/(\d{4})\D+(\d{4})/', (string) ($annee['libelle'] ?? ''), $mm) ? (int) $mm[2] : ((int) date('n') >= 9 ? (int) date('Y') + 1 : (int) date('Y'));
        $d = '31/08/' . $fin;
    }
    return ['Valable jusqu\'au ' . $d, 'Valid until ' . $d];
}

/** Titre du chef d'établissement [fr, en]. */
function cm_titre(array $o, array $etab): array {
    $fr = $o['titre_fr'] !== '' ? $o['titre_fr'] : (trim((string) ($etab['chef_etablissement'] ?? '')) ?: 'Le Proviseur');
    $en = $o['titre_en'] !== '' ? $o['titre_en'] : (trim((string) ($etab['chef_etablissement_en'] ?? '')) ?: 'The Principal');
    return [$fr, $en];
}

/** [principal, secondaire] selon la langue de la section. */
function cm_lab(string $fr, string $en): array { return bulletin_en() ? [$en, $fr] : [$fr, $en]; }
function cm_bi(string $fr, string $en): string { [$a, $b] = cm_lab($fr, $en); return $a . ' / ' . $b; }

// ── Couleurs tirées du logo ─────────────────────────────────────────
function cm_lum(array $c): float {
    $f = function (float $v): float { $v /= 255; return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4; };
    return 0.2126 * $f($c[0]) + 0.7152 * $f($c[1]) + 0.0722 * $f($c[2]);
}
function cm_contraste(array $a, array $b): float { $x = cm_lum($a); $y = cm_lum($b); return (max($x, $y) + 0.05) / (min($x, $y) + 0.05); }
function cm_foncer(array $c, float $mini, array $vers = [10, 14, 30]): array {
    $k = 0; $r = $c;
    while (cm_contraste($r, [255, 255, 255]) < $mini && $k < 1) { $k += 0.03; $r = c7_mix($c, $vers, $k); }
    return $r;
}
function cm_hsl(float $r, float $g, float $b): array {
    $r /= 255; $g /= 255; $b /= 255;
    $M = max($r, $g, $b); $m = min($r, $g, $b); $l = ($M + $m) / 2;
    if ($M === $m) return [0.0, 0.0, $l];
    $d = $M - $m; $s = $l > 0.5 ? $d / (2 - $M - $m) : $d / ($M + $m);
    $h = $M === $r ? ($g - $b) / $d + ($g < $b ? 6 : 0) : ($M === $g ? ($b - $r) / $d + 2 : ($r - $g) / $d + 4);
    return [$h * 60, $s, $l];
}
/** Accent : les jaunes sont tirés vers l'or (jamais olive). */
function cm_dore(array $c): array {
    [$h] = cm_hsl(...$c);
    return ($h < 40 || $h > 75) ? cm_foncer($c, 3) : cm_foncer($c, 3, [120, 70, 0]);
}
function cm_deriver(array $p, array $s): array {
    return ['base' => $p, 'fonce' => cm_foncer($p, 7), 'moyen' => cm_foncer($p, 4.6), 'clair' => c7_mix($p, [255, 255, 255], 0.88),
            'tres' => c7_mix($p, [255, 255, 255], 0.95), 'accent' => cm_dore($s), 'accentClair' => c7_mix($s, [255, 255, 255], 0.82)];
}
/** Couleur dominante et seconde couleur du logo, ou null. */
function cm_couleurs_logo(string $logo): ?array {
    $src = @imagecreatefromstring((string) @file_get_contents($logo));
    if (!$src) return null;
    $im = imagecreatetruecolor(80, 80);
    imagealphablending($im, false); imagesavealpha($im, true);
    imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
    imagecopyresampled($im, $src, 0, 0, 0, 0, 80, 80, imagesx($src), imagesy($src));
    $bacs = array_fill(0, 24, [0.0, 0.0, 0.0, 0.0]);
    for ($j = 0; $j < 80; $j++) for ($i = 0; $i < 80; $i++) {
        $c = imagecolorat($im, $i, $j);
        if ((($c >> 24) & 0x7F) > 63) continue;
        $r = ($c >> 16) & 0xFF; $g = ($c >> 8) & 0xFF; $b = $c & 0xFF;
        [$h, $s, $l] = cm_hsl($r, $g, $b);
        if ($l > 0.9 || $l < 0.1 || $s < 0.25) continue;
        $p = $s * (1 - abs($l - 0.5)); $k = ((int) floor($h / 15)) % 24;
        $bacs[$k][0] += $p; $bacs[$k][1] += $r * $p; $bacs[$k][2] += $g * $p; $bacs[$k][3] += $b * $p;
    }
    $tri = array_filter($bacs, fn($k) => $k[0] > 0);
    if (!$tri) return null;
    uasort($tri, fn($a, $b) => $b[0] <=> $a[0]);
    $coul = fn($k) => [$k[1] / $k[0], $k[2] / $k[0], $k[3] / $k[0]];
    $i1 = array_key_first($tri); $p1 = $tri[$i1]; $p2 = null;
    foreach ($tri as $i => $k) {
        $dh = abs($i - $i1) * 15;
        if (min($dh, 360 - $dh) >= 45 && $k[0] > $p1[0] * 0.12) { $p2 = $k; break; }
    }
    return [$coul($p1), $p2 ? $coul($p2) : c7_mix($coul($p1), [255, 200, 60], 0.55)];
}
function cm_palette(array $etab, array $o): array {
    static $memo = [];
    $logo = c7_logo($etab);
    $cle = $o['couleurs'] . '|' . $o['couleur'] . '|' . $logo . '|' . ($logo ? filemtime($logo) : 0);
    if (isset($memo[$cle])) return $memo[$cle];
    if ($o['couleurs'] === 'choisie' && ($rgb = app_hex_rgb($o['couleur']))) {
        $pair = [$rgb, c7_mix($rgb, [255, 200, 60], 0.55)];
    } else {
        $pair = $logo ? cm_couleurs_logo($logo) : null;
        $pair ??= [[31, 59, 115], [176, 141, 60]];
    }
    $P = cm_deriver($pair[0], $pair[1]);
    foreach ($P as $k => $c) $P[$k] = array_map(fn($v) => (int) round(max(0, min(255, $v))), $c);
    return $memo[$cle] = $P;
}

// ── Géométrie (mm du repère CR80) ────────────────────────────────────
function cm_quad(array $a, array $c, array $b, int $n = 48): array {
    $p = [];
    for ($k = 0; $k <= $n; $k++) { $t = $k / $n; $u = 1 - $t; $p[] = [$u * $u * $a[0] + 2 * $u * $t * $c[0] + $t * $t * $b[0], $u * $u * $a[1] + 2 * $u * $t * $c[1] + $t * $t * $b[1]]; }
    return $p;
}
function cm_cub(array $a, array $c1, array $c2, array $b, int $n = 48): array {
    $p = [];
    for ($k = 0; $k <= $n; $k++) {
        $t = $k / $n; $u = 1 - $t;
        $p[] = [$u ** 3 * $a[0] + 3 * $u * $u * $t * $c1[0] + 3 * $u * $t * $t * $c2[0] + $t ** 3 * $b[0],
                $u ** 3 * $a[1] + 3 * $u * $u * $t * $c1[1] + 3 * $u * $t * $t * $c2[1] + $t ** 3 * $b[1]];
    }
    return $p;
}
function cm_rrect(float $x, float $y, float $w, float $h, float $r): array {
    $r = min($r, $w / 2, $h / 2); $p = [];
    foreach ([[$x + $w - $r, $y + $r, -90], [$x + $w - $r, $y + $h - $r, 0], [$x + $r, $y + $h - $r, 90], [$x + $r, $y + $r, 180]] as [$cx, $cy, $a0]) {
        for ($k = 0; $k <= 8; $k++) { $a = deg2rad($a0 + $k * 90 / 8); $p[] = [$cx + $r * cos($a), $cy + $r * sin($a)]; }
    }
    return $p;
}
function cm_cercle(float $cx, float $cy, float $r, int $n = 72): array {
    $p = [];
    for ($k = 0; $k < $n; $k++) { $a = 2 * M_PI * $k / $n; $p[] = [$cx + $r * cos($a), $cy + $r * sin($a)]; }
    return $p;
}
function cm_rot(array $pts, float $cx, float $cy, float $deg): array {
    $a = deg2rad($deg); $c = cos($a); $s = sin($a);
    return array_map(fn($p) => [$cx + ($p[0] - $cx) * $c - ($p[1] - $cy) * $s, $cy + ($p[0] - $cx) * $s + ($p[1] - $cy) * $c], $pts);
}
/** Trait épais le long d'une polyligne → polygone. */
function cm_trait(array $pts, float $ep): array {
    $n = count($pts); $g = []; $d = [];
    for ($k = 0; $k < $n; $k++) {
        $a = $pts[max(0, $k - 1)]; $b = $pts[min($n - 1, $k + 1)];
        $dx = $b[0] - $a[0]; $dy = $b[1] - $a[1]; $l = max(1e-9, hypot($dx, $dy));
        $nx = -$dy / $l * $ep / 2; $ny = $dx / $l * $ep / 2;
        $g[] = [$pts[$k][0] + $nx, $pts[$k][1] + $ny]; $d[] = [$pts[$k][0] - $nx, $pts[$k][1] - $ny];
    }
    return array_merge($g, array_reverse($d));
}
/** Dégradé : $stops = [[t, rgb], …] → couleur en t. */
function cm_grad(array $stops, float $t): array {
    $t = c7_clamp($t);
    for ($k = 1; $k < count($stops); $k++) {
        if ($t <= $stops[$k][0]) {
            [$t0, $c0] = $stops[$k - 1]; [$t1, $c1] = $stops[$k];
            return c7_mix($c0, $c1, ($t - $t0) / max(1e-9, $t1 - $t0));
        }
    }
    return end($stops)[1];
}
/** Dégradé linéaire de (x0,y0) à (x1,y1) en mm (description, dessiné en bandes unies). */
function cm_lin(float $x0, float $y0, float $x1, float $y1, array $stops): array {
    return ['lin', $x0, $y0, $x1, $y1, $stops];
}

/** Découpe un polygone par un polygone CONVEXE (Sutherland-Hodgman), en mm. */
function cm_clip(array $poly, array $clip): array {
    $n = count($clip); $aire = 0;
    for ($i = 0; $i < $n; $i++) { $p = $clip[$i]; $q = $clip[($i + 1) % $n]; $aire += $p[0] * $q[1] - $q[0] * $p[1]; }
    $sens = $aire >= 0 ? 1 : -1;
    for ($i = 0; $i < $n && $poly; $i++) {
        $a = $clip[$i]; $b = $clip[($i + 1) % $n];
        $dedans = fn($p) => $sens * (($b[0] - $a[0]) * ($p[1] - $a[1]) - ($b[1] - $a[1]) * ($p[0] - $a[0])) >= 0;
        $inter = function ($p, $q) use ($a, $b) {
            $dx = $q[0] - $p[0]; $dy = $q[1] - $p[1]; $ex = $b[0] - $a[0]; $ey = $b[1] - $a[1];
            $den = $dx * $ey - $dy * $ex;
            $t = abs($den) < 1e-12 ? 0 : (($a[0] - $p[0]) * $ey - ($a[1] - $p[1]) * $ex) / $den;
            return [$p[0] + $dx * $t, $p[1] + $dy * $t];
        };
        $out = []; $m = count($poly);
        for ($k = 0; $k < $m; $k++) {
            $p = $poly[$k]; $q = $poly[($k + 1) % $m];
            $ip = $dedans($p); $iq = $dedans($q);
            if ($ip) $out[] = $p;
            if ($ip !== $iq) $out[] = $inter($p, $q);
        }
        $poly = $out;
    }
    return $poly;
}

/**
 * Dessine des polygones (mm) sur un calque suréchantillonné ×3 puis le fond
 * réduit sur l'image : bords anticrénelés, tout en fonctions natives GD.
 * $items = [[polygone, rgb, opacité], …], dans l'ordre de dessin.
 */
function cm_calque($im, array $items): void {
    $W = imagesx($im); $H = imagesy($im); $kx = $W / CM_W; $ky = $H / CM_H; $S = 3;
    $xs = []; $ys = [];
    foreach ($items as [$p]) foreach ($p as $q) { $xs[] = $q[0]; $ys[] = $q[1]; }
    if (!$xs) return;
    $x0 = max(0, (int) floor(min($xs) * $kx) - 1); $x1 = min($W - 1, (int) ceil(max($xs) * $kx) + 1);
    $y0 = max(0, (int) floor(min($ys) * $ky) - 1); $y1 = min($H - 1, (int) ceil(max($ys) * $ky) + 1);
    if ($x1 < $x0 || $y1 < $y0) return;
    $bw = $x1 - $x0 + 1; $bh = $y1 - $y0 + 1;
    $L = imagecreatetruecolor($bw * $S, $bh * $S);
    imagealphablending($L, false); imagesavealpha($L, true);
    imagefill($L, 0, 0, imagecolorallocatealpha($L, 0, 0, 0, 127));
    imagealphablending($L, true);
    foreach ($items as [$p, $c, $op]) {
        if (count($p) < 3) continue;
        $pts = [];
        foreach ($p as $q) { $pts[] = (int) round(($q[0] * $kx - $x0) * $S); $pts[] = (int) round(($q[1] * $ky - $y0) * $S); }
        $col = imagecolorallocatealpha($L, (int) round($c[0]), (int) round($c[1]), (int) round($c[2]), (int) round(127 * (1 - c7_clamp($op))));
        compat_imagefilledpolygon($L, $pts, $col);
    }
    imagealphablending($im, true);
    imagecopyresampled($im, $L, $x0, $y0, 0, 0, $bw, $bh, $bw * $S, $bh * $S);
}

/** Remplit des polygones (mm) d'une couleur unie ou d'un dégradé cm_lin(). */
function cm_forme($im, array $polys, array $couleur, float $op = 1.0): void {
    $items = [];
    if (($couleur[0] ?? null) === 'lin') {
        [, $x0, $y0, $x1, $y1, $stops] = $couleur;
        $L = max(1e-6, hypot($x1 - $x0, $y1 - $y0)); $dx = ($x1 - $x0) / $L; $dy = ($y1 - $y0) / $L;
        foreach ($polys as $p) {
            $ts = array_map(fn($q) => (($q[0] - $x0) * $dx + ($q[1] - $y0) * $dy), $p);
            $tmin = min($ts); $tmax = max($ts);
            $n = max(8, min(160, (int) ceil(($tmax - $tmin) * 1.6)));   // une bande ≈ 0,6 mm
            $pas = ($tmax - $tmin) / $n; $G = 400;
            for ($k = 0; $k < $n; $k++) {
                $ta = $tmin + $k * $pas - 0.02; $tb = $tmin + ($k + 1) * $pas + 0.02;
                $bande = [[$x0 + $dx * $ta - $dy * $G, $y0 + $dy * $ta + $dx * $G], [$x0 + $dx * $tb - $dy * $G, $y0 + $dy * $tb + $dx * $G],
                          [$x0 + $dx * $tb + $dy * $G, $y0 + $dy * $tb - $dx * $G], [$x0 + $dx * $ta + $dy * $G, $y0 + $dy * $ta - $dx * $G]];
                $morceau = cm_clip($p, $bande);
                if (count($morceau) >= 3) $items[] = [$morceau, cm_grad($stops, ($tmin + ($k + 0.5) * $pas) / $L), $op];
            }
        }
    } else {
        foreach ($polys as $p) $items[] = [$p, $couleur, $op];
    }
    cm_calque($im, $items);
}

/** Hachures diagonales (35°, bandes de 1,1 mm) limitées à un rectangle. */
function cm_rayures($im, float $x, float $y, float $w, float $h, float $op = 0.13): void {
    $rect = cm_rrect($x, $y, $w, $h, 0); $t = tan(deg2rad(35)); $items = [];
    for ($u = $x - $h / $t - 2.2; $u < $x + $w + 2.2; $u += 2.2) {
        $bande = [[$u, $y + $h], [$u + 1.1, $y + $h], [$u + 1.1 + $h / $t, $y], [$u + $h / $t, $y]];
        $m = cm_clip($bande, $rect);
        if (count($m) >= 3) $items[] = [$m, [255, 255, 255], $op];
    }
    cm_calque($im, $items);
}

/** Filigrane du logo (gris bleuté, très pâle), en mm, sans boucle par pixel. */
function cm_filigrane($im, string $logo, float $cx, float $cy, float $mw, float $mh, float $op): void {
    if ($logo === '') return;
    $src = @imagecreatefromstring((string) @file_get_contents($logo));
    if (!$src) return;
    $kx = imagesx($im) / CM_W; $ky = imagesy($im) / CM_H;
    $r = min($mw * $kx / imagesx($src), $mh * $ky / imagesy($src));
    $w = max(1, (int) round(imagesx($src) * $r)); $h = max(1, (int) round(imagesy($src) * $r));
    $t = imagecreatetruecolor($w, $h);
    imagefill($t, 0, 0, imagecolorallocate($t, 255, 255, 255));
    imagealphablending($t, true);
    imagecopyresampled($t, $src, 0, 0, 0, 0, $w, $h, imagesx($src), imagesy($src));
    imagefilter($t, IMG_FILTER_GRAYSCALE);
    imagefilter($t, IMG_FILTER_BRIGHTNESS, 22);   // fond presque blanc du logo → blanc pur
    imagefilter($t, IMG_FILTER_COLORIZE, -30, -25, -5);
    imagecolortransparent($t, imagecolorallocate($t, 225, 230, 250));   // le blanc autour du logo ne marque pas le fond
    imagecopymerge($im, $t, (int) round($cx * $kx - $w / 2), (int) round($cy * $ky - $h / 2), 0, 0, $w, $h, (int) round($op * 100));
}

/** Ombre douce sous une forme. */
function cm_ombre($im, array $poly, float $dx = 0.35, float $dy = 0.55, float $op = 0.20): void {
    $dec = fn(float $f) => array_map(fn($p) => [$p[0] + $dx * $f, $p[1] + $dy * $f], $poly);
    cm_forme($im, [$dec(1.9)], [20, 28, 48], $op * 0.35);
    cm_forme($im, [$dec(1.0)], [20, 28, 48], $op * 0.65);
}
/** Lignes fines (guilloches) : polylignes en mm, calque suréchantillonné. */
function cm_lignes($im, array $lignes, array $rgb, float $op, float $ep): void {
    $W = imagesx($im); $H = imagesy($im); $S = 2; $kx = $W / CM_W * $S; $ky = $H / CM_H * $S;
    $L = imagecreatetruecolor($W * $S, $H * $S);
    imagealphablending($L, false); imagesavealpha($L, true);
    imagefill($L, 0, 0, imagecolorallocatealpha($L, 0, 0, 0, 127));
    $col = imagecolorallocatealpha($L, $rgb[0], $rgb[1], $rgb[2], (int) round(127 * (1 - $op)));
    imagesetthickness($L, max(1, (int) round($ep * $kx)));
    foreach ($lignes as $pts) {
        for ($k = 1; $k < count($pts); $k++) {
            imageline($L, (int) round($pts[$k - 1][0] * $kx), (int) round($pts[$k - 1][1] * $ky), (int) round($pts[$k][0] * $kx), (int) round($pts[$k][1] * $ky), $col);
        }
    }
    imagealphablending($im, true);
    imagecopyresampled($im, $L, 0, 0, 0, 0, $W, $H, $W * $S, $H * $S);
}
/** Fond uni ou dégradé vertical sur toute la carte. */
function cm_fond_uni($im, Closure $teinte): void {
    $W = imagesx($im); $H = imagesy($im);
    for ($j = 0; $j < $H; $j++) imageline($im, 0, $j, $W - 1, $j, c7_int($teinte($j / max(1, $H - 1))));
}
const CM_VERT = [0, 122, 61]; const CM_ROUGE = [206, 17, 38]; const CM_JAUNE = [252, 209, 22];
/** Drapeau camerounais (mm), centre et angle. */
function cm_drapeau($im, float $cx, float $cy, float $w, float $h, float $deg): void {
    $t = $w / 3; $x = $cx - $w / 2; $y = $cy - $h / 2;
    $r = fn(float $a, float $b, float $l, float $hh) => cm_rot([[$a, $b], [$a + $l, $b], [$a + $l, $b + $hh], [$a, $b + $hh]], $cx, $cy, $deg);
    cm_ombre($im, $r($x, $y, $w, $h), 0.2, 0.3, 0.30);
    cm_forme($im, [$r($x, $y, $t, $h)], CM_VERT);
    cm_forme($im, [$r($x + $t, $y, $t, $h)], CM_ROUGE);
    cm_forme($im, [$r($x + 2 * $t, $y, $t, $h)], CM_JAUNE);
    $e = [];
    for ($i = 0; $i < 10; $i++) { $a = -M_PI / 2 + $i * M_PI / 5; $rr = ($i % 2 ? 0.4 : 1) * $h * 0.2; $e[] = [$cx + $rr * cos($a), $cy + $rr * sin($a)]; }
    cm_forme($im, [cm_rot($e, $cx, $cy, $deg)], CM_JAUNE);
}
/** Triangle drapeau dans le coin haut droit (côté $a mm). */
function cm_drapeau_coin($im, float $a, ?float $x = null, float $y = 0): void {
    $x ??= CM_W - $a; $k = $a / 70;
    $p = fn(array $l) => array_map(fn($q) => [$x + $q[0] * $k, $y + $q[1] * $k], $l);
    cm_forme($im, [$p([[0, 0], [70, 0], [70, 70]])], CM_JAUNE);
    cm_forme($im, [$p([[0, 0], [24, 0], [70, 46], [70, 70]])], CM_VERT);
    cm_forme($im, [$p([[24, 0], [47, 0], [70, 23], [70, 46]])], CM_ROUGE);
}
/** Bande tricolore (verticale : vert en haut ; horizontale : vert à gauche). */
function cm_tricolore($im, float $x, float $y, float $w, float $h, bool $vertical): void {
    foreach ([CM_VERT, CM_ROUGE, CM_JAUNE] as $k => $c) {
        cm_forme($im, [$vertical ? cm_rrect($x, $y + $k * $h / 3, $w, $h / 3 + 0.05, 0) : cm_rrect($x + $k * $w / 3, $y, $w / 3 + 0.05, $h, 0)], $c);
    }
}
/** Médaillon blanc (fond du logo) avec ombre. */
function cm_medaillon($im, float $cx, float $cy, float $r): void {
    cm_ombre($im, cm_cercle($cx, $cy, $r), 0.2, 0.35, 0.35);
    cm_forme($im, [cm_cercle($cx, $cy, $r)], [255, 255, 255]);
}
/** Cadre blanc arrondi avec ombre (photo). */
function cm_cadre_blanc($im, float $x, float $y, float $w, float $h, float $r, float $op = 0.24): void {
    cm_ombre($im, cm_rrect($x, $y, $w, $h, $r), 0.3, 0.5, $op);
    cm_forme($im, [cm_rrect($x, $y, $w, $h, $r)], [255, 255, 255]);
}
// Bandeau incurvé du modèle 1 (bords haut et bas, en mm).
function cm1_bandeau($im, array $P, float $dy): void {
    $haut = cm_quad([0, 13.4 + $dy], [42.8, 10.2 + $dy], [CM_W, 13.4 + $dy]);
    $bas = cm_quad([CM_W, 18.2 + $dy], [42.8, 15.0 + $dy], [0, 18.2 + $dy]);
    cm_forme($im, [array_merge($haut, $bas)], cm_lin(0, 0, CM_W, 0, [[0, $P['fonce']], [0.5, $P['moyen']], [1, $P['fonce']]]));
    cm_forme($im, [cm_trait(cm_quad([0, 13.0 + $dy], [42.8, 9.8 + $dy], [CM_W, 13.0 + $dy]), 0.3)], $P['accent']);
    cm_forme($im, [cm_trait(cm_quad([0, 18.6 + $dy], [42.8, 15.4 + $dy], [CM_W, 18.6 + $dy]), 0.3)], $P['accent']);
}
// Panneau latéral du modèle 3.
function cm3_panneau($im, array $P): void {
    cm_forme($im, [cm_rrect(0, 0, 26.2, CM_H, 0)], cm_lin(0, 0, 4.7, 26.6, [[0, $P['moyen']], [1, $P['fonce']]]));
    foreach ([16, 20, 24] as $r) {
        $arc = array_values(array_filter(cm_cercle(4, 52, $r, 160), fn($p) => $p[0] <= 26.2 && $p[1] <= CM_H && $p[0] >= 0));
        usort($arc, fn($a, $b) => atan2($a[1] - 52, $a[0] - 4) <=> atan2($b[1] - 52, $b[0] - 4));
        if (count($arc) > 1) cm_forme($im, [cm_trait($arc, 0.2)], [255, 255, 255], 0.12);
    }
    cm_forme($im, [cm_trait(cm_quad([26.2, 0], [30, 27], [26.2, CM_H]), 0.6)], $P['accent']);

}
// Fond guilloché du modèle 4 (rosace centrée en ($rx,$ry)).
function cm4_guilloche($im, array $P, float $rx, float $ry): void {
    $ondes = [];
    for ($k = 0; $k < 34; $k++) {
        $l = [];
        for ($u = 0; $u <= CM_W + 0.6; $u += 0.6) $l[] = [$u, 0.8 + $k * 1.6 + 0.6 * sin($u / 3.8 + $k * 0.7)];
        $ondes[] = $l;
    }
    cm_lignes($im, $ondes, $P['base'], 0.22, 0.08);
    $ros = [];
    for ($k = 0; $k < 48; $k++) {
        $a = deg2rad($k * 3.75); $l = [];
        for ($t = 0; $t <= 2 * M_PI + 0.01; $t += M_PI / 60) {
            $ex = 15 * cos($t); $ey = 5.2 * sin($t);
            $l[] = [$rx + $ex * cos($a) - $ey * sin($a), $ry + $ex * sin($a) + $ey * cos($a)];
        }
        $ros[] = $l;
    }
    cm_lignes($im, $ros, $P['accent'], 0.35, 0.07);

}
// Vague du modèle 5 (en-tête) ; $k = échelle verticale.
function cm5_vague($im, array $P, float $k): void {
    $y = fn(float $v) => $v * $k;
    $bord = array_merge(cm_cub([CM_W, $y(15)], [70, $y(21.5)], [52, $y(12)], [38, $y(17.5)]), cm_cub([38, $y(17.5)], [25, $y(22.5)], [12, $y(20.5)], [0, $y(17.5)]));
    cm_forme($im, [array_merge([[0, 0], [CM_W, 0]], $bord)], cm_lin(0, 0, CM_W, 34.2 * $k, [[0, $P['fonce']], [0.65, $P['moyen']], [1, $P['accent']]]));
    $l1 = array_merge(cm_cub([0, $y(19.2)], [12, $y(22.2)], [25, $y(24.2)], [38, $y(19.2)]), cm_cub([38, $y(19.2)], [52, $y(13.7)], [70, $y(23.2)], [CM_W, $y(16.7)]));
    cm_forme($im, [cm_trait($l1, 0.5)], $P['accent'], 0.55);
    cm_forme($im, [cm_trait(array_map(fn($p) => [$p[0], $p[1] + 1.4 * $k], $l1), 0.3)], $P['clair']);
}

/** Fond d'une face (JPEG en cache). */
function cm_fond(int $m, string $face, array $etab, array $P, float $cW, float $cH, array $dec = []): string {
    [$W, $H] = c7_px($cW, $cH);
    $logo = c7_logo($etab);
    $dec = array_intersect_key($dec, CM_DECOR[$m][$face] ?? []);   // seuls les réglages des décors changent le fond
    return c7_cache('cm_fond', [CM_VERSION, $m, $face, $W, $H, $P, $logo, $logo ? filemtime($logo) : 0, $dec], function (string $dest) use ($m, $face, $W, $H, $P, $logo, $dec) {
        $im = imagecreatetruecolor($W, $H);
        // Décor rattaché à un bloc : transformation du bloc, ou null s'il est masqué.
        $T = fn(string $id): ?CmTf => !empty($dec[$id]['masque']) ? null : CmTf::de(CM_DECOR[$m][$face][$id], $dec[$id] ?? []);
        $fili = function (float $cx, float $cy, float $w, float $h, float $op) use ($im, $logo, $T) {
            if (!($t = $T('filigrane'))) return;
            [$x, $y] = $t->p($cx, $cy);
            cm_filigrane($im, $logo, $x, $y, $t->l($w), $t->l($h), $op);
        };
        $medaillon = function (float $cx, float $cy, float $r) use ($im, $T) {
            if ($t = $T('logo')) cm_medaillon($im, ...[...$t->p($cx, $cy), $t->l($r)]);
        };
        $cadre = function (float $x, float $y, float $w, float $h, float $r, float $op = 0.24) use ($im, $T) {
            if ($t = $T('photo')) cm_cadre_blanc($im, ...[...$t->p($x, $y), $t->l($w), $t->l($h), $t->l($r), $op]);
        };
        $tricolore = function (float $x, float $y, float $w, float $h, bool $v) use ($im, $T) {
            if ($t = $T('drapeau')) cm_tricolore($im, ...[...$t->p($x, $y), $t->l($w), $t->l($h), $v]);
        };
        $drapeaux = function (float $dy) use ($im, $T) {
            if ($t = $T('drapeau_g')) cm_drapeau($im, ...[...$t->p(4.5, 13.9 + $dy), $t->l(4.6), $t->l(3.0), -4]);
            if ($t = $T('drapeau_d')) cm_drapeau($im, ...[...$t->p(CM_W - 4.5, 13.9 + $dy), $t->l(4.6), $t->l(3.0), 4]);
        };
        $coin = function () use ($im, $T) {
            if ($t = $T('drapeau')) cm_drapeau_coin($im, $t->l(7), ...$t->p(CM_W - 7, 0));
        };
        // Pastille / filet sous un titre : rectangle arrondi (dégradé éventuel) qui suit son bloc.
        $pastille = function (string $id, float $x, float $y, float $w, float $h, float $r, array $couleur) use ($im, $T) {
            if (!($t = $T($id))) return;
            [$X, $Y] = $t->p($x, $y);
            if (($couleur[0] ?? null) === 'lin') { [$a] = $t->p($couleur[1], 0); [$b] = $t->p($couleur[3], 0); $couleur = cm_lin($a, 0, $b, 0, $couleur[5]); }
            cm_forme($im, [cm_rrect($X, $Y, $t->l($w), $t->l($h), $t->l($r))], $couleur);
        };
        $blanc = fn() => cm_fond_uni($im, fn($t) => [255, 255, 255]);
        $nacre = fn() => cm_fond_uni($im, fn($t) => $t < 0.55 ? [255, 255, 255] : c7_mix([255, 255, 255], $P['tres'], ($t - 0.55) / 0.45));
        $r = $face === 'recto';
        switch ($m) {
            case 1:
                $nacre();
                $r ? $fili(66, 34, 30, 33, 0.08) : $fili(42.8, 32, 40, 34, 0.07);
                cm1_bandeau($im, $P, $r ? 0 : -8.2);
                $drapeaux($r ? 0 : -8.2);
                if ($r) $cadre(3.6, 22.8, 19.8, 26.2, 2.4);
                break;
            case 2:
                $blanc();
                $hB = $r ? 15 : 12;
                cm_forme($im, [cm_rrect(0, 0, CM_W, $hB, 0)], cm_lin(0, 0, CM_W * 0.35, $hB * 2.2, [[0, $P['moyen']], [1, $P['fonce']]]));
                cm_rayures($im, 0, 0, CM_W, $hB);
                cm_forme($im, [cm_rrect(0, 51.2, CM_W, 2.8, 0)], cm_lin(0, 0, CM_W, 0, [[0, $P['fonce']], [1, $P['moyen']]]));
                $tricolore(0, 0, 1.2, CM_H, true);
                $r ? $medaillon(42.8, 8.2, 6.0) : $medaillon(8.8, 6.0, 4.8);
                $pastille('titre', 20, $r ? 20.0 : 13.4, 47, 2.6, 1.3, $P['accent']);
                if ($r && ($t = $T('photo'))) cm_ombre($im, cm_rrect(...[...$t->p(3.4, 23.6), $t->l(19.6), $t->l(25.6), $t->l(1.2)]), 0.25, 0.4, 0.12);
                break;
            case 3:
                $blanc();
                cm3_panneau($im, $P);
                $coin();
                if ($r) { $medaillon(13.1, 7.1, 5.5); $cadre(4.2, 14.0, 17.8, 23.6, 1.6, 0.35); }
                else $medaillon(13.1, 9.0, 6.2);
                $pastille($r ? 'nom_ecole' : 'titre', 30, $r ? 15.6 : 11.6, 51.6, 0.4, 0, cm_lin(30, 0, 81.6, 0, [[0, $P['accent']], [1, [255, 255, 255]]]));
                break;
            case 4:
                cm_fond_uni($im, fn($t) => $P['tres']);
                cm4_guilloche($im, $P, 75.6, 44.6);
                $tricolore(0, 0, CM_W, 1.0, false);
                if ($r) $medaillon(42.8, 7.4, 5.6);
                else $fili(34, 32, 34, 30, 0.06);
                break;
            case 5:
                $blanc();
                $r ? $fili(52.6, 38, 26, 26, 0.06) : $fili(36, 33, 34, 30, 0.06);
                cm5_vague($im, $P, $r ? 1.0 : 0.55);
                if ($r) { $medaillon(42.8, 5.6, 5.4); $cadre(4.0, 16.8, 19.6, 26.2, 2.2, 0.30); $tricolore(38.8, 15.0, 8, 0.6, false); }
                else $tricolore(38.8, 51.4, 8, 0.6, false);
                break;
        }
        imagejpeg($im, $dest, 93);
    }, 'jpg');
}

// ── Texte et éléments vectoriels ─────────────────────────────────────
function cm_couleur_texte(FPDF $pdf, array $c): void { $pdf->SetTextColor((int) round($c[0]), (int) round($c[1]), (int) round($c[2])); }

/**
 * Écrit un texte (ligne de base en mm du repère). Options : style, famille,
 * align (L|C|R), max (largeur maxi en mm, réduit la taille), min (pt).
 * Renvoie la largeur posée en mm du repère.
 */
function cm_texte(CmCarte $c, float $x, float $yb, string $t, float $pt, array $rgb, array $op = []): float {
    if ($t === '') return 0;
    if ($c->coul) $rgb = $c->coul;
    $pdf = $c->pdf; $fam = $op['famille'] ?? 'Helvetica'; $st = $op['style'] ?? '';
    $taille = $pt * $c->s;
    $pdf->SetFont($fam, $st, $taille);
    $w = $pdf->GetStringWidth(pdf_u($t));
    if (isset($op['max']) && $w > $op['max'] * $c->sx && $w > 0) {
        $taille = max(($op['min'] ?? 2.6) * $c->s, $taille * $op['max'] * $c->sx / $w);
        $pdf->SetFont($fam, $st, $taille);
        $w = $pdf->GetStringWidth(pdf_u($t));
    }
    $X = $c->X($x);
    $al = $op['align'] ?? 'L';
    if ($al === 'C') $X -= $w / 2; elseif ($al === 'R') $X -= $w;
    if (isset($op['ombre'])) { cm_couleur_texte($pdf, $op['ombre']); $pdf->Text($X + 0.25 * $c->s, $c->Y($yb) + 0.25 * $c->s, pdf_u($t)); }
    cm_couleur_texte($pdf, $rgb);
    $pdf->Text($X, $c->Y($yb), pdf_u($t));
    return $w / $c->sx;
}

/** Écriture cursive ajustée à une largeur maxi (mm). */
function cm_script(CmCarte $c, string $t, float $x, float $yb, float $corps, array $rgb, string $align = 'L', ?float $max = null): float {
    if ($c->coul) $rgb = $c->coul;
    $img = c7_script_png($t, $rgb);
    if ($img !== null) { [, $ratio, $asc] = $img; $w = $corps / max(0.3, $asc) * 0.92 * $ratio; }
    else { $c->pdf->SetFont('Times', 'BI', $corps / 0.3528 * 0.95); $w = $c->pdf->GetStringWidth(pdf_u($t)) / $c->s; }
    if ($max !== null && $w > $max) { $corps *= $max / $w; $w = $max; }
    return c7_script($c->pdf, $t, $c->X($x), $c->Y($yb), $corps * $c->s, $rgb, $align) / $c->sx;
}

/** En-tête officiel FR | (logo) | EN. */
function cm_entete(CmCarte $c, array $etab, float $x0, float $x1, float $top, float $logoW, array $rgb, bool $logo = true, float $pt = 4.25): void {
    $colW = ($x1 - $x0 - $logoW) / 2;
    $xFr = $x0; $xEn = $x0 + $colW + $logoW;
    if (bulletin_en()) [$xFr, $xEn] = [$xEn, $xFr];
    foreach ([[$xFr, ['REPUBLIQUE DU CAMEROUN', 'Paix - Travail - Patrie', $etab['region_fr'] ?? '', $etab['departement_fr'] ?? '', $etab['arrondissement_fr'] ?? '']],
              [$xEn, ['REPUBLIC OF CAMEROON', 'Peace - Work - Fatherland', $etab['region_en'] ?? '', $etab['division_en'] ?? '', $etab['subdivision_en'] ?? '']]] as [$bx, $lignes]) {
        $yb = $top + 1.5;
        foreach ($lignes as $n => $t) {
            $t = trim((string) $t);
            if ($t === '') continue;
            cm_texte($c, $bx + $colW / 2, $yb, $n === 1 ? $t : mb_strtoupper($t), $n === 1 ? $pt * 0.95 : $pt, $rgb,
                ['style' => $n === 1 ? 'I' : 'B', 'align' => 'C', 'max' => $colW, 'min' => 2.4]);
            $yb += 1.9;
        }
    }
    if ($logo) cm_logo($c, $etab, $x0 + $colW + $logoW / 2, $top + 4.9, $logoW * 0.9, 10.4);
}

/** Logo de l'école centré en (cx, cy), dans une boîte maxi (mm). */
function cm_logo(CmCarte $c, array $etab, float $cx, float $cy, float $mw, float $mh): void {
    $logo = c7_logo($etab);
    $dim = $logo ? @getimagesize($logo) : false;
    if (!$dim || $dim[0] <= 0 || $dim[1] <= 0) return;
    $r = min($mw * $c->sx / $dim[0], $mh * $c->sy / $dim[1]);
    $w = $dim[0] * $r; $h = $dim[1] * $r;
    try { $c->pdf->Image($logo, $c->X($cx) - $w / 2, $c->Y($cy) - $h / 2, $w, $h); } catch (Throwable $e) { /* logo illisible : ignoré */ }
}

function cm_photo(CmCarte $c, array $el, float $x, float $y, float $w, float $h, float $rayon): void {
    $W = $w * $c->sx; $H = $h * $c->sy;
    $c->pdf->Image(c7_photo_arrondie(carte_photo_path($el), $W / $H, $rayon / max(0.1, $w)), $c->X($x), $c->Y($y), $W, $H, 'PNG');
}

/** Photo pâle teintée (sécurité, verso ou modèle 4). */
function cm_photo_pale(CmCarte $c, array $el, float $x, float $y, float $w, float $h): void {
    $src = carte_photo_path($el); $teinte = $c->P['moyen'];
    $f = c7_cache('cm_pale', [CM_VERSION, $src, @filemtime($src), @filesize($src), $teinte], function (string $dest) use ($src, $teinte) {
        $im = @imagecreatefromstring((string) @file_get_contents($src));
        $W = 150; $H = 200; $out = imagecreatetruecolor($W, $H);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        if ($im) {
            $sw = imagesx($im); $sh = imagesy($im);
            if ($sw / $sh > 0.75) { $cw = (int) round($sh * 0.75); $imx = (int) (($sw - $cw) / 2); imagecopyresampled($out, $im, 0, 0, $imx, 0, $W, $H, $cw, $sh); }
            else { $ch = (int) round($sw / 0.75); imagecopyresampled($out, $im, 0, 0, 0, 0, $W, $H, $sw, $ch); }
        }
        $clair = c7_mix($teinte, [255, 255, 255], 0.9);
        for ($j = 0; $j < $H; $j++) for ($i = 0; $i < $W; $i++) {
            $v = imagecolorat($out, $i, $j);
            $g = (0.3 * (($v >> 16) & 0xFF) + 0.59 * (($v >> 8) & 0xFF) + 0.11 * ($v & 0xFF)) / 255;
            imagesetpixel($out, $i, $j, c7_int(c7_mix(c7_mix($teinte, $clair, $g), [255, 255, 255], 0.62)));
        }
        imagejpeg($out, $dest, 90);
    }, 'jpg');
    $c->pdf->Image($f, $c->X($x), $c->Y($y), $w * $c->sx, $h * $c->sy, 'JPG');
}

/** QR de vérification : $style = equerres | tuile | bord | cadre. */
function cm_qr(CmCarte $c, array $el, array $annee, float $qx, float $qy, float $q, string $style): void {
    $pdf = $c->pdf; $P = $c->P; $s = $c->s;
    $Q = $q * $s; $X = $c->X($qx + $q / 2) - $Q / 2; $Y = $c->Y($qy + $q / 2) - $Q / 2;
    $pad = 0.7 * $s;
    $pdf->SetLineWidth(0.25 * $s);
    if ($style === 'tuile') {
        $pdf->SetFillColor(205, 210, 222);
        $pdf->RoundedRect($X - $pad + 0.35 * $s, $Y - $pad + 0.5 * $s, $Q + 2 * $pad, $Q + 2 * $pad, 1.1 * $s, 'F');
    }
    $pdf->SetFillColor(255, 255, 255);
    if ($style === 'bord' || $style === 'cadre') {
        $bc = $style === 'bord' ? c7_mix($P['clair'], $P['moyen'], 0.25) : $P['moyen'];
        $pdf->SetDrawColor($bc[0], $bc[1], $bc[2]);
        $pdf->SetLineWidth(($style === 'bord' ? 0.35 : 0.2) * $s);
        $style === 'bord' ? $pdf->RoundedRect($X - $pad, $Y - $pad, $Q + 2 * $pad, $Q + 2 * $pad, 0.9 * $s, 'FD')
                          : $pdf->Rect($X - $pad, $Y - $pad, $Q + 2 * $pad, $Q + 2 * $pad, 'FD');
    } else {
        $pdf->RoundedRect($X - $pad, $Y - $pad, $Q + 2 * $pad, $Q + 2 * $pad, ($style === 'tuile' ? 1.1 : 0.3) * $s, 'F');
    }
    $tmp = carte_qr_tmp($el, $annee);
    $pdf->Image($tmp, $X, $Y, $Q, $Q, 'PNG');   // supprimé en fin de requête (carte_qr_tmp)
    if ($style === 'equerres') {
        $pdf->SetDrawColor($P['moyen'][0], $P['moyen'][1], $P['moyen'][2]);
        $pdf->SetLineWidth(0.5 * $s);
        $o = $pad + 0.5 * $s; $e = $Q * 0.22;
        $pdf->Line($X + $Q + $o, $Y + $Q + $o - $e, $X + $Q + $o, $Y + $Q + $o);
        $pdf->Line($X + $Q + $o - $e, $Y + $Q + $o, $X + $Q + $o, $Y + $Q + $o);
        $pdf->Line($X - $o, $Y - $o + $e, $X - $o, $Y - $o);
        $pdf->Line($X - $o, $Y - $o, $X - $o + $e, $Y - $o);
    }
    $pdf->SetLineWidth(0.2);
}

/** Bloc signature : date (option), titre du chef FR/EN, signature numérique (option). */
function cm_bloc_signature(CmCarte $c, array $etab, array $annee, float $x, float $y, float $w, float $h, bool $date): void {
    $encre = [28, 30, 40]; $gris = [98, 104, 120]; $cx = $x + $w / 2; $yy = $y;
    if ($date && ($d = cm_date($c->o, $annee))) {
        [$d1, $d2] = cm_lab($d[0], $d[1]);
        cm_texte($c, $cx, $yy + 1.3, $d1, 3.6, $encre, ['style' => 'B', 'align' => 'C', 'max' => $w, 'min' => 2.4]);
        cm_texte($c, $cx, $yy + 2.8, $d2, 3.3, $gris, ['style' => 'I', 'align' => 'C', 'max' => $w, 'min' => 2.3]);
        $yy += 3.6;
    }
    [$tfr, $ten] = cm_titre($c->o, $etab);
    [$t1, $t2] = cm_lab($c->t('fr', $tfr), $c->t('en', $ten));
    cm_texte($c, $cx, $yy + 1.7, $t1, 4.6, $c->P['fonce'], ['style' => 'B', 'align' => 'C', 'max' => $w, 'min' => 2.6]);
    cm_texte($c, $cx, $yy + 3.3, $t2, 3.8, $gris, ['style' => 'I', 'align' => 'C', 'max' => $w, 'min' => 2.4]);
    $yy += 3.8;
    if ($c->o['sig_image']) {
        $sw = min($w, 14); $sh = max(3, $y + $h - $yy);
        $X = $c->X($cx - $sw / 2); $Y = $c->Y($yy);
        $cW = CM_W * $c->bsx; $cH = CM_H * $c->bsy;   // repère de la carte entière (le bloc a pu être déplacé)
        pdf_signature_appliquer($c->pdf, 'carte_n' . $c->m . ($c->face === 'verso' ? '_verso' : ''), 'chef_etablissement', $c->bx, $c->by, $cW, $cH, [
            'x_pct' => ($X - $c->bx) / $cW * 100, 'y_pct' => ($Y - $c->by) / $cH * 100,
            'w_pct' => $sw * $c->sx / $cW * 100, 'h_pct' => $sh * $c->sy / $cH * 100,
        ]);
    }
}

/**
 * Colonne de droite : QR et/ou bloc signature selon les réglages, chacun
 * dans son bloc (déplaçable dans le concepteur).
 * Renvoie false si la colonne reste vide sur cette face.
 */
function cm_colonne(CmCarte $c, array $el, array $etab, array $annee, float $x0, float $y0, float $x1, float $y1, string $styleQr): bool {
    $pl = cm_places($c->o);
    $qr = $pl['qr'] === $c->face; $sig = $pl['sig'] === $c->face; $date = $pl['date'] === $c->face;
    if (!$qr && !$sig && !$date) return false;
    $w = $x1 - $x0; $q = min($w - 1.6, 13.6);
    $hs = $date ? 13.2 : 10.4;
    if ($qr && $sig) $q = max(9.0, min($q, $y1 - $y0 - $hs - 3.4));   // QR réduit si la colonne est courte
    $qx = $x0 + ($w - $q) / 2;
    $signature = fn(float $ys, float $hh) => $c->bloc('signature', [$x0, $ys, $w, $hh], fn() => cm_bloc_signature($c, $etab, $annee, $x0, $ys, $w, $hh, $date));
    if ($qr) {
        $qy = $pl['qr_haut'] ? $y0 + 0.8 : $y1 - $q - 0.8;
        $c->bloc('qr', [$qx - 1.2, $qy - 1.2, $q + 2.4, $q + 2.4], fn() => cm_qr($c, $el, $annee, $qx, $qy, $q, $styleQr));
        if ($sig) {
            $pl['qr_haut'] ? $signature(max($y1 - $hs, $qy + $q + 2.4), $hs) : $signature(min($y0, $qy - $hs - 1.6), $hs);
        } elseif ($date && ($d = cm_date($c->o, $annee))) {
            $yd = $pl['qr_haut'] ? $qy + $q + 2.6 : $qy - 3.2;
            $c->bloc('date', [$x0, $yd - 1.5, $w, 3.4], function () use ($c, $d, $x0, $w, $yd) {
                [$d1, $d2] = cm_lab($c->t('fr', $d[0]), $c->t('en', $d[1]));
                cm_texte($c, $x0 + $w / 2, $yd, $d1, 3.6, [28, 30, 40], ['style' => 'B', 'align' => 'C', 'max' => $w, 'min' => 2.4]);
                cm_texte($c, $x0 + $w / 2, $yd + 1.5, $d2, 3.3, [98, 104, 120], ['style' => 'I', 'align' => 'C', 'max' => $w, 'min' => 2.3]);
            });
        }
    } else {
        $h = min($y1 - $y0, $sig ? 16 : 4);
        $signature($y1 - $h, $h);
    }
    return true;
}

/** Données de l'élève affichées sur le recto. */
function cm_valeurs(array $el): array {
    return [
        'nom'    => trim(mb_strtoupper((string) $el['nom']) . ' ' . ($el['prenom'] ?? '')),
        'ne'     => !empty($el['date_naiss']) ? date('d/m/Y', strtotime($el['date_naiss'])) : '—',
        'a'      => trim((string) ($el['lieu_naiss'] ?? '')) ?: '—',
        'classe' => trim((string) ($el['classe'] ?? '')) ?: '—',
        'niu'    => niu_eleve($el) ?: '—',
    ];
}
function cm_nom_ecole(array $etab): string {
    return mb_strtoupper(trim((string) (bulletin_en() && !empty($etab['nom_en']) ? $etab['nom_en'] : ($etab['nom_fr'] ?? APP_NOM))));
}
function cm_coordonnees(array $etab): string {
    $bp = trim((string) ($etab['boite_postale'] ?? '')); $ville = trim((string) ($etab['ville'] ?? '')); $tel = trim((string) ($etab['telephone'] ?? ''));
    $l = [];
    if ($bp !== '') $l[] = 'B.P. ' . $bp . ($ville !== '' && stripos($bp, $ville) === false ? ' ' . $ville : '');
    elseif ($ville !== '') $l[] = $ville;
    if ($tel !== '') $l[] = bt('Tél. ', 'Tel. ') . $tel;
    return implode('  ·  ', $l);
}
function cm_annee(array $annee): string { return str_replace('/', '-', (string) ($annee['libelle'] ?? '')); }

// Champ « Libellé : valeur » + légende italique (modèles 1 et 3).
function cm_champ(CmCarte $c, float $x, float $top, string $fr, string $en, string $val, float $xmax): void {
    [$p, $l] = cm_lab($c->t('fr', $fr), $c->t('en', $en));
    $wl = cm_texte($c, $x, $top + 2.3, $p . (bulletin_en() ? ':' : ' :'), 5.1, [58, 64, 82]);
    cm_texte($c, $x + $wl + 0.9, $top + 2.3, $val, 7.1, $c->P['fonce'], ['style' => 'B', 'max' => $xmax - $x - $wl - 0.9, 'min' => 4]);
    cm_texte($c, $x + 0.2, $top + 4.0, $l, 4.25, [122, 128, 147], ['style' => 'I']);
}
// Libellé en petites capitales au-dessus de la valeur (modèle 2).
function cm_champ_caps(CmCarte $c, float $x, float $top, string $fr, string $en, string $val, float $xmax): void {
    cm_texte($c, $x, $top + 1.1, mb_strtoupper(cm_bi($c->t('fr', $fr), $c->t('en', $en))), 3.5, $c->P['moyen'], ['style' => 'B', 'max' => $xmax - $x, 'min' => 2.5]);
    cm_texte($c, $x, $top + 3.9, $val, 7.1, [28, 34, 51], ['style' => 'B', 'max' => $xmax - $x, 'min' => 4]);
}
// Libellé gras / italique puis valeur, filet dessous (modèle 4).
function cm_champ_regle(CmCarte $c, float $x, float $top, string $fr, string $en, string $val, float $xmax): void {
    [$p, $l] = cm_lab($c->t('fr', $fr), $c->t('en', $en));
    $w = cm_texte($c, $x, $top + 1.6, $p, 4.0, [89, 96, 117], ['style' => 'B']);
    cm_texte($c, $x + $w + 0.6, $top + 1.6, '/ ' . $l, 4.0, [89, 96, 117], ['style' => 'I']);
    cm_texte($c, $x, $top + 4.3, $val, 6.8, [20, 26, 43], ['style' => 'B', 'max' => $xmax - $x, 'min' => 4]);
    $k = $c->P['clair'];
    $c->pdf->SetDrawColor($k[0], $k[1], $k[2]); $c->pdf->SetLineWidth(0.15 * $c->s);
    $c->pdf->Line($c->X($x), $c->Y($top + 5.4), $c->X($xmax), $c->Y($top + 5.4));
}
// Barre d'accent à gauche, libellé puis valeur (modèle 5).
function cm_champ_barre(CmCarte $c, float $x, float $top, string $fr, string $en, string $val, float $xmax): void {
    $a = $c->P['accent'];
    $c->pdf->SetFillColor($a[0], $a[1], $a[2]);
    $c->pdf->Rect($c->X($x), $c->Y($top), 0.4 * $c->sx, 4.8 * $c->sy, 'F');
    [$p, $l] = cm_lab($c->t('fr', $fr), $c->t('en', $en));
    $w = cm_texte($c, $x + 1.2, $top + 1.4, $p, 4.0, [90, 96, 117], ['style' => 'B']);
    cm_texte($c, $x + 1.8 + $w, $top + 1.4, '/ ' . $l, 4.0, [90, 96, 117], ['style' => 'I']);
    cm_texte($c, $x + 1.2, $top + 4.2, $val, 6.5, [24, 32, 51], ['style' => 'B', 'max' => $xmax - $x - 1.2, 'min' => 4]);
}
/** Un champ dans son bloc (id c_nom, c_ne…), hauteur $h. */
function cm_champ_bloc(CmCarte $c, string $id, string $style, float $x, float $top, string $fr, string $en, string $val, float $xmax, float $h = 5.0): void {
    $c->bloc($id, [$x, $top, $xmax - $x, $h], fn() => ('cm_champ' . $style)($c, $x, $top, $fr, $en, $val, $xmax));
}

/** Nouvelle face : contexte, fond (décors suivant leurs blocs), blocs de décor notés pour le concepteur. */
function cm_face(int $m, string $face, FPDF $pdf, array $etab, float $x, float $y, float $cW, float $cH): CmCarte {
    $o = cm_options(); $P = cm_palette($etab, $o);
    $c = new CmCarte($pdf, $x, $y, $cW / CM_W, $cH / CM_H, min($cW / CM_W, $cH / CM_H), $P, $o, $m, $face);
    $pdf->Image(cm_fond($m, $face, $etab, $P, $cW, $cH, $c->d['blocs']), $x, $y, $cW, $cH, 'JPG');
    foreach (CM_DECOR[$m][$face] ?? [] as $id => $bb) cm_plan($face, $id, $bb);
    return $c;
}

/** Libellés « Carte d'identité scolaire » du bloc en cours, [principal, secondaire]. */
function cm_titres(CmCarte $c, string $fr = 'Carte d\'Identité Scolaire', string $en = 'School Identity Card'): array {
    return cm_lab($c->t('fr', $fr), $c->t('en', $en));
}

// ════════════════════════════════════════════════════════════════════
// RECTOS
// ════════════════════════════════════════════════════════════════════
function cm_recto(int $m, FPDF $pdf, array $el, array $etab, array $annee, float $x, float $y, float $cW, float $cH): void {
    $c = cm_face($m, 'recto', $pdf, $etab, $x, $y, $cW, $cH);
    $P = $c->P; $o = $c->o; $D = CM_DECOR[$m]['recto'];
    if (pdf_tampon_actif()) pdf_tampon_authentique($pdf, $x + $cW / 2, $y + $cH / 2, $cW * 0.85);
    $v = cm_valeurs($el); $an = cm_annee($annee); $nom = cm_nom_ecole($etab);
    $pl = cm_places($o);
    $col = $pl['qr'] === 'recto' || $pl['sig'] === 'recto' || $pl['date'] === 'recto';
    $ecole = fn(array $bb, float $xx, float $yb, float $pt, array $rgb, array $op) => $c->bloc('nom_ecole', $bb, fn() => cm_texte($c, $xx, $yb, $c->t('texte', $nom), $pt, $rgb, $op));

    switch ($m) {
        case 1:   // Officiel illustré
            $c->bloc('entete', [1.8, 1.4, 82, 10.2], fn() => cm_entete($c, $etab, 1.8, 83.8, 1.4, 12, [38, 43, 58], false));
            $c->bloc('logo', [37.4, 1.1, 10.8, 10.4], fn() => cm_logo($c, $etab, 42.8, 6.3, 10.8, 10.4));
            $ecole([8.8, 12.5, 68, 3.3], 42.8, 15.2, 7.65, [255, 255, 255], ['style' => 'B', 'align' => 'C', 'max' => 68, 'min' => 4]);
            $xm = $col ? 66.2 : 82;
            $c->bloc('titre', [4.0, 19.3, 58, 2.8], function () use ($c, $P) {
                [$tc1, $tc2] = cm_titres($c);
                $w1 = cm_script($c, $tc1 . ' · ', 4.0, 21.4, 2.5, $P['fonce'], 'L', 40);
                cm_script($c, $tc2, 4.0 + $w1, 21.4, 2.5, [107, 112, 128], 'L', 62 - $w1 - 4);
            });
            if ($an !== '') $c->bloc('annee', [64.4, 18.5, 18, 3.8], fn() => cm_texte($c, 82.4, 21.6, $c->t('texte', $an), 9.0, $P['accent'], ['famille' => 'Times', 'style' => 'BI', 'align' => 'R', 'max' => 18, 'ombre' => c7_mix($P['accent'], [0, 0, 0], 0.55)]));
            $c->bloc('photo', $D['photo'], fn() => cm_photo($c, $el, 4.2, 23.4, 18.6, 25.0, 2.0));
            cm_champ_bloc($c, 'c_nom', '', 26.2, 23.4, 'Nom', 'Name', $v['nom'], $xm);
            cm_champ_bloc($c, 'c_ne', '', 26.2, 29.4, 'Né(e) le', 'Born on', $v['ne'], 51);
            cm_champ_bloc($c, 'c_a', '', 52.0, 29.4, 'À', 'At', $v['a'], $xm);
            cm_champ_bloc($c, 'c_classe', '', 26.2, 35.4, 'Classe', 'Class', $v['classe'], $xm);
            cm_champ_bloc($c, 'c_id', '', 26.2, 41.4, 'Identifiant unique', 'Unique ID', $v['niu'], $xm);
            $c->bloc('lignes', [26.2, 28.2, $xm - 26.2, 12.6], function () use ($c, $P, $pdf, $xm) {
                $k = $c->coul ?? c7_mix($P['clair'], $P['moyen'], 0.25);
                $pdf->SetDrawColor($k[0], $k[1], $k[2]); $pdf->SetLineWidth(0.18 * $c->s);
                foreach ([28.5, 34.5, 40.5] as $yl) pdf_ligne_pointillee($pdf, $c->X(26.2), $c->Y($yl), $c->X($xm), $c->Y($yl), 0.5 * $c->s, 0.6 * $c->s);
            });
            cm_colonne($c, $el, $etab, $annee, 67.8, 23.4, 83.4, 51.8, 'equerres');
            break;

        case 2:   // Bandeau institutionnel
            $c->bloc('entete', [3.0, 1.0, 81, 10.4], fn() => cm_entete($c, $etab, 3.0, 84.0, 1.0, 13, [255, 255, 255], false));
            $c->bloc('logo', $D['logo'], fn() => cm_logo($c, $etab, 42.8, 8.2, 8.3, 8.3));
            $ecole([4.0, 15.9, 79, 3.3], 43.5, 18.8, 8.2, $P['fonce'], ['style' => 'B', 'align' => 'C', 'max' => 79, 'min' => 4]);
            $c->bloc('titre', $D['titre'], fn() => cm_texte($c, 43.5, 21.75, mb_strtoupper(cm_bi($c->t('fr', 'Carte d\'identité scolaire'), $c->t('en', 'School ID card'))), 4.0, [255, 255, 255], ['style' => 'B', 'align' => 'C', 'max' => 45, 'min' => 2.6]));
            $c->bloc('photo', $D['photo'], function () use ($c, $P, $pdf, $el) {
                $pdf->SetDrawColor($P['accent'][0], $P['accent'][1], $P['accent'][2]); $pdf->SetLineWidth(0.4 * $c->s);
                $pdf->SetFillColor(255, 255, 255);
                $pdf->RoundedRect($c->X(3.4), $c->Y(23.6), 19.6 * $c->sx, 25.6 * $c->sy, 1.2 * $c->s, 'FD');
                cm_photo($c, $el, 4.0, 24.2, 18.4, 24.4, 0.8);
            });
            $xm = $col ? 66.6 : 82;
            cm_champ_bloc($c, 'c_nom', '_caps', 25.2, 25.4, 'Nom et prénoms', 'Name', $v['nom'], $xm, 4.8);
            cm_champ_bloc($c, 'c_ne', '_caps', 25.2, 31.0, 'Né(e) le', 'Born on', $v['ne'], 46, 4.8);
            cm_champ_bloc($c, 'c_a', '_caps', 47.0, 31.0, 'À', 'At', $v['a'], $xm, 4.8);
            cm_champ_bloc($c, 'c_classe', '_caps', 25.2, 36.6, 'Classe', 'Class', $v['classe'], $xm, 4.8);
            cm_champ_bloc($c, 'c_id', '_caps', 25.2, 42.2, 'Identifiant unique', 'Unique ID', $v['niu'], $xm, 4.8);
            $c->bloc('annee', [3.4, 51.4, 62, 2.3], fn() => cm_texte($c, 3.4, 53.3, mb_strtoupper(cm_bi($c->t('fr', 'Année scolaire'), $c->t('en', 'School year'))) . ' ' . $an, 4.8, [255, 255, 255], ['style' => 'B', 'max' => 62]));
            cm_colonne($c, $el, $etab, $annee, 67.8, 23.4, 83.6, 52.2, 'tuile');
            break;

        case 3:   // Panneau latéral
            $c->bloc('logo', $D['logo'], fn() => cm_logo($c, $etab, 13.1, 7.1, 7.6, 7.6));
            $c->bloc('photo', $D['photo'], fn() => cm_photo($c, $el, 4.8, 14.6, 16.6, 22.4, 1.2));
            $c->bloc('annee', [1.1, 38.6, 24, 7.0], function () use ($c, $an) {
                cm_texte($c, 13.1, 40.2, mb_strtoupper(cm_bi($c->t('fr', 'Année'), $c->t('en', 'School year'))), 3.7, [235, 240, 250], ['align' => 'C', 'max' => 24]);
                cm_texte($c, 13.1, 44.8, $an, 10.8, [255, 255, 255], ['style' => 'B', 'align' => 'C', 'max' => 24]);
            });
            $c->bloc('titre', [1.1, 47.9, 24, 3.2], fn() => cm_script($c, cm_titres($c)[0], 13.1, 50.2, 2.3, [255, 255, 255], 'C', 24));
            $c->bloc('entete', [27.8, 1.4, 51.2, 9.6], fn() => cm_entete($c, $etab, 27.8, 79.0, 1.4, 0.8, [45, 51, 70], false, 3.9));
            $ecole($D['nom_ecole'], 55.7, 14.3, 7.9, $P['fonce'], ['style' => 'B', 'align' => 'C', 'max' => 54, 'min' => 4]);
            $xm = $col ? 67.0 : 82;
            cm_champ_bloc($c, 'c_nom', '', 29.0, 17.4, 'Nom', 'Name', $v['nom'], $xm);
            cm_champ_bloc($c, 'c_ne', '', 29.0, 23.6, 'Né(e) le', 'Born on', $v['ne'], 53);
            cm_champ_bloc($c, 'c_a', '', 54.0, 23.6, 'À', 'At', $v['a'], $xm);
            cm_champ_bloc($c, 'c_classe', '', 29.0, 29.8, 'Classe', 'Class', $v['classe'], $xm);
            cm_champ_bloc($c, 'c_id', '', 29.0, 36.0, 'Identifiant unique', 'Unique ID', $v['niu'], $xm);
            cm_colonne($c, $el, $etab, $annee, 68.2, 17.0, 83.4, 52.0, 'bord');
            break;

        case 4:   // Sécurité guilloché
            $c->bloc('entete', [1.8, 1.8, 82, 10.2], fn() => cm_entete($c, $etab, 1.8, 83.8, 1.8, 13, $P['fonce'], false));
            $c->bloc('logo', $D['logo'], fn() => cm_logo($c, $etab, 42.8, 7.4, 7.7, 7.7));
            $c->bloc('micro', [2.4, 12.8, 80.8, 1.6], function () use ($c, $pdf, $nom, $P) {
                $t = $c->t('texte', $nom);
                $micro = ''; $pdf->SetFont('Helvetica', '', 1.6 * $c->s);
                while ($pdf->GetStringWidth(pdf_u($micro)) < 80.8 * $c->sx) $micro .= $t . ' · ';
                cm_texte($c, 2.4, 14.0, $micro, 1.6, $P['moyen'], ['max' => 80.8, 'min' => 1.4]);
            });
            $ecole([2.8, 14.3, 80, 3.2], 42.8, 17.0, 7.9, $P['fonce'], ['famille' => 'Times', 'style' => 'B', 'align' => 'C', 'max' => 80, 'min' => 4]);
            $c->bloc('titre', [3.8, 18.2, 78, 1.9], function () use ($c, $P, $an) {
                [$tc1, $tc2] = cm_titres($c);
                cm_texte($c, 42.8, 19.7, mb_strtoupper($tc1 . ' — ' . $tc2) . ($an !== '' ? ' — ' . $an : ''), 4.0, $P['accent'], ['style' => 'B', 'align' => 'C', 'max' => 78, 'min' => 2.6]);
            });
            $c->bloc('photo', [3.4, 21.4, 19.2, 25.8], function () use ($c, $P, $pdf, $el) {
                $pdf->SetDrawColor($P['moyen'][0], $P['moyen'][1], $P['moyen'][2]); $pdf->SetLineWidth(0.2 * $c->s); $pdf->SetFillColor(255, 255, 255);
                $pdf->Rect($c->X(3.4), $c->Y(21.4), 19.2 * $c->sx, 25.8 * $c->sy, 'FD');
                cm_photo($c, $el, 4.0, 22.0, 18.0, 24.6, 0);
            });
            $xm = $col ? 66.6 : 82;
            cm_champ_bloc($c, 'c_nom', '_regle', 24.8, 22.0, 'Nom', 'Name', $v['nom'], $xm, 5.6);
            cm_champ_bloc($c, 'c_ne', '_regle', 24.8, 27.7, 'Né(e) le', 'Born on', $v['ne'] . '   ' . bt('à', 'at') . '   ' . $v['a'], $xm, 5.6);
            cm_champ_bloc($c, 'c_classe', '_regle', 24.8, 33.4, 'Classe', 'Class', $v['classe'], $xm, 5.6);
            cm_champ_bloc($c, 'c_id', '_regle', 24.8, 39.1, 'Identifiant unique', 'Unique ID', $v['niu'], $col ? 60.4 : 82, 5.6);
            $xp = $col ? 61.2 : 76.0;
            $c->bloc('photo_pale', [$xp, 46.0, 5.0, 6.6], fn() => cm_photo_pale($c, $el, $xp, 46.0, 5.0, 6.6));
            cm_colonne($c, $el, $etab, $annee, 67.8, 21.4, 83.4, 52.8, 'cadre');
            break;

        case 5:   // Vague élégante
            $c->bloc('entete', [1.4, 0.6, 82.8, 10.0], fn() => cm_entete($c, $etab, 1.4, 84.2, 0.6, 12.4, [255, 255, 255], false));
            $c->bloc('logo', $D['logo'], fn() => cm_logo($c, $etab, 42.8, 5.6, 7.4, 7.4));
            $ecole([2.8, 11.3, 80, 3.2], 42.8, 13.9, 7.4, [255, 255, 255], ['style' => 'B', 'align' => 'C', 'max' => 80, 'min' => 4, 'ombre' => c7_mix($P['fonce'], [0, 0, 0], 0.5)]);
            $c->bloc('photo', $D['photo'], fn() => cm_photo($c, $el, 4.7, 17.5, 18.2, 24.8, 1.7));
            $c->bloc('titre', [2.0, 44.6, 23.6, 6.2], function () use ($c, $P, $an) {
                [$tc1, $tc2] = cm_titres($c);
                cm_script($c, $tc1, 13.8, 47.4, 2.5, $P['fonce'], 'C', 23.6);
                cm_texte($c, 13.8, 50.2, $tc2 . ($an !== '' ? ' · ' . $an : ''), 4.0, [106, 112, 132], ['style' => 'I', 'align' => 'C', 'max' => 23.6, 'min' => 2.6]);
            });
            $xm = $col ? 66.8 : 82;
            $c->bloc('c_nom', [26.6, 23.2, $xm - 26.6, 6.3], function () use ($c, $P, $v, $xm) {
                cm_texte($c, 26.6, 26.4, $v['nom'], 8.8, $P['fonce'], ['style' => 'B', 'max' => $xm - 26.6, 'min' => 4.5]);
                cm_texte($c, 26.8, 28.9, cm_bi($c->t('fr', 'Nom et prénoms'), $c->t('en', 'Name')), 4.25, [122, 128, 147], ['style' => 'I']);
            });
            cm_champ_bloc($c, 'c_ne', '_barre', 26.8, 30.8, 'Né(e) le', 'Born on', $v['ne'], 46);
            cm_champ_bloc($c, 'c_a', '_barre', 47.0, 30.8, 'À', 'At', $v['a'], $xm);
            cm_champ_bloc($c, 'c_classe', '_barre', 26.8, 37.0, 'Classe', 'Class', $v['classe'], $xm);
            cm_champ_bloc($c, 'c_id', '_barre', 26.8, 43.2, 'Identifiant unique', 'Unique ID', $v['niu'], $xm);
            cm_colonne($c, $el, $etab, $annee, 67.8, 21.0, 83.6, 52.8, 'tuile');
            break;
    }
    cm_finir($c, $el, $etab, $annee);
}

// ════════════════════════════════════════════════════════════════════
// VERSOS
// ════════════════════════════════════════════════════════════════════
/**
 * Informations du verso (sexe, matricule, parent, téléphone, adresse),
 * consignes et coordonnées : trois blocs l'un sous l'autre.
 */
function cm_verso_infos(CmCarte $c, array $el, array $etab, ?array $tuteur, float $x0, float $y0, float $x1, float $y1, string $coord = ''): void {
    $pdf = $c->pdf; $P = $c->P; $w = $x1 - $x0;
    $sexe = strtoupper((string) ($el['sexe'] ?? ''));
    $lignes = [];
    if ($sexe === 'F' || $sexe === 'M') $lignes[] = [['Sexe', 'Sex'], $sexe === 'F' ? cm_bi('Féminin', 'Female') : cm_bi('Masculin', 'Male')];
    if (trim((string) ($el['matricule'] ?? '')) !== '') $lignes[] = [['Matricule', 'Reg. No'], (string) $el['matricule']];
    $parent = $tuteur ? trim(($tuteur['nom'] ?? '') . ' ' . ($tuteur['prenom'] ?? '')) : '';
    if ($parent !== '' && trim((string) ($tuteur['lien'] ?? '')) !== '') $parent .= ' (' . trim((string) $tuteur['lien']) . ')';
    $lignes[] = [['Parent / tuteur', 'Guardian'], $parent ?: '—'];
    $lignes[] = [['Téléphone', 'Phone'], trim((string) ($tuteur['telephone'] ?? '')) ?: (trim((string) ($el['telephone'] ?? '')) ?: '—')];
    $adr = trim((string) ($el['adresse'] ?? '')) ?: trim((string) ($tuteur['adresse'] ?? ''));
    if ($adr !== '') $lignes[] = [['Adresse', 'Address'], mb_strimwidth($adr, 0, 60, '…')];

    $pas = 3.4;   // interligne serré : tout remonte vers le haut
    $c->bloc('infos', [$x0, $y0, $w, count($lignes) * $pas + 0.3], function () use ($c, $P, $lignes, $x0, $y0, $w, $pas) {
        $yy = $y0;
        foreach ($lignes as [[$fr, $en], $val]) {
            $wl = cm_texte($c, $x0, $yy + 2.1, cm_bi($fr, $en) . ' :', 4.2, $P['moyen'], ['style' => 'B', 'max' => $w * 0.55, 'min' => 2.8]);
            cm_texte($c, $x0 + $wl + 0.9, $yy + 2.1, $val, 5.6, [28, 32, 46], ['style' => 'B', 'max' => $w - $wl - 0.9, 'min' => 3.2]);
            $yy += $pas;
        }
    });
    // Consignes bilingues (hauteur mesurée avant dessin pour le cadre du bloc).
    $yy = $y0 + count($lignes) * $pas + 0.1;
    $n1 = 'Carte strictement personnelle, à présenter à toute réquisition. En cas de perte, merci de la remettre à l\'établissement.';
    $n2 = 'This card is strictly personal and must be shown on request. If found, please return it to the school.';
    $tc = (array) ($c->d['blocs']['consignes']['t'] ?? []);   // mesure : textes de l'école hors du bloc
    $consignes = function (bool $dessiner) use ($c, $pdf, $P, $x0, $x1, $w, $yy, $n1, $n2, $tc): float {
        [$a, $b] = $dessiner ? cm_lab($c->t('fr', $n1), $c->t('en', $n2))
                             : cm_lab(trim((string) ($tc['fr'] ?? '')) ?: $n1, trim((string) ($tc['en'] ?? '')) ?: $n2);
        if ($dessiner) {
            $k = $c->coul ?? c7_mix($P['clair'], $P['moyen'], 0.3);
            $pdf->SetDrawColor($k[0], $k[1], $k[2]); $pdf->SetLineWidth(0.15 * $c->s);
            $pdf->Line($c->X($x0), $c->Y($yy), $c->X($x1), $c->Y($yy));
        }
        $yb = cm_paragraphe($c, $a, $x0, $yy + 1.7, $w, 3.7, 1.4, [70, 76, 94], $dessiner);
        return cm_paragraphe($c, $b, $x0, $yb, $w, 3.4, 1.3, [118, 124, 140], $dessiner);
    };
    $fin = $consignes(false);
    $c->bloc('consignes', [$x0, $yy - 0.2, $w, $fin - $yy - 0.6], fn() => $consignes(true));
    if ($coord !== '') $c->bloc('coord', [$x0, $fin - 0.2, $w, 2.2], fn() => cm_texte($c, $x0, $fin + 1.4, $c->t('texte', $coord), 4.2, $P['fonce'], ['style' => 'B', 'max' => $w]));
}

/** Paragraphe en italique coupé aux mots ; renvoie la ligne de base suivante (mm). $dessiner = false : mesure seulement. */
function cm_paragraphe(CmCarte $c, string $t, float $x, float $yb, float $w, float $pt, float $lh, array $rgb, bool $dessiner = true): float {
    $pdf = $c->pdf;
    $pdf->SetFont('Helvetica', 'I', $pt * $c->s);
    $ligne = '';
    foreach (explode(' ', $t) as $mot) {
        $essai = $ligne === '' ? $mot : $ligne . ' ' . $mot;
        if ($ligne !== '' && $pdf->GetStringWidth(pdf_u($essai)) > $w * $c->sx) {
            if ($dessiner) { cm_texte($c, $x, $yb, $ligne, $pt, $rgb, ['style' => 'I']); $pdf->SetFont('Helvetica', 'I', $pt * $c->s); }
            $yb += $lh; $ligne = $mot;
        } else $ligne = $essai;
    }
    if ($ligne !== '') { if ($dessiner) cm_texte($c, $x, $yb, $ligne, $pt, $rgb, ['style' => 'I']); $yb += $lh; }
    return $yb;
}

/** Colonne du verso ; vide → photo pâle de l'élève (sécurité) et identifiant. */
function cm_verso_colonne(CmCarte $c, array $el, array $etab, array $annee, float $x0, float $y0, float $x1, float $y1, string $styleQr): void {
    if (cm_colonne($c, $el, $etab, $annee, $x0, $y0, $x1, $y1, $styleQr)) return;
    $w = min($x1 - $x0 - 2, 12); $h = $w * 4 / 3;
    $cx = ($x0 + $x1) / 2; $yh = $y1 - $h - 4.2;
    $c->bloc('photo_pale', [$x0, $yh, $x1 - $x0, $h + 3.0], function () use ($c, $el, $cx, $w, $h, $yh, $x0, $x1) {
        cm_photo_pale($c, $el, $cx - $w / 2, $yh, $w, $h);
        cm_texte($c, $cx, $yh + $h + 2.2, niu_eleve($el) ?: '', 4.2, $c->P['moyen'], ['style' => 'B', 'align' => 'C', 'max' => $x1 - $x0]);
    });
}

function cm_verso(int $m, FPDF $pdf, array $el, array $etab, array $annee, ?array $tuteur, float $x, float $y, float $cW, float $cH): void {
    $c = cm_face($m, 'verso', $pdf, $etab, $x, $y, $cW, $cH);
    $P = $c->P; $D = CM_DECOR[$m]['verso'];
    $an = cm_annee($annee); $nom = cm_nom_ecole($etab); $coord = cm_coordonnees($etab);
    $ecole = fn(array $bb, float $xx, float $yb, float $pt, array $rgb, array $op) => $c->bloc('nom_ecole', $bb, fn() => cm_texte($c, $xx, $yb, $c->t('texte', $nom), $pt, $rgb, $op));

    switch ($m) {
        case 1:
            $ecole([8.8, 4.4, 68, 3.1], 42.8, 7.0, 7.2, [255, 255, 255], ['style' => 'B', 'align' => 'C', 'max' => 68, 'min' => 4]);
            $c->bloc('titre', [4.0, 13.1, 58, 2.8], function () use ($c, $P) {
                [$tc1, $tc2] = cm_titres($c);
                $w1 = cm_script($c, $tc1 . ' · ', 4.0, 15.2, 2.5, $P['fonce'], 'L', 40);
                cm_script($c, $tc2, 4.0 + $w1, 15.2, 2.5, [107, 112, 128], 'L', 62 - $w1 - 4);
            });
            if ($an !== '') $c->bloc('annee', [64.4, 12.3, 18, 3.8], fn() => cm_texte($c, 82.4, 15.4, $c->t('texte', $an), 9.0, $P['accent'], ['famille' => 'Times', 'style' => 'BI', 'align' => 'R', 'max' => 18, 'ombre' => c7_mix($P['accent'], [0, 0, 0], 0.55)]));
            cm_verso_infos($c, $el, $etab, $tuteur, 4.0, 16.6, 65.6, 47.5, $coord);
            cm_verso_colonne($c, $el, $etab, $annee, 67.8, 18.0, 83.4, 52.0, 'equerres');
            break;
        case 2:
            $c->bloc('logo', $D['logo'], fn() => cm_logo($c, $etab, 8.8, 6.0, 6.6, 6.6));
            $ecole([15.6, 3.0, 68, 3.0], 15.6, 5.4, 6.6, [255, 255, 255], ['style' => 'B', 'max' => 68, 'min' => 3.8]);
            if ($coord !== '') $c->bloc('coord', [15.6, 7.8, 68, 1.9], fn() => cm_texte($c, 15.6, 9.2, $c->t('texte', $coord), 4.0, [235, 240, 250], ['max' => 68, 'min' => 2.8]));
            $c->bloc('titre', $D['titre'], fn() => cm_texte($c, 43.5, 15.15, mb_strtoupper(cm_bi($c->t('fr', 'Carte d\'identité scolaire'), $c->t('en', 'School ID card'))), 4.0, [255, 255, 255], ['style' => 'B', 'align' => 'C', 'max' => 45, 'min' => 2.6]));
            cm_verso_infos($c, $el, $etab, $tuteur, 4.0, 16.8, 65.6, 50.4);
            $c->bloc('annee', [3.4, 51.4, 62, 2.3], fn() => cm_texte($c, 3.4, 53.3, mb_strtoupper(cm_bi($c->t('fr', 'Année scolaire'), $c->t('en', 'School year'))) . ' ' . $an, 4.8, [255, 255, 255], ['style' => 'B', 'max' => 62]));
            cm_verso_colonne($c, $el, $etab, $annee, 67.8, 17.4, 83.6, 50.6, 'tuile');
            break;
        case 3:
            $c->bloc('logo', $D['logo'], fn() => cm_logo($c, $etab, 13.1, 9.0, 8.6, 8.6));
            $c->bloc('nom_ecole', [1.6, 16.9, 23, 12.0], function () use ($c, $pdf, $nom, $coord) {
                $pdf->SetFont('Helvetica', 'B', 5.0 * $c->s);
                cm_couleur_texte($pdf, $c->coul ?? [255, 255, 255]);
                $pdf->SetXY($c->X(1.6), $c->Y(17.2));
                $pdf->MultiCell(23 * $c->sx, 2.2 * $c->sy, pdf_u($c->t('texte', $nom)), 0, 'C');
                $pdf->SetFont('Helvetica', '', 3.6 * $c->s);
                $pdf->SetX($c->X(1.6));
                $pdf->MultiCell(23 * $c->sx, 1.7 * $c->sy, pdf_u(str_replace('  ·  ', "\n", $coord)), 0, 'C');
            });
            $c->bloc('annee', [1.1, 45.2, 24, 6.8], function () use ($c, $an) {
                cm_texte($c, 13.1, 46.6, mb_strtoupper(cm_bi($c->t('fr', 'Année'), $c->t('en', 'School year'))), 3.7, [235, 240, 250], ['align' => 'C', 'max' => 24]);
                cm_texte($c, 13.1, 51.2, $an, 10.0, [255, 255, 255], ['style' => 'B', 'align' => 'C', 'max' => 24]);
            });
            $c->bloc('titre', $D['titre'], function () use ($c, $P) {
                [$tc1, $tc2] = cm_titres($c);
                cm_script($c, $tc1, 29.0, 7.6, 2.8, $P['fonce'], 'L', 40);
                cm_texte($c, 29.2, 10.4, $tc2, 4.25, [106, 112, 132], ['style' => 'I']);
            });
            cm_verso_infos($c, $el, $etab, $tuteur, 29.0, 12.6, 66.6, 51.0);
            cm_verso_colonne($c, $el, $etab, $annee, 68.2, 13.6, 83.4, 52.0, 'bord');
            break;
        case 4:
            $ecole([2.8, 3.0, 80, 3.1], 42.8, 5.8, 7.6, $P['fonce'], ['famille' => 'Times', 'style' => 'B', 'align' => 'C', 'max' => 80, 'min' => 4]);
            $c->bloc('micro', [2.4, 6.4, 80.8, 1.6], function () use ($c, $pdf, $nom, $P) {
                $t = $c->t('texte', $nom);
                $micro = ''; $pdf->SetFont('Helvetica', '', 1.6 * $c->s);
                while ($pdf->GetStringWidth(pdf_u($micro)) < 80.8 * $c->sx) $micro .= $t . ' · ';
                cm_texte($c, 2.4, 7.6, $micro, 1.6, $P['moyen'], ['max' => 80.8, 'min' => 1.4]);
            });
            $c->bloc('titre', [3.8, 8.9, 78, 3.1], function () use ($c, $P, $pdf, $an) {
                [$tc1, $tc2] = cm_titres($c);
                cm_texte($c, 42.8, 10.4, mb_strtoupper($tc1 . ' — ' . $tc2) . ($an !== '' ? ' — ' . $an : ''), 4.0, $P['accent'], ['style' => 'B', 'align' => 'C', 'max' => 78, 'min' => 2.6]);
                $k = $c->coul ?? $P['moyen'];
                $pdf->SetDrawColor($k[0], $k[1], $k[2]); $pdf->SetLineWidth(0.2 * $c->s);
                $pdf->Line($c->X(4), $c->Y(11.8), $c->X(81.6), $c->Y(11.8));
            });
            cm_verso_infos($c, $el, $etab, $tuteur, 4.0, 12.6, 65.6, 47.6, $coord);
            cm_verso_colonne($c, $el, $etab, $annee, 67.8, 13.4, 83.4, 52.8, 'cadre');
            break;
        case 5:
            $ecole([2.8, 2.5, 80, 3.0], 42.8, 5.0, 7.0, [255, 255, 255], ['style' => 'B', 'align' => 'C', 'max' => 80, 'min' => 4, 'ombre' => c7_mix($P['fonce'], [0, 0, 0], 0.5)]);
            $c->bloc('titre', [4.0, 14.6, 60, 3.0], function () use ($c, $P, $an) {
                [$tc1, $tc2] = cm_titres($c);
                $w1 = cm_script($c, $tc1, 4.0, 17.0, 2.6, $P['fonce'], 'L', 36);
                cm_texte($c, 5.5 + $w1, 17.0, $tc2 . ($an !== '' ? ' · ' . $an : ''), 4.25, [106, 112, 132], ['style' => 'I', 'max' => 60 - $w1]);
            });
            cm_verso_infos($c, $el, $etab, $tuteur, 4.0, 18.4, 65.6, 47.6, $coord);
            cm_verso_colonne($c, $el, $etab, $annee, 67.8, 15.0, 83.6, 52.8, 'tuile');
            break;
    }
    cm_finir($c, $el, $etab, $annee);
}

/** Textes libres ajoutés dans le concepteur (moteur des gabarits), sur la carte entière. */
function cm_textes_libres(FPDF $pdf, array $textes, array $el, array $etab, array $annee, float $x, float $y, float $cW, float $cH): void {
    if (!$textes || !function_exists('gab_rendre')) return;
    $vars = gab_vars_eleve($el) + gab_vars_ecole(function_exists('etab_pour_pdf') ? etab_pour_pdf($etab) : $etab, (string) ($annee['libelle'] ?? ''));
    gab_rendre($pdf, ['largeur' => CM_W, 'hauteur' => CM_H, 'fond' => '', 'image_fond' => '', 'elements' => $textes], $x, $y, $cW, $cH, $vars);
}

/** Textes libres, cadre de découpe discret, couleurs remises à zéro. */
function cm_finir(CmCarte $c, array $el = [], array $etab = [], array $annee = []): void {
    if ($c->d['textes']) cm_textes_libres($c->pdf, $c->d['textes'], $el, $etab, $annee, $c->bx, $c->by, CM_W * $c->bsx, CM_H * $c->bsy);
    $c->pdf->SetDrawColor(200, 204, 214);
    $c->pdf->SetLineWidth(0.2);
    $c->pdf->RoundedRect($c->bx, $c->by, CM_W * $c->bsx, CM_H * $c->bsy, 2.2 * $c->bs, 'D');
    $c->pdf->SetTextColor(0);
}
