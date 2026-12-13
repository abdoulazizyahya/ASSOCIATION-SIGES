<?php
// Cas sociaux au secondaire (migration v50, 13/12/2026) : la réduction de la
// fiche élève s'applique au montant dû du PAIEMENT PRIVÉ (états, impayés,
// SMS), comme au primaire. Transaction annulée : aucune donnée modifiée.
require __DIR__ . '/_amorce.php';
require_once __DIR__ . '/../noyau/connexion_assoc.php';
require_once __DIR__ . '/../secondaire/commun/pages/communication/_sms_lib.php';

$teste = false;
foreach (assoc_all("SELECT code FROM etablissement WHERE type_enseignement='secondaire' AND actif=1 ORDER BY id") as $r) {
    if (!ecole($r['code']) || !cas_social_dispo()) continue;
    if ((int) db_val("SELECT COUNT(*) FROM obligation_privee") === 0) continue;
    $id_annee = (int) (get_annee_active()['id'] ?? 0);
    $liste = array_values(array_filter(prive_finances_du_par_eleve($id_annee), fn($e) => $e['montant_normal'] > 0));
    if (!$liste) continue;
    $teste = true;
    echo "  — école {$r['code']}\n";
    $e0 = $liste[0];
    $id = (int) $e0['id'];

    test_transaction(function () use ($id, $id_annee, $e0) {
        db_exec("INSERT INTO info_supplementaires (id_eleve, cas_social, pourcentage_reduction) VALUES (?, 1, 40)
                 ON DUPLICATE KEY UPDATE cas_social=1, pourcentage_reduction=40", [$id]);
        egal(40.0, eleve_pourcentage_reduction($id), 'pourcentage lu depuis la fiche élève');
        egal([$id => 40.0], cas_sociaux_reductions([$id]), 'réductions groupées');
        $e = current(array_filter(prive_finances_du_par_eleve($id_annee), fn($x) => (int) $x['id'] === $id));
        ok($e && $e['cas_social'], 'élève marqué cas social dans les états');
        egal(round($e0['montant_normal'] * 0.6, 2), $e['du'], 'montant dû privé réduit de 40 %');
        egal($e0['montant_normal'], $e['montant_normal'], 'montant normal conservé');
        $sms = sms_finances_lot([$id]);
        ok($sms[$id]['du'] <= $e0['montant_normal'] * 0.6 + 0.01 || (int) db_val("SELECT COUNT(*) FROM obligation_frais") > 0,
           'SMS : reste à payer calculé sur le montant réduit');

        db_exec("UPDATE info_supplementaires SET cas_social=0 WHERE id_eleve=?", [$id]);
        egal(0.0, eleve_pourcentage_reduction($id), 'case décochée : plus de réduction');
    });
    break;
}
if (!$teste) passer('aucune école secondaire locale avec frais privés et migration v50');
