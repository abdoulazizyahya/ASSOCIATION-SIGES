-- Nom ARABE de l'établissement (13/12/2026) : en-tête du bulletin arabe de
-- la piste arabe (migration v51), colonne arabe à droite comme au primaire.
-- Saisi dans Paramètres → Configurations → Établissement ; à défaut, le nom
-- français est imprimé.

SET @c_v52 := (SELECT COUNT(*) FROM information_schema.columns
               WHERE table_schema = DATABASE() AND table_name = 'etablissement' AND column_name = 'nom_ar');
SET @sql_v52 := IF(@c_v52 = 0, 'ALTER TABLE `etablissement` ADD COLUMN `nom_ar` varchar(250) NULL DEFAULT NULL AFTER `nom_en`', 'SELECT 1');
PREPARE st_v52 FROM @sql_v52;
EXECUTE st_v52;
DEALLOCATE PREPARE st_v52;
