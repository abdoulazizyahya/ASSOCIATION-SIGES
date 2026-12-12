-- Enseignement islamique (secondaire professionnel), 12/12/2026.
-- Troisième ordre d'enseignement d'une école secondaire, à côté du général
-- et du technique : notes par séquence et bulletins par matière comme le
-- technique, avec les niveaux (Mise à niveau, 1ère à 10ème année), groupes et
-- matières arabe / français de l'enseignement islamique (CEDEV). Choisi à la
-- création de l'école ou dans Association → Modifier.
-- Aucune école existante ne change d'ordre.

ALTER TABLE `etablissement`
  MODIFY COLUMN `ordre_enseignement` enum('general','technique','islamique') NOT NULL DEFAULT 'general';

-- Opérateurs de paiement d'une école créée en technique : la
-- création les omettait (seed mal découpé), « CASH » manquant = aucun paiement
-- possible. Sans effet là où ils existent.
INSERT IGNORE INTO `operateur_paiement` (`id`, `libelle`, `logo`) VALUES
('CASH', 'Espèces', 'cash.png'),
('OM', 'Orange Money', 'om.png'),
('MOMO', 'MTN Mobile Money', 'momo.jpg'),
('AFRILAND', 'Afriland First Bank', 'afriland.png'),
('CAMPOST', 'CAMPOST', 'campost.png'),
('ECOBANK', 'Ecobank', 'ecobank.png'),
('EU', 'Express Union', 'eu.png'),
('UBA', 'UBA', 'uba.jpg');
