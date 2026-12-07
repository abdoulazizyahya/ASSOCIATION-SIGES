<?php
// Compétences APC (migration v42) : intitulés jusqu'à 600 caractères, coupés à 150 avec « ... »
// sur le bulletin, sans changer sa mise en page.
require __DIR__ . '/_amorce.php';
require_once __DIR__ . '/../secondaire/general/pages/bulletins/_bulletin_fonctions.php';

echo "  — coupe des intitulés\n";
$court = 'Écrire un algorithme en utilisant les structures de contrôle.';
ok(comp_court($court) === $court, 'texte court : inchangé');
$long = str_repeat('Résoudre des situations-problèmes relatives à la matière, ', 8);
$c = comp_court($long);
ok(mb_strlen($c) <= 150 && str_ends_with($c, '...'), 'texte long : 150 caractères au plus, finit par « ... » (' . mb_strlen($c) . ')');
ok(!str_ends_with($c, ',...') && !str_ends_with($c, ' ...'), 'coupé sur un mot, sans virgule avant « ... »');

foreach (assoc_all("SELECT code FROM etablissement WHERE actif=1 AND type_enseignement='secondaire' ORDER BY id") as $e) {
    if (!ecole($e['code']) || est_technique()) continue;
    echo "  — base {$e['code']}\n";
    $col = db_one("SHOW COLUMNS FROM competence LIKE 'libelle'");
    if (stripos((string) $col['Type'], 'varchar(600)') === false) { echo "  – migration v42 pas encore appliquée\n"; continue; }
    ok(true, 'colonne libelle : varchar(600)');
    $id_annee = (int) (get_annee_active()['id'] ?? 0);
    // Un élève d'une classe dont une compétence du trimestre dépasse 150 caractères
    $r = db_one("SELECT i.id_eleve, c.id_trim, c.libelle FROM competence c
                 JOIN trimestre t ON t.id=c.id_trim AND t.id_annee=?
                 JOIN classe k ON k.code_niveau=c.code_niveau AND k.archivee=0
                 JOIN discipline d ON d.IDClasses=k.id AND d.id_mat=c.id_matiere
                 JOIN matiere m ON m.id=c.id_matiere AND m.actif=1
                 JOIN inscription i ON i.id_classe=k.id AND i.id_annee=t.id_annee
                 WHERE CHAR_LENGTH(c.libelle) > 150 AND k.libelle_section='Fr' LIMIT 1", [$id_annee]);
    if (!$r) { echo "  – aucune compétence longue dans une classe avec élèves\n"; continue; }
    $_GET = ['eleve' => $r['id_eleve'], 'trim' => $r['id_trim'], 'annee' => $id_annee]; $_REQUEST = $_GET;
    $_SERVER['SCRIPT_NAME'] = '/SIGES/secondaire/general/pages/bulletins/pdf.php';
    ob_start();
    include __DIR__ . '/../secondaire/general/pages/bulletins/pdf.php';
    $pdf = (string) ob_get_clean();
    $_SERVER['SCRIPT_NAME'] = '/SIGES/association/tests.php';
    ok(str_starts_with($pdf, '%PDF'), 'bulletin APC généré');
    preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $m);
    $t = ''; foreach ($m[1] as $s) { $u = @gzuncompress($s); $t .= $u !== false ? $u : ''; }
    $debut = pdf_u(mb_substr($r['libelle'], 0, 25));
    ok(str_contains($t, $debut), 'la compétence longue figure sur le bulletin');
    ok(!str_contains($t, pdf_u(mb_substr($r['libelle'], -25))), 'sa fin (au-delà de 150 caractères) n\'y figure pas');
    ok(str_contains($t, '...'), '« ... » indique la suite');
    return;
}
passer('aucune école secondaire générale');
