-- Absences JUSTIFIÉES et TRIMESTRES ANNULÉS de la piste arabe (14/12/2026).
-- Règle des notes arabes (primaire et secondaire) : quand au moins la moitié
-- de la classe a composé une matière à une évaluation, un élève sans note
-- est ABSENT et reçoit zéro (« ABS » sur le bulletin) ; si son absence est
-- justifiée ici, la matière est ignorée pour lui à cette évaluation (« ABJ »,
-- coefficient annulé). Saisie : Arabe → Saisie des notes, onglet Par classe,
-- case « Abs. justifiée ». Lu par secondaire/commun/pages/arabe/_arabe_lib.php.

CREATE TABLE IF NOT EXISTS `absence_justifiee_arabe` (
  `id_eleve` int unsigned NOT NULL,
  `id_mat` int unsigned NOT NULL,
  `id_seq` int unsigned NOT NULL,
  `id_classe` int unsigned NOT NULL,
  `raison` varchar(200) DEFAULT NULL,
  `id_utilisateur` int DEFAULT NULL,
  `modifie_le` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_eleve`, `id_mat`, `id_seq`),
  KEY `idx_absjar_classe_seq` (`id_classe`, `id_seq`),
  KEY `fk_absjar_mat` (`id_mat`),
  KEY `fk_absjar_seq` (`id_seq`),
  CONSTRAINT `fk_absjar_eleve` FOREIGN KEY (`id_eleve`) REFERENCES `eleve` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_absjar_mat` FOREIGN KEY (`id_mat`) REFERENCES `matiere_arabe` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_absjar_seq` FOREIGN KEY (`id_seq`) REFERENCES `sequence` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_absjar_classe` FOREIGN KEY (`id_classe`) REFERENCES `classe` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Trimestre ANNULÉ pour un élève sur la piste arabe (arrivée tardive, départ,
-- maladie longue) : ni moyenne, ni rang, trimestre hors moyenne annuelle.
-- SÉPARÉ de l'annulation française (trimestre_annulation) : chaque piste
-- s'annule à part. Page : Arabe → Annulation de trimestre.
CREATE TABLE IF NOT EXISTS `trimestre_annulation_arabe` (
  `id_eleve` int unsigned NOT NULL,
  `id_trim` int unsigned NOT NULL,
  `motif` varchar(255) DEFAULT NULL,
  `id_utilisateur` int unsigned DEFAULT NULL,
  `date_creation` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_eleve`, `id_trim`),
  KEY `idx_trimannar_trim` (`id_trim`),
  KEY `fk_trimannar_util` (`id_utilisateur`),
  CONSTRAINT `fk_trimannar_eleve` FOREIGN KEY (`id_eleve`) REFERENCES `eleve` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_trimannar_trim` FOREIGN KEY (`id_trim`) REFERENCES `trimestre` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_trimannar_util` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
