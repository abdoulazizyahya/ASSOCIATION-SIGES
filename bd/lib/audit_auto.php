<?php
// bd/lib/audit_auto.php — journal d'audit AUTOMATIQUE (17/12/2026, demande du
// propriétaire) : chaque action qui change la base de l'école (ajout,
// modification, suppression) et chaque document sorti (bulletin, carte, PV,
// statistiques, certificat, export…) laisse une ligne, sans rien ajouter dans
// les pages.
//   audit_auto_avant($sql)   appelé par db_exec() AVANT l'écriture (le nom d'un
//                            élève supprimé n'est plus lisible ensuite) ;
//   audit_auto_noter($sql,$n) appelé par db_exec() APRÈS ;
//   audit_auto_fin()         en fin de requête : une seule ligne par action.
// Ne retient jamais de mot de passe ni le contenu des champs : seulement quoi,
// combien, pour qui. Les pages simplement visitées et les écritures faites toutes
// seules pendant une visite (GET) ne sont pas notées.

/** Tables techniques, jamais notées. */
const AUDIT_AUTO_IGNOREES = ['notification', 'licence_securite', 'licence_historique', 'licence_cles_utilisees',
    'parent_otp', 'parent_tentative', 'journal_audit', 'appareil_connu', 'geo_ip_cache', 'session', 'schema_version'];

const AUDIT_AUTO_TABLES = [
    'eleve' => 'Élève', 'inscription' => 'Inscription', 'inscrire' => 'Inscription', 'parent' => 'Parent',
    'note' => 'Note', 'note_arabe' => 'Note (arabe)', 'composer_sequence' => 'Note', 'composer_sequence_arabe' => 'Note (arabe)',
    'classe' => 'Classe', 'matiere' => 'Matière', 'matiere_arabe' => 'Matière (arabe)', 'discipline' => 'Matière de la classe',
    'discipline_arabe' => 'Matière de la classe (arabe)', 'discipline_niveau' => 'Matière du niveau', 'competence' => 'Compétence',
    'enseignant' => 'Personnel', 'utilisateur' => 'Compte utilisateur', 'user' => 'Compte utilisateur',
    'dispenser' => 'Attribution de cours', 'dispenser_arabe' => 'Attribution de cours (arabe)', 'affectation' => 'Affectation',
    'absence' => 'Absence', 'absence_justifiee' => 'Absence justifiée', 'absence_justifiee_arabe' => 'Absence justifiée (arabe)',
    'exclusion' => 'Exclusion', 'billet' => 'Billet', 'decision_conseil' => 'Décision du conseil',
    'decision_conseil_annuel' => 'Décision annuelle du conseil', 'critere_conseil' => 'Critères du conseil',
    'paiement_prive' => 'Paiement', 'paiement_frais' => 'Paiement', 'obligation_frais' => 'Frais à payer', 'obligation_privee' => 'Frais à payer',
    'depense' => 'Dépense', 'depense_privee' => 'Dépense', 'bulletin_paie' => 'Bulletin de paie', 'ligne_bulletin_paie' => 'Ligne de paie',
    'avance_salaire' => 'Avance sur salaire', 'contrat_enseignant' => 'Contrat', 'conge_enseignant' => 'Congé',
    'sequence' => 'Séquence', 'trimestre' => 'Trimestre', 'annee_scolaire' => 'Année scolaire',
    'etablissement' => 'Paramètres de l\'établissement', 'signature_position' => 'Position de signature',
    'dossier_eleve' => 'Pièce du dossier élève', 'edt_seance' => 'Emploi du temps', 'edt_creneau' => 'Emploi du temps (horaires)',
    'enseignat_principal' => 'Professeur principal', 'enseignat_classe' => 'Enseignant de la classe',
];

/** Document reconnu par le nom du script (premier motif trouvé). */
const AUDIT_AUTO_DOCUMENTS = [
    'mes_bulletins|paie' => 'Document de paie', 'couverture' => 'Couverture de bulletin', 'bulletin' => 'Bulletin', 'carte' => 'Carte scolaire', 'badge' => 'Badge du personnel',
    'certificat_scolarite' => 'Certificat de scolarité', 'honneur' => 'Tableau d\'honneur', 'photos_export' => 'Photos des élèves',
    'releve' => 'Relevé de notes', 'resultat_annuel' => 'Résultat annuel', 'conseil_classe|pv_' => 'PV du conseil de classe', 'stat' => 'Statistiques',
    'billet' => 'Billet', 'recu|quittance' => 'Reçu de paiement', 'impaye|insolvable' => 'Liste des impayés',
    'emploi_temps|edt' => 'Emploi du temps', 'presence' => 'Fiche de présence', 'dossier' => 'Dossier',
    'certificat|attestation' => 'Attestation', 'liste|/eleves/' => 'Liste des élèves', 'finance|paiement|depense' => 'Document financier',
    'export|excel|modele' => 'Export',
];

/** Verbe et table d'une écriture SQL, ou null. */
function audit_auto_analyser(string $sql): ?array
{
    if (!preg_match('/^\s*(INSERT|REPLACE|UPDATE|DELETE)\b(?:\s+(?:LOW_PRIORITY|DELAYED|QUICK|IGNORE))*\s+(?:INTO\s+|FROM\s+)?`?([a-z0-9_]+)`?/i', $sql, $m)) return null;
    $t = strtolower($m[2]);
    if (in_array($t, AUDIT_AUTO_IGNOREES, true)) return null;
    $v = strtoupper($m[1]);
    return [$v === 'DELETE' ? 'suppr' : ($v === 'UPDATE' ? 'modif' : 'ajout'), $t];
}

/** La requête HTTP est-elle une action voulue par une personne connectée ? */
function audit_auto_actif(): bool
{
    if (PHP_SAPI === 'cli' || (empty($_SESSION['user']['id']) && empty($_SESSION['membre']['id']))) return false;
    $s = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
    if (preg_match('~/(login|logout|deconnexion|geo_position)\.php$~', $s)) return false;
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' || isset($_GET['csrf']) || str_contains(basename($s), 'suppr');
}

function audit_auto_avant(string $sql): void
{
    if (isset($GLOBALS['_audit_ctx']) || !audit_auto_actif() || !audit_auto_analyser($sql)) return;
    $GLOBALS['_audit_ctx'] = '';                       // avant la lecture : pas de rappel en boucle
    $GLOBALS['_audit_ctx'] = audit_auto_contexte();
}

function audit_auto_noter(string $sql, int $n): void
{
    if ($n <= 0 || !audit_auto_actif() || !($a = audit_auto_analyser($sql))) return;
    [$verbe, $table] = $a;
    if ($verbe === 'ajout' && stripos($sql, 'ON DUPLICATE KEY') !== false && $n === 2) { $verbe = 'modif'; $n = 1; }   // MySQL : 2 = ligne existante mise à jour
    $GLOBALS['_audit_ecrits'][$table][$verbe] = ($GLOBALS['_audit_ecrits'][$table][$verbe] ?? 0) + $n;
}

/** Premier paramètre entier > 0 parmi ces noms. */
function audit_auto_param(array $noms): int
{
    foreach ($noms as $n) {
        $v = $_POST[$n] ?? $_GET[$n] ?? null;
        if (is_scalar($v) && ctype_digit((string) $v) && (int) $v > 0) return (int) $v;
    }
    return 0;
}

/** « 1ère A COM · Mathématiques · DODO MOHAMED » d'après les paramètres de la requête. */
function audit_auto_contexte(): string
{
    $sec    = function_exists('type_enseignement_courant') && type_enseignement_courant() === 'secondaire';
    $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
    $lire   = function (string $sql, int $id): string {
        if ($id <= 0) return '';
        try { return trim((string) db_val($sql, [$id])); } catch (\Throwable $e) { return ''; }
    };
    $classe_sql = $sec ? "SELECT designation FROM classe WHERE id=?" : "SELECT DesignationClasses FROM classe WHERE IDClasses=?";
    $b = [];
    $b[] = $lire($classe_sql, audit_auto_param(array_merge(['id_cl', 'id_classe', 'classe', 'classe_c', 'classe_e', 'classe_t', 'classe_cop', 'classe_rv', 'pv_classe'],
        str_contains($script, '/classes/') ? ['id'] : [])));
    if (is_string($_GET['classes'] ?? null) && $_GET['classes'] !== '') {
        $ids = array_filter(array_map('intval', explode(',', $_GET['classes'])));
        $b[] = count($ids) > 4 ? count($ids) . ' classes' : implode(', ', array_filter(array_map(fn($i) => $lire($classe_sql, $i), $ids)));
    }
    if ($sec && !str_contains($script, 'arabe')) {
        $b[] = $lire("SELECT libelle FROM matiere WHERE id=?", audit_auto_param(array_merge(['id_mat', 'id_matiere', 'mat_c', 'mat_t', 'mat_rv', 'mat_cop'],
            str_contains($script, '/matieres/') ? ['id'] : [])));
    }
    $b[] = $lire($sec ? "SELECT CONCAT_WS(' ', nom, prenom) FROM eleve WHERE id=?" : "SELECT CONCAT_WS(' ', Nom_elv, Prenom_elv) FROM eleve WHERE id_eleve=?",
        audit_auto_param(array_merge(['id_eleve', 'eleve', 'eleve_e', 'id_elv'], preg_match('~/eleves/|certificat_scolarite~', $script) ? ['id'] : [])));
    $b[] = $lire("SELECT CONCAT_WS(' ', nom_ens, prenom_ens) FROM enseignant WHERE matricule_ens=?",
        audit_auto_param(array_merge(['matricule_ens'], str_contains($script, '/enseignants/') ? ['id', 'mat', 'ens', 'matricule'] : [])));
    if (str_contains($script, '/utilisateurs/')) {
        $b[] = $lire($sec ? "SELECT login FROM utilisateur WHERE id=?" : "SELECT login_user FROM user WHERE id_user=?", audit_auto_param(['id', 'id_user']));
    }
    if ($sec) {
        $b[] = $lire("SELECT libelle FROM sequence WHERE id=?", audit_auto_param(['id_seq', 'seq', 'seq_e']))
            ?: $lire("SELECT libelle FROM trimestre WHERE id=?", audit_auto_param(['id_trim', 'trim', 'pv_trim']));
    } else {
        $b[] = $lire("SELECT libelle_seq FROM sequence WHERE id_seq=?", audit_auto_param(['id_seq', 'seq']))
            ?: $lire("SELECT libelle_trim FROM trimestre WHERE id_trim=?", audit_auto_param(['id_trim', 'trim', 'trimestre']));
    }
    return implode(' · ', array_unique(array_filter($b, fn($x) => $x !== '')));
}

/** Fin de requête : écrit la ligne de journal (jamais d'erreur visible). */
function audit_auto_fin(): void
{
    ini_set('display_errors', '0');   // le document est déjà envoyé : aucun avertissement ne doit s'y ajouter
    try {
        $ecrits = $GLOBALS['_audit_ecrits'] ?? [];
        $doc    = audit_auto_document();
        if ((!$ecrits && !$doc) || !empty($GLOBALS['_audit_manuel'])) return;   // la page a déjà écrit sa propre ligne, plus précise
        require_once __DIR__ . '/audit.php';
        if ($ecrits) {
            $total = ['ajout' => 0, 'modif' => 0, 'suppr' => 0]; $det = [];
            foreach ($ecrits as $t => $verbes) {
                $nom = AUDIT_AUTO_TABLES[$t] ?? ucfirst(str_replace('_', ' ', $t));
                foreach ($verbes as $v => $n) {
                    $total[$v] += $n;
                    $det[] = $nom . ' : ' . $n . ' ' . ['ajout' => 'ajout', 'modif' => 'modification', 'suppr' => 'suppression'][$v] . ($n > 1 ? 's' : '');
                }
            }
            // Beaucoup de pages remplacent (suppression puis ajout) : c'est une modification.
            $actifs = array_keys(array_filter($total));
            $slug   = count($actifs) === 1 ? ['ajout' => 'bd_ajout', 'modif' => 'bd_modif', 'suppr' => 'bd_suppr'][$actifs[0]] : 'bd_modif';
            $ctx    = $GLOBALS['_audit_ctx'] ?? '';
            if ($ctx === '' || isset($ecrits['eleve']['ajout']) || isset($ecrits['enseignant']['ajout'])) {
                $nom = implode(' ', array_filter(array_map(fn($k) => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '',
                    ['nom', 'nom_elv', 'nom_ens', 'prenom', 'prenom_elv', 'prenom_ens', 'libelle', 'designation'])));
                if ($nom !== '') $ctx = trim($ctx . ($ctx !== '' ? ' · ' : '') . mb_substr($nom, 0, 80));
            }
            if (($_POST['action'] ?? '') === 'save_cellule' && is_scalar($_POST['valeur'] ?? null)) {
                $det = ['Note : ' . (trim((string) $_POST['valeur']) === '' ? 'effacée' : mb_substr(trim((string) $_POST['valeur']), 0, 6))];
            }
            audit_auto_ecrire($slug, ($ctx !== '' ? $ctx . ' — ' : '') . implode(', ', array_slice($det, 0, 5)) . (count($det) > 5 ? '…' : ''));
        }
        if ($doc) audit_auto_ecrire($doc[0], $doc[1], 2);
    } catch (\Throwable $e) {
        error_log('[audit_auto] ' . $e->getMessage());
    }
}

/** Document envoyé par cette requête : [action, libellé], ou null (page, image, échec). */
function audit_auto_document(): ?array
{
    if ((empty($_SESSION['user']['id']) && empty($_SESSION['membre']['id'])) || (int) http_response_code() >= 300
        || ($_SERVER['REQUEST_METHOD'] ?? '') === 'HEAD' || isset($_GET['signature_pos'])) return null;
    $type = $disp = '';
    foreach (headers_list() as $h) {
        if (stripos($h, 'Content-Type:') === 0)        $type = strtolower(trim(substr($h, 13)));
        if (stripos($h, 'Content-Disposition:') === 0) $disp = trim(substr($h, 20));
    }
    $telecharge = stripos($disp, 'attachment') === 0;
    if (!$telecharge && !str_contains($type, 'application/pdf')) return null;
    if (!$telecharge && str_starts_with($type, 'image/')) return null;
    $script = strtolower((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $script = substr($script, (int) strpos($script, '/', 1));
    $lib    = 'Document';
    $base   = basename($script);
    $motifs = AUDIT_AUTO_DOCUMENTS;
    $export = array_splice($motifs, -1);               // « excel.php » : le dossier dit mieux de quoi il s'agit
    foreach ([[$base, $motifs], [$script, $motifs], [$base, $export]] as [$ou, $liste]) {
        foreach ($liste as $motif => $l) {
            if (preg_match('~' . $motif . '~', $ou)) { $lib = $l; break 2; }
        }
    }
    $fichier = preg_match('/filename="?([^";]+)"?/i', $disp, $m) ? trim($m[1]) : '';
    $ctx     = audit_auto_contexte();
    return [$telecharge ? 'telechargement' : 'document_ouvert', $lib . ($ctx !== '' ? ' — ' . $ctx : '') . ($fichier !== '' ? ' (' . $fichier . ')' : '')];
}

/** Écrit la ligne ; $minutes > 0 : pas deux fois la même dans ce délai (aperçu rechargé). */
function audit_auto_ecrire(string $action, string $cible, int $minutes = 0): void
{
    $cible = mb_substr($cible, 0, 250);
    if ($minutes > 0) {
        $u = $_SESSION['membre']['id'] ?? $_SESSION['user']['id'] ?? 0;
        $t = !empty($_SESSION['membre']['id']) ? 'membre' : 'user';
        if (audit_val("SELECT 1 FROM journal_audit WHERE date > NOW() - INTERVAL $minutes MINUTE AND acteur_type=? AND acteur_id=? AND action=? AND cible=? LIMIT 1",
                      [$t, $u, $action, $cible])) return;
    }
    audit_log('action', ['action' => $action, 'cible' => $cible, 'auto' => true]);
}
