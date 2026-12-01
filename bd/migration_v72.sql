-- =====================================================================
--  SIGES — Migration PRIMAIRE v72
--  Évaluations ouvertes à la saisie des enseignants — 01/12/2026
-- =====================================================================
--  Réglage choisi par le DIRECTEUR (ou le propriétaire) dans Paramètres >
--  Évaluations, modifiable à tout moment. Pistes française / anglaise ET
--  arabe, plus les absences aux évaluations.
--    'active'    : évaluation active uniquement
--    'trimestre' : choix parmi les évaluations du trimestre actif
--                  (DÉFAUT : règle en place depuis le 17/08/2026)
--    'toutes'    : choix parmi toutes les évaluations de l'année active
--  Même réglage qu'au secondaire (migration secondaire v40). La colonne est
--  aussi créée à l'usage (prim_saisie_seq_dispo()). Rejouable.
-- =====================================================================

SET @c := (SELECT COUNT(*) FROM information_schema.columns
           WHERE table_schema = DATABASE() AND table_name = 'etablissement'
             AND column_name = 'saisie_seq_enseignant');
SET @q := IF(@c = 0,
  'ALTER TABLE `etablissement` ADD COLUMN `saisie_seq_enseignant` enum(''active'',''trimestre'',''toutes'') NOT NULL DEFAULT ''trimestre''',
  'SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
