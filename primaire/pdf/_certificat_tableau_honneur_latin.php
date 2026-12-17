<?php
// primaire/pdf/_certificat_tableau_honneur_latin.php — modèles 4 à 8 du
// tableau d'honneur français / anglais du primaire (16/12/2026) : mêmes
// designs que la piste arabe, sans texte arabe. Dessin :
// bd/lib/pdf_tableau_honneur_arabe.php (mode latin). Inclus, dans son
// try/catch, par certificat_tableau_honneur.php (accès et qualifiés déjà traités).

require_once __DIR__ . '/../../bd/lib/pdf_tableau_honneur_arabe.php';

$en = bulletin_en();

$periode_lat = '';
if ($trimestre) {
    $ordre_trim = (int) db_val("SELECT COUNT(*) FROM trimestre WHERE id_annee=? AND id_trim<=?", [$trimestre['id_annee'], $id_trim]);
    $periode_lat = $en
        ? ([1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][$ordre_trim] ?? (string) $trimestre['libelle_trim'])
        : (string) $trimestre['libelle_trim'];
}

// En-tête officiel bilingue : langue de la classe à gauche, l'autre à droite.
$maj = fn($s) => mb_strtoupper(trim((string) $s));
$pays_fr = $maj($etab_brut['pays_etab_fr'] ?? '') ?: 'CAMEROUN';
$pays_en = $maj($etab_brut['pays_etab_en'] ?? '') ?: 'CAMEROON';
$lignes_fr = [[str_starts_with($pays_fr, 'REPUBLIQUE') ? $pays_fr : 'REPUBLIQUE DU ' . $pays_fr, 7.5], ['Paix - Travail - Patrie', 7], ['*********', 6.5],
              ["MINISTERE DE L'EDUCATION DE BASE", 7], [$maj($etab_brut['region_etab_fr'] ?? ''), 7],
              [$maj($etab_brut['departement_fr'] ?? ''), 7], [$maj($etab_brut['arrondissement_fr'] ?? ''), 7], ['*********', 6.5]];
$lignes_en = [[str_starts_with($pays_en, 'REPUBLIC') ? $pays_en : 'REPUBLIC OF ' . $pays_en, 7.5], ['Peace - Work - Fatherland', 7], ['*********', 6.5],
              ['MINISTRY OF BASIC EDUCATION', 7], [$maj($etab_brut['region_etab_en'] ?? ''), 7],
              [$maj($etab_brut['departement_en'] ?? ''), 7], [$maj($etab_brut['arrondissement_en'] ?? ''), 7], ['*********', 6.5]];
$ecole_fr = (string) (($etab_brut['Nom_Etab_Fr'] ?? '') ?: ($etab['nom_fr'] ?? ''));
$ecole_en = (string) (($etab_brut['Nom_Etab_An'] ?? '') ?: $ecole_fr);

$pw = 297; $ph = 210;
$pdf = new PDF_TH_ARABE('L', 'mm', 'A4');
$pdf->SetAutoPageBreak(false);
$logo = !empty($etab['logo']) ? __DIR__ . '/../../assets/uploads/' . $etab['logo'] : '';

foreach ($qualifies as $q) {
    $l = $q['ligne']; $m = $q['mention'];
    $pdf->AddPage();
    $eleve_full = db_one("SELECT * FROM eleve WHERE id_eleve=?", [(int) $l['id_eleve']]);
    $photo_tmp = $eleve_full ? photo_eleve_fichier_temp($eleve_full['Photo_elv'] ?? null, (int) $l['id_eleve']) : null;
    $avatar = __DIR__ . '/../../assets/img/avatars/' . ((stripos($eleve_full['Sexe_elv'] ?? '', 'F') === 0) ? 'fille.png' : 'garcon.png');

    $pos = th_ar_dessiner_modele($pdf, [
        'latin' => true, 'langue' => $en ? 'en' : 'fr',
        'fond' => fn($p, $l = 150, $x = null, $y = null) => pdf_filigrane($p, $etab, $pw, $ph, $l, $x, $y),
        'entete_g' => array_map(fn($x) => [$x[0], 'B', $x[1]], $en ? $lignes_en : $lignes_fr),
        'ecole_g' => $en ? $ecole_en : $ecole_fr,
        'entete_d' => $en ? $lignes_fr : $lignes_en,
        'ecole_d' => $en ? $ecole_fr : $ecole_en,
        'logo' => $logo, 'photo' => $photo_tmp ?: (is_file($avatar) ? $avatar : null),
        'nom' => trim($l['Nom_elv'] . ' ' . ($l['Prenom_elv'] ?? '')), 'nom_ar' => '',
        'classe' => (string) $classe['DesignationClasses'], 'annee' => $val_annee,
        'annuel' => $vue === 'annee', 'periode_lat' => $periode_lat, 'periode_ar' => '',
        'moy' => (float) $l['moy'], 'rang' => (int) $l['rang'], 'effectif' => (int) $classement['nb_classes'],
        'felicitations' => (bool) $m['felicitations'], 'encouragement' => (bool) $m['encouragement'],
        'ens_lat' => $en ? 'THE TEACHER' : "L'ENSEIGNANT(E)",
        'chef_lat' => $maj(bt($etab['chef_etablissement'] ?: 'LE DIRECTEUR', $etab['chef_etablissement_en'] ?: 'THE DIRECTOR')),
    ], $modele - 3);
    if ($photo_tmp) @unlink($photo_tmp);

    if ($eleve_full) {
        $id_periode_qr = $vue === 'annee' ? (int) substr($val_annee, 0, 4) : $id_trim;
        $qr_tmp = honneur_qr_fichier_temp($eleve_full, $vue, $id_periode_qr, 'fr', $modele);
        [$qx, $qy, $qt] = $pos['qr'];
        if ($qr_tmp) $pdf->Image($qr_tmp, $qx, $qy, $qt, $qt, 'PNG');
    }
    if (($_GET['signature'] ?? '0') === '1') {
        [$sx, $sy, $sw] = $pos['signature'];
        pdf_signature_appliquer_jn($pdf, 'tableau_honneur_' . $modele, 0, 0, $pw, $ph, [
            'x_pct' => $sx / $pw * 100, 'y_pct' => $sy / $ph * 100, 'w_pct' => $sw / $pw * 100, 'h_pct' => null,
        ]);
    }
}

$suffixe_periode = $vue === 'annee' ? '_annee' : '_T' . $id_trim;
$suffixe = $id_eleve_filtre ? '_' . $qualifies[0]['ligne']['id_eleve'] : '_classe';
$pdf->Output($dl ? 'D' : 'I', 'tableau_honneur_' . $classe['DesignationClasses'] . $suffixe_periode . $suffixe . '.pdf');
