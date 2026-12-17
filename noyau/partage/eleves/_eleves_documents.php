<?php
// Fragment : onglet « Cartes & certificats » de la liste des élèves — primaire
// (primaire/pages/eleves/_liste_resultats.php) ET secondaire
// (secondaire/commun/pages/eleves/liste.php). Choisir les élèves (classes,
// niveaux, tout l'établissement ; avec / sans photo ; fiche complète ou non),
// puis imprimer leurs cartes scolaires ou leurs certificats de scolarité.
// Fenêtre d'impression et JS : _documents_outils.php (ce fragment peut être
// injecté en AJAX au primaire, donc sans <script>).
// Variable attendue : $peut_gerer.
require_once __DIR__ . '/_documents_lib.php';
if (empty($peut_gerer) || !documents_autorise()) { echo '<div class="text-muted small py-3">Accès réservé.</div>'; return; }

$dp        = documents_parametres();
$champs_d  = documents_champs();
$classes_d = documents_classes();
$dp['classes'] = array_values(array_intersect($dp['classes'], array_map(fn($c) => (int) $c['id'], $classes_d)));
$tous      = documents_eleves($dp);
$resultats = documents_filtrer($tous, $dp);
$avec      = count(array_filter($tous, 'documents_a_photo'));
$complets  = count(array_filter($tous, fn($e) => documents_complet($e, $dp['champs'])));

$par_niveau = [];
foreach ($classes_d as $c) $par_niveau[(string) $c['niveau']][] = $c;
$noms_niveaux = array_column(fiches_niveaux(), 'nom', 'id');
$par_niveau = array_replace(array_intersect_key(array_fill_keys(array_map('strval', array_keys($noms_niveaux)), []), $par_niveau), $par_niveau);

$base = photos_base_url();
$lien = fn(array $extra) => h($base . '/liste.php?' . http_build_query(array_merge(
    ['statut' => 'documents', 'f' => 1, 'classes' => implode(',', $dp['classes']), 'photo' => $dp['photo'], 'infos' => $dp['infos'],
     'champs' => $dp['champs'], 'cherche' => $dp['cherche']], $extra)));
$puce = fn(string $url, int $n, string $lbl, bool $actif) => '<a href="' . $url . '" class="text-decoration-none border rounded px-2 py-1 '
    . ($actif ? 'border-primary bg-light' : 'bg-white') . '" style="font-size:.78rem"><span class="fw-bold text-primary">' . $n . '</span> <span class="text-muted">' . h($lbl) . '</span></a>';
$nb_cl = count($dp['classes']);
?>
<style>#barreFiltresEleves{display:none}</style>
<form method="get" action="<?= h($base) ?>/liste.php" class="card mb-2" id="formDocuments">
  <input type="hidden" name="statut" value="documents">
  <input type="hidden" name="f" value="1">
  <div class="card-body py-2">
    <details class="mb-2" <?= $nb_cl ? '' : 'open' ?>>
      <summary class="fw-semibold" style="font-size:.85rem;color:#1a3c6b">Classes :
        <span id="docResumeClasses"><?= $nb_cl ? $nb_cl . ' classe(s) choisie(s)' : "tout l'établissement" ?></span></summary>
      <div class="form-check mt-2">
        <input class="form-check-input" type="checkbox" id="docTout" <?= $nb_cl ? '' : 'checked' ?>>
        <label class="form-check-label fw-semibold" for="docTout" style="font-size:.82rem">Tout l'établissement</label>
      </div>
      <div class="row g-2 mt-1">
        <?php $i = 0; foreach ($par_niveau as $niv => $cls): $i++;
              $tout_niv = !array_diff(array_map(fn($c) => (int) $c['id'], $cls), $dp['classes']); ?>
          <div class="col-6 col-md-4 col-lg-3 col-xl-2" data-doc-niveau>
            <div class="form-check mb-0 border-bottom">
              <input class="form-check-input" type="checkbox" id="docNiv<?= $i ?>" data-doc-tout-niveau <?= $tout_niv ? 'checked' : '' ?>>
              <label class="form-check-label fw-semibold" for="docNiv<?= $i ?>" style="font-size:.8rem"><?= h($noms_niveaux[$niv] ?? ($niv !== '' ? $niv : 'Sans niveau')) ?></label>
            </div>
            <?php foreach ($cls as $c): ?>
              <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" name="classes[]" value="<?= (int) $c['id'] ?>" id="docCl<?= (int) $c['id'] ?>"
                       <?= in_array((int) $c['id'], $dp['classes'], true) ? 'checked' : '' ?>>
                <label class="form-check-label" for="docCl<?= (int) $c['id'] ?>" style="font-size:.78rem"><?= h($c['nom']) ?></label>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </details>
    <div class="row g-2 align-items-end">
      <div class="col-6 col-md-3">
        <label class="form-label mb-0" for="docPhoto">Photo</label>
        <select name="photo" id="docPhoto" class="form-select form-select-sm">
          <option value="">Avec ou sans photo</option>
          <option value="avec" <?= $dp['photo'] === 'avec' ? 'selected' : '' ?>>Élèves ayant une photo</option>
          <option value="sans" <?= $dp['photo'] === 'sans' ? 'selected' : '' ?>>Élèves sans photo</option>
        </select>
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label mb-0" for="docInfos">Informations</label>
        <select name="infos" id="docInfos" class="form-select form-select-sm">
          <option value="">Complètes ou non</option>
          <option value="completes" <?= $dp['infos'] === 'completes' ? 'selected' : '' ?>>Informations complètes</option>
          <option value="incompletes" <?= $dp['infos'] === 'incompletes' ? 'selected' : '' ?>>Informations incomplètes</option>
        </select>
      </div>
      <div class="col-8 col-md-4">
        <label class="form-label mb-0" for="docCherche">Élève</label>
        <input type="search" name="cherche" id="docCherche" class="form-control form-control-sm" placeholder="Nom, NIU, matricule…" value="<?= h($dp['cherche']) ?>">
      </div>
      <div class="col-4 col-md-2">
        <button class="btn btn-primary btn-sm w-100"><i class="bi bi-funnel me-1"></i>Afficher</button>
      </div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-3 mt-2" style="font-size:.82rem">
      <span class="text-muted">Informations vérifiées :</span>
      <?php foreach ($champs_d as $k => $lbl): ?>
        <div class="form-check mb-0">
          <input class="form-check-input" type="checkbox" name="champs[]" value="<?= $k ?>" id="docCh_<?= $k ?>" <?= in_array($k, $dp['champs'], true) ? 'checked' : '' ?>>
          <label class="form-check-label" for="docCh_<?= $k ?>"><?= h($lbl) ?></label>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</form>

<div class="d-flex flex-wrap gap-2 mb-2">
  <?= $puce($lien(['photo' => '', 'infos' => '']), count($tous), 'élève(s) au total', $dp['photo'] === '' && $dp['infos'] === '') ?>
  <?= $puce($lien(['photo' => 'avec', 'infos' => '']), $avec, 'avec photo', $dp['photo'] === 'avec') ?>
  <?= $puce($lien(['photo' => 'sans', 'infos' => '']), count($tous) - $avec, 'sans photo', $dp['photo'] === 'sans') ?>
  <?= $puce($lien(['photo' => '', 'infos' => 'completes']), $complets, 'informations complètes', $dp['infos'] === 'completes') ?>
  <?= $puce($lien(['photo' => '', 'infos' => 'incompletes']), count($tous) - $complets, 'informations incomplètes', $dp['infos'] === 'incompletes') ?>
</div>

<div class="card" id="zoneDocuments" data-filtre="<?= h(documents_url($dp)) ?>">
  <div class="card-header py-2 d-flex flex-wrap align-items-center gap-2 bg-white" style="position:sticky;top:0;z-index:5">
    <span class="fw-semibold" style="font-size:.85rem"><span id="docNb"><?= count($resultats) ?></span> élève(s) à imprimer</span>
    <span class="text-muted" style="font-size:.75rem">— décochez ceux à exclure</span>
    <div class="ms-auto d-flex gap-2">
      <button type="button" class="btn btn-primary btn-sm" data-doc-imprimer="cartes" <?= $resultats ? '' : 'disabled' ?>><i class="bi bi-credit-card me-1"></i>Cartes scolaires</button>
      <button type="button" class="btn btn-outline-primary btn-sm" data-doc-imprimer="certificats" <?= $resultats ? '' : 'disabled' ?>><i class="bi bi-file-earmark-text me-1"></i>Certificats de scolarité</button>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table table-abz table-hover align-middle mb-0">
      <thead>
        <tr>
          <th style="width:28px"><input type="checkbox" id="docTousEleves" checked aria-label="Tout cocher"></th>
          <th style="width:34px">#</th>
          <th>Élève</th>
          <th>NIU / Matricule</th>
          <th>Classe</th>
          <th>Photo</th>
          <th>Informations manquantes</th>
          <th class="text-end">Imprimer</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$resultats): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">
            <i class="bi bi-inbox" style="font-size:2rem;opacity:.3;display:block;margin-bottom:.4rem"></i>
            Aucun élève pour ces critères.
          </td></tr>
        <?php else: $no = 1; foreach ($resultats as $e): $manque = array_intersect_key($champs_d, array_flip($e['manque'])); ?>
          <tr>
            <td><input type="checkbox" class="doc-eleve" value="<?= $e['id'] ?>" checked aria-label="<?= h($e['nom']) ?>"></td>
            <td class="text-muted" style="font-size:.72rem"><?= $no++ ?></td>
            <td><a href="<?= h($base) ?>/voir.php?id=<?= $e['id'] ?>" class="fw-semibold text-decoration-none" style="font-size:.82rem"><?= h($e['nom']) ?></a></td>
            <td><?= ($ident = $e['niu'] !== '' ? $e['niu'] : $e['mat']) !== '' ? '<span class="badge-code">' . h($ident) . '</span>' : '<span class="text-muted">—</span>' ?></td>
            <td style="font-size:.78rem"><?= h($e['classe']) ?></td>
            <td><?= documents_a_photo($e) ? '<span class="badge bg-success" style="font-size:.66rem">Oui</span>' : '<span class="badge bg-danger" style="font-size:.66rem">Non</span>' ?></td>
            <td><?php foreach ($manque as $lbl): ?><span class="badge bg-light text-muted border me-1" style="font-size:.66rem"><?= h($lbl) ?></span><?php endforeach; ?></td>
            <td class="text-end text-nowrap">
              <button type="button" class="btn btn-sm btn-light" style="padding:3px 7px" data-doc-imprimer="cartes" data-doc-id="<?= $e['id'] ?>" title="Carte scolaire"><i class="bi bi-credit-card" style="font-size:.78rem"></i></button>
              <button type="button" class="btn btn-sm btn-light" style="padding:3px 7px" data-doc-imprimer="certificats" data-doc-id="<?= $e['id'] ?>" title="Certificat de scolarité"><i class="bi bi-file-earmark-text" style="font-size:.78rem"></i></button>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
