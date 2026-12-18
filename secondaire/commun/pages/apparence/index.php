<?php
// secondaire/commun/pages/apparence/index.php — Paramètres → Apparence des
// documents (11/11/2026), primaire et secondaire : police, taille du texte,
// couleurs et modèles par défaut des cartes scolaires, des bulletins et des
// autres documents PDF, avec un aperçu PDF réel qui se met à jour en direct.
// Moteur : noyau/partage/apparence_docs.php (crochet siges_* des fpdf.php).
require_once __DIR__ . '/../../../../config/config.php';
require_once __DIR__ . '/../../../../noyau/connexion.php';
require_once __DIR__ . '/../../../../noyau/fonctions.php';
require_once __DIR__ . '/../../../../noyau/partage/apparence_docs.php';
require_once __DIR__ . '/../analyse/_analyse_lib.php';
require_once __DIR__ . '/../../../../bd/lib/pdf_arabe.php';

$sec = ed_secondaire();
exiger_role($sec ? ['ADMIN', 'PROVISEUR', 'FONDATEUR'] : ['DIRECTEUR', 'FONDATEUR']);
$docs = app_documents();
$onglet = isset($docs[$_GET['onglet'] ?? '']) ? $_GET['onglet'] : 'cartes';
$technique = $sec && est_technique();
// Police ARABE des bulletins (école islamique « arabe / français », 12/12/2026).
$arabe = $sec && langue_enseignement_reelle() === 'arabe_francais';
$polices_ar = $arabe ? ar_polices_disponibles() : [];

// ── Enregistrement ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $doc = isset($docs[$_POST['doc'] ?? '']) ? $_POST['doc'] : 'cartes';
    $action = $_POST['action'] ?? 'enregistrer';
    if ($action === 'reinitialiser') {
        app_enregistrer($doc, []);
        if ($doc === 'bulletins') {   // rôles en base remis aux couleurs d'origine
            $origine = ed_secondaire()
                ? array_map(fn($d) => [$d['r'], $d['g'], $d['b']], pdf_couleurs_defaut_secondaire())
                : ['groupe_competence' => [45, 231, 218], 'ligne_alternee' => [227, 227, 227], 'ligne_rayee' => [249, 249, 249], 'entete_section' => [65, 165, 165],
                   'cellule_resultat' => [228, 228, 228], 'entete_bleu' => [146, 220, 255], 'colonne_annuelle' => [250, 214, 165]];
            foreach ($origine as $cle => [$cr, $cg, $cb]) db_exec("UPDATE pdf_couleur SET r=?, g=?, b=? WHERE cle=?", [$cr, $cg, $cb, $cle]);
        }
        flash_set('succes', $docs[$doc][0] . ' : apparence remise par défaut.');
    } else {
        $v = [];
        $police = (string) ($_POST['police'] ?? '');
        $v['police'] = in_array($police, $docs[$doc][2], true) ? $police : $docs[$doc][3]['police'];
        if (isset($docs[$doc][3]['echelle'])) $v['echelle'] = max(90, min(115, (int) ($_POST['echelle'] ?? 100)));
        foreach (['couleur', 'accent'] as $k) {
            if (isset($docs[$doc][3][$k])) $v[$k] = app_hex_rgb((string) ($_POST[$k] ?? '')) ? strtolower((string) $_POST[$k]) : $docs[$doc][3][$k];
        }
        if ($doc === 'bulletins') {
            $v['couleurs'] = [];
            foreach (app_bulletin_roles() as $code => $role) {
                $hx = strtolower((string) ($_POST['c_' . $code] ?? ''));
                if (app_hex_rgb($hx) && $hx !== $role[2]) $v['couleurs'][$code] = $hx;
            }
            if ($polices_ar) {
                $pa = (string) ($_POST['police_ar'] ?? '');
                $v['police_ar'] = isset($polices_ar[$pa]) ? $pa : AR_POLICE_DEFAUT;
            }
            foreach (array_keys(app_bulletin_roles_base()) as $cle) {
                $rgb = app_hex_rgb((string) ($_POST['pdf_' . $cle] ?? ''));
                if ($rgb) db_exec("UPDATE pdf_couleur SET r=?, g=?, b=? WHERE cle=?", [$rgb[0], $rgb[1], $rgb[2], $cle]);
            }
        }
        if ($doc === 'cartes') {
            $v['modele'] = max(1, min(7, (int) ($_POST['modele'] ?? 1)));
            $v['format'] = max(0, (int) ($_POST['format'] ?? 0));
            $v['verso'] = !empty($_POST['verso']) ? 1 : 0;
            $v['signature'] = !empty($_POST['signature']) ? 1 : 0;
            $v += app_cartes_page_propre($_POST);   // mise en page sur la feuille A4
            if ($sec) $v += app_cartes_options_propre($_POST);   // QR, bloc signature, titre, date, couleurs (modèles 1-5)
        }
        app_enregistrer($doc, $v);
        // « Même police partout » : la police choisie est reportée sur les autres documents.
        if ($action === 'partout') {
            foreach ($docs as $d => $def) {
                if ($d === $doc || !in_array($v['police'], $def[2], true)) continue;
                $r = app_reglages($d); $r['police'] = $v['police'];
                app_enregistrer($d, $r);
            }
            flash_set('succes', 'Police « ' . APP_POLICES[$v['police']][0] . ' » appliquée à tous les documents.');
        } else {
            flash_set('succes', $docs[$doc][0] . ' : apparence enregistrée.');
        }
    }
    rediriger('secondaire/commun/pages/apparence/index.php?onglet=' . $doc);
}

$r = app_reglages($onglet);

// ── Aperçu : un élève réel de l'école ───────────────────────────────
$an = ed_annee();
$premier = null;
foreach (ed_classes() as $c) { $l = ed_eleves((int) $c['id']); if ($l) { $premier = $l[0]; break; } }
$trims = array_values(array_filter(an_periodes(), fn($p) => $p['cle'] !== 'annee'));
$id_trim = (int) ($trims[0]['id'] ?? 0);
$apercus = [];
if ($onglet === 'cartes' && $premier) {
    $apercus['carte'] = ['Carte de ' . ed_nom($premier), $sec
        ? APP_URL . '/secondaire/commun/pdf/cartes.php?annee=' . $an['id'] . '&eleve=' . (int) $premier['id']
        : APP_URL . '/primaire/pdf/cartes.php?id=' . (int) $premier['id']];
}
if ($onglet === 'bulletins' && $premier && $id_trim) {
    $apercus['bulletin'] = ['Bulletin de ' . ed_nom($premier), $sec
        ? APP_URL . '/secondaire/' . ($technique ? 'technique' : 'general') . '/pages/bulletins/pdf.php?eleve=' . (int) $premier['id'] . '&annee=' . $an['id'] . '&trim=' . $id_trim . ($arabe ? '&langue=ar' : '')
        : APP_URL . '/primaire/pdf/bulletin_trimestriel.php?id=' . (int) $premier['id'] . '&trim=' . $id_trim];
}
if ($onglet === 'documents') {
    $apercus['couverture'] = ['Couverture de bulletin (vierge)', APP_URL . '/secondaire/commun/pages/couvertures/pdf.php?vierge=1'];
    $apercus['effectifs'] = ['Effectifs par classe', APP_URL . '/secondaire/commun/pages/impression/pdf.php?doc=effectifs'];
    $apercus['badges'] = ['Badges du personnel', APP_URL . '/secondaire/commun/pages/impression/pdf.php?doc=badges'];
}
if ($sec) {
    $formats = db_all("SELECT id, libelle, largeur_mm, hauteur_mm FROM format_carte ORDER BY id");
} else {
    $formats = [['id' => 1, 'libelle' => 'Carte bancaire (CR80)', 'largeur_mm' => 85.6, 'hauteur_mm' => 54],
                ['id' => 2, 'libelle' => 'ISO carte étudiant', 'largeur_mm' => 105, 'hauteur_mm' => 74],
                ['id' => 3, 'libelle' => 'A4 pleine page', 'largeur_mm' => 210, 'hauteur_mm' => 297]];
}
$modeles_carte = app_cartes_modeles($sec);
$palettes = [
    'cartes' => ['#1e4fd8' => 'Bleu (d\'origine)', '#1a2744' => 'Marine SIGES', '#1e7c50' => 'Vert', '#c0392b' => 'Rouge', '#7a1f5c' => 'Bordeaux', '#14786e' => 'Sarcelle'],
    'documents' => ['#1a2744' => 'Marine SIGES', '#1e4fd8' => 'Bleu', '#1e7c50' => 'Vert', '#c0392b' => 'Rouge', '#4b2c83' => 'Violet', '#333333' => 'Anthracite'],
];

$titre_page = 'Apparence des documents';
require_once __DIR__ . '/../../../../noyau/layout/header.php';
?>
<style>
.app-police{border:1.5px solid #e5e7eb;border-radius:10px;padding:8px 12px;cursor:pointer;display:flex;align-items:center;gap:10px;margin-bottom:6px;transition:border-color .15s,background .15s}
.app-police:hover{border-color:#c8960a}
.app-police.actif{border-color:#1a2744;background:#f3f6fb}
.app-police .ex{font-size:1.05rem;color:#1a2744;min-width:120px}
.app-police .lib{font-size:.78rem;color:#6b7280}
.app-pastille{width:28px;height:28px;border-radius:50%;border:2px solid #fff;box-shadow:0 0 0 1.5px #d1d5db;cursor:pointer;display:inline-block}
.app-pastille.actif{box-shadow:0 0 0 2.5px #1a2744}
.app-police-ar{border:1.5px solid #e5e7eb;border-radius:10px;padding:8px 12px;cursor:pointer;display:block;margin-bottom:6px;transition:border-color .15s,background .15s}
.app-police-ar:hover{border-color:#c8960a}
.app-police-ar.actif{border-color:#1a2744;background:#f3f6fb}
.app-police-ar .ar{direction:ltr;unicode-bidi:bidi-override;text-align:right;color:#1a2744;line-height:1.7;white-space:nowrap;overflow:hidden}
.app-police-ar .lib{font-size:.78rem;color:#6b7280}
#app-apercu{width:100%;height:640px;border:0;border-radius:10px;background:#525659}
</style>

<div class="page-titre">
  <h4><i class="bi bi-palette me-1 text-primary"></i>Apparence des documents</h4>
  <div class="sub">Police, taille du texte, couleurs et modèles par défaut des documents imprimés de l'école — l'aperçu à droite est le vrai PDF, mis à jour en direct.</div>
</div>

<ul class="nav nav-tabs mb-3" style="border-bottom:2px solid #e5e7eb">
  <?php foreach ($docs as $k => $d): ?>
  <li class="nav-item"><a class="nav-link <?= $onglet === $k ? 'active' : '' ?>" href="?onglet=<?= $k ?>"><i class="bi bi-<?= $d[1] ?> me-1"></i><?= h($d[0]) ?></a></li>
  <?php endforeach; ?>
</ul>

<div class="card mb-3" style="border-left:4px solid #c8960a">
  <div class="card-body d-flex flex-wrap align-items-center gap-3 py-2">
    <div style="width:42px;height:42px;border-radius:10px;background:#fbf1d6;display:flex;align-items:center;justify-content:center"><i class="bi bi-vector-pen" style="color:#8a6400;font-size:1.3rem"></i></div>
    <div class="flex-grow-1">
      <div class="fw-semibold" style="font-size:.92rem">Concepteur de modèles — personnalisation complète</div>
      <div class="text-muted" style="font-size:.78rem">Dessinez votre propre document : déplacez et redimensionnez le logo, la photo, le QR et chaque texte, colorez les mots un par un, ajoutez formes et images.</div>
    </div>
    <a href="<?= APP_URL ?>/secondaire/commun/pages/apparence/concepteur.php?type=carte" class="btn btn-primary btn-sm"><i class="bi bi-credit-card-2-front me-1"></i>Carte scolaire</a>
    <a href="<?= APP_URL ?>/secondaire/commun/pages/apparence/concepteur.php?type=badge" class="btn btn-outline-primary btn-sm"><i class="bi bi-person-badge me-1"></i>Badge</a>
    <a href="<?= APP_URL ?>/secondaire/commun/pages/apparence/concepteur.php?type=couverture" class="btn btn-outline-primary btn-sm"><i class="bi bi-journal-bookmark me-1"></i>Couverture</a>
    <?php if (true): ?><a href="<?= APP_URL ?>/secondaire/commun/pages/apparence/concepteur.php?type=bulletin" class="btn btn-outline-primary btn-sm"><i class="bi bi-journal-text me-1"></i>Haut du bulletin</a><?php endif; ?>
  </div>
</div>
<div class="row g-3">
  <div class="col-lg-5">
    <form method="post" id="app-form" class="card">
      <div class="card-body">
        <?= csrf_champ() ?>
        <input type="hidden" name="doc" value="<?= $onglet ?>">

        <div class="section-titre"><i class="bi bi-fonts me-1"></i>Police</div>
        <?php foreach ($docs[$onglet][2] as $p): ?>
        <label class="app-police <?= $r['police'] === $p ? 'actif' : '' ?>">
          <input type="radio" name="police" value="<?= $p ?>" class="d-none" <?= $r['police'] === $p ? 'checked' : '' ?>>
          <span class="ex" style="font-family:<?= h(APP_POLICES[$p][1]) ?>">Bulletin 2026</span>
          <span class="lib"><?= h(APP_POLICES[$p][0]) ?></span>
        </label>
        <?php endforeach; ?>
        <?php if ($onglet === 'bulletins'): ?>
          <div class="text-muted mb-2" style="font-size:.75rem">
            <?php if (false): ?>
            <?php else: ?><i class="bi bi-info-circle me-1"></i>Les bulletins sont serrés : Roboto condensée laisse le plus de place au texte. Toutes les couleurs du bulletin se règlent ci-dessous.<?php endif; ?>
          </div>
        <?php endif; ?>

        <?php if ($onglet === 'bulletins' && $polices_ar):
          $ar_choisie = police_arabe_courante();
          // Échantillons déjà mis en forme (formes contextuelles, ordre visuel) :
          // le navigateur affiche exactement ce que le PDF dessinera.
          $ech1 = ar_mettre_en_forme('كشف نقاط الفصل الأول');
          $ech2 = ar_mettre_en_forme('الحفظ / Mémorisation — التوحيد — اللغة الإنجليزية — المعدل : 17.77 / 20'); ?>
        <style>
          <?php foreach ($polices_ar as $c => $_): ?>
          @font-face{font-family:"SigesAr-<?= $c ?>";src:url("<?= APP_URL ?>/secondaire/commun/pdf/police_arabe.php?f=<?= $c ?>") format("truetype");font-weight:400;unicode-range:U+0600-06FF,U+FE70-FEFF}
          @font-face{font-family:"SigesAr-<?= $c ?>";src:url("<?= APP_URL ?>/secondaire/commun/pdf/police_arabe.php?f=<?= $c ?>&b=1") format("truetype");font-weight:700;unicode-range:U+0600-06FF,U+FE70-FEFF}
          <?php endforeach; ?>
        </style>
        <div class="section-titre mt-3"><i class="bi bi-translate me-1"></i>Police arabe du bulletin</div>
        <div class="text-muted mb-2" style="font-size:.75rem">Pour le bulletin imprimé <strong>en arabe</strong>. Chaque exemple est dessiné avec la police elle-même ; l'aperçu à droite montre le bulletin arabe.</div>
        <?php foreach ($polices_ar as $c => [$nom, $style]): [$echelle] = ar_metriques($c); ?>
        <label class="app-police-ar <?= $ar_choisie === $c ? 'actif' : '' ?>">
          <input type="radio" name="police_ar" value="<?= h($c) ?>" class="d-none" <?= $ar_choisie === $c ? 'checked' : '' ?>>
          <div class="d-flex align-items-baseline gap-2"><strong style="font-size:.85rem"><?= h($nom) ?></strong><span class="lib"><?= h($style) ?></span><?= $c === AR_POLICE_DEFAUT ? '<span class="badge bg-light text-secondary border ms-auto" style="font-size:.65rem">par défaut</span>' : '' ?></div>
          <div class="ar" style="font-family:'SigesAr-<?= $c ?>',Arial,sans-serif;font-weight:700;font-size:<?= round(1.25 * $echelle, 2) ?>rem"><?= h($ech1) ?></div>
          <div class="ar" style="font-family:'SigesAr-<?= $c ?>',Arial,sans-serif;font-size:<?= round(0.95 * $echelle, 2) ?>rem"><?= h($ech2) ?></div>
        </label>
        <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($onglet === 'bulletins'):
          $roles_base = app_bulletin_roles_base(); $roles_app = app_bulletin_roles(); ?>
        <div class="section-titre mt-3"><i class="bi bi-palette me-1"></i>Couleurs des cases, des textes et des bordures</div>
        <div class="text-muted mb-2" style="font-size:.75rem">Chaque couleur s'applique partout où elle apparaît sur le bulletin — l'aperçu à droite change en direct.</div>
        <div class="row g-1">
          <?php foreach ($roles_base as $cle => [$lib, $hx]): ?>
          <div class="col-12 d-flex align-items-center gap-2 py-1 border-bottom">
            <input type="color" name="pdf_<?= h($cle) ?>" value="<?= h($hx) ?>" class="form-control form-control-color form-control-sm flex-shrink-0">
            <span style="font-size:.8rem"><i class="bi bi-square-fill me-1" style="color:#c8960a;font-size:.6rem"></i><?= h($lib) ?></span>
          </div>
          <?php endforeach; ?>
          <?php foreach ($roles_app as $code => [$lib, $src, $def]): ?>
          <div class="col-12 d-flex align-items-center gap-2 py-1 border-bottom">
            <input type="color" name="c_<?= $code ?>" value="<?= h($r['couleurs'][$code] ?? $def) ?>" class="form-control form-control-color form-control-sm flex-shrink-0">
            <span style="font-size:.8rem"><i class="bi bi-<?= $src[0][0] === 'T' ? 'fonts' : ($src[0][0] === 'D' ? 'border-outer' : 'square-fill') ?> me-1 text-muted" style="font-size:.7rem"></i><?= h($lib) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="alert alert-light border mt-3 mb-0 py-2" style="font-size:.8rem">
          <i class="bi bi-vector-pen me-1" style="color:#c8960a"></i>Pour <strong>déplacer</strong> la photo, le nom, le QR, le logo… ou colorer un mot précis du haut du bulletin :
          <a href="<?= APP_URL ?>/secondaire/commun/pages/apparence/concepteur.php?type=bulletin" class="fw-semibold">ouvrir le concepteur du haut du bulletin</a>.
        </div>
        <?php endif; ?>

        <?php if (isset($r['echelle'])): ?>
        <div class="section-titre mt-3"><i class="bi bi-type me-1"></i>Taille du texte — <span id="app-echelle-val"><?= (int) $r['echelle'] ?></span> %</div>
        <input type="range" class="form-range" name="echelle" min="90" max="115" step="5" value="<?= (int) $r['echelle'] ?>" oninput="document.getElementById('app-echelle-val').textContent=this.value">
        <div class="d-flex justify-content-between text-muted" style="font-size:.72rem;margin-top:-4px"><span>Plus petit</span><span>Normal</span><span>Plus grand</span></div>
        <?php endif; ?>

        <?php foreach (['couleur' => 'Couleur principale', 'accent' => 'Couleur d\'accent (filets, fonction)'] as $k => $lib): if (!isset($r[$k])) continue; ?>
        <div class="section-titre mt-3"><i class="bi bi-droplet me-1"></i><?= $lib ?></div>
        <div class="d-flex align-items-center flex-wrap gap-2">
          <?php if ($k === 'couleur'): foreach ($palettes[$onglet] ?? [] as $hex => $nom): ?>
            <span class="app-pastille <?= strtolower($r[$k]) === $hex ? 'actif' : '' ?>" style="background:<?= $hex ?>" title="<?= h($nom) ?>" data-cible="<?= $k ?>" data-hex="<?= $hex ?>"></span>
          <?php endforeach; endif; ?>
          <input type="color" name="<?= $k ?>" id="app-<?= $k ?>" value="<?= h($r[$k]) ?>" class="form-control form-control-color form-control-sm" title="Autre couleur">
          <code id="app-<?= $k ?>-code" style="font-size:.78rem"><?= h($r[$k]) ?></code>
        </div>
        <?php endforeach; ?>

        <?php if ($onglet === 'cartes'): ?>
        <div class="section-titre mt-3"><i class="bi bi-layout-text-window me-1"></i>Choix par défaut à l'impression</div>
        <div class="row g-2">
          <div class="col-sm-6"><label class="form-label">Modèle</label>
            <select name="modele" class="form-select form-select-sm"><?php foreach ($modeles_carte as $n => $lib): ?><option value="<?= $n ?>" <?= (int) $r['modele'] === $n ? 'selected' : '' ?>>Modèle <?= $n ?> — <?= h($lib) ?></option><?php endforeach; ?></select></div>
          <div class="col-sm-6"><label class="form-label">Format</label>
            <select name="format" class="form-select form-select-sm"><?php foreach ($formats as $i => $f): ?><option value="<?= (int) $f['id'] ?>" data-l="<?= (float) $f['largeur_mm'] ?>" data-h="<?= (float) $f['hauteur_mm'] ?>" <?= ((int) $r['format'] === (int) $f['id'] || (!$r['format'] && $i === 0)) ? 'selected' : '' ?>><?= h(str_replace('?', '×', $f['libelle'])) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="verso" id="app-verso" value="1" <?= $r['verso'] ? 'checked' : '' ?>><label class="form-check-label" for="app-verso" style="font-size:.84rem">Imprimer le verso par défaut</label></div>
        <?php if ($sec): ?><div class="form-check"><input class="form-check-input" type="checkbox" name="signature" id="app-sig" value="1" <?= $r['signature'] ? 'checked' : '' ?>><label class="form-check-label" for="app-sig" style="font-size:.84rem">Signature du chef d'établissement</label></div><?php endif; ?>
        <div class="text-muted mt-1" style="font-size:.75rem">Ces choix sont présélectionnés dans Élèves → Cartes scolaires (on peut toujours les changer avant d'imprimer).</div>

        <?php if ($sec): $o_cart = app_cartes_options_propre($r); [$tfr, $ten] = [trim((string) (get_etablissement()['chef_etablissement'] ?? '')) ?: 'Le Proviseur', trim((string) (get_etablissement()['chef_etablissement_en'] ?? '')) ?: 'The Principal'];
          $sel = fn(string $k, string $lib) => '<div class="col-sm-6"><label class="form-label" style="font-size:.78rem">' . $lib . '</label><select name="' . $k . '" class="form-select form-select-sm">'
            . implode('', array_map(fn($c, $l) => '<option value="' . $c . '"' . ($o_cart[$k] === $c ? ' selected' : '') . '>' . h($l) . '</option>', array_keys(APP_CARTES_OPTIONS[$k]), APP_CARTES_OPTIONS[$k])) . '</select></div>'; ?>
        <div id="app-cartes-options">
        <div class="section-titre mt-3"><i class="bi bi-sliders me-1"></i>Modèles 1 à 5 — contenu de la carte</div>
        <div class="text-muted mb-2" style="font-size:.75rem">Chaque modèle s'imprime en <strong>recto seul</strong> (tout est sur une face) ou en <strong>recto-verso</strong> (le verso ajoute le contact du parent et les consignes). Un élément placé « au verso » revient sur le recto si le verso n'est pas imprimé.</div>
        <div class="row g-2">
          <?= $sel('couleurs', 'Couleurs de la carte') . $sel('qr', 'QR code de vérification') . $sel('bloc_signature', 'Bloc signature (titre + cachet)') . $sel('date_mode', 'Date affichée') ?>
          <div class="col-sm-6"><label class="form-label" style="font-size:.78rem">Titre du chef d'établissement</label>
            <input type="text" name="titre_fr" maxlength="40" list="app-titres-fr" class="form-control form-control-sm" value="<?= h($o_cart['titre_fr']) ?>" placeholder="<?= h($tfr) ?>"></div>
          <div class="col-sm-6"><label class="form-label" style="font-size:.78rem">… en anglais</label>
            <input type="text" name="titre_en" maxlength="40" list="app-titres-en" class="form-control form-control-sm" value="<?= h($o_cart['titre_en']) ?>" placeholder="<?= h($ten) ?>"></div>
          <div class="col-sm-6" id="app-date-bloc"><label class="form-label" style="font-size:.78rem">Date (vide = automatique)</label>
            <input type="date" name="date_valeur" class="form-control form-control-sm" value="<?= h($o_cart['date_valeur']) ?>"></div>
        </div>
        <datalist id="app-titres-fr"><option value="Le Proviseur"><option value="La Proviseure"><option value="Le Principal"><option value="Le Directeur"><option value="La Directrice"><option value="Le Fondateur"></datalist>
        <datalist id="app-titres-en"><option value="The Principal"><option value="The Head Teacher"><option value="The Director"><option value="The Founder"></datalist>
        <div class="text-muted mt-1" style="font-size:.75rem">Titre vide : celui de la fiche de l'école. Date automatique : aujourd'hui pour la délivrance, le 31 août de fin d'année pour la validité. Aucun nom n'est imprimé : le cachet de l'école se pose sur le bloc signature. La case « Signature du chef d'établissement » ajoute la signature numérique.</div>
        </div>
        <?php endif; ?>

        <div class="section-titre mt-3"><i class="bi bi-grid-3x2 me-1"></i>Mise en page sur la feuille A4</div>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
          <span id="app-nb-cartes" class="badge text-bg-light border" style="font-size:.85rem"></span>
          <button type="button" class="btn btn-outline-primary btn-sm" id="app-10-cartes" title="Marges et écarts ajustés pour 2 colonnes × 5 rangées de cartes bancaires"><i class="bi bi-magic me-1"></i>10 cartes par page</button>
        </div>
        <?php $mm = fn($k, $lib, $aide = '') => '<div class="col-6 col-sm-3"><label class="form-label" style="font-size:.78rem" ' . ($aide ? 'title="' . h($aide) . '"' : '') . '>' . $lib . '</label><div class="input-group input-group-sm"><input type="number" step="0.5" min="' . APP_CARTES_BORNES[$k][0] . '" max="' . APP_CARTES_BORNES[$k][1] . '" name="' . $k . '" value="' . h((string) (float) $r[$k]) . '" class="form-control app-page"><span class="input-group-text">mm</span></div></div>'; ?>
        <div class="text-muted" style="font-size:.76rem">Marges (bords de la feuille)</div>
        <div class="row g-2 mb-2"><?= $mm('marge_haut', 'Haut') . $mm('marge_bas', 'Bas') . $mm('marge_gauche', 'Gauche') . $mm('marge_droite', 'Droite') ?></div>
        <div class="text-muted" style="font-size:.76rem">Espace entre les cartes et position</div>
        <div class="row g-2 mb-2"><?= $mm('ecart_h', 'Entre colonnes', 'Espace horizontal entre deux cartes côte à côte') . $mm('ecart_v', 'Entre rangées', 'Espace vertical entre deux cartes l\'une sous l\'autre')
            . $mm('decal_x', 'Décaler →', 'Décale toute la planche vers la droite (valeur négative : vers la gauche), pour corriger une imprimante décentrée')
            . $mm('decal_y', 'Décaler ↓', 'Décale toute la planche vers le bas (valeur négative : vers le haut)') ?></div>
        <div class="form-check"><input class="form-check-input" type="checkbox" name="centrer" id="app-centrer" value="1" <?= $r['centrer'] ? 'checked' : '' ?>><label class="form-check-label" for="app-centrer" style="font-size:.84rem">Centrer les cartes sur la feuille (sinon collées en haut à gauche)</label></div>
        <div class="row g-2 mt-1 align-items-end">
          <div class="col-sm-6"><label class="form-label" style="font-size:.78rem">Bordure des cartes</label>
            <select name="contour" class="form-select form-select-sm">
              <?php foreach (['aucun' => 'Aucune (celle du modèle)', 'trait' => 'Trait fin gris', 'pointilles' => 'Pointillés (guide de découpe)'] as $c => $lib): ?><option value="<?= $c ?>" <?= $r['contour'] === $c ? 'selected' : '' ?>><?= $lib ?></option><?php endforeach; ?>
            </select></div>
          <div class="col-sm-6">
            <div class="form-check"><input class="form-check-input" type="checkbox" name="coupe" id="app-coupe" value="1" <?= $r['coupe'] ? 'checked' : '' ?>><label class="form-check-label" for="app-coupe" style="font-size:.84rem">Repères de coupe aux coins</label></div>
            <div class="form-check"><input class="form-check-input" type="checkbox" name="cadre" id="app-cadre" value="1" <?= $r['cadre'] ? 'checked' : '' ?>><label class="form-check-label" for="app-cadre" style="font-size:.84rem">Cadre de la page (limite des marges)</label></div>
          </div>
        </div>
        <div class="text-muted mt-1" style="font-size:.75rem">Le verso est placé exactement au dos de chaque carte. Si l'impression est décalée sur papier, corrigez avec « Décaler ».</div>
        <?php endif; ?>

        <div class="d-flex flex-wrap gap-2 mt-4">
          <button type="submit" name="action" value="enregistrer" class="btn btn-primary btn-sm"><i class="bi bi-check2 me-1"></i>Enregistrer</button>
          <button type="submit" name="action" value="partout" class="btn btn-outline-primary btn-sm" title="Reporter cette police sur les cartes, les bulletins et les autres documents"><i class="bi bi-files me-1"></i>Enregistrer et appliquer la police partout</button>
          <button type="submit" name="action" value="reinitialiser" class="btn btn-outline-secondary btn-sm ms-auto"><i class="bi bi-arrow-counterclockwise me-1"></i>Par défaut</button>
        </div>
      </div>
    </form>
  </div>

  <div class="col-lg-7">
    <div class="card">
      <div class="card-body">
        <div class="d-flex align-items-center gap-2 mb-2">
          <div class="section-titre mb-0"><i class="bi bi-eye me-1"></i>Aperçu réel</div>
          <?php if (count($apercus) > 1): ?>
          <select id="app-doc-apercu" class="form-select form-select-sm ms-auto" style="max-width:240px">
            <?php foreach ($apercus as $k => [$lib, $u]): ?><option value="<?= h($u) ?>"><?= h($lib) ?></option><?php endforeach; ?>
          </select>
          <?php elseif ($apercus): ?><span class="text-muted ms-auto" style="font-size:.78rem"><?= h(reset($apercus)[0]) ?></span><?php endif; ?>
        </div>
        <?php if ($apercus): ?>
          <iframe id="app-apercu" title="Aperçu"></iframe>
          <div class="text-muted mt-1" style="font-size:.74rem">L'aperçu suit vos réglages sans les enregistrer.</div>
        <?php else: ?>
          <div class="alert alert-light border mb-0" style="font-size:.85rem"><i class="bi bi-info-circle me-1"></i>Aperçu indisponible <?= $technique ? 'pour le bulletin du technique' : '(aucun élève inscrit ou aucun trimestre cette année)' ?>.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  var form = document.getElementById('app-form');
  var frame = document.getElementById('app-apercu');
  var sel = document.getElementById('app-doc-apercu');
  var base = <?= json_encode($apercus ? reset($apercus)[1] : '') ?>;
  var doc = <?= json_encode($onglet) ?>;
  var minuterie = null;
  function val(n) { var e = form.querySelector('[name="' + n + '"]:checked') || form.querySelector('[name="' + n + '"]'); return e ? e.value : ''; }
  function url() {
    var u = (sel ? sel.value : base);
    var p = ['app_apercu=1', 'app_police=' + encodeURIComponent(val('police'))];
    if (form.querySelector('[name="police_ar"]')) p.push('app_police_ar=' + encodeURIComponent(val('police_ar')));
    ['echelle', 'couleur', 'accent'].forEach(function (k) { if (form.querySelector('[name="' + k + '"]')) p.push('app_' + k + '=' + encodeURIComponent(val(k))); });
    if (doc === 'bulletins') form.querySelectorAll('input[type=color][name^="c_"], input[type=color][name^="pdf_"]').forEach(function (i) {
      p.push((i.name.indexOf('c_') === 0 ? 'app_' : 'app_') + i.name + '=' + encodeURIComponent(i.value));
    });
    if (doc === 'cartes') {
      p.push('modele=' + val('modele'), 'format=' + val('format'));
      var vs = form.querySelector('[name="verso"]'); if (vs && vs.checked) p.push('verso=1');
      var sg = form.querySelector('[name="signature"]'); if (sg) p.push('signature=' + (sg.checked ? 1 : 0));
      ['couleurs', 'qr', 'bloc_signature', 'date_mode', 'titre_fr', 'titre_en', 'date_valeur'].forEach(function (k) { var c = form.querySelector('[name="' + k + '"]'); if (c) p.push('app_' + k + '=' + encodeURIComponent(c.value)); });
      p.push('app_planche=1');
      form.querySelectorAll('.app-page, [name="contour"]').forEach(function (i) { p.push('app_' + i.name + '=' + encodeURIComponent(i.value)); });
      ['centrer', 'coupe', 'cadre'].forEach(function (k) { var c = form.querySelector('[name="' + k + '"]'); p.push('app_' + k + '=' + (c && c.checked ? 1 : 0)); });
    }
    return u + (u.indexOf('?') >= 0 ? '&' : '?') + p.join('&') + '#toolbar=0&view=' + (doc === 'cartes' ? 'Fit' : 'FitH');   // cartes : la feuille A4 entière
  }
  function rafraichir() { if (!frame) return; clearTimeout(minuterie); minuterie = setTimeout(function () { frame.src = url(); }, 350); }
  form.addEventListener('change', function (e) {
    if (e.target.name === 'police') form.querySelectorAll('.app-police').forEach(function (l) { l.classList.toggle('actif', l.contains(e.target)); });
    if (e.target.name === 'police_ar') form.querySelectorAll('.app-police-ar').forEach(function (l) { l.classList.toggle('actif', l.contains(e.target)); });
    if (e.target.type === 'color') { document.getElementById(e.target.id + '-code').textContent = e.target.value; majPastilles(e.target.name, e.target.value); }
    rafraichir();
  });
  form.querySelectorAll('.app-pastille').forEach(function (p) {
    p.addEventListener('click', function () {
      var c = document.getElementById('app-' + p.dataset.cible); c.value = p.dataset.hex;
      document.getElementById(c.id + '-code').textContent = p.dataset.hex; majPastilles(p.dataset.cible, p.dataset.hex); rafraichir();
    });
  });
  function majPastilles(cible, hex) { form.querySelectorAll('.app-pastille[data-cible="' + cible + '"]').forEach(function (x) { x.classList.toggle('actif', x.dataset.hex === hex.toLowerCase()); }); }
  if (sel) sel.addEventListener('change', rafraichir);
  // Cartes : nombre de cartes par feuille, recalculé comme le fait le PDF.
  var nbCartes = document.getElementById('app-nb-cartes');
  function num(n) { var v = parseFloat(val(n)); return isNaN(v) ? 0 : v; }
  function compter() {
    if (!nbCartes) return;
    var o = form.querySelector('[name="format"]'); o = o && o.options[o.selectedIndex];
    var zw = Math.max(10, 210 - num('marge_gauche') - num('marge_droite')), zh = Math.max(10, 297 - num('marge_haut') - num('marge_bas'));
    var cw = Math.min(parseFloat(o ? o.dataset.l : 85.6) || 85.6, zw), ch = Math.min(parseFloat(o ? o.dataset.h : 54) || 54, zh);
    var nc = Math.max(1, Math.floor((zw + num('ecart_h') + 0.01) / (cw + num('ecart_h'))));
    var nl = Math.max(1, Math.floor((zh + num('ecart_v') + 0.01) / (ch + num('ecart_v'))));
    nbCartes.textContent = (nc * nl) + ' carte' + (nc * nl > 1 ? 's' : '') + ' par feuille (' + nc + ' × ' + nl + ')';
    nbCartes.className = 'badge border ' + (nc * nl >= 10 ? 'text-bg-success' : 'text-bg-light');
  }
  var b10 = document.getElementById('app-10-cartes');
  if (b10) b10.addEventListener('click', function () {
    var f = form.querySelector('[name="format"]');
    for (var i = 0; i < f.options.length; i++) if (Math.abs(parseFloat(f.options[i].dataset.l) - 85.6) < 0.5) { f.selectedIndex = i; break; }
    var v = {marge_haut: 6, marge_bas: 6, marge_gauche: 8, marge_droite: 8, ecart_h: 4, ecart_v: 3.5, decal_x: 0, decal_y: 0};
    Object.keys(v).forEach(function (k) { form.querySelector('[name="' + k + '"]').value = v[k]; });
    form.querySelector('[name="centrer"]').checked = true;
    compter(); rafraichir();
  });
  if (nbCartes) { form.addEventListener('input', function (e) { if (e.target.classList.contains('app-page')) { compter(); rafraichir(); } }); form.addEventListener('change', compter); compter(); }
  // Options des modèles 1-5 : masquées pour les modèles 6 (concepteur) et 7 ; date seulement si demandée.
  var optCartes = document.getElementById('app-cartes-options');
  function majOptions() {
    if (!optCartes) return;
    optCartes.classList.toggle('d-none', parseInt(val('modele'), 10) > 5);
    var dm = form.querySelector('[name="date_mode"]');
    document.getElementById('app-date-bloc').classList.toggle('d-none', !dm || dm.value === 'aucune');
  }
  form.addEventListener('change', majOptions); majOptions();
  if (frame) frame.src = url();
})();
</script>

<?php require_once __DIR__ . '/../../../../noyau/layout/footer.php'; ?>
