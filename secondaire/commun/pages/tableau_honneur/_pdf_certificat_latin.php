<?php
// secondaire/commun/pages/tableau_honneur/_pdf_certificat_latin.php —
// modèles 4 à 8 du tableau d'honneur français / anglais (16/12/2026) : mêmes
// designs que la piste arabe (Officiel, Émeraude et or, Nuit et or, Moderne,
// Parchemin), sans texte arabe. Dessin : bd/lib/pdf_tableau_honneur_arabe.php
// (mode latin). Inclus par pdf_certificat.php, qui a déjà contrôlé l'accès et
// calculé élèves qualifiés, rangs et période. La langue suit la section de la
// classe (bulletin_en()).

require_once __DIR__ . '/../../../../bd/lib/pdf_tableau_honneur_arabe.php';

$en = bulletin_en();

$periode_lat = '';
if ($is_seq_mode) {
    $periode_lat = $en ? 'Evaluation ' . (int) ($seq_info['ordre'] ?? 0) : (string) $seq_info['libelle'];
} elseif (!$is_annee_mode) {
    $ordre_trim = (int) ($trim['ordre'] ?? 0);
    $periode_lat = $en
        ? ([1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][$ordre_trim] ?? (string) $trim['libelle'])
        : (string) $trim['libelle'];
}

// En-tête officiel bilingue : langue de la classe à gauche, l'autre à droite.
$maj = fn($s) => mb_strtoupper(trim((string) $s));
$lignes_fr = [['REPUBLIQUE DU CAMEROUN', 7.5], ['Paix - Travail - Patrie', 7], ['*********', 6.5],
              ['MINISTERE DES ENSEIGNEMENTS SECONDAIRES', 7], [$maj($etab['region_fr'] ?? ''), 7],
              [$maj($etab['departement_fr'] ?? ''), 7], [$maj($etab['arrondissement_fr'] ?? ''), 7], ['*********', 6.5]];
$lignes_en = [['REPUBLIC OF CAMEROON', 7.5], ['Peace - Work - Fatherland', 7], ['*********', 6.5],
              ['MINISTRY OF SECONDARY EDUCATION', 7], [$maj($etab['region_en'] ?? ''), 7],
              [$maj($etab['division_en'] ?? ''), 7], [$maj($etab['subdivision_en'] ?? ''), 7], ['*********', 6.5]];
$ecole_fr = (string) ($etab['nom_fr'] ?? '');
$ecole_en = (string) (($etab['nom_en'] ?? '') ?: $ecole_fr);

$pw = 297; $ph = 210;
try {
    $pdf = new PDF_TH_ARABE('L', 'mm', 'A4');
    $pdf->SetAutoPageBreak(false);
    $logo = !empty($etab['logo']) ? __DIR__ . '/../../../../assets/uploads/' . $etab['logo'] : '';

    foreach ($qualifies as $q) {
        $el = $q['eleve'];
        $pdf->AddPage();
        $pos = th_ar_dessiner_modele($pdf, [
            'latin' => true, 'langue' => $en ? 'en' : 'fr',
            'fond' => fn($p, $l = 150, $x = null, $y = null) => pdf_filigrane($p, $etab, $pw, $ph, $l, $x, $y),
            'entete_g' => array_map(fn($x) => [$x[0], 'B', $x[1]], $en ? $lignes_en : $lignes_fr),
            'ecole_g' => $en ? $ecole_en : $ecole_fr,
            'entete_d' => $en ? $lignes_fr : $lignes_en,
            'ecole_d' => $en ? $ecole_fr : $ecole_en,
            'logo' => $logo, 'photo' => photo_eleve_th($el),
            'nom' => trim(($el['nom'] ?? '') . ' ' . ($el['prenom'] ?? '')), 'nom_ar' => '',
            'classe' => (string) ($classe['designation'] ?? ''), 'annee' => $val_annee,
            'annuel' => $is_annee_mode, 'periode_lat' => $periode_lat, 'periode_ar' => '',
            'moy' => (float) $q['moy'], 'rang' => (int) $q['rang'], 'effectif' => (int) $nb_classes_,
            'felicitations' => (bool) $q['felicitation'], 'encouragement' => (bool) $q['encouragement'],
            'ens_lat' => $en ? 'THE CLASS MASTER' : 'LE PROFESSEUR PRINCIPAL',
            'chef_lat' => $maj(titre_chef_etablissement($en ? 'en' : 'fr')),
        ], $modele - 3);

        [$qx, $qy, $qt] = $pos['qr'];
        dessiner_qr_th($pdf, $el, $vue_verif, $id_periode_verif, $qx, $qy, $qt);
        if (($_GET['signature'] ?? '0') === '1') {
            [$sx, $sy, $sw] = $pos['signature'];
            pdf_signature_appliquer($pdf, 'tableau_honneur_' . $modele, 'chef_etablissement', 0, 0, $pw, $ph, [
                'x_pct' => $sx / $pw * 100, 'y_pct' => $sy / $ph * 100, 'w_pct' => $sw / $pw * 100, 'h_pct' => null,
            ]);
        }
    }

    $suffix = preg_replace('/\W+/', '_', $classe['designation'] ?? 'classe');
    $pdf->Output($dl ? 'D' : 'I', 'tableau_honneur_' . $suffix . '.pdf');
} catch (Throwable $e) {
    if (function_exists('pdf_erreur_generation')) pdf_erreur_generation($e);
    else throw $e;
}
