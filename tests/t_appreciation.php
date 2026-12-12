<?php
// Grille d'appréciation des notes (12/12/2026) : chaque tranche, ses bornes,
// l'arrondi d'affichage et la version anglaise.
require __DIR__ . '/_amorce.php';

$cas = [
    [0, 'Nul'], [1.99, 'Nul'], [2, 'Très faible'], [6.99, 'Très faible'], [7, 'Faible'], [7.99, 'Faible'],
    [8, 'Insuffisant'], [8.99, 'Insuffisant'], [9, 'Médiocre'], [9.99, 'Médiocre'], [10, 'Passable'],
    [10.94, 'Passable'], [11.99, 'Passable'], [12, 'Assez bien'], [13.99, 'Assez bien'], [14, 'Bien'],
    [15.99, 'Bien'], [16, 'Très bien'], [17.99, 'Très bien'], [18, 'Excellent'], [19.99, 'Excellent'], [20, 'Parfait'],
];
foreach ($cas as [$note, $attendu]) egal($attendu, mention_appreciation($note, false), "$note → $attendu");
egal('Passable', mention_appreciation(9.999, false), '9,999 (affiché 10.00) → Passable');
egal('Fair', mention_appreciation(10.94, true), '10,94 en anglais');
egal('Perfect', mention_appreciation(20, true), '20 en anglais');
$GLOBALS['_bulletin_en'] = true;
egal('Fairly good', mention_gen_en(12.5), 'mention_gen_en');
egal('Very good', mention_appreciation(16.02), 'langue du bulletin (anglais)');
$GLOBALS['_bulletin_en'] = false;
egal('Très bien', mention_appreciation(16.02), 'langue du bulletin (français)');
