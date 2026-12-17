<?php
// tests/t_mdp_regle.php — règle unique des mots de passe (mdp_refus(), noyau/connexion_assoc.php).
require_once __DIR__ . '/_amorce.php';
$ok = $ko = 0;
$v = function (string $nom, bool $accepte, ?string $refus) use (&$ok, &$ko) {
    if (($refus === null) === $accepte) { $ok++; echo "  ✔ $nom\n"; } else { $ko++; echo "  ✘ $nom : " . var_export($refus, true) . "\n"; }
};
$v('propriétaire, identifiant court repris', true, mdp_refus('xyz', 'xyz', true));
$v('propriétaire, 3 lettres : 2 refusés', false, mdp_refus('xy', 'xyz', true));
$v('propriétaire, 1 lettre : 1 accepté', true, mdp_refus('x', 'x', true));
$v('propriétaire, identifiant long : 5 refusés', false, mdp_refus('abcde', 'proprio', true));
$v('autre compte, identifiant court repris', false, mdp_refus('xyz', 'xyz'));
$v('autre compte, 5 caractères', false, mdp_refus('ab3de', 'paul'));
$v('autre compte, 6 caractères', true, mdp_refus('ab3def', 'paul'));
$v('autre compte, égal à l\'identifiant', false, mdp_refus('PaulDupont', 'pauldupont'));
$v('trop évident', false, mdp_refus('123456', 'paul'));
$v('caractère répété', false, mdp_refus('aaaaaa', 'paul'));
$v('administration : identifiant en mot de passe provisoire', true, mdp_refus('paul', 'paul', false, true));
$v('administration : 4 caractères quelconques', false, mdp_refus('zz9z', 'paul', false, true));
echo "  → $ok réussi(s), $ko échec(s)\n";
exit($ko ? 1 : 0);
