<?php
// secondaire/commun/pages/arabe/bulletins.php — Pédagogie → Arabe →
// Bulletins (piste arabe du secondaire). Même interface que les bulletins
// existants (secondaire/general/pages/bulletins/index.php et
// primaire/pages/bulletins_arabe/index.php) : filtres Classe / Trimestre
// (verrouillé sur le trimestre en cours, double-clic pour en changer) /
// Ordre, liste des élèves (matricule, naissance, sexe, moyenne, rang) avec
// Aperçu et Téléchargement, « Visualiser tous les bulletins » dans la page
// (iframe), impression, signature numérique facultative.
header('Cache-Control: no-store, no-cache, must-revalidate');
require_once __DIR__ . '/../../../../config/config.php';
require_once __DIR__ . '/../../../../noyau/connexion.php';
require_once __DIR__ . '/../../../../noyau/fonctions.php';
require_once __DIR__ . '/_arabe_lib.php';
exiger_role(['ADMIN', 'PROVISEUR', 'FONDATEUR', 'CENSEUR', 'ENSEIGNANT']);

if (!sec_piste_arabe()) {
    flash_set('erreur', "La piste arabe n'est pas ouverte : choisissez une langue d'enseignement avec l'arabe dans Paramètres → Configurations.");
    rediriger('noyau/dashboard.php');
}

$annee     = get_annee_active();
$id_annee  = (int) ($annee['id'] ?? 0);
$direction = sec_arabe_est_direction();
$mat_ens   = $direction ? null : matricule_ens_courant();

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

$trim_actif = get_trimestre_actif();
$trimestres = db_all("SELECT id, libelle, ordre FROM trimestre WHERE id_annee=? ORDER BY ordre", [$id_annee]);
$ids_trim   = array_map('intval', array_column($trimestres, 'id'));

// ── Paramètres GET ─────────────────────────────────────────────────
$id_classe = (int) ($_GET['classe'] ?? 0);
if (!in_array($id_classe, $ids_classes, true)) $id_classe = 0;
// « Annuel » (trim=an, 13/12/2026) : bulletin annuel arabe, trimestres en colonnes.
$annuel  = ($_GET['trim'] ?? '') === 'an' && $ids_trim;
$id_trim = (int) ($_GET['trim'] ?? ($trim_actif['id'] ?? 0));
if (!in_array($id_trim, $ids_trim, true)) $id_trim = (int) ($trim_actif['id'] ?? ($ids_trim[0] ?? 0));
if ($annuel) $id_trim = 0;
$trim_q = $annuel ? 'an' : $id_trim;   // valeur du paramètre « trim » dans les liens
$ordre     = in_array($_GET['ordre'] ?? '', ['alpha', 'merite'], true) ? $_GET['ordre'] : 'alpha';
$id_eleve  = (int) ($_GET['eleve'] ?? 0);
$voir_tous = isset($_GET['voir_tous']);

$trim_info = null;
foreach ($trimestres as $t) if ((int) $t['id'] === $id_trim) $trim_info = $t;
$label_periode = $annuel ? 'Bulletin annuel — النتيجة السنوية'
              : ($trim_info ? $trim_info['libelle'] . ' — ' . ar_libelle_trimestre((int) $trim_info['ordre']) : '—');

// ── Élèves classés (moyenne + rang) ──────────────────────────────────
$res = !$id_classe ? null : ($annuel ? ar_resultats_annee($id_classe, $id_annee) : ($id_trim ? ar_resultats_trimestre($id_classe, $id_trim, $id_annee) : null));
$eleves = [];
if ($res) {
    foreach ($res['eleves'] as $eid => $e) $eleves[] = $e + ['moy' => $res['moy'][$eid] ?? null, 'rang' => $res['rang'][$eid] ?? null, 'annule' => !empty($res['annule'][$eid])];
    if ($ordre === 'merite') usort($eleves, fn($a, $b) => [$a['rang'] ?? PHP_INT_MAX, $a['nom']] <=> [$b['rang'] ?? PHP_INT_MAX, $b['nom']]);
}
if ($id_eleve && (!$res || !isset($res['eleves'][$id_eleve]))) $id_eleve = 0;

$fmt = fn(?float $v): string => $v === null ? '—' : rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
$etab_sig_bull = signature_configuree('chef_etablissement');
$peut_configurer_sig_bull = signature_politique()['bulletin'];

function url_bull_ar(int $id_classe, int|string $trim, array $q = [], bool $dl = false): string {
    return APP_URL . '/secondaire/commun/pages/arabe/pdf_bulletin.php?'
         . http_build_query(['classe' => $id_classe, 'trim' => $trim] + ($trim === 'an' ? ['annee' => (int) (get_annee_active()['id'] ?? 0)] : [])
                            + $q + ($dl ? ['dl' => 1] : []));
}
$page = fn(array $q = []) => '?' . http_build_query(['classe' => $id_classe, 'trim' => $trim_q, 'ordre' => $ordre] + $q);
$q_ordre = $ordre === 'alpha' ? ['ordre' => 'alpha'] : [];

$titre_page = 'Bulletins (arabe)';
require_once __DIR__ . '/../../../../noyau/layout/header.php';
?>
<style>
.btn-abz-primary   { background:#1a3c6b;color:#fff;border:none; }
.btn-abz-primary:hover { background:#12305a;color:#fff; }
.btn-abz-outline   { background:#fff;color:#1a3c6b;border:1.5px solid #1a3c6b; }
.btn-abz-outline:hover { background:#1a3c6b;color:#fff; }
.badge-periode     { background:#dbeafe;color:#1e3a8a;font-size:.78rem;padding:5px 12px;border-radius:20px;font-weight:600; }
.tbl-bull th       { background:#1a3c6b;color:#fff;font-size:.78rem;padding:8px 10px; }
.tbl-bull td       { font-size:.81rem;padding:7px 10px;vertical-align:middle; }
.tbl-bull tr:hover td { background:#f0f4ff; }
.ordre-btn         { padding:6px 16px;font-size:.82rem;border-radius:6px;cursor:pointer;border:1.5px solid #1a3c6b;transition:all .15s;text-decoration:none;display:inline-block; }
.ordre-btn.active  { background:#1a3c6b;color:#fff; }
.ordre-btn:not(.active){ background:#fff;color:#1a3c6b; }
</style>

<div class="page-titre d-flex align-items-center justify-content-between flex-wrap gap-2">
  <h4><i class="bi bi-file-earmark-text me-2" style="color:#1a3c6b"></i>Bulletins de notes — <span dir="rtl" lang="ar">العربية</span></h4>
  <div class="d-flex align-items-center gap-2 flex-wrap">
    <?php if ($trim_info || $annuel): ?>
      <span class="badge-periode"><i class="bi bi-calendar3 me-1"></i><?= h($label_periode) ?></span>
    <?php else: ?>
      <span class="badge bg-warning text-dark">Aucun trimestre actif</span>
    <?php endif; ?>
  </div>
</div>


<!-- ── Filtres ── -->
<div class="card mb-3" style="border-color:#c7d8f0">
  <div class="card-body py-2">
    <form method="get" class="row g-2 align-items-end">
      <input type="hidden" name="ordre" value="<?= h($ordre) ?>">
      <div class="col-md-3">
        <label class="form-label mb-1" style="font-size:.78rem;font-weight:600;color:#1a3c6b">Classe</label>
        <select name="classe" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="">— Choisir —</option>
          <?php foreach ($classes as $c): $vide = (int) $c['nb_eleves'] === 0; ?>
            <option value="<?= (int) $c['id'] ?>" <?= $id_classe === (int) $c['id'] ? 'selected' : '' ?> <?= $vide ? 'disabled' : '' ?>>
              <?= h($c['designation']) ?><?= $c['libelle_ar'] ? ' — ' . h($c['libelle_ar']) : '' ?><?= $vide ? ' (aucun élève inscrit)' : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-3">
        <label class="form-label mb-1" style="font-size:.78rem;font-weight:600;color:#1a3c6b">
          Trimestre <i class="bi bi-lock-fill" id="cadenasTrim" style="font-size:.7rem;color:#9ca3af"></i>
        </label>
        <select name="trim" class="form-select form-select-sm" onchange="this.form.submit()"
                style="pointer-events:none;background:#f3f4f6;cursor:default" tabindex="-1"
                title="Verrouillé sur le trimestre en cours — double-cliquez pour choisir un autre trimestre"
                ondblclick="this.style.pointerEvents='';this.style.background='';this.style.cursor='';this.removeAttribute('tabindex');this.removeAttribute('title');document.getElementById('cadenasTrim').className='bi bi-unlock-fill';">
          <?php foreach ($trimestres as $t): ?>
            <option value="<?= (int) $t['id'] ?>" <?= !$annuel && $id_trim === (int) $t['id'] ? 'selected' : '' ?>>
              <?= h($t['libelle']) ?><?= (int) ($trim_actif['id'] ?? 0) === (int) $t['id'] ? ' ★' : '' ?>
            </option>
          <?php endforeach; ?>
          <?php if ($trimestres): ?>
            <option value="an" <?= $annuel ? 'selected' : '' ?>>Annuel — السنوي</option>
          <?php endif; ?>
        </select>
      </div>

      <?php if ($id_classe): ?>
      <div class="col-auto">
        <label class="form-label mb-1" style="font-size:.78rem;font-weight:600;color:#1a3c6b">Ordre</label>
        <div class="d-flex gap-1">
          <a href="<?= h('?' . http_build_query(['classe' => $id_classe, 'trim' => $trim_q, 'ordre' => 'alpha'] + ($id_eleve ? ['eleve' => $id_eleve] : []))) ?>"
             class="ordre-btn <?= $ordre === 'alpha' ? 'active' : '' ?>"><i class="bi bi-sort-alpha-down me-1"></i>Alphabétique</a>
          <a href="<?= h('?' . http_build_query(['classe' => $id_classe, 'trim' => $trim_q, 'ordre' => 'merite'] + ($id_eleve ? ['eleve' => $id_eleve] : []))) ?>"
             class="ordre-btn <?= $ordre === 'merite' ? 'active' : '' ?>"><i class="bi bi-trophy me-1"></i>Mérite</a>
        </div>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<?php if (!$classes): ?>
  <div class="alert alert-info"><i class="bi bi-info-circle me-2"></i><?= $direction ? "Aucune classe n'a encore de matières arabes (Arabe → Matières & coefficients)." : "Aucune matière arabe ne vous est affectée cette année." ?></div>

<?php elseif (!$id_classe): ?>
  <div class="text-center py-5 text-muted">
    <i class="bi bi-arrow-up-circle" style="font-size:3rem;opacity:.2;display:block;margin-bottom:1rem"></i>
    Sélectionnez une classe pour afficher les bulletins.
  </div>

<?php elseif (!$id_trim && !$annuel): ?>
  <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>Aucun trimestre sélectionné.</div>

<?php elseif (!$res['matieres']): ?>
  <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>Aucune matière arabe dans cette classe (Arabe → Matières & coefficients).</div>

<?php elseif ($voir_tous): ?>
<!-- ══ VISUALISATION TOUTE LA CLASSE ══ -->
<?php $url_cl = url_bull_ar($id_classe, $trim_q, $q_ordre); $url_cl_dl = url_bull_ar($id_classe, $trim_q, $q_ordre, true); ?>
<div class="card" style="border-color:#c7d8f0">
  <div class="card-header py-2 d-flex align-items-center justify-content-between flex-wrap gap-2" style="background:#f0f4ff">
    <span class="fw-semibold" style="color:#1a3c6b"><i class="bi bi-people me-1"></i>Bulletins — <?= h($label_periode) ?></span>
    <div class="d-flex align-items-center gap-2 flex-wrap">
      <?php if ($etab_sig_bull): ?>
      <div class="chk-signature form-check form-check-inline mb-0" style="user-select:none">
        <input class="form-check-input" type="checkbox" id="chkSigCl" onchange="appliquerSigCl()">
        <label class="form-check-label small" for="chkSigCl">Signature numérique</label>
      </div>
      <?php if ($peut_configurer_sig_bull): ?>
      <button type="button" class="btn btn-sm btn-abz-outline" title="Configurer la position de la signature"
              onclick="ouvrirPositionSignatureLocale(<?= h(json_encode($url_cl)) ?>, 'bulletin_trimestriel_arabe', 'portrait', appliquerSigCl)">
        <i class="bi bi-gear"></i>
      </button>
      <?php endif; ?>
      <?php endif; ?>
      <a href="<?= h($page()) ?>" class="btn btn-sm btn-abz-outline"><i class="bi bi-list me-1"></i>Retour liste</a>
      <a id="lienDlCl" href="<?= h($url_cl_dl) ?>" class="btn btn-sm btn-abz-primary"><i class="bi bi-download me-1"></i>Télécharger PDF</a>
      <button onclick="document.getElementById('iframe-cl').contentWindow.print()" class="btn btn-sm btn-abz-outline"><i class="bi bi-printer me-1"></i>Imprimer</button>
    </div>
  </div>
  <div class="card-body p-0">
    <iframe id="iframe-cl" src="<?= h($url_cl) ?>" style="width:100%;height:88vh;border:none;display:block" title="Bulletins classe"></iframe>
  </div>
</div>
<script>
function appliquerSigCl() {
  const sig = document.getElementById('chkSigCl').checked ? '&signature=1' : '';
  document.getElementById('iframe-cl').src = <?= json_encode($url_cl) ?> + sig;
  document.getElementById('lienDlCl').href = <?= json_encode($url_cl_dl) ?> + sig;
}
</script>

<?php elseif ($id_eleve): ?>
<!-- ══ APERÇU BULLETIN ÉLÈVE ══ -->
<?php $el_sel = $res['eleves'][$id_eleve];
      $url_pdf = url_bull_ar($id_classe, $trim_q, ['eleve' => $id_eleve]); $url_dl = url_bull_ar($id_classe, $trim_q, ['eleve' => $id_eleve], true); ?>
<div class="card" style="border-color:#c7d8f0">
  <div class="card-header py-2 d-flex align-items-center justify-content-between flex-wrap gap-2" style="background:#f0f4ff">
    <span class="fw-semibold" style="color:#1a3c6b">
      <i class="bi bi-person me-1"></i><?= h(mb_strtoupper($el_sel['nom']) . ' ' . ($el_sel['prenom'] ?? '')) ?>
      <span class="text-muted fw-normal" style="font-size:.8rem">— <?= h($label_periode) ?></span>
    </span>
    <div class="d-flex align-items-center gap-2 flex-wrap">
      <?php if ($etab_sig_bull): ?>
      <div class="chk-signature form-check form-check-inline mb-0" style="user-select:none">
        <input class="form-check-input" type="checkbox" id="chkSigEl" onchange="appliquerSigEl()">
        <label class="form-check-label small" for="chkSigEl">Signature numérique</label>
      </div>
      <?php if ($peut_configurer_sig_bull): ?>
      <button type="button" class="btn btn-sm btn-abz-outline" title="Configurer la position de la signature"
              onclick="ouvrirPositionSignatureLocale(<?= h(json_encode($url_pdf)) ?>, 'bulletin_trimestriel_arabe', 'portrait', appliquerSigEl)">
        <i class="bi bi-gear"></i>
      </button>
      <?php endif; ?>
      <?php endif; ?>
      <a href="<?= h($page()) ?>" class="btn btn-sm btn-abz-outline"><i class="bi bi-arrow-left me-1"></i>Retour</a>
      <a id="lienDlEl" href="<?= h($url_dl) ?>" class="btn btn-sm btn-abz-primary"><i class="bi bi-download me-1"></i>Télécharger</a>
      <button onclick="document.getElementById('iframe-bull').contentWindow.print()" class="btn btn-sm btn-abz-outline"><i class="bi bi-printer me-1"></i>Imprimer</button>
    </div>
  </div>
  <div class="card-body p-0">
    <iframe id="iframe-bull" src="<?= h($url_pdf) ?>" style="width:100%;height:88vh;border:none;display:block" title="Aperçu bulletin"></iframe>
  </div>
</div>
<script>
function appliquerSigEl() {
  const sig = document.getElementById('chkSigEl').checked ? '&signature=1' : '';
  document.getElementById('iframe-bull').src = <?= json_encode($url_pdf) ?> + sig;
  document.getElementById('lienDlEl').href = <?= json_encode($url_dl) ?> + sig;
}
</script>

<?php else: ?>
<!-- ══ TABLEAU CLASSE ══ -->
<?php if (!$eleves): ?>
  <div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>Aucun élève actif dans cette classe.</div>
<?php else: ?>
<div class="card" style="border-color:#c7d8f0">
  <div class="card-header py-2 d-flex align-items-center justify-content-between flex-wrap gap-2" style="background:#f0f4ff">
    <span class="fw-semibold" style="color:#1a3c6b;font-size:.88rem">
      <i class="bi bi-people me-1"></i><?= count($eleves) ?> élève(s) —
      <span class="fw-normal text-muted"><?= h($label_periode) ?></span>
    </span>
    <div class="d-flex gap-2 flex-wrap">
      <a href="<?= h($page(['voir_tous' => 1])) ?>" class="btn btn-sm btn-abz-outline"><i class="bi bi-eye me-1"></i>Visualiser tous les bulletins</a>
      <a href="<?= h(url_bull_ar($id_classe, $trim_q, $q_ordre, true)) ?>" class="btn btn-sm btn-abz-primary"><i class="bi bi-download me-1"></i>Télécharger tous</a>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table tbl-bull table-hover mb-0">
      <thead>
        <tr>
          <th>N°</th>
          <th>NIU</th>
          <th>Nom et Prénom</th>
          <th>Date et Lieu de Naissance</th>
          <th style="width:50px">Sexe</th>
          <th style="width:70px">Moyenne</th>
          <th style="width:55px">Rang</th>
          <th style="width:140px;text-align:center">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($eleves as $i => $el):
          $url_ap = $page(['eleve' => (int) $el['id']]);
          $url_d  = url_bull_ar($id_classe, $trim_q, ['eleve' => (int) $el['id']], true);
          $moy    = $el['moy'];
          $dn     = $el['date_naiss'] ? date('d/m/Y', strtotime($el['date_naiss'])) : '—';
          $naiss  = trim($dn . ' ' . ($el['lieu_naiss'] ?? ''));
          $cls_moy = $moy !== null ? ($moy >= 10 ? 'text-success fw-bold' : 'text-danger fw-bold') : 'text-muted'; ?>
        <tr>
          <td class="text-muted"><?= $i + 1 ?></td>
          <td style="font-size:.75rem"><?= h(ar_niu_ministere($el) ?: '—') ?></td>
          <td>
            <a href="<?= h($url_ap) ?>" class="text-decoration-none fw-semibold" style="color:#1a3c6b">
              <?= h(mb_strtoupper($el['nom']) . ' ' . ($el['prenom'] ?? '')) ?>
            </a>
          </td>
          <td style="font-size:.78rem"><?= h($naiss) ?></td>
          <td><?= h($el['sexe'] ?? '—') ?></td>
          <td class="<?= $cls_moy ?>"><?= $fmt($moy) ?></td>
          <td class="text-center fw-semibold"><?= $el['rang'] !== null ? (int) $el['rang'] : (!empty($el['annule']) ? 'Annulé' : ($el['moy'] !== null ? 'N.C' : '—')) ?></td>
          <td class="text-center">
            <a href="<?= h($url_ap) ?>" class="btn btn-sm btn-abz-primary" style="font-size:.72rem;padding:3px 9px" title="Aperçu"><i class="bi bi-eye me-1"></i>Aperçu</a>
            <a href="<?= h($url_d) ?>" class="btn btn-sm btn-abz-outline" style="font-size:.72rem;padding:3px 8px" title="Télécharger"><i class="bi bi-download"></i></a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../../../../noyau/layout/footer.php'; ?>
