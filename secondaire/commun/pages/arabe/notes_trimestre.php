<?php
// secondaire/commun/pages/arabe/notes_trimestre.php — Pédagogie → Arabe →
// Saisie par trimestre (piste arabe du secondaire, 13/12/2026). Pour une
// classe et une matière arabe : une ligne par élève avec TOUTES les
// évaluations du TRIMESTRE ACTIF (Éval. 1, Éval. 2…) et la moyenne du
// trimestre. Saisie toujours sur le trimestre actif (Paramètres → Années &
// séquences), pour tous les rôles. Notes dans note_arabe, comme la saisie
// par évaluation (notes.php) ; enregistrement automatique ligne par ligne.
require_once __DIR__ . '/../../../../config/config.php';
require_once __DIR__ . '/../../../../noyau/connexion.php';
require_once __DIR__ . '/../../../../noyau/fonctions.php';
require_once __DIR__ . '/_arabe_lib.php';
exiger_role(['ADMIN', 'PROVISEUR', 'FONDATEUR', 'CENSEUR', 'ENSEIGNANT']);

if (!sec_piste_arabe()) {
    flash_set('erreur', "La piste arabe n'est pas ouverte : choisissez une langue d'enseignement avec l'arabe dans Paramètres → Configurations.");
    rediriger('noyau/dashboard.php');
}

auto_activer_sequences();

$page      = 'secondaire/commun/pages/arabe/notes_trimestre.php';
$direction = sec_arabe_est_direction();
$annee     = get_annee_active();
$id_annee  = (int) ($annee['id'] ?? 0);
$mat_ens   = $direction ? null : matricule_ens_courant();

$trim      = get_trimestre_actif();
$id_trim   = (int) ($trim['id'] ?? 0);
$sequences = $id_trim ? ar_sequences_trimestre($id_trim) : [];
$ids_seq   = array_map('intval', array_column($sequences, 'id'));

$classes = $direction
    ? db_all("SELECT c.id, c.designation, n.libelle_ar FROM classe c LEFT JOIN niveau n ON n.code_niveau=c.code_niveau
              WHERE c.archivee=0 AND EXISTS (SELECT 1 FROM discipline_arabe d WHERE d.id_classe=c.id)
              ORDER BY n.ordre_niveau + 0, c.ordre, c.designation")
    : db_all("SELECT DISTINCT c.id, c.designation, n.libelle_ar, n.ordre_niveau, c.ordre FROM classe c
              JOIN dispenser_arabe p ON p.id_classe=c.id AND p.id_annee=? AND p.matricule_ens=?
              LEFT JOIN niveau n ON n.code_niveau=c.code_niveau
              WHERE c.archivee=0 ORDER BY n.ordre_niveau + 0, c.ordre, c.designation", [$id_annee, (int) $mat_ens]);
$ids_classes = array_map('intval', array_column($classes, 'id'));

$id_classe = (int) ($_GET['classe'] ?? 0);
if (!in_array($id_classe, $ids_classes, true)) $id_classe = count($classes) === 1 ? (int) $classes[0]['id'] : 0;
$mats = $id_classe ? ar_matieres_saisie($id_classe, $id_annee) : [];
$ids_mats = array_map('intval', array_column($mats, 'id'));
$id_mat = (int) ($_GET['mat'] ?? 0);
if (!in_array($id_mat, $ids_mats, true)) $id_mat = $ids_mats[0] ?? 0;

// ══════════════════════════════════════════════════════════════════════
//  Enregistrement (trimestre actif seulement)
// ══════════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'save') {
    csrf_verifier();
    $id_classe = (int) post('id_classe');
    $id_mat    = (int) post('id_mat');
    $retour = $page . '?' . http_build_query(['classe' => $id_classe, 'mat' => $id_mat]);
    if (!$id_trim || !$ids_seq) { flash_set('erreur', 'Aucun trimestre actif : saisie impossible.'); rediriger($retour); }
    if ((int) post('id_trim') !== $id_trim) {
        flash_set('erreur', "Le trimestre actif a changé : rechargez la page avant de saisir.");
        rediriger($retour);
    }
    if (!in_array($id_classe, $ids_classes, true)
        || !in_array($id_mat, array_map('intval', array_column(ar_matieres_saisie($id_classe, $id_annee), 'id')), true)) {
        flash_set('erreur', "Saisie impossible : classe ou matière non autorisée.");
        rediriger($page);
    }
    $eleves_ok = array_flip(array_map('intval', array_column(ar_eleves($id_classe, $id_annee), 'id')));
    $nb = 0; $refus = 0;
    foreach ((array) ($_POST['notes'] ?? []) as $id_eleve => $par_seq) {
        $id_eleve = (int) $id_eleve;
        if (!isset($eleves_ok[$id_eleve]) || !is_array($par_seq)) continue;
        foreach ($par_seq as $id_seq => $val) {
            $id_seq = (int) $id_seq;
            if (!in_array($id_seq, $ids_seq, true)) continue;   // jamais hors du trimestre actif
            $val = trim(str_replace(',', '.', (string) $val));
            if ($val === '') {
                db_exec("DELETE FROM note_arabe WHERE id_eleve=? AND id_mat=? AND id_seq=?", [$id_eleve, $id_mat, $id_seq]);
                continue;
            }
            if (!is_numeric($val) || (float) $val < 0 || (float) $val > 20) { $refus++; continue; }
            db_exec("INSERT INTO note_arabe (id_eleve, id_mat, id_seq, valeur) VALUES (?,?,?,?)
                     ON DUPLICATE KEY UPDATE valeur=VALUES(valeur)", [$id_eleve, $id_mat, $id_seq, round((float) $val, 2)]);
            $nb++;
        }
    }
    flash_set($refus ? 'erreur' : 'succes', "$nb note(s) enregistrée(s)." . ($refus ? " $refus valeur(s) refusée(s) : une note est comprise entre 0 et 20." : ''));
    rediriger($retour);
}

// ══════════════════════════════════════════════════════════════════════
//  Grille élèves × évaluations du trimestre
// ══════════════════════════════════════════════════════════════════════
$eleves = ($id_classe && $id_mat && $ids_seq) ? ar_eleves($id_classe, $id_annee) : [];
if ($eleves) eleves_marquer_homonymes($eleves);
$notes = [];
if ($eleves) {
    $ids_e = implode(',', array_map('intval', array_column($eleves, 'id')));
    $in_s  = implode(',', $ids_seq);
    foreach (db_all("SELECT id_eleve, id_seq, valeur FROM note_arabe WHERE id_mat=? AND id_seq IN ($in_s) AND id_eleve IN ($ids_e)", [$id_mat]) as $r) {
        if ($r['valeur'] !== null) $notes[(int) $r['id_eleve']][(int) $r['id_seq']] = (float) $r['valeur'];
    }
}
$mat_info = null;
foreach ($mats as $m) if ((int) $m['id'] === $id_mat) $mat_info = $m;
$classe_info = null;
foreach ($classes as $c) if ((int) $c['id'] === $id_classe) $classe_info = $c;
$fmt = fn(?float $v) => $v === null ? '' : rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');

$grille_js = [];
foreach (GRILLE_APPRECIATION as [$seuil, $fr]) $grille_js[] = [(float) $seuil, GRILLE_APPRECIATION_AR[$fr] ?? ''];

$onglet = 'trimestre';
$badge_periode = $trim ? ($trim['libelle'] ?? '') . '  |  ' . ($annee['libelle'] ?? '') : null;
$titre_page = 'Gestion des notes (arabe) — par trimestre';
require_once __DIR__ . '/../../../../noyau/layout/header.php';
include __DIR__ . '/_notes_entete.php';
?>
<style>
  .ar { font-family: 'Amiri', 'Scheherazade New', 'Noto Naskh Arabic', 'Traditional Arabic', serif; direction: rtl; unicode-bidi: isolate; font-weight: 700; }
  .badge-code { background:#f1f5f9;color:#334155;padding:2px 10px;border-radius:10px;font-size:.95rem; }
</style>

<?php if (!$trim || !$sequences): ?>
<div class="alert alert-danger d-flex align-items-center gap-3 py-3" style="border-left:4px solid #dc2626">
  <i class="bi bi-lock-fill fs-3 text-danger"></i>
  <div>
    <div class="fw-bold">Saisie des notes désactivée</div>
    <div style="font-size:.82rem">Aucun trimestre actif (ou aucune évaluation dans ce trimestre). Contactez l'administration.</div>
  </div>
</div>
<?php elseif (!$classes): ?>
<div class="alert alert-warning py-2"><i class="bi bi-exclamation me-1"></i><?= $direction ? "Aucune classe n'a encore de matières arabes : configurez-les dans Arabe → Matières & coefficients." : "Aucune matière arabe ne vous est affectée cette année." ?></div>
<?php else: ?>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label fw-semibold">Classe</label>
        <select name="classe" class="form-select" onchange="this.form.submit()">
          <option value="">— Choisir —</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= (int) $c['id'] === $id_classe ? 'selected' : '' ?>><?= h($c['designation']) ?><?= $c['libelle_ar'] ? ' — ' . h($c['libelle_ar']) : '' ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($id_classe && $mats): ?>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Matière</label>
        <select name="mat" class="form-select" onchange="this.form.submit()">
          <?php $grp = false; foreach ($mats as $m):
            if ($m['id_groupe'] !== $grp) { if ($grp !== false) echo '</optgroup>'; $grp = $m['id_groupe'];
                echo '<optgroup label="' . h(mb_strtoupper($m['groupe_fr'] ?: 'Sans groupe') . ($m['groupe_ar'] ? ' — ' . $m['groupe_ar'] : '')) . '">'; } ?>
            <option value="<?= (int) $m['id'] ?>" <?= (int) $m['id'] === $id_mat ? 'selected' : '' ?>><?= h($m['libelle_fr']) ?> / <?= h($m['libelle_ar']) ?> — coef <?= (int) $m['coef'] ?></option>
          <?php endforeach; if ($grp !== false) echo '</optgroup>'; ?>
        </select>
      </div>
      <?php endif; ?>
      <div class="col-md-3">
        <label class="form-label fw-semibold">Trimestre <i class="bi bi-lock-fill" style="font-size:.7rem;color:#9ca3af"></i></label>
        <input type="text" class="form-control" value="<?= h(($trim['libelle'] ?? '') . ' — ' . ar_libelle_trimestre((int) ($trim['ordre'] ?? 0))) ?>" readonly
               style="background:#f3f4f6" title="La saisie par trimestre se fait toujours sur le trimestre actif">
      </div>
    </form>
  </div>
</div>

<?php if ($id_classe && $id_mat && $eleves):
  $saisi = count(array_filter($eleves, fn($e) => !empty($notes[(int) $e['id']]))); ?>
<div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
  <span class="fw-bold" style="font-size:.88rem"><?= h($mat_info['libelle_fr'] ?? '') ?></span>
  <span class="badge-code ar" dir="rtl" lang="ar"><?= h($mat_info['libelle_ar'] ?? '') ?></span>
  <span style="background:#dbeafe;color:#1e40af;padding:2px 8px;border-radius:10px;font-size:.72rem;font-weight:600">Coef <?= (int) ($mat_info['coef'] ?? 1) ?></span>
  <span style="background:#ede9fe;color:#5b21b6;padding:2px 8px;border-radius:10px;font-size:.72rem;font-weight:600"><?= h($trim['libelle'] ?? '') ?> — <?= count($sequences) ?> évaluation(s)</span>
  <span style="background:#f3f4f6;color:#6b7280;padding:2px 8px;border-radius:10px;font-size:.72rem"><?= $saisi ?>/<?= count($eleves) ?> élève(s) noté(s)</span>
</div>

<div class="card">
  <div class="card-body p-0">
    <form method="post" id="form-notes-ar-trim" data-autosave-form>
      <?= csrf_champ() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id_classe" value="<?= $id_classe ?>">
      <input type="hidden" name="id_mat" value="<?= $id_mat ?>">
      <input type="hidden" name="id_trim" value="<?= $id_trim ?>">
      <div class="table-responsive">
      <table class="table table-abz table-hover mb-0" id="tbl-notes">
        <thead>
          <tr>
            <th style="width:40px">N°</th>
            <th>Nom et Prénom</th>
            <th style="width:110px">Matricule</th>
            <?php foreach ($sequences as $s): ?>
              <th style="width:110px" class="text-center"><?= h($s['libelle']) ?> /20<br><span class="ar" style="font-size:.9rem">التقويم <?= (int) $s['numero'] ?></span></th>
            <?php endforeach; ?>
            <th style="width:90px" class="text-center">Moy. trim.<br><span class="ar" style="font-size:.9rem">المعدل</span></th>
            <th style="width:60px" class="text-center">Cote</th>
            <th style="width:110px" class="text-center">Mention</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($eleves as $i => $e): $eid = (int) $e['id']; $vals = $notes[$eid] ?? [];
          $moy_t = $vals ? array_sum($vals) / count($vals) : null; [$cote, $col] = ar_cote($moy_t); ?>
          <tr>
            <td class="text-muted"><?= $i + 1 ?></td>
            <td class="fw-semibold"><?= h(mb_strtoupper($e['nom']) . ' ' . ($e['prenom'] ?? '') . ($e['homonyme'] ?? '')) ?></td>
            <td class="text-muted" style="font-size:.78rem"><?= h($e['matricule'] ?: '—') ?></td>
            <?php foreach ($sequences as $j => $s): ?>
              <td><input type="text" inputmode="decimal" autocomplete="off" class="form-control form-control-sm note-ar-t text-center"
                         name="notes[<?= $eid ?>][<?= (int) $s['id'] ?>]" data-l="<?= $i ?>" data-c="<?= $j ?>"
                         value="<?= h($fmt($vals[(int) $s['id']] ?? null)) ?>" placeholder="—"></td>
            <?php endforeach; ?>
            <td class="text-center fw-bold moy-trim" style="color:<?= $moy_t !== null && $moy_t < 10 ? '#dc2626' : '#1e4fd8' ?>"><?= $moy_t === null ? '—' : number_format($moy_t, 2, ',', '') ?></td>
            <td class="text-center cote-ar" style="font-size:.78rem;font-weight:700;color:<?= $col ?>"><?= h($cote) ?></td>
            <td class="text-center mention-ar ar" style="font-size:.95rem;color:<?= $col ?>"><?= h(ar_appreciation($moy_t)) ?: '—' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <div class="card-body py-2 border-top d-flex align-items-center gap-2">
        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Enregistrer</button>
        <span class="ms-auto text-muted" style="font-size:.75rem">Entrée : élève suivant · Tab : évaluation suivante — laisser le champ vide retire la note · moyenne du trimestre = moyenne des évaluations notées</span>
      </div>
    </form>
  </div>
</div>

<?php elseif ($id_classe && !$mats): ?>
  <div class="alert alert-warning py-2"><i class="bi bi-exclamation me-1"></i>Aucune matière arabe à saisir pour vous dans cette classe.</div>
<?php elseif ($id_classe && $id_mat): ?>
  <div class="alert alert-info py-2"><i class="bi bi-info-circle me-1"></i>Aucun élève actif dans cette classe.</div>
<?php else: ?>
  <div class="alert alert-light text-muted py-4 text-center">
    <i class="bi bi-arrow-up" style="font-size:2rem;display:block;opacity:.2;margin-bottom:.4rem"></i>
    Sélectionnez une classe pour commencer.
  </div>
<?php endif; ?>
<?php endif; ?>

<script>
(function () {
  // Moyenne du trimestre, cote et mention en direct ; enregistrement automatique
  // ligne par ligne (data-autosave-form, noyau/layout/footer.php).
  var f = document.getElementById('form-notes-ar-trim');
  if (!f) return;
  var GRILLE = <?= json_encode($grille_js, JSON_UNESCAPED_UNICODE) ?>;
  var COTES = [[18,'A+','#15803d'],[16,'A','#15803d'],[15,'B+','#1d4ed8'],[14,'B','#1d4ed8'],[12,'C+','#ca8a04'],[10,'C','#d97706'],[0,'D','#dc2626']];
  function val(inp) { var v = inp.value.trim().replace(',', '.'); return v === '' ? null : (isNaN(v) ? NaN : +v); }
  function maj(inp) {
    var v = val(inp);
    inp.classList.toggle('is-invalid', v !== null && (isNaN(v) || v < 0 || v > 20));
    var tr = inp.closest('tr'), s = 0, n = 0;
    tr.querySelectorAll('input.note-ar-t').forEach(function (x) { var w = val(x); if (w !== null && !isNaN(w) && w >= 0 && w <= 20) { s += w; n++; } });
    var moy = n ? s / n : null, cm = tr.querySelector('.moy-trim'), c = tr.querySelector('.cote-ar'), m = tr.querySelector('.mention-ar');
    cm.textContent = moy === null ? '—' : moy.toFixed(2).replace('.', ',');
    cm.style.color = moy !== null && moy < 10 ? '#dc2626' : '#1e4fd8';
    if (moy === null) { c.textContent = m.textContent = '—'; c.style.color = m.style.color = '#6b7280'; return; }
    var co = COTES.find(function (x) { return moy >= x[0]; }) || COTES[COTES.length - 1];
    var me = GRILLE.find(function (x) { return Math.round(moy * 100) / 100 >= x[0]; });
    c.textContent = co[1]; m.textContent = me ? me[1] : '—'; c.style.color = m.style.color = co[2];
  }
  f.addEventListener('input', function (ev) { if (ev.target.classList.contains('note-ar-t')) maj(ev.target); });
  f.addEventListener('keydown', function (ev) {
    var t = ev.target;
    if (!t.classList.contains('note-ar-t') || (ev.key !== 'Enter' && ev.key !== 'ArrowDown' && ev.key !== 'ArrowUp')) return;
    ev.preventDefault();
    var pas = (ev.key === 'ArrowUp' || (ev.key === 'Enter' && ev.shiftKey)) ? -1 : 1;
    var cible = f.querySelector('input.note-ar-t[data-l="' + (+t.dataset.l + pas) + '"][data-c="' + t.dataset.c + '"]');
    if (cible) { cible.focus(); cible.select(); }
  });
  f.addEventListener('submit', function (ev) {
    if (f.querySelector('input.note-ar-t.is-invalid')) { ev.preventDefault(); alert('Certaines notes ne sont pas comprises entre 0 et 20 (cases en rouge).'); }
  });
})();
</script>

<?php require_once __DIR__ . '/../../../../noyau/layout/footer.php'; ?>
