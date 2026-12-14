<?php
// secondaire/commun/pages/arabe/_arabe_lib.php — calculs de la piste arabe
// du secondaire (migration v51, 13/12/2026) : résultats d'une classe pour un
// trimestre, à partir des notes sur 20 par évaluation (note_arabe) et des
// coefficients de la classe (discipline_arabe). Sert à la page Bulletins et
// au bulletin PDF arabe.
//
// Règles (mêmes que la piste française « par matière ») :
//  - moyenne d'une matière au trimestre = moyenne des notes saisies dans ses
//    évaluations (une évaluation sans note ne compte pas) ;
//  - moyenne du trimestre = Σ(moyenne × coef) / Σ coef des matières notées ;
//  - moyenne d'une évaluation = même calcul sur cette seule évaluation ;
//  - un élève sans aucune note n'est pas classé ; ex æquo = même rang.

/** Évaluations (séquences) d'un trimestre, dans l'ordre, avec leur numéro dans l'année (1 à 6). */
function ar_sequences_trimestre(int $id_trim): array {
    $trim = db_one("SELECT id_annee FROM trimestre WHERE id=?", [$id_trim]);
    if (!$trim) return [];
    $toutes = db_all("SELECT s.id, s.libelle, s.id_trim FROM sequence s JOIN trimestre t ON t.id=s.id_trim
                      WHERE t.id_annee=? ORDER BY t.ordre, s.ordre, s.id", [(int) $trim['id_annee']]);
    $out = [];
    foreach ($toutes as $i => $s) {
        if ((int) $s['id_trim'] === $id_trim) $out[] = $s + ['numero' => $i + 1];
    }
    return $out;
}

/** Libellé arabe d'un trimestre d'après son ordre (« الثلاثي الأول »…). */
function ar_libelle_trimestre(int $ordre): string {
    return [1 => 'الثلاثي الأول', 2 => 'الثلاثي الثاني', 3 => 'الثلاثي الثالث'][$ordre] ?? ('الثلاثي ' . $ordre);
}

/** Appréciation arabe d'une moyenne sur 20 (grille commune GRILLE_APPRECIATION). */
function ar_appreciation(?float $moy): string {
    if ($moy === null) return '';
    return GRILLE_APPRECIATION_AR[mention_appreciation($moy, false)] ?? '';
}

/** Rangs « compétition » (1, 2, 2, 4…) d'un tableau [clé => valeur|null], valeurs décroissantes. */
function ar_rangs(array $valeurs): array {
    $v = array_filter($valeurs, fn($x) => $x !== null);
    arsort($v);
    $rangs = []; $pos = 0; $prec = null; $rang = 0;
    foreach ($v as $k => $x) {
        $pos++;
        $xr = round((float) $x, 2);
        if ($prec === null || $xr < $prec) { $rang = $pos; $prec = $xr; }
        $rangs[$k] = $rang;
    }
    return $rangs;
}

/** Moyenne pondérée [moyenne|null, points, coefs] d'un ensemble [id_mat => note|null] avec coefs [id_mat => coef]. */
function ar_moyenne_ponderee(array $notes, array $coefs): array {
    $p = 0.0; $c = 0;
    foreach ($notes as $id_mat => $n) {
        if ($n === null || !isset($coefs[$id_mat])) continue;
        $p += (float) $n * (int) $coefs[$id_mat];
        $c += (int) $coefs[$id_mat];
    }
    return [$c ? $p / $c : null, $p, $c];
}

/**
 * Résultats d'une classe pour un trimestre (piste arabe).
 * Retour : [
 *   'matieres' => lignes sec_matieres_arabe_classe(),
 *   'sequences' => ar_sequences_trimestre(),
 *   'eleves'   => [id => ligne élève (id, matricule, nom, prenom, sexe, date_naiss, lieu_naiss, niu, statut)],
 *   'notes'    => [id_eleve][id_mat][id_seq] => float,
 *   'moy_mat'  => [id_eleve][id_mat] => ?float, 'rang_mat' => [id_eleve][id_mat] => int,
 *   'moy_seq'  => [id_eleve][id_seq] => ?float, 'rang_seq' => [id_eleve][id_seq] => int,
 *   'moy'      => [id_eleve] => ?float, 'points' => [id_eleve] => float, 'coefs' => [id_eleve] => int,
 *   'rang'     => [id_eleve] => int (élèves CLASSÉS seulement),
 *   'classable'=> [id_eleve] => bool : vraie note dans au moins la moitié des matières qui comptent pour lui,
 *   'nb_composees' / 'nb_comptees' => [id_eleve] => int, 'annule' => [id_eleve] => true (trimestre annulé, piste arabe),
 *   'groupes'  => [id_groupe|0 => ['fr', 'ar', 'mats' => [id_mat…]]],
 *   'profil'   => ['effectif', 'classes', 'moy_classe', 'premier', 'dernier', 'admis', 'taux'],
 * ]
 */
function ar_resultats_trimestre(int $id_classe, int $id_trim, int $id_annee): array {
    $matieres  = sec_matieres_arabe_classe($id_classe);
    $sequences = ar_sequences_trimestre($id_trim);
    $coefs     = array_map('intval', array_column($matieres, 'coef', 'id'));
    $eleves = [];
    foreach (db_all("SELECT e.id, e.matricule, e.nom, e.prenom, e.sexe, e.date_naiss, e.lieu_naiss, e.niu, i.statut
                       FROM eleve e JOIN inscription i ON i.id_eleve=e.id AND i.id_classe=? AND i.id_annee=?
                      WHERE e.statut='actif' ORDER BY e.nom, e.prenom", [$id_classe, $id_annee]) as $e) {
        $eleves[(int) $e['id']] = $e;
    }
    $r = ['matieres' => $matieres, 'sequences' => $sequences, 'eleves' => $eleves, 'notes' => [],
          'moy_mat' => [], 'rang_mat' => [], 'moy_seq' => [], 'rang_seq' => [],
          'moy' => [], 'points' => [], 'coefs' => [], 'rang' => [], 'groupes' => [], 'profil' => [],
          'abs' => [], 'just' => [],    // [id_eleve][id_mat][id_seq] => true : absent (zéro) / absence justifiée
          'classable' => [], 'nb_composees' => [], 'nb_comptees' => [], 'annule' => []];
    // Trimestre annulé pour l'élève (piste arabe, séparé du français) : hors calcul.
    foreach (ar_trimestres_annules(array_keys($eleves), $id_trim) as $eid => $_) $r['annule'][$eid] = true;
    $evalues = array_values(array_diff(array_keys($eleves), array_keys($r['annule'])));

    foreach ($matieres as $m) {
        $g = (int) ($m['id_groupe'] ?? 0);
        $r['groupes'][$g] ??= ['fr' => (string) ($m['groupe_fr'] ?? ''), 'ar' => (string) ($m['groupe_ar'] ?? ''), 'mats' => []];
        $r['groupes'][$g]['mats'][] = (int) $m['id'];
    }

    $ids_seq = array_map('intval', array_column($sequences, 'id'));
    if ($eleves && $ids_seq && $coefs) {
        $in_e = implode(',', $evalues ?: [0]);
        $in_s = implode(',', $ids_seq);
        $in_m = implode(',', array_keys($coefs));
        foreach (db_all("SELECT id_eleve, id_mat, id_seq, valeur FROM note_arabe
                          WHERE id_eleve IN ($in_e) AND id_seq IN ($in_s) AND id_mat IN ($in_m) AND valeur IS NOT NULL") as $n) {
            $r['notes'][(int) $n['id_eleve']][(int) $n['id_mat']][(int) $n['id_seq']] = (float) $n['valeur'];
        }
        ar_appliquer_absences($r, $evalues, array_keys($coefs), $ids_seq);
    }

    $par_mat = [];   // [id_mat][id_eleve] => moyenne (rangs par matière)
    $par_seq = [];   // [id_seq][id_eleve] => moyenne
    foreach ($eleves as $eid => $e) {
        $nm = $r['notes'][$eid] ?? [];
        foreach ($coefs as $id_mat => $c) {
            $vals = $nm[$id_mat] ?? [];
            $r['moy_mat'][$eid][$id_mat] = $vals ? array_sum($vals) / count($vals) : null;
            $par_mat[$id_mat][$eid] = $r['moy_mat'][$eid][$id_mat];
        }
        foreach ($ids_seq as $s) {
            $ns = [];
            foreach ($coefs as $id_mat => $c) $ns[$id_mat] = $nm[$id_mat][$s] ?? null;
            [$r['moy_seq'][$eid][$s]] = ar_moyenne_ponderee($ns, $coefs);
            $par_seq[$s][$eid] = $r['moy_seq'][$eid][$s];
        }
        [$r['moy'][$eid], $r['points'][$eid], $r['coefs'][$eid]] = ar_moyenne_ponderee($r['moy_mat'][$eid], $coefs);
        // Non classé (même règle que le français) : vraie note (pas un zéro
        // d'absence) dans moins de la moitié des matières qui comptent pour lui.
        $nc = 0; $nr = 0;
        foreach ($coefs as $id_mat => $c) {
            if ($r['moy_mat'][$eid][$id_mat] === null) continue;
            $nc++;
            if (count(array_diff_key($nm[$id_mat] ?? [], $r['abs'][$eid][$id_mat] ?? [])) > 0) $nr++;
        }
        $r['nb_comptees'][$eid] = $nc; $r['nb_composees'][$eid] = $nr;
        $r['classable'][$eid] = $r['moy'][$eid] !== null && $nr * 2 >= $nc;
    }
    $r['rang'] = ar_rangs(array_filter($r['moy'], fn($m, $eid) => !empty($r['classable'][$eid]), ARRAY_FILTER_USE_BOTH));
    foreach ($par_mat as $id_mat => $vals) foreach (ar_rangs($vals) as $eid => $rg) $r['rang_mat'][$eid][$id_mat] = $rg;
    foreach ($par_seq as $s => $vals) foreach (ar_rangs($vals) as $eid => $rg) $r['rang_seq'][$eid][$s] = $rg;

    $classees = array_values(array_filter($r['moy'], fn($m, $eid) => $m !== null && !empty($r['classable'][$eid]), ARRAY_FILTER_USE_BOTH));
    $admis = count(array_filter($classees, fn($m) => round($m, 2) >= 10));
    $r['profil'] = [
        'effectif'   => count($eleves),
        'classes'    => count($classees),
        'moy_classe' => $classees ? array_sum($classees) / count($classees) : null,
        'premier'    => $classees ? max($classees) : null,
        'dernier'    => $classees ? min($classees) : null,
        'admis'      => $admis,
        'taux'       => $classees ? $admis * 100 / count($classees) : null,
    ];
    return $r;
}

/**
 * Absences aux évaluations (14/12/2026, même règle que le primaire arabe et
 * le français) : une matière est « évaluée » à une évaluation quand au moins
 * la MOITIÉ des élèves de la classe y ont une note. Un élève sans note est
 * alors absent : ZÉRO (r['abs']), sauf absence justifiée (table
 * absence_justifiee_arabe, migration v53) : la matière est ignorée pour lui
 * à cette évaluation (r['just']), son coefficient ne compte pas.
 */
function ar_appliquer_absences(array &$r, array $ids_eleves, array $ids_mats, array $ids_seq): void {
    $nb = count($ids_eleves);
    if (!$nb || !$ids_mats || !$ids_seq) return;
    $just = ar_absences_justifiees($ids_eleves, $ids_seq);
    foreach ($ids_seq as $s) {
        foreach ($ids_mats as $id_mat) {
            $notes = 0;
            foreach ($ids_eleves as $eid) if (isset($r['notes'][$eid][$id_mat][$s])) $notes++;
            if ($notes * 2 < $nb) continue;                    // matière pas (encore) évaluée par la classe
            foreach ($ids_eleves as $eid) {
                if (isset($r['notes'][$eid][$id_mat][$s])) continue;
                if (isset($just["$eid|$id_mat|$s"])) { $r['just'][$eid][$id_mat][$s] = true; continue; }
                $r['notes'][$eid][$id_mat][$s] = 0.0;          // absent : zéro
                $r['abs'][$eid][$id_mat][$s] = true;
            }
        }
    }
}

/** Trimestres annulés (piste arabe) : [id_eleve => motif]. Table absente (v53 non passée) : aucun. */
function ar_trimestres_annules(array $ids_eleves, int $id_trim): array {
    if (!$ids_eleves || !$id_trim) return [];
    try {
        return array_column(db_all("SELECT id_eleve, COALESCE(motif, '') AS motif FROM trimestre_annulation_arabe
                                    WHERE id_trim = ? AND id_eleve IN (" . implode(',', array_map('intval', $ids_eleves)) . ")", [$id_trim]),
                            'motif', 'id_eleve');
    } catch (\Throwable $e) {
        return [];
    }
}

/** Absences justifiées : ["id_eleve|id_mat|id_seq" => raison]. Table absente (v53 non passée) : aucune. */
function ar_absences_justifiees(array $ids_eleves, array $ids_seq): array {
    if (!$ids_eleves || !$ids_seq) return [];
    $out = [];
    try {
        foreach (db_all("SELECT id_eleve, id_mat, id_seq, raison FROM absence_justifiee_arabe
                         WHERE id_eleve IN (" . implode(',', array_map('intval', $ids_eleves)) . ")
                           AND id_seq IN (" . implode(',', array_map('intval', $ids_seq)) . ")") as $j) {
            $out[$j['id_eleve'] . '|' . $j['id_mat'] . '|' . $j['id_seq']] = (string) ($j['raison'] ?? '');
        }
    } catch (\Throwable $e) {
        return [];
    }
    return $out;
}

/** Moyenne d'un groupe de matières pour un élève : [moyenne|null, points, coefs]. */
function ar_groupe_eleve(array $res, int $eid, array $ids_mat): array {
    $coefs = array_map('intval', array_column($res['matieres'], 'coef', 'id'));
    $notes = array_intersect_key($res['moy_mat'][$eid] ?? [], array_flip($ids_mat));
    return ar_moyenne_ponderee($notes, $coefs);
}

/** Enseignant(e)s des matières arabes d'une classe cette année : [id_mat => « Nom Prénom »]. */
function ar_enseignants_classe(int $id_classe, int $id_annee): array {
    $out = [];
    foreach (db_all("SELECT p.id_mat, e.nom_ens, e.prenom_ens FROM dispenser_arabe p
                     JOIN enseignant e ON e.matricule_ens = p.matricule_ens
                     WHERE p.id_classe=? AND p.id_annee=?", [$id_classe, $id_annee]) as $r) {
        $out[(int) $r['id_mat']] = trim($r['nom_ens'] . ' ' . ($r['prenom_ens'] ?? ''));
    }
    return $out;
}

/**
 * Accès aux bulletins arabes d'une classe : direction, ou personne qui y
 * enseigne une matière arabe cette année. Refus sinon.
 */
function ar_exiger_acces_classe(int $id_classe, int $id_annee): void {
    if (sec_arabe_est_direction()) return;
    $mat = function_exists('matricule_ens_courant') ? matricule_ens_courant() : null;
    if ($mat && db_val("SELECT 1 FROM dispenser_arabe WHERE matricule_ens=? AND id_classe=? AND id_annee=? LIMIT 1", [(int) $mat, $id_classe, $id_annee])) return;
    sec_refuser_acces("Accès refusé : vous n'enseignez aucune matière arabe dans cette classe.");
}

/** Matières de la classe que la personne connectée peut saisir. */
function ar_matieres_saisie(int $id_classe, int $id_annee): array {
    $mats = sec_matieres_arabe_classe($id_classe);
    $ok = sec_matieres_arabe_autorisees($id_classe, $id_annee);
    if ($ok !== null) $mats = array_values(array_filter($mats, fn($m) => in_array((int) $m['id'], $ok, true)));
    return $mats;
}

/** Élèves inscrits dans la classe cette année. */
function ar_eleves(int $id_classe, int $id_annee): array {
    return db_all("SELECT e.id, e.matricule, e.nom, e.prenom, e.sexe, e.date_naiss FROM eleve e
                   JOIN inscription i ON i.id_eleve=e.id AND i.id_classe=? AND i.id_annee=?
                   WHERE e.statut='actif' ORDER BY e.nom, e.prenom", [$id_classe, $id_annee]);
}

/** Cote /20 (A+ … D) et sa couleur — même échelle que la saisie des notes existante. */
function ar_cote(?float $note): array {
    if ($note === null) return ['—', '#6b7280'];
    foreach ([[18, 'A+', '#15803d'], [16, 'A', '#15803d'], [15, 'B+', '#1d4ed8'], [14, 'B', '#1d4ed8'],
              [12, 'C+', '#ca8a04'], [10, 'C', '#d97706']] as [$min, $c, $col]) {
        if ($note >= $min) return [$c, $col];
    }
    return ['D', '#dc2626'];
}

// ══ Statistiques, documents de classe, résultat annuel (13/12/2026) ══════
// Ces pages de la piste française sont réutilisées telles quelles : en mode
// arabe (sec_piste_ar_active(), voir noyau/fonctions.php), leurs moyennes
// viennent des fonctions ci-dessous. Moyenne annuelle : moyenne des trimestres
// où l'élève est classé (ar_moy_annuelle).

/** ar_resultats_trimestre() mémorisé (les pages statistiques l'appellent souvent). */
function ar_resultats_trimestre_cache(int $id_classe, int $id_trim, int $id_annee): array {
    static $cache = [];
    return $cache["$id_classe-$id_trim-$id_annee"] ??= ar_resultats_trimestre($id_classe, $id_trim, $id_annee);
}

/** Trimestres de l'année, dans l'ordre : [['trim' => ligne trimestre, 'res' => résultats arabes de la classe]]. */
function ar_trimestres_annee(int $id_classe, int $id_annee): array {
    $out = [];
    foreach (db_all("SELECT * FROM trimestre WHERE id_annee=? ORDER BY ordre", [$id_annee]) as $t) {
        $out[] = ['trim' => $t, 'res' => ar_resultats_trimestre_cache($id_classe, (int) $t['id'], $id_annee)];
    }
    return $out;
}

/**
 * Moyenne annuelle arabe (règle des pistes arabes, primaire et secondaire,
 * 14/12/2026) : somme des moyennes trimestrielles divisée par le nombre de
 * trimestres ÉVALUÉS pour la classe, sauf ceux ANNULÉS pour l'élève ; un
 * trimestre évalué où il n'a pas de moyenne compte 0, un trimestre où il est
 * non classé compte sa moyenne (zéros d'absence compris). 'classable' : classé
 * à au moins un trimestre.
 */
function ar_moy_annuelle(array $par_trim): array {
    $somme = 0.0; $nb = 0; $classe = false;
    foreach ($par_trim as $t) {
        if (!empty($t['annule']) || empty($t['evalue'])) continue;
        $nb++;
        if ($t['moy'] !== null) $somme += (float) $t['moy'];
        $classe = $classe || !empty($t['classable']);
    }
    return ['moy' => $nb ? $somme / $nb : null, 'nb_evalues' => $nb, 'classable' => $nb > 0 && $classe];
}

/** Situation d'un élève pour un trimestre, au format de ar_moy_annuelle() / pv_moy_annuelle_comp(). */
function ar_trim_eleve(array $res, int $eid): array {
    $m = $res['moy'][$eid] ?? null;
    return ['moy' => $m, 'classable' => !empty($res['classable'][$eid]), 'annule' => !empty($res['annule'][$eid]),
            'evalue' => count(array_filter($res['moy'] ?? [], fn($v) => $v !== null)) > 0];
}

/** Équivalent arabe de calc_moys_classe_periode_comp() : [id_eleve => moyenne] des élèves classés. */
function ar_moys_classe_periode(int $id_classe, int $id_annee, string $vue, int $id_trim, array $eleve_ids): array {
    $moys = [];
    if ($vue === 'annee') {
        $trims = ar_trimestres_annee($id_classe, $id_annee);
        foreach ($eleve_ids as $eid) {
            $r = ar_moy_annuelle(array_map(fn($t) => ar_trim_eleve($t['res'], (int) $eid), $trims));
            if ($r['moy'] !== null && $r['classable']) $moys[(int) $eid] = $r['moy'];
        }
        return $moys;
    }
    if (!$id_trim) return [];
    $res = ar_resultats_trimestre_cache($id_classe, $id_trim, $id_annee);
    foreach ($eleve_ids as $eid) {
        $m = $res['moy'][(int) $eid] ?? null;
        if ($m !== null && !empty($res['classable'][(int) $eid])) $moys[(int) $eid] = $m;
    }
    return $moys;
}

/**
 * Résultats annuels arabes d'une classe (relevé annuel) : moyenne annuelle
 * par matière = moyenne des moyennes trimestrielles de la matière ; moyenne
 * générale annuelle = ar_moy_annuelle() ; rangs.
 */
function ar_resultats_annee(int $id_classe, int $id_annee): array {
    $trims = ar_trimestres_annee($id_classe, $id_annee);
    $base = $trims ? $trims[0]['res'] : ar_resultats_trimestre($id_classe, 0, $id_annee);
    $r = ['matieres' => $base['matieres'], 'eleves' => $base['eleves'], 'groupes' => $base['groupes'], 'trimestres' => [],
          'moy_mat' => [], 'rang_mat' => [], 'moy_trim' => [], 'moy' => [], 'points' => [], 'rang' => [], 'profil' => [],
          'classable' => [], 'annule' => []];
    $coefs = array_map('intval', array_column($base['matieres'], 'coef', 'id'));
    foreach ($trims as $t) $r['trimestres'][] = $t['trim'];
    $par_mat = [];
    foreach ($base['eleves'] as $eid => $e) {
        foreach ($trims as $i => $t) $r['moy_trim'][$eid][$i] = $t['res']['moy'][$eid] ?? null;
        foreach ($coefs as $id_mat => $c) {
            $vals = array_values(array_filter(array_map(fn($t) => $t['res']['moy_mat'][$eid][$id_mat] ?? null, $trims), fn($v) => $v !== null));
            $r['moy_mat'][$eid][$id_mat] = $vals ? array_sum($vals) / count($vals) : null;
            $par_mat[$id_mat][$eid] = $r['moy_mat'][$eid][$id_mat];
        }
        $an = ar_moy_annuelle(array_map(fn($t) => ar_trim_eleve($t['res'], (int) $eid), $trims));
        $r['moy'][$eid] = $an['moy'];
        $r['classable'][$eid] = $an['classable'];
        if ($trims && $an['nb_evalues'] === 0 && count(array_filter($trims, fn($t) => !empty($t['res']['annule'][$eid])))) $r['annule'][$eid] = true;
        $r['points'][$eid] = ar_moyenne_ponderee($r['moy_mat'][$eid], $coefs)[1];
    }
    $r['rang'] = ar_rangs(array_filter($r['moy'], fn($m, $eid) => !empty($r['classable'][$eid]), ARRAY_FILTER_USE_BOTH));
    foreach ($par_mat as $id_mat => $vals) foreach (ar_rangs($vals) as $eid => $rg) $r['rang_mat'][$eid][$id_mat] = $rg;
    $classees = array_values(array_filter($r['moy'], fn($m, $eid) => $m !== null && !empty($r['classable'][$eid]), ARRAY_FILTER_USE_BOTH));
    $admis = count(array_filter($classees, fn($m) => round($m, 2) >= 10));
    $r['profil'] = [
        'effectif' => count($base['eleves']), 'classes' => count($classees),
        'moy_classe' => $classees ? array_sum($classees) / count($classees) : null,
        'premier' => $classees ? max($classees) : null, 'dernier' => $classees ? min($classees) : null,
        'admis' => $admis, 'taux' => $classees ? $admis * 100 / count($classees) : null,
    ];
    return $r;
}

/** Libellé d'une matière arabe pour les statistiques : « TILAWA — التلاوة » (HTML) ou français seul (PDF/Excel cp1252). */
function ar_libelle_matiere(array $m, bool $avec_ar = true): string {
    $fr = trim((string) ($m['libelle_fr'] ?? '')); $ar = trim((string) ($m['libelle_ar'] ?? ''));
    return $avec_ar && $ar !== '' ? ($fr !== '' ? "$fr — $ar" : $ar) : ($fr !== '' ? $fr : $ar);
}

/** Trimestres d'une période statistique : le trimestre en cours, ou ceux de l'année. */
function ar_trims_periode(int $id_annee, string $vue, int $id_trim): array {
    return $vue === 'annee'
        ? array_map('intval', array_column(db_all("SELECT id FROM trimestre WHERE id_annee=? ORDER BY ordre", [$id_annee]), 'id'))
        : ($id_trim ? [$id_trim] : []);
}

/**
 * Onglet « Par matière / Enseignant » : [lignes matière (id_mat, coef, matiere,
 * enseignant), notes [id_mat][id_eleve][] = moyenne trimestrielle de la matière].
 */
function ar_stat_disciplines(int $id_classe, int $id_annee, string $vue, int $id_trim, bool $avec_ar = true): array {
    $profs = ar_enseignants_classe($id_classe, $id_annee);
    $disc = [];
    foreach (sec_matieres_arabe_classe($id_classe) as $m) {
        $disc[] = ['id_mat' => (int) $m['id'], 'coef' => $m['coef'], 'matiere' => ar_libelle_matiere($m, $avec_ar), 'enseignant' => $profs[(int) $m['id']] ?? null];
    }
    $notes = [];
    foreach (ar_trims_periode($id_annee, $vue, $id_trim) as $tid) {
        $res = ar_resultats_trimestre_cache($id_classe, $tid, $id_annee);
        foreach ($res['moy_mat'] as $eid => $mm) foreach ($mm as $id_mat => $v) if ($v !== null) $notes[$id_mat][$eid][] = $v;
    }
    return [$disc, $notes];
}

/** Onglet « Par matière » (plusieurs classes) : [id_mat => ['libelle', 'vals' => [id_eleve => [moyennes trimestrielles]]]]. */
function ar_stat_par_matiere(array $classe_ids, int $id_annee, string $vue, int $id_trim, bool $avec_ar = true): array {
    $par_mat = [];
    foreach ($classe_ids as $cid) {
        [$disc, $notes] = ar_stat_disciplines((int) $cid, $id_annee, $vue, $id_trim, $avec_ar);
        foreach ($disc as $d) {
            if (empty($notes[$d['id_mat']])) continue;
            $par_mat[$d['id_mat']]['libelle'] = $d['matiere'];
            foreach ($notes[$d['id_mat']] as $eid => $vs) foreach ($vs as $v) $par_mat[$d['id_mat']]['vals'][$eid][] = $v;
        }
    }
    return $par_mat;
}

/** Onglet « Enseignants » : enseignant(e)s qui ont au moins une matière arabe cette année. */
function ar_stat_enseignants(int $id_annee, string $val_annee): array {
    return db_all(
        "SELECT e.matricule_ens, e.nom_ens, e.prenom_ens, e.civilite_ens, e.id_grade,
                GROUP_CONCAT(DISTINCT m.libelle_fr ORDER BY m.libelle_fr SEPARATOR ', ') AS matiere_enseignee,
                COUNT(DISTINCT p.id_classe) AS nb_classes, COUNT(DISTINCT p.id_mat) AS nb_matieres,
                MAX(ep.IDClasses) AS classe_pp, MAX(ep.IDClasses) AS id_classe_pp
         FROM dispenser_arabe p
         JOIN enseignant e ON e.matricule_ens = p.matricule_ens
         JOIN matiere_arabe m ON m.id = p.id_mat
         LEFT JOIN enseignat_principal ep ON ep.matricule_ens = e.matricule_ens AND ep.val_annee = ?
         WHERE p.id_annee = ?
         GROUP BY e.matricule_ens ORDER BY e.nom_ens", [$val_annee, $id_annee]);
}

/** Classes où un(e) enseignant(e) a au moins une matière arabe cette année. */
function ar_classes_enseignant(string $mat_ens, int $id_annee): array {
    return db_all("SELECT DISTINCT c.* FROM classe c JOIN dispenser_arabe p ON p.id_classe = c.id AND p.matricule_ens = ? AND p.id_annee = ?
                   WHERE c.archivee = 0 ORDER BY c.ordre, c.designation", [$mat_ens, $id_annee]);
}

/**
 * Relevé de notes (PDF/Excel de conseil_classe/, mode arabe) : [disciplines
 * au format du relevé (id_mat, coef, matiere), moyennes générales des élèves
 * classés, moyennes par matière]. $id_trim = 0 : relevé annuel.
 */
function ar_releve_donnees(int $id_classe, int $id_trim, int $id_annee, bool $avec_ar = false): array {
    $res = $id_trim ? ar_resultats_trimestre_cache($id_classe, $id_trim, $id_annee) : ar_resultats_annee($id_classe, $id_annee);
    $disc = [];
    foreach ($res['matieres'] as $i => $m) {
        $disc[] = ['id_mat' => (int) $m['id'], 'coef' => $m['coef'], 'ordre' => $i, 'matiere' => ar_libelle_matiere($m, $avec_ar)];
    }
    return [$disc, array_filter($res['moy'], fn($v, $eid) => $v !== null && !empty($res['classable'][$eid]), ARRAY_FILTER_USE_BOTH), $res['moy_mat']];
}

/** Décisions automatiques de fin d'année (pas de conseil de classe arabe) : moyenne annuelle ≥ 10 → Admis. */
function ar_decisions_auto(array $moys_annuelles): array {
    $out = [];
    foreach ($moys_annuelles as $eid => $m) $out[(int) $eid] = ['decision' => round($m, 2) >= 10 ? 'Admis' : 'Redoublement', 'observation' => null];
    return $out;
}

/**
 * NIU à imprimer sur le bulletin arabe : seulement un vrai NIU (donné par le
 * ministère). Les identifiants générés par SIGES (« PMC » + sigle de l'école
 * + année + numéro, voir gen_niu() / assoc_niu_base()) et le matricule ne
 * s'impriment pas : case laissée vide (demande du 13/12/2026).
 */
function ar_niu_ministere(array $eleve): string {
    $niu = strtoupper(trim((string) ($eleve['niu'] ?? '')));
    $prefixe = strtoupper((defined('NIU_PREFIXE') && NIU_PREFIXE !== '') ? NIU_PREFIXE : 'PMC');
    if ($niu === '' || preg_match('/^' . preg_quote($prefixe, '/') . '[A-Z0-9]{1,6}\d{6}$/', $niu)) return '';
    return $niu;
}

/**
 * Données du bulletin ANNUEL arabe (13/12/2026), au format attendu par
 * dessiner_bulletin_arabe() : les « évaluations » deviennent les trimestres
 * (id = index 0, 1, 2 ; numero = ordre), les notes sont les moyennes
 * trimestrielles de chaque matière, la moyenne et le rang sont annuels
 * (ar_resultats_annee). 'annuel' => true pilote les libellés du dessin.
 */
function ar_resultats_bulletin_annuel(int $id_classe, int $id_annee): array {
    $an = ar_resultats_annee($id_classe, $id_annee);
    $trims = ar_trimestres_annee($id_classe, $id_annee);
    $r = $an + ['sequences' => [], 'notes' => [], 'moy_seq' => [], 'rang_seq' => [], 'annuel' => true];
    foreach ($trims as $i => $t) $r['sequences'][] = ['id' => $i, 'numero' => (int) $t['trim']['ordre'], 'id_trim' => (int) $t['trim']['id']];
    foreach ($an['eleves'] as $eid => $e) {
        foreach ($trims as $i => $t) {
            foreach ($t['res']['moy_mat'][$eid] ?? [] as $id_mat => $v) if ($v !== null) $r['notes'][$eid][$id_mat][$i] = $v;
            $r['moy_seq'][$eid][$i] = $t['res']['moy'][$eid] ?? null;
            if (isset($t['res']['rang'][$eid])) $r['rang_seq'][$eid][$i] = $t['res']['rang'][$eid];
        }
    }
    return $r;
}

/**
 * QR de vérification des bulletins arabes (13/12/2026) : même signature que
 * les bulletins français du secondaire (secondaire/commun/pdf/verif_lib.php),
 * avec la vue 'ar_trim' (période = id du trimestre) ou 'ar_annee' (période =
 * id de l'année). Lu par secondaire/commun/verif_bulletin_contenu.php.
 */
function ar_bulletin_verif_vue(bool $annuel): string { return $annuel ? 'ar_annee' : 'ar_trim'; }

/**
 * Accès public par le QR (jeton « vh ») : vrai si la signature correspond à
 * CET élève et CETTE période — la personne qui a scanné n'a pas de compte.
 */
function ar_acces_public_bulletin(int $id_eleve, bool $annuel, int $id_periode, string $vh): bool {
    if ($vh === '' || $id_eleve <= 0 || $id_periode <= 0) return false;
    require_once __DIR__ . '/../../pdf/verif_lib.php';
    $e = db_one("SELECT id, matricule FROM eleve WHERE id=?", [$id_eleve]);
    return $e && hash_equals(bulletin_verif_hash($id_eleve, ar_bulletin_verif_vue($annuel), $id_periode, id_affichage_eleve($e)), $vh);
}
