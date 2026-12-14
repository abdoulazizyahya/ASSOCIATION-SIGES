<?php
// primaire/pages/notes_arabe/annulation_evaluation.php — Annulation d'évaluation
// de la PISTE ARABE (14/12/2026), pendant de primaire/pages/notes/annulation_evaluation.php
// (piste française) mais SÉPARÉE : annuler en arabe ne touche pas le français,
// et inversement (table evaluation_annulee_arabe, migration v73).
// Cas visés : arrivée en cours de trimestre, départ, maladie longue — l'élève
// n'est pas « absent » (zéro) mais n'a pas à être évalué : l'évaluation est
// ignorée pour lui (ni note, ni zéro, ni coefficient). Toutes les évaluations
// d'un trimestre annulées = trimestre annulé : ni moyenne, ni rang, trimestre
// hors moyenne annuelle (voir primaire/notes_apc_arabe.php::bilan_trimestre_eleve_arabe()).
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../noyau/connexion.php';
require_once __DIR__ . '/../../../noyau/fonctions.php';
require_once __DIR__ . '/../../notes_apc.php';
require_once __DIR__ . '/../../notes_apc_arabe.php';
exiger_role(['DIRECTEUR', 'SECRETAIRE']);  // comme la page française : l'écriture reste soumise à ecriture_module_permise
exiger_annee_active();

$annee     = get_annee_active();
$val_annee = $annee['val_annee'] ?? '';
$page      = 'primaire/pages/notes_arabe/annulation_evaluation.php';

/** Élèves actifs de la classe. */
function aa_eleves_classe(int $id_classe, string $val_annee): array {
    return array_map('intval', array_column(db_all(
        "SELECT e.id_eleve FROM eleve e JOIN inscrire i ON i.id_eleve=e.id_eleve
         WHERE i.IDClasses=? AND i.val_annee=? AND e.statut='actif'", [$id_classe, $val_annee]), 'id_eleve'));
}
function aa_annuler(int $eid, int $id_seq, int $id_classe, ?string $motif, $agent): void {
    db_exec("INSERT INTO evaluation_annulee_arabe (id_eleve, id_seq, classe, motif, id_utilisateur) VALUES (?,?,?,?,?)
             ON DUPLICATE KEY UPDATE classe=VALUES(classe), motif=VALUES(motif), id_utilisateur=VALUES(id_utilisateur)",
            [$eid, $id_seq, $id_classe, $motif, $agent]);
}
function aa_retablir(int $eid, int $id_seq): void {
    db_exec("DELETE FROM evaluation_annulee_arabe WHERE id_eleve=? AND id_seq=?", [$eid, $id_seq]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $action    = post('action');
    $id_classe = (int) post('id_classe');
    $id_seq    = (int) post('id_seq');
    $id_eleve  = (int) post('id_eleve');
    $motif     = trim(post('motif')) ?: null;
    $agent     = utilisateur_connecte()['id'] ?? null;
    exiger_acces_classe($id_classe, $val_annee, 'ar');

    $id_trim = (int) db_val("SELECT s.id_trim FROM sequence s JOIN trimestre t ON t.id_trim=s.id_trim
                             WHERE s.id_seq=? AND t.id_annee=?", [$id_seq, $val_annee]);
    $inscrits = $id_classe ? aa_eleves_classe($id_classe, $val_annee) : [];
    $retour   = $page . '?' . http_build_query(['classe' => $id_classe, 'trim' => $id_trim, 'seq' => $id_seq]);

    if (!$id_trim || !$inscrits || ($id_eleve && !in_array($id_eleve, $inscrits, true))) {
        flash_set('erreur', 'Classe, élève ou évaluation invalide.');
        rediriger($retour);
    }
    $msg = '';
    if ($action === 'annuler_un' && $id_eleve) {
        aa_annuler($id_eleve, $id_seq, $id_classe, $motif, $agent);
        $msg = 'Évaluation annulée pour cet élève (piste arabe).';
    } elseif ($action === 'annuler_trim' && $id_eleve) {
        foreach (sequences_du_trimestre($id_trim) as $s) aa_annuler($id_eleve, (int) $s, $id_classe, $motif, $agent);
        $msg = 'Trimestre annulé pour cet élève (piste arabe) : ni moyenne, ni rang.';
    } elseif ($action === 'retablir_un' && $id_eleve) {
        aa_retablir($id_eleve, $id_seq);
        $msg = 'Évaluation rétablie pour cet élève.';
    } elseif ($action === 'retablir_trim' && $id_eleve) {
        foreach (sequences_du_trimestre($id_trim) as $s) aa_retablir($id_eleve, (int) $s);
        $msg = 'Trimestre rétabli pour cet élève.';
    } elseif ($action === 'annuler_classe') {
        foreach ($inscrits as $eid) aa_annuler($eid, $id_seq, $id_classe, $motif, $agent);
        $msg = count($inscrits) . ' élève(s) — évaluation annulée pour toute la classe.';
    } elseif ($action === 'retablir_classe') {
        foreach ($inscrits as $eid) aa_retablir($eid, $id_seq);
        $msg = 'Évaluation rétablie pour toute la classe.';
    }
    if ($msg !== '') {
        // Moyennes en cache (séquence, trimestre, année) recalculées.
        recalculer_moyennes_trimestre_classe_arabe($id_classe, $id_trim, $val_annee);
        foreach ($inscrits as $eid) calculer_moyenne_annuelle_eleve_arabe($eid, $id_classe, $val_annee);
        flash_set('succes', $msg);
    }
    rediriger($retour);
}

$classes = filtrer_classes_visibles(db_all(
    "SELECT c.IDClasses, c.DesignationClasses, n.OrdreNiveau
     FROM classe c LEFT JOIN niveau n ON n.LibelleNiveau = c.Niveau
     ORDER BY n.OrdreNiveau, c.DesignationClasses"
), $val_annee, 'ar');
$trimestres = db_all("SELECT id_trim, libelle_trim FROM trimestre WHERE id_annee=? ORDER BY id_trim", [$val_annee]);

$id_classe_sel = (int) ($_GET['classe'] ?? 0);
exiger_acces_classe($id_classe_sel, $val_annee, 'ar');
$id_trim_sel = (int) ($_GET['trim'] ?? 0);
$id_seq_sel  = (int) ($_GET['seq'] ?? 0);
$seqs_info   = $id_trim_sel ? db_all("SELECT id_seq, libelle_seq FROM sequence WHERE id_trim=? ORDER BY id_seq", [$id_trim_sel]) : [];
$ids_seqs    = array_map('intval', array_column($seqs_info, 'id_seq'));
if (!in_array($id_seq_sel, $ids_seqs, true)) $id_seq_sel = $ids_seqs[0] ?? 0;

// Élèves : ceux qui ont composé moins de la moitié des matières à cette
// évaluation (même filtre que la page française) + ceux déjà annulés.
$eleves = []; $nb_mat = 0;
if ($id_classe_sel && $id_seq_sel) {
    $nb_mat = count(matieres_classe_arabe($id_classe_sel));
    $annules = [];
    foreach (db_all("SELECT a.id_eleve, a.id_seq, a.motif, a.annule_le, u.login_user AS annule_par
                     FROM evaluation_annulee_arabe a LEFT JOIN user u ON u.id_user = a.id_utilisateur
                     WHERE a.classe = ? AND a.id_seq IN (" . implode(',', $ids_seqs) . ")", [$id_classe_sel]) as $a) {
        $annules[(int) $a['id_eleve']][(int) $a['id_seq']] = $a;
    }
    foreach (db_all(
        "SELECT e.id_eleve, e.Nom_elv, e.Prenom_elv, e.Mat_elv,
                (SELECT COUNT(DISTINCT c.id_mat) FROM composer_sequence_arabe c
                 WHERE c.id_eleve = e.id_eleve AND c.classe = ? AND c.id_seq = ?
                   AND (c.note_orale IS NOT NULL OR c.note_ecrite IS NOT NULL OR c.note_pratique IS NOT NULL)) AS nb_composees
         FROM eleve e JOIN inscrire i ON i.id_eleve = e.id_eleve
         WHERE i.IDClasses = ? AND i.val_annee = ? AND e.statut = 'actif'
         ORDER BY e.Nom_elv, e.Prenom_elv",
        [$id_classe_sel, $id_seq_sel, $id_classe_sel, $val_annee]) as $e) {
        $eid = (int) $e['id_eleve'];
        $e['annule'] = $annules[$eid][$id_seq_sel] ?? null;
        $e['trim_annule'] = $ids_seqs && count($annules[$eid] ?? []) === count($ids_seqs);
        if ($e['annule'] || (int) $e['nb_composees'] * 2 < $nb_mat) $eleves[] = $e;
    }
}

// Alerte (toutes classes) : élèves sans AUCUNE note arabe au trimestre choisi
// alors que leur classe en a, et trimestre pas annulé pour eux.
$alerte = [];
$trim_alerte = $id_trim_sel ?: (int) ($trimestres[0]['id_trim'] ?? 0);
if ($trim_alerte) {
    $seqs_a = implode(',', array_map('intval', sequences_du_trimestre($trim_alerte)) ?: [0]);
    $nb_seqs_a = count(sequences_du_trimestre($trim_alerte));
    $note_de = fn(string $e, string $cl) => "SELECT 1 FROM composer_sequence_arabe c WHERE c.id_eleve = $e AND c.classe = $cl AND c.id_seq IN ($seqs_a)
                                            AND (c.note_orale IS NOT NULL OR c.note_ecrite IS NOT NULL OR c.note_pratique IS NOT NULL)";
    $alerte = filtrer_classes_visibles(db_all(
        "SELECT cl.IDClasses, cl.DesignationClasses, e.Nom_elv, e.Prenom_elv
         FROM eleve e JOIN inscrire i ON i.id_eleve = e.id_eleve AND i.val_annee = ?
         JOIN classe cl ON cl.IDClasses = i.IDClasses
         WHERE e.statut = 'actif'
           AND (SELECT COUNT(*) FROM evaluation_annulee_arabe a WHERE a.id_eleve = e.id_eleve AND a.id_seq IN ($seqs_a)) < ?
           AND NOT EXISTS (" . $note_de('e.id_eleve', 'i.IDClasses') . ")
           -- classe « évaluée » : au moins la moitié de ses élèves ont déjà des notes
           AND (SELECT 2 * SUM(EXISTS (" . $note_de('i2.id_eleve', 'i2.IDClasses') . ")) - COUNT(*) FROM inscrire i2
                JOIN eleve e2 ON e2.id_eleve = i2.id_eleve AND e2.statut = 'actif'
                WHERE i2.IDClasses = i.IDClasses AND i2.val_annee = i.val_annee) >= 0
         ORDER BY cl.DesignationClasses, e.Nom_elv, e.Prenom_elv", [$val_annee, $nb_seqs_a]), $val_annee, 'ar');
}

$titre_page = 'Annulation d\'évaluation (arabe)';
require_once __DIR__ . '/../../../noyau/layout/header.php';
?>

<div class="page-titre">
  <div>
    <h4><i class="bi bi-calendar-x me-1 text-primary"></i>Annulation d'évaluation — piste arabe</h4>
    <div class="sub">Année <?= h($val_annee) ?> — séparée de l'annulation de la piste française</div>
  </div>
  <a href="<?= APP_URL ?>/primaire/pages/notes_arabe/index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Saisie des notes</a>
</div>
<?= flash_html() ?>

<div class="alert alert-light border py-2 mb-3" style="font-size:.8rem">
  <i class="bi bi-info-circle me-1"></i>
  Pour un élève <strong>arrivé en cours de trimestre, parti ou malade longtemps</strong>. Une évaluation annulée est ignorée pour lui :
  ni note, ni zéro, ni coefficient. <strong>Annuler le trimestre</strong> (toutes ses évaluations) : ni moyenne, ni rang, et le trimestre
  ne compte pas dans sa moyenne annuelle. Pour une simple absence excusée à une matière, utilisez plutôt <em>Notes justifiées</em>.
  Sont listés les élèves qui ont composé <strong>moins de la moitié des matières</strong> à l'évaluation choisie, et ceux déjà annulés.
</div>

<?php if ($alerte): ?>
<div class="alert alert-warning py-2 mb-3" style="font-size:.82rem">
  <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle me-1"></i><?= count($alerte) ?> élève(s) sans aucune note arabe au
    <?= h(array_column($trimestres, 'libelle_trim', 'id_trim')[$trim_alerte] ?? 'trimestre') ?> (au moins la moitié de leur classe a déjà des notes) — zéro partout tant que rien n'est décidé :</div>
  <?php $par_classe = []; foreach ($alerte as $a) $par_classe[(int) $a['IDClasses']][] = $a; ?>
  <?php foreach ($par_classe as $cid => $liste): ?>
    <div><a href="?<?= h(http_build_query(['classe' => $cid, 'trim' => $trim_alerte])) ?>" class="fw-semibold"><?= h($liste[0]['DesignationClasses']) ?></a> :
      <?= h(implode(', ', array_map(fn($a) => mb_strtoupper($a['Nom_elv']) . ' ' . $a['Prenom_elv'], $liste))) ?></div>
  <?php endforeach; ?>
  <div class="text-muted mt-1" style="font-size:.75rem">Arrivé tard ou parti : annuler le trimestre. Malade : Notes justifiées. A quitté l'école : passer l'élève inactif.</div>
</div>
<?php endif; ?>

<div class="card mb-3"><div class="card-body py-2">
  <form method="get" class="row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label">Classe</label>
      <select name="classe" class="form-select" onchange="this.form.submit()">
        <option value="">— Choisir —</option>
        <?php foreach ($classes as $c): ?>
          <option value="<?= $c['IDClasses'] ?>" <?= $id_classe_sel == $c['IDClasses'] ? 'selected' : '' ?>><?= h($c['DesignationClasses']) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="col-md-4"><label class="form-label">Trimestre</label>
      <select name="trim" class="form-select" onchange="this.form.submit()">
        <option value="">— Choisir —</option>
        <?php foreach ($trimestres as $t): ?>
          <option value="<?= $t['id_trim'] ?>" <?= $id_trim_sel == $t['id_trim'] ? 'selected' : '' ?>><?= h($t['libelle_trim']) ?></option>
        <?php endforeach; ?>
      </select></div>
    <?php if ($seqs_info): ?>
    <div class="col-md-4"><label class="form-label">Évaluation</label>
      <select name="seq" class="form-select" onchange="this.form.submit()">
        <?php foreach ($seqs_info as $s): ?>
          <option value="<?= $s['id_seq'] ?>" <?= $id_seq_sel == $s['id_seq'] ? 'selected' : '' ?>><?= h($s['libelle_seq']) ?></option>
        <?php endforeach; ?>
      </select></div>
    <?php endif; ?>
  </form>
</div></div>

<?php if ($id_classe_sel && $id_seq_sel): ?>
<div class="card mb-3">
  <div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap gap-2" style="background:#f8faff">
    <span class="fw-semibold" style="font-size:.82rem"><i class="bi bi-people me-1"></i>Toute la classe (évaluation non organisée)</span>
    <div class="d-flex gap-2">
      <form method="post" class="d-flex gap-1" onsubmit="return confirm('Annuler cette évaluation pour TOUS les élèves de la classe (piste arabe) ?')">
        <?= csrf_champ() ?>
        <input type="hidden" name="action" value="annuler_classe"><input type="hidden" name="id_classe" value="<?= $id_classe_sel ?>"><input type="hidden" name="id_seq" value="<?= $id_seq_sel ?>">
        <input type="text" name="motif" class="form-control form-control-sm" placeholder="Motif (optionnel)" style="width:200px">
        <button class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle me-1"></i>Annuler pour la classe</button>
      </form>
      <form method="post" onsubmit="return confirm('Rétablir cette évaluation pour TOUS les élèves de la classe ?')">
        <?= csrf_champ() ?>
        <input type="hidden" name="action" value="retablir_classe"><input type="hidden" name="id_classe" value="<?= $id_classe_sel ?>"><input type="hidden" name="id_seq" value="<?= $id_seq_sel ?>">
        <button class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise me-1"></i>Tout rétablir</button>
      </form>
    </div>
  </div>
</div>

<?php if ($eleves): ?>
<div class="card">
  <div class="table-responsive">
    <table class="table table-abz table-hover align-middle mb-0" style="font-size:.82rem">
      <thead><tr><th>Élève</th><th>Matricule</th><th>Matières composées</th><th>Statut</th><th>Motif / par</th><th class="text-end">Action</th></tr></thead>
      <tbody>
      <?php foreach ($eleves as $e): $eid = (int) $e['id_eleve']; $a = $e['annule']; ?>
        <tr>
          <td class="fw-semibold"><?= h(mb_strtoupper($e['Nom_elv']) . ' ' . ($e['Prenom_elv'] ?? '')) ?></td>
          <td><?= h($e['Mat_elv']) ?></td>
          <td><?= (int) $e['nb_composees'] ?> / <?= $nb_mat ?></td>
          <td>
            <?php if ($e['trim_annule']): ?><span class="badge" style="background:#fee2e2;color:#991b1b">Trimestre annulé</span>
            <?php elseif ($a): ?><span class="badge" style="background:#fee2e2;color:#991b1b">Évaluation annulée</span>
            <?php elseif ((int) $e['nb_composees'] === 0): ?><span class="badge" style="background:#fef3c7;color:#92400e">Aucune note</span>
            <?php else: ?><span class="badge" style="background:#e0e7ff;color:#3730a3">Moins de la moitié</span><?php endif; ?>
          </td>
          <td style="font-size:.75rem;color:#6b7280"><?php if ($a): ?><?= h($a['motif'] ?: '—') ?><?= $a['annule_par'] ? ' — ' . h($a['annule_par']) : '' ?><div><?= h(date_fr($a['annule_le'])) ?></div><?php endif; ?></td>
          <td class="text-end text-nowrap">
            <form method="post" class="d-inline-flex gap-1 align-items-center">
              <?= csrf_champ() ?>
              <input type="hidden" name="id_classe" value="<?= $id_classe_sel ?>"><input type="hidden" name="id_seq" value="<?= $id_seq_sel ?>"><input type="hidden" name="id_eleve" value="<?= $eid ?>">
              <?php if (!$a): ?>
                <input type="text" name="motif" class="form-control form-control-sm" placeholder="Motif" style="width:130px">
                <button name="action" value="annuler_un" class="btn btn-sm btn-light text-danger" style="padding:2px 8px">Annuler l'évaluation</button>
              <?php else: ?>
                <button name="action" value="retablir_un" class="btn btn-sm btn-light text-success" style="padding:2px 8px">Rétablir l'évaluation</button>
              <?php endif; ?>
              <?php if (!$e['trim_annule']): ?>
                <button name="action" value="annuler_trim" class="btn btn-sm btn-light text-danger" style="padding:2px 8px"
                        onclick="return confirm('Annuler TOUT le trimestre pour cet élève (piste arabe) ?')">Annuler le trimestre</button>
              <?php else: ?>
                <button name="action" value="retablir_trim" class="btn btn-sm btn-light text-success" style="padding:2px 8px">Rétablir le trimestre</button>
              <?php endif; ?>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php else: ?>
  <div class="alert alert-light text-muted py-4 text-center">Tous les élèves ont composé au moins la moitié des matières à cette évaluation.</div>
<?php endif; ?>
<?php else: ?>
  <div class="alert alert-light text-muted py-4 text-center">Sélectionnez une classe, un trimestre puis une évaluation.</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../../noyau/layout/footer.php'; ?>
