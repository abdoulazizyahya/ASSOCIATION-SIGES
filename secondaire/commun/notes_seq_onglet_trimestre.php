<?php
// secondaire/commun/notes_seq_onglet_trimestre.php — vue de l'onglet
// « Saisie par trimestre » (09/12/2026) : une colonne par évaluation du
// trimestre. Incluse par les pages Notes du secondaire technique et du
// général « Matières ». Attend : $nt (notes_seq_trimestre()), $ctx_notes,
// $classes. Voir secondaire/commun/notes_seq_saisie.php.
$url_nt = APP_URL . '/' . $ctx_notes['url'];
$nb_cols = 4 + count($nt['seqs']);
?>
<?php if ($nt['trim']): ?>
<div class="card mb-3" style="border-left:4px solid #2563eb;background:#eff6ff">
  <div class="card-body py-2">
    <span style="font-size:.7rem;color:#6b7280;font-weight:600;text-transform:uppercase">Trimestre actif</span><br>
    <span class="fw-bold" style="color:#1e40af"><?= h($nt['trim']) ?></span>
    <span class="text-muted ms-2" style="font-size:.78rem">— <?= h(implode(' · ', array_map(fn($s) => $s['libelle'], $nt['seqs']))) ?></span>
  </div>
</div>
<?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" class="row g-2 align-items-end" data-ajax-nav-form>
      <input type="hidden" name="onglet" value="trimestre">
      <div class="col-md-4">
        <label class="form-label fw-semibold">Classe</label>
        <select name="classe_t" class="form-select" data-ajax-nav-auto>
          <option value="">— Choisir —</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $nt['id_cl'] == $c['id'] ? 'selected' : '' ?>><?= h($c['designation']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($nt['id_cl'] && $nt['mats']): ?>
      <div class="col-md-5">
        <label class="form-label fw-semibold">Matière</label>
        <select name="mat_t" class="form-select" data-ajax-nav-auto>
          <option value="">— Choisir —</option>
          <?php foreach ($nt['mats'] as $m): ?>
            <option value="<?= $m['id'] ?>" <?= $nt['id_mat'] == $m['id'] ? 'selected' : '' ?>><?= h($m['libelle']) ?> (coef <?= $m['coef'] ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<?php if (!$nt['ouvert']): ?>
  <div class="alert alert-warning py-2"><i class="bi bi-lock me-1"></i>Aucune évaluation du trimestre actif n'est ouverte à la saisie.</div>
<?php elseif ($nt['id_cl'] && $nt['id_mat'] && $nt['eleves']):
  $mat_nt = null; foreach ($nt['mats'] as $m) { if ($m['id'] == $nt['id_mat']) { $mat_nt = $m; break; } }
?>
<div class="d-flex align-items-center flex-wrap gap-2 mb-2">
  <span class="fw-bold" style="font-size:.88rem"><?= h($mat_nt['libelle'] ?? '') ?></span>
  <span style="background:#dbeafe;color:#1e40af;padding:2px 8px;border-radius:10px;font-size:.72rem;font-weight:600">Coef <?= $mat_nt['coef'] ?? 1 ?></span>
  <?php foreach ($nt['seqs'] as $s):
    $nb_s = count(array_filter($nt['eleves'], fn($e) => isset($e['notes'][(int) $s['id']]))); ?>
    <span style="background:#f3f4f6;color:#6b7280;padding:2px 8px;border-radius:10px;font-size:.72rem">
      <?= h($s['libelle']) ?> : <?= $nb_s ?>/<?= count($nt['eleves']) ?>
    </span>
  <?php endforeach; ?>
  <span id="tbl-notes-trim-statut" class="ms-auto" style="font-size:.78rem"></span>
</div>

<div class="card">
  <div class="card-body p-0">
    <form method="post" action="<?= h($url_nt) ?>">
      <?= csrf_champ() ?>
      <input type="hidden" name="action"  value="save_trimestre">
      <input type="hidden" name="id_cl"   value="<?= $nt['id_cl'] ?>">
      <input type="hidden" name="id_mat"  value="<?= $nt['id_mat'] ?>">
      <div class="table-responsive">
      <table class="table table-abz table-hover mb-0" id="tbl-notes-trim"
             data-autosave-url="<?= h($url_nt) ?>" data-autosave-csrf="<?= h(csrf_generer()) ?>"
             data-autosave-cl="<?= $nt['id_cl'] ?>" data-autosave-mat="<?= $nt['id_mat'] ?>">
        <thead>
          <tr>
            <th style="width:40px">N°</th>
            <th>Nom et Prénom</th>
            <th style="width:100px">NIU</th>
            <?php foreach ($nt['seqs'] as $s): ?>
              <th style="width:120px" class="text-center">
                <?= h($s['libelle']) ?> /20
                <?php if (!$s['editable']): ?><i class="bi bi-lock-fill text-muted" title="Évaluation fermée à la saisie"></i><?php endif; ?>
              </th>
            <?php endforeach; ?>
            <th style="width:80px" class="text-center">Moy.</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($nt['eleves'] as $i => $el): ?>
          <?= sec_ligne_serie($nt['eleves'], $i, $nb_cols) ?>
          <tr>
            <td class="text-muted"><?= $i + 1 ?></td>
            <td class="fw-semibold"><?= h(strtoupper($el['nom']) . ' ' . ($el['prenom'] ?? '') . ($el['homonyme'] ?? '')) ?></td>
            <td class="text-muted" style="font-size:.78rem"><?= h(niu_eleve($el) ?: '—') ?></td>
            <?php foreach ($nt['seqs'] as $s): $v = $el['notes'][(int) $s['id']] ?? null; ?>
            <td>
              <input type="number" step="0.25" min="0" max="20" placeholder="—"
                     class="form-control form-control-sm text-center note-auto note-trim"
                     <?php if ($s['editable']): ?>name="notes[<?= (int) $s['id'] ?>][<?= (int) $el['id'] ?>]"<?php else: ?>readonly tabindex="-1" style="background:#f3f4f6"<?php endif; ?>
                     data-seq="<?= (int) $s['id'] ?>" data-eleve="<?= (int) $el['id'] ?>"
                     value="<?= $v !== null ? h($v + 0) : '' ?>">
            </td>
            <?php endforeach; ?>
            <td class="text-center fw-bold moy-trim" style="font-size:.82rem">—</td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <div class="card-body py-2 border-top d-flex align-items-center flex-wrap gap-2">
        <button class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Enregistrer toutes les notes</button>
        <span class="ms-auto text-muted" style="font-size:.75rem">
          Chaque note est enregistrée dès que vous quittez la case · Flèches ↑ ↓ ← → ou Entrée pour passer d'une case à l'autre
        </span>
      </div>
    </form>
  </div>
</div>

<?= notes_seq_script_autosave('tbl-notes-trim') ?>
<script>
(function () {
    var tbl = document.getElementById('tbl-notes-trim');
    if (!tbl) return;
    function moyLigne(tr) {
        var s = 0, n = 0;
        tr.querySelectorAll('.note-trim').forEach(function (i) {
            var v = parseFloat(i.value.replace(',', '.'));
            if (i.value.trim() !== '' && !isNaN(v)) { s += Math.min(20, Math.max(0, v)); n++; }
        });
        var c = tr.querySelector('.moy-trim');
        if (!c) return;
        if (!n) { c.textContent = '—'; c.style.color = '#374151'; return; }
        var m = Math.round(s / n * 100) / 100;
        c.textContent = m.toFixed(2);
        c.style.color = m >= 10 ? '#15803d' : '#dc2626';
    }
    tbl.querySelectorAll('tbody tr').forEach(moyLigne);
    tbl.addEventListener('input', function (e) { if (e.target.classList.contains('note-trim')) moyLigne(e.target.closest('tr')); });
    tbl.addEventListener('change', function (e) { if (e.target.classList.contains('note-trim')) moyLigne(e.target.closest('tr')); });
})();
</script>

<?php elseif ($nt['id_cl'] && $nt['id_mat']): ?>
  <div class="alert alert-info py-2"><i class="bi bi-info-circle me-1"></i>Aucun élève actif dans cette classe.</div>
<?php elseif ($nt['id_cl'] && empty($nt['mats'])): ?>
  <div class="alert alert-warning py-2"><i class="bi bi-exclamation me-1"></i>Aucune matière affectée pour vous dans cette classe.</div>
<?php elseif ($nt['id_cl']): ?>
  <div class="alert alert-light text-muted py-3 text-center">Sélectionnez une matière.</div>
<?php else: ?>
  <div class="alert alert-light text-muted py-4 text-center">
    <i class="bi bi-arrow-up" style="font-size:2rem;display:block;opacity:.2;margin-bottom:.4rem"></i>
    Choisissez la classe puis la matière : les évaluations du trimestre s'affichent côte à côte.
  </div>
<?php endif; ?>
