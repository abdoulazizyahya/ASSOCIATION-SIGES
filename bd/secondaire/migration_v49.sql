-- Intitulé FRANÇAIS d'une compétence rédigée en arabe (13/12/2026) : le
-- bulletin français affiche alors la compétence en deux lignes, français
-- puis arabe (police arabe grasse, agrandie). Saisi dans Matières →
-- Compétences, champ « Intitulé français (compétence en arabe) ».
-- Traductions des compétences arabes déjà saisies (Collège bilingue
-- Promeducam, 6e, 1er trimestre) : seulement là où le texte arabe est
-- exactement celui-ci et qu'aucun intitulé français n'est saisi.

SET @c_v49 := (SELECT COUNT(*) FROM information_schema.columns
               WHERE table_schema = DATABASE() AND table_name = 'competence' AND column_name = 'libelle_fr');
SET @sql_v49 := IF(@c_v49 = 0, 'ALTER TABLE `competence` ADD COLUMN `libelle_fr` varchar(600) NULL DEFAULT NULL AFTER `libelle_en`', 'SELECT 1');
PREPARE st_v49 FROM @sql_v49;
EXECUTE st_v49;
DEALLOCATE PREPARE st_v49;

UPDATE `competence` c
  JOIN (
    SELECT 'تقدير على أن يعرف ربه، ورسوله، والعبادة تعريفا صحيحا' AS ar,
           'Être capable de connaître correctement son Seigneur, son Messager et l''adoration' AS fr
    UNION ALL SELECT 'تقدير على أن يعرف الإيمان تعريفا صحيحا ويعدد نواقض الوضوء',
           'Être capable de définir correctement la foi et d''énumérer ce qui annule les ablutions'
    UNION ALL SELECT 'استخدام أدوات لغوية مناسبة للحديث عن حجرة الدراسة',
           'Utiliser des outils linguistiques appropriés pour parler de la salle de classe'
    UNION ALL SELECT 'تقدير على أن يتعرّف على الفعل المضارع، ويُميّزه من بين الأفعال،',
           'Être capable de reconnaître le verbe à l''inaccompli (présent) et de le distinguer parmi les verbes'
    UNION ALL SELECT 'تقدير على أن يراجع من السور النباء حتى نهاية السورة الناس تلاوة بتجويد صحيح، وحفظًا متقنًا، ويتلوها بدون أخطاء.',
           'Être capable de réviser les sourates d''An-Naba'' jusqu''à An-Nâs : récitation correcte (tajwid), mémorisation solide, sans fautes'
    UNION ALL SELECT 'تقدير على أن يحفظ السور الجمعة حتى نهاية السورة المنافقون بحفظ متقن، ويتلوها بدون أخطاء.',
           'Être capable de mémoriser parfaitement les sourates Al-Jumu''a à Al-Munâfiqûn et de les réciter sans fautes'
  ) t ON t.ar COLLATE utf8mb4_bin = TRIM(c.`libelle`) COLLATE utf8mb4_bin
SET c.`libelle_fr` = t.fr
WHERE COALESCE(c.`libelle_fr`, '') = '';
