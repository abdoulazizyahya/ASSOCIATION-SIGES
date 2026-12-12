<?php
// association/index.php — portail : liste des établissements de l'association
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../noyau/connexion.php';
require_once __DIR__ . '/../noyau/fonctions.php';
require_once __DIR__ . '/_layout.php';
exiger_membre_association();

$ecoles = assoc_all("SELECT * FROM etablissement ORDER BY actif DESC, nom");
$superadmin = est_superadmin_association();

// Regroupement par type d'enseignement (secondaire puis primaire) pour
// repérer une école d'un coup d'œil.
$groupes = ['secondaire' => [], 'primaire' => []];
foreach ($ecoles as $e) {
    $groupes[$e['type_enseignement'] === 'secondaire' ? 'secondaire' : 'primaire'][] = $e;
}
$libelles_groupe = ['secondaire' => 'Secondaire', 'primaire' => 'Primaire'];

asso_haut('Établissements de l\'association');
?>
<?php if ($superadmin): ?>
<div class="d-flex flex-wrap gap-2 mb-3">
  <a href="<?= APP_URL ?>/association/etablissement_nouveau.php" class="btn btn-primary btn-sm">
    <i class="bi bi-plus-lg me-1"></i>Nouvel établissement
  </a>
</div>
<?php endif; ?>

<?php foreach ($groupes as $type => $liste): if (!$liste) continue; ?>
<h6 class="d-flex align-items-center gap-2 mt-4 mb-2 fw-bold text-uppercase" style="letter-spacing:.04em">
  <i class="bi bi-<?= $type === 'secondaire' ? 'mortarboard' : 'backpack' ?>"></i>
  <?= h($libelles_groupe[$type]) ?>
  <span class="badge badge-soft"><?= count($liste) ?></span>
</h6>
<div class="row g-3">
  <?php foreach ($liste as $e): ?>
    <div class="col-12 col-md-6 col-xl-4">
      <?php
        $logo_url      = assoc_ecole_logo_url($e['logo'] ?? null);
        $filigrane_url = assoc_ecole_filigrane_url($e['logo'] ?? null);
      ?>
      <div class="ecole-card h-100 position-relative <?= $e['actif'] ? '' : 'opacity-50' ?>" style="overflow:hidden">
        <?php if ($filigrane_url): ?>
          <div class="ecole-filigrane-img-wrap <?= $e['actif'] ? 'ecole-filigrane--reserve' : '' ?>">
            <img src="<?= h($filigrane_url) ?>" alt="" aria-hidden="true" class="ecole-filigrane-img">
          </div>
        <?php endif; ?>
        <?php
          // Secondaire : général ou technique (etablissement.ordre_enseignement
          // de la base école, migration v13 secondaire) — base absente ou pas
          // encore migrée : rien d'affiché en plus.
          $ordre_carte = 'general';
          if ($e['type_enseignement'] === 'secondaire') {
              try {
                  $ordre_carte = ordre_enseignement_valide(avec_ecole((int) $e['id'], function ($l) {
                      return ecole_one($l, "SELECT ordre_enseignement FROM etablissement LIMIT 1");
                  })['ordre_enseignement'] ?? '');
              } catch (\Throwable $ex) { $ordre_carte = 'general'; }
          }
        ?>
        <div class="ecole-filigrane <?= $e['actif'] ? 'ecole-filigrane--reserve' : '' ?>" aria-hidden="true">
          <?= $e['type_enseignement'] === 'secondaire' ? ['general' => 'GÉNÉRAL', 'technique' => 'TECHNIQUE', 'islamique' => 'ISLAMIQUE'][$ordre_carte] : 'PRIMAIRE' ?>
        </div>
        <div class="d-flex align-items-start gap-2">
          <div class="flex-grow-1">
            <?php if ($superadmin): ?>
            <a href="<?= APP_URL ?>/association/etablissement.php?id=<?= (int) $e['id'] ?>"
               class="fw-bold text-decoration-none stretched-link ecole-card-titre">
              <?= h($e['nom']) ?>
            </a>
            <?php else: ?>
            <span class="fw-bold ecole-card-titre"><?= h($e['nom']) ?></span>
            <?php endif; ?>
            <div class="small text-muted2">
              <span class="badge badge-soft me-1"><?= h($e['code']) ?></span>
              <?= h($e['ville'] ?? '') ?>
              <?php if (!$e['actif']): ?><span class="text-warning ms-1">(inactive)</span><?php endif; ?>
            </div>
            <?php if ($e['actif']): ?>
            <div class="d-flex gap-2 position-relative" style="z-index:2;margin-top:1rem">
              <?php if ($superadmin): ?>
              <a href="<?= APP_URL ?>/association/etablissement.php?id=<?= (int) $e['id'] ?>"
                 class="btn btn-outline-light btn-sm ecole-card-btn">
                <i class="bi bi-bar-chart me-1"></i>Fiche
              </a>
              <?php endif; ?>
              <a href="<?= APP_URL ?>/association/entrer_ecole.php?id=<?= (int) $e['id'] ?>"
                 class="btn btn-primary btn-sm ecole-card-btn <?= $superadmin ? '' : 'stretched-link' ?>" title="Lecture seule">
                <i class="bi bi-box-arrow-in-right me-1"></i>Ouvrir
              </a>
            </div>
            <?php endif; ?>
          </div>
          <div class="flex-shrink-0 d-flex align-items-center justify-content-center"
               style="width:100px;height:100px;border-radius:10px;overflow:hidden;background:#fff;border:1px solid var(--border)">
            <?php if ($logo_url): ?>
              <img src="<?= h($logo_url) ?>" alt="Logo <?= h($e['code']) ?>"
                   style="max-width:100%;max-height:100%;object-fit:contain">
            <?php else: ?>
              <span class="fw-bold text-muted2" style="font-size:.9rem"><?= h(mb_substr($e['sigle'] ?: $e['code'], 0, 5)) ?></span>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php endforeach; ?>
<?php if (!$ecoles): ?>
  <div class="asso-card text-muted2">Aucun établissement enregistré.</div>
<?php endif; ?>
<?php asso_bas();
