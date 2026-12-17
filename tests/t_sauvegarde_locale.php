<?php
// Copie de sauvegarde locale (17/12/2026) : dump complet / simple, relecture
// dans des bases temporaires zz_test_*, images conservées à l'import simple,
// import par paquets. Aucune base d'école n'est modifiée.
require __DIR__ . '/_amorce.php';
require_once 'bd/lib/ecole_maintenance.php';

$srv = mysqli_connect(DB_HOST, DB_USER, DB_PASS); mysqli_set_charset($srv, 'utf8mb4');
$tmp = []; $bases = []; $backups = [];
$nettoyer = function () use (&$tmp, &$bases, &$backups, $srv) {
    foreach ($bases as $b) mysqli_query($srv, "DROP DATABASE IF EXISTS `$b`");
    foreach (array_merge($tmp, $backups) as $f) @unlink($f);
};
set_exception_handler(function ($e) use ($nettoyer) { $nettoyer(); ok(false, 'exception : ' . $e->getMessage()); });
$val = fn(string $db, string $q) => mysqli_fetch_row(mysqli_query($srv, str_replace('{d}', "`$db`", $q)))[0];
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==') . "\0;\n'\\";
foreach (['secondaire' => ['id', 'nom', 'photo_bin'], 'primaire' => ['id_eleve', 'Nom_elv', 'Photo_elv']] as $type => [$id, $nom, $col]) {
    $src = assoc_val("SELECT db_name FROM etablissement WHERE type_enseignement=? AND actif=1 ORDER BY id LIMIT 1", [$type]);
    if (!$src) { echo "  – pas d'école $type\n"; continue; }
    $b = "zz_test_sauv_$type"; $bases[] = $b;
    mysqli_query($srv, "DROP DATABASE IF EXISTS `$b`"); mysqli_query($srv, "CREATE DATABASE `$b` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $dump = function (string $db, bool $simple) use (&$tmp): string {
        $tmp[] = $f = tempnam(sys_get_temp_dir(), 'zzsl'); ecole_dump_vers_fichier($db, $f, true, $simple);
        return ecole_maint_lire_gz($f);
    };
    $importer = function (string $sql) use ($b, &$backups): array { $r = ecole_importer_sql($b, $sql); if ($r['backup']) $backups[] = $r['backup']; return $r; };
    $r = $importer($dump($src, false));
    ok($r['ok'], "$type : dump complet relu (" . ($r['ok'] ? $r['tables'] . ' tables' : $r['message']) . ')');
    egal($val($src, 'SELECT COUNT(*) FROM {d}.eleve'), $val($b, 'SELECT COUNT(*) FROM {d}.eleve'), "$type : mêmes élèves");
    // deux élèves photographiés (octets pièges : NUL, « ; + saut de ligne », apostrophe, \)
    $ids = array_column(mysqli_fetch_all(mysqli_query($srv, "SELECT $id FROM `$b`.eleve ORDER BY $id LIMIT 2")), 0);
    $h = bin2hex($png);
    mysqli_query($srv, "UPDATE `$b`.eleve SET $col=NULL"); mysqli_query($srv, "UPDATE `$b`.eleve SET $col=0x$h" . ($type === 'secondaire' ? ", photo='bd'" : '') . " WHERE $id IN ($ids[0],$ids[1])");
    $complet = $dump($b, false); $simple = $dump($b, true);
    ok(strpos($simple, 'SIGES:SANS-IMAGES') !== false && strlen($simple) < strlen($complet), "$type : dump simple marqué, plus léger");
    ok(strpos($simple, "IHDR") === false && strpos($complet, "IHDR") !== false, "$type : images seulement dans le dump complet");
    // import simple : photos conservées, sauf pour l'élève dont le nom ne correspond plus
    mysqli_query($srv, "UPDATE `$b`.eleve SET $nom='AUTRE PERSONNE' WHERE $id=$ids[1]");
    $r = $importer($simple);
    ok($r['ok'], "$type : import simple accepté" . ($r['ok'] ? '' : ' — ' . $r['message']));
    egal($h, strtolower((string) $val($b, "SELECT HEX($col) FROM {d}.eleve WHERE $id=$ids[0]")), "$type : photo conservée à l'octet près");
    egal(null, $val($b, "SELECT $col FROM {d}.eleve WHERE $id=$ids[1]"), "$type : pas de photo sur un autre élève");
    egal('0', (string) $val($b, "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$b' AND table_name LIKE 'zz\\_img%'"), "$type : tables provisoires retirées");
    $r = $importer($complet);
    egal('2', (string) $val($b, "SELECT COUNT(*) FROM {d}.eleve WHERE $col=0x$h"), "$type : dump complet → photos restaurées");
}
// Gros import : découpé, donc indépendant de max_allowed_packet
$b = 'zz_test_sauv_gros'; $bases[] = $b; mysqli_query($srv, "DROP DATABASE IF EXISTS `$b`"); mysqli_query($srv, "CREATE DATABASE `$b`");
$l = ecole_maint_lien($b); $bloc = str_repeat('x;\\n', 250000); $sql = "CREATE TABLE t (i INT, v LONGTEXT);\n";
for ($i = 0; $i < 12; $i++) $sql .= "INSERT INTO t VALUES ($i, '$bloc');\n";
ecole_maint_executer_sql($l, $sql . "-- fin\n");
egal(['12', '9000000'], mysqli_fetch_row(mysqli_query($l, "SELECT COUNT(*), SUM(LENGTH(v)) FROM t")), 'import de 12 Mo par paquets, texte « ; + saut de ligne » intact');
$err = false; try { ecole_maint_executer_sql($l, "INSERT INTO absente VALUES (1);\n"); } catch (\Throwable $e) { $err = true; }
ok($err, 'erreur SQL signalée');
mysqli_close($l);
$nettoyer();
