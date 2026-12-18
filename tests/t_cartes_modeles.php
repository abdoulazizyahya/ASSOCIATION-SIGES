<?php
// Cartes scolaires du secondaire : modèles 1 à 5 refondus (18/12/2026).
require __DIR__ . '/_amorce.php';
require_once 'noyau/partage/apparence_docs.php';
require_once 'secondaire/commun/pdf/carte_modele7.php';
require_once 'secondaire/commun/pdf/cartes_modeles.php';

// ── Réglages : valeurs sûres ──
$o = app_cartes_options_propre(['qr' => 'nimporte', 'bloc_signature' => 'verso', 'titre_fr' => '<b>La Proviseure</b>', 'date_mode' => 'validite', 'date_valeur' => '2027-13-45']);
egal(['bas_droite', 'verso', 'La Proviseure', 'validite', ''], [$o['qr'], $o['bloc_signature'], $o['titre_fr'], $o['date_mode'], $o['date_valeur']], 'options nettoyées (choix inconnu, balises, date invalide)');
egal([1, 2, 3, 4, 5, 6, 7], array_keys(app_cartes_modeles(true)), 'secondaire : modèles 1 à 7 proposés');
egal('Officiel illustré', app_cartes_modeles(true)[1], 'modèle 1 refondu');
ok(!isset(app_cartes_modeles(false)[7]), 'primaire : pas de modèle 7');

// ── PDF réels : chaque modèle, recto seul puis recto-verso ──
$code = null;
foreach (assoc_all("SELECT code FROM etablissement WHERE type_enseignement='secondaire' ORDER BY id") as $e) {
    if (ecole($e['code']) && db_one("SELECT id FROM format_carte WHERE id=1") && db_one("SELECT e.id FROM eleve e JOIN inscription i ON i.id_eleve=e.id WHERE e.statut='actif' LIMIT 1")) { $code = $e['code']; break; }
}
if ($code === null) passer('aucune école secondaire locale avec des élèves');
$el = db_one("SELECT e.id, i.id_annee FROM eleve e JOIN inscription i ON i.id_eleve=e.id WHERE e.statut='actif' ORDER BY i.id_annee DESC LIMIT 1");
$pdf_de = function (array $get, ?array $dispo = null) use ($el, $code): string {   // processus à part (tests/_carte_pdf.php)
    $a = ['code' => $code, 'get' => $get + ['annee' => $el['id_annee'], 'eleve' => $el['id'], 'format' => '1']] + ($dispo !== null ? ['dispo' => $dispo] : []);
    $sortie = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/_carte_pdf.php') . ' ' . escapeshellarg(base64_encode(json_encode($a))));
    $p = strrpos($sortie, '@@PDF@@');
    return $p === false ? $sortie : (string) base64_decode(substr($sortie, $p + 7));
};
foreach ([1, 2, 3, 4, 5] as $m) {
    $r = $pdf_de(['modele' => (string) $m, 'verso' => '0']);
    ok(str_starts_with($r, '%PDF') && preg_match_all('#/Type /Page\b#', $r) === 1, "$code : modèle $m en recto seul");
    $r = $pdf_de(['modele' => (string) $m, 'verso' => '1', 'app_apercu' => '1', 'app_qr' => 'verso', 'app_bloc_signature' => 'verso', 'app_date_mode' => 'delivrance']);
    ok(str_starts_with($r, '%PDF') && preg_match_all('#/Type /Page\b#', $r) === 2, "$code : modèle $m en recto-verso (QR et signature au verso)");
}

// ── Couleurs tirées du logo : texte blanc toujours lisible sur les aplats ──
$P = cm_palette(get_etablissement(), app_cartes_options_propre([]) + ['couleur' => '']);
ok(cm_contraste($P['fonce'], [255, 255, 255]) >= 7, 'couleur foncée : contraste ≥ 7 avec le blanc');
ok(cm_contraste($P['accent'], [255, 255, 255]) >= 3, 'accent lisible sur blanc');
$P2 = cm_palette(get_etablissement(), ['couleurs' => 'choisie', 'couleur' => '#ffee00'] + app_cartes_options_propre([]));
ok(cm_contraste($P2['moyen'], [255, 255, 255]) >= 4.5, 'couleur choisie très claire : foncée automatiquement');

// ── Éléments « au verso » repliés sur le recto quand le verso n'est pas imprimé ──
cm_avec_verso(false);
$pl = cm_places(['qr' => 'verso', 'bloc_signature' => 'verso', 'date_mode' => 'validite']);
egal(['recto', 'recto', 'recto'], [$pl['qr'], $pl['sig'], $pl['date']], 'recto seul : QR, signature et date reviennent au recto');
cm_avec_verso(true);
$pl = cm_places(['qr' => 'haut_droite', 'bloc_signature' => 'aucun', 'date_mode' => 'delivrance']);
egal(['recto', true, null, 'recto'], [$pl['qr'], $pl['qr_haut'], $pl['sig'], $pl['date']], 'sans bloc signature : la date suit le QR');
egal(['Valable jusqu\'au 31/08/2027', 'Valid until 31/08/2027'], cm_date(['date_mode' => 'validite', 'date_valeur' => ''], ['libelle' => '2026-2027']), 'validité par défaut : 31 août de fin d\'année');

// ── Concepteur : dispositions des modèles (blocs déplacés, agrandis, masqués, renommés) ──
$d = cm_dispo_nettoyer(['m3' => ['recto' => ['blocs' => [
    'logo' => ['dx' => 500, 'dy' => -2, 'k' => 9], 'c_nom' => ['dx' => 0, 'dy' => 0, 'k' => 1, 't' => ['fr' => ' Élève ', 'xx' => 'non'], 'c' => '#C0392B'],
    'photo' => ['dx' => 0, 'dy' => 0, 'k' => 1], 'mauvais id!' => ['dx' => 1], 'c_a' => ['masque' => 1]]]],
    'm6' => ['recto' => ['blocs' => ['logo' => ['dx' => 1]]]]]);
egal(['dx' => 90.0, 'dy' => -2.0, 'k' => 3.0], $d['m3']['recto']['blocs']['logo'], 'décalage et taille bornés');
egal(['Élève', '#c0392b'], [$d['m3']['recto']['blocs']['c_nom']['t']['fr'], $d['m3']['recto']['blocs']['c_nom']['c']], 'texte et couleur nettoyés');
ok(!isset($d['m3']['recto']['blocs']['photo']) && !isset($d['m3']['recto']['blocs']['mauvais id!']) && !isset($d['m6']), 'bloc inchangé, identifiant invalide et modèle 6 ignorés');
$t = CmTf::de([10, 20, 5, 5], ['dx' => 2, 'dy' => -1, 'k' => 2]);
egal([[12.0, 19.0], [22.0, 29.0], 3.0], [$t->p(10, 20), $t->p(15, 25), $t->l(1.5)], 'transformation d\'un bloc : ancrée au coin haut gauche');

foreach ([1, 2, 3, 4, 5, 7] as $m) {
    $j = $pdf_de(['modele' => (string) $m, 'carte_seule' => '1', 'plan' => '1']);
    $plan = json_decode(substr($j, 0, strrpos($j, '}') + 1), true);   // sans le résumé ajouté par l'amorce
    $ids = array_column($plan['recto'] ?? [], 'id');
    ok(in_array('photo', $ids, true) && in_array('c_nom', $ids, true) && !empty($plan['verso']), "$code : modèle $m, plan des blocs (recto et verso)");
}
$r = $pdf_de(['modele' => '2', 'carte_seule' => '1', 'face' => 'tous', 'dispo_brouillon' => '1'],
    ['m2' => ['recto' => ['blocs' => ['drapeau' => ['dx' => 80, 'dy' => 0, 'k' => 1], 'logo' => ['dx' => -30, 'dy' => 0, 'k' => 1.2], 'c_a' => ['masque' => 1],
        'c_nom' => ['dx' => 0, 'dy' => -1, 'k' => 1.1, 't' => ['fr' => 'Élève']]],
        'textes' => [['id' => 't1', 'type' => 'texte', 'x' => 25, 'y' => 48, 'w' => 40, 'h' => 4, 'runs' => [['t' => 'Classe : {classe}', 'c' => '#1a2744', 'b' => 1, 'i' => 0, 'u' => 0]],
            'police' => 'helvetica', 'taille' => 6, 'align' => 'L', 'valign' => 'T', 'interligne' => 1.2, 'ajuster' => 1, 'maj' => 0, 'fond' => '', 'bord' => '']]]]]);
ok(str_starts_with($r, '%PDF') && preg_match_all('#/Type /Page\b#', $r) === 2, "$code : carte seule recto-verso avec disposition personnalisée");
