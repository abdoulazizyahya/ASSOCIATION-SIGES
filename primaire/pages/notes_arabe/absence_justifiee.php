<?php
/**
 * primaire/pages/notes_arabe/absence_justifiee.php — Notes justifiées (piste arabe,
 * matières) — miroir de primaire/pages/notes/absence_justifiee.php (piste française),
 * adapté au modèle matière+coefficient de la piste arabe (composer_sequence_
 * arabe) — reproduction de primaire/pages/absences/index.php d'ABZ_MBE. Demande
 * explicite du 16/08/2026.
 *
 * Depuis le 14/12/2026, comme la piste française : quand au moins la moitié
 * de la classe a composé la matière à cette séquence, un élève sans note est
 * ABSENT et reçoit ZÉRO (« ABS » sur le bulletin) ; justifiée ici, l'absence
 * annule la matière pour lui (« ABJ », coefficient non compté) — voir
 * primaire/notes_apc_arabe.php::etat_absence_sequence_arabe(). Les moyennes
 * du trimestre sont recalculées après chaque enregistrement.
 *
 * Séquence toujours l'évaluation ACTIVE (même politique que Saisie des
 * notes arabe) — un élève déjà noté ne peut pas être justifié pour cette
 * séquence.
 */
header('Cache-Control: no-store, no-cache, must-revalidate');
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../noyau/connexion.php';
require_once __DIR__ . '/../../../noyau/fonctions.php';
require_once __DIR__ . '/../../notes_apc.php';
require_once __DIR__ . '/../../notes_apc_arabe.php';
exiger_acces_pedagogie();
exiger_annee_active(); // Année scolaire réellement active requise (18/08/2026) — module Pédagogie/Discipline.

$annee_act = get_annee_active();
$val_annee = $annee_act['val_annee'] ?? '';

$seq_active_brut = get_sequence_active();
$seq_active = null;
if (!empty($seq_active_brut['id_seq'])) {
    $seq_active = db_one(
        "SELECT s.id_seq, s.libelle_seq, t.libelle_trim
         FROM sequence s JOIN trimestre t ON t.id_trim = s.id_trim
         WHERE s.id_seq = ?", [$seq_active_brut['id_seq']]
    );
}
// Évaluations ouvertes selon le réglage Paramètres > Évaluations (migration v72,
// 01/12/2026) — même liste que la saisie des notes (avant : évaluation active seule).
$seqs_ouvertes = prim_sequences_saisie($val_annee);
$id_seq = prim_seq_choisie($seqs_ouvertes, (int) ($_GET['seq'] ?? 0), (int) ($seq_active['id_seq'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $id_classe_p = (int) post('id_classe');
    exiger_acces_classe($id_classe_p, $val_annee, 'ar');
    $id_mat_p    = (int) post('id_mat');
    $id_seq_p    = (int) post('id_seq');
    $agent       = utilisateur_connecte()['id'] ?? null;

    if ($id_classe_p && $id_mat_p && $id_seq_p && in_array($id_seq_p, array_map('intval', array_column($seqs_ouvertes, 'id_seq')), true)) {
        $eleves_ids = array_column(
            db_all(
                "SELECT e.id_eleve FROM eleve e JOIN inscrire i ON i.id_eleve=e.id_eleve
                 WHERE i.IDClasses=? AND i.val_annee=? AND e.statut='actif'",
                [$id_classe_p, $val_annee]
            ),
            'id_eleve'
        );
        $notes_eleves = array_column(
            db_all("SELECT id_eleve FROM composer_sequence_arabe WHERE id_mat=? AND classe=? AND id_seq=?",
                [$id_mat_p, $id_classe_p, $id_seq_p]),
            'id_eleve'
        );

        // post() ne gère que les champs scalaires — justifie[]/raison[] sont
        // des tableaux indexés par id_eleve, à lire directement sur $_POST
        // (voir le commentaire équivalent dans primaire/pages/notes/absence_justifiee.php,
        // bug réel trouvé en testant cette page-ci).
        $justifie_post = is_array($_POST['justifie'] ?? null) ? $_POST['justifie'] : [];
        $raison_post   = is_array($_POST['raison'] ?? null) ? $_POST['raison'] : [];
        $n_saved = 0;
        foreach ($eleves_ids as $eid) {
            $eid = (int) $eid;
            if (in_array($eid, $notes_eleves, true)) continue;

            $justifie = isset($justifie_post[$eid]) ? 1 : 0;
            $raison   = trim((string) ($raison_post[$eid] ?? ''));
            $raison   = $raison !== '' ? $raison : null;

            $deja = db_val("SELECT 1 FROM absence_justifiee_arabe WHERE id_eleve=? AND id_mat=? AND id_seq=?", [$eid, $id_mat_p, $id_seq_p]);
            if (!$justifie && $raison === null && !$deja) continue;

            db_exec(
                "INSERT INTO absence_justifiee_arabe (id_eleve, id_mat, id_seq, classe, justifie, raison, id_utilisateur)
                 VALUES (?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE justifie=VALUES(justifie), raison=VALUES(raison), id_utilisateur=VALUES(id_utilisateur)",
                [$eid, $id_mat_p, $id_seq_p, $id_classe_p, $justifie, $raison, $agent]
            );
            $n_saved++;
        }
        // La justification change la moyenne (zéro <-> matière ignorée) : recalcul.
        $id_trim_p = (int) db_val("SELECT id_trim FROM sequence WHERE id_seq=?", [$id_seq_p]);
        if ($n_saved && $id_trim_p) {
            recalculer_moyennes_trimestre_classe_arabe($id_classe_p, $id_trim_p, $val_annee);
            foreach ($eleves_ids as $eid) calculer_moyenne_annuelle_eleve_arabe((int) $eid, $id_classe_p, $val_annee);
        }
        flash_set('succes', "$n_saved absence(s) mise(s) à jour.");
    } else {
        flash_set('erreur', 'La séquence active a changé, veuillez réessayer.');
    }
    rediriger('primaire/pages/notes_arabe/absence_justifiee.php?classe=' . $id_classe_p . '&mat=' . $id_mat_p . '&seq=' . $id_seq_p);
}

// LEFT JOIN (pas INNER) — une classe sans élève inscrit reste visible dans
// le select (grisée, non sélectionnable) plutôt que silencieusement absente
// (confusion signalée le 21/08/2026).
// Enseignant restreint : seulement ses classes de piste ARABE.
$classes = filtrer_classes_visibles(db_all(
    "SELECT c.IDClasses, c.DesignationClasses, n.OrdreNiveau, COUNT(i.id_eleve) AS nb_eleves
     FROM classe c LEFT JOIN niveau n ON n.LibelleNiveau = c.Niveau
     LEFT JOIN inscrire i ON i.IDClasses = c.IDClasses AND i.val_annee = ?
     GROUP BY c.IDClasses, c.DesignationClasses, n.OrdreNiveau
     ORDER BY n.OrdreNiveau, c.DesignationClasses",
    [$val_annee]
), $val_annee, 'ar');

$id_classe_sel = (int) ($_GET['classe'] ?? 0);
exiger_acces_classe($id_classe_sel, $val_annee, 'ar');
$id_mat_sel    = (int) ($_GET['mat'] ?? 0);

$matieres = $id_classe_sel ? matieres_classe_arabe($id_classe_sel) : [];
$ids_mat_ok = array_column($matieres, 'id_mat');
if ($id_mat_sel && !in_array($id_mat_sel, $ids_mat_ok, true)) $id_mat_sel = 0;

$eleves = [];
if ($id_classe_sel && $id_mat_sel && $id_seq) {
    $eleves = db_all(
        "SELECT e.id_eleve, e.Nom_elv, e.Prenom_elv, e.Nom_arabe_elv, e.Mat_elv
         FROM eleve e
         JOIN inscrire i ON i.id_eleve=e.id_eleve
         LEFT JOIN composer_sequence_arabe cs ON cs.id_eleve=e.id_eleve AND cs.id_mat=? AND cs.classe=? AND cs.id_seq=?
         WHERE i.IDClasses=? AND i.val_annee=? AND e.statut='actif' AND cs.id_eleve IS NULL
         ORDER BY e.Nom_elv, e.Prenom_elv",
        [$id_mat_sel, $id_classe_sel, $id_seq, $id_classe_sel, $val_annee]
    );
    $justifs = db_all("SELECT id_eleve, justifie, raison FROM absence_justifiee_arabe WHERE id_mat=? AND id_seq=?", [$id_mat_sel, $id_seq]);
    $justifs_idx = [];
    foreach ($justifs as $j) $justifs_idx[(int) $j['id_eleve']] = $j;
    foreach ($eleves as &$e) {
        $j = $justifs_idx[(int) $e['id_eleve']] ?? null;
        $e['justifie'] = $j && (int) $j['justifie'] === 1;
        $e['raison']   = $j['raison'] ?? '';
    }
    unset($e);
}

$es_partiel = isset($_GET['partiel']);
if (!$es_partiel) {
    $titre_page = 'Notes justifiées';
    require_once __DIR__ . '/../../../noyau/layout/header.php';
} else {
    header('Content-Type: text/html; charset=utf-8');
}
?>

<div id="notes-justifiees-ar-zone">

<div class="page-titre d-flex align-items-center justify-content-between flex-wrap gap-2">
  <div>
    <h4><i class="bi bi-person-x me-1 text-primary"></i>Notes justifiées <span class="text-muted" style="font-size:.7em">(عربي)</span></h4>
    <div class="sub">Année <?= h($val_annee) ?> — justifie l'absence d'un élève lors de l'évaluation d'une matière</div>
  </div>
  <a href="<?= APP_URL ?>/primaire/pages/notes_arabe/index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Saisie des notes</a>
</div>

<?= flash_html() ?>

<div class="alert alert-light border py-2 mb-3" style="font-size:.8rem">
  <i class="bi bi-info-circle me-1"></i>
  Dès que la moitié de la classe a composé la matière, un élève sans note est <strong>absent : il reçoit zéro</strong> (« ABS » sur le bulletin).
  Une absence <strong>justifiée</strong> ici annule la matière pour lui (« ABJ », sans effet sur sa moyenne).
  Un élève déjà noté ne peut pas être justifié pour cette séquence.
</div>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" class="row g-2 align-items-end" data-ajax-nav-form>
      <div class="col-md-4">
        <label class="form-label">Classe</label>
        <select name="classe" class="form-select" data-ajax-nav-auto>
          <option value="">— Choisir —</option>
          <?php foreach ($classes as $c): $vide = (int) $c['nb_eleves'] === 0; ?>
            <option value="<?= $c['IDClasses'] ?>" <?= $id_classe_sel == $c['IDClasses'] ? 'selected' : '' ?> <?= $vide ? 'disabled' : '' ?>><?= h($c['DesignationClasses']) ?><?= $vide ? ' (aucun élève inscrit)' : '' ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-5">
        <label class="form-label">Matière</label>
        <select name="mat" class="form-select" data-ajax-nav-auto <?= $id_classe_sel ? '' : 'disabled' ?>>
          <option value="">— Choisir —</option>
          <?php // Matières regroupées par groupe (même liste que la saisie des notes arabes)
            $groupe_courant = null; foreach ($matieres as $m):
            if ($m['id_groupe'] !== $groupe_courant) {
                if ($groupe_courant !== null) echo '</optgroup>';
                $groupe_courant = $m['id_groupe'];
                echo '<optgroup label="' . h(mb_strtoupper($m['nom_groupe_fr'])) . '">';
            } ?>
            <option value="<?= $m['id_mat'] ?>" <?= $id_mat_sel == $m['id_mat'] ? 'selected' : '' ?>><?= h($m['matiere_fr']) ?><?= $m['matiere_ar'] ? ' — ' . h($m['matiere_ar']) : '' ?></option>
          <?php endforeach; if ($groupe_courant !== null) echo '</optgroup>'; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label mb-1 d-block">Séquence</label>
        <?php if (count($seqs_ouvertes) > 1): ?>
          <select name="seq" class="form-select" data-ajax-nav-auto>
            <?php foreach ($seqs_ouvertes as $s): ?>
              <option value="<?= $s['id_seq'] ?>" <?= $id_seq == $s['id_seq'] ? 'selected' : '' ?>>
                <?= h($s['libelle_trim'] . ' — ' . $s['libelle_seq']) ?><?= ($seq_active['id_seq'] ?? 0) == $s['id_seq'] ? ' ★' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        <?php elseif ($seq_active): ?>
          <span class="badge" style="background:#dbe4f5;color:#1a3c6b;font-size:.8rem;padding:7px 14px">
            <i class="bi bi-calendar3 me-1"></i><?= h($seq_active['libelle_trim'] . ' — ' . $seq_active['libelle_seq']) ?> (en cours)
          </span>
        <?php else: ?>
          <span class="text-danger" style="font-size:.8rem"><i class="bi bi-exclamation-triangle me-1"></i>Aucune séquence active</span>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<?php if (!$id_classe_sel || !$id_mat_sel || !$id_seq): ?>
  <div class="text-center py-5 text-muted">
    <i class="bi bi-arrow-up-circle" style="font-size:3rem;opacity:.2;display:block;margin-bottom:1rem"></i>
    Sélectionnez une classe et une matière.
  </div>
<?php elseif (empty($eleves)): ?>
  <div class="alert alert-light text-muted py-4 text-center">Tous les élèves de cette classe ont déjà une note pour cette matière/séquence.</div>
<?php else: ?>

<form method="post" data-ajax-post-form>
  <?= csrf_champ() ?>
  <input type="hidden" name="id_classe" value="<?= $id_classe_sel ?>">
  <input type="hidden" name="id_mat" value="<?= $id_mat_sel ?>">
  <input type="hidden" name="id_seq" value="<?= $id_seq ?>">

  <div class="card">
    <div class="card-header py-2 d-flex align-items-center justify-content-between flex-wrap gap-2" style="background:#f8faff">
      <span class="fw-semibold" style="font-size:.82rem"><i class="bi bi-people me-1"></i><?= count($eleves) ?> élève(s) sans note</span>
      <button type="submit" class="btn btn-sm btn-abz-primary"><i class="bi bi-save me-1"></i>Enregistrer</button>
    </div>
    <div class="table-responsive">
      <table class="table table-abz table-hover align-middle mb-0" style="font-size:.82rem">
        <thead>
          <tr>
            <th style="width:30px">N°</th>
            <th>Nom et Prénom</th>
            <th>الاسم بالعربية</th>
            <th style="width:120px">Statut</th>
            <th style="width:90px" class="text-center">Justifiée</th>
            <th>Raison</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($eleves as $i => $e): ?>
          <tr style="<?= $e['justifie'] ? 'background:#f4fff6' : '' ?>">
            <td class="text-muted"><?= $i + 1 ?></td>
            <td class="fw-semibold"><?= h(mb_strtoupper($e['Nom_elv'])) ?> <?= h($e['Prenom_elv'] ?? '') ?></td>
            <td dir="rtl" style="font-family:var(--font-arabe,inherit)"><?= h($e['Nom_arabe_elv'] ?: '—') ?></td>
            <td>
              <?php if ($e['justifie']): ?>
                <span class="badge" style="background:#dcfce7;color:#166534">Justifiée</span>
              <?php else: ?>
                <span class="badge" style="background:#fef3c7;color:#92400e">En attente</span>
              <?php endif; ?>
            </td>
            <td class="text-center">
              <input type="checkbox" class="form-check-input" name="justifie[<?= $e['id_eleve'] ?>]" value="1" <?= $e['justifie'] ? 'checked' : '' ?>>
            </td>
            <td>
              <input type="text" class="form-control form-control-sm" name="raison[<?= $e['id_eleve'] ?>]" maxlength="200"
                     value="<?= h($e['raison']) ?>" placeholder="Motif (maladie, deuil...)">
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</form>

<?php endif; ?>

</div><!-- /#notes-justifiees-ar-zone -->
<?php if ($es_partiel) exit; // rien de plus dans une réponse AJAX partielle. ?>

<?php
$ajax_zone_id = 'notes-justifiees-ar-zone'; // voir noyau/layout/footer.php — initAjaxZone() y est appelé
require_once __DIR__ . '/../../../noyau/layout/footer.php';
