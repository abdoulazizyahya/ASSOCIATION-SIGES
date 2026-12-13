-- Cas sociaux au secondaire (13/12/2026), comme au primaire (migration
-- primaire v39) : case « Cas social » + pourcentage de réduction dans la
-- fiche élève (Informations complémentaires). La réduction s'applique au
-- montant dû du PAIEMENT PRIVÉ (frais propres à l'école) : versement, reçu,
-- états, impayés, statistiques et liste dédiée « Cas sociaux ».

SET @c_v50 := (SELECT COUNT(*) FROM information_schema.columns
               WHERE table_schema = DATABASE() AND table_name = 'info_supplementaires' AND column_name = 'cas_social');
SET @sql_v50 := IF(@c_v50 = 0,
  'ALTER TABLE `info_supplementaires` ADD COLUMN `cas_social` tinyint(1) NOT NULL DEFAULT 0 AFTER `type_refugie`, ADD COLUMN `pourcentage_reduction` decimal(5,2) NOT NULL DEFAULT 0 AFTER `cas_social`',
  'SELECT 1');
PREPARE st_v50 FROM @sql_v50;
EXECUTE st_v50;
DEALLOCATE PREPARE st_v50;
