<?php
// secondaire/commun/pages/billets/index.php — Discipline → Billets &
// autorisations (10/11/2026), primaire et secondaire. Saisie d'un billet
// (élève ou personnel), impression souche + volet (pdf.php), registre.
require_once __DIR__ . '/../../../../config/config.php';
require_once __DIR__ . '/../../../../noyau/connexion.php';
require_once __DIR__ . '/../../../../noyau/fonctions.php';
require_once __DIR__ . '/_billets_lib.php';
require_once __DIR__ . '/../communication/_sms_lib.php';

exiger_role(billets_roles());
billets_assurer_table();
$ici  = 'secondaire/commun/pages/billets/index.php';
$type = array_key_exists($_GET['type'] ?? '', BILLET_TYPES) ? $_GET['type'] : 'sortie';
$T    = BILLET_TYPES[$type];
$an   = ed_annee();
$moi  = trim((string) (($_SESSION['user']['prenom'] ?? '') . ' ' . ($_SESSION['user']['nom'] ?? ''))) ?: (string) ($_SESSION['user']['login'] ?? '');

// ── Enregistrement d'un billet ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $action = post('action');
    if ($action === 'annuler') {
        $b = billet_charger((int) post('id'));
        if ($b && !$b['annule']) {
            db_exec("UPDATE billet SET annule=1 WHERE id=?", [$b['id']]);
            journaliser_action('billet_annule', null, $b['numero'] . ' — ' . $b['nom']);
            flash_set('succes', 'Billet ' . $b['numero'] . ' annulé (il reste dans le registre, barré).');
        }
        rediriger($ici . '?type=' . $type);
    }
    if ($action === 'retour' || $action === 'retour_annuler') {
        $b = billet_charger((int) post('id'));
        $retour = $_GET; unset($retour['imprimer']);
        if ($b && !$b['annule'] && in_array($b['type'], BILLET_TYPES_RETOUR, true)) {
            if ($action === 'retour') {
                $h = preg_match('/^\d{2}:\d{2}$/', post('heure_retour')) ? post('heure_retour') : date('H:i');
                db_exec("UPDATE billet SET retour_le=?, retour_par=? WHERE id=?",
                    [$b['date_billet'] . ' ' . $h . ':00', (string) ($_SESSION['user']['login'] ?? ''), $b['id']]);
                journaliser_action('billet_retour', null, $b['numero'] . ' — ' . $b['nom'] . ' — ' . $h);
                flash_set('succes', $b['nom'] . ' : retour noté à ' . $h . '.');
            } else {
                db_exec("UPDATE billet SET retour_le=NULL, retour_par=NULL WHERE id=?", [$b['id']]);
                flash_set('succes', $b['nom'] . ' : retour effacé.');
            }
        }
        rediriger($ici . '?' . http_build_query($retour));
    }
    // Élèves : un billet par élève coché. Personnel : un seul agent.
    $cibles = [];
    if ($T['pour'] === 'eleve') {
        $par_id = array_column(ed_eleves(), null, 'id');
        foreach ((array) ($_POST['id_eleve'] ?? []) as $ide) if (isset($par_id[(int) $ide])) $cibles[(int) $ide] = $par_id[(int) $ide];
        if (!$cibles) { flash_set('erreur', 'Choisissez au moins un élève.'); rediriger($ici . '?type=' . $type); }
    } else {
        $p = null;
        foreach (ed_personnel() as $x) if ((int) $x['id'] === (int) post('id_personnel')) $p = $x;
        if (!$p) { flash_set('erreur', 'Choisissez un membre du personnel.'); rediriger($ici . '?type=' . $type); }
        $cibles[] = $p;
    }
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', post('date_billet')) ? post('date_billet') : date('Y-m-d');
    $date_fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', post('date_fin')) ? post('date_fin') : null;
    $heure = preg_match('/^\d{2}:\d{2}$/', post('heure')) ? post('heure') : null;
    $heure2 = preg_match('/^\d{2}:\d{2}$/', post('heure2')) ? post('heure2') : null;
    $ids = []; $numeros = []; $sms_ok = $sms_attente = $sms_echec = 0;
    foreach ($cibles as $c) {
        $tels = [];
        if ($T['pour'] === 'eleve') {
            $id_eleve = (int) $c['id']; $id_pers = null; $nom = ed_nom($c); $classe = (string) $c['classe']; $ident = ed_ident_doc($c);
            $tels = array_column(contacts_parents_eleve($id_eleve), 'tel');
        } else {
            $id_eleve = null; $id_pers = (int) $c['id']; $nom = ed_nom($c); $classe = (string) ($c['fonction'] ?? ''); $ident = (string) ($c['matricule'] ?? '');
        }
        $numero = billet_numero_suivant($type, $an['libelle']);
        db_exec("INSERT INTO billet (type, numero, annee, id_eleve, id_personnel, nom, classe, identifiant, date_billet, date_fin, heure, heure2,
                                     personne, motif, signataire, cree_par, cree_le) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())",
            [$type, $numero, $an['libelle'], $id_eleve, $id_pers, $nom, $classe ?: null, $ident ?: null, $date, $date_fin, $heure, $heure2,
             mb_substr(post('personne'), 0, 150) ?: null, mb_substr(post('motif'), 0, 255) ?: null, mb_substr(post('signataire'), 0, 150) ?: null,
             (string) ($_SESSION['user']['login'] ?? '')]);
        $id = (int) db_last_id();
        $ids[] = $id; $numeros[] = $numero;
        journaliser_action('billet_emis', null, $numero . ' — ' . $T['libelle'] . ' — ' . $nom);
        // SMS au parent (sortie, infirmerie)
        if (post('sms') === '1' && $tels && in_array($type, ['sortie', 'infirmerie'], true)) {
            $mods = sms_modeles();
            $txt = sms_rendre($mods[$type][sms_langue((int) ($c['id_classe'] ?? 0))], ['eleve' => $nom, 'classe' => $classe,
                'date' => date('d/m/Y', strtotime($date)), 'heure' => $heure ?: '-', 'motif' => post('motif') ?: '-']);
            $r = sms_envoyer($type, $id_eleve, $nom, $tels[0], $txt, 'billet');
            db_exec("UPDATE billet SET sms=? WHERE id=?", [$r['ok'] ? $tels[0] : (!empty($r['attente']) ? 'attente' : 'échec'), $id]);
            if ($r['ok']) $sms_ok++; elseif (!empty($r['attente'])) $sms_attente++; else $sms_echec++;
        }
    }
    $msg = count($ids) > 1
        ? count($ids) . ' billets enregistrés (' . $numeros[0] . ' à ' . end($numeros) . ').'
        : $T['libelle'] . ' ' . $numeros[0] . ' enregistré.';
    if ($sms_ok) $msg .= ' SMS envoyé' . ($sms_ok > 1 ? 's' : '') . ' : ' . $sms_ok . '.';
    if ($sms_attente) $msg .= ' SMS en attente : ' . $sms_attente . '.';
    if ($sms_echec) $msg .= ' SMS non envoyé' . ($sms_echec > 1 ? 's' : '') . ' : ' . $sms_echec . '.';
    flash_set('succes', $msg);
    rediriger($ici . '?type=' . $type . '&imprimer=' . implode(',', $ids));
}

// ── Données de la page ──
$eleves = $T['pour'] === 'eleve' ? ed_eleves() : [];
$personnel = $T['pour'] === 'personnel' ? ed_personnel() : [];
$q = trim((string) ($_GET['q'] ?? ''));
$du = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['du'] ?? '') ? $_GET['du'] : '';
$au = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['au'] ?? '') ? $_GET['au'] : '';
$w = ['type=?', 'annee=?']; $p = [$type, $an['libelle']];
if ($q !== '') { $w[] = '(nom LIKE ? OR numero LIKE ? OR classe LIKE ? OR motif LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%", "%$q%"); }
if ($du) { $w[] = 'date_billet >= ?'; $p[] = $du; }
if ($au) { $w[] = 'date_billet <= ?'; $p[] = $au; }
$avec_retour = in_array($type, BILLET_TYPES_RETOUR, true);
$non_rentres = $avec_retour && !empty($_GET['nr']);
if ($non_rentres) $w[] = 'retour_le IS NULL AND annule=0';
$nb_dehors = $avec_retour ? (int) db_val("SELECT COUNT(*) FROM billet WHERE type=? AND annee=? AND annule=0 AND retour_le IS NULL AND date_billet=CURDATE()", [$type, $an['libelle']]) : 0;
$registre = db_all("SELECT * FROM billet WHERE " . implode(' AND ', $w) . " ORDER BY date_billet DESC, id DESC LIMIT 300", $p);
$compteurs = [];
foreach (db_all("SELECT type, COUNT(*) n FROM billet WHERE annee=? AND annule=0 GROUP BY type", [$an['libelle']]) as $r) $compteurs[$r['type']] = (int) $r['n'];
// Élèves les plus concernés (sorties / retards) : repérage des abus.
$frequents = $T['pour'] === 'eleve' ? db_all("SELECT nom, classe, COUNT(*) n FROM billet WHERE type=? AND annee=? AND annule=0 GROUP BY id_eleve, nom, classe HAVING n >= 3 ORDER BY n DESC LIMIT 8", [$type, $an['libelle']]) : [];
$motifs = [
    'sortie' => ['Malade', 'Convocation des parents', 'Rendez-vous médical', 'Décès / deuil', 'Évènement familial', 'Exclusion temporaire'],
    'entree' => ['Retard', 'Retour de maladie', 'Retour d\'exclusion', 'Transport', 'Pluie'],
    'infirmerie' => ['Maux de tête', 'Fièvre', 'Maux de ventre', 'Blessure', 'Malaise', 'Crise de paludisme'],
    'autorisation' => ['Raison de santé', 'Évènement familial', 'Formation / séminaire', 'Démarche administrative', 'Décès / deuil'],
][$type];
$sms_possible = in_array($type, ['sortie', 'infirmerie'], true);
$sms_coche = $sms_possible && (sms_gw_actif() || !empty(sms_modeles()[$type]['auto']));

$titre_page = 'Billets & autorisations';
require_once __DIR__ . '/../../../../noyau/layout/header.php';
?>
<div class="page-titre d-flex justify-content-between align-items-center flex-wrap gap-2">
  <div>
    <h4><i class="bi bi-ticket-perforated me-1 text-primary"></i>Billets &amp; autorisations</h4>
    <div class="sub">Souche gardée par l'école, volet remis à l'intéressé. Année <?= h($an['libelle']) ?>.</div>
  </div>
</div>

<?= flash_html() ?>

<ul class="nav nav-tabs mb-3" style="border-bottom:2px solid #e5e7eb">
  <?php foreach (BILLET_TYPES as $k => $t): ?>
  <li class="nav-item">
    <a class="nav-link <?= $type === $k ? 'active' : '' ?>" href="?type=<?= $k ?>">
      <i class="bi bi-<?= $t['icone'] ?> me-1"></i><?= h($t['libelle']) ?>
      <?php if (!empty($compteurs[$k])): ?><span class="badge bg-light text-dark ms-1"><?= $compteurs[$k] ?></span><?php endif; ?>
    </a>
  </li>
  <?php endforeach; ?>
</ul>

<div class="card mb-3">
  <div class="card-body">
    <div class="section-titre"><i class="bi bi-plus-circle me-1"></i>Nouveau — <?= h($T['libelle']) ?></div>
    <form method="post" autocomplete="off" id="b-form">
      <?= csrf_champ() ?>
      <div class="row g-3">
        <div class="col-lg-5">
          <?php if ($T['pour'] === 'eleve'): ?>
          <div class="mb-2">
            <label class="form-label">Classe <span class="text-danger">*</span></label>
            <select class="form-select form-select-sm" id="b-classe">
              <option value="">— Choisir la classe —</option>
              <?php foreach (array_unique(array_column($eleves, 'classe', 'id_classe')) as $idc => $lib): ?>
                <option value="<?= (int) $idc ?>"><?= h($lib) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="d-none" id="b-zone">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label class="form-label mb-0">Élève(s) <span class="text-danger">*</span></label>
              <small class="text-muted" id="b-nb"></small>
            </div>
            <input type="search" class="form-control form-control-sm mb-1" id="b-filtre" placeholder="Rechercher…">
            <div id="b-eleves" style="max-height:210px;overflow:auto;border:1px solid #dee2e6;border-radius:6px;padding:4px 8px;font-size:.85rem">
              <?php foreach ($eleves as $e): ?>
              <label class="d-none b-el py-1" style="display:block;cursor:pointer" data-classe="<?= (int) $e['id_classe'] ?>">
                <input type="checkbox" class="form-check-input me-1" name="id_eleve[]" value="<?= (int) $e['id'] ?>"><?= h(ed_nom($e)) ?>
                <?php if (ed_ident($e) !== ''): ?><span class="text-muted small ms-1"><?= h(ed_ident($e)) ?></span><?php endif; ?>
              </label>
              <?php endforeach; ?>
            </div>
          </div>
          <?php else: ?>
          <label class="form-label">Membre du personnel <span class="text-danger">*</span></label>
          <select name="id_personnel" class="form-select form-select-sm" required>
            <option value="">— Choisir —</option>
            <?php foreach ($personnel as $x): ?><option value="<?= (int) $x['id'] ?>"><?= h(ed_nom($x) . ($x['fonction'] ? ' — ' . $x['fonction'] : '')) ?></option><?php endforeach; ?>
          </select>
          <?php endif; ?>
        </div>
        <div class="col-lg-7">
          <div class="row g-2">
            <div class="col-sm-4">
              <label class="form-label"><?= $type === 'autorisation' ? 'Du' : 'Date' ?></label>
              <input type="date" name="date_billet" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
            </div>
            <?php if ($type === 'autorisation'): ?>
            <div class="col-sm-4">
              <label class="form-label">Au</label>
              <input type="date" name="date_fin" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
            </div>
            <?php endif; ?>
            <div class="col-sm-<?= $type === 'autorisation' ? '2' : '4' ?>">
              <label class="form-label text-nowrap"><?= h($T['heure']) ?></label>
              <input type="time" name="heure" class="form-control form-control-sm" value="<?= $type === 'autorisation' ? '' : date('H:i') ?>">
            </div>
            <?php if ($T['heure2'] !== ''): ?>
            <div class="col-sm-<?= $type === 'autorisation' ? '2' : '4' ?>">
              <label class="form-label text-nowrap"><?= h($T['heure2']) ?></label>
              <input type="time" name="heure2" class="form-control form-control-sm">
            </div>
            <?php endif; ?>
            <div class="col-sm-<?= $T['personne'] !== '' ? '6' : '12' ?>">
              <label class="form-label">Motif</label>
              <input type="text" name="motif" class="form-control form-control-sm" maxlength="255" list="motifs-<?= $type ?>">
              <datalist id="motifs-<?= $type ?>"><?php foreach ($motifs as $m): ?><option value="<?= h($m) ?>"><?php endforeach; ?></datalist>
            </div>
            <?php if ($T['personne'] !== ''): ?>
            <div class="col-sm-6">
              <label class="form-label"><?= h($T['personne']) ?></label>
              <input type="text" name="personne" class="form-control form-control-sm" maxlength="150">
            </div>
            <?php endif; ?>
            <div class="col-sm-6">
              <label class="form-label">Signataire</label>
              <input type="text" name="signataire" class="form-control form-control-sm" maxlength="150" value="<?= h($moi) ?>">
            </div>
            <div class="col-sm-6 d-flex flex-column justify-content-end gap-2">
              <?php if ($sms_possible): ?>
              <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" name="sms" value="1" id="b-sms" <?= $sms_coche ? 'checked' : '' ?>>
                <label class="form-check-label small" for="b-sms">Prévenir le parent par SMS<?= sms_gw_actif() ? '' : ' (en attente : SMS non configuré)' ?></label>
              </div>
              <?php endif; ?>
              <div><button class="btn btn-primary btn-sm"><i class="bi bi-printer me-1"></i>Enregistrer et imprimer</button></div>
            </div>
          </div>
        </div>
      </div>
    </form>
    <?php if ($frequents): ?>
    <div class="border-top mt-3 pt-2 small">
      <i class="bi bi-exclamation-triangle text-warning me-1"></i><span class="text-muted">Souvent concernés cette année :</span>
      <?php foreach ($frequents as $f): ?>
        <span class="ms-2 text-nowrap"><?= h($f['nom']) ?> <span class="text-muted">(<?= h($f['classe']) ?>)</span> <span class="badge bg-warning text-dark"><?= (int) $f['n'] ?></span></span>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3">
  <div class="col-12">
    <?php if ($nb_dehors): ?>
    <div class="alert alert-warning py-2 small d-flex justify-content-between align-items-center">
      <span><i class="bi bi-exclamation-circle me-1"></i><?= $nb_dehors ?> élève(s) pas encore rentré(s) aujourd'hui.</span>
      <a href="?type=<?= $type ?>&nr=1&du=<?= date('Y-m-d') ?>&au=<?= date('Y-m-d') ?>" class="alert-link">Voir</a>
    </div>
    <?php endif; ?>
    <div class="card">
      <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
          <div class="section-titre mb-0"><i class="bi bi-journal-text me-1"></i>Registre — <?= h($T['libelle']) ?> (<?= count($registre) ?>)</div>
          <form method="get" class="d-flex flex-wrap gap-1">
            <input type="hidden" name="type" value="<?= $type ?>">
            <input type="search" name="q" class="form-control form-control-sm" style="width:150px" placeholder="Nom, n°, motif…" value="<?= h($q) ?>">
            <input type="date" name="du" class="form-control form-control-sm" style="width:135px" value="<?= h($du) ?>" title="Du">
            <input type="date" name="au" class="form-control form-control-sm" style="width:135px" value="<?= h($au) ?>" title="Au">
            <?php if ($avec_retour): ?>
            <div class="form-check d-flex align-items-center ms-1 mb-0">
              <input class="form-check-input me-1" type="checkbox" name="nr" value="1" id="b-nr" <?= $non_rentres ? 'checked' : '' ?> onchange="this.form.submit()">
              <label class="form-check-label small" for="b-nr">Pas rentrés</label>
            </div>
            <?php endif; ?>
            <button class="btn btn-outline-primary btn-sm"><i class="bi bi-search"></i></button>
          </form>
          <button type="button" class="btn btn-primary btn-sm d-none" id="b-imp-sel"><i class="bi bi-printer me-1"></i>Imprimer (<span>0</span>)</button>
        </div>
        <div class="table-responsive">
          <table class="table table-abz table-hover table-sm align-middle mb-0" style="font-size:.82rem">
            <thead><tr><th style="width:24px"><input type="checkbox" class="form-check-input" id="b-tout" title="Tout cocher"></th><th>N°</th><th>Date</th><th><?= $T['pour'] === 'eleve' ? 'Élève' : 'Agent' ?></th><th>Motif</th><?php if ($avec_retour): ?><th>Retour</th><?php endif; ?><th class="text-end"></th></tr></thead>
            <tbody>
            <?php foreach ($registre as $b): ?>
              <tr style="<?= $b['annule'] ? 'text-decoration:line-through;opacity:.55' : '' ?>">
                <td><?php if (!$b['annule']): ?><input type="checkbox" class="form-check-input b-imp" value="<?= (int) $b['id'] ?>"><?php endif; ?></td>
                <td class="text-nowrap fw-semibold"><?= h($b['numero']) ?></td>
                <td class="text-nowrap"><?= h(date('d/m/Y', strtotime($b['date_billet']))) ?><?= $b['heure'] ? ' <span class="text-muted">' . h($b['heure']) . '</span>' : '' ?></td>
                <td><?= h($b['nom']) ?><?php if ($b['classe']): ?> <span class="text-muted">— <?= h($b['classe']) ?></span><?php endif; ?>
                  <?php if ($b['sms'] && $b['sms'] !== 'échec'): ?><i class="bi bi-chat-dots text-success ms-1" title="SMS envoyé au <?= h($b['sms']) ?>"></i><?php endif; ?></td>
                <td><?= h((string) $b['motif']) ?></td>
                <?php if ($avec_retour): ?>
                <td class="text-nowrap">
                  <?php if ($b['retour_le']): ?>
                    <span class="badge bg-success-subtle text-success-emphasis" title="Noté par <?= h((string) $b['retour_par']) ?>"><i class="bi bi-check2 me-1"></i>Rentré à <?= h(substr($b['retour_le'], 11, 5)) ?></span>
                    <form method="post" style="display:inline" onsubmit="return confirm('Effacer ce retour ?')">
                      <?= csrf_champ() ?><input type="hidden" name="action" value="retour_annuler"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                      <button class="btn btn-link btn-sm p-0 text-muted" title="Effacer le retour"><i class="bi bi-x"></i></button>
                    </form>
                  <?php elseif (!$b['annule']): ?>
                    <form method="post" class="d-inline-flex gap-1">
                      <?= csrf_champ() ?><input type="hidden" name="action" value="retour"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                      <input type="time" name="heure_retour" class="form-control form-control-sm b-heure-retour" style="width:88px;padding:1px 4px" value="<?= date('H:i') ?>">
                      <button class="btn btn-sm btn-outline-success" style="padding:1px 7px" title="Noter le retour en classe">Rentré</button>
                    </form>
                  <?php endif; ?>
                </td>
                <?php endif; ?>
                <td class="text-end text-nowrap">
                  <button type="button" class="btn btn-sm btn-light" style="padding:2px 7px" title="Imprimer (souche + volet)"
                          onclick="afficherApercu('<?= APP_URL ?>/secondaire/commun/pages/billets/pdf.php?id=<?= (int) $b['id'] ?>', <?= h(json_encode($b['numero'])) ?>, 'billet', 'portrait')"><i class="bi bi-printer"></i></button>
                  <?php if (!$b['annule']): ?>
                  <form method="post" style="display:inline" onsubmit="return confirm('Annuler le billet <?= h($b['numero']) ?> ? Il restera dans le registre, barré.')">
                    <?= csrf_champ() ?><input type="hidden" name="action" value="annuler"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                    <button class="btn btn-sm btn-light" style="padding:2px 7px" title="Annuler"><i class="bi bi-x-circle text-danger"></i></button>
                  </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$registre): ?><tr><td colspan="<?= $avec_retour ? 7 : 6 ?>" class="text-center text-muted py-3">Aucun billet pour ces critères.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const urlPdf = ids => '<?= APP_URL ?>/secondaire/commun/pages/billets/pdf.php?ids=' + ids.join(',');

  // Formulaire : classe, puis élèves de la classe
  const selClasse = document.getElementById('b-classe');
  if (selClasse) {
    const zone = document.getElementById('b-zone'), filtre = document.getElementById('b-filtre'), nb = document.getElementById('b-nb');
    const lignes = [...document.querySelectorAll('.b-el')];
    const compter = () => { const n = lignes.filter(l => l.querySelector('input').checked).length; nb.textContent = n ? n + ' choisi(s)' : ''; };
    const afficher = () => {
      const c = selClasse.value, q = filtre.value.trim().toLowerCase();
      zone.classList.toggle('d-none', !c);
      lignes.forEach(l => {
        const ok = l.dataset.classe === c;
        if (!ok) l.querySelector('input').checked = false;   // pas de mélange entre classes
        l.classList.toggle('d-none', !ok || (q && !l.textContent.toLowerCase().includes(q)));
      });
      compter();
    };
    selClasse.addEventListener('change', () => { filtre.value = ''; afficher(); });
    filtre.addEventListener('input', afficher);
    lignes.forEach(l => l.querySelector('input').addEventListener('change', compter));
    document.getElementById('b-form').addEventListener('submit', e => {
      if (!lignes.some(l => l.querySelector('input').checked)) { e.preventDefault(); alert('Choisissez au moins un élève.'); }
    });
  }

  // Heure de retour : l'heure du clic, sauf si elle a été modifiée à la main
  document.querySelectorAll('.b-heure-retour').forEach(i => {
    let auto = true;
    i.addEventListener('input', () => auto = false);
    i.form.addEventListener('submit', () => { if (auto) { const d = new Date(); i.value = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0'); } });
  });

  // Registre : impression groupée
  const cases = [...document.querySelectorAll('.b-imp')], btn = document.getElementById('b-imp-sel');
  const majBtn = () => { const n = cases.filter(c => c.checked).length; btn.classList.toggle('d-none', !n); btn.querySelector('span').textContent = n; };
  cases.forEach(c => c.addEventListener('change', majBtn));
  document.getElementById('b-tout')?.addEventListener('change', e => { cases.forEach(c => c.checked = e.target.checked); majBtn(); });
  btn.addEventListener('click', () => {
    const ids = cases.filter(c => c.checked).map(c => c.value);
    if (ids.length && typeof afficherApercu === 'function') afficherApercu(urlPdf(ids), 'Billets', 'billets', 'portrait');
  });

<?php $a_imprimer = array_values(array_filter(array_map('intval', explode(',', (string) ($_GET['imprimer'] ?? ''))))); if ($a_imprimer): ?>
  if (typeof afficherApercu === 'function') afficherApercu(urlPdf(<?= json_encode($a_imprimer) ?>), 'Billet', 'billet', 'portrait');
<?php endif; ?>
});
</script>

<?php require_once __DIR__ . '/../../../../noyau/layout/footer.php'; ?>
