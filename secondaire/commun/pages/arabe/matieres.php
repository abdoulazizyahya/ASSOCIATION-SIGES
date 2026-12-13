<?php
// secondaire/commun/pages/arabe/matieres.php — Pédagogie → Arabe → Matières &
// coefficients (piste arabe du secondaire, migration v51, 13/12/2026).
// Équivalent secondaire de primaire/pages/matieres_arabe/liste.php : groupes
// (GROUPE A, B, C…), matières aux intitulés français / arabe, matières et
// coefficients de chaque classe, enseignant(e) de chaque matière, appellation
// arabe des niveaux (6e → الفصل الأول الإعدادي…). Tables dédiées
// (groupe_matiere_arabe, matiere_arabe, discipline_arabe, dispenser_arabe) :
// la piste française (Matières, Affectations) n'est jamais touchée.
require_once __DIR__ . '/../../../../config/config.php';
require_once __DIR__ . '/../../../../noyau/connexion.php';
require_once __DIR__ . '/../../../../noyau/fonctions.php';
exiger_role(['ADMIN', 'PROVISEUR', 'FONDATEUR', 'CENSEUR']);

if (!sec_piste_arabe()) {
    flash_set('erreur', "La piste arabe n'est pas ouverte : choisissez une langue d'enseignement avec l'arabe dans Paramètres → Configurations.");
    rediriger('noyau/dashboard.php');
}

$annee     = get_annee_active();
$id_annee  = (int) ($annee['id'] ?? 0);
$onglet    = $_GET['onglet'] ?? 'groupes';
if (!in_array($onglet, ['classes', 'matieres', 'groupes', 'affectations', 'niveaux'], true)) $onglet = 'groupes';
$page      = 'secondaire/commun/pages/arabe/matieres.php';

$classes = db_all(
    "SELECT c.id, c.designation, c.code_niveau, n.libelle_ar, n.ordre_niveau
       FROM classe c LEFT JOIN niveau n ON n.code_niveau = c.code_niveau
      WHERE c.archivee = 0 ORDER BY n.ordre_niveau + 0, c.ordre, c.designation");
$ids_classes = array_map('intval', array_column($classes, 'id'));
$id_classe   = (int) ($_GET['classe'] ?? ($classes[0]['id'] ?? 0));
if (!in_array($id_classe, $ids_classes, true)) $id_classe = (int) ($classes[0]['id'] ?? 0);

/** Nombre décimal d'un champ (« 2,5 » accepté), borné. */
function ar_entier(string $v, int $min, int $max): int {
    return max($min, min($max, (int) round((float) str_replace(',', '.', $v))));
}

// ══════════════════════════════════════════════════════════════════════
//  Enregistrements
// ══════════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $action = post('action');
    $retour = $page . '?onglet=' . urlencode($onglet) . ($id_classe ? '&classe=' . $id_classe : '');

    // ── Groupes ──────────────────────────────────────────────────────
    if ($action === 'groupe_save') {
        $id = (int) post('id');
        $fr = post('libelle_fr'); $ar = post('libelle_ar'); $ordre = ar_entier(post('ordre', '1'), 0, 999);
        if ($fr === '') { flash_set('erreur', 'Le libellé français du groupe est obligatoire.'); rediriger($retour); }
        if ($id) db_exec("UPDATE groupe_matiere_arabe SET libelle_fr=?, libelle_ar=?, ordre=? WHERE id=?", [$fr, $ar ?: null, $ordre, $id]);
        else     db_exec("INSERT INTO groupe_matiere_arabe (libelle_fr, libelle_ar, ordre) VALUES (?,?,?)", [$fr, $ar ?: null, $ordre]);
        flash_set('succes', 'Groupe enregistré.');
        rediriger($retour);
    }
    if ($action === 'groupe_supprimer') {
        db_exec("DELETE FROM groupe_matiere_arabe WHERE id=?", [(int) post('id')]);   // matières : groupe remis à vide
        flash_set('succes', 'Groupe supprimé (ses matières restent, sans groupe).');
        rediriger($retour);
    }

    // ── Matières ─────────────────────────────────────────────────────
    if ($action === 'matiere_save') {
        $id = (int) post('id');
        $fr = post('libelle_fr'); $ar = post('libelle_ar'); $code = mb_strtoupper(post('code'));
        $grp = (int) post('id_groupe') ?: null;
        $coef = ar_entier(post('coef_defaut', '1'), 1, 20);
        $ordre = ar_entier(post('ordre', '1'), 0, 999);
        $actif = post('actif', '1') === '1' ? 1 : 0;
        if ($fr === '') { flash_set('erreur', "L'intitulé français de la matière est obligatoire."); rediriger($retour); }
        if ($id) {
            db_exec("UPDATE matiere_arabe SET code=?, libelle_fr=?, libelle_ar=?, id_groupe=?, coef_defaut=?, ordre=?, actif=? WHERE id=?",
                    [$code ?: null, $fr, $ar ?: null, $grp, $coef, $ordre, $actif, $id]);
        } else {
            db_exec("INSERT INTO matiere_arabe (code, libelle_fr, libelle_ar, id_groupe, coef_defaut, ordre, actif) VALUES (?,?,?,?,?,?,?)",
                    [$code ?: null, $fr, $ar ?: null, $grp, $coef, $ordre, $actif]);
        }
        flash_set('succes', 'Matière enregistrée.');
        rediriger($retour);
    }
    if ($action === 'matiere_supprimer') {
        $id = (int) post('id');
        // Jamais de perte de notes : une matière déjà notée est seulement désactivée.
        if (db_val("SELECT COUNT(*) FROM note_arabe WHERE id_mat=?", [$id])) {
            db_exec("UPDATE matiere_arabe SET actif=0 WHERE id=?", [$id]);
            flash_set('succes', 'Cette matière a déjà des notes : elle est désactivée (pas supprimée).');
        } else {
            db_exec("DELETE FROM matiere_arabe WHERE id=?", [$id]);
            flash_set('succes', 'Matière supprimée.');
        }
        rediriger($retour);
    }

    // ── Matières et coefficients d'une classe ────────────────────────
    if ($action === 'classe_save') {
        $cible = (int) post('id_classe');
        $dest  = array_values(array_intersect(array_map('intval', (array) ($_POST['appliquer'] ?? [])), $ids_classes));
        if (!in_array($cible, $ids_classes, true)) { flash_set('erreur', 'Classe inconnue.'); rediriger($retour); }
        $lignes = [];
        foreach ((array) ($_POST['mat'] ?? []) as $id_mat => $l) {
            if (empty($l['on'])) continue;
            $lignes[(int) $id_mat] = [ar_entier((string) ($l['coef'] ?? '1'), 1, 20), ar_entier((string) ($l['ordre'] ?? '1'), 0, 999)];
        }
        $retires = 0;
        foreach (array_unique(array_merge([$cible], $dest)) as $idc) {
            $avant = array_map('intval', array_column(db_all("SELECT id_mat FROM discipline_arabe WHERE id_classe=?", [$idc]), 'id_mat'));
            foreach (array_diff($avant, array_keys($lignes)) as $id_mat) {
                db_exec("DELETE FROM discipline_arabe WHERE id_classe=? AND id_mat=?", [$idc, $id_mat]);
                $retires++;
            }
            foreach ($lignes as $id_mat => [$coef, $ordre]) {
                db_exec("INSERT INTO discipline_arabe (id_classe, id_mat, coef, ordre) VALUES (?,?,?,?)
                         ON DUPLICATE KEY UPDATE coef=VALUES(coef), ordre=VALUES(ordre)", [$idc, $id_mat, $coef, $ordre]);
            }
        }
        $n = count(array_unique(array_merge([$cible], $dest)));
        flash_set('succes', 'Matières et coefficients enregistrés' . ($n > 1 ? " pour $n classes" : '') . '.'
                  . ($retires ? ' Les notes déjà saisies des matières retirées sont conservées.' : ''));
        rediriger($page . '?onglet=classes&classe=' . $cible);
    }

    // ── Affectations des enseignant(e)s ──────────────────────────────
    if ($action === 'affectations_save' && $id_annee) {
        $cible = (int) post('id_classe');
        if (!in_array($cible, $ids_classes, true)) { flash_set('erreur', 'Classe inconnue.'); rediriger($retour); }
        foreach ((array) ($_POST['ens'] ?? []) as $id_mat => $matricule) {
            $id_mat = (int) $id_mat; $matricule = (int) $matricule;
            if ($matricule > 0) {
                db_exec("INSERT INTO dispenser_arabe (matricule_ens, id_classe, id_mat, id_annee) VALUES (?,?,?,?)
                         ON DUPLICATE KEY UPDATE matricule_ens=VALUES(matricule_ens)", [$matricule, $cible, $id_mat, $id_annee]);
            } else {
                db_exec("DELETE FROM dispenser_arabe WHERE id_classe=? AND id_mat=? AND id_annee=?", [$cible, $id_mat, $id_annee]);
            }
        }
        flash_set('succes', 'Affectations enregistrées.');
        rediriger($page . '?onglet=affectations&classe=' . $cible);
    }

    // ── Appellations arabes des niveaux ──────────────────────────────
    if ($action === 'niveaux_save') {
        foreach ((array) ($_POST['niv'] ?? []) as $code => $ar) {
            db_exec("UPDATE niveau SET libelle_ar=? WHERE code_niveau=?", [trim((string) $ar) ?: null, (string) $code]);
        }
        flash_set('succes', 'Appellations arabes enregistrées.');
        rediriger($page . '?onglet=niveaux');
    }
    rediriger($retour);
}

// ══════════════════════════════════════════════════════════════════════
//  Données d'affichage
// ══════════════════════════════════════════════════════════════════════
$groupes  = db_all("SELECT g.*, (SELECT COUNT(*) FROM matiere_arabe m WHERE m.id_groupe=g.id) AS nb FROM groupe_matiere_arabe g ORDER BY g.ordre, g.id");
$matieres = db_all("SELECT m.*, g.libelle_fr AS groupe_fr, g.ordre AS groupe_ordre,
                           (SELECT COUNT(*) FROM discipline_arabe d WHERE d.id_mat=m.id) AS nb_classes
                      FROM matiere_arabe m LEFT JOIN groupe_matiere_arabe g ON g.id=m.id_groupe
                     ORDER BY COALESCE(g.ordre, 999), g.id, m.ordre, m.libelle_fr");
$classe_info = null;
foreach ($classes as $c) if ((int) $c['id'] === $id_classe) $classe_info = $c;

$disc = [];
if ($id_classe) {
    foreach (db_all("SELECT id_mat, coef, ordre FROM discipline_arabe WHERE id_classe=?", [$id_classe]) as $r) $disc[(int) $r['id_mat']] = $r;
}
$enseignants = [];
$affect = [];
if ($onglet === 'affectations') {
    $enseignants = db_all("SELECT e.matricule_ens, e.nom_ens, e.prenom_ens FROM enseignant e WHERE " . sec_sql_ens_en_service('e') . " ORDER BY e.nom_ens, e.prenom_ens");
    if ($id_classe && $id_annee) {
        foreach (db_all("SELECT id_mat, matricule_ens FROM dispenser_arabe WHERE id_classe=? AND id_annee=?", [$id_classe, $id_annee]) as $r) {
            $affect[(int) $r['id_mat']] = (int) $r['matricule_ens'];
        }
    }
}
$niveaux = $onglet === 'niveaux' ? db_all("SELECT code_niveau, libelle_niv, libelle_ar, id_cycle FROM niveau ORDER BY ordre_niveau + 0, code_niveau") : [];

$titre_page = 'Matières (piste arabe)';
require_once __DIR__ . '/../../../../noyau/layout/header.php';

$onglets = ['groupes' => ['Groupes de matières', 'collection'], 'matieres' => ['Matières', 'journal-bookmark'],
            'classes' => ['Matières par classe', 'layers'], 'affectations' => ['Enseignant(e)s', 'person-lines-fill'],
            'niveaux' => ['Appellations arabes', 'translate']];
$lien = fn(string $o, array $plus = []) => APP_URL . '/' . $page . '?' . http_build_query(['onglet' => $o] + $plus);
?>
<style>
  .ar { font-family: 'Amiri', 'Scheherazade New', 'Noto Naskh Arabic', 'Traditional Arabic', serif; direction: rtl; unicode-bidi: isolate; font-weight: 700; }
  .tbl-ar td, .tbl-ar th { vertical-align: middle; }
  .tbl-ar input.coef { width: 4.5rem; }
  .tbl-ar input.ordre { width: 4rem; }
</style>

<div class="page-titre d-flex justify-content-between align-items-center flex-wrap gap-2">
  <div>
    <h4><i class="bi bi-diagram-3 me-1 text-primary"></i>Pédagogie — Matières (piste arabe)</h4>
    <div class="sub">Groupes de matières, catalogue des matières et affectation par classe (coefficient, ordre)</div>
  </div>
</div>

<ul class="nav nav-tabs mb-3" style="border-bottom:2px solid #e5e7eb">
  <?php foreach ($onglets as $o => [$lib, $ico]): ?>
    <li class="nav-item"><a class="nav-link <?= $onglet === $o ? 'active' : '' ?>" href="<?= h($lien($o, $id_classe && in_array($o, ['classes', 'affectations'], true) ? ['classe' => $id_classe] : [])) ?>"><i class="bi bi-<?= $ico ?> me-1"></i><?= h($lib) ?></a></li>
  <?php endforeach; ?>
</ul>

<?php if ($onglet === 'groupes'): ?>
<!-- ══════════════════════════════════════════════
     ONGLET 1 — Groupes de matières
══════════════════════════════════════════════ -->
<div class="row g-2" style="align-items:flex-start">
  <div class="col-md-4">
    <div class="card h-100" style="border:1px solid #c7d2fe">
      <div class="card-header py-2 px-3" style="background:linear-gradient(135deg,#eef2ff,#e0e7ff);border-bottom:1px solid #c7d2fe">
        <span class="fw-bold" style="font-size:.8rem;color:#312e81"><i class="bi bi-plus-circle-fill me-1"></i><span id="grp-form-title">Ajouter un groupe</span></span>
      </div>
      <div class="card-body p-3">
        <form method="post" id="form-grp">
          <?= csrf_champ() ?>
          <input type="hidden" name="action" value="groupe_save">
          <input type="hidden" name="id" id="grp_id" value="0">
          <div class="mb-2">
            <label class="form-label" style="font-size:.75rem">الاسم (عربي)</label>
            <input type="text" name="libelle_ar" id="grp_ar" class="form-control form-control-sm ar" dir="rtl" maxlength="150">
          </div>
          <div class="mb-2">
            <label class="form-label" style="font-size:.75rem">Libellé (français) *</label>
            <input type="text" name="libelle_fr" id="grp_fr" class="form-control form-control-sm" required maxlength="150" placeholder="ex. GROUPE D">
          </div>
          <div class="mb-3">
            <label class="form-label" style="font-size:.75rem">Ordre sur le bulletin</label>
            <input type="number" name="ordre" id="grp_ordre" class="form-control form-control-sm" min="0" value="<?= count($groupes) + 1 ?>">
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-primary" id="grp-btn-submit">Ajouter</button>
            <button type="button" class="btn btn-sm btn-light d-none" id="grp-btn-annuler" onclick="reinitGrpForm()">Annuler</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card h-100" style="border:1px solid #e5e7eb">
      <div class="card-header py-2 px-3" style="background:#f8faff;border-bottom:1px solid #e5e7eb">
        <span class="fw-bold" style="font-size:.8rem;color:#374151">Groupes de matières — <?= count($groupes) ?></span>
      </div>
      <div class="table-responsive">
        <table class="table table-sm table-hover mb-0" style="font-size:.78rem">
          <thead style="background:#f8faff">
            <tr><th>المجموعة</th><th style="width:70px" class="text-center">Ordre</th><th style="width:110px" class="text-center">Matières</th><th style="width:80px" class="text-end">Actions</th></tr>
          </thead>
          <tbody>
            <?php if (!$groupes): ?>
              <tr><td colspan="4" class="text-center text-muted py-3">Aucun groupe de matières.</td></tr>
            <?php else: foreach ($groupes as $g): ?>
              <tr>
                <td class="fw-bold" dir="rtl" lang="ar">
                  <span class="ar" style="font-size:1.1rem"><?= h($g['libelle_ar'] ?: $g['libelle_fr']) ?></span>
                  <?php if ($g['libelle_ar']): ?><span class="text-muted fw-normal" dir="ltr" style="font-size:.75rem;display:block"><?= h($g['libelle_fr']) ?></span><?php endif; ?>
                </td>
                <td class="text-center"><?= (int) $g['ordre'] ?></td>
                <td class="text-center"><?= (int) $g['nb'] ?></td>
                <td class="text-end text-nowrap">
                  <button type="button" class="btn btn-sm btn-light" style="padding:3px 7px"
                          onclick="editGrp(<?= (int) $g['id'] ?>,<?= h(json_encode($g['libelle_fr'])) ?>,<?= h(json_encode($g['libelle_ar'] ?? '')) ?>,<?= (int) $g['ordre'] ?>)">
                    <i class="bi bi-pencil" style="font-size:.72rem"></i>
                  </button>
                  <form method="post" class="d-inline" onsubmit="return confirm('Supprimer ce groupe de matières ? Ses matières restent, sans groupe.')">
                    <?= csrf_champ() ?><input type="hidden" name="action" value="groupe_supprimer"><input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-light text-danger" style="padding:3px 7px"><i class="bi bi-trash" style="font-size:.72rem"></i></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<script>
function editGrp(id, fr, ar, ordre) {
  document.getElementById('grp_id').value = id;
  document.getElementById('grp_fr').value = fr;
  document.getElementById('grp_ar').value = ar || '';
  document.getElementById('grp_ordre').value = ordre;
  document.getElementById('grp-form-title').textContent = 'Modifier le groupe';
  document.getElementById('grp-btn-submit').textContent = 'Enregistrer';
  document.getElementById('grp-btn-annuler').classList.remove('d-none');
  document.getElementById('grp_ar').focus();
}
function reinitGrpForm() {
  document.getElementById('form-grp').reset();
  document.getElementById('grp_id').value = '0';
  document.getElementById('grp-form-title').textContent = 'Ajouter un groupe';
  document.getElementById('grp-btn-submit').textContent = 'Ajouter';
  document.getElementById('grp-btn-annuler').classList.add('d-none');
}
</script>

<?php elseif ($onglet === 'matieres'): ?>
<!-- ══════════════════════════════════════════════
     ONGLET 2 — Matières (catalogue)
══════════════════════════════════════════════ -->
<div class="row g-2" style="align-items:flex-start">
  <div class="col-md-4">
    <div class="card h-100" style="border:1px solid #c7d2fe">
      <div class="card-header py-2 px-3" style="background:linear-gradient(135deg,#eef2ff,#e0e7ff);border-bottom:1px solid #c7d2fe">
        <span class="fw-bold" style="font-size:.8rem;color:#312e81"><i class="bi bi-plus-circle-fill me-1"></i><span id="mat-form-title">Ajouter une matière</span></span>
      </div>
      <div class="card-body p-3">
        <form method="post" id="form-mat">
          <?= csrf_champ() ?>
          <input type="hidden" name="action" value="matiere_save">
          <input type="hidden" name="id" id="mat_id" value="0">
          <div class="mb-2">
            <label class="form-label" style="font-size:.75rem">اسم المادة (عربي)</label>
            <input type="text" name="libelle_ar" id="mat_ar" class="form-control form-control-sm ar" dir="rtl" maxlength="120">
          </div>
          <div class="mb-2">
            <label class="form-label" style="font-size:.75rem">Intitulé (français) *</label>
            <input type="text" name="libelle_fr" id="mat_fr" class="form-control form-control-sm" required maxlength="120">
          </div>
          <div class="row g-2 mb-2">
            <div class="col-6"><label class="form-label" style="font-size:.75rem">Code</label>
              <input type="text" name="code" id="mat_code" class="form-control form-control-sm" maxlength="20"></div>
            <div class="col-6"><label class="form-label" style="font-size:.75rem">Groupe</label>
              <select name="id_groupe" id="mat_grp" class="form-select form-select-sm"><option value="">—</option>
                <?php foreach ($groupes as $g): ?><option value="<?= (int) $g['id'] ?>"><?= h($g['libelle_fr']) ?></option><?php endforeach; ?>
              </select></div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-4"><label class="form-label" style="font-size:.75rem">Coef. par défaut</label>
              <input type="number" name="coef_defaut" id="mat_coef" value="1" min="1" max="20" class="form-control form-control-sm"></div>
            <div class="col-4"><label class="form-label" style="font-size:.75rem">Ordre</label>
              <input type="number" name="ordre" id="mat_ordre" value="<?= count($matieres) + 1 ?>" min="0" class="form-control form-control-sm"></div>
            <div class="col-4"><label class="form-label" style="font-size:.75rem">Active</label>
              <select name="actif" id="mat_actif" class="form-select form-select-sm"><option value="1">Oui</option><option value="0">Non</option></select></div>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-primary" id="mat-btn-submit">Ajouter</button>
            <button type="button" class="btn btn-sm btn-light d-none" id="mat-btn-annuler" onclick="reinitMatForm()">Annuler</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card h-100" style="border:1px solid #e5e7eb">
      <div class="card-header py-2 px-3" style="background:#f8faff;border-bottom:1px solid #e5e7eb">
        <span class="fw-bold" style="font-size:.8rem;color:#374151">Matières — <?= count($matieres) ?></span>
      </div>
      <div class="table-responsive">
        <table class="table table-sm table-hover mb-0" style="font-size:.78rem">
          <thead style="background:#f8faff">
            <tr><th>المادة</th><th>Groupe</th><th style="width:60px" class="text-center">Coef.</th><th style="width:60px" class="text-center">Ordre</th><th style="width:70px" class="text-center">Classes</th><th style="width:80px" class="text-end">Actions</th></tr>
          </thead>
          <tbody>
            <?php if (!$matieres): ?>
              <tr><td colspan="6" class="text-center text-muted py-3">Aucune matière.</td></tr>
            <?php else: foreach ($matieres as $m): ?>
              <tr class="<?= $m['actif'] ? '' : 'text-muted' ?>">
                <td dir="rtl" lang="ar">
                  <span class="ar" style="font-size:1.1rem"><?= h($m['libelle_ar'] ?: $m['libelle_fr']) ?></span>
                  <span class="text-muted" dir="ltr" style="font-size:.75rem;display:block"><?= h($m['libelle_fr']) ?><?= $m['code'] ? ' · ' . h($m['code']) : '' ?><?= !$m['actif'] ? ' · inactive' : '' ?></span>
                </td>
                <td><?= h($m['groupe_fr'] ?? '—') ?></td>
                <td class="text-center"><?= (int) $m['coef_defaut'] ?></td>
                <td class="text-center"><?= (int) $m['ordre'] ?></td>
                <td class="text-center"><?= (int) $m['nb_classes'] ?></td>
                <td class="text-end text-nowrap">
                  <button type="button" class="btn btn-sm btn-light" style="padding:3px 7px"
                          onclick='editMat(<?= h(json_encode(["id" => (int) $m["id"], "fr" => $m["libelle_fr"], "ar" => $m["libelle_ar"] ?? "", "code" => $m["code"] ?? "", "grp" => (int) $m["id_groupe"], "coef" => (int) $m["coef_defaut"], "ordre" => (int) $m["ordre"], "actif" => (int) $m["actif"]])) ?>)'>
                    <i class="bi bi-pencil" style="font-size:.72rem"></i>
                  </button>
                  <form method="post" class="d-inline" onsubmit="return confirm('Supprimer cette matière ? (Une matière déjà notée est seulement désactivée.)')">
                    <?= csrf_champ() ?><input type="hidden" name="action" value="matiere_supprimer"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-light text-danger" style="padding:3px 7px"><i class="bi bi-trash" style="font-size:.72rem"></i></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<script>
function editMat(m) {
  document.getElementById('mat_id').value = m.id;
  document.getElementById('mat_fr').value = m.fr;
  document.getElementById('mat_ar').value = m.ar || '';
  document.getElementById('mat_code').value = m.code || '';
  document.getElementById('mat_grp').value = m.grp || '';
  document.getElementById('mat_coef').value = m.coef;
  document.getElementById('mat_ordre').value = m.ordre;
  document.getElementById('mat_actif').value = m.actif ? '1' : '0';
  document.getElementById('mat-form-title').textContent = 'Modifier la matière';
  document.getElementById('mat-btn-submit').textContent = 'Enregistrer';
  document.getElementById('mat-btn-annuler').classList.remove('d-none');
  document.getElementById('mat_ar').focus();
}
function reinitMatForm() {
  document.getElementById('form-mat').reset();
  document.getElementById('mat_id').value = '0';
  document.getElementById('mat-form-title').textContent = 'Ajouter une matière';
  document.getElementById('mat-btn-submit').textContent = 'Ajouter';
  document.getElementById('mat-btn-annuler').classList.add('d-none');
}
</script>

<?php elseif (!$classes && in_array($onglet, ['classes', 'affectations'], true)): ?>
  <div class="alert alert-info">Aucune classe active.</div>

<?php elseif ($onglet === 'classes'): ?>
<!-- ══════════════════════════════════════════════
     ONGLET 3 — Matières par classe (coefficient, ordre)
══════════════════════════════════════════════ -->
<form method="get" class="d-flex align-items-center gap-3 flex-wrap mb-3">
  <input type="hidden" name="onglet" value="classes">
  <label class="fw-semibold" style="font-size:.85rem">Classe</label>
  <select name="classe" class="form-select form-select-sm" style="width:auto;min-width:220px" onchange="this.form.submit()">
    <?php foreach ($classes as $c): ?>
      <option value="<?= (int) $c['id'] ?>" <?= (int) $c['id'] === $id_classe ? 'selected' : '' ?>><?= h($c['designation']) ?><?= $c['libelle_ar'] ? ' — ' . h($c['libelle_ar']) : '' ?></option>
    <?php endforeach; ?>
  </select>
</form>
<?php if (!$matieres): ?>
  <div class="alert alert-info">Aucune matière arabe : créez d'abord les groupes puis les matières (onglets « Groupes de matières » et « Matières »).</div>
<?php else:
  $tot_grp = []; $tot = 0;
  foreach ($matieres as $m) if (isset($disc[(int) $m['id']])) { $g = $m['groupe_fr'] ?? 'Sans groupe'; $tot_grp[$g] = ($tot_grp[$g] ?? 0) + (int) $disc[(int) $m['id']]['coef']; $tot += (int) $disc[(int) $m['id']]['coef']; } ?>
<form method="post">
  <?= csrf_champ() ?>
  <input type="hidden" name="action" value="classe_save">
  <input type="hidden" name="id_classe" value="<?= $id_classe ?>">
  <div class="card mb-3" style="border:1px solid #e5e7eb">
    <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2" style="background:#f8faff;border-bottom:1px solid #e5e7eb">
      <span class="fw-bold" style="font-size:.8rem;color:#374151">
        <?= h($classe_info['designation'] ?? '') ?><?php if (!empty($classe_info['libelle_ar'])): ?> — <span class="ar" style="font-size:1rem"><?= h($classe_info['libelle_ar']) ?></span><?php endif; ?>
        · total des coefficients : <?= $tot ?>
      </span>
      <div class="d-flex gap-2">
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.querySelectorAll('.chk-mat').forEach(c => c.checked = true)"><i class="bi bi-check-all me-1"></i>Tout cocher</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.querySelectorAll('.chk-mat').forEach(c => c.checked = false)"><i class="bi bi-x-square me-1"></i>Tout décocher</button>
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-check-lg me-1"></i>Enregistrer</button>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-sm table-hover mb-0 tbl-ar" style="font-size:.78rem">
        <thead style="background:#f8faff">
          <tr><th style="width:40px"></th><th>Matière</th><th class="text-end">المادة</th><th style="width:90px">Coef.</th><th style="width:80px">Ordre</th></tr>
        </thead>
        <tbody>
        <?php $grp_prec = false; foreach ($matieres as $m):
          if (!$m['actif'] && !isset($disc[(int) $m['id']])) continue;
          $g = $m['groupe_fr'] ?? 'Sans groupe'; $d = $disc[(int) $m['id']] ?? null;
          if ($g !== $grp_prec): $grp_prec = $g; ?>
          <tr><td colspan="5" style="background:#eef2ff;font-weight:700;color:#3730a3"><?= h($g) ?> <span class="fw-normal text-muted ms-2">total des coefficients : <?= (int) ($tot_grp[$g] ?? 0) ?></span></td></tr>
          <?php endif; ?>
          <tr>
            <td class="text-center"><input type="checkbox" class="form-check-input chk-mat" name="mat[<?= (int) $m['id'] ?>][on]" value="1" <?= $d ? 'checked' : '' ?>></td>
            <td class="fw-semibold"><?= h($m['libelle_fr']) ?><?= !$m['actif'] ? ' <span class="badge bg-secondary">inactive</span>' : '' ?></td>
            <td class="text-end ar" style="font-size:1.05rem"><?= h($m['libelle_ar'] ?? '') ?></td>
            <td><input type="number" min="1" max="20" class="form-control form-control-sm coef" name="mat[<?= (int) $m['id'] ?>][coef]" value="<?= (int) ($d['coef'] ?? $m['coef_defaut']) ?>"></td>
            <td><input type="number" min="0" max="999" class="form-control form-control-sm ordre" name="mat[<?= (int) $m['id'] ?>][ordre]" value="<?= (int) ($d['ordre'] ?? $m['ordre']) ?>"></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if (count($classes) > 1): ?>
    <div class="card-body py-2 border-top">
      <div class="small fw-semibold mb-1">Appliquer aussi la même configuration à :</div>
      <?php foreach ($classes as $c): if ((int) $c['id'] === $id_classe) continue; ?>
        <label class="form-check form-check-inline small"><input type="checkbox" class="form-check-input" name="appliquer[]" value="<?= (int) $c['id'] ?>"> <?= h($c['designation']) ?></label>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</form>
<?php endif; ?>

<?php elseif ($onglet === 'affectations'): ?>
<!-- ══════════════════════════════════════════════
     ONGLET 4 — Enseignant(e) de chaque matière
══════════════════════════════════════════════ -->
<form method="get" class="d-flex align-items-center gap-3 flex-wrap mb-3">
  <input type="hidden" name="onglet" value="affectations">
  <label class="fw-semibold" style="font-size:.85rem">Classe</label>
  <select name="classe" class="form-select form-select-sm" style="width:auto;min-width:220px" onchange="this.form.submit()">
    <?php foreach ($classes as $c): ?>
      <option value="<?= (int) $c['id'] ?>" <?= (int) $c['id'] === $id_classe ? 'selected' : '' ?>><?= h($c['designation']) ?><?= $c['libelle_ar'] ? ' — ' . h($c['libelle_ar']) : '' ?></option>
    <?php endforeach; ?>
  </select>
</form>
<?php $mats_cl = $id_classe ? sec_matieres_arabe_classe($id_classe) : []; ?>
<?php if (!$mats_cl): ?>
  <div class="alert alert-info">Aucune matière arabe dans cette classe (onglet « Matières par classe »).</div>
<?php else: ?>
<form method="post">
  <?= csrf_champ() ?><input type="hidden" name="action" value="affectations_save"><input type="hidden" name="id_classe" value="<?= $id_classe ?>">
  <div class="card mb-3" style="border:1px solid #e5e7eb">
    <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2" style="background:#f8faff;border-bottom:1px solid #e5e7eb">
      <span class="fw-bold" style="font-size:.8rem;color:#374151">Enseignant(e) de chaque matière — année <?= h($annee['libelle'] ?? '') ?></span>
      <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-check-lg me-1"></i>Enregistrer</button>
    </div>
    <div class="table-responsive">
      <table class="table table-sm table-hover mb-0 tbl-ar" style="font-size:.78rem">
        <thead style="background:#f8faff"><tr><th>Matière</th><th class="text-end">المادة</th><th style="width:40%">Enseignant(e)</th></tr></thead>
        <tbody>
        <?php $grp_prec = false; foreach ($mats_cl as $m):
          if (($m['groupe_fr'] ?? '') !== $grp_prec): $grp_prec = $m['groupe_fr'] ?? ''; ?>
          <tr><td colspan="3" style="background:#eef2ff;font-weight:700;color:#3730a3"><?= h($grp_prec ?: 'Sans groupe') ?></td></tr>
          <?php endif; ?>
          <tr>
            <td class="fw-semibold"><?= h($m['libelle_fr']) ?></td>
            <td class="text-end ar" style="font-size:1.05rem"><?= h($m['libelle_ar'] ?? '') ?></td>
            <td><select name="ens[<?= (int) $m['id'] ?>]" class="form-select form-select-sm">
              <option value="0">— Aucun(e) —</option>
              <?php foreach ($enseignants as $e): ?>
                <option value="<?= (int) $e['matricule_ens'] ?>" <?= ($affect[(int) $m['id']] ?? 0) === (int) $e['matricule_ens'] ? 'selected' : '' ?>><?= h(trim($e['nom_ens'] . ' ' . ($e['prenom_ens'] ?? ''))) ?></option>
              <?php endforeach; ?>
            </select></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</form>
<?php endif; ?>

<?php elseif ($onglet === 'niveaux'): ?>
<!-- ══════════════════════════════════════════════
     ONGLET 5 — Appellations arabes des niveaux
══════════════════════════════════════════════ -->
<form method="post">
  <?= csrf_champ() ?><input type="hidden" name="action" value="niveaux_save">
  <div class="card mb-3" style="border:1px solid #e5e7eb">
    <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2" style="background:#f8faff;border-bottom:1px solid #e5e7eb">
      <span class="fw-bold" style="font-size:.8rem;color:#374151">Appellation arabe de chaque niveau (bulletins et documents arabes)</span>
      <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-check-lg me-1"></i>Enregistrer</button>
    </div>
    <div class="table-responsive">
      <table class="table table-sm table-hover mb-0 tbl-ar" style="font-size:.78rem">
        <thead style="background:#f8faff"><tr><th>Niveau</th><th>Cycle</th><th style="width:50%">التسمية بالعربية</th></tr></thead>
        <tbody>
        <?php foreach ($niveaux as $n): ?>
          <tr>
            <td class="fw-semibold"><?= h($n['libelle_niv'] ?: $n['code_niveau']) ?></td>
            <td class="text-muted"><?= h($n['id_cycle']) ?></td>
            <td><input name="niv[<?= h($n['code_niveau']) ?>]" value="<?= h($n['libelle_ar'] ?? '') ?>" class="form-control form-control-sm ar" dir="rtl" maxlength="100" style="font-size:1rem"></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</form>
<?php endif; ?>

<?php require_once __DIR__ . '/../../../../noyau/layout/footer.php'; ?>
