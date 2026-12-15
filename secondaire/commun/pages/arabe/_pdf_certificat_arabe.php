<?php
// secondaire/commun/pages/arabe/_pdf_certificat_arabe.php — certificats du
// tableau d'honneur de la PISTE ARABE du secondaire (15/12/2026), au modèle
// fourni par l'école (ada.pdf) : dessin commun avec le primaire,
// bd/lib/pdf_tableau_honneur_arabe.php.
//
// Inclus par secondaire/commun/pages/tableau_honneur/pdf_certificat.php quand
// la piste arabe est active (enveloppe arabe/pdf_certificat.php) : contrôle
// d'accès (y compris l'accès public par le QR), élèves qualifiés, rangs et
// période y sont déjà calculés. Variables reprises : $qualifies, $nb_classes_,
// $classe, $etab, $val_annee, $is_annee_mode, $is_seq_mode, $seq_info, $trim,
// $vue_verif, $id_periode_verif, $id_trim, $dl.
// GET modele_ar : 1 à 5 (TH_AR_MODELES). GET langue : fr (arabe / français), en (arabe / anglais), ar (arabe seul) ;
// défaut selon la section de la classe (anglophone : en).

require_once __DIR__ . '/../../../../bd/lib/pdf_tableau_honneur_arabe.php';

$langue = th_ar_langue($_GET['langue'] ?? null, function_exists('bulletin_en') && bulletin_en() ? 'en' : 'fr');
$modele_ar = th_ar_modele($_GET['modele_ar'] ?? 1);   // 1 = modèle de l'école (principal), 2 à 5 : autres modèles

// Période : libellés latin (fr/en) et arabe.
if ($is_annee_mode) {
    $periode_lat = ''; $periode_ar = '';
} else {
    $ordre_trim = (int) (db_val("SELECT ordre FROM trimestre WHERE id=?", [$id_trim]) ?: 1);
    $periode_ar = [1 => 'الثلاثي الأول', 2 => 'الثلاثي الثاني', 3 => 'الثلاثي الثالث'][$ordre_trim] ?? ('الثلاثي ' . $ordre_trim);
    $periode_lat = $langue === 'en'
        ? ([1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][$ordre_trim] ?? ('Term ' . $ordre_trim))
        : (string) ($trim['libelle'] ?? '');
    if ($is_seq_mode && $seq_info) {
        $ordre_seq = (int) ($seq_info['ordre'] ?? 0);
        $periode_ar = 'التقويم ' . ($ordre_seq ?: '');
        $periode_lat = $langue === 'en' ? 'Evaluation ' . $ordre_seq : (string) $seq_info['libelle'];
    }
}

// En-tête officiel (« DELEGATION REGIONALE DE… », comme sur le modèle).
$maj = fn($s) => mb_strtoupper(trim((string) $s));
$deleg_fr = fn($s) => preg_replace(['/^REGION DE /u', '/^DEPARTEMENT DE /u'], ['DELEGATION REGIONALE DE ', 'DELEGATION DEPARTEMENTALE DE '], $maj($s));
$deleg_en = fn($s) => preg_replace(['/ REGION$/u', '/ DIVISION$/u'], [' REGIONAL DELEGATION', ' DIVISIONAL DELEGATION'], $maj($s));
$etoiles  = ['*********', '', 6.5];
$entete_g = $langue === 'en'
    ? [['REPUBLIC OF CAMEROON', 'B', 7.5], ['Peace - Work - Fatherland', 'B', 7], $etoiles,
       ['MINISTRY OF SECONDARY EDUCATION', 'B', 7], [$deleg_en($etab['region_en'] ?? ''), 'B', 7],
       [$deleg_en($etab['division_en'] ?? ''), 'B', 7], [$maj($etab['subdivision_en'] ?? ''), 'B', 7], $etoiles]
    : [['REPUBLIQUE DU CAMEROUN', 'B', 7.5], ['Paix - Travail - Patrie', 'B', 7], $etoiles,
       ['MINISTERE DES ENSEIGNEMENTS SECONDAIRES', 'B', 7], [$deleg_fr($etab['region_fr'] ?? ''), 'B', 7],
       [$deleg_fr($etab['departement_fr'] ?? ''), 'B', 7], [$maj($etab['arrondissement_fr'] ?? ''), 'B', 7], $etoiles];
$ecole_g = $langue === 'en' ? (($etab['nom_en'] ?? '') ?: ($etab['nom_fr'] ?? '')) : ($etab['nom_fr'] ?? '');
$entete_d = [['جمهورية الكاميرون', 11.5], ['سلام - عمل - وطن', 11], ['*********', 7], ['وزارة التعليم الثانوي', 11], ['*********', 7]];
$ecole_d = trim((string) ($etab['nom_ar'] ?? '')) ?: mb_strtoupper((string) ($etab['nom_fr'] ?? ''));
$chef_fr = trim((string) ($etab['chef_etablissement'] ?? '')) ?: 'LE PRINCIPAL';
$chef_en = trim((string) ($etab['chef_etablissement_en'] ?? '')) ?: 'THE PRINCIPAL';
// « LE PRINCIPAL » → « PRINCIPAL » : le modèle écrit le titre sans article.
$sans_article = fn($s) => preg_replace('/^(LE |LA |THE )/u', '', $maj($s));

$pw = 297; $ph = 210;
try {
    $pdf = new PDF_TH_ARABE('L', 'mm', 'A4');
    $pdf->SetAutoPageBreak(false);
    if (isset(ar_polices_disponibles()['amiri'])) $pdf->ar_police = 'amiri';
    $logo = !empty($etab['logo']) ? __DIR__ . '/../../../../assets/uploads/' . $etab['logo'] : '';

    foreach ($qualifies as $q) {
        $el = $q['eleve'];
        $pdf->AddPage();
        $eleve_full = db_one("SELECT * FROM eleve WHERE id=?", [(int) $el['id']]) ?: [];

        $pos = th_ar_dessiner_modele($pdf, [
            'langue' => $langue,
            'fond' => fn($p, $l = 150, $x = null, $y = null) => pdf_filigrane($p, $etab, $pw, $ph, $l, $x, $y),
            'entete_g' => $entete_g, 'ecole_g' => $ecole_g,
            'entete_d' => $entete_d, 'ecole_d' => $ecole_d,
            'logo' => $logo, 'photo' => photo_eleve_th($el),
            'nom' => trim(($el['nom'] ?? '') . ' ' . ($el['prenom'] ?? '')),
            'nom_ar' => (string) ($eleve_full['nom_ar'] ?? ''),
            'classe' => (string) ($classe['designation'] ?? ''), 'annee' => $val_annee,
            'annuel' => $is_annee_mode, 'periode_lat' => $periode_lat, 'periode_ar' => $periode_ar,
            'moy' => (float) $q['moy'], 'rang' => (int) $q['rang'], 'effectif' => (int) $nb_classes_,
            'felicitations' => (bool) $q['felicitation'], 'encouragement' => (bool) $q['encouragement'],
            'ens_lat' => $langue === 'en' ? 'CLASS MASTER' : 'PROFESSEUR PRINCIPAL', 'ens_ar' => 'أستاذ الفصل',
            'chef_lat' => $sans_article($langue === 'en' ? $chef_en : $chef_fr), 'chef_ar' => 'المدير (ة)',
        ], $modele_ar);

        [$qx, $qy, $qt] = $pos['qr'];
        dessiner_qr_th($pdf, $el, $vue_verif, $id_periode_verif, $qx, $qy, $qt);
        if (($_GET['signature'] ?? '0') === '1') {
            [$sx, $sy, $sw] = $pos['signature'];
            pdf_signature_appliquer($pdf, 'tableau_honneur_arabe', 'chef_etablissement', 0, 0, $pw, $ph, [
                'x_pct' => $sx / $pw * 100, 'y_pct' => $sy / $ph * 100, 'w_pct' => $sw / $pw * 100, 'h_pct' => null,
            ]);
        }
    }

    $suffix = preg_replace('/\W+/', '_', $classe['designation'] ?? 'classe');
    $pdf->Output($dl ? 'D' : 'I', 'tableau_honneur_arabe_' . $suffix . '.pdf');
} catch (Throwable $e) {
    if (function_exists('pdf_erreur_generation')) pdf_erreur_generation($e);
    else throw $e;
}
