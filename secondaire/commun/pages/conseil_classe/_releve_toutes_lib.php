<?php
/**
 * Relevé de notes de TOUTES les matières d'une classe (16/12/2026), onglet
 * « Relevé de notes » de la saisie des notes : choix de la période (séquence ou
 * trimestre), commun aux trois pages de saisie et à pdf_releve_toutes.php.
 */

/** Périodes de l'année : un trimestre (« t4 ») suivi de ses séquences (« s7 », « s8 »). */
function rvt_periodes(int $id_annee): array {
    $p = [];
    foreach (db_all("SELECT * FROM trimestre WHERE id_annee=? ORDER BY ordre", [$id_annee]) as $t) {
        $p['t' . $t['id']] = ['id_trim' => (int) $t['id'], 'id_seq' => 0, 'libelle' => $t['libelle'], 'trim' => $t];
        foreach (db_all("SELECT id, libelle FROM sequence WHERE id_trim=? ORDER BY ordre", [$t['id']]) as $s) {
            $p['s' . $s['id']] = ['id_trim' => (int) $t['id'], 'id_seq' => (int) $s['id'], 'libelle' => $s['libelle'], 'trim' => $t];
        }
    }
    return $p;
}

/** Notes de la classe saisies par séquence (technique, classe « Matières ») ?
 *  Sinon (compétences) elles n'existent que par trimestre. */
function rvt_par_sequence(int $id_classe): bool {
    return est_technique() || sec_modele_matieres($id_classe);
}

/**
 * Période retenue : celle demandée si elle existe, sinon le trimestre actif,
 * sinon le premier. Relevé rempli d'une classe en compétences : la séquence
 * demandée est ramenée à son trimestre.
 */
function rvt_periode(array $periodes, string $cle, bool $rempli, int $id_classe): string {
    if (!isset($periodes[$cle])) {
        $cle = 't' . (int) (get_trimestre_actif()['id'] ?? 0);
        if (!isset($periodes[$cle])) $cle = (string) (array_key_first($periodes) ?? '');
    }
    if ($cle !== '' && $rempli && $periodes[$cle]['id_seq'] && !rvt_par_sequence($id_classe)) $cle = 't' . $periodes[$cle]['id_trim'];
    return $cle;
}
