-- Langue d'enseignement « bilingue arabe / français » (12/12/2026).
-- Réservée aux écoles islamiques (enseignement secondaire professionnel,
-- migration v46) : choisie à la création de l'école, dans Association →
-- Modifier ou dans Paramètres → Établissement. Bulletins imprimables en
-- français ou en arabe (intitulés arabes des matières : migration v48).
-- Les écoles islamiques déjà créées (CEDEV) passent en arabe / français.

ALTER TABLE `etablissement`
  MODIFY COLUMN `langue_enseignement` enum('francophone','anglophone','bilingue','arabe_francais') NOT NULL DEFAULT 'francophone';

UPDATE `etablissement` SET `langue_enseignement` = 'arabe_francais'
 WHERE `ordre_enseignement` = 'islamique' AND `langue_enseignement` = 'francophone';
