<?php
// Enseignement islamique (secondaire professionnel, 12/12/2026) : références
// d'une école neuve (niveaux, groupes, matières, modèle par niveau repris du
// CEDEV), passage d'une école existante en islamique, ordre d'enseignement.
require __DIR__ . '/_amorce.php';
require_once __DIR__ . '/../noyau/connexion_assoc.php';

echo "  — ordre d'enseignement\n";
egal('islamique', ordre_enseignement_valide('islamique'), 'islamique accepté');
egal('general', ordre_enseignement_valide('autre'), 'valeur inconnue → général');
ok(isset(ORDRES_ENSEIGNEMENT['islamique']), 'islamique proposé à la création');

echo "  — références d'une école neuve (base temporaire)\n";
$l = mysqli_connect(DB_HOST, DB_USER, DB_PASS);
$db = 'zz_test_islamique';
mysqli_query($l, "DROP DATABASE IF EXISTS $db");
mysqli_query($l, "CREATE DATABASE $db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
mysqli_select_db($l, $db);
try {
    mysqli_multi_query($l, file_get_contents(__DIR__ . '/../bd/assoc/schema_ref_ecole_secondaire.sql'));
    do { if ($r = mysqli_store_result($l)) mysqli_free_result($r); } while (mysqli_more_results($l) && mysqli_next_result($l));
    $v = fn(string $q) => mysqli_fetch_row(mysqli_query($l, $q))[0];

    charger_seed_ref_ecole_secondaire($l, 'islamique');
    egal('MISE A NIVEAU,1ERE ANNEE,2EME ANNEE,3EME ANNEE,4EME ANNEE,5EME ANNEE,6EME ANNEE,7EME ANNEE,8EME ANNEE,9EME ANNEE,10EME ANNEE',
         $v("SELECT GROUP_CONCAT(code_niveau ORDER BY ordre_niveau+0) FROM niveau"), 'niveaux : Mise à niveau, 1ère à 10ème année');
    egal('Fr', $v("SELECT GROUP_CONCAT(libelle_section) FROM section_classe"), 'section Fr seulement');
    egal("Matières de base|Matières du second groupe|Matières d'ordre général", $v("SELECT GROUP_CONCAT(libelle_groupe_comp ORDER BY ordre SEPARATOR '|') FROM groupe"), 'trois groupes, dans l\'ordre');
    egal('57', (string) $v("SELECT COUNT(*) FROM matiere"), '57 matières');
    ok((int) $v("SELECT COUNT(*) FROM matiere WHERE libelle = 'Hifzou / Mémorisation'") === 1, 'libellés arabe / français, accents corrigés');
    egal('11', (string) $v("SELECT SUM(coef) FROM discipline_niveau WHERE code_niveau='MISE A NIVEAU'"), 'modèle Mise à niveau : 11 matières coef 1');
    egal('25', (string) $v("SELECT SUM(coef) FROM discipline_niveau WHERE code_niveau='6EME ANNEE'"), 'modèle 6ème année : total des coefficients');
    egal('0', (string) $v("SELECT COUNT(*) FROM discipline_niveau dn LEFT JOIN matiere m ON m.id=dn.id_mat LEFT JOIN groupe g ON g.id_groupe_comp=dn.id_groupe WHERE m.id IS NULL OR g.id_groupe_comp IS NULL"), 'modèle : matières et groupes existent');
    egal('groupe', $v("SELECT mode FROM bulletin_regroupement WHERE id_cycle='1er Cycle'"), 'bulletins regroupés par groupe');
    egal('0', (string) $v("SELECT COUNT(*) FROM niveau WHERE code_niveau IN ('6 eme','2nde','FORM 1','1A')"), 'aucun niveau du général ni du technique');
    ok((int) $v("SELECT COUNT(*) FROM operateur_paiement") > 0, 'partie commune gardée (opérateurs de paiement)');
    $avant = $v("SELECT COUNT(*) FROM matiere") . '/' . $v("SELECT COUNT(*) FROM discipline_niveau") . '/' . $v("SELECT COUNT(*) FROM groupe");
    charger_seed_ref_ecole_secondaire($l, 'islamique');
    egal($avant, $v("SELECT COUNT(*) FROM matiere") . '/' . $v("SELECT COUNT(*) FROM discipline_niveau") . '/' . $v("SELECT COUNT(*) FROM groupe"), 'rejouable : rien en double');

    echo "  — école existante passée en islamique\n";
    mysqli_query($l, "INSERT INTO etablissement (id, nom_fr, ordre_enseignement, langue_enseignement) VALUES (1, 'Test', 'general', 'anglophone')");
    ecole_changer_ordre_langue($l, 'islamique', 'anglophone');
    egal('islamique/francophone', $v("SELECT CONCAT(ordre_enseignement, '/', langue_enseignement) FROM etablissement"), 'islamique, toujours francophone');
    egal($avant, $v("SELECT COUNT(*) FROM matiere") . '/' . $v("SELECT COUNT(*) FROM discipline_niveau") . '/' . $v("SELECT COUNT(*) FROM groupe"), 'références déjà là : rien en double');
} finally {
    mysqli_query($l, "DROP DATABASE IF EXISTS $db");
}
