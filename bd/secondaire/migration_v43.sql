-- Compétences APC 6e, 5e, Form 1 et Form 2 : modèles de la délégation (suite de la v42).
-- Année active seulement. Les notes ne sont jamais supprimées :
--  1. intitulés à 600 caractères (déjà fait par la v42, rejoué sans effet) ;
--  2. textes coupés ou faux corrigés, seulement s'ils ont encore le texte d'origine de SIGES
--     (un texte saisi autrement par l'école n'est pas touché) ;
--  3. compétences manquantes ajoutées, sans dépasser le nombre prévu par le modèle ;
--  4. doublons et erreurs de saisie retirés, seulement s'ils n'ont ni note ni absence justifiée ;
--  5. ordre remis comme sur le modèle.

ALTER TABLE `competence`
  MODIFY `libelle` varchar(600) NOT NULL,
  MODIFY `libelle_en` varchar(600) DEFAULT NULL;


-- 2. Corrections d'intitulés

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Résoudre des situations problèmes relatives aux nombres (entiers naturels, décimaux arithmétiques, décimaux relatifs), aux droites et segments dans le plan et aux cercles.'
WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Résoudre des situations problèmes relatives aux nombres (entiers naturels, décimaux arithmétiques, décimaux relatifs), aux droites et segments dans le';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations problèmes relatives à l''insuffisance des ressources comestibles et aux propriétés physiques de la matière.'
WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations problèmes relatives à l''insuffisance des ressources comestibles et aux propriétés physi';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Produire des messages en langues nationales en employant les consonnes simples de l''Alphabet Général des Langues Camerounaises (AGLC) dans diverses situations de vie'
WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Produire des messages en langues nationales en employant les consonnes simples de l''Alphabet Général des Langues Camerounaises (AGLC) dans diverses';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Conjuguer les verbes en –are à l''infectum indicatif ; décliner les noms de la 1ère decl. et ceux de la 2ème decl. en –us ; puis analyser les mots et traduire des phrases simples et répondre correctement aux questions liées à la culture gréco-romaine'
WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Conjuguer les verbes en –are à l''infectum indicatif ; décliner les noms de la 1ère decl. et ceux de la 2ème decl. en –us ; puis analyser les mots et t';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Résoudre des situations problèmes relatives aux fractions, aux proportionnalités, au calcul littéral, aux angles, aux triangles, aux symétries centrales, au parallélogramme, au cube et au pavé droit.'
WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Résoudre des situations problèmes relatives aux fractions, aux proportionnalités, au calcul littéral, aux angles, aux triangles, aux symétries central';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations problèmes relatives à l''utilisation de l''énergie, à l''éducation à la santé de reproduction et à l''hygiène de l''alimentation.'
WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations problèmes relatives à l''utilisation de l''énergie, à l''éducation à la santé de reproduct';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Communiquer scientifiquement à l''oral ou à l''écrit sur l''utilisation de l''énergie, l''éducation à la santé de reproduction et l''hygiène de l''alimentation.'
WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Communiquer scientifiquement à l''oral ou à l''écrit sur l''utilisation de l''énergie, l''éducation à la santé de reproduction et l''hygiène de l''alimentati';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Décliner les noms de la 2ème decl.; conjuguer les verbes en –ere à l''infectum indicatif ; puis analyser les mots, traduire des phrases simples et répondre correctement aux questions liées à la culture gréco-romaine'
WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3
  AND c.`libelle` = 'Décliner les noms de la 2ème decl.; conjuguer les verbes en –ère à l''infectum indicatif; puis analyser les mots, traduire des phrases simples et répon';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations - problèmes relatives à la gestion durable des ressources naturelles et à la réalisation des projets techniques simples.'
WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3
  AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations - problèmes relatives à la gestion durable des ressources naturelles et à la réalisatio';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Pratiquer les sports collectifs : Football, Basket-ball, Handball et Volley-ball (empêcher de marquer, récupérer le ballon, gêner la progression de l''adversaire, servir et réceptionner le ballon et bloquer le ballon)'
WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3
  AND c.`libelle` = 'Pratiquer les sports collectifs : Football, Basket-ball, Handball et Volley-ball (empêcher de marquer, récupérer le ballon, gêner la progression de l''';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use appropriate grammatical structures and vocabulary to discuss, read, and write about interpersonal relationships and talk about the home/ habits and routines/ home furniture.'
WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Use appropriate grammatical structures and vocabulary to discuss, read, and write about interpersonal relationships and talk about the home/ habits an';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Décrire et classer par types les périphériques et interfaces d''entrée/sortie de l''unité centrale d''un microordinateur et connecter correctement chaque périphérique au port correspondant.'
WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Décrire et classer par types les périphériques et interfaces d''entrée/sortie de l''unité centrale d''un microordinateur et connecter correctement chaque';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Déployer son savoir artistique pour utiliser le crayon, le pinceau, les couleurs, les gouaches, et avoir une position adéquate vis-à-vis du papier ou du support'
WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Déployer son savoir artistique pour utiliser le crayon, le pinceau, les couleurs, les gouaches, et avoir une position adéquate vis-à-vis du papier ou';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Conjuguer Esse à l''indicatif ; décliner les noms de la 2ème decl.; analyser les mots et traduire les phrases simples ; puis, répondre correctement aux questions liées à la culture gréco-romaine'
WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Conjuguer Esse à l''indicatif ; décliner les noms de la 2ème decl.; analyser les mots et traduire les phrases simples ; puis, répondre correctement au';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations problèmes relatives à l''amélioration de la production alimentaire et la pérennité de l''espèce humaine, aux transformations physiques de la matière et à l''utilisation de l''énergie.'
WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations problèmes relatives à l''amélioration de la production alimentaire et la pérennité de l''';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Communiquer scientifiquement à l''oral ou à l''écrit sur la production alimentaire et la pérennité de l''espèce humaine, les transformations physiques de la matière et l''utilisation de l''énergie.'
WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1
  AND c.`libelle` = 'Communiquer scientifiquement à l''oral ou à l''écrit sur la production alimentaire et la pérennité de l''espèce humaine, les transformations physiques de';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use appropriate grammatical structures and vocabulary to discuss, read, and write about environmental awareness, interests and hobbies in relation to health.'
WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Use appropriate grammatical structures and vocabulary to discuss, read, and write about environmental awareness, interests and hobbies in relation to';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Orthographier correctement une description associée à l''expression des sentiments et un dialogue associé au récit ou bien y corriger des erreurs volontairement insérées.'
WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Orthographier correctement une description associée à l''expression des sentiments et un dialogue associé au récit ou bien y corriger des erreurs volon';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Produire à l''oral comme à l''écrit, dans une langue correcte et usuelle, une description enrichie de l''expression des sentiments et une narration associée au dialogue.'
WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Produire à l''oral comme à l''écrit, dans une langue correcte et usuelle, une description enrichie de l''expression des sentiments et une narration assoc';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Produire des messages en langues nationales en employant correctement les autres constituants du groupe verbal (adverbe et compléments) dans diverses situations de vie'
WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Produire des messages en langues nationales en employant correctement les autres constituants du groupe verbal (adverbe et compléments) dans diverses';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Décliner les noms de la 3ème decl. ; conjuguer à l''infectum indicatif ; analyser les mots et traduire les phrases simples ; puis, rendre compte des enseignements culturels antiques tirés ou non du texte latin'
WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Décliner les noms de la 3ème decl. ; conjuguer à l''infectum indicatif ; analyser les mots et traduire les phrases simples ; puis, rendre compte des en';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Résoudre des situations problèmes relatives au calcul littéral, aux proportionnalités, aux statistiques, aux polygones, aux symétries, aux angles, au cercle et au repérage d''un point sur une droite ou sur un quadrillage.'
WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Résoudre des situations problèmes relatives au calcul littéral, aux proportionnalités, aux statistiques, aux polygones, aux symétries, aux angles, au';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations - problèmes relatives à l''éducation à la santé de reproduction et la prévalence des intoxications alimentaires.'
WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2
  AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations - problèmes relatives à l''éducation à la santé de reproduction et la prévalence des int';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Orthographier correctement un texte narratif intégrant des dialogues et un texte narratif intégrant l''expression des sentiments ou bien y corriger des erreurs volontairement insérées'
WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3
  AND c.`libelle` = 'Orthographier correctement un texte narratif intégrant des dialogues et un texte narratif intégrant l''expression des sentiments ou bien y corriger de';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Conjuguer au perfectum indicatif ; décliner les noms et adj. de la 1ère classe ; analyser les mots et traduire les phrases simples ; puis, rendre compte des valeurs culturelles antiques tirées ou non du texte latin'
WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3
  AND c.`libelle` = 'Conjuguer au perfectum indicatif ; décliner les noms et adj. de la 1ère classe ; analyser les mots et traduire les phrases simples ; puis, rendre com';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations - problèmes relatives à la gestion durable des ressources naturelles et à la réalisation d''un projet technique simple.'
WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3
  AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations - problèmes relatives à la gestion durable des ressources naturelles et à la réalisatio';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Pratiquer les sports collectifs : Football, Basket-ball, Handball et Volley-ball (empêcher de marquer, récupérer le ballon, gêner la progression de l''adversaire, servir et réceptionner le ballon et bloquer le ballon)'
WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3
  AND c.`libelle` = 'Pratiquer les sports collectifs : Football, Basket-ball, Handball et Volley-ball (empêcher de marquer, récupérer le ballon, gêner la progression de l''';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to ask for and give information, instructions and advice about family life, activities and relationships.'
WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1
  AND c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to ask for and give information, instructio';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Locate national languages in their various cultural zones'
WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1
  AND c.`libelle` = 'Locate national languages in their various cultural zones Produce messages in national languages using vowels of the GACL in different life situations';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: identifying and using common chemistry laboratory equipment, recognizing basic hazard signs, heating substances and appreciating the effect of heat, simple classification of substances into compounds and mixtures, separation of mixtures.'
WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1
  AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: identifying and using common chemistry laboratory equipm';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to states of matter and inter-conversions, measurement of length, mass, volume, density and temperature and reading and use of information labels on household products.'
WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1
  AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to states of matter and inter-conversions, measurement of length, mass, v';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Utiliser ses connaissances du français pour échanger sur la discipline en milieu scolaire, le sens du patriotisme et les sites touristiques de son milieu.'
WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2
  AND c.`libelle` = 'Utiliser ses connaissances du français pour échanger sur la discipline en milieu scolaire, le sens du patriotisme et les sites touristiques de son mil';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to share personal experiences and engage in expressive or aesthetic discourse pertaining to work and leisure.'
WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2
  AND c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to share personal experiences and engage in';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to communicate about the immediate social and physical environment and community.'
WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2
  AND c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to communicate about the immediate social a';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Metals and non-metals, acids and bases in daily life, prepare indicators from plants and use them to classify substances in daily life as acids and bases, classifying air into active and inactive air and air pollution.'
WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2
  AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Metals and non-metals, acids and bases in daily life, pr';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to forms of energy and sources, energy conversions and conservation, energy, motion and forces.'
WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2
  AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to forms of energy and sources, energy conversions and conservation, ener';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to production of sound, perception of sound by ear and effects of loud sounds, measurement of body temperature and application, body posture and physical exercise.'
WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2
  AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to production of sound, perception of sound by ear and effects of loud so';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to communicate effectively and with authority on multicultural practices'
WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3
  AND c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to communicate effectively and with authori';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Sources of water, purification of water for domestic use, effect of heat on the solubility of substances in water, preparation of different types of solutions.'
WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3
  AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Sources of water, purification of water for domestic us';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use mathematical reasoning and language to solve problem situations relating to numbers, decimals, plane configurations, solids in space and basic notions of organisation and management of data'
WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3
  AND c.`libelle` = 'Use mathematical reasoning and language to solve problem situations relating to numbers, decimals, plane configurations, solids in space and basic not';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to ionising radiations and effects, global warming, greenhouse gases and sustainable management of the environment.'
WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3
  AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to ionising radiations and effects, global warming, greenhouse gases and';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Play team sports: Football, Basketball, Handball and Volleyball (prevent scoring, recover the ball, hinder the opponent''s progress, serve and receive the ball and block the ball)'
WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3
  AND c.`libelle` = 'Play team sports: Football, Basketball, Handball and Volleyball (prevent scoring, recover the ball, hinder the opponent''s progress, serve and receive';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Se servir du français pour échanger avec les membres de sa communauté sur la vie familiale, la vie scolaire et la localisation ou l''orientation dans l''espace compris entre la maison et l''école.'
WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1
  AND c.`libelle` = 'Se servir du français pour échanger avec les membres de sa communauté sur la vie familiale, la vie scolaire et la localisation ou l''orientation dans l';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Se servir de ses connaissances en français pour tenir un échange basé sur les cadres de vie familiale, scolaire ou communautaire et les règles d''hygiène et salubrité à y observer'
WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1
  AND c.`libelle` = 'Se servir de ses connaissances en français pour tenir un échange basé sur les cadres de vie familiale, scolaire ou communautaire et les règles d''hyg';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to describe and engage in community activities and concerns.'
WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1
  AND c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to describe and engage in community activit';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: subatomic particles, simple model of an atom, calculating mass number and atomic number, writing symbols of the first twenty elements, writing formulae of compounds, classifying the first twenty elements into groups and periods.'
WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1
  AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: subatomic particles, simple model of an atom, calculati';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use mathematical reasoning and language to solve problem situations relating to numbers, fractions, plane configurations and basic notions of organisation.'
WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1
  AND c.`libelle` = 'Use mathematical reasoning and language to solve problem situations relating to numbers, fractions, plane configurations and basic notions of organisa';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to data collection, predicting and concluding, and application of measurements in calculating speed and density.'
WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1
  AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to data collection, predicting and concluding, and application of measure';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and language to solve problem situations relating to changes of state and effect of temperature, thermal and electrical insulation, action of heat and electricity on materials'
WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1
  AND c.`libelle` = 'Use scientific reasoning and language to solve problem situations relating to changes of state and effect of temperature, thermal and electrical insul';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Reproduce shapes representing various objects, to describe family, economic and environmental realities, read the notes and simple bars of music and sing songs for public performances, tell a story using gestures, mimes, facial expressions or grimaces'
WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2
  AND c.`libelle` = 'Reproduce shapes representing various objects, to describe family, economic and environmental realities, read the notes and simple bars of music and s';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to present, criticize and share opinions on current global issues on the media.'
WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2
  AND c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to present, criticize and share opinions on';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: writing word equations, writing balanced chemical equations, carrying out combustion reactions and writing equations, experiments of rusting and prevention of rusting, simple distillation and paper chromatography'
WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2
  AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: writing word equations, writing balanced chemical equati';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use mathematical reasoning and language to solve problem situations relating to plane configurations, solids in space and basic notions of organisation'
WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2
  AND c.`libelle` = 'Use mathematical reasoning and language to solve problem situations relating to plane configurations, solids in space and basic notions of organisatio';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to energy needs of human beings and renewable energy sources, electric circuits, light and its propagation and energy associated with motion.'
WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2
  AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to energy needs of human beings and renewable energy sources, electric ci';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to average blood pressure, muscle stress and uses of lenses to aid vision defects.'
WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2
  AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to average blood pressure, muscle stress and uses of lenses to aid vision';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Types of heat sources, classifying substances as conductors and non-conductors, classifying substances as electrolytes and non-electrolytes..'
WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3
  AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Types of heat sources, classifying substances as conduct';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use mathematical reasoning and language to solve problem situations relating to numbers, solids in space and basic notions of organisation and management of data'
WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3
  AND c.`libelle` = 'Use mathematical reasoning and language to solve problem situations relating to numbers, solids in space and basic notions of organisation and managem';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to ionising radiations and effects, global warming, greenhouse gases and sustainable management of the environment, and climate change.'
WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3
  AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to ionising radiations and effects, global warming, greenhouse gases and';

UPDATE `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
SET c.`libelle` = 'Play team sports: football, basketball, handball and volleyball (prevent scoring, recover the ball, hinder the opponent''s progress, serve and receive the ball and block the ball).'
WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3
  AND c.`libelle` = 'Play team sports: football, basketball, handball and volleyball (prevent scoring, recover the ball, hinder the opponent''s progress, serve and receive';

-- 3. Compétences manquantes

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '6 eme', t.`id`, 'Use appropriate language skills and resources to talk about oneself, the family, and school community.', NULL, 1
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '6 eme'
  JOIN `trimestre` t ON t.`ordre` = 1
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'ANGLAIS'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Use appropriate language skills and resources to talk about oneself, the family, and school community.')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '6 eme', t.`id`, 'Utiliser correctement les concepts clés de la diversité culturelle camerounaise', NULL, 1
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '6 eme'
  JOIN `trimestre` t ON t.`ordre` = 1
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'CULTURES NATIONALES'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Utiliser correctement les concepts clés de la diversité culturelle camerounaise')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '6 eme', t.`id`, 'Présenter et localiser les pratiques culturelles dans les aires auxquelles elles appartiennent.', NULL, 2
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '6 eme'
  JOIN `trimestre` t ON t.`ordre` = 1
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'CULTURES NATIONALES'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Présenter et localiser les pratiques culturelles dans les aires auxquelles elles appartiennent.')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id`) < 2;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '6 eme', t.`id`, 'Déployer son savoir artistique pour utiliser le matériel et le matériau (le crayon, le pinceau, les couleurs, les gouaches etc.) et avoir une position adéquate vis-à-vis du papier ou du support', NULL, 1
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '6 eme'
  JOIN `trimestre` t ON t.`ordre` = 1
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Déployer son savoir artistique pour utiliser le matériel et le matériau (le crayon, le pinceau, les couleurs, les gouaches etc.) et avoir une position adéquate vis-à-vis du papier ou du support')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id`) < 3;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '6 eme', t.`id`, 'Identifier, écrire et utiliser les notes, les figures de notes, la portée et les silences pour parler de la musique', NULL, 2
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '6 eme'
  JOIN `trimestre` t ON t.`ordre` = 1
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Identifier, écrire et utiliser les notes, les figures de notes, la portée et les silences pour parler de la musique')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id`) < 3;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '6 eme', t.`id`, 'Produire des gestes, des mimes, mimiques ou grimaces dans la déclamation des poèmes, la mise en scène des contes et l''exécution des berceuses en situation familiale ou en public', NULL, 3
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '6 eme'
  JOIN `trimestre` t ON t.`ordre` = 1
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Produire des gestes, des mimes, mimiques ou grimaces dans la déclamation des poèmes, la mise en scène des contes et l''exécution des berceuses en situation familiale ou en public')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id`) < 3;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '6 eme', t.`id`, 'Parler de la diversité linguistique camerounaise et placer les langues nationales dans les aires linguistiques auxquelles elles appartiennent', NULL, 1
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '6 eme'
  JOIN `trimestre` t ON t.`ordre` = 1
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'LANGUES NATIONALES'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Parler de la diversité linguistique camerounaise et placer les langues nationales dans les aires linguistiques auxquelles elles appartiennent')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id`) < 1;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '6 eme', t.`id`, 'Lire et écrire le latin, Conjuguer et traduire esse et ses composés à l''infectum indicatif ; répondre correctement aux questions en s''appuyant sur un texte latin', NULL, 1
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '6 eme'
  JOIN `trimestre` t ON t.`ordre` = 1
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Lire et écrire le latin, Conjuguer et traduire esse et ses composés à l''infectum indicatif ; répondre correctement aux questions en s''appuyant sur un texte latin')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id`) < 1;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '6 eme', t.`id`, 'Expliquer le rôle de l''Économie Sociale et Familiale dans le cadre du développement personnel', NULL, 1
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '6 eme'
  JOIN `trimestre` t ON t.`ordre` = 1
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Expliquer le rôle de l''Économie Sociale et Familiale dans le cadre du développement personnel')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id`) < 3;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '6 eme', t.`id`, 'Faire l''ourlet et fixer le bouton', NULL, 2
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '6 eme'
  JOIN `trimestre` t ON t.`ordre` = 1
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Faire l''ourlet et fixer le bouton')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id`) < 3;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, '6 eme', t.`id`, 'Décorer et ranger', NULL, 3
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = '6 eme'
  JOIN `trimestre` t ON t.`ordre` = 1
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Décorer et ranger')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = '6 eme' AND k.`id_trim` = t.`id`) < 3;

INSERT INTO `competence` (`id_matiere`, `code_niveau`, `id_trim`, `libelle`, `libelle_en`, `ordre`)
SELECT m.`id`, 'FORM 1', t.`id`, 'Produce messages in national languages using vowels of the GACL in different life situations', NULL, 2
FROM `matiere` m
  JOIN `niveau` nv ON nv.`code_niveau` = 'FORM 1'
  JOIN `trimestre` t ON t.`ordre` = 1
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'NATIONAL LANGUAGES'
  AND NOT EXISTS (SELECT 1 FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = 'FORM 1' AND k.`id_trim` = t.`id` AND k.`libelle` = 'Produce messages in national languages using vowels of the GACL in different life situations')
  AND (SELECT COUNT(*) FROM `competence` k WHERE k.`id_matiere` = m.`id` AND k.`code_niveau` = 'FORM 1' AND k.`id_trim` = t.`id`) < 2;

-- 4. Morceaux de phrase et compétences mal rangées (sans note ni absence justifiée)

DELETE c FROM `competence` c
  JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3
  AND c.`libelle` = 'Abz'
  AND NOT EXISTS (SELECT 1 FROM `note` n WHERE n.`id_competence` = c.`id`)
  AND NOT EXISTS (SELECT 1 FROM `absence_justifiee` j WHERE j.`id_competence` = c.`id`);

-- Doublons exacts dans un même trimestre : on garde le plus ancien, et toujours celui qui a des notes
DELETE c FROM `competence` c
  JOIN `competence` k ON k.`id_matiere` = c.`id_matiere` AND k.`code_niveau` = c.`code_niveau`
                     AND k.`id_trim` = c.`id_trim` AND k.`libelle` = c.`libelle` AND k.`id` < c.`id`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1
WHERE c.`code_niveau` IN ('6 eme', '5 eme', 'FORM 1', 'FORM 2')
  AND NOT EXISTS (SELECT 1 FROM `note` n WHERE n.`id_competence` = c.`id`)
  AND NOT EXISTS (SELECT 1 FROM `absence_justifiee` j WHERE j.`id_competence` = c.`id`);

-- 5. Ordre du modèle

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Use appropriate language skills and resources to talk about oneself, the family, and school community.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Use appropriate language skills and resources to buy, sell, and explore jobs and professions';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Identifier les éléments matériels, logiciels d''un microordinateur et distinguer les types et rôles des différents utilisateurs';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Décrire les composants externes à l''unité centrale d''un microordinateur et se conformer aux attitudes règlementaires dans un laboratoire informatique';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Utiliser correctement les concepts clés de la diversité culturelle camerounaise';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Présenter et localiser les pratiques culturelles dans les aires auxquelles elles appartiennent.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Déployer son savoir artistique pour utiliser le matériel et le matériau (le crayon, le pinceau, les couleurs, les gouaches etc.) et avoir une position adéquate vis-à-vis du papier ou du support';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Identifier, écrire et utiliser les notes, les figures de notes, la portée et les silences pour parler de la musique';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Produire des gestes, des mimes, mimiques ou grimaces dans la déclamation des poèmes, la mise en scène des contes et l''exécution des berceuses en situation familiale ou en public';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Orthographier correctement un dialogue et une lettre privée ou bien y corriger des erreurs volontairement insérées';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Répondre correctement à des questions sur un dialogue et sur une lettre privée';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Produire à l''oral comme à l''écrit, dans une langue correcte et usuelle, un dialogue et une lettre privée';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Parler de la diversité linguistique camerounaise et placer les langues nationales dans les aires linguistiques auxquelles elles appartiennent';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Lire et écrire le latin, Conjuguer et traduire esse et ses composés à l''infectum indicatif ; répondre correctement aux questions en s''appuyant sur un texte latin';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION À LA CITOYENNETÉ ET À LA MORALE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Promouvoir l''intégration à la vie familiale et scolaire';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GÉOGRAPHIE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'S''adapter aux influences cosmiques';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTOIRE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Utiliser les savoirs historiques';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'HISTOIRE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Découvrir les traits culturels';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Résoudre des situations problèmes relatives aux nombres (entiers naturels, décimaux arithmétiques, décimaux relatifs), aux droites et segments dans le plan et aux cercles.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations problèmes relatives à l''insuffisance des ressources comestibles et aux propriétés physiques de la matière.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Communiquer oralement ou à l''écrit sur ces thèmes à l''aide du langage et des symboles scientifiques adéquats';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Expliquer le rôle de l''Économie Sociale et Familiale dans le cadre du développement personnel';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Faire l''ourlet et fixer le bouton';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Décorer et ranger';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Exécuter une course de vitesse et une course d''endurance-vitesse';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Manipuler et lancer le poids';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Exécuter le saut en hauteur';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Utiliser le matériel, les matériaux et les techniques pour dessiner le kiosque et autres objets';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Utiliser les outils et le matériel agricole pour produire une pépinière';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Utiliser le matériel et les matériaux pour monter une ferme et y placer les poussins';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Use appropriate language skills and resources to talk about the rights and duties of a child and basic civic duties.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Pratiquer les comportements citoyens en respectant les règles d''éthique face au numérique.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Identifier les actions proscrites et les conséquences en cas d''une utilisation non autorisée.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Présenter les pratiques culturelles relatives aux modes de vie en rapport avec la famille et la société.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Présenter les pratiques culturelles relatives aux modes de vie en rapport avec l''économie';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Saisir le sens global de la représentation, les temps de l''histoire de l''art et les métiers de l''art plastique';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Saisir le sens global de la représentation, les temps de l''histoire de la musique et les métiers correspondants';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Identifier des différents types de communications pour réaliser l''animation d''un public';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Orthographier correctement un texte descriptif ou bien y corriger des erreurs volontairement insérées.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Répondre correctement à des questions sur un texte descriptif (portrait/description d''un objet ou d''un lieu).';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire à l''oral comme à l''écrit, dans une langue correcte et usuelle, un texte descriptif.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire des messages en langues nationales en employant les consonnes simples de l''Alphabet Général des Langues Camerounaises (AGLC) dans diverses situations de vie';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire des messages en langues nationales en employant les consonnes complexes de l''AGLC dans diverses situations de vie';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Conjuguer les verbes en –are à l''infectum indicatif ; décliner les noms de la 1ère decl. et ceux de la 2ème decl. en –us ; puis analyser les mots et traduire des phrases simples et répondre correctement aux questions liées à la culture gréco-romaine';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION À LA CITOYENNETÉ ET À LA MORALE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Prévenir et régler les conflits';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GÉOGRAPHIE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Protéger l''environnement';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTOIRE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Découvrir les traits culturels';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Résoudre des situations problèmes relatives aux fractions, aux proportionnalités, au calcul littéral, aux angles, aux triangles, aux symétries centrales, au parallélogramme, au cube et au pavé droit.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations problèmes relatives à l''utilisation de l''énergie, à l''éducation à la santé de reproduction et à l''hygiène de l''alimentation.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Communiquer scientifiquement à l''oral ou à l''écrit sur l''utilisation de l''énergie, l''éducation à la santé de reproduction et l''hygiène de l''alimentation.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Classer et utiliser les aliments';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Faire la propreté';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Exécuter les différentes techniques de gymnastique au sol (déplacement, envol, rotation et renversement)';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Pratiquer les sports collectifs : Football, Basket-ball, Handball et Volley-ball (marquer les buts, conserver le ballon, se démarquer, se positionner)';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Utiliser le matériel de dessin et les gouaches pour peindre un kiosque et autres objets';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Utiliser les outils et les méthodes pour produire du compost';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Utiliser le matériel avicole pour installer et entretenir une ferme';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Use appropriate language skills and resources to talk about audio-visual, print media and modern technology.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Identifier les données et lister les opérations permettant d''avoir une solution face à un problème donné.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Ordonner une série d''actions pour résoudre un problème donné.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Présenter les pratiques culturelles relatives aux modes de vie en rapport avec la santé';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Présenter les pratiques culturelles relatives aux modes de vie en rapport avec le bien-être et l''environnement.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Adopter les attitudes adéquates sur les représentations graphiques afin de maintenir des bonnes relations familiale, professionnelle et sociale';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Maîtriser le solfège et l''utiliser dans l''animation du public';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Conter, raconter ou déclamer un poème et transmettre des messages sur une scène en public';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Orthographier correctement un texte narratif ou bien y corriger des erreurs volontairement insérées.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Répondre correctement à des questions sur un texte narratif.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Produire à l''oral comme à l''écrit, dans une langue correcte et usuelle, un texte narratif.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Produire des messages en langues nationales en employant les tons simples de l''AGLC dans diverses situations de vie';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Produire des messages en langues nationales en employant les tons complexes de l''AGLC dans diverses situations de vie';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Décliner les noms de la 2ème decl.; conjuguer les verbes en –ere à l''infectum indicatif ; puis analyser les mots, traduire des phrases simples et répondre correctement aux questions liées à la culture gréco-romaine';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION À LA CITOYENNETÉ ET À LA MORALE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Promouvoir et protéger les droits de l''homme';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GÉOGRAPHIE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'S''adapter aux perturbations climatiques';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'GÉOGRAPHIE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Gérer les catastrophes';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTOIRE' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'S''adapter à un environnement multi-religieux';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Résoudre des situations problèmes relatives au repérage d''un point sur une droite, aux cylindres de révolution et aux symétries orthogonales.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations - problèmes relatives à la gestion durable des ressources naturelles et à la réalisation des projets techniques simples.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Communiquer oralement ou à l''écrit sur ces thèmes à l''aide d''un vocabulaire et des symboles scientifiques adéquats.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Identifier les textiles et entretenir le linge';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Disposer le couvert et assurer le débarrassage';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Confectionner un objet à partir des points de couture et d''ornement';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Pratiquer les sports collectifs : Football, Basket-ball, Handball et Volley-ball (empêcher de marquer, récupérer le ballon, gêner la progression de l''adversaire, servir et réceptionner le ballon et bloquer le ballon)';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Entretenir les objets d''art et user des techniques de vente pour écouler ces objets';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Utiliser le compost dans le jardinage et recourir aux techniques de commercialisation/vente pour écouler le compost';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '6 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Utiliser les techniques de commercialisation /vente pour écouler les poulets de chair';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Use appropriate grammatical structures and vocabulary to discuss, read, and write about interpersonal relationships and talk about the home/ habits and routines/ home furniture.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Use appropriate grammatical structures and vocabulary to discuss, read, and write about different jobs and professions.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Décrire et classer par types les périphériques et interfaces d''entrée/sortie de l''unité centrale d''un microordinateur et connecter correctement chaque périphérique au port correspondant.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Classer les logiciels en donnant leurs fonctions et Identifier les principaux éléments d''un système d''exploitation';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Présenter les pratiques culturelles relatives aux modes de vie en rapport avec la citoyenneté';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Présenter les pratiques culturelles relatives aux modes de vie en rapport avec les média et la communication';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Déployer son savoir artistique pour utiliser le crayon, le pinceau, les couleurs, les gouaches, et avoir une position adéquate vis-à-vis du papier ou du support';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Identifier la clef du Sol, d''UT et de Fa et faire des montages sur la portée avec les clés et les mesures';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Réciter un poème, une berceuse, une litanie';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Orthographier correctement une lettre officielle et une description associée au récit ou bien y corriger des erreurs volontairement insérées.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Répondre correctement à des questions sur une lettre officielle et sur une description associée au récit.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Produire, dans une langue correcte et usuelle, une lettre officielle et une description associée au récit.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Produire des messages en langues nationales en employant la forme correcte du nom dans diverses situations de vie';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Produire des messages en langues nationales en employant correctement les déterminants du nom dans diverses situations de vie';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Conjuguer Esse à l''indicatif ; décliner les noms de la 2ème decl.; analyser les mots et traduire les phrases simples ; puis, répondre correctement aux questions liées à la culture gréco-romaine';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION À LA CITOYENNETÉ ET À LA MORALE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Promouvoir l''intégration nationale : manifestations et entraves';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GÉOGRAPHIE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Contrôler la croissance démographique';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTOIRE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Promouvoir l''intégration nationale';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Résoudre des situations problèmes relatives à l''arithmétique, aux fractions, aux nombres décimaux relatifs, aux distances et aux triangles.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations problèmes relatives à l''amélioration de la production alimentaire et la pérennité de l''espèce humaine, aux transformations physiques de la matière et à l''utilisation de l''énergie.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Communiquer scientifiquement à l''oral ou à l''écrit sur la production alimentaire et la pérennité de l''espèce humaine, les transformations physiques de la matière et l''utilisation de l''énergie.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Organiser les activités de la vie quotidienne';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Utiliser les formes géométriques et les couleurs pour l''embellissement des espaces de vie';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Assurer la propreté et l''hygiène des appareils génitaux';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Exécuter une course de vitesse et une course d''endurance-vitesse';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Manipuler et lancer le poids';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Exécuter le saut en hauteur';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Utiliser le matériel, les matériaux et les techniques pour dessiner et peindre un paysage et les plantes';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Utiliser les outils agricoles pour semer/cultiver les légumes à feuilles et les fruits';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 1 AND c.`libelle` = 'Utiliser le matériel d''élevage pour élever les pondeuses pour leurs œufs';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Use appropriate grammatical structures and vocabulary to discuss, read, and write about environmental awareness, interests and hobbies in relation to health.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Use appropriate grammatical structures and vocabulary to discuss, read, and write about citizens of the nation and the world.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Saisir et mettre en forme un texte et distinguer les logiciels utilitaires en donnant leur rôle et fonction';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Pratiquer l''éthique du numérique et protéger les équipements et les données de l''ordinateur';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Présenter les pratiques culturelles en rapport avec la naissance';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire un discours relatif aux pratiques culturelles en rapport avec le mariage';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Reproduire des formes représentant des objets divers, pour décrire les réalités familiales, économiques et environnementales';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Lire les notes et des mesures simples de la musique et exécuter des chants pour l''animation en public';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Raconter un évènement avec les gestes, les mimes les mimiques ou les grimaces';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Orthographier correctement une description associée à l''expression des sentiments et un dialogue associé au récit ou bien y corriger des erreurs volontairement insérées.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Répondre correctement à des questions sur un texte descriptif intégrant l''expression des sentiments ou sur un dialogue associé au récit.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire à l''oral comme à l''écrit, dans une langue correcte et usuelle, une description enrichie de l''expression des sentiments et une narration associée au dialogue.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire des messages en langues nationales en employant la forme correcte du verbe dans diverses situations de vie';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Produire des messages en langues nationales en employant correctement les autres constituants du groupe verbal (adverbe et compléments) dans diverses situations de vie';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Décliner les noms de la 3ème decl. ; conjuguer à l''infectum indicatif ; analyser les mots et traduire les phrases simples ; puis, rendre compte des enseignements culturels antiques tirés ou non du texte latin';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION À LA CITOYENNETÉ ET À LA MORALE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Promouvoir l''intégration nationale : lieux de promotion';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GÉOGRAPHIE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Adopter les comportements écologiques';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTOIRE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Promouvoir l''esprit de leadership et de bâtisseur';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Résoudre des situations problèmes relatives au calcul littéral, aux proportionnalités, aux statistiques, aux polygones, aux symétries, aux angles, au cercle et au repérage d''un point sur une droite ou sur un quadrillage.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations - problèmes relatives à l''éducation à la santé de reproduction et la prévalence des intoxications alimentaires.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Communiquer scientifiquement à l''oral ou à l''écrit sur l''éducation à la santé de reproduction et la prévalence des intoxications alimentaires.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Identifier et spécifier les rôles de chaque pièce d''une maison d''habitation';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Veiller à une bonne hygiène alimentaire';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Améliorer et protéger l''environnement';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Exécuter les différentes techniques de gymnastique au sol (déplacement, envol, rotation et renversement)';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Pratiquer les sports collectifs : Football, Basket-ball, Handball et Volley-ball (marquer les buts, conserver le ballon, se démarquer, se positionner)';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Entretenir et conserver le matériel, les matériaux et les objets d''art';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Préparer le sol, semer et entretenir les légumes à feuilles et fruits';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 2 AND c.`libelle` = 'Installer et entretenir les pondeuses pour la production des œufs';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ANGLAIS' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Use appropriate grammatical structures and vocabulary to discuss, read, and write about the use of modern technology.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Construire une représentation mentale d''un Objet, un son, une situation, une image, une émotion ou une sensation sur le plan et dans l''espace';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'INFORMATIQUE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Représenter la solution d''un problème à partir d''un schéma 2D et 3D';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Présenter les pratiques culturelles en rapport avec les droits et les devoirs des époux';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'CULTURES NATIONALES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Présenter les pratiques culturelles en rapport avec la mort.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Adopter une attitude adéquate dans les représentations graphiques liées au dessin d''observation et d''imagination de la vie réelle et abstraite';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Adopter une attitude adéquate dans la transmission des messages par la musique et la danse';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ÉDUCATION ARTISTIQUE ET CULTURELLE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Réaliser la mise en scène d''un poème, un conte ou un récit pour transmettre des messages sur une scène';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Orthographier correctement un texte narratif intégrant des dialogues et un texte narratif intégrant l''expression des sentiments ou bien y corriger des erreurs volontairement insérées';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Répondre correctement à des questions sur un texte narratif intégrant des dialogues et/ou l''expression des sentiments';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'FRANÇAIS' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Produire à l''oral comme à l''écrit, une narration intégrant des dialogues et un texte narratif associé à l''expression des sentiments';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Produire des messages en langues nationales en employant correctement les phrases simples dans diverses situations de vie';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LANGUES NATIONALES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Produire des messages en langues nationales en employant correctement les phrases complexes dans diverses situations de vie';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LETTRES CLASSIQUES (LATIN)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Conjuguer au perfectum indicatif ; décliner les noms et adj. de la 1ère classe ; analyser les mots et traduire les phrases simples ; puis, rendre compte des valeurs culturelles antiques tirées ou non du texte latin';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION À LA CITOYENNETÉ ET À LA MORALE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Rechercher la bonne information et le bon usage des TIC';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GÉOGRAPHIE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Limiter les migrations';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTOIRE' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Protéger et renforcer l''identité africaine';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHÉMATIQUES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Résoudre des situations problèmes relatives aux prismes droits et à la sphère.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Résoudre, en utilisant la méthode scientifique, des situations - problèmes relatives à la gestion durable des ressources naturelles et à la réalisation d''un projet technique simple.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'SCIENCES' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Communiquer scientifiquement à l''oral ou à l''écrit sur la gestion durable des ressources naturelles et la réalisation d''un projet technique simple.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Identifier et utiliser la batterie de cuisine';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ÉCONOMIE SOCIALE ET FAMILIALE (ESF)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Confectionner un objet utilitaire à partir des fronces, des points d''assemblage, de broderie fantaisie et de finitions';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ÉDUCATION PHYSIQUE ET SPORTIVE (EPS)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Pratiquer les sports collectifs : Football, Basket-ball, Handball et Volley-ball (empêcher de marquer, récupérer le ballon, gêner la progression de l''adversaire, servir et réceptionner le ballon et bloquer le ballon)';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Utiliser les techniques de vente pour commercialiser les objets d''art';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Utiliser les techniques de vente pour commercialiser les légumes et les fruits';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'TRAVAIL MANUEL (TM)' AND c.`code_niveau` = '5 eme' AND t.`ordre` = 3 AND c.`libelle` = 'Utiliser les techniques de vente pour commercialiser les pondeuses et les œufs';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Se servir de ses connaissances en français pour se présenter, échanger sur sa famille nucléaire et la vie dans sa communauté.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Utiliser les ressources nécessaires du français pour échanger sur le cadre de vie familiale et l''hygiène et salubrité y afférentes.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Classify computers based on the characteristics of their components and identify their use';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Identify the role of computers in different domains and classify hardware and software components of a computer.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Use pencils, brushes, colours and gouaches, and adopt an appropriate position in relation to the paper or support';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Identify, write and use notes, note figures, stave and silences to talk about music';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Use gestures, mime, mimicry and grimaces when reciting poems, acting out fairy tales and performing lullabies at home or in public';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Read and tell oral African stories, and describe the positive and negative traits of characters';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'State, classify and explain moral lessons from oral African tales';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Use basic literary knowledge and skills to recall and explain information in a play';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to satisfy basic daily needs';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to ask for and give information, instructions and advice about family life, activities and relationships.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to communicate on health-related issues';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Use key concepts of Cameroon cultural diversity appropriately';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Present cultural practices and localize them in their various cultural zones';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Locate national languages in their various cultural zones';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Produce messages in national languages using vowels of the GACL in different life situations';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Promote integration into family and school life';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Adapt to cosmic influences';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTORY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Use historical knowledge';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'HISTORY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Discover cultural traits';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning and language to solve problem-situations relating to life and life forms';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning and language to solve problem-situations relating to crop cultivation and appropriate use of medicinal plants';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning and language to solve problem-situations relating to soil degradation';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning and language to solve problem-situations relating to hunting, fishing and harvesting';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: identifying and using common chemistry laboratory equipment, recognizing basic hazard signs, heating substances and appreciating the effect of heat, simple classification of substances into compounds and mixtures, separation of mixtures.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HOME ECONOMICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Practice healthy eating habits (in quality, quantity and frequency).';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Use mathematical reasoning and language to solve problem situations relating to numbers, fractions, and plane configurations';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to laboratory equipment and safety, and physical quantities';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to states of matter and inter-conversions, measurement of length, mass, volume, density and temperature and reading and use of information labels on household products.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Run a sprint and an endurance-sprint race';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Handle and throw shot put';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Perform a high jump';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Use materials, tools and techniques to draw a kiosk and other objects';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Use tools and equipment to prepare a nursery';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 1 AND c.`libelle` = 'Use materials to build a poultry and rear broilers';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Utiliser ses connaissances du français pour échanger sur la discipline en milieu scolaire, le sens du patriotisme et les sites touristiques de son milieu.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Utiliser le français pour marchander, acheter ou vendre un produit ou un service et échanger sur les métiers.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Use operating systems and application software to accomplish specific tasks.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Exhibit ethical and responsible use of the computer and adopt appropriate safety measures in a computing environment.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Explain the overall meaning of performance, list the periods in the history of art and the professions involved in the plastic arts';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Explain the overall meaning of performance, list the periods in the history of music and the corresponding professions';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Identify the different types of communication used to entertain an audience';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Use basic literary knowledge and skills to dramatize extracts/scenes of a play and bring out real-life elements';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Perform or dramatize simple African poetic forms';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Appreciate poetry at an elementary level';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to share personal experiences and engage in expressive or aesthetic discourse pertaining to work and leisure.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to communicate about the immediate social and physical environment and community.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Present cultural practices in relation to lifestyles in the domain of family and society';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Present cultural practices in relation to lifestyles in the domain of economy.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Produce messages in national languages using simple consonants of the GACL in different life situations';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Produce messages in national languages using complex consonants of the GACL in different life situations';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Prevent and resolve conflicts';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Protect the environment';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Adapt to climate change';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTORY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Discover cultural traits';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning and language to solve problem-situations relating to early pregnancies';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning and language to solve problem-situations relating to emerging infections, STIs and HIV/AIDS';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning and language to solve problem-situations relating to malnutrition and food poisoning';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Metals and non-metals, acids and bases in daily life, prepare indicators from plants and use them to classify substances in daily life as acids and bases, classifying air into active and inactive air and air pollution.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HOME ECONOMICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Use and care of a traditional kitchen and its equipment.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'HOME ECONOMICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Use and care of a modern kitchen and its equipment.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'HOME ECONOMICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Use and care of labour saving devices.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'HOME ECONOMICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Practice preventive measures against kitchen accidents and applying First Aid in case of any.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 5 WHERE m.`libelle` = 'HOME ECONOMICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Sort, reuse and recycle kitchen waste.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Use mathematical reasoning and language to solve problem situations relating to numbers and plane configurations';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to forms of energy and sources, energy conversions and conservation, energy, motion and forces.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to production of sound, perception of sound by ear and effects of loud sounds, measurement of body temperature and application, body posture and physical exercise.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Perform different gymnastic techniques on the floor (movement, flight, rotation and reversal).';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Play team sports: football, basketball, handball and volleyball (scoring goals, keeping the ball, standing out, positioning)';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Use drawing materials, tools and gouache to paint a kiosk and other objects';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Use tools and methods to produce compost';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 2 AND c.`libelle` = 'Use rearing equipment to install and maintain a broiler poultry';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Utiliser correctement les outils de TIC de base pour communiquer';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Create strategies to solve a given problem.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Implement simple programs using a block programming environment.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Apply appropriate attitudes to graphic representations in order to maintain good family, professional and social relations';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Use music theory to entertain an audience';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Tell stories, narrate or recite poems and convey messages on stage in public';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Use literary knowledge and skills to narrate and present simple stories, plays and poems';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Use literary knowledge and skills to do literary performances in drama';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to communicate effectively and with authority on multicultural practices';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Present cultural practices in relation to lifestyles in the domain of health';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Present cultural practices in relation to lifestyles in the domains of welfare and environment';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Produce messages in national languages using simple tones of the GACL in different life situations';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Produce messages in national languages using complex tones of the GACL in different life situations';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Promote and protect Human Rights';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Adapt to climatic disturbances';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Manage catastrophes';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTORY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Adapt to environments with multiple religion';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning and language to solve problem-situations relating to pollution';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Sources of water, purification of water for domestic use, effect of heat on the solubility of substances in water, preparation of different types of solutions.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HOME ECONOMICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Do hand mending, laundry and ironing';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Use mathematical reasoning and language to solve problem situations relating to numbers, decimals, plane configurations, solids in space and basic notions of organisation and management of data';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to ionising radiations and effects, global warming, greenhouse gases and sustainable management of the environment.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to maintenance and technical drawing.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Play team sports: Football, Basketball, Handball and Volleyball (prevent scoring, recover the ball, hinder the opponent''s progress, serve and receive the ball and block the ball)';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Maintain and market artistic objects';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Use compost in a garden or use techniques to sell compost';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 1' AND t.`ordre` = 3 AND c.`libelle` = 'Use marketing techniques to sell broilers';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Se servir du français pour échanger avec les membres de sa communauté sur la vie familiale, la vie scolaire et la localisation ou l''orientation dans l''espace compris entre la maison et l''école.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Se servir de ses connaissances en français pour tenir un échange basé sur les cadres de vie familiale, scolaire ou communautaire et les règles d''hygiène et salubrité à y observer';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Classify hardware and software components of a computer, create relationships between technology and application, and carry out basic maintenance';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Use appropriate application software or internet services to accomplish tasks';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Use primary colours to convey messages about preserve cultural heritage';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Identify the G, C and F keys and make stave diagrams using keys and bars';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Recite a poem, lullaby or litany';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Use literary skills and knowledge to recall, classify and perform traditional literary forms related to drama';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Identify, classify and discuss basic elements of poetry';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Identify, classify and discuss basic elements of prose';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to satisfy basic needs.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to describe and engage in community activities and concerns.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to gain access to and use public services.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Present cultural practices in relation to life styles in the domain of citizenship.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Present cultural practices in relation to life styles in the domain of media and communication.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Produce messages in national languages using the correct noun forms in different life situations';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Produce messages in national languages using noun determiners appropriately in different life situations';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Promotion of national integration : manifestations and hindrances';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Control population growth';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Protect the environment';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTORY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Promote national integration';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning and language to solve problem-situations relating to agriculture';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning and language to solve problem-situations relating to quality and quantity of plant yield';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning and language to solve problem-situations relating to food transformation';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning and language to solve problem-situations relating to food preparation';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: subatomic particles, simple model of an atom, calculating mass number and atomic number, writing symbols of the first twenty elements, writing formulae of compounds, classifying the first twenty elements into groups and periods.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HOME ECONOMICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Select a balance diet so as to prevent nutritional diseases.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Use mathematical reasoning and language to solve problem situations relating to numbers, fractions, plane configurations and basic notions of organisation.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to data collection, predicting and concluding, and application of measurements in calculating speed and density.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Use scientific reasoning and language to solve problem situations relating to changes of state and effect of temperature, thermal and electrical insulation, action of heat and electricity on materials';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Run a sprint and an endurance-sprint race';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Handle and throw shot put';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Perform a high jump';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Use materials, tools and techniques to draw and paint a landscape and plants';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Use agricultural tools to cultivate leafy and fruit vegetables';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 1 AND c.`libelle` = 'Use rearing equipment to grow layers for eggs';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Utiliser les ressources nécessaires du français pour échanger sur le voyage et la fête nationale.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Se servir du français pour acheter ou vendre un bien ou un service.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Represent data and apply conversion techniques to units.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Prescribe appropriate measures to protect data and user reputation, and evaluate the credibility of information.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Reproduce shapes representing various objects, to describe family, economic and environmental realities, read the notes and simple bars of music and sing songs for public performances, tell a story using gestures, mimes, facial expressions or grimaces';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Produce parts of a story or play through dramatisation, singing, mime and/or rewriting';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Identify, classify and discuss basic elements of prose and poetry';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to present, criticize and share opinions on current global issues on the media.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Produce messages in national languages in relation to life styles concerning birth.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Produce messages in national languages in relation to life styles concerning marriage.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Produce messages in national languages using the correct form of verbs in different life situations';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Produce messages in national languages using other verb phrase constituents appropriately in different life situations';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Promotion of national integration : areas of promotion';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Adopt healthy ecological behaviours';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTORY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Promote the spirit of leadership';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning and language to solve problem-situations relating to malnutrition and food poisoning';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning and language to solve problem-situations relating to hygiene, physical and social health';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning and language to solve problem-situations relating to harmful health practices and their denunciation.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 4 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning and language to solve problem-situations relating to emerging diseases, STIs/HIV/AIDS.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: writing word equations, writing balanced chemical equations, carrying out combustion reactions and writing equations, experiments of rusting and prevention of rusting, simple distillation and paper chromatography';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HOME ECONOMICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Use and take proper care of kitchen equipment to prevent kitchen accidents.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'HOME ECONOMICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Transform biodagradable kitchen waste into manure, some into decorative items and kitchen utensils (plastics and tins respectively).';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Use mathematical reasoning and language to solve problem situations relating to plane configurations, solids in space and basic notions of organisation';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to energy needs of human beings and renewable energy sources, electric circuits, light and its propagation and energy associated with motion.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to average blood pressure, muscle stress and uses of lenses to aid vision defects.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Perform different gymnastic techniques on the floor (movement, flight, rotation and reversal).';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Play team sports: football, basketball, handball and volleyball (scoring goals, keeping the ball, standing out, positioning)';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Maintain and conserve artistic objects';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Prepare the soil, plant and maintain leafy and fruit vegetable garden';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 2 AND c.`libelle` = 'Install and maintain layers for eggs production';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'FRENCH' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Utiliser convenablement un téléphone, un ordinateur, une télévision pour communiquer';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Break down a problem into simple solvable tasks and write algorithms.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'COMPUTER SCIENCES' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Implement simple programs using a block programming environment.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Apply an appropriate attitude to graphic representations linked to observational and imaginative drawing of real and abstract life.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Apply an appropriate attitude when conveying messages through music and dance';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'ART AND CULTURE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Stage a poem, tale or story to convey messages';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Use literary knowledge and skills to recall and explain meanings of stories and poems';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'LITERATURE IN ENGLISH' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Use literary knowledge and skills to play various roles of characters in a play or novel';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'ENGLISH LANGUAGE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Use English language skills (listening, speaking, reading, writing) and resources (grammar and vocabulary) to explore cultural issues and practices.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Produce messages in national languages in relation to life styles concerning spouses'' rights and obligations.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL CULTURE' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Produce messages in national languages in relation to life styles concerning death';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Produce messages in national languages using simple sentences in different life situations';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'NATIONAL LANGUAGES' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Produce messages in national languages using complex sentences in different life situations';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CITIZENSHIP EDUCATION' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Search for correct information';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'GEOGRAPHY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Limit migration/ plan settlement';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HISTORY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Protect and Re-enforce the African identity';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning and language to solve problem-situations relating to global warming and ozone layer depletion';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning and language to solve problem-situations relating to conservation of biodiversity';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'BIOLOGY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning and language to solve problem-situations relating to natural disasters/restoring the environment to its natural state';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'CHEMISTRY' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning and appropriate terminology to solve problem-situations relating to: Types of heat sources, classifying substances as conductors and non-conductors, classifying substances as electrolytes and non-electrolytes..';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'HOME ECONOMICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Maximize nutrient retention in food to prevent wastage while improving flavour and colour.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'HOME ECONOMICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Apply healthy eating habits in order to eradicate nutritional diseases';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'HOME ECONOMICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Produce embroidery items e.g. back race and apron.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MATHEMATICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Use mathematical reasoning and language to solve problem situations relating to numbers, solids in space and basic notions of organisation and management of data';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to ionising radiations and effects, global warming, greenhouse gases and sustainable management of the environment, and climate change.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'PHYSICS' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Use scientific reasoning and language to solve problem – situations relating to maintenance, technical drawing and repairs.';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'SPORTS AND PHYSICAL EDUCATION' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Play team sports: football, basketball, handball and volleyball (prevent scoring, recover the ball, hinder the opponent''s progress, serve and receive the ball and block the ball).';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 1 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Use sales techniques to commercialize artistic objects';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 2 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Use sales techniques to sell vegetables';

UPDATE `competence` c JOIN `matiere` m ON m.`id` = c.`id_matiere`
  JOIN `trimestre` t ON t.`id` = c.`id_trim`
  JOIN `annee_scolaire` a ON a.`id` = t.`id_annee` AND a.`active` = 1 SET c.`ordre` = 3 WHERE m.`libelle` = 'MANUAL LABOUR' AND c.`code_niveau` = 'FORM 2' AND t.`ordre` = 3 AND c.`libelle` = 'Use sales techniques to commercialize layers and eggs.';
