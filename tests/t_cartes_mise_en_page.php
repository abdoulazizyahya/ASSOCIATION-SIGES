<?php
// Cartes scolaires : mise en page réglable sur la feuille A4 (18/12/2026).
require __DIR__ . '/_amorce.php';
require_once 'noyau/partage/apparence_docs.php';

// ── Calcul de la grille ──
$r = app_cartes_page_propre(APP_CARTES_PAGE);
$g = app_cartes_grille(85.6, 54, $r);
egal(10, $g['par_page'], 'par défaut : 10 cartes bancaires par A4');
egal([2, 5], [$g['nb_col'], $g['nb_lig']], 'par défaut : 2 colonnes × 5 rangées');
[$x, $y] = app_cartes_position($g, 9);
ok($x + 85.6 <= 210 - $r['marge_droite'] + 0.01 && $y + 54 <= 297 - $r['marge_bas'] + 0.01, 'la dernière carte reste dans les marges');
[$x0] = app_cartes_position($g, 0);
ok(abs($x0 - (210 - ($x + 85.6))) < 0.01, 'planche centrée horizontalement');

$ancien = app_cartes_page_propre(['marge_haut' => 8, 'marge_bas' => 8, 'marge_gauche' => 8, 'marge_droite' => 8, 'ecart_h' => 3, 'ecart_v' => 3, 'centrer' => 0]);
egal(8, app_cartes_grille(85.6, 54, $ancien)['par_page'], 'anciens réglages (8 mm, 3 mm) : 8 cartes, comme avant');
egal([8.0, 8.0], app_cartes_position(app_cartes_grille(85.6, 54, $ancien), 0), 'non centré : première carte au coin des marges');

// Verso : reflet exact sur la feuille, même avec des marges inégales.
$asym = app_cartes_page_propre(['marge_gauche' => 20, 'marge_droite' => 5, 'ecart_h' => 4, 'ecart_v' => 3, 'centrer' => 0, 'decal_x' => 1.5, 'decal_y' => -1]);
$ga = app_cartes_grille(85.6, 54, $asym);
[$xr, $yr] = app_cartes_position($ga, 0);
[$xv, $yv] = app_cartes_position($ga, 0, true, 'long');
ok(abs(($xr - 1.5) + 85.6 + ($xv - 1.5) - 210) < 0.01 && $yr === $yv, 'verso bord long : au dos exact de la carte, décalage d\'imprimante conservé');
[$xc, $yc] = app_cartes_position($ga, 0, true, 'short');
ok(abs(($yr + 1) + 54 + ($yc + 1) - 297) < 0.01 && $xc === $xr, 'verso bord court : reflet vertical');

// Bornes et saisies invalides.
$b = app_cartes_page_propre(['marge_haut' => '999', 'ecart_v' => '2,5', 'decal_x' => '-80', 'marge_bas' => 'abc', 'contour' => '<x>']);
egal([60.0, 2.5, -20.0, 6.0, 'aucun'], [$b['marge_haut'], $b['ecart_v'], $b['decal_x'], $b['marge_bas'], $b['contour']], 'valeurs bornées, virgule acceptée, erreurs remplacées');
egal(1, app_cartes_grille(210, 297, $r)['par_page'], 'format A4 entier : une carte réduite à la zone utile');

// ── PDF réel : planche d'aperçu d'un élève d'une école secondaire locale ──
$code = null;
foreach (assoc_all("SELECT code FROM etablissement WHERE type_enseignement='secondaire' ORDER BY id") as $e) {
    if (ecole($e['code']) && db_one("SELECT id FROM format_carte WHERE id=1") && db_one("SELECT e.id FROM eleve e JOIN inscription i ON i.id_eleve=e.id WHERE e.statut='actif' LIMIT 1")) { $code = $e['code']; break; }
}
if ($code === null) passer('aucune école secondaire locale avec des élèves');
$el = db_one("SELECT e.id, i.id_annee FROM eleve e JOIN inscription i ON i.id_eleve=e.id WHERE e.statut='actif' ORDER BY i.id_annee DESC LIMIT 1");
$_GET = ['annee' => $el['id_annee'], 'eleve' => $el['id'], 'modele' => '2', 'format' => '1', 'verso' => '1',
         'app_apercu' => '1', 'app_planche' => '1', 'app_contour' => 'pointilles', 'app_coupe' => '1', 'app_cadre' => '1'];
ob_start();
include 'secondaire/commun/pdf/cartes.php';
$pdf = ob_get_clean();
ok(str_starts_with($pdf, '%PDF'), "$code : planche de cartes générée");
egal(2, preg_match_all('#/Type /Page\b#', $pdf), "$code : une feuille recto + une feuille verso");
egal(10, $per_pag, "$code : 10 cartes sur la planche");
if (getenv('CARTES_PDF')) file_put_contents(getenv('CARTES_PDF'), $pdf);
