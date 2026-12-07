-- Compétences APC 3e, 4e, Form 4 et Form 5 : modèles de la délégation (bulletins 2025-2026).
-- Année active seulement. Les notes ne sont jamais supprimées :
--  1. intitulés agrandis à 600 caractères (le bulletin coupe l'affichage à 150, avec « ... ») ;
--  2. textes coupés ou faux corrigés, seulement s'ils ont encore le texte d'origine de SIGES
--     (un texte saisi autrement par l'école n'est pas touché) ;
--  3. compétences manquantes ajoutées, sans dépasser le nombre prévu par le modèle ;
--  4. doublons et morceaux de phrase retirés, seulement s'ils n'ont ni note ni absence justifiée ;
--  5. ordre remis comme sur le modèle.

ALTER TABLE `competence`
  MODIFY `libelle` varchar(600) NOT NULL,
  MODIFY `libelle_en` varchar(600) DEFAULT NULL;


-- 2. Corrections d'intitulés

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Lire et écrire correctement le grec ancien, puis manipuler correctement les différentes catégories grammaticales de la langue grecque pour traduire les textes simples.'
WHERE m.`libelle` = 'LETTRES CLASSIQUES (GREC)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Lire et écrire correctement le grec ancien, puis manipuler correctement les différentes catégories grammaticales de la langue grecque pour traduire le';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Comprendre et produire de courts textes/énoncés écrits d''au moins 50 mots, relatifs à la vie quotidienne et à la vie familiale et sociale.'
WHERE m.`libelle` = 'LVII - ALLEMAND' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Comprendre et produire, dans un langage courant, un message écrit d''au moins 50 mots, relatif à la vie socio familiale et économique';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Comprendre et produire de courts textes/énoncés oraux relatifs à la vie quotidienne et à la vie familiale et sociale.'
WHERE m.`libelle` = 'LVII - ALLEMAND' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Comprendre et produire, dans un langage courant, un message oral relatif à la vie socio familiale et économique';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Résoudre des situations problèmes relatives à l''arithmétique, aux nombres réels, aux propriétés de Thalès et à la trigonométrie dans le triangle rectangle.'
WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Résoudre des situations problèmes relatives à l''arithmétique, aux nombres réels, aux propriétés de Thalès et à la trigonométrie dans le triangle recta';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations-problèmes se rapportant aux transformations chimiques de la matière, à la coupe simple et aux systèmes poulies-courroie.'
WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations-problèmes se rapportant aux transformations chimiques de la matière, à la coupe simple';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Communiquer, en utilisant le langage et les symboles scientifiques, sur les transformations chimiques de la matière, la coupe simple et les systèmes poulies- courroie.'
WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Communiquer, en utilisant le langage et les symboles scientifiques, sur les transformations chimiques de la matière, la coupe simple et les systèmes p';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la récurrence des anomalies et/ou des caractères nouveaux dans les familles.'
WHERE m.`libelle` = 'SVTEEHB' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la récurrence des anomali';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Adopter des attitudes citoyennes universelles, distinguer l''information vraie de la fausse en mettant en évidence les sanctions liées à la violation de l''éthique numérique.'
WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Adopter des attitudes citoyennes universelles, distinguer l''information vraie de la fausse en mettant en évidence les sanctions liées à la violation d';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Comprendre et produire de courts dialogues ou énoncés/textes écrits d''au moins 50 mots, relatifs à l''environnement, à la santé, au bien-être et aux médias et communication.'
WHERE m.`libelle` = 'LVII - ALLEMAND' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Comprendre et produire de courts dialogues ou énoncés/textes écrits d''au moins 50 mots, relatifs à l''environnement, à la santé, au bien-être et aux mé';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Comprendre et produire, dans un langage courant, un message écrit d''au moins 50 mots, relatif au bien être, à la santé, à l''environnement et à la citoyenneté'
WHERE m.`libelle` = 'LVII - ARABE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Comprendre et produire, dans un langage courant, un message écrit d''au moins 50 mots, relatif au bien être, à la santé, à l''environnement et à la cito';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Résoudre des situations problèmes relatives au calcul littéral, à la section d''une pyramide ou d''un cône par un plan parallèle à la base, aux vecteurs, aux équations, inéquations et systèmes et aux équations de droites.'
WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Résoudre des situations problèmes relatives au calcul littéral, à la section d''une pyramide ou d''un cône par un plan parallèle à la base, aux vecteurs';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations-problèmes se rapportant aux engrenages, aux machines simples, à l''utilisation de l''énergie électrique, à la gestion et l''utilisation des produits pétroliers et des matières plastiques.'
WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations-problèmes se rapportant aux engrenages, aux machines simples, à l''utilisation de l''éner';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Communiquer, en utilisant le langage et les symboles scientifiques et techniques, sur les engrenages, sur les machines simples, sur l''utilisation de l''énergie électrique, sur la gestion et l''utilisation des produits pétroliers et des matières plastiques et sur la protection de l''environnement.'
WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Communiquer, en utilisant le langage et les symboles scientifiques et techniques, sur les engrenages, sur les machines simples, sur l''utilisation de l';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à l''amélioration de la santé individuelle et des collectivités.'
WHERE m.`libelle` = 'SVTEEHB' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à l''amélioration de la sant';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Résoudre des situations problèmes relatives aux statistiques, aux angles inscrits dans un cercle, aux polygones réguliers, à l''homothétie et aux applications affines.'
WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3
  AND c.`libelle` = 'Résoudre des situations problèmes relatives aux statistiques, aux angles inscrits dans un cercle, aux polygones réguliers, à l''homothétie et aux appli';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, une situation-problème se rapportant à des projets techniques simples liés aux moteurs à combustion interne et électriques, et à l''électricité domestique.'
WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3
  AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, une situation-problème se rapportant à des projets techniques simples liés aux moteurs à combustion in';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Communiquer, en utilisant le langage et les symboles scientifiques et techniques, sur les moteurs à combustion interne, les moteurs électriques, l''électricité domestique, et les dangers du courant électrique.'
WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3
  AND c.`libelle` = 'Communiquer, en utilisant le langage et les symboles scientifiques et techniques, sur les moteurs à combustion interne, les moteurs électriques, l''éle';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la récurrence des risques d''origine naturelle.'
WHERE m.`libelle` = 'SVTEEHB' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3
  AND c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la récurrence des risques';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use appropriate language resources to listen, speak, read and write about social integration (traditions and customs of Cameroon and conflict resolution).'
WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Use appropriate language resources to listen, speak, read and write about social integration (traditions and customs of Cameroon and conflict resoluti';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Installer un logiciel applicatif et présenter son interface d''une part et mettre en évidence le rôle et les fonctions des logiciels systèmes d''autre part.'
WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Installer un logiciel applicatif et présenter son interface d''une part et mettre en évidence le rôle et les fonctions des logiciels systèmes d''autre p';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Reproduire une image liée à la famille et à la société.'
WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Reproduire une image liée à la famille et la société.';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Lire, écrire, analyser les éléments constitutifs du discours latin et traduire les textes d''initiation en faisant appel aux notions de morphologies nominale et verbale.'
WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Lire, écrire, analyser les éléments constitutifs du discours latin et traduire les textes d''initiation en faisant appel aux notions de morphologies no';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Comprendre et produire (écrit/ oral) un texte (pinyin et/ou caractères) écrit et oral en rapport avec le climat, le corps humain (portrait) et la consultation médicale.'
WHERE m.`libelle` = 'LVII - CHINOIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Comprendre et produire (écrit/ oral) un texte (pinyin et/ou caractères) écrit et oral en rapport avec le climat, le corps humain (portrait) et la con';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations-problèmes relatives aux propriétés de la matière, à l''utilisation des instruments de dessin, à la mise en page et la cotation d''un dessin technique.'
WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Relatives aux propriétés de la matière, à l''utilisation des instruments de dessin, la mise en page et la cotation d''un dessin technique.';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Communiquer, en utilisant le langage et les symboles scientifiques, sur les propriétés de la matière, l''utilisation des instruments de dessin, la mise en page et la cotation d''un dessin technique.'
WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Communiquer, en utilisant le langage et les symboles scientifiques, sur les propriétés de la matière, l''utilisation des instruments de dessin, la mise';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la couverture des besoins alimentaires de l''Homme.'
WHERE m.`libelle` = 'SVTEEHB' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la couverture des besoins';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la gestion durable de la biodiversité et l''amélioration de la santé de l''appareil moteur.'
WHERE m.`libelle` = 'SVTEEHB' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la gestion durable de la';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use appropriate language resources to listen, speak, read and write about the protection of the environment and the fight against endemic and pandemic diseases.'
WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Use appropriate language resources to listen, speak, read and write about the protection of the environment and the fight against endemic and pandemic';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Comprendre et produire de courts énoncés/textes écrits d''au moins 40 mots, relatifs à l''environnement, à la santé, au bien-être et aux médias et communication.'
WHERE m.`libelle` = 'LVII - ALLEMAND' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Comprendre et produire de courts énoncés/textes écrits d''au moins 40 mots, relatifs à l''environnement, à la santé, au bien-être et aux médias et commu';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Comprendre et produire, dans un langage courant, un message écrit d''au moins 40 mots, relatif au bien être, à la santé, à l''environnement et à la citoyenneté'
WHERE m.`libelle` = 'LVII - ARABE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Comprendre et produire, dans un langage courant, un message écrit d''au moins 40 mots, relatif au bien être, à la santé, à l''environnement et à la cit';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Comprendre et produire (écrit/ oral) un texte (pinyin et/ou caractères) en rapport avec la nationalité, les origines, les fêtes traditionnelles et nationales.'
WHERE m.`libelle` = 'LVII - CHINOIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Comprendre et produire (écrit/ oral) un texte (pinyin et/ou caractères) en rapport avec la nationalité, les origines, les fêtes traditionnelles et n';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Résoudre des situations problèmes relatives au calcul littéral, aux vecteurs, aux équations et inéquations, aux translations, au repérage et aux plans et droites de l''espace.'
WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Résoudre des situations problèmes relatives au calcul littéral, aux vecteurs, aux équations et inéquations, aux translations, au repérage et aux plans';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations-problèmes relatives à l''énergie électrique, à l''utilisation des produits chimiques courants et à la notion d''engrais.'
WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations-problèmes relatives à l''énergie électrique, à l''utilisation des produits chimiques cour';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Communiquer, en utilisant le langage et les symboles scientifiques, sur l''énergie électrique, sur l''utilisation des produits chimiques courants et sur la notion d''engrais.'
WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Communiquer, en utilisant le langage et les symboles scientifiques, sur l''énergie électrique, sur l''utilisation des produits chimiques courants et sur';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à l''amélioration de la santé de l''appareil moteur, de la sensibilité et de l''alimentation.'
WHERE m.`libelle` = 'SVTEEHB' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à l''amélioration de la sant';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Produire des phrases comportant des compléments d''objet direct, des compléments d''objet indirect et des compléments circonstanciels dans la langue nationale cible'
WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3
  AND c.`libelle` = 'Produire des phrases comportant des compléments d''objet direct, des compléments d''objet indirect et des compléments circonstanciels dans la langue nat';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations-problèmes relatives à la pollution liée à l''utilisation des engrais, à des projets techniques simples faisant appel à l''exécution de la perspective cavalière et de la projection orthogonale et aux actions mécaniques.'
WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3
  AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations-problèmes relatives à la pollution liée à l''utilisation des engrais, à des projets tec';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Communiquer, en utilisant le langage et les symboles scientifiques, sur la pollution liée à l''utilisation des engrais, sur des projets techniques simples faisant appel à l''exécution de la perspective cavalière et de la projection orthogonale et sur des actions mécaniques.'
WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3
  AND c.`libelle` = 'Communiquer, en utilisant le langage et les symboles scientifiques, sur la pollution liée à l''utilisation des engrais, sur des projets techniques sim';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la récurrence des risques d''origine naturelle et la gestion durable des ressources naturelles.'
WHERE m.`libelle` = 'SVTEEHB' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3
  AND c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la récurrence des risques';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la gestion durable des ressources naturelles et des écosystèmes.'
WHERE m.`libelle` = 'SVTEEHB' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3
  AND c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la gestion durable des re';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Physical and chemical properties of sulphur and its compounds, nitrogen and its compounds and the determination of formulae of simple binary compounds using the mole concept.'
WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1
  AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Physical and chemical properties of sulphur and its comp';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to improvement of human nutritional health through dietary goals and prevention of malnutrition.'
WHERE m.`libelle` = 'FOOD AND NUTRITION' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1
  AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to improvement of human nutritional health through dietary goals and';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to providing man''s resources from earth (surface and subsoil) resources.'
WHERE m.`libelle` = 'GEOLOGY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1
  AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to providing man''s resources from earth (surface and subsoil) resour';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use mathematical reasoning, critical thinking and initiative to solve problem situations relating to elementary group theory, quadratic functions and quadratic equations, surds, indices and logarithms.'
WHERE m.`libelle` = 'ADDITIONAL MATHEMATICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1
  AND c.`libelle` = 'Use mathematical reasoning, critical thinking and initiative to solve problem situations relating to elementary group theory, quadratic functions and';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use mathematical reasoning to solve problem situations relating to estimation, approximations and errors, algebraic processes, equations and inequations, surds, indices and logarithms and trigonometry.'
WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1
  AND c.`libelle` = 'Use mathematical reasoning to solve problem situations relating to estimation, approximations and errors, algebraic processes, equations and inequatio';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to thermometry, calorimetry, heat transfer and thermal expansion. Interpret energy conversions and apply them in daily life situations.'
WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1
  AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to thermometry, calorimetry, heat transfer and thermal expansion. Interpr';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to properties of waves, stationary waves, sound waves, vibrations and resonance, and EM spectrum. Interpret situations in which energy is transferred from one position to another without displacement of particles or matter between the positions.'
WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1
  AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to properties of waves, stationary waves, sound waves, vibrations and res';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Narrate a sequence of events and actions in spoken and written forms, with appropriate moods and expressions in the domains of the environment, health and well being, and citizenship and human rights.'
WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2
  AND c.`libelle` = 'Narrate a sequence of events and actions in spoken and written forms, with appropriate moods and expressions in the domains of the environment, health';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Listen and react appropriately in speech and writing to information related to the environment, health and well being, and citizenship and human rights.'
WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2
  AND c.`libelle` = 'Listen and react appropriately in speech and writing to information related to the environment, health and well being, and citizenship and human right';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Participate in the life of the state'
WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2
  AND c.`libelle` = 'Participate in the life of the state, Denounce social ills';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Kinetic theory and the gas laws, the properties of group1 and group 2 metals of the periodic table, hard and soft water. Characteristic properties of transition metals with focus on iron and copper and their compounds, Identification of ions in inorganic compounds, Preparation of simple salts and investigating their properties.'
WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2
  AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Kinetic theory and the gas laws, the properties of group';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use mathematical reasoning, critical thinking and initiative to solve problem situations relating to absolute value functions, polynomials, linear programming, vectors, application and transformations in 2-D.'
WHERE m.`libelle` = 'ADDITIONAL MATHEMATICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2
  AND c.`libelle` = 'Use mathematical reasoning, critical thinking and initiative to solve problem situations relating to absolute value functions, polynomials, linea';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to electrostatic phenomena, current electricity, electricity consumption, house wiring and CRO. Investigate and apply circuit concepts in the use of electrical energy.'
WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2
  AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to electrostatic phenomena, current electricity, electricity consumption,';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to environmental protection through the eradication of parasites, pests and urban disorder.'
WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3
  AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to environmental protection through the eradication of parasites, pe';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to reducing the negative effects of man''s activity on the environment.'
WHERE m.`libelle` = 'HUMAN BIOLOGY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3
  AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to reducing the negative effects of man''s activity on the environmen';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Physical and chemical properties of aliphatic hydrocarbons and fractional distillation of crude oil.'
WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3
  AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Physical and chemical properties of aliphatic hydrocarbo';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to technical project and drawing. Use technical drawing to interpret, design and care for simple technical objects.'
WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3
  AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to technical project and drawing. Use technical drawing to interpret, des';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Produce statements family and social domain in the target national language respecting its orthographic principles, using the direct and indirect objects'
WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1
  AND c.`libelle` = 'Produce statements family and social domain in the target national language respecting its orthographic principles, using the direct and indirect obje';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning, methods and biotechnological skills to solve problem-situations relating to food transformation in order to alleviate hunger and poverty.'
WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1
  AND c.`libelle` = 'Use scientific reasoning, methods and biotechnological skills to solve problem-situations relating to food transformation in order to alleviate hunger';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to food supply and transformation to ensure food security (mitigating hunger).'
WHERE m.`libelle` = 'HUMAN BIOLOGY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1
  AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to food supply and transformation to ensure food security (mitigatin';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Definitions of heats of combustion, neutralization, solution and precipitation. Experiments to determine heats of combustion and neutralization. Setting up simple electrochemical cells and explaining their functioning. Rate of reactions and reversible reactions'
WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1
  AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Definitions of heats of combustion, neutralization, solu';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use mathematical reasoning, critical thinking and initiative to solve problem situations relating to permutations, combinations, the binomial theorem, circular measure, trigonometry and differentiation.'
WHERE m.`libelle` = 'ADDITIONAL MATHEMATICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1
  AND c.`libelle` = 'Use mathematical reasoning, critical thinking and initiative to solve problem situations relating to permutations, combinations, the binomial theorem,';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to magnets, magnetic fields, magnetic effects, electromagnetic induction alternating current and transformer. Interpret phenomena due to magnetic field effects and apply the concepts to solve life challenges.'
WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1
  AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to magnets, magnetic fields, magnetic effects, electromagnetic induction';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use various materials and tools, and apply techniques to draw and paint a portrait on canvas'
WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1
  AND c.`libelle` = 'Techniques to draw and paint a portrait on canvas';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to improve human health and demystifying the appearance of new traits in the population.'
WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2
  AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to improve human health and demystifying the appearance of new trait';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to improve human health and demystifying the appearance of new traits in the population.'
WHERE m.`libelle` = 'HUMAN BIOLOGY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2
  AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to improve human health and demystifying the appearance of new trait';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: The mole concept with focus on preparation of standard solutions and acid-base titrations. Alcohols and carboxylic acids. Extraction of Al, Fe, Cu and titanium from their typical ores and stating some of their physical properties.'
WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2
  AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: The mole concept with focus on preparation of standard s';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to prevalence of nutrition –related non-communicable diseases (NR- NCDs) and food poisoning.'
WHERE m.`libelle` = 'FOOD AND NUTRITION' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2
  AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to prevalence of nutrition –related non-communicable diseases (NR- N';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use mathematical reasoning, critical thinking and initiative to solve problem situations relating to integration, application of calculus, descriptive statistics and probability.'
WHERE m.`libelle` = 'ADDITIONAL MATHEMATICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2
  AND c.`libelle` = 'Use mathematical reasoning, critical thinking and initiative to solve problem situations relating to integration, application of calculus, descriptive';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to the atom and nucleus, radioactivity, nuclear fission and fusion, and basic electronics. Use properties of ionising radiations to interpret hazards of radiations and propose concrete steps for protection.'
WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2
  AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to the atom and nucleus, radioactivity, nuclear fission and fusion, and b';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to physical quantities, motion, Newton''s laws, forces and their effects. Interpret concepts of force and apply on the motion of objects.'
WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2
  AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to physical quantities, motion, Newton''s laws, forces and their effects.';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Know the Components of an insurance contract'
WHERE m.`libelle` = 'COMMERCE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2
  AND c.`libelle` = 'Know the Components of an insurance contract Identify different Types of risks';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to managing relationships, conserving the natural environment and the recycling of matter.'
WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3
  AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to managing relationships, conserving the natural environment and th';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to managing relationships, conserving the natural environment and the recycling of matter.'
WHERE m.`libelle` = 'HUMAN BIOLOGY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3
  AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to managing relationships, conserving the natural environment and th';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Industrial preparation of NH3, H2SO4 and NaOH. Sources of energy for industries and preparation of natural polymers.'
WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3
  AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Industrial preparation of NH3, H2SO4 and NaOH. Sources';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use mathematical reasoning, critical thinking and initiative to solve problem situations relating to elementary notions of discrete probability distributions, forces, dynamics, work, energy and power.'
WHERE m.`libelle` = 'ADDITIONAL MATHEMATICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3
  AND c.`libelle` = 'Use mathematical reasoning, critical thinking and initiative to solve problem situations relating to elementary notions of discrete probability distri';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to maintenance of appliances. Use technical drawing to interpret, design and care for simple technical objects.'
WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3
  AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to maintenance of appliances. Use technical drawing to interpret, design';

-- 3. Compétences manquantes

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '3 eme', t.`id`, 'Comprendre et produire des énoncés écrits et oraux simples d''au moins 50 mots, relatifs à la vie quotidienne et intégration socioculturelle', NULL, 1
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '3 eme'
  JOIN `trimestre` t ON t.`ordre` = 1
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'LVII - ITALIEN'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '3 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples d''au moins 50 mots, relatifs à la vie quotidienne et intégration socioculturelle')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '3 eme' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '3 eme', t.`id`, 'Comprendre et produire des énoncés écrits et oraux simples relatifs à la citoyenneté et l''immersion culturelle', NULL, 2
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '3 eme'
  JOIN `trimestre` t ON t.`ordre` = 1
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'LVII - ITALIEN'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '3 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples relatifs à la citoyenneté et l''immersion culturelle')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '3 eme' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '3 eme', t.`id`, 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la récurrence des anomalies et/ou des caractères nouveaux dans les familles et l''amélioration de la santé individuelle et des collectivités.', NULL, 2
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '3 eme'
  JOIN `trimestre` t ON t.`ordre` = 1
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'SVTEEHB'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '3 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la récurrence des anomalies et/ou des caractères nouveaux dans les familles et l''amélioration de la santé individuelle et des collectivités.')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '3 eme' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '3 eme', t.`id`, 'Comprendre et produire des énoncés écrits et oraux simples d''au moins 50 mots, relatifs à la santé, l''environnement et le bien-être', NULL, 1
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '3 eme'
  JOIN `trimestre` t ON t.`ordre` = 2
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'LVII - ITALIEN'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '3 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples d''au moins 50 mots, relatifs à la santé, l''environnement et le bien-être')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '3 eme' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '3 eme', t.`id`, 'Comprendre et produire des énoncés écrits et oraux simples relatifs à l''activité économique et au monde de l''emploi', NULL, 2
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '3 eme'
  JOIN `trimestre` t ON t.`ordre` = 2
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'LVII - ITALIEN'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '3 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples relatifs à l''activité économique et au monde de l''emploi')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '3 eme' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '3 eme', t.`id`, 'Comprendre et produire des énoncés écrits et oraux simples d''au moins 50 mots, relatifs à la communication et aux médias', NULL, 1
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '3 eme'
  JOIN `trimestre` t ON t.`ordre` = 3
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'LVII - ITALIEN'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '3 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples d''au moins 50 mots, relatifs à la communication et aux médias')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '3 eme' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '3 eme', t.`id`, 'Comprendre et produire des énoncés écrits et oraux simples relatifs à la communication et aux médias', NULL, 2
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '3 eme'
  JOIN `trimestre` t ON t.`ordre` = 3
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'LVII - ITALIEN'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '3 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples relatifs à la communication et aux médias')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '3 eme' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '3 eme', t.`id`, 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la récurrence des risques d''origine naturelle et la gestion durable des écosystèmes.', NULL, 2
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '3 eme'
  JOIN `trimestre` t ON t.`ordre` = 3
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'SVTEEHB'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '3 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la récurrence des risques d''origine naturelle et la gestion durable des écosystèmes.')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '3 eme' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '4 eme', t.`id`, 'Comprendre et produire des énoncés écrits et oraux simples d''au moins 40 mots, relatifs à la vie quotidienne et intégration socioculturelle', NULL, 1
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '4 eme'
  JOIN `trimestre` t ON t.`ordre` = 1
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'LVII - ITALIEN'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '4 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples d''au moins 40 mots, relatifs à la vie quotidienne et intégration socioculturelle')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '4 eme' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '4 eme', t.`id`, 'Comprendre et produire des énoncés écrits et oraux simples relatifs à la citoyenneté et immersion culturelle', NULL, 2
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '4 eme'
  JOIN `trimestre` t ON t.`ordre` = 1
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'LVII - ITALIEN'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '4 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples relatifs à la citoyenneté et immersion culturelle')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '4 eme' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '4 eme', t.`id`, 'Comprendre et produire des énoncés écrits et oraux simples d''au moins 40 mots, relatifs à la santé, l''environnement et le bien-être', NULL, 1
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '4 eme'
  JOIN `trimestre` t ON t.`ordre` = 2
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'LVII - ITALIEN'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '4 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples d''au moins 40 mots, relatifs à la santé, l''environnement et le bien-être')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '4 eme' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '4 eme', t.`id`, 'Comprendre et produire des énoncés écrits et oraux simples relatifs à l''activité économique et au monde de l''emploi', NULL, 2
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '4 eme'
  JOIN `trimestre` t ON t.`ordre` = 2
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'LVII - ITALIEN'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '4 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples relatifs à l''activité économique et au monde de l''emploi')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '4 eme' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '4 eme', t.`id`, 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à l''amélioration de la santé de l''alimentation, de la reproduction, ainsi qu''à la récurrence des risques d''origine naturelle.', NULL, 2
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '4 eme'
  JOIN `trimestre` t ON t.`ordre` = 2
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'SVTEEHB'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '4 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à l''amélioration de la santé de l''alimentation, de la reproduction, ainsi qu''à la récurrence des risques d''origine naturelle.')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '4 eme' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '4 eme', t.`id`, 'Ressortir les valeurs historiques et culturelles des sociétés romaines antiques, et les réactualiser.', NULL, 2
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '4 eme'
  JOIN `trimestre` t ON t.`ordre` = 3
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '4 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Ressortir les valeurs historiques et culturelles des sociétés romaines antiques, et les réactualiser.')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '4 eme' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '4 eme', t.`id`, 'Comprendre et produire des énoncés écrits et oraux simples d''au moins 40 mots, relatifs à la communication et aux médias', NULL, 1
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '4 eme'
  JOIN `trimestre` t ON t.`ordre` = 3
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'LVII - ITALIEN'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '4 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples d''au moins 40 mots, relatifs à la communication et aux médias')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '4 eme' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '4 eme', t.`id`, 'Comprendre et produire des énoncés écrits et oraux simples relatifs à la communication et aux médias', NULL, 2
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '4 eme'
  JOIN `trimestre` t ON t.`ordre` = 3
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'LVII - ITALIEN'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '4 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples relatifs à la communication et aux médias')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '4 eme' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, 'FORM 4', t.`id`, 'Denounce social ills', NULL, 2
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = 'FORM 4'
  JOIN `trimestre` t ON t.`ordre` = 2
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'CITIZENSHIP EDUCATION'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = 'FORM 4' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Denounce social ills')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = 'FORM 4' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, 'FORM 5', t.`id`, 'Identify different Types of risks', NULL, 2
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = 'FORM 5'
  JOIN `trimestre` t ON t.`ordre` = 2
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'COMMERCE'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = 'FORM 5' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Identify different Types of risks')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = 'FORM 5' AND k.`id_trim` = t.`id`) < 6;

-- 4. Morceaux de phrase et compétences mal rangées (sans note ni absence justifiée)

DELETE c FROM `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Électrique, à la gestion et l''utilisation des produits pétroliers et des matières plastiques.'
  AND NOT EXISTS (SELECT 1 FROM `note` n WHERE n.`id_competence` = c.`id`)
  AND NOT EXISTS (SELECT 1 FROM `absence_justifiee` j WHERE j.`id_competence` = c.`id`);

DELETE c FROM `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations-problèmes'
  AND NOT EXISTS (SELECT 1 FROM `note` n WHERE n.`id_competence` = c.`id`)
  AND NOT EXISTS (SELECT 1 FROM `absence_justifiee` j WHERE j.`id_competence` = c.`id`);

DELETE c FROM `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'LETTRES CLASSIQUES (GREC)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3
  AND c.`libelle` = 'Ressortir les valeurs historiques et culturelles des sociétés romaines antiques, et les réactualiser.'
  AND NOT EXISTS (SELECT 1 FROM `note` n WHERE n.`id_competence` = c.`id`)
  AND NOT EXISTS (SELECT 1 FROM `absence_justifiee` j WHERE j.`id_competence` = c.`id`);

DELETE c FROM `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1
  AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Physical and chemical properties of sulphur and its co'
  AND NOT EXISTS (SELECT 1 FROM `note` n WHERE n.`id_competence` = c.`id`)
  AND NOT EXISTS (SELECT 1 FROM `absence_justifiee` j WHERE j.`id_competence` = c.`id`);

DELETE c FROM `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'FOOD AND NUTRITION' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1
  AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to improvement of human nutritional health through dietary goals a'
  AND NOT EXISTS (SELECT 1 FROM `note` n WHERE n.`id_competence` = c.`id`)
  AND NOT EXISTS (SELECT 1 FROM `absence_justifiee` j WHERE j.`id_competence` = c.`id`);

DELETE c FROM `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'GEOLOGY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1
  AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to providing man''s resources from earth (surface and subsoil) res'
  AND NOT EXISTS (SELECT 1 FROM `note` n WHERE n.`id_competence` = c.`id`)
  AND NOT EXISTS (SELECT 1 FROM `absence_justifiee` j WHERE j.`id_competence` = c.`id`);

DELETE c FROM `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1
  AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to magnets, magnetic fields, magnetic effects, electromagnetic inductio'
  AND NOT EXISTS (SELECT 1 FROM `note` n WHERE n.`id_competence` = c.`id`)
  AND NOT EXISTS (SELECT 1 FROM `absence_justifiee` j WHERE j.`id_competence` = c.`id`);

DELETE c FROM `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1
  AND c.`libelle` = 'Use various materials and tools, and apply'
  AND NOT EXISTS (SELECT 1 FROM `note` n WHERE n.`id_competence` = c.`id`)
  AND NOT EXISTS (SELECT 1 FROM `absence_justifiee` j WHERE j.`id_competence` = c.`id`);

-- Doublons exacts dans un même trimestre : on garde le plus ancien, et toujours celui qui a des notes
DELETE c FROM `competence` c
  JOIN `competence` k ON k.`id_matiere` = c.`id_matiere` AND k.`code_niveau` = c.`code_niveau`
                     AND k.`id_trim` = c.`id_trim` AND k.`libelle` = c.`libelle` AND k.`id` < c.`id`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE c.`code_niveau` IN ('3 eme', '4 eme', 'FORM 4', 'FORM 5')
  AND NOT EXISTS (SELECT 1 FROM `note` n WHERE n.`id_competence` = c.`id`)
  AND NOT EXISTS (SELECT 1 FROM `absence_justifiee` j WHERE j.`id_competence` = c.`id`);

-- 5. Ordre du modèle

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Use appropriate language resources to listen, speak, read and write about national integration; diversity acceptance.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Use appropriate language resources to listen, speak, read and write about consumption habits and how they impact economic and social life.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Décrire l''architecture d''un microordinateur et y effectuer des petites tâches d''entretien.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Produire une organisation de données selon un format ou une structure de données spécifique.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Produire un discours portant sur un mets traditionnel spécial ou une cérémonie de mariage';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Décrire une cérémonie funéraire, les métiers ou les jeux traditionnels';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Nommer des artistes plasticiens camerounais et leurs principales œuvres.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Reproduire une œuvre d''art plastique camerounaise en lien avec la vie sociale.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Lire les signes musicaux sur une portée musicale.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Déchiffrer les signes musicaux sur une partition musicale simple.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Produire à l''écrit, un texte descriptif et, à l''oral, un commentaire de l''image.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Produire, à l''écrit, un texte narratif et, à l''oral, un compte rendu oral.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Produire des messages dans la langue nationale cible en respectant les tons de cette langue';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Produire des messages comportant des pronoms (possessif, démonstratif, interrogatif ou indéfini) dans la langue nationale cible';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Analyser et traduire les textes simples en faisant appel aux notions de morphologies nominale et verbale : Version française et Thème latin.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Rendre compte des valeurs historiques et culturelles des sociétés gréco-romaines antiques, et les réactualiser.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LETTRES CLASSIQUES (GREC)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Lire et écrire correctement le grec ancien, puis manipuler correctement les différentes catégories grammaticales de la langue grecque pour traduire les textes simples.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LETTRES CLASSIQUES (GREC)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Ressortir les enseignements des textes et les réactualiser dans la société camerounaise.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ALLEMAND' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire de courts textes/énoncés écrits d''au moins 50 mots, relatifs à la vie quotidienne et à la vie familiale et sociale.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ALLEMAND' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire de courts textes/énoncés oraux relatifs à la vie quotidienne et à la vie familiale et sociale.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ARABE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire, dans un langage courant, un message oral relatif à la vie socio familiale et économique';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ARABE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire, dans un langage courant, un message écrit d''au moins 50 mots, relatif à la vie socio familiale et économique';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - CHINOIS' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire (écrit/ oral) un dialogue (pinyin et/ou caractères) sur l''indication de l''itinéraire, description d''un lieu et les loisirs.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - CHINOIS' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire (écrit/ oral) un texte (pinyin et/ou caractères) en rapport avec les maladies, la prévention, l''hygiène et la salubrité';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ESPAGNOL' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire des messages écrits d''au moins 50 mots, relatifs à la famille et la société, à l''environnement, la santé et le bien-être.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ESPAGNOL' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire des messages oraux relatifs à la famille et la société, à l''environnement, la santé et le bien-être.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ITALIEN' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples d''au moins 50 mots, relatifs à la vie quotidienne et intégration socioculturelle';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ITALIEN' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples relatifs à la citoyenneté et l''immersion culturelle';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION À LA CITOYENNETÉ ET À LA MORALE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Eduquer les masses et s''impliquer dans le processus électoral';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GÉOGRAPHIE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Gérer durablement l''environnement';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'GÉOGRAPHIE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Gérer les ressources humaines';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTOIRE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Lutter contre la domination étrangère';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'HISTOIRE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Prévenir et régler les conflits';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Résoudre des situations problèmes relatives à l''arithmétique, aux nombres réels, aux propriétés de Thalès et à la trigonométrie dans le triangle rectangle.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Communiquer à l''aide du langage mathématique dans des situations relatives aux notions précédemment étudiées.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations-problèmes se rapportant aux transformations chimiques de la matière, à la coupe simple et aux systèmes poulies-courroie.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Communiquer, en utilisant le langage et les symboles scientifiques, sur les transformations chimiques de la matière, la coupe simple et les systèmes poulies- courroie.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SVTEEHB' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la récurrence des anomalies et/ou des caractères nouveaux dans les familles.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'SVTEEHB' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la récurrence des anomalies et/ou des caractères nouveaux dans les familles et l''amélioration de la santé individuelle et des collectivités.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Exécuter une boutonnière et fixer un bouton';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Raccommoder un vêtement';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Réaliser une course de vitesse et une course d''endurance-vitesse';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Manipuler, coordonner et réaliser l''un des deux types de lancer du poids (lancer en translation ou en rotation) ainsi que les différentes phases';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Exécuter un saut en hauteur en utilisant l''une des deux techniques suivantes (rouleau ventral ou Fosbury flop)';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Utiliser les matériaux, les matériels et les techniques pour modeler et mouler un pot en argile';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Maîtriser les étapes du semis et d''entretien de la plantation de légumineuses à grains';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Installer et entretenir un élevage de poissons';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Use appropriate language resources to listen, speak, read and write about climate change and maintaining hygiene and sanitation.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Use appropriate language resources to listen, speak, read and write about the quest for excellence; gender issues and democracy.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire des contenus numériques en utilisant un texteur, un tableur ou un logiciel de publication.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Adopter des attitudes citoyennes universelles, distinguer l''information vraie de la fausse en mettant en évidence les sanctions liées à la violation de l''éthique numérique.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Décrire une activité en rapport avec l''économie traditionnelle';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Décrire une pratique culturelle protectrice de l''environnement, du bien-être et de la santé';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Dessiner ou peindre un paysage destiné à La vente.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Créer une œuvre d''art en rapport avec la citoyenneté.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Transcrire et lire les signes musicaux sur une portée.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Décrire des différents types d''instruments de musique.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire, à l''écrit, un texte argumentatif et, à l''oral, exprimer son point de vue.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire, à l''écrit, un texte argumentatif et, à l''oral, s''exprimer dans le cadre d''un entretien d''embauche.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire des messages comportant des verbes conjugués aux modes indicatif, impératif et conditionnel dans la langue nationale cible';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire des messages comportant des phrases interrogative, négative et impérative dans la langue nationale cible';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Traduire les textes après analyse, en convoquant les notions de syntaxe et de morphologie : Version et Thème.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Ressortir les valeurs historico-civilisationnelles des sociétés gréco- romaines antiques, et les contextualiser.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LETTRES CLASSIQUES (GREC)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Traduire correctement les textes grecs simples, après manipulation des éléments morphosyntaxiques.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LETTRES CLASSIQUES (GREC)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Dégager les valeurs culturelles et morales des textes et les réactualiser.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ALLEMAND' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Comprendre et produire de courts dialogues ou énoncés/textes écrits d''au moins 50 mots, relatifs à l''environnement, à la santé, au bien-être et aux médias et communication.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ALLEMAND' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Comprendre et produire de courts dialogues ou énoncés/textes oraux relatifs à l''environnement, à la santé, au bien-être et aux médias et communication';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ARABE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Comprendre et produire, dans un langage courant, un message oral relatif au bien être, à la santé, à l''environnement, et à la citoyenneté';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ARABE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Comprendre et produire, dans un langage courant, un message écrit d''au moins 50 mots, relatif au bien être, à la santé, à l''environnement et à la citoyenneté';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - CHINOIS' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Recevoir et produire (écrit/ oral) un texte (pinyin et/ou caractères) en rapport avec les services publics et les procédures d''inscription.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - CHINOIS' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Comprendre et produire (écrit/ oral) un texte (pinyin et/ou caractères) en rapport avec la vente/achat et les habitudes alimentaires.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ESPAGNOL' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Comprendre et produire des messages écrits d''au moins 50 mots, relatifs à la citoyenneté et à la vie économique';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ESPAGNOL' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Comprendre et produire des messages oraux relatifs à la citoyenneté et à la vie économique';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ITALIEN' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples d''au moins 50 mots, relatifs à la santé, l''environnement et le bien-être';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ITALIEN' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples relatifs à l''activité économique et au monde de l''emploi';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION À LA CITOYENNETÉ ET À LA MORALE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Promouvoir la vie associative';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GÉOGRAPHIE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Gérer durablement les ressources naturelles';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'GÉOGRAPHIE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Améliorer les conditions de vie';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTOIRE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Prévenir et régler les conflits';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'HISTOIRE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Promouvoir l''intégration nationale';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Résoudre des situations problèmes relatives au calcul littéral, à la section d''une pyramide ou d''un cône par un plan parallèle à la base, aux vecteurs, aux équations, inéquations et systèmes et aux équations de droites.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Communiquer à l''aide du langage mathématique dans des situations relatives aux notions précédemment étudiées.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations-problèmes se rapportant aux engrenages, aux machines simples, à l''utilisation de l''énergie électrique, à la gestion et l''utilisation des produits pétroliers et des matières plastiques.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Communiquer, en utilisant le langage et les symboles scientifiques et techniques, sur les engrenages, sur les machines simples, sur l''utilisation de l''énergie électrique, sur la gestion et l''utilisation des produits pétroliers et des matières plastiques et sur la protection de l''environnement.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SVTEEHB' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à l''amélioration de la santé individuelle et des collectivités.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Entretenir les appareils de confort';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Eviter les grossesses précoces et composer la layette';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Réaliser un enchainement sur l''agrès sol à partir d''éléments gymniques appartenant à différentes familles d''éléments gymniques';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Appliquer les stratégies d''attaque dans la pratique des sports collectifs';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Appliquer les techniques de finition sur les objets fabriqués';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Utiliser les techniques de récolte et de conservation de la production des légumineuses à grains';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Maîtriser les techniques de récolte et de conservation de la production de poissons';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Use appropriate language resources to listen, speak, read and Write about utilities of modern technology.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Écrire un algorithme en utilisant les structures de contrôle.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Choisir une approche de développement logiciel appropriée pour un projet informatique en utilisant les termes indiqués tout en justifiant son choix.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Décrire une pratique culturelle relative à la citoyenneté';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Interpréter les signes et les symboles issus des produits culturels locaux';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Dessiner le corps humain.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Dessiner un paysage pour présenter le temps qu''il fait.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Chanter une chanson simple sur partition, en battant la mesure.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Composer une chanson de deux vers sur une portée musicale.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Produire, à l''écrit, un texte injonctif et, à l''oral, présenter un commentaire de l''image.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Produire, à l''écrit, divers textes informatifs et, à l''oral, un reportage.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Produire des messages comportant des adverbes, des conjonctions de coordination et de subordination dans la langue nationale cible';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Produire des messages comportant des phrases complexes dans la langue nationale cible';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Lire, écrire et traduire les textes après convocation et analyse des notions morphosyntaxiques : Version et Thème.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Dégager les valeurs historico-culturelles et civilisationnelles antiques, puis, les réactualiser et contextualiser.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LETTRES CLASSIQUES (GREC)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Analyser les textes et en faire des traductions.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LETTRES CLASSIQUES (GREC)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Réactualiser les enseignements historiques et culturels de l''antiquité gréco-romaine dans les sociétés africaines.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ALLEMAND' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Comprendre et produire de courts dialogues et de textes/énoncés narratifs écrits d''au moins 50 mots, relatifs à la citoyenneté et à la vie économique.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ALLEMAND' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Comprendre et produire de courts dialogues et de textes/énoncés narratifs oraux relatifs à la citoyenneté et à la vie économique.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ARABE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Comprendre et produire, dans un langage courant, un message oral relatif aux média et communication';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ARABE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Comprendre et produire, dans un langage courant, un message écrit d''au moins 50 mots, relatif aux médias et communication';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - CHINOIS' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Comprendre et produire (écrit/ oral) un texte (pinyin et/ou caractères) en rapport avec les moyens de transport.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - CHINOIS' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Comprendre et produire (écrit/ oral) un texte (pinyin et/ou caractères) en rapport avec les outils informatiques';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ESPAGNOL' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Comprendre et produire des messages écrits d''au moins 50 mots, relatifs aux médias et à la communication';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ESPAGNOL' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Comprendre et produire des messages oraux relatifs aux médias et à la communication';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ITALIEN' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples d''au moins 50 mots, relatifs à la communication et aux médias';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ITALIEN' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples relatifs à la communication et aux médias';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION À LA CITOYENNETÉ ET À LA MORALE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Promouvoir l''entrepreneuriat';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GÉOGRAPHIE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Promouvoir la bonne gouvernance';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'GÉOGRAPHIE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Participer à la mondialisation';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTOIRE' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Promouvoir l''intégration nationale';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Résoudre des situations problèmes relatives aux statistiques, aux angles inscrits dans un cercle, aux polygones réguliers, à l''homothétie et aux applications affines.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Communiquer à l''aide du langage mathématique dans des situations relatives aux notions précédemment étudiées.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, une situation-problème se rapportant à des projets techniques simples liés aux moteurs à combustion interne et électriques, et à l''électricité domestique.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Communiquer, en utilisant le langage et les symboles scientifiques et techniques, sur les moteurs à combustion interne, les moteurs électriques, l''électricité domestique, et les dangers du courant électrique.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SVTEEHB' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la récurrence des risques d''origine naturelle.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'SVTEEHB' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la récurrence des risques d''origine naturelle et la gestion durable des écosystèmes.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Lutter contre la mortalité maternelle et infantile';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Lutter contre les intoxications alimentaires';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Appliquer les stratégies de défense dans la pratique des sports collectifs';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Développer les techniques de vente et de commercialisation des objets produits';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Développer les techniques de vente et de commercialisation des légumineuses à grains produits';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '3 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Développer les techniques de vente et de commercialisation des poissons produits';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Use appropriate language resources to listen, speak, read and write about social integration (traditions and customs of Cameroon and conflict resolution).';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Use appropriate language resources to listen, speak, read and write about future professional life and participating in leisure activities.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Décrire les composants internes de l''unité centrale et mettre en évidence le rôle et les caractéristiques des mémoires.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Installer un logiciel applicatif et présenter son interface d''une part et mettre en évidence le rôle et les fonctions des logiciels systèmes d''autre part.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Produire un discours sur les pratiques culturelles traditionnelles relatives à la famille';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Produire un discours sur les pratiques culturelles traditionnelles relatives à la société';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Reproduire une image liée à la famille et à la société.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Dessiner un objet inspiré des foyers artistiques du Cameroun.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Écrire les signes musicaux sur une portée musicale.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Reproduire et lire les gammes ascendantes sur une portée musicale.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Produire à l''écrit, un texte descriptif et, à l''oral, un commentaire de l''image.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Produire, à l''écrit, un texte narratif et, à l''oral, un compte rendu oral.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Produire des énoncés dans la langue cible en respectant les règles orthographiques de cette langue';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Produire des énoncés dans la langue cible en respectant les règles grammaticales propres au syntagme nominal';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Lire, écrire, analyser les éléments constitutifs du discours latin et traduire les textes d''initiation en faisant appel aux notions de morphologies nominale et verbale.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Rendre compte des enseignements culturels antiques tirés ou non du texte latin.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LETTRES CLASSIQUES (GREC)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Lire et écrire le grec ancien.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LETTRES CLASSIQUES (GREC)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Manipuler les catégories grammaticales de la langue grecque.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ALLEMAND' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire de courts énoncés/textes écrits d''au moins 40 mots, relatifs à la vie quotidienne et à la vie familiale et sociale.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ALLEMAND' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire de courts énoncés/textes oraux relatifs à la vie quotidienne et à la vie familiale et sociale.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ARABE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire, dans un langage courant, un message oral relatif à la vie socio familiale et économique';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ARABE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire, dans un langage courant, un message écrit d''au moins 40 mots, relatif à la vie socio familiale et économique';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - CHINOIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire (écrit/ oral) un texte (pinyin et/ou caractères) sur la présentation de soi, d''autrui ainsi que sa famille nucléaire.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - CHINOIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire (écrit/ oral) un texte (pinyin et/ou caractères) écrit et oral en rapport avec le climat, le corps humain (portrait) et la consultation médicale.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ESPAGNOL' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire des messages écrits d''au moins 40 mots, relatifs à la famille et la société, à l''environnement, la santé et le bien-être.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ESPAGNOL' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire des messages oraux relatifs à la famille et la société, à l''environnement, la santé et le bien-être.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ITALIEN' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples d''au moins 40 mots, relatifs à la vie quotidienne et intégration socioculturelle';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ITALIEN' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples relatifs à la citoyenneté et immersion culturelle';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION À LA CITOYENNETÉ ET À LA MORALE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Participer à la vie de l''Etat';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GÉOGRAPHIE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Gérer durablement l''environnement';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'GÉOGRAPHIE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Protéger les paysages naturels';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTOIRE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Protéger et promouvoir les droits';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Résoudre des situations problèmes relatives à l''arithmétique, aux nombres rationnels, à la distance, aux triangles et au cercle.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Communiquer à l''aide du langage mathématique dans des situations relatives aux notions précédemment étudiées.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations-problèmes relatives aux propriétés de la matière, à l''utilisation des instruments de dessin, à la mise en page et la cotation d''un dessin technique.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Communiquer, en utilisant le langage et les symboles scientifiques, sur les propriétés de la matière, l''utilisation des instruments de dessin, la mise en page et la cotation d''un dessin technique.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SVTEEHB' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la couverture des besoins alimentaires de l''Homme.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'SVTEEHB' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la gestion durable de la biodiversité et l''amélioration de la santé de l''appareil moteur.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Confectionner et utiliser correctement les objets d''ornement';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Utiliser et ranger correctement les produits d''entretien';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Réaliser une course de vitesse et une course d''endurance-vitesse';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Manipuler, coordonner et réaliser l''un des deux types de lancer du poids (lancer en translation ou en rotation) ainsi que les différentes phases';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Exécuter un saut en hauteur en utilisant l''une des deux techniques suivantes (rouleau ventral ou Fosbury flop)';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Utiliser les matériaux, les matériels et les techniques pour dessiner et peindre un paysage sous ciel gris ou bleu';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Maîtriser les étapes du semis et d''entretien de la plantation de légumes racines et bulbes';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Installer et entretenir un élevage de lapins';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Use appropriate language resources to listen, speak, read and write about the protection of the environment and the fight against endemic and pandemic diseases.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Use appropriate language resources to listen, speak, read and write about gender issues and mutual acceptance.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Utiliser les outils TIC pour effectuer des recherches et échanger des informations sur Internet.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire des contenus numériques en utilisant un texteur ou un tableur.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire un discours sur les pratiques culturelles traditionnelles relatives à l''économie';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire un discours sur les pratiques culturelles traditionnelles relatives à l''environnement, au bien-être et à la santé';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Reproduire et colorier un objet destiné à la vente';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Dessiner et colorier un objet pouvant intervenir dans la protection de l''environnement.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Écrire et lire les gammes descendantes sur une portée musicale.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Écrire, lire et chanter les notes sur une portée musicale.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire, à l''écrit, un texte argumentatif et, à l''oral, prononcer un discours.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire, à l''écrit, un texte argumentatif et, à l''oral, exprimer son point de vue dans un débat.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire des syntagmes nominaux dans la langue cible en respectant les accords y relatifs';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire des phrases en conjuguant correctement les verbes aux temps du présent dans la langue nationale cible';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Analyser les textes d''initiation au latin ; Traduire les textes (Version française et Thème latin).';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Répondre correctement aux questions d''histoire et culture antiques, avec réactualisation des valeurs.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LETTRES CLASSIQUES (GREC)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Manipuler correctement les éléments constitutifs du discours grec et traduire les phrases simples.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LETTRES CLASSIQUES (GREC)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Rendre compte des enseignements historiques et culturels de la Grèce antique.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ALLEMAND' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Comprendre et produire de courts énoncés/textes écrits d''au moins 40 mots, relatifs à l''environnement, à la santé, au bien-être et aux médias et communication.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ALLEMAND' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Comprendre et produire à l''oral de courts textes/énoncés relatifs à l''environnement, à la santé, au bien-être et aux médias et communication.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ARABE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Comprendre et produire, dans un langage courant, un message oral relatif au bien être, à la santé, à l''environnement, et à la citoyenneté';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ARABE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Comprendre et produire, dans un langage courant, un message écrit d''au moins 40 mots, relatif au bien être, à la santé, à l''environnement et à la citoyenneté';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - CHINOIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Comprendre et produire (écrit/ oral) un texte (pinyin et/ou caractères) en rapport avec la nationalité, les origines, les fêtes traditionnelles et nationales.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - CHINOIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Comprendre et produire (écrit/ oral) un texte (pinyin et/ou caractères) en rapport avec les professions / métiers, vente et achats.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ESPAGNOL' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Comprendre et produire des messages écrits d''au moins 40 mots, relatifs à la citoyenneté et à la vie économique';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ESPAGNOL' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Comprendre et produire des messages oraux relatifs à la citoyenneté et à la vie économique';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ITALIEN' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples d''au moins 40 mots, relatifs à la santé, l''environnement et le bien-être';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ITALIEN' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples relatifs à l''activité économique et au monde de l''emploi';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION À LA CITOYENNETÉ ET À LA MORALE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Participer à la vie de l''Etat';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GÉOGRAPHIE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire des biens et des services';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTOIRE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Promouvoir l''intégration régionale';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Résoudre des situations problèmes relatives au calcul littéral, aux vecteurs, aux équations et inéquations, aux translations, au repérage et aux plans et droites de l''espace.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Communiquer à l''aide du langage mathématique dans des situations relatives aux notions précédemment étudiées.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations-problèmes relatives à l''énergie électrique, à l''utilisation des produits chimiques courants et à la notion d''engrais.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Communiquer, en utilisant le langage et les symboles scientifiques, sur l''énergie électrique, sur l''utilisation des produits chimiques courants et sur la notion d''engrais.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SVTEEHB' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à l''amélioration de la santé de l''appareil moteur, de la sensibilité et de l''alimentation.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'SVTEEHB' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à l''amélioration de la santé de l''alimentation, de la reproduction, ainsi qu''à la récurrence des risques d''origine naturelle.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Entretenir correctement les revêtements des sols et des murs';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Calculer le cycle menstruel et appréhender l''évolution de la grossesse';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Réaliser un enchainement sur l''agrès sol à partir d''éléments gymniques appartenant à différentes familles d''éléments gymniques';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Appliquer les stratégies d''attaque dans la pratique des sports collectifs';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Entretenir et conserver les œuvres d''art récoltées (tableaux)';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Récolter et conserver la production de légumes racines et bulbes';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Maîtriser le processus d''abattage et de conservation de lapins produits';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Use appropriate language resources to listen, speak, read and write about exploring ICTs.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Adopter des comportements citoyens en garantissant la vie privée, la propriété intellectuelle et une navigation sécurisée sur Internet.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Proposer suivant une approche non formelle une solution algorithmique à un problème en utilisant des structures de contrôle.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Produire un discours sur les pratiques culturelles traditionnelles relatives à la citoyenneté';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Produire un discours sur les pratiques culturelles traditionnelles relatives aux média et à la communication';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Dessiner un objet traditionnel relatif aux pratiques citoyennes.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Dessiner et colorier un objet de communication d''un des foyers artistiques du Cameroun.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Écrire et lire les figures des silences dans une portée musicale.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Battre la mesure.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Produire, à l''écrit, un texte injonctif et, à l''oral, présenter un exposé.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Produire, à l''écrit, divers textes informatifs et, à l''oral, s''exprimer dans le cadre d''une interview.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Produire des phrases en conjuguant correctement les verbes aux temps du futur et du passé dans la langue nationale cible';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Produire des phrases comportant des compléments d''objet direct, des compléments d''objet indirect et des compléments circonstanciels dans la langue nationale cible';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Traduire les textes simples après analyse : Version française et Thème latin.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Ressortir les valeurs historiques et culturelles des sociétés romaines antiques, et les réactualiser.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LETTRES CLASSIQUES (GREC)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Traduire les textes simples sur la base des notions de morphologies nominale et verbale.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LETTRES CLASSIQUES (GREC)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Ressortir les valeurs culturelles et morales des textes et les réactualiser dans la société camerounaise.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ALLEMAND' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Comprendre et produire de courts énoncés/textes écrits d''au moins 40 mots, relatifs à la citoyenneté et à la vie économique.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ALLEMAND' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Réception et production de courts énoncés/textes oraux relatifs à la citoyenneté et à la vie économique.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ARABE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Comprendre et produire, dans un langage courant, un message oral relatif aux média et communication';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ARABE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Comprendre et produire, dans un langage courant, un message écrit d''au moins 40 mots, relatif aux média et communication';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - CHINOIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Comprendre et produire (écrit/ oral) un texte (pinyin et/ou caractères) en rapport avec les moyens de transport.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - CHINOIS' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Comprendre et produire (écrit/ oral) un texte (pinyin et/ou caractères) en rapport avec les outils de communication.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ESPAGNOL' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Comprendre et produire des messages écrits d''au moins 40 mots, relatifs aux médias et à la communication';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ESPAGNOL' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Comprendre et produire des messages oraux relatifs aux médias et à la communication';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LVII - ITALIEN' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples d''au moins 40 mots, relatifs à la communication et aux médias';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LVII - ITALIEN' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Comprendre et produire des énoncés écrits et oraux simples relatifs à la communication et aux médias';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION À LA CITOYENNETÉ ET À LA MORALE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Lutter contre les fléaux sociaux et les nuisances';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GÉOGRAPHIE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Produire des biens et des services';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'GÉOGRAPHIE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Promouvoir la coopération sous régionale';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTOIRE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Promouvoir l''intégration régionale';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'HISTOIRE' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Gérer durablement les ressources naturelles';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Résoudre des situations problèmes relatives à la proportionnalité, à la pyramide, aux statistiques et au cône de révolution.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Communiquer à l''aide du langage mathématique dans des situations relatives aux notions précédemment étudiées.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations-problèmes relatives à la pollution liée à l''utilisation des engrais, à des projets techniques simples faisant appel à l''exécution de la perspective cavalière et de la projection orthogonale et aux actions mécaniques.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'PCT' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Communiquer, en utilisant le langage et les symboles scientifiques, sur la pollution liée à l''utilisation des engrais, sur des projets techniques simples faisant appel à l''exécution de la perspective cavalière et de la projection orthogonale et sur des actions mécaniques.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SVTEEHB' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la récurrence des risques d''origine naturelle et la gestion durable des ressources naturelles.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'SVTEEHB' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'En utilisant une démarche scientifique, communiquer à l''oral et à l''écrit pour résoudre les situations-problèmes relatives à la gestion durable des ressources naturelles et des écosystèmes.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Epurer l''eau';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Utiliser correctement les boissons';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Appliquer les stratégies de défense dans la pratique des sports collectifs';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Développer les techniques de vente et de commercialisation des œuvres d''art réalisées';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Développer les techniques de vente et de commercialisation des légumes racines et bulbes récoltés';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '4 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Développer les techniques de vente et de commercialisation des lapins produits';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Utiliser les compétences langagières pour parler de la vie familiale, des faits sociaux ou de l''environnement et santé.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Produire des textes portant sur la vie familiale, des faits sociaux ou sur l''environnement et santé.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Construct simple algorithms and programs to solve a problem.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Represent data and analyze circuits.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Name Cameroonian plastic artists and their main works';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Reproduce a work of plastic art related to social life';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Read musical signs on a stave';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Decript musical signs on a simple partition';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Read, recall and retell (parts of) a Cameroonian novel.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Identify, explain, compare and discuss elements of a Cameroonian novel.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Read, recall and enact (parts of) a Shakespearean play.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Listen and engage effectively, in speech and writing, with oral information related to family and social life and the world of business.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Decipher and discuss various genres of written texts related to family and social life and the business world.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Produce varied types of written texts within the domains of family and social life, as well as the business world.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Use appropriate moods and expressions to orally present information and engage in discussions on family and social life and the world of business.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Present and realize actions related to a funeral ceremony';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Present and realize actions related to economy';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Produce messages in the target national language respecting nouns agreement in family and social domain';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Produce messages in the domain of economy using indefinite adjectives and numbers correctly in the target national language.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Participate in the life of the state';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Manage resources sustainably';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Adapt to various biogeographical zones';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTORY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Prevent and resolve conflict';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ECONOMICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Create and organise business units';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Clarify categorical relationships';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Determine relations between concepts as contained and as containing.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Discriminate truth from falsity';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Detect the relations subsisting between materials of knowledge';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to farming in order to increase crop production.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HUMAN BIOLOGY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to supply man''s needs in animal and plant resources.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Physical and chemical properties of sulphur and its compounds, nitrogen and its compounds and the determination of formulae of simple binary compounds using the mole concept.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FOOD AND NUTRITION' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to improvement of human nutritional health through dietary goals and prevention of malnutrition.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GEOLOGY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to providing man''s resources from earth (surface and subsoil) resources.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ADDITIONAL MATHEMATICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Use mathematical reasoning, critical thinking and initiative to solve problem situations relating to elementary group theory, quadratic functions and quadratic equations, surds, indices and logarithms.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ADDITIONAL MATHEMATICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Communicate in a clear and concise manner mathematical language in situations relating to the subject areas mentioned above.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Use mathematical reasoning to solve problem situations relating to estimation, approximations and errors, algebraic processes, equations and inequations, surds, indices and logarithms and trigonometry.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Communicate in a clear and concise manner mathematical language in situations relating to subject areas mentioned above.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to thermometry, calorimetry, heat transfer and thermal expansion. Interpret energy conversions and apply them in daily life situations.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to properties of waves, stationary waves, sound waves, vibrations and resonance, and EM spectrum. Interpret situations in which energy is transferred from one position to another without displacement of particles or matter between the positions.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ACCOUNTING' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Prepare and record invoices and credit notes in the accounting system of an entity.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'COMMERCE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Identify and make use of available telecommunication services.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'COMMERCE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Recommend a particular mode of transport of goods based on its efficiency.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'COMMERCE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Identify and use money and financial services';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Realise a sprint and sprint endurance race';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Manipulate, Coordinate and do one of the two types of throws (translation and rotation throw) as well as the different phases';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Execute one of the two types of jumps in high jump (straddle and/or Fosbury flop) as well as their different phases';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Use various materials and tools, and apply techniques to shape, mould and sculpt a clay pot (clay objects)';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Practice planting and maintaining a farm of grain crops';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 1 AND c.`libelle` = 'Set up and maintain a fish farm.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Utiliser les compétences langagières pour parler des actes civiques et citoyens ou des activités économiques et du monde du travail.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Produire des textes portant sur les actes civiques et citoyens ou sur les activités économiques et sur le monde du travail.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Design a conducive and safe work environment.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Create and edit digital content using appropriate tools.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Draw or paint a landscape for commercial purposes';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Create a work of art related to citizenship';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Transcribe and read musical signs on a stave';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Describe different types of musical instruments';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Identify, explain, compare and discuss elements of a Shakespearean play.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Explain language use and meaning in a Shakespearean play.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Narrate a sequence of events and actions in spoken and written forms, with appropriate moods and expressions in the domains of the environment, health and well being, and citizenship and human rights.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Write texts of varied lengths, types and specifications on issues related to environment, health and well being, and citizenship and human rights.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Read, summarise and explain varied types and lengths of texts about the environment, health and well being, and citizenship and human rights.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Listen and react appropriately in speech and writing to information related to the environment, health and well being, and citizenship and human rights.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Present and realize actions related to environment';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Present and realize actions related to wellbeing and health';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Produce messages in the domain of environment using the past tenses and personal pronouns correctly in the target national language';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Produce messages in the domain of wellbeing and health with interrogative, negative and imperative sentences in the target national language.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Participate in the life of the state';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Denounce social ills';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Improve living standards';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Promote regional planning & sustainable development';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTORY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Display the spirit of Leadership that is targeted towards nation building.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ECONOMICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Match population growth with available resources';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ECONOMICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Organise market structures efficiently';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Use of signs effectively and efficiently in using signs';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Precise logical representations,';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Correct symbolisation of natural language sentences';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to human nutritional health, diseases and skeletal deformities.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HUMAN BIOLOGY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to personal, physical, social and community health.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Kinetic theory and the gas laws, the properties of group1 and group 2 metals of the periodic table, hard and soft water. Characteristic properties of transition metals with focus on iron and copper and their compounds, Identification of ions in inorganic compounds, Preparation of simple salts and investigating their properties.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FOOD AND NUTRITION' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to catering.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GEOLOGY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to depleting petrologic resources.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ADDITIONAL MATHEMATICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Use mathematical reasoning, critical thinking and initiative to solve problem situations relating to absolute value functions, polynomials, linear programming, vectors, application and transformations in 2-D.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ADDITIONAL MATHEMATICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Communicate in a clear and concise manner mathematical language in situations relating to the subject areas mentioned above.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Use mathematical reasoning to solve problem situations relating to matrices, vectors in 2- dimensions and simple transformation.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Communicate in a clear and concise manner mathematical language in situations relating to subject areas mentioned above.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to electrostatic phenomena, current electricity, electricity consumption, house wiring and CRO. Investigate and apply circuit concepts in the use of electrical energy.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ACCOUNTING' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Prepare and record documents used in payments of trade debts.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'COMMERCE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Use the different communication mix elements in an integrated communication program';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'COMMERCE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Conceive a commercial communication message for a product or service.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Perform a chain-up of gymnastics elements which belong to different families of gymnastics elements on a floor apparatus.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Apply attack strategies in the Practice of collective Sports';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Care for and conserve clay pots (clay objects)';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Harvest and solve post-harvest spoilage of grains';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 2 AND c.`libelle` = 'Harvest and solve post-harvest spoilage of fish';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Utiliser les compétences langagières pour parler et Produire des textes portant sur les Média et communication.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Identify technologies used in a computer system.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Apply behavioral norms associated with cyberspace and computer systems.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Draw a human body';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Draw a landscape to show the weather';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Sing a simple song from a musical partition while producing beat in time';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Compose a song of 2 stanzas on a musical stave';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Read, memorise and dramatise eight selected Cameroonian poems.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Identify and explain meaning, style and relevance in eight selected Cameroonian poems.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Listen to and engage effectively, in speech and writing, with oral information related to science and digital technologies.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Decipher and discuss various genres of written texts related to the media, information and communication technologies, and science.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Produce varied types of written and spoken texts within the domains of the digital technologies and science.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Present and realize actions related to morals and wisdom';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Present and realize actions related media and communication';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Produce messages in the domain of citizenship in the target national language conjugating verbs correctly in the present tense';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Produce messages in the domain of media and communication in the target national language conjugating verbs correctly in the past tense';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Promote income generating activities';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Promote good governance';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Manage natural resources Sustainably';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTORY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Promote national integration';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ECONOMICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Organise market structures efficiently';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Elaborate truth criteria';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Determine the truth conditions of statements';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Examine argument structures';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to environmental protection through the eradication of parasites, pests and urban disorder.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HUMAN BIOLOGY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to reducing the negative effects of man''s activity on the environment.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Physical and chemical properties of aliphatic hydrocarbons and fractional distillation of crude oil.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FOOD AND NUTRITION' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to improvement of livelihood through event planning and execution.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GEOLOGY' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to preventing soil degradation.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ADDITIONAL MATHEMATICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Use mathematical reasoning, critical thinking and initiative to solve problem situations relating to coordinate geometry and sequences.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ADDITIONAL MATHEMATICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Communicate in a clear and concise manner mathematical language in situations relating to the subject areas mentioned above.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Use mathematical reasoning to solve problem situations relating to sequences, networks, circles and circle theorems and time zones.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Communicate in a clear and concise manner mathematical language in situations relating to subject areas mentioned above.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to technical project and drawing. Use technical drawing to interpret, design and care for simple technical objects.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ACCOUNTING' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Record other current transactions related to financing, investments and payroll.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'COMMERCE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Elaborate the various means of consumers'' protection.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'COMMERCE' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Propose different means through which overzealous businessmen can be prevented from exploiting consumers.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Apply defense strategies in the practice of collective Sports';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 4' AND t.`ordre` = 3 AND c.`libelle` = 'Apply market techniques to sell clay pots(clay objects)';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Utiliser les compétences langagières pour parler de la vie familiale, des faits sociaux ou de l''environnement et santé.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Produire des textes portant sur la vie familiale, des faits sociaux ou sur l''environnement et santé.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Construct simple algorithms and programs to solve a problem.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Create digital content using appropriate tools.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Identify the various eras in the history of plastic arts.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Produce images related economic and social life';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Define notions related to ancient, African and Cameroonian music';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Interpret scale, time, and intervals on a musical stave';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Read, recall and retell (parts of) a European novel.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Identify, explain, compare and discuss elements of a European novel.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Listen and react appropriately, in speech and writing, to spoken information about associations, educational opportunities, business and employment.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Present oral reports on situations linked to education, peaceful co-existence, business and non- governmental organisations.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Produce effective guided and free texts of different genres on issues related to family, social life and business.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Read, analyse and react to texts related to family, social life and business.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Present and practice items and aspects related to culinary arts';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Present and practice cultural aspects related to economy';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Produce statements family and social domain in the target national language respecting its orthographic principles, using the direct and indirect objects';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Produce statements in the target national language using prepositions and relative pronouns correctly in the domain of economy';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Educate, promote and protect Human Rights';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Participate in the production of goods';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Better management of transport, trade and tourism services';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTORY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Promote regional integration';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ECONOMICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Management of finances effectively';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Develop Pertinence in Reasoning/ Logical relevance';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Ensure logical consistency,';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Establish Coherence in Reasoning';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning, methods and biotechnological skills to solve problem-situations relating to food transformation in order to alleviate hunger and poverty.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HUMAN BIOLOGY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to food supply and transformation to ensure food security (mitigating hunger).';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Definitions of heats of combustion, neutralization, solution and precipitation. Experiments to determine heats of combustion and neutralization. Setting up simple electrochemical cells and explaining their functioning. Rate of reactions and reversible reactions';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FOOD AND NUTRITION' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to food management and preservation.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GEOLOGY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to reducing risks associated to geologic structures and events.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ADDITIONAL MATHEMATICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Use mathematical reasoning, critical thinking and initiative to solve problem situations relating to permutations, combinations, the binomial theorem, circular measure, trigonometry and differentiation.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ADDITIONAL MATHEMATICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Communicate in a clear and concise manner mathematical language in situations relating to the subject areas mentioned above.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Use mathematical reasoning to solve problem situations relating to coordinate geometry and statistics.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Communicate in a clear and concise manner mathematical language in situations relating to subject areas mentioned above.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to magnets, magnetic fields, magnetic effects, electromagnetic induction alternating current and transformer. Interpret phenomena due to magnetic field effects and apply the concepts to solve life challenges.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ACCOUNTING' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Conceive and record trading and payment documents';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'COMMERCE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Prepare a balance sheet, profit and loss accounts';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'COMMERCE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Calculate financial ratios from financial statements.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Realise a sprint and sprint endurance race';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Manipulate, Coordinate and do one of the two types of throws (translation and rotation throw) as well as the different phases';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Execute one of the two types of jumps in high jump (straddle and/or Fosbury flop) as well as their different phases';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Use various materials and tools, and apply techniques to draw and paint a portrait on canvas';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Practice planting and maintaining a farm of cereal crops.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 1 AND c.`libelle` = 'Set up and maintain a pig farm';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Utiliser les compétences langagières pour parler des actes civiques et citoyens ou des activités économiques et du monde du travail.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Produire des textes portant sur les actes civiques et citoyens ou sur les activités économiques et sur le monde du travail.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Propose appropriate assistive technology and devices to collaborate and share resources.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Select appropriate internet services to collaborate and share resources.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Use the pencil, the finger and the lead to draw health related objects';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Paint a perspective related to tradition and citizenship';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Differentiate between patrimonial and western musical instruments';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Identify culturally relevant musical rhythms and perform related dance steps';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Read, memorise and dramatise ten selected African and European poems.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Identify and explain meaning, style and relevance in ten selected Cameroonian poems.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Present opinions orally or in writing about health and the environment, as well as citizenship and human rights.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Listen and engage appropriately, in speech and writing, to information about peaceful co-existence, the environment and cultural values.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Write different types of essays about aspects of the environment, health, citizenship and human rights.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Present and practice cultural aspects related to environment';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Present and practice cultural aspects related to wellbeing and health';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Produce texts dealing with environment in the target national language using the circumstantial complement and emphatic pronouns correctly';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Produce complex sentences, with correct possessive pronouns in the target national language dealing with wellbeing and health';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Promote of gender equality';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Cope with the challenges of globalisation';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Manage resources and waste sustainably';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Control population growth and movement in space';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Promote planning of town';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTORY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Participate in globalisation';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'HISTORY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Participate in world affairs';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ECONOMICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Management of finances effectively';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ECONOMICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Enhance the competiveness of Cameroon''s economy';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ECONOMICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Promote economic cooperation with other International Institutions and Regional groupings';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Establish logical validity,';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Create Soundness in Reasoning';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Discriminate between plausible/sound arguments';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Detect the formal/informal elements of Correct reasoning.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to improve human health and demystifying the appearance of new traits in the population.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HUMAN BIOLOGY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to improve human health and demystifying the appearance of new traits in the population.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: The mole concept with focus on preparation of standard solutions and acid-base titrations. Alcohols and carboxylic acids. Extraction of Al, Fe, Cu and titanium from their typical ores and stating some of their physical properties.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FOOD AND NUTRITION' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to prevalence of nutrition –related non-communicable diseases (NR- NCDs) and food poisoning.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GEOLOGY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to construction of the earth''s history using fossils and rocks.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ADDITIONAL MATHEMATICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Use mathematical reasoning, critical thinking and initiative to solve problem situations relating to integration, application of calculus, descriptive statistics and probability.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ADDITIONAL MATHEMATICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Communicate in a clear and concise manner mathematical language in situations relating to the subject areas mentioned above.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Use mathematical reasoning to solve problem situations relating to probability, Euclidean geometry and solid figures.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Communicate in a clear and concise manner mathematical language in situations relating to subject areas mentioned above.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to the atom and nucleus, radioactivity, nuclear fission and fusion, and basic electronics. Use properties of ionising radiations to interpret hazards of radiations and propose concrete steps for protection.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to physical quantities, motion, Newton''s laws, forces and their effects. Interpret concepts of force and apply on the motion of objects.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ACCOUNTING' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Record transaction in books of accounts in the subsidiary and minimum cash systems.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'COMMERCE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Know the Components of an insurance contract';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'COMMERCE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Identify different Types of risks';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'COMMERCE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Known Risk management procedures and methods.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'COMMERCE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Know the different insurance policies.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 5 WHERE m.`libelle` = 'COMMERCE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'State the procedure for obtaining an insurance policy';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 6 WHERE m.`libelle` = 'COMMERCE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Determine insurance premiums';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Perform a chain-up of gymnastics elements which belong to different families of gymnastics elements on a floor apparatus.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Apply attack strategies in the Practice of collective Sports';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Care for and conserve paintings(work of arts)';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Harvest and solve post-harvest spoilage of cereals';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 2 AND c.`libelle` = 'Perform slaughtering and skinning of pigs and conserve livestock products';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Utiliser les compétences langagières pour parler et Produire des textes portant sur les Média et communication.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Secure computer systems and networks.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Examine copyright licenses and evaluate the impacts of digital footprints.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Draw or paint a perspective related to Cameroonian tradition and human rights';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Paint elements of nature related to communication';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Perform song and dance in public related to citizenship';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Play African, western, ancient and modern instruments';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Reread, retell, perform and analyse content, structure, style and relevance in two selected novels, eighteen poems and a play.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Listen and react appropriately to information on using the internet for study purposes.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Orally request and provide varied information in matters pertaining to technology (ICT).';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Write varied genres of texts about aspects of science and the media, suitable for different media and digital platforms.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Read, critique and summarise varied text types and genres related to the media, digital technologies and science.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Present and practice cultural aspects related to traditional rules and laws';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Present and practice cultural aspects related to traditional media and communication';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Produce sentences while correctly using negation forms in the target language in the domain of citizenship';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Produce sentences using moods correctly in the target national language dealing with media and communication';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Cope with the challenges of globalisation';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Manage resources of the physical and human environment sustainably';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTORY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Promote regional integration';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'HISTORY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Participate in globalisation';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'HISTORY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Participation in world affairs';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ECONOMICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Raise the level of national income';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ECONOMICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Alleviate Poverty';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Analyse / construct discursive thought';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Evaluate of Logical consequence';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Distinguish clarity from ambiguity,';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'LOGIC' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Separate logical from illogical reasoning.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to managing relationships, conserving the natural environment and the recycling of matter.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HUMAN BIOLOGY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to managing relationships, conserving the natural environment and the recycling of matter.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Industrial preparation of NH3, H2SO4 and NaOH. Sources of energy for industries and preparation of natural polymers.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FOOD AND NUTRITION' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to dieting, improvement of livelihood and sustainability.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GEOLOGY' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning, methods and skills to solve problem-situations relating to conserving the natural environment.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ADDITIONAL MATHEMATICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Use mathematical reasoning, critical thinking and initiative to solve problem situations relating to elementary notions of discrete probability distributions, forces, dynamics, work, energy and power.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ADDITIONAL MATHEMATICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Communicate in a clear and concise manner mathematical language in situations relating to the subject areas mentioned above.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Use mathematical reasoning to solve problem situations relating to introduction to logic, loci and geometrical constructions.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Communicate in a clear and concise manner mathematical language in situations relating to subject areas mentioned above.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to maintenance of appliances. Use technical drawing to interpret, design and care for simple technical objects.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ACCOUNTING' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Calculate the cost price of products and services and the profit/loss on them';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'COMMERCE' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Elaborate a foreign trade plan for an exporter or importer.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Apply defense strategies in the practice of collective Sports';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Apply market techniques to sell paintings';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Apply market techniques to sell cereals.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 5' AND t.`ordre` = 3 AND c.`libelle` = 'Apply market techniques to sell pigs and livestock products.';
