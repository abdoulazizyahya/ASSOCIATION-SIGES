<?php
// secondaire/commun/pages/matieres/_repartition_lib.php — import d'une
// « répartition des enseignants » Excel (12/12/2026, Collège polyvalent
// Divine Faith) : matières, coefficients et enseignants de chaque classe.
//
// Format lu (une ou plusieurs feuilles, ex. « Forms 1-2 », « Forms 3-5ﾠ») :
//   Discipline | Coefficient | Form 1 | Form 2 …
//   French     | 4           | Doreen | Doreen
// Une colonne par classe (nom de la classe ou de son niveau : « Form 1 » vaut
// pour toutes les classes du niveau FORM 1) ; la case = l'enseignant. La
// matière est mise dans toutes les classes de la feuille ; case vide = pas
// d'enseignant indiqué (l'affectation existante est gardée).
// Import en deux temps : rep_analyser() (aperçu, rien d'écrit), puis
// rep_enregistrer().

/** Texte comparable : majuscules sans accents, ponctuation → espace. */
function rep_norm(?string $s): string {
    $s = mb_strtoupper(sans_accents(trim((string) $s)), 'UTF-8');
    return trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Z0-9]+/', ' ', $s)));
}

/** Mot sans « S » final (COMPUTER SCIENCE = COMPUTER SCIENCES, SPORT = SPORTS). */
function rep_sans_pluriel(string $n): string {
    return implode(' ', array_map(fn($w) => strlen($w) > 3 ? rtrim($w, 'S') : $w, explode(' ', $n)));
}

/** Deux mots de nom désignent-ils la même personne ? (préfixe ou une faute de frappe) */
function rep_mots_proches(string $a, string $b): bool {
    if ($a === $b) return true;
    if (min(strlen($a), strlen($b)) >= 4 && (str_starts_with($a, $b) || str_starts_with($b, $a))) return true;
    return min(strlen($a), strlen($b)) >= 5 && levenshtein($a, $b) <= 1;
}

/**
 * Enseignant de SIGES désigné par $nom (« Nanyongo », « Maya Samuelle »,
 * « Fonguy Paul »…) : chaque mot du fichier doit correspondre à un mot du
 * nom complet ; retenu seulement s'il est le seul dans ce cas.
 * @param array $ens [[id, mots[]], …]
 */
function rep_trouver_enseignant(string $nom, array $ens): ?int {
    $mots = array_values(array_filter(explode(' ', rep_norm($nom))));
    if (!$mots) return null;
    $exact = array_filter($ens, fn($e) => $e['mots'] === $mots);
    if (count($exact) === 1) return current($exact)['id'];
    $ok = array_filter($ens, function ($e) use ($mots) {
        foreach ($mots as $m) {
            $trouve = false;
            foreach ($e['mots'] as $w) if (rep_mots_proches($m, $w)) { $trouve = true; break; }
            if (!$trouve) return false;
        }
        return true;
    });
    return count($ok) === 1 ? current($ok)['id'] : null;
}

/**
 * Matière du catalogue (section de la classe) désignée par $lib : nom exact,
 * puis sans pluriel, puis contenu des parenthèses (« BCT (Building and
 * Construction) »), puis début de nom (« Entrepreneurship Shop »).
 * @param array $cat [[id, n, actif], …] matières de la section
 */
function rep_trouver_matiere(string $lib, array $cat): ?array {
    $n = rep_norm($lib);
    if ($n === '') return null;
    $essais = [fn($c) => $c['n'] === $n,
               fn($c) => rep_sans_pluriel($c['n']) === rep_sans_pluriel($n)];
    if (preg_match('/\(([^)]+)\)/', $lib, $p) && ($np = rep_norm($p[1])) !== '') {
        $essais[] = fn($c) => rep_sans_pluriel($c['n']) === rep_sans_pluriel($np);
    }
    $essais[] = fn($c) => str_starts_with($n . ' ', $c['n'] . ' ') || str_starts_with($c['n'] . ' ', $n . ' ');
    foreach ($essais as $f) {
        $t = array_values(array_filter($cat, $f));
        if (count($t) === 1) return $t[0];
        if (count($t) > 1) {   // plusieurs : la matière active d'abord
            $act = array_values(array_filter($t, fn($c) => $c['actif']));
            if (count($act) === 1) return $act[0];
        }
    }
    return null;
}

/** Libellé de matière à créer : « BCT (Building and Construction) » → « BUILDING AND CONSTRUCTION ». */
function rep_libelle_nouveau(string $lib): string {
    if (preg_match('/\(([^)]+)\)/', $lib, $p) && trim($p[1]) !== '') $lib = $p[1];
    return mb_strtoupper(trim(preg_replace('/\s+/', ' ', $lib)), 'UTF-8');
}

/**
 * Analyse le fichier : rien n'est écrit. Retour : ['erreur'] ou
 * ['classes' => [id => [designation, section, lignes[], retirees[], gardees[]]],
 *  'nouvelles' => [cle => libellé], 'reactivees' => [id => libellé],
 *  'inconnus' => [cle => nom], 'avert' => [], 'cycles' => [id_cycle…]].
 */
function rep_analyser(string $fichier, bool $remplacer): array {
    $r = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($fichier);
    $r->setReadDataOnly(true);
    $wb = $r->load($fichier);

    $classes = db_all("SELECT c.id, c.designation, c.code_niveau, c.libelle_section, n.libelle_niv, n.id_cycle
                       FROM classe c LEFT JOIN niveau n ON n.code_niveau = c.code_niveau
                       WHERE c.archivee = 0 ORDER BY c.designation");
    $trouver_classes = function (string $entete) use ($classes): array {
        $n = rep_norm($entete);
        $t = array_filter($classes, fn($c) => rep_norm($c['designation']) === $n);
        if (!$t) $t = array_filter($classes, fn($c) => rep_norm($c['code_niveau']) === $n || rep_norm($c['libelle_niv']) === $n);
        return array_values($t);
    };
    $ens = [];
    foreach (db_all("SELECT matricule_ens, TRIM(CONCAT(nom_ens, ' ', COALESCE(prenom_ens, ''))) AS nom FROM enseignant
                     WHERE COALESCE(statut_ens, '') <> 'systeme'") as $e) {
        $ens[] = ['id' => (int) $e['matricule_ens'], 'nom' => $e['nom'], 'mots' => array_values(array_filter(explode(' ', rep_norm($e['nom']))))];
    }
    $noms_ens = array_column($ens, 'nom', 'id');
    $catalogues = [];   // par section
    $catalogue = function (string $section) use (&$catalogues): array {
        return $catalogues[$section] ??= array_map(fn($m) => ['id' => (int) $m['id'], 'lib' => $m['libelle'], 'n' => rep_norm($m['libelle']), 'actif' => (int) $m['actif']],
            db_all("SELECT id, libelle, actif FROM matiere WHERE libelle_section = ? OR libelle_section IS NULL OR libelle_section = '' ORDER BY actif DESC, id", [$section]));
    };

    $res = ['classes' => [], 'nouvelles' => [], 'reactivees' => [], 'inconnus' => [], 'avert' => [], 'cycles' => []];
    foreach ($wb->getAllSheets() as $ws) {
        $rows = $ws->toArray(null, true, true, false);
        // Ligne d'en-tête : celle qui porte « Discipline » (ou Matière / Subject).
        $hl = null; $cD = $cC = null;
        foreach (array_slice($rows, 0, 15, true) as $i => $row) {
            foreach ($row as $ci => $v) {
                $n = rep_norm((string) $v);
                if (in_array($n, ['DISCIPLINE', 'DISCIPLINES', 'MATIERE', 'MATIERES', 'SUBJECT', 'SUBJECTS'], true)) { $hl = $i; $cD = $ci; }
                if (in_array($n, ['COEFFICIENT', 'COEFFICIENTS', 'COEF', 'COEFF'], true)) $cC = $ci;
            }
            if ($hl !== null) break;
        }
        if ($hl === null || $cC === null) { $res['avert'][] = "Feuille « {$ws->getTitle()} » ignorée : pas de colonnes « Discipline » et « Coefficient »."; continue; }
        $cols = [];   // indice de colonne => [classes]
        foreach ($rows[$hl] as $ci => $v) {
            if ($ci === $cD || $ci === $cC || trim((string) $v) === '') continue;
            $t = $trouver_classes((string) $v);
            if (!$t) { $res['avert'][] = "Feuille « {$ws->getTitle()} » : colonne « $v » ignorée (aucune classe de ce nom ou de ce niveau)."; continue; }
            $cols[$ci] = $t;
        }
        foreach ($rows as $i => $row) {
            if ($i <= $hl) continue;
            $lib = trim((string) ($row[$cD] ?? ''));
            if ($lib === '') continue;
            $num = $i + 1;
            $coef = (int) round((float) str_replace(',', '.', (string) ($row[$cC] ?? '')));
            if ($coef < 1 || $coef > 10) { $res['avert'][] = "« {$ws->getTitle()} » ligne $num ($lib) : coefficient absent ou hors 1–10, ligne ignorée."; continue; }
            foreach ($cols as $ci => $cls) {
                $nom_ens = trim(preg_replace('/\s+/', ' ', (string) ($row[$ci] ?? '')));
                foreach ($cls as $c) {
                    $id = (int) $c['id'];
                    $res['classes'][$id] ??= ['designation' => $c['designation'], 'section' => (string) $c['libelle_section'], 'lignes' => [], 'retirees' => [], 'gardees' => []];
                    if ($c['id_cycle'] !== null && !in_array($c['id_cycle'], $res['cycles'], true)) $res['cycles'][] = $c['id_cycle'];
                    $m = rep_trouver_matiere($lib, $catalogue((string) $c['libelle_section']));
                    $cle_nv = $m ? null : rep_norm(rep_libelle_nouveau($lib)) . '|' . $c['libelle_section'];
                    if ($cle_nv) $res['nouvelles'][$cle_nv] = ['lib' => rep_libelle_nouveau($lib), 'section' => (string) $c['libelle_section']];
                    elseif (!$m['actif']) $res['reactivees'][$m['id']] = $m['lib'];
                    $id_ens = $nom_ens !== '' ? rep_trouver_enseignant($nom_ens, $ens) : null;
                    if ($nom_ens !== '' && !$id_ens) $res['inconnus'][rep_norm($nom_ens)] = $nom_ens;
                    if ($m && isset(array_column($res['classes'][$id]['lignes'], null, 'id_mat')[$m['id']])) {
                        $res['avert'][] = "{$c['designation']} : « $lib » désigne la même matière qu'une ligne précédente ({$m['lib']}), ligne ignorée.";
                        continue;
                    }
                    $res['classes'][$id]['lignes'][] = [
                        'fichier' => $lib, 'id_mat' => $m['id'] ?? null, 'matiere' => $m['lib'] ?? rep_libelle_nouveau($lib), 'nouvelle' => $cle_nv,
                        'coef' => $coef, 'ens_fichier' => $nom_ens, 'id_ens' => $id_ens, 'ens' => $id_ens ? $noms_ens[$id_ens] : '',
                    ];
                }
            }
        }
    }
    if (!$res['classes']) return ['erreur' => "Aucune classe reconnue : la ligne d'en-tête doit porter « Discipline », « Coefficient » puis une colonne par classe (ex. « Form 1 »)." . ($res['avert'] ? ' ' . implode(' ', $res['avert']) : '')];

    // État actuel de chaque classe : coefficient et enseignant en place, matières à retirer.
    $val_annee = (string) (get_annee_active()['libelle'] ?? '');
    $id_annee  = (int) (get_annee_active()['id'] ?? 0);
    foreach ($res['classes'] as $id => &$cl) {
        $actuel = [];
        foreach (db_all("SELECT d.id_mat, d.coef, m.libelle, disp.matricule_ens,
                                (SELECT COUNT(*) FROM note n JOIN inscription i ON i.id_eleve = n.id_eleve AND i.id_classe = d.IDClasses AND i.id_annee = ?
                                   JOIN sequence s ON s.id = n.id_seq JOIN trimestre t ON t.id = s.id_trim AND t.id_annee = i.id_annee
                                  WHERE n.id_matiere = d.id_mat) AS nb_notes
                         FROM discipline d JOIN matiere m ON m.id = d.id_mat
                         LEFT JOIN dispenser disp ON disp.IDClasses = d.IDClasses AND disp.id_mat = d.id_mat AND disp.val_annee = ?
                         WHERE d.IDClasses = ? ORDER BY d.ordre + 0", [$id_annee, $val_annee, $id]) as $d) $actuel[(int) $d['id_mat']] = $d;
        foreach ($cl['lignes'] as &$l) {
            $a = $l['id_mat'] ? ($actuel[$l['id_mat']] ?? null) : null;
            $l['coef_avant'] = $a ? (int) $a['coef'] : null;
            $l['ens_avant']  = $a && $a['matricule_ens'] ? ($noms_ens[(int) $a['matricule_ens']] ?? '') : '';
        }
        unset($l);
        if ($remplacer) {
            $gardes = array_filter(array_column($cl['lignes'], 'id_mat'));
            foreach ($actuel as $id_mat => $d) {
                if (in_array($id_mat, $gardes, true)) continue;
                if ((int) $d['nb_notes']) $cl['gardees'][] = $d['libelle'] . ' (' . $d['nb_notes'] . ' note(s))';
                else $cl['retirees'][$id_mat] = $d['libelle'];
            }
        }
    }
    unset($cl);
    return $res;
}

/**
 * Applique une analyse. $opt : remplacer (retirer les matières absentes du
 * fichier), creer_ens (ajouter les enseignants inconnus dans Ressources
 * humaines), sans_groupe (bulletins des cycles concernés sans regroupement).
 * Retour : statistiques.
 */
function rep_enregistrer(array $an, array $opt): array {
    $st = ['matieres_creees' => [], 'reactivees' => 0, 'ajoutees' => 0, 'modifiees' => 0, 'retirees' => 0, 'affectations' => 0, 'ens_crees' => []];
    $val_annee = (string) (get_annee_active()['libelle'] ?? '');
    $ordre_trim = sec_ordre_trimestre_courant();

    // Matières nouvelles et matières désactivées du catalogue.
    $id_nouvelle = [];
    foreach ($an['nouvelles'] as $cle => $nv) {
        $id = db_val("SELECT id FROM matiere WHERE UPPER(TRIM(libelle)) = ? AND libelle_section = ? LIMIT 1", [$nv['lib'], $nv['section']]);
        if (!$id) {
            $ordre = (int) db_val("SELECT COALESCE(MAX(ordre), 0) + 1 FROM matiere");
            // Pas de traduction : elle s'ajoute dans Matières → Traductions (sinon « X / X » au bulletin).
            db_exec("INSERT INTO matiere (libelle, libelle_en, code, ordre, libelle_section, actif) VALUES (?, NULL, NULL, ?, ?, 1)",
                    [$nv['lib'], $ordre, $nv['section'] ?: null]);
            $id = db_last_id();
            $st['matieres_creees'][] = $nv['lib'];
        } else {
            db_exec("UPDATE matiere SET actif = 1 WHERE id = ?", [(int) $id]);
        }
        $id_nouvelle[$cle] = (int) $id;
    }
    foreach (array_keys($an['reactivees']) as $id) { db_exec("UPDATE matiere SET actif = 1 WHERE id = ?", [(int) $id]); $st['reactivees']++; }

    // Enseignants absents de Ressources humaines.
    $id_inconnu = [];
    if (!empty($opt['creer_ens'])) {
        foreach ($an['inconnus'] as $cle => $nom) {
            $nom = trim($nom);   // écrit comme dans le fichier, comme les autres fiches
            $id = db_val("SELECT matricule_ens FROM enseignant WHERE UPPER(TRIM(CONCAT(nom_ens, ' ', IFNULL(prenom_ens, '')))) = ? LIMIT 1", [mb_strtoupper($nom, 'UTF-8')]);
            if (!$id) {
                db_exec("INSERT INTO enseignant (nom_ens, id_fonction) VALUES (?, 'ENSEIGNANT')", [$nom]);
                $id = db_last_id();
                sec_creer_compte_fiche((int) $id);
                $st['ens_crees'][] = $nom;
            }
            $id_inconnu[$cle] = (int) $id;
        }
    }

    foreach ($an['classes'] as $id_classe => $cl) {
        $id_classe = (int) $id_classe;
        // Groupe : celui de la matière si elle est déjà dans la classe, sinon le
        // groupe le plus utilisé de la classe, sinon le premier proposable.
        $grp_classe = (int) (db_val("SELECT id_groupe FROM discipline WHERE IDClasses = ? GROUP BY id_groupe ORDER BY COUNT(*) DESC LIMIT 1", [$id_classe])
                      ?: (sec_groupes_classe($id_classe)[0]['id_groupe_comp'] ?? 0));
        if (!empty($opt['remplacer'])) {
            foreach (array_keys($cl['retirees']) as $id_mat) if (sec_retirer_matiere_classe($id_classe, (int) $id_mat) === true) $st['retirees']++;
        }
        $rang = 0;
        $places = [];
        foreach ($cl['lignes'] as $l) {
            $id_mat = $l['id_mat'] ?: ($id_nouvelle[$l['nouvelle']] ?? 0);
            if (!$id_mat) continue;
            $rang++;
            $places[] = $id_mat;
            if (db_val("SELECT COUNT(*) FROM discipline WHERE IDClasses = ? AND id_mat = ?", [$id_classe, $id_mat])) {
                if ((int) $l['coef_avant'] !== (int) $l['coef']) $st['modifiees']++;
                db_exec("UPDATE discipline SET coef = ?, ordre = ? WHERE IDClasses = ? AND id_mat = ?", [$l['coef'], (string) $rang, $id_classe, $id_mat]);
            } elseif ($grp_classe) {
                db_exec("INSERT INTO discipline (id_mat, IDClasses, id_groupe, coef, ordre) VALUES (?, ?, ?, ?, ?)", [$id_mat, $id_classe, $grp_classe, $l['coef'], (string) $rang]);
                $st['ajoutees']++;
            }
            $id_ens = $l['id_ens'] ?: ($l['ens_fichier'] !== '' ? ($id_inconnu[rep_norm($l['ens_fichier'])] ?? 0) : 0);
            if ($id_ens) {
                $en_cours = db_val("SELECT matricule_ens FROM dispenser WHERE IDClasses = ? AND id_mat = ? AND val_annee = ?", [$id_classe, $id_mat, $val_annee]);
                if ((int) $en_cours !== $id_ens) {
                    // Première affectation : dès le 1er trimestre ; changement : à partir du trimestre en cours.
                    sec_affecter_enseignant($id_classe, $id_mat, $val_annee, $id_ens, $en_cours === null ? 1 : $ordre_trim);
                    $st['affectations']++;
                }
            }
        }
        // Les matières gardées (notes déjà saisies) passent après celles du fichier.
        foreach (db_all("SELECT id_mat FROM discipline WHERE IDClasses = ? ORDER BY ordre + 0", [$id_classe]) as $d) {
            if (in_array((int) $d['id_mat'], $places, true)) continue;
            db_exec("UPDATE discipline SET ordre = ? WHERE IDClasses = ? AND id_mat = ?", [(string) ++$rang, $id_classe, (int) $d['id_mat']]);
        }
    }

    if (!empty($opt['sans_groupe']) && sec_regroupement_dispo()) {
        foreach ($an['cycles'] as $cy) db_exec("INSERT INTO bulletin_regroupement (id_cycle, mode) VALUES (?, 'aucun') ON DUPLICATE KEY UPDATE mode = VALUES(mode)", [$cy]);
    }
    return $st;
}
