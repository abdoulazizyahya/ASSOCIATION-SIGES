<?php
// secondaire/commun/notes_seq_saisie.php — saisie des notes PAR SÉQUENCE
// (secondaire TECHNIQUE et secondaire GÉNÉRAL en modèle « Matières »),
// partagée par secondaire/technique/pages/notes/index.php et
// secondaire/general/pages/notes_matieres/index.php (09/12/2026) :
//  - notes_seq_ajax_cellule() : enregistrement AUTOMATIQUE d'une note dès
//    que l'utilisateur quitte la cellule (POST AJAX action=save_cellule,
//    réponse JSON) — plus aucune note perdue si la page se recharge avant
//    le clic sur « Enregistrer » ;
//  - onglet « Saisie par trimestre » : toutes les évaluations (séquences)
//    d'un trimestre côte à côte, une colonne par évaluation, enregistrées
//    ensemble (bouton) ou cellule par cellule (automatique).
// $ctx (construit par la page) : is_admin, is_ens, mat_ens, val_annee,
// id_annee, ids_seqs_ens (séquences ouvertes à l'enseignant), url (chemin
// de la page, relatif à APP_URL).

/** Écrit (ou efface si $val vide) la note d'un élève pour une matière et une
 *  séquence. Renvoie la valeur enregistrée, null si effacée. Bornée 0–20. */
function notes_seq_ecrire(int $id_eleve, int $id_mat, int $id_seq, string $val): ?float {
    $val = trim($val);
    if ($val === '') {
        db_exec("DELETE FROM note WHERE id_eleve=? AND id_matiere=? AND id_seq=?", [$id_eleve, $id_mat, $id_seq]);
        return null;
    }
    $v = min(20, max(0, (float) str_replace(',', '.', $val)));
    $exist = db_val("SELECT id FROM note WHERE id_eleve=? AND id_matiere=? AND id_seq=?", [$id_eleve, $id_mat, $id_seq]);
    if ($exist) db_exec("UPDATE note SET valeur=? WHERE id=?", [$v, $exist]);
    else        db_exec("INSERT INTO note (id_eleve,id_matiere,id_seq,valeur) VALUES (?,?,?,?)", [$id_eleve, $id_mat, $id_seq, $v]);
    return $v;
}

/** La séquence appartient-elle à l'année active, et l'utilisateur peut-il y
 *  écrire (admin : toutes ; enseignant : celles ouvertes par Paramètres) ? */
function notes_seq_ecriture_permise(array $ctx, int $id_seq): bool {
    if (!$id_seq || !db_val("SELECT 1 FROM sequence s JOIN trimestre t ON t.id=s.id_trim WHERE s.id=? AND t.id_annee=?",
                            [$id_seq, $ctx['id_annee']])) return false;
    return $ctx['is_admin'] || in_array($id_seq, $ctx['ids_seqs_ens'], true);
}

/** L'enseignant connecté dispense-t-il cette matière dans cette classe ? */
function notes_seq_matiere_permise(array $ctx, int $id_cl, int $id_mat): bool {
    if (!$ctx['is_ens'] || $ctx['is_admin']) return true;
    return $ctx['mat_ens'] && (bool) db_val(
        "SELECT 1 FROM dispenser WHERE matricule_ens=? AND val_annee=? AND IDClasses=? AND id_mat=?",
        [$ctx['mat_ens'], $ctx['val_annee'], $id_cl, $id_mat]);
}

/** POST AJAX action=save_cellule : enregistre UNE note, répond en JSON puis
 *  termine le script. Sans effet pour toute autre requête. */
function notes_seq_ajax_cellule(array $ctx): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || post('action') !== 'save_cellule') return;
    $repondre = function (bool $ok, array $extra = []) {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok] + $extra);
        exit;
    };
    csrf_verifier();
    $id_eleve = (int) post('id_eleve');
    $id_mat   = (int) post('id_mat');
    $id_seq   = (int) post('id_seq');
    $id_cl    = (int) post('id_cl');
    $val      = trim(post('valeur'));
    if ($val !== '' && !is_numeric(str_replace(',', '.', $val))) $repondre(false, ['erreur' => 'Note invalide.']);
    if (!notes_seq_ecriture_permise($ctx, $id_seq))            $repondre(false, ['erreur' => 'Cette évaluation n\'est pas ouverte à la saisie.']);
    if (!notes_seq_matiere_permise($ctx, $id_cl, $id_mat))     $repondre(false, ['erreur' => 'Accès non autorisé à cette classe/matière.']);
    if (!db_val("SELECT 1 FROM inscription WHERE id_eleve=? AND id_classe=? AND id_annee=?", [$id_eleve, $id_cl, $ctx['id_annee']]))
        $repondre(false, ['erreur' => 'Élève non inscrit dans cette classe.']);
    // Classe mixte : pas de note dans une matière d'une autre série.
    if (sec_series_matieres($id_cl)) {
        sec_series_charger($id_cl, $ctx['id_annee']);
        if (sec_hors_serie($id_eleve, $id_mat)) $repondre(false, ['erreur' => 'Matière hors de la série de l\'élève.']);
    }
    try {
        $v = notes_seq_ecrire($id_eleve, $id_mat, $id_seq, $val);
    } catch (\Throwable $e) {
        error_log('[notes save_cellule] ' . $e->getMessage());
        $repondre(false, ['erreur' => 'Enregistrement impossible : ' . $e->getMessage()]);
    }
    $repondre(true, ['valeur' => $v]);
}

/** Matières d'une classe proposées à l'utilisateur (enseignant : les siennes). */
function notes_seq_matieres(array $ctx, int $id_cl): array {
    if ($ctx['is_ens'] && $ctx['mat_ens']) {
        return db_all(
            "SELECT m.id, m.libelle, m.code, d.coef
             FROM discipline d
             JOIN matiere m ON m.id=d.id_mat AND m.actif=1
             JOIN dispenser disp ON disp.id_mat=d.id_mat AND disp.IDClasses=d.IDClasses
                                AND disp.matricule_ens=? AND disp.val_annee=?
             WHERE d.IDClasses=? ORDER BY d.ordre+0, m.libelle",
            [$ctx['mat_ens'], $ctx['val_annee'], $id_cl]);
    }
    return db_all("SELECT m.id, m.libelle, m.code, d.coef FROM discipline d JOIN matiere m ON m.id=d.id_mat AND m.actif=1
                   WHERE d.IDClasses=? ORDER BY d.ordre+0, m.libelle", [$id_cl]);
}

/** Données de l'onglet « Saisie par trimestre » (+ traitement du POST
 *  action=save_trimestre). Toujours le TRIMESTRE ACTIF (celui de la
 *  séquence active, à défaut le trimestre actif de l'année) : rien à
 *  choisir (demande du 09/12/2026). $seqs_annee : toutes les séquences de
 *  l'année (avec id_trim, trim_lib) ; $seq_active : séquence active ou null. */
function notes_seq_trimestre(array $ctx, array $seqs_annee, ?array $seq_active): array {
    $id_trim = (int) ($seq_active['id_trim'] ?? 0) ?: (int) (get_trimestre_actif()['id'] ?? 0);
    $trim = null; $seqs = [];
    foreach ($seqs_annee as $s) {
        if ((int) $s['id_trim'] !== $id_trim) continue;
        $s['editable'] = $ctx['is_admin'] || in_array((int) $s['id'], $ctx['ids_seqs_ens'], true);
        $trim = $s['trim_lib'];
        $seqs[] = $s;
    }
    $ouvert = (bool) array_filter($seqs, fn($s) => $s['editable']);

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && post('action') === 'save_trimestre') {
        csrf_verifier();
        $id_cl_p  = (int) post('id_cl');
        $id_mat_p = (int) post('id_mat');
        if (!notes_seq_matiere_permise($ctx, $id_cl_p, $id_mat_p)) {
            flash_set('erreur', 'Accès non autorisé à cette classe/matière.');
            rediriger($ctx['url'] . '?onglet=trimestre');
        }
        $ids_trim = array_map(fn($s) => (int) $s['id'], $seqs);   // évaluations du trimestre actif seulement
        $inscrits = array_flip(array_map('intval', array_column(
            db_all("SELECT id_eleve FROM inscription WHERE id_classe=? AND id_annee=?", [$id_cl_p, $ctx['id_annee']]), 'id_eleve')));
        $refus = 0;
        foreach ($_POST['notes'] ?? [] as $id_seq => $lignes) {
            $id_seq = (int) $id_seq;
            if (!is_array($lignes)) continue;
            if (!in_array($id_seq, $ids_trim, true) || !notes_seq_ecriture_permise($ctx, $id_seq)) { $refus++; continue; }
            foreach ($lignes as $id_eleve => $val) {
                $id_eleve = (int) $id_eleve;
                if (!isset($inscrits[$id_eleve])) continue;
                notes_seq_ecrire($id_eleve, $id_mat_p, $id_seq, (string) $val);
            }
        }
        flash_set($refus ? 'alerte' : 'succes', 'Notes du trimestre enregistrées.'
            . ($refus ? " $refus évaluation(s) fermée(s) à la saisie ignorée(s)." : ''));
        rediriger($ctx['url'] . "?onglet=trimestre&classe_t=$id_cl_p&mat_t=$id_mat_p");
    }

    $id_cl  = (int) ($_GET['classe_t'] ?? 0);
    $id_mat = (int) ($_GET['mat_t'] ?? 0);
    $mats   = $id_cl ? notes_seq_matieres($ctx, $id_cl) : [];
    if ($id_mat && !in_array($id_mat, array_map('intval', array_column($mats, 'id')), true)) $id_mat = 0;

    $eleves = [];
    if ($id_cl && $id_mat && $ouvert) {
        $eleves = db_all(
            "SELECT e.id, e.nom, e.prenom, e.matricule, e.niu, s.libelle AS serie
             FROM eleve e
             JOIN inscription i ON i.id_eleve=e.id AND i.id_annee=? AND i.id_classe=?
             LEFT JOIN serie s ON s.id=i.id_serie
             WHERE e.statut='actif'
             ORDER BY s.libelle IS NULL, s.libelle, e.nom, e.prenom",
            [$ctx['id_annee'], $id_cl]);
        $eleves = sec_filtrer_eleves_matiere($eleves, $id_cl, $ctx['id_annee'], $id_mat);
        eleves_marquer_homonymes($eleves);   // homonymes : « (date de naissance) » après le nom
        $ids_seq = array_map(fn($s) => (int) $s['id'], $seqs);
        $notes = [];
        foreach (db_all("SELECT id_eleve, id_seq, valeur FROM note WHERE id_matiere=? AND id_seq IN ("
                        . implode(',', $ids_seq) . ")", [$id_mat]) as $n) {
            $notes[(int) $n['id_eleve']][(int) $n['id_seq']] = $n['valeur'];
        }
        foreach ($eleves as &$el) $el['notes'] = $notes[(int) $el['id']] ?? [];
        unset($el);
    }
    return compact('id_trim', 'trim', 'ouvert', 'id_cl', 'id_mat', 'mats', 'seqs', 'eleves');
}

/** Script d'enregistrement automatique des cellules de note. À placer APRÈS
 *  le tableau. Le tableau porte data-autosave-url / -cl / -mat / -csrf ;
 *  chaque champ .note-auto porte data-eleve et data-seq. Réexécutable
 *  (rechargement AJAX partiel) : aucune déclaration let/const globale. */
function notes_seq_script_autosave(string $id_table): string {
    ob_start(); ?>
<script>
(function () {
    var tbl = document.getElementById(<?= json_encode($id_table) ?>);
    if (!tbl) return;
    var url = tbl.dataset.autosaveUrl, csrf = tbl.dataset.autosaveCsrf;
    var cle = 'siges_notes_brouillon:' + url + ':' + tbl.dataset.autosaveCl + ':' + tbl.dataset.autosaveMat;
    var statut = document.getElementById(<?= json_encode($id_table . '-statut') ?>);
    var enAttente = 0, enErreur = 0;

    function brouillon() { try { return JSON.parse(localStorage.getItem(cle) || '{}'); } catch (e) { return {}; } }
    function brouillonMaj(k, v) {
        try { var b = brouillon(); if (v === undefined) delete b[k]; else b[k] = v;
              if (Object.keys(b).length) localStorage.setItem(cle, JSON.stringify(b)); else localStorage.removeItem(cle); } catch (e) {}
    }
    function afficherStatut() {
        if (!statut) return;
        var nbErr = tbl.querySelectorAll('.note-auto.note-err').length;
        if (enAttente > 0) { statut.innerHTML = '<span class="text-warning"><span class="spinner-border spinner-border-sm me-1"></span>Enregistrement…</span>'; }
        else if (nbErr) { statut.innerHTML = '<span class="text-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i>' + nbErr + ' note(s) non enregistrée(s) — cliquez sur « Enregistrer »</span>'; }
        else { statut.innerHTML = '<span class="text-success"><i class="bi bi-cloud-check-fill me-1"></i>Notes enregistrées automatiquement</span>'; }
    }
    function normaliser(inp) {
        var t = inp.value.trim().replace(',', '.');
        if (t === '') { inp.value = ''; return true; }
        var v = parseFloat(t);
        if (isNaN(v)) return false;
        inp.value = Math.min(20, Math.max(0, Math.round(v * 4) / 4));
        return true;
    }
    function enregistrer(inp) {
        if (inp.readOnly || inp.disabled) return;
        if (!normaliser(inp)) { inp.classList.add('note-err'); afficherStatut(); return; }
        var val = inp.value, k = inp.dataset.seq + ':' + inp.dataset.eleve;
        if (val === inp.dataset.enregistre) { inp.classList.remove('note-err', 'note-att'); brouillonMaj(k); afficherStatut(); return; }
        brouillonMaj(k, val);
        inp.classList.remove('note-err', 'note-ok'); inp.classList.add('note-att');
        var jeton = (parseInt(inp.dataset.jeton || '0', 10) + 1); inp.dataset.jeton = jeton;
        var fd = new FormData();
        fd.append('action', 'save_cellule'); fd.append('csrf', csrf);
        fd.append('id_cl', tbl.dataset.autosaveCl); fd.append('id_mat', tbl.dataset.autosaveMat);
        fd.append('id_seq', inp.dataset.seq); fd.append('id_eleve', inp.dataset.eleve); fd.append('valeur', val);
        enAttente++; afficherStatut();
        fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) { return r.text(); })
            .then(function (txt) {
                var rep; try { rep = JSON.parse(txt); } catch (e) { rep = { ok: false, erreur: 'Session expirée ou réponse inattendue du serveur.' }; }
                if (String(jeton) !== inp.dataset.jeton) return;   // une saisie plus récente est partie entre-temps
                inp.classList.remove('note-att');
                if (rep.ok) {
                    inp.dataset.enregistre = val; brouillonMaj(k);
                    inp.classList.add('note-ok'); inp.title = 'Enregistrée';
                    setTimeout(function () { inp.classList.remove('note-ok'); }, 1200);
                } else { inp.classList.add('note-err'); inp.title = rep.erreur || 'Non enregistrée'; }
            })
            .catch(function () {
                if (String(jeton) !== inp.dataset.jeton) return;
                inp.classList.remove('note-att'); inp.classList.add('note-err'); inp.title = 'Connexion perdue — note gardée sur cet appareil';
            })
            .then(function () { enAttente--; afficherStatut(); });
    }

    var inps = Array.prototype.slice.call(tbl.querySelectorAll('.note-auto'));
    inps.forEach(function (inp) {
        inp.dataset.enregistre = inp.value;
        inp.addEventListener('change', function () { enregistrer(inp); });
        inp.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            enregistrer(inp);
            // Entrée : élève suivant, MÊME évaluation (colonne).
            var meme = inps.filter(function (x) { return x.dataset.seq === inp.dataset.seq && !x.readOnly; });
            var i = meme.indexOf(inp);
            if (meme[i + 1]) { meme[i + 1].focus(); meme[i + 1].select(); }
        });
    });

    // Notes saisies mais pas encore confirmées par le serveur lors d'une
    // visite précédente (page rechargée, connexion coupée...) : restaurées
    // puis renvoyées.
    var b = brouillon();
    Object.keys(b).forEach(function (k) {
        var p = k.split(':');
        var inp = tbl.querySelector('.note-auto[data-seq="' + p[0] + '"][data-eleve="' + p[1] + '"]');
        if (!inp) { brouillonMaj(k); return; }
        if (inp.value !== b[k]) { inp.value = b[k]; inp.dispatchEvent(new Event('input', { bubbles: true })); enregistrer(inp); }
        else brouillonMaj(k);
    });
    afficherStatut();
    // Clic sur « Enregistrer » : toutes les notes partent avec le formulaire,
    // pas d'alerte « quitter la page ? ».
    var form = tbl.closest('form');
    if (form) form.addEventListener('submit', function () { window.__notesEnvoiForm = true; });
    window.__notesEnvoiForm = false;

    if (!window.__notesAutosaveBU) {
        window.__notesAutosaveBU = true;
        window.addEventListener('beforeunload', function (e) {
            if (window.__notesEnvoiForm) return;
            if (document.querySelector('.note-auto.note-att, .note-auto.note-err')) { e.preventDefault(); e.returnValue = ''; }
        });
    }
})();
</script>
<style>
.note-auto.note-att { border-color:#f59e0b !important; background:#fffbeb; }
.note-auto.note-ok  { border-color:#16a34a !important; background:#f0fdf4; transition:background .4s; }
.note-auto.note-err { border-color:#dc2626 !important; background:#fef2f2; }
</style>
<?php
    return ob_get_clean();
}
