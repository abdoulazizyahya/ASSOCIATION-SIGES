<?php
// noyau/partage/eleves/_documents_lib.php — onglet « Cartes & certificats » de
// la liste des élèves (primaire ET secondaire) : sélection des élèves à
// imprimer par classes / niveaux / tout l'établissement, selon la photo et les
// informations de la fiche. Les MÊMES critères servent à l'écran
// (_eleves_documents.php) et aux PDF (cartes.php, certificat_scolarite.php
// appelés avec sel=1) : ce qui est affiché est ce qui est imprimé.
require_once __DIR__ . '/_fiches_lib.php';

/** Élèves par fichier PDF : au-delà, l'impression se fait en plusieurs parties. */
const DOCUMENTS_PAR_PARTIE = 200;

// Mêmes rôles que la fiche élève ; au primaire l'agent financier n'imprime ni
// carte ni certificat (interdire_role() dans les deux PDF).
function documents_autorise(): bool {
    return role_connecte() !== 'COMPTABLE';
}

/** Informations contrôlables hors photo (elle a son propre filtre). */
function documents_champs(): array {
    $c = fiches_champs();
    unset($c['photo']);
    return $c;
}

/** Critères lus dans $_GET (formulaire de l'onglet et URL des PDF). */
function documents_parametres(): array {
    $liste   = fn($v) => is_array($v) ? $v : explode(',', (string) $v);
    $ids     = fn($v) => array_values(array_unique(array_filter(array_map('intval', $liste($v)))));
    $dispo   = array_keys(documents_champs());
    return [
        'classes' => $ids($_GET['classes'] ?? ''),           // vide = tout l'établissement
        'photo'   => in_array($_GET['photo'] ?? '', ['avec', 'sans'], true) ? $_GET['photo'] : '',
        'infos'   => in_array($_GET['infos'] ?? '', ['completes', 'incompletes'], true) ? $_GET['infos'] : '',
        'champs'  => array_values(array_intersect(isset($_GET['champs']) ? $liste($_GET['champs']) : (isset($_GET['f']) ? [] : $dispo), $dispo)),
        'cherche' => trim((string) ($_GET['cherche'] ?? '')),
    ];
}

/** Classes proposées à la personne connectée (toutes, ou son périmètre). */
function documents_classes(): array {
    $vis = photos_est_secondaire() ? sec_classes_ids_visibles()
         : classes_ids_visibles(get_annee_active()['val_annee'] ?? '', 'union');
    $c = fiches_classes();
    return $vis === null ? $c : array_values(array_filter($c, fn($x) => in_array((int) $x['id'], $vis, true)));
}

/** Élèves des classes choisies, avant les filtres photo / informations. */
function documents_eleves(array $p): array {
    $ok = array_map(fn($c) => (int) $c['id'], documents_classes());
    if ($p['classes']) $ok = array_intersect($ok, $p['classes']);
    $ok = array_flip($ok);
    return array_values(array_filter(fiches_eleves(), fn($e) => isset($ok[$e['id_classe']])));
}

function documents_a_photo(array $e): bool {
    return !in_array('photo', $e['manque'], true);
}

/** Fiche complète pour les informations cochées ? */
function documents_complet(array $e, array $champs): bool {
    return !array_intersect($champs, $e['manque']);
}

function documents_filtrer(array $eleves, array $p): array {
    $q = mb_strtolower($p['cherche']);
    return array_values(array_filter($eleves, function ($e) use ($p, $q) {
        if ($p['photo'] !== '' && documents_a_photo($e) !== ($p['photo'] === 'avec')) return false;
        if ($p['infos'] !== '' && documents_complet($e, $p['champs']) !== ($p['infos'] === 'completes')) return false;
        return $q === '' || str_contains(mb_strtolower($e['nom'] . ' ' . $e['mat'] . ' ' . $e['niu']), $q);
    }));
}

/** Critères sous forme de paramètres d'URL pour les PDF. */
function documents_url(array $p): string {
    return http_build_query(['sel' => 1, 'f' => 1, 'classes' => implode(',', $p['classes']), 'photo' => $p['photo'],
                             'infos' => $p['infos'], 'champs' => implode(',', $p['champs']), 'cherche' => $p['cherche']]);
}

/**
 * Identifiants à imprimer (PDF appelé avec sel=1), dans l'ordre des classes puis
 * des noms. ids = seulement ceux-là ; sauf = tous sauf ceux-là (la page envoie la
 * plus courte des deux listes) ; partie = tranche de DOCUMENTS_PAR_PARTIE.
 */
function documents_selection(): array {
    $ids = array_column(documents_filtrer(documents_eleves($p = documents_parametres()), $p), 'id');
    $lus = fn(string $k) => array_map('intval', explode(',', (string) $_GET[$k]));
    if (($_GET['ids'] ?? '') !== '')      $ids = array_values(array_intersect($ids, $lus('ids')));
    elseif (($_GET['sauf'] ?? '') !== '') $ids = array_values(array_diff($ids, $lus('sauf')));
    if (($_GET['signature_pos'] ?? '') === '1') return array_slice($ids, 0, 1);   // réglage de la signature : un exemplaire suffit
    $ids = array_slice($ids, (max(1, (int) ($_GET['partie'] ?? 1)) - 1) * DOCUMENTS_PAR_PARTIE, DOCUMENTS_PAR_PARTIE);
    @set_time_limit(600);
    @ini_set('memory_limit', '512M');
    return $ids;
}

/** Remet les lignes d'une requête « id IN (…) » dans l'ordre de la sélection. */
function documents_ordonner(array $lignes, array $ids, string $cle): array {
    $rang = array_flip($ids);
    usort($lignes, fn($a, $b) => $rang[(int) $a[$cle]] <=> $rang[(int) $b[$cle]]);
    return $lignes;
}
