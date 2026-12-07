<?php
// compte/changer_mot_de_passe.php — changement OBLIGATOIRE du mot de passe par
// défaut (07/12/2026, demande du propriétaire). compte/login.php pose
// $_SESSION['mdp_a_changer'] quand le mot de passe est encore l'identifiant
// (création ou réinitialisation du compte) ; exiger_connexion() ramène ici
// depuis toute autre page tant que ce n'est pas fait. Jamais pour les comptes
// propriétaires (le propriétaire et abz) ni les comptes système.
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../noyau/connexion.php';
require_once __DIR__ . '/../noyau/fonctions.php';
exiger_connexion();

if (empty($_SESSION['mdp_a_changer'])) rediriger('noyau/dashboard.php');

$secondaire = function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire';
$user_id    = (int) $_SESSION['user_id'];
$login      = (string) ($_SESSION['user']['login'] ?? '');
$erreur     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $mdp  = (string) ($_POST['mot_de_passe'] ?? '');
    $conf = (string) ($_POST['confirmer_mdp'] ?? '');
    if (mb_strlen($mdp) < 8) {
        $erreur = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($mdp !== $conf) {
        $erreur = 'Les deux mots de passe ne correspondent pas.';
    } elseif (mb_strtolower($mdp) === mb_strtolower($login) || str_contains(mb_strtolower($mdp), mb_strtolower($login)) && mb_strlen($login) >= 4) {
        $erreur = 'Le mot de passe ne doit pas contenir votre identifiant.';
    } elseif (preg_match('/^(.)\1*$/u', $mdp) || in_array(mb_strtolower($mdp), ['12345678', '123456789', '1234567890', 'azertyui', 'azertyuiop', 'password', 'motdepasse', 'qwertyui'], true)) {
        $erreur = 'Ce mot de passe est trop facile à deviner. Choisissez-en un autre.';
    } else {
        $hash = password_hash($mdp, PASSWORD_DEFAULT);
        if ($secondaire) db_exec("UPDATE utilisateur SET mot_de_passe=? WHERE id=?", [$hash, $user_id]);
        else             db_exec("UPDATE user SET pwd_user=? WHERE id_user=?", [$hash, $user_id]);
        unset($_SESSION['mdp_a_changer']);
        session_regenerate_id(true);
        if (function_exists('journaliser_action')) journaliser_action('mot_de_passe_change', null, 'changement obligatoire du mot de passe par défaut');
        flash_set('succes', 'Mot de passe enregistré. Utilisez-le désormais pour vous connecter.');
        // Ensuite, comme après une connexion normale : questions de sécurité proposées si absentes.
        $questions = function_exists('utilisateur_a_questions') && !utilisateur_a_questions($user_id)
                  && !(function_exists('questions_securite_reportees') && questions_securite_reportees());
        rediriger($questions ? 'compte/configurer_securite.php' : 'noyau/dashboard.php');
    }
}

$titre_page = 'Choisir votre mot de passe';
require_once __DIR__ . '/../noyau/layout/header.php';
?>
<div class="page-titre d-flex justify-content-between align-items-center">
  <h4><i class="bi bi-key me-1 text-primary"></i><?= h($titre_page) ?></h4>
</div>

<div class="alert alert-warning py-2" style="font-size:.9rem;max-width:640px">
  <i class="bi bi-shield-exclamation me-1"></i>
  Vous utilisez encore le mot de passe donné à la création de votre compte (identique à votre identifiant).
  Pour protéger votre compte, choisissez votre propre mot de passe avant de continuer.
</div>
<?php if ($erreur): ?><div class="alert alert-danger py-2" style="max-width:640px"><?= h($erreur) ?></div><?php endif; ?>

<div class="card" style="max-width:640px">
  <div class="card-body">
    <form method="post" autocomplete="off">
      <?= csrf_champ() ?>
      <input type="text" name="username" value="<?= h($login) ?>" autocomplete="username" hidden>
      <div class="mb-3">
        <label class="form-label">Identifiant</label>
        <input type="text" class="form-control" value="<?= h($login) ?>" disabled>
      </div>
      <div class="mb-3">
        <label class="form-label">Nouveau mot de passe</label>
        <input type="password" name="mot_de_passe" class="form-control" minlength="8" required autocomplete="new-password" autofocus>
        <div class="form-text">8 caractères au moins, sans votre identifiant. Exemple de bonne idée : trois mots et un chiffre.</div>
      </div>
      <div class="mb-3">
        <label class="form-label">Confirmer le mot de passe</label>
        <input type="password" name="confirmer_mdp" class="form-control" minlength="8" required autocomplete="new-password">
      </div>
      <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Enregistrer et continuer</button>
      <a href="<?= APP_URL ?>/compte/logout.php" class="btn btn-light ms-1">Se déconnecter</a>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/../noyau/layout/footer.php'; ?>
