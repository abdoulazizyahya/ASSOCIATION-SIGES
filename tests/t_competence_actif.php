<?php
// Compétences désactivées (migration secondaire v44) : absentes du calcul
// des moyennes, du contrôle des notes et des statistiques ; notes conservées
// et reprises dès la réactivation. Titre court des trimestres.
require __DIR__ . '/_amorce.php';

echo "  — titre des trimestres\n";
egal('1er TRIMESTRE', trimestre_titre(['ordre' => 1, 'libelle' => 'Trimestre 1']), 'ordre 1');
egal('3e TRIMESTRE', trimestre_titre(['ordre' => 3, 'libelle' => 'x']), 'ordre 3');

foreach (assoc_all("SELECT code FROM etablissement WHERE actif=1 AND type_enseignement='secondaire' ORDER BY id") as $e) {
    if (!ecole($e['code']) || est_technique()) continue;
    echo "  — base {$e['code']}\n";
    if (!db_colonne_existe('competence', 'actif')) {
        egal('', sec_comp_actif_sql('c'), 'migration v44 pas encore appliquée : aucun filtre');
        continue;
    }
    egal(' AND c.actif=1', sec_comp_actif_sql('c'), 'filtre SQL');
    $id_annee = (int) (get_annee_active()['id'] ?? 0);
    $trim = get_trimestre_actif();
    // Classe APC avec élèves et au moins 2 compétences actives dans une même matière ce trimestre
    $r = db_one("SELECT k.id id_classe, c.id_matiere, MIN(c.id) id_c1, MAX(c.id) id_c2 FROM classe k
                 JOIN discipline d ON d.IDClasses=k.id
                 JOIN matiere m ON m.id=d.id_mat AND m.actif=1
                 JOIN competence c ON c.id_matiere=d.id_mat AND c.code_niveau=k.code_niveau AND c.id_trim=? AND c.actif=1
                 WHERE k.archivee=0 AND EXISTS (SELECT 1 FROM inscription i JOIN eleve el ON el.id=i.id_eleve AND el.statut='actif'
                                                WHERE i.id_classe=k.id AND i.id_annee=?)
                 GROUP BY k.id, c.id_matiere HAVING COUNT(*) >= 2 LIMIT 1", [(int) ($trim['id'] ?? 0), $id_annee]);
    if (!$r || sec_modele_matieres((int) $r['id_classe'])) { echo "  – aucune classe APC adaptée\n"; continue; }
    $idc = (int) $r['id_classe']; $mat = (int) $r['id_matiere']; $c1 = (int) $r['id_c1']; $c2 = (int) $r['id_c2'];
    $eid = (int) db_val("SELECT i.id_eleve FROM inscription i JOIN eleve el ON el.id=i.id_eleve AND el.statut='actif'
                         WHERE i.id_classe=? AND i.id_annee=? LIMIT 1", [$idc, $id_annee]);
    test_transaction(function () use ($idc, $mat, $c1, $c2, $eid, $trim, $id_annee) {
        db_exec("DELETE FROM note WHERE id_eleve=? AND id_competence IN (?,?)", [$eid, $c1, $c2]);
        db_exec("INSERT INTO note (id_eleve, id_matiere, id_competence, valeur) VALUES (?,?,?,8),(?,?,?,16)", [$eid, $mat, $c1, $eid, $mat, $c2]);
        $moy = function () use ($idc, $mat, $eid, $trim, $id_annee) {
            $d = pv_charger_donnees_comp($idc, (int) $trim['id'], $id_annee);
            return [pv_moy_matiere_comp($eid, $d['competences_par_mat'][$mat] ?? [], $d['notes_idx'], $d['notes_count'], $d['nb_inscrits']),
                    array_column($d['competences_par_mat'][$mat] ?? [], 'id')];
        };
        [$m_avant, $ids] = $moy();
        ok(in_array($c1, array_map('intval', $ids), true), 'compétence active : prise en compte');
        db_exec("UPDATE competence SET actif=0 WHERE id=?", [$c1]);
        [$m_apres, $ids] = $moy();
        ok(!in_array($c1, array_map('intval', $ids), true), 'compétence désactivée : retirée du calcul');
        ok($m_apres !== null && abs($m_apres - $m_avant) > 0.001, "moyenne de la matière recalculée sans elle ($m_avant → $m_apres)");
        egal(2, (int) db_val("SELECT COUNT(*) FROM note WHERE id_eleve=? AND id_competence IN (?,?)", [$eid, $c1, $c2]), 'notes conservées en base');
        [$in_c, $in_cl] = stat_jointures_notes_periode('?');
        $nb = (int) db_val("SELECT COUNT(*) FROM note n JOIN inscription i ON i.id_eleve=n.id_eleve AND i.id_annee=? $in_c $in_cl
                            WHERE n.id_eleve=? AND n.id_competence=?", [$id_annee, (int) $trim['id'], $eid, $c1]);
        egal(0, $nb, 'statistiques : note de la compétence désactivée ignorée');
        db_exec("UPDATE competence SET actif=1 WHERE id=?", [$c1]);
        [$m_retour] = $moy();
        ok(abs($m_retour - $m_avant) < 0.001, 'réactivée : la moyenne revient, notes comprises');
    });
}
