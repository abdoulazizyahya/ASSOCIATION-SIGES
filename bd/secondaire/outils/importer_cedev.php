<?php
// =====================================================================
//  bd/secondaire/outils/importer_cedev.php  (outil d'administration, CLI)
//  Enseignement ISLAMIQUE (secondaire professionnel), 12/12/2026.
//  Reprend l'ancienne application de notes du CEDEV (Centre Éducatif pour
//  le Développement, Ngaoundéré — base « cedev_AAAA_AAAA », schéma
//  code_classe / mat_elv / composer_sequence).
//
//  1. Références de l'enseignement islamique (réutilisables par toute école
//     islamique) : niveaux (Mise à niveau, 1ère à 10ème année), groupes
//     (matières de base, du second groupe, d'ordre général), matières
//     arabe / français et modèle « Matières par niveau » (coefficients).
//       php importer_cedev.php <base_source> --seed
//     → écrit bd/assoc/seed_ref_ecole_islamique.sql, chargé à la création
//       d'une école « Islamique » (charger_seed_ref_ecole_secondaire()).
//
//  2. Données propres au CEDEV, pour une école SIGES déjà créée en
//     « Islamique » (Association → Nouvel établissement) : identité,
//     classes et leurs matières, enseignants et affectations (année en
//     cours), élèves et inscriptions (2025-2026 de la base, 2026-2027 du
//     fichier de rapprochement CSV), notes 2025-2026.
//       php importer_cedev.php <base_source> <fichier.csv> <sortie.sql>
//     → écrit un script SQL rejouable (ne crée que ce qui manque), à
//       exécuter dans la base de l'école (phpMyAdmin, ou ci-dessous).
//       php importer_cedev.php --appliquer <sortie.sql> <CODE_ECOLE>
//     → l'exécute en local sur la base de l'école <CODE_ECOLE> (sauvegarde
//       avant), dans une transaction.
//  Le script SQL contient des données personnelles d'élèves : à garder hors
//  du dépôt (ex. à côté de la base source).
// =====================================================================
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("Outil en ligne de commande uniquement.\n"); }
require_once __DIR__ . '/../../../config/config.php';

$racine = realpath(__DIR__ . '/../../..') . '/';
$q = fn($v) => $v === null ? 'NULL' : "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], (string) $v) . "'";

// ── Application d'un script généré ─────────────────────────────────────
if (($argv[1] ?? '') === '--appliquer') {
    require_once $racine . 'noyau/connexion_assoc.php';
    [$fichier, $code] = [$argv[2] ?? '', strtoupper($argv[3] ?? '')];
    $sql = @file_get_contents($fichier);
    if ($sql === false || $code === '') exit("Usage : php importer_cedev.php --appliquer <sortie.sql> <CODE_ECOLE>\n");
    $e = assoc_one("SELECT * FROM etablissement WHERE code=?", [$code]);
    if (!$e) exit("École « $code » absente de l'annuaire.\n");
    $r = avec_ecole((int) $e['id'], function (mysqli $l) use ($sql) {
        $o = mysqli_fetch_row(mysqli_query($l, "SELECT ordre_enseignement FROM etablissement LIMIT 1"))[0] ?? '';
        if ($o !== 'islamique') return "L'école n'est pas en enseignement islamique (ordre « $o ») : rien n'est fait.";
        mysqli_begin_transaction($l);
        try { migration_executer($l, $sql); mysqli_commit($l); }
        catch (\Throwable $ex) { mysqli_rollback($l); return 'ERREUR, rien n\'est appliqué : ' . $ex->getMessage(); }
        $n = fn($t) => (int) mysqli_fetch_row(mysqli_query($l, "SELECT COUNT(*) FROM `$t`"))[0];
        return sprintf("Appliqué : %d classes, %d matières de classe, %d enseignants, %d affectations, %d élèves, %d inscriptions, %d notes.",
                       $n('classe'), $n('discipline'), $n('enseignant'), $n('dispenser'), $n('eleve'), $n('inscription'), $n('note'));
    });
    exit($r . "\n");
}

$base = $argv[1] ?? '';
if (!preg_match('/^[A-Za-z0-9_]+$/', $base)) exit("Usage : voir l'en-tête de " . basename(__FILE__) . "\n");
$pdo = new PDO('mysql:host=' . DB_HOST . ";dbname=$base;charset=utf8mb4", DB_USER, DB_PASS,
               [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

// ── Nettoyage des textes de l'ancienne base ────────────────────────────
// Entités HTML (« Mati&egrave;res ») et UTF-8 enregistré en latin1
// (« 1 &Atilde;&uml;re ann&Atilde;&copy;e » = « 1ère année »).
function txt(?string $s): ?string {
    if ($s === null) return null;
    $s = html_entity_decode(html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (preg_match('/[ÃÂ]/u', $s)) {
        $t = mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        if (mb_check_encoding($t, 'UTF-8')) $s = $t;
    }
    $s = str_replace(["\u{00B4}", "\u{2019}"], "'", $s);
    $s = trim(preg_replace('/\s+/u', ' ', $s));
    return in_array($s, ['', '.', '..', '//', 'n', 'M'], true) ? null : $s;
}
function libelle_matiere(string $s): string {
    $s = txt($s) ?? '';
    $s = preg_replace('#\s*/\s*#u', ' / ', $s);
    $s = strtr($s, ['(b / ' => '(b) / ', 'Traduction profhétique' => 'Tradition prophétique', "d'Eseignement" => "d'Enseignement", 'Interprétation de coran' => 'Interprétation du Coran']);
    return mb_substr($s, 0, 120);
}
function libelle_classe(string $s): string {
    return preg_replace('/^(\d+) (ère|ème)/u', '$1$2', txt($s) ?? '');
}
// Niveau SIGES d'un niveau CEDEV (« 1ère année », « Mise à niveau »).
function niveau_cedev(string $intitule): array {
    $t = txt($intitule) ?? '';
    if (preg_match('/^(\d+)\s*(ère|ème)/u', $t, $m)) {
        $n = (int) $m[1];
        return ['code' => $n . ($n === 1 ? 'ERE' : 'EME') . ' ANNEE', 'lib' => $n . ($n === 1 ? 'ère' : 'ème') . ' année', 'ordre' => (string) $n];
    }
    return ['code' => 'MISE A NIVEAU', 'lib' => 'Mise à niveau', 'ordre' => '0'];
}
const GROUPES = [   // id CEDEV → [libellé, libellé anglais, ordre, libellé arabe]
    1 => ['Matières de base', 'Core subjects', 1, 'المواد الأساسية'],
    2 => ['Matières du second groupe', 'Second group subjects', 2, 'مواد المجموعة الثانية'],
    3 => ["Matières d'ordre général", 'General subjects', 3, 'المواد العامة'],
];
// Intitulés ARABES des matières (bulletin en arabe, 12/12/2026), d'après
// leur translittération (« Hifzou » → الحفظ) ou leur nom français.
const MATIERES_AR = [
    'Hifzou / Mémorisation' => 'الحفظ',
    'Tadjwid / Modulation' => 'التجويد',
    'Hadith / Tradition prophétique' => 'الحديث',
    'Tawhid / Théologie' => 'التوحيد',
    'Fiqhou / Jurisprudence' => 'الفقه',
    'Siira / Histoire' => 'السيرة',
    'Aadab / Adab Noussous(E.M et L.P)' => 'الأدب والنصوص',
    'Louga / Sarf (Langue et Conjugaison)' => 'اللغة والصرف',
    'Mouhâdassa / Langage' => 'المحادثة',
    'Nah wou (A & F) / Grammaire (A & F)' => 'النحو (A & F)',
    'Français' => 'اللغة الفرنسية',
    'Anglais' => 'اللغة الإنجليزية',
    'Informatique' => 'الإعلام الآلي',
    'E.C.M.' => 'التربية المدنية',
    'Nachâtat / Activités Sociales' => 'النشاطات',
    'T.M / E.M' => 'الأشغال اليدوية',
    'Imlâ / Dictée' => 'الإملاء',
    'Khattou / Ecriture' => 'الخط',
    'Quirâa (a) / Lecture (a)' => 'القراءة (أ)',
    'Quirâa (b) / Lecture (b)' => 'القراءة (ب)',
    'Nah wou / Grammaire' => 'النحو',
    'Sarf / Conjugaison' => 'الصرف',
    'Incha / Rédaction' => 'الإنشاء',
    'Géographie' => 'الجغرافيا',
    'Mathématiques' => 'الرياضيات',
    'Traduction' => 'الترجمة',
    'Tafsir / Interprétation du Coran' => 'التفسير',
    'Quirâa / Lecture' => 'القراءة',
    'Louga / Langue' => 'اللغة',
    'Aadâb / Education' => 'الآداب',
    'Nahwou(A) et (B) / Grammaire' => 'النحو (أ) و(ب)',
    'Taarih / Histoire' => 'التاريخ',
    'Hissab / Calcul' => 'الحساب',
    'Moutâlâa / Lecture expliquée' => 'المطالعة',
    'Taabir / Vocabulaire' => 'التعبير',
    'Tilawa / Coran' => 'التلاوة',
    'Balagua / Rhetorique' => 'البلاغة',
    'Tarbiyatoul Awlaad / Edu.de base' => 'تربية الأولاد',
    'Hitaba / Sermon' => 'الخطابة',
    "Touroukoul Tadriss / Méthodes d'Enseignement" => 'طرق التدريس',
    'Moustalahoul Hadith / Termes prophétiques' => 'مصطلح الحديث',
    'Ousouloul Fiqhou / Sources de jurisprud.' => 'أصول الفقه',
    'Histoire' => 'التاريخ',
    "Ousouloul Tafsir / Sources d'interpr. coran" => 'أصول التفسير',
    'Hadaara / Civilisation' => 'الحضارة',
    'Daawa / Prêche' => 'الدعوة',
    'Imama' => 'الإمامة',
    'Ousouloul Hadith / Source de la prophetie' => 'أصول الحديث',
    'Khataba / Sermon & Tarbia / Education de B' => 'الخطابة والتربية',
    'Manahidj bahas / Curricula de recherche' => 'مناهج البحث',
    'Taarih Adab / Histoire de la littérature' => 'تاريخ الأدب',
    'Imama & Tarbia / Education de B' => 'الإمامة والتربية',
    "Faraaib / L'héritage" => 'الفرائض',
    'Tr Adab / Histoire Lit' => 'تاريخ الأدب',
    'Khataba / sermon' => 'الخطابة',
    'Hadaara (Civ) / Tarbiya (Edu)' => 'الحضارة والتربية',
    'Firaques' => 'الفرق',
];
const CYCLE = '1er Cycle';

$niveaux = [];
foreach ($pdo->query("SELECT * FROM niveau ORDER BY id_niveau") as $n) $niveaux[(int) $n['id_niveau']] = niveau_cedev($n['intitule_niveau']);
uasort($niveaux, fn($a, $b) => (int) $a['ordre'] <=> (int) $b['ordre']);
$matieres = [];
foreach ($pdo->query("SELECT * FROM matiere ORDER BY id_mat") as $m) $matieres[(int) $m['id_mat']] = libelle_matiere($m['intitule_mat']);
$classes = $pdo->query("SELECT * FROM classe ORDER BY code_classe")->fetchAll();
$disc = [];   // code_classe → liste [id_mat, coef, id_groupe] dans l'ordre du bulletin
foreach ($pdo->query("SELECT * FROM discipline WHERE id_groupe IS NOT NULL ORDER BY code_classe, id_groupe, id_mat") as $d) {
    $disc[(int) $d['code_classe']][] = [(int) $d['id_mat'], max(1, (int) $d['coef']), (int) $d['id_groupe']];
}
$sql_groupe = fn(int $g) => "(SELECT MIN(`id_groupe_comp`) FROM `groupe` WHERE `libelle_groupe_comp` = " . $q(GROUPES[$g][0]) . " AND `id_section` = 'Fr')";
$sql_matiere = fn(int $m) => "(SELECT MIN(`id`) FROM `matiere` WHERE `libelle` = " . $q($matieres[$m]) . " AND `libelle_section` = 'Fr')";

// ── 1. Références (seed) ───────────────────────────────────────────────
if (($argv[2] ?? '') === '--seed') {
    $s = "-- bd/assoc/seed_ref_ecole_islamique.sql\n"
       . "-- Références pédagogiques de l'ENSEIGNEMENT ISLAMIQUE (secondaire professionnel) :\n"
       . "-- section Fr, niveaux Mise à niveau et 1ère à 10ème année, trois groupes de matières,\n"
       . "-- matières arabe / français et modèle « Matières par niveau » (coefficients, ordre du\n"
       . "-- bulletin) — repris du CEDEV (Centre Éducatif pour le Développement, Ngaoundéré).\n"
       . "-- Bulletins regroupés par groupe. Chargé par charger_seed_ref_ecole_secondaire() (école\n"
       . "-- islamique) et ecole_changer_ordre_langue(). Aucun identifiant fixe : rejouable, ne\n"
       . "-- crée que ce qui manque, ne modifie rien d'existant.\n"
       . "-- GÉNÉRÉ par bd/secondaire/outils/importer_cedev.php <base> --seed — ne pas éditer.\n\n"
       . "CREATE TABLE IF NOT EXISTS `discipline_niveau` (\n"
       . "  `code_niveau` varchar(25) NOT NULL, `id_serie` int unsigned NOT NULL DEFAULT 0, `id_filiere` varchar(30) NOT NULL DEFAULT '',\n"
       . "  `libelle_section` varchar(50) NOT NULL DEFAULT 'Fr', `id_mat` int unsigned NOT NULL, `id_groupe` int NOT NULL,\n"
       . "  `coef` int NOT NULL DEFAULT 1, `ordre` int NOT NULL DEFAULT 1,\n"
       . "  PRIMARY KEY (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`), KEY `idx_discniv_mat` (`id_mat`)\n"
       . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n"
       . "CREATE TABLE IF NOT EXISTS `bulletin_regroupement` (\n"
       . "  `id_cycle` varchar(50) NOT NULL, `mode` varchar(20) NOT NULL DEFAULT 'groupe', PRIMARY KEY (`id_cycle`)\n"
       . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n"
       . "INSERT IGNORE INTO `section_classe` (`libelle_section`) VALUES ('Fr');\n\n"
       . "INSERT IGNORE INTO `niveau` (`code_niveau`, `libelle_niv`, `id_cycle`, `ordre_niveau`) VALUES\n"
       . implode(",\n", array_map(fn($n) => "({$q($n['code'])}, {$q($n['lib'])}, {$q(CYCLE)}, {$q($n['ordre'])})", array_values($niveaux))) . ";\n\n";
    foreach (GROUPES as [$lib, $en, $ordre, $ar]) {
        $s .= "INSERT INTO `groupe` (`libelle_groupe_comp`, `libelle_en`, `libelle_ar`, `id_section`, `ordre`) SELECT {$q($lib)}, {$q($en)}, {$q($ar)}, 'Fr', $ordre FROM DUAL\n"
            . "  WHERE NOT EXISTS (SELECT 1 FROM `groupe` WHERE `libelle_groupe_comp` = {$q($lib)} AND `id_section` = 'Fr');\n";
    }
    $s .= "\n";
    $rang = 0;
    foreach ($matieres as $lib) {
        $s .= "INSERT INTO `matiere` (`code`, `libelle`, `libelle_en`, `libelle_ar`, `libelle_section`, `ordre`, `actif`) SELECT NULL, {$q($lib)}, NULL, {$q(MATIERES_AR[$lib] ?? null)}, 'Fr', " . min(127, ++$rang) . ", 1 FROM DUAL\n"
            . "  WHERE NOT EXISTS (SELECT 1 FROM `matiere` WHERE `libelle` = {$q($lib)} AND `libelle_section` = 'Fr');\n";
    }
    // Modèle par niveau : la classe la plus complète de chaque niveau.
    $s .= "\n";
    $nb_modele = 0;
    foreach ($niveaux as $id_niv => $n) {
        $cl = array_filter($classes, fn($c) => (int) $c['id_niveau'] === $id_niv && !empty($disc[(int) $c['code_classe']]));
        usort($cl, fn($a, $b) => count($disc[(int) $b['code_classe']]) <=> count($disc[(int) $a['code_classe']]));
        if (!$cl) continue;
        foreach ($disc[(int) $cl[0]['code_classe']] as $i => [$m, $coef, $g]) {
            $s .= "INSERT IGNORE INTO `discipline_niveau` (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`, `id_groupe`, `coef`, `ordre`)\n"
                . "  SELECT {$q($n['code'])}, 0, '', 'Fr', {$sql_matiere($m)}, {$sql_groupe($g)}, $coef, " . ($i + 1) . " FROM DUAL WHERE {$sql_matiere($m)} IS NOT NULL AND {$sql_groupe($g)} IS NOT NULL;\n";
            $nb_modele++;
        }
    }
    $s .= "\n-- Bulletins regroupés par groupe (matières de base, second groupe, ordre général).\n"
        . "INSERT IGNORE INTO `bulletin_regroupement` (`id_cycle`, `mode`) VALUES (" . $q(CYCLE) . ", 'groupe');\n";
    file_put_contents($racine . 'bd/assoc/seed_ref_ecole_islamique.sql', $s);
    exit(sprintf("bd/assoc/seed_ref_ecole_islamique.sql : %d niveaux, %d groupes, %d matières, %d lignes de modèle par niveau.\n",
                 count($niveaux), count(GROUPES), count($matieres), $nb_modele));
}

// ── 2. Données du CEDEV ────────────────────────────────────────────────
[$csv, $sortie] = [$argv[2] ?? '', $argv[3] ?? ''];
if (!is_file($csv) || $sortie === '') exit("Usage : php importer_cedev.php <base_source> <fichier.csv> <sortie.sql>\n");
$annee_src = (string) $pdo->query("SELECT MAX(val_annee) FROM annee_scolaire")->fetchColumn();   // « 2025/2026 »
$annee_old = str_replace('/', '-', $annee_src);                                                 // « 2025-2026 »
[$a1] = explode('-', $annee_old);
$annee_new = ((int) $a1 + 1) . '-' . ((int) $a1 + 2);                                          // « 2026-2027 »

$cls = [];   // code_classe → [designation, code_niveau, sexe (M/F/null)]
foreach ($classes as $c) {
    $d = libelle_classe($c['intitule_classe']);
    $h = (bool) preg_match('/homme/iu', $d); $f = (bool) preg_match('/femme/iu', $d);
    $cls[(int) $c['code_classe']] = [$d, $niveaux[(int) $c['id_niveau']]['code'], $h && !$f ? 'M' : ($f && !$h ? 'F' : null), (int) $niveaux[(int) $c['id_niveau']]['ordre']];
}
$tri_cl = array_keys($cls);
usort($tri_cl, fn($a, $b) => [$cls[$a][3], $cls[$a][0]] <=> [$cls[$b][3], $cls[$b][0]]);

// Enseignants : ceux qui ont une affectation, et les personnes seules
// (« Hassan/Ishaga », « IMAM/BOBBO M » = binômes, écartés) ; doublons fusionnés.
$aff = $pdo->query("SELECT * FROM dispenser")->fetchAll();
$avec_aff = array_count_values(array_map(fn($a) => (int) $a['matricule_ens'], $aff));
$ens = []; $ens_cle = []; $ecartes = [];
$rows = $pdo->query("SELECT * FROM enseignant")->fetchAll();
usort($rows, fn($a, $b) => ($avec_aff[(int) $b['matricule_ens']] ?? 0) <=> ($avec_aff[(int) $a['matricule_ens']] ?? 0));
foreach ($rows as $e) {
    $nom = txt($e['nom_ens']); $pre = txt($e['prenom_ens']);
    $id = (int) $e['matricule_ens'];
    $cle = mb_strtoupper(trim("$nom $pre"));
    if (empty($avec_aff[$id]) && str_contains((string) $nom . (string) $pre, '/')) { $ecartes[] = trim("$nom $pre") . ' (binôme)'; continue; }
    if (isset($ens_cle[$cle])) { $ens_cle[$cle][] = $id; $ecartes[] = trim("$nom $pre") . ' (doublon)'; continue; }
    $ens_cle[$cle] = [$id];
    $civ = txt($e['civilite_ens']);
    $ens[$id] = ['nom' => mb_strtoupper($nom ?? ''), 'prenom' => $pre !== null ? mb_strtoupper($pre) : null,
                 'civ' => $civ === null ? null : (str_starts_with($civ, 'Mme') ? 'Mme' : 'M.'), 'sexe' => $civ !== null && str_starts_with($civ, 'Mme') ? 'F' : 'M',
                 'tel' => txt($e['tel_ens']), 'naiss' => preg_match('/^\d{4}-\d\d-\d\d$/', (string) $e['date_ens']) ? $e['date_ens'] : null,
                 'lieu' => txt($e['lieu_ens']), 'qualite' => txt($e['fonction'])];
}
$alias = [];   // matricule CEDEV → matricule retenu (doublons)
foreach ($ens_cle as $ids) foreach ($ids as $i) $alias[$i] = $ids[0];

// Élèves : base CEDEV + nouveaux du fichier 2026-2027.
$eleves = [];
foreach ($pdo->query("SELECT * FROM eleve") as $e) {
    $mat = trim((string) $e['mat_elv']); $nom = txt($e['nom_elv']);
    if ($mat === '' || $mat === '0' || $nom === null || mb_strlen($nom) < 2) continue;
    $eleves[$mat] = ['nom' => mb_strtoupper($nom), 'prenom' => ($p = txt($e['prenom_elv'])) !== null ? mb_strtoupper($p) : null,
                     'sexe' => stripos((string) $e['sexe_elv'], 'f') === 0 ? 'F' : 'M', 'sexe_connu' => trim((string) $e['sexe_elv']) !== ''];
}
$prenoms = [];   // premier prénom → nombre d'élèves F / M (sexe connu)
foreach ($eleves as $e) if ($e['sexe_connu']) { $p1 = strtok($e['nom'], ' '); $prenoms[$p1][$e['sexe']] = ($prenoms[$p1][$e['sexe']] ?? 0) + 1; }
$ins_old = [];
foreach ($pdo->query("SELECT * FROM inscrire WHERE val_annee = " . $pdo->quote($annee_src)) as $i) {
    if (isset($eleves[$i['mat_elv']], $cls[(int) $i['code_classe']])) $ins_old[$i['mat_elv']] = (int) $i['code_classe'];
}
$ins_new = []; $a_verifier = []; $sexe_inconnu = [];
$fh = fopen($csv, 'r');
$ent = fgetcsv($fh, 0, ';', '"', '');
$ent[0] = trim(preg_replace('/^\xEF\xBB\xBF/', '', $ent[0]), '"');   // BOM : le guillemet n'est alors pas reconnu
while (($r = fgetcsv($fh, 0, ';', '"', '')) !== false) {
    if (count($r) < count($ent)) continue;
    $r = array_combine($ent, $r);
    $cl = (int) $r['classe']; $mat = trim($r['mat']);
    if (!isset($cls[$cl]) || $mat === '') continue;
    if (!isset($eleves[$mat])) {
        // Classe non mixte : son sexe ; sinon celui des autres élèves de même
        // premier prénom (au moins 2, aux trois quarts), sinon inconnu (M).
        $sexe = $cls[$cl][2];
        if ($sexe === null) {
            $p1 = strtok(mb_strtoupper(txt($r['nom']) ?? ''), ' ');
            [$nf, $nm] = [$prenoms[$p1]['F'] ?? 0, $prenoms[$p1]['M'] ?? 0];
            if ($nf + $nm >= 2 && max($nf, $nm) >= 0.75 * ($nf + $nm)) $sexe = $nf > $nm ? 'F' : 'M';
        }
        if ($sexe === null) $sexe_inconnu[] = trim($r['nom']) . " ($mat, {$cls[$cl][0]})";
        $eleves[$mat] = ['nom' => mb_strtoupper(txt($r['nom']) ?? ''), 'prenom' => null, 'sexe' => $sexe ?? 'M', 'sexe_connu' => $sexe !== null];
    }
    $old = $ins_old[$mat] ?? null;
    $statut = $r['statut'] === 'nouveau' ? 'Nouveau' : ($old !== null && $cls[$old][1] === $cls[$cl][1] ? 'Redoublant' : 'Ancien');
    $ins_new[$mat] = [$cl, $statut];
    if (trim($r['remarque']) !== '') $a_verifier[] = trim($r['nom']) . " ($mat) : " . trim($r['remarque']);
}
fclose($fh);
$notes = $pdo->query("SELECT c.mat_elv, s.id_seq, c.id_mat, c.note FROM composer_sequence c JOIN sequence s ON s.id_seq = c.id_seq WHERE c.note IS NOT NULL")->fetchAll();

// ── Script SQL ─────────────────────────────────────────────────────────
$e0 = $pdo->query("SELECT * FROM etablissement LIMIT 1")->fetch() ?: [];
$o = "-- Reprise du CEDEV (Centre Éducatif pour le Développement) dans SIGES, enseignement islamique.\n"
   . "-- GÉNÉRÉ le " . date('d/m/Y H:i') . " par bd/secondaire/outils/importer_cedev.php depuis la base « $base » et\n"
   . "-- « " . basename($csv) . " ». À exécuter dans la base de l'école (créée en « Islamique »). Rejouable :\n"
   . "-- ne crée que ce qui manque. CONTIENT DES DONNÉES PERSONNELLES D'ÉLÈVES — hors dépôt.\n\n"
   . "SET @ok = (SELECT COUNT(*) FROM `etablissement` WHERE `ordre_enseignement` = 'islamique');\n\n";

$o .= "-- ── Identité de l'établissement (champs vides seulement) ──\n"
   . "UPDATE `etablissement` SET\n"
   . "  `nom_en` = COALESCE(NULLIF(`nom_en`, ''), {$q(txt($e0['nom_etab_anglais'] ?? null))}),\n"
   . "  `boite_postale` = COALESCE(NULLIF(`boite_postale`, ''), {$q(txt((string) ($e0['boite_postal'] ?? '')))}),\n"
   . "  `ville` = COALESCE(NULLIF(`ville`, ''), {$q(txt($e0['ville_etab'] ?? null))}),\n"
   . "  `telephone` = COALESCE(NULLIF(`telephone`, ''), {$q(txt($e0['tel_etab'] ?? null))}),\n"
   . "  `email` = COALESCE(NULLIF(`email`, ''), {$q(txt($e0['email_etab'] ?? null))})\n"
   . "WHERE @ok > 0;\n\n";

$o .= "-- ── Années : $annee_old (historique des notes) et $annee_new, 3 trimestres et 6 séquences ──\n";
foreach ([$annee_old, $annee_new] as $an) {
    $o .= "INSERT INTO `annee_scolaire` (`libelle`, `active`) SELECT {$q($an)}, 0 FROM DUAL WHERE @ok > 0 AND NOT EXISTS (SELECT 1 FROM `annee_scolaire` WHERE `libelle` = {$q($an)});\n"
        . "SET @an = (SELECT `id` FROM `annee_scolaire` WHERE `libelle` = {$q($an)});\n";
    for ($t = 1; $t <= 3; $t++) {
        $o .= "INSERT INTO `trimestre` (`libelle`, `ordre`, `id_annee`, `active`) SELECT 'Trimestre $t', $t, @an, 0 FROM DUAL WHERE @an IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `trimestre` WHERE `id_annee` = @an AND `ordre` = $t);\n";
        foreach ([2 * $t - 1, 2 * $t] as $sq) {
            $o .= "INSERT INTO `sequence` (`libelle`, `ordre`, `active`, `id_trim`) SELECT 'Séquence $sq', $sq, 0, t.`id` FROM `trimestre` t WHERE t.`id_annee` = @an AND t.`ordre` = $t\n"
                . "  AND NOT EXISTS (SELECT 1 FROM `sequence` s JOIN `trimestre` t2 ON t2.`id` = s.`id_trim` WHERE t2.`id_annee` = @an AND s.`ordre` = $sq);\n";
        }
    }
}
$o .= "-- $annee_new année active si aucune autre n'est plus récente (1re séquence active).\n"
    . "SET @an = (SELECT `id` FROM `annee_scolaire` WHERE `libelle` = {$q($annee_new)});\n"
    . "SET @plus_recente = (SELECT COUNT(*) FROM `annee_scolaire` WHERE `libelle` > {$q($annee_new)});\n"
    . "UPDATE `annee_scolaire` SET `active` = (`id` = @an) WHERE @ok > 0 AND @plus_recente = 0 AND NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `annee_scolaire` WHERE `id` = @an AND `active` = 1) x);\n"
    . "UPDATE `trimestre` SET `active` = (`ordre` = 1) WHERE `id_annee` = @an AND NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `trimestre` WHERE `id_annee` = @an AND `active` = 1) x);\n"
    . "UPDATE `sequence` s JOIN `trimestre` t ON t.`id` = s.`id_trim` SET s.`active` = (s.`ordre` = 1)\n"
    . "  WHERE t.`id_annee` = @an AND NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `sequence` s2 JOIN `trimestre` t2 ON t2.`id` = s2.`id_trim` WHERE t2.`id_annee` = @an AND s2.`active` = 1) x);\n\n";

$o .= "-- ── Classes ──\n";
foreach ($tri_cl as $rang => $c) {
    [$d, $niv] = $cls[$c];
    $o .= "INSERT INTO `classe` (`designation`, `effectif_max`, `ordre`, `archivee`, `code_niveau`, `libelle_section`) SELECT {$q($d)}, 70, " . ($rang + 1) . ", 0, {$q($niv)}, 'Fr' FROM DUAL\n"
        . "  WHERE @ok > 0 AND NOT EXISTS (SELECT 1 FROM `classe` WHERE `designation` = {$q($d)});\n";
}
$sql_classe = fn(int $c) => "(SELECT MIN(`id`) FROM `classe` WHERE `designation` = " . $q($cls[$c][0]) . ")";

$o .= "\n-- ── Matières des classes (coefficient, groupe, ordre du bulletin) ──\n";
foreach ($tri_cl as $c) {
    foreach ($disc[$c] ?? [] as $i => [$m, $coef, $g]) {
        $o .= "INSERT IGNORE INTO `discipline` (`id_mat`, `IDClasses`, `id_groupe`, `coef`, `ordre`) SELECT {$sql_matiere($m)}, {$sql_classe($c)}, {$sql_groupe($g)}, $coef, " . ($i + 1) . " FROM DUAL\n"
            . "  WHERE @ok > 0 AND {$sql_matiere($m)} IS NOT NULL AND {$sql_classe($c)} IS NOT NULL AND {$sql_groupe($g)} IS NOT NULL\n"
            . "  AND NOT EXISTS (SELECT 1 FROM `discipline` WHERE `IDClasses` = {$sql_classe($c)} AND `id_mat` = {$sql_matiere($m)});\n";
    }
}

$o .= "\n-- ── Enseignants ──\n";
$cle_ens = fn(array $e) => "UPPER(TRIM(CONCAT(`nom_ens`, ' ', IFNULL(`prenom_ens`, '')))) = " . $q(mb_strtoupper(trim($e['nom'] . ' ' . ($e['prenom'] ?? ''))));
foreach ($ens as $e) {
    $o .= "INSERT INTO `enseignant` (`nom_ens`, `prenom_ens`, `civilite_ens`, `sexe_ens`, `tel_ens`, `date_naiss`, `lieu_naiss`, `qualite`, `id_fonction`)\n"
        . "  SELECT {$q($e['nom'])}, {$q($e['prenom'])}, {$q($e['civ'])}, {$q($e['sexe'])}, {$q($e['tel'])}, {$q($e['naiss'])}, {$q($e['lieu'])}, {$q($e['qualite'])}, 'Enseignant' FROM DUAL\n"
        . "  WHERE @ok > 0 AND NOT EXISTS (SELECT 1 FROM `enseignant` WHERE {$cle_ens($e)});\n";
}
$o .= "\n-- ── Affectations $annee_src reportées sur $annee_new ──\n";
$vu = [];
foreach ($aff as $a) {
    $id = $alias[(int) $a['matricule_ens']] ?? null; $c = (int) $a['id_classe']; $m = (int) $a['id_mat'];
    if ($id === null || !isset($ens[$id], $cls[$c], $matieres[$m]) || isset($vu["$c-$m"])) continue;
    $vu["$c-$m"] = true;
    $sel = "SELECT (SELECT MIN(`matricule_ens`) FROM `enseignant` WHERE {$cle_ens($ens[$id])}), {$sql_classe($c)}, {$sql_matiere($m)}, {$q($annee_new)}";
    $cond = "WHERE @ok > 0 AND {$sql_classe($c)} IS NOT NULL AND {$sql_matiere($m)} IS NOT NULL";
    $o .= "INSERT INTO `dispenser` (`matricule_ens`, `IDClasses`, `id_mat`, `val_annee`) $sel FROM DUAL $cond\n"
        . "  AND NOT EXISTS (SELECT 1 FROM `dispenser` WHERE `IDClasses` = {$sql_classe($c)} AND `id_mat` = {$sql_matiere($m)} AND `val_annee` = {$q($annee_new)});\n"
        . "INSERT INTO `dispenser_periode` (`matricule_ens`, `IDClasses`, `id_mat`, `val_annee`, `trim_debut`) $sel, 1 FROM DUAL $cond\n"
        . "  AND NOT EXISTS (SELECT 1 FROM `dispenser_periode` WHERE `IDClasses` = {$sql_classe($c)} AND `id_mat` = {$sql_matiere($m)} AND `val_annee` = {$q($annee_new)});\n";
}

$o .= "\n-- ── Élèves (table temporaire, puis élèves et inscriptions) ──\n"
    . "DROP TEMPORARY TABLE IF EXISTS `tmp_el`;\n"
    . "CREATE TEMPORARY TABLE `tmp_el` (`mat` varchar(30) NOT NULL PRIMARY KEY, `nom` varchar(100) NOT NULL, `prenom` varchar(100) NULL, `sexe` char(1) NOT NULL,\n"
    . "  `cl_old` varchar(80) NULL, `cl_new` varchar(80) NULL, `statut_new` varchar(30) NULL) ENGINE=MEMORY DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n";
$lignes = [];
foreach ($eleves as $mat => $e) {
    $old = $ins_old[$mat] ?? null; [$new, $st] = $ins_new[$mat] ?? [null, null];
    if ($old === null && $new === null) continue;   // ni 2025-2026 ni 2026-2027
    $lignes[] = "({$q($mat)}, {$q(mb_substr($e['nom'], 0, 100))}, {$q($e['prenom'])}, '{$e['sexe']}', " . $q($old !== null ? $cls[$old][0] : null) . ", " . $q($new !== null ? $cls[$new][0] : null) . ", {$q($st)})";
}
foreach (array_chunk($lignes, 200) as $ch) $o .= "INSERT INTO `tmp_el` VALUES\n" . implode(",\n", $ch) . ";\n";
$U = 'COLLATE utf8mb4_unicode_ci';
$o .= "INSERT INTO `eleve` (`matricule`, `nom`, `prenom`, `sexe`, `statut`) SELECT t.`mat`, t.`nom`, t.`prenom`, t.`sexe`, 'actif' FROM `tmp_el` t\n"
    . "  WHERE @ok > 0 AND NOT EXISTS (SELECT 1 FROM `eleve` e WHERE CONVERT(e.`matricule` USING utf8mb4) $U = t.`mat`);\n";
foreach ([[$annee_old, 'cl_old', "'Ancien'"], [$annee_new, 'cl_new', 't.`statut_new`']] as [$an, $col, $statut]) {
    $o .= "INSERT INTO `inscription` (`id_eleve`, `id_classe`, `id_annee`, `statut`)\n"
        . "  SELECT e.`id`, c.`id`, a.`id`, $statut FROM `tmp_el` t\n"
        . "  JOIN `eleve` e ON CONVERT(e.`matricule` USING utf8mb4) $U = t.`mat`\n"
        . "  JOIN `classe` c ON CONVERT(c.`designation` USING utf8mb4) $U = t.`$col`\n"
        . "  JOIN `annee_scolaire` a ON a.`libelle` = {$q($an)}\n"
        . "  WHERE @ok > 0 AND NOT EXISTS (SELECT 1 FROM `inscription` i WHERE i.`id_eleve` = e.`id` AND i.`id_annee` = a.`id`);\n";
}

$o .= "\n-- ── Notes $annee_old (séquences) ──\n"
    . "DROP TEMPORARY TABLE IF EXISTS `tmp_note`;\n"
    . "CREATE TEMPORARY TABLE `tmp_note` (`mat` varchar(30) NOT NULL, `seq` tinyint NOT NULL, `lib` varchar(120) NOT NULL, `valeur` decimal(5,2) NOT NULL,\n"
    . "  PRIMARY KEY (`mat`, `seq`, `lib`)) ENGINE=MEMORY DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n";
$lignes = [];
foreach ($notes as $n) {
    if (!isset($eleves[$n['mat_elv']], $matieres[(int) $n['id_mat']])) continue;
    $lignes[] = "({$q($n['mat_elv'])}, " . (int) $n['id_seq'] . ", {$q($matieres[(int) $n['id_mat']])}, " . round((float) $n['note'], 2) . ")";
}
foreach (array_chunk($lignes, 500) as $ch) $o .= "INSERT IGNORE INTO `tmp_note` VALUES\n" . implode(",\n", $ch) . ";\n";
$o .= "INSERT INTO `note` (`id_eleve`, `id_matiere`, `id_seq`, `valeur`)\n"
    . "  SELECT e.`id`, MIN(m.`id`), s.`id`, t.`valeur` FROM `tmp_note` t\n"
    . "  JOIN `eleve` e ON CONVERT(e.`matricule` USING utf8mb4) $U = t.`mat`\n"
    . "  JOIN `matiere` m ON CONVERT(m.`libelle` USING utf8mb4) $U = t.`lib` AND m.`libelle_section` = 'Fr'\n"
    . "  JOIN `annee_scolaire` a ON a.`libelle` = {$q($annee_old)}\n"
    . "  JOIN `trimestre` tr ON tr.`id_annee` = a.`id`\n"
    . "  JOIN `sequence` s ON s.`id_trim` = tr.`id` AND s.`ordre` = t.`seq`\n"
    . "  WHERE @ok > 0 AND NOT EXISTS (SELECT 1 FROM `note` n WHERE n.`id_eleve` = e.`id` AND n.`id_matiere` = m.`id` AND n.`id_seq` = s.`id`)\n"
    . "  GROUP BY e.`id`, s.`id`, t.`lib`, t.`valeur`;\n"
    . "DROP TEMPORARY TABLE IF EXISTS `tmp_el`;\nDROP TEMPORARY TABLE IF EXISTS `tmp_note`;\n";

file_put_contents($sortie, $o);
printf("%s : %d classes, %d matières de classe, %d enseignants (%d écartés), %d affectations, %d élèves, %d inscriptions %s, %d inscriptions %s, %d notes.\n",
       $sortie, count($cls), array_sum(array_map(fn($c) => count($disc[$c] ?? []), $tri_cl)), count($ens), count($ecartes), count($vu), count(array_filter($eleves, fn($_, $m) => isset($ins_old[$m]) || isset($ins_new[$m]), ARRAY_FILTER_USE_BOTH)),
       count($ins_old), $annee_old, count($ins_new), $annee_new, count($lignes));
echo "Enseignants écartés : " . implode(' ; ', $ecartes) . "\n";
echo "Sexe inconnu (classe mixte, mis à M) : " . implode(' ; ', $sexe_inconnu) . "\n";
echo "À vérifier (fichier) : " . count($a_verifier) . " élève(s)\n  " . implode("\n  ", $a_verifier) . "\n";
