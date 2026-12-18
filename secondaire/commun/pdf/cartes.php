<?php
// ── PDF : Cartes scolaires ────────────────────────────────────
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../noyau/connexion.php';
require_once __DIR__ . '/../../../noyau/fonctions.php';
require_once __DIR__ . '/verif_carte_lib.php';

$id_format = (int)($_GET['format'] ?? 1);
$id_modele = max(1, min(7, (int)($_GET['modele'] ?? 1)));   // 6 = modèle du concepteur, 7 = lycée bilingue illustré (recto-verso)
$id_annee  = (int)($_GET['annee']  ?? 0);
$id_classe = (int)($_GET['classe'] ?? 0);
$id_eleve  = (int)($_GET['eleve']  ?? 0);
$dl        = ($_GET['dl'] ?? '0') === '1';
$verso     = ($_GET['verso'] ?? '0') === '1';

// Accès public via le QR code de la carte (jeton "vh" = hash de vérification
// déjà calculé pour cette carte précise) : uniquement en mode mono-élève —
// la personne qui scanne n'a pas forcément de compte dans le système (voir
// verif/carte.php). En dehors de ce cas, connexion normale exigée.
$vh_verif = (string)($_GET['vh'] ?? '');
$acces_public = $vh_verif !== '' && $id_eleve > 0 && $id_annee > 0
    && hash_equals(carte_verif_hash($id_eleve, $id_annee), $vh_verif);
if (!$acces_public) {
    exiger_connexion();
    // Enseignant / SG : seulement leurs classes (classe entière ou élève).
    exiger_acces_classe_secondaire($id_classe);
    exiger_acces_eleve_secondaire($id_eleve);
}

require_once __DIR__ . '/fpdf.php';
require_once __DIR__ . '/header_pdf.php'; // pour pdf_u() (encodage UTF-8 -> Windows-1252 attendu par FPDF)
require_once __DIR__ . '/qrcode.php';
require_once __DIR__ . '/carte_modele7.php';   // modèle 7 (recto + verso dédiés)
require_once __DIR__ . '/cartes_modeles.php';  // modèles 1 à 5 (recto + verso assortis)
// Sélection de l'onglet « Cartes & certificats » (sel=1) : plusieurs classes, niveaux…
$selection = null;
if (!$acces_public && isset($_GET['sel'])) {
    require_once __DIR__ . '/../../../noyau/partage/eleves/_documents_lib.php';
    $selection = documents_selection();
    $id_annee  = (int) (get_annee_active()['id'] ?? 0);
    $id_classe = $id_eleve = 0;
}
// Sens de retournement physique de la pile de feuilles pour l'impression du
// verso : 'long' = retournement bord long (gauche/droite, comme un livre) →
// on inverse les colonnes ; 'short' = bord court (haut/bas, comme un bloc-
// notes) → on inverse les lignes. Doit correspondre à la manière dont
// l'utilisateur retourne physiquement la pile dans le bac de l'imprimante.
$flip      = ($_GET['flip'] ?? 'long') === 'short' ? 'short' : 'long';

$format = db_one("SELECT * FROM format_carte WHERE id=?", [$id_format]);
if (!$format) die('Format introuvable.');

$where = ["e.statut='actif'"];
$params = [];
if ($id_eleve)  { $where[] = "e.id=?";       $params[] = $id_eleve; }
if ($id_classe) { $where[] = "i.id_classe=?"; $params[] = $id_classe; }
if ($selection !== null) $where[] = 'e.id IN (' . (implode(',', $selection) ?: '0') . ')';
$sql_where = 'WHERE ' . implode(' AND ', $where);

$eleves = db_all(
    "SELECT e.*, c.designation AS classe, i.id_classe AS id_classe_insc
     FROM eleve e
     LEFT JOIN inscription i ON i.id_eleve=e.id AND i.id_annee=$id_annee
     LEFT JOIN classe c ON c.id=i.id_classe
     $sql_where ORDER BY e.nom, e.prenom", $params);

if (empty($eleves)) die('Aucun élève trouvé.');
if ($selection !== null) $eleves = documents_ordonner($eleves, $selection, 'id');

$etab  = get_etablissement();
$annee = db_one("SELECT * FROM annee_scolaire WHERE id=?", [$id_annee]) ?? ['libelle' => '—'];

// Tuteur principal de chaque élève (pour le contact affiché au verso) :
// une seule requête groupée plutôt qu'une requête par élève dans la boucle.
$tuteurs_idx = [];
if ($verso) {
    $ids_e = array_column($eleves, 'id');
    $in_ph = implode(',', array_fill(0, count($ids_e), '?'));
    foreach (db_all("SELECT * FROM tuteur WHERE id_eleve IN ($in_ph) ORDER BY id", $ids_e) as $t) {
        if (!isset($tuteurs_idx[$t['id_eleve']])) $tuteurs_idx[$t['id_eleve']] = $t; // le premier = principal
    }
}

// ── Dimensions et mise en page (Apparence des documents → Cartes) ──
// Marges, écarts entre cartes, centrage, décalage d'imprimante, contour et
// repères de coupe réglables par l'école ; par défaut 10 cartes CR80 par A4.
require_once __DIR__ . '/../../../noyau/partage/apparence_docs.php';
$page_w  = 210; $page_h = 297;
$grille  = app_cartes_grille((float) $format['largeur_mm'], (float) $format['hauteur_mm'], app_cartes_page(), $page_w, $page_h);
$cW      = $grille['cW'];
$cH      = $grille['cH'];
$per_pag = $grille['par_page'];
// Aperçu (Apparence des documents) : la feuille entière remplie avec l'élève d'exemple.
if (!empty($_GET['app_apercu']) && ($_GET['app_planche'] ?? '') === '1' && count($eleves) === 1) $eleves = array_fill(0, $per_pag, $eleves[0]);

// ── Concepteur : une seule carte, page à sa taille (rendu rapide) ──
// face=recto|verso|tous ; plan=1 : renvoie en JSON les blocs de chaque face
// (cadres par défaut, textes modifiables) au lieu du PDF.
if (!empty($_GET['carte_seule']) && !$acces_public) {
    require_once __DIR__ . '/../../../noyau/partage/gabarits.php';
    $el = $eleves[0];
    $face = in_array($_GET['face'] ?? '', ['verso', 'tous'], true) ? $_GET['face'] : 'recto';
    if (!empty($_GET['plan'])) $face = 'tous';
    cm_avec_verso($verso || !empty(app_reglages('cartes')['verso']));   // comme à l'impression habituelle de l'école
    $tuteur = db_one("SELECT * FROM tuteur WHERE id_eleve=? ORDER BY id LIMIT 1", [(int) $el['id']]);
    bulletin_fixer_langue((int) ($el['id_classe_insc'] ?? 0));
    $pdf = new FPDF('L', 'mm', [85.6, 54]);
    $pdf->siges_copyright_auto = false;   // page = la carte : pas de mention en bas
    app_appliquer_doc($pdf, 'cartes');
    $pdf->SetMargins(0, 0, 0);
    $pdf->SetAutoPageBreak(false);
    if ($face !== 'verso') { $pdf->AddPage(); ('dessiner_carte_' . $id_modele)($pdf, $el, $etab, $annee, 0, 0, 85.6, 54); }
    if ($face !== 'recto') {
        $pdf->AddPage();
        if ($id_modele === 7) dessiner_carte_7_verso($pdf, $el, $etab, $annee, 0, 0, 85.6, 54);
        elseif ($id_modele <= 5) cm_verso($id_modele, $pdf, $el, $etab, $annee, $tuteur, 0, 0, 85.6, 54);
        else dessiner_carte_verso($pdf, $el, $etab, $tuteur, 0, 0, 85.6, 54);
    }
    if (!empty($_GET['plan'])) {
        header('Content-Type: application/json; charset=utf-8');
        $plan = cm_plan();
        echo json_encode(['recto' => array_values($plan['recto']), 'verso' => array_values($plan['verso'])], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $pdf->Output('I', 'carte_modele' . $id_modele . '.pdf');
    exit;
}

$pdf = new FPDF('P', 'mm', 'A4');
app_appliquer_doc($pdf, 'cartes');   // Apparence des documents
$pdf->SetMargins(0, 0, 0);
$pdf->SetAutoPageBreak(false);
cm_avec_verso($verso);   // réglages « au verso » repliés sur le recto si on n'imprime pas le verso

// Chaque page ("lot" de per_pag élèves) est traitée en recto puis, si
// demandé, immédiatement suivie de sa page verso : ainsi, une fois la pile
// imprimée en recto puis retournée et réinsérée pour le verso, la page N
// (recto du lot N) est directement suivie physiquement par la page verso du
// MÊME lot — jamais décalée par rapport aux autres lots.
$fn_recto = 'dessiner_carte_' . $id_modele;
require_once __DIR__ . '/../../../noyau/partage/gabarits.php';

// saut=1 : chaque classe commence sur une nouvelle feuille.
$groupes = [];
foreach ($eleves as $el) $groupes[($_GET['saut'] ?? '') === '1' ? (int) $el['id_classe_insc'] : 0][] = $el;
$lots = [];
foreach ($groupes as $g) array_push($lots, ...array_chunk($g, $per_pag));
foreach ($lots as $lot) {
    // ── Recto ──────────────────────────────────────────────────
    $pdf->AddPage();
    foreach ($lot as $pos => $el) {
        [$x, $y] = app_cartes_position($grille, $pos);
        bulletin_fixer_langue((int) ($el['id_classe_insc'] ?? 0));   // section anglophone : carte en anglais d'abord
        $fn_recto($pdf, $el, $etab, $annee, $x, $y, $cW, $cH);
    }
    app_cartes_habillage($pdf, $grille, count($lot));

    // ── Verso (positions en miroir selon le sens de retournement) ─
    if ($verso) {
        $pdf->AddPage();
        foreach ($lot as $pos => $el) {
            [$x, $y] = app_cartes_position($grille, $pos, true, $flip);   // reflet selon le sens de retournement
            bulletin_fixer_langue((int) ($el['id_classe_insc'] ?? 0));
            if ($id_modele === 7) dessiner_carte_7_verso($pdf, $el, $etab, $annee, $x, $y, $cW, $cH);   // face institutionnelle du modèle
            elseif ($id_modele <= 5) cm_verso($id_modele, $pdf, $el, $etab, $annee, $tuteurs_idx[$el['id']] ?? null, $x, $y, $cW, $cH);
            else dessiner_carte_verso($pdf, $el, $etab, $tuteurs_idx[$el['id']] ?? null, $x, $y, $cW, $cH);
        }
        app_cartes_habillage($pdf, $grille, count($lot), true, $flip);
    }
}

$pdf->Output($dl ? 'D' : 'I', 'cartes_scolaires_modele' . $id_modele . '_' . date('Ymd') . '.pdf');

// ════════════════════════════════════════════════
// MODÈLES 1 À 5 — refondus le 18/12/2026 (cartes_modeles.php) : recto
// complet + verso assorti, couleurs tirées du logo, QR / bloc signature /
// date réglables dans Apparence des documents → Cartes scolaires.
// ════════════════════════════════════════════════
function dessiner_carte_1(FPDF $pdf, array $el, array $etab, array $annee, float $x, float $y, float $cW, float $cH): void { cm_recto(1, $pdf, $el, $etab, $annee, $x, $y, $cW, $cH); }
function dessiner_carte_2(FPDF $pdf, array $el, array $etab, array $annee, float $x, float $y, float $cW, float $cH): void { cm_recto(2, $pdf, $el, $etab, $annee, $x, $y, $cW, $cH); }
function dessiner_carte_3(FPDF $pdf, array $el, array $etab, array $annee, float $x, float $y, float $cW, float $cH): void { cm_recto(3, $pdf, $el, $etab, $annee, $x, $y, $cW, $cH); }
function dessiner_carte_4(FPDF $pdf, array $el, array $etab, array $annee, float $x, float $y, float $cW, float $cH): void { cm_recto(4, $pdf, $el, $etab, $annee, $x, $y, $cW, $cH); }
function dessiner_carte_5(FPDF $pdf, array $el, array $etab, array $annee, float $x, float $y, float $cW, float $cH): void { cm_recto(5, $pdf, $el, $etab, $annee, $x, $y, $cW, $cH); }

// Photo de l'élève (chemin réel ou avatar par défaut selon le sexe — même
// repli que les bulletins/tableau d'honneur), utilisée à la fois pour la
// photo affichée sur la carte et pour celle incrustée dans le QR.
// MODÈLE 6 — modèle dessiné par l'école (Paramètres → Apparence des
// documents → Concepteur), rendu par noyau/partage/gabarits.php.
function dessiner_carte_6(FPDF $pdf, array $el, array $etab, array $annee,
                         float $x, float $y, float $cW, float $cH): void {
    static $gab = null;
    if ($gab === null) $gab = gab_charger('carte', !empty($_GET['gab_brouillon']));
    gab_rendre($pdf, $gab, $x, $y, $cW, $cH, gab_vars_eleve($el) + gab_vars_ecole($etab, (string) ($annee['libelle'] ?? '')), [
        'logo'  => gab_logo($etab),
        'photo' => fn() => carte_photo_path($el),
        'qr'    => fn() => carte_qr_tmp($el, $annee),   // supprimé en fin de requête
    ]);
}

function carte_photo_path(array $el): string {
    $photo_path = !empty($el['photo']) ? photo_sec_fichier_tmp((int) $el['id']) : '';
    if ($photo_path && is_file($photo_path)) return $photo_path;
    $avatar = (strtoupper($el['sexe'] ?? '') === 'F') ? 'fille.png' : 'garcon.png';
    return __DIR__ . '/../../../assets/img/avatars/' . $avatar;
}

// Incruste la photo de l'élève au centre du QR (même principe que
// secondaire/general/pages/bulletins/pdf.php::qr_incruster_photo() / le tableau d'honneur —
// dupliquée ici par convention du projet, pas de dépendance croisée entre
// documents).
function carte_qr_incruster_photo($qr_img, string $photo_path): void {
    if ($photo_path === '' || !is_file($photo_path)) return;
    $photo = @imagecreatefromstring(file_get_contents($photo_path));
    if (!$photo) return;
    $w = imagesx($qr_img); $h = imagesy($qr_img);
    $logo_size = (int) round($w * 0.22);
    $pad = (int) round($w * 0.012);
    $box = $logo_size + $pad * 2;
    $bx = (int) (($w - $box) / 2); $by = (int) (($h - $box) / 2);
    $blanc = imagecolorallocate($qr_img, 255, 255, 255);
    imagefilledrectangle($qr_img, $bx, $by, $bx + $box - 1, $by + $box - 1, $blanc);
    $pw = imagesx($photo); $ph = imagesy($photo);
    $cote = min($pw, $ph);
    $sx = (int) (($pw - $cote) / 2); $sy = (int) (($ph - $cote) / 2);
    imagecopyresampled($qr_img, $photo, $bx + $pad, $by + $pad, $sx, $sy, $logo_size, $logo_size, $cote, $cote);
}

// Un seul fichier par élève et par impression (l'aperçu remplit la planche avec le
// même élève ; FPDF ne relit pas deux fois la même image) ; supprimé en fin de requête.
function carte_qr_tmp(array $el, array $annee): string {
    static $memo = [];
    $cle = (int) $el['id'] . '|' . (int) ($annee['id'] ?? 0);
    if (isset($memo[$cle]) && is_file($memo[$cle])) return $memo[$cle];
    $verif_url = carte_verif_url((int)$el['id'], (int)($annee['id'] ?? 0));
    $qr_tmp = tempnam(sys_get_temp_dir(), 'abzqr_') . '.png';
    // Correction d'erreur élevée ('qr-h') : indispensable dès qu'une photo
    // est incrustée au centre (tolère ~30% de perte de modules).
    $qr_gen = new QRCode($verif_url, ['s' => 'qr-h']);
    $qr_img = $qr_gen->render_image();
    carte_qr_incruster_photo($qr_img, carte_photo_path($el));
    imagepng($qr_img, $qr_tmp);
    if (!$memo) register_shutdown_function(function () use (&$memo) { foreach ($memo as $f) @unlink($f); });
    return $memo[$cle] = $qr_tmp;
}

// ════════════════════════════════════════════════
// VERSO du modèle 6 (concepteur) — les modèles 1-5 et 7 ont leur propre verso.
function dessiner_carte_verso(FPDF $pdf, array $el, array $etab, ?array $tuteur,
                               float $x, float $y, float $cW, float $cH): void
{
    // Même cadre que le recto (taille identique = alignement garanti au
    // retournement physique de la feuille).
    $pdf->SetDrawColor(30, 79, 216);
    $pdf->SetLineWidth(0.3);
    if (method_exists($pdf, 'RoundedRect')) {
        $pdf->RoundedRect($x, $y, $cW, $cH, 1.2, 'D');
    } else {
        $pdf->Rect($x, $y, $cW, $cH, 'D');
    }
    $pdf->SetLineWidth(0.2);

    // ── Bandeau entête (identique au recto, pour la cohérence visuelle) ──
    $hHead = $cH * 0.16;
    $pdf->SetFillColor(30, 79, 216);
    $pdf->Rect($x, $y, $cW, $hHead, 'F');
    $pdf->SetTextColor(255, 255, 255);
    $fs = max(4, min(6, $cW / 14));
    $pdf->SetFont('Arial', 'B', $fs);
    $pdf->SetXY($x + 1, $y + $hHead / 2 - $fs / 4.5);
    $pdf->Cell($cW - 2, 3, pdf_u(bl_barre('EN CAS DE PERTE, RETOURNER À / IF FOUND, RETURN TO') . ' :'), 0, 0, 'C');

    $pdf->SetTextColor(0);
    $yb  = $y + $hHead + 1.5;
    $pad = 1.5;
    $wb  = $cW - 2 * $pad;
    $fsB = max(4, min(6, $cW / 13));

    // ── Coordonnées de l'établissement ────────────────────────────
    $pdf->SetXY($x + $pad, $yb);
    $pdf->SetFont('Arial', 'B', $fsB);
    $pdf->MultiCell($wb, 3, pdf_u(strtoupper((bulletin_en() && !empty($etab['nom_en']) ? $etab['nom_en'] : ($etab['nom_fr'] ?? APP_NOM)))), 0, 'C');
    $pdf->SetFont('Arial', '', max(3.8, $fsB - 1));
    $pdf->SetX($x + $pad);
    $coord = trim(($etab['ville'] ?? '') . ($etab['telephone'] ? ' · Tél./Phone ' . $etab['telephone'] : ''));
    $pdf->MultiCell($wb, 3, pdf_u($coord ?: '—'), 0, 'C');

    // ── Contact tuteur / parent + adresse de l'élève ──────────────
    $pdf->Ln(0.5);
    $pdf->SetX($x + $pad);
    $pdf->SetFont('Arial', 'B', max(3.8, $fsB - 1));
    $pdf->Cell($wb, 3, pdf_u('Contact parent/tuteur — Guardian :'), 0, 1, 'L');
    $pdf->SetX($x + $pad);
    $pdf->SetFont('Arial', '', max(3.8, $fsB - 1));
    $contact_tuteur = $tuteur
        ? trim(($tuteur['nom'] ?? '') . ' ' . ($tuteur['prenom'] ?? '')) . ($tuteur['telephone'] ? ' — ' . $tuteur['telephone'] : '')
        : '—';
    $pdf->MultiCell($wb, 3, pdf_u($contact_tuteur), 0, 'L');

    if (!empty($el['adresse'])) {
        $pdf->SetX($x + $pad);
        $pdf->SetFont('Arial', 'B', max(3.8, $fsB - 1));
        $pdf->Cell($wb, 3, pdf_u('Adresse/Address :'), 0, 1, 'L');
        $pdf->SetX($x + $pad);
        $pdf->SetFont('Arial', '', max(3.8, $fsB - 1));
        $pdf->MultiCell($wb, 3, pdf_u(mb_strimwidth($el['adresse'], 0, 60, '…')), 0, 'L');
    }

    // ── Signature (bas de carte) ───────────────────────────────────
    $ySig = $y + $cH - 9;
    $pdf->SetFont('Arial', 'I', max(3.5, $fsB - 1.5));
    $pdf->SetXY($x + $pad, $ySig);
    $pdf->Cell($wb, 3, pdf_u('Signature / Cachet — Stamp'), 0, 1, 'C');
    $pdf->SetFont('Arial', 'B', max(3.8, $fsB - 1));
    $pdf->SetX($x + $pad);
    $pdf->Cell($wb, 4, pdf_u(strtoupper(bt($etab['chef_etablissement'] ?? 'LE PROVISEUR', $etab['chef_etablissement_en'] ?? 'THE PRINCIPAL'))), 0, 0, 'C');

    // Signature numérique (sur demande uniquement, jamais automatique).
    if (($_GET['signature'] ?? (app_reglages('cartes')['signature'] ? '1' : '0')) === '1') {
        $sig_w = min($wb * 0.22, 14);
        $sig_h = 8;
        $sx = $x + $cW - $pad - $sig_w;
        $sy = $ySig - 0.5;
        pdf_signature_appliquer($pdf, 'carte_verso', 'chef_etablissement', $x, $y, $cW, $cH, [
            'x_pct' => ($sx - $x) / $cW * 100, 'y_pct' => ($sy - $y) / $cH * 100,
            'w_pct' => $sig_w / $cW * 100, 'h_pct' => $sig_h / $cH * 100,
        ]);
    }
}
