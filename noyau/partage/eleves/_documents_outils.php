<?php
// noyau/partage/eleves/_documents_outils.php — fenêtre d'impression et JS de
// l'onglet « Cartes & certificats » (_eleves_documents.php), inclus une fois par
// la liste des élèves (primaire et secondaire). Écouteurs délégués : l'onglet
// peut être chargé en AJAX au primaire.
require_once __DIR__ . '/_documents_lib.php';
require_once __DIR__ . '/../apparence_docs.php';
$doc_sec  = photos_est_secondaire();
$doc_pdf  = APP_URL . ($doc_sec ? '/secondaire/commun/pdf' : '/primaire/pdf');
$doc_def  = app_reglages('cartes');
$doc_modeles = [1 => 'Modèle 1 — Officiel bilingue', 2 => 'Modèle 2 — Encadré classique', 3 => 'Modèle 3 — Bandeau année',
                4 => 'Modèle 4 — Badge centré', 5 => 'Modèle 5 — Minimaliste', 6 => 'Modèle 6 — Mon modèle (concepteur)']
             + ($doc_sec ? [7 => 'Modèle 7 — Lycée bilingue illustré (recto-verso)'] : []);
$doc_formats = $doc_sec
    ? array_map(fn($l) => str_replace('?', '×', $l), array_column(db_all("SELECT id, libelle FROM format_carte ORDER BY id"), 'libelle', 'id'))
    : [1 => 'Carte bancaire (CR80)', 2 => 'ISO carte étudiant', 3 => 'A4 pleine page'];
?>
<div class="modal fade" id="modalDocuments" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header py-2">
        <h6 class="modal-title fw-bold"><i class="bi bi-printer me-1 text-primary"></i><span id="docTitre"></span></h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body py-2">
        <div id="docOptCartes">
          <label class="form-label" for="docModele">Modèle</label>
          <select id="docModele" class="form-select form-select-sm mb-2">
            <?php foreach ($doc_modeles as $k => $l): ?><option value="<?= $k ?>" <?= (int) $doc_def['modele'] === $k ? 'selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?>
          </select>
          <label class="form-label" for="docFormat">Format</label>
          <select id="docFormat" class="form-select form-select-sm mb-2">
            <?php foreach ($doc_formats as $k => $l): ?><option value="<?= (int) $k ?>" <?= (int) $doc_def['format'] === (int) $k ? 'selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?>
          </select>
          <div class="form-check mb-1">
            <input class="form-check-input" type="checkbox" id="docVerso" <?= $doc_def['verso'] ? 'checked' : '' ?>>
            <label class="form-check-label" for="docVerso" style="font-size:.82rem">Imprimer le verso (recto-verso)</label>
          </div>
          <div id="docOptFlip" class="mb-1 <?= $doc_def['verso'] ? '' : 'd-none' ?>">
            <label class="form-label" for="docFlip" style="font-size:.78rem">Sens de retournement de la feuille</label>
            <select id="docFlip" class="form-select form-select-sm">
              <option value="long">Bord long (comme un livre)</option>
              <option value="short">Bord court (comme un bloc-notes)</option>
            </select>
          </div>
          <div class="form-check mb-1" id="docOptSaut">
            <input class="form-check-input" type="checkbox" id="docSaut">
            <label class="form-check-label" for="docSaut" style="font-size:.82rem">Nouvelle feuille à chaque classe</label>
          </div>
        </div>
        <div id="docOptPartie">
          <label class="form-label" for="docPartie">Partie à imprimer</label>
          <select id="docPartie" class="form-select form-select-sm"></select>
          <div class="form-text" style="font-size:.72rem">Au-delà de <?= DOCUMENTS_PAR_PARTIE ?> élèves, imprimez partie par partie.</div>
        </div>
      </div>
      <div class="modal-footer py-2">
        <button type="button" class="btn btn-primary btn-sm" id="docGenerer"><i class="bi bi-printer me-1"></i>Générer</button>
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Annuler</button>
      </div>
    </div>
  </div>
</div>
<script>
(function () {
  const PDF = <?= json_encode($doc_pdf) ?>, LOT = <?= DOCUMENTS_PAR_PARTIE ?>;
  const el = id => document.getElementById(id);
  let type = 'cartes', cible = '', nb = 0;

  const cases = () => [...document.querySelectorAll('.doc-eleve')];
  function compter() {
    const t = cases(), n = t.filter(c => c.checked).length;
    el('docNb').textContent = n;
    el('docTousEleves').checked = n > 0 && n === t.length;
    el('docTousEleves').indeterminate = n > 0 && n < t.length;
    document.querySelectorAll('[data-doc-imprimer]:not([data-doc-id])').forEach(b => { b.disabled = !n; });
  }
  // Classes : aucune cochée = tout l'établissement.
  function majClasses() {
    const f = el('formDocuments');
    f.querySelectorAll('[data-doc-niveau]').forEach(z => {
      const c = [...z.querySelectorAll('[name="classes[]"]')], n = c.filter(x => x.checked).length, t = z.querySelector('[data-doc-tout-niveau]');
      t.checked = n === c.length; t.indeterminate = n > 0 && n < c.length;
    });
    const n = f.querySelectorAll('[name="classes[]"]:checked').length;
    el('docTout').checked = !n;
    el('docResumeClasses').textContent = n ? n + ' classe(s) choisie(s)' : "tout l'établissement";
  }

  document.addEventListener('change', e => {
    const c = e.target;
    if (c.id === 'docTousEleves') { cases().forEach(x => { x.checked = c.checked; }); compter(); }
    else if (c.classList.contains('doc-eleve')) compter();
    else if (c.id === 'docTout') { el('formDocuments').querySelectorAll('[name="classes[]"]').forEach(x => { x.checked = false; }); majClasses(); }
    else if (c.hasAttribute('data-doc-tout-niveau')) { c.closest('[data-doc-niveau]').querySelectorAll('[name="classes[]"]').forEach(x => { x.checked = c.checked; }); majClasses(); }
    else if (c.name === 'classes[]') majClasses();
    else if (c.id === 'docPhoto' || c.id === 'docInfos') c.form.submit();
    else if (c.id === 'docModele' && c.value === '7') { el('docVerso').checked = true; el('docOptFlip').classList.remove('d-none'); }
    else if (c.id === 'docVerso') el('docOptFlip').classList.toggle('d-none', !c.checked);
  });

  // La plus courte des deux listes : élèves cochés, ou élèves exclus.
  function urlSelection() {
    let u = el('zoneDocuments').dataset.filtre;
    if (cible) return u + '&ids=' + cible;
    const t = cases(), oui = t.filter(c => c.checked).map(c => c.value), non = t.filter(c => !c.checked).map(c => c.value);
    if (non.length) u += oui.length <= non.length ? '&ids=' + oui.join(',') : '&sauf=' + non.join(',');
    return nb > LOT ? u + '&partie=' + el('docPartie').value : u;
  }
  function urlPdf() {
    if (type === 'certificats') return [PDF + '/certificat_scolarite.php?' + urlSelection(), 'Certificats de scolarité', 'certificat_scolarite', 'portrait'];
    const m = el('docModele').value, v = el('docVerso').checked;
    return [PDF + '/cartes.php?' + urlSelection() + '&modele=' + m + '&format=' + el('docFormat').value + '&verso=' + (v ? 1 : 0)
            + '&flip=' + el('docFlip').value + (el('docSaut').checked ? '&saut=1' : ''), 'Cartes scolaires', v ? 'carte_verso' : 'carte_' + m, 'card'];
  }

  document.addEventListener('click', e => {
    const b = e.target.closest('[data-doc-imprimer]');
    if (!b) return;
    type = b.dataset.docImprimer;
    cible = b.dataset.docId || '';
    nb = cible ? 1 : cases().filter(c => c.checked).length;
    if (!nb) return;
    if (type === 'certificats' && nb <= LOT) { afficherApercu(...urlPdf()); return; }
    el('docTitre').textContent = (type === 'cartes' ? 'Cartes scolaires' : 'Certificats de scolarité') + ' — ' + nb;
    el('docOptCartes').classList.toggle('d-none', type !== 'cartes');
    el('docOptSaut').classList.toggle('d-none', !!cible);
    el('docOptPartie').classList.toggle('d-none', nb <= LOT);
    el('docPartie').replaceChildren(...Array.from({ length: Math.ceil(nb / LOT) }, (_, i) =>
      new Option((i + 1) + ' : ' + (i * LOT + 1) + ' → ' + Math.min(nb, (i + 1) * LOT), i + 1)));
    bootstrap.Modal.getOrCreateInstance(el('modalDocuments')).show();
  });
  el('docGenerer').addEventListener('click', () => afficherApercuApresFermeture('modalDocuments', ...urlPdf()));
})();
</script>
