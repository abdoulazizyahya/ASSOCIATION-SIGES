<?php
// Pages en anglais : traduction de la page produite (noyau/langue.php::traduction_sortie).
require __DIR__ . '/_amorce.php';

$html = '<h1>Liste des élèves :</h1>'
      . '<button>Enregistrer</button> <input type="submit" value="Annuler">'
      . '<input name="nom" value="Classe" placeholder="Rechercher un élève">'
      . '<span>Séquence 2</span><td>929 élève(s)</td><td>Page 1 / 38 · 929 élève(s)</td>'
      . '<td>Classe (optionnel)</td><td>DAWAÏ FRANÇOIS</td><td>An</td>'
      . '<textarea>Enregistrer</textarea><!-- Annuler -->'
      . '<script>var a = "Enregistrer"; if (confirm("Aucun élève trouvé dans cette classe")) x();</script>';
$en = traduction_sortie($html);

ok(strpos($en, '<button>Save</button>') !== false, 'bouton traduit');
ok(strpos($en, 'value="Cancel"') !== false, 'bouton submit traduit');
ok(strpos($en, 'value="Classe"') !== false, 'valeur saisie laissée telle quelle');
ok(strpos($en, 'placeholder="Search') !== false, 'placeholder traduit');
ok(strpos($en, '<span>Sequence 2</span>') !== false, 'texte avec nombre');
ok(strpos($en, '<td>929 student(s)</td>') !== false, 'compteur');
ok(strpos($en, '<td>Page 1 / 38 · 929 student(s)</td>') !== false, 'texte en plusieurs parties');
ok(strpos($en, '<td>Class (optional)</td>') !== false, 'parenthèse fermée');
ok(strpos($en, '<td>DAWAÏ FRANÇOIS</td>') !== false, 'nom d\'élève intact');
ok(strpos($en, '<td>An</td>') !== false, 'code de section intact');
ok(strpos($en, '<textarea>Enregistrer</textarea>') !== false, 'textarea intact');
ok(strpos($en, '<!-- Annuler -->') !== false, 'commentaire intact');
ok(strpos($en, 'confirm("No student found') !== false, 'message JS traduit');

// Dictionnaires valides : tableaux de chaînes, sans clé vide
$nb = 0; $bons = true;
foreach (glob(__DIR__ . '/../noyau/lang/en/*.php') as $f) {
    $d = require $f;
    if (!is_array($d)) { $bons = false; continue; }
    foreach ($d as $k => $v) { $nb++; if (!is_string($k) || $k === '' || !is_string($v) || $v === '') $bons = false; }
}
ok($bons && $nb > 4000, "dictionnaires valides ($nb textes)");

// Rapidité : une page lourde (3000 lignes de tableau)
$gros = '<table>' . str_repeat('<tr><td>DAWAÏ FRANÇOIS</td><td>Classe</td><td>Payé</td><td><a title="Modifier">Modifier</a></td></tr>', 3000) . '</table>';
$t = microtime(true); traduction_sortie($gros); $ms = (microtime(true) - $t) * 1000;
ok($ms < 500, sprintf('page lourde traduite en %.0f ms', $ms));
