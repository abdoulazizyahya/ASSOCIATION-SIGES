<?php
// secondaire/commun/pages/annulation_trimestre/_page.php — Annulation de
// TRIMESTRE pour un élève (14/12/2026). Une page par piste, chacune avec sa
// propre table : annuler en français ne touche pas l'arabe, et inversement.
//   piste française : index.php           -> trimestre_annulation (Règle 4 de
//                     pv_moy_generale_comp(), déjà lue par tous les bulletins)
//   piste arabe     : ../arabe/annulation_trimestre.php -> trimestre_annulation_arabe
//                     (migration v53, lue par ar_resultats_trimestre())
// Pour un élève arrivé en cours de trimestre, parti ou malade longtemps :
// ni moyenne, ni rang ce trimestre, et le trimestre ne compte pas dans sa
// moyenne annuelle. Une simple absence à un devoir se règle ailleurs
// (zéro automatique, ou absence justifiée).
// À inclure après avoir défini $AT_PISTE = 'fr' | 'ar'.
require_once __DIR__ . '/../../../../config/config.php';
require_once __DIR__ . '/../../../../noyau/connexion.php';
require_once __DIR__ . '/../../../../noyau/fonctions.php';
exiger_role(['ADMIN', 'PROVISEUR', 'FONDATEUR', 'CENSEUR']);

$arabe    = ($AT_PISTE ?? 'fr') === 'ar';
$table    = $arabe ? 'trimestre_annulation_arabe' : 'trimestre_annulation';
$page     = $arabe ? 'secondaire/commun/pages/arabe/annulation_trimestre.php' : 'secondaire/commun/pages/annulation_trimestre/index.php';
$annee    = get_annee_active();
$id_annee = (int) ($annee['id'] ?? 0);

$classes = db_all(
    "SELECT c.id, c.designation FROM classe c LEFT JOIN niveau n ON n.code_niveau = c.code_niveau
     WHERE c.archivee = 0" . ($arabe ? " AND EXISTS (SELECT 1 FROM discipline_arabe d WHERE d.id_classe = c.id)" : '') . "
     ORDER BY n.ordre_niveau + 0, c.ordre, c.designation");
$ids_classes = array_map('intval', array_column($classes, 'id'));
$trimestres  = db_all("SELECT id, libelle FROM trimestre WHERE id_annee=? ORDER BY ordre", [$id_annee]);
$ids_trims   = array_map('intval', array_column($trimestres, 'id'));

/** Élèves actifs inscrits dans la classe cette année : [id]. */
function at_inscrits(int $id_classe, int $id_annee): array {
    return array_map('intval', array_column(db_all(
        "SELECT e.id FROM eleve e JOIN inscription i ON i.id_eleve = e.id AND i.id_classe = ? AND i.id_annee = ?
         WHERE e.statut = 'actif'", [$id_classe, $id_annee]), 'id'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $id_classe = (int) post('id_classe');
    $id_trim   = (int) post('id_trim');
    $id_eleve  = (int) post('id_eleve');
    $motif     = trim((string) post('motif'));
    $retour    = $page . '?' . http_build_query(['classe' => $id_classe, 'trim' => $id_trim]);
    if (!in_array($id_classe, $ids_classes, true) || !in_array($id_trim, $ids_trims, true)
        || !in_array($id_eleve, at_inscrits($id_classe, $id_annee), true)) {
        flash_set('erreur', 'Classe, trimestre ou élève invalide.');
        rediriger($retour);
    }
    if (post('action') === 'annuler') {
        db_exec("INSERT INTO `$table` (id_eleve, id_trim, motif, id_utilisateur, date_creation) VALUES (?,?,?,?,NOW())
                 ON DUPLICATE KEY UPDATE motif=VALUES(motif), id_utilisateur=VALUES(id_utilisateur), date_creation=VALUES(date_creation)",
                [$id_eleve, $id_trim, $motif !== '' ? $motif : null, (utilisateur_connecte()['id'] ?? null) ?: null]);
        flash_set('succes', 'Trimestre annulé pour cet élève (piste ' . ($arabe ? 'arabe' : 'française') . ').');
    } elseif (post('action') === 'retablir') {
        db_exec("DELETE FROM `$table` WHERE id_eleve=? AND id_trim=?", [$id_eleve, $id_trim]);
        flash_set('succes', 'Trimestre rétabli pour cet élève.');
    }
    rediriger($retour);
}

$id_classe = (int) ($_GET['classe'] ?? 0);
if (!in_array($id_classe, $ids_classes, true)) $id_classe = 0;
$id_trim = (int) ($_GET['trim'] ?? 0);
if (!in_array($id_trim, $ids_trims, true)) $id_trim = (int) (get_trimestre_actif()['id'] ?? ($ids_trims[0] ?? 0));
if (!in_array($id_trim, $ids_trims, true)) $id_trim = $ids_trims[0] ?? 0;

// Élèves de la classe + nombre de notes saisies ce trimestre (repère : un
// élève sans aucune note est le cas typique d'une arrivée tardive ou d'un départ).
$eleves = [];
if ($id_classe && $id_trim) {
    $seqs = array_map('intval', array_column(db_all("SELECT id FROM sequence WHERE id_trim=?", [$id_trim]), 'id')) ?: [0];
    $in_s = implode(',', $seqs);
    $sql_notes = $arabe
        ? "(SELECT COUNT(*) FROM note_arabe n WHERE n.id_eleve = e.id AND n.id_seq IN ($in_s) AND n.valeur IS NOT NULL)"
        : "(SELECT COUNT(*) FROM note n WHERE n.id_eleve = e.id AND n.valeur IS NOT NULL
             AND (n.id_seq IN ($in_s) OR n.id_competence IN (SELECT c.id FROM competence c WHERE c.id_trim = ?)))";
    $params = $arabe ? [$id_trim, $id_classe, $id_annee] : [$id_trim, $id_trim, $id_classe, $id_annee];
    $eleves = db_all(
        "SELECT e.id, e.matricule, e.nom, e.prenom, $sql_notes AS nb_notes,
                a.motif, a.date_creation, u.login AS annule_par, (a.id_eleve IS NOT NULL) AS annule
         FROM eleve e
         JOIN inscription i ON i.id_eleve = e.id
         LEFT JOIN `$table` a ON a.id_eleve = e.id AND a.id_trim = ?
         LEFT JOIN utilisateur u ON u.id = a.id_utilisateur
         WHERE i.id_classe = ? AND i.id_annee = ? AND e.statut = 'actif'
         ORDER BY annule DESC, nb_notes ASC, e.nom, e.prenom", $params);
}

// Alerte (toutes classes) : élèves SANS AUCUNE NOTE ce trimestre alors que
// leur classe a déjà des notes, et trimestre pas annulé — à vérifier par la
// direction : arrivée tardive ou départ (annuler), maladie (justifier), ou
// abandon (passer l'élève inactif). Sinon il reçoit zéro partout.
$alerte = [];
if ($id_trim) {
    $seqs_a = array_map('intval', array_column(db_all("SELECT id FROM sequence WHERE id_trim=?", [$id_trim]), 'id')) ?: [0];
    $in_a = implode(',', $seqs_a);
    $note_de = fn(string $alias) => $arabe
        ? "SELECT 1 FROM note_arabe n WHERE n.id_eleve = $alias.id AND n.id_seq IN ($in_a) AND n.valeur IS NOT NULL"
        : "SELECT 1 FROM note n WHERE n.id_eleve = $alias.id AND n.valeur IS NOT NULL
             AND (n.id_seq IN ($in_a) OR n.id_competence IN (SELECT c.id FROM competence c WHERE c.id_trim = $id_trim))";
    $alerte = db_all(
        "SELECT cl.id AS id_classe, cl.designation, e.nom, e.prenom
         FROM eleve e
         JOIN inscription i ON i.id_eleve = e.id AND i.id_annee = ?
         JOIN classe cl ON cl.id = i.id_classe AND cl.archivee = 0
         WHERE e.statut = 'actif'
           AND NOT EXISTS (SELECT 1 FROM `$table` a WHERE a.id_eleve = e.id AND a.id_trim = ?)
           AND NOT EXISTS (" . $note_de('e') . ")
           -- classe « évaluée » : au moins la moitié de ses élèves ont déjà des notes
           AND (SELECT 2 * SUM(EXISTS (" . $note_de('e2') . ")) - COUNT(*) FROM inscription i2 JOIN eleve e2 ON e2.id = i2.id_eleve AND e2.statut = 'actif'
                WHERE i2.id_classe = i.id_classe AND i2.id_annee = i.id_annee) >= 0" .
         ($arabe ? " AND EXISTS (SELECT 1 FROM discipline_arabe d WHERE d.id_classe = cl.id)" : '') . "
         ORDER BY cl.ordre, cl.designation, e.nom, e.prenom", [$id_annee, $id_trim]);
}

$titre_page = 'Annulation de trimestre' . ($arabe ? ' (arabe)' : '');
require_once __DIR__ . '/../../../../noyau/layout/header.php';
?>
<div class="page-titre">
  <div>
    <h4><i class="bi bi-calendar-x me-1 text-primary"></i>Annulation de trimestre — piste <?= $arabe ? 'arabe' : 'française' ?></h4>
    <div class="sub">Séparée de la piste <?= $arabe ? 'française' : 'arabe' ?> : chaque piste s'annule à part</div>
  </div>
</div>
<?= flash_html() ?>

<div class="alert alert-light border py-2 mb-3" style="font-size:.8rem">
  <i class="bi bi-info-circle me-1"></i>
  Pour un élève <strong>arrivé en cours de trimestre, parti ou malade longtemps</strong> : ni moyenne, ni rang ce trimestre
  (« Annulé » sur le bulletin), et le trimestre ne compte pas dans sa moyenne annuelle.
  Une absence à un devoir ne s'annule pas ici : elle vaut <strong>zéro</strong>, sauf absence justifiée
  (<?= $arabe ? 'Saisie des notes, case « Abs. justifiée »' : 'Absences aux évaluations' ?>).
  Les élèves sans aucune note sont listés en premier.
</div>

<?php if ($alerte): ?>
<div class="alert alert-warning py-2 mb-3" style="font-size:.82rem">
  <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle me-1"></i><?= count($alerte) ?> élève(s) sans aucune note ce trimestre
    (au moins la moitié de leur classe a déjà des notes) — ils reçoivent zéro partout tant que rien n'est décidé :</div>
  <?php $par_classe = []; foreach ($alerte as $a) $par_classe[(int) $a['id_classe']][] = $a; ?>
  <?php foreach ($par_classe as $cid => $liste): ?>
    <div><a href="<?= APP_URL ?>/<?= $page ?>?<?= h(http_build_query(['classe' => $cid, 'trim' => $id_trim])) ?>" class="fw-semibold"><?= h($liste[0]['designation']) ?></a> :
      <?= h(implode(', ', array_map(fn($a) => mb_strtoupper($a['nom']) . ' ' . $a['prenom'], $liste))) ?></div>
  <?php endforeach; ?>
  <div class="text-muted mt-1" style="font-size:.75rem">Arrivé tard ou parti : annuler le trimestre. Malade : justifier les absences. A quitté l'école : passer l'élève inactif dans sa fiche.</div>
</div>
<?php endif; ?>

<div class="card mb-3"><div class="card-body py-2">
  <form method="get" class="row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label fw-semibold">Classe</label>
      <select name="classe" class="form-select" onchange="this.form.submit()">
        <option value="">— Choisir —</option>
        <?php foreach ($classes as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= (int) $c['id'] === $id_classe ? 'selected' : '' ?>><?= h($c['designation']) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="col-md-3"><label class="form-label fw-semibold">Trimestre</label>
      <select name="trim" class="form-select" onchange="this.form.submit()">
        <?php foreach ($trimestres as $t): ?>
          <option value="<?= (int) $t['id'] ?>" <?= (int) $t['id'] === $id_trim ? 'selected' : '' ?>><?= h($t['libelle']) ?></option>
        <?php endforeach; ?>
      </select></div>
  </form>
</div></div>

<?php if ($id_classe && $eleves): ?>
<div class="card">
  <div class="table-responsive">
    <table class="table table-abz table-hover align-middle mb-0" style="font-size:.82rem">
      <thead><tr><th>Élève</th><th>Matricule</th><th class="text-center">Notes ce trimestre</th><th>Statut</th><th>Motif / par</th><th class="text-end">Action</th></tr></thead>
      <tbody>
      <?php foreach ($eleves as $e): ?>
        <tr>
          <td class="fw-semibold"><?= h(mb_strtoupper($e['nom']) . ' ' . ($e['prenom'] ?? '')) ?></td>
          <td class="text-muted"><?= h($e['matricule'] ?: '—') ?></td>
          <td class="text-center"><?= (int) $e['nb_notes'] ?: '<span class="badge bg-warning text-dark">Aucune</span>' ?></td>
          <td><?= $e['annule'] ? '<span class="badge" style="background:#fee2e2;color:#991b1b">Trimestre annulé</span>' : '<span class="badge" style="background:#dcfce7;color:#166534">Normal</span>' ?></td>
          <td style="font-size:.75rem;color:#6b7280"><?php if ($e['annule']): ?><?= h($e['motif'] ?: '—') ?><?= $e['annule_par'] ? ' — ' . h($e['annule_par']) : '' ?><div><?= h(date_fr($e['date_creation'])) ?></div><?php endif; ?></td>
          <td class="text-end text-nowrap">
            <form method="post" class="d-inline-flex gap-1">
              <?= csrf_champ() ?>
              <input type="hidden" name="id_classe" value="<?= $id_classe ?>"><input type="hidden" name="id_trim" value="<?= $id_trim ?>"><input type="hidden" name="id_eleve" value="<?= (int) $e['id'] ?>">
              <?php if ($e['annule']): ?>
                <button name="action" value="retablir" class="btn btn-sm btn-light text-success" style="padding:2px 8px"><i class="bi bi-arrow-counterclockwise me-1"></i>Rétablir</button>
              <?php else: ?>
                <input type="text" name="motif" class="form-control form-control-sm" placeholder="Motif (ex. arrivé le 15/01)" style="width:190px">
                <button name="action" value="annuler" class="btn btn-sm btn-light text-danger" style="padding:2px 8px"
                        onclick="return confirm('Annuler ce trimestre pour cet élève ?')"><i class="bi bi-x-circle me-1"></i>Annuler</button>
              <?php endif; ?>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php elseif ($id_classe): ?>
  <div class="alert alert-info py-2">Aucun élève actif dans cette classe.</div>
<?php else: ?>
  <div class="alert alert-light text-muted py-4 text-center">Sélectionnez une classe.</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../../../noyau/layout/footer.php'; ?>
