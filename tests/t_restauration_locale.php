<?php
// Import de sauvegardes pour plusieurs écoles (17/12/2026) : contrôles du
// fichier, retour en arrière, version de schéma. Travaille dans la base
// temporaire zz_test_resto et une école fictive ZZSAUV, retirées à la fin.
require __DIR__ . '/_amorce.php';
require_once 'bd/lib/ecole_maintenance.php';

$prim = assoc_one("SELECT * FROM etablissement WHERE type_enseignement='primaire' AND actif=1 ORDER BY id LIMIT 1");
$sec  = assoc_one("SELECT * FROM etablissement WHERE type_enseignement='secondaire' AND actif=1 ORDER BY id LIMIT 1");
if (!$prim || !$sec) passer('il faut une école primaire et une secondaire');

$b = 'zz_test_resto'; $tmp = []; $backups = [];
$srv = mysqli_connect(DB_HOST, DB_USER, DB_PASS); mysqli_set_charset($srv, 'utf8mb4');
$nettoyer = function () use (&$tmp, &$backups, $srv, $b) {
    assoc_exec("DELETE FROM etablissement WHERE code='ZZSAUV' AND db_name=?", [$b]);
    mysqli_query($srv, "DROP DATABASE IF EXISTS `$b`");
    foreach (array_merge($tmp, array_filter($backups)) as $f) @unlink($f);
};
set_exception_handler(function ($e) use ($nettoyer) { $nettoyer(); ok(false, 'exception : ' . $e->getMessage()); });
mysqli_query($srv, "DROP DATABASE IF EXISTS `$b`");
mysqli_query($srv, "CREATE DATABASE `$b` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$fichier = function () use (&$tmp): string { return $tmp[] = tempnam(sys_get_temp_dir(), 'zzrl'); };
$dump    = function (string $db) use ($fichier): string { $f = $fichier(); ecole_dump_vers_fichier($db, $f, true); return ecole_maint_lire_gz($f); };
$ecrire  = function (string $sql) use ($fichier): string { $f = $fichier(); file_put_contents($f, gzencode($sql)); return $f; };
$eleves  = fn() => (int) mysqli_fetch_row(mysqli_query($srv, "SELECT COUNT(*) FROM `$b`.eleve"))[0];
$l = ecole_maint_lien($b); ecole_maint_executer_sql($l, $dump($prim['db_name'])); mysqli_close($l);

$avant = $eleves(); $bon = $dump($b);
$r = ecole_importer_sql($b, $dump(DB_NAME_ASSOC));
ok(!$r['ok'] && $r['backup'] === null, "annuaire refusé comme base d'école");
$r = ecole_importer_sql($b, substr($bon, 0, (int) (strlen($bon) * .7)));
ok(!$r['ok'] && $r['backup'] === null, 'fichier coupé refusé');
$mauvais = str_replace("\nSET FOREIGN_KEY_CHECKS=1;", "\nINSERT INTO table_absente VALUES (1);\nSET FOREIGN_KEY_CHECKS=1;", $bon);
$r = ecole_importer_sql($b, $mauvais); $backups[] = $r['backup'];
ok(!$r['ok'] && !empty($r['remis']), "erreur en cours d'import : état précédent remis");
egal($avant, $eleves(), 'mêmes élèves après le retour en arrière');

// École fictive de l'annuaire
assoc_exec("INSERT INTO etablissement (code, nom, db_name, type_enseignement, actif) VALUES ('ZZSAUV', 'Test sauvegarde', ?, 'primaire', 1)", [$b]);
$id = (int) assoc_val("SELECT id FROM etablissement WHERE code='ZZSAUV'");
$vm = max(array_keys(assoc_migrations_disponibles('primaire')));
assoc_exec("INSERT INTO schema_version_etab (id_etablissement, version) VALUES (?, ?)", [$id, $vm]);
$version = fn() => (int) assoc_val("SELECT version FROM schema_version_etab WHERE id_etablissement=?", [$id]);
$actif   = fn() => (int) assoc_val("SELECT actif FROM etablissement WHERE id=?", [$id]);
$autre_nom = fn(string $sql) => preg_replace('/ de `\w+`/', ' de `base_en_ligne`', $sql, 1);
$importer = function (string $f, string $nom = 'x.sql.gz') use ($id, &$backups): array { $r = ecole_restaurer_fichier($id, $f, $nom); $backups[] = $r['backup'] ?? null; return $r; };

$sql_sec = $dump($sec['db_name']);
$r = $importer($ecrire($sql_sec));
ok(!$r['ok'] && strpos($r['message'], $sec['code']) !== false, "sauvegarde d'une autre école refusée");
$r = $importer($ecrire($autre_nom($sql_sec)));
ok(!$r['ok'] && strpos($r['message'], 'secondaire') !== false, 'secondaire dans une école primaire refusé');
egal([$avant, 1], [$eleves(), $actif()], 'après les refus : base et école inchangées');
$bon = $dump($b);
ok(strpos($bon, "-- SIGES:SCHEMA v$vm\n") !== false, 'version de schéma notée dans la sauvegarde');
$r = $importer($ecrire($autre_nom($bon)));
ok($r['ok'], 'sauvegarde venue du serveur en ligne (autre nom de base) importée : ' . $r['message']);
egal([$vm, 1], [$version(), $actif()], "schéma à jour, école rouverte");
$r = $importer($ecrire(str_replace("\nSET FOREIGN_KEY_CHECKS=1;", "\nINSERT INTO table_absente VALUES (1);\nSET FOREIGN_KEY_CHECKS=1;", $bon)));
egal([false, 1, $avant], [$r['ok'], $actif(), $eleves()], 'import raté : données remises, école rouverte');
$z = $fichier(); $x = ecole_export_zip($id, $z);
$r = $importer($z, 'x.zip');
ok($x['ok'] && $r['ok'], 'archive complète relue : ' . $r['message']);
// Vraie sauvegarde ancienne : sans la table de la v73 ni la colonne de la v72
mysqli_query($srv, "DROP TABLE `$b`.evaluation_annulee_arabe"); mysqli_query($srv, "ALTER TABLE `$b`.etablissement DROP COLUMN saisie_seq_enseignant");
assoc_exec("UPDATE schema_version_etab SET version=71 WHERE id_etablissement=?", [$id]);
$vieux = $dump($b);
foreach (['notée' => $vieux, 'absente' => preg_replace('/-- SIGES:SCHEMA v\d+\n/', '', $vieux, 1)] as $cas => $sql) {
    assoc_exec("UPDATE schema_version_etab SET version=? WHERE id_etablissement=?", [$vm, $id]);
    $r = $importer($ecrire($sql));
    $l = ecole_maint_lien($b);
    ok($r['ok'] && $version() === $vm && ecole_maint_colonne($l, 'evaluation_annulee_arabe', 'annule_le') && ecole_maint_colonne($l, 'etablissement', 'saisie_seq_enseignant'),
        "sauvegarde ancienne (version $cas) : schéma remis à niveau — " . $r['message']);
    mysqli_close($l);
}
$nettoyer();
