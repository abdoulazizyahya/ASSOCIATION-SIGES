<?php
// secondaire/commun/pages/arabe/_notes_entete.php — titre, badge de la
// période active et onglets communs aux pages de saisie arabe (notes.php,
// notes_trimestre.php), présentation identique à « Gestion des notes »
// (secondaire/general/pages/notes/index.php, primaire/pages/notes_arabe/).
// Attend : $onglet ('classe' | 'eleve' | 'trimestre' | 'non_saisis'),
// $badge_periode (texte ou null), $id_classe.
$base_notes = APP_URL . '/secondaire/commun/pages/arabe/';
$q_cl = $id_classe ? '&classe=' . (int) $id_classe : '';
?>
<div class="page-titre d-flex align-items-center justify-content-between flex-wrap gap-2">
  <h4><i class="bi bi-pencil-square me-1 text-primary"></i>Gestion des notes — <span dir="rtl" lang="ar">العربية</span></h4>
  <div class="d-flex align-items-center gap-2 flex-wrap">
    <?php if ($badge_periode): ?>
      <span class="badge" style="background:#dbeafe;color:#1e40af;font-size:.75rem;padding:5px 10px;border-radius:8px">
        <i class="bi bi-lightning-charge-fill me-1 text-warning"></i><?= h($badge_periode) ?>
      </span>
    <?php else: ?>
      <span class="badge bg-danger" style="font-size:.75rem;padding:5px 10px">
        <i class="bi bi-lock-fill me-1"></i><?= $onglet === 'trimestre' ? 'Aucun trimestre actif' : 'Aucune évaluation active' ?>
      </span>
    <?php endif; ?>
    <a href="<?= $base_notes ?>bulletins.php<?= $id_classe ? '?classe=' . (int) $id_classe : '' ?>" class="btn btn-outline-primary btn-sm">
      <i class="bi bi-trophy me-1"></i>Classement
    </a>
  </div>
</div>

<ul class="nav nav-tabs mb-3" style="border-bottom:2px solid #e5e7eb">
  <li class="nav-item">
    <a class="nav-link <?= $onglet === 'classe' ? 'active' : '' ?>" href="<?= $base_notes ?>notes.php?onglet=classe<?= $q_cl ?>">
      <i class="bi bi-people me-1"></i>Saisie par classe
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link <?= $onglet === 'eleve' ? 'active' : '' ?>" href="<?= $base_notes ?>notes.php?onglet=eleve<?= $q_cl ?>">
      <i class="bi bi-person me-1"></i>Saisie par élève
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link <?= $onglet === 'trimestre' ? 'active' : '' ?>" href="<?= $base_notes ?>notes_trimestre.php<?= $id_classe ? '?classe=' . (int) $id_classe : '' ?>">
      <i class="bi bi-calendar3-range me-1"></i>Saisie par trimestre
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link <?= $onglet === 'non_saisis' ? 'active' : '' ?>" href="<?= $base_notes ?>notes.php?onglet=non_saisis">
      <i class="bi bi-exclamation-triangle me-1"></i>Non saisies
    </a>
  </li>
</ul>
