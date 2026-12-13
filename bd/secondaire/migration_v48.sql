-- Intitulés ARABES des matières et des groupes (12/12/2026) : bulletin des
-- écoles islamiques imprimable en arabe ou en français (langue « arabe /
-- français », v47), comme le bulletin anglais / français de la section
-- bilingue. Intitulé arabe d'une matière saisi dans Matières (catalogue).
-- Écoles islamiques déjà créées (CEDEV) : intitulés arabes des matières et
-- groupes de l'enseignement islamique (bd/secondaire/outils/importer_cedev.php,
-- MATIERES_AR et GROUPES), sans toucher à un intitulé déjà saisi.

SET @c_v48 := (SELECT COUNT(*) FROM information_schema.columns
               WHERE table_schema = DATABASE() AND table_name = 'matiere' AND column_name = 'libelle_ar');
SET @sql_v48 := IF(@c_v48 = 0, 'ALTER TABLE `matiere` ADD COLUMN `libelle_ar` varchar(120) NULL DEFAULT NULL AFTER `libelle_en`', 'SELECT 1');
PREPARE st_v48 FROM @sql_v48;
EXECUTE st_v48;
DEALLOCATE PREPARE st_v48;

SET @c_v48 := (SELECT COUNT(*) FROM information_schema.columns
               WHERE table_schema = DATABASE() AND table_name = 'groupe' AND column_name = 'libelle_ar');
SET @sql_v48 := IF(@c_v48 = 0, 'ALTER TABLE `groupe` ADD COLUMN `libelle_ar` varchar(250) NULL DEFAULT NULL AFTER `libelle_en`', 'SELECT 1');
PREPARE st_v48 FROM @sql_v48;
EXECUTE st_v48;
DEALLOCATE PREPARE st_v48;

SET @islamique_v48 := (SELECT COUNT(*) FROM `etablissement` WHERE `ordre_enseignement` = 'islamique');

UPDATE `groupe` SET `libelle_ar` = CASE `libelle_groupe_comp`
    WHEN 'Matières de base' THEN 'المواد الأساسية'
    WHEN 'Matières du second groupe' THEN 'مواد المجموعة الثانية'
    WHEN 'Matières d\'ordre général' THEN 'المواد العامة'
  END
 WHERE @islamique_v48 > 0 AND COALESCE(`libelle_ar`, '') = ''
   AND `libelle_groupe_comp` IN ('Matières de base', 'Matières du second groupe', 'Matières d\'ordre général');

UPDATE `matiere` SET `libelle_ar` = CASE `libelle`
    WHEN 'Hifzou / Mémorisation' THEN 'الحفظ'
    WHEN 'Tadjwid / Modulation' THEN 'التجويد'
    WHEN 'Hadith / Tradition prophétique' THEN 'الحديث'
    WHEN 'Tawhid / Théologie' THEN 'التوحيد'
    WHEN 'Fiqhou / Jurisprudence' THEN 'الفقه'
    WHEN 'Siira / Histoire' THEN 'السيرة'
    WHEN 'Aadab / Adab Noussous(E.M et L.P)' THEN 'الأدب والنصوص'
    WHEN 'Louga / Sarf (Langue et Conjugaison)' THEN 'اللغة والصرف'
    WHEN 'Mouhâdassa / Langage' THEN 'المحادثة'
    WHEN 'Nah wou (A & F) / Grammaire (A & F)' THEN 'النحو (A & F)'
    WHEN 'Français' THEN 'اللغة الفرنسية'
    WHEN 'Anglais' THEN 'اللغة الإنجليزية'
    WHEN 'Informatique' THEN 'الإعلام الآلي'
    WHEN 'E.C.M.' THEN 'التربية المدنية'
    WHEN 'Nachâtat / Activités Sociales' THEN 'النشاطات'
    WHEN 'T.M / E.M' THEN 'الأشغال اليدوية'
    WHEN 'Imlâ / Dictée' THEN 'الإملاء'
    WHEN 'Khattou / Ecriture' THEN 'الخط'
    WHEN 'Quirâa (a) / Lecture (a)' THEN 'القراءة (أ)'
    WHEN 'Quirâa (b) / Lecture (b)' THEN 'القراءة (ب)'
    WHEN 'Nah wou / Grammaire' THEN 'النحو'
    WHEN 'Sarf / Conjugaison' THEN 'الصرف'
    WHEN 'Incha / Rédaction' THEN 'الإنشاء'
    WHEN 'Géographie' THEN 'الجغرافيا'
    WHEN 'Mathématiques' THEN 'الرياضيات'
    WHEN 'Traduction' THEN 'الترجمة'
    WHEN 'Tafsir / Interprétation du Coran' THEN 'التفسير'
    WHEN 'Quirâa / Lecture' THEN 'القراءة'
    WHEN 'Louga / Langue' THEN 'اللغة'
    WHEN 'Aadâb / Education' THEN 'الآداب'
    WHEN 'Nahwou(A) et (B) / Grammaire' THEN 'النحو (أ) و(ب)'
    WHEN 'Taarih / Histoire' THEN 'التاريخ'
    WHEN 'Hissab / Calcul' THEN 'الحساب'
    WHEN 'Moutâlâa / Lecture expliquée' THEN 'المطالعة'
    WHEN 'Taabir / Vocabulaire' THEN 'التعبير'
    WHEN 'Tilawa / Coran' THEN 'التلاوة'
    WHEN 'Balagua / Rhetorique' THEN 'البلاغة'
    WHEN 'Tarbiyatoul Awlaad / Edu.de base' THEN 'تربية الأولاد'
    WHEN 'Hitaba / Sermon' THEN 'الخطابة'
    WHEN 'Touroukoul Tadriss / Méthodes d\'Enseignement' THEN 'طرق التدريس'
    WHEN 'Moustalahoul Hadith / Termes prophétiques' THEN 'مصطلح الحديث'
    WHEN 'Ousouloul Fiqhou / Sources de jurisprud.' THEN 'أصول الفقه'
    WHEN 'Histoire' THEN 'التاريخ'
    WHEN 'Ousouloul Tafsir / Sources d\'interpr. coran' THEN 'أصول التفسير'
    WHEN 'Hadaara / Civilisation' THEN 'الحضارة'
    WHEN 'Daawa / Prêche' THEN 'الدعوة'
    WHEN 'Imama' THEN 'الإمامة'
    WHEN 'Ousouloul Hadith / Source de la prophetie' THEN 'أصول الحديث'
    WHEN 'Khataba / Sermon & Tarbia / Education de B' THEN 'الخطابة والتربية'
    WHEN 'Manahidj bahas / Curricula de recherche' THEN 'مناهج البحث'
    WHEN 'Taarih Adab / Histoire de la littérature' THEN 'تاريخ الأدب'
    WHEN 'Imama & Tarbia / Education de B' THEN 'الإمامة والتربية'
    WHEN 'Faraaib / L\'héritage' THEN 'الفرائض'
    WHEN 'Tr Adab / Histoire Lit' THEN 'تاريخ الأدب'
    WHEN 'Khataba / sermon' THEN 'الخطابة'
    WHEN 'Hadaara (Civ) / Tarbiya (Edu)' THEN 'الحضارة والتربية'
    WHEN 'Firaques' THEN 'الفرق'
  END
 WHERE @islamique_v48 > 0 AND COALESCE(`libelle_ar`, '') = ''
   AND `libelle` IN ('Hifzou / Mémorisation', 'Tadjwid / Modulation', 'Hadith / Tradition prophétique', 'Tawhid / Théologie', 'Fiqhou / Jurisprudence', 'Siira / Histoire', 'Aadab / Adab Noussous(E.M et L.P)', 'Louga / Sarf (Langue et Conjugaison)', 'Mouhâdassa / Langage', 'Nah wou (A & F) / Grammaire (A & F)', 'Français', 'Anglais', 'Informatique', 'E.C.M.', 'Nachâtat / Activités Sociales', 'T.M / E.M', 'Imlâ / Dictée', 'Khattou / Ecriture', 'Quirâa (a) / Lecture (a)', 'Quirâa (b) / Lecture (b)', 'Nah wou / Grammaire', 'Sarf / Conjugaison', 'Incha / Rédaction', 'Géographie', 'Mathématiques', 'Traduction', 'Tafsir / Interprétation du Coran', 'Quirâa / Lecture', 'Louga / Langue', 'Aadâb / Education', 'Nahwou(A) et (B) / Grammaire', 'Taarih / Histoire', 'Hissab / Calcul', 'Moutâlâa / Lecture expliquée', 'Taabir / Vocabulaire', 'Tilawa / Coran', 'Balagua / Rhetorique', 'Tarbiyatoul Awlaad / Edu.de base', 'Hitaba / Sermon', 'Touroukoul Tadriss / Méthodes d\'Enseignement', 'Moustalahoul Hadith / Termes prophétiques', 'Ousouloul Fiqhou / Sources de jurisprud.', 'Histoire', 'Ousouloul Tafsir / Sources d\'interpr. coran', 'Hadaara / Civilisation', 'Daawa / Prêche', 'Imama', 'Ousouloul Hadith / Source de la prophetie', 'Khataba / Sermon & Tarbia / Education de B', 'Manahidj bahas / Curricula de recherche', 'Taarih Adab / Histoire de la littérature', 'Imama & Tarbia / Education de B', 'Faraaib / L\'héritage', 'Tr Adab / Histoire Lit', 'Khataba / sermon', 'Hadaara (Civ) / Tarbiya (Edu)', 'Firaques');
