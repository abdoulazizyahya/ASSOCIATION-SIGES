<?php
// =====================================================================
//  bd/assoc/comptes_proprietaires.php — 01/12/2026
//  Vérifie et RÉENREGISTRE les comptes PROPRIÉTAIRES (comptes_proprietaires() :
//  COMPTE_PROPRIETAIRE*_LOGIN / _HASH de config.php) dans CHAQUE école de
//  l'annuaire — supprimés ou abîmés dans certaines écoles (demande du 01/12/2026).
//  Uniquement ces comptes (pas les comptes par défaut : bd/assoc/comptes_par_defaut.php).
//
//  Primaire (user ⋈ enseignant) :
//   - compte absent                     -> recréé (FONDATEUR, fiche au statut 'systeme',
//                                          mot de passe = empreinte de config.php) ;
//   - compte sans fiche du personnel    -> fiche recréée et rattachée ;
//   - fiche au mauvais statut / fonction -> statut 'systeme', fonction FONDATEUR ;
//   - compte désactivé (user.actif = 0) -> réactivé.
//  Secondaire (utilisateur) :
//   - compte absent -> recréé (ADMIN, compte_systeme = 1) ;
//   - existant      -> compte_systeme = 1, rôle ADMIN, actif = 1.
//  Le mot de passe d'un compte EXISTANT n'est jamais modifié.
//
//  Idempotent. Aperçu par défaut, --go pour écrire ; --primaire : écoles primaires seules.
//  Usage :  php bd/assoc/comptes_proprietaires.php [--go] [--primaire]
//  En HTTP (mutualisé sans shell), jeton obligatoire :
//    /bd/assoc/comptes_proprietaires.php?token=<BACKUP_TOKEN>            (aperçu)
//    /bd/assoc/comptes_proprietaires.php?token=<BACKUP_TOKEN>&go=1       (applique)
//    … &primaire=1 : écoles primaires seulement
// =====================================================================

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../noyau/connexion_assoc.php';

$est_cli = (PHP_SAPI === 'cli');
if (!$est_cli) {
    header('Content-Type: text/plain; charset=utf-8');
    $token = (string) ($_GET['token'] ?? '');
    if (!defined('BACKUP_TOKEN') || BACKUP_TOKEN === '' || !hash_equals(BACKUP_TOKEN, $token)) {
        http_response_code(403);
        die("Accès refusé : jeton invalide (BACKUP_TOKEN de config.local.php).\n");
    }
}
$arg = fn(string $cli, string $get) => $est_cli ? in_array($cli, $argv ?? [], true) : (($_GET[$get] ?? '') === '1');
$appliquer     = $arg('--go', 'go');
$primaire_seul = $arg('--primaire', 'primaire');
if (!annuaire_dispo()) die("Annuaire absent.\n");

$proprietaires = comptes_proprietaires();
if (!$proprietaires) die("Aucun compte propriétaire configuré (COMPTE_PROPRIETAIRE_LOGIN / _HASH dans config.php).\n");
// Identifiant affiché masqué (un e-mail n'apparaît pas en clair dans le rapport).
$aff = fn(string $l) => str_contains($l, '@') ? substr($l, 0, 2) . '…@' . substr(strrchr($l, '@'), 1) : $l;

echo "=== Comptes propriétaires (" . implode(', ', array_map($aff, array_keys($proprietaires))) . ") ===\n";
echo $appliquer ? "MODE APPLICATION\n\n" : "MODE APERÇU — --go (ou &go=1) pour écrire\n\n";

$bilan = ['ok' => 0, 'corrige' => 0, 'erreur' => 0];
foreach (assoc_all("SELECT id, code, nom, type_enseignement FROM etablissement ORDER BY type_enseignement, nom") as $e) {
    $type = $e['type_enseignement'] === 'secondaire' ? 'secondaire' : 'primaire';
    if ($primaire_seul && $type !== 'primaire') continue;
    echo str_pad((string) $e['code'], 10) . " {$e['nom']} ($type)\n";
    try {
        avec_ecole((int) $e['id'], function (mysqli $l) use ($type, $appliquer, $proprietaires, $aff, &$bilan) {
            $col = fn(string $t, string $c) => (bool) ecole_one($l, "SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?", [$t, $c]);
            $actions = 0;
            foreach ($proprietaires as $login => $hash) {
                $nom = $aff($login);
                if ($type === 'secondaire') {
                    if (!$col('utilisateur', 'compte_systeme')) { echo "    ! migration secondaire v16 non appliquée — école ignorée\n"; return; }
                    $u = ecole_one($l, "SELECT id, role, actif, compte_systeme FROM utilisateur WHERE login=?", [$login]);
                    if (!$u) {
                        echo "    + $nom : compte absent -> recréé (ADMIN, compte système)\n"; $actions++;
                        if ($appliquer) creer_compte_ecole($l, 'secondaire', 'ADMIN', $login, $hash, 'Propriétaire', 'SIGES', true);
                    } elseif (!(int) $u['compte_systeme'] || $u['role'] !== 'ADMIN' || !(int) $u['actif']) {
                        echo "    ~ $nom : rôle {$u['role']}, système=" . (int) $u['compte_systeme'] . ", actif=" . (int) $u['actif'] . " -> ADMIN, système, actif (mot de passe inchangé)\n"; $actions++;
                        if ($appliquer) ecole_exec($l, "UPDATE utilisateur SET compte_systeme=1, role='ADMIN', actif=1 WHERE id=?", [(int) $u['id']]);
                    }
                    continue;
                }
                // ── Primaire ──
                $a_actif = $col('user', 'actif');
                $u = ecole_one($l, "SELECT u.id_user, u.matricule_ens" . ($a_actif ? ', u.actif' : '') . " FROM user u WHERE u.login_user=?", [$login]);
                if (!$u) {
                    echo "    + $nom : compte absent -> recréé (FONDATEUR, fiche système)\n"; $actions++;
                    if ($appliquer) creer_compte_ecole($l, 'primaire', 'FONDATEUR', $login, $hash, 'Propriétaire', 'SIGES', true);
                    continue;
                }
                $f = $u['matricule_ens'] ? ecole_one($l, "SELECT matricule_ens, id_fonction, statut_ens FROM enseignant WHERE matricule_ens=?", [(int) $u['matricule_ens']]) : null;
                if (!$f) {
                    echo "    ~ $nom : fiche du personnel absente -> recréée et rattachée (mot de passe inchangé)\n"; $actions++;
                    if ($appliquer) {
                        ecole_exec($l, "INSERT INTO enseignant (nom_ens, prenom_ens, id_fonction, statut_ens) VALUES ('Propriétaire', 'SIGES', 'FONDATEUR', 'systeme')");
                        ecole_exec($l, "UPDATE user SET matricule_ens=? WHERE id_user=?", [(int) mysqli_insert_id($l), (int) $u['id_user']]);
                    }
                } elseif ($f['statut_ens'] !== 'systeme' || $f['id_fonction'] !== 'FONDATEUR') {
                    echo "    ~ $nom : fiche {$f['id_fonction']} / statut " . ($f['statut_ens'] ?? 'NULL') . " -> FONDATEUR / systeme (mot de passe inchangé)\n"; $actions++;
                    if ($appliquer) ecole_exec($l, "UPDATE enseignant SET id_fonction='FONDATEUR', statut_ens='systeme' WHERE matricule_ens=?", [(int) $f['matricule_ens']]);
                }
                if ($a_actif && !(int) ($u['actif'] ?? 1)) {
                    echo "    ~ $nom : compte désactivé -> réactivé\n"; $actions++;
                    if ($appliquer) ecole_exec($l, "UPDATE user SET actif=1 WHERE id_user=?", [(int) $u['id_user']]);
                }
            }
            if ($actions) { $bilan['corrige']++; } else { echo "    ok\n"; $bilan['ok']++; }
        });
    } catch (Throwable $t) {
        echo "    ! " . $t->getMessage() . "\n";
        $bilan['erreur']++;
    }
}
echo "\nÉcoles déjà en ordre : {$bilan['ok']} — à corriger" . ($appliquer ? ' (corrigées)' : '') . " : {$bilan['corrige']} — en erreur : {$bilan['erreur']}\n";
echo $appliquer ? "Terminé.\n" : "Aperçu seulement : relancer avec --go (ou &go=1) pour appliquer.\n";
