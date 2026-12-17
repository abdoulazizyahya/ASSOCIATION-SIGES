<?php
// association/restauration_locale.php — importer en une fois les sauvegardes de
// PLUSIEURS écoles depuis l'ordinateur ou une clé USB (17/12/2026).
// On choisit un dossier (chaque fichier est rapproché de son école par son nom)
// ou un fichier école par école, puis « Importer ». Propriétaire uniquement.
//   op=preparer  mdp, comprend, ids     → jeton valable 3 h pour ces écoles seulement
//   op=morceau   jeton, id, debut, data → envoi par morceaux (limite d'upload de l'hébergeur)
//   op=importer  jeton, id, nom, octets → ecole_restaurer_fichier()
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../noyau/connexion.php';
require_once __DIR__ . '/../noyau/fonctions.php';
require_once __DIR__ . '/_layout.php';
require_once __DIR__ . '/../bd/lib/ecole_maintenance.php';
exiger_proprietaire_association();

function _rl_octets(string $cle): int {
    $v = trim((string) ini_get($cle)); $n = (int) $v;
    $u = strtoupper(substr($v, -1));
    return $u === 'G' ? $n << 30 : ($u === 'M' ? $n << 20 : ($u === 'K' ? $n << 10 : $n));
}
$limites = array_filter([_rl_octets('upload_max_filesize'), (int) (_rl_octets('post_max_size') * 0.9)]);
$morceau = max(65536, min(array_merge([2 * 1024 * 1024], $limites)));
$attente = ecole_maint_dir_backup() . '/import_attente';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rep = function (array $r, int $code = 200) {
        while (ob_get_level() > 0) ob_end_clean();
        http_response_code($code); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
        echo json_encode($r, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit;
    };
    csrf_verifier();
    $op = (string) ($_POST['op'] ?? '');

    if ($op === 'preparer') {
        $m = membre_connecte(); $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        if (($s = assoc_login_bloque($m['login'] ?? null, $ip)) > 0) $rep(['ok' => false, 'message' => 'Trop d\'essais : réessayez dans ' . (int) ceil($s / 60) . ' min.'], 429);
        $hash = assoc_val("SELECT pwd_hash FROM membre WHERE id=?", [$m['id'] ?? 0]);
        if (!$hash || !password_verify((string) ($_POST['mdp'] ?? ''), $hash)) {
            assoc_login_echec_noter($m['login'] ?? null, $ip);
            $rep(['ok' => false, 'message' => 'Mot de passe incorrect.'], 403);
        }
        if (empty($_POST['comprend'])) $rep(['ok' => false, 'message' => 'Cochez la case de confirmation.'], 400);
        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) ($_POST['ids'] ?? ''))))));
        if (!$ids) $rep(['ok' => false, 'message' => 'Aucune école choisie.'], 400);
        if (!is_dir($attente) && !@mkdir($attente, 0775, true)) $rep(['ok' => false, 'message' => 'Dossier d\'attente impossible à créer sur le serveur.'], 500);
        foreach (glob($attente . '/*.part') ?: [] as $f) if (@filemtime($f) < time() - 86400) @unlink($f);
        $jeton = bin2hex(random_bytes(16));
        $_SESSION['restauration_locale'] = ['jeton' => $jeton, 'ids' => $ids, 'fin' => time() + 3 * 3600];
        $rep(['ok' => true, 'jeton' => $jeton]);
    }

    $aut = $_SESSION['restauration_locale'] ?? null;
    $id  = (int) ($_POST['id'] ?? 0);
    if (!$aut || $aut['fin'] < time() || !hash_equals($aut['jeton'], (string) ($_POST['jeton'] ?? '')) || !in_array($id, $aut['ids'], true)) {
        $rep(['ok' => false, 'message' => 'Autorisation expirée : recommencez.'], 403);
    }
    $part = $attente . '/' . $aut['jeton'] . '_' . $id . '.part';

    if ($op === 'morceau') {
        session_write_close();
        $f = $_FILES['data'] ?? null; $debut = (int) ($_POST['debut'] ?? 0);
        if (!$f || $f['error'] !== UPLOAD_ERR_OK) $rep(['ok' => false, 'message' => 'Envoi interrompu.'], 400);
        clearstatcache();
        if ($debut === 0) @unlink($part);
        elseif (!is_file($part) || filesize($part) !== $debut) $rep(['ok' => false, 'message' => 'Envoi désordonné : recommencez.'], 409);
        $src = fopen($f['tmp_name'], 'rb'); $dst = fopen($part, 'ab');
        $n = $src && $dst ? stream_copy_to_stream($src, $dst) : false;
        if ($dst) fclose($dst);
        if ($n !== (int) $f['size']) $rep(['ok' => false, 'message' => 'Écriture impossible sur le serveur (espace disque ?).'], 500);
        $rep(['ok' => true]);
    }

    if ($op === 'importer') {
        // Une autorisation = un seul import par école.
        $_SESSION['restauration_locale']['ids'] = array_values(array_diff($aut['ids'], [$id]));
        session_write_close();
        @set_time_limit(0); @ignore_user_abort(true); @ini_set('memory_limit', '1024M');
        register_shutdown_function(function () use ($part) { @unlink($part); });
        clearstatcache();
        $nom = basename(str_replace('\\', '/', (string) ($_POST['nom'] ?? '')));
        if (!is_file($part) || filesize($part) !== (int) ($_POST['octets'] ?? -1)) $rep(['ok' => false, 'message' => 'Fichier reçu incomplet : recommencez.'], 400);
        if (!preg_match('/\.(sql(\.gz)?|zip)$/i', $nom)) $rep(['ok' => false, 'message' => 'Type de fichier refusé.'], 400);
        try { $r = ecole_restaurer_fichier($id, $part, $nom); }
        catch (\Throwable $ex) { $r = ['ok' => false, 'message' => $ex->getMessage(), 'backup' => null]; }
        $code = (string) assoc_val("SELECT code FROM etablissement WHERE id=?", [$id]);
        journaliser_action($r['ok'] ? 'ecole_bd_import' : 'ecole_bd_import_echec', $id,
            mb_substr($code . ' ← ' . $nom . ' — ' . $r['message'], 0, 240));
        $rep(['ok' => $r['ok'], 'message' => $r['message']]);
    }
    $rep(['ok' => false, 'message' => 'Demande inconnue.'], 400);
}

$ecoles = assoc_all("SELECT id, code, nom, db_name, actif FROM etablissement ORDER BY actif DESC, nom");
asso_haut('Importer des sauvegardes');
?>
<div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-octagon me-1"></i>
  Les données actuelles de chaque école importée sont <strong>remplacées</strong> par celles du fichier : tout ce qui a été saisi depuis cette sauvegarde disparaît.
  L'état actuel est d'abord sauvegardé sur le serveur.</div>

<div class="asso-card mb-3">
  <strong class="small d-block mb-2">1. Choisir les fichiers</strong>
  <button type="button" class="btn btn-primary btn-sm rl-cmd" onclick="document.getElementById('rl_dossier').click()"><i class="bi bi-folder2-open me-1"></i>Choisir un dossier de sauvegardes</button>
  <span class="small text-muted2 ms-2">ou choisissez un fichier école par école dans le tableau</span>
  <input type="file" id="rl_dossier" class="d-none" webkitdirectory multiple>
  <input type="file" id="rl_fichier" class="d-none" accept=".zip,.gz,.sql">
  <div class="small mt-2" id="rl_lu" role="status"></div>
</div>

<div class="asso-card p-0 mb-3">
  <div class="d-flex align-items-center gap-2 p-3 pb-2">
    <strong class="small">2. Écoles à importer</strong>
    <button type="button" class="btn btn-sm btn-outline-light ms-auto py-0 rl-cmd" onclick="rlTout(true)">Tout cocher</button>
    <button type="button" class="btn btn-sm btn-outline-light py-0 rl-cmd" onclick="rlTout(false)">Tout décocher</button>
  </div>
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0" style="font-size:.83rem">
      <thead><tr><th></th><th>École</th><th>Fichier</th><th>Résultat</th></tr></thead>
      <tbody>
      <?php foreach ($ecoles as $e): $i = (int) $e['id']; ?>
        <tr data-id="<?= $i ?>" data-code="<?= h($e['code']) ?>" data-db="<?= h(strtolower($e['db_name'])) ?>">
          <td style="width:36px" class="ps-3"><input type="checkbox" class="form-check-input rl-case" id="rl_<?= $i ?>" disabled onchange="rlMaj()"></td>
          <td><label for="rl_<?= $i ?>"><?= h($e['nom']) ?> <span class="font-monospace text-muted2"><?= h($e['code']) ?></span><?= $e['actif'] ? '' : ' <span class="text-muted2">inactive</span>' ?></label></td>
          <td style="min-width:260px"><div class="d-flex gap-1">
            <select class="form-select form-select-sm rl-sel d-none" aria-label="Fichier" onchange="rlMaj()"></select>
            <button type="button" class="btn btn-sm btn-outline-light rl-cmd text-nowrap" onclick="rlParcourir(<?= $i ?>)"><i class="bi bi-file-earmark-arrow-up me-1"></i>Parcourir</button></div></td>
          <td class="rl-etat pe-3"></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<form class="asso-card" id="rl_form" style="max-width:640px" onsubmit="rlLancer(event)">
  <strong class="small d-block mb-2">3. Confirmer</strong>
  <div class="form-check mb-2">
    <input class="form-check-input rl-cmd" type="checkbox" id="rl_ok" required>
    <label class="form-check-label small" for="rl_ok">Je comprends que les données actuelles des écoles cochées seront remplacées.</label>
  </div>
  <div class="d-flex flex-wrap gap-2 align-items-end">
    <div><label class="form-label small mb-1" for="rl_mdp">Votre mot de passe</label>
      <input type="password" id="rl_mdp" class="form-control form-control-sm rl-cmd" style="width:220px" autocomplete="current-password" required></div>
    <button class="btn btn-danger btn-sm" id="rl_go" disabled><i class="bi bi-cloud-upload me-1"></i><span>Importer</span></button>
  </div>
  <div class="small mt-2" id="rl_bilan" role="status"></div>
  <p class="small text-muted2 mt-2 mb-0">Chaque école est fermée aux utilisateurs pendant son import, puis rouverte. Gardez cette page ouverte jusqu'à la fin. L'annuaire ne s'importe pas ici.</p>
</form>
<script>
const RL_EN = <?= langue_interface() === 'en' ? 'true' : 'false' ?>, L = (fr, en) => RL_EN ? en : fr;
const RL_CSRF = <?= json_encode(csrf_generer()) ?>, RL_MORCEAU = <?= (int) $morceau ?>;
const rlLignes = () => [...document.querySelectorAll('tr[data-id]')];
const rlLigne = id => document.querySelector('tr[data-id="' + id + '"]');
const rlFichiers = {};   // id école → [{f, date, type}]
let rlCible = 0, rlOccupe = false;

const rlTaille = o => o < 1048576 ? Math.max(1, Math.round(o / 1024)) + L(' Ko', ' KB') : (o / 1048576).toFixed(1) + L(' Mo', ' MB');
// Date de la sauvegarde : dans le nom du fichier, sinon du dossier, sinon date du fichier
function rlDate(f) {
  for (const t of [f.name, f.webkitRelativePath || '']) {
    const m = t.match(/(20\d{2})(\d{2})(\d{2})_(\d{2})(\d{2})\d{2}/) || t.match(/(20\d{2})-(\d{2})-(\d{2})_(\d{2})h(\d{2})/);
    if (m) return new Date(+m[1], m[2] - 1, +m[3], +m[4], +m[5]);
  }
  return new Date(f.lastModified);
}
// École d'un fichier : code au début du nom (EC1_…), sinon nom de la base
function rlEcole(nom) {
  const n = nom.toLowerCase(), debut = n.split(/[_.]/)[0];
  const r = rlLignes().find(l => l.dataset.code.toLowerCase().replace(/[^a-z0-9]/g, '') === debut);
  if (r) return r;
  return rlLignes().filter(l => n.includes(l.dataset.db)).sort((a, b) => b.dataset.db.length - a.dataset.db.length)[0] || null;
}
const rlObjet = f => ({ f, date: rlDate(f), type: /\.zip$/i.test(f.name) ? L('complète', 'full') : /_simple_/i.test(f.name) ? L('simple', 'simple') : L('base', 'database') });
function rlRendre(id, choisi) {
  const tr = rlLigne(id), sel = tr.querySelector('.rl-sel'), c = tr.querySelector('.rl-case');
  sel.replaceChildren(...rlFichiers[id].map((o, i) => new Option(o.date.toLocaleString(L('fr-FR', 'en-GB'), { dateStyle: 'short', timeStyle: 'short' }) + ' · ' + o.type + ' · ' + rlTaille(o.f.size), i)));
  sel.value = choisi;
  sel.classList.remove('d-none'); c.disabled = false; c.checked = true;
  tr.querySelector('.rl-etat').textContent = '';
}
function rlDossier(lus) {
  const sauv = lus.filter(f => /\.(zip|sql|sql\.gz)$/i.test(f.name));
  const trouves = {}; let annuaire = 0, inconnus = 0;
  for (const f of sauv) {
    if (/^(annuaire|assoc)_/i.test(f.name)) { annuaire++; continue; }
    const tr = /^avant_/i.test(f.name) ? null : rlEcole(f.name);
    if (!tr) { inconnus++; continue; }
    (trouves[tr.dataset.id] = trouves[tr.dataset.id] || []).push(rlObjet(f));
  }
  for (const id in trouves) {   // la plus récente d'abord ; à date égale, la complète
    rlFichiers[id] = trouves[id].sort((a, b) => b.date - a.date || (/\.zip$/i.test(b.f.name) - /\.zip$/i.test(a.f.name)));
    rlRendre(id, 0);
  }
  const n = Object.keys(trouves).length, d = document.getElementById('rl_lu');
  d.className = 'small mt-2 ' + (n ? 'text-success' : 'text-danger');
  d.textContent = (n ? n + L(' école(s) reconnue(s).', ' school(s) recognised.') : L('Aucune sauvegarde d\'école reconnue dans ce dossier.', 'No school backup recognised in this folder.'))
    + (annuaire ? L(' Annuaire ignoré.', ' Directory ignored.') : '')
    + (inconnus ? ' ' + inconnus + L(' fichier(s) non reconnu(s) : utilisez « Parcourir » pour les associer à une école.', ' file(s) not recognised: use "Browse" to link them to a school.') : '');
  rlMaj();
}
document.getElementById('rl_dossier').addEventListener('change', e => { const l = [...e.target.files]; e.target.value = ''; rlDossier(l); });
function rlParcourir(id) { rlCible = id; document.getElementById('rl_fichier').click(); }
document.getElementById('rl_fichier').addEventListener('change', e => {
  const f = e.target.files[0]; e.target.value = '';
  if (!f) return;
  if (!/\.(zip|sql|sql\.gz)$/i.test(f.name)) { rlEtat(rlCible, 'text-danger', L('fichier .zip, .sql.gz ou .sql attendu', '.zip, .sql.gz or .sql file expected')); return; }
  rlFichiers[rlCible] = [rlObjet(f), ...(rlFichiers[rlCible] || [])];
  rlRendre(rlCible, 0); rlMaj();
});
function rlTout(v) { document.querySelectorAll('.rl-case:not(:disabled)').forEach(c => { c.checked = v; }); rlMaj(); }
const rlCochees = () => rlLignes().filter(l => l.querySelector('.rl-case').checked);
function rlMaj() {
  const n = rlCochees().length, b = document.getElementById('rl_go');
  b.disabled = !n || rlOccupe;
  b.querySelector('span').textContent = n ? L('Importer ' + n + ' école(s)', 'Import ' + n + ' school(s)') : L('Importer', 'Import');
  rlLignes().forEach(l => { const s = l.querySelector('.rl-sel'), o = (rlFichiers[l.dataset.id] || [])[s.value]; if (o) s.title = o.f.name; });
}
function rlEtat(id, classe, texte) {
  const s = document.createElement('span');
  s.className = classe; s.textContent = texte; rlLigne(id).querySelector('.rl-etat').replaceChildren(s);
}
async function rlPoster(champs) {
  const fd = new FormData(); fd.append('csrf', RL_CSRF);
  for (const k in champs) champs[k] instanceof Blob ? fd.append(k, champs[k], 'morceau.bin') : fd.append(k, champs[k]);
  const r = await fetch(location.pathname, { method: 'POST', body: fd, credentials: 'same-origin' });
  let j = null; try { j = JSON.parse(await r.text()); } catch (e) { /* page HTML */ }
  if (!j) throw new Error(r.ok ? L('session expirée : reconnectez-vous', 'session expired: log in again') : L('erreur ', 'error ') + r.status);
  if (!j.ok) throw new Error(j.message || L('échec', 'failed'));
  return j;
}
async function rlLancer(ev) {
  ev.preventDefault();
  const choix = rlCochees(), bilan = document.getElementById('rl_bilan'), mdp = document.getElementById('rl_mdp');
  if (!choix.length || rlOccupe) return;
  rlOccupe = true; rlMaj(); bilan.className = 'small mt-2'; bilan.textContent = L('Vérification…', 'Checking…');
  let jeton;
  try { jeton = (await rlPoster({ op: 'preparer', mdp: mdp.value, comprend: 1, ids: choix.map(l => l.dataset.id).join(',') })).jeton; }
  catch (e) { bilan.className = 'small mt-2 text-danger'; bilan.textContent = e.message; rlOccupe = false; rlMaj(); return; }
  finally { mdp.value = ''; }
  const bloques = [...document.querySelectorAll('.rl-cmd, .rl-sel, .rl-case')].filter(b => !b.disabled);
  bloques.forEach(b => b.disabled = true);
  const quitter = e => { e.preventDefault(); e.returnValue = ''; };
  addEventListener('beforeunload', quitter);
  let ok = 0, ko = 0;
  for (const tr of choix) {
    const id = tr.dataset.id, o = rlFichiers[id][tr.querySelector('.rl-sel').value];
    bilan.textContent = L('En cours : ', 'In progress: ') + tr.dataset.code + ' (' + (ok + ko + 1) + ' / ' + choix.length + ')';
    try {
      let blob = o.f, nom = o.f.name;
      // Le pare-feu de l'hébergeur refuse un .sql en clair : envoyé compressé.
      if (/\.sql$/i.test(nom) && typeof CompressionStream !== 'undefined') {
        blob = await new Response(o.f.stream().pipeThrough(new CompressionStream('gzip'))).blob(); nom += '.gz';
      }
      for (let d = 0; d < blob.size; d += RL_MORCEAU) {
        rlEtat(id, '', L('envoi ', 'sending ') + Math.round(100 * d / blob.size) + ' %');
        await rlPoster({ op: 'morceau', jeton, id, debut: d, data: blob.slice(d, d + RL_MORCEAU) });
      }
      rlEtat(id, '', L('import en cours…', 'importing…'));
      const r = await rlPoster({ op: 'importer', jeton, id, nom, octets: blob.size });
      ok++; tr.querySelector('.rl-case').checked = false; rlEtat(id, 'text-success', L('importée — ', 'imported — ') + r.message);
    } catch (e) { ko++; rlEtat(id, 'text-danger', e.message || L('échec', 'failed')); }
  }
  removeEventListener('beforeunload', quitter);
  bloques.forEach(b => b.disabled = false);
  document.getElementById('rl_ok').checked = false;
  rlOccupe = false; rlMaj();
  bilan.className = 'small mt-2 ' + (ko ? 'text-danger' : 'text-success');
  bilan.textContent = ok + L(' école(s) importée(s)', ' school(s) imported') + (ko ? L(', ' + ko + ' en échec : voir la colonne « Résultat ».', ', ' + ko + ' failed: see the "Result" column.') : '.');
}
</script>
<?php asso_bas();
