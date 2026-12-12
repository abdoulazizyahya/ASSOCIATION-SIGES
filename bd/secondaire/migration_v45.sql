-- Collège polyvalent Divine Faith (12/12/2026) : enseignement TECHNIQUE ANGLOPHONE et
-- répartition des enseignants « repartition_enseignants_sans_doublons.xlsx » (Form 1 à 5) :
-- matières, coefficients, ordre du bulletin et enseignants de chaque classe, modèle
-- « Matières par niveau », bulletins sans regroupement.
-- S'applique SEULEMENT à la base de cette école (nom contenant « DIVINE FAITH ») ; sans
-- effet sur toutes les autres. Rejouable. Une matière absente du fichier est retirée de
-- la classe sauf si des notes y sont déjà saisies ; elle reste au catalogue.
-- Case vide du fichier = matière non enseignée dans la classe (Marketing en Form 3,
-- Business Mathematics en Form 1), sauf ligne sans aucun enseignant (Manual Labour) et
-- Mathematics en Form 5 (gardée, enseignant à affecter). Practical : enseignant à
-- confirmer (Fonguy / George), non affecté.
-- GÉNÉRÉ depuis le fichier Excel — ne pas éditer à la main.

-- Tables utilisées plus bas, absentes de certaines bases (GADJ, MHJ2, COLPROM001,
-- 12/12/2026 : « bulletin_regroupement n'existe pas », migration arrêtée) :
-- créées à l'identique de schema_ref_ecole_secondaire.sql si elles manquent.
CREATE TABLE IF NOT EXISTS `bulletin_regroupement` (
  `id_cycle` varchar(50) NOT NULL,
  `mode` varchar(20) NOT NULL DEFAULT 'groupe',
  PRIMARY KEY (`id_cycle`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `discipline_niveau` (
  `code_niveau` varchar(25) NOT NULL,
  `id_serie` int unsigned NOT NULL DEFAULT 0,
  `id_filiere` varchar(30) NOT NULL DEFAULT '',
  `libelle_section` varchar(50) NOT NULL DEFAULT 'Fr',
  `id_mat` int unsigned NOT NULL,
  `id_groupe` int NOT NULL,
  `coef` int NOT NULL DEFAULT 1,
  `ordre` int NOT NULL DEFAULT 1,
  PRIMARY KEY (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`),
  KEY `idx_discniv_mat` (`id_mat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @df = (SELECT COUNT(*) FROM `etablissement` WHERE UPPER(CONCAT(IFNULL(`nom_fr`,''),' ',IFNULL(`nom_en`,''))) LIKE '%DIVINE FAITH%');
SET @annee = (SELECT `libelle` FROM `annee_scolaire` WHERE `active` = 1 LIMIT 1);
SET @annee_id = (SELECT `id` FROM `annee_scolaire` WHERE `active` = 1 LIMIT 1);

-- ── 1. École technique anglophone ──
UPDATE `etablissement` SET `ordre_enseignement` = 'technique', `langue_enseignement` = 'anglophone' WHERE @df > 0;

-- ── 2. Matières : créées si absentes, réactivées ──
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'FRENCH', NULL, NULL, 1, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'FRENCH' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'COMPUTER SCIENCES', NULL, NULL, 2, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'COMPUTER SCIENCES' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'LITERATURE IN ENGLISH', NULL, NULL, 3, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'LITERATURE IN ENGLISH' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'ENGLISH LANGUAGE', NULL, NULL, 4, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'ENGLISH LANGUAGE' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'CITIZENSHIP EDUCATION', NULL, NULL, 5, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'CITIZENSHIP EDUCATION' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'GEOGRAPHY', NULL, NULL, 6, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'GEOGRAPHY' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'HISTORY', NULL, NULL, 7, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'HISTORY' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'BIOLOGY', NULL, NULL, 8, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'BIOLOGY' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'CHEMISTRY', NULL, NULL, 9, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'CHEMISTRY' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'MATHEMATICS', NULL, NULL, 10, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'MATHEMATICS' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'PHYSICS', NULL, NULL, 11, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'PHYSICS' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'FASHION DESIGN', NULL, NULL, 12, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'FASHION DESIGN' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'PATTERN DRAFTING', NULL, NULL, 13, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'PATTERN DRAFTING' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'GARMENT CONSTRUCTION', NULL, NULL, 14, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'GARMENT CONSTRUCTION' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'TEXTILE AND TECHNOLOGY', NULL, NULL, 15, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'TEXTILE AND TECHNOLOGY' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'BUILDING AND CONSTRUCTION', NULL, NULL, 16, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'BUILDING AND CONSTRUCTION' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'OFFICE PRACTICE', NULL, NULL, 17, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'OFFICE PRACTICE' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'TECHNICAL DRAWING', NULL, NULL, 18, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'TECHNICAL DRAWING' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'SPORTS AND PHYSICAL EDUCATION', NULL, NULL, 19, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'MANUAL LABOUR', NULL, NULL, 20, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'MANUAL LABOUR' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'TRADE AND TRAINING', NULL, NULL, 21, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'TRADE AND TRAINING' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'TECHNOLOGY', NULL, NULL, 22, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'TECHNOLOGY' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'PRACTICAL', NULL, NULL, 23, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'PRACTICAL' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'ACCOUNTING', NULL, NULL, 24, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'ACCOUNTING' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'BUSINESS MATHEMATICS', NULL, NULL, 25, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'BUSINESS MATHEMATICS' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'ECONOMICS', NULL, NULL, 26, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'ECONOMICS' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'HUMAN BIOLOGY', NULL, NULL, 27, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'HUMAN BIOLOGY' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'COMMERCE', NULL, NULL, 28, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'COMMERCE' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'ENTREPRENEURSHIP', NULL, NULL, 29, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'ENTREPRENEURSHIP' AND `libelle_section` = 'An');
INSERT INTO `matiere` (`libelle`, `libelle_en`, `code`, `ordre`, `libelle_section`, `actif`) SELECT 'MARKETING', NULL, NULL, 30, 'An', 1 FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = 'MARKETING' AND `libelle_section` = 'An');
UPDATE `matiere` SET `actif` = 1 WHERE @df > 0 AND `libelle_section` = 'An' AND `libelle` IN ('FRENCH', 'COMPUTER SCIENCES', 'LITERATURE IN ENGLISH', 'ENGLISH LANGUAGE', 'CITIZENSHIP EDUCATION', 'GEOGRAPHY', 'HISTORY', 'BIOLOGY', 'CHEMISTRY', 'MATHEMATICS', 'PHYSICS', 'FASHION DESIGN', 'PATTERN DRAFTING', 'GARMENT CONSTRUCTION', 'TEXTILE AND TECHNOLOGY', 'BUILDING AND CONSTRUCTION', 'OFFICE PRACTICE', 'TECHNICAL DRAWING', 'SPORTS AND PHYSICAL EDUCATION', 'MANUAL LABOUR', 'TRADE AND TRAINING', 'TECHNOLOGY', 'PRACTICAL', 'ACCOUNTING', 'BUSINESS MATHEMATICS', 'ECONOMICS', 'HUMAN BIOLOGY', 'COMMERCE', 'ENTREPRENEURSHIP', 'MARKETING');

-- ── 3. Enseignante absente du personnel ──
INSERT INTO `enseignant` (`nom_ens`, `id_fonction`) SELECT 'Lolita', 'ENSEIGNANT' FROM DUAL
  WHERE @df > 0 AND NOT EXISTS (SELECT 1 FROM `enseignant` WHERE UPPER(TRIM(CONCAT(`nom_ens`, ' ', IFNULL(`prenom_ens`, '')))) = UPPER('Lolita'));

-- ── 4. Répartition cible : niveau, matière, coefficient, ordre, enseignant ──
DROP TEMPORARY TABLE IF EXISTS `tmp_rep`;
CREATE TEMPORARY TABLE `tmp_rep` (`niv` varchar(25) NOT NULL, `lib` varchar(200) NOT NULL, `coef` int NOT NULL, `ordre` int NOT NULL, `ens` varchar(200) NULL,
  PRIMARY KEY (`niv`, `lib`)) ENGINE=MEMORY DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `tmp_rep` (`niv`, `lib`, `coef`, `ordre`, `ens`) VALUES
('FORM 1', 'FRENCH', 4, 1, 'Doreen'),
('FORM 1', 'COMPUTER SCIENCES', 2, 2, 'Nanyongo Grace'),
('FORM 1', 'LITERATURE IN ENGLISH', 2, 3, 'Doreen'),
('FORM 1', 'ENGLISH LANGUAGE', 4, 4, 'Yong Shella'),
('FORM 1', 'CITIZENSHIP EDUCATION', 2, 5, 'Fongang Eugenie'),
('FORM 1', 'GEOGRAPHY', 2, 6, 'Fongang Eugenie'),
('FORM 1', 'HISTORY', 2, 7, 'Ako Bridget'),
('FORM 1', 'BIOLOGY', 2, 8, 'Malum Renauldine'),
('FORM 1', 'CHEMISTRY', 2, 9, 'Viban Brendaline'),
('FORM 1', 'MATHEMATICS', 4, 10, 'Anonda Joel'),
('FORM 1', 'PHYSICS', 2, 11, 'Anonda Joel'),
('FORM 1', 'FASHION DESIGN', 2, 12, 'Lolita'),
('FORM 1', 'PATTERN DRAFTING', 2, 13, 'Lolita'),
('FORM 1', 'GARMENT CONSTRUCTION', 2, 14, 'Lolita'),
('FORM 1', 'TEXTILE AND TECHNOLOGY', 2, 15, 'Lolita'),
('FORM 1', 'BUILDING AND CONSTRUCTION', 2, 16, 'Fonyuy Paul'),
('FORM 1', 'OFFICE PRACTICE', 2, 17, 'Vergine Lucy'),
('FORM 1', 'TECHNICAL DRAWING', 4, 18, 'Fonyuy Paul'),
('FORM 1', 'SPORTS AND PHYSICAL EDUCATION', 2, 19, 'George'),
('FORM 1', 'MANUAL LABOUR', 2, 20, NULL),
('FORM 1', 'TRADE AND TRAINING', 4, 21, 'Fonyuy Paul'),
('FORM 1', 'TECHNOLOGY', 2, 22, 'Fonyuy Paul'),
('FORM 1', 'PRACTICAL', 5, 23, NULL),
('FORM 1', 'ACCOUNTING', 2, 24, 'Nanyongo Grace'),
('FORM 2', 'FRENCH', 4, 1, 'Doreen'),
('FORM 2', 'COMPUTER SCIENCES', 2, 2, 'Nanyongo Grace'),
('FORM 2', 'LITERATURE IN ENGLISH', 2, 3, 'Yong Shella'),
('FORM 2', 'ENGLISH LANGUAGE', 4, 4, 'Yong Shella'),
('FORM 2', 'CITIZENSHIP EDUCATION', 2, 5, 'Fongang Eugenie'),
('FORM 2', 'GEOGRAPHY', 2, 6, 'Fongang Eugenie'),
('FORM 2', 'HISTORY', 2, 7, 'Ako Bridget'),
('FORM 2', 'BIOLOGY', 2, 8, 'Malum Renauldine'),
('FORM 2', 'CHEMISTRY', 2, 9, 'Viban Brendaline'),
('FORM 2', 'MATHEMATICS', 4, 10, 'Anonda Joel'),
('FORM 2', 'PHYSICS', 2, 11, 'Anonda Joel'),
('FORM 2', 'FASHION DESIGN', 2, 12, 'Lolita'),
('FORM 2', 'PATTERN DRAFTING', 2, 13, 'Lolita'),
('FORM 2', 'GARMENT CONSTRUCTION', 2, 14, 'Lolita'),
('FORM 2', 'TEXTILE AND TECHNOLOGY', 2, 15, 'Lolita'),
('FORM 2', 'BUILDING AND CONSTRUCTION', 2, 16, 'Fonyuy Paul'),
('FORM 2', 'OFFICE PRACTICE', 2, 17, 'Vergine Lucy'),
('FORM 2', 'TECHNICAL DRAWING', 4, 18, 'Fonyuy Paul'),
('FORM 2', 'SPORTS AND PHYSICAL EDUCATION', 2, 19, 'George'),
('FORM 2', 'MANUAL LABOUR', 2, 20, NULL),
('FORM 2', 'BUSINESS MATHEMATICS', 2, 21, 'Maya Samuel'),
('FORM 2', 'TRADE AND TRAINING', 4, 22, 'Fonyuy Paul'),
('FORM 2', 'TECHNOLOGY', 2, 23, 'Fonyuy Paul'),
('FORM 2', 'PRACTICAL', 5, 24, NULL),
('FORM 2', 'ACCOUNTING', 2, 25, 'Nanyongo Grace'),
('FORM 3', 'FRENCH', 4, 1, 'Doreen'),
('FORM 3', 'COMPUTER SCIENCES', 3, 2, 'Nanyongo Grace'),
('FORM 3', 'LITERATURE IN ENGLISH', 2, 3, 'Yong Shella'),
('FORM 3', 'ENGLISH LANGUAGE', 4, 4, 'Yong Shella'),
('FORM 3', 'CITIZENSHIP EDUCATION', 3, 5, 'Ako Bridget'),
('FORM 3', 'GEOGRAPHY', 3, 6, 'Fongang Eugenie'),
('FORM 3', 'HISTORY', 3, 7, 'Ako Bridget'),
('FORM 3', 'ECONOMICS', 3, 8, 'Vergine Lucy'),
('FORM 3', 'BIOLOGY', 3, 9, 'Audrey'),
('FORM 3', 'HUMAN BIOLOGY', 3, 10, 'Audrey'),
('FORM 3', 'CHEMISTRY', 3, 11, 'Viban Brendaline'),
('FORM 3', 'MATHEMATICS', 4, 12, 'Anonda Joel'),
('FORM 3', 'PHYSICS', 3, 13, 'Viban Brendaline'),
('FORM 3', 'ACCOUNTING', 3, 14, 'Nanyongo Grace'),
('FORM 3', 'COMMERCE', 3, 15, 'Vergine Lucy'),
('FORM 3', 'ENTREPRENEURSHIP', 2, 16, 'Elsie'),
('FORM 3', 'BUSINESS MATHEMATICS', 2, 17, 'Maya Samuel'),
('FORM 3', 'OFFICE PRACTICE', 2, 18, 'Vergine Lucy'),
('FORM 3', 'SPORTS AND PHYSICAL EDUCATION', 2, 19, 'George'),
('FORM 3', 'MANUAL LABOUR', 2, 20, NULL),
('FORM 4', 'FRENCH', 4, 1, 'Doreen'),
('FORM 4', 'COMPUTER SCIENCES', 3, 2, 'Nanyongo Grace'),
('FORM 4', 'LITERATURE IN ENGLISH', 2, 3, 'Yong Shella'),
('FORM 4', 'ENGLISH LANGUAGE', 4, 4, 'Mankaa'),
('FORM 4', 'CITIZENSHIP EDUCATION', 3, 5, 'Ako Bridget'),
('FORM 4', 'GEOGRAPHY', 3, 6, 'Fongang Eugenie'),
('FORM 4', 'HISTORY', 3, 7, 'Ako Bridget'),
('FORM 4', 'ECONOMICS', 3, 8, 'Vergine Lucy'),
('FORM 4', 'BIOLOGY', 3, 9, 'Audrey'),
('FORM 4', 'HUMAN BIOLOGY', 3, 10, 'Audrey'),
('FORM 4', 'CHEMISTRY', 3, 11, 'Viban Brendaline'),
('FORM 4', 'MATHEMATICS', 4, 12, 'Anonda Joel'),
('FORM 4', 'PHYSICS', 3, 13, 'Viban Brendaline'),
('FORM 4', 'ACCOUNTING', 3, 14, 'Maya Samuel'),
('FORM 4', 'COMMERCE', 3, 15, 'Vergine Lucy'),
('FORM 4', 'ENTREPRENEURSHIP', 2, 16, 'Elsie'),
('FORM 4', 'BUSINESS MATHEMATICS', 2, 17, 'Maya Samuel'),
('FORM 4', 'OFFICE PRACTICE', 2, 18, 'Vergine Lucy'),
('FORM 4', 'SPORTS AND PHYSICAL EDUCATION', 2, 19, 'George'),
('FORM 4', 'MANUAL LABOUR', 2, 20, NULL),
('FORM 4', 'MARKETING', 2, 21, 'Elsie'),
('FORM 5', 'FRENCH', 4, 1, 'Doreen'),
('FORM 5', 'COMPUTER SCIENCES', 3, 2, 'Nanyongo Grace'),
('FORM 5', 'LITERATURE IN ENGLISH', 2, 3, 'Mankaa'),
('FORM 5', 'ENGLISH LANGUAGE', 4, 4, 'Mankaa'),
('FORM 5', 'CITIZENSHIP EDUCATION', 3, 5, 'Ako Bridget'),
('FORM 5', 'GEOGRAPHY', 3, 6, 'Fongang Eugenie'),
('FORM 5', 'HISTORY', 3, 7, 'Ako Bridget'),
('FORM 5', 'ECONOMICS', 3, 8, 'Vergine Lucy'),
('FORM 5', 'BIOLOGY', 3, 9, 'Audrey'),
('FORM 5', 'HUMAN BIOLOGY', 3, 10, 'Audrey'),
('FORM 5', 'CHEMISTRY', 3, 11, 'Viban Brendaline'),
('FORM 5', 'MATHEMATICS', 4, 12, NULL),
('FORM 5', 'PHYSICS', 3, 13, 'Viban Brendaline'),
('FORM 5', 'ACCOUNTING', 3, 14, 'Maya Samuel'),
('FORM 5', 'COMMERCE', 3, 15, 'Vergine Lucy'),
('FORM 5', 'ENTREPRENEURSHIP', 2, 16, 'Elsie'),
('FORM 5', 'BUSINESS MATHEMATICS', 2, 17, 'Maya Samuel'),
('FORM 5', 'OFFICE PRACTICE', 2, 18, 'Vergine Lucy'),
('FORM 5', 'SPORTS AND PHYSICAL EDUCATION', 2, 19, 'George'),
('FORM 5', 'MANUAL LABOUR', 2, 20, NULL),
('FORM 5', 'MARKETING', 2, 21, 'Elsie');

-- Matière du catalogue (section An, la plus ancienne active) et classes FORM de l'école.
DROP TEMPORARY TABLE IF EXISTS `tmp_mat`;
CREATE TEMPORARY TABLE `tmp_mat` ENGINE=MEMORY
  SELECT r.`lib`, MIN(m.`id`) AS `id_mat` FROM (SELECT DISTINCT `lib` FROM `tmp_rep`) r
  JOIN `matiere` m ON CONVERT(m.`libelle` USING utf8mb4) COLLATE utf8mb4_unicode_ci = r.`lib` AND m.`libelle_section` = 'An' AND m.`actif` = 1 GROUP BY r.`lib`;
DROP TEMPORARY TABLE IF EXISTS `tmp_cl`;
CREATE TEMPORARY TABLE `tmp_cl` ENGINE=MEMORY
  SELECT c.`id`, CONVERT(c.`code_niveau` USING utf8mb4) COLLATE utf8mb4_unicode_ci AS `niv`,
         COALESCE((SELECT d.`id_groupe` FROM `discipline` d WHERE d.`IDClasses` = c.`id` GROUP BY d.`id_groupe` ORDER BY COUNT(*) DESC LIMIT 1),
                  (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An')) AS `grp`
  FROM `classe` c WHERE @df > 0 AND c.`archivee` = 0 AND c.`libelle_section` = 'An' AND CONVERT(c.`code_niveau` USING utf8mb4) COLLATE utf8mb4_unicode_ci IN (SELECT DISTINCT `niv` FROM `tmp_rep`);

-- ── 5. Matières absentes du fichier retirées des classes (sauf notes déjà saisies) ──
DROP TEMPORARY TABLE IF EXISTS `tmp_retrait`;
CREATE TEMPORARY TABLE `tmp_retrait` ENGINE=MEMORY
  SELECT d.`IDClasses` AS `id_classe`, d.`id_mat` FROM `discipline` d JOIN `tmp_cl` c ON c.`id` = d.`IDClasses`
  WHERE NOT EXISTS (SELECT 1 FROM `tmp_rep` r JOIN `tmp_mat` t ON t.`lib` = r.`lib` WHERE r.`niv` = c.`niv` AND t.`id_mat` = d.`id_mat`)
    AND NOT EXISTS (SELECT 1 FROM `note` n JOIN `inscription` i ON i.`id_eleve` = n.`id_eleve` AND i.`id_classe` = d.`IDClasses` AND i.`id_annee` = @annee_id
                    WHERE n.`id_matiere` = d.`id_mat`);
DELETE d FROM `discipline` d JOIN `tmp_retrait` x ON x.`id_classe` = d.`IDClasses` AND x.`id_mat` = d.`id_mat`;
DELETE s FROM `discipline_serie` s JOIN `tmp_retrait` x ON x.`id_classe` = s.`IDClasses` AND x.`id_mat` = s.`id_mat`;
DELETE p FROM `dispenser` p JOIN `tmp_retrait` x ON x.`id_classe` = p.`IDClasses` AND x.`id_mat` = p.`id_mat` WHERE CONVERT(p.`val_annee` USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(@annee USING utf8mb4) COLLATE utf8mb4_unicode_ci;
DELETE p FROM `dispenser_periode` p JOIN `tmp_retrait` x ON x.`id_classe` = p.`IDClasses` AND x.`id_mat` = p.`id_mat` WHERE CONVERT(p.`val_annee` USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(@annee USING utf8mb4) COLLATE utf8mb4_unicode_ci;

-- ── 6. Coefficient et ordre des matières déjà présentes, ajout des autres ──
UPDATE `discipline` d JOIN `tmp_cl` c ON c.`id` = d.`IDClasses` JOIN `tmp_mat` t ON t.`id_mat` = d.`id_mat`
  JOIN `tmp_rep` r ON r.`niv` = c.`niv` AND r.`lib` = t.`lib`
   SET d.`coef` = r.`coef`, d.`ordre` = r.`ordre`;
INSERT INTO `discipline` (`id_mat`, `IDClasses`, `id_groupe`, `coef`, `ordre`)
  SELECT t.`id_mat`, c.`id`, c.`grp`, r.`coef`, r.`ordre` FROM `tmp_rep` r JOIN `tmp_cl` c ON c.`niv` = r.`niv` JOIN `tmp_mat` t ON t.`lib` = r.`lib`
  WHERE c.`grp` IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `discipline` d WHERE d.`IDClasses` = c.`id` AND d.`id_mat` = t.`id_mat`);

-- ── 7. Enseignants (case vide : affectation existante gardée) ──
DROP TEMPORARY TABLE IF EXISTS `tmp_aff`;
CREATE TEMPORARY TABLE `tmp_aff` ENGINE=MEMORY
  SELECT c.`id` AS `id_classe`, t.`id_mat`, MIN(e.`matricule_ens`) AS `matricule_ens` FROM `tmp_rep` r
  JOIN `tmp_cl` c ON c.`niv` = r.`niv` JOIN `tmp_mat` t ON t.`lib` = r.`lib`
  JOIN `enseignant` e ON CONVERT(UPPER(TRIM(CONCAT(e.`nom_ens`, ' ', IFNULL(e.`prenom_ens`, '')))) USING utf8mb4) = UPPER(r.`ens`) COLLATE utf8mb4_unicode_ci
  WHERE r.`ens` IS NOT NULL AND @annee IS NOT NULL GROUP BY c.`id`, t.`id_mat`;
DELETE p FROM `dispenser` p JOIN `tmp_aff` a ON a.`id_classe` = p.`IDClasses` AND a.`id_mat` = p.`id_mat` WHERE CONVERT(p.`val_annee` USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(@annee USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO `dispenser` (`matricule_ens`, `IDClasses`, `id_mat`, `val_annee`) SELECT `matricule_ens`, `id_classe`, `id_mat`, @annee FROM `tmp_aff`;
DELETE p FROM `dispenser_periode` p JOIN `tmp_aff` a ON a.`id_classe` = p.`IDClasses` AND a.`id_mat` = p.`id_mat` WHERE CONVERT(p.`val_annee` USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(@annee USING utf8mb4) COLLATE utf8mb4_unicode_ci;
INSERT INTO `dispenser_periode` (`matricule_ens`, `IDClasses`, `id_mat`, `val_annee`, `trim_debut`) SELECT `matricule_ens`, `id_classe`, `id_mat`, @annee, 1 FROM `tmp_aff`;

-- ── 8. Modèle « Matières par niveau » (nouvelles classes) et bulletins sans regroupement ──
DELETE dn FROM `discipline_niveau` dn WHERE @df > 0 AND dn.`id_serie` = 0 AND dn.`id_filiere` = '' AND dn.`libelle_section` = 'An'
  AND CONVERT(dn.`code_niveau` USING utf8mb4) COLLATE utf8mb4_unicode_ci IN (SELECT DISTINCT `niv` FROM `tmp_rep`);
INSERT INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)
  SELECT r.`niv`, 0, '', 'An', t.`id_mat`, (SELECT MIN(g.`id_groupe_comp`) FROM `groupe` g WHERE g.`id_section` = 'An'), r.`coef`, r.`ordre`
  FROM `tmp_rep` r JOIN `tmp_mat` t ON t.`lib` = r.`lib` WHERE @df > 0;
INSERT INTO `bulletin_regroupement` (`id_cycle`, `mode`) SELECT '1er Cycle', 'aucun' FROM DUAL WHERE @df > 0
  ON DUPLICATE KEY UPDATE `mode` = 'aucun';

DROP TEMPORARY TABLE IF EXISTS `tmp_rep`;
DROP TEMPORARY TABLE IF EXISTS `tmp_mat`;
DROP TEMPORARY TABLE IF EXISTS `tmp_cl`;
DROP TEMPORARY TABLE IF EXISTS `tmp_retrait`;
DROP TEMPORARY TABLE IF EXISTS `tmp_aff`;
