<?php
// Homonymes dans les listes de saisie des notes (09/12/2026) :
// eleves_marquer_homonymes() ajoute « (date de naissance) », puis le lieu si
// la date est la même, puis le matricule en dernier recours. Primaire (MHM1)
// et secondaire (LTM). Valeurs fictives, transaction annulée.
require __DIR__ . '/_amorce.php';

foreach ([['MHM1', true], ['LTM', false]] as [$code, $prim]) {
    echo " ── $code\n";
    if (!ecole($code)) { echo "  – $code absente\n"; continue; }
    [$cid, $cn, $cp, $cd, $cl, $cm] = $prim
        ? ['id_eleve', 'Nom_elv', 'Prenom_elv', 'Date_naiss_elv', 'Lieu_naiss_elv', 'Mat_elv']
        : ['id', 'nom', 'prenom', 'date_naiss', 'lieu_naiss', 'matricule'];
    $ids = array_map('intval', array_column(db_all("SELECT $cid AS id FROM eleve ORDER BY $cid LIMIT 5"), 'id'));
    if (count($ids) < 5) { echo "  – pas assez d'élèves\n"; continue; }
    test_transaction(function () use ($ids, $cid, $cn, $cp, $cd, $cl, $cm) {
        $maj = function ($id, $d, $l) use ($cid, $cd, $cl) { db_exec("UPDATE eleve SET $cd=?, $cl=? WHERE $cid=?", [$d, $l, $id]); };
        $maj($ids[0], '2001-01-01', 'Lieu A');
        $maj($ids[1], '2002-02-02', 'Lieu B');
        $maj($ids[2], '2002-02-02', 'Lieu C');
        $maj($ids[3], '2003-03-03', 'Lieu A');
        $lig = fn($id, $n, $p) => [$cid => $id, $cn => $n, $cp => $p];
        $eleves = [
            $lig($ids[0], 'TESTNOM', 'Testprenom'),
            $lig($ids[1], 'Testnom', 'TESTPRENOM'),
            $lig($ids[2], 'TESTNOM ', ' Testprenom'),
            $lig($ids[3], 'AUTRE', 'Eleve'),
            $lig($ids[4], 'ÉTUDE', 'Seul'),
        ];
        eleves_marquer_homonymes($eleves);
        egal(' (01/01/2001)', $eleves[0]['homonyme'], 'date seule quand elle suffit');
        egal(' (02/02/2002, Lieu B)', $eleves[1]['homonyme'], 'même date : lieu ajouté (1)');
        egal(' (02/02/2002, Lieu C)', $eleves[2]['homonyme'], 'même date : lieu ajouté (2)');
        egal('', $eleves[3]['homonyme'], 'élève sans homonyme : rien');
        egal('', $eleves[4]['homonyme'], 'élève sans homonyme (accent) : rien');

        // Tiret et casse ignorés ; même date ET même lieu : matricule
        $maj($ids[3], '2001-01-01', 'Lieu A');
        $e2 = [$lig($ids[0], 'TESTNOM-TESTPRENOM', ''), $lig($ids[3], 'Testnom', 'Testprenom')];
        eleves_marquer_homonymes($e2);
        $m0 = (string) db_val("SELECT $cm FROM eleve WHERE $cid=?", [$ids[0]]);
        ok(str_starts_with($e2[0]['homonyme'], ' (01/01/2001, Lieu A'), 'tiret et casse ignorés pour repérer l\'homonyme');
        ok($m0 === '' || str_contains($e2[0]['homonyme'], 'mat. ' . $m0), 'même date et même lieu : matricule ajouté');

        $vide = [];
        eleves_marquer_homonymes($vide);
        egal([], $vide, 'liste vide acceptée');
    });
}
