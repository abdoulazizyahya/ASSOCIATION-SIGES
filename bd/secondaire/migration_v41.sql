-- =====================================================================
--  SIGES — Migration SECONDAIRE v41
--  Périmètre des surveillants généraux et des censeurs
-- =====================================================================
--  valeur selon la portée : section = libelle_section, cycle = id_cycle,
--  niveau = code_niveau, serie = serie.id, filiere = filiere.id,
--  classe = classe.id, tout = ''. Aucune ligne = toutes les classes.
-- =====================================================================

CREATE TABLE IF NOT EXISTS `surveillance_perimetre` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `matricule_ens` int NOT NULL,
  `fonction` enum('SG','CENSEUR') NOT NULL,
  `portee` enum('tout','section','cycle','niveau','serie','filiere','classe') NOT NULL,
  `valeur` varchar(50) NOT NULL DEFAULT '',
  `val_annee` varchar(10) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_perimetre` (`matricule_ens`, `fonction`, `portee`, `valeur`, `val_annee`),
  KEY `idx_perimetre_annee` (`val_annee`, `fonction`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `surveillance_perimetre`
  MODIFY `portee` enum('tout','section','cycle','niveau','serie','filiere','classe') NOT NULL;
