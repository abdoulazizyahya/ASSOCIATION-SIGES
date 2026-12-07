<?php
// Périmètre des SG et censeurs (transaction annulée).
require __DIR__ . '/_amorce.php';

function comme(string $role, int $mat): void {
    $_SESSION['user']['role'] = $role;
    $_SESSION['user']['matricule_ens'] = $mat;
}
function ids_vie_scolaire(): array {
    $ids = array_map('intval', array_column(sec_classes_vie_scolaire(), 'id'));
    sort($ids);
    return $ids;
}
function trie(?array $a): ?array { if ($a !== null) sort($a); return $a; }

$testees = 0;
foreach (['LTM', 'LYBILAM'] as $code) {
    echo " ── $code\n";
    if (!ecole($code)) { echo "  – $code absente\n"; continue; }
    ok(sec_perimetre_dispo(), "$code : table surveillance_perimetre présente");   // hors transaction (CREATE = commit implicite)
    $va = (string) get_annee_active()['libelle'];
    $toutes = array_map('intval', array_column(db_all("SELECT id FROM classe WHERE archivee=0 ORDER BY id"), 'id'));
    $niv = db_one("SELECT code_niveau, COUNT(*) AS n FROM classe WHERE archivee=0 AND code_niveau IS NOT NULL GROUP BY code_niveau ORDER BY n DESC LIMIT 1");
    $mat = (int) db_val("SELECT e.matricule_ens FROM enseignant e WHERE NOT EXISTS (SELECT 1 FROM enseignat_principal p WHERE p.matricule_ens=e.matricule_ens AND p.val_annee=?)
                         AND NOT EXISTS (SELECT 1 FROM sg WHERE sg.matricule_ens=e.matricule_ens) LIMIT 1", [$va]);
    if (count($toutes) < 2 || !$niv || !$mat) { echo "  – données insuffisantes\n"; continue; }
    $testees++;
    $du_niveau = array_map('intval', array_column(db_all("SELECT id FROM classe WHERE archivee=0 AND code_niveau=? ORDER BY id", [$niv['code_niveau']]), 'id'));
    $autre = (int) db_val("SELECT id FROM classe WHERE archivee=0 AND (code_niveau IS NULL OR code_niveau<>?) ORDER BY id LIMIT 1", [$niv['code_niveau']]);

    test_transaction(function () use ($mat, $va, $toutes, $du_niveau, $autre, $niv) {
        db_exec("DELETE FROM surveillance_perimetre WHERE matricule_ens=?", [$mat]);
        db_exec("DELETE FROM dispenser WHERE matricule_ens=? AND val_annee=?", [$mat, $va]);
        $ajouter = fn(string $f, string $p, string $v) => db_exec(
            "INSERT INTO surveillance_perimetre (matricule_ens, fonction, portee, valeur, val_annee) VALUES (?,?,?,?,?)", [$mat, $f, $p, $v, $va]);

        foreach (['SG', 'CENSEUR'] as $f) {
            comme($f, $mat);
            egal(null, sec_perimetre_connecte(), "$f sans périmètre : toutes les classes (null)");
            egal($toutes, ids_vie_scolaire(), "$f sans périmètre : Discipline / Conseil sur toutes les classes");
            egal(null, sec_classes_ids_visibles(), "$f sans périmètre : élèves non restreints");

            $ajouter($f, 'niveau', (string) $niv['code_niveau']);
            egal($du_niveau, trie(sec_perimetre_connecte()), "$f niveau {$niv['code_niveau']} : ses classes seulement");
            egal($du_niveau, ids_vie_scolaire(), "$f niveau : Discipline limitée au niveau");

            if ($autre) {
                $ajouter($f, 'classe', (string) $autre);
                $att = $du_niveau; $att[] = $autre; sort($att);
                egal($att, ids_vie_scolaire(), "$f niveau + une classe d'un autre niveau : union");
                egal($att, trie(sec_classes_ids_visibles()), "$f : liste des élèves limitée au périmètre");
            }

            db_exec("DELETE FROM surveillance_perimetre WHERE matricule_ens=?", [$mat]);
            $sec = (string) db_val("SELECT libelle_section FROM classe WHERE archivee=0 AND libelle_section IS NOT NULL LIMIT 1");
            $de_sec = array_map('intval', array_column(db_all("SELECT id FROM classe WHERE archivee=0 AND libelle_section=? ORDER BY id", [$sec]), 'id'));
            $ajouter($f, 'section', $sec);
            egal($de_sec, ids_vie_scolaire(), "$f section « $sec » : ses classes seulement");

            $ajouter($f, 'tout', '');
            egal(null, sec_perimetre_connecte(), "$f portée « tout » : toutes les classes");
            db_exec("DELETE FROM surveillance_perimetre WHERE matricule_ens=?", [$mat]);
        }

        // Le périmètre est propre à la fonction : celui de SG ne vaut pas pour un compte CENSEUR.
        $ajouter('SG', 'niveau', (string) $niv['code_niveau']);
        comme('CENSEUR', $mat);
        egal(null, sec_perimetre_connecte(), 'périmètre SG sans effet sur le rôle CENSEUR');

        // SG qui enseigne : ses classes de cours s'ajoutent à la liste des élèves, pas à la Discipline.
        if ($autre && !in_array($autre, $du_niveau, true)) {
            $id_mat = (int) db_val("SELECT id_mat FROM discipline WHERE IDClasses=? LIMIT 1", [$autre]);
            if ($id_mat) {
                db_exec("DELETE FROM dispenser WHERE IDClasses=? AND id_mat=? AND val_annee=?", [$autre, $id_mat, $va]);
                db_exec("INSERT INTO dispenser (matricule_ens, IDClasses, id_mat, val_annee) VALUES (?,?,?,?)", [$mat, $autre, $id_mat, $va]);
                comme('SG', $mat);
                ok(in_array($autre, sec_classes_ids_visibles() ?? [], true), 'SG qui enseigne : élèves de sa classe de cours visibles');
                ok(!in_array($autre, ids_vie_scolaire(), true), 'SG qui enseigne : Discipline reste sur son périmètre');
                // PP de cette classe : elle entre dans la Discipline
                db_exec("DELETE FROM enseignat_principal WHERE IDClasses=? AND val_annee=?", [$autre, $va]);
                db_exec("INSERT INTO enseignat_principal (matricule_ens, IDClasses, val_annee) VALUES (?,?,?)", [$mat, $autre, $va]);
                ok(in_array($autre, ids_vie_scolaire(), true), 'SG professeur principal : sa classe entre dans la Discipline');
            }
        }

        // Enseignant sans classe de PP : aucune classe en Discipline (inchangé).
        db_exec("DELETE FROM enseignat_principal WHERE matricule_ens=? AND val_annee=?", [$mat, $va]);
        comme('ENSEIGNANT', $mat);
        egal([], ids_vie_scolaire(), 'enseignant non PP : pas de Discipline');
        comme('PROVISEUR', $mat);
        egal($toutes, ids_vie_scolaire(), 'proviseur : toutes les classes');
    });
}
if (!$testees) passer('aucune école secondaire de test (LTM, LYBILAM) avec données');
