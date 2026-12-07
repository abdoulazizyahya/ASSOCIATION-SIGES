<?php
// ════════════════════════════════════════════════════════════════════
// MODÈLE 7 — « Lycée bilingue illustré » (07/12/2026), d'après le modèle
// de carte du Lycée Bilingue de Lam (SCHOOL DOC/RAWDA, images 1 et 2) :
//   • RECTO  (image 1) : année en vert, photo à coins arrondis, champs
//     bilingues Nom/Né(e) le/À/Matricule, QR + « Classe » en écriture
//     cursive, signature du proviseur, vague cyan en haut à droite ;
//   • VERSO  (image 2) : en-tête République FR/EN + logo, bandeau blanc
//     incurvé encadré de deux drapeaux portant le nom de l'établissement,
//     B.P., « Carte d'Identité Scolaire » en cursive, année en relief et
//     rameau de feuilles.
// Améliorations par rapport à l'original : valeurs en gras bleu marine
// (lisibilité), libellé « Class » corrigé (l'original répétait « Classe »),
// photo recadrée sans déformation, filigrane = logo de l'école (au lieu du
// dessin d'élève, non reproductible), texte du bandeau vectoriel.
//
// FPDF ne gère ni dégradés, ni transparence (SetAlpha inopérant, voir
// header_pdf.php), ni courbes remplies : les fonds décoratifs sont donc
// calculés une fois en PNG via GD puis mis en cache disque (clé = taille +
// école + version), les textes restent vectoriels par-dessus.
// Écriture cursive : police TTF trouvée sur la machine (déposer au besoin
// assets/fonts/carte_script.ttf) ; à défaut, repli Times gras italique.
// ════════════════════════════════════════════════════════════════════

const C7_VERSION = 'c7v2';

// ── Utilitaires ──────────────────────────────────────────────────────
function c7_clamp(float $v, float $a = 0.0, float $b = 1.0): float { return $v < $a ? $a : ($v > $b ? $b : $v); }

function c7_mix(array $a, array $b, float $t): array {
    $t = c7_clamp($t);
    return [$a[0] + ($b[0] - $a[0]) * $t, $a[1] + ($b[1] - $a[1]) * $t, $a[2] + ($b[2] - $a[2]) * $t];
}

function c7_int(array $c): int { return ((int) $c[0] << 16) | ((int) $c[1] << 8) | (int) $c[2]; }

function c7_rgb(int $c): array { return [($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF]; }

// Première police TTF présente parmi les candidates (cursive ou linéale).
function c7_police(string $type): ?string {
    static $trouve = [];
    if (array_key_exists($type, $trouve)) return $trouve[$type];
    $racine = __DIR__ . '/../../../assets/fonts/';
    $win = (getenv('WINDIR') ?: 'C:/Windows') . '/Fonts/';
    $candidats = $type === 'script'
        ? [$racine . 'carte_script.ttf', $win . 'ITCEDSCR.TTF', $win . 'PALSCRI.TTF', $win . 'KUNSTLER.TTF',
           $win . 'VIVALDII.TTF', $win . 'MTCORSVA.TTF',
           '/usr/share/fonts/truetype/tangerine/Tangerine-Regular.ttf', '/usr/share/fonts/opentype/urw-base35/Z003-MediumItalic.otf',
           '/usr/share/fonts/urw-base35/Z003-MediumItalic.otf']
        : [$racine . 'carte_sans.ttf', $win . 'arialbd.ttf', $win . 'arial.ttf',
           '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf', '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf',
           '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf', '/usr/share/fonts/liberation/LiberationSans-Bold.ttf'];
    foreach ($candidats as $f) {
        if (is_file($f) && function_exists('imagettfbbox')) return $trouve[$type] = $f;
    }
    return $trouve[$type] = null;
}

// Fichier PNG/JPEG mis en cache disque (régénéré si absent).
function c7_cache(string $nom, array $cle, callable $generer, string $ext = 'png'): string {
    $f = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'siges_' . C7_VERSION . '_' . $nom . '_' . md5(serialize($cle)) . '.' . $ext;
    if (!is_file($f) || filesize($f) === 0) {
        $tmp = $f . '.' . getmypid() . '.tmp';
        $generer($tmp);
        @rename($tmp, $f);
        if (!is_file($f) && is_file($tmp)) return $tmp;
    }
    return $f;
}

// Résolution des fonds : 12 px/mm, plafonnée à 1300 px de côté.
function c7_px(float $cW, float $cH): array {
    $k = min(12.0, 1300.0 / max($cW, $cH));
    return [max(200, (int) round($cW * $k)), max(120, (int) round($cH * $k))];
}

// Logo de l'école (chemin) ou ''.
function c7_logo(array $etab): string {
    $p = !empty($etab['logo']) ? __DIR__ . '/../../../assets/uploads/' . $etab['logo'] : '';
    return ($p && is_file($p)) ? $p : '';
}

// Incruste le logo de l'école très pâle (filigrane) dans une image GD.
function c7_filigrane_gd($im, string $logo, float $cx, float $cy, float $maxW, float $maxH, float $opacite): void {
    if ($logo === '') return;
    $src = @imagecreatefromstring((string) file_get_contents($logo));
    if (!$src) return;
    $lw = imagesx($src); $lh = imagesy($src);
    $r = min($maxW / $lw, $maxH / $lh);
    $w = max(1, (int) round($lw * $r)); $h = max(1, (int) round($lh * $r));
    $tmp = imagecreatetruecolor($w, $h);
    imagealphablending($tmp, false); imagesavealpha($tmp, true);
    imagefill($tmp, 0, 0, imagecolorallocatealpha($tmp, 0, 0, 0, 127));
    imagecopyresampled($tmp, $src, 0, 0, 0, 0, $w, $h, $lw, $lh);
    imagedestroy($src);
    $x0 = (int) round($cx - $w / 2); $y0 = (int) round($cy - $h / 2);
    $W = imagesx($im); $H = imagesy($im);
    for ($j = 0; $j < $h; $j++) {
        $yy = $y0 + $j; if ($yy < 0 || $yy >= $H) continue;
        for ($i = 0; $i < $w; $i++) {
            $xx = $x0 + $i; if ($xx < 0 || $xx >= $W) continue;
            $c = imagecolorat($tmp, $i, $j);
            $a = (127 - (($c >> 24) & 0x7F)) / 127 * $opacite;
            if ($a <= 0.003) continue;
            // Logo désaturé (gris bleuté) pour rester discret quelle que soit sa couleur.
            $g = 0.3 * (($c >> 16) & 0xFF) + 0.59 * (($c >> 8) & 0xFF) + 0.11 * ($c & 0xFF);
            $teinte = [$g * 0.85 + 20, $g * 0.85 + 25, $g * 0.85 + 45];
            imagesetpixel($im, $xx, $yy, c7_int(c7_mix(c7_rgb(imagecolorat($im, $xx, $yy)), $teinte, $a)));
        }
    }
    imagedestroy($tmp);
}

// Polygone dans un repère local (tourné de $ang radians autour de $cx,$cy).
function c7_poly($im, float $cx, float $cy, float $ang, array $pts, int $col): void {
    $c = cos($ang); $s = sin($ang); $out = [];
    for ($i = 0; $i < count($pts); $i += 2) {
        $out[] = (int) round($cx + $pts[$i] * $c - $pts[$i + 1] * $s);
        $out[] = (int) round($cy + $pts[$i] * $s + $pts[$i + 1] * $c);
    }
    compat_imagefilledpolygon($im, $out, $col);
}

// Étoile à 5 branches (repère local).
function c7_etoile(float $ox, float $oy, float $r): array {
    $p = [];
    for ($i = 0; $i < 10; $i++) {
        $a = -M_PI / 2 + $i * M_PI / 5;
        $rr = $i % 2 === 0 ? $r : $r * 0.40;
        $p[] = $ox + $rr * cos($a); $p[] = $oy + $rr * sin($a);
    }
    return $p;
}

// Texte cursif rendu en PNG transparent (cache par texte/couleur/police).
// Renvoie [fichier, rapport largeur/hauteur, part de la hauteur au-dessus
// de la ligne de base] ou null si aucune police cursive disponible.
function c7_script_png(string $texte, array $rgb): ?array {
    static $memo = [];
    $font = c7_police('script');
    if ($font === null) return null;
    $k = $texte . '|' . implode(',', $rgb);
    if (isset($memo[$k])) return $memo[$k];
    $taille = 90;
    $ref = imagettfbbox($taille, 0, $font, 'ÉÏdhlkfgjpqy');   // ascendantes/descendantes de référence
    $haut = -min($ref[5], $ref[7]); $bas = max($ref[1], $ref[3]);
    $bb = imagettfbbox($taille, 0, $font, $texte);
    $gauche = min($bb[0], $bb[6]); $droite = max($bb[2], $bb[4]);
    $pad = (int) ceil($taille * 0.15);
    $w = (int) ($droite - $gauche + 2 * $pad); $h = (int) ($haut + $bas + 2 * $pad);
    $f = c7_cache('script', [$texte, $rgb, $font, $w, $h], function (string $dest) use ($w, $h, $taille, $font, $texte, $rgb, $gauche, $pad, $haut) {
        $im = imagecreatetruecolor($w, $h);
        imagealphablending($im, false); imagesavealpha($im, true);
        imagefill($im, 0, 0, imagecolorallocatealpha($im, 255, 255, 255, 127));
        imagealphablending($im, true);
        imagettftext($im, $taille, 0, (int) ($pad - $gauche), (int) ($pad + $haut), imagecolorallocate($im, $rgb[0], $rgb[1], $rgb[2]), $font, $texte);
        imagepng($im, $dest);
        imagedestroy($im);
    });
    return $memo[$k] = [$f, $w / $h, ($pad + $haut) / $h];
}

// Écrit un texte cursif dont la ligne de base est en ($x,$yBase), hauteur
// de corps $corps (mm, ascendantes comprises). Renvoie la largeur posée.
function c7_script(FPDF $pdf, string $texte, float $x, float $yBase, float $corps, array $rgb, string $align = 'L'): float {
    $img = c7_script_png($texte, $rgb);
    if ($img !== null) {
        [$f, $ratio, $asc] = $img;
        $h = $corps / max(0.3, $asc) * 0.92;
        $w = $h * $ratio;
        $x0 = $align === 'C' ? $x - $w / 2 : $x;
        $pdf->Image($f, $x0, $yBase - $h * $asc, $w, $h, 'PNG');
        return $w;
    }
    // Repli sans police cursive : Times gras italique.
    $pt = $corps / 0.3528 * 0.95;
    $pdf->SetFont('Times', 'BI', $pt);
    $pdf->SetTextColor($rgb[0], $rgb[1], $rgb[2]);
    $w = $pdf->GetStringWidth(pdf_u($texte));
    $pdf->Text($align === 'C' ? $x - $w / 2 : $x, $yBase, pdf_u($texte));
    return $w;
}

// Taille de police (pt) pour qu'un texte tienne dans $largeur.
function c7_taille(FPDF $pdf, string $texte, string $famille, string $style, float $pt, float $largeur, float $min): float {
    $pdf->SetFont($famille, $style, $pt);
    $w = $pdf->GetStringWidth(pdf_u($texte));
    if ($w > $largeur && $w > 0) $pt = max($min, $pt * $largeur / $w);
    $pdf->SetFont($famille, $style, $pt);
    return $pt;
}

// Photo recadrée au format du cadre (sans déformation), coins arrondis.
function c7_photo_arrondie(string $src, float $ratio, float $rayonRel): string {
    return c7_cache('photo', [$src, @filemtime($src), @filesize($src), round($ratio, 3), $rayonRel], function (string $dest) use ($src, $ratio, $rayonRel) {
        $im = @imagecreatefromstring((string) file_get_contents($src));
        $W = 420; $H = (int) round($W / $ratio);
        $out = imagecreatetruecolor($W, $H);
        imagealphablending($out, false); imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 255, 255, 255, 127));
        if ($im) {
            $sw = imagesx($im); $sh = imagesy($im);
            if ($sw / $sh > $ratio) { $cw = (int) round($sh * $ratio); $ch = $sh; $sx = (int) (($sw - $cw) / 2); $sy = 0; }
            else { $cw = $sw; $ch = (int) round($sw / $ratio); $sx = 0; $sy = (int) max(0, ($sh - $ch) * 0.25); } // garde le haut (visage)
            imagecopyresampled($out, $im, 0, 0, $sx, $sy, $W, $H, $cw, $ch);
            imagedestroy($im);
        }
        $r = $W * $rayonRel;
        $rc = (int) ceil($r) + 1;
        $lignes = array_merge(range(0, min($H - 1, $rc)), range(max(0, $H - 1 - $rc), $H - 1));
        $cols   = array_merge(range(0, min($W - 1, $rc)), range(max(0, $W - 1 - $rc), $W - 1));
        foreach (array_unique($lignes) as $j) {
            foreach (array_unique($cols) as $i) {
                $dx = $i < $r ? $r - $i - 0.5 : ($i >= $W - $r ? $i + 0.5 - ($W - $r) : 0);
                $dy = $j < $r ? $r - $j - 0.5 : ($j >= $H - $r ? $j + 0.5 - ($H - $r) : 0);
                if ($dx <= 0 || $dy <= 0) continue;
                $d = sqrt($dx * $dx + $dy * $dy) - $r;
                if ($d < -1) continue;
                $c = imagecolorat($out, $i, $j);
                $a0 = 127 - (($c >> 24) & 0x7F);
                $k = c7_clamp(0.5 - $d);
                imagesetpixel($out, $i, $j, (((int) round(127 - $a0 * $k)) << 24) | ($c & 0xFFFFFF));
            }
        }
        imagepng($out, $dest);
        imagedestroy($out);
    });
}

// ════════════════════════════════════════════════════════════════════
// RECTO (image 1)
// ════════════════════════════════════════════════════════════════════
function c7_fond_recto(array $etab, float $cW, float $cH): string {
    [$W, $H] = c7_px($cW, $cH);
    $logo = c7_logo($etab);
    return c7_cache('recto', [$W, $H, $logo, $logo ? filemtime($logo) : 0], function (string $dest) use ($W, $H, $logo) {
        $im = imagecreatetruecolor($W, $H);
        // Fond blanc légèrement nacré vers le bas.
        for ($j = 0; $j < $H; $j++) {
            imageline($im, 0, $j, $W - 1, $j, c7_int(c7_mix([255, 255, 255], [243, 241, 248], pow($j / $H, 1.6))));
        }
        // Filigrane : logo de l'école, à droite (à la place du dessin de l'original).
        c7_filigrane_gd($im, $logo, $W * 0.76, $H * 0.58, $W * 0.40, $H * 0.62, 0.10);

        // Vague cyan (croissant) + reflet clair + ombre grise, en haut à droite.
        $cyanClair = [165, 236, 252]; $cyan = [38, 190, 242]; $cyanFonce = [0, 150, 222];
        $gris = [205, 208, 218];
        $i0 = (int) floor($W * 0.30); $j1 = (int) ceil($H * 0.52);
        for ($j = 0; $j < $j1; $j++) {
            $v = ($j + 0.5) / $H;
            for ($i = $i0; $i < $W; $i++) {
                $u = ($i + 0.5) / $W;
                $col = null; $base = null;
                // Arc gris très doux qui prolonge la vague vers la gauche.
                $ta = ($u - 0.32) / 0.68;
                if ($ta > 0) {
                    $va = 0.075 + 0.36 * pow($ta, 2.1);
                    $d = abs($v - $va) * $H;
                    $ep = (0.004 + 0.016 * $ta) * $H;
                    if ($d < $ep + 1.5) {
                        $base = c7_rgb(imagecolorat($im, $i, $j));
                        $col = c7_mix($base, $gris, 0.55 * c7_clamp(($ep + 1.5 - $d) / 1.5) * c7_clamp($ta * 3));
                    }
                }
                $t = ($u - 0.715) / 0.285;
                if ($t > 0) {
                    $t = min(1.0, $t);
                    $vUp = 0.035 + 0.045 * pow($t, 1.15);
                    $vLo = 0.035 + 0.345 * pow($t, 1.75);
                    $vRef = $vUp - 0.030 * $t;
                    if ($v > $vRef - 2 / $H && $v < $vLo + 0.07) {
                        $base = $col ?? c7_rgb(imagecolorat($im, $i, $j));
                        $c = $base;
                        // ombre sous la vague
                        if ($v > $vLo) $c = c7_mix($c, [190, 196, 210], 0.40 * pow(1 - ($v - $vLo) / 0.07, 2) * c7_clamp($t * 4));
                        // reflet clair au-dessus
                        if ($v < $vUp && $v > $vRef - 2 / $H) {
                            $a = c7_clamp(($v - $vRef) * $H + 0.5) * c7_clamp(($vUp - $v) * $H + 0.5);
                            $c = c7_mix($c, [200, 244, 255], 0.75 * $a);
                        }
                        // corps de la vague (dégradé clair → foncé vers le bas)
                        $a = c7_clamp(($v - $vUp) * $H + 0.5) * c7_clamp(($vLo - $v) * $H + 0.5);
                        if ($a > 0) {
                            $s = c7_clamp(($v - $vUp) / max(0.0001, $vLo - $vUp));
                            $cv = $s < 0.45 ? c7_mix($cyanClair, $cyan, $s / 0.45) : c7_mix($cyan, $cyanFonce, ($s - 0.45) / 0.55);
                            $c = c7_mix($c, $cv, $a);
                        }
                        $col = $c;
                    }
                }
                if ($col !== null) imagesetpixel($im, $i, $j, c7_int($col));
            }
        }
        imagejpeg($im, $dest, 93);
        imagedestroy($im);
    }, 'jpg');
}

function dessiner_carte_7(FPDF $pdf, array $el, array $etab, array $annee,
                          float $x, float $y, float $cW, float $cH): void
{
    $s = min($cW / 85.6, $cH / 54);               // facteur d'échelle (1 = carte CR80)
    $pdf->Image(c7_fond_recto($etab, $cW, $cH), $x, $y, $cW, $cH, 'JPG');
    if (pdf_tampon_actif()) pdf_tampon_authentique($pdf, $x + $cW / 2, $y + $cH / 2, $cW * 0.85);

    // Cadre de découpe discret.
    $pdf->SetDrawColor(200, 204, 214);
    $pdf->SetLineWidth(0.2);
    $pdf->RoundedRect($x, $y, $cW, $cH, 2.2 * $s, 'D');

    // ── Photo (coins arrondis, liseré blanc + ombre portée) ────────────
    $px = $x + $cW * 0.085; $py = $y + $cH * 0.150;
    $pw = $cW * 0.255;      $ph = $cH * 0.475;
    $pdf->SetFillColor(214, 218, 228);
    $pdf->RoundedRect($px + 0.55 * $s, $py + 0.65 * $s, $pw, $ph, 2.6 * $s, 'F');
    $pdf->SetFillColor(255, 255, 255);
    $pdf->SetDrawColor(225, 228, 236);
    $pdf->RoundedRect($px - 0.6 * $s, $py - 0.6 * $s, $pw + 1.2 * $s, $ph + 1.2 * $s, 3.0 * $s, 'FD');
    $pdf->Image(c7_photo_arrondie(carte_photo_path($el), $pw / $ph, 0.11), $px, $py, $pw, $ph, 'PNG');
    $pcx = $px + $pw / 2;

    // ── Année scolaire (vert, ombre portée) au-dessus de la photo ──────
    $an = str_replace('/', '-', (string) ($annee['libelle'] ?? ''));
    if ($an !== '') {
        $pt = c7_taille($pdf, $an, 'Times', 'BI', 15 * $s, $pw * 1.05, 6);
        $w = $pdf->GetStringWidth(pdf_u($an));
        $yb = $y + $cH * 0.118;
        $pdf->SetTextColor(12, 70, 22);
        $pdf->Text($pcx - $w / 2 + 0.3 * $s, $yb + 0.3 * $s, pdf_u($an));
        $pdf->SetTextColor(34, 150, 52);
        $pdf->Text($pcx - $w / 2, $yb, pdf_u($an));
    }

    // ── Champs bilingues : libellé + valeur (gras marine), légende italique ──
    $xi   = $x + $cW * 0.385;
    $lbl  = 7.0 * $s;  $val = 7.4 * $s;  $sub = 5.0 * $s;
    $encre = [28, 30, 38]; $marine = [16, 46, 118]; $grisL = [92, 96, 110];
    $date_naiss = !empty($el['date_naiss']) ? date('d/m/Y', strtotime($el['date_naiss'])) : '—';
    $lignes = [
        [0.225, 'Nom :', 'Name', trim(mb_strtoupper((string) $el['nom']) . ' ' . ($el['prenom'] ?? '')), 0.895],
        [0.335, 'Né(e) le :', 'Born on', $date_naiss, 0.965],
        [0.445, 'À :', 'At', (string) ($el['lieu_naiss'] ?: '—'), 0.965],
        [0.555, 'Matricule :', 'Registration No.', (string) ($el['matricule'] ?: '—'), 0.965],
    ];
    foreach ($lignes as [$fy, $fr, $en, $valeur, $droite]) {
        [$principal, $legende] = bulletin_en() ? [$en . ' :', rtrim($fr, ' :')] : [$fr, $en];
        $yb = $y + $cH * $fy;
        $pdf->SetFont('Helvetica', '', $lbl);
        $pdf->SetTextColor($encre[0], $encre[1], $encre[2]);
        $pdf->Text($xi, $yb, pdf_u($principal));
        $wl = $pdf->GetStringWidth(pdf_u($principal)) + 1.4 * $s;
        $dispo = $x + $cW * $droite - ($xi + $wl);
        c7_taille($pdf, $valeur, 'Helvetica', 'B', $val, $dispo, 4.2 * $s);
        $pdf->SetTextColor($marine[0], $marine[1], $marine[2]);
        $pdf->Text($xi + $wl, $yb, pdf_u($valeur));
        // filet pointillé discret sous la valeur (lecture guidée)
        $pdf->SetDrawColor(196, 202, 216);
        $pdf->SetLineWidth(0.12 * $s);
        pdf_ligne_pointillee($pdf, $xi + $wl, $yb + 0.9 * $s, $x + $cW * $droite, $yb + 0.9 * $s, 0.5 * $s, 0.6 * $s);
        $pdf->SetFont('Helvetica', 'I', $sub);
        $pdf->SetTextColor($grisL[0], $grisL[1], $grisL[2]);
        $pdf->Text($xi + 0.3 * $s, $yb + 3.1 * $s, pdf_u($legende));
    }

    // ── QR de vérification + équerres bleues ───────────────────────────
    $q  = min($cH * 0.225, $cW * 0.150);
    $qx = $xi + 0.6 * $s; $qy = $y + $cH * 0.675;
    $pdf->SetFillColor(255, 255, 255);
    $pdf->Rect($qx - 0.5 * $s, $qy - 0.5 * $s, $q + 1.0 * $s, $q + 1.0 * $s, 'F');
    $qr_tmp = carte_qr_tmp($el, $annee);
    try {
        $pdf->Image($qr_tmp, $qx, $qy, $q, $q, 'PNG');
    } finally {
        if (is_file($qr_tmp)) unlink($qr_tmp);
    }
    $pdf->SetDrawColor(30, 120, 232);
    $pdf->SetLineWidth(0.55 * $s);
    $e = $q * 0.22; $o = 1.1 * $s;
    $pdf->Line($qx + $q + $o, $qy + $q + $o - $e, $qx + $q + $o, $qy + $q + $o);
    $pdf->Line($qx + $q + $o - $e, $qy + $q + $o, $qx + $q + $o, $qy + $q + $o);
    $pdf->Line($qx - $o, $qy - $o + $e, $qx - $o, $qy - $o);
    $pdf->Line($qx - $o, $qy - $o, $qx - $o + $e, $qy - $o);

    // ── Classe (libellés cursifs, valeur en gras) ──────────────────────
    $xc = $qx + $q + 2.4 * $s;
    [$c1, $c2] = bulletin_en() ? ['Class:', 'Classe'] : ['Classe:', 'Class'];
    $yb1 = $qy + $q * 0.45;
    $wl = c7_script($pdf, $c1, $xc, $yb1, 4.6 * $s, [30, 30, 36]);
    $classe = (string) ($el['classe'] ?: '—');
    c7_taille($pdf, $classe, 'Helvetica', 'B', 8.2 * $s, $x + $cW * 0.965 - ($xc + $wl + 1.4 * $s), 4.5 * $s);
    $pdf->SetTextColor($marine[0], $marine[1], $marine[2]);
    $pdf->Text($xc + $wl + 1.4 * $s, $yb1, pdf_u($classe));
    c7_script($pdf, $c2, $xc + 0.8 * $s, $qy + $q * 0.92, 3.6 * $s, [95, 98, 112]);

    // ── Bloc signature du chef d'établissement (sous la photo) ─────────
    $lieu = trim((string) (($etab['lieu_edition'] ?? '') ?: ($etab['ville'] ?? '')));
    $wb = $cW * 0.31;
    $yS = $y + $cH * 0.700;
    $pdf->SetTextColor($encre[0], $encre[1], $encre[2]);
    $pdf->SetFont('Helvetica', 'B', 5.6 * $s);
    $ligneLieu = ($lieu !== '' ? $lieu . ', ' : '') . bt('le ', 'on ') . date('d/m/Y');
    $w = $pdf->GetStringWidth(pdf_u($ligneLieu));
    $pdf->Text($pcx - $w / 2, $yS, pdf_u($ligneLieu));

    $role_fr = trim((string) ($etab['chef_etablissement'] ?? '')) ?: 'Le Proviseur';
    $role_en = trim((string) ($etab['chef_etablissement_en'] ?? '')) ?: 'The Principal';
    [$r1, $r2] = bulletin_en() ? [$role_en, $role_fr] : [$role_fr, $role_en];
    $pt1 = c7_taille($pdf, $r1 . ' / ' . $r2, 'Helvetica', 'B', 6.2 * $s, $wb, 4 * $s);
    $pdf->SetFont('Helvetica', 'B', $pt1);  $w1 = $pdf->GetStringWidth(pdf_u($r1 . ' / '));
    $pdf->SetFont('Times', 'I', $pt1 * 1.05); $w2 = $pdf->GetStringWidth(pdf_u($r2));
    $x0 = $pcx - ($w1 + $w2) / 2; $yR = $yS + 3.0 * $s;
    $pdf->SetFont('Helvetica', 'B', $pt1); $pdf->Text($x0, $yR, pdf_u($r1 . ' / '));
    $pdf->SetFont('Times', 'I', $pt1 * 1.05); $pdf->Text($x0 + $w1, $yR, pdf_u($r2));

    $nom_chef = '';
    try { if (function_exists('nom_chef_etablissement')) $nom_chef = nom_chef_etablissement(); } catch (Throwable $e) { $nom_chef = ''; }
    if ($nom_chef !== '') {
        c7_taille($pdf, $nom_chef, 'Helvetica', 'B', 8.4 * $s, $wb, 4.5 * $s);
        $w = $pdf->GetStringWidth(pdf_u($nom_chef));
        $pdf->SetTextColor(28, 98, 226);
        $pdf->Text($pcx - $w / 2, $y + $cH * 0.905, pdf_u($nom_chef));
    }

    // Signature numérique (uniquement si demandée — jamais automatique).
    if (($_GET['signature'] ?? (app_reglages('cartes')['signature'] ? '1' : '0')) === '1') {
        $sig_w = $cW * 0.20; $sig_h = $cH * 0.15;
        pdf_signature_appliquer($pdf, 'carte_7', 'chef_etablissement', $x, $y, $cW, $cH, [
            'x_pct' => ($pcx - $sig_w / 2 - $x) / $cW * 100, 'y_pct' => 75.5,
            'w_pct' => $sig_w / $cW * 100, 'h_pct' => $sig_h / $cH * 100,
        ]);
    }
    $pdf->SetTextColor(0);
}

// ════════════════════════════════════════════════════════════════════
// VERSO (image 2)
// ════════════════════════════════════════════════════════════════════
// Bord haut du bandeau blanc incurvé (fraction de la hauteur) et épaisseur.
function c7_bandeau_haut(float $u): float { $b = 1 - (2 * $u - 1) ** 2; return 0.338 + 0.100 * $b; }
function c7_bandeau_ep(float $u): float   { $b = 1 - (2 * $u - 1) ** 2; return 0.118 + 0.026 * $b; }

function c7_fond_verso(array $etab, float $cW, float $cH): string {
    [$W, $H] = c7_px($cW, $cH);
    $logo = c7_logo($etab);
    $nom  = trim((string) ($etab['nom_fr'] ?? ''));
    $sans = c7_police('sans');
    return c7_cache('verso', [$W, $H, $nom, $sans], function (string $dest) use ($W, $H, $nom, $sans) {
        // 1) Filigrane texte (nom de l'école en diagonale) sur un calque.
        $wm = null;
        if ($sans !== null && $nom !== '') {
            $wm = imagecreatetruecolor($W, $H);
            imagealphablending($wm, false); imagesavealpha($wm, true);
            imagefill($wm, 0, 0, imagecolorallocatealpha($wm, 0, 0, 0, 127));
            imagealphablending($wm, true);
            $col = imagecolorallocatealpha($wm, 120, 105, 150, 115);
            $fs = $H * 0.040; $motif = $nom . '   ·   ' . $nom . '   ·   ' . $nom;
            for ($k = -6; $k < 12; $k++) {
                imagettftext($wm, $fs, 28, (int) (-$W * 0.2 + $k * $W * 0.02), (int) ($H * 0.30 + $k * $H * 0.13), $col, $sans, $motif);
            }
        }
        // 2) Fond calculé pixel par pixel.
        $im = imagecreatetruecolor($W, $H);
        $c0 = [251, 254, 254]; $c1 = [208, 236, 236]; $c2 = [96, 178, 182];
        $haut = []; $ep = [];
        for ($i = 0; $i < $W; $i++) { $u = ($i + 0.5) / $W; $haut[$i] = c7_bandeau_haut($u); $ep[$i] = c7_bandeau_ep($u); }
        $filet = max(2.0, $H * 0.0075);
        for ($j = 0; $j < $H; $j++) {
            $v = ($j + 0.5) / $H;
            for ($i = 0; $i < $W; $i++) {
                $u = ($i + 0.5) / $W;
                $yt = $haut[$i]; $yb = $yt + $ep[$i];
                if ($v < $yt) {
                    $k = c7_clamp(($v - 0.02) / max(0.01, $yt - 0.02));
                    $k = pow($k, 1.35);
                    $c = $k < 0.5 ? c7_mix($c0, $c1, $k / 0.5) : c7_mix($c1, $c2, ($k - 0.5) / 0.5);
                    // halo blanc derrière le logo et les textes d'en-tête
                    $d = sqrt((($u - 0.5) * $W / $H * 0.85) ** 2 + ($v - 0.17) ** 2);
                    $c = c7_mix($c, [255, 255, 255], 0.70 * pow(c7_clamp(1 - $d / 0.34), 1.4));
                    // filet sombre le long du bord haut du bandeau
                    $dl = ($yt - $v) * $H;
                    if ($dl < $filet + 1) $c = c7_mix($c, [34, 44, 72], c7_clamp($filet + 0.5 - $dl));
                } elseif ($v < $yb) {
                    $c = c7_mix([255, 255, 255], [238, 239, 246], pow(($v - $yt) / ($yb - $yt), 3));
                } else {
                    $c = c7_mix([248, 246, 252], [234, 230, 243], ($v - $yb) / max(0.01, 1 - $yb));
                    if ($wm) {
                        $a = (127 - ((imagecolorat($wm, $i, $j) >> 24) & 0x7F)) / 127;
                        if ($a > 0) $c = c7_mix($c, [150, 138, 175], $a);
                    }
                    $d = ($v - $yb) / 0.035;
                    if ($d < 1) $c = c7_mix($c, [186, 186, 204], 0.45 * (1 - $d) ** 2);
                }
                imagesetpixel($im, $i, $j, c7_int($c));
            }
        }
        if ($wm) imagedestroy($wm);

        // 3) Drapeaux, tirets et rameau : dessinés en 3x puis réduits (anticrénelage).
        $S = 3; $LW = $W * $S; $LH = $H * $S;
        $ly = imagecreatetruecolor($LW, $LH);
        imagealphablending($ly, false); imagesavealpha($ly, true);
        imagefill($ly, 0, 0, imagecolorallocatealpha($ly, 0, 0, 0, 127));
        imagealphablending($ly, true);
        $vert = imagecolorallocate($ly, 0, 140, 72); $rouge = imagecolorallocate($ly, 206, 17, 38);
        $jaune = imagecolorallocate($ly, 252, 209, 22); $sombre = imagecolorallocate($ly, 40, 44, 60);
        foreach ([0.090, 0.910] as $uf) {
            $yt = c7_bandeau_haut($uf); $e = c7_bandeau_ep($uf);
            $du = 0.01; $pente = (c7_bandeau_haut($uf + $du) - c7_bandeau_haut($uf - $du)) * $H / (2 * $du * $W);
            $ang = atan($pente);
            $cx = $uf * $LW; $cy = ($yt + $e * 0.33) * $LH;
            $fw = $LW * 0.105; $fh = $LH * 0.105; $tw = $fw / 3;
            c7_poly($ly, $cx, $cy, $ang, [-$fw / 2, -$fh / 2, -$fw / 2 + $tw, -$fh / 2, -$fw / 2 + $tw, $fh / 2, -$fw / 2, $fh / 2], $vert);
            c7_poly($ly, $cx, $cy, $ang, [-$tw / 2, -$fh / 2, $tw / 2, -$fh / 2, $tw / 2, $fh / 2, -$tw / 2, $fh / 2], $rouge);
            c7_poly($ly, $cx, $cy, $ang, [$fw / 2 - $tw, -$fh / 2, $fw / 2, -$fh / 2, $fw / 2, $fh / 2, $fw / 2 - $tw, $fh / 2], $jaune);
            c7_poly($ly, $cx, $cy, $ang, c7_etoile(0, 0, $fh * 0.20), $jaune);
            // tiret décoratif vers l'intérieur du bandeau
            $ut = $uf < 0.5 ? 0.165 : 0.835;
            $pente2 = (c7_bandeau_haut($ut + $du) - c7_bandeau_haut($ut - $du)) * $H / (2 * $du * $W);
            $tl = $LW * 0.030; $th = $LH * 0.010;
            c7_poly($ly, $ut * $LW, (c7_bandeau_haut($ut) + c7_bandeau_ep($ut) * 0.36) * $LH, atan($pente2),
                [-$tl / 2, -$th / 2, $tl / 2, -$th / 2, $tl / 2, $th / 2, -$tl / 2, $th / 2], $sombre);
        }
        // Rameau de feuilles (bas droite).
        $p0 = [0.795 * $LW, 0.990 * $LH]; $pc = [0.905 * $LW, 0.860 * $LH]; $p1 = [1.010 * $LW, 0.770 * $LH];
        $tige = imagecolorallocate($ly, 92, 120, 52);
        $bez = fn(float $t) => [
            (1 - $t) ** 2 * $p0[0] + 2 * (1 - $t) * $t * $pc[0] + $t * $t * $p1[0],
            (1 - $t) ** 2 * $p0[1] + 2 * (1 - $t) * $t * $pc[1] + $t * $t * $p1[1],
        ];
        imagesetthickness($ly, max(2, (int) round($LH * 0.006)));
        $prev = $bez(0);
        for ($t = 0.02; $t <= 1.0001; $t += 0.02) { $p = $bez($t); imageline($ly, (int) $prev[0], (int) $prev[1], (int) $p[0], (int) $p[1], $tige); $prev = $p; }
        $tons = [[58, 128, 38], [92, 158, 52], [74, 142, 44], [112, 172, 66]];
        $L = $LW * 0.085; $Lw = $LW * 0.020;
        $feuille = function (float $len, float $larg): array {
            $pts = [];
            for ($k = 0; $k <= 12; $k++) { $t = $k / 12; $pts[] = $t * $len; $pts[] = -$larg * pow(sin(M_PI * $t), 0.85) * (1 - 0.35 * $t); }
            for ($k = 12; $k >= 0; $k--) { $t = $k / 12; $pts[] = $t * $len; $pts[] = $larg * pow(sin(M_PI * $t), 0.85) * (1 - 0.35 * $t); }
            return $pts;
        };
        $n = 0;
        for ($t = 0.14; $t <= 0.93; $t += 0.11) {
            $p = $bez($t); $q = $bez(min(1, $t + 0.01));
            $a = atan2($q[1] - $p[1], $q[0] - $p[0]);
            $echelle = 0.75 + 0.35 * sin(M_PI * $t);
            foreach ([-1, 1] as $cote) {
                $tn = $tons[$n++ % 4];
                c7_poly($ly, $p[0], $p[1], $a + $cote * 0.95, $feuille($L * $echelle, $Lw * $echelle), imagecolorallocate($ly, $tn[0], $tn[1], $tn[2]));
                $nv = imagecolorallocatealpha($ly, 190, 220, 150, 70);
                imagesetthickness($ly, max(1, (int) round($LH * 0.0025)));
                $ex = $p[0] + cos($a + $cote * 0.95) * $L * $echelle * 0.9; $ey = $p[1] + sin($a + $cote * 0.95) * $L * $echelle * 0.9;
                imageline($ly, (int) $p[0], (int) $p[1], (int) $ex, (int) $ey, $nv);
            }
        }
        $p = $bez(1.0); $q = $bez(0.98);
        c7_poly($ly, $p[0], $p[1], atan2($p[1] - $q[1], $p[0] - $q[0]), $feuille($L * 0.9, $Lw * 0.9), imagecolorallocate($ly, 80, 150, 48));
        imagealphablending($im, true);
        imagecopyresampled($im, $ly, 0, 0, 0, 0, $W, $H, $LW, $LH);
        imagedestroy($ly);

        imagejpeg($im, $dest, 93);
        imagedestroy($im);
    }, 'jpg');
}

function dessiner_carte_7_verso(FPDF $pdf, array $el, array $etab, array $annee,
                                float $x, float $y, float $cW, float $cH): void
{
    $s = min($cW / 85.6, $cH / 54);
    $pdf->Image(c7_fond_verso($etab, $cW, $cH), $x, $y, $cW, $cH, 'JPG');
    $pdf->SetDrawColor(200, 204, 214);
    $pdf->SetLineWidth(0.2);
    $pdf->RoundedRect($x, $y, $cW, $cH, 2.2 * $s, 'D');

    // ── En-tête bilingue FR (gauche) / EN (droite) + logo au centre ────
    $colW = $cW * 0.355;
    $xFr = $x + $cW * 0.012; $xEn = $x + $cW - $colW - $cW * 0.012;
    if (bulletin_en()) [$xFr, $xEn] = [$xEn, $xFr];
    $blocs = [
        [$xFr, ['REPUBLIQUE DU CAMEROUN', 'Paix-Travail-Patrie', $etab['region_fr'] ?? '', $etab['departement_fr'] ?? '', $etab['arrondissement_fr'] ?? '']],
        [$xEn, ['REPUBLIC OF CAMEROON', 'Peace-Work-Fatherland', $etab['region_en'] ?? '', $etab['division_en'] ?? '', $etab['subdivision_en'] ?? '']],
    ];
    foreach ($blocs as [$bx, $l]) {
        $yy = $y + $cH * 0.075;
        foreach ($l as $n => $txt) {
            $txt = trim((string) $txt);
            if ($txt === '') continue;
            $txt = $n === 1 ? $txt : mb_strtoupper($txt);
            $pt = c7_taille($pdf, $txt, 'Helvetica', $n === 1 ? '' : 'B', ($n === 1 ? 4.6 : 4.9) * $s, $colW, 3 * $s);
            $pdf->SetTextColor(40, 42, 52);
            $w = $pdf->GetStringWidth(pdf_u($txt));
            $pdf->Text($bx + ($colW - $w) / 2, $yy, pdf_u($txt));
            $yy += ($n === 1 ? 2.9 : 2.25) * $s;
        }
    }
    $logo = c7_logo($etab);
    if ($logo !== '') {
        $dim = @getimagesize($logo);
        $bw = $cW * 0.24; $bh = $cH * 0.235;
        $r = ($dim && $dim[0] > 0 && $dim[1] > 0) ? min($bw / $dim[0], $bh / $dim[1]) : 0;
        if ($r > 0) {
            $lw = $dim[0] * $r; $lh = $dim[1] * $r;
            $pdf->Image($logo, $x + ($cW - $lw) / 2, $y + $cH * 0.045 + ($bh - $lh) / 2, $lw, $lh);
        }
    }

    // ── Nom de l'établissement le long du bandeau incurvé ──────────────
    $nom = mb_strtoupper(trim((string) (bulletin_en() && !empty($etab['nom_en']) ? $etab['nom_en'] : ($etab['nom_fr'] ?? APP_NOM))));
    $nomPdf = pdf_u($nom);
    $u0 = 0.20; $u1 = 0.80;
    $ligne = fn(float $u) => $y + $cH * (c7_bandeau_haut($u) + c7_bandeau_ep($u) * 0.66);
    // longueur d'arc échantillonnée
    $N = 300; $arc = [0.0]; $px = []; $py = [];
    for ($k = 0; $k <= $N; $k++) {
        $u = $u0 + ($u1 - $u0) * $k / $N;
        $px[$k] = $x + $cW * $u; $py[$k] = $ligne($u);
        if ($k > 0) $arc[$k] = $arc[$k - 1] + hypot($px[$k] - $px[$k - 1], $py[$k] - $py[$k - 1]);
    }
    $total = $arc[$N];
    $pt = c7_taille($pdf, $nom, 'Helvetica', 'B', 9.6 * $s, $total * 0.98, 4.5 * $s);
    $pdf->SetFont('Helvetica', 'B', $pt);
    $pdf->SetTextColor(24, 96, 205);
    $largeur = $pdf->GetStringWidth($nomPdf);
    $pos = ($total - $largeur) / 2;
    $point = function (float $d) use ($arc, $px, $py, $N): array {
        $k = 1; while ($k < $N && $arc[$k] < $d) $k++;
        $t = ($d - $arc[$k - 1]) / max(1e-9, $arc[$k] - $arc[$k - 1]);
        $t = c7_clamp($t);
        return [$px[$k - 1] + ($px[$k] - $px[$k - 1]) * $t, $py[$k - 1] + ($py[$k] - $py[$k - 1]) * $t,
                atan2($py[$k] - $py[$k - 1], $px[$k] - $px[$k - 1])];
    };
    for ($i = 0, $n = strlen($nomPdf); $i < $n; $i++) {
        $ch = $nomPdf[$i];
        $cw = $pdf->GetStringWidth($ch);
        [$cx, $cy, $a] = $point($pos + $cw / 2);
        [$sx, $sy] = [$cx - cos($a) * $cw / 2, $cy - sin($a) * $cw / 2];
        if ($ch !== ' ') $pdf->RotatedText($sx, $sy, $ch, -rad2deg($a));
        $pos += $cw;
    }

    // ── B.P. / coordonnées ─────────────────────────────────────────────
    $bp = trim((string) ($etab['boite_postale'] ?? ''));
    $ville = trim((string) ($etab['ville'] ?? ''));
    $coord = $bp !== '' ? 'B.P/P.O.Box: ' . $bp . ($ville !== '' && stripos($bp, $ville) === false ? ' ' . $ville : '')
                        : ($ville . (!empty($etab['telephone']) ? ' · Tél./Tel. ' . $etab['telephone'] : ''));
    if (trim($coord) !== '') {
        c7_taille($pdf, $coord, 'Helvetica', 'I', 6.0 * $s, $cW * 0.50, 4 * $s);
        $pdf->SetTextColor(38, 38, 46);
        $pdf->Text($x + $cW * 0.150, $y + $cH * 0.695, pdf_u($coord));
    }

    // ── Titre cursif ───────────────────────────────────────────────────
    [$t1, $t2] = bulletin_en() ? ['School identity card', 'Carte d’Identité Scolaire'] : ['Carte d’Identité Scolaire', 'School identity card'];
    c7_script($pdf, $t1, $x + $cW * 0.030, $y + $cH * 0.810, 6.2 * $s, [58, 46, 50]);
    c7_script($pdf, $t2, $x + $cW * 0.130, $y + $cH * 0.925, 5.4 * $s, [58, 46, 50]);

    // ── Année en relief (argent, ombre + rehaut) ───────────────────────
    $an = str_replace('/', '-', (string) ($annee['libelle'] ?? ''));
    if ($an !== '') {
        c7_taille($pdf, $an, 'Times', 'B', 16 * $s, $cW * 0.31, 7);
        $w = $pdf->GetStringWidth(pdf_u($an));
        $ax = $x + $cW * 0.905 - $w; $ay = $y + $cH * 0.680;
        $pdf->SetTextColor(255, 255, 255); $pdf->Text($ax - 0.28 * $s, $ay - 0.28 * $s, pdf_u($an));
        $pdf->SetTextColor(78, 78, 92);   $pdf->Text($ax + 0.35 * $s, $ay + 0.35 * $s, pdf_u($an));
        $pdf->SetTextColor(196, 196, 208); $pdf->Text($ax, $ay, pdf_u($an));
    }
    $pdf->SetTextColor(0);
}
