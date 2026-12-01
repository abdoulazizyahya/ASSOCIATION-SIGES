-- =====================================================================
--  SIGES — Migration SECONDAIRE v40
--  Séquences ouvertes à la saisie des enseignants — 01/12/2026
-- =====================================================================
--  Réglage choisi dans Paramètres > Évaluations par l'administration
--  (ADMIN / PROVISEUR / FONDATEUR / propriétaire), modifiable à tout
--  moment. Saisie par séquence seulement (technique, modèle « Matières »
--  du général — 2nd cycle) ; l'APC n'est pas concerné.
--    'active'    : séquence active uniquement (comportement historique)
--    'trimestre' : choix parmi les séquences du trimestre actif
--    'toutes'    : choix parmi toutes les séquences de l'année active
--  La colonne est aussi créée à l'usage (sec_saisie_seq_dispo()). Rejouable.
-- =====================================================================

SET @c := (SELECT COUNT(*) FROM information_schema.columns
           WHERE table_schema = DATABASE() AND table_name = 'etablissement'
             AND column_name = 'saisie_seq_enseignant');
SET @q := IF(@c = 0,
  'ALTER TABLE `etablissement` ADD COLUMN `saisie_seq_enseignant` enum(''active'',''trimestre'',''toutes'') NOT NULL DEFAULT ''active''',
  'SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
