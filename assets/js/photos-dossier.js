// assets/js/photos-dossier.js — « Choisir un dossier de photos » (17/12/2026) :
// l'utilisateur ouvre N'IMPORTE QUEL dossier de son ordinateur ou d'une clé USB
// (sous-dossiers compris) ; les élèves de LA CLASSE AFFICHÉE (jamais une autre) sont
// reconnus d'après le nom des fichiers, puis chaque photo est recadrée dans le navigateur et envoyée
// (PhotosEleves.envoyer). Rien n'est à copier dans les dossiers du site.
window.PhotosDossier = (function () {
  const N = s => PhotosEleves.normaliser(s);
  // Nom complet quel que soit l'ordre (NOM Prénom / Prénom NOM), séparateurs et accents ignorés.
  const cleNom = s => String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toUpperCase()
    .split(/[^A-Z0-9]+/).filter(Boolean).sort().join(' ');
  const ajouter = (m, k, e) => { if (k) (m.get(k) || m.set(k, []).get(k)).push(e); };

  function indexer(eleves) {
    const ix = { niu: new Map(), mat: new Map(), nom: new Map() };
    eleves.forEach(e => { ajouter(ix.niu, N(e.niu), e); ajouter(ix.mat, N(e.mat), e); ajouter(ix.nom, cleNom(e.nom), e); });
    return ix;
  }
  // Un seul candidat, sinon 'ambigu' (homonymes dans la classe).
  const choisir = cands => !cands || !cands.length ? null : cands.length === 1 ? cands[0] : 'ambigu';
  // chemin « dossier/1ère A/LTM260012.jpg » → { eleve, par } ; eleve null (inconnu) ou 'ambigu'.
  function reconnaitre(chemin, ix) {
    const base = chemin.split('/').pop().replace(/\.[^.]+$/, '').trim();
    // « NIU_12 », « NIU (1) », « NIU - Copie » : suffixes ajoutés par l'export ou par Windows.
    const net = base.replace(/(\s*[-_]\s*copie.*|\s*\(\d+\)|_\d{1,6})$/i, '').trim();
    for (const b of new Set([base, net])) {
      for (const [k, par] of [['niu', 'NIU'], ['mat', 'matricule']]) {
        const e = choisir(ix[k].get(N(b)));
        if (e) return { eleve: e, par };
      }
      const e = choisir(ix.nom.get(cleNom(b)));
      if (e) return { eleve: e, par: 'nom' };
    }
    // Identifiant entouré d'autre chose : « DODO MOHAMED LTM261294 » — un mot entier du nom.
    for (const mot of base.split(/[\s_,;()]+/)) {
      const k = N(mot);
      if (k.length < 5 || !/\d/.test(k)) continue;
      for (const [m, par] of [['niu', 'NIU'], ['mat', 'matricule']]) {
        const e = choisir(ix[m].get(k));
        if (e) return { eleve: e, par };
      }
    }
    return { eleve: null, par: '' };
  }
  return { indexer, reconnaitre };
})();
