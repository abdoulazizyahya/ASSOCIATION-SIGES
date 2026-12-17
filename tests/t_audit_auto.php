<?php
// tests/t_audit_auto.php — journal d'audit automatique (bd/lib/audit_auto.php) :
// reconnaissance des écritures SQL, sans base de données.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../bd/lib/audit_auto.php';
$ok = $ko = 0;
$v = function (string $nom, $obtenu, $attendu) use (&$ok, &$ko) {
    if ($obtenu === $attendu) { $ok++; echo "  ✔ $nom\n"; } else { $ko++; echo "  ✘ $nom : " . json_encode($obtenu) . "\n"; }
};
$v('ajout', audit_auto_analyser("INSERT INTO eleve (nom) VALUES (?)"), ['ajout', 'eleve']);
$v('ajout ignore', audit_auto_analyser("INSERT IGNORE INTO `note` (a) VALUES (1)"), ['ajout', 'note']);
$v('modification', audit_auto_analyser("\n  UPDATE note SET valeur=? WHERE id=?"), ['modif', 'note']);
$v('suppression', audit_auto_analyser("DELETE FROM classe WHERE id=?"), ['suppr', 'classe']);
$v('lecture non notée', audit_auto_analyser("SELECT * FROM eleve"), null);
$v('table technique non notée', audit_auto_analyser("UPDATE notification SET lue=1"), null);
$v('ligne de commande : rien', audit_auto_actif(), false);
echo "  → $ok réussi(s), $ko échec(s)\n";
exit($ko ? 1 : 0);
