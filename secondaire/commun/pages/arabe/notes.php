<?php
// secondaire/commun/pages/arabe/notes.php — Pédagogie → Arabe → Saisie des
// notes (piste arabe du secondaire, migration v51). Notes sur 20 par
// évaluation (séquence) dans les matières arabes de la classe
// (discipline_arabe), enregistrées dans note_arabe — jamais dans les notes
// françaises. Interface identique à « Gestion des notes »
// (secondaire/general/pages/notes/index.php, primaire/pages/notes_arabe/) :
// onglets Saisie par classe (une matière, une évaluation) / Saisie par élève
// (toutes ses matières) / Saisie par trimestre (notes_trimestre.php) / Non
// saisies. L'enseignant(e) ne voit que ses matières (dispenser_arabe) et les
// évaluations ouvertes à la saisie (sec_sequences_saisie_ens()) ; la
// direction, tout.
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

$page      = 'secondaire/commun/pages/arabe/notes.php';
$onglet    = in_array($_GET['onglet'] ?? '', ['classe', 'eleve', 'non_saisis'], true) ? $_GET['onglet'] : 'classe';
$direction = sec_arabe_est_direction();
$annee     = get_annee_active();
$id_annee  = (int) ($annee['id'] ?? 0);
$mat_ens   = $direction ? null : matricule_ens_courant();

$seq_active = db_one("SELECT s.*, t.libelle AS trim_lib FROM sequence s JOIN trimestre t ON t.id=s.id_trim
                      WHERE s.active=1 AND t.id_annee=? LIMIT 1", [$id_annee]);
$sequences = $direction
    ? db_all("SELECT s.*, t.libelle AS trim_lib FROM sequence s JOIN trimestre t ON t.id=s.id_trim
              WHERE t.id_annee=? ORDER BY t.ordre, s.ordre", [$id_annee])
    : sec_sequences_saisie_ens($id_annee, $seq_active ?: null);
$ids_seq = array_map('intval', array_column($sequences, 'id'));

// Classes : celles qui ont des matières arabes ; pour l'enseignant(e), les siennes.
$classes = $direction
    ? db_all("SELECT c.id, c.designation, n.libelle_ar,
                     (SELECT COUNT(*) FROM inscription i WHERE i.id_classe=c.id AND i.id_annee=?) AS nb_eleves
              FROM classe c LEFT JOIN niveau n ON n.code_niveau=c.code_niveau
              WHERE c.archivee=0 AND EXISTS (SELECT 1 FROM discipline_arabe d WHERE d.id_classe=c.id)
              ORDER BY n.ordre_niveau + 0, c.ordre, c.designation", [$id_annee])
    : db_all("SELECT DISTINCT c.id, c.designation, n.libelle_ar, n.ordre_niveau, c.ordre,
                     (SELECT COUNT(*) FROM inscription i WHERE i.id_classe=c.id AND i.id_annee=?) AS nb_eleves
              FROM classe c JOIN dispenser_arabe p ON p.id_classe=c.id AND p.id_annee=? AND p.matricule_ens=?
              LEFT JOIN niveau n ON n.code_niveau=c.code_niveau
              WHERE c.archivee=0 ORDER BY n.ordre_niveau + 0, c.ordre, c.designation", [$id_annee, $id_annee, (int) $mat_ens]);
$ids_classes = array_map('intval', array_column($classes, 'id'));

$id_classe = (int) ($_GET['classe'] ?? 0);
if (!in_array($id_classe, $ids_classes, true)) $id_classe = count($classes) === 1 ? (int) $classes[0]['id'] : 0;
$id_seq = (int) ($_GET['seq'] ?? ($seq_active['id'] ?? 0));
if (!in_array($id_seq, $ids_seq, true)) $id_seq = in_array((int) ($seq_active['id'] ?? 0), $ids_seq, true) ? (int) $seq_active['id'] : ($ids_seq[0] ?? 0);
$id_mat   = (int) ($_GET['mat'] ?? 0);
$id_eleve = (int) ($_GET['eleve'] ?? 0);

// ══════════════════════════════════════════════════════════════════════
//  Enregistrement (onglets classe et élève : notes[id_eleve][id_mat])
// ══════════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'save') {
    csrf_verifier();
    $id_classe = (int) post('id_classe');
    $id_seq    = (int) post('id_seq');
    $retour_q  = ['onglet' => post('onglet') === 'eleve' ? 'eleve' : 'classe', 'classe' => $id_classe, 'seq' => $id_seq];
    if ((int) post('mat')) $retour_q['mat'] = (int) post('mat');
    if ((int) post('eleve')) $retour_q['eleve'] = (int) post('eleve');
    $retour = $page . '?' . http_build_query($retour_q);
    if (!in_array($id_classe, $ids_classes, true) || !in_array($id_seq, $ids_seq, true)) {
        flash_set('erreur', "Saisie impossible : classe ou évaluation non autorisée.");
        rediriger($page);
    }
    $mats_ok   = array_map('intval', array_column(ar_matieres_saisie($id_classe, $id_annee), 'id'));
    $eleves_ok = array_flip(array_map('intval', array_column(ar_eleves($id_classe, $id_annee), 'id')));
    $nb = 0; $refus = 0;
    foreach ((array) ($_POST['notes'] ?? []) as $eid => $par_mat) {
        $eid = (int) $eid;
        if (!isset($eleves_ok[$eid]) || !is_array($par_mat)) continue;
        foreach ($par_mat as $mid => $val) {
            $mid = (int) $mid;
            if (!in_array($mid, $mats_ok, true)) continue;
            $val = trim(str_replace(',', '.', (string) $val));
            if ($val === '') {
                db_exec("DELETE FROM note_arabe WHERE id_eleve=? AND id_mat=? AND id_seq=?", [$eid, $mid, $id_seq]);
                continue;
            }
            if (!is_numeric($val) || (float) $val < 0 || (float) $val > 20) { $refus++; continue; }
            db_exec("INSERT INTO note_arabe (id_eleve, id_mat, id_seq, valeur) VALUES (?,?,?,?)
                     ON DUPLICATE KEY UPDATE valeur=VALUES(valeur)", [$eid, $mid, $id_seq, round((float) $val, 2)]);
            $nb++;
        }
    }
    // Absences justifiées (onglet Par classe, 14/12/2026) : just_vu[eid] = case
    // affichée, just[eid] = cochée. Une note saisie l'emporte sur la justification.
    $mat_j = (int) post('mat');
    $nj = 0;
    if ($mat_j && in_array($mat_j, $mats_ok, true) && is_array($_POST['just_vu'] ?? null)) {
        $agent = utilisateur_connecte()['id'] ?? null;
        foreach (array_keys($_POST['just_vu']) as $eid) {
            $eid = (int) $eid;
            if (!isset($eleves_ok[$eid])) continue;
            $a_note = trim((string) ($_POST['notes'][$eid][$mat_j] ?? '')) !== '';
            if (!empty($_POST['just'][$eid]) && !$a_note) {
                db_exec("INSERT INTO absence_justifiee_arabe (id_eleve, id_mat, id_seq, id_classe, id_utilisateur) VALUES (?,?,?,?,?)
                         ON DUPLICATE KEY UPDATE id_utilisateur=VALUES(id_utilisateur)", [$eid, $mat_j, $id_seq, $id_classe, $agent]);
                $nj++;
            } else {
                db_exec("DELETE FROM absence_justifiee_arabe WHERE id_eleve=? AND id_mat=? AND id_seq=?", [$eid, $mat_j, $id_seq]);
            }
        }
    }
    flash_set($refus ? 'erreur' : 'succes', "$nb note(s) enregistrée(s)." . ($nj ? " $nj absence(s) justifiée(s)." : '')
        . ($refus ? " $refus valeur(s) refusée(s) : une note est comprise entre 0 et 20." : ''));
    rediriger($retour);
}

// ══════════════════════════════════════════════════════════════════════
//  Données de l'onglet
// ══════════════════════════════════════════════════════════════════════
$mats = $id_classe ? ar_matieres_saisie($id_classe, $id_annee) : [];
$ids_mats = array_map('intval', array_column($mats, 'id'));
if (!in_array($id_mat, $ids_mats, true)) $id_mat = 0;
$eleves = $id_classe ? ar_eleves($id_classe, $id_annee) : [];
if ($eleves) eleves_marquer_homonymes($eleves);
$ids_eleves = array_map('intval', array_column($eleves, 'id'));
if (!in_array($id_eleve, $ids_eleves, true)) $id_eleve = 0;

$notes = [];   // [id_eleve][id_mat] => valeur, pour l'évaluation choisie
if ($eleves && $id_seq) {
    $in_e = implode(',', $ids_eleves);
    foreach (db_all("SELECT id_eleve, id_mat, valeur FROM note_arabe WHERE id_seq=? AND id_eleve IN ($in_e)", [$id_seq]) as $r) {
        if ($r['valeur'] !== null) $notes[(int) $r['id_eleve']][(int) $r['id_mat']] = (float) $r['valeur'];
    }
}
$seq_info = null;
foreach ($sequences as $s) if ((int) $s['id'] === $id_seq) $seq_info = $s;
// Absences (onglet Par classe) : justifications enregistrées et matière
// « évaluée » (au moins la moitié de la classe notée -> les autres sont ABS).
$justifs = ($eleves && $id_seq) ? ar_absences_justifiees($ids_eleves, [$id_seq]) : [];
$mat_evaluee = $eleves && $id_mat
    && count(array_filter($ids_eleves, fn($e) => isset($notes[$e][$id_mat]))) * 2 >= count($ids_eleves);

// Onglet Non saisies : pour l'évaluation choisie, chaque classe × matière incomplète.
$non_saisis = [];
if ($onglet === 'non_saisis' && $id_seq) {
    foreach ($classes as $c) {
        $actifs = ar_eleves((int) $c['id'], $id_annee);
        if (!$actifs) continue;
        $in_a = implode(',', array_map('intval', array_column($actifs, 'id')));
        foreach (ar_matieres_saisie((int) $c['id'], $id_annee) as $m) {
            $n = (int) db_val("SELECT COUNT(*) FROM note_arabe WHERE id_mat=? AND id_seq=? AND id_eleve IN ($in_a)", [(int) $m['id'], $id_seq]);
            if ($n < count($actifs)) $non_saisis[] = ['classe' => $c, 'mat' => $m, 'saisies' => $n, 'effectif' => count($actifs)];
        }
    }
}

$fmt = fn(?float $v) => $v === null ? '' : rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
$grille_js = [];
foreach (GRILLE_APPRECIATION as [$seuil, $fr]) $grille_js[] = [(float) $seuil, GRILLE_APPRECIATION_AR[$fr] ?? ''];

$badge_periode = $seq_active ? $seq_active['trim_lib'] . ' — ' . $seq_active['libelle'] . '  |  ' . ($annee['libelle'] ?? '') : null;
$titre_page = 'Gestion des notes (arabe)';
require_once __DIR__ . '/../../../../noyau/layout/header.php';
include __DIR__ . '/_notes_entete.php';

/** Liste « Évaluation » (seulement si plusieurs évaluations sont ouvertes à la saisie). */
$select_seq = function () use ($sequences, $id_seq, $seq_active) {
    if (count($sequences) <= 1) return;
    echo '<div class="col-md-3"><label class="form-label fw-semibold">Évaluation</label><select name="seq" class="form-select" onchange="this.form.submit()">';
    foreach ($sequences as $s) {
        echo '<option value="' . (int) $s['id'] . '"' . ((int) $s['id'] === $id_seq ? ' selected' : '') . '>'
           . h($s['trim_lib'] . ' — ' . $s['libelle']) . ((int) ($seq_active['id'] ?? 0) === (int) $s['id'] ? ' ★' : '') . '</option>';
    }
    echo '</select></div>';
};
$select_classe = function () use ($classes, $id_classe) {
    echo '<div class="col-md-3"><label class="form-label fw-semibold">Classe</label><select name="classe" class="form-select" onchange="this.form.submit()"><option value="">— Choisir —</option>';
    foreach ($classes as $c) {
        $vide = (int) $c['nb_eleves'] === 0;
        echo '<option value="' . (int) $c['id'] . '"' . ((int) $c['id'] === $id_classe ? ' selected' : '') . ($vide ? ' disabled' : '') . '>'
           . h($c['designation']) . ($c['libelle_ar'] ? ' — ' . h($c['libelle_ar']) : '') . ($vide ? ' (aucun élève inscrit)' : '') . '</option>';
    }
    echo '</select></div>';
};
?>
<style>
  .ar { font-family: 'Amiri', 'Scheherazade New', 'Noto Naskh Arabic', 'Traditional Arabic', serif; direction: rtl; unicode-bidi: isolate; font-weight: 700; }
  .badge-code { background:#f1f5f9;color:#334155;padding:2px 10px;border-radius:10px;font-size:.95rem; }
</style>

<?php if (!$sequences): ?>
<div class="alert alert-danger d-flex align-items-center gap-3 py-3" style="border-left:4px solid #dc2626">
  <i class="bi bi-lock-fill fs-3 text-danger"></i>
  <div>
    <div class="fw-bold">Saisie des notes désactivée</div>
    <div style="font-size:.82rem">Aucune évaluation n'est ouverte à la saisie en ce moment. Contactez l'administration.</div>
  </div>
</div>

<?php elseif (!$classes): ?>
<div class="alert alert-warning py-2"><i class="bi bi-exclamation me-1"></i><?= $direction ? "Aucune classe n'a encore de matières arabes : configurez-les dans Arabe → Matières & coefficients." : "Aucune matière arabe ne vous est affectée cette année." ?></div>

<?php elseif ($onglet === 'classe'): ?>
<!-- ══════════════════════════════════════════════════
     ONGLET 1 — Saisie par classe
══════════════════════════════════════════════════ -->
<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" class="row g-2 align-items-end">
      <input type="hidden" name="onglet" value="classe">
      <?php $select_classe(); ?>
      <?php if ($id_classe && $mats): ?>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Matière</label>
        <select name="mat" class="form-select" onchange="this.form.submit()">
          <option value="">— Choisir —</option>
          <?php $grp = false; foreach ($mats as $m):
            if ($m['id_groupe'] !== $grp) { if ($grp !== false) echo '</optgroup>'; $grp = $m['id_groupe'];
                echo '<optgroup label="' . h(mb_strtoupper($m['groupe_fr'] ?: 'Sans groupe') . ($m['groupe_ar'] ? ' — ' . $m['groupe_ar'] : '')) . '">'; } ?>
            <option value="<?= (int) $m['id'] ?>" <?= (int) $m['id'] === $id_mat ? 'selected' : '' ?>><?= h($m['libelle_fr']) ?> / <?= h($m['libelle_ar']) ?> — coef <?= (int) $m['coef'] ?></option>
          <?php endforeach; if ($grp !== false) echo '</optgroup>'; ?>
        </select>
      </div>
      <?php endif; ?>
      <?php $select_seq(); ?>
    </form>
  </div>
</div>

<?php if ($id_classe && $id_mat && $eleves):
  $mat_info = null; foreach ($mats as $m) if ((int) $m['id'] === $id_mat) $mat_info = $m;
  $saisi = count(array_filter($eleves, fn($e) => isset($notes[(int) $e['id']][$id_mat]))); ?>
<div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
  <span class="fw-bold" style="font-size:.88rem"><?= h($mat_info['libelle_fr']) ?></span>
  <span class="badge-code ar" dir="rtl" lang="ar"><?= h($mat_info['libelle_ar']) ?></span>
  <span style="background:#dbeafe;color:#1e40af;padding:2px 8px;border-radius:10px;font-size:.72rem;font-weight:600">Coef <?= (int) $mat_info['coef'] ?></span>
  <span style="background:#ede9fe;color:#5b21b6;padding:2px 8px;border-radius:10px;font-size:.72rem;font-weight:600"><?= h(($seq_info['trim_lib'] ?? '') . ' — ' . ($seq_info['libelle'] ?? '')) ?></span>
  <span style="background:#f3f4f6;color:#6b7280;padding:2px 8px;border-radius:10px;font-size:.72rem"><?= $saisi ?>/<?= count($eleves) ?> note(s)</span>
</div>

<div class="card">
  <div class="card-body p-0">
    <form method="post" data-autosave-form>
      <?= csrf_champ() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="onglet" value="classe">
      <input type="hidden" name="id_classe" value="<?= $id_classe ?>">
      <input type="hidden" name="id_seq" value="<?= $id_seq ?>">
      <input type="hidden" name="mat" value="<?= $id_mat ?>">
      <div class="table-responsive">
      <table class="table table-abz table-hover mb-0" id="tbl-notes">
        <thead>
          <tr>
            <th style="width:40px">N°</th>
            <th>Nom et Prénom</th>
            <th style="width:110px">Matricule</th>
            <th style="width:120px" class="text-center">Note /20</th>
            <th style="width:60px" class="text-center">Cote</th>
            <th style="width:110px" class="text-center">Mention</th>
            <th style="width:95px" class="text-center" title="Élève sans note : absent = zéro, sauf absence justifiée (la matière ne compte pas pour lui)">Abs. justifiée</th>
            <th style="width:50px" class="text-center">
              <button type="button" class="btn btn-link btn-sm p-0" onclick="arViderTout()" title="Vider tout"><i class="bi bi-eraser" style="font-size:.8rem"></i></button>
            </th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($eleves as $i => $el): $eid = (int) $el['id']; $n = $notes[$eid][$id_mat] ?? null; [$cote, $col] = ar_cote($n); ?>
          <tr>
            <td class="text-muted"><?= $i + 1 ?></td>
            <td class="fw-semibold"><?= h(mb_strtoupper($el['nom']) . ' ' . ($el['prenom'] ?? '') . ($el['homonyme'] ?? '')) ?></td>
            <td class="text-muted" style="font-size:.78rem"><?= h($el['matricule'] ?: '—') ?></td>
            <td>
              <input type="text" inputmode="decimal" autocomplete="off" name="notes[<?= $eid ?>][<?= $id_mat ?>]"
                     class="form-control form-control-sm note-ar text-center" value="<?= h($fmt($n)) ?>" placeholder="—">
            </td>
            <td class="text-center cote-ar" style="font-size:.78rem;font-weight:700;color:<?= $col ?>"><?= h($cote) ?></td>
            <td class="text-center mention-ar ar" style="font-size:.95rem;color:<?= $col ?>"><?= h(ar_appreciation($n)) ?: '—' ?></td>
            <td class="text-center">
              <?php $j = isset($justifs["$eid|$id_mat|$id_seq"]); ?>
              <input type="hidden" name="just_vu[<?= $eid ?>]" value="1">
              <input type="checkbox" class="form-check-input" name="just[<?= $eid ?>]" value="1" <?= $j ? 'checked' : '' ?>
                     title="Absence justifiée : la matière ne compte pas pour cet élève à cette évaluation">
            </td>
            <td class="text-center">
              <?php if ($n !== null): ?><i class="bi bi-check-circle-fill text-success" style="font-size:.8rem"></i>
              <?php elseif ($j): ?><span class="badge bg-secondary" title="Absence justifiée">ABJ</span>
              <?php elseif ($mat_evaluee): ?><span class="badge bg-danger" title="Absent : compté zéro">ABS</span>
              <?php else: ?><i class="bi bi-dash-circle text-muted" style="font-size:.8rem"></i><?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <div class="card-body py-2 border-top d-flex align-items-center gap-2">
        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Enregistrer</button>
        <input type="text" inputmode="decimal" id="valeur-quick" class="form-control form-control-sm" style="width:80px" placeholder="Valeur">
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="arRemplirTout()"><i class="bi bi-arrow-down me-1"></i>Appliquer à tous</button>
        <span class="ms-auto text-muted" style="font-size:.75rem">Entrée / Tab pour naviguer — laisser le champ vide retire la note.
          Dès que la moitié de la classe est notée, un élève sans note est <strong class="text-danger">ABS</strong> (zéro), sauf absence justifiée.</span>
      </div>
    </form>
  </div>
</div>

<?php elseif ($id_classe && !$mats): ?>
  <div class="alert alert-warning py-2"><i class="bi bi-exclamation me-1"></i>Aucune matière arabe à saisir pour vous dans cette classe.</div>
<?php elseif ($id_classe && $id_mat): ?>
  <div class="alert alert-info py-2"><i class="bi bi-info-circle me-1"></i>Aucun élève actif dans cette classe.</div>
<?php elseif ($id_classe): ?>
  <div class="alert alert-light text-muted py-3 text-center">Sélectionnez une matière.</div>
<?php else: ?>
  <div class="alert alert-light text-muted py-4 text-center">
    <i class="bi bi-arrow-up" style="font-size:2rem;display:block;opacity:.2;margin-bottom:.4rem"></i>
    Sélectionnez une classe pour commencer.
  </div>
<?php endif; ?>

<?php elseif ($onglet === 'eleve'): ?>
<!-- ══════════════════════════════════════════════════
     ONGLET 2 — Saisie par élève
══════════════════════════════════════════════════ -->
<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" class="row g-2 align-items-end">
      <input type="hidden" name="onglet" value="eleve">
      <?php $select_classe(); ?>
      <?php if ($id_classe && $eleves): ?>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Élève</label>
        <select name="eleve" class="form-select" onchange="this.form.submit()">
          <option value="">— Choisir —</option>
          <?php foreach ($eleves as $el): ?>
            <option value="<?= (int) $el['id'] ?>" <?= (int) $el['id'] === $id_eleve ? 'selected' : '' ?>><?= h(mb_strtoupper($el['nom']) . ' ' . ($el['prenom'] ?? '') . ($el['homonyme'] ?? '')) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <?php $select_seq(); ?>
    </form>
  </div>
</div>

<?php if ($id_classe && $id_eleve && $mats):
  $el_sel = null; foreach ($eleves as $el) if ((int) $el['id'] === $id_eleve) $el_sel = $el;
  $saisi = count(array_filter($mats, fn($m) => isset($notes[$id_eleve][(int) $m['id']]))); ?>
<div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
  <span class="fw-bold" style="font-size:.88rem"><?= h(mb_strtoupper($el_sel['nom']) . ' ' . ($el_sel['prenom'] ?? '')) ?></span>
  <span style="background:#ede9fe;color:#5b21b6;padding:2px 8px;border-radius:10px;font-size:.72rem;font-weight:600"><?= h(($seq_info['trim_lib'] ?? '') . ' — ' . ($seq_info['libelle'] ?? '')) ?></span>
  <span style="background:#f3f4f6;color:#6b7280;padding:2px 8px;border-radius:10px;font-size:.72rem"><?= $saisi ?>/<?= count($mats) ?> matière(s) notée(s)</span>
</div>
<div class="card">
  <div class="card-body p-0">
    <form method="post" data-autosave-form>
      <?= csrf_champ() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="onglet" value="eleve">
      <input type="hidden" name="id_classe" value="<?= $id_classe ?>">
      <input type="hidden" name="id_seq" value="<?= $id_seq ?>">
      <input type="hidden" name="eleve" value="<?= $id_eleve ?>">
      <div class="table-responsive">
      <table class="table table-abz table-hover mb-0">
        <thead>
          <tr>
            <th>Matière</th>
            <th class="text-end">المادة</th>
            <th style="width:60px" class="text-center">Coef</th>
            <th style="width:120px" class="text-center">Note /20</th>
            <th style="width:60px" class="text-center">Cote</th>
            <th style="width:110px" class="text-center">Mention</th>
          </tr>
        </thead>
        <tbody>
          <?php $grp = false; foreach ($mats as $m): $mid = (int) $m['id']; $n = $notes[$id_eleve][$mid] ?? null; [$cote, $col] = ar_cote($n);
            if ($m['id_groupe'] !== $grp): $grp = $m['id_groupe']; ?>
            <tr><td colspan="6" style="background:#eef2ff;font-weight:700;font-size:.78rem;color:#3730a3">
              <?= h(mb_strtoupper($m['groupe_fr'] ?: 'Sans groupe')) ?><span class="ar float-end" style="font-size:1rem"><?= h($m['groupe_ar'] ?? '') ?></span>
            </td></tr>
          <?php endif; ?>
          <tr>
            <td class="fw-semibold"><?= h($m['libelle_fr']) ?></td>
            <td class="text-end ar" style="font-size:1.1rem"><?= h($m['libelle_ar']) ?></td>
            <td class="text-center"><?= (int) $m['coef'] ?></td>
            <td><input type="text" inputmode="decimal" autocomplete="off" name="notes[<?= $id_eleve ?>][<?= $mid ?>]"
                       class="form-control form-control-sm note-ar text-center" value="<?= h($fmt($n)) ?>" placeholder="—"></td>
            <td class="text-center cote-ar" style="font-size:.78rem;font-weight:700;color:<?= $col ?>"><?= h($cote) ?></td>
            <td class="text-center mention-ar ar" style="font-size:.95rem;color:<?= $col ?>"><?= h(ar_appreciation($n)) ?: '—' ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <div class="card-body py-2 border-top d-flex align-items-center gap-2">
        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Enregistrer</button>
        <span class="ms-auto text-muted" style="font-size:.75rem">Entrée / Tab pour naviguer — laisser le champ vide retire la note</span>
      </div>
    </form>
  </div>
</div>
<?php elseif ($id_classe && !$mats): ?>
  <div class="alert alert-warning py-2"><i class="bi bi-exclamation me-1"></i>Aucune matière arabe à saisir pour vous dans cette classe.</div>
<?php elseif ($id_classe): ?>
  <div class="alert alert-light text-muted py-3 text-center">Sélectionnez un élève.</div>
<?php else: ?>
  <div class="alert alert-light text-muted py-4 text-center">
    <i class="bi bi-arrow-up" style="font-size:2rem;display:block;opacity:.2;margin-bottom:.4rem"></i>
    Sélectionnez une classe pour commencer.
  </div>
<?php endif; ?>

<?php else: ?>
<!-- ══════════════════════════════════════════════════
     ONGLET 4 — Non saisies
══════════════════════════════════════════════════ -->
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
  <form method="get" class="d-flex align-items-center gap-2">
    <input type="hidden" name="onglet" value="non_saisis">
    <label class="fw-semibold" style="font-size:.85rem">Évaluation</label>
    <select name="seq" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
      <?php foreach ($sequences as $s): ?>
        <option value="<?= (int) $s['id'] ?>" <?= (int) $s['id'] === $id_seq ? 'selected' : '' ?>><?= h($s['trim_lib'] . ' — ' . $s['libelle']) ?><?= (int) ($seq_active['id'] ?? 0) === (int) $s['id'] ? ' ★' : '' ?></option>
      <?php endforeach; ?>
    </select>
  </form>
  <span style="background:#fef3c7;color:#92400e;padding:4px 12px;border-radius:10px;font-size:.78rem;font-weight:600"><?= count($non_saisis) ?> matière(s) incomplète(s)</span>
</div>
<?php if (!$non_saisis): ?>
  <div class="alert alert-success py-2"><i class="bi bi-check-circle me-1"></i>Toutes les notes de cette évaluation sont saisies.</div>
<?php else: ?>
<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-abz table-hover mb-0" style="font-size:.82rem">
        <thead>
          <tr><th>Classe</th><th>Matière</th><th class="text-end">المادة</th><th class="text-center">Saisies</th><th class="text-center">Manquantes</th><th style="width:110px"></th></tr>
        </thead>
        <tbody>
          <?php foreach ($non_saisis as $l): $pct = $l['effectif'] ? round($l['saisies'] / $l['effectif'] * 100) : 0; ?>
          <tr>
            <td class="fw-semibold"><?= h($l['classe']['designation']) ?></td>
            <td><?= h($l['mat']['libelle_fr']) ?></td>
            <td class="text-end ar" style="font-size:1rem"><?= h($l['mat']['libelle_ar']) ?></td>
            <td class="text-center"><?= $l['saisies'] ?>/<?= $l['effectif'] ?>
              <div class="progress mt-1" style="height:4px"><div class="progress-bar <?= $pct ? 'bg-warning' : 'bg-danger' ?>" style="width:<?= $pct ?>%"></div></div></td>
            <td class="text-center fw-bold text-danger"><?= $l['effectif'] - $l['saisies'] ?></td>
            <td class="text-end">
              <a href="<?= APP_URL ?>/<?= $page ?>?<?= h(http_build_query(['onglet' => 'classe', 'classe' => (int) $l['classe']['id'], 'mat' => (int) $l['mat']['id'], 'seq' => $id_seq])) ?>"
                 class="btn btn-sm btn-primary" style="font-size:.72rem;padding:2px 8px"><i class="bi bi-pencil me-1"></i>Saisir</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>
<?php endif; ?>

<script>
(function () {
  // Cote et mention arabe en direct ; navigation Entrée / flèches ; enregistrement
  // automatique ligne par ligne via data-autosave-form (noyau/layout/footer.php).
  var GRILLE = <?= json_encode($grille_js, JSON_UNESCAPED_UNICODE) ?>;
  var COTES = [[18,'A+','#15803d'],[16,'A','#15803d'],[15,'B+','#1d4ed8'],[14,'B','#1d4ed8'],[12,'C+','#ca8a04'],[10,'C','#d97706'],[0,'D','#dc2626']];
  function val(inp) { var v = inp.value.trim().replace(',', '.'); return v === '' ? null : (isNaN(v) ? NaN : +v); }
  function maj(inp) {
    var v = val(inp), tr = inp.closest('tr');
    var hors = v !== null && (isNaN(v) || v < 0 || v > 20);
    inp.classList.toggle('is-invalid', hors);
    var c = tr.querySelector('.cote-ar'), m = tr.querySelector('.mention-ar');
    if (v === null || hors) { c.textContent = '—'; m.textContent = '—'; c.style.color = m.style.color = '#6b7280'; return; }
    var co = COTES.find(function (x) { return v >= x[0]; }) || COTES[COTES.length - 1];
    var me = GRILLE.find(function (x) { return Math.round(v * 100) / 100 >= x[0]; });
    c.textContent = co[1]; m.textContent = me ? me[1] : '—'; c.style.color = m.style.color = co[2];
  }
  document.addEventListener('input', function (e) { if (e.target.classList && e.target.classList.contains('note-ar')) maj(e.target); });
  document.addEventListener('keydown', function (e) {
    if (!e.target.classList || !e.target.classList.contains('note-ar')) return;
    if (e.key !== 'Enter' && e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
    e.preventDefault();
    var inps = Array.from(document.querySelectorAll('.note-ar')), i = inps.indexOf(e.target);
    var cible = e.key === 'ArrowUp' ? inps[i - 1] : inps[i + 1];
    if (cible) { cible.focus(); cible.select(); }
  });
  document.addEventListener('submit', function (e) {
    if (e.target.querySelector && e.target.querySelector('.note-ar.is-invalid')) { e.preventDefault(); alert('Certaines notes ne sont pas comprises entre 0 et 20 (cases en rouge).'); }
  });
  window.arViderTout = function () { document.querySelectorAll('.note-ar').forEach(function (i) { i.value = ''; maj(i); }); };
  window.arRemplirTout = function () {
    var q = document.getElementById('valeur-quick'), v = q.value.trim().replace(',', '.');
    if (v === '' || isNaN(v) || +v < 0 || +v > 20) return;
    document.querySelectorAll('.note-ar').forEach(function (i) { i.value = v; maj(i); });
  };
})();
</script>

<?php require_once __DIR__ . '/../../../../noyau/layout/footer.php'; ?>
