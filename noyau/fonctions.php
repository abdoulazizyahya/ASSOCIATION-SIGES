<?php
// ── Fonctions utilitaires globales ────────────────────────────
// Adapté du projet ABZ_MBE (mêmes conventions : mysqli préparé via
// connexion.php, CSRF, sessions, flash) mais branché sur le VRAI schéma de
// jaynitaare_v2_bd (colonnes Mat_elv/IDClasses/val_annee...), pas sur celui
// d'ABZ_MBE — ce sont deux systèmes différents (décision explicite, voir
// prompt_continuite_jaynitaare_v2.md).
require_once __DIR__ . '/../bd/lib/pdf_outils.php';   // pdf_logo_cadre(), pdf_lignes_ajustees()
require_once __DIR__ . '/chemins_historiques.php';             // chemin_actuel() : chemins de pages stockés en base

// ── Champs de formulaire encodés (pare-feu de l'hébergeur) ────────────
// Le pare-feu ModSecurity (OWASP CRS) de l'hébergeur mutualisé (Camoo)
// rejetait en 403 des enregistrements ordinaires (fiche élève…) en prenant
// un texte saisi pour une injection SQL (« SQLI=5 », constaté le
// 02/10/2026). noyau/layout/footer.php regroupe donc, juste avant l'envoi, les
// champs texte d'un formulaire POST dans UN champ `_formb64` (base64 d'une
// liste [nom, valeur]) que le pare-feu ne sait pas interpréter ; on le
// redéploie ici dans $_POST, exactement comme PHP l'aurait fait (parse_str
// gère nom[], nom[cle]…). Les pages n'ont rien à changer. Sans JavaScript
// ou pour un formulaire exclu (data-sans-encodage), rien ne change.
if (!empty($_POST['_formb64']) && is_string($_POST['_formb64'])) {
    $paires = json_decode((string) base64_decode($_POST['_formb64'], true), true);
    unset($_POST['_formb64'], $_REQUEST['_formb64']);
    if (is_array($paires)) {
        $morceaux = [];
        foreach ($paires as $p) {
            if (is_array($p) && count($p) === 2 && is_string($p[0]) && $p[0] !== '' && is_scalar($p[1])) {
                $morceaux[] = rawurlencode($p[0]) . '=' . rawurlencode((string) $p[1]);
            }
        }
        parse_str(implode('&', $morceaux), $decode);
        // Ce qui est arrivé EN CLAIR (csrf, bouton cliqué ajouté après coup
        // par soumettreFormulaireAjax…) reste prioritaire.
        $_POST    = array_replace_recursive($decode, $_POST);
        $_REQUEST = array_replace_recursive($decode, $_REQUEST);
    }
    unset($paires, $morceaux, $decode, $p);
}

// ── Signature numérique : décision du PROPRIÉTAIRE par type de document ──
// (24/10/2026) Le propriétaire choisit, dans le portail association
// (association/signatures_documents.php), les documents qui portent la
// signature numérique (ex. bulletin : non ; PV, relevé, tableau d'honneur :
// oui). Catégorie activée : signature automatique, le paramètre GET
// « signature » que lit chaque document est fixé ici. Catégorie non activée
// (16/12/2026) : jamais automatique, mais la personne qui imprime peut la
// demander en cochant la case de l'aperçu ; réservé au personnel connecté
// (signature_poser()). La position reste réglable dans les deux cas.
// Documents du personnel (attestation, prise de service) : hors règle, ils
// suivent le circuit de validation (Paramètres → Documents enseignants).
const SIGNATURE_CATEGORIES = [
    'bulletin'        => ['Bulletins de notes',            true,  ['/bulletins/pdf', 'primaire/pdf/bulletin_']],
    'pv'              => ['PV de conseil de classe',       true,  ['conseil_classe/pdf.php', 'primaire/pdf/conseil_pv']],
    'releve'          => ['Relevés de notes',              true,  ['conseil_classe/pdf_releve', 'conseil_classe/excel_releve', 'primaire/pdf/releve_notes', 'notes/pdf_releve']],
    'tableau_honneur' => ['Tableaux d\'honneur',           true,  ['tableau_honneur/pdf_certificat', 'certificat_tableau_honneur']],
    'statistiques'    => ['Fiches et rapports statistiques', true, ['statistiques/pdf_', 'statistiques/excel_', 'statistiques_arabe/excel_', 'primaire/pdf/statistiques', 'fiche_statistique_classe']],
    'resultats'       => ['Résultats annuels / meilleurs élèves', true, ['/pdf/resultat_', 'resultat_annuel/excel', 'resultat_annuel_arabe/excel']],
    'scolarite'       => ['Certificats de scolarité, cartes, fiches et listes d\'élèves', true, ['certificat_scolarite', '/pdf/cartes.php', '/pdf/fiche_eleve', '/pdf/liste_eleves']],
    'finances'        => ['Rapports financiers (paiements, dépenses)', true, ['paiements/pdf_', 'primaire/pdf/finances_', 'primaire/pdf/depenses_', 'finances/excel_', 'depenses/excel_']],
    'billet'          => ['Billets (entrée, sortie, absence, autorisation…)', true, ['billets/pdf.php']],
];
/** Valeurs par défaut tant que le propriétaire n'a rien enregistré (exemple de la demande du 24/10/2026). */
const SIGNATURE_DEFAUTS = ['bulletin' => 0, 'pv' => 1, 'releve' => 1, 'tableau_honneur' => 1, 'statistiques' => 1,
                           'resultats' => 0, 'scolarite' => 0, 'finances' => 0, 'billet' => 0];

/** Catégorie du document généré par le script $chemin (SCRIPT_NAME par défaut), ou null. */
function signature_categorie(?string $chemin = null): ?string {
    $chemin = str_replace('\\', '/', $chemin ?? ($_SERVER['SCRIPT_NAME'] ?? ''));
    foreach (SIGNATURE_CATEGORIES as $cat => [, , $motifs]) {
        foreach ($motifs as $m) if (str_contains($chemin, $m)) return $cat;
    }
    return null;
}

/** Politique en vigueur : [catégorie => bool]. */
function signature_politique(): array {
    static $p = null;
    if ($p !== null) return $p;
    $enr = function_exists('assoc_param') ? json_decode((string) assoc_param('signature_documents', ''), true) : null;
    $p = [];
    foreach (SIGNATURE_DEFAUTS as $cat => $def) $p[$cat] = (bool) (is_array($enr) && array_key_exists($cat, $enr) ? $enr[$cat] : $def);
    return $p;
}

/** Classe CSS de la case « Signature numérique » d'une page : visible seulement si la signature y est au choix. */
function signature_case_classe(string $cat): string {
    return signature_politique()[$cat] ? '' : 'sig-libre';
}

if (($__cat_sig = signature_categorie()) !== null) {
    $_GET['signature'] = signature_politique()[$__cat_sig] || ($_GET['signature'] ?? '') === '1' ? '1' : '0';
}
// Fenêtre « Ajuster la position » (signature_pos=1) : le document parcourt ses
// emplacements de signature mais n'y dessine rien — il les annonce dans l'en-tête
// X-Signatures (signature_poser()), et la fenêtre pose les images par-dessus pour
// les déplacer (noyau/layout/footer.php). Les reçus ont un paramètre par signataire.
if (($_GET['signature_pos'] ?? '') === '1') {
    foreach (['signature', 'sig_intendant', 'sig_chef_etablissement', 'sig_president_apee', 'sig_tresorier_apee'] as $__p) $_GET[$__p] = '1';
    unset($__p);
}
unset($__cat_sig);

// Démarre la session si pas déjà démarrée
// Nom de cookie + path dédiés à CETTE application : plusieurs projets PHP
// indépendants tournent sur le même hôte (localhost/ABZ_MBE/, .../LAM_ABZ/,
// .../jaynitaare_v2/...). Par défaut PHP utilise le même nom de cookie
// (PHPSESSID) avec path=/ pour tout le monde -> le navigateur envoie le même
// cookie à toutes ces applications, la dernière visitée écrasant la session
// des autres. On isole donc explicitement le cookie de session par nom ET
// par chemin, avant tout session_start() (les paramètres de cookie doivent
// être fixés avant le démarrage de la session).
function session_init() {
    if (session_status() === PHP_SESSION_NONE) {
        session_name('JAYNITAARE_SESSID');
        session_set_cookie_params([
            'path'     => APP_URL . '/',
            'httponly' => true,
            'samesite' => 'Lax',
            // HTTPS (en ligne) : cookie jamais envoyé en clair (01/11/2026) ; LAN en HTTP inchangé.
            'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                          || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https',
        ]);
        session_start();
    }
}

// ── Adresse réseau du serveur (QR codes de vérification) ──────────────
// $_SERVER['HTTP_HOST'] vaut "localhost" quand l'application est ouverte
// depuis le poste serveur lui-même — une valeur inutilisable dans un QR
// code : un téléphone qui scanne "localhost" essaie de se connecter à
// LUI-MÊME, pas au serveur (échec silencieux au niveau réseau, ou pire —
// si un autre service y répond — une page/erreur incohérente). Utilisée
// par les *_verif_base_url() de primaire/pdf/verif_*_lib.php pour construire les
// URLs encodées dans les QR des bulletins/reçus/attestations.
//
// Retourne l'hôte à utiliser : inchangé si ce n'est pas localhost/127.0.0.1
// (accès déjà via une vraie adresse réseau) ; sinon la constante
// SERVEUR_LAN_HOST si définie dans config/config.php (à ne renseigner QUE si le
// serveur a une IP LAN fixe — sinon la laisser commentée : une valeur figée
// devient fausse dès que le réseau change et fait échouer tous les scans) ;
// sinon détection automatique de l'IP LAN réelle de la machine.
function hote_verif_reseau(): string {
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $nom_hote = explode(':', $host)[0]; // retire un éventuel :port
    if (!in_array($nom_hote, ['localhost', '127.0.0.1', '::1'], true)) {
        return $host; // déjà une vraie adresse réseau — inchangé
    }
    if (defined('SERVEUR_LAN_HOST') && SERVEUR_LAN_HOST !== '') {
        return SERVEUR_LAN_HOST;
    }
    $ip = detecter_ip_lan();
    return $ip ?? $host;
}

// Détection de l'IP LAN réelle de la machine (interface qui porte la route
// par défaut — celle qu'un téléphone sur le même WiFi doit joindre).
// Recalculée à chaque appel PENDANT une requête donnée mais mémoïsée pour
// cette requête (static) : le réseau ne change pas en cours de requête, mais
// il PEUT changer entre deux générations de documents (partage de connexion
// coupé/rétabli, changement de WiFi...) — c'est justement le cas à gérer.
function detecter_ip_lan(): ?string {
    static $cache = false;
    if ($cache !== false) return $cache;

    $valide = static function ($ip): bool {
        return is_string($ip)
            && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            && !str_starts_with($ip, '127.')
            && $ip !== '0.0.0.0';
    };

    // 1) Socket UDP "connecté" vers une cible externe : AUCUN paquet n'est
    //    réellement émis (UDP sans handshake), mais l'OS choisit l'interface
    //    de sortie selon la table de routage et lui attribue une IP locale
    //    qu'on lit ici. Fonctionne SANS Internet tant qu'une passerelle est
    //    configurée (cas normal en WiFi/LAN, même box sans accès Internet).
    foreach (['8.8.8.8:53', '1.1.1.1:53', '192.168.1.1:53'] as $cible) {
        $s = @stream_socket_client("udp://$cible", $errno, $errstr, 1);
        if (!$s) continue;
        $nom = @stream_socket_get_name($s, false); // "IP:port"
        fclose($s);
        if ($nom && ($pos = strrpos($nom, ':')) !== false) {
            $ip = substr($nom, 0, $pos);
            if ($valide($ip)) return $cache = $ip;
        }
    }

    // 2) Repli : résolution du nom d'hôte de la machine.
    $ip = @gethostbyname(gethostname());
    if ($valide($ip)) return $cache = $ip;

    // 3) Dernier repli (Windows) : première IPv4 privée retournée par ipconfig.
    if (stripos(PHP_OS, 'WIN') === 0) {
        $sortie = @shell_exec('ipconfig');
        if ($sortie && preg_match_all('/IPv4[^:]*:\s*([0-9]{1,3}(?:\.[0-9]{1,3}){3})/i', $sortie, $m)) {
            foreach ($m[1] as $ip) {
                if ($valide($ip)) return $cache = $ip;
            }
        }
    }

    return $cache = null;
}

// Page d'erreur conviviale pour un échec de GÉNÉRATION de PDF (FPDF/TCPDF
// lève une Exception standard en cas de souci — image en cache corrompue/
// incomplète, etc., voir hote_verif_reseau() ci-dessus) — à utiliser dans un
// catch(Throwable) enveloppant la génération, dans TOUT fichier PDF
// accessible publiquement via un jeton "vh" (scan de QR code : bulletins,
// reçus, attestations, tableau d'honneur...). Un visiteur anonyme ne doit
// JAMAIS voir un fatal error brut ; le personnel connecté voit en plus le
// message technique. Termine toujours la requête (never revient).
function pdf_erreur_generation(Throwable $e) {
    error_log('[PDF] ' . ($_SERVER['REQUEST_URI'] ?? '') . ' : ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    $connecte = est_connecte();
    $adresse_reseau = 'http://' . hote_verif_reseau() . APP_URL . '/';
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Document indisponible — <?= h(APP_NOM) ?></title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
  <style>
    body { background:#0f1a3a; min-height:100vh; display:flex; align-items:center; justify-content:center; font-family:system-ui,sans-serif; }
    .verif-card { background:#fff; border-radius:16px; padding:2.2rem 1.8rem; max-width:460px; width:92%; text-align:center; box-shadow:0 10px 40px rgba(0,0,0,.35); }
    .verif-icon { font-size:3.2rem; }
  </style>
</head>
<body>
  <div class="verif-card">
    <div class="verif-icon text-warning"><i class="bi bi-wifi-off"></i></div>
    <h4 class="mt-2 mb-2">Document momentanément indisponible</h4>
    <p class="text-muted mb-2">
      Si vous avez scanné ce code depuis un téléphone ou une tablette,
      vérifiez qu'il est bien connecté au <strong>même réseau Wi-Fi</strong> que
      l'ordinateur de l'établissement, puis réessayez.
    </p>
    <p class="text-muted mb-3" style="font-size:.85rem">
      Depuis un appareil déjà sur ce réseau, utilisez toujours cette adresse
      (pas « localhost », qui ne fonctionne que sur l'ordinateur lui-même) :<br>
      <code><?= h($adresse_reseau) ?></code>
    </p>
    <?php if ($connecte): ?>
    <div class="alert alert-light border text-start" style="font-size:.78rem">
      <strong>Détail technique (visible car connecté) :</strong><br>
      <?= h($e->getMessage()) ?>
    </div>
    <?php endif; ?>
  </div>
</body>
</html>
    <?php
    exit;
}

// ── Authentification ─────────────────────────────────────────
// $_SESSION['user'] = ['id'=>id_user, 'matricule_ens'=>.., 'nom'=>.., 'prenom'=>..,
//                       'role'=>id_fonction ('DIRECTEUR'|'ENSEIGNANT'|'SECRETAIRE'), 'login'=>..]

function est_connecte(): bool {
    session_init();
    return !empty($_SESSION['user_id']);
}

// Configuration des 2 questions secrètes obligatoire dès la 1ère connexion
// (demande explicite du 22/08/2026, même principe qu'ABZ_MBE) : tant qu'un
// compte n'a pas ses 2 questions, exiger_connexion() le redirige vers
// compte/configurer_securite.php avant de le laisser accéder à quoi que ce soit
// d'autre. Liste d'exemption courte et explicite (jamais de boucle de
// redirection possible) : la page de configuration elle-même et la
// déconnexion.
function exiger_connexion(): void {
    // Membre de l'association en visite lecture seule (est entré dans une
    // école depuis le portail association/) : session valide, pas de compte
    // user local, pas de questions secrètes à configurer.
    if (function_exists('est_visite_association') && est_visite_association()) {
        return;
    }
    if (!est_connecte()) {
        header('Location: ' . APP_URL . '/compte/login.php');
        exit;
    }
    $script_courant = basename($_SERVER['SCRIPT_NAME'] ?? '');
    // Licence (bd/lib/licence.php) : blocage anti-brute-force — coupe une
    // session DÉJÀ OUVERTE immédiatement (pas seulement à la prochaine
    // connexion, voir compte/login.php pour ce cas-là), demande explicite du
    // 13/09/2026. Seule exemption : se déconnecter reste toujours possible.
    if ($script_courant !== 'logout.php' && function_exists('licence_bloque') && licence_bloque()) {
        session_destroy();
        header('Location: ' . APP_URL . '/compte/login.php?bloque=1');
        exit;
    }
    // Questions secrètes (récupération de mot de passe) : DÉSORMAIS
    // facultatives, jamais bloquantes (demande explicite du 24/09/2026 —
    // avant cette date, redirection forcée côté primaire tant que non
    // configurées ; côté secondaire, absentes du tout). Un bandeau
    // dismissible (noyau/layout/header.php) invite à les configurer sans empêcher
    // l'accès aux pages — voir compte/configurer_securite.php, utilisateur_a_questions().
    // Privilèges par utilisateur / règle centrale / rôle sans accès à ce
    // menu : NE bloque plus la page (demande explicite du 11/09/2026 — un
    // menu « retiré » doit rester consultable, seule l'écriture disparaît).
    // Voir acces_page_lecture_seule(), consultée par est_lecture_seule().
    // Mot de passe par défaut (07/12/2026) : JAMAIS bloquant (demande du
    // propriétaire, 07/12/2026, après le blocage des utilisateurs de l'APK).
    // compte/login.php conduit à compte/changer_mot_de_passe.php juste après la
    // connexion (« Plus tard » y donne accès au système), puis un bandeau
    // (noyau/layout/header.php) le rappelle sur chaque page tant que ce n'est pas fait.
}

/**
 * Changement de mot de passe obligatoire à la connexion (07/12/2026) : le mot de
 * passe est encore celui donné à la création ou à la réinitialisation du compte,
 * c'est-à-dire l'identifiant lui-même (règle de tous les comptes SIGES créés ou
 * remis à zéro). Jamais pour les comptes propriétaires (config.php : le
 * propriétaire et abz) ni pour un compte système.
 */
function mdp_doit_changer(string $login, string $hash, bool $compte_systeme = false): bool {
    if ($compte_systeme || $login === '' || $hash === '') return false;
    $proprietaires = function_exists('comptes_proprietaires') ? comptes_proprietaires() : [];
    foreach (array_keys($proprietaires) as $p) if (strcasecmp($p, $login) === 0) return false;
    return password_verify($login, $hash) || password_verify(mb_strtolower($login), $hash);
}

// ── Privilèges par utilisateur (menus / sous-menus retirés) ──────────
//  Le Directeur — ou un superadmin association entré en écriture — peut
//  RETIRER à un compte l'accès à un groupe de menu entier ('grp:Nom') ou à
//  une entrée précise (son url). Deny-list : une ligne dans
//  acces_utilisateur = une clé refusée ; aucune ligne = accès complet
//  selon le rôle (comportement historique). Ne concerne QUE les comptes
//  école locaux — jamais une visite association ni le FONDATEUR (qui
//  voient déjà tout en lecture seule). UI : primaire/pages/utilisateurs/acces.php.

/** Définition unique du menu latéral (noyau/layout/menu.php), avec cache statique. */
function menu_definition(): array {
    static $m = null;
    if ($m === null) {
        $secondaire = function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire';
        $m = require __DIR__ . ($secondaire ? '/layout/menu_secondaire.php' : '/layout/menu.php');
    }
    return $m;
}

/**
 * Clés (grp:… ou url) refusées à un compte.
 * [] si aucun refus, si la table n'existe pas encore (migration v53 non
 * appliquée) ou si l'appelant n'est pas un compte école local.
 */
function acces_refuses_utilisateur(?int $id_user = null): array {
    static $cache = [];
    $id_user = $id_user ?? (int) ($_SESSION['user_id'] ?? 0);
    if ($id_user <= 0) return [];
    if (array_key_exists($id_user, $cache)) return $cache[$id_user];
    $refuses = [];
    try {
        foreach (db_all("SELECT cle FROM acces_utilisateur WHERE id_user=?", [$id_user]) as $r) {
            $refuses[chemin_actuel($r['cle'])] = true;   // clés d'avant la réorganisation
        }
    } catch (\Throwable $e) {
        // table pas encore migrée — aucune restriction
    }
    return $cache[$id_user] = $refuses;
}

/**
 * Le groupe / l'entrée de menu donnés sont-ils autorisés au compte connecté ?
 * Utilisé par noyau/layout/header.php pour masquer les entrées retirées.
 */
function menu_acces_autorise(string $groupe, string $url): bool {
    // Visite association « Administrateur » : accès complet, hors module
    // Privilèges (inchangé). Membre/Superviseur : DÉSORMAIS soumis à ce
    // module comme n'importe quel rôle (Utilisateurs/Paramètres masqués par
    // défaut, voir assoc_seeder_masque_visite()) — demande du 23/09/2026.
    if (function_exists('est_visite_association_administrateur') && est_visite_association_administrateur()) return true;
    if (function_exists('est_proprietaire_ecole') && est_proprietaire_ecole()) return true;   // compte propriétaire : tout le menu
    // Règle « Privilèges » centrale : 'masque' cache l'entrée pour ce
    // rôle/compte (y compris le fondateur). 'lecture'/'ecriture' = octroi,
    // géré côté header.php (révèle une entrée hors périmètre de rôle).
    if (function_exists('niveau_central') && niveau_central($groupe, $url) === 'masque') return false;
    // La deny-list locale par compte (acces_utilisateur) ne masque plus le
    // menu (demande explicite du 11/09/2026) : l'entrée reste visible et
    // cliquable, seule l'écriture disparaît (est_lecture_seule() via
    // acces_page_lecture_seule() ; bandeau + boutons masqués, noyau/layout/
    // header.php + assets/css/style.css). Pour la cacher réellement, poser
    // une règle centrale 'masque' (association/acces.php) plutôt qu'une
    // entrée acces_utilisateur.
    return true;
}

/**
 * Une entrée de menu est-elle AFFICHÉE à l'utilisateur connecté ? Règle
 * unique, partagée par le menu latéral (noyau/layout/header.php) et les tableaux
 * de bord (noyau/dashboard.php, secondaire/commun/dashboard_contenu.php) : rôle listé
 * dans l'entrée (ou entrée ouverte à tous), fondateur / visite association
 * (voient tout), octroi « Privilèges » central (lecture/écriture) qui
 * révèle l'entrée, masque central qui la cache.
 */
function menu_entree_visible(string $groupe, array $it): bool {
    if (($it[0] ?? '') === '--') return false;
    static $ctx = null;
    if ($ctx === null) {
        $role = role_connecte();
        $roles = [$role];
        if ($role !== 'ENSEIGNANT' && function_exists('agent_est_aussi_enseignant') && agent_est_aussi_enseignant()) {
            $roles[] = 'ENSEIGNANT';
        }
        $ctx = [
            'roles'     => $roles,
            'voit_tout' => (function_exists('est_visite_association') && est_visite_association())
                        || (function_exists('est_fondateur') && est_fondateur()),
        ];
    }
    $nc = function_exists('niveau_central') ? niveau_central($groupe, $it[1]) : null;
    $par_role = $ctx['voit_tout'] || empty($it[3])
        || array_intersect($ctx['roles'], $it[3])
        || in_array($nc, ['lecture', 'ecriture'], true);
    if (!$par_role) return false;
    // Condition 'pp' (5e élément, secondaire, 24/10/2026) : ouverte à l'ENSEIGNANT
    // seulement s'il est professeur principal d'une classe cette année (sinon la
    // page le renvoyait au tableau de bord). Les autres rôles listés la gardent.
    if (($it[4] ?? null) === 'pp' && !$ctx['voit_tout'] && !in_array($nc, ['lecture', 'ecriture'], true)
        && !array_intersect($ctx['roles'], array_diff($it[3] ?? [], ['ENSEIGNANT']))
        && !sec_est_professeur_principal()) {
        return false;
    }
    return menu_acces_autorise($groupe, $it[1]);
}

/** Secondaire : la personne connectée est-elle professeur principal d'au moins une classe cette année ? */
function sec_est_professeur_principal(): bool {
    static $r = null;
    if ($r !== null) return $r;
    $mat = function_exists('matricule_ens_courant') ? matricule_ens_courant() : null;
    if (!$mat) return $r = false;
    try {
        // Année passée en paramètre : jointure directe impossible (collations différentes,
        // annee_scolaire.libelle utf8mb4_0900_ai_ci / val_annee utf8mb4_unicode_ci).
        $va = (string) db_val("SELECT libelle FROM annee_scolaire WHERE active = 1 LIMIT 1");
        return $r = (bool) db_val("SELECT 1 FROM enseignat_principal WHERE matricule_ens = ? AND val_annee = ? LIMIT 1", [(int) $mat, $va]);
    } catch (\Throwable $e) { return $r = false; }   // schéma primaire : pas de professeur principal
}

/** Secondaire : classes (lignes classe) dont la personne connectée est professeur principal cette année. */
function sec_classes_pp(): array {
    $mat = function_exists('matricule_ens_courant') ? matricule_ens_courant() : null;
    if (!$mat) return [];
    $va = (string) db_val("SELECT libelle FROM annee_scolaire WHERE active = 1 LIMIT 1");   // voir sec_est_professeur_principal()
    return db_all("SELECT c.* FROM enseignat_principal ep JOIN classe c ON c.id = ep.IDClasses
                   WHERE ep.matricule_ens = ? AND ep.val_annee = ? AND c.archivee = 0 ORDER BY c.ordre, c.designation", [(int) $mat, $va]);
}

/**
 * Au moins une entrée de menu visible parmi celles du groupe $groupe
 * (null = tous) dont l'url commence par l'un des $prefixes (vide = toutes).
 * Ex. menu_visible(null, ['primaire/pages/finances/']) : l'utilisateur voit-il le
 * module Finances ? Sert à n'afficher sur le tableau de bord QUE ce que le
 * menu montre (demande du 03/10/2026).
 */
function menu_visible(?string $groupe = null, array $prefixes = []): bool {
    foreach (menu_definition() as $g => $items) {
        if ($groupe !== null && $g !== $groupe) continue;
        foreach ($items as $it) {
            if (($it[0] ?? '') === '--') continue;
            if ($prefixes) {
                $ok = false;
                foreach ($prefixes as $p) { if (str_starts_with($it[1], $p)) { $ok = true; break; } }
                if (!$ok) continue;
            }
            if (menu_entree_visible($g, $it)) return true;
        }
    }
    return false;
}

/** Chemin de la page courante relatif à la racine de l'app (ex. « primaire/pages/eleves/liste.php »). */
function page_courante_relative(): string {
    $s    = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ($_SERVER['PHP_SELF'] ?? ''));
    $base = rtrim((string) parse_url(APP_URL, PHP_URL_PATH), '/');
    if ($base !== '' && strpos($s, $base . '/') === 0) $s = substr($s, strlen($base) + 1);
    return ltrim($s, '/');
}

/**
 * Libellé de menu de la page courante (ex. « Saisie des notes »), ou null
 * si la page n'est pas une entrée directe du menu. Utilisé par le bandeau
 * « lecture seule » (noyau/layout/header.php) pour nommer la rubrique concernée.
 */
function page_menu_label(): ?string {
    $rel = page_courante_relative();
    if ($rel === '') return null;
    foreach (menu_definition() as $items) {
        foreach ($items as $it) {
            if (($it[0] ?? '') === '--') continue;
            if (($it[1] ?? '') === $rel) return $it[0];
        }
    }
    return null;
}

/**
 * La page courante appartient-elle à un menu / sous-menu retiré au compte
 * connecté (deny-list acces_utilisateur) OU son rôle n'y a par défaut aucune
 * entrée de menu ? Ne BLOQUE plus la page depuis le 11/09/2026 (demande
 * explicite) : le retour sert uniquement à forcer la LECTURE SEULE
 * (est_lecture_seule()) — la page reste consultable, les boutons
 * d'enregistrement disparaissent / les écritures sont refusées en amont.
 * 'noyau/dashboard.php', 'compte/profil.php' et 'compte/logout.php' ne sont jamais concernés
 * (anti-verrouillage — voir aussi primaire/pages/utilisateurs/acces.php).
 */
function acces_page_lecture_seule(): bool {
    if (function_exists('est_visite_association') && est_visite_association()) return false;

    $rel = page_courante_relative();
    if ($rel === '') return false;
    if (in_array(basename($rel), ['dashboard.php', 'profil.php', 'logout.php'], true)) return false;

    $fondateur = function_exists('est_fondateur') && est_fondateur();
    $refuses   = acces_refuses_utilisateur();                 // deny-list locale (par compte)

    // Rôles « effectifs » (mêmes règles que le rendu du menu, header.php).
    $role      = function_exists('role_connecte') ? role_connecte() : '';
    $roles_eff = $role !== '' ? [$role] : [];
    if ($role !== 'ENSEIGNANT' && function_exists('agent_est_aussi_enseignant') && agent_est_aussi_enseignant()) {
        $roles_eff[] = 'ENSEIGNANT';
    }

    // Index url / dossier → [groupe, rôles autorisés de l'entrée].
    static $index = null;
    if ($index === null) {
        $index = ['url' => [], 'dossier' => []];
        foreach (menu_definition() as $groupe => $items) {
            foreach ($items as $it) {
                if (($it[0] ?? '') === '--') continue;
                $meta = ['g' => $groupe, 'roles' => $it[3] ?? []];
                $u = $it[1];
                $index['url'][$u] = $meta;
                $d = strpos($u, '/') !== false ? basename(dirname($u)) : '';
                if ($d !== '') $index['dossier'][$d][$u] = $meta;
            }
        }
    }

    // Une entrée est « interdite » au profil courant si la deny-list locale la
    // retire OU si son rôle n'y figure pas — sauf fondateur (lecture globale,
    // déjà géré par ailleurs, donc jamais forcé lecture seule PAR CE biais).
    $interdite = function (string $u, array $meta) use ($refuses, $roles_eff, $fondateur): bool {
        $g = $meta['g'];
        if (isset($refuses['grp:' . $g]) || isset($refuses[$u])) return true;
        if ($fondateur) return false;
        $roles = $meta['roles'];
        return !empty($roles) && !array_intersect($roles_eff, $roles);
    };

    if (isset($index['url'][$rel])) return $interdite($rel, $index['url'][$rel]);

    // Page « fille » d'un dossier de module : lecture seule si TOUTES les
    // entrées de menu de ce dossier sont interdites au profil.
    $d = strpos($rel, '/') !== false ? basename(dirname($rel)) : '';
    if ($d !== '' && !empty($index['dossier'][$d])) {
        foreach ($index['dossier'][$d] as $u => $meta) {
            if (!$interdite($u, $meta)) return false;
        }
        return true;
    }
    return false;
}

/**
 * Le compte connecté peut-il gérer CE compte (rôle, mot de passe,
 * activation, suppression, privilèges) ? — 01/10/2026 : un DIRECTEUR ne
 * gère que SON personnel (agent financier, secrétaire, enseignant…), jamais
 * un autre Directeur ni le Fondateur ; ces comptes relèvent du fondateur
 * (menu « Directeur ») et de l'association. Son propre compte : mot de passe
 * seulement (rôle / statut / suppression déjà refusés sur soi-même).
 * Fondateur et membre de l'association en visite : inchangés.
 */
function compte_gerable(string $fonction_cible, int $id_user_cible): bool {
    if (function_exists('est_visite_association') && est_visite_association()) return true;
    // Compte propriétaire (fiche au statut 'systeme') : intouchable, sauf par lui-même.
    if ($id_user_cible !== (int) ($_SESSION['user_id'] ?? 0) && !est_compte_systeme_connecte()
        && db_val("SELECT e.statut_ens FROM user u JOIN enseignant e ON e.matricule_ens=u.matricule_ens WHERE u.id_user=?", [$id_user_cible]) === 'systeme') {
        return false;
    }
    if (function_exists('est_fondateur') && est_fondateur()) return true;
    if (role_connecte() !== 'DIRECTEUR') return false;
    if ($id_user_cible === (int) ($_SESSION['user_id'] ?? 0)) return true;
    return !in_array($fonction_cible, ['DIRECTEUR', 'FONDATEUR'], true);
}

// ==== Comptes masqués (13/10/2026) ====
// Compte PROPRIÉTAIRE / superadmin de l'école (créé par défaut, voir
// creer_compte_proprietaire_ecole()) : invisible et intouchable pour TOUS
// les autres comptes de l'école ; le compte Fondateur est en plus invisible
// pour le chef d'établissement (Proviseur / Directeur) et les rôles inférieurs.
// Seuls le titulaire lui-même et une visite du portail association voient tout.

function est_compte_systeme_connecte(): bool {
    return !empty($_SESSION['user']['compte_systeme']);
}

function voit_tous_les_comptes(): bool {
    return est_compte_systeme_connecte() || (function_exists('est_visite_association') && est_visite_association());
}

/** Condition SQL (primaire) : fiche du personnel hors compte propriétaire. */
function sql_hors_compte_systeme(string $alias = 'e'): string {
    $p = $alias !== '' ? $alias . '.' : '';
    return "COALESCE({$p}statut_ens, 'actif') <> 'systeme'";
}

/** Secondaire : ce compte (ligne utilisateur) apparaît-il dans la liste de la personne connectée ? */
function sec_compte_visible(array $u): bool {
    if ((int) ($u['id'] ?? 0) === (int) ($_SESSION['user_id'] ?? 0)) return true;
    if (voit_tous_les_comptes()) return true;
    if (!empty($u['compte_systeme'])) return false;
    // Comptes administrateur : invisibles pour tous les autres comptes, comme
    // le compte propriétaire (demande du 30/10/2026).
    if (($u['role'] ?? '') === 'ADMIN') return false;
    if (($u['role'] ?? '') === 'FONDATEUR' && !in_array(role_connecte(), ['ADMIN', 'FONDATEUR'], true)) return false;
    return true;
}

/**
 * Secondaire : condition à ajouter à un `LEFT JOIN utilisateur <alias>` pour
 * que le compte propriétaire et les comptes administrateur n'apparaissent
 * NULLE PART (journaux, auteurs de saisie, listes…) — leur nom est alors vide
 * (« — »). Sans effet pour le propriétaire / l'association. 30/10/2026.
 */
function sec_sql_compte_affichable(string $alias = 'u'): string {
    if (voit_tous_les_comptes()) return '';
    $id = (int) ($_SESSION['user_id'] ?? 0);   // son propre compte reste visible
    return " AND ({$alias}.id = $id OR ({$alias}.compte_systeme = 0 AND {$alias}.role <> 'ADMIN'))";
}

/** Secondaire : logins invisibles pour la personne connectée (propriétaires +
 *  administrateurs, sauf elle-même) — journal d'audit. */
function sec_logins_invisibles(): array {
    if (voit_tous_les_comptes()) return [];
    $l = array_keys(function_exists('comptes_proprietaires') ? comptes_proprietaires() : []);
    try {
        foreach (db_all("SELECT login FROM utilisateur WHERE (compte_systeme = 1 OR role = 'ADMIN') AND id <> ?", [(int) ($_SESSION['user_id'] ?? 0)]) as $r) $l[] = $r['login'];
    } catch (\Throwable $e) { /* base primaire : pas de table utilisateur */ }
    return array_values(array_unique($l));
}

/** Secondaire : la personne connectée peut-elle modifier / supprimer ce compte ? */
function sec_compte_gerable(array $u): bool {
    if ((int) ($u['id'] ?? 0) === (int) ($_SESSION['user_id'] ?? 0)) return true;
    if (!sec_compte_visible($u)) return false;
    if (voit_tous_les_comptes() || in_array(role_connecte(), ['ADMIN', 'FONDATEUR'], true)) return true;
    // Proviseur / Principal : jamais un compte de rang égal ou supérieur.
    return role_connecte() === 'PROVISEUR' && !in_array($u['role'] ?? '', ['ADMIN', 'FONDATEUR', 'PROVISEUR'], true);
}

/** Secondaire : rôles que la personne connectée peut attribuer. */
function sec_roles_attribuables(): array {
    $tous = ['ADMIN', 'PROVISEUR', 'CENSEUR', 'SG', 'SECRETAIRE', 'ENSEIGNANT', 'INTENDANT', 'FONDATEUR'];
    // École publique : pas de fondateur, donc pas de compte fondateur (17/10/2026)
    if ((get_etablissement()['statut'] ?? 'public') !== 'prive') $tous = array_values(array_diff($tous, ['FONDATEUR']));
    if (voit_tous_les_comptes() || in_array(role_connecte(), ['ADMIN', 'FONDATEUR'], true)) return $tous;
    return array_values(array_diff($tous, ['ADMIN', 'FONDATEUR', 'PROVISEUR']));
}

// ── Comptes du personnel (secondaire, 17/10/2026) ─────────────────────────
// Gérés depuis Ressources humaines → Enseignants (fiche de chaque membre), plus
// depuis Paramètres → Utilisateurs. Un compte est créé automatiquement avec la
// fiche : identifiant tiré du nom, mot de passe = identifiant (à changer à la
// première connexion), rôle déduit de la fonction.

/**
 * Texte sans accents (10/11/2026) : Normalizer (extension intl) s'il existe,
 * sinon table de correspondance — un hébergeur sans intl faisait échouer la
 * création du compte d'une fiche (« Class Normalizer not found »).
 */
function sans_accents(string $s): string {
    if (class_exists('Normalizer')) {
        $n = \Normalizer::normalize($s, \Normalizer::FORM_D);
        if ($n !== false && $n !== null) return preg_replace('/\p{Mn}+/u', '', $n);
    }
    return strtr($s, ['à'=>'a','â'=>'a','ä'=>'a','á'=>'a','ã'=>'a','ç'=>'c','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
        'î'=>'i','ï'=>'i','í'=>'i','ô'=>'o','ö'=>'o','ó'=>'o','õ'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ú'=>'u','ÿ'=>'y','ñ'=>'n',
        'À'=>'A','Â'=>'A','Ä'=>'A','Á'=>'A','Ç'=>'C','É'=>'E','È'=>'E','Ê'=>'E','Ë'=>'E','Î'=>'I','Ï'=>'I','Ô'=>'O','Ö'=>'O',
        'Ù'=>'U','Û'=>'U','Ü'=>'U','Ÿ'=>'Y','Ñ'=>'N','œ'=>'oe','Œ'=>'OE','æ'=>'ae','Æ'=>'AE']);
}

/** Rôle par défaut d'après la fonction saisie sur la fiche (« Censeur », « SG »…). */
function sec_role_depuis_fonction(?string $fonction): string {
    $f = mb_strtolower(trim((string) $fonction));
    $f = sans_accents($f);
    if (fonction_est_chef($fonction))                                    return 'PROVISEUR';
    if (str_contains($f, 'censeur'))                                     return 'CENSEUR';
    if ($f === 'sg' || str_contains($f, 'surveillant'))                  return 'SG';
    if (str_contains($f, 'secretaire'))                                  return 'SECRETAIRE';
    if (str_contains($f, 'intendant') || str_contains($f, 'econome'))    return 'INTENDANT';
    return 'ENSEIGNANT';
}

/** Identifiant libre tiré d'un des mots du nom (minuscules, sans accent), sinon nom + chiffre. */
function sec_login_libre(string $nom, ?string $prenom = null, int $sauf_id = 0): string {
    $ascii = function (string $s): string {
        return preg_replace('/[^a-z0-9]/', '', sans_accents(mb_strtolower($s)));
    };
    $pris = fn(string $l) => (bool) db_val("SELECT 1 FROM utilisateur WHERE LOWER(login)=? AND id<>?", [$l, $sauf_id]);
    $mots = array_values(array_filter(array_map($ascii, preg_split('/[\s\-\']+/u', trim($nom . ' ' . $prenom))), fn($m) => strlen($m) >= 2));
    foreach ($mots as $m) if (!$pris($m)) return $m;
    $base = $mots[0] ?? 'personnel';
    for ($n = 2; $pris($base . $n); $n++);
    return $base . $n;
}

/** Compte lié à une fiche du personnel (null si aucun). */
function sec_compte_de_fiche(int $matricule_ens): ?array {
    return db_one("SELECT * FROM utilisateur WHERE matricule_ens=? ORDER BY compte_systeme, id LIMIT 1", [$matricule_ens]);
}

/**
 * Crée le compte par défaut d'une fiche du personnel qui n'en a pas : identifiant
 * libre, mot de passe = identifiant, rôle d'après la fonction (ramené à
 * ENSEIGNANT si la personne connectée ne peut pas l'attribuer, ou si l'école a
 * déjà un chef d'établissement). Retourne le compte, ou null s'il existait déjà.
 */
function sec_creer_compte_fiche(int $matricule_ens): ?array {
    if (sec_compte_de_fiche($matricule_ens)) return null;
    $e = db_one("SELECT nom_ens, prenom_ens, mail_ens, id_fonction FROM enseignant WHERE matricule_ens=?", [$matricule_ens]);
    if (!$e) return null;
    $role = sec_role_depuis_fonction($e['id_fonction']);
    if (!in_array($role, sec_roles_attribuables(), true) || ($role === 'PROVISEUR' && refus_second_chef() !== '')) $role = 'ENSEIGNANT';
    $login = sec_login_libre((string) $e['nom_ens'], $e['prenom_ens']);
    db_exec("INSERT INTO utilisateur (nom, prenom, login, email, mot_de_passe, role, actif, compte_systeme, matricule_ens) VALUES (?,?,?,?,?,?,1,0,?)",
            [$e['nom_ens'], $e['prenom_ens'], $login, $e['mail_ens'], password_hash($login, PASSWORD_DEFAULT), $role, $matricule_ens]);
    return sec_compte_de_fiche($matricule_ens);
}

/**
 * Comptes manquants du personnel EN SERVICE (secondaire) : un compte par
 * défaut (identifiant tiré du nom = mot de passe) pour chaque fiche qui n'en
 * a pas. Retourne les identifiants créés.
 */
function sec_creer_comptes_manquants(): array {
    $crees = [];
    foreach (db_all("SELECT e.matricule_ens FROM enseignant e
                     WHERE NOT EXISTS (SELECT 1 FROM utilisateur u WHERE u.matricule_ens=e.matricule_ens)
                       AND " . sec_sql_ens_en_service('e')) as $e) {   // pas de compte pour un ancien (muté, parti…)
        if ($u = sec_creer_compte_fiche((int) $e['matricule_ens'])) $crees[] = $u['login'];
    }
    return $crees;
}

/**
 * À l'ouverture de la liste du personnel (10/11/2026) : crée d'office les
 * comptes manquants (fiches créées ou importées avant le 17/10/2026, ou
 * dont la création du compte avait échoué) — seulement pour qui gère les
 * comptes, jamais en lecture seule. Message avec les identifiants créés.
 */
function personnel_creer_comptes_manquants_auto(): void {
    if (function_exists('est_lecture_seule') && est_lecture_seule()) return;
    try {
        if (function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire') {
            if (!sec_peut_gerer_comptes()) return;
            $crees = sec_creer_comptes_manquants();
        } else {
            $crees = prim_creer_comptes_manquants();
        }
    } catch (\Throwable $e) { return; }
    if (!$crees) return;
    if (function_exists('journaliser_action')) journaliser_action('comptes_personnel_crees', null, implode(', ', $crees));
    flash_set('succes', count($crees) . ' compte(s) de connexion créé(s) automatiquement pour le personnel qui n\'en avait pas — '
        . 'identifiant = mot de passe : ' . implode(', ', $crees) . '.');
}

/** Rôles qui suivent automatiquement la fonction de la fiche (17/10/2026). */
const SEC_ROLES_SUIVANT_FONCTION = ['SG', 'CENSEUR'];

/**
 * Fonction SG / Censeur → le compte prend ce rôle ; fonction qui ne l'est plus
 * → un compte SG / Censeur redevient Enseignant. Ne touche jamais
 * un compte d'un autre rôle (administrateur, proviseur, secrétaire, intendant…).
 * Retourne le nouveau rôle si le compte a changé, sinon null.
 */
function sec_aligner_role_fiche(int $matricule_ens): ?string {
    $u = sec_compte_de_fiche($matricule_ens);
    if (!$u || !empty($u['compte_systeme'])) return null;
    $attendu = sec_role_depuis_fonction((string) db_val("SELECT id_fonction FROM enseignant WHERE matricule_ens=?", [$matricule_ens]));
    $suivis  = array_merge(SEC_ROLES_SUIVANT_FONCTION, ['ENSEIGNANT']);
    if (!in_array($u['role'], $suivis, true)) return null;
    // fonction qui n'est plus SG / Censeur (ex. Secrétaire) : retour au rôle Enseignant, jamais de droits conservés
    if (!in_array($attendu, SEC_ROLES_SUIVANT_FONCTION, true)) $attendu = 'ENSEIGNANT';
    if ($attendu === $u['role']) return null;
    db_exec("UPDATE utilisateur SET role=? WHERE id=?", [$attendu, $u['id']]);
    return $attendu;
}

// ── Comptes du personnel — PRIMAIRE (17/10/2026, mêmes règles que le secondaire) ──
// Table `user` (login_user, pwd_user, actif, matricule_ens) ; le rôle EST la fonction
// de la fiche (enseignant.id_fonction), il suit donc toujours la fiche.

/** Identifiant libre (primaire) tiré d'un des mots du nom. */
function prim_login_libre(string $nom, ?string $prenom = null, int $sauf_id = 0): string {
    $ascii = function (string $s): string {
        return preg_replace('/[^a-z0-9]/', '', sans_accents(mb_strtolower($s)));
    };
    $pris = fn(string $l) => (bool) db_val("SELECT 1 FROM user WHERE LOWER(login_user)=? AND id_user<>?", [$l, $sauf_id]);
    $mots = array_values(array_filter(array_map($ascii, preg_split('/[\s\-\']+/u', trim($nom . ' ' . $prenom))), fn($m) => strlen($m) >= 2));
    foreach ($mots as $m) if (!$pris($m)) return $m;
    $base = $mots[0] ?? 'personnel';
    for ($n = 2; $pris($base . $n); $n++);
    return $base . $n;
}

/** Compte (primaire) lié à une fiche du personnel, ou null. */
function prim_compte_de_fiche(int $matricule_ens): ?array {
    return db_one("SELECT * FROM user WHERE matricule_ens=? ORDER BY id_user LIMIT 1", [$matricule_ens]);
}

/** Crée le compte par défaut (identifiant tiré du nom, mot de passe = identifiant). Null s'il existait. */
function prim_creer_compte_fiche(int $matricule_ens): ?array {
    if (prim_compte_de_fiche($matricule_ens)) return null;
    $e = db_one("SELECT nom_ens, prenom_ens, statut_ens FROM enseignant WHERE matricule_ens=?", [$matricule_ens]);
    if (!$e || ($e['statut_ens'] ?? '') === 'systeme') return null;
    $login = prim_login_libre((string) $e['nom_ens'], $e['prenom_ens']);
    db_exec("INSERT INTO user (login_user, pwd_user, actif, matricule_ens) VALUES (?, ?, 1, ?)",
            [$login, password_hash($login, PASSWORD_DEFAULT), $matricule_ens]);
    return prim_compte_de_fiche($matricule_ens);
}

/** Comptes manquants du personnel ACTIF (primaire), fiches gérables seulement. Retourne les identifiants créés. */
function prim_creer_comptes_manquants(): array {
    $crees = [];
    foreach (db_all("SELECT e.matricule_ens, e.id_fonction FROM enseignant e
                     WHERE COALESCE(e.statut_ens, 'actif') = 'actif'
                       AND NOT EXISTS (SELECT 1 FROM user u WHERE u.matricule_ens = e.matricule_ens)") as $e) {
        if (!fiche_gerable((int) $e['matricule_ens'], (string) $e['id_fonction'])) continue;
        if ($u = prim_creer_compte_fiche((int) $e['matricule_ens'])) $crees[] = $u['login_user'];
    }
    return $crees;
}

/** École privée ? (primaire : etablissement.statut, migration v62 ; privé si absent). */
function ecole_est_privee(): bool {
    $sec = function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire';
    return (get_etablissement()['statut'] ?? ($sec ? 'public' : 'prive')) === 'prive';
}

/** Peut-on gérer les comptes (créer, réinitialiser, modifier) ? Administrateur, propriétaire, fondateur, proviseur. */
function sec_peut_gerer_comptes(): bool {
    return voit_tous_les_comptes() || in_array(role_connecte(), ['ADMIN', 'FONDATEUR', 'PROVISEUR'], true);
}

/** Même règle pour une FICHE du personnel (matricule_ens) : modification, activation. */
function fiche_gerable(int $matricule_ens, ?string $fct = null): bool {
    if (function_exists('est_visite_association') && est_visite_association()) return true;
    if ((string) $matricule_ens !== (string) matricule_ens_courant() && !est_compte_systeme_connecte()
        && db_val("SELECT statut_ens FROM enseignant WHERE matricule_ens=?", [$matricule_ens]) === 'systeme') {
        return false;   // fiche du compte propriétaire
    }
    if (function_exists('est_fondateur') && est_fondateur()) return true;
    if (role_connecte() !== 'DIRECTEUR') return false;
    if ((string) $matricule_ens === (string) matricule_ens_courant()) return true;
    $fct = $fct ?? (string) db_val("SELECT id_fonction FROM enseignant WHERE matricule_ens=?", [$matricule_ens]);
    return !in_array($fct, ['DIRECTEUR', 'FONDATEUR'], true);
}

/**
 * Le mot de passe de ce compte est-il encore l'identifiant (mot de passe par
 * défaut) ? Seule information « lisible » d'un mot de passe chiffré. Une
 * vérification bcrypt coûte ~0,1 s : résultat gardé en session par empreinte
 * (une réinitialisation change l'empreinte, donc le résultat est recalculé).
 */
function mdp_est_identifiant(string $login, string $hash): bool {
    $cle = md5($login . "\0" . $hash);
    return $_SESSION['mdp_defaut'][$cle] ??= password_verify($login, $hash);
}

/** Message affiché quand compte_gerable() refuse. */
function refus_compte_non_gerable(string $fonction_cible): string {
    return 'Le compte d\'un(e) ' . mb_strtolower(libelle_role($fonction_cible))
         . ' ne peut être modifié que par le fondateur ou l\'association. Vous gérez uniquement votre personnel.';
}

function utilisateur_connecte(): array {
    session_init();
    return $_SESSION['user'] ?? [];
}

function role_connecte(): string {
    return $_SESSION['user']['role'] ?? '';
}

/** matricule_ens de l'utilisateur connecté (null si personne connectée). */
function matricule_ens_courant(): ?string {
    session_init();
    $mat = $_SESSION['user']['matricule_ens'] ?? null;
    return $mat !== null && $mat !== '' ? (string) $mat : null;
}

// Alias de compatibilité LAM_ABZ (même nom/signature que fonctions.php côté
// source, ?int) — utilisé par les modules secondaire copiés en masse le
// 16/09/2026 (absences, bulletins, conseil_classe, discipline, statistiques,
// tableau_honneur…). Évite de retoucher 24 fichiers un par un juste pour un
// renommage ; garde le typage int de LAM_ABZ plutôt que le ?string de
// matricule_ens_courant() (primaire) pour ne pas fausser une comparaison
// stricte côté appelant.
function get_matricule_ens_connecte(): ?int {
    $mat = matricule_ens_courant();
    return $mat !== null ? (int) $mat : null;
}

/**
 * Secondaire : la personne connectée a-t-elle des cours cette année (dispenser) ?
 * Un proviseur, un censeur ou un SG peut aussi être affecté dans une classe
 * et dispenser un cours (17/10/2026).
 */
function sec_enseigne_connecte(): bool {
    static $r = null;
    if ($r !== null) return $r;
    $mat = matricule_ens_courant();
    if ($mat === null) return $r = false;
    $va = (string) (get_annee_active()['val_annee'] ?? '');
    return $r = (bool) db_val("SELECT 1 FROM dispenser WHERE matricule_ens=? AND val_annee=? LIMIT 1", [(int) $mat, $va]);
}

/**
 * Pages pédagogiques (notes, absences, bulletins, statistiques…) : vue « enseignant »,
 * limitée à ses propres classes et matières. Un SG qui enseigne y accède comme un
 * enseignant ; le proviseur et le censeur y ont déjà accès à toutes les classes.
 */
function sec_vue_enseignant(): bool {
    $role = role_connecte();
    return $role === 'ENSEIGNANT' || ($role === 'SG' && sec_enseigne_connecte());
}

// ── Périmètre des SG et censeurs (secondaire) ──
// Pas de périmètre = toutes les classes.

const SEC_PERIMETRE_FONCTIONS = ['SG', 'CENSEUR'];
const SEC_PERIMETRE_PORTEES   = ['tout', 'section', 'cycle', 'niveau', 'serie', 'filiere', 'classe'];

/** Crée la table si besoin (cf. migration_v41). */
function sec_perimetre_dispo(): bool {
    $cle = db_cache_cle('perimetre_dispo');
    if (isset($GLOBALS['_db_cache_globales'][$cle])) return $GLOBALS['_db_cache_globales'][$cle];
    try {
        global $link;
        mysqli_query($link, "CREATE TABLE IF NOT EXISTS `surveillance_perimetre` (
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `matricule_ens` int NOT NULL,
            `fonction` enum('SG','CENSEUR') NOT NULL,
            `portee` enum('tout','section','cycle','niveau','serie','filiere','classe') NOT NULL,
            `valeur` varchar(50) NOT NULL DEFAULT '',
            `val_annee` varchar(10) NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_perimetre` (`matricule_ens`, `fonction`, `portee`, `valeur`, `val_annee`),
            KEY `idx_perimetre_annee` (`val_annee`, `fonction`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        // ajout de 'section' sur une table déjà créée
        $type = (string) db_val("SELECT column_type FROM information_schema.columns
                                  WHERE table_schema = DATABASE() AND table_name = 'surveillance_perimetre' AND column_name = 'portee'");
        if ($type !== '' && !str_contains($type, "'section'")) {
            mysqli_query($link, "ALTER TABLE `surveillance_perimetre` MODIFY `portee`
                                 enum('tout','section','cycle','niveau','serie','filiere','classe') NOT NULL");
        }
        $ok = true;
    } catch (\Throwable $e) {
        $ok = false;
    }
    return $GLOBALS['_db_cache_globales'][$cle] = $ok;
}

function sec_perimetre_regles(int $matricule_ens, string $fonction, ?string $val_annee = null): array {
    if (!$matricule_ens || !in_array($fonction, SEC_PERIMETRE_FONCTIONS, true) || !sec_perimetre_dispo()) return [];
    $val_annee ??= (string) (get_annee_active()['libelle'] ?? '');
    return db_all("SELECT id, portee, valeur FROM surveillance_perimetre
                    WHERE matricule_ens=? AND fonction=? AND val_annee=? ORDER BY FIELD(portee,'tout','section','cycle','niveau','serie','filiere','classe'), valeur",
                  [$matricule_ens, $fonction, $val_annee]);
}

/** Ids des classes du périmètre, null = toutes. Repli sur l'ancienne table `sg`. */
function sec_perimetre_classes(int $matricule_ens, string $fonction, ?string $val_annee = null): ?array {
    $val_annee ??= (string) (get_annee_active()['libelle'] ?? '');
    $regles = sec_perimetre_regles($matricule_ens, $fonction, $val_annee);
    if (!$regles && $fonction === 'SG') {
        try {
            $ids = db_all("SELECT DISTINCT sg.IDClasses AS id FROM sg JOIN classe c ON c.id=sg.IDClasses AND c.archivee=0
                            WHERE sg.matricule_ens=? AND sg.val_annee=?", [$matricule_ens, $val_annee]);
        } catch (\Throwable $e) { $ids = []; }
        if ($ids) return array_map('intval', array_column($ids, 'id'));
    }
    if (!$regles) return null;
    $cond = []; $par = [];
    foreach ($regles as $r) {
        $v = (string) $r['valeur'];
        switch ($r['portee']) {
            case 'tout':    return null;
            case 'section': $cond[] = 'c.libelle_section = ?'; $par[] = $v; break;
            case 'classe':  $cond[] = 'c.id = ?';           $par[] = (int) $v; break;
            case 'niveau':  $cond[] = 'c.code_niveau = ?';  $par[] = $v; break;
            case 'cycle':   $cond[] = 'n.id_cycle = ?';     $par[] = $v; break;
            case 'serie':   $cond[] = 'c.id_serie = ?';     $par[] = (int) $v; break;
            case 'filiere': $cond[] = 'c.id_filiere = ?';   $par[] = $v; break;
        }
    }
    if (!$cond) return [];
    return array_map('intval', array_column(db_all(
        "SELECT DISTINCT c.id FROM classe c LEFT JOIN niveau n ON n.code_niveau=c.code_niveau
          WHERE c.archivee=0 AND (" . implode(' OR ', $cond) . ")", $par), 'id'));
}

/** Périmètre de l'utilisateur connecté (+ ses classes de PP), null = toutes. */
function sec_perimetre_connecte(): ?array {
    $role = role_connecte();
    if (!in_array($role, SEC_PERIMETRE_FONCTIONS, true)) return null;
    $mat = (int) (matricule_ens_courant() ?? 0);
    if (!$mat) return $role === 'SG' ? [] : null;
    $va  = (string) (get_annee_active()['libelle'] ?? '');
    $ids = sec_perimetre_classes($mat, $role, $va);
    if ($ids === null) return null;
    foreach (db_all("SELECT IDClasses FROM enseignat_principal WHERE matricule_ens=? AND val_annee=?", [$mat, $va]) as $r) $ids[] = (int) $r['IDClasses'];
    return array_values(array_unique($ids));
}

/** Classes accessibles en Discipline / Conseil de classe. */
function sec_classes_vie_scolaire(): array {
    $role = role_connecte();
    $sql  = "SELECT c.*, n.libelle_niv AS niveau_lib, s.libelle AS serie_lib
               FROM classe c LEFT JOIN niveau n ON n.code_niveau=c.code_niveau LEFT JOIN serie s ON s.id=c.id_serie
              WHERE c.archivee=0";
    $tri  = " ORDER BY c.ordre, c.designation";
    if (in_array($role, ['ADMIN', 'PROVISEUR', 'FONDATEUR', 'MEMBRE_ASSOCIATION'], true)) return db_all($sql . $tri);
    $va = (string) (get_annee_active()['libelle'] ?? '');
    if (in_array($role, SEC_PERIMETRE_FONCTIONS, true)) {
        $ids = sec_perimetre_connecte();
        if ($ids === null) return db_all($sql . $tri);
    } elseif ($role === 'ENSEIGNANT') {
        $mat = (int) (matricule_ens_courant() ?? 0);
        $ids = $mat ? array_map('intval', array_column(db_all("SELECT IDClasses FROM enseignat_principal WHERE matricule_ens=? AND val_annee=?", [$mat, $va]), 'IDClasses')) : [];
    } else {
        return [];
    }
    if (!$ids) return [];
    return db_all($sql . " AND c.id IN (" . implode(',', array_map('intval', $ids)) . ")" . $tri);
}

function sec_perimetre_libelle(array $r): string {
    $v = (string) ($r['valeur'] ?? '');
    switch ($r['portee'] ?? '') {
        case 'tout':    return 'Tout l\'établissement';
        case 'section': return 'Section : ' . (function_exists('section_langue_libelle') && section_langue_libelle($v) !== '' ? section_langue_libelle($v) . " ($v)" : $v);
        case 'classe':  return 'Classe : ' . (db_val("SELECT designation FROM classe WHERE id=?", [(int) $v]) ?? $v);
        case 'niveau':  return 'Niveau : ' . (db_val("SELECT libelle_niv FROM niveau WHERE code_niveau=?", [$v]) ?: $v);
        case 'cycle':   return 'Cycle : ' . $v;
        case 'serie':   return 'Spécialité / série : ' . (db_val("SELECT libelle FROM serie WHERE id=?", [(int) $v]) ?? $v);
        case 'filiere': return 'Filière / spécialité : ' . (db_val("SELECT libelle FROM filiere WHERE id=?", [$v]) ?? $v);
    }
    return $v;
}

/** SG et censeurs en service : [matricule => [nom, fonction]] */
function sec_personnel_perimetre(): array {
    $res = [];
    foreach (db_all("SELECT e.matricule_ens, e.nom_ens, e.prenom_ens, e.id_fonction,
                            (SELECT u.role FROM utilisateur u WHERE u.matricule_ens=e.matricule_ens ORDER BY u.compte_systeme, u.id LIMIT 1) AS role_compte
                       FROM enseignant e WHERE " . sec_sql_ens_en_service('e') . " ORDER BY e.nom_ens, e.prenom_ens") as $e) {
        $f = in_array($e['role_compte'], SEC_PERIMETRE_FONCTIONS, true) ? $e['role_compte'] : sec_role_depuis_fonction($e['id_fonction']);
        if (!in_array($f, SEC_PERIMETRE_FONCTIONS, true)) continue;
        $res[(int) $e['matricule_ens']] = ['nom' => trim($e['nom_ens'] . ' ' . ($e['prenom_ens'] ?? '')), 'fonction' => $f];
    }
    return $res;
}

/**
 * À la création d'une classe (secondaire), copie les matières (groupe de
 * compétence, coefficient, ordre) d'une classe SŒUR déjà existante — même
 * niveau, même section (Fr/An) — vers la nouvelle, via la table `discipline`
 * existante (pas de table de programme séparée : les affectations réelles
 * DÉJÀ saisies pour ce niveau, onglet « Affectation par classe », en tiennent
 * lieu). INSERT IGNORE : n'écrase jamais un réglage déjà présent sur la
 * classe cible. Sans effet (retourne 0) si aucune classe de ce niveau/
 * section n'a encore de matière assignée — l'admin affecte alors la
 * première classe du niveau normalement (onglet « Affectation par classe »),
 * les suivantes en hériteront automatiquement. Demande explicite du
 * 25/09/2026 (menu/fonctionnement identiques à LAM_ABZ, sans écran de
 * configuration supplémentaire).
 */
function secondaire_copier_matieres_niveau(int $id_classe, ?string $code_niveau, ?string $libelle_section): int {
    if ($id_classe <= 0 || !$code_niveau) return 0;
    $classe_source = db_val(
        "SELECT c.id FROM classe c
         WHERE c.code_niveau=? AND c.libelle_section<=>? AND c.id<>? AND c.archivee=0
           AND EXISTS (SELECT 1 FROM discipline d WHERE d.IDClasses=c.id)
         ORDER BY c.id LIMIT 1",
        [$code_niveau, $libelle_section, $id_classe]
    );
    if (!$classe_source) return 0;

    $rows = db_all("SELECT id_mat, id_groupe, coef, ordre FROM discipline WHERE IDClasses=?", [(int) $classe_source]);
    foreach ($rows as $r) {
        db_exec(
            "INSERT IGNORE INTO discipline (id_mat, IDClasses, id_groupe, coef, ordre) VALUES (?,?,?,?,?)",
            [$r['id_mat'], $id_classe, $r['id_groupe'], $r['coef'], $r['ordre']]
        );
    }
    return count($rows);
}

/**
 * Coefficient/ordre réels par (niveau, matière), extraits une fois pour
 * toutes de la base de référence LAM_ABZ le 25/09/2026 (bd/secondaire/
 * reference_coefficients.php, 267 couples). Utilisé par
 * secondaire_deriver_matieres_competences() pour ne plus affecter un
 * coefficient par défaut (1) mais la VRAIE valeur — demande explicite du
 * 25/09/2026 (« les coef ne sont pas corrects... il faut copier LAM_ABZ »).
 */
function secondaire_reference_coefficients(): array {
    static $ref = null;
    if ($ref === null) {
        $f = __DIR__ . '/../bd/secondaire/reference_coefficients.php';
        $ref = is_file($f) ? (require $f) : [];
    }
    return $ref;
}

/**
 * Dérive les matières d'une classe (secondaire) à partir des COMPÉTENCES
 * déjà configurées pour son niveau (onglet « Compétences par trimestre »,
 * table `competence` : matière + code_niveau + trimestre — indépendante de
 * toute classe, donc disponible AVANT qu'une classe existe). Une matière
 * ayant au moins une compétence pour ce niveau est considérée enseignée à
 * ce niveau. Groupe de compétence = celui de la section de la classe
 * (`groupe.id_section`, un seul groupe par section) ; coefficient/ordre =
 * la vraie valeur si connue (secondaire_reference_coefficients(), extraite
 * de LAM_ABZ), sinon 1 par défaut — ajustable ensuite depuis l'onglet
 * « Affectation par classe » (édition déjà possible par matière). INSERT
 * IGNORE : jamais d'écrasement d'un réglage déjà présent. Demande
 * explicite du 25/09/2026.
 */
function secondaire_deriver_matieres_competences(int $id_classe, ?string $code_niveau, ?string $libelle_section): int {
    if ($id_classe <= 0 || !$code_niveau) return 0;
    $id_groupe = $libelle_section !== null && $libelle_section !== ''
        ? db_val("SELECT id_groupe_comp FROM groupe WHERE id_section=? LIMIT 1", [$libelle_section])
        : db_val("SELECT id_groupe_comp FROM groupe ORDER BY id_groupe_comp LIMIT 1");
    if (!$id_groupe) return 0;

    $sql = "SELECT DISTINCT c.id_matiere, m.libelle
            FROM competence c
            JOIN matiere m ON m.id = c.id_matiere
            WHERE c.code_niveau = ?";
    $params = [$code_niveau];
    if ($libelle_section !== null && $libelle_section !== '') {
        $sql .= " AND m.libelle_section = ?";
        $params[] = $libelle_section;
    }
    $matieres = db_all($sql, $params);
    $reference = secondaire_reference_coefficients();
    $ordre_form = array_flip(SEC_ORDRE_MATIERES_FORM);
    foreach ($matieres as $m) {
        [$coef, $ordre] = $reference[$code_niveau . '|' . trim($m['libelle'])] ?? [1, 1];   // clés sans espaces superflus (04/10/2026)
        // Niveaux anglophones (FORM 1-5) : ordre des matières du REPORT BOOKLET CBA (07/12/2026).
        if (secondaire_niveau_form($code_niveau)) $ordre = ($ordre_form[mb_strtoupper(trim($m['libelle']))] ?? 90) + 1;
        db_exec(
            "INSERT IGNORE INTO discipline (id_mat, IDClasses, id_groupe, coef, ordre) VALUES (?,?,?,?,?)",
            [$m['id_matiere'], $id_classe, (int) $id_groupe, $coef, (string) $ordre]
        );
    }
    return count($matieres);
}

/**
 * Point d'entrée unique : remplit automatiquement les matières d'une
 * classe (secondaire) qui n'en a encore aucune — d'abord depuis une classe
 * sœur déjà affectée (coefficients réels déjà saisis), sinon depuis les
 * compétences déjà configurées pour le niveau (coefficient par défaut 1).
 * Appelée à la création d'une classe (secondaire/commun/pages/classes/form.php)
 * et dans l'onglet « Affectation par classe » dès qu'une classe sans
 * aucune matière est sélectionnée. Demande explicite du 25/09/2026.
 */
/** Niveau anglophone du 1er cycle (FORM 1 … FORM 5). */
function secondaire_niveau_form(?string $code_niveau): bool {
    return (bool) preg_match('/^FORM\s*[1-5]$/i', trim((string) $code_niveau));
}

/** Ordre des matières sur les REPORT BOOKLET CBA (Form 1-5, modèles du Lycée de Lam). */
const SEC_ORDRE_MATIERES_FORM = [
    'FRENCH', 'COMPUTER SCIENCES', 'ART AND CULTURE', 'LITERATURE IN ENGLISH', 'ENGLISH LANGUAGE',
    'NATIONAL CULTURE', 'NATIONAL LANGUAGES', 'CITIZENSHIP EDUCATION', 'GEOGRAPHY', 'HISTORY',
    'ECONOMICS', 'LOGIC', 'BIOLOGY', 'HUMAN BIOLOGY', 'CHEMISTRY', 'HOME ECONOMICS', 'FOOD AND NUTRITION',
    'GEOLOGY', 'ADDITIONAL MATHEMATICS', 'MATHEMATICS', 'PHYSICS', 'ACCOUNTING', 'COMMERCE',
    'SPORTS AND PHYSICAL EDUCATION', 'MANUAL LABOUR',
];

/**
 * Met une classe FORM existante en conformité avec le programme des REPORT BOOKLET CBA :
 * ajoute les matières manquantes et corrige coefficient / groupe des matières du
 * programme. Ne retire jamais une matière (les matières propres à l'école, ses notes
 * et ses affectations restent). Retourne [ajoutées, corrigées].
 */
function secondaire_conformer_classe_form(int $id_classe): array {
    $c = db_one("SELECT code_niveau, libelle_section FROM classe WHERE id=?", [$id_classe]);
    if (!$c || !secondaire_niveau_form($c['code_niveau'])) return [0, 0];
    $section = $c['libelle_section'] ?: 'An';
    $id_groupe = (int) db_val("SELECT id_groupe_comp FROM groupe WHERE id_section=? ORDER BY id_groupe_comp LIMIT 1", [$section]);
    if (!$id_groupe) return [0, 0];
    $ref = secondaire_reference_coefficients();
    $ordre_form = array_flip(SEC_ORDRE_MATIERES_FORM);
    $ajout = 0; $corr = 0;
    foreach (db_all("SELECT DISTINCT k.id_matiere, m.libelle FROM competence k JOIN matiere m ON m.id=k.id_matiere
                     WHERE k.code_niveau=? AND m.libelle_section=?", [$c['code_niveau'], $section]) as $m) {
        $lib = mb_strtoupper(trim($m['libelle']));
        $coef = (int) (($ref[$c['code_niveau'] . '|' . $lib][0] ?? 1));
        $ordre = (string) (($ordre_form[$lib] ?? 90) + 1);
        $act = db_one("SELECT id_groupe, coef FROM discipline WHERE IDClasses=? AND id_mat=?", [$id_classe, $m['id_matiere']]);
        if (!$act) {
            db_exec("INSERT INTO discipline (id_mat, IDClasses, id_groupe, coef, ordre) VALUES (?,?,?,?,?)",
                    [$m['id_matiere'], $id_classe, $id_groupe, $coef, $ordre]);
            $ajout++;
        } else {
            if ((int) $act['coef'] !== $coef || (int) $act['id_groupe'] !== $id_groupe) $corr++;
            db_exec("UPDATE discipline SET coef=?, id_groupe=?, ordre=? WHERE IDClasses=? AND id_mat=?",
                    [$coef, $id_groupe, $ordre, $id_classe, $m['id_matiere']]);
        }
    }
    db_exec("UPDATE matiere SET actif=1 WHERE id IN (SELECT id_mat FROM discipline WHERE IDClasses=?)", [$id_classe]);
    if (function_exists('sec_renumeroter_disciplines')) sec_renumeroter_disciplines($id_classe);
    return [$ajout, $corr];
}

function secondaire_auto_matieres_classe(int $id_classe, ?string $code_niveau, ?string $libelle_section): int {
    if ($id_classe <= 0 || (int) db_val("SELECT COUNT(*) FROM discipline WHERE IDClasses=?", [$id_classe])) {
        return 0;
    }
    if (est_technique()) return secondaire_auto_matieres_classe_technique($id_classe);
    if (in_array($code_niveau, ['2nde', '1ere', 'Tle'], true)) return secondaire_auto_matieres_2nd_cycle($id_classe, $code_niveau);
    // Niveaux anglophones FORM 1-5 (07/12/2026) : toujours le programme officiel des
    // REPORT BOOKLET CBA (matières ayant des compétences pour le niveau, coefficients
    // de référence, ordre du bulletin), jamais la copie d'une classe sœur qui
    // propagerait un réglage erroné. Les matières ajoutées ensuite à la main restent.
    if (secondaire_niveau_form($code_niveau)) {
        $n = secondaire_deriver_matieres_competences($id_classe, $code_niveau, $libelle_section ?: 'An');
        if ($n > 0) {
            db_exec("UPDATE matiere SET actif=1 WHERE id IN (SELECT id_mat FROM discipline WHERE IDClasses=?)", [$id_classe]);
            if (function_exists('sec_renumeroter_disciplines')) sec_renumeroter_disciplines($id_classe);
        }
        return (int) db_val("SELECT COUNT(*) FROM discipline WHERE IDClasses=?", [$id_classe]);
    }
    $n = secondaire_copier_matieres_niveau($id_classe, $code_niveau, $libelle_section);
    if ($n <= 0) $n = secondaire_deriver_matieres_competences($id_classe, $code_niveau, $libelle_section);
    if ($n <= 0) return $n;
    secondaire_ajuster_lv2_classe($id_classe, $code_niveau);
    return (int) db_val("SELECT COUNT(*) FROM discipline WHERE IDClasses=?", [$id_classe]);
}

/**
 * LV2 d'une nouvelle classe (niveau unique 4ème/3ème depuis la migration
 * secondaire v25) : une classe dont la série est une LV2 (« Espagnol ») ne
 * garde que « LVII - ESPAGNOL » ; une classe sans série LV2 (classe mixte)
 * reçoit toutes les LV2 du niveau — à réserver ensuite à leur série dans
 * Matières → Affectation par classe (discipline_serie, v24). Sans cela, une
 * classe copiée sur une classe sœur « 4ème ESP » n'aurait que l'espagnol.
 */
function secondaire_ajuster_lv2_classe(int $id_classe, ?string $code_niveau): void {
    if (!$code_niveau) return;
    $lv2 = db_all("SELECT DISTINCT m.id, m.libelle FROM competence c JOIN matiere m ON m.id=c.id_matiere AND m.actif=1
                   WHERE c.code_niveau=? AND m.libelle LIKE 'LVII%'", [$code_niveau]);
    $id_groupe = (int) db_val("SELECT id_groupe FROM discipline WHERE IDClasses=? LIMIT 1", [$id_classe]);
    if (count($lv2) < 2 || !$id_groupe) return;
    $serie  = mb_strtoupper(trim((string) db_val("SELECT s.libelle FROM classe c JOIN serie s ON s.id=c.id_serie WHERE c.id=?", [$id_classe])));
    $propre = $serie !== '' ? array_values(array_filter($lv2, fn($m) => str_ends_with(mb_strtoupper(trim($m['libelle'])), ' ' . $serie))) : [];
    if ($propre) {
        foreach ($lv2 as $m) {
            if ((int) $m['id'] !== (int) $propre[0]['id']) db_exec("DELETE FROM discipline WHERE IDClasses=? AND id_mat=?", [$id_classe, (int) $m['id']]);
        }
        [$coef, $ordre] = secondaire_reference_coefficients()[$code_niveau . '|' . trim($propre[0]['libelle'])] ?? [1, 1];
        db_exec("INSERT IGNORE INTO discipline (id_mat, IDClasses, id_groupe, coef, ordre) VALUES (?,?,?,?,?)",
                [(int) $propre[0]['id'], $id_classe, $id_groupe, $coef, (string) $ordre]);
        return;
    }
    foreach ($lv2 as $m) {
        [$coef, $ordre] = secondaire_reference_coefficients()[$code_niveau . '|' . trim($m['libelle'])] ?? [1, 1];
        db_exec("INSERT IGNORE INTO discipline (id_mat, IDClasses, id_groupe, coef, ordre) VALUES (?,?,?,?,?)",
                [(int) $m['id'], $id_classe, $id_groupe, $coef, (string) $ordre]);
    }
}

/**
 * Équivalent TECHNIQUE de secondaire_auto_matieres_classe() : en technique
 * les matières dépendent de la FILIÈRE (Électrotechnique, Maçonnerie,
 * Comptabilité…) et pas seulement du niveau. 1) copie depuis une classe sœur
 * (même niveau, même filière) déjà affectée ; 2) sinon programme de
 * référence d'ABZ_MBE (bd/secondaire/reference_programme_technique.php) —
 * matières, coefficients, groupe (Enseignement professionnel / général /
 * autres) et ordre réels. Une matière ou un groupe absent de la base de
 * l'école est ignoré. INSERT IGNORE : jamais d'écrasement.
 */
function secondaire_auto_matieres_classe_technique(int $id_classe): int {
    $c = db_one("SELECT code_niveau, id_filiere, libelle_section FROM classe WHERE id=?", [$id_classe]);
    if (!$c || !$c['code_niveau']) return 0;
    // Modèle « Matières par niveau » du niveau + filière + section, s'il existe
    // (technique anglophone FORM 1-5 sans filière, 12/12/2026 :
    // bd/assoc/seed_ref_ecole_technique_anglophone.sql).
    if (sec_modeles_niveau_dispo()) {
        $modele = db_all("SELECT dn.id_mat, dn.id_groupe, dn.coef, dn.ordre FROM discipline_niveau dn JOIN matiere m ON m.id = dn.id_mat
                          WHERE dn.code_niveau = ? AND dn.id_serie = 0 AND dn.id_filiere = ? AND dn.libelle_section = ? ORDER BY dn.ordre",
                         [$c['code_niveau'], (string) ($c['id_filiere'] ?? ''), (string) ($c['libelle_section'] ?? '')]);
        if ($modele) {
            foreach ($modele as $r) {
                db_exec("INSERT IGNORE INTO discipline (id_mat, IDClasses, id_groupe, coef, ordre) VALUES (?,?,?,?,?)",
                        [(int) $r['id_mat'], $id_classe, (int) $r['id_groupe'], (int) $r['coef'], (string) $r['ordre']]);
            }
            db_exec("UPDATE matiere SET actif=1 WHERE id IN (SELECT id_mat FROM discipline WHERE IDClasses=?)", [$id_classe]);
            return count($modele);
        }
    }
    if (!$c['id_filiere']) return 0;

    $source = db_val(
        "SELECT cl.id FROM classe cl
         WHERE cl.code_niveau=? AND cl.id_filiere=? AND cl.id<>? AND cl.archivee=0
           AND EXISTS (SELECT 1 FROM discipline d WHERE d.IDClasses=cl.id)
         ORDER BY cl.id LIMIT 1",
        [$c['code_niveau'], $c['id_filiere'], $id_classe]
    );
    if ($source) {
        $rows = db_all("SELECT id_mat, id_groupe, coef, ordre FROM discipline WHERE IDClasses=?", [(int) $source]);
    } else {
        static $prog = null;
        if ($prog === null) {
            $f = __DIR__ . '/../bd/secondaire/reference_programme_technique.php';
            $prog = is_file($f) ? (require $f) : [];
        }
        $rows = [];
        $mats    = array_flip(array_map('intval', array_column(db_all("SELECT id FROM matiere WHERE actif=1"), 'id')));
        $groupes = array_flip(array_map('intval', array_column(db_all("SELECT id_groupe_comp FROM groupe"), 'id_groupe_comp')));
        foreach ($prog[$c['code_niveau']][$c['id_filiere']] ?? [] as $r) {
            if (isset($mats[$r['id_mat']], $groupes[$r['id_groupe']])) $rows[] = $r;
        }
    }
    foreach ($rows as $r) {
        db_exec(
            "INSERT IGNORE INTO discipline (id_mat, IDClasses, id_groupe, coef, ordre) VALUES (?,?,?,?,?)",
            [$r['id_mat'], $id_classe, $r['id_groupe'], $r['coef'], (string) $r['ordre']]
        );
    }
    return count($rows);
}

// Un compte non-ENSEIGNANT (ex. COMPTABLE) est-il par ailleurs affecté à
// enseigner une classe cette année ? (demande explicite du 22/08/2026 : les
// menus Discipline/Pédagogie ne s'affichent pour un Agent financier QUE
// s'il est EN MÊME TEMPS enseignant). Le rôle du compte reste unique
// (user.matricule_ens -> enseignant.id_fonction, un seul rôle "officiel"),
// donc le signal factuel retenu est une affectation réelle dans
// enseignat_classe/enseignat_classe_arabe pour l'année active — pas un 2e
// rôle qui n'existe pas dans ce modèle de données.
function agent_est_aussi_enseignant(): bool {
    // Rôle COMPTABLE (et la double-casquette qu'il décrit) n'existe pas
    // dans le schéma secondaire — enseignat_classe non plus. No-op.
    if (function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire') return false;
    $mat = matricule_ens_courant();
    if (!$mat) return false;
    $val_annee = get_annee_active()['val_annee'] ?? '';
    if (!$val_annee) return false;
    $nb = (int) db_val("SELECT COUNT(*) FROM enseignat_classe WHERE matricule_ens=? AND val_annee=?", [$mat, $val_annee]);
    if ($nb > 0) return true;
    return (int) db_val("SELECT COUNT(*) FROM enseignat_classe_arabe WHERE matricule_ens=? AND val_annee=?", [$mat, $val_annee]) > 0;
}

// ── Restriction des classes visibles par un enseignant (piste française
// « compétences » uniquement — primaire/pages/enseignants/liste.php, onglet
// « Affectation des classes », demande explicite du 29/08/2026) ───────────
// DIRECTEUR/SECRETAIRE continuent de tout voir (retour null = « pas de
// restriction ») ; un ENSEIGNANT (ou un COMPTABLE affecté à enseigner,
// agent_est_aussi_enseignant() ci-dessus) ne voit que les classes où il a
// été affecté (enseignat_classe) pour l'année en cours. Ne concerne QUE
// primaire/pages/notes(_arabe)/… non — piste arabe hors scope, voir enseignat_classe
// vs enseignat_classe_arabe.
// $piste : 'fr' -> enseignat_classe ; 'ar' -> enseignat_classe_arabe ;
// 'union' (défaut) -> les deux. Les enseignant(e)s FR et AR sont des
// personnes distinctes, affectées séparément (primaire/pages/enseignants/liste.php,
// onglet Affectation) : une page de la piste française ne doit filtrer que
// sur enseignat_classe, une page arabe que sur enseignat_classe_arabe.
// DIRECTEUR / SECRETAIRE / FONDATEUR ne sont jamais restreints (null).
function classes_ids_visibles(string $val_annee, string $piste = 'union'): ?array {
    if (in_array(role_connecte(), ['DIRECTEUR', 'SECRETAIRE'], true)) return null;
    if (function_exists('est_fondateur') && est_fondateur()) return null;
    $mat = matricule_ens_courant();
    if (!$mat) return [];
    $tables = (($__m10 = $piste) === 'fr' ? (['enseignat_classe'])
        : ($__m10 === 'ar' ? (['enseignat_classe_arabe'])
        : (['enseignat_classe', 'enseignat_classe_arabe'])));
    $ids = [];
    foreach ($tables as $t) {
        foreach (db_all("SELECT IDClasses FROM $t WHERE matricule_ens=? AND val_annee=?", [$mat, $val_annee]) as $r) {
            $ids[(int) $r['IDClasses']] = true;
        }
    }
    return array_map('intval', array_keys($ids));
}

// Filtre une liste de classes déjà chargée (tableaux avec clé 'IDClasses')
// selon classes_ids_visibles() — à appeler juste après le db_all() qui
// construit le <select>/la liste de classes d'une page Pédagogie/Discipline,
// jamais sur des requêtes Finances/RH (non concernées).
function filtrer_classes_visibles(array $classes, string $val_annee, string $piste = 'union'): array {
    $ids = classes_ids_visibles($val_annee, $piste);
    if ($ids === null) return $classes;
    return array_values(array_filter($classes, fn(array $c): bool => in_array((int) $c['IDClasses'], $ids, true)));
}

// Garde SERVEUR : refuse net (403) l'accès d'un(e) enseignant(e) à une
// classe hors de son périmètre — à appeler dès qu'une page reçoit un
// identifiant de classe en paramètre (?classe=, IDClasses…), APRÈS les
// gardes de rôle. $id_classe 0/vide = pas de classe encore choisie (laissé
// passer : les listes sont déjà filtrées par filtrer_classes_visibles()).
function exiger_acces_classe(int $id_classe, string $val_annee, string $piste = 'union'): void {
    if ($id_classe <= 0) return;
    $ids = classes_ids_visibles($val_annee, $piste);
    if ($ids === null) return;                       // rôle non restreint
    if (!in_array($id_classe, $ids, true)) {
        http_response_code(403);
        die('<div style="font-family:sans-serif;padding:2rem;color:#b91c1c">
             Accès refusé : cette classe ne fait pas partie de vos affectations.</div>');
    }
}

// Idem, à partir d'un élève : résout sa classe pour l'année active via
// `inscrire` puis délègue à exiger_acces_classe(). Un élève non inscrit
// cette année est invisible pour un(e) enseignant(e) restreint(e).
function exiger_acces_eleve(int $id_eleve, string $piste = 'union'): void {
    $val_annee = get_annee_active()['val_annee'] ?? '';
    $ids = classes_ids_visibles($val_annee, $piste);
    if ($ids === null) return;                       // rôle non restreint
    if ($id_eleve <= 0) return;
    $classes_eleve = array_map('intval', array_column(
        db_all("SELECT IDClasses FROM inscrire WHERE id_eleve=? AND val_annee=?", [$id_eleve, $val_annee]),
        'IDClasses'
    ));
    if (!array_intersect($classes_eleve, $ids)) {
        http_response_code(403);
        die('<div style="font-family:sans-serif;padding:2rem;color:#b91c1c">
             Accès refusé : cet élève ne fait pas partie de vos classes.</div>');
    }
}

// ── Contrôle d'accès par classe / élève — ÉCOLE SECONDAIRE ─────────────
// Équivalent secondaire de classes_ids_visibles()/exiger_acces_*() ci-dessus
// (schéma différent : dispenser / enseignat_principal / sg, année = libellé).
// Empêche d'ouvrir la fiche, la liste, la carte, le certificat ou le
// bulletin d'un élève hors de son périmètre en modifiant l'identifiant dans
// la barre d'adresse (?id=, ?eleve=, ?classe=).
//   ENSEIGNANT : classes où il enseigne (dispenser) + dont il est PP ;
//   SG, CENSEUR : son périmètre + classes où il enseigne / est PP ;
//   autres     : non restreints (null) — leurs pages restent gardées par rôle.
// $pp_seulement : seulement les classes dont il est professeur principal
// (règle des bulletins, comme secondaire/general/pages/bulletins/pdf_classe.php).
function sec_classes_ids_visibles(bool $pp_seulement = false): ?array {
    $role = role_connecte();
    if ($role === 'CENSEUR' && $pp_seulement) return null;
    if (!in_array($role, ['ENSEIGNANT', 'SG', 'CENSEUR'], true)) return null;
    $mat   = matricule_ens_courant();
    $ids   = [];
    if (!$pp_seulement && $role !== 'ENSEIGNANT') {
        $perim = sec_perimetre_connecte();
        if ($perim === null) return null;
        foreach ($perim as $id) $ids[$id] = true;
    }
    if (!$mat) return array_keys($ids);
    $annee = get_annee_active()['libelle'] ?? '';
    $sql   = ["SELECT IDClasses FROM enseignat_principal WHERE matricule_ens=? AND val_annee=?"];
    if (!$pp_seulement) $sql[] = "SELECT IDClasses FROM dispenser WHERE matricule_ens=? AND val_annee=?";
    foreach ($sql as $q) foreach (db_all($q, [$mat, $annee]) as $r) $ids[(int) $r['IDClasses']] = true;
    return array_keys($ids);
}

function sec_refuser_acces(string $message) {
    http_response_code(403);
    die('<div style="font-family:sans-serif;padding:2rem;color:#b91c1c">' . h($message) . '</div>');
}

function sec_classe_eleve(int $id_eleve): int {
    return (int) db_val("SELECT id_classe FROM inscription WHERE id_eleve=? AND id_annee=?",
                        [$id_eleve, (int) (get_annee_active()['id'] ?? 0)]);
}

function exiger_acces_classe_secondaire(int $id_classe): void {
    if ($id_classe <= 0) return;
    $ids = sec_classes_ids_visibles();
    if ($ids !== null && !in_array($id_classe, $ids, true)) sec_refuser_acces('Accès refusé : cette classe ne fait pas partie de vos classes.');
}

function exiger_acces_eleve_secondaire(int $id_eleve): void {
    if ($id_eleve <= 0) return;
    $ids = sec_classes_ids_visibles();
    if ($ids !== null && !in_array(sec_classe_eleve($id_eleve), $ids, true)) sec_refuser_acces('Accès refusé : cet élève ne fait pas partie de vos classes.');
}

// Bulletin individuel : administration, ou professeur principal de la classe
// de l'élève — mêmes personnes que pour le bulletin de classe.
function exiger_acces_bulletin_secondaire(int $id_eleve): void {
    $role = role_connecte();
    if (in_array($role, ['ADMIN', 'PROVISEUR', 'FONDATEUR', 'CENSEUR', 'MEMBRE_ASSOCIATION'], true)
        || (function_exists('est_visite_association') && est_visite_association())
        || (function_exists('est_proprietaire_ecole') && est_proprietaire_ecole())) return;
    if ($role === 'ENSEIGNANT' && in_array(sec_classe_eleve($id_eleve), sec_classes_ids_visibles(true) ?? [], true)) return;
    sec_refuser_acces('Accès refusé : seuls l\'administration et le professeur principal de la classe peuvent consulter ce bulletin.');
}

// ── Questions secrètes (récupération de mot de passe — migration_v45) ────

function utilisateur_a_questions(int $id_user): bool {
    if (!$id_user) return false;
    if (function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire') {
        return (int) db_val("SELECT COUNT(*) FROM utilisateur_question_secrete WHERE id_utilisateur = ?", [$id_user]) >= 2;
    }
    return (int) db_val("SELECT COUNT(*) FROM user_question_secrete WHERE id_user = ?", [$id_user]) >= 2;
}

// « Plus tard » sur les questions de sécurité : rappel reporté de 3 semaines
// (cookie par navigateur et par compte).
const QUESTIONS_SECURITE_REPORT_JOURS = 21;

function questions_securite_cookie(): string {
    $base = (function_exists('ecole_courante') && ecole_courante()) ? (string) (ecole_courante()['db_name'] ?? '') : (defined('DB_NAME') ? DB_NAME : '');
    return 'siges_qs2_' . substr(sha1($base . '|' . (int) ($_SESSION['user_id'] ?? 0)), 0, 12);
}
function questions_securite_reportees(): bool {
    if (!empty($_SESSION['questions_securite_reportees'])) return true;
    $fin = (int) ($_COOKIE[questions_securite_cookie()] ?? 0);
    return $fin > time();
}
function questions_securite_reporter(): void {
    $_SESSION['questions_securite_reportees'] = true;
    $fin = time() + QUESTIONS_SECURITE_REPORT_JOURS * 86400;
    if (!headers_sent()) {
        setcookie(questions_securite_cookie(), (string) $fin, [
            'expires'  => $fin,
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    $_COOKIE[questions_securite_cookie()] = (string) $fin;
}

function normaliser_reponse(string $r): string {
    return mb_strtolower(trim($r), 'UTF-8');
}

function exiger_role(array $roles): void {
    exiger_connexion();
    // Compte propriétaire de l'école : toutes les pages (23/10/2026).
    if (function_exists('est_proprietaire_ecole') && est_proprietaire_ecole()) return;
    // Membre association en visite.
    if (function_exists('est_visite_association') && est_visite_association()) {
        // Administrateur (superadmin/propriétaire) : lecture accordée sur
        // toutes les pages, comportement inchangé (« visiter toutes les
        // infos »). Les écritures restent bloquées par csrf_verifier() /
        // db_exec() (est_lecture_seule()).
        if (function_exists('est_visite_association_administrateur') && est_visite_association_administrateur()) {
            return;
        }
        // Membre / Superviseur : bloqué pour de vrai (pas juste en lecture
        // seule) si la page est masquée pour son rôle synthétique
        // MEMBRE_ASSOCIATION — Utilisateurs/Paramètres école par défaut,
        // configurable depuis association/acces.php. Demande du 23/09/2026 :
        // ces rubriques ne doivent pas être VUES, pas seulement non-modifiables.
        if (function_exists('niveau_central_page_courante') && niveau_central_page_courante() === 'masque') {
            http_response_code(403);
            die('<div style="font-family:sans-serif;padding:2rem;color:#b45309">
                 Cette rubrique n\'est pas accessible à votre profil de visite.</div>');
        }
        return;
    }
    // Règle « Privilèges » centrale (association/acces.php) : un octroi
    // 'lecture' ou 'ecriture' sur cette page ouvre l'accès à ce rôle/compte
    // même s'il n'est pas dans la liste blanche. L'écriture reste gouvernée
    // par est_lecture_seule().
    if (function_exists('niveau_central_page_courante')
        && in_array(niveau_central_page_courante(), ['lecture', 'ecriture'], true)) {
        return;
    }
    // FONDATEUR : accès en LECTURE à toutes les pages de son école (mêmes
    // écritures bloquées en aval). Sa seule page d'écriture — directeur.php —
    // pose sa propre garde exiger_role(['FONDATEUR']) qui passe par ici aussi.
    if (function_exists('est_fondateur') && est_fondateur() && !in_array('FONDATEUR', $roles, true)) {
        return;
    }
    if (!in_array(role_connecte(), $roles, true)) {
        die('<div style="font-family:sans-serif;padding:2rem;color:red">
             Accès refusé. Vous n\'avez pas les droits nécessaires.</div>');
    }
}

// Garde d'accès SERVEUR (pas seulement le masquage de menu de
// noyau/layout/header.php) pour tout le module Pédagogie/Discipline — notes,
// absences, bulletins, statistiques, conseils de classe, résultats annuels,
// compétences/matières, pistes française ET arabe. Verrouillage explicite
// demandé le 22/08/2026 (suite à l'ajout du rôle COMPTABLE) : un Agent
// financier ne doit PAS pouvoir accéder à ces pages même en devinant l'URL
// directe, sauf s'il est EN MÊME TEMPS affecté à enseigner une classe cette
// année (agent_est_aussi_enseignant()) — exactement la même règle que la
// visibilité du menu, appliquée ici côté serveur pour ne plus dépendre
// uniquement de l'affichage. À appeler à la place de exiger_connexion() (pas
// en plus : l'appelle déjà en interne).
function exiger_acces_pedagogie(): void {
    exiger_connexion();
    if (function_exists('est_visite_association') && est_visite_association()) return;
    if (function_exists('est_proprietaire_ecole') && est_proprietaire_ecole()) return;
    if (function_exists('niveau_central_page_courante')
        && in_array(niveau_central_page_courante(), ['lecture', 'ecriture'], true)) return;
    if (function_exists('est_fondateur') && est_fondateur()) return;
    if (in_array(role_connecte(), ['DIRECTEUR', 'ENSEIGNANT', 'SECRETAIRE'], true)) return;
    if (agent_est_aussi_enseignant()) return;
    die('<div style="font-family:sans-serif;padding:2rem;color:red">
         Accès refusé. Vous n\'avez pas les droits nécessaires.</div>');
}

// Écarte explicitement UN rôle précis d'une page par ailleurs ouverte à tous
// les connectés (exiger_connexion()) — utilisé pour les 3 documents élève
// que le profil COMPTABLE (Agent financier) ne doit jamais imprimer (fiche
// PDF, certificat de scolarité, carte scolaire — demande explicite du
// 22/08/2026), sans avoir à réénumérer DIRECTEUR/ENSEIGNANT/SECRETAIRE (et
// tout futur rôle) dans un exiger_role() à liste blanche. À appeler APRÈS
// exiger_connexion() (suppose déjà un utilisateur connecté).
function interdire_role(string $role_interdit, string $message = 'Accès refusé.'): void {
    if (function_exists('est_visite_association') && est_visite_association()) return;
    if (role_connecte() === $role_interdit) {
        die('<div style="font-family:sans-serif;padding:2rem;color:red">' . h($message) . '</div>');
    }
}

// ── Garde d'accès : année scolaire RÉELLEMENT active ─────────────────
// Contrairement à get_annee_active() (qui retombe volontairement sur l'année
// la plus récente pour ne jamais casser un calcul déjà en cours), cette
// garde exige qu'une année soit EXPLICITEMENT activée (Etat_annee_scolaire=1)
// — demande explicite du 18/08/2026 : tant qu'aucune année n'est active, tout
// le module Pédagogie (menus Discipline + Pédagogie) doit être inaccessible,
// jamais une page qui travaillerait silencieusement sur "la dernière année en
// date" sans que l'admin l'ait choisie. Redirige vers le tableau de bord avec
// un message flash si aucune année n'est active — protection SERVEUR en
// complément du blocage JS au clic sur le menu (voir noyau/layout/header.php et
// noyau/layout/footer.php, modale #modalAnneeInactive), pour un accès direct par
// URL qui contournerait le clic.
function exiger_annee_active(): void {
    exiger_connexion();
    $active = db_val("SELECT COUNT(*) FROM annee_scolaire WHERE Etat_annee_scolaire=1");
    if (!$active) {
        flash_set('erreur', "Aucune année scolaire active — activez une année dans Paramètres pour accéder à ce module.");
        rediriger('noyau/dashboard.php');
    }
}

// ── Messages flash ────────────────────────────────────────────

function flash_set(string $type, string $msg): void {
    session_init();
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function flash_get(): ?array {
    session_init();
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function flash_html(): string {
    $f = flash_get();
    if (!$f) return '';
    $map = [
        'succes'  => ['success', 'check-circle'],
        'erreur'  => ['danger',  'exclamation-triangle'],
        'info'    => ['info',    'info-circle'],
        'alerte'  => ['warning', 'exclamation-circle'],
    ];
    [$bs, $icon] = $map[$f['type']] ?? ['secondary', 'info-circle'];
    return '<div class="alert alert-' . $bs . ' alert-dismissible fade show d-flex align-items-center gap-2 py-2" role="alert">
              <i class="bi bi-' . $icon . '"></i>
              <span>' . h($f['msg']) . '</span>
              <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>';
}

// ── Sécurité ──────────────────────────────────────────────────

// Échappe les sorties HTML
function h(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Nom d'élève avec son nom arabe entre parenthèses (eleve.Nom_arabe_elv,
// v27 — pas toujours renseigné, ~224/271). Utilisé sur les pages de saisie
// de notes (FR + arabe) pour repérer l'élève dans les 2 écritures. Retourne
// du HTML déjà échappé, prêt à échoïr directement (jamais re-passer par h()).
// $riche=false : texte brut (échappé quand même) pour un contexte sans HTML
// (ex. <option> d'un <select>) — pas de <span dir="rtl"> dans ce cas.
function nom_eleve_aff(?string $nom_fr, ?string $prenom_fr, ?string $nom_ar, bool $riche = true): string {
    $fr = trim(mb_strtoupper((string) $nom_fr) . ' ' . (string) $prenom_fr);
    $ar = trim((string) $nom_ar);
    if ($ar === '') return h($fr);
    if (!$riche) return h($fr . ' (' . $ar . ')');
    return h($fr) . ' <span class="text-muted" dir="rtl" lang="ar" style="font-weight:400;font-size:.92em">(' . h($ar) . ')</span>';
}

// Nettoie une entrée POST
function post(string $key, string $default = ''): string {
    return trim((string)($_POST[$key] ?? $default));
}

// Jeton CSRF
// ── Localisation après connexion (bd/lib/audit.php, audit_gps_enregistrer) ──
// 31/10/2026 : position GPS demandée à la connexion, d'abord OBLIGATOIRE.
// 30/11/2026 : devenue FACULTATIVE (demande explicite) :
//  - après connexion, petite carte « Autoriser / Plus tard » ;
//  - « Plus tard » : plus redemandé sur ce navigateur pendant 3 MOIS
//    (cookie LOCALISATION_COOKIE = 'plus_tard' — 5 ans jusqu'au 01/12/2026) ;
//    se réactive dans Mon compte (compte/profil.php,
//    secondaire/commun/profil_contenu.php, association/securite.php) via
//    localisation_reglage_html() ;
//  - « Autoriser » : retenu aussi (cookie 'autorise', 3 mois, 01/12/2026) —
//    la carte ne revient plus : la position est demandée directement au
//    navigateur (silencieux s'il l'a mémorisée, sinon sa propre fenêtre).
//    Avant : Chrome « Autoriser cette fois » oubliait l'accord, et la carte
//    revenait à chaque connexion ;
//  - « Réinitialiser » (Mon compte) : redemande une position FRAÎCHE
//    (maximumAge 0 — certains navigateurs resservaient une ancienne position
//    en cache) et remplace celle de la connexion en cours.
const LOCALISATION_COOKIE = 'siges_localisation';
const LOCALISATION_DUREE  = 90 * 86400;   // 3 mois

/** Choix retenu sur ce navigateur : 'plus_tard', 'autorise' ou '' (rien de retenu). */
function localisation_choix(): string {
    $v = (string) ($_COOKIE[LOCALISATION_COOKIE] ?? '');
    // Ancien cookie « non » (5 ans, 30/11/2026) : ramené à 3 mois à partir d'aujourd'hui.
    if ($v === 'non') { localisation_definir('plus_tard'); return 'plus_tard'; }
    return in_array($v, ['plus_tard', 'autorise'], true) ? $v : '';
}
/** Localisation désactivée sur ce navigateur (« Plus tard » ou Mon compte) ? */
function localisation_desactivee(): bool {
    return localisation_choix() === 'plus_tard';
}
/** « Autoriser » déjà choisi sur ce navigateur ? */
function localisation_autorisee(): bool {
    return localisation_choix() === 'autorise';
}
/** Retient le choix ('plus_tard' | 'autorise') pour 3 mois, ou l'efface ('' = redemander). */
function localisation_definir(string $choix): void {
    $choix = in_array($choix, ['plus_tard', 'autorise'], true) ? $choix : '';
    $opts = [
        'expires'  => $choix !== '' ? time() + LOCALISATION_DUREE : time() - 3600,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ];
    if (!headers_sent()) setcookie(LOCALISATION_COOKIE, $choix, $opts);
    if ($choix !== '') $_COOKIE[LOCALISATION_COOKIE] = $choix; else unset($_COOKIE[LOCALISATION_COOKIE]);
}
/** Compatibilité : true = « Plus tard » (désactivée), false = redemander. */
function localisation_definir_desactivee(bool $desactivee): void {
    localisation_definir($desactivee ? 'plus_tard' : '');
}

// Demande facultative, une fois par connexion (pied de page). Rien si
// « Plus tard » a été choisi sur ce navigateur. « Autoriser » déjà choisi
// (01/12/2026) : pas de carte, position demandée directement au navigateur.
// Sinon : position déjà autorisée par le navigateur → prise sans rien
// afficher ; refusée → rien n'est affiché (réactivation depuis Mon compte) ;
// sinon carte « Autoriser / Plus tard ».
function audit_gps_script(): string {
    $g = $_SESSION['audit_gps'] ?? null;
    if (!is_array($g) || empty($g['jeton'])) return '';
    if (localisation_desactivee()) { unset($_SESSION['audit_gps']); return ''; }
    $url = APP_URL . '/noyau/ajax/geo_position.php';
    $deja_autorise = localisation_autorisee();
    return '<script>(function(){var u=' . json_encode($url) . ',t=' . json_encode($g['jeton']) . ',deja=' . ($deja_autorise ? 'true' : 'false') . ';'
         . 'function env(d){d.jeton=t;var f=new FormData();for(var k in d)f.append(k,d[k]);'
         . 'fetch(u,{method:"POST",body:f,credentials:"same-origin"}).catch(function(){});}'
         . 'if(!navigator.geolocation||!window.isSecureContext){env({refus:"indisponible"});return;}'
         // a = clic sur « Autoriser » : le serveur retient ce choix (cookie 3 mois).
         . 'function pos(a){navigator.geolocation.getCurrentPosition(function(p){env({lat:p.coords.latitude,lon:p.coords.longitude,precision:Math.round(p.coords.accuracy||0),autorise:a?1:""});},'
         . 'function(e){env({refus:e&&e.code===1?"refus":"echec",autorise:a?1:""});},{enableHighAccuracy:true,timeout:20000,maximumAge:0});}'
         . 'if(deja){pos(false);return;}'
         . 'function carte(){var c=document.createElement("div");c.setAttribute("role","dialog");c.setAttribute("aria-label","Localisation");'
         . 'c.style.cssText="position:fixed;right:16px;bottom:16px;z-index:2000;max-width:340px;background:#fff;border:1px solid #dbe2ef;border-radius:14px;box-shadow:0 10px 30px rgba(15,26,58,.25);padding:14px 16px;font:13px/1.45 system-ui,sans-serif;color:#1e2a3a";'
         . 'c.innerHTML=\'<div style="display:flex;gap:10px;align-items:flex-start"><div style="font-size:22px;color:#c9a227;line-height:1">&#9873;</div><div>'
         . '<div style="font-weight:700;margin-bottom:2px">Partager votre position ?</div>'
         . '<div style="color:#6b7280;font-size:12px">Facultatif. Elle sert uniquement au journal des connexions (sécurité du compte). Vous pourrez changer ce choix dans Mon compte.</div>'
         . '<div style="display:flex;gap:8px;margin-top:10px"><button type="button" data-r="oui" class="btn btn-primary btn-sm">Autoriser</button>'
         . '<button type="button" data-r="non" class="btn btn-light btn-sm border">Plus tard</button></div></div></div>\';'
         . 'c.addEventListener("click",function(e){var b=e.target.closest("button[data-r]");if(!b)return;c.remove();'
         . 'if(b.getAttribute("data-r")==="oui")pos(true);else env({plus_tard:1});});document.body.appendChild(c);}'
         . 'if(navigator.permissions&&navigator.permissions.query){navigator.permissions.query({name:"geolocation"}).then(function(s){'
         . 'if(s.state==="granted")pos(false);else if(s.state==="denied")env({refus:"refus"});else carte();}).catch(carte);}else{carte();}'
         . '})();</script>';
}

// Ancien écran de blocage « Localisation obligatoire » (31/10/2026) :
// supprimé le 30/11/2026, la localisation est facultative. Fonction gardée
// sans effet pour les appels existants (noyau/layout/header.php,
// association/_layout.php).
function audit_gps_exiger(string $url_deconnexion): void {
}

/**
 * Bloc « Localisation » de Mon compte (30/11/2026) : état sur ce navigateur,
 * activer / désactiver la demande à la connexion, et « Réinitialiser » —
 * redemande une position fraîche au navigateur (sans cache) et l'enregistre
 * sur la connexion en cours. Rendu en carte Bootstrap (école et association).
 */
function localisation_reglage_html(): string {
    $desact  = localisation_desactivee();
    $retour  = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $act     = APP_URL . '/compte/localisation.php';
    $geo     = APP_URL . '/noyau/ajax/geo_position.php';
    $csrf    = csrf_generer();
    ob_start(); ?>
<div class="card mt-3" id="carte-localisation">
  <div class="card-header py-2 d-flex align-items-center gap-2" style="background:#f8faff">
    <i class="bi bi-geo-alt text-primary"></i>
    <span class="fw-semibold" style="font-size:.82rem">Localisation</span>
    <span class="ms-auto badge <?= $desact ? 'bg-secondary' : 'bg-success' ?>" id="loc-badge-pref" style="font-size:.65rem">
      <?= $desact ? 'Désactivée sur ce navigateur (3 mois)'
                  : (localisation_autorisee() ? 'Autorisée sur ce navigateur' : 'Demandée à la connexion') ?>
    </span>
  </div>
  <div class="card-body" style="font-size:.78rem">
    <p class="text-muted mb-2">
      Facultative. Votre position est seulement notée dans le journal des connexions (sécurité du compte).
      Ce réglage vaut pour <strong>ce navigateur</strong> et est retenu 3 mois.
    </p>
    <div class="d-flex flex-wrap gap-2 align-items-center">
      <form method="post" action="<?= h($act) ?>" class="m-0" id="loc-form-pref">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="retour" value="<?= h($retour) ?>">
        <input type="hidden" name="action" value="<?= $desact ? 'activer' : 'desactiver' ?>">
        <button class="btn btn-sm <?= $desact ? 'btn-primary' : 'btn-outline-secondary' ?>">
          <i class="bi bi-<?= $desact ? 'toggle-on' : 'toggle-off' ?> me-1"></i>
          <?= $desact ? 'Réactiver la demande à la connexion' : 'Ne plus me demander' ?>
        </button>
      </form>
      <button type="button" class="btn btn-sm btn-outline-primary" id="loc-reinit">
        <i class="bi bi-arrow-clockwise me-1"></i>Réinitialiser ma position
      </button>
      <span class="text-muted" id="loc-etat-nav" style="font-size:.72rem"></span>
    </div>
    <div id="loc-resultat" class="mt-2 d-none"></div>
    <details class="mt-2">
      <summary class="text-primary" style="cursor:pointer;font-size:.74rem">Le navigateur garde une ancienne position ou a mémorisé un refus ?</summary>
      <ul class="mb-0 mt-1 ps-3 text-muted" style="font-size:.74rem">
        <li>Cliquez sur l'icône <i class="bi bi-lock"></i> ou <i class="bi bi-sliders"></i> à gauche de l'adresse du site, puis
          <em>Réinitialiser les autorisations</em> (Chrome / Edge) ou retirez l'autorisation <em>Position</em> (Firefox), puis rechargez la page.</li>
        <li>Téléphone : activez la <em>Localisation</em> de l'appareil. Ordinateur Windows : <em>Paramètres → Confidentialité et sécurité →
          Localisation</em> et allumez le <em>Wi-Fi</em>, sinon la position n'est qu'une estimation à ± 50 km.</li>
        <li>Ensuite, cliquez sur « Réinitialiser ma position ».</li>
      </ul>
    </details>
  </div>
</div>
<!-- Confirmation « Réinitialiser ma position » (30/11/2026). Contenu adapté à
     ce que le navigateur a retenu : position refusée -> marche à suivre pour
     lever le blocage (un site ne peut PAS effacer lui-même un refus mémorisé
     par le navigateur), statut mis à jour en direct, reprise automatique dès
     que le blocage est levé ; sinon simple confirmation. -->
<div class="modal fade" id="modalLocReinit" tabindex="-1" aria-labelledby="modalLocReinitTitre">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:14px;overflow:hidden">
      <div class="modal-header py-2" style="background:#f8faff">
        <h6 class="modal-title fw-bold d-flex align-items-center gap-2" id="modalLocReinitTitre" style="font-size:.9rem">
          <i class="bi bi-geo-alt text-primary"></i><span data-loc="titre">Réinitialiser ma position</span>
        </h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
      </div>
      <div class="modal-body" style="font-size:.82rem">
        <div class="d-flex align-items-center gap-2 mb-2">
          <span class="text-muted">Statut du navigateur :</span>
          <span class="badge" data-loc="statut">—</span>
        </div>
        <div data-loc="corps-ok">
          Une nouvelle position va être demandée au navigateur (sans utiliser son cache). Elle remplacera celle enregistrée
          pour votre connexion en cours, et la demande à la connexion sera réactivée.
          <div class="text-muted mt-2" data-loc="note-prompt" style="font-size:.76rem">
            <i class="bi bi-info-circle me-1"></i>Le navigateur va vous demander l'autorisation : choisissez <em>Autoriser</em>.
          </div>
        </div>
        <div data-loc="corps-refus" class="d-none">
          <div class="alert alert-warning py-2 px-2 mb-2" style="font-size:.78rem">
            <i class="bi bi-shield-exclamation me-1"></i>Le navigateur a <strong>mémorisé un refus</strong> pour ce site : tant qu'il n'est pas levé,
            il ne demandera plus rien. Seul vous pouvez le lever, dans le navigateur :
          </div>
          <ol class="ps-3 mb-2" data-loc="etapes" style="font-size:.78rem"></ol>
          <div class="text-muted" style="font-size:.74rem">
            <i class="bi bi-arrow-repeat me-1"></i>Dès que le statut passe à « demandera l'autorisation » ou « autorisée », la demande repart toute seule.
            Sinon, cliquez sur « Vérifier à nouveau ».
          </div>
        </div>
        <?php // Le site est autorisé dans le navigateur, mais l'APPAREIL bloque la position
              // (Windows : services de localisation coupés / applis de bureau interdites) :
              // Chrome renvoie alors la même erreur qu'un refus (« User denied Geolocation »). ?>
        <div data-loc="corps-systeme" class="d-none">
          <div class="alert alert-warning py-2 px-2 mb-2" style="font-size:.78rem">
            <i class="bi bi-pc-display me-1"></i>Votre navigateur <strong>autorise</strong> bien ce site, mais <strong>l'appareil</strong>
            ne lui donne pas la position : la localisation est coupée au niveau du système.
          </div>
          <ol class="ps-3 mb-2" data-loc="etapes-systeme" style="font-size:.78rem"></ol>
          <div class="text-muted" style="font-size:.74rem">Puis cliquez sur « Réessayer ».</div>
        </div>
      </div>
      <div class="modal-footer py-2">
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Annuler</button>
        <button type="button" class="btn btn-outline-primary btn-sm d-none" data-loc="verifier"><i class="bi bi-arrow-repeat me-1"></i>Vérifier à nouveau</button>
        <button type="button" class="btn btn-primary btn-sm" data-loc="confirmer"><i class="bi bi-check-lg me-1"></i>Confirmer</button>
      </div>
    </div>
  </div>
</div>
<script>
(function () {
  var btn = document.getElementById('loc-reinit'), res = document.getElementById('loc-resultat'), nav = document.getElementById('loc-etat-nav');
  var modalEl = document.getElementById('modalLocReinit');
  var U = <?= json_encode($geo) ?>, C = <?= json_encode($csrf) ?>;
  var etats = {granted: 'position autorisée', denied: 'position refusée', prompt: 'demandera l\'autorisation'};
  var couleurs = {granted: 'bg-success', denied: 'bg-danger', prompt: 'bg-secondary'};
  var perm = null, etat = '';   // PermissionStatus et dernier état connu
  function q(n) { return modalEl.querySelector('[data-loc="' + n + '"]'); }

  // Étapes pour lever un refus, selon le navigateur.
  (function () {
    var ua = navigator.userAgent, e;
    if (/Firefox\//.test(ua)) e = ["Cliquez sur l'icône <i class='bi bi-sliders'></i> ou <i class='bi bi-lock'></i> à gauche de l'adresse.",
      "Dans <em>Permissions</em>, cliquez sur la croix à côté de <em>Accéder à votre position</em> (bloqué).", "Revenez ici : la demande repartira."];
    else if (/Safari\//.test(ua) && !/Chrome|Chromium|Edg\//.test(ua)) e = ["Menu <em>Safari → Réglages pour ce site web</em> (iPhone : <em>aA</em> dans la barre d'adresse).",
      "Mettez <em>Position</em> sur <em>Demander</em>.", "Revenez ici et cliquez sur « Vérifier à nouveau »."];
    else e = ["Cliquez sur l'icône <i class='bi bi-sliders'></i> ou <i class='bi bi-lock'></i> à gauche de l'adresse du site.",
      "Mettez <em>Position</em> sur <em>Autoriser</em>, ou cliquez sur <em>Réinitialiser les autorisations</em>.",
      "Revenez ici : la demande repartira (sinon « Vérifier à nouveau »)."];
    e.push("Téléphone : la <em>Localisation</em> de l'appareil doit aussi être activée.");
    q('etapes').innerHTML = '<li>' + e.join('</li><li>') + '</li>';
    // Étapes « appareil » selon le système.
    var s;
    if (/Windows/.test(ua)) s = ["Ouvrez <em>Paramètres Windows → Confidentialité et sécurité → Localisation</em> (ou tapez « localisation » dans le menu Démarrer).",
      "Activez <em>Services de localisation</em>.", "Activez aussi <em>Autoriser les applications à accéder à votre position</em> et, plus bas, <em>Autoriser les applications de bureau à accéder à votre position</em> (Chrome en fait partie).",
      "Allumez le <em>Wi-Fi</em> (même sans vous connecter) : sans lui, la position n'est qu'une estimation à ± 50 km.",
      "Si besoin, fermez complètement Chrome puis rouvrez-le."];
    else if (/Mac OS X|Macintosh/.test(ua) && !/Mobile/.test(ua)) s = ["Menu Pomme → <em>Réglages Système → Confidentialité et sécurité → Service de localisation</em>.",
      "Activez le service, puis cochez votre navigateur (Chrome, Safari…) dans la liste.", "Fermez puis rouvrez le navigateur si besoin."];
    else if (/Android/.test(ua)) s = ["Activez la <em>Localisation</em> du téléphone (paramètres rapides).",
      "<em>Paramètres → Applications → Chrome → Autorisations → Position</em> : <em>Autoriser</em>."];
    else if (/iPhone|iPad/.test(ua)) s = ["<em>Réglages → Confidentialité et sécurité → Service de localisation</em> : activé.",
      "Dans la même liste, ouvrez votre navigateur et choisissez <em>Lorsque l'app est active</em>."];
    else s = ["Activez la localisation dans les réglages de votre appareil et autorisez-y votre navigateur."];
    q('etapes-systeme').innerHTML = '<li>' + s.join('</li><li>') + '</li>';
  })();
  // Vrai après un « refus » alors que le navigateur dit « autorisée » : c'est
  // l'appareil qui bloque. Levé dès qu'une position est obtenue.
  var bloqueSysteme = false;

  // Affiche l'état partout (carte + fenêtre) et adapte la fenêtre.
  function majEtat(s) {
    var avant = etat; etat = s || '';
    var systeme = bloqueSysteme && etat !== 'denied';   // navigateur OK, appareil bloque
    nav.textContent = systeme ? 'Navigateur : site autorisé — localisation de l\'appareil désactivée'
                              : (etats[etat] ? 'Navigateur : ' + etats[etat] : '');
    var b = q('statut');
    b.className = 'badge ' + (systeme ? 'bg-warning text-dark' : (couleurs[etat] || 'bg-light text-dark border'));
    b.textContent = systeme ? 'site autorisé, appareil bloqué' : (etats[etat] || 'inconnu');
    var refus = etat === 'denied';
    q('titre').textContent = refus ? 'Position bloquée par le navigateur'
                           : (systeme ? 'Localisation désactivée sur l\'appareil' : 'Réinitialiser ma position');
    q('corps-ok').classList.toggle('d-none', refus || systeme);
    q('corps-refus').classList.toggle('d-none', !refus);
    q('corps-systeme').classList.toggle('d-none', !systeme);
    q('note-prompt').classList.toggle('d-none', etat !== 'prompt');
    q('confirmer').classList.toggle('d-none', refus || systeme);
    q('verifier').classList.toggle('d-none', !(refus || systeme));
    q('verifier').innerHTML = systeme ? '<i class="bi bi-arrow-repeat me-1"></i>Réessayer' : '<i class="bi bi-arrow-repeat me-1"></i>Vérifier à nouveau';
    // Blocage levé pendant que la fenêtre est ouverte : on enchaîne directement.
    if (avant === 'denied' && !refus && etat && modalEl.classList.contains('show')) lancer();
  }
  function lireEtat() {
    if (!navigator.permissions || !navigator.permissions.query) return Promise.resolve('');
    return navigator.permissions.query({name: 'geolocation'}).then(function (s) {
      if (perm !== s) { perm = s; s.onchange = function () { majEtat(s.state); }; }
      majEtat(s.state);
      return s.state;
    }).catch(function () { return ''; });
  }
  lireEtat();
  // Certains navigateurs ne signalent pas le changement : relecture au retour sur l'onglet.
  window.addEventListener('focus', lireEtat);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) lireEtat(); });

  function afficher(ok, texte) {
    res.className = 'mt-2 alert py-1 px-2 mb-0 ' + (ok ? 'alert-success' : 'alert-warning');
    res.style.fontSize = '.76rem';
    res.textContent = texte;
  }
  function fenetre() {
    if (modalEl.parentNode !== document.body) document.body.appendChild(modalEl);   // jamais sous le fond assombri
    return bootstrap.Modal.getOrCreateInstance(modalEl);
  }

  btn.addEventListener('click', function () {
    if (!navigator.geolocation || !window.isSecureContext) { afficher(false, "Ce navigateur (ou cette adresse non sécurisée) ne permet pas la localisation."); return; }
    lireEtat().then(function () { fenetre().show(); });
  });
  q('confirmer').addEventListener('click', lancer);
  q('verifier').addEventListener('click', function () {
    if (bloqueSysteme && etat !== 'denied') { lancer(); return; }   // appareil : on retente directement
    var b = q('verifier'); b.disabled = true;
    lireEtat().then(function (s) {
      b.disabled = false;
      if (s === 'denied') { q('statut').animate && q('statut').animate([{transform: 'scale(1.15)'}, {transform: 'scale(1)'}], 300); }
      else if (!s) lancer();   // navigateur sans API Permissions : on tente directement
    });
  });

  function lancer() {
    fenetre().hide();
    btn.disabled = true; afficher(true, 'Demande d\'une nouvelle position…');
    navigator.geolocation.getCurrentPosition(function (p) {
      var f = new FormData();
      f.append('mode', 'actualiser'); f.append('csrf', C);
      f.append('lat', p.coords.latitude); f.append('lon', p.coords.longitude);
      f.append('precision', Math.round(p.coords.accuracy || 0));
      fetch(U, {method: 'POST', body: f, credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
        btn.disabled = false;
        var prec = Math.round(p.coords.accuracy || 0);
        var txt = 'Nouvelle position obtenue (précision ± ' + (prec >= 1000 ? Math.round(prec / 1000) + ' km' : prec + ' m') + ')';
        if (j.ok) txt += (j.ville ? ' — ' + j.ville : '') + ', enregistrée pour cette connexion. La demande à la connexion est réactivée.';
        else txt += j.sans_ligne ? ' ; pas de connexion en cours à mettre à jour (déconnectez-vous puis reconnectez-vous).' : ', mais elle n\'a pas pu être enregistrée.';
        if (prec > 5000) txt += ' Précision faible : activez la localisation de l\'appareil / le Wi-Fi.';
        afficher(!!j.ok && prec <= 5000, txt);
        bloqueSysteme = false;
        reactivee();
        lireEtat();
      }).catch(function () { btn.disabled = false; afficher(false, "Erreur réseau : réessayez."); });
    }, function (e) {
      btn.disabled = false;
      if (e && e.code === 1) {
        // « Refus » : soit le navigateur bloque le site (état denied), soit le
        // site est autorisé mais l'appareil coupe la localisation (état granted
        // + même erreur — cas de Chrome sous Windows). La fenêtre se rouvre
        // avec la bonne marche à suivre.
        lireEtat().then(function (s) {
          if (s === 'granted') {
            bloqueSysteme = true;
            afficher(false, "Le site est autorisé dans le navigateur, mais la localisation de l'appareil est désactivée : suivez les étapes de la fenêtre.");
            majEtat('granted');
          } else {
            afficher(false, "Le navigateur refuse la position : suivez les étapes de la fenêtre pour lever le blocage.");
            majEtat('denied');
          }
          fenetre().show();
        });
      } else {
        afficher(false, "La position n'a pas pu être déterminée : activez la localisation de l'appareil puis réessayez.");
        lireEtat();
      }
    }, {enableHighAccuracy: true, timeout: 20000, maximumAge: 0});
  }

  // Après une réinitialisation réussie, la demande à la connexion est
  // réactivée côté serveur : la carte le reflète sans recharger la page.
  function reactivee() {
    var badge = document.getElementById('loc-badge-pref');
    if (badge) { badge.className = 'ms-auto badge bg-success'; badge.textContent = 'Autorisée sur ce navigateur'; }
    var f = document.getElementById('loc-form-pref');
    if (f) {
      f.querySelector('input[name="action"]').value = 'desactiver';
      var b = f.querySelector('button');
      b.className = 'btn btn-sm btn-outline-secondary';
      b.innerHTML = '<i class="bi bi-toggle-off me-1"></i>Ne plus me demander';
    }
  }
})();
</script>
<?php
    return (string) ob_get_clean();
}

function csrf_generer(): string {
    session_init();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(20));
    }
    return $_SESSION['csrf'];
}

function csrf_champ(): string {
    return '<input type="hidden" name="csrf" value="' . csrf_generer() . '">';
}

function csrf_verifier(): void {
    session_init();
    // Visite association en lecture seule : tout traitement de formulaire
    // (POST) est refusé — point de contrôle unique, tous les enregistrements
    // de l'application passent par ici. Filet complémentaire : db_exec().
    if (function_exists('est_lecture_seule') && est_lecture_seule()) {
        $motif = (function_exists('est_visite_association') && est_visite_association())
            ? "Visite association — consultation en lecture seule."
            : "Cette rubrique est en consultation seule pour votre profil "
              . "(l'enregistrement revient à l'agent financier / aux enseignant(e)s).";
        die('<div style="font-family:sans-serif;padding:2rem;color:#b45309">'
          . h($motif) . ' Aucune modification n\'est possible ici.</div>');
    }
    // Licence (bd/lib/licence.php) : message CONVIVIAL tôt, avant même
    // d'atteindre l'action de la page — db_exec() (connexion.php) reste le
    // filet de sécurité bas niveau (chaque écriture SQL individuellement),
    // mais SANS ce garde ici, une licence expirée faisait planter la page
    // avec une trace technique brute (RuntimeException non attrapée) au
    // lieu d'un message clair (bug réel trouvé en test le 13/09/2026).
    // Toutes les exemptions (propriétaire, annuaire association, continuité
    // de compte, page Licence elle-même) sont centralisées dans
    // licence_ecriture_bloquee() (bd/lib/licence.php).
    if (function_exists('licence_ecriture_bloquee') && licence_ecriture_bloquee()) {
        die('<div style="font-family:sans-serif;padding:2rem;color:#8a1c1c">'
          . 'Licence expirée — l\'application est en lecture seule. Contactez le propriétaire de l\'association pour renouveler '
          . '(menu Paramètres &gt; Licence).</div>');
    }
    $token = $_POST['csrf'] ?? $_GET['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $token)) {
        die('Requête invalide (CSRF).');
    }
}

// ── Liens signés (paramètres non modifiables dans la barre d'adresse) ──
// Un lien généré par url_signee() porte un code « t » calculé côté serveur
// (HMAC-SHA256 avec une clé propre à la SESSION) sur son contexte et ses
// paramètres : changer ?classe=17 en ?classe=21 à la main invalide le code et
// exiger_lien_signe() refuse la page. $contexte regroupe les pages qui
// partagent le même lien (ex. 'finances_classe' : écran + PDF + Excel).
// Limite assumée : un lien signé n'est valable que pendant la session (un
// favori ne marche plus après déconnexion — rouvrir depuis le menu).
// Complément, PAS un remplacement, des contrôles de rôle / de classe.
function lien_signature(string $contexte, array $params): string {
    session_init();
    if (empty($_SESSION['cle_liens'])) $_SESSION['cle_liens'] = bin2hex(random_bytes(32));
    ksort($params);
    $params = array_map('strval', $params);
    return substr(hash_hmac('sha256', $contexte . '|' . http_build_query($params), $_SESSION['cle_liens']), 0, 20);
}

// URL complète (APP_URL + chemin relatif) avec les paramètres et leur code.
function url_signee(string $chemin, string $contexte, array $params): string {
    return APP_URL . '/' . ltrim($chemin, '/') . '?' . http_build_query($params + ['t' => lien_signature($contexte, $params)]);
}

function exiger_lien_signe(string $contexte, array $params): void {
    if (hash_equals(lien_signature($contexte, $params), (string) ($_GET['t'] ?? ''))) return;
    http_response_code(403);
    die('<div style="font-family:sans-serif;padding:2rem;color:#b91c1c">Lien invalide ou modifié. '
      . 'Rouvrez cette page depuis le menu de l\'application.</div>');
}

// ── Redirection ───────────────────────────────────────────────

function rediriger(string $url): void {
    header('Location: ' . APP_URL . '/' . ltrim($url, '/'));
    exit;
}

// ── Dates ─────────────────────────────────────────────────────
// Les dates de naissance héritées (Date_naiss_elv/date_naiss_ens) sont
// stockées en varchar, pas toujours au format ISO — strtotime() reste
// tolérant sur les formats courants (YYYY-MM-DD, DD/MM/YYYY...).
function date_fr(?string $d): string {
    if (!$d) return '—';
    $t = strtotime($d);
    return $t ? date('d/m/Y', $t) : h($d);
}

// ── Données globales souvent utilisées ───────────────────────

// get_annee_active() / get_etablissement() : appelées de nombreuses fois par
// page (en-tête, pied de page, PDF, fonctions) — résultat mémorisé le temps
// de la requête, par base d'école, vidé à toute écriture sur la table (voir
// db_cache_cle() / db_cache_vider(), connexion.php).
function get_annee_active(): array {
    $cle = db_cache_cle('annee_active');
    return $GLOBALS['_db_cache_globales'][$cle] ??= get_annee_active_sans_cache();
}

function get_annee_active_sans_cache(): array {
    // École secondaire : annee_scolaire.active/.libelle (pas Etat_annee_
    // scolaire/val_annee) — mêmes clés val_annee/Etat_annee_scolaire
    // rajoutées en alias pour que TOUT le reste de l'appli (header.php,
    // noyau/dashboard.php, etc.) continue de lire les mêmes clés sans distinguo.
    if (function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire') {
        $a = db_one("SELECT * FROM annee_scolaire WHERE active=1 LIMIT 1")
            ?? db_one("SELECT * FROM annee_scolaire ORDER BY libelle DESC LIMIT 1");
        if (!$a) {
            // Aucune année scolaire : rien ne provisionne encore ce
            // schéma à la création d'une école secondaire (voir commit
            // fb21462). Sans repli, get_annee_active()['id'] reste NULL
            // pour toujours -> aucune inscription possible nulle part
            // (bug réel constaté le 15/09/2026 : élève créé, mais jamais
            // inscrit, faute d'année). Auto-amorçage à l'usage plutôt
            // qu'un écran dédié (hors scope de cette étape) : convention
            // août->juillet, comme le seed primaire (bd/assoc/
            // provisionner_ecole_neuve()).
            $an = (int) date('n') >= 8 ? (int) date('Y') : (int) date('Y') - 1;
            $libelle = $an . '-' . ($an + 1);
            db_exec("INSERT IGNORE INTO annee_scolaire (libelle, active) VALUES (?, 1)", [$libelle]);
            $a = db_one("SELECT * FROM annee_scolaire WHERE libelle=?", [$libelle]);
            // Trimestres + séquences + compétences du gabarit tout de suite,
            // comme une année créée depuis Paramètres : sinon une école
            // fraîchement installée n'a ni compétences ni matières par classe
            // tant qu'on n'a pas ouvert un écran qui appelle get_trimestre_actif().
            if ($a && function_exists('provisionner_trimestres_annee')) provisionner_trimestres_annee((int) $a['id']);
        }
        if (!$a) return ['val_annee' => '—', 'Etat_annee_scolaire' => 0, 'id' => null];
        $a['val_annee'] = $a['libelle'];
        $a['Etat_annee_scolaire'] = $a['active'];
        return $a;
    }
    return db_one("SELECT * FROM annee_scolaire WHERE Etat_annee_scolaire=1 LIMIT 1")
        ?? db_one("SELECT * FROM annee_scolaire ORDER BY val_annee DESC LIMIT 1")
        ?? ['val_annee' => '—', 'Etat_annee_scolaire' => 0];
}

function get_etablissement(): array {
    // Contexte neutre (multi-école, aucune choisie) : aucune identité d'école
    // — la page appelante doit afficher un habillage générique (compte/login.php).
    if (function_exists('est_contexte_neutre') && est_contexte_neutre()) return [];
    $cle = db_cache_cle('etablissement');
    return $GLOBALS['_db_cache_globales'][$cle] ??= get_etablissement_sans_cache();
}

/**
 * L'école gère-t-elle elle-même les salaires ? Non pour une école PUBLIQUE, primaire
 * ou secondaire (personnel payé par l'État) : grille salariale, paie, avances,
 * bulletins de paie, contrats et congés y sont masqués et inaccessibles (17/10/2026).
 */
function paie_geree_par_ecole(): bool {
    return ecole_est_privee();   // primaire comme secondaire (17/10/2026) : école publique = pas de paie
}
/** Contrats et congés du personnel : écoles privées uniquement (17/10/2026), comme la paie. */
function exiger_ecole_privee(string $quoi): void {
    if (paie_geree_par_ecole()) return;
    flash_set('info', "École publique : $quoi du personnel ne sont pas gérés dans SIGES.");
    rediriger(type_enseignement_courant() === 'secondaire' ? 'secondaire/commun/pages/enseignants/liste.php' : 'primaire/pages/enseignants/liste.php');
}
/** Garde des pages de paie : école publique → retour au tableau de bord. */
function exiger_paie_geree(): void {
    if (paie_geree_par_ecole()) return;
    flash_set('info', 'École publique : les salaires du personnel ne sont pas gérés dans SIGES.');
    rediriger('noyau/dashboard.php');
}

function get_etablissement_sans_cache(): array {
    $e = db_one("SELECT * FROM etablissement LIMIT 1") ?? [];
    // École secondaire (schema_ref_ecole_secondaire.sql, porté de LAM_ABZ) :
    // colonnes nom_fr/sigle au lieu de Nom_Etab_Fr/Initial_Etab — alias
    // ajoutés ICI plutôt que de réécrire chaque lecture éparpillée dans
    // noyau/layout/header.php etc. (logo est déjà le même nom des deux côtés).
    if ($e && function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire') {
        $e['Nom_Etab_Fr'] = $e['nom_fr'] ?? '';
        $e['Initial_Etab'] = $e['sigle'] ?? '';
    }
    return $e;
}

// Ordre d'enseignement d'une école SECONDAIRE : 'general' (programme APC,
// notes par compétence — porté de LAM_ABZ) ou 'technique' (notes par
// séquence, matières groupées Enseignement professionnel / général —
// porté d'ABZ_MBE). Colonne etablissement.ordre_enseignement (migration v13
// secondaire), choisie à la création de l'école. 'general' pour une école
// primaire ou une base pas encore migrée.
// 'islamique' (12/12/2026, migration v46) : enseignement secondaire
// professionnel islamique (CEDEV) — fonctionne comme le technique (notes par
// séquence, bulletins par matière regroupés par groupe), avec ses propres
// niveaux (Mise à niveau, 1ère à 10ème année), groupes et matières.
function ordre_enseignement_courant(): string {
    if (!function_exists('type_enseignement_courant') || type_enseignement_courant() !== 'secondaire') return 'general';
    $o = get_etablissement()['ordre_enseignement'] ?? 'general';
    return in_array($o, ['technique', 'islamique'], true) ? $o : 'general';
}

/** Vrai au technique ET à l'islamique (même fonctionnement des notes et bulletins). */
function est_technique(): bool {
    return in_array(ordre_enseignement_courant(), ['technique', 'islamique'], true);
}

function est_islamique(): bool {
    return ordre_enseignement_courant() === 'islamique';
}

// Tri des matières d'une classe (08/11/2026) : discipline.ordre est un
// VARCHAR, « ORDER BY d.ordre » rangeait 10 avant 6 sur les bulletins : tri
// numérique (« d.ordre+0 »), au général puis au technique depuis le 12/11/2026.
// À concaténer juste après « d.ordre » dans un ORDER BY.
function sec_ordre_num(): string {
    return '+0';
}

// ── Ordre d'affichage (12/11/2026, migration secondaire v37) ─────────────
// « Ordre » = rang d'affichage partout, listes ET bulletins : 1 en haut, puis
// 2, 3… Les groupes (1er GROUPE, 2e GROUPE…) sont rangés par groupe.ordre,
// puis les matières de la classe par discipline.ordre (numérotées 1..n de
// façon continue dans la classe), puis les compétences par competence.ordre.
// Général ET technique (technique ajouté le 12/11/2026, migration v38).

function sec_ordre_groupes_dispo(): bool {
    return db_colonne_existe('groupe', 'ordre');
}

/** Clause ORDER BY des matières d'une classe (alias d = discipline, g = groupe, m = matiere). */
function sec_tri_disciplines(): string {
    return (sec_ordre_groupes_dispo() ? 'COALESCE(g.ordre, 999), ' : '') . 'd.id_groupe, d.ordre+0';
}

/** Clause ORDER BY des groupes (table groupe, sans alias). */
function sec_tri_groupes(): string {
    return sec_ordre_groupes_dispo() ? 'ordre, id_groupe_comp' : 'id_groupe_comp';
}

/**
 * Groupes de matières proposables pour une classe (30/11/2026) — Paramètres
 * des matières, onglet « Affectation par classe » :
 *  - groupes de la section de la classe (Fr / An) ;
 *  - 2nd cycle (2nde, 1ère, Tle, ou cycle « 2nd… ») : seulement les groupes
 *    numérotés (« 1er GROUPE », « 2e GROUPE », « 3e GROUPE » / « 1st GROUP »…) ;
 *  - 1er cycle : seulement les autres (groupes APC, ex. « Programme Francophone ») ;
 *  - technique : tous les groupes de la section (pas de distinction de cycle).
 * Si le filtre ne laisse rien (groupes renommés autrement), repli sur tous
 * les groupes de la section, puis sur tous les groupes : jamais de liste vide.
 */
function sec_groupe_est_numerote(string $libelle): bool {
    return (bool) preg_match('/^\s*\d+\s*(er|re|e|ème|eme|è|st|nd|rd|th)?\s+group/iu', $libelle);
}
function sec_classe_est_2nd_cycle(int $id_classe): bool {
    $c = db_one("SELECT c.code_niveau, n.id_cycle FROM classe c LEFT JOIN niveau n ON n.code_niveau = c.code_niveau WHERE c.id = ?", [$id_classe]);
    if (!$c) return false;
    if (in_array($c['code_niveau'], ['2nde', '1ere', 'Tle'], true)) return true;
    return (bool) preg_match('/^\s*(2|second)/iu', (string) ($c['id_cycle'] ?? ''));
}
function sec_groupes_classe(int $id_classe): array {
    $section = (string) db_val("SELECT libelle_section FROM classe WHERE id = ?", [$id_classe]);
    return sec_groupes_section_cycle($section, sec_classe_est_2nd_cycle($id_classe));
}
/** Même filtre pour un niveau (onglet « Matières par niveau ») — 30/11/2026. */
function sec_niveau_est_2nd_cycle(string $code_niveau): bool {
    if (in_array($code_niveau, ['2nde', '1ere', 'Tle'], true)) return true;
    return (bool) preg_match('/^\s*(2|second)/iu', (string) db_val("SELECT id_cycle FROM niveau WHERE code_niveau = ?", [$code_niveau]));
}
function sec_groupes_niveau(string $code_niveau, string $section): array {
    return sec_groupes_section_cycle($section, sec_niveau_est_2nd_cycle($code_niveau));
}
function sec_groupes_section_cycle(string $section, bool $deuxieme): array {
    $tous = db_all("SELECT * FROM groupe ORDER BY " . sec_tri_groupes());
    $sect = $section !== '' ? array_values(array_filter($tous, fn($g) => ($g['id_section'] ?? '') === $section)) : $tous;
    if (!$sect) $sect = $tous;
    if (est_technique()) return $sect;
    $f = array_values(array_filter($sect, fn($g) => sec_groupe_est_numerote((string) $g['libelle_groupe_comp']) === $deuxieme));
    return $f ?: $sect;
}

// ── Regroupement des matières sur les bulletins (30/11/2026) ──────────
// Deux modes, au choix par cycle (Paramètres → Modèle de bulletin, table
// bulletin_regroupement) :
//  - 'groupe'    : par groupe de matières (1er / 2e / 3e GROUPE…) — l'existant ;
//  - 'aucun'     : sans regroupement, une seule liste (12/12/2026) ;
//  - 'categorie' : MATIÈRES LITTÉRAIRES / MATIÈRES SCIENTIFIQUES / AUTRES
//    MATIÈRES (libellés FR / EN), selon la catégorie de chaque matière
//    (matiere.categorie, réglable dans le Catalogue ; vide = devinée d'après
//    le nom, sec_categorie_auto()).
// Les 8 bulletins par matière (général + technique) appellent
// sec_bulletin_regrouper() juste avant de grouper sur « groupe_lib » : en mode
// catégorie, ce libellé est remplacé par celui de la catégorie et les
// matières sont réordonnées catégorie par catégorie (ordre interne gardé).
const SEC_CATEGORIES = [
    'LITTERAIRE'   => ['MATIÈRES LITTÉRAIRES', 'Literary subjects'],
    'SCIENTIFIQUE' => ['MATIÈRES SCIENTIFIQUES', 'Scientific subjects'],
    'AUTRE'        => ['AUTRES MATIÈRES', 'Other subjects'],
];

/** Colonne matiere.categorie + table bulletin_regroupement (créées si absentes, comme la migration v39). */
function sec_regroupement_dispo(): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        global $link;
        if (!db_colonne_existe('matiere', 'categorie')) {
            mysqli_query($link, "ALTER TABLE `matiere` ADD COLUMN `categorie` varchar(20) DEFAULT NULL");
        }
        if (!db_colonne_existe('bulletin_regroupement', 'mode')) {
            mysqli_query($link, "CREATE TABLE IF NOT EXISTS `bulletin_regroupement` (
                `id_cycle` varchar(50) NOT NULL,
                `mode` varchar(20) NOT NULL DEFAULT 'groupe',
                PRIMARY KEY (`id_cycle`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        return $ok = true;
    } catch (\Throwable $e) {
        return $ok = false;
    }
}

/** Catégorie devinée d'après le nom (FR ou EN) — utilisée tant que l'école n'a rien choisi. */
function sec_categorie_auto(string $libelle): string {
    $l = mb_strtoupper(sans_accents($libelle), 'UTF-8');
    $sci = ['MATH', 'PHYSI', 'CHIMI', 'CHEMIS', 'SVT', 'BIOLOG', 'SCIENCE', 'INFORMATIQ', 'COMPUTER', 'PCT', 'GEOLOG',
            'TECHNOLOG', 'ELECTR', 'MECANIQ', 'MECHANIC', 'DESSIN TECHN', 'TECHNICAL DRAW', 'STATISTI'];
    $aut = ['EPS', 'SPORT', 'PHYSICAL EDUCATION', 'TRAVAIL MANUEL', 'MANUAL', 'ARTISTIQ', 'ART AND', 'ARTS ', 'MUSIQ', 'MUSIC',
            'ESF', 'HOME ECONOMIC', 'ECONOMIE SOCIALE', 'CONDUITE', 'RELIGI'];
    foreach ($aut as $k) if (str_contains($l, $k)) return 'AUTRE';
    foreach ($sci as $k) if (str_contains($l, $k)) return 'SCIENTIFIQUE';
    $lit = ['LITT', 'LITERAT', 'LANGUE', 'LANGUAGE', 'FRANCAIS', 'FRENCH', 'ANGLAIS', 'ENGLISH', 'LVII', 'ALLEMAND', 'ESPAGNOL',
            'ARABE', 'CHINOIS', 'ITALIEN', 'GERMAN', 'SPANISH', 'PHILO', 'LOGIC', 'HISTOIRE', 'HISTORY', 'GEOGRAPH', 'CITOYEN',
            'CITIZEN', 'ECM', 'LATIN', 'GREC', 'GREEK', 'CULTURE', 'LETTRES', 'ECONOMI'];
    foreach ($lit as $k) if (str_contains($l, $k)) return 'LITTERAIRE';
    return 'AUTRE';
}

/** Mode de regroupement des bulletins d'une classe ('groupe' par défaut). */
function sec_bulletin_regroupement(int $id_classe): string {
    static $cache = [];
    if (!array_key_exists($id_classe, $cache)) {
        $cache[$id_classe] = 'groupe';
        // Technique : par groupe (Enseignement général / professionnel / autres)
        // ou sans regroupement (technique anglophone, 12/12/2026) — pas par catégorie.
        if (sec_regroupement_dispo()) {
            $m = db_val("SELECT r.mode FROM classe c JOIN niveau n ON n.code_niveau = c.code_niveau
                          JOIN bulletin_regroupement r ON r.id_cycle = n.id_cycle COLLATE utf8mb4_unicode_ci WHERE c.id = ?", [$id_classe]);
            if ($m === 'aucun' || ($m === 'categorie' && !est_technique())) $cache[$id_classe] = $m;
        }
    }
    return $cache[$id_classe];
}

/** Libellé bulletin d'une catégorie (« FR / EN », ordre inversé sur un bulletin anglophone). */
function sec_categorie_libelle(string $cat): string {
    [$fr, $en] = SEC_CATEGORIES[$cat] ?? SEC_CATEGORIES['AUTRE'];
    return (function_exists('bulletin_en') && bulletin_en()) ? "$en / $fr" : "$fr / $en";
}

/**
 * Disciplines d'un bulletin, prêtes à être groupées sur « groupe_lib » :
 * inchangées en mode 'groupe' ; en mode 'categorie', groupe_lib = libellé de
 * la catégorie de la matière, et lignes réordonnées (littéraires,
 * scientifiques, autres), l'ordre d'origine restant celui de chaque catégorie.
 */
function sec_bulletin_regrouper(array $disciplines, int $id_classe): array {
    $mode = $disciplines ? sec_bulletin_regroupement($id_classe) : 'groupe';
    if ($mode === 'aucun') {
        // Sans regroupement (12/12/2026) : une seule liste dans l'ordre des
        // matières de la classe, une seule ligne de total (« TOTAL GÉNÉRAL »).
        $lib = (function_exists('bulletin_en') && bulletin_en()) ? 'GENERAL' : 'GÉNÉRAL';
        foreach ($disciplines as $i => &$d) { $d['groupe_lib'] = $lib; $d['groupe_ar'] = 'العام'; $d['_tri'] = [(int) ($d['ordre'] ?? 0), $i]; }
        unset($d);
        usort($disciplines, fn($a, $b) => $a['_tri'] <=> $b['_tri']);
        foreach ($disciplines as &$d) unset($d['_tri']);
        unset($d);
        return $disciplines;
    }
    if ($mode !== 'categorie') return $disciplines;
    $ids = array_values(array_unique(array_map(fn($d) => (int) $d['id_mat'], $disciplines)));
    $cats = [];
    foreach (db_all("SELECT id, libelle, categorie FROM matiere WHERE id IN (" . implode(',', $ids) . ")") as $m) {
        $c = (string) ($m['categorie'] ?? '');
        $cats[(int) $m['id']] = isset(SEC_CATEGORIES[$c]) ? $c : sec_categorie_auto((string) $m['libelle']);
    }
    $rang = array_flip(array_keys(SEC_CATEGORIES));
    foreach ($disciplines as $i => &$d) {
        $c = $cats[(int) $d['id_mat']] ?? 'AUTRE';
        $d['groupe_lib'] = sec_categorie_libelle($c);
        $d['groupe_ar'] = null;   // libellé arabe du groupe : sans objet
        $d['_tri'] = [$rang[$c], $i];
    }
    unset($d);
    usort($disciplines, fn($a, $b) => $a['_tri'] <=> $b['_tri']);
    foreach ($disciplines as &$d) unset($d['_tri']);
    unset($d);
    return $disciplines;
}

// ── Langue vivante II et modèles de matières par niveau (30/11/2026) ──
// Les classes littéraires portent leur LV2 comme série (« 2nde A4 ALL » :
// série « Allemand ») ; les matières LV2 du catalogue s'appellent
// « LVII - ALLEMAND », « LVII - ESPAGNOL »… Le modèle d'un niveau se règle
// pour la série « A4 » (ligne générique « LANGUE VIVANTE II », id_mat = 0) et
// chaque classe reçoit SA langue (sec_appliquer_modele_niveau()), modifiable
// ensuite dans « Affectation par classe » (sec_remplacer_matiere_classe()).

/** Matières LV2 actives du catalogue : [id => libellé]. */
function sec_matieres_lv2(): array {
    return array_column(db_all("SELECT id, libelle FROM matiere WHERE actif = 1 AND libelle LIKE 'LVII%' ORDER BY libelle"), 'libelle', 'id');
}
function sec_est_lv2(int $id_mat): bool {
    return $id_mat > 0 && stripos((string) db_val("SELECT libelle FROM matiere WHERE id = ?", [$id_mat]), 'LVII') === 0;
}
/** Matière LV2 d'une série-langue (« Allemand » -> id de « LVII - ALLEMAND »), 0 sinon. */
function sec_lv2_de_serie(int $id_serie): int {
    static $cache = [];
    if ($id_serie <= 0) return 0;
    if (!array_key_exists($id_serie, $cache)) {
        $lib = mb_strtoupper(sans_accents(trim((string) db_val("SELECT libelle FROM serie WHERE id = ?", [$id_serie]))), 'UTF-8');
        $cache[$id_serie] = 0;
        if ($lib !== '') {
            foreach (sec_matieres_lv2() as $id => $l) {
                $langue = mb_strtoupper(sans_accents(trim(preg_replace('/^LVII\s*-?\s*/iu', '', $l))), 'UTF-8');
                if ($langue === $lib) { $cache[$id_serie] = (int) $id; break; }
            }
        }
    }
    return $cache[$id_serie];
}
/** Série du MODÈLE d'une classe : une série-langue (Allemand…) relève du modèle « A4 ». */
function sec_serie_modele(int $id_serie): int {
    if ($id_serie > 0 && sec_lv2_de_serie($id_serie)) {
        $a4 = (int) db_val("SELECT id FROM serie WHERE libelle IN ('A4','A') ORDER BY libelle = 'A4' DESC LIMIT 1");
        if ($a4) return $a4;
    }
    return max(0, $id_serie);
}
/** Séries proposées pour un modèle (hors séries-langues, regroupées sous A4). */
function sec_series_modeles(): array {
    return array_values(array_filter(db_all("SELECT id, libelle FROM serie ORDER BY libelle"), fn($s) => !sec_lv2_de_serie((int) $s['id'])));
}

/**
 * Remplace la matière $ancien par $nouveau dans une classe : affectation
 * (même groupe, coef, ordre), séries, enseignants, emploi du temps.
 * Refusé si des notes de l'année en cours existent déjà pour $ancien dans
 * cette classe (elles seraient perdues). Retour : true ou message d'erreur.
 */
function sec_remplacer_matiere_classe(int $id_classe, int $ancien, int $nouveau) {
    if ($ancien === $nouveau) return true;
    if (!$id_classe || !$ancien || !$nouveau) return 'Paramètres incomplets.';
    if (db_val("SELECT COUNT(*) FROM discipline WHERE IDClasses = ? AND id_mat = ?", [$id_classe, $nouveau])) {
        return 'Cette matière est déjà affectée à la classe.';
    }
    $annee = get_annee_active();
    $id_annee = (int) ($annee['id'] ?? 0);
    $nb_notes = (int) db_val(
        "SELECT COUNT(*) FROM note n
           JOIN inscription i ON i.id_eleve = n.id_eleve AND i.id_classe = ? AND i.id_annee = ?
           JOIN sequence s ON s.id = n.id_seq JOIN trimestre t ON t.id = s.id_trim AND t.id_annee = i.id_annee
          WHERE n.id_matiere = ?", [$id_classe, $id_annee, $ancien]);
    if ($nb_notes) return "$nb_notes note(s) déjà saisie(s) dans cette matière pour cette classe : changement refusé pour ne pas les perdre.";
    db_exec("UPDATE discipline SET id_mat = ? WHERE IDClasses = ? AND id_mat = ?", [$nouveau, $id_classe, $ancien]);
    if (db_colonne_existe('discipline_serie', 'id_serie')) db_exec("DELETE FROM discipline_serie WHERE IDClasses = ? AND id_mat = ?", [$id_classe, $ancien]);
    db_exec("UPDATE IGNORE dispenser SET id_mat = ? WHERE IDClasses = ? AND id_mat = ?", [$nouveau, $id_classe, $ancien]);
    if (function_exists('sec_periodes_dispo') && sec_periodes_dispo()) {
        db_exec("UPDATE IGNORE dispenser_periode SET id_mat = ? WHERE IDClasses = ? AND id_mat = ?", [$nouveau, $id_classe, $ancien]);
    }
    if (db_colonne_existe('edt_service', 'id_mat')) {
        db_exec("UPDATE edt_service SET id_mat = ? WHERE id_classe = ? AND id_mat = ?", [$nouveau, $id_classe, $ancien]);
        db_exec("UPDATE edt_seance SET id_mat = ? WHERE id_classe = ? AND id_mat = ?", [$nouveau, $id_classe, $ancien]);
    }
    return true;
}

/**
 * Table des modèles (migration secondaire v39) : créée ici si elle manque,
 * pour que l'onglet « Matières par niveau » marche sans attendre la
 * migration (même DDL que bd/secondaire/migration_v39.sql). Clé : niveau +
 * série (général) ou filière (technique) + section + matière.
 */
function sec_modeles_niveau_dispo(): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    if (db_colonne_existe('discipline_niveau', 'id_filiere')) return $ok = true;
    try {
        global $link;
        mysqli_query($link, "CREATE TABLE IF NOT EXISTS `discipline_niveau` (
            `code_niveau` varchar(25) NOT NULL,
            `id_serie` int unsigned NOT NULL DEFAULT 0,
            `id_filiere` varchar(30) NOT NULL DEFAULT '',
            `libelle_section` varchar(50) NOT NULL DEFAULT 'Fr',
            `id_mat` int unsigned NOT NULL,
            `id_groupe` int NOT NULL,
            `coef` int NOT NULL DEFAULT 1,
            `ordre` int NOT NULL DEFAULT 1,
            PRIMARY KEY (`code_niveau`, `id_serie`, `id_filiere`, `libelle_section`, `id_mat`),
            KEY `idx_discniv_mat` (`id_mat`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        return $ok = true;
    } catch (\Throwable $e) {
        return $ok = false;
    }
}

/**
 * Classes non archivées concernées par un modèle : même niveau et section,
 * et même filière (technique) ou même série de modèle (général : les
 * séries-langues relèvent de A4, voir sec_serie_modele()).
 */
function sec_classes_du_modele(string $code_niveau, int $id_serie, string $section, string $id_filiere = ''): array {
    $classes = db_all("SELECT id, designation, id_serie, id_filiere FROM classe WHERE archivee = 0 AND code_niveau = ? AND COALESCE(libelle_section,'') = ? ORDER BY ordre, designation",
                      [$code_niveau, $section]);
    if (est_technique()) return array_values(array_filter($classes, fn($c) => (string) ($c['id_filiere'] ?? '') === $id_filiere));
    return array_values(array_filter($classes, fn($c) => sec_serie_modele((int) ($c['id_serie'] ?? 0)) === $id_serie));
}

/**
 * Applique un modèle niveau + série aux classes données (« compléter et
 * mettre à jour ») : chaque matière du modèle est ajoutée à la classe ou y
 * prend le coefficient, l'ordre et le groupe du modèle ; RIEN n'est retiré
 * (une matière en plus dans la classe y reste, ses notes aussi). Ligne
 * générique LV2 (id_mat 0) : la LV2 de la série de la classe ; classe sans
 * série-langue : ses LV2 déjà présentes sont mises à jour, sinon à choisir.
 * Retour : [id_classe => ['classe', 'ajout', 'maj', 'lv2_a_choisir', 'hors_modele' => [libellés]]].
 */
function sec_appliquer_modele_niveau(string $code_niveau, int $id_serie, string $section, array $ids_classes, string $id_filiere = '', ?int $seul_id_mat = null): array {
    $modele = db_all("SELECT * FROM discipline_niveau WHERE code_niveau = ? AND id_serie = ? AND id_filiere = ? AND libelle_section = ? ORDER BY ordre",
                     [$code_niveau, $id_serie, $id_filiere, $section]);
    // Propagation d'UNE ligne modifiée (ajout / modification dans le modèle) :
    // les autres matières des classes ne sont pas touchées.
    if ($seul_id_mat !== null) $modele = array_values(array_filter($modele, fn($m) => (int) $m['id_mat'] === $seul_id_mat));
    $ok_ids = array_map('intval', array_column(sec_classes_du_modele($code_niveau, $id_serie, $section, $id_filiere), 'id'));
    $rapport = [];
    foreach (array_map('intval', $ids_classes) as $id_classe) {
        if (!in_array($id_classe, $ok_ids, true)) continue;
        $cl = db_one("SELECT id, designation, id_serie FROM classe WHERE id = ?", [$id_classe]);
        $r = ['classe' => $cl['designation'], 'ajout' => 0, 'maj' => 0, 'lv2_a_choisir' => false, 'hors_modele' => []];
        $presentes = array_column(db_all("SELECT id_mat, id_groupe FROM discipline WHERE IDClasses = ?", [$id_classe]), 'id_groupe', 'id_mat');
        $vues = [];
        foreach ($modele as $m) {
            $cibles = [(int) $m['id_mat']];
            if ((int) $m['id_mat'] === 0) {
                $lv = sec_lv2_de_serie((int) ($cl['id_serie'] ?? 0));
                if ($lv) $cibles = [$lv];
                else {
                    $cibles = array_values(array_filter(array_keys($presentes), fn($id) => sec_est_lv2((int) $id)));
                    if (!$cibles) { $r['lv2_a_choisir'] = true; continue; }
                }
            }
            foreach ($cibles as $id_mat) {
                $id_mat = (int) $id_mat;
                $vues[$id_mat] = true;
                if (array_key_exists($id_mat, $presentes)) {
                    db_exec("UPDATE discipline SET id_groupe = ?, coef = ?, ordre = ? WHERE IDClasses = ? AND id_mat = ?",
                            [(int) $m['id_groupe'], (int) $m['coef'], (string) (int) $m['ordre'], $id_classe, $id_mat]);
                    $r['maj']++;
                } else {
                    db_exec("INSERT IGNORE INTO discipline (id_mat, IDClasses, id_groupe, coef, ordre) VALUES (?,?,?,?,?)",
                            [$id_mat, $id_classe, (int) $m['id_groupe'], (int) $m['coef'], (string) (int) $m['ordre']]);
                    $r['ajout']++;
                }
            }
        }
        if ($seul_id_mat === null) {
            foreach (array_keys($presentes) as $id_mat) {
                if (!isset($vues[(int) $id_mat])) $r['hors_modele'][] = (string) db_val("SELECT libelle FROM matiere WHERE id = ?", [(int) $id_mat]);
            }
        }
        sec_renumeroter_disciplines($id_classe);
        $rapport[$id_classe] = $r;
    }
    return $rapport;
}

/**
 * Retire une matière d'une classe (affectation, séries, enseignants), comme
 * « Retirer » dans Affectation par classe — refusé si des notes de l'année
 * en cours existent pour cette matière dans la classe. true ou message.
 */
function sec_retirer_matiere_classe(int $id_classe, int $id_mat) {
    $annee = get_annee_active();
    $nb_notes = (int) db_val(
        "SELECT COUNT(*) FROM note n
           JOIN inscription i ON i.id_eleve = n.id_eleve AND i.id_classe = ? AND i.id_annee = ?
           JOIN sequence s ON s.id = n.id_seq JOIN trimestre t ON t.id = s.id_trim AND t.id_annee = i.id_annee
          WHERE n.id_matiere = ?", [$id_classe, (int) ($annee['id'] ?? 0), $id_mat]);
    if ($nb_notes) return "$nb_notes note(s) déjà saisie(s)";
    db_exec("DELETE FROM discipline WHERE IDClasses = ? AND id_mat = ?", [$id_classe, $id_mat]);
    if (db_colonne_existe('discipline_serie', 'id_serie')) db_exec("DELETE FROM discipline_serie WHERE IDClasses = ? AND id_mat = ?", [$id_classe, $id_mat]);
    $val_annee = (string) ($annee['val_annee'] ?? '');
    db_exec("DELETE FROM dispenser WHERE IDClasses = ? AND id_mat = ? AND val_annee = ?", [$id_classe, $id_mat, $val_annee]);
    if (function_exists('sec_periodes_dispo') && sec_periodes_dispo()) {
        db_exec("DELETE FROM dispenser_periode WHERE IDClasses = ? AND id_mat = ? AND val_annee = ?", [$id_classe, $id_mat, $val_annee]);
    }
    sec_renumeroter_disciplines($id_classe);
    return true;
}

/**
 * Retire une ligne du modèle ET la matière correspondante de toutes les
 * classes du modèle (ligne LV2 générique : la LV2 de chaque classe). Une
 * classe où des notes existent déjà la garde. Retour : [nb classes
 * modifiées, [« classe : motif »…]].
 */
function sec_modele_retirer_ligne(string $code_niveau, int $id_serie, string $section, string $id_filiere, int $id_mat): array {
    $faites = 0; $gardees = [];
    foreach (sec_classes_du_modele($code_niveau, $id_serie, $section, $id_filiere) as $c) {
        $id_classe = (int) $c['id'];
        $cibles = [$id_mat];
        if ($id_mat === 0) {
            $lv = sec_lv2_de_serie((int) ($c['id_serie'] ?? 0));
            $cibles = $lv ? [$lv] : array_map('intval', array_filter(
                array_column(db_all("SELECT id_mat FROM discipline WHERE IDClasses = ?", [$id_classe]), 'id_mat'),
                fn($id) => sec_est_lv2((int) $id)));
        }
        foreach ($cibles as $cible) {
            if (!db_val("SELECT COUNT(*) FROM discipline WHERE IDClasses = ? AND id_mat = ?", [$id_classe, $cible])) continue;
            $res = sec_retirer_matiere_classe($id_classe, (int) $cible);
            if ($res === true) $faites++; else $gardees[] = $c['designation'] . ' : ' . $res;
        }
    }
    db_exec("DELETE FROM discipline_niveau WHERE code_niveau = ? AND id_serie = ? AND id_filiere = ? AND libelle_section = ? AND id_mat = ?",
            [$code_niveau, $id_serie, $id_filiere, $section, $id_mat]);
    return [$faites, $gardees];
}

/**
 * Crée les modèles qui manquent à partir des classes existantes (30/11/2026) :
 * pour chaque niveau + série (général) ou filière (technique) + section
 * ayant des classes, si le modèle est vide, il reprend la configuration de
 * la classe la plus complète du groupe (LV2 -> ligne générique). Ne touche
 * jamais un modèle déjà rempli. Retour : nombre de modèles créés.
 */
function sec_modeles_generer_manquants(): int {
    if (!sec_modeles_niveau_dispo()) return 0;
    $tech = est_technique();
    $groupes = [];
    foreach (db_all("SELECT c.id, c.code_niveau, COALESCE(c.libelle_section,'') AS sec, c.id_serie, COALESCE(c.id_filiere,'') AS fil,
                            (SELECT COUNT(*) FROM discipline d WHERE d.IDClasses = c.id) AS nb
                       FROM classe c WHERE c.archivee = 0 AND c.code_niveau IS NOT NULL ORDER BY c.id") as $c) {
        if (!(int) $c['nb']) continue;
        $serie = $tech ? 0 : sec_serie_modele((int) ($c['id_serie'] ?? 0));
        $fil   = $tech ? (string) $c['fil'] : '';
        if ($tech && $fil === '') continue;
        $k = $c['code_niveau'] . '|' . $serie . '|' . $fil . '|' . $c['sec'];
        if (!isset($groupes[$k]) || (int) $c['nb'] > $groupes[$k]['nb']) {
            $groupes[$k] = ['niv' => $c['code_niveau'], 'serie' => $serie, 'fil' => $fil, 'sec' => $c['sec'], 'id' => (int) $c['id'], 'nb' => (int) $c['nb']];
        }
    }
    $crees = 0;
    foreach ($groupes as $g) {
        $existe = db_val("SELECT COUNT(*) FROM discipline_niveau WHERE code_niveau = ? AND id_serie = ? AND id_filiere = ? AND libelle_section = ?",
                         [$g['niv'], $g['serie'], $g['fil'], $g['sec']]);
        if ($existe) continue;
        [$nb] = sec_modele_charger($g['niv'], $g['serie'], $g['sec'], 'classe', $g['id'], $g['fil']);
        if ($nb) $crees++;
    }
    return $crees;
}

/**
 * Remplit le modèle niveau + série depuis le programme officiel
 * (bd/secondaire/reference_programme_2nd_cycle.php) ou depuis une classe.
 * Remplace le modèle existant. Retour : [nb lignes, [matières introuvables]].
 */
function sec_modele_charger(string $code_niveau, int $id_serie, string $section, string $source, int $id_classe_src = 0, string $id_filiere = ''): array {
    $lignes = []; $manquantes = [];
    $groupes = sec_groupes_niveau($code_niveau, $section);
    $grp_par_rang = [];
    foreach ($groupes as $g) {
        if (preg_match('/^\s*(\d+)/', (string) $g['libelle_groupe_comp'], $mm)) $grp_par_rang[(int) $mm[1]] = (int) $g['id_groupe_comp'];
    }
    $grp_defaut = (int) ($groupes[0]['id_groupe_comp'] ?? 0);
    if ($source === 'officiel') {
        $f = __DIR__ . '/../bd/secondaire/reference_programme_2nd_cycle.php';
        $prog = is_file($f) ? (require $f) : [];
        $serie = (string) db_val("SELECT libelle FROM serie WHERE id = ?", [$id_serie]);
        if ($serie === 'A') $serie = 'A4';
        $mats = array_column(db_all("SELECT id, libelle FROM matiere WHERE actif = 1 AND COALESCE(libelle_section,'') = ?", [$section]), 'id', 'libelle');
        foreach ($prog[$code_niveau][$serie] ?? [] as $lib => [$coef, $ordre, $grp]) {
            $id_mat = $lib === 'LVII' ? 0 : (int) ($mats[$lib] ?? 0);
            if ($lib !== 'LVII' && !$id_mat) { $manquantes[] = $lib; continue; }
            $lignes[$id_mat] = [$id_mat, $grp_par_rang[$grp] ?? $grp_defaut, (int) $coef, (int) $ordre];
        }
    } elseif ($source === 'classe' && $id_classe_src) {
        foreach (db_all("SELECT d.id_mat, d.id_groupe, d.coef, d.ordre FROM discipline d WHERE d.IDClasses = ? ORDER BY d.ordre + 0", [$id_classe_src]) as $d) {
            $id_mat = (!est_technique() && sec_est_lv2((int) $d['id_mat'])) ? 0 : (int) $d['id_mat'];   // général : la LV2 de la classe devient la ligne générique
            if (isset($lignes[$id_mat])) continue;
            $lignes[$id_mat] = [$id_mat, (int) $d['id_groupe'], (int) $d['coef'], (int) $d['ordre']];
        }
    }
    if ($lignes) {
        db_exec("DELETE FROM discipline_niveau WHERE code_niveau = ? AND id_serie = ? AND id_filiere = ? AND libelle_section = ?", [$code_niveau, $id_serie, $id_filiere, $section]);
        foreach ($lignes as [$id_mat, $id_groupe, $coef, $ordre]) {
            db_exec("INSERT INTO discipline_niveau (code_niveau, id_serie, id_filiere, libelle_section, id_mat, id_groupe, coef, ordre) VALUES (?,?,?,?,?,?,?,?)",
                    [$code_niveau, $id_serie, $id_filiere, $section, $id_mat, $id_groupe, $coef, $ordre]);
        }
    }
    return [count($lignes), $manquantes];
}

/**
 * Renumérote 1..n les matières d'une classe dans leur ordre d'affichage. Avec
 * $deplace = [id_mat, id_groupe] et $position, cette matière est d'abord
 * placée au rang demandé (les suivantes descendent d'un cran) ; elle reste
 * dans son groupe (les groupes gardent leur propre ordre).
 */
function sec_renumeroter_disciplines(int $id_classe, ?array $deplace = null, int $position = 0): void {
    if (!$id_classe) return;
    $go = sec_ordre_groupes_dispo() ? 'COALESCE(g.ordre, 999)' : '0';
    $rows = db_all(
        "SELECT d.id_mat, d.id_groupe, d.ordre, $go AS go
         FROM discipline d
         LEFT JOIN matiere m ON m.id = d.id_mat
         LEFT JOIN groupe g ON g.id_groupe_comp = d.id_groupe
         WHERE d.IDClasses = ?
         ORDER BY $go, d.id_groupe, d.ordre+0, m.libelle, d.id_mat",
        [$id_classe]
    );
    if ($deplace) {
        foreach ($rows as $k => $r) {
            if ((int) $r['id_mat'] === (int) $deplace[0] && (int) $r['id_groupe'] === (int) $deplace[1]) {
                $item = $r;
                array_splice($rows, $k, 1);
                array_splice($rows, max(0, min(count($rows), $position - 1)), 0, [$item]);
                break;
            }
        }
        // Tri stable par groupe : la matière reste dans son groupe, au plus près du rang voulu.
        foreach ($rows as $k => &$r) $r['_i'] = $k;
        unset($r);
        usort($rows, fn($a, $b) => [(int) $a['go'], (int) $a['id_groupe'], $a['_i']] <=> [(int) $b['go'], (int) $b['id_groupe'], $b['_i']]);
    }
    foreach ($rows as $k => $r) {
        if ((string) $r['ordre'] !== (string) ($k + 1)) {
            db_exec("UPDATE discipline SET ordre=? WHERE IDClasses=? AND id_mat=? AND id_groupe=?",
                    [(string) ($k + 1), $id_classe, (int) $r['id_mat'], (int) $r['id_groupe']]);
        }
    }
}

/** Renumérote 1..n les compétences d'une matière / niveau / trimestre ($deplace = id placé au rang $position). */
function sec_renumeroter_competences(int $id_matiere, string $code_niveau, int $id_trim, int $deplace = 0, int $position = 0): void {
    $rows = db_all("SELECT id, ordre FROM competence WHERE id_matiere=? AND code_niveau=? AND id_trim=? ORDER BY ordre, id",
                   [$id_matiere, $code_niveau, $id_trim]);
    if ($deplace) {
        foreach ($rows as $k => $r) {
            if ((int) $r['id'] === $deplace) {
                array_splice($rows, $k, 1);
                array_splice($rows, max(0, min(count($rows), $position - 1)), 0, [$r]);
                break;
            }
        }
    }
    foreach ($rows as $k => $r) {
        if ((int) $r['ordre'] !== $k + 1) db_exec("UPDATE competence SET ordre=? WHERE id=?", [$k + 1, (int) $r['id']]);
    }
}
// Langue d'enseignement de l'école, primaire ou secondaire (migrations v70
// primaire et v33 secondaire) : 'francophone', 'anglophone' ou 'bilingue'
// (sections Fr et An). Choisie à la création de l'école, modifiable dans
// Paramètres → Établissement. « arabe_francais » (école islamique, bilingue
// arabe / français, migration v47) vaut 'francophone' ici : bulletins et
// documents en français, sans choix français / anglais.
// Piste arabe (migration secondaire v51) : « francais_arabe » vaut
// 'francophone', « anglais_arabe » 'anglophone' et « trilingue » 'bilingue'
// — l'arabe y est une piste séparée (sec_piste_arabe()), sans effet ici.
function langue_enseignement_courante(): string {
    $l = get_etablissement()['langue_enseignement'] ?? 'francophone';
    $l = ['francais_arabe' => 'francophone', 'anglais_arabe' => 'anglophone', 'trilingue' => 'bilingue'][$l] ?? $l;
    return in_array($l, ['anglophone', 'bilingue'], true) ? $l : 'francophone';
}

// Primaire : langue proposée pour le bulletin d'une classe — 'en' (bulletin
// anglais, primaire/pdf/bulletin_*_anglais.php) ou 'fr'. École bilingue :
// d'après la section du niveau de la classe (section_classe()).
function primaire_langue_classe(int $id_classe): string {
    $l = langue_enseignement_courante();
    if ($l !== 'bilingue') return $l === 'anglophone' ? 'en' : 'fr';
    return section_classe($id_classe) === 'An' ? 'en' : 'fr';
}

// Libellé de langue d'une section (« Fr » → Francophone, « An » → Anglophone),
// vide pour une section qui n'est pas une langue (technique : COMMERCIALE…).
function section_langue_libelle(string $s): string {
    if (preg_match('/^\s*(an|en)/i', $s)) return 'Anglophone';
    if (preg_match('/^\s*fr/i', $s)) return 'Francophone';
    return '';
}

// Langue d'une classe : 'en' (section anglophone) ou 'fr'. École bilingue :
// d'après la section de la classe (« An », « Anglophone », « EN »…).
function sec_langue_classe(int $id_classe): string {
    $l = langue_enseignement_courante();
    if ($l !== 'bilingue') return $l === 'anglophone' ? 'en' : 'fr';
    $s = (string) db_val("SELECT libelle_section FROM classe WHERE id=?", [$id_classe]);
    return preg_match('/^\s*(an|en)/i', $s) ? 'en' : 'fr';
}

// Bulletin de la section anglophone (01/11/2026) : l'anglais prend la place
// du français (même police, taille, style) et le français celle de la
// traduction anglaise — comme le bulletin arabe/français du primaire.
// ?langue=fr|en (choix à l'impression), sinon la langue de la classe.
// Sert aussi aux autres documents d'une classe (relevés, certificats, cartes,
// résultats, reçus), au primaire comme au secondaire.
// ?langue=ar (12/12/2026) : bulletin en ARABE d'une école islamique (langue
// « arabe / français ») — l'arabe en principal, le français en traduction.
function bulletin_fixer_langue(int $id_classe): void {
    $l = $_GET['langue'] ?? '';
    $GLOBALS['_bulletin_ar'] = $l === 'ar' && langue_enseignement_reelle() === 'arabe_francais';
    if ($GLOBALS['_bulletin_ar']) { $GLOBALS['_bulletin_en'] = false; return; }
    if (in_array($l, ['fr', 'en'], true)) { $GLOBALS['_bulletin_en'] = $l === 'en'; return; }
    $primaire = function_exists('type_enseignement_courant') && type_enseignement_courant() === 'primaire';
    $GLOBALS['_bulletin_en'] = ($primaire ? primaire_langue_classe($id_classe) : sec_langue_classe($id_classe)) === 'en';
}

function bulletin_en(): bool {
    return !empty($GLOBALS['_bulletin_en']);
}

function bulletin_ar(): bool {
    return !empty($GLOBALS['_bulletin_ar']);
}

// Langue d'enseignement telle qu'enregistrée (« arabe_francais » compris),
// contrairement à langue_enseignement_courante() qui la ramène au français.
function langue_enseignement_reelle(): string {
    return (string) (get_etablissement()['langue_enseignement'] ?? 'francophone');
}

// ── Piste ARABE du secondaire (13/12/2026, migration secondaire v51) ──────
// École secondaire bilingue français / arabe, anglais / arabe ou trilingue :
// piste arabe séparée (menu Pédagogie → Arabe, secondaire/commun/pages/arabe/),
// comme au primaire — ses groupes / matières (matiere_arabe), coefficients
// par classe (discipline_arabe), notes par évaluation (note_arabe) et
// affectations (dispenser_arabe). Rien de partagé avec la piste française.
const SEC_LANGUES_PISTE_ARABE = ['francais_arabe', 'anglais_arabe', 'trilingue'];

/** Tables de la piste arabe présentes (migration secondaire v51 passée) ? */
function sec_piste_arabe_dispo(): bool {
    static $r = null;
    if ($r !== null) return $r;
    try { return $r = db_colonne_existe('matiere_arabe', 'id'); } catch (\Throwable $e) { return $r = false; }
}

/**
 * Mode « piste arabe » des pages Statistiques / Documents de classe /
 * Résultat annuel (13/12/2026) : les pages françaises sont réutilisées
 * telles quelles via secondaire/commun/pages/arabe/<page>.php, qui active
 * ce mode avant de les inclure ; les moyennes (calc_moys_classe_periode_comp,
 * calc_resultat_annuel_comp…) viennent alors des notes arabes.
 */
function sec_piste_ar_activer(): void {
    $GLOBALS['SEC_PISTE_AR'] = true;
    require_once __DIR__ . '/../secondaire/commun/pages/arabe/_arabe_lib.php';
}
function sec_piste_ar_active(): bool {
    return !empty($GLOBALS['SEC_PISTE_AR']);
}

/** La piste arabe est-elle ouverte (école secondaire avec l'arabe, migration v51 passée) ? */
function sec_piste_arabe(): bool {
    if (!function_exists('type_enseignement_courant') || type_enseignement_courant() !== 'secondaire') return false;
    return in_array(langue_enseignement_reelle(), SEC_LANGUES_PISTE_ARABE, true) && sec_piste_arabe_dispo();
}

/** Langues d'enseignement proposées dans Paramètres (secondaire). */
function sec_langues_proposees(): array {
    if (est_islamique()) return ['arabe_francais' => 'Bilingue arabe / français', 'francophone' => 'Francophone'];
    $l = ['francophone' => 'Francophone', 'anglophone' => 'Anglophone', 'bilingue' => 'Bilingue (sections francophone et anglophone)'];
    // Langues avec l'arabe : seulement une fois la migration v51 passée (valeurs de l'ENUM).
    if (sec_piste_arabe_dispo()) {
        $l += ['francais_arabe' => 'Bilingue français / arabe', 'anglais_arabe' => 'Bilingue anglais / arabe',
               'trilingue' => 'Trilingue (français / anglais / arabe)'];
    }
    return $l;
}

/** Appellation arabe du niveau d'une classe (« الفصل الأول الإعدادي »), '' si non renseignée. */
function sec_classe_libelle_ar(int $id_classe): string {
    try {
        return (string) db_val("SELECT n.libelle_ar FROM classe c JOIN niveau n ON n.code_niveau = c.code_niveau WHERE c.id = ?", [$id_classe]);
    } catch (\Throwable $e) { return ''; }
}

/** Matières arabes d'une classe (ordre du bulletin : groupe puis matière), avec groupe et coefficient. */
function sec_matieres_arabe_classe(int $id_classe): array {
    return db_all(
        "SELECT m.id, m.code, m.libelle_fr, m.libelle_ar, d.coef, d.ordre,
                g.id AS id_groupe, g.libelle_fr AS groupe_fr, g.libelle_ar AS groupe_ar
           FROM discipline_arabe d
           JOIN matiere_arabe m ON m.id = d.id_mat AND m.actif = 1
           LEFT JOIN groupe_matiere_arabe g ON g.id = m.id_groupe
          WHERE d.id_classe = ?
          ORDER BY COALESCE(g.ordre, 999), g.id, d.ordre, m.libelle_fr", [$id_classe]);
}

/** Personnel de direction : toutes les matières arabes (pas de restriction d'affectation). */
function sec_arabe_est_direction(): bool {
    if (function_exists('est_proprietaire_ecole') && est_proprietaire_ecole()) return true;
    if (function_exists('est_visite_association') && est_visite_association()) return true;
    return in_array(role_connecte(), ['ADMIN', 'PROVISEUR', 'FONDATEUR', 'CENSEUR'], true);
}

/**
 * Matières arabes qu'une personne qui enseigne a dans une classe cette année
 * (dispenser_arabe) ; null = toutes (personnel de direction).
 * @return int[]|null
 */
function sec_matieres_arabe_autorisees(int $id_classe, int $id_annee): ?array {
    if (sec_arabe_est_direction()) return null;
    $mat = function_exists('matricule_ens_courant') ? matricule_ens_courant() : null;
    if (!$mat) return [];
    return array_map('intval', array_column(db_all(
        "SELECT id_mat FROM dispenser_arabe WHERE matricule_ens = ? AND id_classe = ? AND id_annee = ?",
        [(int) $mat, $id_classe, $id_annee]), 'id_mat'));
}

/** La personne connectée a-t-elle au moins une matière arabe cette année (menu de l'enseignant) ? */
function sec_arabe_a_des_cours(): bool {
    $mat = function_exists('matricule_ens_courant') ? matricule_ens_courant() : null;
    if (!$mat) return false;
    try {
        return (bool) db_val("SELECT 1 FROM dispenser_arabe d JOIN annee_scolaire a ON a.id = d.id_annee AND a.active = 1
                              WHERE d.matricule_ens = ? LIMIT 1", [(int) $mat]);
    } catch (\Throwable $e) { return false; }
}

// Libellés du bulletin en ARABE (12/12/2026), indexés par le libellé
// français passé à bt()/bl() (espaces et « : » finaux ignorés).
// Les valeurs des clés « On » / « The Principal » (lignes de traduction
// anglaise du bulletin français) sont la traduction FRANÇAISE.
const BULLETIN_AR = [
    'Année scolaire' => 'السنة الدراسية', 'A/at' => 'في', 'Oui' => 'نعم', 'Non' => 'لا',
    'DISCIPLINES' => 'المواد', 'TRIM' => 'الفصل', 'RANG' => 'الترتيب', 'MENTIONS' => 'التقدير', 'MOY' => 'المعدل',
    'ENSEIGNANTS' => 'الأساتذة', 'MOYENNE' => 'المعدل', 'COEF' => 'المعامل', ', le' => '، في',
    'On' => 'Le', 'LE PROVISEUR,' => 'المدير', 'The Principal' => 'Le Directeur',
    'CLASSE' => 'القسم', 'EFFECTIF' => 'العدد', 'IDENTIFIANT UNIQUE (NIU)' => 'الرقم التعريفي', 'NOM ET PRENOMS' => 'الاسم واللقب',
    'GENRE' => 'الجنس', 'NE(E) LE' => 'تاريخ الميلاد', 'REDOUBLANT' => 'معيد', 'PROF PRINCIPAL' => 'الأستاذ الرئيسي',
    'NOM ET CONTACTS DES PARENTS' => 'اسم الولي وهاتفه', 'AGE' => 'العمر',
    'TRAVAIL' => 'العمل', 'PROFIL DE LA CLASSE' => 'ملخص القسم', "RESULTATS DE L'ELEVE" => 'نتائج التلميذ',
    'Absences Jus.' => 'غياب مبرر', 'Absences NJ.' => 'غياب غير مبرر', 'Exclusion(jrs)' => 'الإقصاء (أيام)',
    'Avert. conduite' => 'إنذار في السلوك', 'Blâme conduite' => 'توبيخ في السلوك', "Tableau d'honneur" => 'لوحة الشرف',
    'Encouragement' => 'تشجيع', 'Félicitations' => 'تهنئة', 'Avert. Travail' => 'إنذار في العمل', 'Blâme Travail' => 'توبيخ في العمل',
    'Moy. de la classe' => 'معدل القسم', 'Moy. du premier' => 'معدل الأول', 'Moy. du dernier' => 'معدل الأخير',
    'Effectif Classé' => 'عدد المرتبين', 'Taux de réussite' => 'نسبة النجاح', 'Moy. Gén. Classe' => 'المعدل العام للقسم',
    'Rappel' => 'تذكير', 'Moy' => 'المعدل', 'Rang' => 'الترتيب', 'Moy premier' => 'معدل الأول', 'Moy Dernier' => 'معدل الأخير',
    'Moyenne' => 'المعدل', 'Annuel' => 'سنوي', 'MOY AN.' => 'المعدل السنوي', 'MOYENNE ANNUELLE' => 'المعدل السنوي',
    'BULLETIN DE NOTES ANNUEL' => 'كشف النقاط السنوي', 'RECAPITULATIF DISCIPLINES' => 'ملخص المواد', 'COTE' => 'الدرجة',
    'DECISION DU CONSEIL DE CLASSE ET DE DISCIPLINE' => 'قرار مجلس القسم والانضباط', 'DECISION DU CONSEIL DE CLASSE' => 'قرار مجلس القسم',
    "OBSERVATIONS DU CHEF D'ETABLISSEMENT" => 'ملاحظات مدير المؤسسة',
    'PROMU(E) EN' => 'ينتقل إلى', 'REDOUBLE LA' => 'يعيد', 'EXCLU(E) POUR' => 'يفصل بسبب', 'ABANDON' => 'انقطاع',
    'NE PEUT TRIPLER' => 'لا يمكنه الإعادة مرة ثالثة', 'TRAVAIL INSUFFISANT' => 'عمل غير كاف', 'CONDUITE DEPLORABLE' => 'سلوك سيئ',
    "TROP D'ABSENCES" => 'كثرة الغياب',
    'Satisfaisant, doit persévérer' => 'مرض، عليه المثابرة', 'Travail en baisse' => 'تراجع في العمل',
    'Travail insuffisant' => 'عمل غير كاف', 'Attention à la conduite' => 'الانتباه إلى السلوك', "Trop d'absences" => 'كثرة الغياب',
    "Risque l'exclusion définitive" => 'معرض للفصل النهائي', 'Exclusion' => 'الفصل',
    'Absences NJ. (h)' => 'غياب غير مبرر (ساعات)', 'Absences Jus. (h)' => 'غياب مبرر (ساعات)', 'Blâme travail' => 'توبيخ في العمل',
    "Tab. d'Honneur" => 'لوحة الشرف', 'Encouragements' => 'تشجيعات', "Nb d'Admis" => 'عدد الناجحين',
    "DECISION DES CONSEILS DE FIN D'ANNEE" => 'قرارات مجالس آخر السنة',
    'Avertissement pour mauvais travail' => 'إنذار لضعف العمل', 'Avertissement pour mauvaise conduite' => 'إنذار لسوء السلوك',
    'Blâme pour mauvais travail' => 'توبيخ لضعف العمل', 'Blâme pour mauvaise conduite' => 'توبيخ لسوء السلوك',
    "Bonne conduite dans l'ensemble" => 'سلوك حسن عموما', "Des efforts s'imposent en" => 'يجب بذل جهود في',
    'Encouragements pour résultats satisfaisants' => 'تشجيع لنتائج مرضية', 'Félicitations pour excellent travail' => 'تهنئة لعمل ممتاز',
    "Tableau d'honneur accordé pour bon travail" => 'لوحة الشرف لعمل جيد',
    "Tableau d'honneur refusé pour trop d'absences" => 'رفض لوحة الشرف لكثرة الغياب',
];

/** Libellé arabe d'un libellé français du bulletin (« CLASSE : » → « القسم : »), null si inconnu. */
function bulletin_trad_ar(string $fr): ?string {
    $cle = rtrim($fr, " :");
    $ar = BULLETIN_AR[$cle] ?? null;
    if ($ar === null) return null;
    return $ar . substr($fr, strlen($cle));   // « : » et espaces finaux conservés
}

// Paire bilingue dans l'ordre d'affichage : [principal, traduction]. Un
// libellé français en MAJUSCULES (« CLASSE : » / « Class ») garde sa forme
// à sa place : « CLASS : » / « Classe ». Bulletin arabe : [arabe, français].
function bl(string $fr, string $en): array {
    if (bulletin_ar()) {
        $ar = bulletin_trad_ar($fr);
        return $ar === null ? [$fr, ''] : [$ar, rtrim($fr, ' :')];
    }
    if (!bulletin_en() || $en === '') return [$fr, $en];
    if (preg_match('/\p{Lu}/u', $fr) && mb_strtoupper($fr) === $fr && mb_strtoupper($en) !== $en) {
        $suffixe = preg_match('/\s*:\s*$/', $fr, $m) ? $m[0] : '';
        $f = rtrim($fr, ' :');
        $f = mb_strtoupper(mb_substr($f, 0, 1)) . mb_strtolower(mb_substr($f, 1));
        $f = preg_replace_callback('/\([^)]*\)/u', fn($m) => mb_strtoupper($m[0]), $f);   // (NIU)
        return [mb_strtoupper(rtrim($en, ' :')) . $suffixe, $f];
    }
    return [$en, $fr];
}

// Suffixe ordinal d'un rang : « e » (2e), « st/nd/rd/th » en anglais (2nd).
function rang_suffixe(int $rang): string {
    if (bulletin_ar()) return '';
    if (!bulletin_en()) return 'e';
    if (in_array($rang % 100, [11, 12, 13], true)) return 'th';
    return [1 => 'st', 2 => 'nd', 3 => 'rd'][$rang % 10] ?? 'th';
}

// Grille d'appréciation des notes (12/12/2026, fournie par l'utilisateur) :
// [seuil, français, anglais], du plus haut au plus bas. Une moyenne vaut
// l'appréciation du premier seuil qu'elle atteint.
const GRILLE_APPRECIATION = [
    [20, 'Parfait',     'Perfect'],       // 20
    [18, 'Excellent',   'Excellent'],     // [18 – 19,99]
    [16, 'Très bien',   'Very good'],     // [16 – 17,99]
    [14, 'Bien',        'Good'],          // [14 – 15,99]
    [12, 'Assez bien',  'Fairly good'],   // [12 – 13,99]
    [10, 'Passable',    'Fair'],          // [10 – 11,99]
    [9,  'Médiocre',    'Mediocre'],      // [9 – 9,99]
    [8,  'Insuffisant', 'Insufficient'],  // [8 – 8,99]
    [7,  'Faible',      'Weak'],          // [7 – 7,99]
    [2,  'Très faible', 'Very weak'],     // [2 – 6,99]
    [0,  'Nul',         'Nil'],           // [0 – 1,99]
];

/**
 * Appréciation d'une note ou d'une moyenne sur 20 (GRILLE_APPRECIATION).
 * Arrondie à 2 décimales comme à l'affichage : 9,999 imprimé « 10.00 » vaut
 * « Passable ». $en : null = langue du bulletin en cours (bulletin_en()).
 */
const GRILLE_APPRECIATION_AR = [
    'Parfait' => 'كامل', 'Excellent' => 'ممتاز', 'Très bien' => 'جيد جدا', 'Bien' => 'جيد', 'Assez bien' => 'حسن',
    'Passable' => 'مقبول', 'Médiocre' => 'دون المتوسط', 'Insuffisant' => 'غير كاف', 'Faible' => 'ضعيف',
    'Très faible' => 'ضعيف جدا', 'Nul' => 'منعدم',
];

function mention_appreciation(float $a, ?bool $en = null): string {
    if ($en === null && bulletin_ar()) return GRILLE_APPRECIATION_AR[mention_appreciation($a, false)];
    $en ??= function_exists('bulletin_en') && bulletin_en();
    $a = round($a, 2);
    foreach (GRILLE_APPRECIATION as [$seuil, $fr, $an]) {
        if ($a >= $seuil) return $en ? $an : $fr;
    }
    return $en ? 'Nil' : 'Nul';
}

// Mention générale en anglais (grille d'appréciation).
function mention_gen_en(float $a): string {
    return mention_appreciation($a, true);
}

// Mention d'une matière en anglais, sur 2 lignes (« Compétences\nacquises »).
function mention_mat_en(float $a): string {
    if ($a >= 14) return "Competences very\nwell acquired";
    if ($a >= 12) return "Competences\nwell acquired";
    if ($a >= 10) return "Competences\nacquired";
    return "Competences\nnot acquired";
}

// Mention d'une matière en arabe, sur 2 lignes (bulletin arabe, 12/12/2026).
function mention_mat_ar(float $a): string {
    if ($a >= 14) return "كفاءات مكتسبة\nجيدا جدا";
    if ($a >= 12) return "كفاءات\nمكتسبة جيدا";
    if ($a >= 10) return "كفاءات\nمكتسبة";
    return "كفاءات\nغير مكتسبة";
}

// Décision du conseil (Admis, Redoublement…) telle qu'affichée : en anglais
// sur un document de la section anglophone.
function decision_affichee(string $d): string {
    if (bulletin_ar()) return ['Admis' => 'ناجح', 'Admise' => 'ناجحة', 'Redoublement' => 'يعيد', 'Redouble' => 'يعيد',
                               'Exclu' => 'مفصول', 'Exclue' => 'مفصولة', 'Abandon' => 'انقطاع'][$d] ?? $d;
    if (!bulletin_en()) return $d;
    return ['Admis' => 'Promoted', 'Admise' => 'Promoted', 'Redoublement' => 'Repeats', 'Redouble' => 'Repeats',
            'Exclu' => 'Excluded', 'Exclue' => 'Excluded', 'Abandon' => 'Dropped out'][$d] ?? $d;
}

// Libellé déjà bilingue « français/anglais » (« N°/No », « Aucun élève. /
// No student. ») : ordre inversé sur un document de la section anglophone.
function bl_barre(string $s): string {
    if (!bulletin_en()) return $s;
    if (str_contains($s, ' / ')) { [$a, $b] = explode(' / ', $s, 2); return "$b / $a"; }
    if (preg_match('#^([^/]+)/([^/]+)$#u', $s, $m)) return $m[2] . '/' . $m[1];
    return $s;
}

// Ligne bilingue d'une carte d'élève (« Né(e) le: 01/01/2010 » / « Born on ») :
// section anglophone → « Born on: 01/01/2010 » / « Né(e) le ».
function carte_paire(string $fr, string $en): array {
    if (!bulletin_en() || !str_contains($fr, ':')) return [$fr, $en];
    [$lib, $val] = explode(':', $fr, 2);
    return [trim($en) . ': ' . trim($val), trim($lib)];
}

// Montant en toutes lettres, en anglais (reçus de la section anglophone) :
// 125 500 → « one hundred twenty-five thousand five hundred ».
function nombre_en_lettres_anglais(float $montant): string {
    $n = (int) round($montant);
    if ($n === 0) return 'zero';
    $u = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve',
          'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
    $d = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];
    $cent = function (int $x) use ($u, $d): string {
        $m = [];
        if ($x >= 100) { $m[] = $u[intdiv($x, 100)] . ' hundred'; $x %= 100; }
        if ($x >= 20)  { $m[] = $d[intdiv($x, 10)] . ($x % 10 ? '-' . $u[$x % 10] : ''); }
        elseif ($x > 0) { $m[] = $u[$x]; }
        return implode(' ', $m);
    };
    $m = [];
    foreach ([1000000000 => 'billion', 1000000 => 'million', 1000 => 'thousand', 1 => ''] as $p => $nom) {
        if (abs($n) >= $p) { $m[] = trim($cent(intdiv(abs($n), $p) % 1000) . ' ' . $nom); }
        if ($p > 1) $n = $n < 0 ? -(abs($n) % $p) : $n % $p;
    }
    return implode(' ', array_filter($m));
}

// Libellé unilingue : l'anglais sur le bulletin de la section anglophone.
function bt(string $fr, string $en): string {
    if (bulletin_ar()) return bulletin_trad_ar($fr) ?? $fr;
    return bulletin_en() ? $en : $fr;
}

// Aiguillage vers la version TECHNIQUE d'une page (secondaire/technique/
// primaire/pages/…, notes par séquence) quand l'école courante est technique. Appelé
// tout en haut des pages du secondaire général qui ont une version dédiée
// (notes, bulletins) : tous les liens existants (menu, conseil de classe,
// QR de vérification…) continuent de fonctionner. Redirection 307 : la
// méthode et le corps d'un POST sont conservés, comme la chaîne de requête.
// Pas de require de la page technique : les fonctions déclarées en tête des
// deux fichiers portent les mêmes noms (erreur fatale « Cannot redeclare »).
function aiguiller_page_technique(string $chemin): void {
    if (!est_technique()) return;
    $qs = (string) ($_SERVER['QUERY_STRING'] ?? '');
    header('Location: ' . APP_URL . '/' . ltrim($chemin, '/') . ($qs !== '' ? '?' . $qs : ''), true, 307);
    exit;
}

// ── Isolation des fichiers uploadés par école (multi-établissement) ──────
// Les logos / signatures / documents étaient écrits sous des noms FIXES
// (assets/uploads/logo_etab.jpg…) → en multi-école, l'upload d'une école
// ÉCRASAIT celui d'une autre. On préfixe désormais par un sous-dossier
// dédié à l'école courante : assets/uploads/etab/<code>/… . En mono-école
// (annuaire absent) le préfixe est vide → comportement historique inchangé.
// Le chemin relatif retourné est stocké TEL QUEL dans etablissement.logo /
// etablissement.signature : tous les lecteurs existants (« assets/uploads/ »
// . $etab['logo']) continuent de fonctionner sans modification.
function upload_prefixe_etab(): string {
    $e = function_exists('ecole_courante') ? ecole_courante() : null;
    $code = $e['code'] ?? '';
    return $code !== '' ? 'etab/' . strtolower(preg_replace('/[^a-z0-9]/i', '', $code)) . '/' : '';
}

// Crée si besoin le sous-dossier d'upload de l'école courante et retourne
// son chemin absolu (avec / final). $base = racine assets/uploads.
function upload_dir_etab(string $base): string {
    $dir = rtrim($base, '/\\') . '/' . upload_prefixe_etab();
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    return $dir;
}

// ── Filigrane généré depuis le logo de l'école (association/index.php) ──
// Chemin relatif (sous assets/uploads/) du filigrane dérivé d'un logo :
// même dossier, même nom, suffixe _filigrane.png (toujours PNG — canal
// alpha nécessaire, indépendamment du format d'origine du logo).
function chemin_filigrane_logo(string $chemin_logo): string {
    $dir  = pathinfo($chemin_logo, PATHINFO_DIRNAME);
    $nom  = pathinfo($chemin_logo, PATHINFO_FILENAME);
    $pref = ($dir !== '' && $dir !== '.') ? $dir . '/' : '';
    return $pref . $nom . '_filigrane.png';
}

// Génère (si absent ou périmé) une version « filigrane » d'un logo école :
// niveau de gris + transparence, taille plafonnée. Utilisée en fond de
// case sur association/index.php (une par école, dérivée de SON logo).
// Idempotent et best-effort (jamais fatal — un logo illisible ne doit pas
// casser la page) : retourne true si le fichier de destination existe à la
// fin de l'appel, qu'il vienne d'être généré ou qu'il soit déjà à jour.
function generer_filigrane_logo(string $source_abs, string $dest_abs): bool {
    if (!is_file($source_abs)) return false;
    if (is_file($dest_abs) && filemtime($dest_abs) >= filemtime($source_abs)) return true;
    if (!extension_loaded('gd')) return false;

    $ext = strtolower(pathinfo($source_abs, PATHINFO_EXTENSION));
    $src = (($__m9 = $ext) === 'png' ? (@imagecreatefrompng($source_abs))
        : ($__m9 === 'jpg' || $__m9 === 'jpeg' ? (@imagecreatefromjpeg($source_abs))
        : (null)));
    if (!$src) return false;

    // Taille plafonnée : le filigrane n'a pas besoin d'être plus grand que
    // ce qu'affiche la case école, pas la peine d'alourdir assets/uploads/.
    $max = 500;
    $w = imagesx($src);
    $h = imagesy($src);
    $ratio = min(1, $max / max($w, $h));
    $nw = max(1, (int) round($w * $ratio));
    $nh = max(1, (int) round($h * $ratio));

    $dst = imagecreatetruecolor($nw, $nh);
    imagealphablending($dst, true);
    imagesavealpha($dst, true);
    imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

    // Niveaux de gris + alpha réduit (~18% d'opacité) directement dans le
    // fichier généré : le fond de case n'a besoin d'aucun style CSS
    // d'opacité, l'image est DÉJÀ un filigrane.
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagefilter($dst, IMG_FILTER_GRAYSCALE);
    imagefilter($dst, IMG_FILTER_COLORIZE, 0, 0, 0, 105);

    $dir = dirname($dest_abs);
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $ok = imagepng($dst, $dest_abs);
    return $ok;
}

// ── Couleurs personnalisables du bulletin PDF (table pdf_couleur) ───
// Mémoïsé (une seule requête par génération de PDF, même en mode lot —
// pas 1 requête par appel SetFillColor() ni par élève imprimé). Clé
// inconnue ou pas encore migrée (table absente) -> couleur de secours
// blanche plutôt qu'une erreur, pour ne jamais casser un PDF existant.
/**
 * Mention de copyright UNIQUE de tous les documents (PDF, Excel, maquettes) —
 * demande du 11/11/2026 : le seul endroit à modifier si elle change.
 */
function eleves_liste_filtre_memoire(): void {
    // Liste des élèves (primaire et secondaire) : mémorise la classe / série /
    // recherche / tri / statut choisis, et les restaure quand on revient sur la
    // liste par une URL nue (bouton Retour de la fiche, redirection après
    // suppression, désactivation ou mise à jour, menu Élèves) — 11/11/2026.
    // La page n'est pas restaurée (elle peut ne plus exister après suppression).
    $cles = ['q', 'classe', 'serie', 'statut', 'tri', 'ordre', 'pp'];
    $ec = function_exists('ecole_courante') ? (ecole_courante()['code'] ?? (ecole_courante()['id'] ?? '')) : '';
    $cle_sess = 'eleves_liste_filtre_' . $ec;
    $recus = array_intersect_key($_GET, array_flip(array_merge($cles, ['page'])));
    if ($recus) {
        $st = $_GET['statut'] ?? 'actif';
        if (in_array($st, ['actif', 'desactive', ''], true))   // pas les onglets outils / photos…
            $_SESSION[$cle_sess] = array_intersect_key($_GET, array_flip($cles));
    } elseif (!empty($_SESSION[$cle_sess]) && is_array($_SESSION[$cle_sess])) {
        $_GET = $_SESSION[$cle_sess] + $_GET;
    }
}

function siges_copyright(): string {
    return 'Copyright © SIGES ABZ, E-mail: abdoulazizyahya@gmail.com, Tel: 621400800 / 699758612';
}

function couleur_pdf(string $cle): array {
    // Aperçu en direct (Apparence des documents, 11/11/2026) : rien n'est enregistré.
    if (isset($GLOBALS['APP_PDF_COULEURS'][$cle])) return $GLOBALS['APP_PDF_COULEURS'][$cle];
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db_all("SELECT cle, r, g, b FROM pdf_couleur") as $c) {
                $cache[$c['cle']] = [(int) $c['r'], (int) $c['g'], (int) $c['b']];
            }
        } catch (Throwable $e) {
            // Table pas encore créée (avant migration v30) — cache vide,
            // repli sur blanc ci-dessous pour chaque clé demandée.
        }
    }
    if (isset($cache[$cle])) return $cache[$cle];
    // Clé absente de la table de l'école (02/11/2026) : couleur PAR DÉFAUT du rôle,
    // pas du blanc — un en-tête de tableau blanc sous un texte blanc rendait les
    // titres de colonnes (DISCIPLINES, COEF, NXC…) des bulletins invisibles.
    // « entete_tableau_classe » (bulletins de classe, technique) n'existe dans aucune
    // table : même couleur que l'en-tête du bulletin individuel.
    if ($cle === 'entete_tableau_classe') return couleur_pdf('entete_tableau_individuel');
    // Lignes « TOTAL 1er / 2e / 3e GROUPE » et « TOTAL GÉNÉRAL » des bulletins
    // par matière (30/11/2026) : même fond bleu-gris pour toutes, pour les
    // distinguer des lignes de matières (blanches) — avant : blanc par défaut.
    if ($cle === 'ligne_total_groupe') return [214, 222, 240];
    $d = (function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire' ? pdf_couleurs_defaut_secondaire() : [])[$cle] ?? null;
    return $d ? [(int) $d['r'], (int) $d['g'], (int) $d['b']] : [255, 255, 255];
}

// Applique une couleur de fond nommée sur un objet PDF (FPDF ou TCPDF —
// les deux exposent SetFillColor($r,$g,$b)).
function pdf_fill($pdf, string $cle): void {
    [$r, $g, $b] = couleur_pdf($cle);
    $pdf->SetFillColor($r, $g, $b);
}

// Même principe que pdf_fill(), pour la couleur de trait/bordure
// (SetDrawColor($r,$g,$b) — ex. cadre de page, bordure de la pilule titre).
function pdf_draw($pdf, string $cle): void {
    [$r, $g, $b] = couleur_pdf($cle);
    $pdf->SetDrawColor($r, $g, $b);
}

// Palette par défaut — SEULE source de vérité pour les 5 rôles visuels du
// bulletin secondaire (secondaire/general/pages/bulletins/pdf.php, bulletin
// individuel) — reprise par bd/secondaire/migration_v3.sql /
// bd/assoc/seed_ref_ecole_secondaire.sql pour le remplissage initial, et par
// secondaire/commun/pages/parametres/index.php (onglet « Couleurs bulletin ») pour
// la maquette interactive et le bouton « Réinitialiser ». Volontairement
// distincte des 10 rôles primaire (pdf_couleur, table par école — un même
// nom `cle` sur des écoles de types différents n'implique pas le même sens
// visuel) : entete_tableau_classe et ligne_total_groupe (présents côté
// ABZ_MBE, dont ce bulletin est porté) sont omis tant que pdf_classe.php et
// le regroupement par matière ne sont pas branchés sur cette table.
function pdf_couleurs_defaut_secondaire(): array {
    return [
        'bandeau_titre'             => ['libelle' => "Bandeau titre (pilule d'en-tête)", 'r' => 219, 'g' => 228, 'b' => 245],
        'bordure_marque'            => ['libelle' => 'Bordure / couleur de marque', 'r' => 26, 'g' => 60, 'b' => 107],
        'entete_tableau_individuel' => ['libelle' => 'En-tête du tableau de compétences', 'r' => 26, 'g' => 60, 'b' => 107],
        'bandeau_section'           => ['libelle' => 'Bandeaux de section (Disciplines/Travail/Profil/Résultats, matière, décision)', 'r' => 216, 'g' => 210, 'b' => 248],
        'ligne_echec'               => ['libelle' => 'Surlignage moyenne insuffisante (< 10/20)', 'r' => 255, 'g' => 235, 'b' => 235],
    ];
}

/**
 * Libellé court de la séquence / évaluation active pour l'en-tête sur mobile
 * (10/11/2026) : « Séquence 3 » → « 3e SEQ », « Évaluation 2 » → « 2e EVAL ».
 * Numéro = celui du libellé, sinon l'ordre. Un libellé déjà court (« UA1 »
 * au primaire) ou sans mot reconnu est gardé tel quel.
 */
function libelle_seq_abrege(array $s): string {
    $lib = trim((string) ($s['libelle_seq'] ?? $s['libelle'] ?? ''));
    $bas = mb_strtolower(sans_accents($lib));
    $mot = str_contains($bas, 'valuation') ? 'EVAL' : (str_contains($bas, 'sequence') ? 'SEQ' : '');
    if ($mot === '') return $lib;
    $n = preg_match('/(\d+)\s*$/', $lib, $m) ? (int) $m[1] : (int) ($s['ordre'] ?? 0);
    return $n > 0 ? $n . 'e ' . $mot : $mot;
}

function get_sequence_active(): array {
    // École secondaire : sequence.active/.libelle + trimestre.id/.libelle
    // (pas etat/libelle_seq/id_trim/libelle_trim) — alias libelle_seq
    // rajouté (lu par header.php) comme pour get_annee_active() ci-dessus.
    if (function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire') {
        $s = db_one(
            "SELECT s.*, t.libelle AS libelle_trim
             FROM sequence s JOIN trimestre t ON t.id = s.id_trim
             WHERE s.active = 1 LIMIT 1"
        ) ?? [];
        if ($s) $s['libelle_seq'] = $s['libelle'];
        return $s;
    }
    return db_one(
        "SELECT s.*, t.libelle_trim
         FROM sequence s JOIN trimestre t ON t.id_trim = s.id_trim
         WHERE s.etat = 1 LIMIT 1"
    ) ?? [];
}

// Applique le gabarit de compétences (bd/assoc/seed_competences_secondaire.sql,
// indexé par libellé de matière + niveau + ordre de trimestre) aux trimestres
// de l'année donnée. Idempotent (NOT EXISTS) ; ne touche jamais à une
// compétence existante. Retourne le nombre de compétences ajoutées.
// Nécessite les matières/niveaux de référence (seed_ref_ecole_secondaire.sql) :
// une matière ou un niveau absent est simplement ignoré.
function appliquer_competences_ref_secondaire(int $id_annee): int {
    global $link;
    if ($id_annee <= 0) return 0;
    if (function_exists('est_lecture_seule') && est_lecture_seule()) return 0;
    if (est_technique()) return 0;   // le technique note par séquence : aucune compétence APC
    $sql = @file_get_contents(__DIR__ . '/../bd/assoc/seed_competences_secondaire.sql');
    if ($sql === false || trim($sql) === '') return 0;
    $sql = str_replace(':ID_ANNEE:', (string) $id_annee, $sql);
    try {
        if (!mysqli_query($link, $sql)) {
            error_log('appliquer_competences_ref_secondaire: ' . mysqli_error($link));
            return 0;
        }
        return max(0, mysqli_affected_rows($link));
    } catch (\Throwable $e) {
        error_log('appliquer_competences_ref_secondaire: ' . $e->getMessage());
        return 0;
    }
}

// Crée (si absentes) les 3 trimestres et leurs 2 séquences chacun d'une
// année scolaire secondaire donnée — structure seulement, AUCUN active=1
// décidé ici (voir activer_trimestre()/activer_sequence() ci-dessous) :
// appelée aussi bien pour l'année ACTIVE (bootstrap paresseux au fil de
// get_trimestre_actif()) que pour une année tout juste CRÉÉE et pas encore
// active (secondaire/commun/pages/parametres/index.php::annee_creer — demande
// explicite du 17/09/2026 : « les trimestres et leurs séquences doivent
// être créés comme ce modèle existant » dès la création de l'année, pas
// seulement à son activation). Idempotent (vérifie l'existant avant
// d'insérer), rejouable sans dupliquer.
function provisionner_trimestres_annee(int $id_annee): void {
    if (!$id_annee) return;
    if (!db_val("SELECT COUNT(*) FROM trimestre WHERE id_annee=?", [$id_annee])) {
        foreach (['Trimestre 1', 'Trimestre 2', 'Trimestre 3'] as $i => $lib) {
            db_exec("INSERT INTO trimestre (libelle, ordre, id_annee, active) VALUES (?, ?, ?, 0)",
                    [$lib, $i + 1, $id_annee]);
        }
        // Compétences par matière/niveau/trimestre : liées aux trimestres de
        // l'année, donc perdues avec elle — on repart du gabarit de référence
        // (une seule fois, à la création des trimestres : ne réinjecte jamais
        // ce qu'une école aurait volontairement supprimé ensuite).
        appliquer_competences_ref_secondaire($id_annee);
    }
    // Chaque trimestre est subdivisé en 2 séquences — système d'évaluation
    // historique de LAM_ABZ (table `sequence`), toujours utilisé par
    // secondaire/general/pages/notes/ (onglets élève/copie/non saisies) alors même
    // que l'onglet « par classe » est déjà passé aux compétences par
    // trimestre. Vérifié indépendamment de l'existence des trimestres —
    // une année dont les trimestres existaient déjà (créés par un appel
    // antérieur) doit quand même obtenir ses séquences (bug réel constaté
    // le 16/09/2026, étape 9/Notes, quand ce contrôle était imbriqué dans
    // la seule branche « trimestre absent »).
    if (!db_val("SELECT COUNT(*) FROM sequence s JOIN trimestre t ON t.id=s.id_trim WHERE t.id_annee=?", [$id_annee])) {
        // Numérotation continue sur l'année (10/11/2026, migration secondaire
        // v36) : Séquence 1-2 au 1er trimestre, 3-4 au 2e, 5-6 au 3e — et
        // non plus « Séquence 1, Séquence 2 » dans chaque trimestre.
        $trims = db_all("SELECT id FROM trimestre WHERE id_annee=? ORDER BY ordre", [$id_annee]);
        $n_seq = 0;
        foreach ($trims as $tr) {
            for ($j = 0; $j < 2; $j++) {
                $n_seq++;
                db_exec("INSERT INTO sequence (libelle, ordre, active, id_trim) VALUES (?, ?, 0, ?)",
                        ['Séquence ' . $n_seq, $n_seq, $tr['id']]);
            }
        }
    }
}

// Bascule le trimestre ACTIF, GLOBALEMENT (une seule année scolaire est
// active à la fois — annee_scolaire.active — donc un seul trimestre doit
// l'être aussi dans toute la base) : désactive systématiquement tous les
// autres avant d'activer celui-ci. Sans ce nettoyage global, changer
// d'année active (secondaire/commun/pages/parametres/index.php::annee_activer)
// laissait le trimestre actif de l'ANCIENNE année marqué actif pour
// toujours (bug latent, corrigé au passage de ce même correctif).
function activer_trimestre(int $id_trimestre): void {
    db_exec("UPDATE trimestre SET active=0");
    db_exec("UPDATE trimestre SET active=1 WHERE id=?", [$id_trimestre]);
    sec_synchroniser_affectations();   // remplaçant prévu à partir de ce trimestre
}

// ── Affectations enseignant ↔ matière ↔ classe PAR PÉRIODE (secondaire v22, 24/10/2026) ──
// `dispenser` = affectation EN COURS (une ligne par classe/matière/année), lue
// partout : saisie des notes, emploi du temps, statistiques, droits d'accès…
// `dispenser_periode` = historique : l'enseignant de chaque période, à partir
// d'un trimestre (ordre 1, 2, 3) ; matricule_ens = 0 : plus personne à partir
// de ce trimestre. Le bulletin d'un trimestre affiche l'enseignant de CE
// trimestre (sec_sql_enseignant_trimestre()), même s'il est parti depuis.

/** Migration v22 appliquée sur l'école courante ? */
function sec_periodes_dispo(): bool {
    return db_colonne_existe('dispenser_periode', 'trim_debut');
}

/** Ordre (1, 2, 3) du trimestre en cours : celui de la séquence active, sinon le trimestre actif. */
function sec_ordre_trimestre_courant(): int {
    $o = db_val("SELECT t.ordre FROM sequence s JOIN trimestre t ON t.id = s.id_trim
                 JOIN annee_scolaire a ON a.id = t.id_annee AND a.active = 1 WHERE s.active = 1 LIMIT 1")
      ?: db_val("SELECT t.ordre FROM trimestre t JOIN annee_scolaire a ON a.id = t.id_annee AND a.active = 1
                 WHERE t.active = 1 LIMIT 1");
    return max(1, (int) ($o ?: 1));
}

/**
 * Affecte $matricule (0 = personne) à la matière $id_mat de la classe $id_classe
 * À PARTIR du trimestre $trim_debut : les périodes déjà saisies pour ce
 * trimestre et les suivants sont remplacées, les précédentes conservées.
 * Choisir le 1er trimestre corrige donc une erreur d'affectation sans créer
 * de remplacement. Met à jour l'affectation en cours (dispenser).
 */
function sec_affecter_enseignant(int $id_classe, int $id_mat, string $val_annee, int $matricule, int $trim_debut = 1): void {
    $trim_debut = max(1, $trim_debut);
    if (sec_periodes_dispo()) {
        // Affectation en cours sans historique (écrite avant v22 ou par un autre
        // chemin) : elle devient la période du 1er trimestre avant le remplacement.
        $sans_hist = !db_val("SELECT 1 FROM dispenser_periode WHERE IDClasses=? AND id_mat=? AND val_annee=? LIMIT 1",
                             [$id_classe, $id_mat, $val_annee]);
        $en_cours  = db_val("SELECT matricule_ens FROM dispenser WHERE IDClasses=? AND id_mat=? AND val_annee=?",
                            [$id_classe, $id_mat, $val_annee]);
        if ($sans_hist && $en_cours !== null && $trim_debut > 1) {
            db_exec("INSERT INTO dispenser_periode (matricule_ens, IDClasses, id_mat, val_annee, trim_debut) VALUES (?,?,?,?,1)",
                    [(int) $en_cours, $id_classe, $id_mat, $val_annee]);
        }
        db_exec("DELETE FROM dispenser_periode WHERE IDClasses=? AND id_mat=? AND val_annee=? AND trim_debut>=?",
                [$id_classe, $id_mat, $val_annee, $trim_debut]);
        $avant = db_val("SELECT matricule_ens FROM dispenser_periode WHERE IDClasses=? AND id_mat=? AND val_annee=?
                         ORDER BY trim_debut DESC LIMIT 1", [$id_classe, $id_mat, $val_annee]);
        // Inutile d'ouvrir une période identique à la précédente ; « personne » dès le T1 = aucune ligne.
        if ((int) $avant !== $matricule && !($matricule === 0 && $avant === null)) {
            db_exec("INSERT INTO dispenser_periode (matricule_ens, IDClasses, id_mat, val_annee, trim_debut) VALUES (?,?,?,?,?)",
                    [$matricule, $id_classe, $id_mat, $val_annee, $trim_debut]);
        }
        sec_synchroniser_affectations($id_classe, $id_mat, $val_annee);
        return;
    }
    db_exec("DELETE FROM dispenser WHERE IDClasses=? AND id_mat=? AND val_annee=?", [$id_classe, $id_mat, $val_annee]);
    if ($matricule) {
        db_exec("INSERT INTO dispenser (matricule_ens, IDClasses, id_mat, val_annee) VALUES (?,?,?,?)",
                [$matricule, $id_classe, $id_mat, $val_annee]);
    }
}

/**
 * Recalcule l'affectation en cours (dispenser) d'après l'historique et le
 * trimestre en cours : une classe/matière précise, ou toute l'année active
 * (changement de trimestre). Sans période ≤ trimestre en cours (remplaçant
 * saisi à l'avance seulement), la période la plus ancienne fait foi.
 */
function sec_synchroniser_affectations(?int $id_classe = null, ?int $id_mat = null, ?string $val_annee = null): void {
    if (!sec_periodes_dispo()) return;
    $val_annee = $val_annee ?? (string) db_val("SELECT libelle FROM annee_scolaire WHERE active=1 LIMIT 1");
    if ($val_annee === '') return;
    $ordre = sec_ordre_trimestre_courant();
    $cles = $id_classe !== null
        ? [['IDClasses' => $id_classe, 'id_mat' => $id_mat]]
        : db_all("SELECT DISTINCT IDClasses, id_mat FROM dispenser_periode WHERE val_annee=?", [$val_annee]);
    foreach ($cles as $k) {
        $p = [$k['IDClasses'], $k['id_mat'], $val_annee];
        $mat = db_val("SELECT matricule_ens FROM dispenser_periode WHERE IDClasses=? AND id_mat=? AND val_annee=? AND trim_debut<=?
                       ORDER BY trim_debut DESC LIMIT 1", array_merge($p, [$ordre]))
            ?? db_val("SELECT matricule_ens FROM dispenser_periode WHERE IDClasses=? AND id_mat=? AND val_annee=?
                       ORDER BY trim_debut LIMIT 1", $p);
        $actuel = db_val("SELECT matricule_ens FROM dispenser WHERE IDClasses=? AND id_mat=? AND val_annee=?", $p);
        if ((int) $mat === (int) $actuel && ($mat === null) === ($actuel === null)) continue;
        db_exec("DELETE FROM dispenser WHERE IDClasses=? AND id_mat=? AND val_annee=?", $p);
        if ((int) $mat) {
            db_exec("INSERT INTO dispenser (matricule_ens, IDClasses, id_mat, val_annee) VALUES (?,?,?,?)",
                    [(int) $mat, $k['IDClasses'], $k['id_mat'], $val_annee]);
        }
    }
}

/**
 * Expression SQL du matricule de l'enseignant d'une discipline (alias `d` :
 * id_mat, IDClasses) pour le trimestre d'ordre $ordre — à utiliser à la place
 * de `disp.matricule_ens` (alias `disp` = jointure dispenser de l'année) dans
 * les bulletins. Sans période connue : l'affectation en cours.
 */
function sec_sql_enseignant_trimestre(string $val_annee, int $ordre): string {
    if ($ordre < 1 || !sec_periodes_dispo() || !preg_match('~^\d{4}/\d{4}$~', $val_annee)) return 'disp.matricule_ens';   // trimestre inconnu : en cours
    $o = max(1, $ordre);
    return "COALESCE((SELECT p.matricule_ens FROM dispenser_periode p
                      WHERE p.IDClasses = d.IDClasses AND p.id_mat = d.id_mat AND p.val_annee = '$val_annee' AND p.trim_debut <= $o
                      ORDER BY p.trim_debut DESC LIMIT 1), disp.matricule_ens)";
}

/** Historique d'une classe : [id_mat => [[trim_debut, matricule_ens, nom], …]] (au moins 2 périodes). */
function sec_historique_affectations(int $id_classe, string $val_annee): array {
    if (!sec_periodes_dispo()) return [];
    $h = [];
    foreach (db_all("SELECT p.id_mat, p.trim_debut, p.matricule_ens,
                            TRIM(CONCAT(COALESCE(e.nom_ens,''), ' ', COALESCE(e.prenom_ens,''))) AS nom
                     FROM dispenser_periode p LEFT JOIN enseignant e ON e.matricule_ens = p.matricule_ens
                     WHERE p.IDClasses=? AND p.val_annee=? ORDER BY p.id_mat, p.trim_debut", [$id_classe, $val_annee]) as $r) {
        $h[(int) $r['id_mat']][] = $r;
    }
    return array_filter($h, fn($l) => count($l) > 1);
}

// ── Situation d'un membre du personnel (secondaire v22) ──
// Muté / parti / retraité : la fiche n'est plus supprimée. Il sort des listes
// de choix (affectations, emploi du temps, paie, comptes) mais reste sur les
// anciens bulletins, contrats, bulletins de paie…
const SEC_SITUATIONS = ['actif' => 'En service', 'mute' => 'Muté', 'parti' => 'Parti', 'retraite' => 'Retraité'];

/**
 * La personne connectée peut-elle déclarer le départ / supprimer cette fiche ?
 * Admin, Fondateur, propriétaire : toutes ; Proviseur : son personnel, jamais
 * lui-même ni un chef d'établissement, un Fondateur ou un Admin.
 */
function sec_fiche_gerable(array $ens): bool {
    if (voit_tous_les_comptes() || in_array(role_connecte(), ['ADMIN', 'FONDATEUR'], true)) return true;
    if (role_connecte() !== 'PROVISEUR') return false;
    if ((string) $ens['matricule_ens'] === (string) matricule_ens_courant()) return false;
    return !in_array(sec_role_depuis_fonction($ens['id_fonction'] ?? ''), ['PROVISEUR', 'FONDATEUR', 'ADMIN'], true);
}

/**
 * Traces laissées par un membre du personnel : [libellé => nombre]. Une fiche
 * sans aucune trace (créée par erreur) peut être supprimée ; sinon on déclare
 * un départ, pour garder son nom sur les bulletins, la paie, les contrats…
 */
function sec_traces_enseignant(int $matricule_ens): array {
    $sources = [
        'affectations (matières)'   => "SELECT COUNT(*) FROM dispenser WHERE matricule_ens=?",
        'historique d\'affectations' => "SELECT COUNT(*) FROM dispenser_periode WHERE matricule_ens=?",
        'classes (prof. principal)' => "SELECT COUNT(*) FROM enseignat_principal WHERE matricule_ens=?",
        'surveillance générale'     => "SELECT COUNT(*) FROM sg WHERE matricule_ens=?",
        'périmètre SG / censeur'    => "SELECT COUNT(*) FROM surveillance_perimetre WHERE matricule_ens=?",
        'emploi du temps'           => "SELECT COUNT(*) FROM edt_service WHERE matricule_ens=?",
        'bulletins de paie'         => "SELECT COUNT(*) FROM bulletin_paie WHERE matricule_ens=?",
        'avances sur salaire'       => "SELECT COUNT(*) FROM avance_salaire WHERE matricule_ens=?",
        'contrats'                  => "SELECT COUNT(*) FROM contrat_enseignant WHERE matricule_ens=?",
        'congés'                    => "SELECT COUNT(*) FROM conge_enseignant WHERE matricule_ens=?",
        'demandes de documents'     => "SELECT COUNT(*) FROM demande_document WHERE matricule_ens=?",
    ];
    $traces = [];
    foreach ($sources as $lib => $sql) {
        try { $n = (int) db_val($sql, [$matricule_ens]); } catch (\Throwable $e) { $n = 0; }   // table absente
        if ($n > 0) $traces[$lib] = $n;
    }
    return $traces;
}

/** Paie du mois $mois/$annee : en service, ou parti pendant ce mois ou après — [condition SQL sur alias e, paramètres]. */
function sec_sql_ens_paye_mois(int $annee, int $mois): array {
    if (!db_colonne_existe('enseignant', 'statut_ens')) return ['1=1', []];
    return ['(' . sec_sql_ens_en_service('e') . ' OR e.date_depart >= ?)', [sprintf('%04d-%02d-01', $annee, $mois)]];
}

/** Condition SQL « encore en service » (vraie partout si la migration v22 n'est pas appliquée). */
function sec_sql_ens_en_service(string $alias = 'e'): string {
    if (!db_colonne_existe('enseignant', 'statut_ens')) return '1=1';
    $p = $alias !== '' ? $alias . '.' : '';
    return "COALESCE({$p}statut_ens, 'actif') = 'actif'";
}

// ── PRIMAIRE : titulaires de classe PAR TRIMESTRE (migration v65, 24/10/2026) ──
// Même principe que le secondaire ci-dessus, à l'échelle de la CLASSE (un ou
// plusieurs titulaires) et par piste : 'fr' = enseignat_classe, 'ar' =
// enseignat_classe_arabe (affectation EN COURS, lue partout). L'historique
// enseignat_classe_periode garde l'ensemble des titulaires de chaque période,
// à partir d'un trimestre (rang 1, 2, 3 dans l'année — le trimestre primaire
// n'a pas de colonne « ordre ») ; matricule_ens = 0 : plus personne.
const PRIM_PISTES = ['fr' => 'enseignat_classe', 'ar' => 'enseignat_classe_arabe'];
// Situation d'un membre du personnel (primaire) : 'inactif' = désactivé (statut.php, existant), les autres = départ (v65).
const PRIM_SITUATIONS = ['actif' => 'En service', 'inactif' => 'Inactif', 'mute' => 'Muté', 'parti' => 'Parti', 'retraite' => 'Retraité'];

/** Paie primaire : « OR parti pendant ce mois ou après » (à ajouter après la condition statut actif, alias e). */
function prim_sql_depart_mois(?array $periode): string {
    return $periode && db_colonne_existe('enseignant', 'date_depart')
        ? " OR (e.statut_ens IN ('mute','parti','retraite') AND e.date_depart >= ?)" : '';
}
function prim_param_depart_mois(?array $periode): array {
    return prim_sql_depart_mois($periode) !== '' ? [sprintf('%04d-%02d-01', (int) $periode['annee'], (int) $periode['mois'])] : [];
}

/** Primaire : traces d'un membre du personnel (voir sec_traces_enseignant()) — [libellé => nombre]. */
function prim_traces_enseignant(int $matricule_ens): array {
    $sources = [
        'classes (piste française)' => "SELECT COUNT(*) FROM enseignat_classe WHERE matricule_ens=?",
        'classes (piste arabe)'     => "SELECT COUNT(*) FROM enseignat_classe_arabe WHERE matricule_ens=?",
        'historique d\'affectations' => "SELECT COUNT(*) FROM enseignat_classe_periode WHERE matricule_ens=?",
        'emploi du temps'           => "SELECT COUNT(*) FROM edt_service WHERE matricule_ens=?",
        'bulletins de paie'         => "SELECT COUNT(*) FROM bulletin_paie WHERE matricule_ens=?",
        'avances sur salaire'       => "SELECT COUNT(*) FROM avance_salaire WHERE matricule_ens=?",
        'contrats'                  => "SELECT COUNT(*) FROM contrat_enseignant WHERE matricule_ens=?",
        'congés'                    => "SELECT COUNT(*) FROM conge_enseignant WHERE matricule_ens=?",
    ];
    $traces = [];
    foreach ($sources as $lib => $sql) {
        try { $n = (int) db_val($sql, [$matricule_ens]); } catch (\Throwable $e) { $n = 0; }
        if ($n > 0) $traces[$lib] = $n;
    }
    return $traces;
}

function prim_periodes_dispo(): bool {
    return db_colonne_existe('enseignat_classe_periode', 'trim_debut');
}

/** Rang (1, 2, 3) d'un trimestre primaire dans son année. */
function prim_ordre_trimestre(int $id_trim): int {
    return max(1, (int) db_val("SELECT COUNT(*) FROM trimestre t2 JOIN trimestre t ON t.id_trim=? AND t2.id_annee=t.id_annee
                                WHERE t2.id_trim <= t.id_trim", [$id_trim]));
}

/** Rang du trimestre en cours : celui de la séquence active (etat = 1) de l'année active. */
function prim_ordre_trimestre_courant(): int {
    $t = db_val("SELECT s.id_trim FROM sequence s JOIN trimestre t ON t.id_trim=s.id_trim
                 JOIN annee_scolaire a ON a.val_annee=t.id_annee AND a.Etat_annee_scolaire=1 WHERE s.etat=1 LIMIT 1");
    return $t ? prim_ordre_trimestre((int) $t) : 1;
}

/** Titulaires d'une période : liste triée de matricules (0 = personne). */
function _prim_set_periode(string $piste, int $id_classe, string $va, string $cond, array $p): ?array {
    $t = db_val("SELECT trim_debut FROM enseignat_classe_periode WHERE piste=? AND IDClasses=? AND val_annee=? AND $cond",
                array_merge([$piste, $id_classe, $va], $p));
    if ($t === null) return null;
    $m = array_map('intval', array_column(db_all("SELECT matricule_ens FROM enseignat_classe_periode
                                                  WHERE piste=? AND IDClasses=? AND val_annee=? AND trim_debut=?",
                                                  [$piste, $id_classe, $va, $t]), 'matricule_ens'));
    sort($m);
    return $m;
}

/**
 * Enregistre l'onglet « Affectation des classes » : $coches = ['fr'|'ar' =>
 * [[matricule, IDClasses], …]] pour l'année $va. Une classe dont les
 * titulaires changent reçoit une nouvelle période à partir du trimestre
 * $trim_debut (1 = correction, sans historique) ; les autres restent intactes.
 * Retourne le nombre d'affectations enregistrées.
 */
function prim_enregistrer_affectations(string $va, array $coches, int $trim_debut): int {
    $trim_debut = max(1, $trim_debut);
    $total = 0;
    foreach (PRIM_PISTES as $piste => $table) {
        $nouv = [];
        foreach ($coches[$piste] ?? [] as [$mat, $idc]) { $nouv[(int) $idc][] = (int) $mat; $total++; }
        $anc = [];
        foreach (db_all("SELECT matricule_ens, IDClasses FROM $table WHERE val_annee=?", [$va]) as $r) $anc[(int) $r['IDClasses']][] = (int) $r['matricule_ens'];
        if (!prim_periodes_dispo()) {   // avant v65 : remplacement simple, comme auparavant
            db_exec("DELETE FROM $table WHERE val_annee=?", [$va]);
            foreach ($nouv as $idc => $mats) foreach ($mats as $m) db_exec("INSERT IGNORE INTO $table (matricule_ens, IDClasses, val_annee) VALUES (?,?,?)", [$m, $idc, $va]);
            continue;
        }
        foreach (array_unique(array_merge(array_keys($nouv), array_keys($anc))) as $idc) {
            $n = array_values(array_unique($nouv[$idc] ?? [])); sort($n);
            $a = array_values(array_unique($anc[$idc] ?? []));  sort($a);
            if ($n === $a) continue;
            $sans_hist = _prim_set_periode($piste, $idc, $va, '1=1', []) === null;
            if ($sans_hist && $a && $trim_debut > 1) {   // affectation antérieure sans historique : elle devient le T1
                foreach ($a as $m) db_exec("INSERT IGNORE INTO enseignat_classe_periode (piste, matricule_ens, IDClasses, val_annee, trim_debut) VALUES (?,?,?,?,1)", [$piste, $m, $idc, $va]);
            }
            db_exec("DELETE FROM enseignat_classe_periode WHERE piste=? AND IDClasses=? AND val_annee=? AND trim_debut>=?", [$piste, $idc, $va, $trim_debut]);
            $prec = _prim_set_periode($piste, $idc, $va, 'trim_debut < ? ORDER BY trim_debut DESC LIMIT 1', [$trim_debut]);
            $cible = $n ?: [0];
            if ($prec !== $cible && !($prec === null && !$n)) {
                foreach ($cible as $m) db_exec("INSERT INTO enseignat_classe_periode (piste, matricule_ens, IDClasses, val_annee, trim_debut) VALUES (?,?,?,?,?)", [$piste, $m, $idc, $va, $trim_debut]);
            }
            prim_synchroniser_affectations($va, $piste, $idc);
        }
    }
    return $total;
}

/**
 * Recalcule l'affectation en cours (enseignat_classe / _arabe) d'après
 * l'historique et le trimestre en cours : une classe d'une piste, ou toute
 * l'année active (changement de séquence / de trimestre).
 */
function prim_synchroniser_affectations(?string $va = null, ?string $piste = null, ?int $id_classe = null): void {
    if (!prim_periodes_dispo()) return;
    $va = $va ?? (string) db_val("SELECT val_annee FROM annee_scolaire WHERE Etat_annee_scolaire=1 LIMIT 1");
    if ($va === '') return;
    $ordre = prim_ordre_trimestre_courant();
    $cles = $id_classe !== null ? [['piste' => $piste, 'IDClasses' => $id_classe]]
          : db_all("SELECT DISTINCT piste, IDClasses FROM enseignat_classe_periode WHERE val_annee=?", [$va]);
    foreach ($cles as $k) {
        $table = PRIM_PISTES[$k['piste']] ?? null;
        if (!$table) continue;
        $set = _prim_set_periode($k['piste'], (int) $k['IDClasses'], $va, 'trim_debut <= ? ORDER BY trim_debut DESC LIMIT 1', [$ordre])
            ?? _prim_set_periode($k['piste'], (int) $k['IDClasses'], $va, '1=1 ORDER BY trim_debut LIMIT 1', []);
        if ($set === null) continue;
        $set = array_values(array_filter($set));
        $actuel = array_map('intval', array_column(db_all("SELECT matricule_ens FROM $table WHERE IDClasses=? AND val_annee=?", [$k['IDClasses'], $va]), 'matricule_ens'));
        sort($actuel);
        if ($actuel === $set) continue;
        db_exec("DELETE FROM $table WHERE IDClasses=? AND val_annee=?", [$k['IDClasses'], $va]);
        foreach ($set as $m) db_exec("INSERT IGNORE INTO $table (matricule_ens, IDClasses, val_annee) VALUES (?,?,?)", [$m, $k['IDClasses'], $va]);
    }
}

/** Titulaire (civilité, nom, prénom) d'une classe pour le bulletin du trimestre $id_trim. */
function prim_titulaire_trimestre(int $id_classe, string $va, int $id_trim, string $piste = 'fr'): ?array {
    $table = PRIM_PISTES[$piste] ?? 'enseignat_classe';
    if ($id_trim > 0 && prim_periodes_dispo()) {
        $set = _prim_set_periode($piste, $id_classe, $va, 'trim_debut <= ? ORDER BY trim_debut DESC LIMIT 1', [prim_ordre_trimestre($id_trim)]);
        if ($set !== null) {
            $m = array_values(array_filter($set));
            return $m ? db_one("SELECT civilite_ens, nom_ens, prenom_ens FROM enseignant WHERE matricule_ens=?", [$m[0]]) : null;
        }
    }
    return db_one("SELECT e.civilite_ens, e.nom_ens, e.prenom_ens FROM enseignant e JOIN $table d ON e.matricule_ens=d.matricule_ens
                   WHERE d.IDClasses=? AND d.val_annee=? LIMIT 1", [$id_classe, $va]);
}

/** Historique d'une année : ['fr'|'ar' => [IDClasses => [trim_debut => [noms]]]] pour les classes à ≥ 2 périodes. */
/**
 * Tableau de bord de l'enseignant (25/10/2026) : « Vous remplacez M. X en 2nde F3
 * (Mathématiques) à partir du 2e trimestre ». Remplacements des 45 derniers jours,
 * primaire (enseignat_classe_periode) et secondaire (dispenser_periode). HTML ou ''.
 */
function avis_remplacements_html(): string {
    $mat = function_exists('matricule_ens_courant') ? (int) matricule_ens_courant() : 0;
    if (!$mat) return '';
    $va = (string) (get_annee_active()['val_annee'] ?? '');
    $sec = function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire';
    try {
        if ($sec) {
            if (!sec_periodes_dispo()) return '';
            $rows = db_all("SELECT p.trim_debut, c.designation classe, TRIM(m.libelle) matiere,
                                   (SELECT TRIM(CONCAT(e.nom_ens,' ',COALESCE(e.prenom_ens,''))) FROM dispenser_periode q JOIN enseignant e ON e.matricule_ens=q.matricule_ens
                                     WHERE q.IDClasses=p.IDClasses AND q.id_mat=p.id_mat AND q.val_annee=p.val_annee AND q.trim_debut<p.trim_debut
                                     ORDER BY q.trim_debut DESC LIMIT 1) ancien
                            FROM dispenser_periode p JOIN classe c ON c.id=p.IDClasses JOIN matiere m ON m.id=p.id_mat
                            WHERE p.matricule_ens=? AND p.val_annee=? AND p.trim_debut>1 AND p.cree_le >= NOW() - INTERVAL 45 DAY", [$mat, $va]);
        } else {
            if (!prim_periodes_dispo()) return '';
            $rows = db_all("SELECT p.trim_debut, c.DesignationClasses classe, IF(p.piste='ar','cours arabes','cours français') matiere,
                                   (SELECT TRIM(CONCAT(e.nom_ens,' ',COALESCE(e.prenom_ens,''))) FROM enseignat_classe_periode q JOIN enseignant e ON e.matricule_ens=q.matricule_ens
                                     WHERE q.piste=p.piste AND q.IDClasses=p.IDClasses AND q.val_annee=p.val_annee AND q.trim_debut<p.trim_debut AND q.matricule_ens<>p.matricule_ens
                                     ORDER BY q.trim_debut DESC LIMIT 1) ancien
                            FROM enseignat_classe_periode p JOIN classe c ON c.IDClasses=p.IDClasses
                            WHERE p.matricule_ens=? AND p.val_annee=? AND p.trim_debut>1 AND p.cree_le >= NOW() - INTERVAL 45 DAY", [$mat, $va]);
        }
    } catch (\Throwable $e) { return ''; }
    $rows = array_filter($rows, fn($r) => $r['ancien']);
    if (!$rows) return '';
    $ordinal = fn(int $t) => $t === 1 ? '1er' : $t . 'e';
    $li = array_map(fn($r) => '<li>Vous remplacez <b>' . h($r['ancien']) . '</b> en <b>' . h($r['classe']) . '</b> (' . h($r['matiere']) . ') à partir du '
                              . $ordinal((int) $r['trim_debut']) . ' trimestre : les notes et le bulletin de ce trimestre sont désormais à votre nom.</li>', $rows);
    return '<div class="alert alert-info d-flex gap-2 py-2 small"><i class="bi bi-arrow-left-right fs-5"></i><div><b>Nouvelle affectation</b><ul class="mb-0 ps-3">'
         . implode('', $li) . '</ul></div></div>';
}

/**
 * Vérification avant les bulletins (secondaire, 25/10/2026) : pour une classe et un
 * trimestre, matières où des élèves n'ont aucune note, avec l'enseignant du
 * trimestre (signalé s'il est parti). $mode : 'seq' (technique, notes par
 * séquence) ou 'comp' (général, notes par compétence). HTML ou ''.
 */
function sec_controle_notes_html(int $id_classe, int $id_trim, string $mode): string {
    if (!$id_classe || !$id_trim) return '';
    try {
        $t = db_one("SELECT t.id_annee, t.ordre, t.libelle, a.libelle annee FROM trimestre t JOIN annee_scolaire a ON a.id=t.id_annee WHERE t.id=?", [$id_trim]);
        if (!$t) return '';
        $cl = db_one("SELECT code_niveau FROM classe WHERE id=?", [$id_classe]);
        $nb = (int) db_val("SELECT COUNT(*) FROM inscription WHERE id_classe=? AND id_annee=?", [$id_classe, $t['id_annee']]);
        if (!$nb) return '';
        $filtre = $mode === 'comp'
            ? "n.id_competence IN (SELECT cp.id FROM competence cp WHERE cp.id_trim=? AND cp.id_matiere=d.id_mat AND cp.code_niveau=?" . sec_comp_actif_sql('cp') . ")"
            : "n.id_seq IN (SELECT s.id FROM sequence s WHERE s.id_trim=?)";
        $pf = $mode === 'comp' ? [$id_trim, (string) ($cl['code_niveau'] ?? '')] : [$id_trim];
        $ens = sec_sql_enseignant_trimestre((string) $t['annee'], (int) $t['ordre']);
        $rows = db_all("SELECT TRIM(m.libelle) matiere,
                               (SELECT COUNT(DISTINCT n.id_eleve) FROM note n JOIN inscription i ON i.id_eleve=n.id_eleve AND i.id_classe=d.IDClasses AND i.id_annee=?
                                 WHERE n.id_matiere=d.id_mat AND n.valeur IS NOT NULL AND $filtre) notes,
                               e.nom_ens, e.prenom_ens, " . (db_colonne_existe('enseignant', 'statut_ens') ? 'e.statut_ens' : "'actif'") . " statut
                        FROM discipline d JOIN matiere m ON m.id=d.id_mat AND m.actif=1
                        LEFT JOIN dispenser disp ON disp.IDClasses=d.IDClasses AND disp.id_mat=d.id_mat AND disp.val_annee=?
                        LEFT JOIN enseignant e ON e.matricule_ens=$ens
                        WHERE d.IDClasses=? ORDER BY d.ordre" . sec_ordre_num() . ", m.libelle",
                       array_merge([$t['id_annee']], $pf, [(string) $t['annee'], $id_classe]));
    } catch (\Throwable $e) { return ''; }
    $manque = array_filter($rows, fn($r) => (int) $r['notes'] < $nb);
    if (!$manque) return '<div class="alert alert-success py-2 small"><i class="bi bi-check2-circle me-1"></i>Avant impression : toutes les matières ont des notes pour les ' . $nb . ' élèves (' . h($t['libelle']) . ').</div>';
    $li = '';
    foreach ($manque as $r) {
        $nom = trim(($r['nom_ens'] ?? '') . ' ' . ($r['prenom_ens'] ?? ''));
        $li .= '<tr><td>' . h($r['matiere']) . '</td><td class="text-end">' . (int) $r['notes'] . ' / ' . $nb . '</td><td>'
             . ($nom !== '' ? h($nom) . (($r['statut'] ?? 'actif') !== 'actif' ? ' <span class="badge bg-secondary">' . h(SEC_SITUATIONS[$r['statut']] ?? $r['statut']) . '</span>' : '') : '<span class="text-danger">aucun enseignant</span>')
             . '</td></tr>';
    }
    return '<details class="alert alert-warning py-2 small mb-3"' . (count($manque) <= 3 ? ' open' : '') . '><summary><i class="bi bi-exclamation-triangle me-1"></i><b>Avant impression : '
         . count($manque) . ' matière(s) sans note pour une partie des élèves</b> (' . h($t['libelle']) . ', ' . $nb . ' élèves)</summary>'
         . '<table class="table table-sm mb-0 mt-2" style="background:transparent"><thead><tr><th>Matière</th><th class="text-end">Élèves notés</th><th>Enseignant du trimestre</th></tr></thead><tbody>'
         . $li . '</tbody></table><div class="mt-1 text-muted">Une matière optionnelle (langue vivante, série) peut ne concerner qu\'une partie de la classe.</div></details>';
}

function prim_historique_affectations(string $va): array {
    if (!prim_periodes_dispo()) return [];
    $h = [];
    foreach (db_all("SELECT p.piste, p.IDClasses, p.trim_debut, p.matricule_ens, TRIM(CONCAT(COALESCE(e.nom_ens,''),' ',COALESCE(e.prenom_ens,''))) AS nom
                     FROM enseignat_classe_periode p LEFT JOIN enseignant e ON e.matricule_ens=p.matricule_ens
                     WHERE p.val_annee=? ORDER BY p.piste, p.IDClasses, p.trim_debut, e.nom_ens", [$va]) as $r) {
        $h[$r['piste']][(int) $r['IDClasses']][(int) $r['trim_debut']][] = (int) $r['matricule_ens'] ? ($r['nom'] ?: '?') : 'personne';
    }
    foreach ($h as $p => $cl) $h[$p] = array_filter($cl, fn($t) => count($t) > 1);
    return $h;
}

// Idem pour la séquence active — get_sequence_active() (fonctions.php) fait
// une requête GLOBALE (WHERE sequence.active=1, jamais filtrée par année) :
// il ne doit donc jamais y avoir plus d'une séquence active à la fois dans
// toute la base, sous peine de résultat ambigu (LIMIT 1 sans ORDER BY sur
// plusieurs lignes actives = ligne arbitraire, potentiellement celle d'une
// année qui n'est plus active).
function activer_sequence(int $id_sequence): void {
    db_exec("UPDATE sequence SET active=0");
    db_exec("UPDATE sequence SET active=1 WHERE id=?", [$id_sequence]);
    sec_synchroniser_affectations();   // passage à une séquence d'un autre trimestre
}

// Retire l'état « actif » des trimestres et séquences d'une année désactivée
// ($id_annee), ou de toutes les années sauf $sauf_annee (bascule d'année) —
// secondaire. Les requêtes globales « active=1 » ne voient ainsi jamais une
// période d'une année qui n'est plus active (23/10/2026).
function desactiver_periodes_annee(?int $id_annee, ?int $sauf_annee = null): void {
    [$cond, $p] = $id_annee !== null ? ['t.id_annee = ?', [$id_annee]] : ['t.id_annee <> ?', [(int) $sauf_annee]];
    db_exec("UPDATE sequence s JOIN trimestre t ON t.id = s.id_trim SET s.active = 0 WHERE s.active = 1 AND $cond", $p);
    db_exec("UPDATE trimestre t SET t.active = 0 WHERE t.active = 1 AND $cond", $p);
}

// École secondaire uniquement (schema_ref_ecole_secondaire.sql) : le
// trimestre actif de l'année active, utilisé par le module Matières (onglet
// « Compétences par trimestre », porté de LAM_ABZ). Sans repli, une école
// neuve n'a aucun trimestre (table `trimestre` jamais provisionnée par
// charger_schema_ecole()) -> onglet vide et inutilisable, comme le bug
// constaté le 15/09/2026 sur get_annee_active() sans année scolaire : même
// auto-amorçage à l'usage plutôt qu'un écran dédié (hors scope de cette
// étape). Nom volontairement distinct de sequences_trimestre_actif() (même
// fichier, système du PRIMAIRE) — deux systèmes non interchangeables.
// ==== trimestre_titre ====
/** Titre court d'un trimestre pour les documents : « 1er TRIMESTRE »,
 *  « 2e TRIMESTRE »… (« 1st TERM » en anglais), d'après son ordre dans
 *  l'année — jamais « TRIMESTRE : TRIMESTRE 1 ». */
function trimestre_titre(array $trim): string {
    $o = (int) ($trim['ordre'] ?? 0);
    if ($o < 1) return strtoupper((string) ($trim['libelle'] ?? ''));
    $en = [1 => '1st', 2 => '2nd', 3 => '3rd'][$o] ?? $o . 'th';
    return bt(($o === 1 ? '1er' : $o . 'e') . ' TRIMESTRE', $en . ' TERM');
}

// ==== sec_comp_actif_sql ====
/** Filtre SQL « compétence active » (migration secondaire v44) :
 *  " AND c.actif=1" — vide tant que la colonne n'existe pas (école pas
 *  encore migrée : toutes les compétences restent prises). Une compétence
 *  désactivée n'apparaît ni à la saisie, ni sur les bulletins, relevés et
 *  fiches, et ne compte dans aucune moyenne ; ses notes sont conservées. */
function sec_comp_actif_sql(string $alias = ''): string {
    if (!db_colonne_existe('competence', 'actif')) return '';
    return ' AND ' . ($alias !== '' ? $alias . '.' : '') . 'actif=1';
}

function get_trimestre_actif(): array {
    $annee = get_annee_active();
    if (empty($annee['id'])) return [];
    $id_annee = (int) $annee['id'];
    provisionner_trimestres_annee($id_annee);

    $t = db_one(
        "SELECT t.*, a.libelle AS annee_lib FROM trimestre t
         JOIN annee_scolaire a ON a.id=t.id_annee
         WHERE t.id_annee=? AND t.active=1 LIMIT 1",
        [$id_annee]
    );
    if (!$t) {
        // Les trimestres existent déjà (provisionnés ici ou dès la création
        // de l'année — annee_creer) mais aucun n'est actif pour CETTE
        // année (ex. année tout juste activée) — bascule vers le 1er par
        // ordre. activer_trimestre() nettoie aussi l'actif d'une AUTRE
        // année au passage (voir sa docstring).
        $premier_id = db_val("SELECT id FROM trimestre WHERE id_annee=? ORDER BY ordre LIMIT 1", [$id_annee]);
        if ($premier_id) {
            activer_trimestre((int) $premier_id);
            $t = db_one(
                "SELECT t.*, a.libelle AS annee_lib FROM trimestre t
                 JOIN annee_scolaire a ON a.id=t.id_annee
                 WHERE t.id=?",
                [$premier_id]
            );
        }
    }

    // Même bascule pour la séquence active — voir activer_sequence().
    $seq_active_ok = db_val(
        "SELECT COUNT(*) FROM sequence s JOIN trimestre tr ON tr.id=s.id_trim WHERE tr.id_annee=? AND s.active=1",
        [$id_annee]
    );
    if (!$seq_active_ok) {
        $premiere_seq_id = db_val(
            "SELECT s.id FROM sequence s JOIN trimestre tr ON tr.id=s.id_trim
             WHERE tr.id_annee=? ORDER BY tr.ordre, s.ordre LIMIT 1",
            [$id_annee]
        );
        if ($premiere_seq_id) activer_sequence((int) $premiere_seq_id);
    }

    return $t ?: [];
}

// Désactive toute séquence dont la date de fin est passée, puis active
// celle couvrant aujourd'hui s'il n'y en a plus aucune d'active — porté de
// LAM_ABZ/fonctions.php. No-op tant que date_debut/date_fin ne sont pas
// renseignées (pas encore d'écran Paramètres secondaire pour ça) : la
// séquence choisie par le bootstrap de get_trimestre_actif() reste active.
function auto_activer_sequences(): void {
    db_exec("UPDATE sequence SET active=0 WHERE date_fin IS NOT NULL AND date_fin < CURDATE()");
    // Année désactivée avant le 23/10/2026 : sa séquence pouvait rester active.
    db_exec("UPDATE sequence s JOIN trimestre t ON t.id = s.id_trim
             JOIN annee_scolaire an ON an.id = t.id_annee AND an.active = 0
             SET s.active = 0 WHERE s.active = 1");
    $nb_active = (int) db_val("SELECT COUNT(*) FROM sequence WHERE active=1");
    if ($nb_active === 0) {
        // Seulement une séquence de l'année ACTIVE : jamais réactiver celle
        // d'une année désactivée dont les dates couvriraient aujourd'hui.
        $a = db_one(
            "SELECT s.id FROM sequence s
             JOIN trimestre t ON t.id = s.id_trim
             JOIN annee_scolaire an ON an.id = t.id_annee AND an.active = 1
             WHERE s.date_debut IS NOT NULL AND s.date_fin IS NOT NULL
               AND s.date_debut <= CURDATE() AND s.date_fin >= CURDATE()
             ORDER BY s.date_debut DESC LIMIT 1"
        );
        if ($a) {
            db_exec("UPDATE sequence SET active=1 WHERE id=?", [$a['id']]);
            sec_synchroniser_affectations();   // nouvelle séquence, peut-être d'un autre trimestre
        }
    }
}

// ── Cote/appréciation sur 20 (secondaire, système APC de LAM_ABZ) ──────
// Portées telles quelles depuis LAM_ABZ/fonctions.php — utilisées par
// secondaire/general/pages/notes/ (saisie par classe/élève).
function appreciation($note): array {
    $n = ($note === null || $note === '') ? -1 : (float) $note;
    if ($n < 0)  return ['COTE' => '',   'APPR1_FR' => '',                          'APPR2_FR' => '',    'APPR1_EN' => '',                             'APPR2_EN' => ''];
    if ($n < 10) return ['COTE' => 'D',  'APPR1_FR' => 'Compétences non acquises',  'APPR2_FR' => 'CNA', 'APPR1_EN' => 'Competences Not Acquired',      'APPR2_EN' => 'CNA'];
    if ($n < 12) return ['COTE' => 'C',  'APPR1_FR' => 'Compétences moy. acquises', 'APPR2_FR' => 'CMA', 'APPR1_EN' => 'Competences Avg Acquired',      'APPR2_EN' => 'CAA'];
    if ($n < 14) return ['COTE' => 'C+', 'APPR1_FR' => 'Compétences acquises',      'APPR2_FR' => 'CA',  'APPR1_EN' => 'Competences Acquired',          'APPR2_EN' => 'CA'];
    if ($n < 15) return ['COTE' => 'B',  'APPR1_FR' => 'Compétences bien acquises', 'APPR2_FR' => 'CBA', 'APPR1_EN' => 'Competences Well Acquired',     'APPR2_EN' => 'CWA'];
    if ($n < 16) return ['COTE' => 'B+', 'APPR1_FR' => 'Compétences bien acquises', 'APPR2_FR' => 'CBA', 'APPR1_EN' => 'Competences Well Acquired',     'APPR2_EN' => 'CWA'];
    if ($n < 18) return ['COTE' => 'A',  'APPR1_FR' => 'Compétences TB acquises',   'APPR2_FR' => 'CTBA','APPR1_EN' => 'Competences Very Well Acquired','APPR2_EN' => 'CVWA'];
    return            ['COTE' => 'A+', 'APPR1_FR' => 'Compétences TB acquises',   'APPR2_FR' => 'CTBA','APPR1_EN' => 'Competences Very Well Acquired','APPR2_EN' => 'CVWA'];
}

/**
 * Appréciation APC d'une MOYENNE (10/11/2026) : cote d'appreciation()
 * (mêmes seuils que les lignes de matières) + formule APC « Compétences …
 * acquises » (la moyenne générale est la moyenne des compétences évaluées).
 * Partagée par les bulletins trimestriel et annuel du général.
 */
function appreciation_moyenne_apc(float $moy): ?array {
    $cote = appreciation($moy)['COTE'] ?? '';
    $lib = [
        'D'  => ['Compétences non acquises',         'Competences not acquired',         'CNA',  'CNA'],
        'C'  => ['Compétences moyennement acquises', 'Competences averagely acquired',   'CMA',  'CAA'],
        'C+' => ['Compétences acquises',             'Competences acquired',             'CA',   'CA'],
        'B'  => ['Compétences bien acquises',        'Competences well acquired',        'CBA',  'CWA'],
        'B+' => ['Compétences bien acquises',        'Competences well acquired',        'CBA',  'CWA'],
        'A'  => ['Compétences très bien acquises',   'Competences very well acquired',   'CTBA', 'CVWA'],
        'A+' => ['Compétences très bien acquises',   'Competences very well acquired',   'CTBA', 'CVWA'],
    ][$cote] ?? null;
    return $lib ? ['cote' => $cote, 'fr' => $lib[0], 'en' => $lib[1], 'abr_fr' => $lib[2], 'abr_en' => $lib[3]] : null;
}

/**
 * Mention d'une matière sur 2 lignes (colonne MENTIONS du bulletin annuel
 * APC, 10/11/2026) — même échelle que le trimestriel (appreciation()) au
 * lieu de l'ancienne échelle à 4 niveaux (≥14 / ≥12 / ≥10). Libellés courts
 * pour tenir en 2 lignes dans une colonne de 20 mm.
 */
function apc_mention_matiere_2l(float $a): string {
    $cote = appreciation($a)['COTE'] ?? '';
    $en = function_exists('bulletin_en') && bulletin_en();
    $l2 = [
        'D'  => ['non acquises',  'not acquired'],
        'C'  => ['moy. acquises', 'avg. acquired'],
        'C+' => ['acquises',      'acquired'],
        'B'  => ['bien acquises', 'well acquired'],
        'B+' => ['bien acquises', 'well acquired'],
        'A'  => ['TB acquises',   'very well acquired'],
        'A+' => ['TB acquises',   'very well acquired'],
    ][$cote] ?? null;
    if (!$l2) return '';
    return ($en ? 'Competences' : 'Compétences') . "\n" . $l2[$en ? 1 : 0];
}

/**
 * Case COTE d'un bulletin (annuel) : la cote APC en grand, et sous elle, dans
 * la MÊME case (sans l'agrandir), « Compétences … acquises » — réduit pour
 * tenir, sinon abrégé (CBA…). $u : conversion du texte pour FPDF.
 */
function apc_case_cote(FPDF $pdf, float $x, float $y, float $w, float $h, ?float $moy, callable $u): void {
    $pdf->SetXY($x, $y);
    $pdf->Cell($w, $h, '', 1, 0, 'C');
    $a = $moy !== null ? appreciation_moyenne_apc($moy) : null;
    if (!$a) {
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->SetXY($x, $y);
        $pdf->Cell($w, $h, '-', 0, 0, 'C');
        return;
    }
    $hex = ltrim(appr_color($a['cote']), '#');
    $pdf->SetTextColor(hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)));
    $en  = function_exists('bulletin_en') && bulletin_en();
    $h1  = $h * 0.58; $h2 = $h - $h1;
    $pdf->SetFont('Arial', 'B', min(12, $h1 / 0.3528 * 0.9));
    $pdf->SetXY($x, $y + 0.2);
    $pdf->Cell($w, $h1, $u($a['cote']), 0, 0, 'C');
    $lib = $en ? $a['en'] : $a['fr'];
    $dispo = $w - 2;
    $t = min(7, $h2 / 0.3528 * 0.9);
    $pdf->SetFont('Arial', 'B', $t);
    while ($t > 5 && $pdf->GetStringWidth($u($lib)) > $dispo) { $t -= 0.25; $pdf->SetFont('Arial', 'B', $t); }
    if ($pdf->GetStringWidth($u($lib)) > $dispo) $lib = $en ? $a['abr_en'] : $a['abr_fr'];
    $pdf->SetXY($x, $y + $h1 - 0.3);
    $pdf->Cell($w, $h2, $u($lib), 0, 0, 'C');
    $pdf->SetTextColor(0, 0, 0);
}

/**
 * Date sous les observations du chef d'établissement sur les bulletins du
 * général (10/11/2026) : date du jour, ou pointillés à compléter à la main
 * quand l'impression est lancée avec &date=vide (option « Date » des pages
 * Bulletins, APC et Matières).
 */
function bulletin_date_obs(): string {
    return (($_GET['date'] ?? '') === 'vide') ? '....................' : date('d-m-Y') . '.';
}

function appr_color(string $cote): string {
    if ($cote === 'A+' || $cote === 'A') return '#15803d';
    if ($cote === 'B+' || $cote === 'B') return '#1d4ed8';
    if ($cote === 'C+')                   return '#ca8a04';
    if ($cote === 'C')                    return '#d97706';
    if ($cote === 'D')                    return '#dc2626';
    return '#374151';
}

function appr_badge(array $a): string {
    if ($a['COTE'] === '') return '';
    $col = appr_color($a['COTE']);
    return '<span style="color:' . $col . ';font-weight:700">' . h($a['COTE']) . '</span>'
         . ' <span style="color:#374151">' . h($a['APPR1_FR']) . '</span>'
         . ' <span style="color:#9ca3af;font-size:.7rem">(' . h($a['APPR2_FR']) . ')</span>';
}

// ── Passage en classe supérieure automatique (migration_v36) ───────────
// Appelée depuis primaire/pages/parametres/index.php (onglet=annees, actions
// annee_creer ET annee_activer — l'utilisateur a dit « après avoir créé OU
// activé », les deux déclenchent). Lit `decision_conseil_annuel` de l'année
// qui vient de se terminer (source unique de vérité, voir migration_v36.sql
// et resultat_annuel_valider_classe() dans primaire/pages/resultat_annuel/commun.php
// qui la matérialise pour les décisions automatiques moyenne>=10) et
// inscrit chaque élève dans $nouvelle_annee : Admis -> next_classe avec
// Statut_elv='Non' (pas redoublant) ; Redoublement -> SA MÊME classe avec
// Statut_elv='Oui' (redoublant, mêmes valeurs que le select "Statut
// scolaire" de primaire/pages/eleves/form.php). Exclu/Abandon/Admis sans
// classe_suivante configurée : jamais réinscrits automatiquement, décision
// humaine requise (le secrétariat les inscrira à la main si besoin).
// Idempotent : un élève déjà inscrit (n'importe quelle classe) pour
// $nouvelle_annee n'est jamais retouché — sûr à rappeler plusieurs fois
// (création ET activation de la même année) ou après une inscription
// manuelle déjà faite par le secrétariat.
function appliquer_promotions_annee(string $annee_precedente, string $nouvelle_annee): array {
    if ($annee_precedente === '' || $nouvelle_annee === '' || $annee_precedente === $nouvelle_annee) {
        return ['inscrits' => 0, 'ignores' => 0];
    }
    $decisions = db_all(
        "SELECT dc.id_eleve, dc.decision, dc.next_classe, dc.classe AS classe_origine
         FROM decision_conseil_annuel dc
         JOIN eleve e ON e.id_eleve = dc.id_eleve AND e.statut = 'actif'
         WHERE dc.val_annee = ?",
        [$annee_precedente]
    );

    $nb_inscrits = 0; $nb_ignores = 0;
    foreach ($decisions as $d) {
        $eid = (int) $d['id_eleve'];

        $deja = (int) db_val("SELECT COUNT(*) FROM inscrire WHERE id_eleve=? AND val_annee=?", [$eid, $nouvelle_annee]);
        if ($deja > 0) { $nb_ignores++; continue; }

        if ($d['decision'] === 'Admis' && !empty($d['next_classe'])) {
            $classe_dest = (int) $d['next_classe'];
            $statut = 'Non';
        } elseif ($d['decision'] === 'Redoublement') {
            $classe_dest = (int) $d['classe_origine'];
            $statut = 'Oui';
        } else {
            // Admis sans classe suivante connue, Exclu, Abandon : jamais
            // réinscrit automatiquement.
            $nb_ignores++;
            continue;
        }
        db_exec(
            "INSERT INTO inscrire (id_eleve, IDClasses, val_annee, Date_Inscrire, Statut_elv) VALUES (?, ?, ?, CURDATE(), ?)",
            [$eid, $classe_dest, $nouvelle_annee, $statut]
        );
        journaliser_mouvement_classe($eid, $nouvelle_annee, null, $classe_dest, 'inscription');
        $nb_inscrits++;
    }
    return ['inscrits' => $nb_inscrits, 'ignores' => $nb_ignores];
}

// ── Configuration pédagogique (barème par compétence) — report automatique
//    vers une nouvelle année ─────────────────────────────────────────────
// `discipline` (barème orale/écrite/pratique/savoir_etre + actif, par classe
// + compétence + ANNÉE) devait jusqu'ici être ressaisi intégralement à
// chaque nouvelle année scolaire (primaire/pages/competences/liste.php écrit toujours
// avec `annee_scol = année active`) — demande explicite du 18/08/2026 :
// « la configuration de compétence ne devrait pas se faire par année, une
// fois configurée elle doit s'appliquer à toutes les années ». Plutôt que de
// retirer la dimension année du schéma (utile si l'établissement fait un
// jour évoluer un barème d'une année sur l'autre — cas réel possible, jamais
// empêché), cette fonction REPORTE automatiquement la configuration de
// l'année précédente vers la nouvelle dès sa création/activation — même
// principe et mêmes points d'appel que appliquer_promotions_annee()
// ci-dessus. Idempotente et non destructive : seules les lignes (classe,
// compétence) qui n'existent PAS ENCORE pour $nouvelle_annee sont copiées —
// une compétence déjà reconfigurée à la main pour la nouvelle année n'est
// jamais écrasée.
function reporter_bareme_annee(string $annee_precedente, string $nouvelle_annee): int {
    if ($annee_precedente === '' || $nouvelle_annee === '' || $annee_precedente === $nouvelle_annee) {
        return 0;
    }
    $rows = db_all(
        "SELECT d.* FROM discipline d
         WHERE d.annee_scol = ?
           AND NOT EXISTS (
               SELECT 1 FROM discipline d2
               WHERE d2.IDClasses = d.IDClasses AND d2.id_comp = d.id_comp AND d2.annee_scol = ?
           )",
        [$annee_precedente, $nouvelle_annee]
    );
    foreach ($rows as $r) {
        db_exec(
            "INSERT INTO discipline (IDClasses, id_comp, annee_scol, orale, ecrite, pratique, savoir_etre, total_points, actif)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [(int) $r['IDClasses'], (int) $r['id_comp'], $nouvelle_annee, $r['orale'], $r['ecrite'], $r['pratique'], $r['savoir_etre'], $r['total_points'], (int) $r['actif']]
        );
    }
    return count($rows);
}

// ── Barème de référence (gabarit APC standard livré avec l'application) ──
// `bareme_reference` (code_niveau, id_comp, points…) est chargée par
// bd/assoc/seed_ref_ecole.sql à la création / au vidage d'une école. Elle
// sert de GABARIT DE DÉPART : quand une classe est créée, ou quand la
// première année scolaire d'une école neuve est ouverte, on en dérive les
// lignes `discipline` (barème de travail, par classe et par année) qui
// n'existent pas encore. Jamais destructif — un barème déjà saisi n'est
// pas touché. No-op si `bareme_reference` est absente (ancienne install).
function bareme_reference_dispo(): bool {
    static $ok = null;
    if ($ok === null) {
        $ok = (bool) db_val(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = 'bareme_reference'"
        );
    }
    return $ok;
}

// Crée les lignes `discipline` manquantes pour $val_annee à partir de
// `bareme_reference`, éventuellement limité à certaines classes.
// Retourne le nombre de lignes créées.
function appliquer_bareme_reference(string $val_annee, ?array $ids_classes = null): int {
    if ($val_annee === '' || !bareme_reference_dispo()) return 0;

    $filtre = '';
    if ($ids_classes !== null) {
        $ids = array_filter(array_map('intval', $ids_classes));
        if (!$ids) return 0;
        $filtre = ' AND c.IDClasses IN (' . implode(',', $ids) . ')';
    }
    return db_exec(
        "INSERT INTO discipline (IDClasses, id_comp, annee_scol, orale, ecrite, pratique, savoir_etre, total_points, actif)
         SELECT c.IDClasses, b.id_comp, ?, b.orale, b.ecrite, b.pratique, b.savoir_etre, b.total_points, b.actif
         FROM bareme_reference b
         JOIN classe c ON c.Niveau = b.code_niveau
         WHERE NOT EXISTS (
             SELECT 1 FROM discipline d
             WHERE d.IDClasses = c.IDClasses AND d.id_comp = b.id_comp AND d.annee_scol = ?
         )" . $filtre,
        [$val_annee, $val_annee]
    );
}

// ── Section (Fr/An) d'une classe ou d'un niveau — bascule d'affichage ───
// Un niveau anglophone (niveau.Section='An') n'affecte QUE l'affichage des
// libellés de compétences/groupes (le jeu langue='An', simple jumeau
// bilingue de code_comp/ordre_affichage — voir primaire/notes_apc.php) : la saisie
// et le calcul restent TOUJOURS sur le jeu langue='Fr' (competences_classe(),
// discipline, composer_sequence). Point d'entrée UNIQUE pour cette bascule
// — plusieurs endroits du code (saisie de notes, relevés, barème par
// niveau, bulletins) la réimplémentaient chacun séparément avant le
// 26/08/2026, avec le risque qu'un endroit oublie la bascule et affiche du
// français pour une classe/un niveau anglophone (plusieurs cas trouvés et
// corrigés ce jour-là) — centralisé ici pour que les prochains endroits
// n'aient plus à la redéfinir. bulletin_trimestriel.php/bulletin_annuel.php
// gardent leur propre cache local historique (déjà correct, non touché
// pour ne pas risquer une régression sur du code qui fonctionne).
function section_niveau(string $code_niveau): string {
    static $cache = [];
    if (!array_key_exists($code_niveau, $cache)) {
        $cache[$code_niveau] = (string) (db_val("SELECT Section FROM niveau WHERE LibelleNiveau=?", [$code_niveau]) ?: 'Fr');
    }
    return $cache[$code_niveau];
}
function section_classe(int $id_classe): string {
    static $cache = [];
    if (!array_key_exists($id_classe, $cache)) {
        $cache[$id_classe] = (string) (db_val(
            "SELECT n.Section FROM classe c JOIN niveau n ON n.LibelleNiveau = c.Niveau WHERE c.IDClasses=?",
            [$id_classe]
        ) ?: 'Fr');
    }
    return $cache[$id_classe];
}
// Libellé à afficher pour une ligne competences_classe()/bareme_par_niveau()
// (nom_comp_en si section anglophone et libellé EN disponible, sinon repli
// sur le français — un jumeau EN manquant ne doit jamais produire un blanc).
function libelle_comp_affiche(array $c, string $section): string {
    return ($section === 'An' && !empty($c['nom_comp_en'])) ? $c['nom_comp_en'] : $c['nom_comp'];
}
function libelle_groupe_comp_affiche(array $c, string $section): string {
    if ($section !== 'An') return $c['libelle_groupe_comp'];
    return !empty($c['libelle_groupe_comp_en']) ? $c['libelle_groupe_comp_en'] : $c['libelle_groupe_comp'];
}

// ── Visibilité pédagogique (compétences / groupes) par niveau ───
// Ajouté avec primaire/pages/competences/liste.php (onglet Barème par niveau) : une
// compétence peut être désactivée pour un niveau donné (`discipline.actif`,
// répliqué sur toutes les classes du niveau comme le reste du barème), et
// dans ce cas elle ne doit plus apparaître nulle part — saisie de notes,
// bulletins, statistiques (modules futurs, pas encore construits). Ces deux
// fonctions centralisent la règle pour que ces futurs modules l'appliquent
// tous de la même façon plutôt que de la réécrire à chaque endroit.
//
// Un niveau non encore configuré dans `discipline`/`groupe_competence_niveau`
// est traité comme "tout actif" (comportement par défaut, rétrocompatible
// avec les données existantes avant l'ajout de ces indicateurs).

function competence_est_active(int $id_comp, string $code_niveau, string $val_annee): bool {
    $ligne = db_one(
        "SELECT d.actif FROM discipline d
         JOIN classe c ON c.IDClasses = d.IDClasses
         WHERE d.id_comp = ? AND c.Niveau = ? AND d.annee_scol = ?
         LIMIT 1",
        [$id_comp, $code_niveau, $val_annee]
    );
    return $ligne === null ? true : (bool) $ligne['actif'];
}

function groupe_competence_est_visible(int $id_groupe_comp, string $code_niveau, string $val_annee): bool {
    // 1) Bascule manuelle (onglet « Groupes par niveau ») : si le groupe est
    //    explicitement associé mais désactivé pour ce niveau, invisible net.
    //    Depuis le 21/08/2026, l'écran d'admin n'écrit plus jamais actif=0
    //    (une seule case « Assigné » : cochée -> actif=1, décochée -> ligne
    //    supprimée — l'ancienne distinction associé/actif n'apportait rien
    //    en pratique, voir primaire/pages/competences/liste.php) ; cette branche reste
    //    en place pour rester correcte sur d'éventuelles lignes actif=0
    //    encore présentes en base d'avant ce changement.
    $assoc = db_one(
        "SELECT actif FROM groupe_competence_niveau WHERE code_niveau=? AND id_groupe_comp=?",
        [$code_niveau, $id_groupe_comp]
    );
    if ($assoc !== null && !$assoc['actif']) return false;

    // 2) Règle automatique : si le groupe a au moins une compétence et
    //    qu'elles sont TOUTES désactivées pour ce niveau, le groupe se
    //    masque de lui-même (pas d'écriture en base, recalculé à la lecture).
    $competences = db_all("SELECT id_comp FROM competence WHERE id_groupe_comp=?", [$id_groupe_comp]);
    if (!$competences) return true;
    foreach ($competences as $c) {
        if (competence_est_active((int) $c['id_comp'], $code_niveau, $val_annee)) return true;
    }
    return false;
}

// ── Barème complet d'un niveau, groupé par groupe de compétences assigné ──
// Extrait le 21/08/2026 de primaire/pages/competences/liste.php (onglet Barème) pour
// être réutilisé tel quel par les exports PDF/Excel (primaire/pdf/bareme_niveau.php,
// primaire/pages/competences/excel_bareme.php) sans dupliquer la logique en 3
// endroits. Seuls les groupes ASSIGNÉS au niveau (onglet « Groupes par
// niveau », voir migration_v44) apparaissent — 'assigne' vaut false si aucun
// groupe n'est assigné, auquel cas 'groupes' reste vide (appelant : inviter
// à assigner d'abord, jamais rien inventer/afficher par défaut).
// $id_classe_valeurs : classe dont les valeurs `discipline` sont lues (par
// défaut la plus ancienne classe du niveau) — permet à primaire/pages/competences/
// liste.php de prévisualiser "copier le barème d'un autre niveau" (les
// groupes restent ceux du niveau CIBLE, seules les valeurs viennent d'une
// autre classe) sans dupliquer cette fonction pour ce seul besoin.
function bareme_par_niveau(string $code_niveau, string $val_annee, ?int $id_classe_valeurs = null): array {
    $resultat = ['classes' => [], 'groupes' => [], 'divergent' => false, 'assigne' => false];

    // « Groupes par niveau » (primaire/pages/competences/liste.php) filtre les groupes
    // proposés par SECTION du niveau : un niveau anglophone n'y assigne QUE
    // des groupes langue='An' (jamais les 'Fr'). Mais seul le côté langue=
    // 'Fr' porte réellement la notation (discipline/composer_sequence ne
    // référencent jamais les id_comp du côté 'An' — commentaire plus haut).
    // Pour un niveau anglophone, on résout donc les groupes assignés vers
    // leur équivalent 'Fr' via ordre_affichage (convention explicite du
    // formulaire de l'onglet Groupes : un groupe Fr et son homologue An
    // partagent le même ordre) — sinon les groupes assignés ('An') ne
    // matchaient jamais rien ici et le barème restait vide malgré
    // l'assignation (bug signalé le 26/08/2026).
    $ordres_assignes = array_map('intval', array_column(
        array_filter(
            db_all(
                "SELECT gcn.id_groupe_comp, gcn.actif, g.ordre_affichage
                 FROM groupe_competence_niveau gcn
                 JOIN groupe_competence g ON g.id_groupe_comp = gcn.id_groupe_comp
                 WHERE gcn.code_niveau=?",
                [$code_niveau]
            ),
            fn($a) => (int) $a['actif'] === 1
        ),
        'ordre_affichage'
    ));
    $resultat['assigne'] = !empty($ordres_assignes);
    if (!$ordres_assignes) return $resultat;

    $classes_du_niveau = db_all("SELECT IDClasses, DesignationClasses FROM classe WHERE Niveau=? ORDER BY IDClasses", [$code_niveau]);
    $resultat['classes'] = $classes_du_niveau;
    if (!$classes_du_niveau) return $resultat;

    $ids_classes = array_column($classes_du_niveau, 'IDClasses');
    $id_classe_valeurs ??= (int) $ids_classes[0]; // classe la plus ancienne du niveau = valeurs affichées par défaut

    // Libellés à AFFICHER : le côté langue='Fr' reste la source de vérité
    // pour id_comp/code_comp/discipline (seul côté noté, voir plus haut) —
    // mais un niveau anglophone doit voir ses libellés en anglais, pas en
    // français (bug signalé le 26/08/2026 : « Barème par niveau » montrait
    // toujours le français pour un niveau An, même si « Groupes par niveau »
    // avait bien les bons groupes 'An' assignés). Jumeau EN résolu par
    // ordre_affichage (groupe) puis code_comp (compétence dans ce groupe EN
    // précis — pas un simple `code_comp=code_comp` global, qui matcherait
    // aussi le côté Fr lui-même si les codes se recoupent entre groupes).
    $section_niveau = (string) (db_val("SELECT Section FROM niveau WHERE LibelleNiveau=?", [$code_niveau]) ?: 'Fr');
    $section_en     = $section_niveau === 'An';

    $in_ord = implode(',', array_fill(0, count($ordres_assignes), '?'));
    $bareme = db_all(
        "SELECT c.id_comp, c.code_comp, c.nom_comp,
                g.id_groupe_comp, g.libelle_groupe_comp, g.ordre_affichage,
                g_en.libelle_groupe_comp AS libelle_groupe_comp_en, c_en.nom_comp AS nom_comp_en,
                d.orale, d.ecrite, d.pratique, d.savoir_etre, d.total_points, d.actif
         FROM competence c
         JOIN groupe_competence g ON g.id_groupe_comp = c.id_groupe_comp
         LEFT JOIN groupe_competence g_en ON g_en.ordre_affichage = g.ordre_affichage AND g_en.langue = 'An'
         LEFT JOIN competence c_en ON c_en.id_groupe_comp = g_en.id_groupe_comp AND c_en.code_comp = c.code_comp
         LEFT JOIN discipline d ON d.id_comp = c.id_comp AND d.IDClasses = ? AND d.annee_scol = ?
         WHERE g.langue = 'Fr' AND g.ordre_affichage IN ($in_ord)
         ORDER BY g.ordre_affichage, c.code_comp",
        array_merge([$id_classe_valeurs, $val_annee], $ordres_assignes)
    );
    foreach ($bareme as &$b) {
        $b['nom_comp_affiche'] = ($section_en && !empty($b['nom_comp_en'])) ? $b['nom_comp_en'] : $b['nom_comp'];
    }
    unset($b);

    if (count($ids_classes) > 1) {
        $in    = implode(',', array_fill(0, count($ids_classes), '?'));
        $check = db_all(
            "SELECT id_comp, COUNT(DISTINCT CONCAT(orale,'/',ecrite,'/',pratique,'/',savoir_etre,'/',actif)) AS nb_variantes
             FROM discipline WHERE IDClasses IN ($in) AND annee_scol=?
             GROUP BY id_comp HAVING nb_variantes > 1",
            array_merge($ids_classes, [$val_annee])
        );
        $resultat['divergent'] = !empty($check);
    }

    $groupes = [];
    foreach ($bareme as $b) {
        $idg = (int) $b['id_groupe_comp'];
        if (!isset($groupes[$idg])) {
            $libelle_grp = ($section_en && !empty($b['libelle_groupe_comp_en'])) ? $b['libelle_groupe_comp_en'] : $b['libelle_groupe_comp'];
            $groupes[$idg] = ['libelle' => $libelle_grp, 'ordre' => (int) $b['ordre_affichage'], 'lignes' => []];
        }
        $groupes[$idg]['lignes'][] = $b;
    }
    foreach ($groupes as &$grp) {
        // Un groupe se masque tout seul si TOUTES ses compétences sont
        // désactivées pour ce niveau (case "Active" décochée) — pas encore
        // de ligne discipline pour une compétence = active par défaut
        // (colonne DEFAULT 1, valeur créée au premier enregistrement).
        $a_une_active = false;
        foreach ($grp['lignes'] as $ligne) {
            if ($ligne['actif'] === null || (int) $ligne['actif'] === 1) { $a_une_active = true; break; }
        }
        $grp['a_une_active'] = $a_une_active;
        $grp['visible']      = $a_une_active;
    }
    unset($grp);
    $resultat['groupes'] = $groupes;
    return $resultat;
}

// ── Piste arabe — barème par niveau (Oral/Écrit/Pratique). Groupé par
// matiere_arabe.id_groupe. Bucket clé 0 = matière sans groupe.
function bareme_matiere_par_niveau(string $code_niveau, string $val_annee, ?int $id_classe_valeurs = null): array {
    $resultat = ['classes' => [], 'groupes' => [], 'divergent' => false, 'assigne' => false];

    $matieres_assignees_ids = array_map('intval', array_column(
        array_filter(
            db_all("SELECT id_mat, actif FROM matiere_niveau_arabe WHERE code_niveau=?", [$code_niveau]),
            fn($a) => (int) $a['actif'] === 1
        ),
        'id_mat'
    ));
    $resultat['assigne'] = !empty($matieres_assignees_ids);
    if (!$matieres_assignees_ids) return $resultat;

    $classes_du_niveau = db_all("SELECT IDClasses, DesignationClasses FROM classe WHERE Niveau=? ORDER BY IDClasses", [$code_niveau]);
    $resultat['classes'] = $classes_du_niveau;
    if (!$classes_du_niveau) return $resultat;

    $ids_classes = array_column($classes_du_niveau, 'IDClasses');
    $id_classe_valeurs ??= (int) $ids_classes[0]; // classe la plus ancienne du niveau = valeurs affichées par défaut

    $in_mat = implode(',', array_fill(0, count($matieres_assignees_ids), '?'));
    $bareme = db_all(
        "SELECT m.id_mat, m.matiere_fr, m.matiere_ar, m.id_groupe, mn.ordre,
                d.orale, d.ecrite, d.pratique, d.total_points, d.actif
         FROM matiere_arabe m
         JOIN matiere_niveau_arabe mn ON mn.id_mat = m.id_mat AND mn.code_niveau = ?
         LEFT JOIN discipline_arabe d ON d.id_mat = m.id_mat AND d.IDClasses = ? AND d.annee_scol = ?
         WHERE m.id_mat IN ($in_mat)
         ORDER BY mn.ordre, m.matiere_fr",
        array_merge([$code_niveau, $id_classe_valeurs, $val_annee], $matieres_assignees_ids)
    );

    if (count($ids_classes) > 1) {
        $in    = implode(',', array_fill(0, count($ids_classes), '?'));
        $check = db_all(
            "SELECT id_mat, COUNT(DISTINCT CONCAT(orale,'/',ecrite,'/',pratique,'/',actif)) AS nb_variantes
             FROM discipline_arabe WHERE IDClasses IN ($in) AND annee_scol=?
             GROUP BY id_mat HAVING nb_variantes > 1",
            array_merge($ids_classes, [$val_annee])
        );
        $resultat['divergent'] = !empty($check);
    }

    $groupes = [];
    foreach ($bareme as $b) {
        $idg = $b['id_groupe'] !== null ? (int) $b['id_groupe'] : 0; // 0 = bucket "غير مصنفة" (non classée)
        if (!isset($groupes[$idg])) {
            $groupes[$idg] = ['libelle' => $idg === 0 ? 'غير مصنفة' : '', 'lignes' => []];
        }
        $groupes[$idg]['lignes'][] = $b;
    }
    // Libellé arabe en priorité, repli sur le français si vide.
    $ids_grp_reels = array_filter(array_keys($groupes), fn($k) => $k !== 0);
    if ($ids_grp_reels) {
        $in_g = implode(',', array_fill(0, count($ids_grp_reels), '?'));
        foreach (db_all("SELECT id_groupe, nom_groupe_fr, nom_groupe_ar FROM groupe_matiere_arabe WHERE id_groupe IN ($in_g)", array_values($ids_grp_reels)) as $g) {
            $groupes[(int) $g['id_groupe']]['libelle'] = $g['nom_groupe_ar'] ?: $g['nom_groupe_fr'];
        }
    }
    foreach ($groupes as &$grp) {
        // Pas encore de ligne discipline_arabe pour une matière = active par
        // défaut (comme discipline côté français, colonne DEFAULT 1).
        $a_une_active = false;
        foreach ($grp['lignes'] as $ligne) {
            if ($ligne['actif'] === null || (int) $ligne['actif'] === 1) { $a_une_active = true; break; }
        }
        $grp['a_une_active'] = $a_une_active;
        $grp['visible']      = $a_une_active;
    }
    unset($grp);
    $resultat['groupes'] = $groupes;
    return $resultat;
}

// ── Piste arabe — copie le barème (discipline_arabe) d'un niveau vers des
// classes ciblées (défaut : toutes celles du niveau). Classe de référence =
// la plus ancienne du niveau ; no-op si elle n'a pas encore de barème.
function synchroniser_bareme_niveau_arabe(string $code_niveau, ?array $ids_classes = null): void {
    $classes_du_niveau = array_column(db_all("SELECT IDClasses FROM classe WHERE Niveau=? ORDER BY IDClasses", [$code_niveau]), 'IDClasses');
    if (!$classes_du_niveau) return;
    $id_classe_ref = (int) $classes_du_niveau[0];
    $ids_classes ??= $classes_du_niveau;

    $annee     = get_annee_active();
    $val_annee = $annee['val_annee'] ?? '';
    if ($val_annee === '') return;

    $bareme_ref = db_all(
        "SELECT id_mat, orale, ecrite, pratique, total_points, actif FROM discipline_arabe WHERE IDClasses=? AND annee_scol=?",
        [$id_classe_ref, $val_annee]
    );
    if (!$bareme_ref) return;

    foreach ($ids_classes as $id_classe) {
        if ((int) $id_classe === $id_classe_ref) continue;
        foreach ($bareme_ref as $b) {
            db_exec(
                "INSERT INTO discipline_arabe (IDClasses, id_mat, annee_scol, orale, ecrite, pratique, total_points, actif)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE orale=VALUES(orale), ecrite=VALUES(ecrite), pratique=VALUES(pratique),
                                         total_points=VALUES(total_points), actif=VALUES(actif)",
                [(int) $id_classe, (int) $b['id_mat'], $val_annee, (float) $b['orale'], (float) $b['ecrite'], (float) $b['pratique'], (float) $b['total_points'], (int) $b['actif']]
            );
        }
    }
}

// Identifiant d'affichage d'un élève (matricule — clé métier de `eleve`).
// Type-aware depuis le 26/09/2026 : appelée par ~12 fichiers secondaire
// (bulletins, cartes, certificat de scolarité, tableau d'honneur, fiche/
// liste élèves…) qui recevaient jusqu'ici une chaîne vide en permanence
// (colonne Mat_elv inexistante côté secondaire, qui utilise `matricule` —
// bug réel constaté le 26/09/2026 en corrigeant le QR du certificat de
// scolarité : le matricule signé dans le QR était toujours '').
/**
 * Titre du chef d'établissement pour les documents : celui saisi dans les
 * Paramètres de l'école (« Le Principal », « Le Directeur », « Le Proviseur »…),
 * jamais un titre écrit en dur. Champ vide : déduit du statut et du nom
 * (privé = Principal, CES / collège public = Directeur, sinon Proviseur).
 * $article = false : sans « Le / La / The » (« Principal »).
 */
function titre_chef_etablissement(string $langue = 'fr', bool $article = true): string {
    $etab = get_etablissement() ?: [];
    if ($langue === 'en') {
        $titre = trim((string) ($etab['chef_etablissement_en'] ?? '')) ?: 'The Principal';
    } else {
        $titre = trim((string) ($etab['chef_etablissement'] ?? ''));
        if ($titre === '') {
            $titre = ($etab['statut'] ?? 'public') === 'prive' ? 'Le Principal'
                : (preg_match('/^\s*(CES|CETIC|COLL[EÈ]GE)\b/iu', (string) ($etab['nom_fr'] ?? '')) ? 'Le Directeur' : 'Le Proviseur');
        }
    }
    $titre = mb_convert_case(mb_strtolower(rtrim($titre, " ,"), 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    return $article ? $titre : preg_replace("/^(Le|La|The)\s+|^L['’]\s*/iu", '', $titre);
}

/**
 * Titre de l'adjoint pédagogique pour les documents : « Le Censeur » n'existe
 * que dans un lycée ; ailleurs (CES, collège, groupe scolaire, centre…) c'est
 * « Le Responsable pédagogique » (demande du 16/12/2026). Reconnu au nom
 * français de l'école. $article = false : sans « Le ».
 */
function titre_censeur(string $langue = 'fr', bool $article = true): string {
    $lycee = preg_match('/\blyc[ée]e/iu', (string) (get_etablissement()['nom_fr'] ?? '')) === 1;
    if ($langue === 'en') return ($article ? 'The ' : '') . ($lycee ? 'Vice Principal' : 'Head of Studies');
    return ($article ? 'Le ' : '') . ($lycee ? 'Censeur' : 'Responsable pédagogique');
}

/**
 * Nom du chef d'établissement (directeur / principal / proviseur) tel
 * qu'enregistré dans Ressources humaines, pour les documents officiels
 * (certificat de scolarité…). Ordre de recherche :
 *   1. l'utilisateur connecté s'il est lui-même le chef (sa fiche « Mes
 *      informations ») ;
 *   2. le compte d'accès DIRECTEUR (primaire) / PROVISEUR (secondaire)
 *      actif, via sa fiche personnel liée (matricule_ens) ;
 *   3. le personnel dont la fonction est directeur / directrice / principal
 *      / proviseur (en poste, avec un accès actif en priorité) ;
 *   4. (secondaire) le nom saisi sur le compte PROVISEUR lui-même.
 * Les libellés génériques (« Direction (Principal) », « Le Directeur »…)
 * posés par l'installation sont ignorés : '' si aucun vrai nom trouvé.
 */
function nom_chef_etablissement(): string {
    static $cache = [];
    $cle = db_cache_cle('chef') . '|' . (string) matricule_ens_courant();
    if (isset($cache[$cle])) return $cache[$cle];

    $generique = fn(string $n): bool => trim(preg_replace(
        '/\b(le|la|l|du|de|des|general|générale?|direction|directeur|directrice|principale?|proviseure?|chef|etablissement|établissement)\b|[^\p{L}]+/iu',
        '', $n)) === '';
    $retenir = function (?string $n) use ($generique): ?string {
        $n = trim(preg_replace('/\s+/', ' ', (string) $n));
        // Fiche créée d'office avec l'école (« DIRECTEUR <nom de l'école> »,
        // « Direction SAB1 »…) : un vrai nom ne commence pas par un titre.
        $premier = preg_split('/[^\p{L}]+/u', $n, -1, PREG_SPLIT_NO_EMPTY)[0] ?? '';
        return ($n !== '' && !$generique($n) && !$generique($premier)) ? $n : null;
    };
    $sec = function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire';
    $nom = null;
    try {
        $mat = matricule_ens_courant();
        if ($mat !== null && in_array(role_connecte(), ['DIRECTEUR', 'PROVISEUR'], true)) {
            $nom = $retenir(db_val("SELECT CONCAT_WS(' ', nom_ens, prenom_ens) FROM enseignant WHERE matricule_ens=?", [$mat]));
        }
        if ($nom === null && $sec) {
            foreach (db_all(
                "SELECT CONCAT_WS(' ', e.nom_ens, e.prenom_ens) AS fiche, CONCAT_WS(' ', u.nom, u.prenom) AS compte
                 FROM utilisateur u LEFT JOIN enseignant e ON e.matricule_ens = u.matricule_ens
                 WHERE u.role = 'PROVISEUR' ORDER BY u.actif DESC, u.id DESC") as $r) {
                if (($nom = $retenir($r['fiche'])) !== null) break;
            }
            if ($nom === null) {
                foreach (db_all(
                    "SELECT CONCAT_WS(' ', e.nom_ens, e.prenom_ens) AS n, e.id_fonction FROM enseignant e
                     LEFT JOIN utilisateur u ON u.matricule_ens = e.matricule_ens
                     WHERE e.id_fonction IS NOT NULL
                     ORDER BY COALESCE(u.actif, 0) DESC, e.matricule_ens DESC") as $r) {
                    if (fonction_est_chef($r['id_fonction']) && ($nom = $retenir($r['n'])) !== null) break;
                }
            }
            if ($nom === null) {
                foreach (db_all("SELECT CONCAT_WS(' ', nom, prenom) AS n FROM utilisateur
                                 WHERE role = 'PROVISEUR' ORDER BY actif DESC, id DESC") as $r) {
                    if (($nom = $retenir($r['n'])) !== null) break;
                }
            }
        } elseif ($nom === null) {
            foreach (db_all(
                "SELECT CONCAT_WS(' ', e.nom_ens, e.prenom_ens) AS n FROM enseignant e
                 LEFT JOIN user u ON u.matricule_ens = e.matricule_ens
                 WHERE e.id_fonction = 'DIRECTEUR'
                 ORDER BY (COALESCE(e.statut_ens, 'actif') = 'actif') DESC,
                          COALESCE(u.actif, 0) DESC, e.matricule_ens DESC") as $r) {
                if (($nom = $retenir($r['n'])) !== null) break;
            }
        }
    } catch (Throwable $e) {
        $nom = null;   // table/colonne absente sur une base non migrée : jamais fatal
    }
    return $cache[$cle] = (string) $nom;
}

// ── Un et un seul chef d'établissement par école (01/10/2026) ──────────
// Primaire : personnel de fonction DIRECTEUR. Secondaire : compte de rôle
// PROVISEUR (+ la fonction RH libre, voir fonction_est_chef()). Nommer un
// nouveau chef depuis Fondateur → Directeur REMPLACE l'ancien (rétrogradé
// en enseignant) ; partout ailleurs une 2e nomination est refusée.

/** Fonction RH libre (secondaire) désignant le chef : « Principal », « Le Proviseur »… */
function fonction_est_chef(?string $fonction): bool {
    $f = mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $fonction)));
    $f = preg_replace('/^(le |la |l\')/u', '', $f);
    return in_array($f, ['directeur', 'directrice', 'principal', 'principale', 'proviseur', 'proviseure'], true);
}

/**
 * Chef(s) d'établissement enregistré(s), actifs ou non — normalement 0 ou 1.
 * Chaque ligne : ['cle' => matricule_ens (primaire) | id utilisateur
 * (secondaire), 'nom' => « NOM Prénom »]. $sauf : clé à ignorer (la fiche
 * ou le compte en cours de modification).
 */
function chefs_etablissement(?int $sauf = null): array {
    $sec = function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire';
    $rows = $sec
        ? db_all("SELECT id AS cle, CONCAT_WS(' ', UPPER(nom), prenom) AS nom FROM utilisateur WHERE role='PROVISEUR' ORDER BY actif DESC, id DESC")
        : db_all("SELECT matricule_ens AS cle, CONCAT_WS(' ', UPPER(nom_ens), prenom_ens) AS nom FROM enseignant WHERE id_fonction='DIRECTEUR'
                  ORDER BY (COALESCE(statut_ens,'actif')='actif') DESC, matricule_ens DESC");
    return array_values(array_filter($rows, fn($r) => $sauf === null || (int) $r['cle'] !== $sauf));
}

/** Message de refus si un autre chef existe déjà ('' sinon). */
function refus_second_chef(?int $sauf = null): string {
    $autres = chefs_etablissement($sauf);
    if (!$autres) return '';
    $poste = libelle_role(type_enseignement_courant() === 'secondaire' ? 'PROVISEUR' : 'DIRECTEUR');
    return 'Une école ne peut avoir qu\'un seul ' . mb_strtolower($poste) . ' : « ' . trim($autres[0]['nom'])
         . ' » l\'est déjà. Pour le remplacer, le fondateur passe par le menu « Directeur » (l\'ancien sera rétrogradé).';
}

function id_affichage_eleve(array $eleve): string {
    if (function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire') {
        return (string) ($eleve['matricule'] ?? '');
    }
    return (string)($eleve['Mat_elv'] ?? '');
}

// Vrai NIU de l'élève (champ eleve.niu, secondaire) pour tout ce qui est
// affiché sous l'intitulé « NIU » — chaîne vide s'il n'est pas renseigné.
// À ne pas confondre avec id_affichage_eleve() (matricule), qui reste la
// valeur des QR codes de vérification déjà imprimés.
// ── Téléphones des parents (10/11/2026) — préparation SMS / WhatsApp ────────
// Les numéros sont dispersés selon l'école : primaire = eleve.tel_parent
// (migration v71), parent.telephone (père, mère, tuteur) et numéros saisis
// dans l'adresse ; secondaire = tuteur.telephone, parent.telephone /
// telephone2 (père, mère : eleve.id_pere / id_mere), eleve.telephone, et
// numéros saisis dans une adresse.

/** Numéro camerounais normalisé (9 chiffres, commence par 6 ou 2), ou null. */
function tel_normaliser_cm(?string $t): ?string {
    $d = preg_replace('/\D+/', '', (string) $t);
    if (strlen($d) === 14 && strpos($d, '00237') === 0) $d = substr($d, 5);
    elseif (strlen($d) === 12 && strpos($d, '237') === 0) $d = substr($d, 3);
    return preg_match('/^[26]\d{8}$/', $d) ? $d : null;
}

/** Tous les numéros camerounais trouvés dans un texte libre (adresse, contact…). */
function tels_extraire(?string $texte): array {
    $out = [];
    if (preg_match_all('/\+?\d[\d .\-\/]{7,}\d/', (string) $texte, $m)) {
        foreach ($m[0] as $morceau) {
            // « 696514346/677000000 » : deux numéros collés par une barre
            foreach (preg_split('#\s*/\s*#', $morceau) as $p) if (($n = tel_normaliser_cm($p)) !== null) $out[$n] = $n;
        }
    }
    return array_values($out);
}

/** Affichage lisible : 696514346 → 6 96 51 43 46. */
function tel_affiche(string $t): string {
    return strlen($t) === 9 ? $t[0] . ' ' . substr($t, 1, 2) . ' ' . substr($t, 3, 2) . ' ' . substr($t, 5, 2) . ' ' . substr($t, 7, 2) : $t;
}

/**
 * Contacts téléphoniques des parents d'un élève, du plus fiable au moins
 * fiable, sans doublon : [['tel' => '696514346', 'qui' => 'Père', 'nom' => 'ABBA Moussa'], …].
 */
function contacts_parents_eleve(int $id_eleve): array {
    return contacts_parents_lot([$id_eleve])[$id_eleve] ?? [];
}

/**
 * Contacts de plusieurs élèves en quelques requêtes (liste d'une classe,
 * bilan de l'école, envoi groupé) : [id_eleve => [contacts…]].
 */
function contacts_parents_lot(array $ids): array {
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids) return [];
    $res = array_fill_keys($ids, []);
    $nom = fn(array $p) => trim(mb_strtoupper((string) ($p['nom'] ?? '')) . ' ' . ($p['prenom'] ?? ''));
    $ajout = function (int $id, ?string $brut, string $qui, string $nom = '', bool $texte_libre = false) use (&$res) {
        foreach ($texte_libre ? tels_extraire($brut) : array_filter([tel_normaliser_cm($brut)]) as $t) {
            if (!isset($res[$id][$t])) $res[$id][$t] = ['tel' => $t, 'qui' => $qui, 'nom' => trim($nom)];
        }
    };
    try {
        foreach (array_chunk($ids, 500) as $lot) {
            $in = implode(',', $lot);   // entiers uniquement (intval ci-dessus)
            if (function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire') {
                $eleves  = db_all("SELECT id, id_pere, id_mere, telephone, adresse FROM eleve WHERE id IN ($in)");
                $tuteurs = [];
                foreach (db_all("SELECT * FROM tuteur WHERE id_eleve IN ($in) ORDER BY id") as $t) $tuteurs[(int) $t['id_eleve']][] = $t;
                $ids_par = array_filter(array_merge(array_column($eleves, 'id_pere'), array_column($eleves, 'id_mere')));
                $parents = [];
                if ($ids_par) foreach (db_all("SELECT * FROM parent WHERE id IN (" . implode(',', array_map('intval', $ids_par)) . ")") as $p) $parents[(int) $p['id']] = $p;
                foreach ($eleves as $e) {
                    $id = (int) $e['id'];
                    foreach ($tuteurs[$id] ?? [] as $t) $ajout($id, $t['telephone'] ?? null, 'Tuteur' . (!empty($t['lien']) ? ' (' . $t['lien'] . ')' : ''), $nom($t));
                    foreach (['Père' => 'id_pere', 'Mère' => 'id_mere'] as $qui => $col) {
                        $p = $parents[(int) ($e[$col] ?? 0)] ?? null;
                        if (!$p) continue;
                        $ajout($id, $p['telephone'] ?? null, $qui, $nom($p));
                        $ajout($id, $p['telephone2'] ?? null, $qui, $nom($p));
                        $ajout($id, $p['adresse'] ?? null, $qui, $nom($p), true);
                    }
                    $ajout($id, $e['telephone'] ?? null, 'Contact de la fiche');
                    $ajout($id, $e['adresse'] ?? null, 'Adresse de la fiche', '', true);
                }
            } else {
                $eleves  = db_all("SELECT * FROM eleve WHERE id_eleve IN ($in)");
                $parents = [];
                foreach (db_all("SELECT * FROM parent WHERE id_eleve IN ($in) ORDER BY FIELD(sexe, 'Masculin', 'Feminin'), id") as $p) $parents[(int) $p['id_eleve']][] = $p;
                foreach ($eleves as $e) {
                    $id = (int) $e['id_eleve'];
                    $ajout($id, $e['tel_parent'] ?? null, 'Parent');
                    foreach ($parents[$id] ?? [] as $p) {
                        $qui = $p['sexe'] === 'Masculin' ? 'Père' : ($p['sexe'] === 'Feminin' ? 'Mère' : 'Tuteur');
                        $ajout($id, $p['telephone'] ?? null, $qui, $nom($p));
                        $ajout($id, $p['adresse'] ?? null, $qui, $nom($p), true);
                    }
                    $ajout($id, $e['Adresse_elv'] ?? null, 'Adresse de la fiche', '', true);
                }
            }
        }
    } catch (\Throwable $ex) { /* table ou colonne absente (migration pas encore passée) */ }
    return array_map('array_values', $res);
}

function niu_eleve(array $eleve): string {
    return trim((string) ($eleve['niu'] ?? ''));
}

/**
 * Ligne d'identifiant de l'élève sur les pages publiques de vérification
 * d'un QR code : au secondaire l'identifiant unique (NIU), jamais le
 * matricule (17/12/2026). HTML déjà échappé, '' si l'élève n'en a pas encore.
 */
function verif_identifiant_eleve_html(array $eleve): string {
    $niu = niu_eleve($eleve);
    if ($niu !== '') return 'Identifiant unique : ' . h($niu);
    if (type_enseignement_courant() === 'secondaire') return '';
    $mat = id_affichage_eleve($eleve);
    return $mat !== '' ? 'Matricule : ' . h($mat) : '';
}

/** Un prénom est-il enregistré à part ? Beaucoup d'écoles ont saisi le nom
 *  complet dans le champ « nom » : le champ « Prénom » des documents est alors
 *  retiré au lieu d'être imprimé vide (17/12/2026). */
function prenom_separe(?string $prenom): bool {
    return (bool) preg_match('/\pL/u', (string) $prenom);
}

/**
 * PDF (FPDF) : « Fait à <lieu>, le <date> » puis, juste en dessous, l'anglais
 * aligné mot à mot : « Done at » commence sous « Fait à », « on » sous « le ».
 * La ligne est placée dans la zone [$x, $x + $w] selon $align (L, C, R) ;
 * le curseur repart ensuite à la marge gauche, sous les deux lignes.
 * $u : fonction d'encodage du document (pdf_u, pvpdf_u…).
 */
function pdf_fait_a_bilingue($pdf, float $x, float $w, string $lieu, string $align = 'R', float $taille = 9, ?callable $u = null): void {
    $u = $u ?? 'pdf_u';
    // Document de la section anglophone : « Done at …, on … », français en dessous.
    $debut = $u(bt('Fait à ', 'Done at ') . $lieu . ', ');
    $le    = $u(bt('le ', 'on ') . date('d/m/Y'));
    $pdf->SetFont('Arial', '', $taille);
    $l_fr  = $pdf->GetStringWidth($debut . $le);
    // Cellules de largeur = texte + 2 mm (marge interne FPDF de 1 mm de chaque côté)
    $x0    = $align === 'R' ? $x + $w - $l_fr - 2 : ($align === 'C' ? $x + ($w - $l_fr) / 2 - 1 : $x);
    $x_le  = $x0 + $pdf->GetStringWidth($debut);
    $y     = $pdf->GetY();
    $pdf->SetXY($x0, $y);
    $pdf->Cell($l_fr, 4.2, $debut . $le, 0, 0, 'L');
    $pdf->SetFont('Arial', 'I', max(6, $taille - 2.5));
    $pdf->SetXY($x0, $y + 3.8);
    $pdf->Cell($x_le - $x0, 3, $u(bt('Done at', 'Fait à')), 0, 0, 'L');
    $pdf->SetXY($x_le, $y + 3.8);
    $pdf->Cell($pdf->GetStringWidth(bt('on', 'le')) + 1, 3, bt('on', 'le'), 0, 0, 'L');
    $pdf->SetFont('Arial', '', $taille);
    $pdf->SetY($y + 7.2);
}

// ── Statut d'inscription (Redoublant ?) ──────────────────────────
// `inscrire.Statut_elv` est un champ historique Oui/Non (« Redoublant * »
// dans le formulaire legacy, voir jaynitaare/php/form_enreg_eleve.php) — pas
// un statut à 4 valeurs (Nouveau/Ancien/Redoublant/Transféré). Seules 2
// valeurs canoniques sont désormais acceptées en écriture : 'Oui' (redoublant)
// et 'Non' (nouveau/non-redoublant, valeur par défaut).
function normaliser_statut_insc(?string $s): string {
    $s = mb_strtoupper(trim((string)$s));
    return in_array($s, ['OUI', 'RED', 'REDOUBLANT'], true) ? 'Oui' : 'Non';
}

function libelle_statut_insc(?string $s): string {
    return est_redoublant($s) ? 'Redoublant' : 'Nouveau';
}

/** Redoublant ? Les deux écritures coexistent en base : 'Oui'/'Non' (données
 *  reprises d'ABZ_MBE) et 'Redoublant'/'Nouveau'/'Ancien' (fiche élève, import). */
function est_redoublant(?string $s): bool {
    return normaliser_statut_insc($s) === 'Oui';
}

// ── Pagination ────────────────────────────────────────────────

function pagination_html(int $page, int $total_pages, string $url_base): string {
    if ($total_pages <= 1) return '';
    $html = '<nav><ul class="pagination pagination-sm justify-content-center mb-0">';
    $prev = max(1, $page - 1);
    $next = min($total_pages, $page + 1);
    $sep  = strpos($url_base, '?') !== false ? '&' : '?';

    $html .= '<li class="page-item ' . ($page === 1 ? 'disabled' : '') . '">';
    $html .= '<a class="page-link" href="' . $url_base . $sep . 'page=' . $prev . '">‹</a></li>';

    $debut = max(1, $page - 2);
    $fin   = min($total_pages, $page + 2);
    for ($i = $debut; $i <= $fin; $i++) {
        $html .= '<li class="page-item ' . ($i === $page ? 'active' : '') . '">';
        $html .= '<a class="page-link" href="' . $url_base . $sep . 'page=' . $i . '">' . $i . '</a></li>';
    }

    $html .= '<li class="page-item ' . ($page === $total_pages ? 'disabled' : '') . '">';
    $html .= '<a class="page-link" href="' . $url_base . $sep . 'page=' . $next . '">›</a></li>';
    $html .= '</ul></nav>';
    return $html;
}

// ── Libellés de rôle (affichage) ───────────────────────────────
// jaynitaare n'a que 3 fonctions de personnel (table `fonction`), pas les
// 7 rôles d'ABZ_MBE (pas de Proviseur/Censeur/SG/Intendant — c'est une école
// maternelle/primaire dirigée par un Directeur).
function libelle_role(string $role): string {
    return (($__m8 = $role) === 'DIRECTEUR' ? ('Directeur/Directrice')
        : ($__m8 === 'FONDATEUR' ? ('Fondateur/Fondatrice')
        : ($__m8 === 'ENSEIGNANT' ? ('Enseignant(e)')
        : ($__m8 === 'SECRETAIRE' ? ('Secrétaire')
        : ($__m8 === 'COMPTABLE' ? ('Agent financier / Comptable')
        : ($__m8 === 'MEMBRE_ASSOCIATION' ? ('Membre de l\'association')
        // Rôles école SECONDAIRE (utilisateur.role, schema_ref_ecole_secondaire.sql
        // — vocabulaire LAM_ABZ, distinct des rôles primaire ci-dessus).
        // PROVISEUR reste le rôle réel en base (permissions inchangées) —
        // "Principal(e)" est juste l'étiquette affichée pour un établissement
        // secondaire PRIVÉ (etablissement.statut, migration v4 secondaire),
        // vocabulaire camerounais : Proviseur = public, Principal = privé.
        // Demande explicite du 22/09/2026.
        : ($__m8 === 'ADMIN' ? ('Administrateur')
        : ($__m8 === 'PROVISEUR' ? ((function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire'
                          && (get_etablissement()['statut'] ?? 'public') === 'prive')
                         ? 'Principal(e)' : 'Proviseur(e)')
        : ($__m8 === 'CENSEUR' ? ('Censeur(e)')
        : ($__m8 === 'SG' ? ('Surveillant(e) Général(e)')
        : ($__m8 === 'INTENDANT' ? ('Intendant(e)')
        : ($role))))))))))));
}

// ── Fonctions assignables à un membre du personnel (primaire/pages/enseignants/
//    form.php + save.php — même liste des deux côtés) ─────────────────
// FONDATEUR est TOUJOURS exclu pour un Directeur (attribué uniquement par
// le superadmin association, association/personnel/affecter.php — même
// principe que primaire/pages/utilisateurs/liste.php::changer_role) — sauf pour le
// superadmin association LUI-MÊME (visite écriture d'une école), qui doit
// pouvoir l'attribuer directement depuis cet écran. SUPERADMIN/PROPRIETAIRE
// filtrés par précaution : ce sont des concepts association, jamais des
// lignes de la table `fonction` d'une école, mais si l'un y apparaissait un
// jour par erreur, il ne doit jamais être assignable ici. Demande explicite
// du 15/09/2026.
function fonctions_assignables(): array {
    $superadmin = function_exists('est_superadmin_association') && est_superadmin_association();
    $exclues    = $superadmin ? ['SUPERADMIN', 'PROPRIETAIRE'] : ['SUPERADMIN', 'PROPRIETAIRE', 'FONDATEUR'];
    if (!ecole_est_privee()) $exclues[] = 'FONDATEUR';   // école publique : pas de fondateur (17/10/2026)
    return array_values(array_diff(
        array_column(db_all("SELECT id_fonction FROM fonction ORDER BY id_fonction"), 'id_fonction'),
        $exclues
    ));
}

// ── Matricule élève — école SECONDAIRE (schema_ref_ecole_secondaire.sql,
//    porté de LAM_ABZ) ─────────────────────────────────────────────────
// Format simple <SIGLE><AA><4 chiffres>, ex. « CE260001 » — porté tel quel
// de LAM_ABZ::gen_matricule(). Nom distinct de gen_matricule() (primaire,
// plus haut dans ce fichier — format/périmètre configurables, table
// matricule_config) : deux systèmes de matricule différents, jamais
// interchangeables, une confusion de nom aurait été dangereuse ici.
/**
 * Préfixe et suffixe du matricule interne (migration secondaire v32) :
 * réglés dans Élèves → Import & matricules ; préfixe vide = sigle de l'école.
 * Matricule = préfixe + année (2 chiffres) + numéro (4 chiffres) + suffixe,
 * ex. « LB260001L » (01/11/2026), « LYBILAM260001 » sans réglage.
 */
function sec_matricule_format(): array {
    $cols = db_colonne_existe('etablissement', 'matricule_prefixe') ? ', matricule_prefixe, matricule_suffixe' : '';
    $etab = db_one("SELECT sigle$cols FROM etablissement LIMIT 1") ?? [];
    $net  = fn($v) => preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $v));
    return [$net($etab['matricule_prefixe'] ?? '') ?: ($net($etab['sigle'] ?? '') ?: 'SEC'), $net($etab['matricule_suffixe'] ?? '')];
}

/**
 * Renomme les matricules existants d'un format à l'autre : seuls ceux de la
 * forme exacte « ancien préfixe + chiffres + ancien suffixe » changent, le
 * numéro (année + séquence) est conservé. Refus complet si un nouveau
 * matricule existe déjà. Renvoie le nombre de matricules renommés.
 */
function sec_matricule_renommer(string $ancien_p, string $ancien_s, string $nouveau_p, string $nouveau_s): int {
    if ($ancien_p === $nouveau_p && $ancien_s === $nouveau_s) return 0;
    $re = '/^' . preg_quote($ancien_p, '/') . '([0-9]{6,})' . preg_quote($ancien_s, '/') . '$/';
    $a_faire = [];
    foreach (db_all("SELECT id, matricule FROM eleve WHERE matricule LIKE ?", [$ancien_p . '%']) as $e) {
        if (preg_match($re, (string) $e['matricule'], $m)) $a_faire[(int) $e['id']] = $nouveau_p . $m[1] . $nouveau_s;
    }
    $pris = $a_faire ? array_column(db_all("SELECT matricule FROM eleve WHERE matricule IN (" . implode(',', array_fill(0, count($a_faire), '?')) . ")
                                            AND id NOT IN (" . implode(',', array_keys($a_faire)) . ")", array_values($a_faire)), 'matricule') : [];
    if ($pris) throw new RuntimeException('Matricule(s) déjà attribué(s) : ' . implode(', ', array_slice($pris, 0, 5)));
    foreach ($a_faire as $id => $mat) db_exec("UPDATE eleve SET matricule=? WHERE id=?", [$mat, $id]);
    return count($a_faire);
}

/**
 * Année du matricule : début de l'année scolaire active (« 2026-2027 » → 26),
 * pas la date du jour — un élève inscrit en janvier 2027 reste un « 26 »
 * (01/11/2026). Repli sur l'année civile si aucune année scolaire.
 */
function sec_matricule_annee(): string {
    return preg_match('/(\d{4})/', (string) (get_annee_active()['libelle'] ?? ''), $m) ? substr($m[1], 2) : date('y');
}

function gen_matricule_secondaire(): string {
    [$sigle, $suffixe] = sec_matricule_format();
    $annee = sec_matricule_annee();
    // Numéro suivant = plus grand numéro déjà attribué avec ce préfixe, cette
    // année et ce suffixe, + 1 (01/11/2026) — et non plus MAX(id) + 1 : l'id
    // auto-incrémenté saute (imports annulés, élèves supprimés), d'où des
    // matricules non consécutifs (LB260001L puis LB265316L).
    $re = '^' . preg_quote($sigle . $annee) . '[0-9]{4,}' . preg_quote($suffixe) . '$';
    $next = 1 + (int) db_val(
        "SELECT MAX(CAST(SUBSTRING(matricule, ?, CHAR_LENGTH(matricule) - ? - ?) AS UNSIGNED)) FROM eleve WHERE matricule REGEXP ?",
        [strlen($sigle . $annee) + 1, strlen($sigle . $annee), strlen($suffixe), $re]);
    do {
        $mat    = $sigle . $annee . str_pad((string) $next, 4, '0', STR_PAD_LEFT) . $suffixe;
        $existe = db_val("SELECT COUNT(*) FROM eleve WHERE matricule = ?", [$mat]);
        $next++;
    } while ($existe);
    return $mat;
}

// ── Finances : numéro de reçu ───────────────────────────────
// Dérivé de id_pay (paiement_frais) — ou de id_versement quand plusieurs
// lignes appartiennent au même versement (cotisation répartie sur
// plusieurs frais) — plutôt que stocké dans une colonne séparée : pas de
// séquence à maintenir, jamais de collision, cohérent même après
// suppression d'un versement.
function finances_numero_recu(int $id_pay): string {
    return 'REC-' . str_pad((string) $id_pay, 6, '0', STR_PAD_LEFT);
}

// Identifiant de groupe d'une ligne paiement_frais : id_versement quand la
// ligne fait partie d'un versement réparti sur plusieurs frais, sinon son
// propre id_pay (ligne historique ou versement non réparti). Un même
// versement — même réparti — n'a ainsi qu'UN SEUL numéro de reçu (demande
// explicite du 12/09/2026).
function finances_id_versement(array $p): int {
    return (int) ($p['id_versement'] ?: $p['id_pay']);
}

// Reçu de paiement PAR ÉLÈVE (primaire/pages/finances/recu.php, demande explicite du
// 15/08/2026 : « le reçu doit être par élève avec un seul numéro par élève »)
// — remplace le modèle précédent où chaque versement (id_pay) avait son
// propre numéro. Dérivé de id_eleve (stable, jamais réattribué) + les 2
// derniers chiffres du 1er millésime de l'année scolaire — même format que
// le modèle de référence fourni (ex. "0207/25") : NNNN/YY. Un même élève
// garde donc le même numéro sur tous ses reçus tant que l'année scolaire ne
// change pas (repris tel quel, aucune séquence séparée à maintenir).
function finances_numero_recu_eleve(int $id_eleve, string $val_annee): string {
    $annee_courte = substr($val_annee, 2, 2) ?: substr($val_annee, 0, 2);
    return str_pad((string) $id_eleve, 4, '0', STR_PAD_LEFT) . '/' . $annee_courte;
}

// Élèves ayant effectué au moins un versement dans [$debut,$fin] (bornes
// incluses, dates 'Y-m-d') — primaire/pages/finances/versement.php (onglet
// « Imprimer les reçus ») et primaire/pages/finances/recus_lot.php (impression
// groupée), demande explicite du 13/09/2026 : reçus imprimables en lot
// pour une date/période donnée, par classe ou par élève, ou pour toutes
// les classes. $id_classe/$id_eleve = 0 pour « toutes les classes »/« tous
// les élèves ». Classe renvoyée = classe COURANTE de l'élève (via
// `inscrire`), pas celle enregistrée sur le versement au moment du
// paiement (un élève transféré en cours d'année doit apparaître dans sa
// classe actuelle, cohérent avec le reste de la page) — pas de filtre sur
// le statut de l'élève : un versement réel garde son droit à un reçu même
// si l'élève est devenu inactif depuis.
//
// PAS de comptage de versements/groupes ici (demande explicite du
// 13/09/2026) : le reçu (voir primaire/pdf/recu_lib.php) est un document PAR ÉLÈVE
// qui regroupe TOUS ses versements de l'année — un élève ayant fait
// plusieurs paiements distincts sur la période n'aura jamais qu'UN SEUL
// reçu à l'impression. Le nombre de reçus imprimés = COUNT() du résultat
// de cette fonction, jamais une somme de versements.
function finances_eleves_payes_periode(string $val_annee, string $debut, string $fin, int $id_classe = 0, int $id_eleve = 0): array {
    $where  = ['i.val_annee=?', 'p.date_paiement BETWEEN ? AND ?'];
    $params = [$val_annee, $debut, $fin];
    if ($id_classe) { $where[] = 'i.IDClasses=?'; $params[] = $id_classe; }
    if ($id_eleve)  { $where[] = 'i.id_eleve=?';  $params[] = $id_eleve; }

    return db_all(
        "SELECT i.id_eleve, i.IDClasses, e.Nom_elv, e.Prenom_elv, e.Mat_elv, c.DesignationClasses,
                SUM(p.montant_paiement) AS montant_periode
         FROM inscrire i
         JOIN eleve e ON e.id_eleve = i.id_eleve
         JOIN classe c ON c.IDClasses = i.IDClasses
         JOIN paiement_frais p ON p.id_eleve = i.id_eleve AND p.val_annee = i.val_annee
         WHERE " . implode(' AND ', $where) . "
         GROUP BY i.id_eleve, i.IDClasses, e.Nom_elv, e.Prenom_elv, e.Mat_elv, c.DesignationClasses
         ORDER BY c.DesignationClasses, e.Nom_elv, e.Prenom_elv",
        $params
    );
}

// Même principe que finances_numero_recu() mais pour les dépenses (module
// Gestion des dépenses, migration v33) — dérivé de id_depense, pas de
// séquence séparée à maintenir.
function finances_numero_bon(int $id_depense): string {
    return 'BON-' . str_pad((string) $id_depense, 6, '0', STR_PAD_LEFT);
}

// ── Finances : mode de paiement (migration_v43) ─────────────────
// Chaque versement (paiement_frais.mode_paiement) précise comment l'argent a
// été reçu — Espèces par défaut (les versements historiques, antérieurs à
// cette colonne, sont tous en espèces), ou un opérateur mobile/bancaire.
// Liste centralisée ici (libellé + icône Bootstrap Icons + couleur) pour que
// TOUTE l'application (formulaire de saisie, historique, journal de caisse,
// statistiques, exports PDF/Excel) affiche exactement les mêmes
// libellés/icônes, sans dupliquer cette liste page par page.
function finances_modes_paiement(): array {
    return [
        'ESPECES'      => ['libelle' => 'Espèces',          'icone' => 'cash-coin',  'couleur' => '#198754', 'texte' => '#ffffff'],
        'ORANGE_MONEY' => ['libelle' => 'Orange Money',     'icone' => 'phone-fill', 'couleur' => '#FF6600', 'texte' => '#ffffff'],
        'MOMO'         => ['libelle' => 'MTN Mobile Money', 'icone' => 'phone-fill', 'couleur' => '#FFCB05', 'texte' => '#212529'],
        'BANQUE'       => ['libelle' => 'Virement bancaire','icone' => 'bank',       'couleur' => '#0d6efd', 'texte' => '#ffffff'],
        'AUTRE'        => ['libelle' => 'Autre',            'icone' => 'three-dots', 'couleur' => '#6c757d', 'texte' => '#ffffff'],
    ];
}

// Ramène un code de mode de paiement quelconque (potentiellement NULL/vide/
// inconnu) à une clé valide de finances_modes_paiement() — ESPECES par
// défaut, cohérent avec le DEFAULT SQL de la colonne.
function finances_mode_paiement_normalise(?string $code): string {
    $modes = finances_modes_paiement();
    return ($code && isset($modes[$code])) ? $code : 'ESPECES';
}

// Badge HTML (icône + libellé, couleur dédiée à chaque opérateur) pour un
// mode de paiement — réutilisé dans l'historique des versements, le journal
// de caisse, etc.
function finances_mode_paiement_badge(?string $code): string {
    $m = finances_modes_paiement()[finances_mode_paiement_normalise($code)];
    return '<span class="badge" style="background:' . $m['couleur'] . ';color:' . $m['texte'] . '">'
        . '<i class="bi bi-' . $m['icone'] . ' me-1"></i>' . h($m['libelle']) . '</span>';
}

// Libellé simple (sans HTML) — exports Excel/PDF où seul le texte compte.
function finances_mode_paiement_libelle(?string $code): string {
    return finances_modes_paiement()[finances_mode_paiement_normalise($code)]['libelle'];
}

// Solde de caisse disponible pour l'année scolaire donnée : total encaissé
// (versements élèves) - total dépensé (module Dépenses). Calculé à la volée
// (pas de colonne stockée qui pourrait diverger) — utilisé par la page de
// saisie d'une dépense pour avertir si le montant saisi dépasserait ce qui a
// réellement été encaissé.
function solde_caisse(string $val_annee): float {
    $encaisse = (float) (db_val("SELECT COALESCE(SUM(montant_paiement),0) FROM paiement_frais WHERE val_annee=?", [$val_annee]) ?? 0);
    $depense  = (float) (db_val("SELECT COALESCE(SUM(montant),0) FROM depense WHERE val_annee=?", [$val_annee]) ?? 0);
    return $encaisse - $depense;
}

// ── Cas social (migration_v39) ──────────────────────────────
// Remplace l'ancien select "Indigent ou né de parents indigent" (colonne
// info_supplementaires.indigent, conservée en base mais retirée de l'écran)
// par une case à cocher "Cas social" + un pourcentage de réduction appliqué
// au montant dû sur les paiements de frais (primaire/pages/finances/*).

// Pourcentage de réduction "Cas social" d'UN élève (0 si non concerné) —
// pages à un seul élève (versement.php, recu.php) où une requête groupée
// serait disproportionnée.
// Colonnes « Cas social » présentes (primaire v39, secondaire v50) : une base
// pas encore migrée n'a simplement aucun cas social.
function cas_social_dispo(): bool {
    return db_colonne_existe('info_supplementaires', 'cas_social');
}

function eleve_pourcentage_reduction(int $id_eleve): float {
    if (!cas_social_dispo()) return 0.0;
    $info = db_one("SELECT cas_social, pourcentage_reduction FROM info_supplementaires WHERE id_eleve=?", [$id_eleve]);
    if (!$info || !$info['cas_social']) return 0.0;
    return (float) $info['pourcentage_reduction'];
}

// Pourcentages de réduction "Cas social" de PLUSIEURS élèves en une seule
// requête (id_eleve => pourcentage), pour les états agrégés (par classe,
// niveau, établissement) — évite le N+1. $ids_eleve vide = tous les cas
// sociaux actifs, tous élèves confondus (utilisé par le rapport dédié).
function cas_sociaux_reductions(array $ids_eleve = []): array {
    if (!cas_social_dispo()) return [];
    $where  = 'cas_social = 1';
    $params = [];
    if ($ids_eleve) {
        $in = implode(',', array_fill(0, count($ids_eleve), '?'));
        $where .= " AND id_eleve IN ($in)";
        $params = $ids_eleve;
    }
    $out = [];
    foreach (db_all("SELECT id_eleve, pourcentage_reduction FROM info_supplementaires WHERE $where", $params) as $r) {
        $out[(int) $r['id_eleve']] = (float) $r['pourcentage_reduction'];
    }
    return $out;
}

// Liste des élèves actifs inscrits (année/classe/niveau donnés — l'un ou
// l'autre des filtres, ou aucun pour tout l'établissement) avec, pour
// chacun, le montant dû NORMAL (somme des obligations de son niveau) et le
// montant dû APRÈS réduction "Cas social" — source de vérité unique pour
// tous les états financiers (état par classe, impayés, statistiques,
// répartition par classe, cas sociaux) : évite que chaque page réapplique
// à sa façon le pourcentage de réduction.
function finances_du_par_eleve(string $val_annee, ?int $id_classe = null, ?string $niveau = null): array {
    $where  = ["e.statut='actif'", 'i.val_annee=?'];
    $params = [$val_annee];
    if ($id_classe) { $where[] = 'c.IDClasses=?'; $params[] = $id_classe; }
    if ($niveau)    { $where[] = 'c.Niveau=?';    $params[] = $niveau; }
    $eleves = db_all(
        "SELECT e.id_eleve, c.IDClasses, c.Niveau, c.DesignationClasses, e.Mat_elv, e.Nom_elv, e.Prenom_elv
         FROM eleve e
         JOIN inscrire i ON i.id_eleve=e.id_eleve
         JOIN classe c ON c.IDClasses=i.IDClasses
         WHERE " . implode(' AND ', $where) . "
         ORDER BY e.Nom_elv, e.Prenom_elv",
        $params
    );

    $du_par_niveau = [];
    foreach (db_all("SELECT niveau_obligation, SUM(montant_obligation) AS total FROM obligation GROUP BY niveau_obligation") as $r) {
        $du_par_niveau[$r['niveau_obligation']] = (float) $r['total'];
    }
    $reductions = cas_sociaux_reductions(array_column($eleves, 'id_eleve'));

    foreach ($eleves as &$e) {
        $id     = (int) $e['id_eleve'];
        $normal = $du_par_niveau[$e['Niveau']] ?? 0.0;
        $pct    = $reductions[$id] ?? 0.0;
        $e['montant_normal'] = $normal;
        $e['cas_social']     = $pct > 0;
        $e['pourcentage']    = $pct;
        $e['du']             = $pct > 0 ? round($normal * (1 - $pct / 100), 2) : $normal;
    }
    unset($e);
    return $eleves;
}

/**
 * Changement de classe d'un élève (primaire) : ses paiements de l'année suivent la nouvelle
 * classe. paiement_frais.classe fige la classe du jour du versement, or les états
 * (par classe, impayés, répartition…) filtrent sur cette colonne — sans ce report, le
 * paiement restait compté dans l'ancienne classe et l'élève apparaissait impayé dans la
 * nouvelle (constaté le 16/10/2026). Les frais étant définis par niveau, un paiement d'un
 * frais de l'ancien niveau est rattaché au frais du MÊME NOM du nouveau niveau.
 * Retour : ['deplaces' => n, 'frais_sans_equivalent' => [libellés]].
 */
function finances_suivre_changement_classe(int $id_eleve, string $val_annee, int $nouvelle_classe): array {
    $n = db_exec("UPDATE paiement_frais SET classe=? WHERE id_eleve=? AND val_annee=? AND classe<>?",
                 [$nouvelle_classe, $id_eleve, $val_annee, $nouvelle_classe]);
    $niveau = (string) db_val("SELECT Niveau FROM classe WHERE IDClasses=?", [$nouvelle_classe]);
    $orphelins = [];
    foreach (db_all("SELECT p.id_pay, o.nom_obligation FROM paiement_frais p JOIN obligation o ON o.id_obligation=p.id_obligation
                     WHERE p.id_eleve=? AND p.val_annee=? AND o.niveau_obligation<>?", [$id_eleve, $val_annee, $niveau]) as $p) {
        $equiv = db_val("SELECT id_obligation FROM obligation WHERE niveau_obligation=? AND UPPER(TRIM(nom_obligation))=UPPER(TRIM(?)) LIMIT 1",
                        [$niveau, $p['nom_obligation']]);
        if ($equiv) db_exec("UPDATE paiement_frais SET id_obligation=? WHERE id_pay=?", [(int) $equiv, (int) $p['id_pay']]);
        else $orphelins[] = $p['nom_obligation'];
    }
    return ['deplaces' => $n, 'frais_sans_equivalent' => array_values(array_unique($orphelins))];
}

// ── PAIEMENT PRIVÉ (secondaire) ──────────────────────────────
// Port du module Finances/Dépenses du PRIMAIRE (primaire/pages/finances/*,
// primaire/pages/depenses/*) sous secondaire/commun/pages/paiements_prives/ +
// secondaire/commun/pages/depenses_privees/, comptabilité 100% indépendante de
// PAIEMENT PUBLIQUE (obligation_frais/paiement_frais, porté de LAM_ABZ) —
// tables dédiées obligation_privee/paiement_prive/depense_privee/
// categorie_depense_privee. Demande explicite du 17/09/2026. "Cas social"
// depuis la migration secondaire v50 (13/12/2026) : même réduction qu'au
// primaire, voir prive_finances_du_par_eleve(). `finances_numero_recu()`/`finances_id_versement()`/
// `finances_numero_recu_eleve()`/`finances_numero_bon()`/
// `finances_modes_paiement()`/`finances_mode_paiement_normalise()`/
// `finances_mode_paiement_badge()`/`finances_mode_paiement_libelle()`
// (ci-dessus) sont génériques (ne lisent aucune table précise) — réutilisées
// telles quelles par le module privé, aucun doublon nécessaire.

// Solde de caisse PRIVÉ (encaissé - dépensé) de l'année scolaire donnée —
// même principe que solde_caisse() (primaire) mais sur paiement_prive/
// depense_privee, id_annee entier (pas val_annee texte).
function prive_solde_caisse(int $id_annee): float {
    $encaisse = (float) (db_val("SELECT COALESCE(SUM(montant_paiement),0) FROM paiement_prive WHERE id_annee=?", [$id_annee]) ?? 0);
    $depense  = (float) (db_val("SELECT COALESCE(SUM(montant),0) FROM depense_privee WHERE id_annee=?", [$id_annee]) ?? 0);
    return $encaisse - $depense;
}

// Liste des élèves actifs inscrits (année/classe/niveau donnés) avec, pour
// chacun, le montant dû PRIVÉ (somme des obligation_privee de son niveau,
// réduit pour un cas social — migration secondaire v50) — source de vérité unique pour état par classe/impayés/
// statistiques/répartition par classe du module privé.
function prive_finances_du_par_eleve(int $id_annee, ?int $id_classe = null, ?string $code_niveau = null): array {
    $where  = ["e.statut='actif'", 'i.id_annee=?'];
    $params = [$id_annee];
    if ($id_classe)  { $where[] = 'c.id=?';           $params[] = $id_classe; }
    if ($code_niveau) { $where[] = 'c.code_niveau=?'; $params[] = $code_niveau; }
    $eleves = db_all(
        "SELECT e.id, c.id AS id_classe, c.code_niveau, c.designation, e.matricule, e.niu, e.nom, e.prenom
         FROM eleve e
         JOIN inscription i ON i.id_eleve=e.id
         JOIN classe c ON c.id=i.id_classe
         WHERE " . implode(' AND ', $where) . "
         ORDER BY e.nom, e.prenom",
        $params
    );

    $du_par_niveau = [];
    foreach (db_all("SELECT code_niveau, SUM(montant_obligation) AS total FROM obligation_privee GROUP BY code_niveau") as $r) {
        $du_par_niveau[$r['code_niveau']] = (float) $r['total'];
    }
    // Cas sociaux (secondaire v50, 13/12/2026) : même réduction qu'au primaire.
    $reductions = cas_sociaux_reductions(array_map('intval', array_column($eleves, 'id')));
    foreach ($eleves as &$e) {
        $normal = $du_par_niveau[$e['code_niveau']] ?? 0.0;
        $pct    = $reductions[(int) $e['id']] ?? 0.0;
        $e['montant_normal'] = $normal;
        $e['cas_social']     = $pct > 0;
        $e['pourcentage']    = $pct;
        $e['du']             = $pct > 0 ? round($normal * (1 - $pct / 100), 2) : $normal;
    }
    unset($e);
    return $eleves;
}

// Élèves ayant effectué au moins un versement PRIVÉ dans [$debut,$fin]
// (bornes incluses, 'Y-m-d') — même principe que finances_eleves_payes_periode()
// (primaire) mais sur paiement_prive, id_annee/id_classe entiers.
function prive_finances_eleves_payes_periode(int $id_annee, string $debut, string $fin, int $id_classe = 0, int $id_eleve = 0): array {
    $where  = ['i.id_annee=?', 'p.date_paiement BETWEEN ? AND ?'];
    $params = [$id_annee, $debut, $fin];
    if ($id_classe) { $where[] = 'i.id_classe=?'; $params[] = $id_classe; }
    if ($id_eleve)  { $where[] = 'i.id_eleve=?';  $params[] = $id_eleve; }

    return db_all(
        "SELECT i.id_eleve, i.id_classe, e.nom, e.prenom, e.matricule, c.designation,
                SUM(p.montant_paiement) AS montant_periode
         FROM inscription i
         JOIN eleve e ON e.id = i.id_eleve
         JOIN classe c ON c.id = i.id_classe
         JOIN paiement_prive p ON p.id_eleve = i.id_eleve AND p.id_annee = i.id_annee
         WHERE " . implode(' AND ', $where) . "
         GROUP BY i.id_eleve, i.id_classe, e.nom, e.prenom, e.matricule, c.designation
         ORDER BY c.designation, e.nom, e.prenom",
        $params
    );
}

// ── Génération de matricule ─────────────────────────────────
// Port fidèle de generer_matricule() (jaynitaare/php/mes_fonctions.php:268) :
// AA + [M|P] + NNN, où AA = 2 derniers chiffres du début de l'année scolaire
// active, M/P selon que le niveau choisi est "M" (Maternelle) ou non (tout
// le primaire — SIL/I/CP/II/CE1/CE2/III/CM1/CM2 — utilisait "P" dans
// l'original), NNN sur 3 chiffres.
//
// NNN = MAX() du numéro déjà utilisé sur ce même préfixe AA+[M|P] +1 — PAS
// un COUNT() (même correctif que gen_niu() ci-dessous, même bug identifié
// par l'utilisateur) : un COUNT() se décale dès qu'un élève est supprimé
// (le compte diminue) et peut alors régénérer un matricule déjà attribué à
// un élève encore présent en base (collision). MAX() ne regarde que les
// matricules réellement en base : la suite reprend toujours après le plus
// grand numéro encore utilisé, jamais en dessous, donc jamais de doublon
// même après une ou plusieurs suppressions. Repli sur un nombre aléatoire à
// 3 chiffres si malgré tout ce matricule existe déjà (ex. deux
// enregistrements simultanés), même filet de sécurité qu'avant.
// ── Configuration du matricule (par école, migration v52 ; mode
//    'aleatoire' migration v58) ─────────────────────────────────────
//  Table `matricule_config` à ligne unique (id=1). Renvoie des valeurs par
//  défaut si la table/la ligne est absente (base pas encore migrée) : le
//  défaut '{AA}{NIV}{SEQ}' / longueur_seq=3 reproduit EXACTEMENT l'ancien
//  gen_matricule() (« 25P001 »). Trois modes : 'auto' (séquentiel), 'manuel'
//  (saisie libre), 'aleatoire' (même format que 'auto', mais {SEQ} tiré au
//  hasard plutôt qu'incrémenté — configurable par le DIRECTEUR/SECRETAIRE/
//  FONDATEUR de l'école, ou l'association en visite écriture).
function matricule_config(): array {
    static $c = null;
    if ($c === null) {
        $def = ['mode' => 'auto', 'format' => '{AA}{NIV}{SEQ}', 'longueur_seq' => 3, 'sequence_par' => 'annee_niveau'];
        try {
            $row = db_one("SELECT mode, format, longueur_seq, sequence_par FROM matricule_config WHERE id=1");
        } catch (\Throwable $e) { $row = null; }
        $c = $row ? array_merge($def, array_filter($row, fn($v) => $v !== null && $v !== '')) : $def;
        $c['mode']         = in_array($c['mode'], ['manuel', 'aleatoire'], true) ? $c['mode'] : 'auto';
        $c['longueur_seq'] = max(1, min(8, (int) $c['longueur_seq']));
        // {SEQ} obligatoire en mode auto (sinon numéro impossible à placer).
        if (strpos($c['format'], '{SEQ}') === false) $c['format'] = '{AA}{NIV}{SEQ}';
    }
    return $c;
}

/** Le matricule est-il saisi à la main (et éventuellement laissé vide) ? */
function matricule_manuel(): bool {
    return matricule_config()['mode'] === 'manuel';
}

/** Aperçu lisible d'un format de matricule (écran de configuration). */
function matricule_exemple(string $format, int $lseq, string $val_annee = '2025/2026'): string {
    $an = explode('/', $val_annee)[0] ?: $val_annee;
    return strtr($format, [
        '{AAAA}' => $an, '{AA}' => substr($an, -2), '{NIV}' => 'P',
        '{SEQ}'  => str_pad('1', max(1, $lseq), '0', STR_PAD_LEFT),
    ]);
}

// ── Génération de matricule ─────────────────────────────────
//  Piloté par matricule_config() : le format est une suite de littéraux et
//  de jetons {AA} {AAAA} {NIV} {SEQ}. Le préfixe (tout avant {SEQ}, jetons
//  résolus) a une longueur fixe -> {SEQ} est extrait par SUBSTRING pour
//  calculer le MAX (jamais un COUNT : se décalerait à chaque suppression et
//  pourrait recréer un matricule déjà attribué). `sequence_par` élargit le
//  périmètre du compteur : par (année, niveau) [défaut, historique], par
//  année seule, ou global. Repli aléatoire en cas de collision (2
//  enregistrements simultanés). Mode 'manuel' -> chaîne vide (le matricule
//  est alors saisi, ou laissé vide, dans le formulaire).
// $forcer : génère selon le format configuré même en mode 'manuel' (onglet
// « Matricules » — attribuer un matricule aux élèves restés sans, 03/10/2026).
function gen_matricule(string $val_annee, string $niveau, bool $forcer = false): string {
    $cfg = matricule_config();
    if ($cfg['mode'] === 'manuel' && !$forcer) return '';

    $an   = explode('/', $val_annee)[0] ?: $val_annee;
    $aa   = substr($an, -2);
    $niv  = (trim($niveau) === 'M') ? 'M' : 'P';
    $lseq = (int) $cfg['longueur_seq'];

    [$avant, $apres] = array_pad(explode('{SEQ}', $cfg['format'], 2), 2, '');
    $resoudre = fn(string $s) => strtr($s, ['{AAAA}' => $an, '{AA}' => $aa, '{NIV}' => $niv]);
    $prefixe = $resoudre($avant);
    $suffixe = $resoudre($apres);

    // Regex REGEXP : jetons -> classes selon le périmètre de séquence.
    // {SEQ} accepte AU MOINS $lseq chiffres (jamais un nombre exact) : une
    // fois l'espace à $lseq chiffres saturé (ex. 999 élèves sur 3 chiffres),
    // la séquence continue naturellement sur 4 chiffres — sinon MAX() ne
    // verrait plus jamais ces matricules « débordés » et régénérerait sans
    // fin le même candidat déjà pris (bug réel constaté : école à 942/999
    // matricules 3 chiffres utilisés, écriture bloquée en boucle).
    $an_wild  = $cfg['sequence_par'] === 'globale';
    $niv_wild = in_array($cfg['sequence_par'], ['annee', 'globale'], true);
    $regex = '^';
    foreach (preg_split('/(\{AAAA\}|\{AA\}|\{NIV\}|\{SEQ\})/', $cfg['format'], -1, PREG_SPLIT_DELIM_CAPTURE) as $p) {
        $regex .= (($__m7 = $p) === '{AAAA}' ? ($an_wild ? '[0-9]{4}' : preg_quote($an))
            : ($__m7 === '{AA}' ? ($an_wild ? '[0-9]{2}' : preg_quote($aa))
            : ($__m7 === '{NIV}' ? ($niv_wild ? '[MP]' : $niv)
            : ($__m7 === '{SEQ}' ? ('[0-9]{' . $lseq . ',}')
            : (preg_quote($p))))));
    }
    $regex .= '$';

    // Extraction de la séquence : jusqu'à la fin du préfixe SEULEMENT (pas de
    // longueur fixe) — un matricule débordé (4+ chiffres) doit être lu en
    // entier, pas tronqué à $lseq chiffres.
    $max = (int) db_val(
        "SELECT MAX(CAST(SUBSTRING(Mat_elv, ?) AS UNSIGNED)) FROM eleve WHERE Mat_elv REGEXP ?",
        [strlen($prefixe) + 1, $regex]
    );

    // Mode 'aleatoire' : {SEQ} est tiré au hasard dans l'espace à $lseq
    // chiffres (jamais deux matricules consécutifs devinables), avec
    // re-vérification à chaque tentative — même logique anti-collision que
    // le mode 'auto' ci-dessous, juste un tirage au lieu d'un incrément. Si
    // l'espace aléatoire est presque saturé (300 tirages sans succès), on
    // retombe sur le filet séquentiel du mode 'auto' juste en dessous plutôt
    // que de boucler indéfiniment.
    if ($cfg['mode'] === 'aleatoire') {
        $borne = (10 ** $lseq) - 1;
        for ($tentative = 0; $tentative < 300; $tentative++) {
            $n = random_int(0, $borne);
            $candidat = $prefixe . str_pad((string) $n, $lseq, '0', STR_PAD_LEFT) . $suffixe;
            if (!db_val("SELECT COUNT(*) FROM eleve WHERE Mat_elv=?", [$candidat])) {
                return $candidat;
            }
        }
    }

    // Incrément séquentiel avec re-vérification À CHAQUE tentative (jamais un
    // repli aléatoire à l'aveugle : dans un espace presque saturé, un tirage
    // aléatoire unique a de fortes chances de retomber sur un matricule déjà
    // pris, et l'INSERT échoue alors sans filet — plus aucun élève ne peut
    // être créé tant que le hasard ne tombe pas juste). Le pas au-delà de
    // $lseq chiffres n'est plus re-formaté à largeur fixe (str_pad ne
    // tronque pas — 1000 reste "1000", pas "000").
    for ($tentative = 0; $tentative < 200; $tentative++) {
        $n = $max + 1 + $tentative;
        $candidat = $prefixe . str_pad((string) $n, $lseq, '0', STR_PAD_LEFT) . $suffixe;
        if (!db_val("SELECT COUNT(*) FROM eleve WHERE Mat_elv=?", [$candidat])) {
            return $candidat;
        }
    }
    // Improbable après 200 tentatives consécutives : dernier repli, mais
    // toujours vérifié plutôt que renvoyé aveuglément.
    do {
        $matricule = $prefixe . ($max + 1 + random_int(1, 999999)) . $suffixe;
    } while (db_val("SELECT COUNT(*) FROM eleve WHERE Mat_elv=?", [$matricule]));
    return $matricule;
}

// ── Génération de NIU ────────────────────────────────────────
// Format demandé : $prefixe (par défaut "PMC") + Initial_Etab
// (etablissement.Initial_Etab) + 2 derniers chiffres du DÉBUT de l'année
// scolaire ACTIVE (annee_scolaire.val_annee, même convention que
// gen_matricule() ci-dessus — PAS la date système : une machine à l'heure/
// date fausse ne doit jamais pouvoir décaler le NIU) + numéro d'ordre sur
// 4 chiffres. Exemple (Initial_Etab="JY1", val_annee="2025/2026") :
// PMCJY1250001.
//
// Numéro d'ordre = nombre d'élèves déjà enregistrés cette année scolaire
// (1er élève -> 0001, 59e -> 0059, etc.), calculé par MAX() du numéro déjà
// utilisé cette année +1 — JAMAIS par COUNT(niu) : un COUNT() se décale dès
// qu'un élève est supprimé (le compte diminue) et peut alors régénérer un
// NIU déjà attribué à un élève encore présent en base (collision). MAX() ne
// regarde que les NIU réellement en base : la suite reprend toujours après
// le plus grand numéro encore utilisé, jamais en dessous, donc jamais de
// doublon même après une ou plusieurs suppressions. Repli sur un numéro
// aléatoire à 4 chiffres si malgré tout ce NIU existe déjà (ex. deux
// enregistrements simultanés), même filet de sécurité que gen_matricule().
// Multi-établissement : quand l'annuaire association est présent, le NIU est
// FRAPPÉ AU CENTRAL (séquence globale par préfixe sur jaynitaare_assoc.
// eleve_niu, et non plus la seule table `eleve` locale) — un élève ne peut
// alors avoir qu'un seul NIU quelle que soit l'école. $reserver=true insère
// aussitôt une ligne `eleve_niu` (statut « reserve ») pour verrouiller le
// numéro ; le pré-remplissage du formulaire (form.php) appelle avec
// $reserver=false pour ne PAS créer de réservation orpheline.
// Sans annuaire : comportement mono-école historique (séquence locale).
function gen_niu(string $initial_etab, string $prefixe = 'PMC', bool $reserver = true): string {
    $val_annee = get_annee_active()['val_annee'] ?? '';
    $code_an   = substr(explode('/', $val_annee)[0] ?: $val_annee, 2, 2);
    $base      = $prefixe . strtoupper(trim($initial_etab)) . $code_an;
    $regex     = '^' . preg_quote($base) . '[0-9]{4}$';

    if (function_exists('annuaire_dispo') && annuaire_dispo()) {
        $ecole  = function_exists('ecole_courante') ? ecole_courante() : null;
        $id_e   = $ecole['id'] ?? null;
        $par    = 'ecole:' . ($ecole['code'] ?? '?');
        for ($essai = 0; $essai < 6; $essai++) {
            $max = (int) assoc_val(
                "SELECT MAX(CAST(SUBSTRING(niu, ?) AS UNSIGNED)) FROM eleve_niu WHERE niu REGEXP ?",
                [strlen($base) + 1, $regex]
            );
            $n   = $essai < 3 ? $max + 1 : random_int(1, 9999);
            $niu = $base . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
            if (!$reserver) return $niu;
            try {
                assoc_exec(
                    "INSERT INTO eleve_niu (niu, id_etab_origine, id_etab_courant, statut, cree_par)
                     VALUES (?, ?, ?, 'reserve', ?)",
                    [$niu, $id_e, $id_e, $par]
                );
                assoc_exec(
                    "INSERT INTO eleve_niu_mouvement (niu, id_etab_cible, type, par) VALUES (?, ?, 'creation', ?)",
                    [$niu, $id_e, $par]
                );
                return $niu;
            } catch (\Throwable $e) {
                // collision de clé primaire : le compteur a bougé, on retente
            }
        }
        return $niu; // très improbable : on rend le dernier candidat calculé
    }

    // ── Repli mono-école (annuaire absent) : séquence locale sur `eleve` ──
    $max = (int) db_val(
        "SELECT MAX(CAST(SUBSTRING(niu, ?) AS UNSIGNED)) FROM eleve WHERE niu REGEXP ?",
        [strlen($base) + 1, $regex]
    );
    $niu = $base . str_pad((string)($max + 1), 4, '0', STR_PAD_LEFT);
    if (db_val("SELECT COUNT(*) FROM eleve WHERE niu=?", [$niu])) {
        $niu = $base . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
    }
    return $niu;
}

// ── Adaptateur PDF (primaire/pdf/header_pdf.php vient d'ABZ_MBE) ────────
// pdf_entete() attend des clés (nom_fr, region_fr, boite_postale, logo...)
// différentes de celles du schéma jaynitaare (Nom_Etab_Fr, region_etab_fr,
// boite_postal, logo...) — traduit une seule fois ici, réutilisé par tous
// les futurs générateurs PDF plutôt que de dupliquer le mapping partout.
function etab_pour_pdf(array $etab): array {
    // École secondaire : colonnes déjà nommées comme la sortie attendue
    // (region_fr/departement_fr/arrondissement_fr/nom_fr...) — schéma
    // secondaire (schema_ref_ecole_secondaire.sql), pas de "lieu" séparé
    // (repli sur ville) ni de titre de direction bilingue distinct. Ajouté
    // pour le module PAIEMENT PRIVÉ (secondaire/commun/pdf/prive_*.php, demande
    // explicite du 17/09/2026) — réutilise les mêmes fonctions de rendu
    // génériques (pdf_entete()/pdf_bandeau()/pdf_copyright(), primaire/pdf/header_pdf.php)
    // que le module Finances du primaire, aucun doublon de dessin nécessaire.
    if (function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire') {
        return [
            'nom_fr' => $etab['nom_fr'] ?? '', 'nom_en' => $etab['nom_en'] ?? '', 'sigle' => $etab['sigle'] ?? '',
            'immatriculation' => $etab['immatriculation'] ?? '', 'boite_postale' => $etab['boite_postale'] ?? '',
            'telephone' => $etab['telephone'] ?? '', 'email' => $etab['email'] ?? '', 'ville' => $etab['ville'] ?? '',
            'lieu' => trim((string) ($etab['lieu_edition'] ?? '')) ?: ($etab['ville'] ?? ''),   // lieu d'édition (v30, 01/11/2026)
            'region_fr' => $etab['region_fr'] ?? '', 'departement_fr' => $etab['departement_fr'] ?? '',
            'arrondissement_fr' => $etab['arrondissement_fr'] ?? '',
            'region_en' => $etab['region_en'] ?? '', 'division_en' => $etab['division_en'] ?? '',
            'subdivision_en' => $etab['subdivision_en'] ?? '',
            'chef_etablissement' => $etab['chef_etablissement'] ?? '', 'chef_etablissement_en' => $etab['chef_etablissement_en'] ?? '',
            'logo' => $etab['logo'] ?? '',
        ];
    }
    return [
        'nom_fr'            => $etab['Nom_Etab_Fr'] ?? '',
        'nom_en'            => $etab['Nom_Etab_An'] ?? '',
        'sigle'             => $etab['Initial_Etab'] ?? '',
        'immatriculation'   => $etab['Immatriculation_Etab'] ?? '',
        'boite_postale'     => $etab['boite_postal'] ?? '',
        'telephone'         => $etab['tel_etab'] ?? '',
        'email'             => $etab['email_etab'] ?? '',
        'ville'             => $etab['ville_etab'] ?? '',
        // Localité de signature des documents ("Fait à ..., le ...") : la
        // VILLE de l'établissement en priorité (demande du 01/10/2026 —
        // « Fait à Général » apparaissait avec le lieu-dit), le lieu-dit
        // (etab.lieu_etab, ex. « Bamyanga ») seulement si la ville est vide.
        // Lieu d'édition saisi dans les paramètres (v69, 01/11/2026) en priorité :
        // la ville de l'école n'est pas toujours là où les documents sont faits.
        'lieu'              => trim((string) ($etab['lieu_edition'] ?? '')) ?: (trim((string) ($etab['ville_etab'] ?? '')) ?: ($etab['lieu_etab'] ?? '')),
        'region_fr'         => $etab['region_etab_fr'] ?? '',
        // `departement_fr`/`arrondissement_fr` : colonnes réelles de
        // `etablissement` — pas `delegation_regional_fr`/
        // `delegation_departemental_fr`, qui n'existent plus.
        'departement_fr'    => $etab['departement_fr'] ?? '',
        'arrondissement_fr' => $etab['arrondissement_fr'] ?? '',
        'region_en'         => $etab['region_etab_en'] ?? '',
        'division_en'       => $etab['departement_en'] ?? '',
        'subdivision_en'    => $etab['arrondissement_en'] ?? '',
        'chef_etablissement'=> $etab['fonction_dirigeant_fr'] ?? '',
        'chef_etablissement_en' => $etab['fonction_dirigeant_en'] ?? '',
        'logo'              => $etab['logo'] ?? '',
    ];
}

/**
 * Titre du chef d'établissement pour les documents du personnel, en
 * [français, anglais] : celui saisi dans les paramètres de l'école
 * (fonction_dirigeant_* au primaire, chef_etablissement* au secondaire),
 * sinon « Le Directeur / The Director » (primaire) ou « Le Proviseur /
 * The Principal » (secondaire).  = sortie de etab_pour_pdf().
 */
// ── Changement de chef d'établissement en cours d'année (26/10/2026) ──────
//  Table chef_historique (migrations primaire v67 / secondaire v23) : un chef
//  remplacé garde son titre et sa signature pour les documents de SA période.
//  Les documents d'une période (bulletins, PV, relevés, tableaux d'honneur,
//  statistiques, résultats) se rattachent à un trimestre par leurs paramètres
//  (trim / seq / annee) ; les autres (certificats, reçus…) : chef actuel.
const CHEF_CATEGORIES_PERIODE = ['bulletin', 'pv', 'releve', 'tableau_honneur', 'statistiques', 'resultats'];

function chef_historique_dispo(): bool {
    static $r = [];
    $cle = db_cache_cle('chef_hist');
    return $r[$cle] ??= (bool) db_val("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'chef_historique'");
}
/** 1re année d'une année scolaire « 2026/2027 » ou « 2026-2027 » → 2026 (0 si inconnue). */
function chef_annee_debut(?string $libelle): int { return (int) substr(trim((string) $libelle), 0, 4); }

/** Période [année de début, rang du trimestre] du document généré par cette requête, ou null (= aujourd'hui). 99 = toute l'année. */
function chef_periode_document(): ?array {
    if (!in_array(signature_categorie(), CHEF_CATEGORIES_PERIODE, true)) return null;
    $sec = function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire';
    $trim = (int) ($_GET['trim'] ?? 0); $seq = (int) ($_GET['seq'] ?? 0); $an = (int) ($_GET['annee'] ?? 0);
    try {
        if ($sec) {
            if (!$trim && $seq) $trim = (int) db_val("SELECT id_trim FROM sequence WHERE id=?", [$seq]);
            if ($trim) {
                $t = db_one("SELECT t.ordre, a.libelle FROM trimestre t JOIN annee_scolaire a ON a.id=t.id_annee WHERE t.id=?", [$trim]);
                return $t ? [chef_annee_debut($t['libelle']), (int) $t['ordre']] : null;
            }
            if ($an) { $l = db_val("SELECT libelle FROM annee_scolaire WHERE id=?", [$an]); return $l ? [chef_annee_debut($l), 99] : null; }
            return null;
        }
        if ($trim) {
            $va = db_val("SELECT id_annee FROM trimestre WHERE id_trim=?", [$trim]);
            return $va ? [chef_annee_debut($va), prim_ordre_trimestre($trim)] : null;
        }
    } catch (\Throwable $e) {}
    return null;
}

/** Chef remplacé qui signe le document de cette requête (ligne chef_historique), ou null = chef actuel. */
function chef_archive_document(): ?array {
    static $cache = [];
    if (!chef_historique_dispo() || !($p = chef_periode_document())) return null;
    [$a, $o] = $p;
    $cle = db_cache_cle('chef_doc') . "|$a|$o";
    if (!array_key_exists($cle, $cache)) {
        $cache[$cle] = db_one("SELECT * FROM chef_historique WHERE remplace_annee > ? OR (remplace_annee = ? AND remplace_trim > ?)
                               ORDER BY remplace_annee, remplace_trim LIMIT 1", [$a, $a, $o]);
    }
    return $cache[$cle];
}
/**
 * Enregistre l'arrivée d'un nouveau chef à partir du trimestre ($annee_debut, $ordre) :
 * l'ancien (titre + copie figée de sa signature) passe dans chef_historique, puis
 * $image devient la signature actuelle, enregistrée comme dans Paramètres.
 * Titres vides = inchangés. Appelée par noyau/chef_etablissement.php.
 */
function chef_enregistrer_changement(int $annee_debut, int $ordre, string $image, string $ext, string $titre_fr = '', string $titre_en = '', string $note = ''): void {
    $sec  = type_enseignement_courant() === 'secondaire';
    $base = __DIR__ . '/../assets/uploads';
    $etab = get_etablissement();
    [$ancien_fr, $ancien_en] = titres_chef_pdf($etab);
    $actuel = $sec ? db_val("SELECT fichier FROM signature_titulaire WHERE code='chef_etablissement'") : ($etab['signature'] ?? null);
    $copie = null;
    if ($actuel && is_file("$base/$actuel")) {
        $copie = upload_prefixe_etab() . 'chef_archive_' . date('Ymd_His') . '.' . pathinfo($actuel, PATHINFO_EXTENSION);
        upload_dir_etab($base);
        if (!@copy("$base/$actuel", "$base/$copie")) $copie = null;
    }
    db_exec("INSERT INTO chef_historique (titre_fr, titre_en, signature, remplace_annee, remplace_trim, note) VALUES (?,?,?,?,?,?)",
            [$ancien_fr, $ancien_en, $copie, $annee_debut, $ordre, $note !== '' ? $note : null]);
    if ($sec) {
        $nouveau = upload_prefixe_etab() . 'signature_chef_etablissement.png';
        if (signature_traiter_transparence($image, upload_dir_etab($base) . 'signature_chef_etablissement.png'))
            db_exec("UPDATE signature_titulaire SET fichier=? WHERE code='chef_etablissement'", [$nouveau]);
        if ($titre_fr !== '' || $titre_en !== '')
            db_exec("UPDATE etablissement SET chef_etablissement=COALESCE(NULLIF(?,''),chef_etablissement), chef_etablissement_en=COALESCE(NULLIF(?,''),chef_etablissement_en) WHERE id=?", [$titre_fr, $titre_en, $etab['id']]);
    } else {
        $nouveau = upload_prefixe_etab() . 'signature_directeur.' . $ext;
        $dest = upload_dir_etab($base) . 'signature_directeur.' . $ext;
        if (is_uploaded_file($image) ? move_uploaded_file($image, $dest) : @copy($image, $dest))
            db_exec("UPDATE etablissement SET signature=? WHERE IDEtablissement=?", [$nouveau, $etab['IDEtablissement']]);
        if ($titre_fr !== '' || $titre_en !== '')
            db_exec("UPDATE etablissement SET fonction_dirigeant_fr=COALESCE(NULLIF(?,''),fonction_dirigeant_fr), fonction_dirigeant_en=COALESCE(NULLIF(?,''),fonction_dirigeant_en) WHERE IDEtablissement=?", [$titre_fr, $titre_en, $etab['IDEtablissement']]);
    }
    if (isset($GLOBALS['_db_cache_globales'])) $GLOBALS['_db_cache_globales'] = [];   // get_etablissement() relu
}
/** Chemin absolu de la signature d'un chef remplacé (null s'il n'en avait pas). */
function chef_archive_signature(array $r): ?string {
    if (empty($r['signature'])) return null;
    $c = __DIR__ . '/../assets/uploads/' . $r['signature'];
    return is_file($c) ? $c : null;
}

function titres_chef_pdf(array $etab): array {
    if ($r = chef_archive_document()) {   // document d'une période où l'ancien chef était en poste
        $etab['chef_etablissement'] = $r['titre_fr'] ?? '';
        $etab['chef_etablissement_en'] = $r['titre_en'] ?? '';
    }
    $sec = function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire';
    $casse = fn(string $t): string => mb_convert_case(mb_strtolower(trim($t)), MB_CASE_TITLE);
    $fr = trim((string) ($etab['chef_etablissement'] ?? ''));
    $en = trim((string) ($etab['chef_etablissement_en'] ?? ''));
    return [$fr !== '' ? $casse($fr) : ($sec ? 'Le Proviseur' : 'Le Directeur'),
            $en !== '' ? $casse($en) : ($sec ? 'The Principal' : 'The Director')];
}

/** « Ngaoundéré, » (lieu d'édition, sinon ville / lieu-dit) ou '' si aucun. */
function lieu_signature_pdf(array $etab): string {
    $l = trim((string) (($etab['lieu'] ?? '') ?: ($etab['ville'] ?? '')));
    return $l !== '' ? $l . ', ' : '';
}

/**
 * Lieu d'édition des documents (« Fait à LAM, le … ») : celui des paramètres
 * de l'école, sinon sa ville (01/11/2026 — ex. lycée bilingue de Lam : ville
 * Figuil, documents établis à LAM). À utiliser pour toute mention « fait à » ;
 * l'adresse (B.P. … ville) garde la ville.
 */
function lieu_edition_documents(?array $etab = null): string {
    $etab ??= get_etablissement();
    $l = trim((string) ($etab['lieu_edition'] ?? ''));
    if ($l !== '') return $l;
    if (!array_key_exists('lieu_edition', $etab) && trim((string) ($etab['lieu'] ?? '')) !== '') return trim((string) $etab['lieu']);   // sortie de etab_pour_pdf()
    return trim((string) ($etab['ville'] ?? '')) ?: trim((string) (($etab['ville_etab'] ?? '') ?: ($etab['lieu_etab'] ?? '')));
}

// Chemin de la signature numérique de l'établissement (Directeur — un seul
// signataire dans jaynitaare, contrairement au catalogue multi-signataires
// signature_titulaire d'ABZ_MBE) ou null si non configurée.
function signature_etablissement_chemin(): ?string {
    if ($r = chef_archive_document()) return chef_archive_signature($r);   // chef de la période du document
    $etab = get_etablissement();
    if (empty($etab['signature'])) return null;
    $chemin = __DIR__ . '/../assets/uploads/' . $etab['signature'];
    return is_file($chemin) ? $chemin : null;
}

// Position/taille enregistrée (en % du cadre) pour un type de document donné
// — un seul signataire dans jaynitaare, donc pas de code_signature comme
// dans ABZ_MBE (juste type_document en clé). Retourne $defaut si jamais
// configurée (le document ne casse jamais avant paramétrage).
function signature_position_lookup(string $type_document, array $defaut): array {
    return get_signature_position($type_document, 'chef_etablissement', $defaut);
}

/** Type sous lequel la position est enregistrée : un bulletin et les bulletins de toute la classe partagent la leur. */
function signature_type_position(string $type): string {
    return str_starts_with($type, 'bulletin_') ? preg_replace('/_classe$/', '', $type) : $type;
}

/** Libellé d'un signataire dans la fenêtre de réglage. */
function signature_libelle(string $code): string {
    return ['chef_etablissement' => "Chef d'établissement", 'censeur' => 'Censeur / Responsable pédagogique', 'intendant' => 'Intendant',
            'professeur_principal' => 'Professeur principal', 'president_apee' => "Président de l'APEE", 'tresorier_apee' => "Trésorier de l'APEE",
            'surveillant_general' => 'Surveillant général', 'secretaire' => 'Secrétaire'][$code] ?? $code;
}

/**
 * Pose une signature dans un document (FPDF ou TCPDF), à la position enregistrée
 * pour ce type de document et ce signataire, sinon à $defaut (en % du cadre, mm).
 * Point de passage unique. En mode réglage (signature_pos=1), rien n'est dessiné :
 * l'emplacement est annoncé à la fenêtre de réglage (première occurrence seulement,
 * un type partage sa position sur toutes ses copies).
 */
function signature_poser($pdf, ?string $chemin, string $type, string $code, float $fx, float $fy, float $fw, float $fh, array $defaut): void {
    if (!$chemin || !is_file($chemin)) return;
    // Signature au choix : un lien public (QR code) ou l'espace parents ne peut pas la demander.
    $cat = signature_categorie();
    if ($cat !== null && !signature_politique()[$cat] && !est_connecte()
        && !(function_exists('est_visite_association') && est_visite_association())) return;
    $pos = get_signature_position($type, $code, $defaut);
    $x = $fx + $fw * (float) $pos['x_pct'] / 100;
    $y = $fy + $fh * (float) $pos['y_pct'] / 100;
    $w = $fw * (float) $pos['w_pct'] / 100;
    $h = $pos['h_pct'] !== null ? $fh * (float) $pos['h_pct'] / 100 : 0;
    if (($_GET['signature_pos'] ?? '') !== '1') { $pdf->Image($chemin, $x, $y, $w, $h); return; }

    static $liste = [];
    $type = signature_type_position($type);
    if (isset($liste["$type|$code"]) || headers_sent()) return;
    $racine = str_replace('\\', '/', (string) realpath(__DIR__ . '/../assets/uploads')) . '/';
    $image  = str_replace('\\', '/', (string) realpath($chemin));
    if (!str_starts_with($image, $racine)) return;
    $liste["$type|$code"] = [
        'type' => $type, 'code' => $code, 'libelle' => signature_libelle($code),
        'image' => substr($image, strlen($racine)) . '?v=' . filemtime($chemin),
        'page' => $pdf->PageNo(), 'pw' => round($pdf->GetPageWidth(), 2), 'ph' => round($pdf->GetPageHeight(), 2),
        'cadre' => array_map(fn($v) => round($v, 3), [$fx, $fy, $fw, $fh]),
        'x' => round($x, 3), 'y' => round($y, 3), 'w' => round($w, 3),
    ];
    header('X-Signatures: ' . base64_encode(json_encode(array_values($liste), JSON_UNESCAPED_UNICODE)));
}

// ── Photo élève (BLOB) ──────────────────────────────────────
// Décode une image envoyée en base64 (upload classique relu en JS, ou
// recadrage Cropper.js) en binaire prêt à écrire dans eleve.Photo_elv.
// Retourne null si absente/invalide/trop grande (2 Mo max, même limite
// qu'ABZ_MBE pour sauver_photo()).
function decoder_photo_b64(?string $photo_b64): ?string {
    if (empty($photo_b64) || !str_starts_with($photo_b64, 'data:image/')) return null;
    if (!preg_match('/data:image\/(\w+);base64,(.+)/s', $photo_b64, $m)) return null;
    $data = base64_decode($m[2]);
    if (!$data || strlen($data) > 2 * 1024 * 1024) return null;
    return $data;
}

/**
 * Photo recadrée reçue par POST : de préférence comme vrai FICHIER
 * (multipart, champ $champ_fichier — Blob JPEG envoyé par le navigateur),
 * sinon l'ancien champ texte base64 $champ_b64. Le texte base64 (plusieurs
 * centaines de Ko de « data:image/jpeg;base64,… ») est bloqué en 403 par
 * le pare-feu ModSecurity de certains hébergeurs mutualisés (Camoo,
 * constaté le 02/10/2026) alors qu'un fichier passe. Binaire ou null.
 */
function photo_postee(string $champ_fichier = 'photo_fichier', string $champ_b64 = 'photo_b64'): ?string {
    $f = $_FILES[$champ_fichier] ?? null;
    if ($f && ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && is_uploaded_file($f['tmp_name'])) {
        if ($f['size'] <= 0 || $f['size'] > 2 * 1024 * 1024) return null;
        $data = file_get_contents($f['tmp_name']);
        return $data !== false && $data !== '' ? $data : null;
    }
    // Secours hexadécimal (assets/js/photos-eleves.js, après un 403 du pare-feu).
    $hex = $_POST['photo_hex'] ?? '';
    if (is_string($hex) && $hex !== '' && strlen($hex) % 2 === 0 && strlen($hex) <= 4 * 1024 * 1024 && ctype_xdigit($hex)) {
        $data = hex2bin($hex);
        return $data !== false && $data !== '' ? $data : null;
    }
    return decoder_photo_b64($_POST[$champ_b64] ?? null);
}

/**
 * Journalise un mouvement de classe d'un élève (table mouvement_classe,
 * migration v60) : 'inscription' (première classe de l'année),
 * 'changement' (passage d'une classe à une autre en cours d'année),
 * 'retrait' (désinscription de l'année). Jamais bloquant : base pas encore
 * migrée -> rien n'est enregistré, l'inscription elle-même se fait quand même.
 */
function journaliser_mouvement_classe(int $id_eleve, string $val_annee, ?int $avant, ?int $apres, string $type): void {
    if ($avant !== null && $avant === $apres) return;   // pas de mouvement réel
    try {
        db_exec("INSERT INTO mouvement_classe (id_eleve, val_annee, classe_avant, classe_apres, type_mvt, date_mvt, auteur)
                 VALUES (?, ?, ?, ?, ?, NOW(), ?)",
                [$id_eleve, $val_annee, $avant, $apres, $type, $_SESSION['user']['login'] ?? null]);
    } catch (\Throwable $e) {
        // table absente (migration v60 non appliquée) : historique non tenu
    }
}

// ── Dossier élève (pièces jointes) ──────────────────────────

function libelle_type_dossier(string $type): string {
    return (($__m6 = $type) === 'acte_naissance' ? ('Acte de naissance')
        : ($__m6 === 'carnet_vaccination' ? ('Carnet de vaccination')
        : ($__m6 === 'bulletin' ? ('Bulletin')
        : ($__m6 === 'document_transfert' ? ('Document de transfert')
        : ($__m6 === 'photo_4x4' ? ('Photo 4×4')
        : ('Autre document'))))));
}

// Sauvegarde un scan (PDF ou image) uploadé dans assets/uploads/dossiers_eleves/,
// avec validation MIME réelle (finfo, pas l'extension déclarée) — mêmes
// contrôles que sauver_photo(), format supplémentaire (PDF), 750 Ko max.
// Retourne le nom de fichier généré, ou null si absent/invalide.
function sauver_document_dossier(string $champ_fichier): ?string {
    if (empty($_FILES[$champ_fichier]['tmp_name']) || $_FILES[$champ_fichier]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $ext_ok = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf'];
    $ext    = strtolower(pathinfo($_FILES[$champ_fichier]['name'], PATHINFO_EXTENSION));
    $fi     = finfo_open(FILEINFO_MIME_TYPE);
    $mime   = finfo_file($fi, $_FILES[$champ_fichier]['tmp_name']);
    if (!isset($ext_ok[$ext]) || $ext_ok[$ext] !== $mime || $_FILES[$champ_fichier]['size'] > 750 * 1024) {
        return null;
    }
    // Nom aléatoire + sous-dossier par école (multi-établissement) : le
    // chemin relatif « <code>/doc_xxx.ext » est stocké dans dossier_eleve.fichier,
    // les lecteurs (dossier_fichier.php / dossier_supprimer.php) le concatènent
    // tel quel à assets/uploads/dossiers_eleves/.
    $base = __DIR__ . '/../assets/uploads/dossiers_eleves';
    $dir  = upload_dir_etab($base);
    $fichier = bin2hex(random_bytes(10)) . '.' . $ext;
    move_uploaded_file($_FILES[$champ_fichier]['tmp_name'], $dir . 'doc_' . $fichier);
    return upload_prefixe_etab() . 'doc_' . $fichier;
}

// Vérifie qu'un BLOB est réellement une image décodable — nécessaire car le
// legacy jaynitaare a un bug connu (form_info_complementaire.php écrivait
// parfois la date de naissance formatée dans Photo_elv au lieu de laisser la
// photo intacte) : certaines lignes "Photo_elv IS NOT NULL" ne contiennent
// en réalité qu'une chaîne de quelques octets ("27/07/2019"), pas une image.
// Sans ce filtre, FPDF::Image() lève une exception fatale à la génération
// d'un PDF pour un tel élève.
function blob_est_image(?string $blob): bool {
    if ($blob === null || $blob === '') return false;
    $fi   = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_buffer($fi, $blob);
    return $mime !== false && str_starts_with($mime, 'image/');
}

// Écrit Photo_elv dans un fichier temporaire pour FPDF::Image() (qui a
// besoin d'un chemin de fichier, pas de données binaires en mémoire) —
// retourne null si absente ou invalide (voir blob_est_image()), auquel cas
// l'appelant doit dessiner un cadre vide/placeholder à la place.
function photo_eleve_fichier_temp(?string $blob, int $id_eleve): ?string {
    if (!blob_est_image($blob)) return null;
    $fi  = finfo_open(FILEINFO_MIME_TYPE);
    $ext = (($__m5 = finfo_buffer($fi, $blob)) === 'image/png' ? ('png')
        : ($__m5 === 'image/webp' ? ('webp')
        : ('jpg')));
    $chemin = sys_get_temp_dir() . '/jn_photo_' . $id_eleve . '.' . $ext;
    file_put_contents($chemin, $blob);
    return $chemin;
}

// Photo d'un élève : Photo_elv est stockée en BLOB dans la base (héritage de
// l'ancien système), pas en fichier — servie via primaire/pages/eleves/photo.php.
// Repli sur un avatar générique garçon/fille selon le sexe si absente, même
// logique que ABZ_MBE (assets/img/avatars/garcon.png|fille.png). $id_eleve
// est la vraie clé technique de l'élève (voir migration id_eleve) — jamais
// Mat_elv (matricule, purement un champ métier affiché).
function url_photo_eleve(int $id_eleve, bool $a_photo, string $sexe): string {
    if ($a_photo) return APP_URL . '/primaire/pages/eleves/photo.php?id=' . $id_eleve;
    $avatar = (stripos($sexe, 'F') === 0) ? 'fille.png' : 'garcon.png';
    return APP_URL . '/assets/img/avatars/' . $avatar;
}

// ══════════════════════════════════════════════════════════════════
// Moteur de calcul secondaire (moyennes/mentions/résultats/signatures/
// paiements/notifications/demandes) — porté depuis LAM_ABZ/fonctions.php
// le 16/09/2026 (étape 10, vérification module par module de la copie en
// masse). Fonctions purement secondaire, aucun branchement primaire/
// secondaire nécessaire (LAM_ABZ EST déjà le schéma secondaire).
// ══════════════════════════════════════════════════════════════════
// ==== eleve_solde_obligation ====
// Solde restant dû pour un élève sur une obligation donnée, pour une année.
function eleve_solde_obligation(int $id_eleve, int $id_obligation, int $id_annee): float {
    $montant = (float) db_val("SELECT montant FROM obligation_frais WHERE id = ?", [$id_obligation]);
    $paye    = (float) db_val(
        "SELECT COALESCE(SUM(montant),0) FROM paiement_frais WHERE id_eleve=? AND id_obligation=? AND id_annee=?",
        [$id_eleve, $id_obligation, $id_annee]
    );
    return round($montant - $paye, 2);
}

// ==== eleve_obligations_annee ====
// cycle de son niveau, ou son niveau précis), avec solde calculé par ligne.
function eleve_obligations_annee(int $id_eleve, string $code_niveau, int $id_annee): array {
    $id_cycle = db_val("SELECT id_cycle FROM niveau WHERE code_niveau = ?", [$code_niveau]);
    $obligations = db_all(
        "SELECT * FROM obligation_frais
         WHERE id_annee=? AND actif=1
           AND (portee='etablissement' OR (portee='cycle' AND id_cycle=?) OR (portee='niveau' AND code_niveau=?))
         ORDER BY libelle",
        [$id_annee, $id_cycle, $code_niveau]
    );
    foreach ($obligations as &$o) {
        $paye = (float) db_val(
            "SELECT COALESCE(SUM(montant),0) FROM paiement_frais WHERE id_eleve=? AND id_obligation=? AND id_annee=?",
            [$id_eleve, $o['id'], $id_annee]
        );
        $o['paye']  = $paye;
        $o['solde'] = round((float)$o['montant'] - $paye, 2);
    }
    unset($o);
    return $obligations;
}

// ==== generer_numero_recu ====
// (jamais recalculé à l'impression — voir prompt_continuite pour le bug MANWI évité).
function generer_numero_recu(int $id_annee): string {
    $libelle = db_val("SELECT libelle FROM annee_scolaire WHERE id = ?", [$id_annee]) ?: date('Y');
    preg_match('/(\d{4})\D*(\d{4})?$/', (string)$libelle, $m);
    $aa   = substr($m[2] ?? ($m[1] ?? date('Y')), -2);
    $next = (int) db_val("SELECT COUNT(*) + 1 FROM paiement_frais WHERE id_annee = ?", [$id_annee]);
    do {
        $numero = str_pad((string)$next, 4, '0', STR_PAD_LEFT) . '/' . $aa;
        $existe = db_val("SELECT COUNT(*) FROM paiement_frais WHERE numero_recu = ?", [$numero]);
        $next++;
    } while ($existe);
    return $numero;
}

// ==== get_reglage_paiement ====
// get_reglage_mention_bulletin() (jamais de casse avant configuration).
function get_reglage_paiement(int $id_annee): array {
    $defaut = [
        'montant_frais_operateur' => 200.0,
        'couleur_fond_1' => '#FFF6C8', 'couleur_fond_2' => '#FFCDD2', 'couleur_fond_3' => '#CDE8CD',
    ];
    $r = db_one("SELECT * FROM reglage_paiement WHERE id_annee = ?", [$id_annee]);
    return $r ? array_merge($defaut, array_intersect_key($r, $defaut)) : $defaut;
}

// ==== xl_safe ====
// Neutralise l'injection de formule Excel/CSV (OWASP) sur une cellule
// PhpSpreadsheet dont le contenu vient d'un champ texte libre saisi par un
// utilisateur (observation, motif, raison, nom, adresse, etc.) : si la chaîne
// commence par =, +, -, @ (ou tabulation/retour chariot), Excel/LibreOffice
// peut l'interpréter comme une formule à l'ouverture chez un autre membre du
// personnel. Préfixée d'une apostrophe, elle s'affiche comme texte brut, sans
// rien changer visuellement (l'apostrophe n'apparaît pas dans la cellule).
// Ne touche jamais les valeurs non-chaîne (int/float/null/RichText/objets) —
// utilisée uniquement sur les valeurs qui PEUVENT être du texte libre, jamais
// sur des libellés fixes écrits en dur dans le code (jamais dangereux).
function xl_safe($valeur) {
    if (!is_string($valeur) || $valeur === '') return $valeur;
    return preg_match('/^[=+\-@\t\r]/', $valeur) ? ("'" . $valeur) : $valeur;
}

// ==== hex_vers_rgb ====
// valeur stockée est invalide (ne casse jamais l'affichage du reçu).
function hex_vers_rgb(string $hex): array {
    $hex = ltrim($hex, '#');
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) return [255, 255, 255];
    return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
}

// ==== nombre_en_lettres_fcfa ====
// dizaines irrégulières (soixante-dix, quatre-vingt(s), quatre-vingt-dix).
function nombre_en_lettres_fcfa(float $montant): string {
    if (function_exists('bulletin_en') && bulletin_en()) return nombre_en_lettres_anglais($montant);   // reçu de la section anglophone
    $n = (int) round($montant);
    if ($n === 0) return 'zéro';
    $negatif = $n < 0;
    $n = abs($n);

    $unites = ['', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf',
               'dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize',
               'dix-sept', 'dix-huit', 'dix-neuf'];
    $dizaines = ['', '', 'vingt', 'trente', 'quarante', 'cinquante', 'soixante', '', 'quatre-vingt', ''];

    // 0-99
    $lettres_deux_chiffres = function (int $x) use ($unites, $dizaines): string {
        if ($x < 20) return $unites[$x];
        $d = intdiv($x, 10);
        $u = $x % 10;
        if ($d === 7 || $d === 9) { // soixante-dix / quatre-vingt-dix (60-79, 90-99 basés sur 60/80 + 10-19)
            $base = $d === 7 ? 'soixante' : 'quatre-vingt';
            return $u === 0 ? $base . '-dix' : $base . '-' . $unites[10 + $u];
        }
        if ($u === 0) return $dizaines[$d] . ($d === 8 ? 's' : '');
        if ($u === 1 && $d !== 8) return $dizaines[$d] . '-et-un';
        return $dizaines[$d] . '-' . $unites[$u];
    };

    // 0-999 — "cent" reste ici toujours invariable (jamais "deux cents"),
    // conforme à l'orthographe déjà utilisée par les documents MANWI repris
    // à l'identique (ex. "7700" → "sept mille sept cent", pas "...cents").
    $lettres_trois_chiffres = function (int $x) use ($lettres_deux_chiffres): string {
        $c = intdiv($x, 100);
        $reste = $x % 100;
        if ($c === 0) return $lettres_deux_chiffres($reste);
        $mot_cent = $c === 1 ? 'cent' : $lettres_deux_chiffres($c) . ' cent';
        return $reste === 0 ? $mot_cent : $mot_cent . ' ' . $lettres_deux_chiffres($reste);
    };

    $groupes = [
        [1_000_000_000, 'milliard'],
        [1_000_000,     'million'],
        [1_000,         'mille'],
    ];

    $parties = [];
    foreach ($groupes as [$valeur, $mot]) {
        $q = intdiv($n, $valeur);
        $n %= $valeur;
        if ($q === 0) continue;
        if ($mot === 'mille') {
            $parties[] = $q === 1 ? 'mille' : $lettres_trois_chiffres($q) . ' mille';
        } else {
            $parties[] = ($q === 1 ? 'un' : $lettres_trois_chiffres($q)) . ' ' . $mot . ($q > 1 ? 's' : '');
        }
    }
    if ($n > 0 || !$parties) $parties[] = $lettres_trois_chiffres($n);

    return ucfirst(trim(($negatif ? 'moins ' : '') . implode(' ', $parties)));
}

// ==== get_reglage_mention_bulletin ====
// pour l'année, pour que le bulletin ne casse jamais avant paramétrage.
function get_reglage_mention_bulletin(int $id_annee): array {
    $defaut = [
        'moy_tableau_honneur'        => 12.0,
        'heures_max_tableau_honneur' => 8,
        'moy_encouragement'          => 14.0,
        'moy_felicitation'           => 15.0,
        'moy_avert_travail_min'      => 5.0,
        'moy_avert_travail_max'      => 7.3,
        'moy_blame_travail_max'      => 5.0,
        'heures_avert_conduite_min'  => 5,
        'heures_avert_conduite_max'  => 10,
        'heures_blame_conduite_min'  => 10,
    ];
    $r = db_one("SELECT * FROM reglage_mention_bulletin WHERE id_annee = ?", [$id_annee]);
    return $r ? array_merge($defaut, array_intersect_key($r, $defaut)) : $defaut;
}

// ==== bulletin_tableau_honneur ====
function bulletin_tableau_honneur(float $moy, float $heur, array $r): string {
    if ($moy >= $r['moy_tableau_honneur'] && $heur <= $r['heures_max_tableau_honneur']) return 'Oui';
    if ($moy >= $r['moy_tableau_honneur']) return 'Refuse';
    return '---';
}

// ==== bulletin_encouragement ====
function bulletin_encouragement(float $moy, float $heur, array $r): string {
    return (bulletin_tableau_honneur($moy, $heur, $r) === 'Oui' && $moy >= $r['moy_encouragement']) ? 'Oui' : '---';
}

// ==== bulletin_felicitation ====
function bulletin_felicitation(float $moy, float $heur, array $r): string {
    return (bulletin_tableau_honneur($moy, $heur, $r) === 'Oui' && $moy >= $r['moy_felicitation']) ? 'Oui' : '---';
}

// ==== bulletin_avert_travail ====
function bulletin_avert_travail(float $moy, array $r): string {
    return ($moy >= $r['moy_avert_travail_min'] && $moy <= $r['moy_avert_travail_max']) ? 'Oui' : '---';
}

// ==== bulletin_blame_travail ====
function bulletin_blame_travail(float $moy, array $r): string {
    return ($moy < $r['moy_blame_travail_max']) ? 'Oui' : '---';
}

// ==== bulletin_avert_conduite ====
function bulletin_avert_conduite(float $heur, array $r): string {
    return ($heur >= $r['heures_avert_conduite_min'] && $heur < $r['heures_avert_conduite_max']) ? 'OUI' : '---';
}

// ==== bulletin_blame_conduite ====
function bulletin_blame_conduite(float $heur, array $r): string {
    return ($heur >= $r['heures_blame_conduite_min']) ? 'OUI' : '---';
}

// ==== eleve_absence_trimestre ====
// donné, lues dans la table `absence` (alimentée par primaire/pages/discipline/index.php).
function &_cache_absences_trim(): array {
    static $cache = ['groupes' => [], 'valeurs' => []];
    return $cache;
}

// Précharge en UNE requête groupée les heures d'absence de TOUS les élèves
// d'une classe pour un trimestre (porté d'ABZ_MBE) — à appeler avant une
// boucle sur les élèves (bulletins de classe du technique). Sans appel
// préalable, eleve_absence_trimestre() garde son chemin à 1 requête.
function precharger_absences_trimestre(int $id_classe, string $val_annee, int $id_trim): void {
    $cache      = &_cache_absences_trim();
    $cle_groupe = "$id_classe:$val_annee:$id_trim";
    if (!empty($cache['groupes'][$cle_groupe])) return;
    $rows = db_all(
        "SELECT mat_elv, SUM(nbre_heure_jus) AS jus, SUM(nbre_heure_non_jus) AS non_jus
         FROM absence WHERE id_trim=? AND IDClasses=? AND val_annee=? GROUP BY mat_elv",
        [$id_trim, $id_classe, $val_annee]
    );
    foreach ($rows as $r) {
        $jus = (float)($r['jus'] ?? 0); $non_jus = (float)($r['non_jus'] ?? 0);
        $cache['valeurs']["$cle_groupe:{$r['mat_elv']}"] = ['jus' => $jus, 'non_jus' => $non_jus, 'total' => $jus + $non_jus];
    }
    $cache['groupes'][$cle_groupe] = true;
}

function eleve_absence_trimestre(string $matricule, int $id_trim, int $id_classe, string $val_annee): array {
    $cache      = &_cache_absences_trim();
    $cle_groupe = "$id_classe:$val_annee:$id_trim";
    if (!empty($cache['groupes'][$cle_groupe])) {
        return $cache['valeurs']["$cle_groupe:$matricule"] ?? ['jus' => 0.0, 'non_jus' => 0.0, 'total' => 0.0];
    }
    $r = db_one(
        "SELECT SUM(nbre_heure_jus) AS jus, SUM(nbre_heure_non_jus) AS non_jus
         FROM absence WHERE mat_elv=? AND id_trim=? AND IDClasses=? AND val_annee=?",
        [$matricule, $id_trim, $id_classe, $val_annee]
    );
    $jus     = (float)($r['jus']     ?? 0);
    $non_jus = (float)($r['non_jus'] ?? 0);
    return ['jus' => $jus, 'non_jus' => $non_jus, 'total' => $jus + $non_jus];
}

// ==== eleve_absence_annuelle ====
// pour un futur bulletin/rapport annuel — non branché ailleurs pour l'instant).
function eleve_absence_annuelle(string $matricule, int $id_classe, int $id_annee): array {
    $val_annee  = (string) db_val("SELECT libelle FROM annee_scolaire WHERE id = ?", [$id_annee]);
    $trimestres = db_all("SELECT id FROM trimestre WHERE id_annee = ? ORDER BY ordre", [$id_annee]);
    $par_trim = []; $tot_jus = 0; $tot_non_jus = 0;
    foreach ($trimestres as $t) {
        $a = eleve_absence_trimestre($matricule, (int)$t['id'], $id_classe, $val_annee);
        $par_trim[(int)$t['id']] = $a;
        $tot_jus += $a['jus']; $tot_non_jus += $a['non_jus'];
    }
    return ['par_trimestre' => $par_trim, 'jus' => $tot_jus, 'non_jus' => $tot_non_jus, 'total' => $tot_jus + $tot_non_jus];
}

// ── Photos des élèves du SECONDAIRE, stockées EN BASE (migration secondaire
//    v9, 03/10/2026) — même principe que le primaire (eleve.Photo_elv) :
//    eleve.photo_bin = l'image ; eleve.photo = 'bd' quand elle est en base,
//    ou l'ancien nom de fichier (assets/uploads/eleves/) tant qu'elle n'est
//    pas convertie. Conversion automatique au premier accès. ──────────────

/** La colonne eleve.photo_bin existe-t-elle (migration v9 appliquée) ? */
function photo_sec_en_base(): bool {
    static $c = [];
    $k = db_cache_cle('photo_bin');
    if (!isset($c[$k])) {
        try { $c[$k] = (bool) db_val("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'eleve' AND column_name = 'photo_bin'"); }
        catch (\Throwable $e) { $c[$k] = false; }
    }
    return $c[$k];
}

/**
 * Image (binaire) de la photo d'un élève du secondaire, ou null. Une photo
 * encore en fichier est copiée en base au passage, puis son fichier supprimé
 * (jamais bloquant : en lecture seule ou si l'écriture échoue, on renvoie
 * simplement l'image du fichier).
 */
function photo_sec_binaire(int $id): ?string {
    $en_base = photo_sec_en_base();
    $r = db_one($en_base ? "SELECT photo, photo_bin FROM eleve WHERE id=?" : "SELECT photo FROM eleve WHERE id=?", [$id]);
    if (!$r) return null;
    if ($en_base && !empty($r['photo_bin'])) return $r['photo_bin'];
    $nom = (string) ($r['photo'] ?? '');
    if ($nom === '' || $nom === 'bd' || basename($nom) !== $nom || !is_file(UPLOAD_DIR . $nom)) return null;
    $bin = (string) @file_get_contents(UPLOAD_DIR . $nom);
    if ($bin === '') return null;
    if ($en_base) {
        try {
            db_exec("UPDATE eleve SET photo_bin=?, photo='bd' WHERE id=?", [$bin, $id]);
            if ((int) db_val("SELECT COUNT(*) FROM eleve WHERE photo=?", [$nom]) === 0) @unlink(UPLOAD_DIR . $nom);
        } catch (\Throwable $e) { /* conversion reportée au prochain accès */ }
    }
    return $bin;
}

/** L'élève (ligne avec la colonne `photo`) a-t-il une photo ? Sans requête supplémentaire. */
function photo_sec_presente(?string $photo): bool {
    $photo = (string) $photo;
    return $photo === 'bd' || ($photo !== '' && basename($photo) === $photo && is_file(UPLOAD_DIR . $photo));
}

/** URL d'affichage (page protégée par connexion) ou avatar générique. */
function url_photo_eleve_sec(int $id, bool $a_photo, string $sexe): string {
    if ($a_photo) return APP_URL . '/secondaire/commun/pages/eleves/photo.php?id=' . $id;
    return APP_URL . '/assets/img/avatars/' . (stripos($sexe, 'F') === 0 ? 'fille.png' : 'garcon.png');
}

/**
 * Chemin d'un fichier TEMPORAIRE contenant la photo (pour les PDF : FPDF
 * attend un fichier), supprimé en fin de requête ; '' si pas de photo.
 */
function photo_sec_fichier_tmp(int $id): string {
    $bin = photo_sec_binaire($id);
    if ($bin === null) return '';
    $info = @getimagesizefromstring($bin);
    $ext = ($info && $info[2] === IMAGETYPE_PNG) ? 'png' : 'jpg';
    $tmp = tempnam(sys_get_temp_dir(), 'phsec_');
    if ($tmp === false) return '';
    @unlink($tmp);
    $tmp .= '.' . $ext;
    if (@file_put_contents($tmp, $bin) === false) return '';
    register_shutdown_function(fn() => @unlink($tmp));
    return $tmp;
}

// ==== sauver_photo ====
// Retourne le nom du fichier ou null
function sauver_photo(?string $photo_b64): ?string {
    // Base64 (depuis Cropper.js)
    if (!empty($photo_b64) && str_starts_with($photo_b64, 'data:image/')) {
        if (preg_match('/data:image\/(\w+);base64,(.+)/s', $photo_b64, $m)) {
            $ext  = strtolower($m[1]) === 'png' ? 'png' : 'jpg';
            $data = base64_decode($m[2]);
            if ($data && strlen($data) <= 2 * 1024 * 1024) {
                $nom = 'elv_' . bin2hex(random_bytes(8)) . '.' . $ext;
                file_put_contents(UPLOAD_DIR . $nom, $data);
                return $nom;
            }
        }
        return null;
    }
    // Upload classique
    if (!empty($_FILES['photo']['tmp_name']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $ext_ok = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $ext    = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        $fi     = finfo_open(FILEINFO_MIME_TYPE);
        $mime   = finfo_file($fi, $_FILES['photo']['tmp_name']);
        if (isset($ext_ok[$ext]) && $ext_ok[$ext] === $mime && $_FILES['photo']['size'] <= 2 * 1024 * 1024) {
            $nom = 'elv_' . bin2hex(random_bytes(8)) . '.' . $ext;
            move_uploaded_file($_FILES['photo']['tmp_name'], UPLOAD_DIR . $nom);
            return $nom;
        }
    }
    return null;
}

// ==== get_signature_titulaires ====
// (INTENDANT) — voir primaire/pdf/header_pdf.php::pdf_signature_appliquer().
function get_signature_titulaires(): array {
    $rows = db_all("SELECT * FROM signature_titulaire");
    $out = [];
    foreach ($rows as $r) $out[$r['code']] = $r;
    return $out;
}

// ==== signature_chemin ====
function signature_chemin(string $code): ?string {
    if ($code === 'chef_etablissement' && ($r = chef_archive_document())) return chef_archive_signature($r);   // chef de la période du document
    // Base primaire : pas de catalogue de signataires, seulement la signature de l'établissement.
    if (!db_colonne_existe('signature_titulaire', 'fichier')) return $code === 'chef_etablissement' ? signature_etablissement_chemin() : null;
    $fichier = db_val("SELECT fichier FROM signature_titulaire WHERE code=?", [$code]);
    if (empty($fichier)) return null;
    $chemin = __DIR__ . '/../assets/uploads/' . $fichier;
    return is_file($chemin) ? $chemin : null;
}

// ==== signature_configuree ====
function signature_configuree(string $code): bool {
    return signature_chemin($code) !== null;
}

/** Au moins une signature numérique est enregistrée dans cette école (barre « Signature » de l'aperçu). */
function signature_disponible(): bool {
    try {
        if (signature_etablissement_chemin()) return true;
        if (!db_colonne_existe('signature_titulaire', 'fichier')) return false;
        foreach (db_all("SELECT code FROM signature_titulaire WHERE fichier IS NOT NULL AND fichier<>''") as $r) {
            if (signature_chemin((string) $r['code'])) return true;
        }
    } catch (\Throwable $e) {}
    return false;
}

// ==== signature_role_autorisee ====
// role_gestion (superviseur de dernier recours).
function signature_role_autorisee(string $code, string $role): bool {
    if ($role === 'ADMIN') return true;
    return (get_signature_titulaires()[$code]['role_gestion'] ?? null) === $role;
}

// ==== signature_chemin_enseignant ====
// signature, pas un rôle fixe unique).
function signature_chemin_enseignant(string $matricule_ens): ?string {
    $fichier = db_val("SELECT signature FROM enseignant WHERE matricule_ens=?", [$matricule_ens]);
    if (empty($fichier)) return null;
    $chemin = __DIR__ . '/../assets/uploads/' . $fichier;
    return is_file($chemin) ? $chemin : null;
}

// ==== signature_chemin_pp_classe ====
// convention que enseignat_principal.val_annee ailleurs dans le projet).
function signature_chemin_pp_classe(int $id_classe, string $val_annee): ?string {
    $mat = db_val("SELECT matricule_ens FROM enseignat_principal WHERE IDClasses=? AND val_annee=?", [$id_classe, $val_annee]);
    return $mat ? signature_chemin_enseignant($mat) : null;
}

// ==== signature_traiter_transparence ====
// et rendu opaque, d'où un fond noir au lieu de transparent à l'affichage.
function signature_traiter_transparence(string $chemin_source, string $chemin_dest, int $seuil_haut = 245, int $seuil_bas = 200): bool {
    $src = @imagecreatefromstring(file_get_contents($chemin_source));
    if (!$src) return false;
    imagealphablending($src, false);
    imagesavealpha($src, true);
    $w = imagesx($src); $h = imagesy($src);
    $dst = imagecreatetruecolor($w, $h);
    imagesavealpha($dst, true);
    imagealphablending($dst, false);
    $vide = imagecolorallocatealpha($dst, 255, 255, 255, 127);
    imagefill($dst, 0, 0, $vide);
    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            $rgba = imagecolorat($src, $x, $y);
            $alpha_src = ($rgba >> 24) & 0x7F;
            $r = ($rgba >> 16) & 0xFF; $g = ($rgba >> 8) & 0xFF; $b = $rgba & 0xFF;
            $luminosite = ($r + $g + $b) / 3;
            if ($luminosite >= $seuil_haut) {
                $alpha_blanc = 127;
            } elseif ($luminosite <= $seuil_bas) {
                $alpha_blanc = 0;
            } else {
                $alpha_blanc = (int) round(127 * ($luminosite - $seuil_bas) / ($seuil_haut - $seuil_bas));
            }
            $alpha = max($alpha_src, $alpha_blanc);
            imagesetpixel($dst, $x, $y, imagecolorallocatealpha($dst, $r, $g, $b, $alpha));
        }
    }
    // PNG_FILTER_NONE (pas de filtrage adaptatif par ligne) : le lecteur PNG
    // de primaire/pdf/fpdf.php (bibliothèque à ne pas modifier) ne décode pas les
    // filtres de scanline PNG (Sub/Up/Average/Paeth) — avec le filtrage
    // adaptatif par défaut de GD, la majorité des lignes d'une image
    // détaillée (signature scannée) sont filtrées autrement que "None" et le
    // canal alpha/couleur ressort corrompu (fond noir au lieu de transparent).
    // Forcer "None" partout élimine le problème à la source, fichier plus
    // gros mais toujours largement raisonnable pour une signature.
    $ok = imagepng($dst, $chemin_dest, -1, PNG_FILTER_NONE);
    return $ok;
}

// ==== get_signature_position ====
// n'a encore été enregistrée pour ce document précis.
function get_signature_position(string $type_document, string $code, array $defaut): array {
    // Base primaire : pas de code_signature (un seul signataire) ; un autre
    // signataire que le chef y garde sa position par défaut.
    $type_document = signature_type_position($type_document);
    if (db_colonne_existe('signature_position', 'code_signature')) {
        $pos = db_one(
            "SELECT x_pct, y_pct, w_pct, h_pct FROM signature_position WHERE type_document=? AND code_signature=?",
            [$type_document, $code]
        );
    } else {
        $pos = $code === 'chef_etablissement'
            ? db_one("SELECT x_pct, y_pct, w_pct, h_pct FROM signature_position WHERE type_document=?", [$type_document]) : null;
    }
    return $pos ?: $defaut;
}

// ==== notifier ====
/** Crée une notification pour un utilisateur donné. */
function notifier(int $id_utilisateur, string $message, string $lien = ''): void {
    if (!$id_utilisateur) return;
    db_exec("INSERT INTO notification (id_utilisateur, message, lien) VALUES (?,?,?)",
            [$id_utilisateur, $message, $lien ?: null]);
}

// ==== notifier_role ====
/** Crée la même notification pour tous les utilisateurs actifs d'un rôle donné. */
// $repli : rôles notifiés à la place quand AUCUN compte actif n'a ce rôle
// (ex. école sans Censeur : la demande ne doit pas attendre en silence).
// Retourne le nombre de comptes notifiés.
function notifier_role(string $role, string $message, string $lien = '', array $repli = []): int {
    $users = db_all("SELECT id FROM utilisateur WHERE role=? AND actif=1", [$role]);
    foreach ($users as $u) {
        notifier((int)$u['id'], $message, $lien);
    }
    if (!$users && $repli) {
        $n = 0;
        foreach ($repli as $r) $n += notifier_role($r, $message, $lien);
        return $n;
    }
    return count($users);
}

// ==== notifications_non_lues_count ====
/** Nombre de notifications non lues pour un utilisateur. */
function notifications_non_lues_count(int $id_utilisateur): int {
    if (!$id_utilisateur) return 0;
    return (int)db_val("SELECT COUNT(*) FROM notification WHERE id_utilisateur=? AND lue=0", [$id_utilisateur]);
}

// ==== notifications_utilisateur ====
/** Dernières notifications d'un utilisateur (les plus récentes en premier). */
function notifications_utilisateur(int $id_utilisateur, int $limite = 8): array {
    if (!$id_utilisateur) return [];
    $limite = max(1, min(50, $limite));
    $notifs = db_all("SELECT * FROM notification WHERE id_utilisateur=? ORDER BY date_creation DESC LIMIT $limite",
                     [$id_utilisateur]);
    // Liens enregistrés avant la réorganisation de l'arborescence : la table
    // n'existe qu'en secondaire, où « pages/… » (hérité de LAM_ABZ) désigne
    // une page du secondaire.
    foreach ($notifs as &$n) {
        $l = (string) ($n['lien'] ?? '');
        if (strncmp($l, 'pages/', 6) === 0) $l = 'secondaire/' . $l;
        $n['lien'] = chemin_actuel($l);
    }
    return $notifs;
}

// ==== notifications_tout_marquer_lu ====
/** Marque toutes les notifications d'un utilisateur comme lues. */
function notifications_tout_marquer_lu(int $id_utilisateur): void {
    if (!$id_utilisateur) return;
    db_exec("UPDATE notification SET lue=1 WHERE id_utilisateur=?", [$id_utilisateur]);
}

// ==== Délivrance des documents enseignants (migration secondaire v15) ====
/**
 * Mode de délivrance de l'attestation de présence effective et des
 * certificats de prise / reprise de service, choisi par le propriétaire ou
 * un superadmin (Paramètres > Documents enseignants) :
 *   'validation' : demande → Censeur → Proviseur, avec notifications ;
 *   'autonome'   : l'enseignant demande puis imprime lui-même, et fait
 *                  signer le document à la main par le Proviseur.
 * Base pas encore migrée : 'validation' (comportement historique).
 */
function mode_documents_enseignant(): string {
    return (get_etablissement()['mode_documents_enseignant'] ?? 'validation') === 'autonome' ? 'autonome' : 'validation';
}

// ==== Séquences ouvertes à la saisie des enseignants (migration secondaire v40, 01/12/2026) ====
/**
 * Réglage choisi dans Paramètres > Évaluations (ADMIN / PROVISEUR /
 * FONDATEUR / propriétaire), modifiable à tout moment. Concerne la saisie
 * par SÉQUENCE seulement : technique et modèle « Matières » du général
 * (2nd cycle) — jamais l'APC.
 *   'active'    : l'enseignant saisit seulement la séquence active (historique) ;
 *   'trimestre' : il choisit parmi les séquences du trimestre actif ;
 *   'toutes'    : il choisit parmi toutes les séquences de l'année active.
 * Base pas encore migrée : 'active'.
 */
const SAISIE_SEQ_MODES = ['active', 'trimestre', 'toutes'];

function sec_mode_saisie_seq_ens(): string {
    $m = (string) (get_etablissement()['saisie_seq_enseignant'] ?? 'active');
    return in_array($m, SAISIE_SEQ_MODES, true) ? $m : 'active';
}

/**
 * Colonne du réglage : créée ici si elle manque (même DDL que
 * bd/secondaire/migration_v40.sql). Mémorisée PAR ÉCOLE (db_cache_cle) :
 * un même processus peut passer d'une base d'école à l'autre.
 */
function sec_saisie_seq_dispo(): bool {
    $cle = db_cache_cle('saisie_seq_dispo');
    if (isset($GLOBALS['_db_cache_globales'][$cle])) return $GLOBALS['_db_cache_globales'][$cle];
    try {
        $existe = (int) db_val("SELECT COUNT(*) FROM information_schema.columns
                                WHERE table_schema = DATABASE() AND table_name = 'etablissement'
                                  AND column_name = 'saisie_seq_enseignant'");
        if (!$existe) {
            global $link;
            mysqli_query($link, "ALTER TABLE `etablissement` ADD COLUMN `saisie_seq_enseignant`
                                 enum('active','trimestre','toutes') NOT NULL DEFAULT 'active'");
        }
        $ok = true;
    } catch (\Throwable $e) {
        $ok = false;
    }
    return $GLOBALS['_db_cache_globales'][$cle] = $ok;
}

/**
 * Séquences dans lesquelles un ENSEIGNANT peut saisir, selon le réglage
 * ci-dessus. Trimestre actif = celui de la séquence active, sinon le
 * trimestre actif de l'année (get_trimestre_actif()).
 * @param array|null $seq_active ligne de la séquence active (avec trim_lib) ou null
 */
function sec_sequences_saisie_ens(int $id_annee, ?array $seq_active): array {
    $mode = sec_mode_saisie_seq_ens();
    if ($mode === 'active' || !$id_annee) return $seq_active ? [$seq_active] : [];
    $sql = "SELECT s.*, t.libelle AS trim_lib FROM sequence s JOIN trimestre t ON t.id=s.id_trim
            WHERE t.id_annee=?";
    $params = [$id_annee];
    if ($mode === 'trimestre') {
        $id_trim = (int) ($seq_active['id_trim'] ?? 0) ?: (int) (get_trimestre_actif()['id'] ?? 0);
        if (!$id_trim) return $seq_active ? [$seq_active] : [];
        $sql .= " AND s.id_trim=?";
        $params[] = $id_trim;
    }
    return db_all($sql . " ORDER BY t.ordre, s.ordre", $params);
}

/** Libellé d'un mode (Paramètres, bandeau de la saisie). */
function sec_libelle_saisie_seq(string $mode): string {
    return [
        'active'    => 'Séquence active uniquement',
        'trimestre' => 'Choix parmi les séquences du trimestre actif',
        'toutes'    => 'Choix parmi toutes les séquences de l\'année',
    ][$mode] ?? $mode;
}

// ── Même réglage au PRIMAIRE (migration primaire v72, 01/12/2026) ──────────
// Pistes française / anglaise ET arabe, plus les absences aux évaluations.
// Choisi par le DIRECTEUR (ou le propriétaire) dans Paramètres > Évaluations.
// Défaut 'trimestre' : règle en place depuis le 17/08/2026 (choix parmi les
// évaluations du trimestre actif). « Enseignant » = rôle dont les classes sont
// restreintes (classes_ids_visibles() !== null) ; l'administration (DIRECTEUR,
// SECRETAIRE, FONDATEUR) garde au moins le trimestre actif.
function prim_mode_saisie_seq(): string {
    $m = (string) (get_etablissement()['saisie_seq_enseignant'] ?? 'trimestre');
    return in_array($m, SAISIE_SEQ_MODES, true) ? $m : 'trimestre';
}

/** Colonne du réglage au primaire : créée ici si elle manque (même DDL que bd/migration_v72.sql). */
function prim_saisie_seq_dispo(): bool {
    $cle = db_cache_cle('prim_saisie_seq_dispo');
    if (isset($GLOBALS['_db_cache_globales'][$cle])) return $GLOBALS['_db_cache_globales'][$cle];
    try {
        $existe = (int) db_val("SELECT COUNT(*) FROM information_schema.columns
                                WHERE table_schema = DATABASE() AND table_name = 'etablissement'
                                  AND column_name = 'saisie_seq_enseignant'");
        if (!$existe) {
            global $link;
            mysqli_query($link, "ALTER TABLE `etablissement` ADD COLUMN `saisie_seq_enseignant`
                                 enum('active','trimestre','toutes') NOT NULL DEFAULT 'trimestre'");
        }
        $ok = true;
    } catch (\Throwable $e) {
        $ok = false;
    }
    return $GLOBALS['_db_cache_globales'][$cle] = $ok;
}

/**
 * Évaluations (séquences) ouvertes à la saisie pour la personne connectée,
 * au primaire : [ {id_seq, libelle_seq, libelle_trim, id_trim}, … ] dans l'ordre.
 * Trimestre actif = celui de l'évaluation active.
 */
function prim_sequences_saisie(string $val_annee): array {
    $mode = prim_mode_saisie_seq();
    $restreint = classes_ids_visibles($val_annee) !== null;
    if (!$restreint && $mode === 'active') $mode = 'trimestre';
    $sql = "SELECT s.id_seq, s.libelle_seq, t.libelle_trim, s.id_trim
            FROM sequence s JOIN trimestre t ON t.id_trim = s.id_trim";
    if ($mode === 'toutes') return db_all("$sql WHERE t.id_annee = ? ORDER BY s.id_seq", [$val_annee]);
    $active = get_sequence_active();
    if (empty($active['id_seq'])) return [];
    if ($mode === 'active') return db_all("$sql WHERE s.id_seq = ?", [(int) $active['id_seq']]);
    return db_all("$sql WHERE s.id_trim = ? ORDER BY s.id_seq", [(int) $active['id_trim']]);
}

/**
 * Évaluation retenue pour la saisie : celle demandée si elle est ouverte,
 * sinon l'évaluation active si elle l'est, sinon la première ouverte (0 si aucune).
 */
function prim_seq_choisie(array $ouvertes, int $demandee, int $id_active): int {
    $ids = array_map('intval', array_column($ouvertes, 'id_seq'));
    if ($demandee && in_array($demandee, $ids, true)) return $demandee;
    if ($id_active && in_array($id_active, $ids, true)) return $id_active;
    return $ids[0] ?? 0;
}

/** Dernière demande DÉLIVRÉE (validée par le circuit ou imprimable en mode autonome), ou null. */
function demande_derniere_delivree(string $mat, string $type_document): ?array {
    if (!$mat) return null;
    try {
        return db_one(
            "SELECT *, COALESCE(date_proviseur, date_demande) AS date_ref FROM demande_document
             WHERE matricule_ens=? AND type_document=? AND statut='validee'
             ORDER BY COALESCE(date_proviseur, date_demande) DESC, id DESC LIMIT 1",
            [$mat, $type_document]
        );
    } catch (\Throwable $e) {
        return null;
    }
}

/**
 * Le document de cet enseignant est-il délivré en mode autonome ? Dans ce
 * cas la signature ÉLECTRONIQUE du Proviseur n'est jamais apposée par
 * l'enseignant : il imprime, puis fait signer à la main.
 */
function demande_est_autonome(string $mat, string $type_document): bool {
    return (demande_derniere_delivree($mat, $type_document)['mode_traitement'] ?? 'validation') === 'autonome';
}

// ==== Validité des documents enseignants (porté d'ABZ_MBE, migration secondaire v14) ====
/**
 * Réglage de validité d'un type de document ('attestation'|'prise'|'reprise')
 * — secondaire/commun/pages/enseignants/validite_documents.php. Pas de ligne
 * (ou table absente : base pas encore migrée) = jamais expiré.
 * @return array{actif:bool, duree_valeur:int, duree_unite:string}
 */
function get_reglage_validite_document(string $type_document): array {
    static $cache = [];
    if (array_key_exists($type_document, $cache)) return $cache[$type_document];
    $defaut = ['actif' => false, 'duree_valeur' => 3, 'duree_unite' => 'mois'];
    try {
        $r = db_one("SELECT * FROM reglage_validite_document WHERE type_document = ?", [$type_document]);
    } catch (\Throwable $e) {
        $r = null;
    }
    if ($r) {
        $defaut['actif']        = (bool) $r['actif'];
        $defaut['duree_valeur'] = (int) $r['duree_valeur'];
        $defaut['duree_unite']  = $r['duree_unite'];
    }
    return $cache[$type_document] = $defaut;
}

/**
 * Validité du DERNIER document VALIDÉ (enseignant, type) — elle démarre à
 * la signature du Proviseur (demande_document.date_proviseur), jamais à la
 * date d'impression. null si aucune demande validée ; expire_le=null si
 * aucune durée n'est activée pour ce type (jamais expiré).
 * @return array{date_validation:string, expire_le:?string, expire:bool}|null
 */
function demande_validite_info(string $mat, string $type_document): ?array {
    if (!$mat) return null;
    $d = demande_derniere_delivree($mat, $type_document);
    if (!$d) return null;
    // Mode autonome : pas de signature électronique du Proviseur, la
    // validité court depuis la demande (le document est imprimé aussitôt).
    $d['date_proviseur'] = $d['date_proviseur'] ?: $d['date_demande'];
    $reglage = get_reglage_validite_document($type_document);
    if (!$reglage['actif']) {
        return ['date_validation' => $d['date_proviseur'], 'expire_le' => null, 'expire' => false];
    }
    $expire_dt = new DateTime($d['date_proviseur']);
    $expire_dt->modify('+' . $reglage['duree_valeur'] . ' ' . ($reglage['duree_unite'] === 'jour' ? 'days' : 'months'));
    return [
        'date_validation' => $d['date_proviseur'],
        'expire_le'       => $expire_dt->format('Y-m-d H:i:s'),
        'expire'          => new DateTime() >= $expire_dt,
    ];
}

// ==== libelle_type_demande ====
/** Libellé lisible d'un type de document de demande. */
function libelle_type_demande(string $type): string {
    return (($__m4 = $type) === 'attestation' ? ('Attestation de présence effective')
        : ($__m4 === 'prise' ? ('Certificat de prise de service')
        : ($__m4 === 'reprise' ? ('Certificat de reprise de service')
        : ($type))));
}

// ==== libelle_statut_demande ====
/** [libellé, classe badge Bootstrap, icône Bootstrap Icons] pour un statut de demande. */
function libelle_statut_demande(string $statut): array {
    return (($__m3 = $statut) === 'en_attente_censeur' ? (['En attente du Censeur',   'warning',  'hourglass-split'])
        : ($__m3 === 'en_attente_proviseur' ? (['En attente du Proviseur', 'info',     'hourglass-split'])
        : ($__m3 === 'rejetee_censeur' ? (['Rejetée par le Censeur',  'danger',   'x-circle'])
        : ($__m3 === 'rejetee_proviseur' ? (['Rejetée par le Proviseur','danger',   'x-circle'])
        : ($__m3 === 'validee' ? (['Validée — disponible',   'success',  'check-circle'])
        : ([$statut, 'secondary', 'question-circle']))))));
}

// ==== demande_validee_existe ====
/**
 * Vérifie qu'une demande de document VALIDÉE existe pour cet enseignant et ce type.
 * Utilisé pour n'autoriser un enseignant à consulter/imprimer que les documents
 * effectivement validés par le circuit Censeur → Proviseur.
 */
function demande_validee_existe(string $mat, string $type_document): bool {
    if (!$mat) return false;
    return (bool)db_val(
        "SELECT COUNT(*) FROM demande_document WHERE matricule_ens=? AND type_document=? AND statut='validee'",
        [$mat, $type_document]
    );
}

// ==== identite_ens_manquants ====
function identite_ens_manquants(array $e): array {
    $requis = [
        'civilite_ens' => 'Civilité', 'sexe_ens' => 'Sexe',
        'date_naiss' => 'Date de naissance', 'lieu_naiss' => 'Lieu de naissance',
        'region_origine' => "Région d'origine", 'departement_origine' => 'Département d\'origine',
        'tel_ens' => 'Téléphone',
    ];
    $manquants = [];
    foreach ($requis as $champ => $label) {
        if (empty($e[$champ])) $manquants[] = $label;
    }
    return $manquants;
}

// ==== sec_peut_supprimer ====
/**
 * Secondaire : désactiver / supprimer un élève et supprimer une classe sont
 * réservés au chef d'établissement (Proviseur / Principal), au fondateur, à
 * l'administrateur et aux comptes propriétaires (exiger_role() les laisse
 * toujours passer).
 * Demande du 30/10/2026.
 */
const SEC_ROLES_SUPPRESSION = ['ADMIN', 'PROVISEUR', 'FONDATEUR'];
function sec_peut_supprimer(): bool {
    if (function_exists('est_proprietaire_ecole') && est_proprietaire_ecole()) return true;
    return in_array(role_connecte(), SEC_ROLES_SUPPRESSION, true);
}

// ==== sec_modele_matieres ====
/**
 * Modèle de bulletin d'une classe du secondaire GÉNÉRAL (migration v28) :
 * réglé par cycle (niveau.id_cycle) dans Paramètres → Modèle de bulletin.
 * true = « Matières » (notes par séquence, bulletin par matière : pages
 * secondaire/general/pages/notes_matieres/ et bulletins_matieres/) ; false =
 * APC (compétences). Toujours false au technique (qui a ses propres pages).
 */
function sec_modele_matieres(int $id_classe): bool {
    static $cache = [];
    if ($id_classe <= 0 || est_technique()) return false;
    if (!array_key_exists($id_classe, $cache)) {
        try {
            $cache[$id_classe] = db_val("SELECT b.modele FROM classe c JOIN niveau n ON n.code_niveau = c.code_niveau
                                         JOIN bulletin_modele_cycle b ON b.id_cycle = n.id_cycle COLLATE utf8mb4_unicode_ci WHERE c.id = ?", [$id_classe]) === 'MATIERES';
        } catch (\Throwable $e) { $cache[$id_classe] = false; }   // migration v28 pas encore passée
    }
    return $cache[$id_classe];
}

/** Au moins un cycle de l'école est-il en modèle « Matières » ? */
function sec_un_cycle_matieres(): bool {
    static $r = null;
    if ($r === null) {
        try { $r = !est_technique() && (bool) db_val("SELECT COUNT(*) FROM bulletin_modele_cycle WHERE modele = 'MATIERES'"); }
        catch (\Throwable $e) { $r = false; }
    }
    return $r;
}

/**
 * Modèles de bulletin RÉELLEMENT utilisés par l'école (30/11/2026) : ceux des
 * cycles qui ont au moins une classe non archivée (un cycle sans ligne dans
 * bulletin_modele_cycle vaut APC, comme sec_modele_matieres()). Sans classe :
 * les modèles réglés dans Paramètres, sinon APC. Technique : ['MATIERES']
 * (notes par séquence). Lu par la topbar (noyau/layout/header.php).
 * @return string[] sous-ensemble trié de ['APC', 'MATIERES']
 */
function sec_modeles_ecole(): array {
    static $r = null;
    if ($r !== null) return $r;
    if (est_technique()) return $r = ['MATIERES'];
    try {
        $m = array_column(db_all(
            "SELECT DISTINCT COALESCE(b.modele, 'APC') AS modele
             FROM classe c JOIN niveau n ON n.code_niveau = c.code_niveau
             LEFT JOIN bulletin_modele_cycle b ON b.id_cycle = n.id_cycle COLLATE utf8mb4_unicode_ci
             WHERE c.archivee = 0"), 'modele');
        if (!$m) $m = array_column(db_all("SELECT DISTINCT modele FROM bulletin_modele_cycle"), 'modele');
    } catch (\Throwable $e) { $m = []; }   // migration v28 pas encore passée
    $m = array_values(array_intersect(['APC', 'MATIERES'], $m));
    return $r = $m ?: ['APC'];
}

/**
 * Période à afficher dans la topbar pour une page commune où l'on a choisi
 * une classe : 'trimestre' (classe APC) ou 'sequence' (classe Matières).
 * null = laisser le header décider (pas au secondaire, aucune classe choisie,
 * ou école à un seul modèle : l'affichage est alors déjà le bon partout).
 * Usage, avant d'inclure noyau/layout/header.php :
 *   $topbar_periode = sec_periode_topbar_classe($id_classe);
 */
function sec_periode_topbar_classe(int $id_classe): ?string {
    if ($id_classe <= 0) return null;
    if (!function_exists('type_enseignement_courant') || type_enseignement_courant() !== 'secondaire') return null;
    if (count(sec_modeles_ecole()) < 2) return null;
    return sec_modele_matieres($id_classe) ? 'sequence' : 'trimestre';
}

/** Envoie vers la version « Matières » ou APC d'une page selon le modèle de
 *  la classe demandée, en gardant toute la requête (rien au technique). */
function sec_aiguiller_modele(int $id_classe, string $page_matieres, string $page_apc, bool $on_est_matieres): void {
    if (!$id_classe || est_technique() || sec_modele_matieres($id_classe) === $on_est_matieres) return;
    // Rechargement AJAX d'un filtre (ajaxSelectReload, sans « partiel ») :
    // réponse sans la zone attendue → la page recharge l'adresse entière, qui
    // est alors redirigée. chargerPartiel() (footer, avec « partiel=1 ») suit
    // la redirection et ouvre l'adresse finale : « partiel » en est retiré.
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest' && !isset($_GET['partiel'])) {
        echo '<!doctype html><title>Redirection</title>';
        exit;
    }
    $q = $_GET;
    unset($q['partiel']);
    $qs = http_build_query($q);
    header('Location: ' . APP_URL . '/' . ($on_est_matieres ? $page_apc : $page_matieres) . ($qs !== '' ? '?' . $qs : ''), true, 307);
    exit;
}

/** Mode du dernier chargement de données de classe (pv_charger_donnees_comp()) :
 *  true = notes par séquence (technique ou classe « Matières »). Lu par
 *  pv_moy_generale_comp() / pv_moy_annuelle_comp() pour la règle à appliquer. */
function pv_mode_matieres(?bool $etat = null): bool {
    static $m = false;
    if ($etat !== null) $m = $etat;
    return $m;
}

/**
 * Matières d'une nouvelle classe du 2nd cycle (2nde, 1ère, Tle) d'après sa
 * série et bd/secondaire/reference_programme_2nd_cycle.php (arrêté
 * n°92/22/MINESEC — modèle, ajustable par l'école). Chaque matière va dans
 * le « 1er GROUPE » ou le « 2e GROUPE » de la section (« 1st / 2nd GROUP »
 * en anglophone), sinon dans le premier groupe de la section.
 * Langues vivantes II (« LVII ») : classe A4 commune → toutes les LV2
 * actives, chacune réservée aux élèves de sa série (discipline_serie, v24) ;
 * classe dont la série est une LV2 (« Allemand ») → programme A4 avec cette
 * seule LV2. L'ancienne série « A » est lue comme A4. Sans série reconnue :
 * rien (l'école ajoute ses matières à la main).
 */
function secondaire_auto_matieres_2nd_cycle(int $id_classe, string $code_niveau): int {
    $c = db_one("SELECT c.libelle_section, s.libelle AS serie FROM classe c LEFT JOIN serie s ON s.id = c.id_serie WHERE c.id = ?", [$id_classe]);
    $f = __DIR__ . '/../bd/secondaire/reference_programme_2nd_cycle.php';
    $prog = is_file($f) ? (require $f) : [];
    $serie = trim((string) ($c['serie'] ?? ''));
    $section = $c['libelle_section'] ?: 'Fr';
    $series = array_column(db_all("SELECT id, libelle FROM serie"), 'id', 'libelle');
    $lv2_seule = null;   // série d'une classe mono-LV2 (« Allemand »)
    if ($serie === 'A') $serie = 'A4';
    if (!isset($prog[$code_niveau][$serie]) && $serie !== '') {
        foreach (db_all("SELECT libelle FROM matiere WHERE libelle LIKE 'LVII%'") as $m) {
            if (mb_strtoupper(trim(substr($m['libelle'], strrpos($m['libelle'], ' ')))) === mb_strtoupper($serie)) { $lv2_seule = $m['libelle']; $serie = 'A4'; break; }
        }
    }
    $liste = $prog[$code_niveau][$serie] ?? [];
    $premier = (int) db_val("SELECT id_groupe_comp FROM groupe WHERE id_section = ? ORDER BY id_groupe_comp LIMIT 1", [$section])
            ?: (int) db_val("SELECT id_groupe_comp FROM groupe ORDER BY id_groupe_comp LIMIT 1");
    $noms = $section === 'An' ? [1 => '1st GROUP', 2 => '2nd GROUP', 3 => '3rd GROUP'] : [1 => '1er GROUPE', 2 => '2e GROUPE', 3 => '3e GROUPE'];
    $groupes = [];
    foreach ($noms as $k => $lib) {
        $groupes[$k] = (int) db_val("SELECT id_groupe_comp FROM groupe WHERE libelle_groupe_comp = ? AND id_section = ? LIMIT 1", [$lib, $section]) ?: $premier;
    }
    if (!$liste || !$premier) return 0;
    $mats = array_column(db_all("SELECT id, libelle FROM matiere WHERE actif = 1"), 'id', 'libelle');
    $reserve = db_colonne_existe('discipline_serie', 'id_serie');
    $n = 0;
    foreach ($liste as $lib => [$coef, $ordre, $grp]) {
        if ($lib === 'LVII') {
            $ids = array_filter($mats, fn($id, $l) => str_starts_with($l, 'LVII') && ($lv2_seule === null || $l === $lv2_seule), ARRAY_FILTER_USE_BOTH);
        } else {
            $ids = isset($mats[$lib]) ? [$lib => $mats[$lib]] : [];
        }
        foreach ($ids as $l => $id_mat) {
            db_exec("INSERT IGNORE INTO discipline (id_mat, IDClasses, id_groupe, coef, ordre) VALUES (?,?,?,?,?)",
                    [(int) $id_mat, $id_classe, $groupes[$grp] ?? $premier, $coef, (string) $ordre]);
            // LV2 d'une classe commune : réservée aux élèves de sa série
            if ($lib === 'LVII' && $lv2_seule === null && $reserve) {
                $nom_serie = mb_convert_case(mb_strtolower(trim(substr($l, strrpos($l, ' ')))), MB_CASE_TITLE);
                if (isset($series[$nom_serie])) db_exec("INSERT IGNORE INTO discipline_serie (IDClasses, id_mat, id_serie) VALUES (?,?,?)", [$id_classe, (int) $id_mat, (int) $series[$nom_serie]]);
            }
            $n++;
        }
    }
    return $n;
}

/**
 * Libellés bilingues des bulletins « Matières » (01/11/2026) : « FRANÇAIS /
 * French », « 1er GROUPE / 1st GROUP ». Le nom anglais (matiere.libelle_en,
 * groupe.libelle_en — migration secondaire v31) n'est ajouté que s'il est
 * renseigné ; sinon le libellé reste tel quel.
 */
function sec_sql_matiere_bilingue(string $m = 'm'): string {
    // Nom français long (> 24 caractères) : son code court s'il existe (« ECM », « EPS »).
    $fr = "CASE WHEN CHAR_LENGTH($m.libelle) > 24 AND COALESCE($m.code,'') <> '' THEN $m.code ELSE $m.libelle END";
    // Bulletin de la section anglophone : « EN / FR ».
    $paire = bulletin_en() ? "$m.libelle_en,' / ',$fr" : "$fr,' / ',$m.libelle_en";
    // Traduction identique au nom, majuscules mises à part (« Business
    // Mathematics » pour BUSINESS MATHEMATICS, 12/12/2026) : pas de « X / X ».
    return "CASE WHEN COALESCE($m.libelle_en,'') <> '' AND UPPER(TRIM($m.libelle_en)) <> UPPER(TRIM($m.libelle)) THEN CONCAT($paire) ELSE $m.libelle END";
}
/** Libellé d'une matière sur un bulletin TECHNIQUE (colonnes matiere / matiere_en) :
 *  l'anglais sur un bulletin anglais, sauf s'il ne diffère que par les majuscules (12/12/2026). */
function sec_libelle_matiere_bulletin(array $d): string {
    $fr = (string) ($d['matiere'] ?? ''); $en = trim((string) ($d['matiere_en'] ?? ''));
    // Bulletin arabe : « الحفظ / Mémorisation » (arabe, puis la partie française
    // de l'intitulé « Hifzou / Mémorisation »).
    $ar = trim((string) ($d['matiere_ar'] ?? ''));
    if (bulletin_ar() && $ar !== '') return $ar . ' / ' . trim(str_contains($fr, ' / ') ? substr($fr, strrpos($fr, ' / ') + 3) : $fr);
    return bulletin_en() && $en !== '' && mb_strtoupper($en) !== mb_strtoupper(trim($fr)) ? $en : $fr;
}
function sec_sql_groupe_bilingue(string $g = 'g'): string {
    return db_colonne_existe('groupe', 'libelle_en')
        ? "CASE WHEN COALESCE($g.libelle_en,'') <> '' THEN CONCAT(" . (bulletin_en() ? "$g.libelle_en,' / ',$g.libelle_groupe_comp" : "$g.libelle_groupe_comp,' / ',$g.libelle_en") . ") ELSE $g.libelle_groupe_comp END"
        : "$g.libelle_groupe_comp";
}

// ==== sec_series_matieres ====
/**
 * Classe mixte (migration secondaire v24) : matières de la classe RÉSERVÉES
 * à certaines séries / LV2 — [id_mat => [id_serie, …]]. Matière absente =
 * commune à toute la classe. Vide si la table n'existe pas encore.
 */
function sec_series_matieres(int $id_classe): array {
    if (!$id_classe || !db_colonne_existe('discipline_serie', 'id_serie')) return [];
    $out = [];
    foreach (db_all("SELECT id_mat, id_serie FROM discipline_serie WHERE IDClasses=?", [$id_classe]) as $r) {
        $out[(int)$r['id_mat']][] = (int)$r['id_serie'];
    }
    return $out;
}

// ==== sec_series_charger ====
/**
 * Registre (_sec_series_registre()) des matières NON suivies par les élèves d'une classe mixte, indexé
 * par élève (un élève n'a qu'une classe par année : plusieurs classes peuvent
 * être chargées sans conflit). À appeler une fois par classe avant tout
 * calcul de moyenne — les chargeurs pv_charger_donnees_comp()/_technique()
 * le font déjà. Élève sans série : ne suit aucune matière réservée.
 * ['hors'][eid][id_mat] = true ; ['groupe'][eid][id_mat] = effectif
 * du groupe qui suit la matière (seuil « absent majoritaire = 0 »).
 */
function &_sec_series_registre(): array {
    static $reg = ['hors' => [], 'groupe' => []];
    return $reg;
}
function sec_series_charger(int $id_classe, int $id_annee): void {
    $reg = &_sec_series_registre();
    $map = sec_series_matieres($id_classe);
    $eleves = db_all(
        "SELECT i.id_eleve, COALESCE(i.id_serie,0) AS id_serie FROM inscription i
         JOIN eleve e ON e.id=i.id_eleve AND e.statut='actif'
         WHERE i.id_classe=? AND i.id_annee=?", [$id_classe, $id_annee]);
    foreach ($eleves as $r) { unset($reg['hors'][(int)$r['id_eleve']], $reg['groupe'][(int)$r['id_eleve']]); }
    foreach ($map as $id_mat => $series) {
        $suivent = array_filter($eleves, fn($r) => in_array((int)$r['id_serie'], $series, true));
        foreach ($eleves as $r) {
            $eid = (int)$r['id_eleve'];
            if (in_array((int)$r['id_serie'], $series, true)) $reg['groupe'][$eid][$id_mat] = count($suivent);
            else $reg['hors'][$eid][$id_mat] = true;
        }
    }
}

// ==== sec_hors_serie ====
/** L'élève ne suit PAS cette matière (réservée à d'autres séries de sa classe) ? */
function sec_hors_serie(int $eid, int $id_mat): bool {
    return !empty(_sec_series_registre()['hors'][$eid][$id_mat]);
}

// ==== sec_effectif_groupe ====
/** Effectif servant au seuil « absent majoritaire = 0 » : le groupe qui suit
 *  la matière pour une matière réservée, sinon toute la classe. */
function sec_effectif_groupe(int $eid, int $id_mat, int $nb_classe): int {
    return _sec_series_registre()['groupe'][$eid][$id_mat] ?? $nb_classe;
}

// ==== sec_ligne_serie ====
/**
 * Classe mixte : ligne d'en-tête « Espagnol — 21 élève(s) » à insérer avant
 * l'élève $i d'une liste TRIÉE par série (clé 'serie') quand la série change.
 * '' si même série que l'élève précédent ou si la liste n'a qu'une série.
 */
function sec_ligne_serie(array $eleves, int $i, int $colspan): string {
    $s = $eleves[$i]['serie'] ?? null;
    if ($i > 0 && ($eleves[$i - 1]['serie'] ?? null) === $s) return '';
    $series = array_map(fn($e) => $e['serie'] ?? null, $eleves);
    if (count(array_unique($series, SORT_REGULAR)) < 2) return '';
    $nb = count(array_filter($series, fn($x) => $x === $s));
    return '<tr class="ligne-serie"><td colspan="' . $colspan . '" style="background:#fef3c7;color:#78350f;font-weight:700;font-size:.78rem;padding:4px 10px">'
         . '<i class="bi bi-translate me-1"></i>' . h($s ?? 'Sans série') . ' — ' . $nb . ' élève(s)</td></tr>';
}

// ==== sec_options_eleves_par_serie ====
/** <option> d'une liste d'élèves triée par série, regroupées en <optgroup>
 *  par série dès que la classe en compte plusieurs (classe mixte). */
function sec_options_eleves_par_serie(array $eleves, int $id_selection): string {
    $groupes = count(array_unique(array_map(fn($e) => $e['serie'] ?? null, $eleves), SORT_REGULAR)) > 1;
    $html = ''; $courante = false;
    eleves_marquer_homonymes($eleves);
    foreach ($eleves as $e) {
        if ($groupes && ($e['serie'] ?? null) !== $courante) {
            if ($courante !== false) $html .= '</optgroup>';
            $courante = $e['serie'] ?? null;
            $html .= '<optgroup label="' . h($courante ?? 'Sans série') . '">';
        }
        $html .= '<option value="' . (int) $e['id'] . '"' . ((int) $e['id'] === $id_selection ? ' selected' : '') . '>'
               . h(strtoupper($e['nom']) . ' ' . ($e['prenom'] ?? '') . $e['homonyme']) . '</option>';
    }
    return $html . ($groupes && $courante !== false ? '</optgroup>' : '');
}

// ==== eleves_marquer_homonymes ====
/** Homonymes dans une liste d'élèves (09/12/2026) : deux élèves d'une même
 *  liste au même nom + prénom (casse, accents, tirets et espaces ignorés)
 *  reçoivent dans $el['homonyme'] un suffixe à afficher après le nom :
 *  « (jj/mm/aaaa) », puis « (jj/mm/aaaa, lieu) » si la date de naissance
 *  est la même, et en dernier recours le matricule. Les autres élèves
 *  reçoivent ''. Lignes du primaire (id_eleve, Nom_elv, Prenom_elv) ou du
 *  secondaire (id, nom, prenom) : détecté d'après la liste. Date et lieu
 *  sont relus en base pour les seuls homonymes (aucune requête sinon). */
function eleves_marquer_homonymes(array &$eleves): void {
    if (!$eleves) return;
    $prim = array_key_exists('Nom_elv', reset($eleves));
    [$cid, $cnom, $cpre] = $prim ? ['id_eleve', 'Nom_elv', 'Prenom_elv'] : ['id', 'nom', 'prenom'];
    $norm = function ($s) {
        $s = (string) $s;
        if (function_exists('transliterator_transliterate')) $s = (string) transliterator_transliterate('Any-Latin; Latin-ASCII', $s);
        else $s = strtr($s, ['é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','É'=>'E','È'=>'E','Ê'=>'E','à'=>'a','â'=>'a','À'=>'A','Â'=>'A',
                             'î'=>'i','ï'=>'i','Î'=>'I','Ï'=>'I','ô'=>'o','Ô'=>'O','ù'=>'u','û'=>'u','ü'=>'u','Ù'=>'U','Û'=>'U','ç'=>'c','Ç'=>'C']);
        return trim(preg_replace('/[^A-Z0-9]+/', ' ', mb_strtoupper($s)));
    };
    $groupes = [];
    foreach ($eleves as $k => &$el) {
        $el['homonyme'] = '';
        $groupes[$norm(($el[$cnom] ?? '') . ' ' . ($el[$cpre] ?? ''))][] = $k;
    }
    unset($el);
    $groupes = array_filter($groupes, fn($g) => count($g) > 1);
    if (!$groupes) return;

    $ids = [];
    foreach ($groupes as $g) foreach ($g as $k) $ids[] = (int) $eleves[$k][$cid];
    $in = implode(',', array_map('intval', $ids));
    $infos = [];
    try {
        $sql = $prim
            ? "SELECT id_eleve AS id, Date_naiss_elv AS d, Lieu_naiss_elv AS l, Mat_elv AS m FROM eleve WHERE id_eleve IN ($in)"
            : "SELECT id, date_naiss AS d, lieu_naiss AS l, matricule AS m FROM eleve WHERE id IN ($in)";
        foreach (db_all($sql) as $r) $infos[(int) $r['id']] = $r;
    } catch (\Throwable $e) { error_log('[homonymes] ' . $e->getMessage()); }

    $date = function ($d) {
        $d = trim((string) $d);
        if ($d === '' || str_starts_with($d, '0000')) return '';
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $d, $m) ? "$m[3]/$m[2]/$m[1]" : $d;
    };
    foreach ($groupes as $g) {
        $det = [];
        foreach ($g as $k) {
            $i = $infos[(int) $eleves[$k][$cid]] ?? [];
            $det[$k] = ['d' => $date($i['d'] ?? ''), 'l' => trim((string) ($i['l'] ?? '')), 'm' => trim((string) ($i['m'] ?? ''))];
        }
        $nb = fn(callable $cle) => array_count_values(array_map($cle, $det));
        $par_date = $nb(fn($x) => $x['d']);
        $par_dl   = $nb(fn($x) => $x['d'] . '|' . mb_strtoupper($x['l']));
        foreach ($det as $k => $x) {
            $parts = [];
            if ($x['d'] !== '') $parts[] = $x['d'];
            if ($par_date[$x['d']] > 1 && $x['l'] !== '') $parts[] = $x['l'];
            if (($par_dl[$x['d'] . '|' . mb_strtoupper($x['l'])] > 1 || !$parts) && $x['m'] !== '') $parts[] = 'mat. ' . $x['m'];
            if ($parts) $eleves[$k]['homonyme'] = ' (' . implode(', ', $parts) . ')';
        }
    }
}

// ==== sec_filtrer_eleves_matiere ====
/** Saisie des notes d'une classe mixte : garde les élèves (clé 'id') qui
 *  suivent la matière — communes à tous, ou réservée à leur série. */
function sec_filtrer_eleves_matiere(array $eleves, int $id_classe, int $id_annee, int $id_mat): array {
    if (!$eleves || !sec_series_matieres($id_classe)) return $eleves;
    sec_series_charger($id_classe, $id_annee);
    return array_values(array_filter($eleves, fn($e) => !sec_hors_serie((int)$e['id'], $id_mat)));
}

// ==== sec_filtrer_matieres_eleve ====
/** Saisie par élève d'une classe mixte : retire les matières (clé $cle =
 *  id de la matière) réservées à une autre série que la sienne. */
function sec_filtrer_matieres_eleve(array $mats, int $id_classe, int $id_annee, int $eid, string $cle = 'id'): array {
    if (!$mats || !sec_series_matieres($id_classe)) return $mats;
    sec_series_charger($id_classe, $id_annee);
    return array_values(array_filter($mats, fn($m) => !sec_hors_serie($eid, (int)$m[$cle])));
}

// ==== pv_note_effective ====
/**
 * Note "effective" d'un élève dans une matière pour une séquence donnée :
 * - note saisie -> [valeur, false]
 * - absence justifiée -> [null, true]  (exclue du calcul de moyenne)
 * - absent non justifié (assez d'élèves notés pour le déduire) -> [0.0, false]
 * - sinon (donnée manquante) -> [null, false]
 */
function pv_note_effective(int $eid, int $id_mat, int $sid, array $notes_idx, array $abs_just, array $notes_count, int $nb_inscrits): array {
    if (sec_hors_serie($eid, $id_mat)) return [null, true]; // classe mixte : matière d'une autre série
    if (isset($notes_idx[$eid][$id_mat][$sid])) return [$notes_idx[$eid][$id_mat][$sid], false];
    if (isset($abs_just[$eid][$id_mat][$sid])) return [null, true];
    $cnt = $notes_count[$id_mat][$sid] ?? 0;
    $nb_inscrits = sec_effectif_groupe($eid, $id_mat, $nb_inscrits);
    if ($nb_inscrits > 0 && $cnt >= ceil($nb_inscrits / 2)) return [0.0, false];
    return [null, false];
}

// ==== pv_moy_matiere ====
/** Moyenne d'un élève dans une matière, sur un ensemble de séquences donné (trimestre ou année). */
function pv_moy_matiere(int $eid, int $id_mat, array $seq_ids, array $notes_idx, array $abs_just, array $notes_count, int $nb_inscrits): ?float {
    $tot = 0; $cnt = 0;
    foreach ($seq_ids as $sid) {
        [$v, $exclu] = pv_note_effective($eid, $id_mat, $sid, $notes_idx, $abs_just, $notes_count, $nb_inscrits);
        if ($exclu) continue;
        if ($v !== null) { $tot += $v; $cnt++; }
    }
    return $cnt > 0 ? $tot / $cnt : null;
}

// ==== pv_moy_generale ====
/**
 * Moyenne générale pondérée par coefficient d'un élève, sur un ensemble de
 * séquences (trimestre ou année complète).
 * @return array [moyenne|null, classable(bool), coefficient_total]
 */
function pv_moy_generale(int $eid, array $disciplines, array $seq_ids, array $notes_idx, array $abs_just, array $notes_count, int $nb_inscrits, array $mats_avec_notes, int $nb_mats_avec_notes): array {
    $tot = 0; $coef = 0; $nb_data = 0;
    foreach ($disciplines as $d) {
        if (!in_array($d['id_mat'], $mats_avec_notes)) continue;
        if (sec_hors_serie($eid, (int)$d['id_mat'])) { $nb_mats_avec_notes--; continue; } // classe mixte
        $avg = pv_moy_matiere($eid, $d['id_mat'], $seq_ids, $notes_idx, $abs_just, $notes_count, $nb_inscrits);
        if ($avg !== null) { $tot += $avg * $d['coef']; $coef += $d['coef']; $nb_data++; }
    }
    $moy = $coef > 0 ? $tot / $coef : null;
    $classable = $nb_mats_avec_notes > 0 && $nb_data >= ceil($nb_mats_avec_notes / 2);
    return [$moy, $classable, $coef];
}

// ==== pv_tableau_honneur ====
/** Mentions/appréciations du conseil, à partir de la moyenne et des heures d'absence non justifiées. */
function pv_tableau_honneur(?float $moy, int $abs_nj): string {
    if ($moy === null) return '—';
    if ($moy >= 12 && $abs_nj <= 8) return 'Oui';
    if ($moy >= 12 && $abs_nj > 8)  return 'Refusé (absences)';
    return '—';
}

// ==== pv_encouragement ====
function pv_encouragement(?float $moy, int $abs_nj): string {
    return (pv_tableau_honneur($moy, $abs_nj) === 'Oui' && $moy >= 14) ? 'Oui' : '—';
}

// ==== pv_felicitation ====
function pv_felicitation(?float $moy, int $abs_nj): string {
    return (pv_tableau_honneur($moy, $abs_nj) === 'Oui' && $moy >= 15) ? 'Oui' : '—';
}

// ==== pv_avertissement_travail ====
function pv_avertissement_travail(?float $moy): string {
    return ($moy !== null && $moy >= 5 && $moy <= 7.30) ? 'Oui' : '—';
}

// ==== pv_blame_travail ====
function pv_blame_travail(?float $moy): string {
    return ($moy !== null && $moy < 5) ? 'Oui' : '—';
}

// ==== pv_mention_trimestre ====
/** Mention synthétique unique à afficher pour un trimestre (la plus "forte" applicable). */
function pv_mention_trimestre(?float $moy, int $abs_nj): string {
    if (pv_felicitation($moy, $abs_nj) === 'Oui')   return 'Félicitations';
    if (pv_encouragement($moy, $abs_nj) === 'Oui')  return 'Encouragements';
    if (pv_tableau_honneur($moy, $abs_nj) === 'Oui') return "Tableau d'honneur";
    if (pv_blame_travail($moy) === 'Oui')            return 'Blâme (travail)';
    if (pv_avertissement_travail($moy) === 'Oui')    return 'Avertissement (travail)';
    return 'RAS';
}

// ==== pv_annules_trimestre ====
/**
 * Trimestres annulés pour une classe donnée — Règle 4 : un élève dont le
 * trimestre est annulé n'est JAMAIS concerné par le zéro automatique
 * (Règle 1), n'est JAMAIS "non classé" (Règle 2) et n'a AUCUNE moyenne
 * calculée pour ce trimestre (exclu du diviseur annuel, Règle 3). Source de
 * vérité unique : la table `trimestre_annulation` (aucun état mis en cache
 * en mémoire entre deux appels — chaque calcul relit la base) ; annuler_
 * trimestre_eleves()/retablir_trimestre_eleves() écrivent directement dans
 * cette même table, donc un recalcul juste après une (dés)annulation, même
 * dans la même requête, voit toujours l'état à jour.
 * @return array eid => true
 */
function pv_annules_trimestre(int $id_classe, int $id_annee, int $id_trim): array {
    if (!$id_trim) return [];
    $rows = db_all(
        "SELECT ta.id_eleve FROM trimestre_annulation ta
         JOIN inscription i ON i.id_eleve=ta.id_eleve AND i.id_classe=? AND i.id_annee=?
         WHERE ta.id_trim=?",
        [$id_classe, $id_annee, $id_trim]
    );
    $out = [];
    foreach ($rows as $r) { $out[(int)$r['id_eleve']] = true; }
    return $out;
}

// ==== annuler_trimestre_eleves ====
/** Annule le trimestre $id_trim pour les élèves $eleve_ids (motif optionnel,
 *  traçabilité qui/quand via id_utilisateur+date_creation). Idempotent —
 *  un élève déjà annulé voit juste son motif/auteur/date mis à jour. */
function annuler_trimestre_eleves(array $eleve_ids, int $id_trim, ?string $motif, int $id_utilisateur): int {
    $n = 0;
    foreach ($eleve_ids as $eid) {
        db_exec(
            "INSERT INTO trimestre_annulation (id_eleve, id_trim, motif, id_utilisateur, date_creation)
             VALUES (?,?,?,?,NOW())
             ON DUPLICATE KEY UPDATE motif=VALUES(motif), id_utilisateur=VALUES(id_utilisateur), date_creation=VALUES(date_creation)",
            [(int)$eid, $id_trim, $motif !== '' ? $motif : null, $id_utilisateur ?: null]
        );
        $n++;
    }
    return $n;
}

// ==== retablir_trimestre_eleves ====
/** Rétablit (supprime l'annulation de) $id_trim pour les élèves $eleve_ids. */
function retablir_trimestre_eleves(array $eleve_ids, int $id_trim): int {
    if (empty($eleve_ids)) return 0;
    $in = implode(',', array_fill(0, count($eleve_ids), '?'));
    db_exec("DELETE FROM trimestre_annulation WHERE id_trim=? AND id_eleve IN ($in)", array_merge([$id_trim], array_map('intval', $eleve_ids)));
    return count($eleve_ids);
}

// ==== pv_note_effective_comp ====
/** Note "effective" d'un élève pour une compétence donnée (pas de notion
 *  d'absence justifiée par compétence pour l'instant, voir Phase 6).
 *  Règle 1 : taux de participation de la classe sur CETTE compétence
 *  (élèves actifs notés / effectif actif total) — si ≥50%, note manquante
 *  = 0 (barème compté) ; sinon la compétence est ignorée pour cet élève
 *  (ni barème ni points). */
function pv_note_effective_comp(int $eid, int $id_comp, array $notes_idx, array $notes_count, int $nb_inscrits): ?float {
    if (isset($notes_idx[$eid][$id_comp])) return $notes_idx[$eid][$id_comp];
    $cnt = $notes_count[$id_comp] ?? 0;
    if ($nb_inscrits > 0 && $cnt >= ceil($nb_inscrits / 2)) return 0.0; // absent majoritaire = 0
    return null;
}

// ==== pv_attacher_exclus_comp ====
/** Secondaire général en compétences (14/12/2026) : absence JUSTIFIÉE
 *  (table absence_justifiee, page « Absences aux évaluations », saisie par
 *  matière et évaluation) à une évaluation du trimestre -> toutes les
 *  compétences de la matière ce trimestre sont exclues pour l'élève
 *  (c['exclus'][eid], lu par pv_moy_matiere_comp()) au lieu du zéro
 *  automatique — même effet qu'au technique et au primaire.
 *  @param array $competences_par_mat [id_mat => [{id, ...}, ...]] */
function pv_attacher_exclus_comp(array $competences_par_mat, int $id_trim): array {
    if (!$id_trim || !$competences_par_mat) return $competences_par_mat;
    $par_mat = [];
    foreach (db_all("SELECT aj.id_eleve, aj.id_matiere FROM absence_justifiee aj
                     JOIN sequence s ON s.id = aj.id_seq AND s.id_trim = ?
                     WHERE aj.justifie = 1", [$id_trim]) as $r) {
        $par_mat[(int)$r['id_matiere']][(int)$r['id_eleve']] = true;
    }
    if (!$par_mat) return $competences_par_mat;
    foreach ($competences_par_mat as $id_mat => &$comps) {
        if (empty($par_mat[(int)$id_mat])) continue;
        foreach ($comps as &$c) $c['exclus'] = ($c['exclus'] ?? []) + $par_mat[(int)$id_mat];
        unset($c);
    }
    unset($comps);
    return $competences_par_mat;
}

// ==== pv_moy_matiere_comp ====
/** Moyenne d'un élève dans une matière (groupe de compétence), sur les
 *  compétences d'un trimestre donné — équivalent compétences de pv_moy_matiere().
 *  Signature ?float inchangée (nombreux appelants existants) — voir
 *  pv_matiere_vraie_note_comp() pour le signal Règle 2 séparé. */
function pv_moy_matiere_comp(int $eid, array $competences, array $notes_idx, array $notes_count, int $nb_inscrits): ?float {
    $tot = 0; $cnt = 0;
    foreach ($competences as $c) {
        // Technique : absence JUSTIFIÉE à cette séquence (sans note) — exclue
        // du calcul, jamais un zéro automatique (voir pv_charger_donnees_technique()).
        if (isset($c['exclus'][$eid]) && !isset($notes_idx[$eid][(int)$c['id']])) continue;
        // Classe mixte : matière d'une autre série — jamais comptée ; seuil
        // du zéro automatique sur l'effectif du groupe qui la suit.
        $m = (int)($c['id_matiere'] ?? 0);
        if ($m && sec_hors_serie($eid, $m)) continue;
        $v = pv_note_effective_comp($eid, (int)$c['id'], $notes_idx, $notes_count, $m ? sec_effectif_groupe($eid, $m, $nb_inscrits) : $nb_inscrits);
        if ($v !== null) { $tot += $v; $cnt++; }
    }
    return $cnt > 0 ? $tot / $cnt : null;
}

// ==== pv_matiere_vraie_note_comp ====
/** Règle 2 : l'élève a-t-il personnellement composé (vraie note saisie,
 *  pas un zéro automatique Règle 1) au moins une compétence de cette
 *  matière ce trimestre ? Utilisé par pv_moy_generale_comp() pour le seuil
 *  de classement — fonction séparée plutôt qu'un changement de signature
 *  de pv_moy_matiere_comp() (appelée telle quelle par les bulletins/relevés
 *  pour l'affichage des moyennes par matière). */
function pv_matiere_vraie_note_comp(int $eid, array $competences, array $notes_idx): bool {
    foreach ($competences as $c) {
        if (isset($notes_idx[$eid][(int)$c['id']])) return true;
    }
    return false;
}

// ==== pv_moy_generale_comp ====
/**
 * Moyenne générale pondérée par coefficient d'un élève, sur les
 * compétences d'un trimestre — équivalent compétences de pv_moy_generale().
 * @param array $competences_par_mat [id_mat => [{id,...}, ...]]
 * @param array $annules eid => true (Règle 4, voir pv_annules_trimestre())
 * @return array [moyenne|null, classable(bool) — Règle 2, coefficient_total, annule(bool) — Règle 4]
 */
function pv_moy_generale_comp(int $eid, array $disciplines, array $competences_par_mat, array $notes_idx, array $notes_count, int $nb_inscrits, array $mats_avec_notes, int $nb_mats_avec_notes, array $annules = []): array {
    if (!empty($annules[$eid])) return [null, false, 0.0, true]; // Règle 4 : jamais de moyenne, jamais "non classé"
    $tot = 0; $coef = 0; $nb_reelles = 0;
    $technique = est_technique() || pv_mode_matieres();   // technique ou classe « Matières »
    foreach ($disciplines as $d) {
        if (!in_array($d['id_mat'], $mats_avec_notes)) continue;
        // Classe mixte : une matière d'une autre série ne compte pas non plus
        // dans le seuil de classement (Règle 2) de cet élève.
        if (sec_hors_serie($eid, (int)$d['id_mat'])) { $nb_mats_avec_notes--; continue; }
        $comps = $competences_par_mat[$d['id_mat']] ?? [];
        $avg = pv_moy_matiere_comp($eid, $comps, $notes_idx, $notes_count, $nb_inscrits);
        // Matière entièrement justifiée pour lui (absence justifiée) : hors
        // du seuil de classement aussi, comme une matière d'une autre série.
        if ($avg === null && array_filter($comps, fn($c) => isset($c['exclus'][$eid]))) { $nb_mats_avec_notes--; continue; }
        if ($avg !== null) { $tot += $avg * $d['coef']; $coef += $d['coef']; }
        // Technique (règle d'ABZ_MBE, la même que ses bulletins) : une
        // matière compte dès qu'elle a une moyenne, zéro automatique compris.
        if ($technique ? $avg !== null : pv_matiere_vraie_note_comp($eid, $comps, $notes_idx)) $nb_reelles++;
    }
    $moy = $coef > 0 ? $tot / $coef : null;
    // Règle 2 : classé seulement si l'élève a personnellement composé (vraie
    // note, pas un zéro auto) au moins 50% des matières notées de la classe.
    $classable = $nb_mats_avec_notes > 0 && $nb_reelles >= ceil($nb_mats_avec_notes / 2);
    return [$moy, $classable, $coef, false];
}

// ==== pv_charger_donnees_comp ====
/**
 * Charge en un bloc tout ce qu'il faut (disciplines actives, compétences
 * du trimestre par matière, notes indexées, compteurs, matières notées)
 * pour calculer les moyennes d'une classe sur UN trimestre compétences —
 * factorise la requête déjà dupliquée dans bull_moys_classe_comp()
 * (primaire/pages/bulletins/index.php) et évite de la retripler dans chaque module
 * Cluster A/B du chantier Phase 6.
 * @return array{disciplines:array, competences_par_mat:array, notes_idx:array, notes_count:array, mats_avec_notes:array, nb_mats_avec_notes:int, nb_inscrits:int, annules:array}
 */
function pv_charger_donnees_comp(int $id_classe, int $id_trim, int $id_annee): array {
    // Classe « Matières » (secondaire général, migration v28) : notes par
    // séquence, même moteur que le technique.
    $par_sequence = est_technique() || sec_modele_matieres($id_classe);
    pv_mode_matieres($par_sequence);
    if ($par_sequence) return pv_charger_donnees_technique($id_classe, $id_trim, $id_annee);
    sec_series_charger($id_classe, $id_annee); // classe mixte : matières par série
    $disciplines = db_all(
        "SELECT d.id_mat, d.coef FROM discipline d
         JOIN matiere m ON m.id=d.id_mat AND m.actif=1
         WHERE d.IDClasses=?", [$id_classe]
    );
    $nb_inscrits = (int) db_val(
        "SELECT COUNT(*) FROM eleve e
         JOIN inscription i ON i.id_eleve=e.id AND i.id_classe=? AND i.id_annee=?
         WHERE e.statut='actif'",
        [$id_classe, $id_annee]
    );
    $annules = pv_annules_trimestre($id_classe, $id_annee, $id_trim);
    $vide = [
        'disciplines' => $disciplines, 'competences_par_mat' => [], 'notes_idx' => [],
        'notes_count' => [], 'mats_avec_notes' => [], 'nb_mats_avec_notes' => 0,
        'nb_inscrits' => $nb_inscrits, 'annules' => $annules,
    ];
    if (empty($disciplines) || !$id_trim) return $vide;

    $code_niveau = db_val("SELECT code_niveau FROM classe WHERE id=?", [$id_classe]);
    $competences_par_mat = [];
    foreach ($disciplines as $d) {
        $competences_par_mat[$d['id_mat']] = db_all(
            "SELECT id, id_matiere FROM competence WHERE id_matiere=? AND code_niveau=? AND id_trim=?" . sec_comp_actif_sql() . " ORDER BY ordre",
            [$d['id_mat'], $code_niveau, $id_trim]
        );
    }
    $competences_par_mat = pv_attacher_exclus_comp($competences_par_mat, $id_trim);   // absences justifiées
    $all_comp_ids = [];
    foreach ($competences_par_mat as $comps) { foreach ($comps as $c) { $all_comp_ids[] = (int)$c['id']; } }
    if (empty($all_comp_ids)) return $vide + ['competences_par_mat' => $competences_par_mat];

    $in_c = implode(',', array_fill(0, count($all_comp_ids), '?'));
    $all_notes = db_all(
        "SELECT n.id_eleve, n.id_competence, n.valeur FROM note n
         JOIN inscription i ON i.id_eleve=n.id_eleve AND i.id_annee=? AND i.id_classe=?
         JOIN eleve el ON el.id=n.id_eleve AND el.statut='actif'
         WHERE n.id_competence IN ($in_c)",
        array_merge([$id_annee, $id_classe], $all_comp_ids)
    );
    $notes_idx = []; $notes_count = [];
    foreach ($all_notes as $row) {
        $notes_idx[(int)$row['id_eleve']][(int)$row['id_competence']] = (float)$row['valeur'];
        $c = (int)$row['id_competence'];
        $notes_count[$c] = ($notes_count[$c] ?? 0) + 1;
    }
    $mats_avec_notes = [];
    foreach ($disciplines as $d) {
        foreach ($competences_par_mat[$d['id_mat']] ?? [] as $c) {
            if (($notes_count[(int)$c['id']] ?? 0) > 0) { $mats_avec_notes[] = $d['id_mat']; break; }
        }
    }
    return [
        'disciplines' => $disciplines, 'competences_par_mat' => $competences_par_mat,
        'notes_idx' => $notes_idx, 'notes_count' => $notes_count,
        'mats_avec_notes' => $mats_avec_notes, 'nb_mats_avec_notes' => count($mats_avec_notes),
        'nb_inscrits' => $nb_inscrits, 'annules' => $annules,
    ];
}

// ==== pv_charger_donnees_technique ====
/**
 * Équivalent TECHNIQUE de pv_charger_donnees_comp() (école secondaire
 * d'enseignement technique, porté d'ABZ_MBE) : les notes portent sur des
 * SÉQUENCES (note.id_seq, 2 par trimestre) et non sur des compétences. Pour
 * que tous les calculs existants (bulletins, conseil de classe,
 * statistiques, tableau d'honneur, résultat annuel) fonctionnent SANS
 * modification, chaque couple (matière, séquence) devient une « unité
 * d'évaluation » au même format qu'une compétence : ['id' => clé unique,
 * 'id_seq' => …, 'exclus' => [eid => true] pour une absence justifiée].
 * Mêmes règles qu'ABZ_MBE (pv_note_effective()) : note saisie = note ;
 * absence justifiée = exclue ; sinon 0 si au moins la moitié de la classe a
 * une note sur cette séquence, sinon ignorée.
 * Même structure de retour que pv_charger_donnees_comp().
 */
function pv_cle_unite_technique(int $id_mat, int $id_seq): int {
    return $id_seq * 1000000 + $id_mat;
}

function pv_charger_donnees_technique(int $id_classe, int $id_trim, int $id_annee): array {
    sec_series_charger($id_classe, $id_annee); // classe mixte : matières par série
    $disciplines = db_all(
        "SELECT d.id_mat, d.coef FROM discipline d
         JOIN matiere m ON m.id=d.id_mat AND m.actif=1
         WHERE d.IDClasses=?", [$id_classe]
    );
    $nb_inscrits = (int) db_val(
        "SELECT COUNT(*) FROM eleve e
         JOIN inscription i ON i.id_eleve=e.id AND i.id_classe=? AND i.id_annee=?
         WHERE e.statut='actif'",
        [$id_classe, $id_annee]
    );
    $annules = pv_annules_trimestre($id_classe, $id_annee, $id_trim);
    $vide = [
        'disciplines' => $disciplines, 'competences_par_mat' => [], 'notes_idx' => [],
        'notes_count' => [], 'mats_avec_notes' => [], 'nb_mats_avec_notes' => 0,
        'nb_inscrits' => $nb_inscrits, 'annules' => $annules,
    ];
    if (empty($disciplines) || !$id_trim) return $vide;

    $seq_ids = array_map('intval', array_column(
        db_all("SELECT id FROM sequence WHERE id_trim=? ORDER BY ordre", [$id_trim]), 'id'));
    if (empty($seq_ids)) return $vide;
    $in_s = implode(',', array_fill(0, count($seq_ids), '?'));

    $notes_idx = []; $notes_count = [];
    $rows = db_all(
        "SELECT n.id_eleve, n.id_matiere, n.id_seq, n.valeur FROM note n
         JOIN inscription i ON i.id_eleve=n.id_eleve AND i.id_annee=? AND i.id_classe=?
         JOIN eleve el ON el.id=n.id_eleve AND el.statut='actif'
         WHERE n.id_seq IN ($in_s)",
        array_merge([$id_annee, $id_classe], $seq_ids)
    );
    foreach ($rows as $r) {
        $k = pv_cle_unite_technique((int)$r['id_matiere'], (int)$r['id_seq']);
        $notes_idx[(int)$r['id_eleve']][$k] = (float)$r['valeur'];
        $notes_count[$k] = ($notes_count[$k] ?? 0) + 1;
    }
    $exclus = [];
    foreach (db_all("SELECT id_eleve, id_matiere, id_seq FROM absence_justifiee
                     WHERE justifie=1 AND id_seq IN ($in_s)", $seq_ids) as $r) {
        $exclus[pv_cle_unite_technique((int)$r['id_matiere'], (int)$r['id_seq'])][(int)$r['id_eleve']] = true;
    }

    $unites_par_mat = []; $mats_avec_notes = [];
    foreach ($disciplines as $d) {
        $id_mat = (int)$d['id_mat'];
        foreach ($seq_ids as $sid) {
            $k = pv_cle_unite_technique($id_mat, $sid);
            $unites_par_mat[$id_mat][] = ['id' => $k, 'id_seq' => $sid, 'id_matiere' => $id_mat, 'exclus' => $exclus[$k] ?? []];
            if (($notes_count[$k] ?? 0) > 0 && !in_array($id_mat, $mats_avec_notes, true)) $mats_avec_notes[] = $id_mat;
        }
    }
    return [
        'disciplines' => $disciplines, 'competences_par_mat' => $unites_par_mat,
        'notes_idx' => $notes_idx, 'notes_count' => $notes_count,
        'mats_avec_notes' => $mats_avec_notes, 'nb_mats_avec_notes' => count($mats_avec_notes),
        'nb_inscrits' => $nb_inscrits, 'annules' => $annules,
    ];
}

// ==== stat_jointures_notes_periode ====
/**
 * Jointures SQL qui rattachent une note (alias n, inscription i) aux
 * trimestres d'une période ($in_t = liste de « ? », un par trimestre) pour
 * les statistiques « par matière » : via la compétence en général (APC,
 * filtrée sur le niveau de la classe), via la séquence en technique.
 * @return array [jointure unité, jointure classe cl]
 */
function stat_jointures_notes_periode(string $in_t): array {
    if (sec_un_cycle_matieres()) {
        // Général avec des cycles APC ET « Matières » : notes par compétence
        // ou par séquence, la liste des trimestres n'étant liée qu'une fois.
        return ["JOIN trimestre tq ON tq.id IN ($in_t)
                 LEFT JOIN competence comp ON comp.id = n.id_competence
                 LEFT JOIN sequence sq ON sq.id = n.id_seq",
                "JOIN classe cl ON cl.id=i.id_classe AND ((comp.id IS NOT NULL AND comp.id_trim = tq.id AND cl.code_niveau = comp.code_niveau" . sec_comp_actif_sql('comp') . ")
                                                       OR (comp.id IS NULL AND sq.id_trim = tq.id))"];
    }
    if (est_technique()) {
        return ["JOIN sequence sq ON sq.id = n.id_seq AND sq.id_trim IN ($in_t)",
                "JOIN classe cl ON cl.id=i.id_classe"];
    }
    return ["JOIN competence comp ON comp.id = n.id_competence AND comp.id_trim IN ($in_t)" . sec_comp_actif_sql('comp'),
            "JOIN classe cl ON cl.id=i.id_classe AND cl.code_niveau=comp.code_niveau"];
}

// ==== pv_moy_annuelle_comp ====
/**
 * Moyenne annuelle d'un élève (Règle 3) — somme des moyennes trimestrielles
 * (0 pour un trimestre où l'élève est "non classé") divisée par le nombre de
 * trimestres RÉELLEMENT ÉVALUÉS pour la classe (au moins une note saisie ce
 * trimestre-là), PAS par le nombre de trimestres ayant une moyenne pour cet
 * élève. Un trimestre pas encore commencé pour toute la classe (aucune note
 * nulle part) ne compte pas encore dans le diviseur ; un trimestre annulé
 * pour cet élève (Règle 4) n'y compte JAMAIS, même si la classe a été
 * évaluée dessus.
 * @param array $par_trim liste indexée par trimestre, dans l'ordre de
 *        l'année, de ['moy'=>?float,'classable'=>bool,'annule'=>bool,'evalue'=>bool]
 *        ('evalue' = la classe a au moins une note ce trimestre, indépendamment de cet élève)
 * @return array{moy: ?float, nb_evalues: int}
 */
function pv_moy_annuelle_comp(array $par_trim): array {
    // Technique (règle d'ABZ_MBE, celle de son bulletin annuel et de son
    // résultat annuel) : moyenne des SEULS trimestres où l'élève est classé
    // — un élève arrivé en cours d'année n'est pas divisé par 3 ; aucun
    // trimestre classé = pas de moyenne annuelle (non classé), jamais 0.
    // Sans cela, conseil de classe / résultat annuel contredisaient le
    // bulletin annuel (ex. 8,66 au bulletin, 2,89 au conseil).
    if ((function_exists('est_technique') && est_technique()) || pv_mode_matieres()) {   // + classe « Matières »
        $vals = [];
        foreach ($par_trim as $t) {
            if (empty($t['annule']) && !empty($t['classable']) && $t['moy'] !== null) $vals[] = (float) $t['moy'];
        }
        return ['moy' => $vals ? array_sum($vals) / count($vals) : null, 'nb_evalues' => count($vals)];
    }
    $somme = 0.0; $diviseur = 0;
    foreach ($par_trim as $t) {
        if (!empty($t['annule']) || empty($t['evalue'])) continue;
        $diviseur++;
        if (!empty($t['classable']) && $t['moy'] !== null) $somme += $t['moy'];
        // sinon (non classé mais évalué, pas annulé) : compte 0 dans la somme — Règle 3.
    }
    return ['moy' => $diviseur > 0 ? $somme / $diviseur : null, 'nb_evalues' => $diviseur];
}

// ==== calc_moys_classe_periode_comp ====
/**
 * eid => moyenne pour une période (un trimestre ou l'année entière),
 * Règles 1/2/3/4 appliquées — factorise le bloc jusqu'ici dupliqué
 * (annuel : trimestres chargés un par un + pv_moy_annuelle_comp() ; sinon :
 * un seul pv_charger_donnees_comp()) dans tous les modules qui n'ont besoin
 * QUE de la moyenne par élève, pas du détail M/F/T de
 * calc_bilan_classe_genre_comp() (tableau d'honneur, statistiques,
 * conseil de classe, résultat annuel — 16/08/2026).
 * @param string $vue 'annee' ou 'trimestre'
 * @param array $eleve_ids ids des élèves actifs de la classe (déjà chargés par l'appelant)
 * @return array eid => moyenne
 */
function calc_moys_classe_periode_comp(int $id_classe, int $id_annee, string $vue, int $id_trim, array $eleve_ids): array {
    if (empty($eleve_ids)) return [];
    if (sec_piste_ar_active()) return ar_moys_classe_periode($id_classe, $id_annee, $vue, $id_trim, $eleve_ids);   // piste arabe

    if ($vue === 'annee') {
        $trimestres = db_all("SELECT id FROM trimestre WHERE id_annee=? ORDER BY ordre", [$id_annee]);
        $d_par_trim = [];
        foreach ($trimestres as $t) { $d_par_trim[] = pv_charger_donnees_comp($id_classe, (int)$t['id'], $id_annee); }

        $moys = [];
        foreach ($eleve_ids as $eid) {
            $eid = (int)$eid;
            $par_trim = [];
            foreach ($d_par_trim as $d) {
                [$m, $classable, , $annule] = pv_moy_generale_comp(
                    $eid, $d['disciplines'], $d['competences_par_mat'], $d['notes_idx'], $d['notes_count'],
                    $d['nb_inscrits'], $d['mats_avec_notes'], $d['nb_mats_avec_notes'], $d['annules']
                );
                $par_trim[] = ['moy' => $m, 'classable' => $classable, 'annule' => $annule, 'evalue' => $d['nb_mats_avec_notes'] > 0];
            }
            $r = pv_moy_annuelle_comp($par_trim);
            if ($r['moy'] !== null) $moys[$eid] = $r['moy'];
        }
        return $moys;
    }

    if (!$id_trim) return [];
    $d = pv_charger_donnees_comp($id_classe, $id_trim, $id_annee);
    if (empty($d['competences_par_mat'])) return [];
    $moys = [];
    foreach ($eleve_ids as $eid) {
        $eid = (int)$eid;
        [$m, $classable] = pv_moy_generale_comp(
            $eid, $d['disciplines'], $d['competences_par_mat'], $d['notes_idx'], $d['notes_count'],
            $d['nb_inscrits'], $d['mats_avec_notes'], $d['nb_mats_avec_notes'], $d['annules']
        );
        if ($classable && $m !== null) $moys[$eid] = $m;
    }
    return $moys;
}

// ==== calc_bilan_classe_genre_comp ====
/**
 * Bilan M/F/T d'une classe pour un trimestre compétences donné —
 * équivalent compétences de calc_bilan_classe_genre() (voir sa docblock
 * pour le détail des colonnes retournées).
 */
function calc_bilan_classe_genre_comp(int $id_classe, int $id_annee, string $val_annee, string $vue, int $id_trim): array {
    $zero = ['M' => 0, 'F' => 0, 'T' => 0];
    $vide = [
        'classes' => $zero, 'moy_lt10' => $zero, 'moy_ge10' => $zero,
        'felicit' => $zero, 'encourag' => $zero, 'tab' => $zero,
        'avert_trav' => $zero, 'blame_trav' => $zero,
    ];
    $eleves = db_all(
        "SELECT e.id, e.sexe, e.matricule FROM eleve e
         JOIN inscription i ON i.id_eleve=e.id AND i.id_classe=? AND i.id_annee=?
         WHERE e.statut='actif'",
        [$id_classe, $id_annee]
    );
    if (empty($eleves)) return $vide;
    if ($vue !== 'annee' && !$id_trim) return $vide;

    // Règles 1/2/3/4 appliquées via le moteur commun (voir sa docblock).
    $moys = calc_moys_classe_periode_comp($id_classe, $id_annee, $vue, $id_trim, array_column($eleves, 'id'));

    $bilan = $vide;
    foreach ($eleves as $el) {
        $eid = (int)$el['id'];
        if (!isset($moys[$eid])) continue;
        $moy = $moys[$eid];
        $sx  = (strtoupper($el['sexe'] ?? '') === 'F') ? 'F' : 'M';

        $bilan['classes'][$sx]++; $bilan['classes']['T']++;
        if ($moy >= 10) { $bilan['moy_ge10'][$sx]++; $bilan['moy_ge10']['T']++; }
        else            { $bilan['moy_lt10'][$sx]++; $bilan['moy_lt10']['T']++; }

        $abs_nj = $vue === 'annee'
            ? (int) eleve_absence_annuelle($el['matricule'] ?? '', $id_classe, $id_annee)['non_jus']
            : (int) eleve_absence_trimestre($el['matricule'] ?? '', $id_trim, $id_classe, $val_annee)['non_jus'];
        if (pv_felicitation($moy, $abs_nj) === 'Oui')    { $bilan['felicit'][$sx]++; $bilan['felicit']['T']++; }
        if (pv_encouragement($moy, $abs_nj) === 'Oui')   { $bilan['encourag'][$sx]++; $bilan['encourag']['T']++; }
        if (pv_tableau_honneur($moy, $abs_nj) === 'Oui') { $bilan['tab'][$sx]++; $bilan['tab']['T']++; }
        if (pv_avertissement_travail($moy) === 'Oui')    { $bilan['avert_trav'][$sx]++; $bilan['avert_trav']['T']++; }
        if (pv_blame_travail($moy) === 'Oui')            { $bilan['blame_trav'][$sx]++; $bilan['blame_trav']['T']++; }
    }
    return $bilan;
}

// ==== calc_bilan_classe_genre ====
/**
 * Bilan M/F/T d'une classe pour une période donnée (une ou plusieurs
 * séquences) — mêmes colonnes que le tableau "par section" fourni par
 * l'utilisateur (fichier TEST_PV_CALCUL.xlsx, onglet INDUSTRIELLE) :
 * classés, moyenne<10, moyenne>=10, félicitations, encouragements, tableau
 * d'honneur, avertissement travail, blâme travail — chacun décliné en
 * Masculin/Féminin/Total. Réutilisé tel quel par la vue HTML (onglets
 * Section/Niveau/Classe de primaire/pages/statistiques/index.php) et par les
 * exports PDF/Excel, pour ne pas tripler cette logique déjà éprouvée dans
 * primaire/pages/statistiques/pdf_stat_classe.php.
 *
 * @return array{classes: array, moy_lt10: array, moy_ge10: array, felicit: array, encourag: array, tab: array, avert_trav: array, blame_trav: array}
 *         chaque valeur est ['M'=>int,'F'=>int,'T'=>int].
 */
function calc_bilan_classe_genre(int $id_classe, int $id_annee, string $val_annee, int $id_trim, array $seq_ids): array {
    $zero = ['M' => 0, 'F' => 0, 'T' => 0];
    $vide = [
        'classes' => $zero, 'moy_lt10' => $zero, 'moy_ge10' => $zero,
        'felicit' => $zero, 'encourag' => $zero, 'tab' => $zero,
        'avert_trav' => $zero, 'blame_trav' => $zero,
    ];
    $eleves = db_all(
        "SELECT e.id, e.sexe, e.matricule FROM eleve e
         JOIN inscription i ON i.id_eleve=e.id AND i.id_classe=? AND i.id_annee=?
         WHERE e.statut='actif'",
        [$id_classe, $id_annee]
    );
    $nb_inscrits = count($eleves);
    if ($nb_inscrits === 0 || empty($seq_ids)) return $vide;

    $disciplines = db_all("SELECT d.id_mat, d.coef FROM discipline d JOIN matiere m ON m.id=d.id_mat AND m.actif=1 WHERE d.IDClasses=?", [$id_classe]);   // matière désactivée : hors calcul
    $in_ph = implode(',', array_fill(0, count($seq_ids), '?'));
    $notes_idx = []; $abs_just = []; $notes_count = [];
    $all_notes = db_all(
        "SELECT n.id_eleve, n.id_matiere, n.id_seq, n.valeur FROM note n
         JOIN inscription i ON i.id_eleve=n.id_eleve AND i.id_annee=? AND i.id_classe=?
         WHERE n.id_seq IN ($in_ph)",
        array_merge([$id_annee, $id_classe], $seq_ids)
    );
    foreach ($all_notes as $row) {
        $notes_idx[(int)$row['id_eleve']][(int)$row['id_matiere']][(int)$row['id_seq']] = (float)$row['valeur'];
        $notes_count[(int)$row['id_matiere']][(int)$row['id_seq']] = ($notes_count[(int)$row['id_matiere']][(int)$row['id_seq']] ?? 0) + 1;
    }
    $all_abs = db_all("SELECT id_eleve, id_matiere, id_seq FROM absence_justifiee WHERE id_seq IN ($in_ph) AND justifie=1", $seq_ids);
    foreach ($all_abs as $row) {
        $abs_just[(int)$row['id_eleve']][(int)$row['id_matiere']][(int)$row['id_seq']] = 1;
    }
    $mats_avec_notes = [];
    foreach ($disciplines as $d) {
        foreach ($seq_ids as $sid) {
            if (($notes_count[$d['id_mat']][$sid] ?? 0) > 0) { $mats_avec_notes[] = $d['id_mat']; break; }
        }
    }
    $nb_man = count($mats_avec_notes);

    $bilan = $vide;
    foreach ($eleves as $el) {
        $eid = (int)$el['id'];
        $sx  = (strtoupper($el['sexe'] ?? '') === 'F') ? 'F' : 'M';
        [$moy, $classable] = pv_moy_generale($eid, $disciplines, $seq_ids, $notes_idx, $abs_just, $notes_count, $nb_inscrits, $mats_avec_notes, $nb_man);
        if (!$classable || $moy === null) continue;

        $bilan['classes'][$sx]++; $bilan['classes']['T']++;
        if ($moy >= 10) { $bilan['moy_ge10'][$sx]++; $bilan['moy_ge10']['T']++; }
        else            { $bilan['moy_lt10'][$sx]++; $bilan['moy_lt10']['T']++; }

        $abs_nj = (int) eleve_absence_trimestre($el['matricule'] ?? '', $id_trim, $id_classe, $val_annee)['non_jus'];
        if (pv_felicitation($moy, $abs_nj) === 'Oui')    { $bilan['felicit'][$sx]++; $bilan['felicit']['T']++; }
        if (pv_encouragement($moy, $abs_nj) === 'Oui')   { $bilan['encourag'][$sx]++; $bilan['encourag']['T']++; }
        if (pv_tableau_honneur($moy, $abs_nj) === 'Oui') { $bilan['tab'][$sx]++; $bilan['tab']['T']++; }
        if (pv_avertissement_travail($moy) === 'Oui')    { $bilan['avert_trav'][$sx]++; $bilan['avert_trav']['T']++; }
        if (pv_blame_travail($moy) === 'Oui')            { $bilan['blame_trav'][$sx]++; $bilan['blame_trav']['T']++; }
    }
    return $bilan;
}

// ==== libelle_annee_suivante ====
/**
 * Dérive textuellement le libellé de l'année scolaire SUIVANTE à partir du
 * libellé de l'année active (ex. "2025/2026" -> "2026/2027"), sans dépendre
 * d'une ligne annee_scolaire "suivante" qui n'existe généralement pas
 * encore en base à ce stade. Repose sur les 2 premiers nombres à 4
 * chiffres du libellé (peu importe le séparateur) ; si le format ne
 * correspond pas, le libellé d'origine est retourné tel quel.
 */
function libelle_annee_suivante(string $libelle): string {
    if (!preg_match('/(\d{4})(\D+)(\d{4})/', $libelle, $m, PREG_OFFSET_CAPTURE)) {
        return $libelle;
    }
    [$n1, $pos1] = $m[1];
    $sep = $m[2][0];
    [$n2, $pos2] = $m[3];
    $avant = substr($libelle, 0, $pos1);
    $apres = substr($libelle, $pos2 + strlen($n2));
    return $avant . ((int)$n1 + 1) . $sep . ((int)$n2 + 1) . $apres;
}

// ==== colonnes_resultat_classe ====
/**
 * Catalogue des colonnes disponibles pour les onglets "Résultat par
 * classe" et "Meilleurs élèves" du module Résultat annuel — 'classe'
 * n'est incluse que pour "Meilleurs élèves" (toute l'école), inutile sur
 * une liste déjà filtrée à une seule classe.
 */
function colonnes_resultat_classe(bool $avec_classe = false): array {
    $cols = [
        'no'   => 'N°',
        'niu'  => 'Identifiant unique',
        'nom'  => 'Nom et Prénoms',
        'date' => 'Date naiss.',
        'lieu' => 'Lieu naiss.',
        'sexe' => 'Sexe',
    ];
    if ($avec_classe) $cols['classe'] = 'Classe';
    return $cols + [
        't1'          => 'Moy. 1er trim.',
        't2'          => 'Moy. 2e trim.',
        't3'          => 'Moy. 3e trim.',
        'abs'         => "Heures d'absence (non just.)",
        'moy_an'      => 'Moyenne annuelle',
        'rang'        => 'Rang',
        'decision'    => 'Décision',
        'classe_suiv' => 'Classe suivante',
        'obs'         => 'Notes',
    ];
}

// ==== colonnes_liste_provisoire ====
/** Catalogue des colonnes de l'onglet "Liste provisoire" — jeu réduit et
 *  indépendant de colonnes_resultat_classe(). */
function colonnes_liste_provisoire(): array {
    return [
        'no'     => 'N°',
        'niu'    => 'Identifiant unique',
        'nom'    => 'Nom et Prénoms',
        'date'   => 'Date naiss.',
        'lieu'   => 'Lieu naiss.',
        'sexe'   => 'Sexe',
        'statut' => 'Statut',
    ];
}

// ==== libelle_moy_trim ====
/** Libellé d'une moyenne trimestrielle dans les tableaux "Résultat annuel"
 *  (colonnes t1/t2/t3 de calc_resultat_annuel_comp()) — distingue "Annulé"
 *  (Règle 4), "Non classé" (Règle 2) et "—" (trimestre pas encore évalué)
 *  d'une vraie moyenne chiffrée. */
function libelle_moy_trim(array $row, int $i): string {
    $statut = $row['moy_t_statut'][$i] ?? null;
    if ($statut === 'annule')     return 'Annulé';
    if ($statut === 'non_classe') return 'N.C.';
    $v = $row['moy_t'][$i] ?? null;
    return $v !== null ? number_format($v, 2) : '—';
}

// ==== valeur_colonne_resultat ====
/** Valeur affichable d'une colonne pour une ligne de calc_resultat_annuel_comp(). */
function valeur_colonne_resultat(string $col, array $row, int $no): string {
    switch ($col) {
        case 'no':          return (string)$no;
        case 'niu':         return niu_eleve($row) ?: '—';   // jamais le matricule (17/12/2026)
        case 'nom':         return strtoupper($row['nom']) . ' ' . ($row['prenom'] ?? '');
        case 'date':        return $row['date_naiss'] ? date('d/m/Y', strtotime($row['date_naiss'])) : '—';
        case 'lieu':        return $row['lieu_naiss'] ?: '—';
        case 'sexe':        return $row['sexe'] ?? '—';
        case 'classe':      return $row['classe_designation'] ?? '—';
        case 't1':          return libelle_moy_trim($row, 0);
        case 't2':          return libelle_moy_trim($row, 1);
        case 't3':          return libelle_moy_trim($row, 2);
        case 'abs':         return $row['abs_non_just'] !== null ? number_format($row['abs_non_just'], 1) : '—';
        case 'moy_an':      return $row['moy_annuelle'] !== null ? number_format($row['moy_annuelle'], 2) : '—';
        case 'rang':        return $row['rang'] !== null ? ($row['rang'] . rang_suffixe((int) $row['rang'])) : '—';
        case 'decision':    return $row['decision'] ? decision_affichee($row['decision']) : '—';
        case 'classe_suiv': return $row['classe_suivante_designation'] ?? '—';
        case 'obs':         return $row['observation'] ?: '';
        default:            return '—';
    }
}

// ==== valeur_colonne_provisoire ====
/** Valeur affichable d'une colonne pour une ligne de calc_liste_provisoire_comp(). */
function valeur_colonne_provisoire(string $col, array $row, int $no): string {
    switch ($col) {
        case 'no':     return (string)$no;
        case 'niu':    return niu_eleve($row) ?: '—';
        case 'nom':    return strtoupper($row['nom']) . ' ' . ($row['prenom'] ?? '');
        case 'date':   return $row['date_naiss'] ? date('d/m/Y', strtotime($row['date_naiss'])) : '—';
        case 'lieu':   return $row['lieu_naiss'] ?: '—';
        case 'sexe':   return $row['sexe'] ?? '—';
        case 'statut': return $row['statut'] ?? '—';
        default:       return '—';
    }
}

// ==== trier_resultat_affichage ====
/**
 * Trie une COPIE de $rows pour l'AFFICHAGE seulement (alpha ou mérite) —
 * ne touche jamais au champ 'rang', déjà figé au mérite par
 * calc_resultat_annuel_comp() : seul l'ORDRE D'ITÉRATION change, jamais le
 * rang lui-même. $rows est déjà en ordre mérite en entrée (voir
 * calc_resultat_annuel_comp()), donc $tri==='merite' ne fait rien.
 */
function trier_resultat_affichage(array $rows, string $tri): array {
    if ($tri === 'alpha') {
        usort($rows, fn($a, $b) => strcmp(
            trim(($a['nom'] ?? '') . ' ' . ($a['prenom'] ?? '')),
            trim(($b['nom'] ?? '') . ' ' . ($b['prenom'] ?? ''))
        ));
    }
    return $rows;
}

// ==== calc_resultat_annuel_comp ====
/**
 * Calcule, pour chaque élève actif d'UNE classe ($id_classe>0) ou de TOUTES
 * les classes actives de l'année ($id_classe=0 — palmarès établissement) :
 * sa moyenne par trimestre, sa moyenne annuelle (moyenne des moyennes
 * trimestrielles existantes — jamais une pondération par coefficient
 * global), ses heures d'absence annuelles NON JUSTIFIÉES, sa décision de
 * fin d'année et sa classe suivante :
 *
 *  - Décision : si le conseil de classe a enregistré une décision annuelle
 *    (decision_conseil, type='annee') pour cet élève, elle fait foi telle
 *    quelle (decision_source='enregistree') ; sinon, valeur par défaut
 *    (decision_source='auto') : moyenne annuelle >= 10 => Admis, sinon
 *    Redoublement — jamais Exclu/Abandon par défaut (décisions
 *    disciplinaires/administratives, saisie humaine explicite obligatoire) ;
 *    si la moyenne annuelle est null et aucune décision enregistrée =>
 *    "Non classé".
 *  - Classe suivante : Redoublement => la classe actuelle elle-même ;
 *    Admis avec next_classe enregistrée => cette classe ; Admis sans
 *    next_classe enregistrée (y compris un Admis auto-calculé) =>
 *    littéralement "(à définir)", jamais une classe devinée ; Exclu/
 *    Abandon/Non classé => "—".
 *
 * Retourne un tableau à plat, TOUJOURS trié par moyenne annuelle
 * décroissante avec le rang déjà calculé DANS LE PÉRIMÈTRE DEMANDÉ (une
 * classe, ou l'école entière) — le tri d'affichage alpha/mérite est une
 * affaire de l'appelant (trier_resultat_affichage()), jamais de cette
 * fonction : le rang lui-même ne bouge jamais avec l'ordre d'affichage.
 */
function calc_resultat_annuel_comp(int $id_annee, int $id_classe = 0): array {
    $classes = $id_classe
        ? db_all("SELECT * FROM classe WHERE id=?", [$id_classe])
        : db_all(
            "SELECT c.* FROM classe c
             JOIN inscription i ON i.id_classe=c.id AND i.id_annee=?
             WHERE c.archivee=0 GROUP BY c.id ORDER BY c.ordre, c.designation",
            [$id_annee]
          );
    if (empty($classes)) return [];

    // Désignations de toutes les classes — résout next_classe sans requête
    // répétée par élève.
    $designations = [];
    foreach (db_all("SELECT id, designation FROM classe") as $c) { $designations[(int)$c['id']] = $c['designation']; }

    $trimestres = db_all("SELECT id FROM trimestre WHERE id_annee=? ORDER BY ordre", [$id_annee]);

    $out = [];
    foreach ($classes as $c) {
        $cid = (int)$c['id'];
        $eleves = db_all(
            "SELECT e.* FROM eleve e
             JOIN inscription i ON i.id_eleve=e.id AND i.id_classe=? AND i.id_annee=?
             WHERE e.statut='actif'",
            [$cid, $id_annee]
        );
        if (empty($eleves)) continue;

        $dcomp_par_trim = [];
        // Piste arabe : moyennes trimestrielles arabes, pas de conseil de classe arabe (décision automatique).
        $ar = sec_piste_ar_active();
        if (!$ar) foreach ($trimestres as $t) {
            $dcomp_par_trim[] = pv_charger_donnees_comp($cid, (int)$t['id'], $id_annee);
        }

        // [i][eid] => ['moy'=>?float,'classable'=>bool,'annule'=>bool,'evalue'=>bool] — Règles 1/2/4 par trimestre.
        $par_trim_par_eleve = [];
        if ($ar) foreach ($trimestres as $i => $t) {
            $res_ar = ar_resultats_trimestre_cache($cid, (int)$t['id'], $id_annee);
            foreach ($eleves as $el) $par_trim_par_eleve[$i][(int)$el['id']] = ar_trim_eleve($res_ar, (int)$el['id']);
        }
        foreach ($dcomp_par_trim as $i => $d) {
            foreach ($eleves as $el) {
                $eid = (int)$el['id'];
                [$m, $classable, , $annule] = empty($d['competences_par_mat']) ? [null, false, 0.0, !empty($d['annules'][$eid])] : pv_moy_generale_comp(
                    $eid, $d['disciplines'], $d['competences_par_mat'], $d['notes_idx'], $d['notes_count'],
                    $d['nb_inscrits'], $d['mats_avec_notes'], $d['nb_mats_avec_notes'], $d['annules']
                );
                $par_trim_par_eleve[$i][$eid] = ['moy' => $m, 'classable' => $classable, 'annule' => $annule, 'evalue' => $d['nb_mats_avec_notes'] > 0];
            }
        }

        $decisions_idx = [];
        if (!$ar) foreach (db_all("SELECT * FROM decision_conseil WHERE id_classe=? AND id_annee=? AND type='annee'", [$cid, $id_annee]) as $r) {
            $decisions_idx[(int)$r['id_eleve']] = $r;
        }

        foreach ($eleves as $el) {
            $eid   = (int)$el['id'];
            $trims_eleve = [
                $par_trim_par_eleve[0][$eid] ?? ['moy' => null, 'classable' => false, 'annule' => false, 'evalue' => false],
                $par_trim_par_eleve[1][$eid] ?? ['moy' => null, 'classable' => false, 'annule' => false, 'evalue' => false],
                $par_trim_par_eleve[2][$eid] ?? ['moy' => null, 'classable' => false, 'annule' => false, 'evalue' => false],
            ];
            // moy_t : affichage par trimestre (moyenne si classé, null sinon —
            // le statut détaillé, pour distinguer "Annulé"/"Non classé"/"—",
            // est dans moy_t_statut).
            $moy_t = array_map(fn($t) => ($t['classable'] && $t['moy'] !== null) ? $t['moy'] : null, $trims_eleve);
            $moy_t_statut = array_map(function ($t) {
                if ($t['annule']) return 'annule';
                if ($t['classable'] && $t['moy'] !== null) return 'classe';
                if (!$t['evalue']) return 'vide';
                return 'non_classe';
            }, $trims_eleve);
            // Règle 3 : moyenne annuelle = somme / nb de trimestres réellement
            // évalués pour la classe (pas le nb de trimestres ayant une
            // moyenne pour CET élève) — voir pv_moy_annuelle_comp().
            $r3 = $ar ? ar_moy_annuelle($trims_eleve) : pv_moy_annuelle_comp($trims_eleve);
            $moy_annuelle = $r3['moy'];

            $abs_non_just = (float) eleve_absence_annuelle($el['matricule'] ?? '', $cid, $id_annee)['non_jus'];

            $dec = $decisions_idx[$eid] ?? null;
            if ($dec) {
                $decision        = $dec['decision'];
                $observation     = $dec['observation'];
                $decision_source = 'enregistree';
                $next_classe_id  = $dec['next_classe'] !== null ? (int)$dec['next_classe'] : null;
            } elseif ($moy_annuelle !== null) {
                $decision        = $moy_annuelle >= 10 ? 'Admis' : 'Redoublement';
                $observation     = null;
                $decision_source = $ar ? 'auto_ar' : 'auto';   // piste arabe : pas de conseil, décision automatique définitive
                $next_classe_id  = null;
            } else {
                $decision        = 'Non classé';
                $observation     = null;
                $decision_source = $ar ? 'auto_ar' : 'auto';
                $next_classe_id  = null;
            }

            if ($decision === 'Redoublement') {
                $classe_suivante_designation = $c['designation'];
            } elseif ($decision === 'Admis') {
                $classe_suivante_designation = $next_classe_id !== null
                    ? ($designations[$next_classe_id] ?? '(à définir)')
                    : '(à définir)';
            } else {
                $classe_suivante_designation = '—';
            }

            $out[] = [
                'id' => $eid, 'matricule' => $el['matricule'], 'niu' => $el['niu'] ?? null,
                'nom' => $el['nom'], 'prenom' => $el['prenom'] ?? null, 'sexe' => $el['sexe'] ?? null,
                'date_naiss' => $el['date_naiss'] ?? null, 'lieu_naiss' => $el['lieu_naiss'] ?? null,
                'id_classe' => $cid, 'classe_designation' => $c['designation'],
                'moy_t' => $moy_t, 'moy_t_statut' => $moy_t_statut, 'abs_non_just' => $abs_non_just,
                'moy_annuelle' => $moy_annuelle, 'nb_trim_evalues' => $r3['nb_evalues'], 'rang' => null,
                'decision' => $decision, 'decision_source' => $decision_source,
                'observation' => $observation,
                'next_classe_id' => $next_classe_id,
                'classe_suivante_designation' => $classe_suivante_designation,
            ];
        }
    }

    usort($out, function ($a, $b) {
        if ($a['moy_annuelle'] === null && $b['moy_annuelle'] === null) return 0;
        if ($a['moy_annuelle'] === null) return 1;
        if ($b['moy_annuelle'] === null) return -1;
        return $b['moy_annuelle'] <=> $a['moy_annuelle'];
    });
    $r = 1;
    foreach ($out as &$row) {
        if ($row['moy_annuelle'] !== null) { $row['rang'] = $r++; }
    }
    unset($row);

    return $out;
}

// ==== calc_liste_provisoire_comp ====
/**
 * Construit l'effectif prévisionnel d'une classe pour l'année SUIVANTE :
 * les redoublants de cette classe (statut 'RED') + les élèves admis
 * d'AUTRES classes dont la décision déjà enregistrée précise cette classe
 * comme classe suivante (statut 'NV'). Repose EXCLUSIVEMENT sur des
 * décisions du conseil déjà enregistrées (decision_conseil, type='annee')
 * — un élève encore seulement auto-calculé (jamais examiné par le
 * conseil) n'apparaît jamais ici puisque sa destination réelle est
 * inconnue.
 * La moyenne annuelle (uniquement pour le tri "Mérite" — jamais affichée,
 * absente du jeu de colonnes réduit de cet onglet) est recalculée à la
 * volée via calc_resultat_annuel_comp(), mais SEULEMENT pour les classes
 * D'ORIGINE réellement concernées (jamais un balayage de tout
 * l'établissement).
 */
function calc_liste_provisoire_comp(int $id_annee, int $id_classe_cible): array {
    $classe_cible = db_one("SELECT * FROM classe WHERE id=?", [$id_classe_cible]);
    if (!$classe_cible) return [];

    $decisions_red = db_all(
        "SELECT * FROM decision_conseil WHERE id_classe=? AND id_annee=? AND type='annee' AND decision='Redoublement'",
        [$id_classe_cible, $id_annee]
    );
    $decisions_nv = db_all(
        "SELECT * FROM decision_conseil WHERE id_annee=? AND type='annee' AND decision='Admis' AND next_classe=?",
        [$id_annee, $id_classe_cible]
    );
    if (empty($decisions_red) && empty($decisions_nv)) return [];

    // Regroupe les élèves à récupérer par classe D'ORIGINE (id_classe de la
    // décision) — calc_resultat_annuel_comp() n'est appelée qu'une fois par
    // classe d'origine réellement concernée, jamais pour tout l'établissement.
    $eleves_par_classe_origine = [];
    foreach ($decisions_red as $d) { $eleves_par_classe_origine[(int)$d['id_classe']]['RED'][] = (int)$d['id_eleve']; }
    foreach ($decisions_nv  as $d) { $eleves_par_classe_origine[(int)$d['id_classe']]['NV'][]  = (int)$d['id_eleve']; }

    $out = [];
    foreach ($eleves_par_classe_origine as $id_classe_origine => $groupes) {
        $par_eleve = [];
        foreach (calc_resultat_annuel_comp($id_annee, $id_classe_origine) as $r) { $par_eleve[$r['id']] = $r; }

        foreach (['RED', 'NV'] as $statut) {
            foreach ($groupes[$statut] ?? [] as $eid) {
                $r = $par_eleve[$eid] ?? null;
                if (!$r) continue; // élève plus inscrit/actif cette année : ignoré
                $out[] = [
                    'id' => $r['id'], 'matricule' => $r['matricule'], 'niu' => $r['niu'],
                    'nom' => $r['nom'], 'prenom' => $r['prenom'], 'sexe' => $r['sexe'],
                    'date_naiss' => $r['date_naiss'], 'lieu_naiss' => $r['lieu_naiss'],
                    'statut' => $statut, 'moy_annuelle_origine' => $r['moy_annuelle'],
                ];
            }
        }
    }

    usort($out, fn($a, $b) => strcmp(trim($a['nom'] . ' ' . ($a['prenom'] ?? '')), trim($b['nom'] . ' ' . ($b['prenom'] ?? ''))));

    return $out;
}

