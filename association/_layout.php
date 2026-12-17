<?php
// ── Shell de l'interface association (portail multi-établissement) ──
//  MÊME système de design que l'app école (assets/css/style.css) :
//  thème clair, marine + or, sidebar fixe + topbar collante + contenu
//  en cartes, titres Georgia — voir assets/css/association.css.
//
//  API inchangée :
//    asso_haut(string $titre, bool $avec_nav = true)  — ouvre la page
//    asso_bas()                                       — la ferme
//
//  $avec_nav = false → page d'authentification centrée, sans sidebar
//  (association/login.php).

// Entrées de navigation, regroupées par rubrique (24/10/2026) :
// [label, icône bootstrap, chemin relatif à /association/, préfixes qui
// activent l'entrée, superadmin seulement ?, propriétaire seulement ?].
// Une rubrique dont aucune entrée n'est visible n'affiche pas son titre.
function _asso_nav_entrees(): array {
    return [
        'Vue d\'ensemble' => [
            ['Tableau de bord', 'speedometer2',  'dashboard.php',       ['dashboard.php'],                           true,  false],   // association/dashboard.php (pas noyau/ : 404)
            ['Copie de sauvegarde', 'usb-drive',  'sauvegarde_locale.php', ['sauvegarde_locale.php'],                 true,  false],   // sur l'ordinateur / clé USB (17/12/2026)
            ['Importer des sauvegardes', 'cloud-upload', 'restauration_locale.php', ['restauration_locale.php'],        true,  true],    // plusieurs écoles à la fois (17/12/2026)
            ['Établissements',  'buildings',     'index.php',           ['index.php', 'etablissement', 'ecole_bd_'], false, false],
        ],
        'Gestion des écoles' => [
            ['Licences',        'key',           'licences.php',        ['licences.php'],                            true,  true],    // toutes les écoles (23/10/2026)
            ['Signature des documents', 'vector-pen', 'signatures_documents.php', ['signatures_documents.php'],     true,  true],    // décision du propriétaire (24/10/2026)
            ['Migrations',      'database-gear', 'migrations.php',      ['migrations.php', 'versions.php'],          true,  true],
            ['Registre NIU',    'person-vcard',  'niu/index.php',       ['niu/'],                                    false, false],
            ['Personnel',       'person-badge',  'personnel/liste.php', ['personnel/'],                              false, false],
        ],
        'Comptes et accès' => [
            ['Membres',         'people',        'membres/index.php',   ['membres/'],                                true,  false],
            ['Privilèges',      'sliders',       'acces.php',           ['acces.php'],                               true,  false],
            ['Ma sécurité',     'shield-lock',   'securite.php',        ['securite.php'],                            false, false],
        ],
        'Administration' => [
            ['Réglages du site', 'gear',         'parametres.php',      ['parametres.php'],                          true,  false],   // page d'entrée du site (18/10/2026)
            ['Journal',         'journal-text',  'journal.php',         ['journal.php'],                             true,  false],
            ['Mise à jour',     'cloud-arrow-up', 'mise_a_jour.php',    ['mise_a_jour.php'],                         true,  true],    // code SIGES sans FTP, zip signé (16/11/2026)
            ['Accès MySQL',     'person-lock',   'acces_bd.php',        ['acces_bd.php'],                            true,  true],    // diagnostic droits cPanel (21/10/2026)
        ],
    ];
}

// Chemin de la page courante, relatif à /association/ (ex. « membres/voir.php »).
function _asso_chemin_courant(): string {
    $s = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $p = strpos($s, '/association/');
    return $p === false ? basename($s) : substr($s, $p + strlen('/association/'));
}

function asso_haut(string $titre, bool $avec_nav = true): void {
    $GLOBALS['_asso_avec_nav'] = $avec_nav;
    // Localisation : facultative depuis le 30/11/2026 — audit_gps_exiger() n'a plus d'effet (voir audit_gps_script()).
    if ($avec_nav && function_exists('audit_gps_exiger')) audit_gps_exiger(APP_URL . '/association/logout.php');

    $m           = function_exists('membre_connecte') ? membre_connecte() : [];
    $superadmin  = function_exists('est_superadmin_association') && est_superadmin_association();
    $proprietaire = function_exists('est_proprietaire_association') && est_proprietaire_association();
    $nom_membre = trim(($m['prenom'] ?? '') . ' ' . ($m['nom'] ?? '')) ?: 'Membre';
    $initiale   = mb_strtoupper(mb_substr($m['prenom'] ?? ($m['nom'] ?? '?'), 0, 1));

    $courant = _asso_chemin_courant();
    $css_ver = @filemtime(__DIR__ . '/../assets/css/association.css') ?: time();
    // Nom de l'association (défini dans config.local.php par l'assistant
    // d'installation) — sinon libellé générique.
    $asso_nom  = (defined('ASSOC_NOM') && ASSOC_NOM !== '') ? ASSOC_NOM : 'Association';
    $asso_marq = mb_strtoupper($asso_nom, 'UTF-8');
    ?>
<!DOCTYPE html>
<html lang="<?= langue_interface() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($titre) ?> — <?= h($asso_nom) ?></title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/inter/inter.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/association.css?v=<?= $css_ver ?>">
</head>
<body>
<?php if (!$avec_nav): ?>
  <div class="asso-auth">
    <?= selecteur_langue_html("position:absolute;top:12px;right:12px") ?>
    <div class="auth-box">
      <div class="auth-brand">
        <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
        <span class="t"><?= h($asso_marq) ?></span>
      </div>
<?php else: ?>
  <div class="asso-shell">

    <aside class="asso-sidebar" id="assoSidebar">
      <div class="asso-brand">
        <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
        <div>
          <div class="brand-name"><?= h($asso_marq) ?></div>
          <div class="brand-sub">Portail multi-établissement</div>
        </div>
      </div>

      <nav class="asso-nav">
        <?php foreach (_asso_nav_entrees() as $rubrique => $entrees):
          $visibles = array_filter($entrees, fn($e) => (!$e[4] || $superadmin) && (!$e[5] || $proprietaire));
          if (!$visibles) continue; ?>
          <div class="nav-label"><?= h($rubrique) ?></div>
          <?php foreach ($visibles as [$label, $icone, $href, $prefixes]): ?>
            <?php
              $actif = false;
              foreach ($prefixes as $pref) {
                  if ($courant === $pref || strpos($courant, $pref) === 0) { $actif = true; break; }
              }
            ?>
            <a href="<?= APP_URL ?>/association/<?= $href ?>" class="<?= $actif ? 'active' : '' ?>">
              <i class="bi bi-<?= $icone ?>"></i><span><?= h($label) ?></span>
            </a>
          <?php endforeach; ?>
        <?php endforeach; ?>
      </nav>

      <div class="asso-sidebar-footer">
        <div class="asso-user">
          <span class="avatar"><?= h($initiale ?: 'M') ?></span>
          <div>
            <div class="u-name"><?= h($nom_membre) ?></div>
            <div class="u-role"><?= $proprietaire ? 'Propriétaire' : ($superadmin ? 'Administrateur' : 'Membre') ?></div>
          </div>
        </div>
        <a href="<?= APP_URL ?>/association/logout.php" class="logout">
          <i class="bi bi-box-arrow-right"></i><span>Déconnexion</span>
        </a>
      </div>
    </aside>
    <div class="asso-backdrop" id="assoBackdrop"></div>

    <div class="asso-main">
      <header class="asso-topbar">
        <button type="button" class="asso-burger" id="assoBurger" aria-label="Menu"><i class="bi bi-list"></i></button>
        <span class="tb-title d-none d-sm-inline">Portail association</span>
        <span class="tb-badge ms-auto"><i class="bi bi-diagram-3 me-1"></i><?= $proprietaire ? 'Propriétaire' : ($superadmin ? 'Admin' : 'Membre') ?></span>
        <?= selecteur_langue_html() ?>
      </header>

      <div class="asso-content">
        <div class="asso-wrap">
          <div id="flash-zone"><?= function_exists('flash_html') ? flash_html() : '' ?></div>
          <?php if ($proprietaire && $courant !== 'migrations.php'):
            // Bandeau « schéma en retard » — demande explicite du 13/09/2026 :
            // rappel visible pour le propriétaire, AUCUNE application
            // automatique (voir connexion_assoc.php::assoc_migrations_en_retard()).
            // Masqué sur migrations.php elle-même (déjà tout le détail là-bas).
            $migr_retard_asso = function_exists('assoc_migrations_en_retard') ? assoc_migrations_en_retard() : [];
            if ($migr_retard_asso): ?>
          <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2 py-2 px-3 mb-3" style="font-size:.82rem">
            <i class="bi bi-database-gear"></i>
            <span><strong><?= count($migr_retard_asso) ?></strong> école(s) avec un schéma en retard
              (<?= h(implode(', ', array_map(fn($e) => $e['code'], $migr_retard_asso))) ?>) —
              certaines nouveautés peuvent ne pas fonctionner tant que la migration n'est pas appliquée.</span>
            <a href="<?= APP_URL ?>/association/migrations.php" class="btn btn-sm btn-warning ms-auto">Voir les migrations</a>
          </div>
          <?php endif; endif; ?>
          <h1 class="asso-page-title"><?= h($titre) ?></h1>
<?php endif; ?>
<?php
}

function asso_bas(): void {
    $avec_nav = $GLOBALS['_asso_avec_nav'] ?? true;
    ?>
<?php if (!$avec_nav): ?>
    </div><!-- .auth-box -->
  </div><!-- .asso-auth -->
<?php else: ?>
        </div><!-- .asso-wrap -->
      </div><!-- .asso-content -->
    </div><!-- .asso-main -->
  </div><!-- .asso-shell -->
  <script>
    (function () {
      var b = document.getElementById('assoBurger'),
          bd = document.getElementById('assoBackdrop');
      function close(){ document.body.classList.remove('asso-nav-open'); }
      if (b) b.addEventListener('click', function () { document.body.classList.toggle('asso-nav-open'); });
      if (bd) bd.addEventListener('click', close);
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    })();
  </script>
<?php endif; ?>
<script src="<?= APP_URL ?>/assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<?= $avec_nav && function_exists('audit_gps_script') ? audit_gps_script() : '' /* position GPS après connexion (31/10/2026) */ ?>
</body>
</html>
<?php
}
