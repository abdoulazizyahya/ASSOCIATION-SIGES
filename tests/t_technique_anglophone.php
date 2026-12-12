<?php
// Technique anglophone (12/12/2026) : références d'une école neuve (FORM 1-5,
// matières, modèle par niveau, bulletins sans regroupement), technique
// bilingue (groupes francophones gardés), libellé anglais des bulletins
// techniques.
require __DIR__ . '/_amorce.php';
require_once __DIR__ . '/../noyau/connexion_assoc.php';

echo "  — libellé de matière au bulletin technique\n";
$GLOBALS['_bulletin_en'] = true;
egal('BUSINESS MATHEMATICS', sec_libelle_matiere_bulletin(['matiere' => 'BUSINESS MATHEMATICS', 'matiere_en' => 'Business Mathematics']), 'traduction identique : nom gardé');
egal('Mathematics', sec_libelle_matiere_bulletin(['matiere' => 'Mathématiques', 'matiere_en' => 'Mathematics']), 'bulletin anglais : traduction');
$GLOBALS['_bulletin_en'] = false;
egal('Mathématiques', sec_libelle_matiere_bulletin(['matiere' => 'Mathématiques', 'matiere_en' => 'Mathematics']), 'bulletin français : nom');

echo "  — références d'une école neuve (base temporaire)\n";
$l = mysqli_connect(DB_HOST, DB_USER, DB_PASS);
$db = 'zz_test_technique_an';
mysqli_query($l, "DROP DATABASE IF EXISTS $db");
mysqli_query($l, "CREATE DATABASE $db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
mysqli_select_db($l, $db);
try {
    mysqli_multi_query($l, file_get_contents(__DIR__ . '/../bd/assoc/schema_ref_ecole_secondaire.sql'));
    do { if ($r = mysqli_store_result($l)) mysqli_free_result($r); } while (mysqli_more_results($l) && mysqli_next_result($l));
    $v = fn(string $q) => mysqli_fetch_row(mysqli_query($l, $q))[0];
    $vider = function () use ($l) { foreach (['discipline_niveau', 'matiere', 'niveau', 'groupe', 'section_classe', 'bulletin_regroupement', 'filiere', 'serie'] as $t) mysqli_query($l, "DELETE FROM $t"); };

    charger_seed_ref_ecole_secondaire($l, 'technique', 'anglophone');
    egal('FORM 1,FORM 2,FORM 3,FORM 4,FORM 5', $v("SELECT GROUP_CONCAT(code_niveau ORDER BY ordre_niveau+0) FROM niveau"), 'anglophone : niveaux FORM 1-5 seulement');
    egal('An', $v("SELECT GROUP_CONCAT(libelle_section) FROM section_classe"), 'anglophone : section An seulement');
    egal('48', (string) $v("SELECT SUM(coef) FROM discipline_niveau WHERE code_niveau='FORM 1'"), 'modèle FORM 1 : total des coefficients');
    egal('57', (string) $v("SELECT SUM(coef) FROM discipline_niveau WHERE code_niveau='FORM 5'"), 'modèle FORM 5 : total des coefficients');
    egal('0', (string) $v("SELECT COUNT(*) FROM discipline_niveau dn LEFT JOIN matiere m ON m.id=dn.id_mat WHERE m.id IS NULL"), 'modèle : toutes les matières existent');
    egal('aucun', $v("SELECT mode FROM bulletin_regroupement WHERE id_cycle='1er Cycle'"), 'bulletins sans regroupement');
    $avant = $v("SELECT COUNT(*) FROM matiere");
    charger_seed_ref_ecole_secondaire($l, 'technique', 'anglophone');
    egal($avant, $v("SELECT COUNT(*) FROM matiere"), 'rejouable : aucune matière en double');

    $vider();
    charger_seed_ref_ecole_secondaire($l, 'technique', 'bilingue');
    ok((int) $v("SELECT COUNT(*) FROM niveau WHERE code_niveau IN ('1A','FORM 1')") === 2, 'bilingue : niveaux francophones et anglophones');
    egal('0', (string) $v("SELECT COUNT(*) FROM bulletin_regroupement"), 'bilingue : 1A-4A gardent leurs groupes');

    $vider();
    charger_seed_ref_ecole_secondaire($l, 'technique', 'francophone');
    egal('0', (string) $v("SELECT COUNT(*) FROM niveau WHERE code_niveau LIKE 'FORM%'"), 'francophone : pas de FORM');
    egal('1', (string) $v("SELECT COUNT(*) FROM operateur_paiement WHERE id = 'CASH'"), 'opérateur « Espèces » gardé (paiements possibles)');
} finally {
    mysqli_query($l, "DROP DATABASE IF EXISTS $db");
}
