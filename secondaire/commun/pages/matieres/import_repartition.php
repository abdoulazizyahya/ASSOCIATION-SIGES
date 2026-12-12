<?php
// secondaire/commun/pages/matieres/import_repartition.php — import d'une
// répartition des enseignants (Excel) : matières, coefficients et
// enseignants de chaque classe (12/12/2026). Format : voir _repartition_lib.php.
// En deux temps : analyse (aperçu, rien d'écrit), puis validation.
require_once __DIR__ . '/../../../../config/config.php';
require_once __DIR__ . '/../../../../noyau/connexion.php';
require_once __DIR__ . '/../../../../noyau/fonctions.php';
require_once __DIR__ . '/../../../../vendor/autoload.php';
require_once __DIR__ . '/_repartition_lib.php';
exiger_role(['ADMIN', 'PROVISEUR', 'FONDATEUR', 'CENSEUR']);

$URL = 'secondaire/commun/pages/matieres/import_repartition.php';
$TMP = 'siges_import_rep_';
$analyse = null; $nom_fichier = '';
$remplacer = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    foreach (glob(sys_get_temp_dir() . '/' . $TMP . '*') ?: [] as $f) if (filemtime($f) < time() - 7200) @unlink($f);
    $remplacer = post('remplacer') === '1';
    if (post('action') === 'analyser') {
        if (empty($_FILES['fichier']['tmp_name']) || $_FILES['fichier']['error'] !== UPLOAD_ERR_OK) { flash_set('erreur', 'Aucun fichier reçu.'); rediriger($URL); }
        $ext = strtolower(pathinfo($_FILES['fichier']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls', 'ods'], true)) { flash_set('erreur', 'Format non pris en charge (xlsx, xls ou ods).'); rediriger($URL); }
        $dest = sys_get_temp_dir() . '/' . $TMP . bin2hex(random_bytes(8)) . '.' . $ext;
        move_uploaded_file($_FILES['fichier']['tmp_name'], $dest);
        try { $analyse = rep_analyser($dest, $remplacer); } catch (\Throwable $e) { $analyse = ['erreur' => 'Fichier illisible : ' . $e->getMessage()]; }
        $nom_fichier = $_FILES['fichier']['name'];
        if (empty($analyse['erreur'])) $_SESSION['rep_import'] = ['fichier' => $dest, 'nom' => $nom_fichier, 'remplacer' => $remplacer];
        else @unlink($dest);
    }
    if (post('action') === 'valider') {
        $sess = $_SESSION['rep_import'] ?? null;
        if (!$sess || !is_file($sess['fichier']) || !str_starts_with(basename($sess['fichier']), $TMP)) { flash_set('erreur', "Session d'import expirée : déposez à nouveau le fichier."); rediriger($URL); }
        @set_time_limit(300);
        $an = rep_analyser($sess['fichier'], (bool) $sess['remplacer']);
        if (!empty($an['erreur'])) { flash_set('erreur', $an['erreur']); rediriger($URL); }
        $st = rep_enregistrer($an, ['remplacer' => (bool) $sess['remplacer'], 'creer_ens' => post('creer_ens') === '1', 'sans_groupe' => post('sans_groupe') === '1']);
        @unlink($sess['fichier']); unset($_SESSION['rep_import']);
        journaliser_action('import_repartition', null, $sess['nom'] . ' : ' . json_encode($st, JSON_UNESCAPED_UNICODE));
        flash_set('succes', 'Répartition importée dans ' . count($an['classes']) . " classe(s) : {$st['ajoutees']} matière(s) ajoutée(s), {$st['modifiees']} coefficient(s) modifié(s), "
            . "{$st['retirees']} matière(s) retirée(s), {$st['affectations']} enseignant(s) affecté(s)"
            . ($st['matieres_creees'] ? ', matière(s) créée(s) au catalogue : ' . implode(', ', $st['matieres_creees']) : '')
            . ($st['reactivees'] ? ", {$st['reactivees']} matière(s) réactivée(s)" : '')
            . ($st['ens_crees'] ? ', enseignant(s) ajouté(s) dans Ressources humaines : ' . implode(', ', $st['ens_crees']) : '') . '.');
        rediriger($URL);
    }
}

$titre_page = 'Matières — Importer une répartition';
require_once __DIR__ . '/../../../../noyau/layout/header.php';
?>
<div class="d-flex align-items-center mb-3">
  <a class="btn btn-light btn-sm me-2" href="<?= APP_URL ?>/secondaire/commun/pages/matieres/liste.php?onglet=par_classe"><i class="bi bi-arrow-left"></i></a>
  <h5 class="mb-0"><i class="bi bi-file-earmark-spreadsheet me-1 text-success"></i>Importer une répartition des enseignants</h5>
</div>
<?= flash_html() ?>

<?php if ($analyse && empty($analyse['erreur'])): ?>
<div class="card mb-3 border-primary"><div class="card-header"><b>Aperçu de l'import</b> — <?= h($nom_fichier) ?> <span class="text-muted small">(rien n'est encore enregistré)</span></div><div class="card-body" style="font-size:.82rem">
  <?php if ($analyse['avert']): ?><div class="alert alert-warning py-2 small mb-2" style="white-space:pre-line"><?= h(implode("\n", $analyse['avert'])) ?></div><?php endif; ?>
  <?php if ($analyse['nouvelles'] || $analyse['reactivees']): ?>
    <p class="mb-2"><i class="bi bi-journal-plus text-primary me-1"></i>Catalogue :
      <?php if ($analyse['nouvelles']): ?>matière(s) à créer : <b><?= h(implode(', ', array_column($analyse['nouvelles'], 'lib'))) ?></b>. <?php endif; ?>
      <?php if ($analyse['reactivees']): ?>matière(s) désactivée(s) à réactiver : <b><?= h(implode(', ', $analyse['reactivees'])) ?></b>.<?php endif; ?>
    </p>
  <?php endif; ?>
  <?php foreach ($analyse['classes'] as $cl): ?>
    <h6 class="mt-3 mb-1 fw-bold"><?= h($cl['designation']) ?> <span class="text-muted fw-normal small"><?= count($cl['lignes']) ?> matière(s), total des coefficients <?= array_sum(array_column($cl['lignes'], 'coef')) ?></span></h6>
    <table class="table table-sm table-bordered align-middle mb-1">
      <thead class="table-light"><tr><th style="width:30px">#</th><th>Matière (fichier)</th><th>Matière SIGES</th><th class="text-center">Coef</th><th>Enseignant (fichier)</th><th>Enseignant SIGES</th></tr></thead>
      <tbody>
      <?php foreach ($cl['lignes'] as $i => $l): ?>
        <tr>
          <td class="text-muted"><?= $i + 1 ?></td>
          <td><?= h($l['fichier']) ?></td>
          <td><?= h($l['matiere']) ?>
            <?php if ($l['nouvelle']): ?><span class="badge bg-primary ms-1">nouvelle</span>
            <?php elseif ($l['coef_avant'] === null): ?><span class="badge bg-success ms-1">ajoutée</span><?php endif; ?></td>
          <td class="text-center"><?php if ($l['coef_avant'] !== null && $l['coef_avant'] !== $l['coef']): ?><s class="text-muted"><?= $l['coef_avant'] ?></s> → <?php endif; ?><b><?= $l['coef'] ?></b></td>
          <td><?= h($l['ens_fichier']) ?></td>
          <td>
            <?php if ($l['id_ens']): ?><?= h($l['ens']) ?><?php if ($l['ens_avant'] !== '' && $l['ens_avant'] !== $l['ens']): ?> <span class="text-muted small">(remplace <?= h($l['ens_avant']) ?>)</span><?php endif; ?>
            <?php elseif ($l['ens_fichier'] !== ''): ?><span class="text-danger">absent du personnel</span>
            <?php elseif ($l['ens_avant'] !== ''): ?><span class="text-muted"><?= h($l['ens_avant']) ?> (gardé)</span>
            <?php else: ?><span class="text-warning">aucun</span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php if ($cl['retirees']): ?><div class="small text-danger mb-1"><i class="bi bi-dash-circle me-1"></i>Retirée(s) de la classe (absentes du fichier, aucune note) : <?= h(implode(', ', $cl['retirees'])) ?></div><?php endif; ?>
    <?php if ($cl['gardees']): ?><div class="small text-warning mb-1"><i class="bi bi-exclamation-triangle me-1"></i>Gardée(s) car des notes existent : <?= h(implode(', ', $cl['gardees'])) ?></div><?php endif; ?>
  <?php endforeach; ?>

  <form method="post" class="mt-3"><?= csrf_champ() ?><input type="hidden" name="action" value="valider">
    <?php if ($analyse['inconnus']): ?>
    <div class="form-check"><input class="form-check-input" type="checkbox" name="creer_ens" value="1" id="o1" checked><label class="form-check-label" for="o1">Ajouter dans <b>Ressources humaines</b> les enseignants absents du personnel : <span class="text-muted"><?= h(implode(', ', $analyse['inconnus'])) ?></span> (sinon ces matières restent sans enseignant)</label></div>
    <?php endif; ?>
    <?php if (sec_regroupement_dispo()): ?>
    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="sans_groupe" value="1" id="o2" checked><label class="form-check-label" for="o2">Bulletins par matière <b>sans regroupement</b> (ni par groupe ni par catégorie) pour le(s) cycle(s) <?= h(implode(', ', $analyse['cycles'])) ?> : une seule liste dans l'ordre du fichier</label></div>
    <?php endif; ?>
    <button class="btn btn-primary"><i class="bi bi-check2-circle"></i> Valider l'import</button> <a class="btn btn-light" href="import_repartition.php">Annuler</a>
  </form>
</div></div>
<?php elseif ($analyse): ?>
  <div class="alert alert-danger"><?= h($analyse['erreur']) ?></div>
<?php endif; ?>

<div class="card"><div class="card-body" style="font-size:.85rem">
  <form method="post" enctype="multipart/form-data"><?= csrf_champ() ?><input type="hidden" name="action" value="analyser">
    <input type="file" class="form-control mb-2" name="fichier" accept=".xlsx,.xls,.ods" required style="max-width:520px">
    <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="remplacer" value="1" id="r1" <?= $remplacer ? 'checked' : '' ?>><label class="form-check-label" for="r1">Retirer des classes les matières <b>absentes du fichier</b> (sauf si des notes existent déjà). Elles restent au catalogue, avec leurs compétences.</label></div>
    <button class="btn btn-primary"><i class="bi bi-search"></i> Analyser le fichier</button>
  </form>
  <hr>
  <p class="mb-1"><b>Format attendu</b> (une ou plusieurs feuilles) :</p>
  <table class="table table-sm table-bordered small mb-2" style="max-width:520px">
    <thead class="table-light"><tr><th>Discipline</th><th>Coefficient</th><th>Form 1</th><th>Form 2</th></tr></thead>
    <tbody><tr><td>French</td><td>4</td><td>Doreen</td><td>Doreen</td></tr><tr><td>Mathematics</td><td>4</td><td>Anonda Joel</td><td>Anonda</td></tr></tbody>
  </table>
  <p class="text-muted small mb-0">Une colonne par classe : son nom, ou celui de son niveau (la matière va alors dans toutes les classes du niveau).
    Dans chaque case, l'enseignant (le nom seul suffit s'il n'y a pas d'ambiguïté). Case vide : l'enseignant déjà affecté est gardé.
    Les matières sont reconnues même écrites autrement (Computer Science = COMPUTER SCIENCES) ; une matière inconnue est créée au catalogue.
    L'ordre des lignes devient l'ordre des matières sur le bulletin.</p>
</div></div>
<?php require_once __DIR__ . '/../../../../noyau/layout/footer.php'; ?>
