// assets/js/photos-retouche.js — retouche d'une photo d'élève : cadrage d'identité
// automatique (tête entière, centrée), éclairage, contraste, bruit, netteté,
// remplacement du fond (blanc, gris, bleu)
// ou télécharger une version à fond transparent.
// Ouvert par le bouton « Retoucher » du recadrage (photos-eleves.js et
// primaire/pages/eleves/form.php).
// Tout se fait DANS LE NAVIGATEUR : aucune photo n'est envoyée à un service
// extérieur, et le détourage marche sans Internet (assets/vendor/selfie/
// et assets/vendor/visage/, ≈ 6 Mo chacun, chargés au premier usage).
// La photo enregistrée reste un JPEG 300×400 : les bulletins, cartes et
// certificats (FPDF / GD) n'attendent pas de transparence.
window.PhotosRetouche = (function () {
  const T = s => (window.SIGES_T && window.SIGES_T[s]) || s;   // anglais : noyau/lang/en/js.php
  const L = 300, H = 400, N = L * H, QUALITE = 0.9;
  const VENDOR = new URL('../vendor/', document.currentScript.src).href;
  const FONDS = { origine: null, blanc: [255, 255, 255], gris: [236, 238, 241], bleu: [205, 225, 245] };
  const CLE = 'siges_photo_retouche';

  // ── Modules MediaPipe (détourage, visage) ─────────────────────────
  // Binaires renommés en .txt : voir assets/vendor/selfie/README.md.
  function module(dossier, script, classe, options) {
    let chargement = null, recevoir = null;
    function charger() {
      if (chargement) return chargement;
      chargement = new Promise((ok, ko) => {
        const s = document.createElement('script');
        s.src = VENDOR + dossier + script;
        s.onload = ok; s.onerror = () => ko(new Error('script'));
        document.head.appendChild(s);
      }).then(() => {
        const m = new window[classe]({ locateFile: f => VENDOR + dossier + f + (/\.js$/.test(f) ? '' : '.txt') });
        m.setOptions(options);
        m.onResults(r => { if (recevoir) recevoir(r); });
        return m.initialize().then(() => m);
      });
      chargement.catch(() => { chargement = null; });   // nouvel essai possible
      return chargement;
    }
    // lire(resultats) : appelé pendant le rappel (les images du module sont réutilisées ensuite).
    return (image, lire) => enFile(async () => {
      const m = await delai(charger(), 90000);
      return delai(new Promise((ok, ko) => {
        recevoir = r => ok(lire(r));
        m.send({ image }).catch(ko);
      }), 30000);
    });
  }
  // Une seule photo à la fois dans les modules (imports en lot : envois parallèles).
  let file = Promise.resolve();
  function enFile(f) { const p = file.then(f); file = p.catch(() => {}); return p; }
  const segmenter = module('selfie/', 'selfie_segmentation.js', 'SelfieSegmentation', { modelSelection: 0, selfieMode: false });
  const detecter  = module('visage/', 'face_detection.js', 'FaceDetection', { model: 'short', selfieMode: false, minDetectionConfidence: 0.5 });
  function delai(p, ms) {
    return Promise.race([p, new Promise((_, ko) => setTimeout(() => ko(new Error('délai')), ms))]);
  }
  // Masque 300×400 : 0 = fond, 1 = élève.
  async function detourer(source, gris) {
    const brut = await segmenter(source, r => {
      const g = toile().getContext('2d');
      g.drawImage(r.segmentationMask, 0, 0, L, H);
      const d = g.getImageData(0, 0, L, H).data, a = new Float32Array(N);
      for (let i = 0; i < N; i++) a[i] = d[i * 4 + 3] / 255;
      return a;
    });
    // Contour recalé sur les vrais bords de la photo, puis resserré pour ne
    // pas garder de liseré de l'ancien fond.
    const m = filtreGuide(gris, brut, 5, 0.0008);
    for (let i = 0; i < N; i++) {
      const t = Math.min(1, Math.max(0, (m[i] - 0.4) / 0.45));
      m[i] = t * t * (3 - 2 * t);
    }
    return m;
  }
  function moyenne(src, r) {
    const tmp = new Float32Array(N), out = new Float32Array(N);
    for (let y = 0; y < H; y++) {
      let s = 0, n = 0;
      for (let x = -r; x < L; x++) {
        if (x + r < L) { s += src[y * L + x + r]; n++; }
        if (x - r - 1 >= 0) { s -= src[y * L + x - r - 1]; n--; }
        if (x >= 0) tmp[y * L + x] = s / n;
      }
    }
    for (let x = 0; x < L; x++) {
      let s = 0, n = 0;
      for (let y = -r; y < H; y++) {
        if (y + r < H) { s += tmp[(y + r) * L + x]; n++; }
        if (y - r - 1 >= 0) { s -= tmp[(y - r - 1) * L + x]; n--; }
        if (y >= 0) out[y * L + x] = s / n;
      }
    }
    return out;
  }
  function filtreGuide(I, p, r, eps) {
    const mul = (a, b) => a.map((v, i) => v * b[i]);
    const mI = moyenne(I, r), mp = moyenne(p, r), cII = moyenne(mul(I, I), r), cIp = moyenne(mul(I, p), r);
    const a = new Float32Array(N), b = new Float32Array(N);
    for (let i = 0; i < N; i++) {
      a[i] = (cIp[i] - mI[i] * mp[i]) / (cII[i] - mI[i] * mI[i] + eps);
      b[i] = mp[i] - a[i] * mI[i];
    }
    const ma = moyenne(a, r), mb = moyenne(b, r);
    return ma.map((v, i) => v * I[i] + mb[i]);
  }

  // Presque rien de reconnu comme une personne : détourage non fiable.
  function personneAbsente(m) { let aire = 0; for (let i = 0; i < N; i++) aire += m[i]; return aire < N * 0.08; }

  // ── Cadrage d'identité ────────────────────────────────────────────
  // Visages d'une image, en pixels : [{ x, y, l, h }] (centre, largeur, hauteur).
  function visages(image) {
    const W = image.width, HT = image.height;
    return detecter(image, r => r.detections.map(d => ({
      x: d.boundingBox.xCenter * W, y: d.boundingBox.yCenter * HT, l: d.boundingBox.width * W, h: d.boundingBox.height * HT })));
  }
  // Zone z de l'image en 600×800. Ce qui dépasse est prolongé par les bords de
  // l'image : place au-dessus d'une tête trop haute, épaules au ras du cadre.
  function extraireZone(image, z) {
    const c = document.createElement('canvas'); c.width = 2 * L; c.height = 2 * H;
    const g = c.getContext('2d'), k = c.width / z.w, W = image.width, HT = image.height;
    g.imageSmoothingQuality = 'high';
    const x0 = Math.max(0, z.x), y0 = Math.max(0, z.y), x1 = Math.min(W, z.x + z.w), y1 = Math.min(HT, z.y + z.h);
    const X0 = Math.round((x0 - z.x) * k), Y0 = Math.round((y0 - z.y) * k), X1 = Math.round((x1 - z.x) * k), Y1 = Math.round((y1 - z.y) * k);
    g.drawImage(image, x0, y0, x1 - x0, y1 - y0, X0, Y0, X1 - X0, Y1 - Y0);
    if (X0 > 0) g.drawImage(c, X0 + 1, Y0, 1, Y1 - Y0, 0, Y0, X0 + 1, Y1 - Y0);
    if (X1 < c.width) g.drawImage(c, X1 - 2, Y0, 1, Y1 - Y0, X1 - 1, Y0, c.width - X1 + 1, Y1 - Y0);
    if (Y0 > 0) g.drawImage(c, 0, Y0 + 1, c.width, 1, 0, 0, c.width, Y0 + 1);
    if (Y1 < c.height) g.drawImage(c, 0, Y1 - 2, c.width, 1, 0, Y1 - 1, c.width, c.height - Y1 + 1);
    return c;
  }
  // Cadre 3:4 avec toute la tête (cheveux, foulard), centrée, un peu d'air
  // au-dessus et les épaules. image : photo ENTIÈRE ; zone : cadre choisi à la
  // main, qui désigne l'élève s'il y a plusieurs visages. null = aucun visage.
  async function cadrer(image, zone) {
    const dedans = v => !zone || (v.x > zone.x && v.x < zone.x + zone.w && v.y > zone.y && v.y < zone.y + zone.h);
    let liste = (await visages(image)).filter(dedans);
    // Élève loin de l'appareil : on cherche de plus près, par morceaux qui se chevauchent.
    const base = zone || { x: 0, y: 0, w: image.width, h: image.height };
    for (const n of zone ? [1, 2, 3] : [2, 3]) {
      if (liste.length) break;
      const w = base.w * (n === 1 ? 1 : 1.3 / n), h = base.h * (n === 1 ? 1 : 1.3 / n), cote = Math.max(w, h);
      for (let a = 0; a < n; a++) for (let b = 0; b < n; b++) {
        const x = base.x + (n === 1 ? 0 : a * (base.w - w) / (n - 1)), y = base.y + (n === 1 ? 0 : b * (base.h - h) / (n - 1));
        const c = document.createElement('canvas'), k = 640 / cote; c.width = Math.round(w * k); c.height = Math.round(h * k);
        c.getContext('2d').drawImage(image, x, y, w, h, 0, 0, c.width, c.height);
        liste.push(...(await visages(c)).map(v => ({ x: x + v.x / k, y: y + v.y / k, l: v.l / k, h: v.h / k })).filter(dedans));
      }
    }
    if (!liste.length) return zone ? cadrer(image, null) : null;   // cadre manuel à côté de l'élève : toute la photo
    const v = liste.reduce((a, b) => (b.l > a.l ? b : a)), W = image.width, HT = image.height;

    // Sommet et largeur réels de la tête, lus sur la silhouette autour du visage.
    const r = { w: v.l * 3.6, h: v.l * 4.8 }; r.x = v.x - r.w / 2; r.y = v.y - r.h * 0.5;
    const pres = extraireZone(image, r), c = toile();
    c.getContext('2d').drawImage(pres, 0, 0, L, H);
    const m = await detourer(pres, luminance(c.getContext('2d').getImageData(0, 0, L, H).data)), k = r.w / L;
    const dans = (x, y) => m[y * L + x] > 0.5, cx = L >> 1, cy = H >> 1, dl = Math.round(v.l / k * 0.3);
    let haut = cy, gauche = cx, droite = cx;
    for (let x = cx - dl; x <= cx + dl; x++) { let y = cy; while (y > 0 && dans(x, y - 1)) y--; haut = Math.min(haut, y); }
    for (let y = haut; y < cy + v.h / k * 0.3; y++) {
      if (!dans(cx, y)) continue;
      let a = cx, b = cx;
      while (a > 0 && dans(a - 1, y)) a--;
      while (b < L - 1 && dans(b + 1, y)) b++;
      gauche = Math.min(gauche, a); droite = Math.max(droite, b);
    }
    let sommet = r.y + haut * k, lt = (droite - gauche) * k;
    if (sommet > v.y - v.h * 0.6) sommet = v.y - v.h * 1.05;   // silhouette illisible : estimation
    sommet = Math.max(0, sommet, v.y - v.h * 2.2);
    lt = Math.min(v.l * 2.6, Math.max(v.l * 1.2, lt));
    const coupee = sommet <= HT * 0.006 + 1, menton = Math.min(HT, v.y + v.h * 0.55), ht = menton - sommet;

    // Tête ≈ 53 % de la hauteur ; resserré (72 % au plus) quand la photo manque
    // de matière en bas ou sur les côtés, pour ne pas inventer d'image.
    const air = coupee ? 0 : 0.1, mini = Math.max(ht / 0.72, lt / 0.94 / 0.75);
    let h = Math.max(ht / 0.53, lt / 0.8 / 0.75);
    h = Math.max(mini, Math.min(h, (HT - sommet) / (1 - air), 2 * Math.min(v.x, W - v.x) / 0.75));
    const z = { w: h * 0.75, h, x: v.x - h * 0.375, y: sommet - air * h };
    if (z.y + h > HT) z.y = HT - h;   // jamais de vide sous le buste
    const e = H / h;
    return { source: extraireZone(image, z), coupee, hautVide: Math.max(0, Math.ceil(-z.y * e)),
             visage: { x: (v.x - z.x) * e, y: (v.y - z.y) * e, l: v.l * e, h: v.h * e } };
  }
  // Une version de la photo à retoucher (cadrage automatique ou manuel).
  function creerVue(source, cadre) {
    const c = toile(), g = c.getContext('2d');
    g.imageSmoothingQuality = 'high'; g.drawImage(source, 0, 0, L, H);
    return { source, brut: g.getImageData(0, 0, L, H).data, visage: cadre ? cadre.visage : null, hautVide: cadre ? cadre.hautVide : 0,
             coupee: !!cadre && cadre.coupee, net: null, masque: null, calcul: null };
  }
  async function masquer(v) {
    const m = await detourer(v.source, luminance(v.brut));
    m.fill(0, 0, Math.min(H, v.hautVide) * L);   // place ajoutée au-dessus de la tête : toujours du fond
    return m;
  }

  // ── Corrections ───────────────────────────────────────────────────
  function toile() { const c = document.createElement('canvas'); c.width = L; c.height = H; return c; }
  function luminance(d) {
    const g = new Float32Array(N);
    for (let i = 0; i < N; i++) g[i] = (0.299 * d[i * 4] + 0.587 * d[i * 4 + 1] + 0.114 * d[i * 4 + 2]) / 255;
    return g;
  }
  // Réglage automatique : bruit lissé en respectant les contours, noirs/blancs
  // recalés (contraste), éclairage d'après le visage, netteté dosée selon le
  // flou de la photo. Les gains sont plafonnés et la teinte n'est jamais
  // touchée : la couleur de peau de l'élève doit rester la sienne — on ne
  // corrige qu'un visage sous-exposé (ou brûlé), et seulement en partie.
  function nettoyer(d, visage) {
    const g = luminance(d), lisse = new Float32Array(N * 3), poids = new Float32Array(256);
    for (let i = 0; i < 256; i++) poids[i] = Math.exp(-(i * i) / (2 * 14 * 14));
    for (let y = 0; y < H; y++) for (let x = 0; x < L; x++) {
      const i = y * L + x; let s = 0, r = 0, v = 0, b = 0;
      for (let dy = -2; dy <= 2; dy++) for (let dx = -2; dx <= 2; dx++) {
        const yy = y + dy, xx = x + dx;
        if (yy < 0 || yy >= H || xx < 0 || xx >= L) continue;
        const j = yy * L + xx, w = poids[Math.round(Math.abs(g[i] - g[j]) * 255)];
        s += w; r += w * d[j * 4]; v += w * d[j * 4 + 1]; b += w * d[j * 4 + 2];
      }
      lisse[i * 3] = r / s; lisse[i * 3 + 1] = v / s; lisse[i * 3 + 2] = b / s;
    }
    const gl = new Float32Array(N), histo = new Uint32Array(256);
    for (let i = 0; i < N; i++) {
      gl[i] = 0.299 * lisse[i * 3] + 0.587 * lisse[i * 3 + 1] + 0.114 * lisse[i * 3 + 2];
      histo[Math.min(255, Math.round(gl[i]))]++;
    }
    let bas = 0, haut = 255, c = 0;
    for (c = histo[0]; c < N * 0.005 && bas < 40;) c += histo[++bas];
    for (c = histo[255]; c < N * 0.005 && haut > 100;) c += histo[--haut];
    const k = 255 / (haut - bas), flou = moyenne(gl, 1), out = new Uint8ClampedArray(d.length);
    const etire = x => Math.min(255, Math.max(0, (x - bas) * k));
    let gamma = 1, detail = 0, nb = 0;
    const b = visage ? { x: visage.x, y: visage.y, l: visage.l * 0.4, h: visage.h * 0.4 } : { x: L / 2, y: H * 0.42, l: L * 0.25, h: H * 0.2 };
    const tons = [];
    for (let y = Math.max(0, Math.round(b.y - b.h)); y < Math.min(H, b.y + b.h); y++) for (let x = Math.max(0, Math.round(b.x - b.l)); x < Math.min(L, b.x + b.l); x++) {
      const i = y * L + x; tons.push(etire(gl[i])); detail += Math.abs(gl[i] - flou[i]) * k; nb++;
    }
    if (visage && nb) {
      const med = Math.min(250, Math.max(8, tons.sort((p, q) => p - q)[nb >> 1])), cible = med < 90 ? 90 : med > 200 ? 200 : med;
      gamma = 1 + 0.7 * (Math.log(cible / 255) / Math.log(med / 255) - 1);
      gamma = Math.min(1.3, Math.max(0.6, gamma));
    }
    const force = nb ? Math.min(1.5, Math.max(0.4, 1.5 / Math.max(0.5, detail / nb))) : 0.6;
    for (let i = 0; i < N; i++) {
      const net = force * Math.max(-12, Math.min(12, gl[i] - flou[i])) * k;
      const t = etire(gl[i]), gain = gamma === 1 || t < 1 ? 1 : 255 * Math.pow(t / 255, gamma) / t;
      for (let q = 0; q < 3; q++) out[i * 4 + q] = (lisse[i * 3 + q] - bas) * k * gain + net;
      out[i * 4 + 3] = 255;
    }
    return out;
  }

  // ── Fenêtre ───────────────────────────────────────────────────────
  let etat = null;
  const el = id => document.getElementById(id);
  function overlay() {
    if (el('prOverlay')) return;
    const o = document.createElement('div');
    o.className = 'crop-overlay'; o.id = 'prOverlay';
    const fond = (v, nom, style) => '<button type="button" class="btn btn-sm btn-outline-secondary" data-fond="' + v + '">' +
      (style ? '<span style="display:inline-block;width:.8em;height:.8em;border:1px solid #888;border-radius:2px;vertical-align:-1px;background:' + style + '"></span> ' : '') + T(nom) + '</button>';
    o.innerHTML =
      '<div class="crop-box" style="max-height:96vh;overflow:auto">' +
      '<div class="crop-head"><span><i class="bi bi-magic me-1"></i><span id="prTitre"></span></span></div>' +
      '<div class="d-flex justify-content-center gap-3 p-2" style="background:#8a8f98">' +
      '<figure class="m-0 text-center text-white" style="font-size:.72rem"><img id="prAvant" alt="" style="width:min(38vw,190px);display:block">' + T('Avant') + '</figure>' +
      '<figure class="m-0 text-center text-white" style="font-size:.72rem"><canvas id="prApres" width="' + L + '" height="' + H + '" style="width:min(38vw,190px);display:block"></canvas>' + T('Après') + '</figure></div>' +
      '<div class="p-2" style="font-size:.82rem">' +
      '<div class="d-flex flex-wrap align-items-center gap-1 mb-2"><span class="me-1">' + T('Fond') + '</span>' +
      fond('origine', 'D\'origine') + fond('blanc', 'Blanc', '#fff') + fond('gris', 'Gris clair', 'rgb(236,238,241)') + fond('bleu', 'Bleu clair', 'rgb(205,225,245)') + '</div>' +
      '<label class="d-flex align-items-center gap-2 mb-2"><span>' + T('Luminosité') + '</span><input type="range" class="form-range" id="prLum" min="-50" max="100" value="0"></label>' +
      '<div class="form-check" id="prCadBloc"><input class="form-check-input" type="checkbox" id="prCad"><label class="form-check-label" for="prCad">' + T('Cadrage automatique (tête entière, centrée)') + '</label></div>' +
      '<div class="form-check"><input class="form-check-input" type="checkbox" id="prNet"><label class="form-check-label" for="prNet">' + T('Réglage automatique (éclairage, contraste, bruit, netteté)') + '</label></div>' +
      '<div id="prStatut" role="status" style="min-height:1.4em"></div></div>' +
      '<div class="crop-foot">' +
      '<button type="button" class="btn btn-sm btn-outline-secondary" id="prPng"><i class="bi bi-download me-1"></i>' + T('PNG transparent') + '</button>' +
      '<button type="button" class="btn btn-sm btn-primary ms-auto" id="prOk"><i class="bi bi-check-lg me-1"></i>' + T('Valider') + '</button>' +
      '<button type="button" class="btn btn-sm btn-light" id="prRetour">' + T('Retour') + '</button></div></div>';
    document.body.appendChild(o);
    o.querySelectorAll('[data-fond]').forEach(b => b.addEventListener('click', () => { etat.fond = b.dataset.fond; memoriser(); actualiser(); }));
    el('prLum').addEventListener('input', rendre);
    el('prNet').addEventListener('change', () => { memoriser(); rendre(); });
    el('prCad').addEventListener('change', () => { memoriser(); actualiser(); });
    el('prRetour').addEventListener('click', fermer);
    el('prPng').addEventListener('click', telechargerPng);
    el('prOk').addEventListener('click', () => {
      const url = el('prApres').toDataURL('image/jpeg', QUALITE), cb = etat.cb;
      fermer(); cb(url, true);
    });
  }
  function fermer() { etat = null; el('prOverlay').classList.remove('show'); }
  function memoriser() {
    try { localStorage.setItem(CLE, JSON.stringify({ fond: etat.fond, net: el('prNet').checked, cad: el('prCad').checked })); } catch (e) { /* stockage refusé */ }
  }
  function statut(texte, classe, attente) {
    const s = el('prStatut');
    s.className = classe || 'text-muted'; s.textContent = texte;
    if (attente) s.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-1"></span>');
  }

  function bloquer(b) { el('prOk').disabled = el('prPng').disabled = b; }
  // Cadrage automatique ou cadrage manuel, calculé au premier besoin.
  async function choisirVue() {
    const e = etat, auto = e.complet && el('prCad').checked;
    if (auto && e.auto === undefined) {
      statut(T('Recherche du visage… (plus long la première fois)'), '', true);
      if (!e.calcul) e.calcul = cadrer(e.complet, e.zone).catch(err => { console.error('Cadrage :', err); return null; });
      const c = await e.calcul;
      e.auto = c ? creerVue(c.source, c) : null;
    }
    if (etat === e) e.v = el('prCad').checked && e.auto ? e.auto : e.manuel;
  }
  // Calcule le masque au premier besoin ; false si détourage impossible.
  async function assurerMasque() {
    const e = etat, v = e.v;
    if (v.masque) return true;
    statut(T('Détourage en cours… (plus long la première fois)'), '', true);
    try {
      if (!v.calcul) v.calcul = masquer(v);
      v.masque = await v.calcul;
      return true;
    } catch (err) {
      console.error('Détourage :', err);
      v.calcul = null;
      if (etat === e) { e.fond = 'origine'; e.echec = true; }
      return false;
    }
  }
  function bilan() {
    const e = etat, v = e.v, m = [];
    if (e.echec) m.push(T('Détourage impossible sur cet appareil : fond d\'origine conservé.'));
    if (e.fond !== 'origine' && v.masque && personneAbsente(v.masque)) m.push(T('Aucune personne nettement reconnue : vérifiez le résultat ou gardez le fond d\'origine.'));
    if (e.complet && el('prCad').checked && e.auto === null) m.push(T('Visage non reconnu : cadrage manuel conservé.'));
    if (v.coupee) m.push(T('La tête est coupée sur la photo d\'origine : reprenez la photo si possible.'));
    e.echec = false;
    statut(m.join(' '), m.length ? 'text-danger' : '');
  }
  // Un seul calcul affiché : le dernier demandé (n° de tour).
  let tour = 0;
  async function actualiser() {
    const e = etat, t = ++tour, actuel = () => etat === e && t === tour;
    bloquer(true); marquerFond();
    await choisirVue(); if (!actuel()) return;
    rendre();
    if (e.fond !== 'origine') { await assurerMasque(); if (!actuel()) return; }
    marquerFond(); rendre(); bilan(); bloquer(false);
  }
  function marquerFond() {
    el('prOverlay').querySelectorAll('[data-fond]').forEach(b => {
      const actif = b.dataset.fond === etat.fond;
      b.classList.toggle('active', actif); b.setAttribute('aria-pressed', actif);
    });
  }
  // Pixels corrigés (sans le fond).
  function corriger() {
    const v = etat.v;
    if (el('prNet').checked && !v.net) v.net = nettoyer(v.brut, v.visage);
    const src = el('prNet').checked ? v.net : v.brut, out = new ImageData(L, H), t = new Uint8ClampedArray(256);
    const gamma = Math.pow(2, -el('prLum').value / 100);
    for (let i = 0; i < 256; i++) t[i] = 255 * Math.pow(i / 255, gamma);
    for (let i = 0; i < src.length; i += 4) {
      out.data[i] = t[src[i]]; out.data[i + 1] = t[src[i + 1]]; out.data[i + 2] = t[src[i + 2]]; out.data[i + 3] = 255;
    }
    return out;
  }
  function poserFond(d, m, f) {
    for (let i = 0; i < N; i++) for (let q = 0; q < 3; q++) d[i * 4 + q] = d[i * 4 + q] * m[i] + f[q] * (1 - m[i]);
  }
  function rendre() {
    if (!etat) return;
    const im = corriger(), f = FONDS[etat.fond], m = etat.v.masque;
    if (f && m) poserFond(im.data, m, f);
    el('prApres').getContext('2d').putImageData(im, 0, 0);
  }
  async function telechargerPng() {
    const e = etat;
    bloquer(true);
    const ok = await assurerMasque();
    if (etat !== e) return;
    if (!ok) { actualiser(); return; }
    bilan(); bloquer(false);
    const im = corriger(), c = toile();
    for (let i = 0; i < N; i++) im.data[i * 4 + 3] = 255 * etat.v.masque[i];
    c.getContext('2d').putImageData(im, 0, 0);
    const a = document.createElement('a');
    a.href = c.toDataURL('image/png');
    a.download = (etat.titre || 'photo').replace(/[\\/:*?"<>|\s]+/g, '_') + '.png';
    a.click();
  }

  // source : canvas 3:4 (idéalement 600×800) ; cb(dataURL JPEG 300×400, true) ;
  // complet : { image (canvas, photo entière), zone } — permet le cadrage automatique.
  function ouvrir(source, cb, titre, complet) {
    overlay();
    let pref = {};
    try { pref = JSON.parse(localStorage.getItem(CLE)) || {}; } catch (e) { /* stockage refusé */ }
    const manuel = creerVue(source), c = toile();
    c.getContext('2d').putImageData(new ImageData(new Uint8ClampedArray(manuel.brut), L, H), 0, 0);
    etat = { cb, titre, manuel, v: manuel, auto: undefined, calcul: null, complet: complet ? complet.image : null, zone: complet ? complet.zone : null,
             fond: pref.fond in FONDS ? pref.fond : 'blanc', echec: false };
    el('prTitre').textContent = titre || T('Retoucher la photo');
    el('prAvant').src = c.toDataURL('image/jpeg', QUALITE);
    el('prLum').value = 0;
    el('prNet').checked = pref.net !== false;
    el('prCad').checked = pref.cad !== false;
    el('prCadBloc').classList.toggle('d-none', !complet);
    el('prOverlay').classList.add('show');
    return actualiser();
  }
  // Depuis Cropper.js : cadre choisi à la main + photo entière (rotation comprise).
  function ouvrirDepuis(cropper, cb, titre) {
    const im = cropper.image, d = cropper.getImageData(), z = cropper.getData();
    const a = (d.rotate || 0) * Math.PI / 180, co = Math.abs(Math.cos(a)), si = Math.abs(Math.sin(a));
    const W = d.naturalWidth * co + d.naturalHeight * si, HT = d.naturalWidth * si + d.naturalHeight * co, k = Math.min(1, 1600 / Math.max(W, HT));
    const c = document.createElement('canvas'); c.width = Math.round(W * k); c.height = Math.round(HT * k);
    const g = c.getContext('2d');
    g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height); g.imageSmoothingQuality = 'high';
    g.translate(c.width / 2, c.height / 2); g.rotate(a); g.scale(k * (d.scaleX || 1), k * (d.scaleY || 1));
    g.drawImage(im, -d.naturalWidth / 2, -d.naturalHeight / 2, d.naturalWidth, d.naturalHeight);
    return ouvrir(cropper.getCroppedCanvas({ width: 2 * L, height: 2 * H, fillColor: '#fff' }), cb, titre,
                  { image: c, zone: { x: z.x * k, y: z.y * k, w: z.width * k, h: z.height * k } });
  }

  async function versCanvas(s) {
    if (s instanceof HTMLCanvasElement) return s;
    const i = new Image(); i.src = s; await i.decode();
    const c = document.createElement('canvas'); c.width = i.naturalWidth; c.height = i.naturalHeight;
    c.getContext('2d').drawImage(i, 0, 0);
    return c;
  }
  // Sans fenêtre (imports en lot) : réglage automatique + fond ('origine', 'blanc',
  // 'gris', 'bleu') + cadrage automatique si la photo entière est donnée.
  // source, entiere : canvas ou dataURL. Résout { url, notes } — notes : points à
  // vérifier. Rejette si le détourage est impossible sur cet appareil.
  async function auto(source, fond, entiere) {
    const notes = [], f = FONDS[fond];
    let v = null;
    if (entiere) {
      const c = await cadrer(await versCanvas(entiere), null).catch(err => { console.error('Cadrage :', err); return null; });
      if (c) { v = creerVue(c.source, c); if (c.coupee) notes.push(T('tête coupée sur la photo d\'origine')); }
      else notes.push(T('visage non reconnu, cadrage à vérifier'));
    }
    if (!v) v = creerVue(await versCanvas(source));
    const m = f ? await masquer(v) : null, d = nettoyer(v.brut, v.visage);
    if (m && !personneAbsente(m)) poserFond(d, m, f);
    else if (m) notes.push(T('fond non remplacé'));
    const c = toile();
    c.getContext('2d').putImageData(new ImageData(d, L, H), 0, 0);
    return { url: c.toDataURL('image/jpeg', QUALITE), notes };
  }

  return { ouvrir, ouvrirDepuis, auto };
})();
