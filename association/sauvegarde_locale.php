<?php
// association/sauvegarde_locale.php — copie de sauvegarde sur l'ORDINATEUR de
// l'utilisateur ou sa clé USB (17/12/2026) : écoles au choix (ou toutes), avec
// ou sans annuaire, complète (photos, logos, signatures, pièces) ou simple.
// Une requête par école (pas de délai dépassé sur l'hébergement mutualisé) ; le
// navigateur écrit chaque fichier dans le dossier choisi, ou à défaut dans
// « Téléchargements ». Rien ne reste sur le serveur.
//   POST action=fichier, cible=<id école>|annuaire, contenu=complet|simple
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../noyau/connexion.php';
require_once __DIR__ . '/../noyau/fonctions.php';
require_once __DIR__ . '/_layout.php';
require_once __DIR__ . '/../bd/lib/ecole_maintenance.php';
exiger_superadmin_association();
// L'annuaire contient les comptes et les mots de passe chiffrés de tout le monde.
$annuaire_ok = est_proprietaire_association();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $refus = function (int $code, string $m) {
        http_response_code($code); header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['message' => $m]); exit;
    };
    $complet = ($_POST['contenu'] ?? 'complet') !== 'simple';
    $cible   = (string) ($_POST['cible'] ?? '');
    $annu    = $cible === 'annuaire';
    $e = null;
    if ($annu) { if (!$annuaire_ok) $refus(403, 'Annuaire : réservé au propriétaire de l\'association.'); }
    elseif (!($e = assoc_one("SELECT * FROM etablissement WHERE id=?", [(int) $cible]))) $refus(404, 'Établissement introuvable.');
    session_write_close();   // les autres pages restent utilisables pendant la copie
    @set_time_limit(0);

    $db  = $annu ? DB_NAME_ASSOC : $e['db_name'];
    $tmp = tempnam(sys_get_temp_dir(), 'siges_loc_');
    register_shutdown_function(function () use ($tmp) { @unlink($tmp); @unlink($tmp . '.sql'); });
    try {
        if (!$annu) ecole_maint_garde_base($db);
        if ($complet && !$annu) {
            $r = ecole_export_zip((int) $e['id'], $tmp);
            if (!$r['ok']) throw new RuntimeException($r['message']);
            $ext = 'zip';
        } else {
            $gz = function_exists('gzopen');
            ecole_dump_vers_fichier($db, $tmp, $gz, !$complet);
            $ext = $gz ? 'sql.gz' : 'sql';
        }
    } catch (\Throwable $ex) {
        $refus(500, $ex->getMessage());
    }
    clearstatcache();
    $octets = (int) filesize($tmp);
    $slug   = $annu ? 'ANNUAIRE' : strtoupper(preg_replace('/[^a-z0-9]/i', '', $e['code']));
    $nom    = $slug . '_' . $db . '_' . ($complet ? 'complet' : 'simple') . '_' . date('Ymd_His') . '.' . $ext;
    journaliser_action('ecole_bd_export', $annu ? null : (int) $e['id'],
        'copie locale : ' . ($annu ? 'annuaire' : $e['code']) . ' — ' . $nom . ' (' . max(1, (int) round($octets / 1024)) . ' Ko)');
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $nom . '"');
    header('Content-Length: ' . $octets);
    header('Cache-Control: no-store');
    header('X-Siges-Nom: ' . $nom);
    header('X-Siges-Sha256: ' . hash_file('sha256', $tmp));
    readfile($tmp);
    exit;
}

$ecoles = assoc_all("SELECT id, code, nom, actif, type_enseignement FROM etablissement ORDER BY actif DESC, nom");
asso_haut('Copie de sauvegarde');
?>
<p class="small text-muted2 mb-3">Copiez les bases sur votre ordinateur, un disque externe ou une clé USB. Aucun fichier ne reste sur le serveur.</p>
<?php if ($annuaire_ok): ?><p class="small mb-3"><a href="<?= APP_URL ?>/association/restauration_locale.php"><i class="bi bi-cloud-upload me-1"></i>Importer des sauvegardes</a></p><?php endif; ?>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="asso-card p-0">
      <div class="d-flex align-items-center gap-2 p-3 pb-2">
        <strong class="small">1. Que voulez-vous copier ?</strong>
        <button type="button" class="btn btn-sm btn-outline-light ms-auto py-0" onclick="slTout(true)">Tout cocher</button>
        <button type="button" class="btn btn-sm btn-outline-light py-0" onclick="slTout(false)">Tout décocher</button>
      </div>
      <div class="table-responsive" style="max-height:60vh">
        <table class="table table-sm align-middle mb-0" style="font-size:.83rem">
          <tbody>
          <?php if ($annuaire_ok): ?>
            <tr><td style="width:36px" class="ps-3"><input type="checkbox" class="form-check-input sl-cible" id="sl_annuaire" value="annuaire" data-nom="Annuaire" checked></td>
              <td><label for="sl_annuaire"><strong>Annuaire de l'association</strong><br><span class="text-muted2">écoles, membres, licences, comptes, journal</span></label></td>
              <td class="sl-etat text-end pe-3" id="sl_etat_annuaire"></td></tr>
          <?php endif; ?>
          <?php foreach ($ecoles as $e): $i = (int) $e['id']; ?>
            <tr><td style="width:36px" class="ps-3"><input type="checkbox" class="form-check-input sl-cible" id="sl_<?= $i ?>" value="<?= $i ?>" data-nom="<?= h($e['code']) ?>" <?= $e['actif'] ? 'checked' : '' ?>></td>
              <td><label for="sl_<?= $i ?>"><?= h($e['nom']) ?> <span class="font-monospace text-muted2"><?= h($e['code']) ?></span><?= $e['actif'] ? '' : ' <span class="text-warning">inactive</span>' ?></label></td>
              <td class="sl-etat text-end pe-3" id="sl_etat_<?= $i ?>"></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="asso-card mb-3">
      <strong class="small d-block mb-2">2. Quel contenu ?</strong>
      <div class="form-check mb-2">
        <input class="form-check-input" type="radio" name="sl_contenu" id="sl_complet" value="complet" checked>
        <label class="form-check-label small" for="sl_complet"><strong>Complète</strong> (recommandé) : toutes les données, avec les photos, logos, signatures et pièces des dossiers</label>
      </div>
      <div class="form-check">
        <input class="form-check-input" type="radio" name="sl_contenu" id="sl_simple" value="simple">
        <label class="form-check-label small" for="sl_simple"><strong>Simple</strong> : données seulement (élèves, notes, paiements…), sans photos ni signatures. Fichiers plus légers</label>
      </div>
    </div>
    <div class="asso-card">
      <strong class="small d-block mb-2">3. Où copier ?</strong>
      <button type="button" class="btn btn-primary btn-sm w-100 mb-2" id="sl_dossier" onclick="slLancer(true)"><i class="bi bi-usb-drive me-1"></i>Choisir un dossier (ordinateur ou clé USB)</button>
      <button type="button" class="btn btn-outline-light btn-sm w-100" id="sl_telecharger" onclick="slLancer(false)"><i class="bi bi-download me-1"></i>Copier dans « Téléchargements »</button>
      <div class="small text-muted2 mt-2" id="sl_aide">Le navigateur demandera l'autorisation d'écrire dans ce dossier. Gardez cette page ouverte jusqu'à la fin.</div>
      <div class="small mt-2" id="sl_bilan" role="status"></div>
    </div>
    <p class="small mt-3 mb-0" style="color:#92400e"><i class="bi bi-shield-exclamation me-1"></i>Ces fichiers contiennent des données personnelles d'élèves et de parents : gardez la clé USB en lieu sûr.</p>
  </div>
</div>
<script>
const SL_EN = <?= langue_interface() === 'en' ? 'true' : 'false' ?>, L = (fr, en) => SL_EN ? en : fr;
const SL_CSRF = <?= json_encode(csrf_generer()) ?>;
const slCases = () => [...document.querySelectorAll('.sl-cible')];
function slTout(v) { slCases().forEach(c => { if (!c.disabled) c.checked = v; }); }
const slTaille = o => o < 1048576 ? Math.max(1, Math.round(o / 1024)) + L(' Ko', ' KB') : (SL_EN ? (o / 1048576).toFixed(1) + ' MB' : (o / 1048576).toFixed(1).replace('.', ',') + ' Mo');
if (!window.showDirectoryPicker) {
  document.getElementById('sl_dossier').classList.add('d-none');
  document.getElementById('sl_telecharger').className = 'btn btn-primary btn-sm w-100';
  document.getElementById('sl_aide').textContent = L('Ce navigateur ne permet pas de choisir un dossier : les fichiers iront dans « Téléchargements ». Avec Chrome ou Edge sur ordinateur, vous pouvez copier directement sur une clé USB.', 'This browser cannot choose a folder: files will go to "Downloads". With Chrome or Edge on a computer, you can copy straight to a USB stick.');
}
function slEtat(id, classe, texte) {
  const td = document.getElementById('sl_etat_' + id);
  td.innerHTML = classe === 'cours' ? '<span class="spinner-border spinner-border-sm"></span>' : '';
  if (classe !== 'cours') { const s = document.createElement('span'); s.className = classe; s.textContent = texte; td.appendChild(s); }
}
async function slChercher(cible, contenu) {
  const fd = new FormData(); fd.append('csrf', SL_CSRF); fd.append('cible', cible); fd.append('contenu', contenu);
  const r = await fetch(location.pathname, { method: 'POST', body: fd, credentials: 'same-origin' });
  const nom = r.headers.get('X-Siges-Nom');
  if (!r.ok || !nom) {
    let m = L('erreur ', 'error ') + r.status;
    try { m = JSON.parse(await r.text()).message || m; } catch (e) { if (r.ok) m = L('session expirée : reconnectez-vous', 'session expired: log in again'); }
    throw new Error(m);
  }
  const blob = await r.blob();
  if (window.crypto && crypto.subtle) {   // fichier reçu identique à celui du serveur
    const h = [...new Uint8Array(await crypto.subtle.digest('SHA-256', await blob.arrayBuffer()))].map(x => x.toString(16).padStart(2, '0')).join('');
    if (h !== r.headers.get('X-Siges-Sha256')) throw new Error(L('fichier reçu incomplet, recommencez', 'incomplete file received, try again'));
  }
  return { nom, blob };
}
async function slLancer(dossier) {
  const bilan = document.getElementById('sl_bilan');
  const choix = slCases().filter(c => c.checked);
  if (!choix.length) { bilan.className = 'small mt-2 text-danger'; bilan.textContent = L('Cochez au moins une école ou l\'annuaire.', 'Tick at least one school or the directory.'); return; }
  const contenu = document.querySelector('[name=sl_contenu]:checked').value;
  let rep = null, nomRep = '';
  if (dossier) {
    try {
      const racine = await showDirectoryPicker({ mode: 'readwrite', id: 'siges-sauvegarde' });
      const d = new Date(), z = n => String(n).padStart(2, '0');
      nomRep = 'SIGES_sauvegarde_' + d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate()) + '_' + z(d.getHours()) + 'h' + z(d.getMinutes());
      rep = await racine.getDirectoryHandle(nomRep, { create: true });
      nomRep = racine.name + ' / ' + nomRep;
    } catch (e) {
      if (e.name !== 'AbortError') { bilan.className = 'small mt-2 text-danger'; bilan.textContent = L('Impossible d\'écrire dans ce dossier : choisissez-en un autre.', 'Cannot write to this folder: choose another one.'); }
      return;
    }
  }
  const commandes = [...slCases(), ...document.querySelectorAll('[name=sl_contenu], #sl_dossier, #sl_telecharger')];
  commandes.forEach(b => b.disabled = true);
  const quitter = e => { e.preventDefault(); e.returnValue = ''; };
  addEventListener('beforeunload', quitter);
  document.querySelectorAll('.sl-etat').forEach(t => t.textContent = '');
  let ok = 0, octets = 0; const rates = [];
  for (const c of choix) {
    bilan.className = 'small mt-2'; bilan.textContent = L('Copie en cours : ', 'Copying: ') + c.dataset.nom + ' (' + (ok + rates.length + 1) + ' / ' + choix.length + ')…';
    slEtat(c.value, 'cours');
    try {
      const { nom, blob } = await slChercher(c.value, contenu);
      if (rep) {
        const f = await rep.getFileHandle(nom, { create: true }), w = await f.createWritable();
        await w.write(blob); await w.close();
        if ((await f.getFile()).size !== blob.size) throw new Error(L('écriture incomplète', 'incomplete write'));
      } else {
        const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = nom;
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(() => URL.revokeObjectURL(a.href), 60000);
        await new Promise(r => setTimeout(r, 600));
      }
      ok++; octets += blob.size; c.checked = false;
      slEtat(c.value, 'text-success', (rep ? L('copié', 'copied') : L('téléchargé', 'downloaded')) + ' — ' + slTaille(blob.size));
    } catch (e) {
      rates.push(c);
      slEtat(c.value, 'text-danger', e.name === 'QuotaExceededError' ? L('espace insuffisant', 'not enough space') : (e.message || L('échec', 'failed')));
    }
  }
  removeEventListener('beforeunload', quitter);
  commandes.forEach(b => b.disabled = false);
  bilan.className = 'small mt-2 ' + (rates.length ? "text-danger" : "text-success");
  bilan.textContent = ok + L(' fichier(s) ', ' file(s) ') + (rep ? L('copié(s) dans ', 'copied to ') + nomRep : L('envoyé(s) dans « Téléchargements »', 'sent to "Downloads"')) + ' — ' + slTaille(octets) + '.'
    + (rates.length ? ' ' + rates.length + L(' en échec : restés cochés, relancez pour réessayer.', ' failed: still ticked, run again to retry.') : '');
}
</script>
<?php asso_bas();
