-- bd/assoc/seed_ref_ecole_technique_anglophone.sql
-- Références pédagogiques d'une école secondaire TECHNIQUE ANGLOPHONE : section An,
-- niveaux FORM 1-5, groupe unique, matières et modèle « Matières par niveau »
-- (coefficients et ordre du bulletin) — repris du Collège polyvalent Divine Faith
-- (répartition des enseignants 2026-2027). Bulletins sans regroupement.
-- Chargé par connexion_assoc.php::charger_seed_ref_ecole_secondaire() (école technique
-- anglophone ou bilingue) et charger_seed_technique_anglophone(). Aucun identifiant
-- fixe : rejouable, ne crée que ce qui manque, ne modifie rien d'existant.
-- GÉNÉRÉ par bd/secondaire/outils/generer_references_technique_anglophone.php — ne pas éditer.

CREATE TABLE IF NOT EXISTS `discipline_niveau` (
  `code_niveau` varchar(25) NOT NULL, `id_serie` int unsigned NOT NULL DEFAULT 0, `id_filiere` varchar(30) NOT NULL DEFAULT '',
  `libelle_section` varchar(50) NOT NULL DEFAULT 'Fr', `id_mat` int unsigned NOT NULL, `id_groupe` int NOT NULL,
  `coef` int NOT NULL DEFAULT 1, `ordre` int NOT NULL DEFAULT 1,
  PRIMARY KEY (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`), KEY `idx_discniv_mat` (`id_mat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `bulletin_regroupement` (
  `id_cycle` varchar(50) NOT NULL, `mode` varchar(20) NOT NULL DEFAULT 'groupe', PRIMARY KEY (`id_cycle`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `section_classe` (`libelle_section`) VALUES ('An');

INSERT IGNORE INTO `niveau` (`code_niveau`, `libelle_niv`, `id_cycle`, `ordre_niveau`) VALUES
('FORM 1', 'FORM 1', '1er Cycle', '1'),
('FORM 2', 'FORM 2', '1er Cycle', '2'),
('FORM 3', 'FORM 3', '1er Cycle', '3'),
('FORM 4', 'FORM 4', '1er Cycle', '4'),
('FORM 5', 'FORM 5', '1er Cycle', '5');

INSERT INTO `groupe` (`libelle_groupe_comp`, `libelle_en`, `id_section`, `ordre`)
SELECT 'SUBJECTS', NULL, 'An', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `groupe` WHERE `id_section` = 'An');

INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'FRENCH', NULL, 'An', 1, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'FRENCH' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'COMPUTER SCIENCES', NULL, 'An', 2, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'COMPUTER SCIENCES' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'LITERATURE IN ENGLISH', NULL, 'An', 3, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'LITERATURE IN ENGLISH' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'ENGLISH LANGUAGE', NULL, 'An', 4, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'ENGLISH LANGUAGE' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'CITIZENSHIP EDUCATION', NULL, 'An', 5, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'CITIZENSHIP EDUCATION' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'GEOGRAPHY', NULL, 'An', 6, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'GEOGRAPHY' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'HISTORY', NULL, 'An', 7, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'HISTORY' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'BIOLOGY', NULL, 'An', 8, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'BIOLOGY' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'CHEMISTRY', NULL, 'An', 9, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'CHEMISTRY' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'MATHEMATICS', NULL, 'An', 10, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'MATHEMATICS' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'PHYSICS', NULL, 'An', 11, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'PHYSICS' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'FASHION DESIGN', NULL, 'An', 12, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'FASHION DESIGN' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'PATTERN DRAFTING', NULL, 'An', 13, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'PATTERN DRAFTING' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'GARMENT CONSTRUCTION', NULL, 'An', 14, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'GARMENT CONSTRUCTION' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'TEXTILE AND TECHNOLOGY', NULL, 'An', 15, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'TEXTILE AND TECHNOLOGY' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'BUILDING AND CONSTRUCTION', NULL, 'An', 16, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'BUILDING AND CONSTRUCTION' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'OFFICE PRACTICE', NULL, 'An', 17, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'OFFICE PRACTICE' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'TECHNICAL DRAWING', NULL, 'An', 18, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'TECHNICAL DRAWING' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'SPORTS AND PHYSICAL EDUCATION', NULL, 'An', 19, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'MANUAL LABOUR', NULL, 'An', 20, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'MANUAL LABOUR' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'BUSINESS MATHEMATICS', NULL, 'An', 21, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'BUSINESS MATHEMATICS' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'ECONOMICS', NULL, 'An', 22, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'ECONOMICS' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'HUMAN BIOLOGY', NULL, 'An', 23, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'HUMAN BIOLOGY' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'ACCOUNTING', NULL, 'An', 24, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'ACCOUNTING' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'COMMERCE', NULL, 'An', 25, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'COMMERCE' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`) SELECT NULL, 'ENTREPRENEURSHIP', NULL, 'An', 26, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'ENTREPRENEURSHIP' AND `libelle_section` = 'An');
-- Matières de référence désactivées (ancienne configuration) : réactivées.
UPDATE `matiere` SET `actif` = 1 WHERE `libelle_section` = 'An' AND `libelle` IN ('FRENCH', 'COMPUTER SCIENCES', 'LITERATURE IN ENGLISH', 'ENGLISH LANGUAGE', 'CITIZENSHIP EDUCATION', 'GEOGRAPHY', 'HISTORY', 'BIOLOGY', 'CHEMISTRY', 'MATHEMATICS', 'PHYSICS', 'FASHION DESIGN', 'PATTERN DRAFTING', 'GARMENT CONSTRUCTION', 'TEXTILE AND TECHNOLOGY', 'BUILDING AND CONSTRUCTION', 'OFFICE PRACTICE', 'TECHNICAL DRAWING', 'SPORTS AND PHYSICAL EDUCATION', 'MANUAL LABOUR', 'BUSINESS MATHEMATICS', 'ECONOMICS', 'HUMAN BIOLOGY', 'ACCOUNTING', 'COMMERCE', 'ENTREPRENEURSHIP');

-- Modèle « Matières par niveau » : niveau, matière, coefficient, ordre.
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 4, 1
  FROM `matiere` m WHERE m.`libelle` = 'FRENCH' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 2
  FROM `matiere` m WHERE m.`libelle` = 'COMPUTER SCIENCES' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 3
  FROM `matiere` m WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 4, 4
  FROM `matiere` m WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 5
  FROM `matiere` m WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 6
  FROM `matiere` m WHERE m.`libelle` = 'GEOGRAPHY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 7
  FROM `matiere` m WHERE m.`libelle` = 'HISTORY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 8
  FROM `matiere` m WHERE m.`libelle` = 'BIOLOGY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 9
  FROM `matiere` m WHERE m.`libelle` = 'CHEMISTRY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 4, 10
  FROM `matiere` m WHERE m.`libelle` = 'MATHEMATICS' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 11
  FROM `matiere` m WHERE m.`libelle` = 'PHYSICS' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 12
  FROM `matiere` m WHERE m.`libelle` = 'FASHION DESIGN' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 13
  FROM `matiere` m WHERE m.`libelle` = 'PATTERN DRAFTING' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 14
  FROM `matiere` m WHERE m.`libelle` = 'GARMENT CONSTRUCTION' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 15
  FROM `matiere` m WHERE m.`libelle` = 'TEXTILE AND TECHNOLOGY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 16
  FROM `matiere` m WHERE m.`libelle` = 'BUILDING AND CONSTRUCTION' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 17
  FROM `matiere` m WHERE m.`libelle` = 'OFFICE PRACTICE' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 18
  FROM `matiere` m WHERE m.`libelle` = 'TECHNICAL DRAWING' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 19
  FROM `matiere` m WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 20
  FROM `matiere` m WHERE m.`libelle` = 'MANUAL LABOUR' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 1', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 21
  FROM `matiere` m WHERE m.`libelle` = 'BUSINESS MATHEMATICS' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 4, 1
  FROM `matiere` m WHERE m.`libelle` = 'FRENCH' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 2
  FROM `matiere` m WHERE m.`libelle` = 'COMPUTER SCIENCES' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 3
  FROM `matiere` m WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 4, 4
  FROM `matiere` m WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 5
  FROM `matiere` m WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 6
  FROM `matiere` m WHERE m.`libelle` = 'GEOGRAPHY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 7
  FROM `matiere` m WHERE m.`libelle` = 'HISTORY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 8
  FROM `matiere` m WHERE m.`libelle` = 'BIOLOGY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 9
  FROM `matiere` m WHERE m.`libelle` = 'CHEMISTRY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 4, 10
  FROM `matiere` m WHERE m.`libelle` = 'MATHEMATICS' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 11
  FROM `matiere` m WHERE m.`libelle` = 'PHYSICS' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 12
  FROM `matiere` m WHERE m.`libelle` = 'FASHION DESIGN' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 13
  FROM `matiere` m WHERE m.`libelle` = 'PATTERN DRAFTING' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 14
  FROM `matiere` m WHERE m.`libelle` = 'GARMENT CONSTRUCTION' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 15
  FROM `matiere` m WHERE m.`libelle` = 'TEXTILE AND TECHNOLOGY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 16
  FROM `matiere` m WHERE m.`libelle` = 'BUILDING AND CONSTRUCTION' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 17
  FROM `matiere` m WHERE m.`libelle` = 'OFFICE PRACTICE' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 18
  FROM `matiere` m WHERE m.`libelle` = 'TECHNICAL DRAWING' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 19
  FROM `matiere` m WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 20
  FROM `matiere` m WHERE m.`libelle` = 'MANUAL LABOUR' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 2', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 21
  FROM `matiere` m WHERE m.`libelle` = 'BUSINESS MATHEMATICS' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 4, 1
  FROM `matiere` m WHERE m.`libelle` = 'FRENCH' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 2
  FROM `matiere` m WHERE m.`libelle` = 'COMPUTER SCIENCES' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 3
  FROM `matiere` m WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 4, 4
  FROM `matiere` m WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 5
  FROM `matiere` m WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 6
  FROM `matiere` m WHERE m.`libelle` = 'GEOGRAPHY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 7
  FROM `matiere` m WHERE m.`libelle` = 'HISTORY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 8
  FROM `matiere` m WHERE m.`libelle` = 'ECONOMICS' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 9
  FROM `matiere` m WHERE m.`libelle` = 'BIOLOGY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 10
  FROM `matiere` m WHERE m.`libelle` = 'HUMAN BIOLOGY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 11
  FROM `matiere` m WHERE m.`libelle` = 'CHEMISTRY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 4, 12
  FROM `matiere` m WHERE m.`libelle` = 'MATHEMATICS' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 13
  FROM `matiere` m WHERE m.`libelle` = 'PHYSICS' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 14
  FROM `matiere` m WHERE m.`libelle` = 'ACCOUNTING' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 15
  FROM `matiere` m WHERE m.`libelle` = 'COMMERCE' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 16
  FROM `matiere` m WHERE m.`libelle` = 'ENTREPRENEURSHIP' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 17
  FROM `matiere` m WHERE m.`libelle` = 'BUSINESS MATHEMATICS' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 18
  FROM `matiere` m WHERE m.`libelle` = 'OFFICE PRACTICE' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 19
  FROM `matiere` m WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 3', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 20
  FROM `matiere` m WHERE m.`libelle` = 'MANUAL LABOUR' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 4, 1
  FROM `matiere` m WHERE m.`libelle` = 'FRENCH' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 2
  FROM `matiere` m WHERE m.`libelle` = 'COMPUTER SCIENCES' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 3
  FROM `matiere` m WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 4, 4
  FROM `matiere` m WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 5
  FROM `matiere` m WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 6
  FROM `matiere` m WHERE m.`libelle` = 'GEOGRAPHY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 7
  FROM `matiere` m WHERE m.`libelle` = 'HISTORY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 8
  FROM `matiere` m WHERE m.`libelle` = 'ECONOMICS' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 9
  FROM `matiere` m WHERE m.`libelle` = 'BIOLOGY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 10
  FROM `matiere` m WHERE m.`libelle` = 'HUMAN BIOLOGY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 11
  FROM `matiere` m WHERE m.`libelle` = 'CHEMISTRY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 4, 12
  FROM `matiere` m WHERE m.`libelle` = 'MATHEMATICS' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 13
  FROM `matiere` m WHERE m.`libelle` = 'PHYSICS' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 14
  FROM `matiere` m WHERE m.`libelle` = 'ACCOUNTING' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 15
  FROM `matiere` m WHERE m.`libelle` = 'COMMERCE' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 16
  FROM `matiere` m WHERE m.`libelle` = 'ENTREPRENEURSHIP' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 17
  FROM `matiere` m WHERE m.`libelle` = 'BUSINESS MATHEMATICS' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 18
  FROM `matiere` m WHERE m.`libelle` = 'OFFICE PRACTICE' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 19
  FROM `matiere` m WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 4', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 20
  FROM `matiere` m WHERE m.`libelle` = 'MANUAL LABOUR' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 4, 1
  FROM `matiere` m WHERE m.`libelle` = 'FRENCH' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 2
  FROM `matiere` m WHERE m.`libelle` = 'COMPUTER SCIENCES' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 3
  FROM `matiere` m WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 4, 4
  FROM `matiere` m WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 5
  FROM `matiere` m WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 6
  FROM `matiere` m WHERE m.`libelle` = 'GEOGRAPHY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 7
  FROM `matiere` m WHERE m.`libelle` = 'HISTORY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 8
  FROM `matiere` m WHERE m.`libelle` = 'ECONOMICS' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 9
  FROM `matiere` m WHERE m.`libelle` = 'BIOLOGY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 10
  FROM `matiere` m WHERE m.`libelle` = 'HUMAN BIOLOGY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 11
  FROM `matiere` m WHERE m.`libelle` = 'CHEMISTRY' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 4, 12
  FROM `matiere` m WHERE m.`libelle` = 'MATHEMATICS' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 13
  FROM `matiere` m WHERE m.`libelle` = 'PHYSICS' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 14
  FROM `matiere` m WHERE m.`libelle` = 'ACCOUNTING' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 3, 15
  FROM `matiere` m WHERE m.`libelle` = 'COMMERCE' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 16
  FROM `matiere` m WHERE m.`libelle` = 'ENTREPRENEURSHIP' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 17
  FROM `matiere` m WHERE m.`libelle` = 'BUSINESS MATHEMATICS' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 18
  FROM `matiere` m WHERE m.`libelle` = 'OFFICE PRACTICE' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 19
  FROM `matiere` m WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;
INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT 'FORM 5', 0, '', 'An', m.`id`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), 2, 20
  FROM `matiere` m WHERE m.`libelle` = 'MANUAL LABOUR' AND m.`libelle_section` = 'An' ORDER BY m.`actif` DESC, m.`id` LIMIT 1;

-- Bulletins du 1er cycle sans regroupement (une seule liste, un seul total).
INSERT IGNORE INTO `bulletin_regroupement` (`id_cycle`, `mode`) VALUES ('1er Cycle', 'aucun');
