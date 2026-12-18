<?php
// ════════════════════════════════════════════════════════════════════
// CARTES SCOLAIRES — dispositions personnalisées des modèles 1 à 5 et 7
// (18/12/2026). Dans le concepteur (Apparence → Concepteur → Carte
// scolaire), l'école choisit un modèle puis déplace, agrandit, masque ou
// renomme chacun de ses blocs (en-tête, logo, photo, champs, drapeau, QR,
// signature…) et ajoute des textes libres. Le moteur des modèles
// (cartes_modeles.php, carte_modele7.php) applique ces réglages à
// l'impression comme à l'aperçu.
//
// Stockage : réglages de l'école « cartes_dispositions » :
//   ['m3' => ['recto' => ['blocs' => [id => ['dx','dy','k','masque','c','t' => [clé => texte]]],
//                         'textes' => [éléments texte du concepteur (gabarits)]],
//             'verso' => […]], …]
// Brouillon (aperçu du concepteur, rien d'enregistré) : en session,
// utilisé quand l'URL porte dispo_brouillon=1.
// ════════════════════════════════════════════════════════════════════
require_once __DIR__ . '/../../../noyau/partage/ecole_donnees.php';

const CM_MODELES_DISPO = [1, 2, 3, 4, 5, 7];

/** Noms des blocs affichés dans le concepteur. */
const CM_BLOCS_LIB = [
    'entete' => 'En-tête officiel', 'logo' => 'Logo', 'nom_ecole' => 'Nom de l\'école', 'titre' => 'Titre de la carte',
    'annee' => 'Année scolaire', 'photo' => 'Photo', 'c_nom' => 'Nom de l\'élève', 'c_ne' => 'Date de naissance',
    'c_a' => 'Lieu de naissance', 'c_classe' => 'Classe', 'c_id' => 'Identifiant unique', 'qr' => 'QR code',
    'signature' => 'Signature / chef d\'établissement', 'date' => 'Date de validité', 'drapeau' => 'Drapeau',
    'drapeau_g' => 'Drapeau gauche', 'drapeau_d' => 'Drapeau droit', 'filigrane' => 'Filigrane du logo',
    'micro' => 'Micro-texte de sécurité', 'photo_pale' => 'Photo de sécurité', 'infos' => 'Informations (parent, téléphone…)',
    'consignes' => 'Consignes', 'coord' => 'Coordonnées de l\'école', 'lignes' => 'Lignes pointillées',
];

/** Textes modifiables : clé => libellé du champ dans le concepteur. */
const CM_TEXTES_LIB = ['fr' => 'Texte français', 'en' => 'Texte anglais', 'texte' => 'Texte'];

function cm_dispo_toutes(): array {
    static $memo = null;
    if (!empty($_GET['dispo_brouillon']) && isset($_SESSION['cartes_dispo_brouillon']) && is_array($_SESSION['cartes_dispo_brouillon'])) {
        return $_SESSION['cartes_dispo_brouillon'];
    }
    return $memo ??= ed_reglages('cartes_dispositions', []);
}

/** Dispositions d'une face : ['blocs' => […], 'textes' => […]]. */
function cm_dispo(int $m, string $face): array {
    $d = cm_dispo_toutes()['m' . $m][$face] ?? [];
    return ['blocs' => is_array($d['blocs'] ?? null) ? $d['blocs'] : [], 'textes' => is_array($d['textes'] ?? null) ? $d['textes'] : []];
}

/** Nettoie les dispositions reçues du concepteur (bornes, couleurs, textes). */
function cm_dispo_nettoyer($d): array {
    $out = [];
    $num = fn($v, $a, $b, $def) => is_numeric($v) ? (float) max($a, min($b, round((float) $v, 2))) : (float) $def;
    $hex = fn($v) => is_string($v) && preg_match('/^#[0-9a-f]{6}$/i', $v) ? strtolower($v) : '';
    foreach (CM_MODELES_DISPO as $m) {
        foreach (['recto', 'verso'] as $face) {
            $f = $d['m' . $m][$face] ?? null;
            if (!is_array($f)) continue;
            $blocs = [];
            foreach ((array) ($f['blocs'] ?? []) as $id => $b) {
                if (!is_array($b) || !preg_match('/^[a-z_]{1,20}$/', (string) $id)) continue;
                $n = ['dx' => $num($b['dx'] ?? 0, -90, 90, 0), 'dy' => $num($b['dy'] ?? 0, -60, 60, 0), 'k' => $num($b['k'] ?? 1, 0.3, 3, 1)];
                if (!empty($b['masque'])) $n['masque'] = 1;
                if ($c = $hex($b['c'] ?? '')) $n['c'] = $c;
                foreach ((array) ($b['t'] ?? []) as $cle => $t) {
                    $t = trim(mb_substr((string) $t, 0, 200));
                    if (isset(CM_TEXTES_LIB[$cle]) && $t !== '') $n['t'][$cle] = $t;
                }
                if ($n['dx'] == 0 && $n['dy'] == 0 && $n['k'] == 1 && count($n) === 3) continue;   // rien de changé
                $blocs[$id] = $n;
            }
            $textes = [];
            if (!empty($f['textes']) && function_exists('gab_nettoyer')) {
                $textes = array_values(array_filter(gab_nettoyer('carte', ['elements' => array_slice((array) $f['textes'], 0, 20)])['elements'],
                    fn($e) => $e['type'] === 'texte'));
            }
            if ($blocs || $textes) $out['m' . $m][$face] = ['blocs' => $blocs, 'textes' => $textes];
        }
    }
    return $out;
}

function cm_dispo_enregistrer(array $d): bool {
    return ed_reglages_enregistrer('cartes_dispositions', cm_dispo_nettoyer($d));
}

// ── Plan (concepteur) : blocs rencontrés pendant le dessin d'une carte ──
/** Note un bloc (une seule fois par face) ; $plan = null : renvoie le plan. */
function cm_plan(?string $face = null, ?string $id = null, array $bb = [], array $textes = []): array {
    static $plan = ['recto' => [], 'verso' => []];
    if ($face === null) return $plan;
    if ($id !== null && !isset($plan[$face][$id])) {
        $plan[$face][$id] = ['id' => $id, 'lib' => CM_BLOCS_LIB[$id] ?? $id, 'x' => round($bb[0], 2), 'y' => round($bb[1], 2), 'w' => round($bb[2], 2), 'h' => round($bb[3], 2), 'textes' => (object) []];
    }
    if ($id !== null && $textes) foreach ($textes as $k => $v) if (!isset($plan[$face][$id]['textes']->$k)) $plan[$face][$id]['textes']->$k = $v;
    return $plan;
}

/** Transformation d'un bloc : réglage (ou null si masqué) appliqué à son cadre par défaut. */
final class CmTf {
    public function __construct(public float $ax, public float $ay, public float $dx = 0, public float $dy = 0, public float $k = 1) {}
    public static function de(array $bb, array $r): self { return new self($bb[0], $bb[1], (float) ($r['dx'] ?? 0), (float) ($r['dy'] ?? 0), (float) ($r['k'] ?? 1)); }
    /** Point (mm) déplacé. */
    public function p(float $x, float $y): array { return [$this->ax + ($x - $this->ax) * $this->k + $this->dx, $this->ay + ($y - $this->ay) * $this->k + $this->dy]; }
    public function l(float $v): float { return $v * $this->k; }
    public function neutre(): bool { return $this->dx == 0 && $this->dy == 0 && $this->k == 1; }
}
