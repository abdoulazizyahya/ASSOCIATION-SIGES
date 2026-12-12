<?php
// Import d'une répartition des enseignants (12/12/2026) : rapprochement des
// noms d'enseignants et de matières ; bulletin par matière sans regroupement ;
// libellé bilingue non doublé quand la traduction est le même mot.
require __DIR__ . '/_amorce.php';
require_once __DIR__ . '/../secondaire/commun/pages/matieres/_repartition_lib.php';

echo "  — enseignants\n";
$mots = fn(string $n) => array_values(array_filter(explode(' ', rep_norm($n))));
$ens = array_map(fn($i, $n) => ['id' => $i, 'nom' => $n, 'mots' => $mots($n)], [1, 2, 3, 4, 5, 6],
                 ['Nanyongo Grace', 'Maya Samuel', 'Fonyuy Paul', 'Viban Brendaline', 'Yong Shella', 'Ako Bridget']);
egal(1, rep_trouver_enseignant('Nanyongo', $ens), 'nom seul');
egal(2, rep_trouver_enseignant('Maya Samuelle', $ens), 'prénom plus long');
egal(3, rep_trouver_enseignant('Fonguy Paul', $ens), 'une lettre de différence');
egal(4, rep_trouver_enseignant('Viban Brendeline', $ens), 'faute de frappe dans le prénom');
egal(null, rep_trouver_enseignant('Lolita', $ens), 'inconnue');
$ens[] = ['id' => 7, 'nom' => 'Ako Marie', 'mots' => $mots('Ako Marie')];
egal(null, rep_trouver_enseignant('Ako', $ens), 'ambigu : personne');
egal(6, rep_trouver_enseignant('Ako Bridget', $ens), 'ambiguïté levée par le prénom');

echo "  — matières\n";
$cat = array_map(fn($i, $l, $a) => ['id' => $i, 'lib' => $l, 'n' => rep_norm($l), 'actif' => $a], [17, 31, 79, 78, 29, 75],
                 ['COMPUTER SCIENCES', 'SPORTS AND PHYSICAL EDUCATION', 'BUILDING AND CONSTRUCTION', 'ENTREPRENEURSHIP', 'MATHEMATICS', 'BUSINESS MATHEMATICS'], [1, 1, 0, 0, 1, 0]);
egal(17, rep_trouver_matiere('Computer Science', $cat)['id'] ?? null, 'singulier / pluriel');
egal(31, rep_trouver_matiere('Sport and Physical Education', $cat)['id'] ?? null, 'Sport / Sports');
egal(79, rep_trouver_matiere('BCT (Building and Construction)', $cat)['id'] ?? null, 'nom entre parenthèses');
egal(78, rep_trouver_matiere('Entrepreneurship Shop', $cat)['id'] ?? null, 'début du nom');
egal(29, rep_trouver_matiere('Mathematics', $cat)['id'] ?? null, 'Mathematics ≠ Business Mathematics');
egal(75, rep_trouver_matiere('Business Mathematics', $cat)['id'] ?? null, 'Business Mathematics');
egal(null, rep_trouver_matiere('Fashion Design', $cat), 'nouvelle matière');
egal('BUILDING AND CONSTRUCTION', rep_libelle_nouveau('BCT (Building and Construction)'), 'libellé créé');

foreach (assoc_all("SELECT code FROM etablissement WHERE actif=1 AND type_enseignement='secondaire' ORDER BY id") as $e) {
    if (!ecole($e['code']) || est_technique() || !sec_regroupement_dispo()) continue;
    $c = db_one("SELECT c.id, n.id_cycle FROM classe c JOIN niveau n ON n.code_niveau=c.code_niveau
                 WHERE c.archivee=0 AND (SELECT COUNT(DISTINCT id_groupe) FROM discipline WHERE IDClasses=c.id) >= 1 LIMIT 1");
    if (!$c) continue;
    echo "  — base {$e['code']} : sans regroupement\n";
    test_transaction(function () use ($c) {
        db_exec("INSERT INTO bulletin_regroupement (id_cycle, mode) VALUES (?, 'aucun') ON DUPLICATE KEY UPDATE mode='aucun'", [$c['id_cycle']]);
        $d = [['id_mat' => 1, 'ordre' => '3', 'groupe_lib' => 'A'], ['id_mat' => 2, 'ordre' => '1', 'groupe_lib' => 'B'], ['id_mat' => 3, 'ordre' => '2', 'groupe_lib' => 'A']];
        $r = sec_bulletin_regrouper($d, (int) $c['id']);
        egal([2, 3, 1], array_column($r, 'id_mat'), "ordre des matières de la classe");
        egal(1, count(array_unique(array_column($r, 'groupe_lib'))), 'un seul groupe');
    });
    $m = db_one("SELECT " . sec_sql_matiere_bilingue('m') . " AS l FROM (SELECT 'BUSINESS MATHEMATICS' AS libelle, 'Business Mathematics' AS libelle_en, NULL AS code) m");
    egal('BUSINESS MATHEMATICS', $m['l'], 'traduction identique : pas de « X / X »');
    $m = db_one("SELECT " . sec_sql_matiere_bilingue('m') . " AS l FROM (SELECT 'MATHÉMATIQUES' AS libelle, 'Mathematics' AS libelle_en, NULL AS code) m");
    ok(str_contains($m['l'], ' / '), 'traduction différente : libellé bilingue gardé');
    break;
}
