-- Compétences : bouton Activer / Désactiver (10/12/2026).
-- Une compétence désactivée n'apparaît plus ni à la saisie, ni sur les
-- bulletins, relevés et fiches, et ne compte plus dans les moyennes. Ses
-- notes sont conservées : la réactiver les fait réapparaître telles quelles.
-- Toutes les compétences existantes restent actives.

ALTER TABLE `competence`
  ADD COLUMN `actif` tinyint(1) NOT NULL DEFAULT 1 AFTER `ordre`;
