<?php
// secondaire/commun/pages/matieres/liste.php — module Matières (école secondaire),
// porté fidèlement depuis LAM_ABZ/pages/matieres/liste.php : catalogue,
// affectation par classe (groupes de compétence Fr/An), compétences par
// trimestre (APC) et affectation enseignants/professeur principal. Logique
// métier et tables identiques entre les deux schémas — seuls les chemins
// require, exiger_role() et flash_html() sont adaptés aux conventions SIGES.
require_once __DIR__ . '/../../../../config/config.php';
require_once __DIR__ . '/../../../../noyau/connexion.php';
require_once __DIR__ . '/../../../../noyau/fonctions.php';
exiger_role(['ADMIN', 'PROVISEUR', 'FONDATEUR', 'CENSEUR']);

$onglet     = $_GET['onglet'] ?? 'catalogue';
// Technique : notes par séquence, aucune compétence APC — onglet masqué.
if ($onglet === 'competences_trim' && est_technique()) $onglet = 'catalogue';
$id_cl_aff  = (int)($_GET['classe_aff'] ?? 0);
$id_cl_ens  = (int)($_GET['classe_ens'] ?? 0);
$niveau_aff = $_GET['niveau_aff'] ?? '';

$classes = db_all(
    "SELECT c.*, n.libelle_niv
     FROM classe c LEFT JOIN niveau n ON n.code_niveau=c.code_niveau
     WHERE c.archivee=0 ORDER BY c.libelle_section, c.ordre, c.designation"
);
$niveaux         = db_all("SELECT * FROM niveau ORDER BY id_cycle, ordre_niveau, libelle_niv");
$sections_dispo  = db_all("SELECT * FROM section_classe ORDER BY libelle_section");
// Groupes de compétence actifs — utilisés à la fois par l'onglet
// « Affectation par classe » et l'onglet « Compétences par trimestre ».
$all_matieres = db_all("SELECT * FROM matiere WHERE actif=1 ORDER BY libelle");

$annee     = get_annee_active();
$val_annee = $annee['val_annee'] ?: '—';

// ══════════════════════════════════════════════════════════════
//  ONGLET Traductions (01/11/2026) — matières et compétences sans
//  intitulé anglais, à compléter en une fois (bulletins de la section
//  anglophone : « EN / FR », compétences en anglais).
// ══════════════════════════════════════════════════════════════
$trad_niveau = trim((string) ($_GET['niveau_trad'] ?? ''));
$trad_mats = $trad_comps = [];
$trad_nb_mats = $trad_nb_comps = 0;
if ($onglet === 'traductions') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verifier();
        $n = 0;
        foreach ((array) ($_POST['mat_en'] ?? []) as $id => $v) {
            if (($v = trim((string) $v)) === '') continue;
            db_exec("UPDATE matiere SET libelle_en=? WHERE id=?", [mb_substr($v, 0, 120), (int) $id]); $n++;
        }
        if (!est_technique()) {
            foreach ((array) ($_POST['comp_en'] ?? []) as $id => $v) {
                if (($v = trim((string) $v)) === '') continue;
                db_exec("UPDATE competence SET libelle_en=? WHERE id=?", [mb_substr($v, 0, 150), (int) $id]); $n++;
            }
        }
        flash_set('succes', $n ? "$n traduction(s) enregistrée(s)." : 'Aucune traduction saisie.');
        rediriger('secondaire/commun/pages/matieres/liste.php?onglet=traductions' . ($trad_niveau !== '' ? '&niveau_trad=' . urlencode($trad_niveau) : ''));
    }
    // Matières de la section anglophone : déjà nommées en anglais, rien à traduire.
    $trad_mats = db_all("SELECT id, libelle, code FROM matiere WHERE actif=1 AND COALESCE(libelle_en,'')='' AND COALESCE(libelle_section,'') NOT REGEXP '^(an|en)' ORDER BY ordre, libelle");
    $trad_nb_mats = count($trad_mats);
    if (!est_technique()) {
        $trad_nb_comps = (int) db_val("SELECT COUNT(*) FROM competence WHERE COALESCE(libelle_en,'')=''");
        if ($trad_niveau !== '') {
            $trad_comps = db_all(
                "SELECT co.id, co.libelle, m.libelle AS matiere, t.libelle AS trimestre
                 FROM competence co JOIN matiere m ON m.id=co.id_matiere LEFT JOIN trimestre t ON t.id=co.id_trim
                 WHERE co.code_niveau=? AND COALESCE(co.libelle_en,'')=''
                 ORDER BY m.libelle, t.ordre, co.ordre", [$trad_niveau]);
        }
    }
}

// ══════════════════════════════════════════════════════════════
//  ONGLET 1 — Catalogue global des matières
// ══════════════════════════════════════════════════════════════
$pp_cat      = 25;
$page        = max(1, (int)($_GET['page'] ?? 1));
$q           = trim($_GET['q'] ?? '');
$matieres    = [];
$total       = 0;
$total_pages = 1;
$offset      = 0;

if ($onglet === 'catalogue') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verifier();
        if (post('action') === 'save_mat') {
            $mid     = (int)post('mat_id');
            $lib     = post('libelle');
            $lib_en  = post('libelle_en');
            $code    = post('code');
            $ord     = (int)post('ordre') ?: 1;
            $section = post('libelle_section') ?: null;
            $actif   = post('actif') ? 1 : 0;
            if ($lib) {
                if ($mid) {
                    db_exec("UPDATE matiere SET libelle=?,libelle_en=?,code=?,ordre=?,libelle_section=?,actif=? WHERE id=?",
                            [$lib,$lib_en?:null,$code?:null,$ord,$section,$actif,$mid]);
                    flash_set('succes', 'Matière mise à jour.');
                } else {
                    db_exec("INSERT INTO matiere (libelle,libelle_en,code,ordre,libelle_section,actif) VALUES (?,?,?,?,?,?)",
                            [$lib,$lib_en?:null,$code?:null,$ord,$section,$actif]);
                    flash_set('succes', 'Matière ajoutée.');
                }
            }
            rediriger('secondaire/commun/pages/matieres/liste.php?onglet=catalogue' . ($q ? '&q='.urlencode($q) : ''));
        }
        if (post('action') === 'toggle_actif_mat') {
            $mid = (int)post('mat_id');
            db_exec("UPDATE matiere SET actif = 1 - actif WHERE id=?", [$mid]);
            flash_set('succes', 'Statut mis à jour.');
            rediriger('secondaire/commun/pages/matieres/liste.php?onglet=catalogue' . ($q ? '&q='.urlencode($q) : ''));
        }
    }
    $like        = '%' . $q . '%';
    $total       = (int)db_val(
        "SELECT COUNT(*) FROM matiere WHERE libelle LIKE ? OR libelle_en LIKE ? OR code LIKE ?",
        [$like,$like,$like]);
    $offset      = ($page - 1) * $pp_cat;
    $total_pages = max(1, (int)ceil($total / $pp_cat));
    $matieres    = db_all(
        "SELECT * FROM matiere WHERE libelle LIKE ? OR libelle_en LIKE ? OR code LIKE ?
         ORDER BY ordre, libelle LIMIT $pp_cat OFFSET $offset",
        [$like,$like,$like]);
}

// ══════════════════════════════════════════════════════════════
//  ONGLET 2 — Affectation par classe
// ══════════════════════════════════════════════════════════════
$disciplines    = [];
$total_coeff    = 0;
$groupes        = [];
$groupes_filtre = [];
$assigned_ids   = [];
$classe_info    = null;
$series_classe  = [];   // classe mixte : séries proposables [id => [libelle, nb élèves]]
$series_mat     = [];   // [id_mat => [id_serie, …]] (discipline_serie, v24)
$nb_sans_serie  = 0;
$series_dispo   = db_colonne_existe('discipline_serie', 'id_serie');

if ($onglet === 'par_classe') {
    $groupes = db_all("SELECT * FROM groupe ORDER BY " . sec_tri_groupes());
    // Groupes autorisés pour la classe choisie (section + cycle, 30/11/2026) :
    // seuls ceux-ci sont proposés ET acceptés à l'enregistrement.
    $groupes_filtre = $id_cl_aff ? sec_groupes_classe($id_cl_aff) : $groupes;
    $ids_groupes_ok = array_map('intval', array_column($groupes_filtre, 'id_groupe_comp'));

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verifier();
        $action = post('action');

        // Chaque matière cochée porte SON coefficient, SON ordre et SON groupe,
        // tous trois obligatoires (30/11/2026 — avant : un seul groupe pour
        // tout le lot, choisi en bas du panneau, et coef 1 implicite).
        if ($action === 'add_disc' && $id_cl_aff) {
            $selected = array_unique(array_map('intval', (array) ($_POST['mats'] ?? [])));
            $added = 0; $incomplets = [];
            foreach ($selected as $id_mat) {
                $id_groupe = (int) ($_POST['groupe'][$id_mat] ?? 0);
                $coef      = (int) ($_POST['coef'][$id_mat] ?? 0);
                $ordre     = (int) ($_POST['ordre'][$id_mat] ?? 0);
                if (!$id_mat) continue;
                if (!in_array($id_groupe, $ids_groupes_ok, true) || $coef < 1 || $coef > 10 || $ordre < 1) {
                    $incomplets[] = (string) db_val("SELECT libelle FROM matiere WHERE id=?", [$id_mat]);
                    continue;
                }
                db_exec("INSERT IGNORE INTO discipline (id_mat,IDClasses,id_groupe,coef,ordre) VALUES (?,?,?,?,?)",
                        [$id_mat, $id_cl_aff, $id_groupe, $coef, (string)$ordre]);
                sec_renumeroter_disciplines($id_cl_aff, [$id_mat, $id_groupe], $ordre);   // ordre 1..n (12/11/2026)
                $added++;
            }
            if ($incomplets) {
                flash_set('erreur', ($added ? "$added matière(s) affectée(s). " : '')
                    . 'Non affectée(s), coefficient / ordre / groupe manquant ou non valide : ' . implode(', ', $incomplets) . '.');
            } else {
                flash_set('succes', "$added matière(s) affectée(s).");
            }
            rediriger("secondaire/commun/pages/matieres/liste.php?onglet=par_classe&niveau_aff=" . urlencode($niveau_aff) . "&classe_aff=$id_cl_aff");
        }

        if ($action === 'del_disc' && $id_cl_aff) {
            $id_mat    = (int)post('id_mat');
            $id_groupe = (int)post('id_groupe');
            db_exec("DELETE FROM discipline WHERE id_mat=? AND IDClasses=? AND id_groupe=?",
                    [$id_mat, $id_cl_aff, $id_groupe]);
            if ($series_dispo) db_exec("DELETE FROM discipline_serie WHERE id_mat=? AND IDClasses=?", [$id_mat, $id_cl_aff]);
            db_exec("DELETE FROM dispenser WHERE id_mat=? AND IDClasses=? AND val_annee=?",
                    [$id_mat, $id_cl_aff, $val_annee]);
            if (sec_periodes_dispo()) {
                db_exec("DELETE FROM dispenser_periode WHERE id_mat=? AND IDClasses=? AND val_annee=?",
                        [$id_mat, $id_cl_aff, $val_annee]);
            }
            sec_renumeroter_disciplines($id_cl_aff);
            flash_set('succes', 'Matière retirée.');
            rediriger("secondaire/commun/pages/matieres/liste.php?onglet=par_classe&niveau_aff=" . urlencode($niveau_aff) . "&classe_aff=$id_cl_aff");
        }

        // Classe mixte : matières réservées à certaines séries / LV2. Aucune
        // case cochée = matière commune à toute la classe.
        if ($action === 'save_series' && $id_cl_aff && $series_dispo) {
            $ids_mats   = array_map('intval', array_column(db_all("SELECT DISTINCT id_mat FROM discipline WHERE IDClasses=?", [$id_cl_aff]), 'id_mat'));
            $ids_series = array_map('intval', array_column(db_all("SELECT id FROM serie"), 'id'));
            db_exec("DELETE FROM discipline_serie WHERE IDClasses=?", [$id_cl_aff]);
            $n = 0;
            foreach ((array) ($_POST['series'] ?? []) as $id_mat => $ids_s) {
                if (!in_array((int) $id_mat, $ids_mats, true)) continue;
                $ok = 0;
                foreach ((array) $ids_s as $id_s) {
                    if (!in_array((int) $id_s, $ids_series, true)) continue;
                    db_exec("INSERT IGNORE INTO discipline_serie (IDClasses, id_mat, id_serie) VALUES (?,?,?)", [$id_cl_aff, (int) $id_mat, (int) $id_s]);
                    $ok = 1;
                }
                $n += $ok;
            }
            flash_set('succes', $n ? "$n matière(s) réservée(s) à certaines séries ; les autres sont communes à toute la classe."
                                    : 'Toutes les matières sont communes à toute la classe.');
            rediriger("secondaire/commun/pages/matieres/liste.php?onglet=par_classe&niveau_aff=" . urlencode($niveau_aff) . "&classe_aff=$id_cl_aff");
        }

        // Ordre des groupes au bulletin et dans les listes (12/11/2026) : 1 en haut.
        if ($action === 'ordre_groupes' && $id_cl_aff && sec_ordre_groupes_dispo()) {
            $saisis = array_map('intval', (array) ($_POST['ordre_groupe'] ?? []));
            $ids = array_keys($saisis);
            if ($ids) {
                $actuel = array_column(db_all("SELECT id_groupe_comp, ordre FROM groupe ORDER BY ordre, id_groupe_comp"), 'ordre', 'id_groupe_comp');
                $rang_actuel = array_flip(array_keys($actuel));
                usort($ids, fn($a, $b) => [$saisis[$a], $rang_actuel[$a] ?? 999] <=> [$saisis[$b], $rang_actuel[$b] ?? 999]);
                // Les groupes de la section reçoivent les rangs 1..n ; les autres sont rangés après.
                $autres = array_values(array_diff(array_map('intval', array_keys($actuel)), $ids));
                foreach (array_merge($ids, $autres) as $k => $idg) db_exec("UPDATE groupe SET ordre=? WHERE id_groupe_comp=?", [$k + 1, (int) $idg]);
                foreach (db_all("SELECT DISTINCT IDClasses FROM discipline") as $rc) sec_renumeroter_disciplines((int) $rc['IDClasses']);
                flash_set('succes', 'Ordre des groupes enregistré : il s\'applique aux listes et aux bulletins.');
            }
            rediriger("secondaire/commun/pages/matieres/liste.php?onglet=par_classe&niveau_aff=" . urlencode($niveau_aff) . "&classe_aff=$id_cl_aff");
        }

        if ($action === 'edit_disc' && $id_cl_aff) {
            $id_mat_old    = (int)post('id_mat_old');
            $id_groupe_old = (int)post('id_groupe_old');
            $id_groupe_new = (int)post('id_groupe_new');
            $coef_new      = (int)post('coef_new') ?: 1;
            $ordre_new     = (int)post('ordre_new') ?: 1;
            if (!in_array($id_groupe_new, $ids_groupes_ok, true)) {
                flash_set('erreur', 'Choisissez un groupe valable pour cette classe.');
                rediriger("secondaire/commun/pages/matieres/liste.php?onglet=par_classe&niveau_aff=" . urlencode($niveau_aff) . "&classe_aff=$id_cl_aff");
            }
            if ($id_groupe_new !== $id_groupe_old) {
                db_exec("DELETE FROM discipline WHERE id_mat=? AND IDClasses=? AND id_groupe=?",
                        [$id_mat_old, $id_cl_aff, $id_groupe_old]);
                db_exec("INSERT IGNORE INTO discipline (id_mat,IDClasses,id_groupe,coef,ordre) VALUES (?,?,?,?,?)",
                        [$id_mat_old, $id_cl_aff, $id_groupe_new, $coef_new, (string)$ordre_new]);
            } else {
                db_exec("UPDATE discipline SET coef=?,ordre=? WHERE id_mat=? AND IDClasses=? AND id_groupe=?",
                        [$coef_new, (string)$ordre_new, $id_mat_old, $id_cl_aff, $id_groupe_old]);
            }
            sec_renumeroter_disciplines($id_cl_aff, [$id_mat_old, $id_groupe_new], $ordre_new);
            flash_set('succes', 'Matière mise à jour.');
            rediriger("secondaire/commun/pages/matieres/liste.php?onglet=par_classe&niveau_aff=" . urlencode($niveau_aff) . "&classe_aff=$id_cl_aff");
        }
    }

    if ($id_cl_aff) {
        $classe_info    = db_one("SELECT * FROM classe WHERE id=?", [$id_cl_aff]);
        $section        = $classe_info['libelle_section'] ?? '';
        // $groupes_filtre : déjà calculé plus haut (sec_groupes_classe — section + cycle)

        // Classe sans AUCUNE matière : affectation automatique — d'abord
        // depuis une classe sœur du même niveau déjà affectée, sinon depuis
        // les compétences déjà configurées pour ce niveau (onglet
        // « Compétences par trimestre », indépendant de toute classe).
        // Jamais d'écrasement d'un réglage déjà présent. Demande explicite
        // du 25/09/2026.
        if ($classe_info && function_exists('secondaire_auto_matieres_classe')) {
            secondaire_auto_matieres_classe($id_cl_aff, $classe_info['code_niveau'] ?? null, $classe_info['libelle_section'] ?? null);
        }

        sec_renumeroter_disciplines($id_cl_aff);
        $disciplines = db_all(
            "SELECT d.id_mat, d.IDClasses, d.id_groupe, d.coef, d.ordre,
                    m.libelle AS mat_libelle,
                    g.libelle_groupe_comp AS groupe_libelle
             FROM discipline d
             JOIN matiere m ON m.id = d.id_mat AND m.actif=1
             LEFT JOIN groupe g ON g.id_groupe_comp = d.id_groupe
             WHERE d.IDClasses=?
             ORDER BY " . sec_tri_disciplines() . ", m.libelle",
            [$id_cl_aff]
        );
        $total_coeff  = array_sum(array_column($disciplines, 'coef'));
        $assigned_ids = array_column($disciplines, 'id_mat');

        // Classe mixte : séries des élèves inscrits cette année (+ celles déjà
        // liées à une matière, même sans élève pour l'instant).
        if ($series_dispo) {
            $series_mat = sec_series_matieres($id_cl_aff);
            $nb_par_serie = [];
            foreach (db_all("SELECT COALESCE(i.id_serie,0) AS id_serie, COUNT(*) AS nb FROM inscription i
                             JOIN eleve e ON e.id=i.id_eleve AND e.statut='actif'
                             WHERE i.id_classe=? AND i.id_annee=? GROUP BY COALESCE(i.id_serie,0)",
                            [$id_cl_aff, (int) ($annee['id'] ?? 0)]) as $r) {
                $nb_par_serie[(int) $r['id_serie']] = (int) $r['nb'];
            }
            $nb_sans_serie = $nb_par_serie[0] ?? 0;
            $ids_liees = $series_mat ? array_merge(...array_values($series_mat)) : [];
            foreach (db_all("SELECT id, libelle FROM serie ORDER BY libelle") as $sr) {
                $sid = (int) $sr['id'];
                if (!empty($nb_par_serie[$sid]) || in_array($sid, $ids_liees, true)) {
                    $series_classe[$sid] = ['libelle' => $sr['libelle'], 'nb' => $nb_par_serie[$sid] ?? 0];
                }
            }
        }
    }
}

// ══════════════════════════════════════════════════════════════
//  ONGLET 2bis — Compétences par trimestre (APC)
// ══════════════════════════════════════════════════════════════
$niveaux_comp    = [];
$trimestres_comp = [];
$trimestre_actif = [];
$f_niveau_comp   = '';
$f_trim_comp     = 0;
$competences     = [];

if ($onglet === 'competences_trim') {
    $niveaux_comp     = db_all("SELECT * FROM niveau ORDER BY id_cycle, ordre_niveau, libelle_niv");
    // get_trimestre_actif() DOIT être appelée avant la requête ci-dessous :
    // sur une école neuve, elle amorce les 3 trimestres de l'année active
    // (table `trimestre` encore vide) — sinon le select reste vide au tout
    // premier chargement alors même que trim_comp pointe déjà vers l'ID
    // fraîchement créé (bug constaté à la vérification de cette étape).
    $trimestre_actif  = get_trimestre_actif();
    $trimestres_comp  = db_all(
        "SELECT t.*, a.libelle AS annee_lib FROM trimestre t
         JOIN annee_scolaire a ON a.id=t.id_annee
         WHERE a.active=1 ORDER BY t.ordre"
    );
    $f_niveau_comp    = $_GET['niveau_comp'] ?? '';
    $f_trim_comp      = (int)($_GET['trim_comp'] ?? ($trimestre_actif['id'] ?? 0));
    $redir_comp_base  = "secondaire/commun/pages/matieres/liste.php?onglet=competences_trim";

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verifier();
        $action = post('action');

        if ($action === 'comp_creer') {
            $id_mat  = (int)post('id_matiere');
            $niveau  = post('code_niveau');
            $id_trim = (int)post('id_trim');
            $lib     = post('libelle');
            $lib_en  = post('libelle_en');
            $ord     = (int)post('ordre') ?: 1;
            if ($id_mat && $niveau && $id_trim && $lib) {
                db_exec(
                    "INSERT INTO competence (id_matiere,code_niveau,id_trim,libelle,libelle_en,ordre)
                     VALUES (?,?,?,?,?,?)",
                    [$id_mat, $niveau, $id_trim, $lib, $lib_en ?: null, $ord]
                );
                sec_renumeroter_competences($id_mat, (string) $niveau, $id_trim, (int) db_last_id(), $ord);
                flash_set('succes', 'Compétence ajoutée.');
            }
            rediriger("$redir_comp_base&niveau_comp=" . urlencode($niveau) . "&trim_comp=$id_trim");
        }

        if ($action === 'comp_modifier') {
            $id      = (int)post('comp_id');
            $lib     = post('libelle');
            $lib_en  = post('libelle_en');
            $ord     = (int)post('ordre') ?: 1;
            $niveau  = post('code_niveau');
            $id_trim = (int)post('id_trim');
            if ($id && $lib) {
                db_exec("UPDATE competence SET libelle=?,libelle_en=?,ordre=? WHERE id=?",
                        [$lib, $lib_en ?: null, $ord, $id]);
                if ($cp = db_one("SELECT id_matiere, code_niveau, id_trim FROM competence WHERE id=?", [$id])) {
                    sec_renumeroter_competences((int) $cp['id_matiere'], (string) $cp['code_niveau'], (int) $cp['id_trim'], $id, $ord);
                }
                flash_set('succes', 'Compétence mise à jour.');
            }
            rediriger("$redir_comp_base&niveau_comp=" . urlencode($niveau) . "&trim_comp=$id_trim");
        }

        if ($action === 'comp_supprimer') {
            $id      = (int)post('comp_id');
            $niveau  = post('code_niveau');
            $id_trim = (int)post('id_trim');
            $cp = db_one("SELECT id_matiere, code_niveau, id_trim FROM competence WHERE id=?", [$id]);
            db_exec("DELETE FROM competence WHERE id=?", [$id]);
            if ($cp) sec_renumeroter_competences((int) $cp['id_matiere'], (string) $cp['code_niveau'], (int) $cp['id_trim']);
            flash_set('succes', 'Compétence supprimée.');
            rediriger("$redir_comp_base&niveau_comp=" . urlencode($niveau) . "&trim_comp=$id_trim");
        }
    }

    if ($f_niveau_comp && $f_trim_comp) {
        $competences = db_all(
            "SELECT c.*, m.libelle AS mat_libelle
             FROM competence c
             JOIN matiere m ON m.id = c.id_matiere
             WHERE c.code_niveau=? AND c.id_trim=?
             ORDER BY m.libelle, c.ordre",
            [$f_niveau_comp, $f_trim_comp]
        );
    }
}

// ══════════════════════════════════════════════════════════════
//  ONGLET 3 — Affectation des enseignants
// ══════════════════════════════════════════════════════════════
$disciplines_ens  = [];
$historique_ens   = [];
$nb_affectes      = 0;
$total_coeff_ens  = 0;
$enseignants      = [];
$ens_classe       = [];

if ($onglet === 'enseignants') {
    // Enseignants en service (+ en_service=0 pour ceux partis, gardés seulement
    // là où ils sont encore affectés, signalés « parti »), 24/10/2026.
    $enseignants = db_all("SELECT e.*, (" . sec_sql_ens_en_service('e') . ") AS en_service FROM enseignant e ORDER BY e.nom_ens, e.prenom_ens");
    // Trimestres de l'année : un changement d'enseignant s'applique « à partir du » trimestre choisi.
    $trims_ens  = db_all("SELECT t.id, t.libelle, t.ordre FROM trimestre t JOIN annee_scolaire a ON a.id=t.id_annee AND a.active=1 ORDER BY t.ordre");
    $ordre_cour = sec_ordre_trimestre_courant();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verifier();
        $action = post('action');

        // Bouton « Enregistrer » : toutes les matières de la classe d'un coup,
        // seules celles dont l'enseignant change sont réaffectées (l'historique
        // par trimestre n'est pas touché pour les autres).
        if ($action === 'save_ens_lot' && $id_cl_ens) {
            $trim_deb = (int)post('trim_debut') ?: $ordre_cour;
            $actuels  = array_column(db_all("SELECT id_mat, matricule_ens FROM dispenser WHERE IDClasses=? AND val_annee=?",
                                            [$id_cl_ens, $val_annee]), 'matricule_ens', 'id_mat');
            $n = 0;
            foreach ((array)($_POST['ens'] ?? []) as $id_mat => $matricule) {
                $id_mat = (int)$id_mat; $matricule = (int)$matricule;
                if (!$id_mat || (int)($actuels[$id_mat] ?? 0) === $matricule) continue;
                sec_affecter_enseignant($id_cl_ens, $id_mat, $val_annee, $matricule, $trim_deb);
                $n++;
            }
            flash_set('succes', $n ? "$n affectation(s) enregistrée(s)." : 'Aucune modification à enregistrer.');
            rediriger("secondaire/commun/pages/matieres/liste.php?onglet=enseignants&classe_ens=$id_cl_ens");
        }

        if ($action === 'set_pp' && $id_cl_ens) {
            $matricule = (int)post('matricule_ens');
            // Le professeur principal doit enseigner dans la classe (dispenser).
            if ($matricule && !db_val("SELECT 1 FROM dispenser WHERE matricule_ens=? AND IDClasses=? AND val_annee=? LIMIT 1",
                                      [$matricule, $id_cl_ens, $val_annee])) {
                flash_set('erreur', "Le professeur principal doit être l'un des enseignants de la classe.");
                rediriger("secondaire/commun/pages/matieres/liste.php?onglet=enseignants&classe_ens=$id_cl_ens");
            }
            db_exec("DELETE FROM enseignat_principal WHERE IDClasses=? AND val_annee=?",
                    [$id_cl_ens, $val_annee]);
            if ($matricule) {
                db_exec("INSERT INTO enseignat_principal (matricule_ens,IDClasses,val_annee) VALUES (?,?,?)",
                        [$matricule, $id_cl_ens, $val_annee]);
            }
            flash_set('succes', 'Professeur principal mis à jour.');
            rediriger("secondaire/commun/pages/matieres/liste.php?onglet=enseignants&classe_ens=$id_cl_ens");
        }
    }

    if ($id_cl_ens) {
        $disciplines_ens = db_all(
            "SELECT d.id_mat, d.id_groupe, d.coef, d.ordre,
                    m.libelle AS mat_libelle,
                    g.libelle_groupe_comp AS groupe_libelle,
                    MAX(disp.matricule_ens) AS matricule_ens_aff,
                    MAX(TRIM(CONCAT(e.nom_ens, COALESCE(CONCAT(' ', e.prenom_ens),''))))
                        AS enseignant_nom
             FROM discipline d
             JOIN matiere m ON m.id = d.id_mat AND m.actif=1
             LEFT JOIN groupe g ON g.id_groupe_comp = d.id_groupe
             LEFT JOIN dispenser disp ON disp.id_mat=d.id_mat AND disp.IDClasses=d.IDClasses AND disp.val_annee=?
             LEFT JOIN enseignant e ON e.matricule_ens = disp.matricule_ens
             WHERE d.IDClasses=?
             GROUP BY d.id_mat, d.IDClasses, d.id_groupe, d.coef, d.ordre, m.libelle, g.libelle_groupe_comp" . (sec_ordre_groupes_dispo() ? ', g.ordre' : '') . "
             ORDER BY " . sec_tri_disciplines() . ", m.libelle",
            [$val_annee, $id_cl_ens]
        );
        $historique_ens  = sec_historique_affectations($id_cl_ens, $val_annee);
        $total_coeff_ens = array_sum(array_column($disciplines_ens, 'coef'));
        $nb_affectes     = count(array_filter($disciplines_ens, fn($d) => $d['matricule_ens_aff']));
        $pp = db_one(
            "SELECT e.matricule_ens, e.nom_ens, e.prenom_ens, e.id_fonction
             FROM enseignat_principal ep
             JOIN enseignant e ON e.matricule_ens = ep.matricule_ens
             WHERE ep.IDClasses=? AND ep.val_annee=?",
            [$id_cl_ens, $val_annee]
        );
        // Candidats au poste de professeur principal : les enseignants de la classe.
        $ens_classe = [];
        foreach ($disciplines_ens as $d) {
            if ($d['matricule_ens_aff']) $ens_classe[(int) $d['matricule_ens_aff']] = $d['enseignant_nom'];
        }
        asort($ens_classe);
        if ($pp && !isset($ens_classe[(int) $pp['matricule_ens']])) {
            $ens_classe[(int) $pp['matricule_ens']] = trim($pp['nom_ens'].' '.($pp['prenom_ens']??'')) . " (n'enseigne plus dans la classe)";
        }
    }
}

$titre_page = 'Matières';
require_once __DIR__ . '/../../../../noyau/layout/header.php';

// Couleurs par groupe
$groupe_colors = [
    'ENSEIGNEMENT GÉNÉRAL'       => ['bg'=>'#dbeafe','txt'=>'#1d4ed8','brd'=>'#93c5fd'],
    'ENSEIGNEMENT PROFESSIONNEL' => ['bg'=>'#dcfce7','txt'=>'#15803d','brd'=>'#86efac'],
    'AUTRES ENSEIGNEMENTS'       => ['bg'=>'#fef9c3','txt'=>'#a16207','brd'=>'#fde047'],
];
function grp_style(string $lib, string $part): string {
    global $groupe_colors;
    foreach ($groupe_colors as $k => $v) {
        if (stripos($lib, $k) !== false) return $v[$part];
    }
    return $part === 'bg' ? '#f3f4f6' : ($part === 'txt' ? '#374151' : '#d1d5db');
}
?>

<div class="page-titre">
  <h4><i class="bi bi-journal-bookmark me-1 text-primary"></i>Matières</h4>
</div>

<?= flash_html() ?>

<!-- Onglets -->
<ul class="nav nav-tabs mb-3" style="border-bottom:2px solid #e5e7eb">
  <li class="nav-item">
    <a class="nav-link <?= $onglet==='catalogue'?'active':'' ?>"
       href="<?= APP_URL ?>/secondaire/commun/pages/matieres/liste.php?onglet=catalogue">
      <i class="bi bi-journal-bookmark me-1"></i>Catalogue
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link <?= $onglet==='par_classe'?'active':'' ?>"
       href="<?= APP_URL ?>/secondaire/commun/pages/matieres/liste.php?onglet=par_classe<?= $id_cl_aff?"&classe_aff=$id_cl_aff":'' ?>">
      <i class="bi bi-diagram-3 me-1"></i>Affectation par classe
    </a>
  </li>
  <?php if (!est_technique()): ?>
  <li class="nav-item">
    <a class="nav-link <?= $onglet==='competences_trim'?'active':'' ?>"
       href="<?= APP_URL ?>/secondaire/commun/pages/matieres/liste.php?onglet=competences_trim<?= $f_niveau_comp?"&niveau_comp=".urlencode($f_niveau_comp):'' ?><?= $f_trim_comp?"&trim_comp=$f_trim_comp":'' ?>">
      <i class="bi bi-list-stars me-1"></i>Compétences par trimestre
    </a>
  </li>
  <?php endif; ?>
  <li class="nav-item">
    <a class="nav-link <?= $onglet==='enseignants'?'active':'' ?>"
       href="<?= APP_URL ?>/secondaire/commun/pages/matieres/liste.php?onglet=enseignants<?= $id_cl_ens?"&classe_ens=$id_cl_ens":'' ?>">
      <i class="bi bi-person-badge me-1"></i>Affectation enseignants
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link <?= $onglet==='traductions'?'active':'' ?>"
       href="<?= APP_URL ?>/secondaire/commun/pages/matieres/liste.php?onglet=traductions">
      <i class="bi bi-translate me-1"></i>Traductions
    </a>
  </li>
</ul>

<script>
// Recharge en AJAX le contenu d'un conteneur (identifié par containerId) au
// changement d'un <select> de filtre, au lieu de soumettre le formulaire et
// recharger toute la page. Le fragment ciblé est extrait de la même page
// re-render côté serveur avec les nouveaux paramètres GET (pas d'endpoint
// séparé à maintenir) ; repli sur une navigation normale en cas d'échec.
async function ajaxSelectReload(selectEl, containerId) {
    var form      = selectEl.form;
    var params    = new URLSearchParams(new FormData(form));
    var url       = window.location.pathname + '?' + params.toString();
    var container = document.getElementById(containerId);
    if (!container) { form.submit(); return; }
    var prevOpacity = container.style.opacity;
    container.style.opacity = '.5';
    try {
        var res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        var html  = await res.text();
        var doc   = new DOMParser().parseFromString(html, 'text/html');
        var fresh = doc.getElementById(containerId);
        if (!fresh) { window.location.href = url; return; }
        container.innerHTML = fresh.innerHTML;
        history.replaceState(null, '', url);
    } catch (e) {
        window.location.href = url;
    } finally {
        container.style.opacity = prevOpacity;
    }
}
</script>

<?php if ($onglet === 'catalogue'): ?>
<!-- ══════════════════════════════════════════════════
     ONGLET 1 — Catalogue global
══════════════════════════════════════════════════ -->
<div class="card mb-2">
  <div class="card-body py-2">
    <div class="section-titre mb-2"><i class="bi bi-plus me-1"></i>Ajouter / modifier une matière</div>
    <form method="post" class="row g-2 align-items-end" id="form-mat">
      <?= csrf_champ() ?>
      <input type="hidden" name="action" value="save_mat">
      <input type="hidden" name="mat_id" id="f_id" value="0">
      <div class="col-md-3">
        <label class="form-label">Libellé (FR) *</label>
        <input type="text" name="libelle" id="f_lib" class="form-control" required placeholder="ex: Mathématiques">
      </div>
      <div class="col-md-3">
        <label class="form-label">Libellé (EN)</label>
        <input type="text" name="libelle_en" id="f_lib_en" class="form-control" placeholder="ex: Mathematics">
      </div>
      <div class="col-md-2">
        <label class="form-label">Code</label>
        <input type="text" name="code" id="f_code" class="form-control" placeholder="MATH">
      </div>
      <div class="col-md-2">
        <label class="form-label">Section</label>
        <select name="libelle_section" id="f_section" class="form-select">
          <option value="">—</option>
          <?php foreach ($sections_dispo as $s): ?>
            <option value="<?= h($s['libelle_section']) ?>"><?= h($s['libelle_section']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-1">
        <label class="form-label" title="Rang de la matière au bulletin, proposé par défaut quand on l'affecte à une classe (modifiable ensuite classe par classe)">Ordre <i class="bi bi-question-circle text-muted" style="font-size:.7rem"></i></label>
        <input type="number" name="ordre" id="f_ordre" class="form-control" value="1" min="1" max="30" title="Rang au bulletin proposé par défaut lors de l'affectation à une classe">
      </div>
      <div class="col-md-1 form-check ms-1 mb-1">
        <input type="checkbox" name="actif" id="f_actif" class="form-check-input" value="1" checked>
        <label class="form-check-label" for="f_actif" style="font-size:.78rem">Actif</label>
      </div>
      <div class="col-auto d-flex gap-1 align-self-end">
        <button class="btn btn-primary btn-sm">
          <i class="bi bi-check-lg me-1"></i><span id="btn-label">Ajouter</span>
        </button>
        <button type="button" class="btn btn-light btn-sm d-none" id="btn-annuler" onclick="reinitForm()">
          <i class="bi bi-x-lg"></i>
        </button>
      </div>
    </form>
  </div>
</div>

<div class="card mb-2">
  <div class="card-body py-2">
    <form method="get" class="d-flex gap-2 align-items-center">
      <input type="hidden" name="onglet" value="catalogue">
      <input type="text" name="q" class="form-control form-control-sm" style="max-width:300px"
             placeholder="Rechercher..." value="<?= h($q) ?>">
      <button class="btn btn-outline-secondary btn-sm"><i class="bi bi-search"></i></button>
      <?php if ($q): ?>
        <a href="?onglet=catalogue" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
      <?php endif; ?>
      <span class="text-muted ms-auto" style="font-size:.78rem;white-space:nowrap">
        <?= $total ?> matière(s)
      </span>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-abz table-hover mb-0">
      <thead>
        <tr>
          <th style="width:44px">N°</th>
          <th style="width:70px">Code</th>
          <th>Libellé (FR)</th>
          <th>Libellé (EN)</th>
          <th style="width:70px" class="text-center">Section</th>
          <th style="width:60px" class="text-center">Ordre</th>
          <th style="width:80px" class="text-center">Statut</th>
          <th class="text-end" style="width:110px">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($matieres)): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">Aucune matière trouvée.</td></tr>
        <?php else: $num = $offset + 1; foreach ($matieres as $m): $inactif = !$m['actif']; ?>
          <tr style="<?= $inactif ? 'opacity:.55' : '' ?>">
            <td class="text-muted"><?= $num++ ?></td>
            <td><?= $m['code'] ? '<span class="badge-code">'.h($m['code']).'</span>' : '—' ?></td>
            <td class="fw-semibold"><?= h($m['libelle']) ?></td>
            <td style="color:#6b7280;font-size:.8rem"><?= h($m['libelle_en'] ?? '') ?: '—' ?></td>
            <td class="text-center">
              <?php if ($m['libelle_section']): ?>
                <span class="badge" style="background:<?= $m['libelle_section']==='An'?'#ede9fe':'#dbeafe' ?>;color:<?= $m['libelle_section']==='An'?'#5b21b6':'#1e40af' ?>;font-size:.68rem">
                  <?= h($m['libelle_section']) ?>
                </span>
              <?php else: ?>—<?php endif; ?>
            </td>
            <td class="text-center text-muted"><?= $m['ordre'] ?></td>
            <td class="text-center">
              <form method="post" style="display:inline">
                <?= csrf_champ() ?>
                <input type="hidden" name="action" value="toggle_actif_mat">
                <input type="hidden" name="mat_id" value="<?= $m['id'] ?>">
                <button type="submit" class="btn btn-sm" style="padding:1px 8px;font-size:.68rem;border:none;background:<?= $inactif?'#fee2e2':'#dcfce7' ?>;color:<?= $inactif?'#991b1b':'#15803d' ?>"
                        title="<?= $inactif ? 'Réactiver' : 'Désactiver' ?>">
                  <?= $inactif ? 'Inactif' : 'Actif' ?>
                </button>
              </form>
            </td>
            <td class="text-end">
              <button class="btn btn-sm btn-light" style="padding:3px 7px" title="Modifier"
                      onclick="editerMat(<?= $m['id'] ?>,<?= h(json_encode($m['libelle'])) ?>,<?= h(json_encode($m['libelle_en']??'')) ?>,<?= h(json_encode($m['code']??'')) ?>,<?= (int)$m['ordre'] ?>,<?= h(json_encode($m['libelle_section']??'')) ?>,<?= (int)$m['actif'] ?>)">
                <i class="bi bi-pencil" style="font-size:.78rem"></i>
              </button>
              <a href="<?= APP_URL ?>/secondaire/commun/pages/matieres/supprimer.php?id=<?= $m['id'] ?>&csrf=<?= csrf_generer() ?>"
                 class="btn btn-sm btn-light text-danger" style="padding:3px 7px"
                 onclick="return confirm('Supprimer « <?= h(addslashes($m['libelle'])) ?> » ?')">
                <i class="bi bi-trash" style="font-size:.78rem"></i>
              </a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php if ($total_pages > 1): ?>
  <div class="mt-2"><?= pagination_html($page, $total_pages, APP_URL.'/secondaire/commun/pages/matieres/liste.php?onglet=catalogue'.($q?'&q='.urlencode($q):'')) ?></div>
<?php endif; ?>

<script>
function editerMat(id, lib, libEn, code, ordre, section, actif) {
    document.getElementById('f_id').value      = id;
    document.getElementById('f_lib').value     = lib;
    document.getElementById('f_lib_en').value  = libEn;
    document.getElementById('f_code').value    = code;
    document.getElementById('f_ordre').value   = ordre;
    document.getElementById('f_section').value = section;
    document.getElementById('f_actif').checked = !!actif;
    document.getElementById('btn-label').textContent = 'Enregistrer';
    document.getElementById('btn-annuler').classList.remove('d-none');
    document.getElementById('f_lib').focus();
    window.scrollTo({top: 0, behavior: 'smooth'});
}
function reinitForm() {
    document.getElementById('form-mat').reset();
    document.getElementById('f_id').value = '0';
    document.getElementById('f_actif').checked = true;
    document.getElementById('btn-label').textContent = 'Ajouter';
    document.getElementById('btn-annuler').classList.add('d-none');
}
</script>

<?php elseif ($onglet === 'par_classe'): ?>
<!-- ══════════════════════════════════════════════════
     ONGLET 2 — Affectation par classe
══════════════════════════════════════════════════ -->
<script>
// Script placé HORS de #par-classe-dynamic (30/11/2026) : ce bloc est
// reconstruit par ajaxSelectReload() (innerHTML) à chaque changement de
// niveau/classe, ce qui n'exécute pas les <script> qu'il contient. Quand on
// arrivait sur l'onglet SANS classe puis qu'on en choisissait une, les
// fonctions Modifier/Retirer n'existaient donc jamais : clic sans effet
// (« parfois la fenêtre n'apparaît pas »). Ici, exécuté une seule fois, avec
// délégation sur document : survit à tous les rechargements.
(function () {
    // Modale de la zone courante : déplacée sous <body> avant affichage (le
    // fond assombri de Bootstrap y est ajouté ; une modale restée dans un
    // conteneur à contexte d'empilement peut s'afficher SOUS ce fond, donc
    // invisible/inerte). L'ancienne copie déplacée est retirée à chaque
    // rechargement de la zone pour ne jamais avoir deux id identiques.
    function modaleZone(id) {
        var zone = document.querySelector('#par-classe-dynamic #' + id);
        if (zone) {
            document.querySelectorAll('body > #' + id).forEach(function (ancien) {
                var inst = bootstrap.Modal.getInstance(ancien);
                if (inst) inst.dispose();
                ancien.remove();
            });
            document.body.appendChild(zone);
            return zone;
        }
        return document.querySelector('body > #' + id);
    }
    function champ(modal, nom) { return modal.querySelector('[data-champ="' + nom + '"]'); }

    document.addEventListener('click', function (e) {
        var b = e.target.closest('.btn-edit-disc, .btn-del-disc');
        if (!b) return;
        var edit = b.classList.contains('btn-edit-disc');
        var m = modaleZone(edit ? 'modalEditDisc' : 'modalDelDisc');
        if (!m) return;
        champ(m, 'id_mat').value    = b.dataset.mat;
        champ(m, 'id_groupe').value = b.dataset.groupe;
        champ(m, 'nom').textContent = b.dataset.nom;
        if (edit) {
            champ(m, 'coef').value   = b.dataset.coef;
            champ(m, 'ordre').value  = b.dataset.ordre;
            var sg = champ(m, 'groupe');
            sg.value = b.dataset.groupe;
            // Groupe actuel non valable pour la classe : absent de la liste -> « — Choisir — », à corriger.
            if (sg.value !== b.dataset.groupe) sg.value = '';
            sg.classList.toggle('is-invalid', !sg.value);
        } else {
            champ(m, 'groupe_nom').textContent = b.dataset.groupeNom ? '(' + b.dataset.groupeNom + ')' : '';
        }
        bootstrap.Modal.getOrCreateInstance(m).show();
    });

    // Filtre rapide + compteur de sélection (panneau « Ajouter »)
    document.addEventListener('input', function (e) {
        if (e.target.id !== 'filtre-mat') return;
        var q = e.target.value.toLowerCase();
        document.querySelectorAll('.mat-row').forEach(function (row) {
            row.style.display = (row.dataset.lib || '').includes(q) ? '' : 'none';
        });
    });
    function majCount() {
        var n  = document.querySelectorAll('.mat-cb:checked').length;
        var el = document.getElementById('sel-count');
        if (el) el.textContent = n + ' sélectionnée(s)';
    }
    // Ligne cochée : coef / ordre / groupe activés et requis ; décochée :
    // désactivés (donc non envoyés) et remis en état neutre.
    function majLigne(cb) {
        var row = cb.closest('.mat-row');
        if (!row) return;
        row.querySelectorAll('.mat-champ').forEach(function (s) {
            s.disabled = !cb.checked;
            s.required = cb.checked;
            s.classList.remove('is-invalid');
        });
        row.style.background = cb.checked ? '#eef2ff' : '#fff';
    }
    document.addEventListener('change', function (e) {
        if (e.target.id === 'chk-all') {
            document.querySelectorAll('.mat-cb').forEach(function (cb) { cb.checked = e.target.checked; majLigne(cb); });
            majCount();
        } else if (e.target.classList.contains('mat-cb')) {
            majLigne(e.target);
            majCount();
            if (e.target.checked) {   // place le curseur sur le premier champ à renseigner
                var vide = Array.prototype.find.call(e.target.closest('.mat-row').querySelectorAll('.mat-champ'), function (s) { return !s.value; });
                if (vide) vide.focus();
            }
        } else if (e.target.classList.contains('mat-champ') && e.target.value) {
            e.target.classList.remove('is-invalid');
        }
    });

    // Contrôle avant envoi (le formulaire est en novalidate : une ligne
    // masquée par le filtre rapide ferait échouer la validation native sans
    // message visible). Le serveur revérifie de toute façon.
    document.addEventListener('submit', function (e) {
        if (e.target.id !== 'form-disc') return;
        var cochees = document.querySelectorAll('#form-disc .mat-cb:checked');
        var msg = document.getElementById('add-erreur');
        var manquants = [];
        cochees.forEach(function (cb) {
            var row = cb.closest('.mat-row');
            var ko = false;
            row.querySelectorAll('.mat-champ').forEach(function (s) {
                if (!s.value) { s.classList.add('is-invalid'); ko = true; }
            });
            if (ko) manquants.push(row);
        });
        var texte = '';
        if (!cochees.length) texte = 'Cochez au moins une matière.';
        else if (manquants.length) texte = manquants.length + ' matière(s) sans coefficient, ordre ou groupe : complétez les cases en rouge.';
        if (texte) {
            e.preventDefault();
            e.stopImmediatePropagation();
            if (msg) { msg.textContent = texte; msg.classList.remove('d-none'); }
            if (manquants.length) {
                var f = document.getElementById('filtre-mat');
                if (f && f.value) { f.value = ''; document.querySelectorAll('.mat-row').forEach(function (r) { r.style.display = ''; }); }
                manquants[0].scrollIntoView({ block: 'center', behavior: 'smooth' });
                var champ = manquants[0].querySelector('.mat-champ.is-invalid');
                if (champ) champ.focus({ preventScroll: true });
            }
        } else if (msg) {
            msg.classList.add('d-none');
        }
    }, true);
})();
</script>
<div id="par-classe-dynamic">
<?php
  // Sélection en cascade niveau → classe : le niveau détermine la section
  // (Fr/An) qui sert ensuite à filtrer les groupes de compétence proposables
  // ci-dessous.
  $classes_niveau = $niveau_aff
      ? array_values(array_filter($classes, fn($c) => $c['code_niveau'] === $niveau_aff))
      : $classes;
?>
<!-- Sélecteur niveau → classe -->
<div class="card mb-3" style="border:none;box-shadow:none;background:transparent">
  <div class="card-body py-0 px-0">
    <form method="get" class="d-flex align-items-center gap-3 flex-wrap">
      <input type="hidden" name="onglet" value="par_classe">
      <div style="min-width:220px">
        <select name="niveau_aff" id="sel-niveau-aff" class="form-select form-select-sm"
                onchange="document.getElementById('sel-classe-aff').value='';ajaxSelectReload(this,'par-classe-dynamic')">
          <option value="">— Sélectionner un niveau —</option>
          <?php foreach ($niveaux as $n): ?>
            <option value="<?= h($n['code_niveau']) ?>" <?= $niveau_aff === $n['code_niveau'] ? 'selected' : '' ?>>
              <?= h($n['libelle_niv']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="min-width:240px;max-width:360px;flex:1">
        <select name="classe_aff" id="sel-classe-aff" class="form-select form-select-sm"
                onchange="ajaxSelectReload(this,'par-classe-dynamic')">
          <option value="">— Sélectionner une classe —</option>
          <?php foreach ($classes_niveau as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $id_cl_aff==$c['id']?'selected':''?>>
              <?= h($c['designation']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($id_cl_aff && $classe_info): ?>
        <div class="d-flex gap-2 align-items-center">
          <span style="background:#eef2ff;color:#3730a3;padding:3px 10px;border-radius:8px;font-size:.72rem;font-weight:600">
            <i class="bi bi-building me-1"></i>Section <?= h($classe_info['libelle_section'] ?? '—') ?>
          </span>
          <span style="background:#f0fdf4;color:#166534;padding:3px 10px;border-radius:8px;font-size:.72rem;font-weight:600">
            <i class="bi bi-layers me-1"></i><?= count($disciplines) ?> matière(s) · Σ coef <?= $total_coeff ?>
          </span>
        </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<?php if (!$id_cl_aff): ?>
  <div class="text-center text-muted py-5">
    <i class="bi bi-cursor" style="font-size:2.5rem;display:block;opacity:.15;margin-bottom:.5rem"></i>
    Sélectionnez une classe pour gérer ses matières.
  </div>

<?php else:
  $nom_classe = h($classe_info['designation'] ?? '');
  $section    = $classe_info['libelle_section'] ?? '';
?>

<div class="row g-2" style="align-items:flex-start">

  <!-- ══ Panneau gauche : Ajouter ══ -->
  <?php
    // Seules les matières de la section (Fr/An) du niveau de la classe
    // choisie sont proposables ici — une matière Fr ne doit pas apparaître
    // pour une classe anglophone et inversement.
    $all_matieres_section = array_values(array_filter(
        $all_matieres, fn($m) => ($m['libelle_section'] ?? '') === $section
    ));
  ?>
  <div class="col-xl-6 col-lg-6">
    <div class="card h-100" style="border:1px solid #c7d2fe;overflow:hidden">
      <div class="card-header py-2 px-3 d-flex align-items-center gap-2"
           style="background:linear-gradient(135deg,#eef2ff,#e0e7ff);border-bottom:1px solid #c7d2fe">
        <i class="bi bi-plus-circle-fill" style="color:#4338ca;font-size:.95rem"></i>
        <span class="fw-bold" style="font-size:.8rem;color:#312e81">Ajouter des matières</span>
        <span class="ms-auto badge" style="background:#c7d2fe;color:#3730a3;font-size:.65rem">
          <?= count($all_matieres_section) ?> disponibles
        </span>
      </div>
      <div class="card-body p-0">
        <form method="post" id="form-disc" novalidate>
          <?= csrf_champ() ?>
          <input type="hidden" name="action" value="add_disc">

          <!-- Filtre rapide -->
          <div class="px-2 pt-2 pb-1" style="background:#f8faff;border-bottom:1px solid #e5e7eb">
            <div class="d-flex align-items-center gap-1" style="background:#fff;border:1px solid #dde3f0;border-radius:7px;padding:3px 8px">
              <i class="bi bi-search" style="color:#9ca3af;font-size:.72rem"></i>
              <input type="text" id="filtre-mat" class="form-control form-control-sm border-0 p-0 shadow-none"
                     style="font-size:.78rem" placeholder="Filtrer les matières...">
            </div>
          </div>

          <?php
            // Groupe par matière, obligatoire (30/11/2026) : liste limitée aux
            // groupes de la classe (sec_groupes_classe : section + cycle). Un
            // seul groupe possible (ex. 1er cycle APC) -> présélectionné.
            $grp_unique = count($groupes_filtre) === 1 ? (int) $groupes_filtre[0]['id_groupe_comp'] : 0;
            $est_2nd    = sec_classe_est_2nd_cycle($id_cl_aff);
            $grille_add = 'display:grid;grid-template-columns:20px minmax(0,1fr) 54px 54px 124px;gap:4px;';
          ?>
          <div class="px-2 py-1" style="font-size:.68rem;color:#4338ca;background:#f5f7ff;border-bottom:1px solid #e5e7eb">
            <i class="bi bi-info-circle me-1"></i>Cochez une matière puis renseignez son <strong>coefficient</strong>,
            son <strong>ordre</strong> et son <strong>groupe</strong> (obligatoires).
            <?= $est_2nd ? 'Classe du 2nd cycle : groupes ' : 'Groupes de la classe : ' ?>
            <strong><?= h(implode(' / ', array_column($groupes_filtre, 'libelle_groupe_comp'))) ?></strong>.
          </div>

          <!-- En-têtes colonnes -->
          <div style="<?= $grille_add ?>
                      padding:4px 8px;font-size:.62rem;font-weight:700;color:#6b7280;
                      background:#f8faff;border-bottom:1px solid #e9ecef;text-transform:uppercase;letter-spacing:.04em">
            <div></div>
            <div>Matière</div>
            <div class="text-center">Coef <span class="text-danger">*</span></div>
            <div class="text-center">Ordre <span class="text-danger">*</span></div>
            <div class="text-center">Groupe <span class="text-danger">*</span></div>
          </div>

          <div style="max-height:420px;overflow-y:auto" id="liste-mat-add">
            <?php foreach ($all_matieres_section as $m):
              $deja = in_array($m['id'], $assigned_ids);
            ?>
            <div class="mat-row" data-lib="<?= strtolower(h($m['libelle'])) ?>"
                 style="<?= $grille_add ?>
                        align-items:center;padding:4px 8px;border-bottom:1px solid #f3f4f6;
                        background:<?= $deja?'#f8fffe':'#fff' ?>">
              <div style="text-align:center">
                <?php if ($deja): ?>
                  <i class="bi bi-check-circle-fill" style="color:#10b981;font-size:.78rem"></i>
                <?php else: ?>
                  <input type="checkbox" name="mats[]" value="<?= $m['id'] ?>"
                         class="form-check-input mat-cb" style="width:13px;height:13px;margin:0;cursor:pointer">
                <?php endif; ?>
              </div>
              <div style="font-size:.75rem;font-weight:<?= $deja?'400':'500' ?>;
                          color:<?= $deja?'#9ca3af':'#111827' ?>;
                          white-space:nowrap;overflow:hidden;text-overflow:ellipsis"
                   title="<?= h($m['libelle']) ?>">
                <?= h($m['libelle']) ?>
              </div>
              <?php if (!$deja): ?>
              <?php // Champs désactivés tant que la matière n'est pas cochée (non envoyés) ; requis une fois cochée. ?>
              <div>
                <select name="coef[<?= $m['id'] ?>]" class="form-select form-select-sm text-center mat-champ" disabled
                        style="font-size:.78rem;padding:3px 4px">
                  <option value="">—</option>
                  <?php for ($c=1;$c<=10;$c++): ?><option value="<?= $c ?>"><?= $c ?></option><?php endfor; ?>
                </select>
              </div>
              <div>
                <select name="ordre[<?= $m['id'] ?>]" class="form-select form-select-sm text-center mat-champ" disabled
                        style="font-size:.78rem;padding:3px 4px">
                  <option value="">—</option>
                  <?php // Ordre du catalogue proposé par défaut (08/11/2026) — rang au bulletin
                        $o_def = max(1, min(30, (int) ($m['ordre'] ?? 1)));
                        for ($o=1;$o<=30;$o++): ?><option value="<?= $o ?>"<?= $o === $o_def ? ' selected' : '' ?>><?= $o ?></option><?php endfor; ?>
                </select>
              </div>
              <div>
                <select name="groupe[<?= $m['id'] ?>]" class="form-select form-select-sm mat-champ" disabled
                        style="font-size:.72rem;padding:3px 4px" title="Groupe de la matière">
                  <option value="">— Groupe —</option>
                  <?php foreach ($groupes_filtre as $g): ?>
                    <option value="<?= (int) $g['id_groupe_comp'] ?>"<?= $grp_unique === (int) $g['id_groupe_comp'] ? ' selected' : '' ?>>
                      <?= h($g['libelle_groupe_comp']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <?php else: ?>
              <div style="color:#10b981;font-size:.65rem;text-align:center;grid-column:3/6">
                <i class="bi bi-check2-all"></i> affectée
              </div>
              <?php endif; ?>
            </div>
            <?php endforeach; ?>
          </div>

          <div id="add-erreur" class="d-none px-2 py-1" style="font-size:.72rem;color:#991b1b;background:#fef2f2;border-top:1px solid #fecaca"></div>
          <div class="d-flex align-items-center gap-2 px-2 py-2 border-top flex-wrap" style="background:#f8faff">
            <button type="submit" class="btn btn-primary btn-sm px-3">
              <i class="bi bi-save me-1"></i>Affecter
            </button>
            <label style="display:flex;align-items:center;gap:4px;font-size:.72rem;cursor:pointer;margin:0;color:#374151">
              <input type="checkbox" id="chk-all" class="form-check-input" style="width:13px;height:13px;margin:0">
              Tout
            </label>
            <span id="sel-count" class="text-muted ms-auto" style="font-size:.7rem">0 sél.</span>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- ══ Panneau droit : Matières affectées ══ -->
  <div class="col-xl-6 col-lg-6">
    <div class="card h-100" style="border:1px solid #c7d2fe;overflow:hidden">
      <div class="card-header py-2 px-3 d-flex align-items-center gap-2"
           style="background:linear-gradient(135deg,#eef2ff,#e0e7ff);border-bottom:1px solid #c7d2fe">
        <i class="bi bi-journal-check" style="color:#4338ca;font-size:.95rem"></i>
        <span class="fw-bold" style="font-size:.8rem;color:#312e81">
          Matières &mdash; <?= $nom_classe ?>
        </span>
        <span class="ms-auto badge" style="background:#c7d2fe;color:#3730a3;font-size:.65rem">
          <?= count($disciplines) ?> mat. &nbsp;|&nbsp; Σ coef <strong><?= $total_coeff ?></strong>
        </span>
      </div>
      <div class="card-body p-0">
        <?php if (empty($disciplines)): ?>
          <div class="text-center text-muted py-5" style="font-size:.82rem">
            <i class="bi bi-inbox" style="font-size:2.2rem;display:block;opacity:.15;margin-bottom:.4rem"></i>
            Aucune matière affectée à cette classe.
          </div>
        <?php else: ?>
        <div style="max-height:520px;overflow-y:auto">
          <table style="width:100%;border-collapse:collapse;border:1px solid #e5e7eb">
            <thead>
              <tr style="position:sticky;top:0;z-index:2;background:#f8faff;border-bottom:1px solid #e9ecef">
                <th style="width:24px;padding:5px 4px 5px 12px;border-right:1px solid #e5e7eb"></th>
                <th style="padding:5px 6px;width:184px;text-align:left;font-size:.62rem;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.04em;border-right:1px solid #e5e7eb">
                  Matière
                </th>
                <th style="width:10px;padding:5px 2px;text-align:center;font-size:.62rem;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.04em;border-right:1px solid #e5e7eb">
                  Coef
                </th>
                <th style="width:6px;padding:5px 2px;text-align:center;font-size:.62rem;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.04em;border-right:1px solid #e5e7eb">
                  Ordre
                </th>
                <th style="width:25px;padding:5px 0;text-align:center;font-size:.62rem;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.04em">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody>
              <?php
                // Regroupement par groupe de matières (1er / 2e / 3e GROUPE au 2nd
                // cycle) — 30/11/2026 : en-tête de groupe avec nombre de matières
                // et Σ coef du groupe, sous-total en fin de groupe. $disciplines
                // est déjà trié par groupe (sec_tri_disciplines()).
                $stats_grp = [];
                foreach ($disciplines as $d) {
                    $k = (int) $d['id_groupe'];
                    $stats_grp[$k]['nb']   = ($stats_grp[$k]['nb'] ?? 0) + 1;
                    $stats_grp[$k]['coef'] = ($stats_grp[$k]['coef'] ?? 0) + (int) $d['coef'];
                }
                $grp_prec = null; $n_grp = 0;
                foreach ($disciplines as $i => $d):
                  $grp = (int) $d['id_groupe'];
                  $dernier_du_groupe = !isset($disciplines[$i + 1]) || (int) $disciplines[$i + 1]['id_groupe'] !== $grp;
              ?>
              <?php if ($grp !== $grp_prec): $grp_prec = $grp; $n_grp++; ?>
              <tr class="grp-row" style="background:#e0e7ff;border-top:<?= $n_grp > 1 ? '3px solid #c7d2fe' : '0' ?>;border-bottom:1px solid #a5b4fc">
                <td colspan="5" style="padding:6px 12px">
                  <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span style="font-size:.74rem;font-weight:800;color:#312e81;text-transform:uppercase;letter-spacing:.05em">
                      <i class="bi bi-collection-fill me-1"></i><?= h($d['groupe_libelle'] ?? 'Sans groupe') ?>
                    </span>
                    <?php if (!in_array($grp, $ids_groupes_ok, true)): ?>
                      <span class="badge bg-warning text-dark" style="font-size:.6rem" title="Ce groupe ne correspond pas au cycle de la classe : modifiez ces matières (crayon) pour choisir un bon groupe.">
                        <i class="bi bi-exclamation-triangle me-1"></i>groupe non valable pour cette classe
                      </span>
                    <?php endif; ?>
                    <span class="ms-auto badge" style="background:#fff;color:#3730a3;border:1px solid #a5b4fc;font-size:.62rem">
                      <?= $stats_grp[$grp]['nb'] ?> matière(s) · Σ coef <?= $stats_grp[$grp]['coef'] ?>
                    </span>
                  </div>
                </td>
              </tr>
              <?php endif; ?>
              <tr class="disc-row" style="border-bottom:1px solid #e5e7eb"
                  onmouseover="this.style.background='#f8faff'" onmouseout="this.style.background=''">
                <td style="width:24px;padding:5px 4px 5px 12px;color:#d1d5db;font-size:.7rem;text-align:right;white-space:nowrap;border-right:1px solid #e5e7eb">
                  <?= $i+1 ?>
                </td>
                <td style="padding:5px 6px;font-size:.8rem;font-weight:600;color:#111827;max-width:184px;width:184px;border-right:1px solid #e5e7eb">
                  <div style="white-space:normal;word-break:break-word" title="<?= h($d['mat_libelle']) ?>">
                    <?= h($d['mat_libelle']) ?>
                    <?php foreach ($series_mat[(int) $d['id_mat']] ?? [] as $sid): ?>
                      <span class="badge" style="background:#fde68a;color:#78350f;font-size:.6rem" title="Réservée à cette série"><?= h($series_classe[$sid]['libelle'] ?? '?') ?></span>
                    <?php endforeach; ?>
                  </div>
                </td>
                <td style="width:10px;padding:5px 2px;text-align:center;border-right:1px solid #e5e7eb">
                  <span style="display:inline-block;min-width:10px;padding:1px 2px;border-radius:6px;
                               background:#dbeafe;color:#1e40af;font-size:.66rem;font-weight:700">
                    <?= $d['coef'] ?>
                  </span>
                </td>
                <td style="width:6px;padding:5px 2px;text-align:center;color:#9ca3af;font-size:.64rem;border-right:1px solid #e5e7eb">
                  <?= (int)$d['ordre'] ?>
                </td>
                <td style="width:25px;padding:4px 0;text-align:center;white-space:nowrap">
                  <?php // data-* + délégation (script hors de #par-classe-dynamic) : marche aussi après un rechargement AJAX ?>
                  <button type="button" class="btn btn-sm btn-light btn-edit-disc" style="padding:3px 5px;margin-right:20px"
                          title="Modifier"
                          data-mat="<?= (int) $d['id_mat'] ?>" data-groupe="<?= (int) $d['id_groupe'] ?>"
                          data-coef="<?= (int) $d['coef'] ?>" data-ordre="<?= (int) $d['ordre'] ?>" data-nom="<?= h($d['mat_libelle']) ?>">
                    <i class="bi bi-pencil" style="font-size:.7rem;color:#2563eb"></i>
                  </button>
                  <button type="button" class="btn btn-sm btn-light text-danger btn-del-disc" style="padding:3px 5px"
                          title="Retirer"
                          data-mat="<?= (int) $d['id_mat'] ?>" data-groupe="<?= (int) $d['id_groupe'] ?>"
                          data-nom="<?= h($d['mat_libelle']) ?>" data-groupe-nom="<?= h($d['groupe_libelle'] ?? '') ?>">
                    <i class="bi bi-trash" style="font-size:.7rem"></i>
                  </button>
                </td>
              </tr>
              <?php if ($dernier_du_groupe && count($stats_grp) > 1): ?>
              <tr style="background:#f8faff;border-bottom:1px solid #e5e7eb">
                <td></td>
                <td style="padding:3px 6px;font-size:.66rem;font-weight:700;color:#6b7280;text-align:right;border-right:1px solid #e5e7eb">
                  Sous-total <?= h($d['groupe_libelle'] ?? '') ?>
                </td>
                <td style="padding:3px 2px;text-align:center;border-right:1px solid #e5e7eb">
                  <span style="display:inline-block;padding:1px 5px;border-radius:6px;background:#c7d2fe;color:#312e81;font-size:.66rem;font-weight:800">
                    <?= $stats_grp[$grp]['coef'] ?>
                  </span>
                </td>
                <td colspan="2"></td>
              </tr>
              <?php endif; ?>
              <?php endforeach; ?>
            </tbody>
          </table>

          <!-- Pied total -->
          <div style="display:flex;align-items:center;justify-content:flex-end;gap:8px;
                      padding:6px 12px;background:#eef2ff;border-top:2px solid #c7d2fe;
                      position:sticky;bottom:0">
            <span style="font-size:.72rem;color:#374151;font-weight:600;text-transform:uppercase;letter-spacing:.04em">
              Total coefficients
            </span>
            <span style="background:#3730a3;color:#fff;padding:2px 12px;border-radius:10px;font-size:.88rem;font-weight:700">
              <?= $total_coeff ?>
            </span>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div><!-- /row -->

<?php if (sec_ordre_groupes_dispo() && $groupes_filtre && $disciplines): ?>
<!-- ══ Ordre des groupes (12/11/2026) : 1 en haut, sur les listes ET les bulletins ══ -->
<div class="card mt-3" style="border:1px solid #c7d2fe;overflow:hidden">
  <div class="card-header py-2 px-3 d-flex align-items-center gap-2" style="background:#eef2ff;border-bottom:1px solid #c7d2fe">
    <i class="bi bi-sort-numeric-down" style="color:#3730a3;font-size:.95rem"></i>
    <span class="fw-bold" style="font-size:.8rem;color:#3730a3">Ordre des groupes au bulletin</span>
    <span class="text-muted ms-2" style="font-size:.72rem">1 = en haut. L'ordre des matières (colonne « Ordre ») se règle avec <i class="bi bi-pencil"></i> ; il est numéroté 1, 2, 3… dans toute la classe.</span>
  </div>
  <div class="card-body py-2 px-3">
    <form method="post" class="d-flex align-items-end gap-3 flex-wrap">
      <?= csrf_champ() ?>
      <input type="hidden" name="action" value="ordre_groupes">
      <?php foreach ($groupes_filtre as $k => $g): ?>
        <div>
          <label class="form-label mb-1" style="font-size:.72rem;font-weight:600"><?= h($g['libelle_groupe_comp']) ?></label>
          <select name="ordre_groupe[<?= (int) $g['id_groupe_comp'] ?>]" class="form-select form-select-sm text-center" style="width:80px">
            <?php for ($o = 1; $o <= count($groupes_filtre); $o++): ?>
              <option value="<?= $o ?>" <?= $o === $k + 1 ? 'selected' : '' ?>><?= $o ?></option>
            <?php endfor; ?>
          </select>
        </div>
      <?php endforeach; ?>
      <button class="btn btn-primary btn-sm"><i class="bi bi-check-lg me-1"></i>Enregistrer l'ordre</button>
    </form>
    <div class="text-muted mt-1" style="font-size:.7rem">S'applique à toutes les classes de la section <?= h($section ?: '') ?>.</div>
  </div>
</div>
<?php endif; ?>

<?php if ($series_dispo && $disciplines): ?>
<!-- ══ Classe mixte : matières par série / LV2 ══ -->
<div class="card mt-3" style="border:1px solid #fde68a;overflow:hidden">
  <div class="card-header py-2 px-3 d-flex align-items-center gap-2 flex-wrap"
       style="background:linear-gradient(135deg,#fffbeb,#fef3c7);border-bottom:1px solid #fde68a">
    <i class="bi bi-diagram-3-fill" style="color:#b45309;font-size:.95rem"></i>
    <span class="fw-bold" style="font-size:.8rem;color:#78350f">Classe mixte — matières par série / LV2</span>
    <?php foreach ($series_classe as $sr): ?>
      <span class="badge" style="background:#fde68a;color:#78350f;font-size:.65rem"><?= h($sr['libelle']) ?> : <?= $sr['nb'] ?></span>
    <?php endforeach; ?>
    <?php if ($nb_sans_serie): ?>
      <span class="badge bg-danger" style="font-size:.65rem">Sans série : <?= $nb_sans_serie ?></span>
    <?php endif; ?>
  </div>
  <div class="card-body py-2 px-3">
    <?php if (count($series_classe) < 2 && !$series_mat): ?>
      <div class="text-muted" style="font-size:.78rem">
        <i class="bi bi-info-circle me-1"></i>Une seule série (ou aucune) parmi les élèves de cette classe : toutes les matières
        sont suivies par tous. Pour une classe qui regroupe plusieurs séries (ex. ALL / ESP / ITA), attribuez d'abord la série
        de chaque élève depuis la <a href="<?= APP_URL ?>/secondaire/commun/pages/eleves/liste.php?classe=<?= $id_cl_aff ?>">liste des élèves</a>
        (sélection → affecter une série).
      </div>
    <?php else: ?>
      <p class="text-muted mb-2" style="font-size:.76rem">
        Cochez la ou les séries qui suivent une matière (ex. <em>Espagnol → ESP</em>). <strong>Aucune case cochée = matière commune</strong>
        à toute la classe. Un élève ne suit pas une matière réservée à une autre série : pas de ligne sur son bulletin, pas de zéro
        automatique, et il n'apparaît pas à la saisie des notes de cette matière.
      </p>
      <?php if ($nb_sans_serie): ?>
        <div class="alert alert-warning py-1 px-2 mb-2" style="font-size:.76rem">
          <i class="bi bi-exclamation-triangle me-1"></i><?= $nb_sans_serie ?> élève(s) sans série dans cette classe : ils ne suivront
          <strong>aucune</strong> matière réservée. Attribuez-leur une série depuis la
          <a href="<?= APP_URL ?>/secondaire/commun/pages/eleves/liste.php?classe=<?= $id_cl_aff ?>">liste des élèves</a>.
        </div>
      <?php endif; ?>
      <form method="post">
        <?= csrf_champ() ?>
        <input type="hidden" name="action" value="save_series">
        <div class="table-responsive" style="max-height:420px;overflow-y:auto">
          <table class="table table-sm table-hover align-middle mb-2" style="font-size:.78rem">
            <thead style="position:sticky;top:0;background:#fffbeb;z-index:1">
              <tr>
                <th>Matière</th>
                <?php foreach ($series_classe as $sr): ?>
                  <th class="text-center" style="width:90px"><?= h($sr['libelle']) ?></th>
                <?php endforeach; ?>
                <th class="text-center" style="width:110px">Suivie par</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($disciplines as $d):
                $liees = $series_mat[(int) $d['id_mat']] ?? []; ?>
                <tr>
                  <td class="fw-semibold"><?= h($d['mat_libelle']) ?></td>
                  <?php foreach ($series_classe as $sid => $sr): ?>
                    <td class="text-center">
                      <input type="checkbox" class="form-check-input" style="margin:0"
                             name="series[<?= (int) $d['id_mat'] ?>][]" value="<?= $sid ?>" <?= in_array($sid, $liees, true) ? 'checked' : '' ?>>
                    </td>
                  <?php endforeach; ?>
                  <td class="text-center">
                    <?php if ($liees): ?>
                      <span class="badge" style="background:#fde68a;color:#78350f">
                        <?= h(implode(', ', array_map(fn($x) => $series_classe[$x]['libelle'] ?? '?', $liees))) ?>
                      </span>
                    <?php else: ?>
                      <span class="badge bg-light text-secondary border">Commune</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <button type="submit" class="btn btn-warning btn-sm px-3">
          <i class="bi bi-save me-1"></i>Enregistrer les séries
        </button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<!-- Modal Retirer (remplace confirm() du navigateur, 30/11/2026) -->
<div class="modal fade" id="modalDelDisc" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content" style="border-radius:14px;overflow:hidden">
      <div class="modal-header py-2" style="background:#fef2f2;border-bottom:1px solid #fecaca">
        <h6 class="modal-title fw-bold d-flex align-items-center gap-2" style="font-size:.85rem;color:#991b1b">
          <i class="bi bi-trash"></i>Retirer la matière
        </h6>
        <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="modal"></button>
      </div>
      <form method="post">
        <?= csrf_champ() ?>
        <input type="hidden" name="action" value="del_disc">
        <input type="hidden" name="id_mat"    data-champ="id_mat">
        <input type="hidden" name="id_groupe" data-champ="id_groupe">
        <div class="modal-body py-3" style="font-size:.82rem">
          Retirer <strong data-champ="nom"></strong> <span class="text-muted" data-champ="groupe_nom"></span>
          de la classe <strong><?= $nom_classe ?></strong> ?
          <div class="text-muted mt-2" style="font-size:.74rem">
            <i class="bi bi-info-circle me-1"></i>L'affectation de l'enseignant à cette matière pour cette classe est aussi retirée.
          </div>
        </div>
        <div class="modal-footer py-2" style="border-top:1px solid #e5e7eb">
          <button class="btn btn-danger btn-sm px-4"><i class="bi bi-trash me-1"></i>Retirer</button>
          <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Annuler</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Modifier -->
<div class="modal fade" id="modalEditDisc" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content" style="border-radius:14px;overflow:hidden">
      <div class="modal-header py-2" style="background:linear-gradient(135deg,#eef2ff,#e0e7ff);border-bottom:1px solid #c7d2fe">
        <h6 class="modal-title fw-bold d-flex align-items-center gap-2" style="font-size:.85rem;color:#312e81">
          <i class="bi bi-pencil-square text-primary"></i>Modifier la matière
        </h6>
        <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="modal"></button>
      </div>
      <form method="post">
        <?= csrf_champ() ?>
        <input type="hidden" name="action" value="edit_disc">
        <input type="hidden" name="id_mat_old"    data-champ="id_mat">
        <input type="hidden" name="id_groupe_old" data-champ="id_groupe">
        <div class="modal-body py-3">
          <div class="mb-3 p-2 rounded" style="background:#f8faff;border:1px solid #e0e7ff">
            <span style="font-size:.72rem;color:#6b7280;display:block">Matière</span>
            <span class="fw-bold" data-champ="nom" style="font-size:.88rem;color:#1e40af"></span>
          </div>
          <div class="row g-2">
            <div class="col-6">
              <label class="form-label" style="font-size:.78rem">Coefficient</label>
              <select name="coef_new" data-champ="coef" class="form-select form-select-sm">
                <?php for ($c=1;$c<=10;$c++): ?>
                  <option value="<?= $c ?>"><?= $c ?></option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label" style="font-size:.78rem">Ordre</label>
              <select name="ordre_new" data-champ="ordre" class="form-select form-select-sm">
                <?php for ($o=1;$o<=30;$o++): ?>
                  <option value="<?= $o ?>"><?= $o ?></option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label" style="font-size:.78rem">Groupe</label>
              <?php // Obligatoire ; si le groupe actuel n'est plus valable pour cette classe
                    // (ex. groupe APC sur une classe du 2nd cycle), la liste revient sur « — Choisir — ». ?>
              <select name="id_groupe_new" data-champ="groupe" class="form-select form-select-sm" required>
                <option value="">— Choisir le groupe —</option>
                <?php foreach ($groupes_filtre ?: $groupes as $g): ?>
                  <option value="<?= $g['id_groupe_comp'] ?>">
                    <?= h($g['libelle_groupe_comp']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer py-2" style="border-top:1px solid #e5e7eb">
          <button class="btn btn-primary btn-sm px-4">
            <i class="bi bi-check-lg me-1"></i>Enregistrer
          </button>
          <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Annuler</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php endif; // id_cl_aff ?>
</div><!-- /#par-classe-dynamic -->

<?php elseif ($onglet === 'competences_trim'): ?>
<!-- ══════════════════════════════════════════════════
     ONGLET 2bis — Compétences par trimestre (APC)
══════════════════════════════════════════════════ -->
<div id="competences-trim-dynamic">

<!-- Filtre niveau + trimestre -->
<form method="get" class="d-flex align-items-center gap-3 flex-wrap mb-3">
  <input type="hidden" name="onglet" value="competences_trim">
  <div style="min-width:220px">
    <select name="niveau_comp" class="form-select form-select-sm" onchange="ajaxSelectReload(this,'competences-trim-dynamic')">
      <option value="">— Niveau —</option>
      <?php foreach ($niveaux_comp as $n): ?>
        <option value="<?= h($n['code_niveau']) ?>" <?= $f_niveau_comp === $n['code_niveau'] ? 'selected' : '' ?>>
          <?= h($n['libelle_niv']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div style="min-width:220px">
    <select name="trim_comp" class="form-select form-select-sm" onchange="ajaxSelectReload(this,'competences-trim-dynamic')">
      <?php foreach ($trimestres_comp as $t): ?>
        <option value="<?= $t['id'] ?>" <?= $f_trim_comp == $t['id'] ? 'selected' : '' ?>>
          <?= h($t['libelle'] . ' — ' . $t['annee_lib']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
</form>

<?php if (!$f_niveau_comp || !$f_trim_comp): ?>
  <div class="text-center text-muted py-5">
    <i class="bi bi-cursor" style="font-size:2.5rem;display:block;opacity:.15;margin-bottom:.5rem"></i>
    Sélectionnez un niveau et un trimestre pour gérer les compétences.
  </div>
<?php else: ?>

<div class="row g-2" style="align-items:flex-start">

  <!-- Panneau gauche : créer / modifier -->
  <div class="col-md-4">
    <div class="card h-100" style="border:1px solid #c7d2fe">
      <div class="card-header py-2 px-3" style="background:linear-gradient(135deg,#eef2ff,#e0e7ff);border-bottom:1px solid #c7d2fe">
        <span class="fw-bold" style="font-size:.8rem;color:#312e81" id="comp-btn-label-wrap">
          <i class="bi bi-plus-circle-fill me-1"></i><span id="comp-form-title">Ajouter une compétence</span>
        </span>
      </div>
      <div class="card-body p-3">
        <form method="post" id="form-comp">
          <?= csrf_champ() ?>
          <input type="hidden" name="action" id="comp_action" value="comp_creer">
          <input type="hidden" name="comp_id" id="comp_id" value="0">
          <input type="hidden" name="code_niveau" value="<?= h($f_niveau_comp) ?>">
          <input type="hidden" name="id_trim" value="<?= $f_trim_comp ?>">

          <div class="mb-2">
            <label class="form-label" style="font-size:.75rem">Matière</label>
            <select name="id_matiere" id="comp_id_matiere" class="form-select form-select-sm" required>
              <option value="">—</option>
              <?php foreach ($all_matieres as $m): ?>
                <option value="<?= $m['id'] ?>"><?= h($m['libelle']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label" style="font-size:.75rem">Libellé (FR)</label>
            <input type="text" name="libelle" id="comp_libelle" class="form-control form-control-sm" required>
          </div>
          <div class="mb-2">
            <label class="form-label" style="font-size:.75rem">Libellé (EN)</label>
            <input type="text" name="libelle_en" id="comp_libelle_en" class="form-control form-control-sm">
          </div>
          <div class="mb-3">
            <label class="form-label" style="font-size:.75rem">Ordre</label>
            <input type="number" name="ordre" id="comp_ordre" class="form-control form-control-sm" value="1" min="1" style="max-width:100px">
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-primary" id="comp-btn-submit">Ajouter</button>
            <button type="button" class="btn btn-sm btn-light d-none" id="comp-btn-annuler" onclick="reinitCompForm()">Annuler</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Panneau droit : liste -->
  <div class="col-md-8">
    <div class="card h-100" style="border:1px solid #e5e7eb">
      <div class="card-header py-2 px-3 d-flex align-items-center" style="background:#f8faff;border-bottom:1px solid #e5e7eb">
        <span class="fw-bold" style="font-size:.8rem;color:#374151">
          Compétences &mdash; <?= count($competences) ?>
        </span>
      </div>
      <div class="table-responsive">
        <table class="table table-sm table-hover mb-0" style="font-size:.78rem">
          <thead style="background:#f8faff">
            <tr>
              <th style="width:110px;white-space:normal">Matière</th>
              <th>Compétence</th>
              <th style="width:60px" class="text-center">Ordre</th>
              <th style="width:80px" class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$competences): ?>
              <tr><td colspan="4" class="text-center text-muted py-3">Aucune compétence pour ce niveau/trimestre.</td></tr>
            <?php else: foreach ($competences as $c): ?>
              <tr>
                <td style="white-space:normal"><?= h($c['mat_libelle']) ?></td>
                <td style="white-space:normal">
                  <?= h($c['libelle']) ?>
                  <?php if ($c['libelle_en']): ?><br><span class="text-muted" style="font-size:.7rem"><?= h($c['libelle_en']) ?></span><?php endif; ?>
                </td>
                <td class="text-center"><?= (int)$c['ordre'] ?></td>
                <td class="text-end">
                  <button type="button" class="btn btn-sm btn-light" style="padding:3px 7px"
                          onclick="editComp(<?= $c['id'] ?>,<?= h(json_encode($c['libelle'])) ?>,<?= h(json_encode($c['libelle_en']??'')) ?>,<?= (int)$c['ordre'] ?>,<?= h(json_encode($c['mat_libelle'])) ?>)">
                    <i class="bi bi-pencil" style="font-size:.72rem"></i>
                  </button>
                  <form method="post" class="d-inline" onsubmit="return confirm('Supprimer cette compétence ?\nToutes les notes déjà saisies pour elle seront perdues.')">
                    <?= csrf_champ() ?>
                    <input type="hidden" name="action" value="comp_supprimer">
                    <input type="hidden" name="comp_id" value="<?= $c['id'] ?>">
                    <input type="hidden" name="code_niveau" value="<?= h($f_niveau_comp) ?>">
                    <input type="hidden" name="id_trim" value="<?= $f_trim_comp ?>">
                    <button type="submit" class="btn btn-sm btn-light text-danger" style="padding:3px 7px">
                      <i class="bi bi-trash" style="font-size:.72rem"></i>
                    </button>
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
function editComp(id, lib, libEn, ordre, matLibelle) {
    document.getElementById('comp_action').value    = 'comp_modifier';
    document.getElementById('comp_id').value        = id;
    document.getElementById('comp_libelle').value   = lib;
    document.getElementById('comp_libelle_en').value = libEn;
    document.getElementById('comp_ordre').value      = ordre;
    document.getElementById('comp_id_matiere').disabled = true;
    document.getElementById('comp-form-title').textContent = 'Modifier — ' + matLibelle;
    document.getElementById('comp-btn-submit').textContent = 'Enregistrer';
    document.getElementById('comp-btn-annuler').classList.remove('d-none');
    document.getElementById('comp_libelle').focus();
    window.scrollTo({top: document.getElementById('form-comp').getBoundingClientRect().top + window.scrollY - 80, behavior: 'smooth'});
}
function reinitCompForm() {
    document.getElementById('form-comp').reset();
    document.getElementById('comp_action').value = 'comp_creer';
    document.getElementById('comp_id').value     = '0';
    document.getElementById('comp_id_matiere').disabled = false;
    document.getElementById('comp-form-title').textContent = 'Ajouter une compétence';
    document.getElementById('comp-btn-submit').textContent = 'Ajouter';
    document.getElementById('comp-btn-annuler').classList.add('d-none');
}
</script>

<?php endif; // niveau + trim choisis ?>
</div><!-- /#competences-trim-dynamic -->

<?php elseif ($onglet === 'enseignants'): ?>
<div id="enseignants-dynamic">
<!-- ══════════════════════════════════════════════════
     ONGLET 3 — Affectation des enseignants
══════════════════════════════════════════════════ -->

<!-- Sélecteur de classe -->
<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" class="row g-2 align-items-end">
      <input type="hidden" name="onglet" value="enseignants">
      <div class="col-md-5">
        <label class="form-label fw-semibold">Classe :</label>
        <select name="classe_ens" class="form-select" data-avant="<?= $id_cl_ens ?: '' ?>"
                onchange="if (ensMajModifs() && !confirm('Des affectations ne sont pas enregistrées. Changer de classe quand même ?')) { this.value = this.dataset.avant; return; } this.dataset.avant = this.value; ajaxSelectReload(this,'enseignants-dynamic')">
          <option value="">— Choisir une classe —</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $id_cl_ens==$c['id']?'selected':''?>>
              <?= h($c['designation']) ?>
              <?= $c['libelle_niv'] ? ' ('.$c['libelle_niv'].')' : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>
  </div>
</div>

<?php if (!$id_cl_ens): ?>
  <div class="alert alert-light text-center text-muted py-5">
    <i class="bi bi-arrow-up" style="font-size:2rem;display:block;opacity:.2;margin-bottom:.5rem"></i>
    Sélectionnez une classe pour gérer les affectations.
  </div>

<?php else:
  $nom_cl_ens  = h(db_val("SELECT designation FROM classe WHERE id=?", [$id_cl_ens]));
  $nb_total    = count($disciplines_ens);
  $pct         = $nb_total > 0 ? round($nb_affectes * 100 / $nb_total) : 0;

  // Grouper par groupe
  $par_groupe = [];
  foreach ($disciplines_ens as $d) {
      $grp = $d['groupe_libelle'] ?? 'Autres';
      $par_groupe[$grp][] = $d;
  }
?>

<!-- ── Barre de synthèse ──────────────────────────────────── -->
<div class="row g-2 mb-3">

  <!-- Prof principal -->
  <div class="col-md-5">
    <div class="card" style="border-left:4px solid #1e4fd8">
      <div class="card-body py-2 px-3">
        <div class="d-flex align-items-center gap-3">
          <div style="width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#1e4fd8,#7a4dff);
                      display:flex;align-items:center;justify-content:center;flex-shrink:0">
            <i class="bi bi-person-badge-fill" style="color:#fff;font-size:1.1rem"></i>
          </div>
          <div style="flex:1;min-width:0">
            <div style="font-size:.7rem;color:#6b7280;font-weight:600;text-transform:uppercase;letter-spacing:.05em">
              Professeur Principal
            </div>
            <?php if ($ens_classe): ?>
            <!-- Choix limité aux enseignants qui ont un cours dans la classe -->
            <form method="post" class="d-flex gap-1 mt-1">
              <?= csrf_champ() ?>
              <input type="hidden" name="action" value="set_pp">
              <select name="matricule_ens" class="form-select form-select-sm" style="font-size:.78rem;min-width:0">
                <option value="">— Non défini —</option>
                <?php foreach ($ens_classe as $mat_e => $nom_e): ?>
                  <option value="<?= (int) $mat_e ?>" <?= ($pp && (int) $pp['matricule_ens'] === (int) $mat_e) ? 'selected' : '' ?>><?= h($nom_e) ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-primary btn-sm text-nowrap" style="font-size:.75rem">
                <i class="bi bi-save me-1"></i>Enregistrer
              </button>
            </form>
            <?php else: ?>
            <div class="fw-bold" style="font-size:.88rem;color:#111827">
              <?= $pp ? h(trim($pp['nom_ens'].' '.($pp['prenom_ens']??''))) : '<span class="text-muted" style="font-weight:400">Non défini</span>' ?>
            </div>
            <div class="text-muted" style="font-size:.7rem">Affectez d'abord les enseignants des matières ci-dessous.</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Taux d'affectation -->
  <div class="col-md-4">
    <div class="card" style="border-left:4px solid <?= $pct>=80?'#15803d':($pct>=50?'#d97706':'#dc2626') ?>">
      <div class="card-body py-2 px-3">
        <div style="font-size:.7rem;color:#6b7280;font-weight:600;text-transform:uppercase;letter-spacing:.05em;margin-bottom:4px">
          Taux d'affectation
        </div>
        <div class="d-flex align-items-center gap-2">
          <div style="flex:1">
            <div style="height:8px;background:#e5e7eb;border-radius:4px;overflow:hidden">
              <div style="height:100%;width:<?= $pct ?>%;border-radius:4px;
                          background:<?= $pct>=80?'#22c55e':($pct>=50?'#f59e0b':'#ef4444') ?>;
                          transition:width .5s"></div>
            </div>
          </div>
          <div class="fw-bold" style="font-size:.88rem;color:#111827;white-space:nowrap">
            <?= $nb_affectes ?>/<?= $nb_total ?>
          </div>
        </div>
        <div style="font-size:.7rem;color:#6b7280;margin-top:2px"><?= $pct ?>% affectées</div>
      </div>
    </div>
  </div>

  <!-- Total coefficients -->
  <div class="col-md-3">
    <div class="card" style="border-left:4px solid #7c3aed">
      <div class="card-body py-2 px-3">
        <div style="font-size:.7rem;color:#6b7280;font-weight:600;text-transform:uppercase;letter-spacing:.05em">
          Total coefficients
        </div>
        <div class="fw-bold" style="font-size:1.5rem;color:#7c3aed;line-height:1.2">
          <?= $total_coeff_ens ?>
        </div>
        <div style="font-size:.7rem;color:#6b7280"><?= $nb_total ?> discipline(s)</div>
      </div>
    </div>
  </div>

</div>

<!-- Affectations : enregistrées d'un coup par le bouton « Enregistrer » -->
<form method="post" id="form-ens">
<?= csrf_champ() ?>
<input type="hidden" name="action" value="save_ens_lot">

<!-- Barre de recherche enseignant (réutilisée dans chaque select) -->
<div class="card mb-3">
  <div class="card-body py-2 d-flex align-items-center gap-2">
    <i class="bi bi-search text-muted" style="font-size:.85rem"></i>
    <input type="text" id="filtre-ens" class="form-control form-control-sm" style="max-width:300px"
           placeholder="Filtrer les enseignants dans les listes...">
    <?php if (sec_periodes_dispo() && $trims_ens): ?>
    <label for="trim-debut-ens" class="text-nowrap ms-2" style="font-size:.78rem"
           title="Remplacement en cours d'année : les bulletins des trimestres précédents gardent l'ancien enseignant. Choisir le 1er trimestre corrige une erreur d'affectation.">
      <i class="bi bi-arrow-left-right me-1 text-primary"></i>Changement valable à partir du
    </label>
    <select id="trim-debut-ens" name="trim_debut" class="form-select form-select-sm" style="width:auto;font-size:.78rem">
      <?php foreach ($trims_ens as $t): ?>
        <option value="<?= (int) $t['ordre'] ?>" <?= (int) $t['ordre'] === $ordre_cour ? 'selected' : '' ?>><?= h($t['libelle']) ?></option>
      <?php endforeach; ?>
    </select>
    <?php endif; ?>
    <span class="text-muted ms-auto" style="font-size:.75rem"
          title="Ces affectations servent aux notes et bulletins. L'emploi du temps est facultatif : s'il est construit, il peut aussi les mettre à jour.">
      Affectation directe, sans emploi du temps
    </span>
    <button type="submit" class="btn btn-primary btn-sm btn-save-ens text-nowrap">
      <i class="bi bi-save me-1"></i>Enregistrer<span class="nb-modif-ens"></span>
    </button>
  </div>
</div>

<!-- ── Matières groupées par groupe ────────────────────── -->
<?php if (empty($par_groupe)): ?>
  <div class="alert alert-info py-2 d-flex align-items-center gap-2">
    <i class="bi bi-info-circle-fill"></i>
    Aucune matière affectée à cette classe.
    <a href="?onglet=par_classe&classe_aff=<?= $id_cl_ens ?>" class="alert-link ms-1">
      Affecter des matières d'abord →
    </a>
  </div>
<?php else:
  $num_global = 1;
  foreach ($par_groupe as $grp_lib => $grp_discs):
    $nb_aff_grp = count(array_filter($grp_discs, fn($d) => $d['matricule_ens_aff']));
    $coef_grp   = array_sum(array_column($grp_discs, 'coef'));
    $bg   = grp_style($grp_lib, 'bg');
    $txt  = grp_style($grp_lib, 'txt');
    $brd  = grp_style($grp_lib, 'brd');
?>
<div class="card mb-3" style="border:1px solid <?= $brd ?>;border-top:3px solid <?= $txt ?>">
  <!-- En-tête groupe -->
  <div class="card-header py-2 px-3 d-flex align-items-center justify-content-between"
       style="background:<?= $bg ?>;border-bottom:1px solid <?= $brd ?>">
    <span class="fw-bold" style="font-size:.88rem;color:<?= $txt ?>">
      <?= h($grp_lib) ?>
    </span>
    <div class="d-flex gap-2 align-items-center">
      <span style="font-size:.72rem;color:<?= $txt ?>;background:rgba(255,255,255,.6);
                   padding:2px 8px;border-radius:10px;border:1px solid <?= $brd ?>">
        <?= count($grp_discs) ?> matière(s) · Coef <?= $coef_grp ?>
      </span>
      <span style="font-size:.72rem;padding:2px 8px;border-radius:10px;
                   background:<?= $nb_aff_grp===count($grp_discs)?'#dcfce7':'#fef3c7' ?>;
                   color:<?= $nb_aff_grp===count($grp_discs)?'#15803d':'#92400e' ?>;
                   border:1px solid <?= $nb_aff_grp===count($grp_discs)?'#86efac':'#fde68a' ?>">
        <?= $nb_aff_grp ?>/<?= count($grp_discs) ?> affectées
      </span>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0" style="font-size:.8rem">
      <thead style="background:#fafafa">
        <tr>
          <th style="padding:5px 10px;width:36px;font-size:.7rem;color:#9ca3af">N°</th>
          <th style="padding:5px 10px;font-size:.7rem;color:#9ca3af">Matière</th>
          <th style="padding:5px 10px;width:48px;text-align:center;font-size:.7rem;color:#9ca3af">Coef</th>
          <th style="padding:5px 10px;font-size:.7rem;color:#9ca3af">Enseignant assigné</th>
          <th style="padding:5px 10px;width:32px;text-align:center;font-size:.7rem;color:#9ca3af">
            <i class="bi bi-check2" title="Statut"></i>
          </th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($grp_discs as $d): $assigned = (bool)$d['matricule_ens_aff']; ?>
        <tr class="<?= $assigned ? '' : 'table-warning bg-opacity-25' ?>">
          <td style="padding:6px 10px;color:#9ca3af"><?= $num_global++ ?></td>
          <td style="padding:6px 10px;font-weight:600;color:#111827"><?= h($d['mat_libelle']) ?></td>
          <td style="padding:6px 10px;text-align:center">
            <span style="background:<?= $txt ?>;color:#fff;font-size:.7rem;padding:2px 7px;
                         border-radius:10px;font-weight:700"><?= $d['coef'] ?></span>
          </td>
          <td style="padding:4px 10px">
            <select class="form-select form-select-sm ens-select" name="ens[<?= (int) $d['id_mat'] ?>]"
                    style="max-width:320px;font-size:.78rem;border-color:<?= $assigned?'#86efac':'#fde68a' ?>"
                    data-initial="<?= h((string) $d['matricule_ens_aff']) ?>">
              <option value="">— Non affecté —</option>
              <?php foreach ($enseignants as $e):
                $choisi = $d['matricule_ens_aff'] == $e['matricule_ens'];
                if (!$e['en_service'] && !$choisi) continue;   // parti / muté : plus proposé ?>
                <option value="<?= $e['matricule_ens'] ?>"
                        data-nom="<?= strtolower(h($e['nom_ens'].' '.($e['prenom_ens']??''))) ?>"
                        <?= $choisi ? 'selected' : '' ?>>
                  <?= h(trim($e['nom_ens'].' '.($e['prenom_ens']??''))) ?>
                  <?php if ($e['id_fonction'] && $e['id_fonction']!='ENSEIGNANT'): ?>
                    (<?= h($e['id_fonction']) ?>)
                  <?php endif; ?>
                  <?= $e['en_service'] ? '' : '— ' . h(mb_strtolower(SEC_SITUATIONS[$e['statut_ens']] ?? 'parti')) . ', à remplacer' ?>
                </option>
              <?php endforeach; ?>
            </select>
            <?php if (!empty($historique_ens[(int) $d['id_mat']])): ?>
              <div class="text-muted mt-1" style="font-size:.7rem">
                <i class="bi bi-clock-history me-1"></i>
                <?= implode(' · ', array_map(fn($p) => 'T' . (int) $p['trim_debut'] . ' : '
                      . ((int) $p['matricule_ens'] ? h($p['nom'] ?: '?') : '<em>personne</em>'), $historique_ens[(int) $d['id_mat']])) ?>
              </div>
            <?php endif; ?>
          </td>
          <td style="padding:6px 10px;text-align:center">
            <?php if ($assigned): ?>
              <i class="bi bi-check-circle-fill text-success" style="font-size:.9rem"
                 title="<?= h($d['enseignant_nom']) ?>"></i>
            <?php else: ?>
              <i class="bi bi-circle text-warning" style="font-size:.9rem" title="Non affecté"></i>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endforeach; ?>
<div class="d-flex justify-content-end align-items-center gap-2 mb-3">
  <span class="text-muted" style="font-size:.75rem">Les lignes modifiées sont surlignées en orange.</span>
  <button type="submit" class="btn btn-primary btn-save-ens">
    <i class="bi bi-save me-1"></i>Enregistrer les affectations<span class="nb-modif-ens"></span>
  </button>
</div>
<?php endif; ?>
</form><!-- /#form-ens -->

<?php endif; // id_cl_ens ?>
</div><!-- /#enseignants-dynamic -->

<script>
// Délégation sur document : #enseignants-dynamic est reconstruit à chaque
// changement de classe via ajaxSelectReload() (innerHTML, les <script> ne
// se ré-exécutent pas) — la délégation survit à ces remplacements, contrairement
// à des listeners attachés directement aux éléments d'origine. Ce script est
// donc HORS du conteneur, émis même sans classe choisie.
//
// Enregistrement par le bouton « Enregistrer » (formulaire #form-ens) : un
// changement ne fait que surligner la ligne et compter les modifications.
function ensMajModifs() {
    var n = 0;
    document.querySelectorAll('.ens-select').forEach(function(sel){
        var modif = sel.value !== (sel.dataset.initial || '');
        var row = sel.closest('tr');
        if (row) row.style.background = modif ? '#ffedd5' : '';
        sel.style.borderColor = modif ? '#f97316' : (sel.value ? '#86efac' : '#fde68a');
        if (modif) n++;
    });
    document.querySelectorAll('.nb-modif-ens').forEach(function(s){ s.textContent = n ? ' (' + n + ')' : ''; });
    return n;
}
document.addEventListener('change', function(e) {
    if (e.target.classList && e.target.classList.contains('ens-select')) ensMajModifs();
});
var ensEnvoi = false;
document.addEventListener('submit', function(e) {
    if (e.target.id === 'form-ens') ensEnvoi = true;
});
// Quitter la page avec des affectations non enregistrées : prévenir (changement
// de classe : confirmation sur la liste des classes, rechargée en AJAX).
window.addEventListener('beforeunload', function(e) {
    if (!ensEnvoi && document.getElementById('form-ens') && ensMajModifs() > 0) { e.preventDefault(); e.returnValue = ''; }
});

// Filtre enseignants dans les selects
document.addEventListener('input', function(e) {
    if (e.target.id !== 'filtre-ens') return;
    var q = e.target.value.toLowerCase();
    document.querySelectorAll('.ens-select option').forEach(function(opt){
        if (!opt.value) return;
        opt.hidden = !(opt.dataset.nom || '').includes(q);
    });
});

</script>

<?php elseif ($onglet === 'traductions'): ?>
<!-- ══════════════════════════════════════════════════
     ONGLET Traductions — intitulés anglais manquants
══════════════════════════════════════════════════ -->
<div class="alert alert-info py-2 small">
  <i class="bi bi-info-circle me-1"></i>
  Les bulletins de la section anglophone affichent les matières « anglais / français » et les compétences en anglais.
  Il manque <strong><?= $trad_nb_mats ?></strong> nom(s) de matière en anglais<?= est_technique() ? '' : ' et <strong>' . $trad_nb_comps . '</strong> intitulé(s) de compétence' ?>.
  Remplissez ce que vous voulez puis enregistrez : une case vide ne change rien.
</div>
<form method="post" action="?onglet=traductions<?= $trad_niveau !== '' ? '&niveau_trad=' . urlencode($trad_niveau) : '' ?>">
  <?= csrf_champ() ?>
  <div class="card mb-3">
    <div class="card-body">
      <div class="section-titre mb-2"><i class="bi bi-journal-bookmark me-1"></i>Matières sans nom anglais (<?= $trad_nb_mats ?>)</div>
      <?php if (!$trad_mats): ?>
        <div class="text-success small"><i class="bi bi-check-circle me-1"></i>Toutes les matières actives ont leur nom anglais.</div>
      <?php else: ?>
      <table class="table table-sm align-middle mb-0">
        <thead><tr><th>Matière</th><th style="width:45%">Nom en anglais</th></tr></thead>
        <tbody>
          <?php foreach ($trad_mats as $m): ?>
          <tr>
            <td><?= h($m['libelle']) ?><?= $m['code'] ? ' <span class="text-muted small">(' . h($m['code']) . ')</span>' : '' ?></td>
            <td><input type="text" name="mat_en[<?= (int) $m['id'] ?>]" class="form-control form-control-sm" maxlength="120"></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!est_technique()): ?>
  <div class="card mb-3">
    <div class="card-body">
      <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
        <div class="section-titre mb-0"><i class="bi bi-list-stars me-1"></i>Compétences sans intitulé anglais (<?= $trad_nb_comps ?>)</div>
        <select class="form-select form-select-sm" style="width:auto"
                onchange="location.href='?onglet=traductions&niveau_trad=' + encodeURIComponent(this.value)">
          <option value="">— Choisir un niveau —</option>
          <?php foreach ($niveaux as $nv): ?>
            <option value="<?= h($nv['code_niveau']) ?>" <?= $trad_niveau === $nv['code_niveau'] ? 'selected' : '' ?>><?= h($nv['libelle_niv']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($trad_niveau === ''): ?>
        <div class="text-muted small">Choisissez un niveau pour afficher ses compétences à traduire.</div>
      <?php elseif (!$trad_comps): ?>
        <div class="text-success small"><i class="bi bi-check-circle me-1"></i>Toutes les compétences de ce niveau ont leur intitulé anglais.</div>
      <?php else: ?>
      <table class="table table-sm align-middle mb-0">
        <thead><tr><th>Matière</th><th>Trim.</th><th>Compétence</th><th style="width:40%">Intitulé en anglais</th></tr></thead>
        <tbody>
          <?php foreach ($trad_comps as $c): ?>
          <tr>
            <td class="small"><?= h($c['matiere']) ?></td>
            <td class="small text-muted"><?= h($c['trimestre'] ?? '') ?></td>
            <td class="small"><?= h($c['libelle']) ?></td>
            <td><input type="text" name="comp_en[<?= (int) $c['id'] ?>]" class="form-control form-control-sm" maxlength="150"></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <button class="btn btn-primary btn-sm"><i class="bi bi-check-lg me-1"></i>Enregistrer les traductions</button>
</form>

<?php endif; // onglets ?>

<?php require_once __DIR__ . '/../../../../noyau/layout/footer.php'; ?>
