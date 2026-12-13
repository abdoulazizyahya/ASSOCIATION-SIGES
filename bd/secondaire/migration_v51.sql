-- Piste ARABE au secondaire (13/12/2026), comme au primaire : une école
-- secondaire peut être bilingue français / arabe, bilingue anglais / arabe
-- ou trilingue (français / anglais / arabe). L'arabe y est une piste à part
-- (menu Pédagogie → Arabe) : ses propres groupes et matières (intitulés
-- arabe / français), ses coefficients par classe, ses notes par évaluation
-- et ses affectations d'enseignants. Rien n'est partagé avec les matières,
-- notes et bulletins français / anglais, qui restent inchangés.
-- Les niveaux reçoivent leur appellation arabe (6e → الفصل الأول الإعدادي…).
-- Collège Minhadjoul Mouslim : trilingue, 10 matières arabes en 3 groupes
-- pour ses classes de 6e, 5e et 4e.

ALTER TABLE `etablissement`
  MODIFY COLUMN `langue_enseignement` enum('francophone','anglophone','bilingue','arabe_francais','francais_arabe','anglais_arabe','trilingue') NOT NULL DEFAULT 'francophone';

SET @c_v51 := (SELECT COUNT(*) FROM information_schema.columns
               WHERE table_schema = DATABASE() AND table_name = 'niveau' AND column_name = 'libelle_ar');
SET @sql_v51 := IF(@c_v51 = 0, 'ALTER TABLE `niveau` ADD COLUMN `libelle_ar` varchar(100) NULL DEFAULT NULL AFTER `libelle_niv`', 'SELECT 1');
PREPARE st_v51 FROM @sql_v51;
EXECUTE st_v51;
DEALLOCATE PREPARE st_v51;

UPDATE `niveau` SET `libelle_ar` = CASE `code_niveau`
    WHEN '6 eme' THEN 'الفصل الأول الإعدادي'
    WHEN '5 eme' THEN 'الفصل الثاني الإعدادي'
    WHEN '4 eme' THEN 'الفصل الثالث الإعدادي'
    WHEN '3 eme' THEN 'الفصل الرابع الإعدادي'
    WHEN '2nde'  THEN 'الفصل الأول الثانوي'
    WHEN '1ere'  THEN 'الفصل الثاني الثانوي'
    WHEN 'Tle'   THEN 'الفصل الثالث الثانوي'
  END
 WHERE COALESCE(`libelle_ar`, '') = ''
   AND `code_niveau` IN ('6 eme', '5 eme', '4 eme', '3 eme', '2nde', '1ere', 'Tle');

CREATE TABLE IF NOT EXISTS `groupe_matiere_arabe` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `libelle_fr` varchar(150) NOT NULL,
  `libelle_ar` varchar(150) DEFAULT NULL,
  `ordre` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `matiere_arabe` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(20) DEFAULT NULL,
  `libelle_fr` varchar(120) NOT NULL,
  `libelle_ar` varchar(120) DEFAULT NULL,
  `id_groupe` int unsigned DEFAULT NULL,
  `coef_defaut` tinyint unsigned NOT NULL DEFAULT '1',
  `ordre` int NOT NULL DEFAULT '1',
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `fk_matar_groupe` (`id_groupe`),
  CONSTRAINT `fk_matar_groupe` FOREIGN KEY (`id_groupe`) REFERENCES `groupe_matiere_arabe` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `discipline_arabe` (
  `id_classe` int unsigned NOT NULL,
  `id_mat` int unsigned NOT NULL,
  `coef` tinyint unsigned NOT NULL DEFAULT '1',
  `ordre` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_classe`, `id_mat`),
  KEY `fk_discar_mat` (`id_mat`),
  CONSTRAINT `fk_discar_classe` FOREIGN KEY (`id_classe`) REFERENCES `classe` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_discar_mat` FOREIGN KEY (`id_mat`) REFERENCES `matiere_arabe` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `note_arabe` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_eleve` int unsigned NOT NULL,
  `id_mat` int unsigned NOT NULL,
  `id_seq` int unsigned NOT NULL,
  `valeur` decimal(5,2) DEFAULT NULL,
  `modifie_le` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_note_arabe` (`id_eleve`, `id_mat`, `id_seq`),
  KEY `fk_notear_mat` (`id_mat`),
  KEY `fk_notear_seq` (`id_seq`),
  CONSTRAINT `fk_notear_eleve` FOREIGN KEY (`id_eleve`) REFERENCES `eleve` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notear_mat` FOREIGN KEY (`id_mat`) REFERENCES `matiere_arabe` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notear_seq` FOREIGN KEY (`id_seq`) REFERENCES `sequence` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `dispenser_arabe` (
  `matricule_ens` int NOT NULL,
  `id_classe` int unsigned NOT NULL,
  `id_mat` int unsigned NOT NULL,
  `id_annee` int unsigned NOT NULL,
  PRIMARY KEY (`id_classe`, `id_mat`, `id_annee`),
  KEY `idx_dispar_ens` (`matricule_ens`, `id_annee`),
  KEY `fk_dispar_mat` (`id_mat`),
  KEY `fk_dispar_annee` (`id_annee`),
  CONSTRAINT `fk_dispar_classe` FOREIGN KEY (`id_classe`) REFERENCES `classe` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dispar_mat` FOREIGN KEY (`id_mat`) REFERENCES `matiere_arabe` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dispar_annee` FOREIGN KEY (`id_annee`) REFERENCES `annee_scolaire` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Collège Minhadjoul Mouslim ──────────────────────────────────────────
SET @mhj_v51 := (SELECT COUNT(*) FROM `etablissement` WHERE UPPER(TRIM(`nom_fr`)) = 'COLLEGE MINHADJOUL MOUSLIM');

UPDATE `etablissement` SET `langue_enseignement` = 'trilingue'
 WHERE @mhj_v51 > 0 AND `langue_enseignement` IN ('francophone', 'bilingue');

INSERT INTO `groupe_matiere_arabe` (`libelle_fr`, `libelle_ar`, `ordre`)
SELECT t.fr, t.ar, t.o FROM (
    SELECT 'GROUPE A' AS fr, 'المجموعة أ' AS ar, 1 AS o
    UNION ALL SELECT 'GROUPE B', 'المجموعة ب', 2
    UNION ALL SELECT 'GROUPE C', 'المجموعة ج', 3
) t
WHERE @mhj_v51 > 0 AND NOT EXISTS (SELECT 1 FROM `groupe_matiere_arabe` g WHERE g.`libelle_fr` = t.fr);

INSERT INTO `matiere_arabe` (`code`, `libelle_fr`, `libelle_ar`, `id_groupe`, `coef_defaut`, `ordre`)
SELECT t.code, t.fr, t.ar, g.`id`, t.coef, t.o FROM (
    SELECT 'TILAWA' AS code, 'TILAWA' AS fr, 'التلاوة' AS ar, 'GROUPE A' AS grp, 3 AS coef, 1 AS o
    UNION ALL SELECT 'HIFZOU',   'HIFZOU',       'الحفظ',         'GROUPE A', 3, 2
    UNION ALL SELECT 'TAFSIR',   'TAFSIR',       'التفسير',       'GROUPE A', 2, 3
    UNION ALL SELECT 'TADJWID',  'TADJWID',      'التجويد',       'GROUPE A', 2, 4
    UNION ALL SELECT 'AKIIDAH',  'AKIIDAH',      'العقيدة',       'GROUPE B', 3, 5
    UNION ALL SELECT 'HADITHI',  'HADITHI',      'الحديث',        'GROUPE B', 2, 6
    UNION ALL SELECT 'FIQHOU',   'FIQHOU',       'الفقه',         'GROUPE B', 2, 7
    UNION ALL SELECT 'SIRAH',    'SIRAH',        'السيرة',        'GROUPE C', 2, 8
    UNION ALL SELECT 'TARBIYAH', 'TARBIYAH',     'التربية',       'GROUPE C', 2, 9
    UNION ALL SELECT 'LANGUE_AR','LANGUE ARABE', 'اللغة العربية', 'GROUPE C', 2, 10
) t
JOIN `groupe_matiere_arabe` g ON g.`libelle_fr` = t.grp
WHERE @mhj_v51 > 0 AND NOT EXISTS (SELECT 1 FROM `matiere_arabe` m WHERE m.`code` = t.code);

INSERT IGNORE INTO `discipline_arabe` (`id_classe`, `id_mat`, `coef`, `ordre`)
SELECT c.`id`, m.`id`, m.`coef_defaut`, m.`ordre`
  FROM `classe` c
  JOIN `matiere_arabe` m ON m.`actif` = 1
 WHERE @mhj_v51 > 0 AND c.`archivee` = 0 AND c.`code_niveau` IN ('6 eme', '5 eme', '4 eme');
