-- =====================================================================
--  SIGES — Migration PRIMAIRE v73
--  Annulation d'évaluation de la PISTE ARABE — 14/12/2026
-- =====================================================================
--  Règles communes aux pistes (décision du 14/12/2026) :
--    • absent à une évaluation que la moitié de la classe a composée = 0 ;
--    • absence justifiée = matière ignorée (absence_justifiee_arabe, v38) ;
--    • moins de la moitié des matières composées = « Non classé » ;
--    • arrivée tardive, départ, maladie longue : la direction ANNULE
--      l'évaluation pour l'élève (ni note, ni zéro, ni coefficient).
--  L'annulation arabe est SÉPARÉE de l'annulation française
--  (evaluation_annulee, v40) : chaque piste s'annule à part.
--  Page : Pédagogie arabe → Annulation d'évaluation.
--  Convention : SQL pur, autosuffisant, idempotent.
-- =====================================================================

CREATE TABLE IF NOT EXISTS `evaluation_annulee_arabe` (
  `id_eleve`       int unsigned NOT NULL,
  `id_seq`         int NOT NULL,
  `classe`         int NOT NULL,
  `motif`          varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_utilisateur` int DEFAULT NULL,
  `annule_le`      timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_eleve`,`id_seq`),
  KEY `idx_evannar_classe_seq` (`classe`,`id_seq`),
  KEY `fk_evannar_seq` (`id_seq`),
  KEY `fk_evannar_utilisateur` (`id_utilisateur`),
  CONSTRAINT `fk_evannar_eleve` FOREIGN KEY (`id_eleve`) REFERENCES `eleve` (`id_eleve`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_evannar_seq` FOREIGN KEY (`id_seq`) REFERENCES `sequence` (`id_seq`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_evannar_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `user` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
