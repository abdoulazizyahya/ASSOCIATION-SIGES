-- =====================================================================
--  SIGES — Migration SECONDAIRE v39
--  2nd cycle du général : LANGUE + LITTÉRATURE, EPS / TM en 3e GROUPE,
--  modèles de matières par niveau et série — 30/11/2026
-- =====================================================================
--  1. Table `discipline_niveau` : modèle de matières d'un NIVEAU + SÉRIE
--     (ex. 2nde A4), appliqué ensuite à toutes ses classes (onglet
--     « Matières par niveau »). id_mat = 0 : « LANGUE VIVANTE II »
--     générique, remplacée dans chaque classe par sa LV2 (Allemand…).
--  2. Matière « LANGUE » (section Fr) : au 2nd cycle (système Matières),
--     le français s'évalue en LITTÉRATURE + LANGUE ; FRANÇAIS reste la
--     matière du 1er cycle (APC).
--  3. Classes du 2nd cycle (2nde, 1ère, Tle) : FRANÇAIS devient LANGUE
--     partout (affectation, séries, enseignants, emploi du temps, notes et
--     absences justifiées des élèves de ces classes, sur les séquences de
--     leur année d'inscription — jamais les notes APC du 1er cycle).
--  4. EPS et TM des classes du 2nd cycle passent dans le 3e GROUPE
--     (« 3rd GROUP » en section anglophone), créé s'il manque.
--  Écoles du GÉNÉRAL seulement (niveau « 6 eme » présent). Rejouable.
-- =====================================================================

-- ── 1. Modèles par niveau + série ───────────────────────────────────
--  id_filiere : technique (modèle par niveau + filière), '' au général.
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

-- ── 1 bis. Regroupement des matières au bulletin (par groupe / par catégorie)
--  matiere.categorie : LITTERAIRE / SCIENTIFIQUE / AUTRE (NULL = déduite du
--  nom) ; bulletin_regroupement : mode par cycle ('groupe' par défaut).
--  Toutes les écoles (général ET technique). Déjà créés à l'usage par
--  noyau/fonctions.php::sec_regroupement_dispo() : instructions sautées alors.
ALTER TABLE `matiere` ADD COLUMN `categorie` varchar(20) DEFAULT NULL;
CREATE TABLE IF NOT EXISTS `bulletin_regroupement` (
  `id_cycle` varchar(50) NOT NULL,
  `mode` varchar(20) NOT NULL DEFAULT 'groupe',
  PRIMARY KEY (`id_cycle`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── 1 ter. Table de la v22 absente de certaines bases (CES de Danfili,
--  30/11/2026 : « dispenser_periode n'existe pas », migration arrêtée).
--  Recréée à l'identique (schema_ref_ecole_secondaire.sql) puis remplie
--  depuis les affectations en cours, comme la v22 — SEULEMENT si elle est
--  vide : l'historique des remplacements d'une autre école n'est jamais touché.
CREATE TABLE IF NOT EXISTS `dispenser_periode` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `matricule_ens` int NOT NULL DEFAULT 0,
  `IDClasses` int NOT NULL,
  `id_mat` int NOT NULL,
  `val_annee` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `trim_debut` tinyint unsigned NOT NULL DEFAULT 1,
  `cree_le` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_disp_periode` (`IDClasses`,`id_mat`,`val_annee`,`trim_debut`),
  KEY `idx_disp_periode_ens` (`matricule_ens`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO `dispenser_periode` (`matricule_ens`, `IDClasses`, `id_mat`, `val_annee`, `trim_debut`)
SELECT `matricule_ens`, `IDClasses`, `id_mat`, `val_annee`, 1 FROM `dispenser`
 WHERE NOT EXISTS (SELECT 1 FROM (SELECT `id` FROM `dispenser_periode` LIMIT 1) x);

-- ── 2. Matière LANGUE + 3e GROUPE ───────────────────────────────────
INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_section`, `ordre`, `actif`)
SELECT NULL, 'LANGUE', 'French Language', 'Fr', 2, 1
FROM DUAL
WHERE EXISTS (SELECT 1 FROM `niveau` WHERE `code_niveau` = '6 eme')
  AND EXISTS (SELECT 1 FROM `section_classe` WHERE `libelle_section` = 'Fr')
  AND NOT EXISTS (SELECT 1 FROM (SELECT `libelle` FROM `matiere`) m WHERE m.`libelle` = 'LANGUE' COLLATE utf8mb4_unicode_ci);

INSERT INTO `groupe` (`libelle_groupe_comp`, `libelle_en`, `id_section`, `ordre`)
SELECT v.`fr`, v.`en`, v.`sec`, (SELECT COALESCE(MAX(g2.`ordre`), 0) + 1 FROM (SELECT `ordre` FROM `groupe`) g2)
FROM (SELECT '3e GROUPE' AS `fr`, '3rd GROUP' AS `en`, 'Fr' AS `sec` UNION ALL SELECT '3rd GROUP', '3rd GROUP', 'An') v
WHERE EXISTS (SELECT 1 FROM `niveau` WHERE `code_niveau` = '6 eme')
  AND EXISTS (SELECT 1 FROM `section_classe` s WHERE s.`libelle_section` = v.`sec` COLLATE utf8mb4_unicode_ci)
  AND NOT EXISTS (SELECT 1 FROM (SELECT `libelle_groupe_comp`, `id_section` FROM `groupe`) g
                  WHERE g.`libelle_groupe_comp` = v.`fr` COLLATE utf8mb4_unicode_ci AND g.`id_section` = v.`sec` COLLATE utf8mb4_unicode_ci);

-- ── Repères (variables de session, NULL si absents -> rien n'est touché) ─
SET @general := (SELECT COUNT(*) FROM `niveau` WHERE `code_niveau` = '6 eme');
SET @fr   := (SELECT `id` FROM `matiere` WHERE `libelle` = 'FRANÇAIS' AND `libelle_section` = 'Fr' ORDER BY `id` LIMIT 1);
SET @lg   := (SELECT `id` FROM `matiere` WHERE `libelle` = 'LANGUE'   AND `libelle_section` = 'Fr' ORDER BY `id` LIMIT 1);
SET @g3fr := (SELECT `id_groupe_comp` FROM `groupe` WHERE `libelle_groupe_comp` = '3e GROUPE' AND `id_section` = 'Fr' ORDER BY `id_groupe_comp` LIMIT 1);
SET @g3an := (SELECT `id_groupe_comp` FROM `groupe` WHERE `libelle_groupe_comp` = '3rd GROUP' AND `id_section` = 'An' ORDER BY `id_groupe_comp` LIMIT 1);

DROP TEMPORARY TABLE IF EXISTS `tmp_cl2`;
CREATE TEMPORARY TABLE `tmp_cl2` (`id` int NOT NULL PRIMARY KEY, `sec` varchar(50))
SELECT c.`id`, c.`libelle_section` AS `sec` FROM `classe` c
 WHERE c.`code_niveau` IN ('2nde', '1ere', 'Tle') AND @general > 0;

-- ── 3. FRANÇAIS -> LANGUE dans les classes du 2nd cycle ────────────
--  UPDATE IGNORE : si LANGUE existe déjà dans la classe, la ligne FRANÇAIS
--  restante est supprimée juste après (doublon).
UPDATE IGNORE `discipline` SET `id_mat` = @lg
 WHERE `id_mat` = @fr AND @lg IS NOT NULL AND `IDClasses` IN (SELECT `id` FROM `tmp_cl2`);
DELETE FROM `discipline` WHERE `id_mat` = @fr AND @lg IS NOT NULL AND `IDClasses` IN (SELECT `id` FROM `tmp_cl2`);

UPDATE IGNORE `discipline_serie` SET `id_mat` = @lg
 WHERE `id_mat` = @fr AND @lg IS NOT NULL AND `IDClasses` IN (SELECT `id` FROM `tmp_cl2`);
DELETE FROM `discipline_serie` WHERE `id_mat` = @fr AND @lg IS NOT NULL AND `IDClasses` IN (SELECT `id` FROM `tmp_cl2`);

UPDATE IGNORE `dispenser` SET `id_mat` = @lg
 WHERE `id_mat` = @fr AND @lg IS NOT NULL AND `IDClasses` IN (SELECT `id` FROM `tmp_cl2`);
DELETE FROM `dispenser` WHERE `id_mat` = @fr AND @lg IS NOT NULL AND `IDClasses` IN (SELECT `id` FROM `tmp_cl2`);

UPDATE IGNORE `dispenser_periode` SET `id_mat` = @lg
 WHERE `id_mat` = @fr AND @lg IS NOT NULL AND `IDClasses` IN (SELECT `id` FROM `tmp_cl2`);
DELETE FROM `dispenser_periode` WHERE `id_mat` = @fr AND @lg IS NOT NULL AND `IDClasses` IN (SELECT `id` FROM `tmp_cl2`);

UPDATE IGNORE `affectation` SET `id_matiere` = @lg
 WHERE `id_matiere` = @fr AND @lg IS NOT NULL AND `id_classe` IN (SELECT `id` FROM `tmp_cl2`);

UPDATE `edt_service` SET `id_mat` = @lg
 WHERE `id_mat` = @fr AND @lg IS NOT NULL AND `id_classe` IN (SELECT `id` FROM `tmp_cl2`);
UPDATE `edt_seance` SET `id_mat` = @lg
 WHERE `id_mat` = @fr AND @lg IS NOT NULL AND `id_classe` IN (SELECT `id` FROM `tmp_cl2`);

--  Notes et absences justifiées : élèves inscrits dans une classe du 2nd
--  cycle, sur les séquences de l'année de cette inscription, hors notes de
--  compétences (APC).
UPDATE IGNORE `note` n
  JOIN `inscription` i ON i.`id_eleve` = n.`id_eleve`
  JOIN `tmp_cl2` c ON c.`id` = i.`id_classe`
  JOIN `sequence` s ON s.`id` = n.`id_seq`
  JOIN `trimestre` t ON t.`id` = s.`id_trim` AND t.`id_annee` = i.`id_annee`
   SET n.`id_matiere` = @lg
 WHERE n.`id_matiere` = @fr AND n.`id_competence` IS NULL AND @lg IS NOT NULL;

UPDATE IGNORE `absence_justifiee` a
  JOIN `inscription` i ON i.`id_eleve` = a.`id_eleve`
  JOIN `tmp_cl2` c ON c.`id` = i.`id_classe`
  JOIN `sequence` s ON s.`id` = a.`id_seq`
  JOIN `trimestre` t ON t.`id` = s.`id_trim` AND t.`id_annee` = i.`id_annee`
   SET a.`id_matiere` = @lg
 WHERE a.`id_matiere` = @fr AND a.`id_competence` IS NULL AND @lg IS NOT NULL;

-- ── 4. EPS et TM -> 3e GROUPE dans les classes du 2nd cycle ────────
UPDATE IGNORE `discipline` d
  JOIN `tmp_cl2` c ON c.`id` = d.`IDClasses` AND c.`sec` = 'Fr'
  JOIN `matiere` m ON m.`id` = d.`id_mat`
   SET d.`id_groupe` = @g3fr
 WHERE @g3fr IS NOT NULL
   AND m.`libelle` IN ('ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)', 'TRAVAIL MANUEL (TM)');

UPDATE IGNORE `discipline` d
  JOIN `tmp_cl2` c ON c.`id` = d.`IDClasses` AND c.`sec` = 'An'
  JOIN `matiere` m ON m.`id` = d.`id_mat`
   SET d.`id_groupe` = @g3an
 WHERE @g3an IS NOT NULL
   AND m.`libelle` IN ('SPORTS AND PHYSICAL EDUCATION', 'MANUAL LABOUR');

-- ── 5. Modèles par niveau déjà créés (la page Matières les génère depuis les
--       classes dès sa première ouverture, parfois AVANT cette migration) :
--       mêmes corrections que les classes, sinon une resynchronisation
--       remettrait FRANÇAIS et l'ancien groupe dans les classes.
UPDATE IGNORE `discipline_niveau` SET `id_mat` = @lg
 WHERE `id_mat` = @fr AND @lg IS NOT NULL AND @general > 0 AND `id_filiere` = ''
   AND `code_niveau` IN ('2nde', '1ere', 'Tle');
DELETE FROM `discipline_niveau`
 WHERE `id_mat` = @fr AND @lg IS NOT NULL AND @general > 0 AND `id_filiere` = ''
   AND `code_niveau` IN ('2nde', '1ere', 'Tle');

UPDATE `discipline_niveau` dn
  JOIN `matiere` m ON m.`id` = dn.`id_mat`
   SET dn.`id_groupe` = IF(dn.`libelle_section` = 'An', @g3an, @g3fr)
 WHERE @general > 0 AND dn.`id_filiere` = '' AND dn.`code_niveau` IN ('2nde', '1ere', 'Tle')
   AND ((dn.`libelle_section` = 'Fr' AND @g3fr IS NOT NULL AND m.`libelle` IN ('ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)', 'TRAVAIL MANUEL (TM)'))
     OR (dn.`libelle_section` = 'An' AND @g3an IS NOT NULL AND m.`libelle` IN ('SPORTS AND PHYSICAL EDUCATION', 'MANUAL LABOUR')));

DROP TEMPORARY TABLE IF EXISTS `tmp_cl2`;
