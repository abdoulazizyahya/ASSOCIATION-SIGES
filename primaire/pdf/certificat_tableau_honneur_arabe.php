<?php
// ── PDF : Certificat de Tableau d'honneur — piste arabe ───────────────
// GET : classe, (trim OU vue=annee), eleve (optionnel), langue (fr|en|ar),
// modele_ar (1 à 5, voir TH_AR_MODELES), dl (0|1), signature (0|1).
//
// Modèle principal (15/12/2026) : celui fourni par l'école (ada.pdf), plus 4
// autres modèles arabes ; dessin commun au primaire et au secondaire
// (bd/lib/pdf_tableau_honneur_arabe.php). Toujours en arabe ; le côté latin suit « langue » :
// fr = arabe / français (défaut), en = arabe / anglais, ar = arabe seul.
// L'ancien paramètre « modele » est ignoré (anciens liens et QR toujours valides).
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../noyau/connexion.php';
require_once __DIR__ . '/../../noyau/fonctions.php';
require_once __DIR__ . '/../notes_apc_arabe.php';
require_once __DIR__ . '/verif_lib.php';
require_once __DIR__ . '/verif_honneur_lib.php';

$acces_public = false;
if (($_GET['vh'] ?? '') !== '' && (int) ($_GET['eleve'] ?? 0) > 0) {
    $vue_pub    = (($_GET['vue'] ?? '') === 'annee') ? 'annee' : 'trim';
    $val_annee_pub = get_annee_active()['val_annee'] ?? '';
    $periode_pub = $vue_pub === 'annee' ? (int) substr($val_annee_pub, 0, 4) : (int) ($_GET['trim'] ?? 0);
    $acces_public = honneur_verif_valider((int) $_GET['eleve'], $vue_pub, $periode_pub, 'ar', (string) $_GET['vh']) !== null;
}
if (!$acces_public) exiger_acces_pedagogie();

$id_classe       = (int) ($_GET['classe'] ?? 0);
if (!$acces_public) exiger_acces_classe($id_classe, get_annee_active()['val_annee'] ?? '', 'ar');   // cloisonnement enseignant
$vue             = (($_GET['vue'] ?? '') === 'annee') ? 'annee' : 'trim';
$id_trim         = (int) ($_GET['trim'] ?? 0);
$id_eleve_filtre = (int) ($_GET['eleve'] ?? 0);
$dl              = ($_GET['dl'] ?? '0') === '1';
if (!$id_classe) die('Paramètre classe manquant.');
if ($vue === 'trim' && !$id_trim) die('Paramètre trim manquant.');

require_once __DIR__ . '/header_pdf.php';
require_once __DIR__ . '/fpdf.php';
require_once __DIR__ . '/../../bd/lib/pdf_tableau_honneur_arabe.php';

$classe = db_one("SELECT * FROM classe WHERE IDClasses=?", [$id_classe]);
if (!$classe) die('Classe introuvable.');
$trimestre = null;
if ($vue === 'trim') {
    $trimestre = db_one("SELECT * FROM trimestre WHERE id_trim=?", [$id_trim]);
    if (!$trimestre) die('Trimestre introuvable.');
}

$annee     = get_annee_active();
$val_annee = $annee['val_annee'] ?? '';
$etab_brut = get_etablissement();
$etab      = etab_pour_pdf($etab_brut);
$langue    = th_ar_langue($_GET['langue'] ?? null, ($etab_brut['langue_enseignement'] ?? '') === 'anglophone' ? 'en' : 'fr');
$modele_ar = th_ar_modele($_GET['modele_ar'] ?? 1);   // 1 = modèle de l'école (principal)

// Rang du trimestre dans l'année (1, 2, 3) — libellés arabe et anglais.
$ordre_trim = $trimestre
    ? max(1, min(3, (int) db_val("SELECT COUNT(*) FROM trimestre WHERE id_annee=? AND id_trim<=?", [$trimestre['id_annee'], $id_trim])))
    : 0;
$periode_ar  = [1 => 'الفصل الأول', 2 => 'الفصل الثاني', 3 => 'الفصل الثالث'][$ordre_trim] ?? '';
$periode_lat = $langue === 'en'
    ? ([1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][$ordre_trim] ?? '')
    : (string) ($trimestre['libelle_trim'] ?? '');

$classement = $vue === 'annee'
    ? classement_annuel_classe_arabe($id_classe, $val_annee)
    : classement_trimestre_classe_arabe($id_classe, $id_trim, $val_annee);
$qualifies = [];
foreach ($classement['lignes'] as $l) {
    if ($l['moy'] === null || ($l['rang'] ?? '') === '') continue;   // non classé / annulé : pas de tableau d'honneur
    $jours = $vue === 'annee'
        ? jours_absence_non_justifiees_annuel((int) $l['id_eleve'], $id_classe, $val_annee)
        : jours_absence_non_justifiees_trimestre((int) $l['id_eleve'], $id_classe, $id_trim, $val_annee);
    $m = mention_travail((float) $l['moy'], $jours);
    if (!$m['tableau_honneur']) continue;
    if ($id_eleve_filtre && (int) $l['id_eleve'] !== $id_eleve_filtre) continue;
    $qualifies[] = ['ligne' => $l, 'mention' => $m];
}
if ($id_eleve_filtre && empty($qualifies)) die("Cet élève n'est pas au tableau d'honneur pour cette période.");
if (empty($qualifies)) die("Aucun élève au tableau d'honneur pour cette classe et cette période.");

// En-tête officiel, tel que sur le modèle (« DELEGATION REGIONALE DE… »).
$maj = fn($s) => mb_strtoupper(trim((string) $s));
$deleg_fr = fn($s) => preg_replace(['/^REGION DE /u', '/^DEPARTEMENT DE /u'], ['DELEGATION REGIONALE DE ', 'DELEGATION DEPARTEMENTALE DE '], $maj($s));
$deleg_en = fn($s) => preg_replace(['/ REGION$/u', '/ DIVISION$/u'], [' REGIONAL DELEGATION', ' DIVISIONAL DELEGATION'], $maj($s));
$pays_fr  = $maj($etab_brut['pays_etab_fr'] ?? '') ?: 'CAMEROUN';
$pays_en  = $maj($etab_brut['pays_etab_en'] ?? '') ?: 'CAMEROON';
$etoiles  = ['*********', '', 6.5];
$entete_g = $langue === 'en'
    ? [['REPUBLIC OF ' . $pays_en, 'B', 7.5], ['Peace - Work - Fatherland', 'B', 7], $etoiles,
       ['MINISTRY OF BASIC EDUCATION', 'B', 7], [$deleg_en($etab_brut['region_etab_en'] ?? ''), 'B', 7],
       [$deleg_en($etab_brut['departement_en'] ?? ''), 'B', 7], [$maj($etab_brut['arrondissement_en'] ?? ''), 'B', 7], $etoiles]
    : [[str_starts_with($pays_fr, 'REPUBLIQUE') ? $pays_fr : 'REPUBLIQUE DU ' . $pays_fr, 'B', 7.5], ['Paix - Travail - Patrie', 'B', 7], $etoiles,
       ["MINISTERE DE L'EDUCATION DE BASE", 'B', 7], [$deleg_fr($etab_brut['region_etab_fr'] ?? ''), 'B', 7],
       [$deleg_fr($etab_brut['departement_fr'] ?? ''), 'B', 7], [$maj($etab_brut['arrondissement_fr'] ?? ''), 'B', 7], $etoiles];
$ecole_g = $langue === 'en' ? (($etab_brut['Nom_Etab_An'] ?? '') ?: ($etab_brut['Nom_Etab_Fr'] ?? '')) : ($etab_brut['Nom_Etab_Fr'] ?? ($etab['nom_fr'] ?? ''));
$pays_ar = trim((string) ($etab_brut['pays_etab_ar'] ?? '')) ?: 'الكاميرون';
$entete_d = [[str_contains($pays_ar, 'جمهورية') ? $pays_ar : 'جمهورية ' . $pays_ar, 11.5], ['سلام - عمل - وطن', 11], ['*********', 7],
             ['وزارة التعليم الأساسي', 11], [(string) ($etab_brut['region_ar'] ?? ''), 11],
             [(string) ($etab_brut['departement_ar'] ?? ''), 11], [(string) ($etab_brut['arrondissement_ar'] ?? ''), 11], ['*********', 7]];

$pw = 297; $ph = 210;
try {
    $pdf = new PDF_TH_ARABE('L', 'mm', 'A4');
    $pdf->SetAutoPageBreak(false);
    if (isset(ar_polices_disponibles()['amiri'])) $pdf->ar_police = 'amiri';
    $logo = !empty($etab['logo']) ? __DIR__ . '/../../assets/uploads/' . $etab['logo'] : '';

    foreach ($qualifies as $q) {
        $l = $q['ligne']; $m = $q['mention'];
        $pdf->AddPage();

        $eleve_full = db_one("SELECT * FROM eleve WHERE id_eleve=?", [(int) $l['id_eleve']]);
        $photo_tmp = $eleve_full ? photo_eleve_fichier_temp($eleve_full['Photo_elv'] ?? null, (int) $l['id_eleve']) : null;
        $avatar = __DIR__ . '/../../assets/img/avatars/' . ((stripos($eleve_full['Sexe_elv'] ?? '', 'F') === 0) ? 'fille.png' : 'garcon.png');

        $pos = th_ar_dessiner_modele($pdf, [
            'langue' => $langue,
            'fond' => fn($p, $l = 150, $x = null, $y = null) => pdf_filigrane($p, $etab, $pw, $ph, $l, $x, $y),
            'entete_g' => $entete_g, 'ecole_g' => $ecole_g,
            'entete_d' => $entete_d, 'ecole_d' => (string) ($etab_brut['ecole_ar'] ?? ''),
            'logo' => $logo, 'photo' => $photo_tmp ?: (is_file($avatar) ? $avatar : null),
            'nom' => trim($l['Nom_elv'] . ' ' . ($l['Prenom_elv'] ?? '')),
            'nom_ar' => (string) ($eleve_full['Nom_arabe_elv'] ?? ''),
            'classe' => (string) $classe['DesignationClasses'], 'annee' => $val_annee,
            'annuel' => $vue === 'annee', 'periode_lat' => $periode_lat, 'periode_ar' => $periode_ar,
            'moy' => (float) $l['moy'], 'rang' => (int) $l['rang'], 'effectif' => (int) $classement['nb_classes'],
            'felicitations' => (bool) $m['felicitations'], 'encouragement' => (bool) $m['encouragement'],
            'ens_lat' => $langue === 'en' ? 'TEACHER' : 'ENSEIGNANT(E)', 'ens_ar' => 'المعلم',
            'chef_lat' => $langue === 'en' ? 'HEAD TEACHER' : 'DIRECTEUR(Directrice)', 'chef_ar' => 'المدير (ة)',
        ], $modele_ar);
        if ($photo_tmp) @unlink($photo_tmp);

        if ($eleve_full) {
            $id_periode_qr = $vue === 'annee' ? (int) substr($val_annee, 0, 4) : $id_trim;
            $qr_tmp = honneur_qr_fichier_temp($eleve_full, $vue, $id_periode_qr, 'ar');
            [$qx, $qy, $qt] = $pos['qr'];
            if ($qr_tmp) $pdf->Image($qr_tmp, $qx, $qy, $qt, $qt, 'PNG');
        }
        if (($_GET['signature'] ?? '0') === '1') {
            [$sx, $sy, $sw] = $pos['signature'];
            pdf_signature_appliquer_jn($pdf, 'certificat_tableau_honneur_arabe', 0, 0, $pw, $ph, [
                'x_pct' => $sx / $pw * 100, 'y_pct' => $sy / $ph * 100, 'w_pct' => $sw / $pw * 100, 'h_pct' => null,
            ]);
        }
    }

    $suffixe_periode = $vue === 'annee' ? '_annee' : '_T' . $id_trim;
    $suffixe = $id_eleve_filtre ? '_' . $qualifies[0]['ligne']['id_eleve'] : '_classe';
    $pdf->Output($dl ? 'D' : 'I', 'tableau_honneur_arabe_' . $classe['DesignationClasses'] . $suffixe_periode . $suffixe . '.pdf');
} catch (Throwable $e) {
    pdf_erreur_generation($e);
}
