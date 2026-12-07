<?php
// header.php — inclus en haut de chaque page
// Variables attendues : $titre_page (optionnel)
// Adapté du layout ABZ_MBE (même design system : sidebar accordéon,
// thèmes de couleur, topbar) mais avec le menu réel de jaynitaare (école
// maternelle/primaire — Directeur/Enseignant/Secrétaire, pas de
// Proviseur/Censeur/SG/Intendant) et sans le bloc notifications/signatures
// numériques (tables non présentes dans ce schéma — pas encore nécessaire
// tant que le module Bulletins/PDF n'est pas construit).
require_once __DIR__ . '/../langue.php';   // langue de l'interface (menu FR/EN, 02/11/2026)
$etab      = get_etablissement();
$annee_act = get_annee_active();
$seq_act   = get_sequence_active();

// Période affichée dans la topbar (30/11/2026). Secondaire général :
//  - APC (compétences) = navigation PAR TRIMESTRE (trimestre.active, réglé
//    dans Paramètres > Évaluations) ; Matières = PAR SÉQUENCE.
//  - École à un seul modèle (sec_modeles_ecole()) : APC seul -> trimestre
//    partout ; Matières seul (ou technique) -> séquence partout.
//  - École mixte (APC + Matières) : la page décide — pages APC -> trimestre,
//    pages Matières -> séquence ; ailleurs (tableau de bord, pages communes)
//    -> 'mixte' : un seul badge « Trimestre · Séquence » qui dit à quel cycle
//    s'applique chaque valeur.
// Une page peut forcer le mode avec $topbar_periode = 'trimestre' |
// 'sequence' | 'mixte' avant d'inclure ce header (ex. page commune selon la
// classe choisie : sec_modele_matieres($id_classe) ? 'sequence' : 'trimestre').
$topbar_periode = $topbar_periode ?? null;
$est_secondaire = function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire';
$modeles_ecole  = $est_secondaire && function_exists('sec_modeles_ecole') ? sec_modeles_ecole() : [];
if ($topbar_periode === null && $est_secondaire) {
    if ($modeles_ecole === ['APC']) {
        $topbar_periode = 'trimestre';
    } elseif (count($modeles_ecole) > 1) {
        $rel_page = page_courante_relative();
        if (str_starts_with($rel_page, 'secondaire/general/pages/bulletins/')
            || (str_starts_with($rel_page, 'secondaire/general/pages/notes/') && ($_GET['onglet'] ?? 'classe') === 'classe')) {
            $topbar_periode = 'trimestre';
        } elseif (str_starts_with($rel_page, 'secondaire/general/pages/notes_matieres/')
            || str_starts_with($rel_page, 'secondaire/general/pages/bulletins_matieres/')
            || str_starts_with($rel_page, 'secondaire/general/pages/notes/')) {   // onglets APC par séquence
            $topbar_periode = 'sequence';
        } else {
            $topbar_periode = 'mixte';
        }
    }
}
$trim_topbar = in_array($topbar_periode, ['trimestre', 'mixte'], true) && function_exists('get_trimestre_actif') ? get_trimestre_actif() : [];
// Mode mixte : la séquence active appartient-elle bien au trimestre actif ?
// (les deux s'activent séparément — un décalage est signalé, pas corrigé)
$periodes_decalees = $topbar_periode === 'mixte' && $trim_topbar && $seq_act
    && (int) ($seq_act['id_trim'] ?? 0) !== (int) ($trim_topbar['id'] ?? 0);
$num_periode = fn($lib) => preg_match('/(\d+)\s*$/', (string) $lib, $mm) ? $mm[1] : '';
$user      = utilisateur_connecte();
$role      = role_connecte();

// Rôles "effectifs" pour le filtrage du menu — au-delà du seul $role, un
// compte COMPTABLE (Agent financier) affecté à enseigner une classe cette
// année (agent_est_aussi_enseignant(), fonctions.php) hérite aussi de la
// visibilité ENSEIGNANT (demande explicite du 22/08/2026 : Discipline et
// Pédagogie ne s'affichent à un Agent financier que s'il est EN MÊME TEMPS
// enseignant). N'affecte que l'affichage du menu — les pages elles-mêmes
// gardent leurs propres exiger_role()/exiger_connexion().
// Localisation : obligatoire le 31/10/2026, facultative depuis le 30/11/2026 —
// audit_gps_exiger() n'a plus d'effet (voir audit_gps_script(), pied de page).
audit_gps_exiger(APP_URL . '/compte/logout.php');

$roles_effectifs = [$role];
if ($role !== 'ENSEIGNANT' && agent_est_aussi_enseignant()) {
    $roles_effectifs[] = 'ENSEIGNANT';
}

// Visite d'un membre de l'association : accès en lecture à TOUT (« visiter
// toutes les infos par école »). Le menu montre alors toutes les entrées
// quel que soit leur liste de rôles ; les écritures restent bloquées
// (est_lecture_seule() : csrf_verifier / db_exec).
$visite_asso   = function_exists('est_visite_association') && est_visite_association();
// Compte propriétaire (abz…) : propriétaire de l'école, pas fondateur — tout
// le menu, en écriture, sans bandeau « Espace fondateur » (23/10/2026).
$est_proprio_ecole = function_exists('est_proprietaire_ecole') && est_proprietaire_ecole();
$est_fondateur = !$est_proprio_ecole && function_exists('est_fondateur') && est_fondateur();
// FONDATEUR : voit tout le menu de son école (comme une visite association),
// en lecture seule — sa seule action est la page « Directeur ».
$menu_voit_tout = $visite_asso || $est_fondateur || $est_proprio_ecole;
$lecture_seule = function_exists('est_lecture_seule') && est_lecture_seule();

// Bandeau « schéma en retard » (propriétaire uniquement) — demande
// explicite du 13/09/2026 : après un déploiement, le propriétaire est
// prévenu qu'une/des écoles n'ont pas reçu les dernières migrations, mais
// RIEN n'est appliqué automatiquement (voir connexion_assoc.php::
// assoc_migrations_en_retard()) — le clic « Migrer » sur
// /association/migrations.php reste toujours requis.
$migr_retard = (function_exists('est_proprietaire_association') && est_proprietaire_association()
    && function_exists('assoc_migrations_en_retard')) ? assoc_migrations_en_retard() : [];

// Licence (bd/lib/licence.php, migration v56) — bandeau visible par TOUS
// les rôles, non masquable (demande explicite du 13/09/2026). Fail-closed
// déjà géré par licence_etat() elle-même : ici on affiche simplement le
// résultat, jamais de logique de secours qui masquerait une anomalie.
$licence_etat_info = function_exists('licence_etat') ? licence_etat() : ['etat' => 'ok', 'jours_restants' => null, 'motif' => null];
$licence_expiree   = $licence_etat_info['etat'] === 'expiree';
// Défense en profondeur côté client (désactive, ne masque pas juste, les
// boutons d'enregistrement) — le blocage réel reste db_exec() (connexion.php).
// Exemptée : la page de licence elle-même (sinon impossible de la corriger),
// et le propriétaire (jamais bridé, comme pour $lecture_seule).
$licence_sur_sa_page = str_ends_with(page_courante_relative(), 'primaire/pages/parametres/licence.php');
$licence_bloque_ecriture = $licence_expiree && !$licence_sur_sa_page
    && !(function_exists('est_proprietaire_association') && est_proprietaire_association())
    && !$est_proprio_ecole;

// Bandeau « questions de sécurité » — facultatif (demande explicite du
// 24/09/2026, primaire ET secondaire) : proposé tant que le compte ne les a
// pas configurées, jamais bloquant. « Plus tard » le masque 3 semaines.
// Jamais pour une visite association (pas de compte local) ni sur la page
// elle-même / la page de connexion.
$questions_a_proposer = !$visite_asso && !empty($_SESSION['user_id'])
    && !(function_exists('questions_securite_reportees') ? questions_securite_reportees() : !empty($_SESSION['questions_securite_reportees']))
    && function_exists('utilisateur_a_questions')
    && !utilisateur_a_questions((int) $_SESSION['user_id'])
    && !str_ends_with(page_courante_relative(), 'compte/configurer_securite.php');

// Année RÉELLEMENT active (Etat_annee_scolaire=1), pas juste le repli de
// get_annee_active() sur l'année la plus récente — demande explicite du
// 18/08/2026 : tant qu'aucune année n'est explicitement activée, les menus
// Discipline/Pédagogie doivent être bloqués (modale, voir noyau/layout/footer.php)
// au clic plutôt que de laisser naviguer vers des pages qui travailleraient
// silencieusement sur une année non choisie par l'admin.
$annee_reellement_active = !empty($annee_act['Etat_annee_scolaire']);
$groupes_annee_requise   = ['Discipline', 'Pédagogie'];

// Page courante pour activer le bon lien du menu
$page_courante    = basename($_SERVER['PHP_SELF'], '.php');
$dossier_courant  = basename(dirname($_SERVER['PHP_SELF']));

// Menu latéral : [label, url, icône, rôles autorisés (vide = tous)]


// Définition unique (noyau/layout/menu.php), partagée avec l'enforcement des
// privilèges par utilisateur — fonctions.php::menu_definition().
$menu = function_exists('menu_definition') ? menu_definition() : (require __DIR__ . '/menu.php');

// Icône + couleur distinctive par groupe de menu (repère visuel indépendant du thème)
$groupe_style = [
    'Principal'            => ['grid-1x2-fill',     '#38bdf8'],
	 'Discipline'           => ['shield-exclamation', '#f87171'],
    'Scolarité'            => ['mortarboard-fill',  '#60a5fa'],
    'Pédagogie'            => ['journal-richtext',  '#a78bfa'],
    /*'Disciplines'           => ['shield-exclamation', '#f87171'],*/
    'Finances'             => ['cash-coin',         '#34d399'],
    // Secondaire (noyau/layout/menu_secondaire.php) : ex-« Finances » renommé et
    // nouveau groupe placeholder — demande explicite du 17/09/2026.
    'PAIEMENT PUBLIQUE'    => ['cash-coin',         '#34d399'],
    'PAIEMENT PRIVÉ'       => ['bank',              '#fb923c'],
    'Ressources humaines'  => ['person-badge-fill', '#f472b6'],
    'Paramètres'       => ['gear-fill',         '#94a3b8'],
	 
	
];

// Recense, pour chaque dossier de module, les fichiers distincts réellement
// présents dans le menu — permet de savoir s'il faut le nom de fichier exact
// (plusieurs entrées dans le même dossier) ou toute la section (une seule).
$dossiers_fichiers = [];
foreach ($menu as $items) {
    foreach ($items as $it) {
        if ($it[0] === '--') continue; // séparateur, pas un lien
        $p = explode('/', $it[1]);
        $f = pathinfo(end($p), PATHINFO_FILENAME);
        $d = count($p) > 1 ? $p[count($p) - 2] : '';
        if ($d !== '') $dossiers_fichiers[$d][$f] = true;
    }
}

function lien_actif(string $url): string {
    global $page_courante, $dossier_courant, $dossiers_fichiers;
    // Une page peut désigner l'entrée de menu qui la représente (module à onglets répartis
    // sur plusieurs fichiers, ex. Emploi du temps — secondaire/commun/pages/emploi_temps/_edt_lib.php).
    if (!empty($GLOBALS['menu_lien_actif'])) return strtok($url, '?') === $GLOBALS['menu_lien_actif'] ? 'active' : '';
    $parts   = explode('/', $url);
    $fichier = pathinfo(end($parts), PATHINFO_FILENAME);
    $dossier = count($parts) > 1 ? $parts[count($parts) - 2] : '';
    if ($dossier !== '') {
        if ($dossier !== $dossier_courant) return '';
        $nb_entrees = count($dossiers_fichiers[$dossier] ?? []);
        if ($nb_entrees > 1) {
            return $fichier === $page_courante ? 'active' : '';
        }
        return 'active';
    }
    return $fichier === $page_courante ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($titre_page ?? APP_NOM) ?> — <?= h($etab['Initial_Etab'] ?: (defined('ASSOC_NOM') && ASSOC_NOM !== '' ? ASSOC_NOM : 'SIGES')) ?></title>
  <?php if (!empty($etab['logo']) && is_file(__DIR__ . '/../../assets/uploads/' . $etab['logo'])): ?>
    <link rel="icon" href="<?= APP_URL ?>/assets/uploads/<?= h($etab['logo']) ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/inter/inter.css">
  <?php require_once __DIR__ . '/../pwa.php'; echo pwa_balises();   // application installable / APK ?>
  <?php
  // Cache-buster automatique (mtime du fichier) : sans lui, le navigateur
  // peut servir indéfiniment une VERSION EN CACHE de style.css même après
  // une modification côté serveur — a réellement causé un bug visible
  // (bouton .sidebar-close affiché avec le style par défaut du navigateur
  // au lieu d'être masqué, faute d'avoir chargé la règle CSS à jour). La
  // query string change automatiquement à chaque édition du fichier, donc
  // chaque déploiement invalide le cache tout seul, sans y penser.
  $style_css_path = __DIR__ . '/../../assets/css/style.css';
  $style_css_ver  = is_file($style_css_path) ? filemtime($style_css_path) : time();
  ?>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=<?= $style_css_ver ?>">
</head>
<body data-annee-active="<?= $annee_reellement_active ? '1' : '0' ?>" class="<?= ($lecture_seule || $licence_bloque_ecriture) ? 'lecture-seule' : '' ?>">
<div class="abz-shell">

  <!-- ═══ SIDEBAR ═══ -->
  <aside class="abz-sidebar" id="sidebar">
    <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Fermer le menu">
      <i class="bi bi-x-lg"></i>
    </button>
    <div class="abz-brand">
      <?php if (!empty($etab['logo']) && is_file(__DIR__ . '/../../assets/uploads/' . $etab['logo'])): ?>
        <div class="brand-logo brand-logo-img">
          <img src="<?= APP_URL ?>/assets/uploads/<?= h($etab['logo']) ?>" alt="<?= h($etab['Initial_Etab'] ?: 'Logo') ?>">
        </div>
      <?php else: ?>
        <?php
          // Sans sigle (école fraîchement installée) : initiales du nom de
          // l'école (3 max), même règle que compte/login.php — jamais un « JN » figé.
          $sigle_logo = $etab['Initial_Etab'] ?? '';
          if ($sigle_logo === '') {
              $nom_logo = (string) ($etab['Nom_Etab_Fr'] ?? APP_NOM);
              $sigle_logo = preg_match_all('/\b[\p{L}]/u', $nom_logo, $mm) && count($mm[0]) > 1
                  ? mb_strtoupper(implode('', array_slice($mm[0], 0, 3)), 'UTF-8')
                  : mb_strtoupper(mb_substr(preg_replace('/[^\p{L}]/u', '', $nom_logo) ?: 'SG', 0, 2), 'UTF-8');
          }
        ?>
        <div class="brand-logo"><?= h($sigle_logo) ?></div>
      <?php endif; ?>
      <div>
        <div class="brand-name"><?= h($etab['Nom_Etab_Fr'] ?? APP_NOM) ?></div>
        <div class="brand-sub"><?= h(tm('Gestion scolaire')) ?></div>
      </div>
    </div>

    <nav class="abz-nav">
      <?php foreach ($menu as $groupe => $items): ?>
        <?php
        // Règle de visibilité UNIQUE (fonctions.php::menu_entree_visible()),
        // aussi utilisée par les tableaux de bord : rôle de l'entrée,
        // fondateur / visite association, octroi ou masque « Privilèges ».
        $visibles = array_filter($items, function($it) use ($groupe) {
            if ($it[0] === '--') return true;
            return menu_entree_visible($groupe, $it);
        });
        // Un séparateur seul (tous les liens qui le suivent masqués par les
        // rôles) ne doit pas afficher une section vide avec juste un titre —
        // MAIS un groupe DÉLIBÉRÉMENT défini vide dès le départ (ex.
        // « PAIEMENT PRIVÉ », menu_secondaire.php, demande explicite du
        // 17/09/2026 : groupe-placeholder pour de futurs sous-menus) doit
        // quand même s'afficher : `!empty($items)` distingue « vidé par le
        // filtrage rôle/privilèges » (skip) de « vide dès sa définition »
        // (affiché tel quel, en-tête seul, prêt à accueillir des entrées).
        $a_des_liens = false;
        foreach ($visibles as $it) { if ($it[0] !== '--') { $a_des_liens = true; break; } }
        if (!$a_des_liens && !empty($items)) continue;
        $section_active = false;
        foreach ($visibles as $it) { if ($it[0] !== '--' && lien_actif($it[1]) === 'active') { $section_active = true; break; } }
        [$icone_grp, $couleur_grp] = $groupe_style[$groupe] ?? ['circle-fill', '#94a3b8'];
        ?>
        <div class="nav-section <?= $section_active ? 'ouvert' : '' ?>" style="--c:<?= $couleur_grp ?>"
             data-annee-requise="<?= in_array($groupe, $groupes_annee_requise, true) ? '1' : '0' ?>">
          <div class="nav-groupe" onclick="toggleNavSection(this)">
            <span class="nav-groupe-icone"><i class="bi bi-<?= $icone_grp ?>"></i></span>
            <span class="nav-groupe-label"><?= h(tm($groupe)) ?></span>
            <i class="bi bi-chevron-down nav-groupe-chevron"></i>
          </div>
          <div class="nav-sousmenu">
            <?php foreach ($visibles as $it): ?>
              <?php if ($it[0] === '--'): ?>
                <div class="nav-separateur"><span><?= h(tm($it[1])) ?></span></div>
              <?php else: ?>
                <a href="<?= APP_URL . '/' . $it[1] ?>" class="nav-lien <?= lien_actif($it[1]) ?>">
                  <i class="bi bi-<?= $it[2] ?>"></i>
                  <span><?= h(tm($it[0])) ?></span>
                </a>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </nav>

    <div class="abz-sidebar-footer">
      <a href="<?= APP_URL ?>/compte/logout.php" class="nav-lien text-danger-light">
        <i class="bi bi-box-arrow-right"></i><span><?= h(tm('Déconnexion')) ?></span>
      </a>
    </div>
  </aside>
  <div class="abz-backdrop" id="backdrop"></div>

  <!-- ═══ CONTENU PRINCIPAL ═══ -->
  <div class="abz-main">

    <?php if ($visite_asso): ?>
    <!-- Bandeau : visite d'un membre de l'association -->
    <?php
      $ecoles_asso = assoc_all("SELECT id, code, nom FROM etablissement WHERE actif=1 ORDER BY nom");
      // École courante (id annuaire) + droit d'écriture du membre sur elle
      // (superadmin, ou membre_acces.plein_acces) — pour le bouton bascule.
      $ec_id = (int) (function_exists('ecole_courante') && ecole_courante() ? ecole_courante()['id'] : ($_SESSION['ecole']['id'] ?? 0));
      // Un Superviseur reste TOUJOURS en lecture seule (jamais de bascule
      // écriture), quelle que soit son attribution par école — voir
      // association/entrer_ecole.php. Administrateur/Membre : inchangé.
      $peut_ecrire_visite = false;
      if ($ec_id && function_exists('est_superadmin_association')
          && ($_SESSION['visite_asso_niveau'] ?? 'administrateur') !== 'supervision') {
          if (est_superadmin_association()) {
              $peut_ecrire_visite = true;
          } else {
              $_mid = membre_connecte()['id'] ?? 0;
              $peut_ecrire_visite = $_mid && (int) assoc_val(
                  "SELECT COALESCE(MAX(plein_acces),0) FROM membre_acces
                   WHERE id_membre=? AND actif=1 AND (id_etablissement IS NULL OR id_etablissement=?)",
                  [$_mid, $ec_id]);
          }
      }
    ?>
    <div class="d-flex flex-wrap align-items-center gap-2 px-3 py-1"
         style="<?= $lecture_seule
             ? 'background:#fff8e6;border-bottom:1px solid #f0dca0;color:#7a5b00'
             : 'background:#fde8e8;border-bottom:1px solid #f5b5b5;color:#8a1c1c' ?>;font-size:.8rem">
      <span>
        <i class="bi bi-<?= $lecture_seule ? 'eye' : 'pencil-square' ?> me-1"></i>
        <strong>Visite association</strong>
        <?= $lecture_seule ? '— lecture seule' : '— LECTURE / ÉCRITURE (modifications enregistrées)' ?></span>
      <?php if (count($ecoles_asso) > 1): ?>
      <div class="dropdown">
        <button class="btn btn-sm btn-light border py-0 px-2 dropdown-toggle" data-bs-toggle="dropdown" style="font-size:.78rem">
          <?= h($etab['Nom_Etab_Fr'] ?? '') ?>
        </button>
        <!-- z-index > .abz-topbar (1030, sticky) : sinon les écoles listées
             sous le bandeau passent DERRIÈRE la topbar et sont invisibles.
             max-height + scroll : la liste peut être longue (réseau). -->
        <ul class="dropdown-menu" style="font-size:.82rem;z-index:1040;max-height:min(70vh,420px);overflow-y:auto">
          <?php $mode_actuel = $lecture_seule ? '&mode=lecture' : ''; // '' = écriture par défaut (superadmin/plein_acces) ?>
          <?php foreach ($ecoles_asso as $ea): ?>
            <li><a class="dropdown-item" href="<?= APP_URL ?>/association/entrer_ecole.php?id=<?= (int) $ea['id'] ?><?= $mode_actuel ?>">
              <?= h($ea['nom']) ?>
            </a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <?php if ($ec_id && !$lecture_seule): ?>
        <a href="<?= APP_URL ?>/association/entrer_ecole.php?id=<?= $ec_id ?>&amp;mode=lecture"
           class="btn btn-sm btn-light border py-0 px-2" style="font-size:.78rem"
           title="Consulter sans risque de modification">
          <i class="bi bi-eye me-1"></i><?= h(tm('Lecture seule')) ?>
        </a>
      <?php elseif ($ec_id && $lecture_seule && $peut_ecrire_visite): ?>
        <a href="<?= APP_URL ?>/association/entrer_ecole.php?id=<?= $ec_id ?>"
           class="btn btn-sm btn-warning border-0 py-0 px-2" style="font-size:.78rem"
           onclick="return confirm('Passer en mode ÉCRITURE ? Les modifications seront enregistrées dans cette école.');">
          <i class="bi bi-pencil-square me-1"></i>Passer en écriture
        </a>
      <?php endif; ?>

      <a href="<?= APP_URL ?>/association/sortir_ecole.php" class="ms-auto btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:.78rem">
        <i class="bi bi-arrow-left me-1"></i>Retour association
      </a>
    </div>
    <?php elseif ($est_fondateur): ?>
    <!-- Bandeau : fondateur. Il enregistre les personnes / la structure ;
         notes et finances restent en lecture seule ($lecture_seule reflète
         la page courante — voir ecole_contexte.php::fondateur_ecriture_permise). -->
    <div class="d-flex flex-wrap align-items-center gap-2 px-3 py-1"
         style="background:#fff8e6;border-bottom:1px solid #f0dca0;font-size:.8rem;color:#7a5b00">
      <span>
        <i class="bi bi-<?= $lecture_seule ? 'eye' : 'pencil-square' ?> me-1"></i>
        <strong>Espace fondateur</strong>
        <?= $lecture_seule
            ? '— consultation seule (notes &amp; finances)'
            : '— enregistrement autorisé · notes et finances en lecture seule' ?>
      </span>
      <a href="<?= APP_URL ?>/primaire/pages/fondateur/directeur.php" class="ms-auto btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:.78rem">
        <i class="bi bi-person-badge me-1"></i>Gérer le directeur
      </a>
    </div>
    <?php elseif (!empty($user) && $lecture_seule):
      // Bandeau générique : cette page précise est en lecture seule pour le
      // compte connecté (rôle par défaut sur un module argent/pédagogie,
      // règle « Privilèges » centrale, ou entrée retirée via acces_utilisateur
      // — voir ecole_contexte.php::est_lecture_seule()). Le menu reste
      // visible et cliquable (demande explicite du 11/09/2026) : seule
      // l'écriture disparaît sur CETTE page (boutons masqués, assets/css/
      // style.css ; refus réel côté serveur, csrf_verifier()/db_exec()).
      $label_rubrique = function_exists('page_menu_label') ? page_menu_label() : null;
    ?>
    <div class="d-flex flex-wrap align-items-center gap-2 px-3 py-1"
         style="background:#fff8e6;border-bottom:1px solid #f0dca0;font-size:.8rem;color:#7a5b00">
      <span>
        <i class="bi bi-eye me-1"></i>
        <strong><?= h(tm('Lecture seule')) ?><?= $label_rubrique ? ' — ' . h(tm($label_rubrique)) : '' ?></strong>
        — vous pouvez consulter cette page, mais pas y enregistrer.
      </span>
    </div>
    <?php endif; ?>

    <?php if ($migr_retard): ?>
    <!-- Bandeau schéma en retard (propriétaire uniquement) — jamais de
         migration automatique, juste un rappel + lien direct. Indépendant
         des 3 bandeaux ci-dessus (peut s'afficher en même temps). -->
    <div class="d-flex flex-wrap align-items-center gap-2 px-3 py-1"
         style="background:#fff3cd;border-bottom:1px solid #ffe69c;color:#664d03;font-size:.8rem">
      <span>
        <i class="bi bi-database-gear me-1"></i>
        <strong>Schéma en retard</strong>
        — <?= count($migr_retard) ?> école(s) (<?= h(implode(', ', array_map(fn($e) => $e['code'], $migr_retard))) ?>)
        n'ont pas encore reçu les dernières migrations : certaines nouveautés peuvent ne pas fonctionner tant que ce n'est pas fait.
      </span>
      <a href="<?= APP_URL ?>/association/migrations.php" class="ms-auto btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:.78rem">
        <i class="bi bi-arrow-right-circle me-1"></i>Voir les migrations
      </a>
    </div>
    <?php endif; ?>

    <?php if ($licence_etat_info['etat'] !== 'ok'): ?>
    <!-- Bandeau licence — visible par TOUS les rôles, non masquable/fermable
         (pas de bouton de fermeture), demande explicite du 13/09/2026.
         Rouge = expirée, orange = ≤30 jours restants. Indépendant des
         bandeaux ci-dessus (peut s'afficher en même temps). -->
    <div class="d-flex flex-wrap align-items-center gap-2 px-3 py-1"
         style="<?= $licence_etat_info['etat'] === 'expiree'
             ? 'background:#f8d7da;border-bottom:1px solid #f1aeb5;color:#58151c'
             : 'background:#fff3cd;border-bottom:1px solid #ffe69c;color:#664d03' ?>;font-size:.8rem">
      <span>
        <i class="bi bi-<?= $licence_etat_info['etat'] === 'expiree' ? 'exclamation-octagon' : 'clock-history' ?> me-1"></i>
        <?php if ($licence_etat_info['etat'] === 'expiree'): ?>
          <strong>Licence expirée</strong>
          <?php if (!empty($licence_etat_info['licence']['date_expiration'])): ?>
            — depuis le <?= h(date_fr($licence_etat_info['licence']['date_expiration'])) ?>
          <?php endif; ?>
          — l'application est en LECTURE SEULE. Contactez le propriétaire de l'association pour renouveler.
        <?php else: ?>
          <strong>Licence bientôt expirée</strong>
          — <?= (int) $licence_etat_info['jours_restants'] ?> jour(s) restant(s)
          (<?= h(date_fr($licence_etat_info['licence']['date_expiration'] ?? '')) ?>).
        <?php endif; ?>
      </span>
      <a href="<?= APP_URL ?>/<?= (function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire') ? 'secondaire/commun/pages/parametres/licence.php' : 'primaire/pages/parametres/licence.php' ?>" class="ms-auto btn btn-sm <?= $licence_etat_info['etat'] === 'expiree' ? 'btn-danger' : 'btn-outline-secondary' ?> py-0 px-2" style="font-size:.78rem">
        <i class="bi bi-award me-1"></i>Voir la licence
      </a>
    </div>
    <?php endif; ?>

    <?php if (!empty($_SESSION['mdp_a_changer']) && !$visite_asso && !str_ends_with(page_courante_relative(), 'compte/changer_mot_de_passe.php')): ?>
    <!-- Bandeau « mot de passe par défaut » (07/12/2026) — non bloquant, non
         fermable : reste affiché tant que le mot de passe n'est pas changé. -->
    <div class="d-flex flex-wrap align-items-center gap-2 px-3 py-1"
         style="background:#fff7ed;border-bottom:1px solid #fdba74;color:#9a3412;font-size:.8rem">
      <span>
        <i class="bi bi-shield-exclamation me-1"></i>
        <strong>Mot de passe par défaut</strong>
        — votre mot de passe est encore votre identifiant. Choisissez le vôtre pour protéger votre compte.
      </span>
      <a href="<?= APP_URL ?>/compte/changer_mot_de_passe.php" class="ms-auto btn btn-sm btn-warning py-0 px-2" style="font-size:.78rem">
        <i class="bi bi-key me-1"></i>Changer maintenant
      </a>
    </div>
    <?php endif; ?>

    <?php if ($questions_a_proposer): ?>
    <!-- Bandeau « questions de sécurité » — facultatif, fermable (« Plus
         tard »), indépendant des bandeaux ci-dessus. -->
    <div class="d-flex flex-wrap align-items-center gap-2 px-3 py-1"
         style="background:#eef2ff;border-bottom:1px solid #c7d2fe;color:#3730a3;font-size:.8rem">
      <span>
        <i class="bi bi-shield-lock me-1"></i>
        <strong>Questions de sécurité non configurées</strong>
        — permettent de récupérer votre mot de passe en cas d'oubli, sans passer par le Directeur.
      </span>
      <a href="<?= APP_URL ?>/compte/configurer_securite.php" class="ms-auto btn btn-sm btn-primary py-0 px-2" style="font-size:.78rem">
        <i class="bi bi-check2-circle me-1"></i>Configurer
      </a>
      <a href="<?= APP_URL ?>/compte/questions_securite_reporter.php?retour=<?= urlencode(page_courante_relative()) ?>"
         class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:.78rem"
         title="Me le rappeler dans 3 semaines. Vous pourrez configurer vos questions à tout moment depuis Mon compte.">

        Plus tard
      </a>
    </div>
    <?php endif; ?>

    <!-- Topbar -->
    <header class="abz-topbar">
      <button class="abz-burger" id="burger"><i class="bi bi-list"></i></button>

      <div class="topbar-etab d-none d-md-block">
        <?= h($etab['Nom_Etab_Fr'] ?? APP_NOM) ?>
      </div>

      <div class="ms-auto d-flex align-items-center gap-2">
        <?php
          $per_dblclic = (in_array($role, ['ADMIN', 'PROVISEUR', 'FONDATEUR'], true) || (function_exists('est_proprietaire_ecole') && est_proprietaire_ecole()))
              ? APP_URL . '/secondaire/commun/pages/parametres/index.php?onglet=evaluations' : '';
          $per_attr = function (string $titre) use ($per_dblclic): string {
              return $per_dblclic !== ''
                  ? ' style="cursor:pointer" title="' . h($titre . ' Double-cliquer pour changer la période active.') . '" ondblclick="location.href=\'' . h($per_dblclic) . '\'"'
                  : ' title="' . h($titre) . '"';
          };
        ?>
        <?php if ($topbar_periode === 'trimestre'): ?>
          <span class="badge-seq"<?= $per_attr(count($modeles_ecole) > 1
              ? 'Cycle APC : navigation par trimestre.' : 'Système APC : navigation par trimestre.') ?>>
            <i class="bi bi-calendar-range me-1"></i><?php if (!empty($trim_topbar)): ?><span class="d-none d-md-inline"><?= h($trim_topbar['libelle']) ?></span><span class="d-md-none"><?= h(($n = $num_periode($trim_topbar['libelle'])) !== '' ? 'TRIM ' . $n : $trim_topbar['libelle']) ?></span><?php else: ?><?= h(tm('Aucun trimestre actif')) ?><?php endif; ?>
          </span>
        <?php elseif ($topbar_periode === 'mixte'): ?>
          <?php
            $lib_t = $trim_topbar['libelle'] ?? 'aucun trimestre actif';
            $lib_s = $seq_act['libelle_seq'] ?? 'aucune séquence active';
            $titre_mixte = "APC (compétences) : $lib_t — Matières : $lib_s."
                . ($periodes_decalees ? ' Attention : la séquence active n\'appartient pas au trimestre actif.' : '');
          ?>
          <span class="badge-seq"<?= $per_attr($titre_mixte) ?>>
            <i class="bi bi-<?= $periodes_decalees ? 'exclamation-triangle-fill text-warning' : 'calendar-range' ?> me-1"></i>
            <span class="d-none d-md-inline">
              <small class="opacity-75">APC</small> <?= h($trim_topbar['libelle'] ?? '—') ?>
              <span class="opacity-50 mx-1">|</span>
              <small class="opacity-75">Matières</small> <?= h($seq_act['libelle_seq'] ?? '—') ?>
            </span>
            <span class="d-md-none"><?= h(($trim_topbar ? 'T' . $num_periode($trim_topbar['libelle']) : 'T—') . ' · ' . ($seq_act ? libelle_seq_abrege($seq_act) : 'S—')) ?></span>
          </span>
        <?php elseif (!empty($seq_act)): ?>
          <!-- Double-clic -> config/activation des évaluations (primaire/pages/parametres/
               index.php?onglet=evaluations), réservée au DIRECTEUR (exiger_role()
               y refuse sèchement l'accès aux autres rôles, inutile de proposer le
               raccourci si la page derrière refusera de toute façon). -->
          <?php
            // Secondaire (10/11/2026) : double-clic -> Paramètres > Évaluations,
            // où l'on change la séquence active (mêmes rôles que la page :
            // ADMIN, PROVISEUR, FONDATEUR, et le compte propriétaire).
            $seq_dblclic = '';
            if (function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire') {
                if (in_array($role, ['ADMIN', 'PROVISEUR', 'FONDATEUR'], true) || (function_exists('est_proprietaire_ecole') && est_proprietaire_ecole())) {
                    $seq_dblclic = APP_URL . '/secondaire/commun/pages/parametres/index.php?onglet=evaluations';
                }
            } elseif ($role === 'DIRECTEUR') {
                $seq_dblclic = APP_URL . '/primaire/pages/parametres/index.php?onglet=evaluations';
            }
          ?>
          <span class="badge-seq"<?= $seq_dblclic !== ''
              ? ' style="cursor:pointer" title="Double-cliquer pour changer de séquence / configurer les évaluations" ondblclick="location.href=\'' . h($seq_dblclic) . '\'"'
              : '' ?>>
            <i class="bi bi-pencil-square me-1"></i><span class="d-none d-md-inline"><?= h($seq_act['libelle_seq']) ?></span><span class="d-md-none"><?= h(libelle_seq_abrege($seq_act)) ?></span>
          </span>
        <?php endif; ?>
        <?php if (!empty($annee_act['val_annee']) && $annee_act['val_annee'] !== '—'): ?>
          <span class="badge-annee d-none d-md-inline"><!-- masquée sur mobile (10/11/2026) -->
            <i class="bi bi-calendar3 me-1"></i><?= h($annee_act['val_annee']) ?>
          </span>
        <?php endif; ?>

        <?= selecteur_langue_html() ?>

        <div class="dropdown">
          <button class="btn btn-light btn-sm dropdown-toggle d-flex align-items-center gap-2 py-1" data-bs-toggle="dropdown">
            <span class="avatar-mini"><?= h(mb_strtoupper(mb_substr($user['nom'] ?? '?', 0, 1))) ?></span>
            <span class="d-none d-sm-inline" style="font-size:.82rem">
              <?= h(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')) ?>
            </span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li>
              <span class="dropdown-item-text text-muted" style="font-size:.75rem">
                <?= h(tm($est_proprio_ecole ? 'Propriétaire' : libelle_role($user['role'] ?? ''))) ?>
              </span>
            </li>
            <li><hr class="dropdown-divider my-1"></li>
            <?php /* Langue de l'interface (noyau/langue.php) — pour l'instant le menu seul. */ ?>
            <li><span class="dropdown-item-text text-muted" style="font-size:.72rem"><i class="bi bi-translate me-1"></i><?= h(tm('Langue')) ?></span></li>
            <?php foreach (LANGUES_INTERFACE as $code_l => $nom_l): ?>
            <li><a class="dropdown-item py-1<?= langue_interface() === $code_l ? ' active' : '' ?>" style="font-size:.82rem"
                   href="<?= APP_URL ?>/compte/langue.php?l=<?= $code_l ?>&amp;retour=<?= urlencode($_SERVER['REQUEST_URI'] ?? '') ?>">
              <?= strtoupper($code_l) ?> — <?= h($nom_l) ?></a></li>
            <?php endforeach; ?>
            <li><hr class="dropdown-divider my-1"></li>
            <?php if (pwa_mode_app()): // seulement dans l'application installée ?>
            <li><a class="dropdown-item py-1" style="font-size:.82rem" href="<?= APP_URL ?>/compte/a_propos.php"><i class="bi bi-info-circle me-2"></i>À propos</a></li>
            <?php endif; ?>
            <li><a class="dropdown-item text-danger" href="<?= APP_URL ?>/compte/logout.php">
              <i class="bi bi-box-arrow-right me-2"></i><?= h(tm('Déconnexion')) ?>
            </a></li>
          </ul>
        </div>
      </div>
    </header>

    <!-- Zone principale -->
    <main class="abz-content">
      <!-- #flash-zone : rafraîchi automatiquement par soumettreFormulaireAjax()
           (noyau/layout/footer.php) après un enregistrement en AJAX — permet au
           message de succès/erreur de rester visible sans recharger la page,
           même quand il est déclenché hors de la zone AJAX (#ajax_zone_id). -->
      <div id="flash-zone"><?= flash_html() ?></div>
