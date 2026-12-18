<?php
// secondaire/commun/pages/apparence/_concepteur_cartes.php — Concepteur :
// personnalisation des modèles de cartes 1 à 5 et 7 (18/12/2026).
// La carte affichée est le VRAI rendu PDF (pdf.js), recalculé après chaque
// modification ; par-dessus, un cadre par bloc (en-tête, logo, nom de
// l'école, photo, champs, drapeau, QR, signature…) qu'on sélectionne, glisse,
// agrandit, masque ou renomme. Textes libres en plus. Enregistrement :
// réglages « cartes_dispositions » (cartes_dispositions.php), appliqués à
// l'aperçu et à l'impression.
// Variables attendues (concepteur.php) : $choix, $modeles_carte, $dispo_tout,
// $premier, $an, $T, $polices_css, $polices_lib.
$M = (int) $choix;
$pdf_base = $premier ? APP_URL . '/secondaire/commun/pdf/cartes.php?annee=' . (int) $an['id'] . '&eleve=' . (int) $premier['id'] . '&modele=' . $M : '';
?>
<style>
.cc-zone{background:#e9edf3;border-radius:12px;padding:22px;overflow:auto;display:flex;justify-content:center;align-items:flex-start;min-height:380px;position:relative}
.cc-carte{position:relative;flex-shrink:0;box-shadow:0 6px 24px rgba(26,39,68,.18);border-radius:10px;background:#fff;user-select:none;touch-action:none}
.cc-carte canvas{display:block;border-radius:10px}
.cc-calque{position:absolute;inset:0}
.cc-bloc{position:absolute;box-sizing:border-box;cursor:move;border:1px dashed transparent;border-radius:2px}
.cc-cadres .cc-bloc{border-color:rgba(30,79,216,.35)}
.cc-bloc:hover{border:1px dashed #c8960a;background:rgba(200,150,10,.06)}
.cc-bloc.sel{border:2px solid #c8960a;background:rgba(200,150,10,.08);z-index:5}
.cc-bloc.masque{border:1px dashed #9ca3af;background:repeating-linear-gradient(45deg,rgba(156,163,175,.18) 0 4px,transparent 4px 8px)}
.cc-bloc.libre{border-color:rgba(30,124,80,.55)}
.cc-bloc .cc-nom{position:absolute;left:-1px;top:-17px;font-size:10px;line-height:15px;padding:0 5px;border-radius:4px 4px 0 0;background:#c8960a;color:#fff;white-space:nowrap;display:none;pointer-events:none}
.cc-bloc:hover .cc-nom,.cc-bloc.sel .cc-nom{display:block}
.cc-bloc canvas.cc-fantome{position:absolute;inset:0;width:100%;height:100%;opacity:.85;pointer-events:none}
.cc-poignee{position:absolute;right:-6px;bottom:-6px;width:12px;height:12px;background:#fff;border:2px solid #c8960a;border-radius:3px;cursor:nwse-resize;z-index:6}
.cc-attente{position:absolute;right:10px;top:10px;font-size:.75rem;background:rgba(26,39,68,.85);color:#fff;border-radius:12px;padding:2px 10px;display:none;z-index:9}
.cc-panneau{font-size:.82rem}
.cc-panneau label{font-size:.74rem;color:#6b7280;margin-bottom:1px}
.cc-panneau .form-control,.cc-panneau .form-select{font-size:.8rem;padding:.2rem .45rem}
.cc-liste{max-height:300px;overflow:auto}
.cc-liste .item{display:flex;align-items:center;gap:6px;padding:4px 6px;border-radius:6px;cursor:pointer;font-size:.78rem}
.cc-liste .item:hover{background:#f3f6fb}.cc-liste .item.sel{background:#fbf1d6}
.cc-liste .item.masque span{color:#9ca3af;text-decoration:line-through}
.cc-liste .item .bi-pencil-fill{font-size:.6rem;color:#c8960a}
.cc-var{font-size:.7rem;padding:1px 6px;border-radius:10px;background:#e8edf7;color:#1a2744;border:0;margin:2px}
.cc-var:hover{background:#1a2744;color:#fff}
</style>

<?php if (!$premier): ?>
<div class="alert alert-warning">Inscrivez au moins un élève : l'aperçu de la carte se fait avec ses données.</div>
<?php return; endif; ?>

<div class="row g-3">
  <div class="col-xl-8">
    <div class="card"><div class="card-body">
      <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
        <div class="btn-group btn-group-sm" role="group">
          <button class="btn btn-primary" data-face="recto"><i class="bi bi-person-vcard me-1"></i>Recto</button>
          <button class="btn btn-outline-primary" data-face="verso"><i class="bi bi-arrow-repeat me-1"></i>Verso</button>
        </div>
        <button class="btn btn-outline-success btn-sm" id="cc-ajout-texte"><i class="bi bi-fonts me-1"></i>Ajouter un texte</button>
        <span class="ms-auto"></span>
        <button class="btn btn-light btn-sm" id="cc-annuler" title="Annuler (Ctrl+Z)"><i class="bi bi-arrow-counterclockwise"></i></button>
        <button class="btn btn-light btn-sm" id="cc-retablir" title="Rétablir (Ctrl+Y)"><i class="bi bi-arrow-clockwise"></i></button>
        <button class="btn btn-light btn-sm" id="cc-zoom-moins" title="Zoom arrière"><i class="bi bi-zoom-out"></i></button>
        <button class="btn btn-light btn-sm" id="cc-zoom-plus" title="Zoom avant"><i class="bi bi-zoom-in"></i></button>
        <div class="form-check form-switch mb-0 ms-1"><input class="form-check-input" type="checkbox" id="cc-cadres"><label class="form-check-label" for="cc-cadres" style="font-size:.76rem">Montrer les blocs</label></div>
      </div>

      <div class="cc-zone" id="cc-zone">
        <div class="cc-carte" id="cc-carte"><canvas id="cc-canvas"></canvas><div class="cc-calque" id="cc-calque"></div><div class="cc-attente" id="cc-attente"><span class="spinner-border spinner-border-sm me-1" style="width:.7rem;height:.7rem"></span>Mise à jour…</div></div>
      </div>

      <div class="d-flex flex-wrap gap-2 mt-3">
        <button class="btn btn-primary btn-sm" id="cc-enregistrer"><i class="bi bi-check2 me-1"></i>Enregistrer</button>
        <button class="btn btn-primary btn-sm" id="cc-enregistrer-defaut"><i class="bi bi-check2-all me-1"></i>Enregistrer et utiliser ce modèle</button>
        <button class="btn btn-outline-primary btn-sm" id="cc-planche"><i class="bi bi-file-earmark-pdf me-1"></i>Aperçu de la planche</button>
        <div class="dropdown ms-auto">
          <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-arrow-repeat me-1"></i>Réinitialiser</button>
          <ul class="dropdown-menu dropdown-menu-end" style="font-size:.82rem">
            <li><a class="dropdown-item" href="#" id="cc-reinit-face">Cette face (disposition d'origine)</a></li>
            <li><a class="dropdown-item" href="#" id="cc-reinit-modele">Tout le modèle <?= $M ?> (recto et verso)</a></li>
          </ul>
        </div>
      </div>
      <div class="text-muted mt-2" style="font-size:.75rem">
        Cliquez un bloc pour le sélectionner (Maj+clic : plusieurs), glissez-le pour le déplacer, tirez le coin pour l'agrandir ou le réduire.
        Flèches : déplacer de 0,2 mm (Maj : 1 mm) · Suppr : masquer · Ctrl+A : tout sélectionner · Ctrl+Z : annuler.
        Couleurs, QR, signature et date : <a href="<?= APP_URL ?>/secondaire/commun/pages/apparence/index.php?onglet=cartes">Apparence des documents → Cartes</a>.
      </div>
    </div></div>
  </div>

  <div class="col-xl-4">
    <div class="card mb-3"><div class="card-body cc-panneau" id="cc-props"></div></div>
    <div class="card"><div class="card-body cc-panneau">
      <div class="section-titre"><i class="bi bi-layers me-1"></i>Blocs de la face</div>
      <div class="cc-liste" id="cc-liste"></div>
    </div></div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var M = <?= $M ?>, CLE = 'm' + M;
  var NOM_MODELE = <?= json_encode($M . ' — ' . $modeles_carte[$M], JSON_UNESCAPED_UNICODE) ?>;
  var DISPO = <?= json_encode((object) $dispo_tout, JSON_UNESCAPED_UNICODE) ?>;
  var PDF = <?= json_encode($pdf_base) ?>;
  var URL_ICI = <?= json_encode(APP_URL . '/secondaire/commun/pages/apparence/concepteur.php?type=carte') ?>;
  var CSRF = <?= json_encode(csrf_generer()) ?>;
  var VARLIB = <?= json_encode($T[3], JSON_UNESCAPED_UNICODE) ?>;
  var POLICES = <?= json_encode($polices_lib, JSON_UNESCAPED_UNICODE) ?>;
  var TXTLIB = {fr: 'Texte français', en: 'Texte anglais', texte: 'Texte'};
  var W = 85.6, H = 54;
  var FACE = 'recto', PLAN = {recto: [], verso: []}, sel = [], histo = [], futur = [];
  var Z = 8;
  var carte = document.getElementById('cc-carte'), canvas = document.getElementById('cc-canvas'), calque = document.getElementById('cc-calque');

  function h(s) { return String(s).replace(/[&<>"]/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]; }); }
  function arr(v, p) { p = p || 0.1; return Math.round(v / p) * p; }
  function r2(v) { return Math.round(v * 100) / 100; }
  function message(t, erreur) {
    var z = document.getElementById('cc-message');
    if (!z) { z = document.createElement('div'); z.id = 'cc-message'; z.style.cssText = 'position:fixed;right:20px;bottom:20px;z-index:3000;max-width:420px'; document.body.appendChild(z); }
    z.innerHTML = '<div class="alert ' + (erreur ? 'alert-danger' : 'alert-success') + ' shadow py-2 mb-0" style="font-size:.85rem">' + h(t) + '</div>';
    clearTimeout(z._t); z._t = setTimeout(function () { z.innerHTML = ''; }, 5000);
  }

  // ── Données de la face en cours ──
  function modele() { if (!DISPO[CLE] || Array.isArray(DISPO[CLE])) DISPO[CLE] = {}; return DISPO[CLE]; }
  function faceD(f) {
    var m = modele(), k = f || FACE;
    if (!m[k] || Array.isArray(m[k])) m[k] = {blocs: {}, textes: []};
    if (!m[k].blocs || Array.isArray(m[k].blocs)) m[k].blocs = {};
    if (!Array.isArray(m[k].textes)) m[k].textes = [];
    return m[k];
  }
  function reg(id) { var b = faceD().blocs; if (!b[id]) b[id] = {dx: 0, dy: 0, k: 1}; return b[id]; }
  function regLu(id) { return faceD().blocs[id] || {}; }
  function planBloc(id) { return PLAN[FACE].find(function (b) { return b.id === id; }); }
  function texteLibre(id) { return faceD().textes.find(function (t) { return t.id === id; }); }
  /** Cadre affiché (mm) d'une sélection 'b:id' ou 't:id'. */
  function cadre(cle) {
    var id = cle.slice(2);
    if (cle[0] === 't') { var t = texteLibre(id); return t ? {x: t.x, y: t.y, w: t.w, h: t.h} : null; }
    var b = planBloc(id); if (!b) return null;
    var r = regLu(id), k = r.k || 1;
    return {x: b.x + (r.dx || 0), y: b.y + (r.dy || 0), w: b.w * k, h: b.h * k};
  }
  function modifie(id) { var r = regLu(id); return !!(r.masque || r.c || (r.dx || 0) !== 0 || (r.dy || 0) !== 0 || (r.k || 1) !== 1 || (r.t && Object.keys(r.t).length)); }
  function memo() { histo.push(JSON.stringify(modele())); if (histo.length > 80) histo.shift(); futur = []; }

  // ── Rendu réel (PDF → canvas) ──
  var enCours = false, aRefaire = false, minuterie = null;
  function poster(action, extra) {
    var fd = new FormData(); fd.append('action', action); fd.append('csrf', CSRF); fd.append('dispo', JSON.stringify(DISPO));
    Object.keys(extra || {}).forEach(function (k) { fd.append(k, extra[k]); });
    return fetch(URL_ICI, {method: 'POST', body: fd, credentials: 'same-origin'}).then(function (r) { return r.json(); });
  }
  function bientot() { clearTimeout(minuterie); minuterie = setTimeout(rendre, 180); }
  async function rendre() {
    if (enCours) { aRefaire = true; return; }
    enCours = true; document.getElementById('cc-attente').style.display = 'block';
    try {
      var j = await poster('dispo_brouillon');
      if (j.erreur) throw new Error(j.erreur);
      var rep = await fetch(PDF + '&carte_seule=1&dispo_brouillon=1&face=' + FACE + '&_=' + Date.now(), {credentials: 'same-origin'});
      var octets = await rep.arrayBuffer();
      var doc = await pdfjsLib.getDocument({data: octets}).promise;
      var page = await doc.getPage(1);
      var dpr = window.devicePixelRatio || 1;
      var vue = page.getViewport({scale: Z / (72 / 25.4) * dpr});
      var tmp = document.createElement('canvas'); tmp.width = Math.round(vue.width); tmp.height = Math.round(vue.height);
      await page.render({canvasContext: tmp.getContext('2d'), viewport: vue}).promise;
      canvas.width = tmp.width; canvas.height = tmp.height;
      canvas.style.width = (W * Z) + 'px'; canvas.style.height = (H * Z) + 'px';
      canvas.getContext('2d').drawImage(tmp, 0, 0);
      doc.destroy();
    } catch (e) { message('Aperçu impossible : ' + e.message, true); }
    enCours = false; document.getElementById('cc-attente').style.display = 'none';
    dessinerCadres();
    if (aRefaire) { aRefaire = false; rendre(); }
  }
  function chargerPlan() {
    return poster('dispo_brouillon').then(function () {
      return fetch(PDF + '&carte_seule=1&plan=1&dispo_brouillon=1&_=' + Date.now(), {credentials: 'same-origin'}).then(function (r) { return r.json(); });
    }).then(function (p) { PLAN = p; });
  }

  // ── Cadres des blocs par-dessus la carte ──
  function dessinerCadres() {
    carte.style.width = (W * Z) + 'px'; carte.style.height = (H * Z) + 'px';
    calque.innerHTML = '';
    var cles = PLAN[FACE].map(function (b) { return 'b:' + b.id; }).concat(faceD().textes.map(function (t) { return 't:' + t.id; }));
    cles.forEach(function (cle) {
      var c = cadre(cle); if (!c) return;
      var d = document.createElement('div'), id = cle.slice(2), b = cle[0] === 'b' ? planBloc(id) : null;
      d.className = 'cc-bloc' + (sel.indexOf(cle) >= 0 ? ' sel' : '') + (b && regLu(id).masque ? ' masque' : '') + (b ? '' : ' libre');
      d.dataset.cle = cle;
      d.style.left = (c.x * Z) + 'px'; d.style.top = (c.y * Z) + 'px'; d.style.width = Math.max(4, c.w * Z) + 'px'; d.style.height = Math.max(4, c.h * Z) + 'px';
      d.innerHTML = '<span class="cc-nom">' + h(b ? b.lib + (regLu(id).masque ? ' (masqué)' : '') : 'Texte libre') + '</span>';
      calque.appendChild(d);
    });
    if (sel.length === 1) {
      var d1 = calque.querySelector('.cc-bloc[data-cle="' + sel[0] + '"]');
      if (d1) { var q = document.createElement('div'); q.className = 'cc-poignee'; d1.appendChild(q); }
    }
    liste(); panneau();
  }
  function placer(cle) {
    var d = calque.querySelector('.cc-bloc[data-cle="' + cle + '"]'), c = cadre(cle); if (!d || !c) return;
    d.style.left = (c.x * Z) + 'px'; d.style.top = (c.y * Z) + 'px'; d.style.width = Math.max(4, c.w * Z) + 'px'; d.style.height = Math.max(4, c.h * Z) + 'px';
  }

  // ── Liste des blocs ──
  function liste() {
    var z = document.getElementById('cc-liste');
    var html = PLAN[FACE].map(function (b) {
      var cle = 'b:' + b.id, m = !!regLu(b.id).masque;
      return '<div class="item' + (sel.indexOf(cle) >= 0 ? ' sel' : '') + (m ? ' masque' : '') + '" data-cle="' + cle + '">'
        + '<button class="btn btn-sm btn-link p-0" data-oeil="' + b.id + '" title="' + (m ? 'Afficher' : 'Masquer') + '"><i class="bi ' + (m ? 'bi-eye-slash text-muted' : 'bi-eye') + '"></i></button>'
        + '<span>' + h(b.lib) + '</span>' + (modifie(b.id) ? ' <i class="bi bi-pencil-fill" title="Modifié"></i>' : '') + '</div>';
    }).join('') + faceD().textes.map(function (t) {
      var txt = t.runs.map(function (r) { return r.t; }).join('').replace(/\n/g, ' ');
      return '<div class="item' + (sel.indexOf('t:' + t.id) >= 0 ? ' sel' : '') + '" data-cle="t:' + t.id + '"><i class="bi bi-fonts text-success"></i><span>' + h(txt.slice(0, 34) || '(texte vide)') + '</span></div>';
    }).join('');
    z.innerHTML = html;
    z.querySelectorAll('.item').forEach(function (it) { it.onclick = function (ev) { if (ev.target.closest('[data-oeil]')) return; choisir(it.dataset.cle, ev.shiftKey); }; });
    z.querySelectorAll('[data-oeil]').forEach(function (b) { b.onclick = function () { memo(); var r = reg(b.dataset.oeil); if (r.masque) delete r.masque; else r.masque = 1; dessinerCadres(); bientot(); }; });
  }
  function choisir(cle, ajouter) {
    if (ajouter) { var i = sel.indexOf(cle); if (i >= 0) sel.splice(i, 1); else sel.push(cle); }
    else sel = [cle];
    dessinerCadres();
  }

  // ── Panneau des réglages ──
  function champ(lib, html, col) { return '<div class="' + (col || 'col-6') + '"><label class="form-label d-block">' + lib + '</label>' + html + '</div>'; }
  function nombre(k, v, pas, min, max) { return '<input type="number" class="form-control" data-n="' + k + '" step="' + pas + '"' + (min !== undefined ? ' min="' + min + '" max="' + max + '"' : '') + ' value="' + r2(v) + '">'; }
  function panneau() {
    var p = document.getElementById('cc-props');
    if (!sel.length) {
      p.innerHTML = '<div class="section-titre"><i class="bi bi-person-vcard me-1"></i>Modèle ' + h(NOM_MODELE) + ' — ' + FACE + '</div>'
        + '<div class="text-muted" style="font-size:.78rem"><i class="bi bi-hand-index me-1"></i>Cliquez un élément de la carte (nom de l\'école, photo, champ, drapeau, QR…) pour le déplacer, changer sa taille, son texte ou sa couleur, ou le masquer.'
        + '<br><br>Pour réduire les espaces : sélectionnez plusieurs champs (Maj+clic) puis « Resserrer ».</div>';
      return;
    }
    if (sel.length > 1) {
      p.innerHTML = '<div class="section-titre"><i class="bi bi-ui-checks-grid me-1"></i>' + sel.length + ' éléments sélectionnés</div>'
        + '<div class="d-flex flex-wrap gap-1 mb-2">'
        + '<button class="btn btn-light btn-sm" data-g="haut" title="Monter de 0,5 mm"><i class="bi bi-arrow-up"></i></button>'
        + '<button class="btn btn-light btn-sm" data-g="bas" title="Descendre de 0,5 mm"><i class="bi bi-arrow-down"></i></button>'
        + '<button class="btn btn-light btn-sm" data-g="gauche" title="Gauche 0,5 mm"><i class="bi bi-arrow-left"></i></button>'
        + '<button class="btn btn-light btn-sm" data-g="droite" title="Droite 0,5 mm"><i class="bi bi-arrow-right"></i></button></div>'
        + '<div class="d-flex flex-wrap gap-1 mb-2">'
        + '<button class="btn btn-outline-primary btn-sm" data-g="serrer"><i class="bi bi-arrows-collapse me-1"></i>Resserrer</button>'
        + '<button class="btn btn-outline-primary btn-sm" data-g="ecarter"><i class="bi bi-arrows-expand me-1"></i>Écarter</button>'
        + '<button class="btn btn-outline-primary btn-sm" data-g="aligner"><i class="bi bi-align-start me-1"></i>Aligner à gauche</button></div>'
        + '<div class="d-flex flex-wrap gap-1"><button class="btn btn-outline-secondary btn-sm" data-g="taille-">−5 % de taille</button><button class="btn btn-outline-secondary btn-sm" data-g="taille+">+5 % de taille</button>'
        + '<button class="btn btn-outline-danger btn-sm ms-auto" data-g="masquer"><i class="bi bi-eye-slash me-1"></i>Masquer</button></div>'
        + '<div class="text-muted mt-2" style="font-size:.74rem">« Resserrer » rapproche les éléments du haut vers le bas de 0,5 mm chacun (le premier ne bouge pas).</div>';
      p.querySelectorAll('[data-g]').forEach(function (b) { b.onclick = function () { groupe(b.dataset.g); }; });
      return;
    }
    var cle = sel[0], id = cle.slice(2), html;
    if (cle[0] === 't') {
      var t = texteLibre(id); if (!t) return;
      var r0 = t.runs[0] || {c: '#1a2744', b: 0, i: 0};
      html = '<div class="d-flex align-items-center mb-2"><div class="section-titre mb-0"><i class="bi bi-fonts me-1"></i>Texte libre</div>'
        + '<button class="btn btn-outline-danger btn-sm ms-auto" data-act="suppr-texte" title="Supprimer"><i class="bi bi-trash"></i></button></div>'
        + '<label class="form-label d-block">Texte (les données entre accolades sont remplacées pour chaque élève)</label>'
        + '<textarea class="form-control mb-1" rows="2" data-t="texte">' + h(t.runs.map(function (r) { return r.t; }).join('')) + '</textarea>'
        + '<div class="mb-2">' + Object.keys(VARLIB).map(function (k) { return '<button class="cc-var" data-var="' + k + '" title="' + h(VARLIB[k]) + '">{' + k + '}</button>'; }).join('') + '</div>'
        + '<div class="row g-2">'
        + champ('Police', '<select class="form-select" data-t="police">' + Object.keys(POLICES).map(function (k) { return '<option value="' + k + '"' + (t.police === k ? ' selected' : '') + '>' + POLICES[k] + '</option>'; }).join('') + '</select>', 'col-8')
        + champ('Taille (pt)', nombre('t.taille', t.taille, 0.5, 3, 72), 'col-4')
        + champ('Couleur', '<input type="color" class="form-control form-control-color form-control-sm" data-t="couleur" value="' + (r0.c || '#000000') + '">', 'col-4')
        + champ('Style', '<div class="btn-group"><button class="btn btn-sm ' + (r0.b ? 'btn-primary' : 'btn-light') + ' fw-bold" data-t="b">G</button><button class="btn btn-sm ' + (r0.i ? 'btn-primary' : 'btn-light') + ' fst-italic" data-t="i">I</button></div>', 'col-4')
        + champ('Alignement', '<div class="btn-group">' + [['L', 'left'], ['C', 'center'], ['R', 'right']].map(function (a) { return '<button class="btn btn-sm ' + (t.align === a[0] ? 'btn-primary' : 'btn-light') + '" data-t="align" data-v="' + a[0] + '"><i class="bi bi-text-' + a[1] + '"></i></button>'; }).join('') + '</div>', 'col-4')
        + champ('X (mm)', nombre('t.x', t.x, 0.1), 'col-3') + champ('Y (mm)', nombre('t.y', t.y, 0.1), 'col-3') + champ('Largeur', nombre('t.w', t.w, 0.5), 'col-3') + champ('Hauteur', nombre('t.h', t.h, 0.5), 'col-3')
        + '</div>';
      p.innerHTML = html; lierTexte(p, t); return;
    }
    var b = planBloc(id); if (!b) return;
    var r = regLu(id);
    html = '<div class="d-flex align-items-center mb-2"><div class="section-titre mb-0">' + h(b.lib) + '</div>'
      + '<button class="btn btn-sm ms-auto ' + (r.masque ? 'btn-success' : 'btn-outline-danger') + '" data-act="masquer">' + (r.masque ? '<i class="bi bi-eye me-1"></i>Afficher' : '<i class="bi bi-eye-slash me-1"></i>Masquer') + '</button></div>'
      + '<div class="row g-2">'
      + champ('Décalage horizontal (mm)', nombre('dx', r.dx || 0, 0.1), 'col-6') + champ('Décalage vertical (mm)', nombre('dy', r.dy || 0, 0.1), 'col-6')
      + champ('Taille (%)', '<div class="d-flex gap-2 align-items-center"><input type="range" class="form-range" min="30" max="250" step="1" data-n="kp" value="' + Math.round((r.k || 1) * 100) + '"><input type="number" class="form-control" style="max-width:80px" min="30" max="300" step="1" data-n="kn" value="' + Math.round((r.k || 1) * 100) + '"></div>', 'col-12')
      + champ('Couleur du texte', '<div class="d-flex align-items-center gap-2"><input type="color" class="form-control form-control-color form-control-sm" data-c="1" value="' + (r.c || '#1a2744') + '"' + (r.c ? '' : ' style="opacity:.35"') + '><div class="form-check mb-0"><input class="form-check-input" type="checkbox" id="cc-c0" data-c0="1"' + (r.c ? '' : ' checked') + '><label class="form-check-label" for="cc-c0" style="font-size:.74rem">celle du modèle</label></div></div>', 'col-12');
    Object.keys(b.textes || {}).forEach(function (k) {
      html += champ(TXTLIB[k] || k, '<input type="text" class="form-control" data-tx="' + k + '" maxlength="200" placeholder="' + h(b.textes[k]) + '" value="' + h((r.t || {})[k] || '') + '">', 'col-12');
    });
    html += '</div>' + (Object.keys(b.textes || {}).length ? '<div class="text-muted mt-1" style="font-size:.72rem">Laissez vide pour garder le texte d\'origine (affiché en gris).</div>' : '')
      + '<div class="d-flex gap-1 mt-3"><button class="btn btn-outline-secondary btn-sm" data-act="reinit"><i class="bi bi-arrow-counterclockwise me-1"></i>Remettre ce bloc d\'origine</button></div>';
    p.innerHTML = html; lierBloc(p, id);
  }
  function lierBloc(p, id) {
    p.querySelectorAll('[data-n]').forEach(function (i) {
      var evt = i.type === 'range' ? 'input' : 'change';
      i.addEventListener(evt, function () {
        if (!i._memo) { memo(); i._memo = 1; setTimeout(function () { i._memo = 0; }, 800); }
        var r = reg(id), n = i.dataset.n, v = parseFloat(String(i.value).replace(',', '.')) || 0;
        if (n === 'dx' || n === 'dy') r[n] = r2(v);
        else { r.k = Math.max(0.3, Math.min(3, v / 100)); p.querySelectorAll('[data-n="kp"],[data-n="kn"]').forEach(function (x) { if (x !== i) x.value = Math.round(r.k * 100); }); }
        placer('b:' + id); liste(); bientot();
      });
    });
    var cc = p.querySelector('[data-c]'), c0 = p.querySelector('[data-c0]');
    cc.addEventListener('input', function () { memo(); reg(id).c = cc.value; cc.style.opacity = 1; c0.checked = false; bientot(); });
    c0.addEventListener('change', function () { memo(); var r = reg(id); if (c0.checked) { delete r.c; cc.style.opacity = .35; } else r.c = cc.value; bientot(); });
    p.querySelectorAll('[data-tx]').forEach(function (i) {
      i.addEventListener('change', function () { memo(); var r = reg(id); r.t = r.t || {}; if (i.value.trim()) r.t[i.dataset.tx] = i.value.trim(); else delete r.t[i.dataset.tx]; liste(); bientot(); });
    });
    p.querySelectorAll('[data-act]').forEach(function (b) {
      b.onclick = function () {
        memo();
        if (b.dataset.act === 'masquer') { var r = reg(id); if (r.masque) delete r.masque; else r.masque = 1; }
        if (b.dataset.act === 'reinit') delete faceD().blocs[id];
        dessinerCadres(); bientot();
      };
    });
  }
  function lierTexte(p, t) {
    var maj = function () { liste(); placer('t:' + t.id); bientot(); };
    var run = function () { if (!t.runs.length) t.runs.push({t: '', c: '#1a2744', b: 0, i: 0, u: 0}); return t.runs[0]; };
    p.querySelector('[data-t="texte"]').addEventListener('change', function () { memo(); var r = run(); t.runs = [{t: this.value, c: r.c, b: r.b, i: r.i, u: 0}]; maj(); });
    p.querySelector('[data-t="police"]').addEventListener('change', function () { memo(); t.police = this.value; maj(); });
    p.querySelector('[data-t="couleur"]').addEventListener('input', function () { memo(); t.runs.forEach(function (r) { r.c = this.value; }, this); maj(); });
    p.querySelectorAll('[data-t="b"],[data-t="i"]').forEach(function (b) { b.onclick = function () { memo(); var k = b.dataset.t, v = run()[k] ? 0 : 1; t.runs.forEach(function (r) { r[k] = v; }); maj(); panneau(); }; });
    p.querySelectorAll('[data-t="align"]').forEach(function (b) { b.onclick = function () { memo(); t.align = b.dataset.v; maj(); panneau(); }; });
    p.querySelectorAll('[data-n]').forEach(function (i) { i.addEventListener('change', function () { memo(); t[i.dataset.n.slice(2)] = r2(parseFloat(String(i.value).replace(',', '.')) || 0); maj(); }); });
    p.querySelectorAll('[data-var]').forEach(function (b) { b.onclick = function () { memo(); var r = run(); r.t += (r.t ? ' ' : '') + '{' + b.dataset.var + '}'; t.runs = [r]; maj(); panneau(); }; });
    p.querySelector('[data-act="suppr-texte"]').onclick = function () { memo(); faceD().textes = faceD().textes.filter(function (x) { return x !== t; }); sel = []; dessinerCadres(); bientot(); };
  }

  // ── Actions de groupe ──
  function deplacer(cle, dx, dy) {
    var id = cle.slice(2);
    if (cle[0] === 't') { var t = texteLibre(id); if (t) { t.x = r2(t.x + dx); t.y = r2(t.y + dy); } return; }
    var r = reg(id); r.dx = r2((r.dx || 0) + dx); r.dy = r2((r.dy || 0) + dy);
  }
  function groupe(g) {
    memo();
    var pas = {haut: [0, -0.5], bas: [0, 0.5], gauche: [-0.5, 0], droite: [0.5, 0]}[g];
    if (pas) sel.forEach(function (c) { deplacer(c, pas[0], pas[1]); });
    if (g === 'serrer' || g === 'ecarter') {
      var tri = sel.map(function (c) { return [c, cadre(c)]; }).filter(function (x) { return x[1]; }).sort(function (a, b) { return a[1].y - b[1].y; });
      var rang = 0, yPrec = null;
      tri.forEach(function (x) { if (yPrec !== null && x[1].y - yPrec > 0.8) rang++; yPrec = x[1].y; deplacer(x[0], 0, (g === 'serrer' ? -0.5 : 0.5) * rang); });
    }
    if (g === 'aligner') { var xmin = Math.min.apply(null, sel.map(function (c) { return cadre(c).x; })); sel.forEach(function (c) { deplacer(c, xmin - cadre(c).x, 0); }); }
    if (g === 'taille-' || g === 'taille+') sel.forEach(function (c) { if (c[0] === 'b') { var r = reg(c.slice(2)); r.k = Math.max(0.3, Math.min(3, r2((r.k || 1) + (g === 'taille+' ? 0.05 : -0.05)))); } });
    if (g === 'masquer') sel.forEach(function (c) { if (c[0] === 'b') reg(c.slice(2)).masque = 1; });
    dessinerCadres(); bientot();
  }

  // ── Souris : sélection, glisser, redimensionner ──
  var glisse = null;
  calque.addEventListener('pointerdown', function (ev) {
    var q = ev.target.closest('.cc-poignee'), el = ev.target.closest('.cc-bloc');
    if (!el) { if (sel.length) { sel = []; dessinerCadres(); } return; }
    var cle = el.dataset.cle;
    if (ev.shiftKey) { choisir(cle, true); return; }
    if (sel.indexOf(cle) < 0) { sel = [cle]; dessinerCadres(); }
    var origine = {};
    sel.forEach(function (c) { origine[c] = JSON.parse(JSON.stringify(c[0] === 't' ? texteLibre(c.slice(2)) : regLu(c.slice(2)))); });
    glisse = {mode: q ? 'taille' : 'deplacer', x0: ev.clientX, y0: ev.clientY, origine: origine, cadre0: cadre(cle), cle: cle, avant: JSON.stringify(modele()), bouge: false};
    // « fantôme » : le contenu réel du bloc suit la souris
    sel.forEach(function (c) {
      var d = calque.querySelector('.cc-bloc[data-cle="' + c + '"]'), k = cadre(c); if (!d || !k || !canvas.width) return;
      var f = document.createElement('canvas'), ech = canvas.width / (W * Z);
      f.width = Math.max(1, Math.round(k.w * Z * ech)); f.height = Math.max(1, Math.round(k.h * Z * ech)); f.className = 'cc-fantome';
      try { f.getContext('2d').drawImage(canvas, Math.round(k.x * Z * ech), Math.round(k.y * Z * ech), f.width, f.height, 0, 0, f.width, f.height); } catch (e) {}
      d.appendChild(f);
    });
    calque.setPointerCapture(ev.pointerId); ev.preventDefault();
  });
  calque.addEventListener('pointermove', function (ev) {
    if (!glisse) return;
    var dx = (ev.clientX - glisse.x0) / Z, dy = (ev.clientY - glisse.y0) / Z;
    if (Math.abs(dx) + Math.abs(dy) > 0.15) glisse.bouge = true;
    if (!glisse.bouge) return;
    var p = ev.altKey ? 0.05 : 0.1;
    if (glisse.mode === 'deplacer') {
      sel.forEach(function (c) {
        var o = glisse.origine[c], id = c.slice(2);
        if (c[0] === 't') { var t = texteLibre(id); t.x = r2(arr(o.x + dx, p)); t.y = r2(arr(o.y + dy, p)); }
        else { var r = reg(id); r.dx = r2(arr((o.dx || 0) + dx, p)); r.dy = r2(arr((o.dy || 0) + dy, p)); }
        placer(c);
      });
    } else {
      var c = glisse.cle, id2 = c.slice(2), o2 = glisse.origine[c], k0 = glisse.cadre0;
      if (c[0] === 't') { var t2 = texteLibre(id2); t2.w = r2(Math.max(2, arr(o2.w + dx, p))); t2.h = r2(Math.max(1, arr(o2.h + dy, p))); }
      else { var r2b = reg(id2); r2b.k = Math.max(0.3, Math.min(3, Math.round((o2.k || 1) * (k0.w + dx) / k0.w * 100) / 100)); }
      placer(c);
      var d = calque.querySelector('.cc-bloc[data-cle="' + c + '"] .cc-fantome'); if (d) d.style.opacity = .5;
    }
  });
  calque.addEventListener('pointerup', function () {
    if (!glisse) return;
    if (glisse.bouge) { histo.push(glisse.avant); futur = []; liste(); panneau(); rendre(); }
    else calque.querySelectorAll('.cc-fantome').forEach(function (f) { f.remove(); });
    glisse = null;
  });

  // ── Clavier ──
  document.addEventListener('keydown', function (ev) {
    var dansChamp = /INPUT|SELECT|TEXTAREA/.test(document.activeElement.tagName) || document.activeElement.isContentEditable;
    if (dansChamp) return;
    if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'z') { ev.preventDefault(); annuler(); return; }
    if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'y') { ev.preventDefault(); retablir(); return; }
    if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'a') { ev.preventDefault(); sel = PLAN[FACE].filter(function (b) { return !regLu(b.id).masque; }).map(function (b) { return 'b:' + b.id; }).concat(faceD().textes.map(function (t) { return 't:' + t.id; })); dessinerCadres(); return; }
    if (ev.key === 'Escape') { sel = []; dessinerCadres(); return; }
    if (!sel.length) return;
    if (ev.key === 'Delete' || ev.key === 'Backspace') {
      ev.preventDefault(); memo();
      sel.forEach(function (c) { if (c[0] === 'b') reg(c.slice(2)).masque = 1; else faceD().textes = faceD().textes.filter(function (t) { return t.id !== c.slice(2); }); });
      sel = []; dessinerCadres(); bientot(); return;
    }
    var p = ev.shiftKey ? 1 : 0.2, d = {ArrowLeft: [-p, 0], ArrowRight: [p, 0], ArrowUp: [0, -p], ArrowDown: [0, p]}[ev.key];
    if (d) { ev.preventDefault(); memo(); sel.forEach(function (c) { deplacer(c, d[0], d[1]); placer(c); }); panneau(); liste(); bientot(); }
  });
  function annuler() { if (!histo.length) return; futur.push(JSON.stringify(modele())); DISPO[CLE] = JSON.parse(histo.pop()); sel = []; dessinerCadres(); rendre(); }
  function retablir() { if (!futur.length) return; histo.push(JSON.stringify(modele())); DISPO[CLE] = JSON.parse(futur.pop()); sel = []; dessinerCadres(); rendre(); }
  document.getElementById('cc-annuler').onclick = annuler;
  document.getElementById('cc-retablir').onclick = retablir;
  document.getElementById('cc-zoom-plus').onclick = function () { Z = Math.min(Z * 1.2, 18); rendre(); dessinerCadres(); };
  document.getElementById('cc-zoom-moins').onclick = function () { Z = Math.max(Z / 1.2, 3); rendre(); dessinerCadres(); };
  document.getElementById('cc-cadres').onchange = function () { carte.classList.toggle('cc-cadres', this.checked); };
  document.querySelectorAll('[data-face]').forEach(function (b) {
    b.onclick = function () {
      FACE = b.dataset.face; sel = [];
      document.querySelectorAll('[data-face]').forEach(function (x) { x.className = 'btn ' + (x.dataset.face === FACE ? 'btn-primary' : 'btn-outline-primary'); });
      dessinerCadres(); rendre();
    };
  });
  document.getElementById('cc-ajout-texte').onclick = function () {
    memo();
    var id = 't' + Date.now().toString(36);
    faceD().textes.push({id: id, type: 'texte', x: 26, y: 24, w: 36, h: 4, runs: [{t: 'Nouveau texte', c: '#1a2744', b: 1, i: 0, u: 0}],
      police: 'helvetica', taille: 6.5, align: 'L', valign: 'T', interligne: 1.2, ajuster: 1, maj: 0, fond: '', bord: ''});
    sel = ['t:' + id]; dessinerCadres(); rendre();
  };

  // ── Enregistrement ──
  function enregistrer(defaut) {
    poster('dispo_enregistrer', defaut ? {defaut: 1, modele: M} : {modele: M})
      .then(function (j) { message(j.erreur || j.message, !!j.erreur); })
      .catch(function () { message('Enregistrement impossible.', true); });
  }
  document.getElementById('cc-enregistrer').onclick = function () { enregistrer(false); };
  document.getElementById('cc-enregistrer-defaut').onclick = function () { enregistrer(true); };
  document.getElementById('cc-planche').onclick = function () {
    poster('dispo_brouillon').then(function () {
      afficherApercu(PDF + '&verso=1&dispo_brouillon=1&app_apercu=1&app_planche=1&_=' + Date.now(), 'Aperçu — modèle ' + NOM_MODELE, 'cartes', 'portrait');
    });
  };
  document.getElementById('cc-reinit-face').onclick = function (ev) { ev.preventDefault(); memo(); delete modele()[FACE]; sel = []; dessinerCadres(); rendre(); message('Disposition d\'origine rétablie pour le ' + FACE + ' (enregistrez pour la garder).'); };
  document.getElementById('cc-reinit-modele').onclick = function (ev) { ev.preventDefault(); memo(); DISPO[CLE] = {}; sel = []; dessinerCadres(); rendre(); message('Disposition d\'origine rétablie pour tout le modèle (enregistrez pour la garder).'); };

  // ── Démarrage : zoom adapté à la zone, plan des blocs puis rendu ──
  var zone = document.getElementById('cc-zone');
  Z = Math.max(4, Math.min(12, (zone.clientWidth - 50) / W));
  carte.style.width = (W * Z) + 'px'; carte.style.height = (H * Z) + 'px';
  chargerPlan().then(function () { dessinerCadres(); rendre(); }).catch(function () { message('Chargement du modèle impossible.', true); });
});
</script>
