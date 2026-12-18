<?php
// noyau/partage/apparence_docs.php — Apparence des documents (11/11/2026),
// primaire et secondaire : police, taille du texte et couleur principale
// choisies par l'école pour ses cartes scolaires, ses bulletins et ses autres
// documents PDF, plus les choix par défaut des cartes (modèle, format,
// recto-verso). Réglages par école (assoc_param « apparence_<CODE> »).
// Application : app_appliquer($pdf, 'cartes'|'bulletins'|'documents') juste
// après new FPDF — le crochet est dans les deux fpdf.php (siges_*).
require_once __DIR__ . '/ecole_donnees.php';

/** Polices embarquées : code => [libellé, pile CSS pour l'aperçu, largeur relative]. */
const APP_POLICES = [
    'helvetica' => ['Arial / Helvetica (standard)', 'Arial, Helvetica, sans-serif'],
    'robotoc'   => ['Roboto condensée (plus de texte par ligne)', '"Roboto Condensed", "Arial Narrow", "Segoe UI", sans-serif'],
    'times'     => ['Times (classique, avec empattements)', '"Times New Roman", Times, serif'],
    'courier'   => ['Courier (machine à écrire)', '"Courier New", Courier, monospace'],
];

/**
 * Mise en page des cartes sur la feuille A4 (18/12/2026), en mm.
 * Par défaut : 10 cartes bancaires (2 colonnes × 5 rangées) centrées.
 * decal_x / decal_y : décalage de toute la planche pour corriger une
 * imprimante qui n'imprime pas pile au bon endroit (peut être négatif).
 * contour : aucun | trait | pointilles — trait léger autour de chaque carte.
 * coupe : repères de coupe aux coins des cartes ; cadre : cadre de la page.
 */
const APP_CARTES_PAGE = [
    'marge_haut' => 6, 'marge_bas' => 6, 'marge_gauche' => 8, 'marge_droite' => 8,
    'ecart_h' => 4, 'ecart_v' => 3.5, 'centrer' => 1, 'decal_x' => 0, 'decal_y' => 0,
    'contour' => 'aucun', 'coupe' => 0, 'cadre' => 0,
];
/** Bornes : clé => [min, max] (mm). */
const APP_CARTES_BORNES = [
    'marge_haut' => [0, 60], 'marge_bas' => [0, 60], 'marge_gauche' => [0, 60], 'marge_droite' => [0, 60],
    'ecart_h' => [0, 40], 'ecart_v' => [0, 40], 'decal_x' => [-20, 20], 'decal_y' => [-20, 20],
];

/**
 * Options des modèles de carte 1 à 5 (18/12/2026) : couleurs (tirées du
 * logo ou couleur choisie), position du QR, face du bloc signature (titre
 * du chef d'établissement + signature numérique), titre affiché (vide =
 * celui de la fiche de l'école) et date (aucune, délivrance, validité ;
 * date_valeur vide = aujourd'hui / fin de l'année scolaire).
 */
const APP_CARTES_OPTIONS = [
    'couleurs' => ['logo' => 'Tirées du logo de l\'école', 'choisie' => 'Couleur principale choisie ci-dessus'],
    'qr' => ['bas_droite' => 'En bas à droite', 'haut_droite' => 'En haut à droite', 'verso' => 'Au verso (si imprimé)', 'aucun' => 'Pas de QR code'],
    'bloc_signature' => ['recto' => 'Au recto', 'verso' => 'Au verso (si imprimé)', 'aucun' => 'Pas de bloc signature'],
    'date_mode' => ['aucune' => 'Aucune date', 'delivrance' => 'Date de délivrance', 'validite' => 'Date de validité'],
];
const APP_CARTES_OPTIONS_DEFAUT = ['couleurs' => 'logo', 'qr' => 'bas_droite', 'bloc_signature' => 'recto', 'titre_fr' => '', 'titre_en' => '', 'date_mode' => 'aucune', 'date_valeur' => ''];

/** Nettoie les options des modèles de carte. */
function app_cartes_options_propre(array $v): array {
    $r = [];
    foreach (APP_CARTES_OPTIONS as $k => $choix) $r[$k] = isset($choix[(string) ($v[$k] ?? '')]) ? (string) $v[$k] : APP_CARTES_OPTIONS_DEFAUT[$k];
    foreach (['titre_fr', 'titre_en'] as $k) $r[$k] = mb_substr(trim(strip_tags((string) ($v[$k] ?? ''))), 0, 40);
    $d = trim((string) ($v['date_valeur'] ?? ''));
    $r['date_valeur'] = (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d)) ? $d : '';
    return $r;
}

/** Modèles de carte proposés (secondaire : 1-5 refondus, 6 concepteur, 7 lycée bilingue). */
function app_cartes_modeles(bool $sec): array {
    return $sec
        ? [1 => 'Officiel illustré', 2 => 'Bandeau institutionnel', 3 => 'Panneau latéral', 4 => 'Sécurité guilloché', 5 => 'Vague élégante',
           6 => 'Mon modèle (concepteur)', 7 => 'Lycée bilingue illustré (recto-verso)']
        : [1 => 'Officiel bilingue', 2 => 'Encadré classique', 3 => 'Bandeau année', 4 => 'Badge centré', 5 => 'Minimaliste', 6 => 'Mon modèle (concepteur)'];
}

/** Nettoie les réglages de mise en page des cartes (valeurs sûres, bornées). */
function app_cartes_page_propre(array $v): array {
    $r = [];
    foreach (APP_CARTES_BORNES as $k => [$min, $max]) {
        $n = str_replace(',', '.', (string) ($v[$k] ?? APP_CARTES_PAGE[$k]));
        $r[$k] = is_numeric($n) ? round(max($min, min($max, (float) $n)), 1) : (float) APP_CARTES_PAGE[$k];
    }
    $r['centrer'] = !empty($v['centrer']) ? 1 : 0;
    $r['contour'] = in_array($v['contour'] ?? '', ['aucun', 'trait', 'pointilles'], true) ? $v['contour'] : 'aucun';
    $r['coupe'] = !empty($v['coupe']) ? 1 : 0;
    $r['cadre'] = !empty($v['cadre']) ? 1 : 0;
    return $r;
}

/**
 * Grille des cartes sur la feuille : nombre de colonnes et de rangées, et
 * coin haut-gauche de chaque emplacement (recto, sans le décalage).
 * $r : réglages de mise en page (app_cartes_page_propre). Une carte plus
 * grande que la zone utile est réduite à cette zone (ex. format A4 entier).
 */
function app_cartes_grille(float $largeur, float $hauteur, array $r, float $page_w = 210, float $page_h = 297): array {
    $zw = max(10, $page_w - $r['marge_gauche'] - $r['marge_droite']);
    $zh = max(10, $page_h - $r['marge_haut'] - $r['marge_bas']);
    $cW = min($largeur, $zw);
    $cH = min($hauteur, $zh);
    $eps = 0.01;   // tolérance d'arrondi : 5 × 54 + 4 × 3,5 tient pile
    $nb_col = max(1, (int) floor(($zw + $r['ecart_h'] + $eps) / ($cW + $r['ecart_h'])));
    $nb_lig = max(1, (int) floor(($zh + $r['ecart_v'] + $eps) / ($cH + $r['ecart_v'])));
    $gw = $nb_col * $cW + ($nb_col - 1) * $r['ecart_h'];
    $gh = $nb_lig * $cH + ($nb_lig - 1) * $r['ecart_v'];
    $x0 = $r['marge_gauche'] + ($r['centrer'] ? max(0, ($zw - $gw) / 2) : 0);
    $y0 = $r['marge_haut'] + ($r['centrer'] ? max(0, ($zh - $gh) / 2) : 0);
    return ['cW' => $cW, 'cH' => $cH, 'nb_col' => $nb_col, 'nb_lig' => $nb_lig, 'par_page' => $nb_col * $nb_lig,
            'x0' => $x0, 'y0' => $y0, 'page_w' => $page_w, 'page_h' => $page_h, 'r' => $r];
}

/**
 * Position d'une carte ($pos = rang sur la feuille). Verso : position du
 * recto reflétée sur la feuille (bord long = gauche/droite, bord court =
 * haut/bas), pour tomber au dos exact même avec des marges inégales ; le
 * décalage d'imprimante s'ajoute ensuite, dans le repère de la feuille.
 */
function app_cartes_position(array $g, int $pos, bool $verso = false, string $flip = 'long'): array {
    $col = $pos % $g['nb_col'];
    $lig = intdiv($pos, $g['nb_col']);
    $x = $g['x0'] + $col * ($g['cW'] + $g['r']['ecart_h']);
    $y = $g['y0'] + $lig * ($g['cH'] + $g['r']['ecart_v']);
    if ($verso) {
        if ($flip === 'short') $y = $g['page_h'] - $y - $g['cH'];
        else                   $x = $g['page_w'] - $x - $g['cW'];
    }
    return [$x + $g['r']['decal_x'], $y + $g['r']['decal_y']];
}

/** Ligne pointillée (FPDF n'en a pas). */
function app_ligne_pointillee($pdf, float $x1, float $y1, float $x2, float $y2, float $tiret = 1.2, float $blanc = 1.0): void {
    $long = hypot($x2 - $x1, $y2 - $y1);
    if ($long <= 0) return;
    $dx = ($x2 - $x1) / $long; $dy = ($y2 - $y1) / $long;
    for ($d = 0; $d < $long; $d += $tiret + $blanc) {
        $f = min($long, $d + $tiret);
        $pdf->Line($x1 + $dx * $d, $y1 + $dy * $d, $x1 + $dx * $f, $y1 + $dy * $f);
    }
}

/**
 * Habillage d'une feuille de cartes : cadre de page, contour de chaque
 * carte, repères de coupe. $nb = nombre de cartes réellement posées.
 * À appeler après le dessin des cartes (le contour passe au-dessus).
 */
function app_cartes_habillage($pdf, array $g, int $nb, bool $verso = false, string $flip = 'long'): void {
    $r = $g['r'];
    if ($r['contour'] === 'aucun' && !$r['coupe'] && !$r['cadre']) return;
    $pdf->SetDrawColor(150, 150, 150);
    $pdf->SetLineWidth(0.15);
    if ($r['cadre']) {
        $pdf->Rect($r['marge_gauche'] + $r['decal_x'], $r['marge_haut'] + $r['decal_y'],
            $g['page_w'] - $r['marge_gauche'] - $r['marge_droite'], $g['page_h'] - $r['marge_haut'] - $r['marge_bas'], 'D');
    }
    $w = $g['cW']; $h = $g['cH'];
    $xs = []; $ys = [];
    for ($i = 0; $i < $nb; $i++) {
        [$x, $y] = app_cartes_position($g, $i, $verso, $flip);
        $xs[] = $x; $xs[] = $x + $w; $ys[] = $y; $ys[] = $y + $h;
        if ($r['contour'] === 'trait') $pdf->Rect($x, $y, $w, $h, 'D');
        elseif ($r['contour'] === 'pointilles') {
            app_ligne_pointillee($pdf, $x, $y, $x + $w, $y); app_ligne_pointillee($pdf, $x + $w, $y, $x + $w, $y + $h);
            app_ligne_pointillee($pdf, $x + $w, $y + $h, $x, $y + $h); app_ligne_pointillee($pdf, $x, $y + $h, $x, $y);
        }
    }
    if ($r['coupe'] && $nb > 0) {
        // Repères de coupe dans les marges extérieures seulement (comme chez
        // l'imprimeur) : un trait dans le prolongement de chaque bord de carte,
        // sans jamais empiéter sur une carte voisine.
        $e = 1; $l = 4;
        $xmin = min($xs); $xmax = max($xs); $ymin = min($ys); $ymax = max($ys);
        foreach (array_unique(array_map(fn($v) => round($v, 2), $xs)) as $cx) {
            if ($ymin - $e > 0) $pdf->Line($cx, max(0, $ymin - $e - $l), $cx, $ymin - $e);
            if ($ymax + $e < $g['page_h']) $pdf->Line($cx, $ymax + $e, $cx, min($g['page_h'], $ymax + $e + $l));
        }
        foreach (array_unique(array_map(fn($v) => round($v, 2), $ys)) as $cy) {
            if ($xmin - $e > 0) $pdf->Line(max(0, $xmin - $e - $l), $cy, $xmin - $e, $cy);
            if ($xmax + $e < $g['page_w']) $pdf->Line($xmax + $e, $cy, min($g['page_w'], $xmax + $e + $l), $cy);
        }
    }
    $pdf->SetDrawColor(0, 0, 0);
    $pdf->SetLineWidth(0.2);
}

/** Réglages de mise en page des cartes (enregistrés, ou ceux de l'aperçu en direct). */
function app_cartes_page(): array {
    $r = app_reglages_apercu('cartes') ?? app_reglages('cartes');
    return app_cartes_page_propre($r);
}

/** Documents réglables : code => [titre, icône, polices permises, réglages par défaut]. */
function app_documents(): array {
    $sec = ed_secondaire();
    return [
        'cartes' => ['Cartes scolaires', 'credit-card-2-front', ['helvetica', 'robotoc', 'times', 'courier'],
            ['police' => 'helvetica', 'echelle' => 100, 'couleur' => '#1e4fd8', 'modele' => 1, 'format' => 0, 'verso' => 0, 'signature' => 0] + APP_CARTES_PAGE + APP_CARTES_OPTIONS_DEFAUT],
        'bulletins' => ['Bulletins de notes', 'journal-text', ['robotoc', 'helvetica', 'times'],
            ['police' => ($sec && !est_technique()) ? 'robotoc' : 'helvetica', 'couleurs' => []]],
        'documents' => ['Autres documents', 'files', ['helvetica', 'robotoc', 'times', 'courier'],
            ['police' => 'helvetica', 'echelle' => 100, 'couleur' => '#1a2744', 'accent' => '#c8960a']],
    ];
}

/**
 * Bulletins : couleurs des cellules, des textes et des bordures, en plus des
 * rôles déjà en base (table pdf_couleur, « Couleurs bulletin »).
 * code => [libellé, [canal:couleur d'origine, …], couleur par défaut].
 * Canaux : T = texte, F = fond de case, D = bordure / trait.
 */
function app_bulletin_roles(): array {
    if (!ed_secondaire()) {
        return [
            'texte'   => ['Texte du bulletin', ['T:0,0,0'], '#000000'],
            'bordure' => ['Bordures des cases et cadres', ['D:0,0,0'], '#000000'],
        ];
    }
    return [
        'texte'         => ['Texte du bulletin', ['T:0,0,0'], '#000000'],
        'texte_titre'   => ['Titres (bulletin, école)', ['T:26,60,107'], '#1a3c6b'],
        'texte_clair'   => ['Texte sur les bandeaux foncés', ['T:255,255,255'], '#ffffff'],
        'texte_echec'   => ['Notes insuffisantes (rouge)', ['T:180,0,0'], '#b40000'],
        'texte_reussite'=> ['Bonnes notes (vert)', ['T:0,100,0', 'T:0,130,0'], '#006400'],
        'texte_bleu'    => ['Texte bleu (mentions, appréciations)', ['T:0,0,180'], '#0000b4'],
        'case_libelle'  => ['Cases des libellés (CLASSE, NOM…)', ['F:230,230,230'], '#e6e6e6'],
        'zebrage'       => ['Lignes alternées du tableau', ['F:238,242,248'], '#eef2f8'],
        'bordure'       => ['Bordures des cases et cadres', ['D:0,0,0'], '#000000'],
    ];
}

/** Rôles de la table pdf_couleur de l'école (libellé + couleur actuelle). */
function app_bulletin_roles_base(): array {
    try {
        $out = [];
        foreach (db_all("SELECT cle, libelle, r, g, b FROM pdf_couleur ORDER BY libelle") as $c) {
            if (!ed_secondaire() && preg_match('/arabe/i', (string) $c['libelle'])) continue;
            $out[$c['cle']] = [(string) $c['libelle'], sprintf('#%02x%02x%02x', $c['r'], $c['g'], $c['b'])];
        }
        return $out;
    } catch (\Throwable $e) { return []; }
}

/** Couleurs « de modèle » remplacées par la couleur de l'école. */
const APP_COULEURS_SOURCE = [
    'cartes'    => ['couleur' => ['30,79,216', '20,120,110']],
    'documents' => ['couleur' => ['26,39,68'], 'accent' => ['200,150,10']],
];

function app_hex_rgb(string $hex): ?array {
    return preg_match('/^#?([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', trim($hex), $m) ? [hexdec($m[1]), hexdec($m[2]), hexdec($m[3])] : null;
}

/** Réglages complets d'un document (défauts + valeurs de l'école). */
function app_reglages(string $doc): array {
    $docs = app_documents();
    if (!isset($docs[$doc])) return [];
    $tout = ed_reglages('apparence', []);
    $v = is_array($tout[$doc] ?? null) ? $tout[$doc] : [];
    $r = $v + $docs[$doc][3];
    if (!in_array($r['police'], $docs[$doc][2], true)) $r['police'] = $docs[$doc][3]['police'];
    if (isset($r['echelle'])) $r['echelle'] = max(90, min(115, (int) $r['echelle']));
    return $r;
}

/** Enregistre les réglages d'un document (ou de tous). */
function app_enregistrer(string $doc, array $valeurs): bool {
    $tout = ed_reglages('apparence', []);
    $tout[$doc] = $valeurs;
    return ed_reglages_enregistrer('apparence', $tout);
}

/** Applique l'apparence de l'école à un PDF (sans effet si FPDF n'a pas le crochet). */
function app_appliquer($pdf, string $doc, ?array $r = null): void {
    if (!is_object($pdf) || !property_exists($pdf, 'siges_police')) return;
    $r = $r ?? app_reglages($doc);
    if (!$r) return;
    $pdf->siges_police_dir = realpath(__DIR__ . '/../../secondaire/commun/pdf/font') . DIRECTORY_SEPARATOR;
    // Bulletins : Roboto condensée est déjà la police par défaut du général.
    // Bulletins : la police d'origine (Roboto condensée au général, Arial ailleurs) ne demande aucun changement.
    $pdf->siges_police = ($doc === 'bulletins' && $r['police'] === app_documents()['bulletins'][3]['police']) ? null : $r['police'];
    if (isset($r['echelle'])) $pdf->siges_echelle = $r['echelle'] / 100;
    $map = [];
    foreach (APP_COULEURS_SOURCE[$doc] ?? [] as $cle => $sources) {
        $rgb = app_hex_rgb((string) ($r[$cle] ?? ''));
        if ($rgb) foreach ($sources as $s) if ($s !== implode(',', $rgb)) $map[$s] = $rgb;
    }
    if ($doc === 'bulletins') {
        foreach (app_bulletin_roles() as $code => [$lib, $sources, $defaut]) {
            $rgb = app_hex_rgb((string) ($r['couleurs'][$code] ?? ''));
            if (!$rgb || strtolower((string) $r['couleurs'][$code]) === $defaut) continue;
            foreach ($sources as $s) $map[$s] = $rgb;
        }
    }
    $pdf->siges_couleurs = $map;
    if ($doc === 'bulletins' && $map) { $pdf->SetDrawColor(0, 0, 0); $pdf->SetTextColor(0, 0, 0); }   // état initial (noir) déjà converti
}

/** Réglages passés en GET pour l'aperçu en direct (prioritaires, non enregistrés). */
function app_reglages_apercu(string $doc): ?array {
    if (empty($_GET['app_apercu'])) return null;
    $r = app_reglages($doc);
    foreach (['police', 'couleur', 'accent'] as $k) if (isset($_GET['app_' . $k])) $r[$k] = (string) $_GET['app_' . $k];
    if (isset($_GET['app_echelle'])) $r['echelle'] = max(90, min(115, (int) $_GET['app_echelle']));
    if ($doc === 'cartes') {
        foreach (array_keys(APP_CARTES_PAGE) as $k) if (isset($_GET['app_' . $k])) $r[$k] = (string) $_GET['app_' . $k];
        $r = app_cartes_page_propre($r) + $r;
        foreach (array_keys(APP_CARTES_OPTIONS_DEFAUT) as $k) if (isset($_GET['app_' . $k])) $r[$k] = (string) $_GET['app_' . $k];
        $r = app_cartes_options_propre($r) + $r;
    }
    if ($doc === 'bulletins') {
        foreach (array_keys(app_bulletin_roles()) as $code) if (isset($_GET['app_c_' . $code]) && app_hex_rgb((string) $_GET['app_c_' . $code])) $r['couleurs'][$code] = strtolower((string) $_GET['app_c_' . $code]);
        foreach (array_keys(app_bulletin_roles_base()) as $cle) {
            $rgb = app_hex_rgb((string) ($_GET['app_pdf_' . $cle] ?? ''));
            if ($rgb) $GLOBALS['APP_PDF_COULEURS'][$cle] = $rgb;
        }
    }
    $docs = app_documents();
    if (!in_array($r['police'], $docs[$doc][2], true)) $r['police'] = $docs[$doc][3]['police'];
    return $r;
}

/** Raccourci pour les générateurs : réglages enregistrés, ou ceux de l'aperçu. */
function app_appliquer_doc($pdf, string $doc): void {
    app_appliquer($pdf, $doc, app_reglages_apercu($doc));
}
