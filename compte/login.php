<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../noyau/connexion.php';
require_once __DIR__ . '/../noyau/fonctions.php';
require_once __DIR__ . '/../noyau/langue.php';   // sélecteur FR/EN (02/11/2026)
session_init();

// Si déjà connecté → dashboard
if (est_connecte()) {
    header('Location: ' . APP_URL . '/noyau/dashboard.php'); exit;
}

// ?bloque=1 : session coupée immédiatement par exiger_connexion() suite à
// un blocage licence déclenché PENDANT qu'un compte était déjà connecté
// (fonctions.php) — même message que le refus de connexion ci-dessous.
$erreur = (($_GET['bloque'] ?? '') === '1')
    ? "Accès bloqué : trop de tentatives de clé de licence invalides. Contactez le propriétaire de l'association."
    : '';

// Multi-établissement : liste des écoles à proposer si l'annuaire est
// présent ET qu'il y en a plus d'une. Sinon, comportement mono-école
// inchangé (repli EC1 dans connexion.php).
$ecoles = annuaire_dispo()
    ? assoc_all("SELECT id, code, nom, type_enseignement FROM etablissement WHERE actif=1 ORDER BY type_enseignement='secondaire' DESC, nom")
    : [];
$choix_ecole = count($ecoles) > 1;
// Application Android (APK, 02/11/2026) : ouverte avec ?source=application.
// Après une PREMIÈRE connexion réussie, l'application reste sur cet
// établissement (cookie siges_app_ecole, posé seulement en cas de succès) ;
// pour en changer : « Changer d'établissement », choisir puis réussir à se
// connecter à la nouvelle école — tant que ce n'est pas fait, l'ancienne reste.
if (($_GET['source'] ?? '') === 'application') {
    setcookie('siges_app', '1', time() + 5 * 365 * 86400, APP_URL . '/', '', false, true);
    $_COOKIE['siges_app'] = '1';
    // Version de l'APK installée (…&apk=N, figée dans l'APK) : bandeau si une plus récente existe.
    if ((int) ($_GET['apk'] ?? 0) > 0) {
        setcookie('siges_apk', (string) (int) $_GET['apk'], time() + 5 * 365 * 86400, APP_URL . '/', '', false, true);
        $_COOKIE['siges_apk'] = (string) (int) $_GET['apk'];
    }
}
$mode_app = ($_COOKIE['siges_app'] ?? '') === '1';
$changer_ecole = isset($_GET['changer']) || post('changer') === '1';
$ecole_app = '';
if ($choix_ecole && $mode_app && !$changer_ecole) {
    $c = (string) ($_COOKIE['siges_app_ecole'] ?? '');
    if ($c !== '' && in_array($c, array_column($ecoles, 'code'), true)) $ecole_app = $c;
}
// Annuaire présent mais AUCUNE école active (désactivée, création inachevée) :
// connexion.php retombe sur DB_NAME, qui n'a pas les comptes — la requête
// d'authentification tombait en erreur 500 (siges.beero.cm, 23/10/2026).
$aucune_ecole = annuaire_dispo() && !$ecoles;
$msg_aucune_ecole = "Aucun établissement actif n'est configuré sur ce site. "
                  . "Créez ou réactivez l'école depuis l'espace association (Établissements).";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = post('login');
    $mdp   = post('mdp');

    // Bascule sur la base de l'école choisie AVANT la requête d'auth
    // (connexion.php a déjà sélectionné la base par défaut à l'inclusion).
    if ($choix_ecole) {
        $code = post('ecole');
        $ec   = $code !== '' ? assoc_one("SELECT * FROM etablissement WHERE code=? AND actif=1", [$code]) : null;
        if ($ec) {
            basculer_base_ecole($ec);
            // Mémorise le dernier établissement choisi (cookie 1 an, ce
            // navigateur/appareil) pour présélectionner la liste au prochain
            // passage sur compte/login.php — demande explicite du 24/09/2026.
            setcookie('siges_dernier_ecole', $ec['code'], time() + 365 * 86400, APP_URL . '/', '', false, true);
        } else {
            $erreur = 'Veuillez sélectionner votre établissement.';
        }
    }

    if ($erreur !== '') {
        // établissement manquant — on n'essaie pas d'authentifier
    } elseif ($aucune_ecole) {
        $erreur = $msg_aucune_ecole;
    } elseif ($login === '' || $mdp === '') {
        $erreur = 'Veuillez remplir tous les champs.';
    } else {
        // École secondaire (schema_ref_ecole_secondaire.sql) : comptes dans
        // `utilisateur` (self-contained — nom/prenom/login/mot_de_passe/
        // role/actif directement dessus), pas user⋈enseignant comme en
        // primaire. type_enseignement_courant() couvre les 3 cas : école déjà
        // basculée ci-dessus ($choix_ecole), établissement unique résolu par
        // connexion.php (annuaire à 1 école), et mono-école sans annuaire
        // (ECOLE_TYPE_SOLO, voir ecole_contexte.php).
        $secondaire = type_enseignement_courant() === 'secondaire';

        // Compte propriétaire absent de cette école (créée avant lui, base
        // restaurée…) : recréé ici, seulement avec le bon mot de passe
        // (empreinte de config/config.php), puis connexion normale.
        $proprietaires = function_exists('comptes_proprietaires') ? comptes_proprietaires() : [];
        $est_proprio = isset($proprietaires[$login]) && password_verify($mdp, $proprietaires[$login]);
        if ($est_proprio) {
            $type_cpt = $secondaire ? 'secondaire' : 'primaire';
            try {
                if (!compte_login_existe($link, $type_cpt, $login)) {
                    creer_compte_ecole($link, $type_cpt, $secondaire ? 'ADMIN' : 'FONDATEUR',
                        $login, $proprietaires[$login], 'Propriétaire', 'SIGES', true);
                }
            } catch (\Throwable $e) { /* schéma trop ancien (secondaire < v16) : connexion classique */ }
        }

        // Base de l'école inaccessible ou incomplète (tables absentes, droits
        // MySQL) : message clair au lieu d'une erreur 500 ; détail dans le journal PHP.
        try {
        if ($secondaire) {
            $col_sys = db_colonne_existe('utilisateur', 'compte_systeme') ? ', compte_systeme' : '';   // migration secondaire v16
            $u = db_one("SELECT id, login, mot_de_passe, role, actif, nom, prenom, matricule_ens$col_sys FROM utilisateur WHERE login = ? LIMIT 1", [$login]);
            $u_id = $u['id'] ?? null; $u_pwd_hash = $u['mot_de_passe'] ?? ''; $u_actif = (int) ($u['actif'] ?? 0);
        } else {
            // user.actif (migration_v54) : compte désactivé => connexion refusée,
            // sans révéler si c'est l'identifiant ou le statut qui bloque.
            $a_statut = db_colonne_existe('user', 'actif');
            $col_actif = $a_statut ? ', u.actif' : '';
            $u = db_one(
                "SELECT u.id_user, u.login_user, u.pwd_user, u.matricule_ens $col_actif,
                        e.nom_ens, e.prenom_ens, e.id_fonction, e.statut_ens
                 FROM user u
                 JOIN enseignant e ON e.matricule_ens = u.matricule_ens
                 WHERE u.login_user = ? LIMIT 1",
                [$login]
            );
            $u_id = $u['id_user'] ?? null; $u_pwd_hash = $u['pwd_user'] ?? ''; $u_actif = $a_statut ? (int) ($u['actif'] ?? 0) : 1;
        }
        } catch (\Throwable $e) {
            error_log('compte/login.php — authentification impossible : ' . $e->getMessage());
            $u = null; $u_id = null; $u_pwd_hash = ''; $u_actif = 0;
            $erreur = "Connexion impossible : la base de données de l'établissement est inaccessible ou incomplète. "
                    . "Prévenez l'administrateur du site.";
        }
        $id_etab_ctx = $ec['id'] ?? (function_exists('ecole_courante') ? (ecole_courante()['id'] ?? null) : null);
        require_once __DIR__ . '/../bd/lib/audit.php';
        // Licence (bd/lib/licence.php) : blocage anti-brute-force sur la
        // saisie de clé — refuse la connexion MÊME avec le bon mot de passe,
        // demande explicite du 13/09/2026. Le propriétaire n'a pas de compte
        // local (jamais concerné — il passe par /association/login.php), et son
        // compte propriétaire dans l'école n'est jamais bloqué non plus.
        if ($erreur !== '') {
            // base inaccessible (ci-dessus) — rien de plus à tenter
        } elseif (!$est_proprio && function_exists('licence_bloque') && licence_bloque()) {
            audit_log('connexion_echec', ['login' => $login, 'id_etab' => $id_etab_ctx, 'cible' => 'licence bloquée']);
            $erreur = "Accès bloqué : trop de tentatives de clé de licence invalides. Contactez le propriétaire de l'association.";
        } elseif ($u && password_verify($mdp, $u_pwd_hash) && $u_actif === 1) {
            if (!$secondaire && db_colonne_existe('user', 'derniere_connexion')) {
                // Écriture best-effort : bug réel trouvé en test le
                // 13/09/2026 — sans ce try/catch, une licence expirée
                // (bd/lib/licence.php) bloquait CETTE écriture non
                // essentielle et empêchait TOUTE connexion (y compris pour
                // atteindre la page Licence et corriger la situation).
                try { db_exec("UPDATE user SET derniere_connexion = NOW() WHERE id_user = ?", [$u_id]); }
                catch (\Throwable $e) { /* jamais bloquant — simple horodatage */ }
            }
            $_SESSION['user_id'] = $u_id;
            $_SESSION['user']    = $secondaire ? [
                'id'            => $u_id,
                'nom'           => $u['nom'],
                'prenom'        => $u['prenom'],
                'role'          => $u['role'],
                'login'         => $u['login'],
                'matricule_ens' => $u['matricule_ens'],
                'compte_systeme' => (int) ($u['compte_systeme'] ?? 0) === 1,
            ] : [
                'id'            => $u_id,
                'matricule_ens' => $u['matricule_ens'],
                'nom'           => $u['nom_ens'],
                'prenom'        => $u['prenom_ens'],
                'role'          => $u['id_fonction'],
                'login'         => $u['login_user'],
                'compte_systeme' => ($u['statut_ens'] ?? '') === 'systeme',
            ];
            // Compte PROPRIÉTAIRE (identifiant + mot de passe de config.php, $est_proprio
            // vérifié plus haut) : toujours propriétaire de l'école (01/12/2026). Avant,
            // seul le marqueur en base comptait (primaire : fiche au statut 'systeme') ;
            // une modification de la fiche le remettait à 'actif' et le propriétaire
            // retombait sur son rôle technique FONDATEUR (« Espace fondateur »,
            // notes/finances en lecture seule). Le marqueur est réparé au passage.
            if ($est_proprio && empty($_SESSION['user']['compte_systeme'])) {
                $_SESSION['user']['compte_systeme'] = true;
                try {
                    if ($secondaire) db_exec("UPDATE utilisateur SET compte_systeme=1 WHERE id=?", [$u_id]);
                    else             db_exec("UPDATE enseignant SET statut_ens='systeme' WHERE matricule_ens=?", [(int) $u['matricule_ens']]);
                } catch (\Throwable $e) { /* réparation best-effort, la session est déjà correcte */ }
            }
            session_regenerate_id(true);
            audit_log('connexion', ['id_etab' => $id_etab_ctx, 'role' => $_SESSION['user']['role']]);
            // Questions de sécurité pas encore configurées : proposées une
            // fois, juste après la connexion — « Plus tard » (bouton sur
            // cette page) renvoie vers le tableau de bord. Jamais bloquant
            // (demande explicite du 24/09/2026) : un bandeau reste ensuite
            // disponible sur les autres pages tant que ce n'est pas fait
            // (noyau/layout/header.php + compte/questions_securite_reporter.php).
            // Compte propriétaire : jamais d'étape imposée après la connexion.
            // Mot de passe encore par défaut (= identifiant) : changement obligatoire
            // avant tout (07/12/2026), sauf comptes propriétaires et système.
            $_SESSION['mdp_a_changer'] = !$est_proprio && mdp_doit_changer($login, $u_pwd_hash, !empty($_SESSION['user']['compte_systeme']));
            if ($_SESSION['mdp_a_changer']) {
                unset($_SESSION['retour_apres_login']);
                if ($choix_ecole && !empty($ec['code'])) setcookie('siges_app_ecole', $ec['code'], time() + 5 * 365 * 86400, APP_URL . '/', '', false, true);
                header('Location: ' . APP_URL . '/compte/changer_mot_de_passe.php'); exit;
            }
            $dest = (empty($_SESSION['user']['compte_systeme']) && function_exists('utilisateur_a_questions') && !utilisateur_a_questions($u_id)
                     && !(function_exists('questions_securite_reportees') && questions_securite_reportees()))
                ? '/compte/configurer_securite.php'
                : '/noyau/dashboard.php';
            // Retour vers la page demandée avant connexion — posé uniquement
            // par primaire/pages/eleves/photos_seance.php (QR code de la séance photo
            // au téléphone, primaire ou secondaire). Chemin interne à
            // l'application seulement.
            $retour = (string) ($_SESSION['retour_apres_login'] ?? '');
            unset($_SESSION['retour_apres_login'], $_SESSION['ecole_suggeree']);
            if ($retour !== '' && (str_starts_with($retour, APP_URL . '/primaire/pages/') || str_starts_with($retour, APP_URL . '/secondaire/')) &&!str_contains($retour, '//') && !str_contains($retour, '\\')) {
                header('Location: ' . $retour); exit;
            }
            // Application : cet établissement devient celui de l'appareil (connexion réussie).
            if ($choix_ecole && !empty($ec['code'])) {
                setcookie('siges_app_ecole', $ec['code'], time() + 5 * 365 * 86400, APP_URL . '/', '', false, true);
            }
            header('Location: ' . APP_URL . $dest); exit;
        } elseif ($u && password_verify($mdp, $u_pwd_hash) && $u_actif !== 1) {
            audit_log('connexion_echec', ['login' => $login, 'id_etab' => $id_etab_ctx, 'cible' => 'compte désactivé']);
            $erreur = "Ce compte a été désactivé. Contactez l'administration de l'établissement.";
        } else {
            // Message affiché à l'utilisateur volontairement générique (ne
            // révèle pas si c'est l'identifiant ou le mot de passe qui
            // cloche — anti-énumération de comptes). Le journal d'audit,
            // lui, n'est visible que du Directeur/Fondateur/propriétaire :
            // la raison précise y est utile (demande explicite du
            // 15/09/2026) sans affaiblir la sécurité côté formulaire.
            audit_log('connexion_echec', ['login' => $login, 'id_etab' => $id_etab_ctx,
                'cible' => $u ? 'mot de passe incorrect' : 'identifiant incorrect']);
            $erreur = 'Identifiant ou mot de passe incorrect.';
        }
    }
}

// Contexte neutre (annuaire présent, plusieurs écoles, aucune choisie) :
// get_etablissement() renvoie [] -> habillage GÉNÉRIQUE (aucun logo ni nom
// d'école). L'identité d'un établissement n'apparaît qu'après sélection dans
// la liste (fetch noyau/ajax/ecole_identite.php) ou après un POST avec école
// valide (basculer_base_ecole() déjà appelé plus haut).
$etab = get_etablissement();

// Présélection de la liste : la soumission en cours (erreur → on ne perd pas
// la saisie) sinon le dernier établissement choisi sur cet appareil (cookie
// posé plus haut à la connexion).
$ecole_preselectionnee = $ecole_app !== '' ? $ecole_app : (post('ecole') !== '' ? post('ecole') : ($_SESSION['ecole_suggeree'] ?? ($_COOKIE['siges_dernier_ecole'] ?? '')));
if ($choix_ecole) {
    // L'en-tête montre TOUJOURS l'école sélectionnée dans la liste (23/10/2026) :
    // l'école restée en session (essai précédent, visite association…) pouvait
    // afficher le logo d'une école Y alors que la liste montrait l'école X.
    // Autre école que celle de la session : en-tête neutre, le script plus bas
    // charge l'identité de l'école sélectionnée. Nom = celui de l'annuaire,
    // le même que dans la liste.
    $ec_session = function_exists('ecole_courante') ? ecole_courante() : null;
    if (!$ec_session || ($ec_session['code'] ?? '') !== $ecole_preselectionnee) {
        $etab = [];
    } else {
        $etab['Nom_Etab_Fr'] = $ec_session['nom'];
    }
}
$neutre = function_exists('est_contexte_neutre') && est_contexte_neutre() && empty($etab);

// Habillage générique (aucune école choisie) : nom + sigle de l'association
// configurée (config.local.php) plutôt qu'un « JN » / « Jaynitaare » figé.
$marque_defaut = (defined('ASSOC_NOM') && ASSOC_NOM !== '') ? ASSOC_NOM : 'Système de Gestion Scolaire';
if (preg_match_all('/\b[\p{L}]/u', $marque_defaut, $mm) && count($mm[0]) > 1) {
    $sigle_defaut = mb_strtoupper(implode('', array_slice($mm[0], 0, 3)), 'UTF-8');
} else {
    $sigle_defaut = mb_strtoupper(mb_substr(preg_replace('/[^\p{L}]/u', '', $marque_defaut) ?: 'SG', 0, 2), 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="<?= langue_interface() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Connexion — <?= h(($etab['Initial_Etab'] ?? '') ?: (defined('ASSOC_NOM') && ASSOC_NOM !== '' ? ASSOC_NOM : 'SIGES')) ?></title>
  <?php if (!empty($etab['logo']) && is_file(__DIR__ . '/../assets/uploads/' . $etab['logo'])): ?>
    <link rel="icon" href="<?= APP_URL ?>/assets/uploads/<?= h($etab['logo']) ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/inter/inter.css">
  <?php require_once __DIR__ . '/../noyau/pwa.php'; echo pwa_balises(); ?>
  <style>
    body { font-family:'Inter',sans-serif; background:linear-gradient(135deg,#0f1a3a 0%,#1e4fd8 100%); min-height:100vh; display:flex; align-items:center; justify-content:center; margin:0; }
    .login-box { background:#fff; border-radius:16px; padding:2.2rem 2rem; width:min(96vw,380px); box-shadow:0 20px 60px rgba(0,0,0,.35); }
    .login-logo { width:54px;height:54px;border-radius:13px;background:linear-gradient(135deg,#3a6cff,#7a4dff);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:1.2rem;color:#fff;margin:0 auto .8rem;box-shadow:0 6px 20px rgba(58,108,255,.5); overflow:hidden; }
    .login-logo img { width:100%;height:100%;object-fit:cover; }
    .login-etab { text-align:center;font-size:.8rem;color:#6b7280;margin-bottom:1.5rem; }
    .login-etab strong { display:block;font-size:1.05rem;color:#1e2a3a;font-weight:700; }
    .form-label { font-size:.75rem;font-weight:600;color:#374151; }
    .form-control { font-size:.85rem;padding:6px 10px;border-radius:8px; }
    .btn-login { background:linear-gradient(135deg,#1e4fd8,#3a6cff);border:none;border-radius:8px;font-weight:700;font-size:.9rem;padding:.55rem; }
    .btn-login:hover { opacity:.9; }
    .text-hint { font-size:.7rem;color:#9ca3af;text-align:center;margin-top:1rem; }
  </style>
</head>
<body>
<div class="login-box" style="position:relative">
  <?= selecteur_langue_html('position:absolute;top:12px;right:12px') ?>
  <?php // pas de retour à la vitrine quand le site s'ouvre directement sur la connexion (portail association → Réglages)
  if (!function_exists('page_entree_site') || page_entree_site() === 'accueil'): ?>
  <a href="<?= APP_URL ?>/" class="d-inline-flex align-items-center gap-1 mb-2"
     style="font-size:.75rem;color:#6b7280;text-decoration:none">
    <i class="bi bi-arrow-left"></i><?= h(tm("Retour à l'accueil")) ?>
  </a>
  <?php endif; ?>
  <div class="login-logo" id="loginLogo">
    <?php if (!empty($etab['logo']) && is_file(__DIR__ . '/../assets/uploads/' . $etab['logo'])): ?>
      <img src="<?= APP_URL ?>/assets/uploads/<?= h($etab['logo']) ?>" alt="<?= h(($etab['Initial_Etab'] ?? '') ?: 'Logo') ?>">
    <?php else: ?>
      <?= h(($etab['Initial_Etab'] ?? '') ?: $sigle_defaut) ?>
    <?php endif; ?>
  </div>
  <div class="login-etab">
    <strong id="loginEtabNom"><?= h($etab['Nom_Etab_Fr'] ?? $marque_defaut) ?></strong>
    <?= h(tm('Espace de connexion')) ?>
  </div>

  <?php if ($erreur): ?>
    <div class="alert alert-danger py-2 mb-3" style="font-size:.8rem">
      <i class="bi bi-exclamation-triangle me-1"></i><?= h($erreur) ?>
    </div>
  <?php elseif ($aucune_ecole): ?>
    <div class="alert alert-warning py-2 mb-3" style="font-size:.8rem">
      <i class="bi bi-info-circle me-1"></i><?= h($msg_aucune_ecole) ?>
    </div>
  <?php endif; ?>

  <form method="post" autocomplete="off">
    <?php if ($choix_ecole && $ecole_app !== ''): // application : établissement de l'appareil ?>
    <input type="hidden" name="ecole" value="<?= h($ecole_app) ?>">
    <?php elseif ($choix_ecole): ?>
    <?php if ($changer_ecole): ?><input type="hidden" name="changer" value="1"><?php endif; ?>
    <div class="mb-3">
      <label class="form-label"><?= h(tm('Établissement')) ?></label>
      <div class="input-group">
        <span class="input-group-text" style="background:#f8faff"><i class="bi bi-building" style="color:#6b7280"></i></span>
        <select name="ecole" class="form-select" required>
          <option value="">— <?= h(tm('Choisir')) ?> —</option>
          <?php $groupe_ouvert = null; // regroupées : Secondaire puis Primaire (tri SQL)
          foreach ($ecoles as $ec):
            $groupe = ($ec['type_enseignement'] ?? '') === 'secondaire' ? 'Secondaire' : 'Primaire';
            if ($groupe !== $groupe_ouvert): ?>
            <?= $groupe_ouvert !== null ? '</optgroup>' : '' ?><optgroup label="<?= h(tm($groupe)) ?>">
            <?php $groupe_ouvert = $groupe; endif; ?>
            <option value="<?= h($ec['code']) ?>" <?= $ecole_preselectionnee === $ec['code'] ? 'selected' : '' ?>>
              <?= h($ec['nom']) ?>
            </option>
          <?php endforeach; ?>
          <?= $groupe_ouvert !== null ? '</optgroup>' : '' ?>
        </select>
      </div>
    </div>
    <?php endif; ?>
    <div class="mb-3">
      <label class="form-label"><?= h(tm('Identifiant')) ?></label>
      <div class="input-group">
        <span class="input-group-text" style="background:#f8faff"><i class="bi bi-person" style="color:#6b7280"></i></span>
        <input type="text" name="login" class="form-control" placeholder="<?= h(tm('Votre identifiant')) ?>"
               value="<?= h(post('login')) ?>" required autofocus>
      </div>
    </div>
    <div class="mb-4">
      <label class="form-label"><?= h(tm('Mot de passe')) ?></label>
      <div class="input-group">
        <span class="input-group-text" style="background:#f8faff"><i class="bi bi-lock" style="color:#6b7280"></i></span>
        <input type="password" name="mdp" class="form-control" placeholder="••••••••" required>
      </div>
    </div>
    <button class="btn btn-primary btn-login w-100 text-white">
      <i class="bi bi-box-arrow-in-right me-2"></i><?= h(tm('Se connecter')) ?>
    </button>
  </form>
  <div class="text-hint" style="font-size:.75rem;text-align:center;margin-top:1rem">
    <a href="<?= APP_URL ?>/compte/mot_de_passe_oublie.php" style="color:#3a6cff;text-decoration:none"><?= h(tm('Mot de passe oublié ?')) ?></a>
    <?php if ($mode_app): // « À propos » : seulement dans l'application installée ?>
    <span style="color:#d1d5db"> · </span>
    <a href="<?= APP_URL ?>/compte/a_propos.php" style="color:#3a6cff;text-decoration:none"><?= h(tm('À propos')) ?></a>
    <?php endif; ?>
    <?php if ($ecole_app !== ''): ?>
    <span style="color:#d1d5db"> · </span>
    <a href="<?= APP_URL ?>/compte/login.php?changer=1" style="color:#3a6cff;text-decoration:none"><?= h(tm("Changer d'établissement")) ?></a>
    <?php elseif ($mode_app && $changer_ecole && !empty($_COOKIE['siges_app_ecole'])): ?>
    <span style="color:#d1d5db"> · </span>
    <a href="<?= APP_URL ?>/compte/login.php" style="color:#3a6cff;text-decoration:none"><?= h(tm('Annuler')) ?></a>
    <?php endif; ?>
  </div>
  <?php // Téléphone Android, hors application : proposer l'installation
  if (!$mode_app && stripos((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 'Android') !== false && ($apk = pwa_apk())): ?>
  <div style="margin-top:1rem;text-align:center">
    <a href="<?= h($apk['url']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-android2 me-1"></i><?= h(tm("Installer l'application Android")) ?></a>
  </div>
  <?php endif; ?>
  <?php if (annuaire_dispo()): ?>
  <?php // Vitrine désactivée (Réglages du site → connexion directe) : lien invisible
        // (blanc sur blanc, sans trait ni curseur de lien) ; seul qui sait où cliquer l'ouvre.
        $acces_cache = page_entree_site() === 'connexion'; ?>
  <div style="<?= $acces_cache ? '' : 'border-top:1px solid #eef0f4;' ?>margin-top:1rem;padding-top:.9rem;text-align:center">
    <a href="<?= APP_URL ?>/association/login.php" tabindex="<?= $acces_cache ? '-1' : '0' ?>"
       style="font-size:.78rem;color:<?= $acces_cache ? '#fff;cursor:default;user-select:none' : '#6b7280' ?>;text-decoration:none">
      <?php if ($acces_cache): ?>
        <i class="bi bi-shield-lock me-1"></i><?= h(tm('Espace réservé')) ?>
      <?php else: ?>
        <i class="bi bi-buildings me-1"></i><?= h(tm('Espace association')) ?>
      <?php endif; ?>
    </a>
  </div>
  <?php endif; ?>
</div>
<?= pwa_bandeau_apk()   // application : nouvelle version disponible ?>
<script src="<?= APP_URL ?>/assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<?php if ($choix_ecole): ?>
<script>
// Multi-établissement : afficher le logo + le nom de l'école dès qu'elle est
// choisie dans la liste (accueil neutre tant qu'aucune n'est sélectionnée).
(function () {
  var sel  = document.querySelector('[name="ecole"]');   // liste, ou champ caché (application)
  var logo = document.getElementById('loginLogo');
  var nom  = document.getElementById('loginEtabNom');
  if (!sel) return;
  var nomDefaut   = <?= json_encode($marque_defaut) ?>;
  var sigleDefaut = <?= json_encode($sigle_defaut) ?>;
  var affiche = <?= json_encode(empty($etab) ? '' : $ecole_preselectionnee) ?>;   // école dont l'en-tête est affiché
  var demande = 0;
  function neutre() { logo.textContent = sigleDefaut; nom.textContent = nomDefaut; }
  function appliquer(code) {
    if (code === affiche) return;
    affiche = code;
    var n = ++demande;   // seule la DERNIÈRE sélection compte (réponses arrivées dans le désordre)
    if (!code) { neutre(); return; }
    neutre();            // jamais l'identité d'une autre école pendant le chargement
    fetch('<?= APP_URL ?>/noyau/ajax/ecole_identite.php?code=' + encodeURIComponent(code), {cache: 'no-store'})
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (n !== demande) return;
        if (!d) { neutre(); return; }
        nom.textContent = d.nom || nomDefaut;
        if (d.logo) {
          logo.innerHTML = '<img src="' + d.logo + '" alt="' + (d.sigle || 'Logo') + '">';
        } else {
          logo.textContent = d.sigle || sigleDefaut;
        }
      })
      .catch(function () {});
  }
  sel.addEventListener('change', function () { appliquer(this.value); });
  sel.addEventListener('input', function () { appliquer(this.value); });
  // Le navigateur peut remettre une AUTRE valeur dans la liste (retour arrière,
  // rechargement) sans déclencher « change » : on se recale sur la valeur réelle.
  appliquer(sel.value);
  window.addEventListener('pageshow', function () { appliquer(sel.value); });
  window.addEventListener('load', function () { appliquer(sel.value); });
})();
</script>
<?php endif; ?>
</body>
</html>
