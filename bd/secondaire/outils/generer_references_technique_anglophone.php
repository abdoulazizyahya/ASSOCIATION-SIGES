<?php
// =====================================================================
//  bd/secondaire/outils/generer_references_technique_anglophone.php
//  (outil de développement, 12/12/2026)
//  Régénère les DONNÉES DE RÉFÉRENCE du secondaire TECHNIQUE ANGLOPHONE à
//  partir d'une école de référence (Collège polyvalent Divine Faith, après
//  import de sa répartition des enseignants) :
//    - section « An », niveaux FORM 1 à FORM 5 (1er cycle) ;
//    - un groupe de matières (bulletin sans regroupement) ;
//    - les matières (libellés anglais) ;
//    - le modèle « Matières par niveau » (discipline_niveau) : pour chaque
//      niveau, les matières de la classe la plus complète, avec coefficient
//      et ordre du bulletin.
//  Écrit bd/assoc/seed_ref_ecole_technique_anglophone.sql, chargé à la
//  création d'une école technique anglophone ou bilingue
//  (charger_seed_ref_ecole_secondaire()) et au passage d'une école en
//  technique anglophone (Association → Modifier).
//  Le fichier n'utilise aucun identifiant fixe (matières et groupe
//  retrouvés par leur nom) : rejouable sur une école qui a déjà des données.
//  Usage : php bd/secondaire/outils/generer_references_technique_anglophone.php <base_de_reference>
// =====================================================================
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("Outil en ligne de commande uniquement.\n"); }
require_once __DIR__ . '/../../../config/config.php';

$base = $argv[1] ?? '';
if (!preg_match('/^[A-Za-z0-9_]+$/', $base)) exit("Usage : php " . basename(__FILE__) . " <base_de_reference>\n");
$racine = realpath(__DIR__ . '/../../..') . '/';
$pdo = new PDO('mysql:host=' . DB_HOST . ";dbname=$base;charset=utf8mb4", DB_USER, DB_PASS,
               [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$q = fn($v) => $v === null ? 'NULL' : "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], (string) $v) . "'";

$GROUPE = ['SUBJECTS', 'SUBJECTS'];   // libellé FR / EN du groupe unique
$niveaux = $pdo->query("SELECT DISTINCT n.code_niveau, n.libelle_niv, n.ordre_niveau FROM niveau n JOIN classe c ON c.code_niveau = n.code_niveau
                        WHERE c.archivee = 0 AND c.libelle_section = 'An' AND n.code_niveau LIKE 'FORM %' ORDER BY n.code_niveau")->fetchAll();
if (!$niveaux) exit("Aucune classe FORM anglophone dans $base.\n");

$modele = []; $matieres = [];
foreach ($niveaux as $n) {
    // Classe la plus complète du niveau.
    $id = $pdo->query("SELECT c.id FROM classe c WHERE c.archivee = 0 AND c.libelle_section = 'An' AND c.code_niveau = " . $q($n['code_niveau']) . "
                       ORDER BY (SELECT COUNT(*) FROM discipline d WHERE d.IDClasses = c.id) DESC, c.id LIMIT 1")->fetchColumn();
    $rang = 0;
    foreach ($pdo->query("SELECT m.libelle, m.libelle_en, d.coef FROM discipline d JOIN matiere m ON m.id = d.id_mat AND m.actif = 1
                          WHERE d.IDClasses = " . (int) $id . " ORDER BY d.ordre + 0, m.libelle") as $d) {
        $lib = trim(preg_replace('/\s+/u', ' ', $d['libelle']));
        $matieres[$lib] = $d['libelle_en'] !== null && strcasecmp(trim($d['libelle_en']), $lib) !== 0 ? trim($d['libelle_en']) : null;
        $modele[] = [$n['code_niveau'], $lib, (int) $d['coef'], ++$rang];
    }
}

$sql = "-- bd/assoc/seed_ref_ecole_technique_anglophone.sql\n"
     . "-- Références pédagogiques d'une école secondaire TECHNIQUE ANGLOPHONE : section An,\n"
     . "-- niveaux FORM 1-5, groupe unique, matières et modèle « Matières par niveau »\n"
     . "-- (coefficients et ordre du bulletin) — repris du Collège polyvalent Divine Faith\n"
     . "-- (répartition des enseignants 2026-2027). Bulletins sans regroupement.\n"
     . "-- Chargé par connexion_assoc.php::charger_seed_ref_ecole_secondaire() (école technique\n"
     . "-- anglophone ou bilingue) et charger_seed_technique_anglophone(). Aucun identifiant\n"
     . "-- fixe : rejouable, ne crée que ce qui manque, ne modifie rien d'existant.\n"
     . "-- GÉNÉRÉ par bd/secondaire/outils/generer_references_technique_anglophone.php — ne pas éditer.\n\n";
// Tables créées par les migrations v39 : présentes même sur une base pas encore migrée.
$sql .= "CREATE TABLE IF NOT EXISTS `discipline_niveau` (\n"
      . "  `code_niveau` varchar(25) NOT NULL, `id_serie` int unsigned NOT NULL DEFAULT 0, `id_filiere` varchar(30) NOT NULL DEFAULT '',\n"
      . "  `libelle_section` varchar(50) NOT NULL DEFAULT 'Fr', `id_mat` int unsigned NOT NULL, `id_groupe` int NOT NULL,\n"
      . "  `coef` int NOT NULL DEFAULT 1, `ordre` int NOT NULL DEFAULT 1,\n"
      . "  PRIMARY KEY (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`), KEY `idx_discniv_mat` (`id_mat`)\n"
      . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n"
      . "CREATE TABLE IF NOT EXISTS `bulletin_regroupement` (\n"
      . "  `id_cycle` varchar(50) NOT NULL, `mode` varchar(20) NOT NULL DEFAULT 'groupe', PRIMARY KEY (`id_cycle`)\n"
      . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";
$sql .= "INSERT IGNORE INTO `section_classe` (`libelle_section`) VALUES ('An');\n\n";
$sql .= "INSERT IGNORE INTO `niveau` (`code_niveau`, `libelle_niv`, `id_cycle`, `ordre_niveau`) VALUES\n"
      . implode(",\n", array_map(fn($n, $i) => "(" . $q($n['code_niveau']) . ", " . $q($n['code_niveau']) . ", '1er Cycle', " . $q((string) ($i + 1)) . ")", $niveaux, array_keys($niveaux))) . ";\n\n";
$sql .= "INSERT INTO `groupe` (`libelle_groupe_comp`, `libelle_en`, `id_section`, `ordre`)\n"
      . "SELECT {$q($GROUPE[0])}, NULL, 'An', 1 FROM DUAL\n"
      . "WHERE NOT EXISTS (SELECT 1 FROM `groupe` WHERE `id_section` = 'An');\n\n";
$i = 0;
foreach ($matieres as $lib => $en) {
    $sql .= "INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, {$q($lib)}, {$q($en)}, 'An', " . (++$i) . ", 1 FROM DUAL\n"
          . "  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = {$q($lib)} AND `libelle_section` = 'An');\n";
}
$sql .= "-- Matières de référence désactivées (ancienne configuration) : réactivées.\n"
      . "UPDATE `matiere` SET `actif` = 1 WHERE `libelle_section` = 'An' AND `libelle` IN (" . implode(', ', array_map($q, array_keys($matieres))) . ");\n\n";
$sql .= "-- Modèle « Matières par niveau » : niveau, matière, coefficient, ordre.\n";
foreach ($modele as [$niv, $lib, $coef, $ordre]) {
    $sql .= "INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)\n"
          . "  SELECT {$q($niv)}, 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), $coef, $ordre\n"
          . "  FROM `matiere` m WHERE m.`libelle` = {$q($lib)} AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;\n";
}
$sql .= "\n-- Bulletins du 1er cycle sans regroupement (une seule liste, un seul total).\n"
      . "INSERT IGNORE INTO `bulletin_regroupement` (`id_cycle`, `mode`) VALUES ('1er Cycle', 'aucun');\n";

file_put_contents($racine . 'bd/assoc/seed_ref_ecole_technique_anglophone.sql', $sql);
echo "bd/assoc/seed_ref_ecole_technique_anglophone.sql : " . count($niveaux) . " niveaux, " . count($matieres) . " matières, " . count($modele) . " lignes de modèle.\n";
