    </main><!-- /.abz-content -->

    <footer class="abz-footer">
      © <?= date('Y') ?> <?= h(get_etablissement()['Nom_Etab_Fr'] ?? APP_NOM) ?> — v2.0
      <?php require_once __DIR__ . '/../pwa.php'; if (pwa_mode_app()): // seulement dans l'application installée ?> · <a href="<?= APP_URL ?>/compte/a_propos.php" style="color:inherit">À propos</a><?php endif; ?>
    </footer>
    <?php require_once __DIR__ . '/../pwa.php'; echo pwa_bandeau_apk(), pwa_nouveautes();   // application : nouvelle version, nouveautés ?>
    <?php // Relance SMS automatique des impayés, après l'affichage de la page si elle est due (16/11/2026).
          try { require_once __DIR__ . '/../../secondaire/commun/pages/communication/_sms_lib.php'; sms_relance_planifier(); } catch (\Throwable $e) {} ?>

  </div><!-- /.abz-main -->
</div><!-- /.abz-shell -->

<!-- ═══ Modale globale d'aperçu PDF (Imprimer/Télécharger un document
     depuis n'importe quelle page via afficherApercu(url, titre, typeDocument,
     orientation)) — bandeau Signature numérique bien visible (pas une
     simple case perdue dans l'en-tête) + bouton ⚙ de positionnement
     glisser-déposer (DIRECTEUR uniquement), comme ABZ_MBE. ═══ -->
<div class="modal fade" id="modalApercu" tabindex="-1">
  <div class="modal-dialog" id="dialogApercu" style="position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);
              width:80vw;height:80vh;max-width:none;max-height:none;min-width:420px;min-height:320px;
              margin:0;overflow:hidden;resize:both">
    <div class="modal-content" style="height:100%;width:100%">
      <div class="modal-header py-2 flex-wrap gap-2" style="background:#f0f4ff">
        <h6 class="modal-title fw-semibold mb-0" style="color:#1a3c6b;font-size:.9rem" id="titreApercu">
          <i class="bi bi-eye me-1"></i>Aperçu
        </h6>
        <div class="d-flex gap-2 flex-wrap ms-auto">
          <a id="lienApercuDl" href="#" class="btn btn-sm btn-primary text-white">
            <i class="bi bi-download me-1"></i>Télécharger
          </a>
          <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('iframeApercu').contentWindow.print()">
            <i class="bi bi-printer me-1"></i>Imprimer
          </button>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <?php if (signature_disponible()): ?>
      <div id="bandeauSignatureApercu" class="d-none px-3 py-2 d-flex align-items-center gap-2 flex-wrap"
           style="background:#fff8e6;border-bottom:1px solid #f0dca0">
        <?php // Signature automatique (décision du propriétaire, SIGNATURE_CATEGORIES) : état affiché.
              // Tous les autres documents : case à cocher à chaque impression. ?>
        <span id="etatSigPolitique" class="d-none fw-semibold" style="font-size:.85rem;color:#7a5b00"></span>
        <div id="choixSigLibre" class="d-flex align-items-center gap-2">
          <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="chkSignatureApercu" style="width:2.4em;height:1.3em">
            <label class="form-check-label fw-semibold" for="chkSignatureApercu" style="font-size:.85rem;color:#7a5b00">
              <i class="bi bi-vector-pen me-1"></i>Signature numérique
            </label>
          </div>
          <span class="text-muted" style="font-size:.72rem">— jamais appliquée sans cocher cette case</span>
        </div>
        <?php // Ajuster la position : ouvert à la personne qui imprime (24/10/2026). ?>
        <button type="button" id="btnPositionApercu" class="btn btn-sm btn-abz-outline ms-auto d-none" onclick="ouvrirPositionSignature()">
          <i class="bi bi-arrows-move me-1"></i>Régler la signature
        </button>
      </div>
      <?php endif; ?>
      <div class="modal-body p-0" style="flex:1 1 auto;overflow:hidden">
        <iframe id="iframeApercu" src="about:blank" style="width:100%;height:100%;border:none;display:block" title="Aperçu du document"></iframe>
      </div>
    </div>
  </div>
</div>

<!-- ═══ Modale de réglage des signatures : déplacer, agrandir, réduire, sur le
     rendu réel du document (PDF.js). Enregistré par type de document et par
     signataire, repris à chaque impression (16/12/2026). ═══ -->
<div class="modal fade" id="modalPositionSignature" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered" style="max-width:min(980px,96vw)">
    <div class="modal-content">
      <div class="modal-header py-2">
        <h6 class="modal-title fw-semibold mb-0" style="font-size:.9rem">
          <i class="bi bi-arrows-move me-1"></i>Régler la signature
        </h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body py-2">
        <div id="posChargement" class="text-center text-muted py-4" style="font-size:.85rem"></div>
        <div id="posZone" style="display:none">
          <div class="d-flex align-items-center gap-2 flex-wrap mb-2" style="font-size:.82rem">
            <select id="posChoix" class="form-select form-select-sm" style="width:auto;max-width:270px" aria-label="Signature à régler"></select>
            <div class="d-flex align-items-center gap-1">
              <span class="text-muted">Taille</span>
              <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-pos-taille="-1" title="Réduire" aria-label="Réduire"><i class="bi bi-dash-lg"></i></button>
              <input type="range" id="posTaille" class="form-range" style="width:130px" min="5" max="120" step="0.5" aria-label="Largeur de la signature">
              <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-pos-taille="1" title="Agrandir" aria-label="Agrandir"><i class="bi bi-plus-lg"></i></button>
              <span id="posTailleMm" class="text-muted" style="min-width:52px"></span>
            </div>
            <div class="btn-group btn-group-sm">
              <button type="button" class="btn btn-outline-secondary py-0" data-pos-dep="-1,0" aria-label="Vers la gauche"><i class="bi bi-arrow-left"></i></button>
              <button type="button" class="btn btn-outline-secondary py-0" data-pos-dep="0,-1" aria-label="Vers le haut"><i class="bi bi-arrow-up"></i></button>
              <button type="button" class="btn btn-outline-secondary py-0" data-pos-dep="0,1" aria-label="Vers le bas"><i class="bi bi-arrow-down"></i></button>
              <button type="button" class="btn btn-outline-secondary py-0" data-pos-dep="1,0" aria-label="Vers la droite"><i class="bi bi-arrow-right"></i></button>
            </div>
          </div>
          <div style="max-height:62vh;overflow:auto;background:#eef1f6;border:1px solid #b8c4d9">
            <div id="posFrame" style="position:relative;margin:0 auto">
              <canvas id="posCanvas" style="display:block"></canvas>
              <div id="posCadre" style="position:absolute;border:1px dashed #1a3c6b;pointer-events:none"></div>
            </div>
          </div>
          <p class="text-muted small mb-0 mt-2">Glissez la signature, tirez sa poignée ou utilisez les boutons. Le réglage vaut pour tous les documents de ce type.</p>
        </div>
      </div>
      <div class="modal-footer py-2">
        <span id="posErreur" class="text-danger small me-auto" role="alert"></span>
        <button type="button" id="posReinit" class="btn btn-sm btn-outline-secondary" onclick="reinitialiserPositionSignature()" title="Revenir à l'emplacement d'origine de ce document">
          <i class="bi bi-arrow-counterclockwise me-1"></i>Position d'origine
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
        <button type="button" id="posValider" class="btn btn-sm btn-abz-primary" onclick="validerPositionSignature()">
          <i class="bi bi-check-lg me-1"></i>Enregistrer
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ═══ Modale « Aucune année active » (menus Discipline/Pédagogie) — demande
     explicite du 18/08/2026 : tant qu'aucune année scolaire n'est activée
     (Paramètres ▸ Années), ces menus restent visibles mais tout clic ouvre
     cette modale au lieu de naviguer (voir le script plus bas). ═══ -->
<div class="modal fade" id="modalAnneeInactive" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-body text-center py-4">
        <i class="bi bi-calendar-x" style="font-size:2.2rem;color:#dc2626"></i>
        <h6 class="fw-bold mt-2 mb-1">Aucune année scolaire active</h6>
        <p class="text-muted mb-3" style="font-size:.85rem">
          Ce module nécessite une année scolaire active. Activez-en une dans Paramètres pour y accéder.
        </p>
        <?php if (($role ?? '') === 'DIRECTEUR'): ?>
          <a href="<?= APP_URL ?>/primaire/pages/parametres/index.php?onglet=annees" class="btn btn-sm btn-abz-primary">
            <i class="bi bi-gear me-1"></i>Aller aux Paramètres
          </a>
        <?php endif; ?>
        <button type="button" class="btn btn-sm btn-outline-secondary mt-2 d-block mx-auto" data-bs-dismiss="modal" style="width:fit-content">Fermer</button>
      </div>
    </div>
  </div>
</div>

<script src="<?= APP_URL ?>/assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?= APP_URL ?>/assets/vendor/pdfjs/pdf.min.js"></script>
<script>
// Pare-feu de l'hébergeur (ModSecurity / OWASP CRS, Camoo) : il rejetait en
// 403 des enregistrements ordinaires en prenant un texte saisi pour une
// injection SQL. Chaque fois que le navigateur construit les données d'un
// formulaire POST (envoi classique OU new FormData(form) d'un envoi AJAX),
// l'événement `formdata` permet de remplacer ses champs texte par UN champ
// `_formb64` (base64 d'une liste [nom, valeur]) — sans toucher aux champs
// de la page. Décodé côté serveur au début de fonctions.php. Restent en
// clair : le jeton csrf et les fichiers. Exclure un formulaire : attribut
// data-sans-encodage.
(function () {
  const versB64 = (s) => btoa(unescape(encodeURIComponent(s)));
  document.addEventListener('formdata', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') return;
    if (form.hasAttribute('data-sans-encodage')) return;
    const fd = e.formData, paires = [], noms = new Set();
    for (const [nom, valeur] of fd.entries()) {
      if (nom === 'csrf' || nom === '_formb64' || typeof valeur !== 'string') continue;   // fichiers : en clair
      paires.push([nom, valeur]);
      noms.add(nom);
    }
    if (!paires.length) return;
    // Un nom porté à la fois par un fichier et du texte garde ses fichiers.
    noms.forEach((nom) => {
      const fichiers = fd.getAll(nom).filter((v) => typeof v !== 'string');
      fd.delete(nom);
      fichiers.forEach((f) => fd.append(nom, f));
    });
    fd.set('_formb64', versB64(JSON.stringify(paires)));
  }, true);   // capture : reçu quel que soit le formulaire de la page
})();
</script>
<script>
  pdfjsLib.GlobalWorkerOptions.workerSrc = '<?= APP_URL ?>/assets/vendor/pdfjs/pdf.worker.min.js';
</script>
<script>
// Point d'entrée commun pour afficher un PDF généré par l'appli dans la
// modale d'aperçu partagée. $url doit déjà contenir tous les paramètres de
// filtre (classe, colonnes...) — seul &signature=1 est ajouté/retiré
// dynamiquement selon la case à cocher. $typeDocument non nul : ce document
// porte une signature (chaîne, ou liste des signataires pour les reçus). La
// position, elle, est annoncée par le document lui-même (signature_poser()).
// Signature numérique décidée par le propriétaire, par catégorie de document
// (noyau/fonctions.php : SIGNATURE_CATEGORIES, signature_politique()).
const SIG_CATEGORIES = <?= json_encode(array_map(fn($c) => $c[2], SIGNATURE_CATEGORIES)) ?>;
const SIG_POLITIQUE  = <?= json_encode(signature_politique()) ?>;
function sigCategorie(url) {
  let chemin = url;
  try { chemin = new URL(url, window.location.href).pathname; } catch (e) {}
  for (const [cat, motifs] of Object.entries(SIG_CATEGORIES)) {
    if (motifs.some(m => chemin.includes(m))) return cat;
  }
  return null;
}
let apercuBaseUrl = '';
let apercuTypeDocument = null;
let apercuOrientation = 'portrait';
// Fonction appelée après validation d'une position dans la fenêtre de
// glisser-déposer, pour rafraîchir l'aperçu réel avec la position tout
// juste enregistrée — appliquerApercu() par défaut (modale partagée),
// réaffectée temporairement par un flux hors-modale (ex. iframe inline de
// primaire/pages/bulletins/index.php) via ouvrirPositionSignatureLocale().
let apercuRefreshFn = () => appliquerApercu();
function afficherApercu(url, titre, typeDocument = null, orientation = 'portrait') {
  apercuBaseUrl = url;
  apercuTypeDocument = typeDocument;
  apercuOrientation = orientation;
  apercuRefreshFn = () => appliquerApercu();
  const chk = document.getElementById('chkSignatureApercu');
  const bandeau = document.getElementById('bandeauSignatureApercu');
  const btnPos = document.getElementById('btnPositionApercu');
  if (chk) chk.checked = false;
  // Signature automatique (décision du propriétaire) ; sinon au choix, case décochée.
  const cat = sigCategorie(url);
  const etat = document.getElementById('etatSigPolitique');
  const libre = document.getElementById('choixSigLibre');
  const auto = cat !== null && SIG_POLITIQUE[cat];
  if (etat && libre) {
    etat.classList.toggle('d-none', !auto);
    libre.classList.toggle('d-none', auto);
    etat.innerHTML = '<i class="bi bi-vector-pen me-1"></i>Signature numérique apposée sur ce document (décision du propriétaire)';
  }
  // Documents d'une catégorie réglée par le propriétaire, ou déclarés signables par la page.
  const signable = !!typeDocument || cat !== null;
  if (bandeau) bandeau.classList.toggle('d-none', !signable);
  if (btnPos) btnPos.classList.toggle('d-none', !signable);
  appliquerApercu();
  document.getElementById('titreApercu').innerHTML = '<i class="bi bi-eye me-1"></i>' + (titre || 'Aperçu');
  const dialog = document.getElementById('dialogApercu');
  dialog.style.width = '80vw'; dialog.style.height = '80vh';
  // Centrée par calcul : mesurer la modale ici la donnait encore masquée (0 × 0), d'où
  // une fenêtre collée dans un coin. Sans transform, le redimensionnement reste naturel.
  dialog.style.transform = 'none';
  dialog.style.left = Math.max(0, (window.innerWidth - Math.max(420, window.innerWidth * .8)) / 2) + 'px';
  dialog.style.top = Math.max(0, (window.innerHeight - Math.max(320, window.innerHeight * .8)) / 2) + 'px';
  bootstrap.Modal.getOrCreateInstance(document.getElementById('modalApercu')).show();
}
function appliquerApercu() {
  if (!apercuBaseUrl) return;
  const sep = apercuBaseUrl.includes('?') ? '&' : '?';
  const chk = document.getElementById('chkSignatureApercu');
  // Reçus : typeDocument est la liste des signataires, un paramètre sig_<code> chacun.
  const codes = Array.isArray(apercuTypeDocument) ? [...new Set(apercuTypeDocument.map(t => 'sig_' + t.code + '=1'))] : [];
  const sig = (chk && chk.checked) ? ['signature=1', ...codes].join('&') : '';
  document.getElementById('iframeApercu').src = apercuBaseUrl + (sig ? sep + sig : '');
  document.getElementById('lienApercuDl').href = apercuBaseUrl + sep + 'dl=1' + (sig ? '&' + sig : '');
}
document.getElementById('chkSignatureApercu')?.addEventListener('change', appliquerApercu);
document.getElementById('modalApercu').addEventListener('hidden.bs.modal', () => {
  document.getElementById('iframeApercu').src = 'about:blank';
});
</script>
<script>
// ═══ Réglage des signatures (déplacer, agrandir, réduire) ═══
// Le document est demandé avec signature_pos=1 : il se dessine SANS signature
// et annonce ses emplacements dans l'en-tête X-Signatures (signature_poser(),
// noyau/fonctions.php) : type, signataire, page, cadre et position en mm. La
// fenêtre n'a donc rien à connaître du document — pleine page, carte parmi dix
// ou copie de reçu. Enregistré en % du cadre, par type et par signataire.
let posSigs = [], posPdf = null, posActif = 0, posEchelle = 1, posJeton = 0;
const posEl = id => document.getElementById(id);

function urlReglageSignature(url) {
  const u = new URL(url, window.location.href);
  u.searchParams.delete('signature');
  u.searchParams.delete('dl');
  u.searchParams.set('signature_pos', '1');
  return u.toString();
}

// Depuis un aperçu intégré à la page (bulletins, documents du personnel) :
// refreshFn recharge cet aperçu après l'enregistrement.
function ouvrirPositionSignatureLocale(baseUrl, typeDocument, orientation, refreshFn) {
  apercuBaseUrl = baseUrl;
  apercuTypeDocument = typeDocument;
  apercuOrientation = orientation;
  apercuRefreshFn = refreshFn;
  ouvrirPositionSignature();
}

function posMessage(html) {
  posEl('posChargement').innerHTML = html;
  posEl('posChargement').style.display = '';
  posEl('posZone').style.display = 'none';
  posEl('posValider').disabled = posEl('posReinit').disabled = true;
}

async function ouvrirPositionSignature() {
  if (!apercuBaseUrl) return;
  const jeton = ++posJeton;
  posEl('posErreur').textContent = '';
  posMessage('<div class="spinner-border spinner-border-sm me-2"></div>Chargement du document…');
  bootstrap.Modal.getOrCreateInstance(posEl('modalPositionSignature')).show();
  try {
    const r = await fetch(urlReglageSignature(apercuBaseUrl), { cache: 'no-store' });
    const entete = r.headers.get('X-Signatures');
    const octets = await r.arrayBuffer();
    if (jeton !== posJeton) return;
    if (!entete) {
      posMessage('<i class="bi bi-info-circle me-1"></i>Ce document ne comporte pas de signature numérique à régler, ou la signature de son signataire n\'est pas encore enregistrée.');
      return;
    }
    const sigs = JSON.parse(decodeURIComponent(escape(atob(entete))));
    const pdf = await pdfjsLib.getDocument({ data: octets }).promise;
    if (jeton !== posJeton) return;
    posPdf = pdf;
    posSigs = sigs.map(s => ({ ...s, modifie: false }));
    const multi = new Set(posSigs.map(s => s.type)).size > 1;
    posEl('posChoix').replaceChildren(...posSigs.map((s, i) => new Option(s.libelle + (multi ? ' — ' + s.type.replace(/_/g, ' ') : ''), i)));
    posEl('posChargement').style.display = 'none';
    posEl('posZone').style.display = '';
    posEl('posValider').disabled = posEl('posReinit').disabled = false;
    await posChoisir(0, true);
  } catch (e) {
    if (jeton === posJeton) posMessage('<i class="bi bi-exclamation-triangle me-1"></i>Le document n\'a pas pu être affiché.');
  }
}

async function posChoisir(i, forcer = false) {
  const pageAvant = posSigs[posActif] ? posSigs[posActif].page : 0;
  posActif = i;
  posEl('posChoix').value = i;
  if (forcer || posSigs[i].page !== pageAvant) await posAfficherPage(posSigs[i].page);
  posDessiner();
  posSigs[i].div.scrollIntoView({ block: 'center', inline: 'center' });
}

async function posAfficherPage(n) {
  const frame = posEl('posFrame'), canvas = posEl('posCanvas');
  const page = await posPdf.getPage(n);
  const brut = page.getViewport({ scale: 1 });
  const large = Math.max(300, Math.min(920, window.innerWidth * 0.96 - 60));
  const vp = page.getViewport({ scale: large / brut.width });
  canvas.width = vp.width; canvas.height = vp.height;
  frame.style.width = vp.width + 'px'; frame.style.height = vp.height + 'px';
  frame.querySelectorAll('.pos-sig').forEach(d => d.remove());
  await page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise;
  posSigs.forEach((s, i) => {
    if (s.page !== n) return;
    posEchelle = vp.width / s.pw;   // px par mm
    s.div = document.createElement('div');
    s.div.className = 'pos-sig';
    s.div.style.cssText = 'position:absolute;cursor:move;touch-action:none';
    const img = new Image();
    img.draggable = false;
    img.style.cssText = 'display:block;width:100%;pointer-events:none';
    img.onload = () => { s.ratio = img.naturalHeight / img.naturalWidth; posDessiner(); };
    img.src = '<?= APP_URL ?>/assets/uploads/' + s.image;
    s.ratio = s.ratio || 0.5;
    const coin = document.createElement('div');
    coin.className = 'pos-coin';
    coin.style.cssText = 'position:absolute;right:-8px;bottom:-8px;width:16px;height:16px;background:#1a2744;border:2px solid #fff;border-radius:4px;cursor:nwse-resize;touch-action:none';
    s.div.append(img, coin);
    s.div.addEventListener('pointerdown', e => posSaisir(e, i, e.target === coin));
    frame.append(s.div);
  });
}

// Garde la signature dans la page (et dans ce que la base peut mémoriser, ±990 % du cadre).
function posBorner(s) {
  const [cx, cy, cw, ch] = s.cadre;
  s.w = Math.max(5, Math.min(s.w, s.pw, cw * 9.9));
  s.x = Math.max(0, cx - cw * 9.9, Math.min(s.x, s.pw - s.w, cx + cw * 9.9));
  s.y = Math.max(0, cy - ch * 9.9, Math.min(s.y, s.ph - s.w * s.ratio, cy + ch * 9.9));
}

function posDessiner() {
  const act = posSigs[posActif];
  posSigs.forEach((s, i) => {
    if (!s.div || s.page !== act.page) return;
    s.div.style.left = s.x * posEchelle + 'px';
    s.div.style.top = s.y * posEchelle + 'px';
    s.div.style.width = s.w * posEchelle + 'px';
    s.div.style.outline = i === posActif ? '2px solid #2563eb' : '1px dashed #94a3b8';
    s.div.style.zIndex = i === posActif ? 2 : 1;
    s.div.querySelector('.pos-coin').style.display = i === posActif ? '' : 'none';
  });
  const c = posEl('posCadre'), [cx, cy, cw, ch] = act.cadre;
  c.style.display = cw < act.pw - 1 ? '' : 'none';   // pleine page : cadre inutile
  c.style.left = cx * posEchelle + 'px'; c.style.top = cy * posEchelle + 'px';
  c.style.width = cw * posEchelle + 'px'; c.style.height = ch * posEchelle + 'px';
  posEl('posTaille').max = Math.round(Math.min(act.pw, 120));
  posEl('posTaille').value = act.w;
  posEl('posTailleMm').textContent = act.w.toFixed(1).replace('.', ',') + ' mm';
}

function posModifier(fn) {
  const s = posSigs[posActif];
  if (!s) return;
  fn(s); posBorner(s); s.modifie = true; posDessiner();
}

function posSaisir(e, i, redim) {
  e.preventDefault();
  if (i !== posActif) { posActif = i; posEl('posChoix').value = i; posDessiner(); }
  const s = posSigs[i], div = s.div, x0 = e.clientX, y0 = e.clientY, d = { x: s.x, y: s.y, w: s.w };
  div.setPointerCapture(e.pointerId);
  const bouger = ev => posModifier(t => {
    const dx = (ev.clientX - x0) / posEchelle, dy = (ev.clientY - y0) / posEchelle;
    if (redim) t.w = Math.min(d.w + dx, t.pw - t.x);
    else { t.x = d.x + dx; t.y = d.y + dy; }
  });
  const lacher = () => { div.removeEventListener('pointermove', bouger); div.removeEventListener('pointerup', lacher); div.removeEventListener('pointercancel', lacher); };
  div.addEventListener('pointermove', bouger);
  div.addEventListener('pointerup', lacher);
  div.addEventListener('pointercancel', lacher);
}

posEl('posChoix').addEventListener('change', e => posChoisir(+e.target.value));
posEl('posTaille').addEventListener('input', e => posModifier(s => { s.w = +e.target.value; }));
document.querySelectorAll('[data-pos-taille]').forEach(b => b.addEventListener('click', () => posModifier(s => { s.w += +b.dataset.posTaille; })));
document.querySelectorAll('[data-pos-dep]').forEach(b => b.addEventListener('click', () => {
  const [dx, dy] = b.dataset.posDep.split(',').map(Number);
  posModifier(s => { s.x += dx * 0.5; s.y += dy * 0.5; });
}));

async function posEnvoyer(champs) {
  posEl('posErreur').textContent = '';
  const body = new URLSearchParams({ csrf: <?= json_encode(csrf_generer()) ?>, ...champs });
  let res;
  try { res = await (await fetch('<?= APP_URL ?>/noyau/ajax/signature_position_save.php', { method: 'POST', body })).json(); }
  catch (e) { res = { ok: false }; }
  if (!res.ok) posEl('posErreur').textContent = res.error || "Le réglage n'a pas pu être enregistré.";
  return !!res.ok;
}

async function validerPositionSignature() {
  const btn = posEl('posValider');
  btn.disabled = true;
  let ok = true;
  for (const s of posSigs.filter(s => s.modifie)) {
    const [cx, cy, cw, ch] = s.cadre;
    ok = await posEnvoyer({ type_document: s.type, code: s.code,
      x_pct: (s.x - cx) / cw * 100, y_pct: (s.y - cy) / ch * 100, w_pct: s.w / cw * 100 });
    if (!ok) break;
    s.modifie = false;
  }
  btn.disabled = false;
  if (!ok) return;
  bootstrap.Modal.getInstance(posEl('modalPositionSignature')).hide();
  // Signature au choix : la case se coche, pour voir le document avec le réglage enregistré.
  document.querySelectorAll(posEl('modalApercu').classList.contains('show') ? '#chkSignatureApercu' : '.chk-signature.sig-libre input').forEach(c => { c.checked = true; });
  apercuRefreshFn();
}

async function reinitialiserPositionSignature() {
  const s = posSigs[posActif];
  if (!s || !await posEnvoyer({ type_document: s.type, code: s.code, reinitialiser: 1 })) return;
  await ouvrirPositionSignature();
  apercuRefreshFn();
}
</script>
<script>
// Sidebar mobile
const sidebar      = document.getElementById('sidebar');
const backdrop     = document.getElementById('backdrop');
const burger       = document.getElementById('burger');
const sidebarClose = document.getElementById('sidebarClose');
function fermerSidebar() {
  sidebar.classList.remove('open');
  backdrop.classList.remove('show');
}
if (burger) {
  burger.addEventListener('click', () => {
    sidebar.classList.add('open');
    backdrop.classList.add('show');
  });
  backdrop.addEventListener('click', fermerSidebar);
  if (sidebarClose) sidebarClose.addEventListener('click', fermerSidebar);
}

// Menu latéral en accordéon : replié par défaut, la section de la page
// courante démarre dépliée ; seul le clic sur l'en-tête déplie/replie une
// section (indépendantes les unes des autres).
function toggleNavSection(el) {
    el.parentElement.classList.toggle('ouvert');
}

// Blocage des menus Discipline/Pédagogie tant qu'aucune année scolaire n'est
// active (data-annee-active sur <body>, voir noyau/layout/header.php) — demande
// explicite du 18/08/2026. Un clic sur un lien de ces sections
// (data-annee-requise="1") ouvre la modale d'avertissement au lieu de
// naviguer ; le lien reste visible (pas grisé), le blocage n'intervient qu'à
// l'action pour rester cohérent avec la protection serveur équivalente
// (exiger_annee_active(), fonctions.php — filet de sécurité pour un accès
// direct par URL qui contournerait ce clic).
if (document.body.dataset.anneeActive !== '1') {
    document.querySelectorAll('.nav-section[data-annee-requise="1"] .nav-lien').forEach(function (lien) {
        lien.addEventListener('click', function (e) {
            e.preventDefault();
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAnneeInactive')).show();
        });
    });
}

// ═══ Navigation AJAX partielle (portée d'ABZ_MBE à l'identique) ═══
// Transforme un changement d'affichage (sélection de classe, filtre, onglet,
// tri, pagination…) en une requête AJAX qui ne renvoie et ne remplace QUE le
// contenu d'une zone désignée (topbar/sidebar/menu jamais retouchés) —
// jamais utilisé pour un enregistrement (POST), qui recharge normalement.
// Convention côté PHP : la page cible doit savoir répondre en mode "partiel"
// quand elle reçoit `partiel=1` en GET — dans ce mode elle saute
// noyau/layout/header.php et noyau/layout/footer.php et n'affiche QUE le contenu de la
// zone (voir primaire/pages/statistiques/index.php pour un exemple).
function chargerPartiel(url, containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;
    const sep = url.includes('?') ? '&' : '?';
    container.style.opacity = '.5';
    fetch(url + sep + 'partiel=1', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(r => {
            // Session expirée entre-temps (redirigée vers compte/login.php) : une
            // vraie navigation s'impose, injecter le HTML de compte/login.php dans
            // la zone n'aurait aucun sens.
            if (r.redirected) { window.location.href = r.url; return null; }
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.text();
        })
        .then(html => {
            if (html === null) return;
            container.innerHTML = html;
            container.style.opacity = '';
            // Filet de sécurité si un lien data-ajax-nav était cliqué depuis
            // l'intérieur d'une modale Bootstrap encore ouverte (rare mais
            // possible) — voir le commentaire détaillé sur
            // nettoyerModalsOrphelines() plus bas, même cause que pour
            // soumettreFormulaireAjax().
            nettoyerModalsOrphelines();
            // Les <script> injectés via innerHTML ne s'exécutent JAMAIS
            // automatiquement (sécurité navigateur) — recréés puis rattachés
            // un par un pour qu'ils s'exécutent malgré tout. Ces scripts
            // doivent utiliser des déclarations `function ...() {}`
            // (réexécutables) et jamais de `let`/`const` au premier niveau
            // (erreur de redéclaration au 2e rechargement).
            container.querySelectorAll('script').forEach((ancien) => {
                const nouveau = document.createElement('script');
                if (ancien.src) { nouveau.src = ancien.src; } else { nouveau.textContent = ancien.textContent; }
                ancien.replaceWith(nouveau);
            });
            history.pushState({ ajaxZone: containerId, url }, '', url);
            container.dispatchEvent(new CustomEvent('partielCharge', { bubbles: true }));
        })
        .catch(() => { window.location.href = url; }); // secours : navigation normale si l'AJAX échoue
}
// Extrait #<container.id> et #flash-zone d'une page COMPLÈTE (réponse d'un
// POST après redirection, pas une réponse déjà partielle) et les réinjecte
// dans le DOM courant, avec réexécution des <script> — utilisé par
// soumettreFormulaireAjax() ci-dessous. Renvoie false si le conteneur est
// introuvable dans la réponse (page d'erreur, accès refusé, structure
// inattendue...) : dans ce cas l'appelant doit retomber sur une navigation
// normale plutôt que d'injecter un HTML de page complète dans une simple div.
// Un formulaire soumis en AJAX (soumettreFormulaireAjax()) est très souvent
// À L'INTÉRIEUR d'une modale Bootstrap ouverte (« Modifier », « Générer »...).
// Remplacer container.innerHTML détruit le nœud DOM de cette modale SANS
// jamais passer par bootstrap.Modal.hide() — Bootstrap ne peut alors jamais
// retirer le fond assombri (.modal-backdrop, ajouté à <body>, donc HORS de
// `container`) ni la classe `modal-open`/le style `overflow:hidden` qu'il
// pose sur <body>. Résultat déjà constaté : la page reste visuellement
// grisée et totalement inerte au clic — lue par un utilisateur comme
// « le système plante ». On ne peut pas compter sur le hide() animé de
// Bootstrap ici (sa transition peut se terminer APRÈS que ce nœud ait déjà
// disparu) : nettoyage inconditionnel après coup, à chaque injection.
function nettoyerModalsOrphelines() {
    document.querySelectorAll('.modal-backdrop').forEach((b) => b.remove());
    if (!document.querySelector('.modal.show')) {
        document.body.classList.remove('modal-open');
        document.body.style.removeProperty('overflow');
        document.body.style.removeProperty('padding-right');
    }
}

function injecterHtmlDansZone(html, container) {
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const nouvelleZone = doc.getElementById(container.id);
    if (!nouvelleZone) return false;
    // #flash-zone (bannière succès/erreur, voir flash_html()) : hors de la
    // zone principale sur la plupart des pages, à rafraîchir séparément pour
    // qu'un enregistrement AJAX affiche son message de résultat.
    const nouveauFlash = doc.getElementById('flash-zone');
    const flashActuel = document.getElementById('flash-zone');
    if (nouveauFlash && flashActuel) flashActuel.innerHTML = nouveauFlash.innerHTML;
    container.innerHTML = nouvelleZone.innerHTML;
    nettoyerModalsOrphelines();
    // Les <script> injectés via innerHTML ne s'exécutent JAMAIS automatiquement
    // (sécurité navigateur) — recréés puis rattachés un par un pour qu'ils
    // s'exécutent malgré tout. Ces scripts doivent utiliser des déclarations
    // `function ...() {}` (réexécutables) et jamais de `let`/`const` au
    // premier niveau (erreur de redéclaration au 2e rechargement).
    container.querySelectorAll('script').forEach((ancien) => {
        const nouveau = document.createElement('script');
        if (ancien.src) { nouveau.src = ancien.src; } else { nouveau.textContent = ancien.textContent; }
        ancien.replaceWith(nouveau);
    });
    return true;
}

// Envoie un formulaire d'ENREGISTREMENT (POST — paiement, note, fiche
// élève...) en AJAX : la page cible garde EXACTEMENT sa logique actuelle
// (csrf_verifier(), validation, flash_set(), rediriger()) — aucune page ne
// doit être réécrite pour ça. On suit simplement la redirection standard
// Post/Redirect/Get jusqu'à la réponse finale (fetch() la suit tout seul,
// GET, comme le ferait un navigateur), on en extrait la zone
// #<containerId> et #flash-zone, et on les réinjecte SANS jamais recharger
// la page (sidebar, scroll, onglets déjà ouverts... tout est préservé).
// Session expirée entre-temps (redirection vers compte/login.php) : une vraie
// navigation s'impose, comme pour chargerPartiel().
// Message de résultat (#flash-zone) d'une réponse AJAX quand la page
// d'arrivée n'a pas la même zone (ex. fiche élève enregistrée -> page
// « voir ») : la réponse a déjà CONSOMMÉ le message côté serveur, une simple
// re-navigation l'aurait perdu (« aucun message après changement de
// classe », 02/10/2026). On le garde le temps de la navigation.
function naviguerAvecFlash(html, url) {
    try {
        const f = new DOMParser().parseFromString(html, 'text/html').getElementById('flash-zone');
        if (f && f.innerHTML.trim()) sessionStorage.setItem('flash_differe', f.innerHTML);
    } catch (e) { /* stockage indisponible : navigation quand même */ }
    window.location.href = url;
}
// Met le message en évidence : remonte en haut de page et le fait clignoter.
function signalerFlash() {
    const z = document.getElementById('flash-zone');
    if (!z || !z.querySelector('.alert')) return;
    z.scrollIntoView({ behavior: 'smooth', block: 'start' });
    z.querySelectorAll('.alert').forEach((a) => { a.classList.add('flash-attention'); });
}
function afficherErreurEnregistrement(statut) {
    const msg = statut === 403
        ? "L'enregistrement a été refusé par le serveur (erreur 403). Rien n'a été modifié. Réessayez ; si l'erreur persiste, signalez-la à l'administrateur."
        : "L'enregistrement a échoué (erreur " + statut + " du serveur). Rien n'a été modifié. Réessayez dans un instant.";
    const z = document.getElementById('flash-zone');
    if (z) {
        z.innerHTML = '<div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 py-2" role="alert">'
            + '<i class="bi bi-exclamation-triangle"></i><span></span>'
            + '<button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button></div>';
        z.querySelector('span').textContent = msg;
        signalerFlash();
    }
    alert(msg);
}
document.addEventListener('DOMContentLoaded', () => {
    let differe = null;
    try { differe = sessionStorage.getItem('flash_differe'); sessionStorage.removeItem('flash_differe'); } catch (e) {}
    const z = document.getElementById('flash-zone');
    if (differe && z && !z.innerHTML.trim()) z.innerHTML = differe;
    signalerFlash();
});

function soumettreFormulaireAjax(form, containerId) {
    const container = document.getElementById(containerId);
    if (!container) { form.submit(); return; }
    const action = form.getAttribute('action') || window.location.href;
    // FormData brut (PAS URLSearchParams) : certains formulaires de l'appli
    // ont enctype="multipart/form-data" (ex. primaire/pages/eleves/dossier_upload.php)
    // — un fichier passé dans URLSearchParams serait sérialisé en texte
    // ("[object File]"), corrompant l'upload. fetch() gère nativement
    // FormData comme body (Content-Type multipart correct pour les deux cas).
    const body = new FormData(form);
    const submitter = form.dataset.dernierSubmitter;
    if (submitter) { const [n, v] = JSON.parse(submitter); if (n) body.set(n, v); }
    container.style.opacity = '.5';
    let urlFinale = action;
    fetch(action, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then((r) => {
            urlFinale = r.url; // POST déjà exécuté à ce stade — un secours ne doit plus jamais renvoyer le formulaire (double enregistrement), seulement RE-NAVIGUER vers cette URL.
            if (r.redirected && /\/login\.php(\?|$)/.test(r.url)) { window.location.href = r.url; return null; }
            if (!r.ok) { const err = new Error('HTTP ' + r.status); err.http = r.status; throw err; }
            return r.text();
        })
        .then((html) => {
            if (html === null) return;
            // Le POST a déjà réussi ici (réponse serveur reçue) — toute erreur
            // d'injection à partir de ce point ne doit plus jamais renvoyer le
            // formulaire (double enregistrement), seulement re-naviguer.
            try {
                if (!injecterHtmlDansZone(html, container)) { naviguerAvecFlash(html, urlFinale); return; }
                container.style.opacity = '';
                container.dispatchEvent(new CustomEvent('partielCharge', { bubbles: true }));
                signalerFlash();
            } catch (e) {
                naviguerAvecFlash(html, urlFinale);
            }
        })
        .catch((e) => {
            container.style.opacity = '';
            // Le serveur a RÉPONDU par une erreur (403 du pare-feu, 500…) :
            // on l'annonce clairement au lieu de renvoyer le formulaire (qui
            // affichait une page « Forbidden » brute).
            if (e && e.http) { afficherErreurEnregistrement(e.http); return; }
            // Échec AVANT toute réponse serveur exploitable (réseau coupé...) :
            // seul cas où renvoyer le formulaire normalement est sûr, le POST
            // n'a alors jamais atteint le serveur.
            form.submit();
        });
}

// Délégation d'événements sur un conteneur STABLE (jamais lui-même remplacé
// par chargerPartiel — seul son innerHTML change) : survit donc à chaque
// rechargement partiel sans devoir ré-attacher quoi que ce soit.
//  - <a data-ajax-nav href="..."> : clic -> navigation AJAX vers cet href.
//  - <form data-ajax-nav-form method="get"> : soumission -> sérialise et
//    navigue en AJAX au lieu du submit natif.
//  - <form data-ajax-post-form method="post"> : soumission -> envoyée en
//    AJAX (soumettreFormulaireAjax) au lieu du submit natif — pour les
//    enregistrements (paiement, note, fiche élève...).
//  - un champ data-ajax-nav-auto dans un tel formulaire : changement ->
//    déclenche la soumission (remplace onchange="this.form.submit()").
function initAjaxZone(containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;
    container.addEventListener('click', (e) => {
        const a = e.target.closest('a[data-ajax-nav]');
        if (!a || !container.contains(a)) return;
        e.preventDefault();
        chargerPartiel(a.getAttribute('href'), containerId);
    });
    // Mémorise le bouton submit qui a déclenché l'envoi (voir remarque sur
    // e.submitter plus bas) — capturé ICI, en phase de capture sur tout
    // clic, car l'événement 'submit' lui-même arrive après que le navigateur
    // ait déjà déterminé son submitter, mais on veut la même info
    // disponible pour data-ajax-post-form (submit standard, pas de
    // e.submitter fiable une fois passé par requestSubmit indirect).
    container.addEventListener('click', (e) => {
        const btn = e.target.closest('button[type="submit"], input[type="submit"]');
        if (!btn) return;
        const form = btn.closest('form[data-ajax-nav-form], form[data-ajax-post-form]');
        if (!form || !container.contains(form)) return;
        form.dataset.dernierSubmitter = JSON.stringify([btn.name || '', btn.value || '']);
    }, true);
    container.addEventListener('submit', (e) => {
        const form = e.target.closest('form[data-ajax-nav-form]');
        if (!form || !container.contains(form)) return;
        e.preventDefault();
        // new FormData(form) seul NE capture PAS le name/value du bouton
        // <button type="submit" name="..." value="..."> qui a déclenché la
        // soumission (contrairement à un submit natif du navigateur) — sans
        // e.submitter, un formulaire avec plusieurs boutons submit (ex.
        // Trimestre/Annuel dans primaire/pages/bulletins(_arabe)/index.php) perdait
        // silencieusement ce paramètre, retombant toujours sur sa valeur par
        // défaut côté PHP quel que soit le bouton cliqué. Bug réel trouvé le
        // 13/08 (menu Bulletins : Trimestre et Annuel affichaient toujours
        // la même chose).
        const params = new URLSearchParams(new FormData(form));
        if (e.submitter && e.submitter.name) params.set(e.submitter.name, e.submitter.value);
        const action = form.getAttribute('action') || window.location.pathname;
        chargerPartiel(action + (params.toString() ? '?' + params.toString() : ''), containerId);
    });
    container.addEventListener('submit', (e) => {
        const form = e.target.closest('form[data-ajax-post-form]');
        if (!form || !container.contains(form)) return;
        // Un onsubmit="return confirm(...)" sur le formulaire lui-même
        // (ex. suppression) tourne AVANT ce listener délégué (phase cible
        // avant phase de bulle) et appelle déjà preventDefault() si
        // l'utilisateur annule — on respecte cette annulation, jamais
        // d'envoi AJAX dans ce cas.
        if (e.defaultPrevented) return;
        e.preventDefault();
        soumettreFormulaireAjax(form, containerId);
    });
    container.addEventListener('change', (e) => {
        const champ = e.target.closest('[data-ajax-nav-auto]');
        if (!champ || !container.contains(champ)) return;
        const form = champ.closest('form[data-ajax-nav-form]');
        if (form) form.requestSubmit();
    });
    window.addEventListener('popstate', (e) => {
        if (e.state && e.state.ajaxZone === containerId) {
            chargerPartiel(e.state.url, containerId);
        } else {
            // Retour à l'entrée d'historique d'origine (avant toute navigation
            // AJAX, donc sans state) : un rechargement complet reste le seul
            // moyen sûr de retrouver exactement le rendu initial.
            window.location.reload();
        }
    });
}

// À utiliser quand l'aperçu est déclenché depuis une AUTRE modale déjà
// ouverte (ex. choix de colonnes/format) : attend la fin de sa fermeture
// avant d'ouvrir la modale d'aperçu, sinon Bootstrap peut laisser un
// backdrop fantôme.
function afficherApercuApresFermeture(idModaleSource, url, titre, typeDocument = null, orientation = 'portrait') {
  const modalEl = document.getElementById(idModaleSource);
  modalEl.addEventListener('hidden.bs.modal', () => afficherApercu(url, titre, typeDocument, orientation), { once: true });
  bootstrap.Modal.getInstance(modalEl).hide();
}
<?php if (!empty($ajax_zone_id)): ?>
// Appelé ICI (dans le même <script>, juste après la définition de
// initAjaxZone) plutôt que par un <script> séparé dans la page appelante
// placé AVANT cet include — un appel plus tôt échouerait silencieusement
// (ReferenceError), laissant la zone sans écouteur et donc tous les
// sélecteurs/liens inertes. Chaque page définit simplement
// `$ajax_zone_id = 'id-de-sa-zone';` avant d'inclure ce fichier.
initAjaxZone(<?= json_encode($ajax_zone_id) ?>);
<?php endif; ?>
</script>
<script>
// ═══ Restriction de saisie sur les champs numériques (montants, coefficients,
//     ordres, notes, seuils...) — demande du 21/08/2026 ═══
// S'applique automatiquement à TOUT <input type="number"> de l'application,
// page courante ET pages futures (rien à faire ailleurs) : le champ est
// converti en type="text" (avec inputmode adapté pour le clavier des
// téléphones/tablettes) puis filtré à chaque frappe pour n'accepter QUE des
// chiffres, plus — si le champ déclare un pas décimal (step="0.01", "0.25",
// "any"...) — UN séparateur décimal, virgule OU point ("3,45" comme "3.45"),
// et un signe "-" en tête si min est négatif.
// Pourquoi ne pas garder type="number" : son filtrage clavier natif dépend
// de la langue du navigateur et rejette souvent silencieusement la virgule
// décimale (pourtant l'usage courant en français) — impossible à corriger
// de façon fiable par script une fois le caractère bloqué en amont par le
// navigateur lui-même. Le serveur reste la source de vérité (conversion
// virgule → point avant chaque cast en float, déjà en place dans tout le
// projet) : ce filtrage est un confort de saisie, pas un contrôle de
// sécurité.
(function () {
  function decimalesAutorisees(input) {
    var step = (input.getAttribute('step') || '').trim().toLowerCase();
    return step !== '' && step !== '1';
  }
  function negatifAutorise(input) {
    var min = input.getAttribute('min');
    if (min === null) return false;
    var v = parseFloat(min.replace(',', '.'));
    return !isNaN(v) && v < 0;
  }
  function nettoyer(valeur, decimales, negatif) {
    var res = '', virgule = false, signe = false;
    for (var i = 0; i < valeur.length; i++) {
      var car = valeur[i];
      if (car >= '0' && car <= '9') { res += car; continue; }
      if (negatif && car === '-' && res === '' && !signe) { res += car; signe = true; continue; }
      if (decimales && (car === ',' || car === '.') && !virgule) { res += car; virgule = true; continue; }
      // tout autre caractère (lettre, symbole, séparateur en trop...) est ignoré.
    }
    return res;
  }
  function filtrer(input, decimales, negatif) {
    var avant = input.value;
    var apres = nettoyer(avant, decimales, negatif);
    if (apres === avant) return;
    var pos = input.selectionStart;
    var diff = avant.length - apres.length;
    input.value = apres;
    var nouvellePos = Math.max(0, (pos === null ? apres.length : pos) - diff);
    try { input.setSelectionRange(nouvellePos, nouvellePos); } catch (e) {}
  }
  function activer(input) {
    if (input.dataset.numFiltre) return;
    input.dataset.numFiltre = '1';
    var decimales = decimalesAutorisees(input);
    var negatif = negatifAutorise(input);
    input.setAttribute('type', 'text');
    input.setAttribute('inputmode', decimales ? 'decimal' : 'numeric');
    input.addEventListener('input', function () { filtrer(input, decimales, negatif); });
  }
  function initialiserSaisieNumerique(racine) {
    racine.querySelectorAll('input[type="number"]').forEach(activer);
  }
  document.addEventListener('DOMContentLoaded', function () { initialiserSaisieNumerique(document); });
  // Contenu rechargé en AJAX partiel (voir chargerPartiel() plus haut) : les
  // éventuels nouveaux champs number de la zone remplacée doivent être
  // réactivés, l'événement bubble jusqu'à document.
  document.addEventListener('partielCharge', function (e) { initialiserSaisieNumerique(e.target); });
})();
</script>
<script>
// ═══ Enregistrement automatique des formulaires de saisie de notes (09/12/2026) ═══
// Tout <form data-autosave-form> : dès qu'une case notes[...] change (on
// quitte la case), SA LIGNE (tous les champs « notes[id]… » de la même clé)
// est envoyée seule au gestionnaire habituel du formulaire (même action,
// mêmes contrôles côté serveur : il n'enregistre que les lignes reçues).
// Un envoi à la fois par formulaire ; ce qui change pendant l'envoi part
// juste après. Succès = message vert dans #flash-zone de la réponse.
// Les valeurs pas encore confirmées sont gardées dans le navigateur
// (localStorage) et renvoyées au prochain affichage du même formulaire.
(function () {
  var etats = new WeakMap();
  function etat(f) { var e = etats.get(f); if (!e) { e = { sales: new Set(), enCours: false }; etats.set(f, e); } return e; }
  function cleLigne(nom) { var m = /^notes\[[^\]]*\]/.exec(nom || ''); return m ? m[0] : null; }
  function cleBrouillon(f) {
    var p = [];
    f.querySelectorAll('input[type="hidden"]').forEach(function (h) { if (h.name && h.name !== 'csrf') p.push(h.name + '=' + h.value); });
    return 'siges_brouillon_form:' + location.pathname + ':' + p.join('&');
  }
  function brouillon(f) { try { return JSON.parse(localStorage.getItem(cleBrouillon(f)) || '{}'); } catch (e) { return {}; } }
  function brouillonEcrire(f, b) {
    try { if (Object.keys(b).length) localStorage.setItem(cleBrouillon(f), JSON.stringify(b)); else localStorage.removeItem(cleBrouillon(f)); } catch (e) {}
  }
  function champsLigne(f, cle) {
    return Array.prototype.filter.call(f.elements, function (c) { return c.name && c.name.indexOf(cle) === 0; });
  }
  function marquer(f, cle, classe, titre) {
    champsLigne(f, cle).forEach(function (c) {
      c.classList.remove('as-att', 'as-ok', 'as-err');
      if (classe) c.classList.add(classe);
      if (titre !== undefined) c.title = titre;
    });
  }
  function statut(f) {
    var s = f.querySelector('.as-statut');
    if (!s) {
      var btn = f.querySelector('button:not([type="button"]), input[type="submit"]');
      s = document.createElement('span');
      s.className = 'as-statut ms-2';
      s.style.fontSize = '.78rem';
      if (btn && btn.parentNode) btn.parentNode.insertBefore(s, btn.nextSibling); else f.appendChild(s);
    }
    var e = etat(f), nbErr = f.querySelectorAll('.as-err').length;
    if (e.enCours || e.sales.size) s.innerHTML = '<span class="text-warning"><span class="spinner-border spinner-border-sm me-1"></span>Enregistrement…</span>';
    else if (nbErr) s.innerHTML = '<span class="text-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i>' + nbErr + ' case(s) non enregistrée(s) — cliquez sur « Enregistrer »</span>';
    else s.innerHTML = '<span class="text-success"><i class="bi bi-cloud-check-fill me-1"></i>Enregistrement automatique</span>';
  }
  function envoyer(f) {
    var e = etat(f);
    if (e.enCours || !e.sales.size) { statut(f); return; }
    var cles = Array.from(e.sales); e.sales.clear(); e.enCours = true;
    var fd = new FormData(), complet = new FormData(f);
    complet.forEach(function (v, n) {
      var c = cleLigne(n);
      if (!c || cles.indexOf(c) >= 0) fd.append(n, v);
    });
    var valeurs = {};
    cles.forEach(function (c) { champsLigne(f, c).forEach(function (x) { valeurs[x.name] = x.value; }); marquer(f, c, 'as-att'); });
    statut(f);
    fetch(f.getAttribute('action') || location.href, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) {
        if (r.redirected && /\/login\.php(\?|$)/.test(r.url)) throw new Error('Session expirée — reconnectez-vous puis cliquez sur « Enregistrer ».');
        if (!r.ok) throw new Error('Erreur ' + r.status + ' du serveur.');
        return r.text();
      })
      .then(function (html) {
        var i = html.indexOf('id="flash-zone"'), zone = i >= 0 ? html.substr(i, 3000) : '';
        if (zone.indexOf('alert-success') < 0) {
          var m = /alert-danger[\s\S]*?<span>([\s\S]*?)<\/span>/.exec(zone);
          var tmp = document.createElement('div'); tmp.innerHTML = m ? m[1] : (i < 0 ? html.slice(0, 300) : '');
          throw new Error((tmp.textContent || 'Enregistrement refusé par le serveur.').trim());
        }
        var b = brouillon(f);
        cles.forEach(function (c) {
          if (e.sales.has(c)) return;   // modifiée de nouveau pendant l'envoi
          var change = champsLigne(f, c).some(function (x) { return x.value !== valeurs[x.name]; });
          if (change) return;
          champsLigne(f, c).forEach(function (x) { delete b[x.name]; });
          marquer(f, c, 'as-ok', 'Enregistrée');
          setTimeout(function () { marquer(f, c, null); }, 1200);
        });
        brouillonEcrire(f, b);
      })
      .catch(function (err) {
        cles.forEach(function (c) { if (!e.sales.has(c)) marquer(f, c, 'as-err', err.message || 'Non enregistrée'); });
      })
      .then(function () { e.enCours = false; if (e.sales.size) envoyer(f); else statut(f); });
  }
  document.addEventListener('input', function (ev) {
    var c = ev.target, f = c.form;
    if (!f || !f.hasAttribute('data-autosave-form') || !cleLigne(c.name)) return;
    var b = brouillon(f); b[c.name] = c.value; brouillonEcrire(f, b);
  });
  document.addEventListener('change', function (ev) {
    var c = ev.target, f = c.form;
    if (!f || !f.hasAttribute('data-autosave-form')) return;
    var cle = cleLigne(c.name);
    if (!cle) return;
    var b = brouillon(f); b[c.name] = c.value; brouillonEcrire(f, b);
    etat(f).sales.add(cle);
    envoyer(f);
  });
  document.addEventListener('submit', function (ev) {
    if (ev.target.hasAttribute && ev.target.hasAttribute('data-autosave-form')) window.__notesEnvoiForm = true;
  }, true);
  function restaurer(racine) {
    (racine || document).querySelectorAll('form[data-autosave-form]').forEach(function (f) {
      statut(f);
      var b = brouillon(f), reste = {};
      var aRenvoyer = [];
      Object.keys(b).forEach(function (n) {
        var c = f.elements.namedItem(n);
        if (!c || c.length || c.disabled || c.readOnly) return;   // case disparue / fermée : abandonnée
        if (c.value === b[n]) return;                              // déjà la valeur du serveur : enregistrée
        reste[n] = b[n];
        c.value = b[n];
        aRenvoyer.push(c);
      });
      brouillonEcrire(f, reste);
      aRenvoyer.forEach(function (c) {
        c.dispatchEvent(new Event('input', { bubbles: true }));
        c.dispatchEvent(new Event('change', { bubbles: true }));
      });
    });
  }
  document.addEventListener('DOMContentLoaded', function () { restaurer(document); });
  document.addEventListener('partielCharge', function (ev) { restaurer(ev.target); });
  window.addEventListener('beforeunload', function (ev) {
    if (window.__notesEnvoiForm) return;
    if (document.querySelector('form[data-autosave-form] .as-att, form[data-autosave-form] .as-err')) { ev.preventDefault(); ev.returnValue = ''; }
  });
  var st = document.createElement('style');
  st.textContent = '.as-att{border-color:#f59e0b!important;background:#fffbeb!important}'
    + '.as-ok{border-color:#16a34a!important;background:#f0fdf4!important;transition:background .4s}'
    + '.as-err{border-color:#dc2626!important;background:#fef2f2!important}';
  document.head.appendChild(st);
})();

// ═══ Navigation au clavier dans les grilles de saisie (09/12/2026) ═══
// Dans TOUT tableau de l'application contenant des champs (notes, heures
// d'absence, coefficients...) : flèches ↑ ↓ = même colonne, ligne
// précédente / suivante ; flèches ← → = case précédente / suivante de la
// ligne (puis ligne voisine), seulement quand le curseur est déjà au début
// / à la fin du texte (ou le texte entier sélectionné) pour ne pas gêner
// la correction d'une valeur. Le contenu de la case atteinte est
// sélectionné : la frappe remplace l'ancienne valeur.
// Écouteur unique sur document : couvre aussi les contenus rechargés en
// AJAX partiel. Une page qui gère déjà une flèche (preventDefault) garde
// son comportement ; un tableau peut s'exclure avec data-sans-fleches.
(function () {
  var TYPES_EXCLUS = { hidden: 1, radio: 1, file: 1, button: 1, submit: 1, reset: 1, image: 1, range: 1, color: 1, date: 1, time: 1, 'datetime-local': 1, month: 1, week: 1 };
  function navigable(el) {
    if (!el || el.tagName !== 'INPUT' || TYPES_EXCLUS[(el.type || '').toLowerCase()]) return false;
    return !el.disabled && !el.readOnly && el.offsetParent !== null;
  }
  function colonne(td) {   // position visuelle de la cellule (colspan compris)
    var c = 0, x = td.previousElementSibling;
    while (x) { c += x.colSpan || 1; x = x.previousElementSibling; }
    return c;
  }
  function champsLigne(tr, table) {
    var res = [];
    tr.querySelectorAll('input').forEach(function (i) {
      var td = i.closest('td, th');
      if (td && td.parentElement === tr && i.closest('table') === table && navigable(i)) res.push(i);
    });
    return res;
  }
  function aller(i) { i.focus(); try { if (i.select) i.select(); } catch (e) {} }
  function auBord(el, gauche) {
    if (el.type === 'checkbox') return true;
    try {
      var d = el.selectionStart, f = el.selectionEnd, n = (el.value || '').length;
      if (d === null) return true;
      if (d === 0 && f === n) return true;            // tout sélectionné
      return gauche ? (d === 0 && f === 0) : (d === n && f === n);
    } catch (e) { return true; }
  }
  document.addEventListener('keydown', function (e) {
    var k = e.key;
    if (k !== 'ArrowUp' && k !== 'ArrowDown' && k !== 'ArrowLeft' && k !== 'ArrowRight') return;
    if (e.defaultPrevented || e.altKey || e.ctrlKey || e.metaKey || e.shiftKey || e.isComposing) return;
    var el = e.target;
    if (!navigable(el)) return;
    var td = el.closest('td, th'), table = el.closest('table');
    if (!td || !table || table.closest('[data-sans-fleches]')) return;
    var tr = td.parentElement;
    var lignes = Array.prototype.filter.call(table.rows, function (r) { return r.closest('table') === table; });
    var li = lignes.indexOf(tr);
    if (li < 0) return;
    var cible = null;
    if (k === 'ArrowUp' || k === 'ArrowDown') {
      var col = colonne(td), pas = k === 'ArrowDown' ? 1 : -1;
      for (var r = li + pas; r >= 0 && r < lignes.length && !cible; r += pas) {
        champsLigne(lignes[r], table).some(function (i) {
          if (colonne(i.closest('td, th')) === col) { cible = i; return true; }
          return false;
        });
      }
    } else {
      if (!auBord(el, k === 'ArrowLeft')) return;
      var ch = champsLigne(tr, table), idx = ch.indexOf(el), sens = k === 'ArrowRight' ? 1 : -1;
      cible = ch[idx + sens] || null;
      for (var r2 = li + sens; !cible && r2 >= 0 && r2 < lignes.length; r2 += sens) {   // bout de ligne : ligne voisine
        var ch2 = champsLigne(lignes[r2], table);
        if (ch2.length) cible = sens > 0 ? ch2[0] : ch2[ch2.length - 1];
      }
    }
    if (!cible) return;
    e.preventDefault();
    aller(cible);
  });
})();
</script>
<script>
// Tableaux triables (24/10/2026) : <table class="table-triable">, clic sur un
// en-tête = tri croissant puis décroissant de cette colonne. Valeur triée :
// attribut data-tri de la cellule, sinon son texte (ordre alphabétique
// français, nombres dans l'ordre naturel). En-tête exclu : data-sans-tri.
(function () {
  function trier(table, th) {
    var idx = Array.prototype.indexOf.call(th.parentNode.children, th);
    var corps = table.tBodies[0];
    if (!corps) return;
    var sens = th.dataset.sens === 'asc' ? 'desc' : 'asc';
    table.querySelectorAll('thead th').forEach(function (t) { delete t.dataset.sens; });
    th.dataset.sens = sens;
    // Bandeaux de groupe (ex. séries d'une classe mixte, tr.ligne-serie) : sans
    // objet une fois les lignes réordonnées — masqués (31/10/2026).
    Array.prototype.forEach.call(corps.querySelectorAll('tr.ligne-serie'), function (r) { r.style.display = 'none'; });
    var lignes = Array.prototype.filter.call(corps.rows, function (r) { return r.cells.length > idx && !r.classList.contains('ligne-serie'); });
    var val = function (r) {
      var c = r.cells[idx];
      if (c.dataset.tri !== undefined) return c.dataset.tri.trim();
      var champ = c.querySelector('input:not([type=hidden]):not([type=checkbox]), select');   // ex. note en cours de saisie
      return (champ ? champ.value : c.textContent).trim();
    };
    lignes.sort(function (a, b) {
      var r = val(a).localeCompare(val(b), 'fr', { numeric: true, sensitivity: 'base' });
      return sens === 'asc' ? r : -r;
    });
    lignes.forEach(function (r) { corps.appendChild(r); });
  }
  document.addEventListener('click', function (e) {
    var th = e.target.closest('table.table-triable thead th');
    if (!th || th.hasAttribute('data-sans-tri')) return;
    trier(th.closest('table'), th);
  });
})();
</script>
<style>
table.table-triable thead th:not([data-sans-tri]){cursor:pointer;user-select:none;white-space:nowrap}
table.table-triable thead th:not([data-sans-tri])::after{content:'\2195';opacity:.3;margin-left:4px;font-size:.75em}
table.table-triable thead th[data-sens="asc"]::after{content:'\25B2';opacity:.8}
table.table-triable thead th[data-sens="desc"]::after{content:'\25BC';opacity:.8}
</style>
<?= function_exists('db_stats_html') ? db_stats_html() : '' /* N requêtes SQL — en local uniquement */ ?>
<?= function_exists('audit_gps_script') ? audit_gps_script() : '' /* position GPS après connexion (31/10/2026) */ ?>
</body>
</html>
