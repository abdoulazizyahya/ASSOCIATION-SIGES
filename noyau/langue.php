<?php
// noyau/langue.php — langue de l'INTERFACE choisie par l'utilisateur (02/11/2026).
//
//  Menu traduit par tm() ; pages, réponses JSON et scripts assets/js traduits
//  à l'envoi par traduction_sortie() (plus bas). Le choix est gardé dans un
//  cookie « siges_langue » (par navigateur, toutes écoles), modifié par compte/langue.php.
//
//  Les libellés du menu restent en français dans menu.php / menu_secondaire.php :
//  ils servent aussi de CLÉS de privilèges (« grp:Scolarité », acces_utilisateur)
//  — on ne traduit qu'à l'AFFICHAGE via tm().
//
//  Ne pas confondre avec la langue des DOCUMENTS d'élèves (bulletins…), fixée
//  par l'école / la classe : bulletin_fixer_langue(), bt(), bl().

const LANGUES_INTERFACE = ['fr' => 'Français', 'en' => 'English'];

/** Langue d'interface courante : 'fr' (défaut) ou 'en'. */
function langue_interface(): string {
    $l = $_COOKIE['siges_langue'] ?? 'fr';
    return isset(LANGUES_INTERFACE[$l]) ? $l : 'fr';
}

/**
 * Sélecteur visible « FR | EN » (barre du haut, page de connexion) : liens vers
 * compte/langue.php qui reviennent sur la page courante.
 */
function selecteur_langue_html(string $style = ''): string {
    $retour = urlencode((string) ($_SERVER['REQUEST_URI'] ?? ''));
    $html = '<div class="btn-group btn-group-sm selecteur-langue" role="group" aria-label="Langue / Language"'
          . ($style !== '' ? ' style="' . htmlspecialchars($style, ENT_QUOTES) . '"' : '') . '>';
    foreach (LANGUES_INTERFACE as $code => $nom) {
        $actif = langue_interface() === $code;
        $html .= '<a href="' . APP_URL . '/compte/langue.php?l=' . $code . '&amp;retour=' . $retour . '"'
               . ' class="btn py-0 px-2 ' . ($actif ? 'btn-primary' : 'btn-outline-secondary') . '"'
               . ' style="font-size:.72rem;font-weight:600" title="' . htmlspecialchars($nom, ENT_QUOTES) . '"'
               . ($actif ? ' aria-current="true"' : '') . '>' . strtoupper($code) . '</a>';
    }
    return $html . '</div>';
}

/** Traduction d'un libellé de menu ; le texte français est renvoyé s'il n'a pas de traduction. */
function tm(string $fr): string {
    static $dico = null;
    if (langue_interface() === 'fr') return $fr;
    if ($dico === null) $dico = require __DIR__ . '/lang/menu_en.php';
    return $dico[$fr] ?? $dico[mb_strtolower($fr, 'UTF-8')] ?? $fr;
}

// ── Pages en anglais (07/12/2026) ─────────────────────────────────────
//  Les pages restent écrites en français. En anglais, la page produite passe
//  par traduction_sortie() avant l'envoi : chaque texte français connu des
//  dictionnaires noyau/lang/en/*.php (clé = texte français exact) est
//  remplacé. Un texte inconnu reste en français. Données saisies non touchées
//  tant qu'elles ne sont pas identiques à un texte du dictionnaire.

/** Dictionnaire anglais complet (menu compris), lu une fois par page. */
function dico_en(): array {
    static $d = null;
    if ($d !== null) return $d;
    $d = [];
    foreach (glob(__DIR__ . '/lang/en/*.php') ?: [] as $f) {
        $x = require $f;
        if (is_array($x)) $d += $x;
    }
    $d += require __DIR__ . '/lang/menu_en.php';
    $d += dico_en_matieres();
    return $d;
}

/** Matières et compétences de l'école : leur intitulé anglais (libelle_en) saisi dans l'école. */
function dico_en_matieres(): array {
    if (!function_exists('ecole_courante') || !ecole_courante() || !function_exists('db_all')) return [];
    // Écrans où l'on saisit ces intitulés : le libellé français reste visible tel quel
    if (preg_match('~/pages/(matieres|competences)[^/]*/~', (string) ($_SERVER['SCRIPT_NAME'] ?? ''))) return [];
    $r = [];
    try {
        foreach (db_all("SELECT libelle fr, libelle_en en FROM matiere WHERE libelle_en <> '' AND libelle_en <> libelle
                         UNION SELECT libelle, libelle_en FROM competence WHERE libelle_en <> '' AND libelle_en <> libelle") as $l) {
            $fr = trim((string) $l['fr']); $en = trim((string) $l['en']);
            if ($fr === '' || $en === '') continue;
            // « ANGLAIS » → « ENGLISH LANGUAGE » : même casse que l'écran
            $r[$fr] = $fr === mb_strtoupper($fr, 'UTF-8') ? mb_strtoupper($en, 'UTF-8') : $en;
        }
    } catch (\Throwable $e) { /* primaire : pas de table matiere */ }
    return $r;
}

/** Texte traduit pour un message construit en PHP : t('%d élèves inscrits', $n). */
function t(string $fr, ...$args): string {
    $s = langue_interface() === 'en' ? (dico_en()[$fr] ?? $fr) : $fr;
    return $args ? vsprintf($s, $args) : $s;
}

/** Lance la traduction de la page (anglais seulement, jamais en ligne de commande). */
function traduction_sortie_demarrer(): void {
    if (PHP_SAPI === 'cli' || langue_interface() !== 'en') return;
    ob_start('traduction_sortie');
}

/** Coupe la traduction avant l'envoi d'un fichier (pas de fichier entier en mémoire). */
function traduction_sortie_arreter(): void {
    $s = ob_get_status();
    if (($s['name'] ?? '') === 'traduction_sortie') ob_end_flush();
}

/** Traduction d'un texte isolé (sans balises) ; null si rien n'est connu. */
function traduction_texte(string $txt): ?string {
    static $phrases = null, $cache = [];
    if (isset($cache[$txt]) || array_key_exists($txt, $cache)) return $cache[$txt];
    $d = dico_en();
    // Ponctuation de bord gardée à part : « Classe : » → « Class: »
    if (!preg_match('/^([\s:·•|*–—⚠✓✔✘-]*)(.*?)([\s:·•|*–—.!?-]*)$/su', $txt, $m)) return $cache[$txt] = null;
    [, $avant, $coeur, $apres] = $m;
    if ($coeur === '' || !preg_match('/\p{L}/u', $coeur)) return $cache[$txt] = null;
    $cle = preg_replace('/\s+/u', ' ', $coeur);
    $en = $d[$cle] ?? $d[$cle . rtrim($apres)] ?? traduction_avec_nombres($cle);
    if ($en !== null) {
        if (isset($d[$cle . rtrim($apres)]) && !isset($d[$cle])) $apres = substr($apres, strlen(rtrim($apres)));
        $apres = preg_replace('/^\s+:/u', ':', $apres);   // « : » à la française
        return $cache[$txt] = $avant . $en . $apres;
    }
    // Texte entier, ponctuation comprise : « (annuaire…) : dernière le 07/12/2026… (il y a 5 h). »
    $plein = trim(preg_replace('/\s+/u', ' ', $txt));
    $en = $d[$plein] ?? traduction_avec_nombres($plein);
    if ($en !== null) {
        preg_match('/^(\s*).*?(\s*)$/su', $txt, $b);
        return $cache[$txt] = $b[1] . $en . $b[2];
    }
    if ($phrases === null) {
        $phrases = [];
        foreach ($d as $fr => $e) if (substr_count($fr, ' ') >= 2 && mb_strlen($fr) >= 15) $phrases[$fr] = $e;
    }
    // Titre en plusieurs parties : « Élèves — LYBILAM », « Page 1 / 38 · 929 élève(s) »
    $parties = preg_split('/( — | – | · | : | \| )/u', $cle, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (count($parties) > 1) {
        $change = false;
        foreach ($parties as $k => $p) {
            if ($k % 2 || $p === '') continue;
            $e = $d[$p] ?? traduction_avec_nombres($p) ?? (mb_strlen($p) >= 20 ? strtr($p, $phrases) : null);
            if ($e !== null && $e !== $p) { $parties[$k] = $e; $change = true; }
        }
        if ($change) return $cache[$txt] = $avant . implode('', $parties) . $apres;
    }
    // Phrase construite autour d'une valeur : on remplace les morceaux connus (3 mots et plus).
    if (mb_strlen($cle) < 20) return $cache[$txt] = traduction_dates($txt);
    $r = strtr(preg_replace('/\s+/u', ' ', $txt), $phrases);
    $r = traduction_dates($r) ?? $r;
    return $cache[$txt] = ($r !== preg_replace('/\s+/u', ' ', $txt) ? $r : null);
}

/** Texte avec des nombres : « Séquence 2 » trouve la clé « Séquence {n} » ; null sinon. */
function traduction_avec_nombres(string $s): ?string {
    if (!preg_match_all('/\d+(?:[.,]\d+)*/u', $s, $m)) return null;
    $modele = preg_replace('/\d+(?:[.,]\d+)*/u', '{n}', $s);
    $en = dico_en()[$modele] ?? null;
    if ($en === null) return null;
    $i = 0;
    return preg_replace_callback('/\{n\}/', function () use (&$i, $m) { return $m[0][$i++] ?? ''; }, $en);
}

/** Dates françaises (« lundi 7 décembre 2026 », « déc. ») en anglais ; null si aucune. */
function traduction_dates(string $s): ?string {
    static $mois = ['janvier' => 'January', 'février' => 'February', 'mars' => 'March', 'avril' => 'April', 'mai' => 'May', 'juin' => 'June',
                    'juillet' => 'July', 'août' => 'August', 'septembre' => 'September', 'octobre' => 'October', 'novembre' => 'November', 'décembre' => 'December'];
    static $jours = ['lundi' => 'Monday', 'mardi' => 'Tuesday', 'mercredi' => 'Wednesday', 'jeudi' => 'Thursday', 'vendredi' => 'Friday', 'samedi' => 'Saturday', 'dimanche' => 'Sunday'];
    $r = preg_replace_callback('/\b(\d{1,2}|1er) (' . implode('|', array_keys($mois)) . ')\b/iu',
        fn($m) => ($m[1] === '1er' ? '1' : $m[1]) . ' ' . $mois[mb_strtolower($m[2])], $s);
    $r = preg_replace_callback('/\b(' . implode('|', array_keys($jours)) . ')\b/iu', fn($m) => $jours[mb_strtolower($m[1])], $r);
    return $r !== $s ? $r : null;
}

/** Filtre de sortie : traduit les textes, attributs lisibles et phrases des scripts d'une page HTML. */
function traduction_sortie(string $html, int $phase = 0): string {
    foreach (headers_list() as $h) {
        if (stripos($h, 'Content-Type:') !== 0 || stripos($h, 'text/html') !== false) continue;
        return stripos($h, 'json') !== false ? traduction_json($html) : $html;
    }
    if ($html === '' || strpos($html, '<') === false) return $html;
    try {
        $d = dico_en();
        $esc = fn(string $s) => htmlspecialchars($s, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $morceaux = preg_split('~(<script\b[^>]*>.*?</script>|<style\b[^>]*>.*?</style>|<textarea\b[^>]*>.*?</textarea>|<!--.*?-->|<[^>]*>)~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($morceaux as $i => $m) {
            if ($m === '') continue;
            if ($m[0] !== '<') {                                          // texte
                if (!preg_match('/\p{L}/u', $m)) continue;
                $plain = html_entity_decode($m, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $en = traduction_texte($plain);
                if ($en !== null) $morceaux[$i] = $esc($en);
                elseif (defined('CONFIG_LOCAL_FICHIER') && CONFIG_LOCAL_FICHIER === '') traduction_noter_manque($plain);
            } elseif (stripos($m, '<script') === 0) {                     // phrases des scripts
                if (empty($js_dico) && preg_match('~^<script\b[^>]*\ssrc=["\'][^"\']*/assets/js/~i', $m)) {
                    // Scripts assets/js : leurs textes passent par T() → window.SIGES_T
                    $js_dico = true;
                    $morceaux[$i] = '<script>window.SIGES_T=' . json_encode(require __DIR__ . '/lang/en/js.php', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';</script>' . $m;
                    continue;
                }
                $morceaux[$i] = preg_replace_callback('~([\'"])((?:(?!\1)[^\\\\\n]|\\\\.){3,300}?)\1~u', function ($x) use ($d) {
                    $s = stripcslashes($x[2]);
                    if (strpos($s, ' ') === false || !isset($d[trim($s)])) return $x[0];
                    return $x[1] . addcslashes(str_replace(trim($s), $d[trim($s)], $s), $x[1] . "\\\n") . $x[1];
                }, $m);
            } elseif ($m[1] !== '/' && $m[1] !== '!' && preg_match('/\s(placeholder|title|aria-label|alt|data-bs-title|data-confirm|value|label)=/i', $m)) {
                $bouton = preg_match('/^<input[^>]*type=["\']?(submit|button|reset)/i', $m);
                $morceaux[$i] = preg_replace_callback('/(\s(placeholder|title|aria-label|alt|data-bs-title|data-confirm|value|label)=")([^"]*)"/i', function ($x) use ($bouton) {
                    if (strtolower($x[2]) === 'value' && !$bouton) return $x[0];
                    $en = traduction_texte(html_entity_decode($x[3], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    return $en === null ? $x[0] : $x[1] . htmlspecialchars($en, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
                }, $m);
            }
        }
        return implode('', $morceaux);
    } catch (\Throwable $e) {
        return $html;   // jamais de page blanche à cause de la traduction
    }
}

/** Réponse JSON d'une action AJAX : seuls les messages (msg, message, erreur…) sont traduits. */
function traduction_json(string $json): string {
    $v = json_decode($json, true);
    if (!is_array($v)) return $json;
    $change = false;
    $parcourir = function (array &$a) use (&$parcourir, &$change) {
        foreach ($a as $k => &$x) {
            if (is_array($x)) { $parcourir($x); continue; }
            if (!is_string($x) || !in_array($k, ['msg', 'message', 'erreur', 'error', 'err', 'info', 'detail'], true)) continue;
            $en = traduction_texte($x);
            if ($en !== null && $en !== $x) { $x = $en; $change = true; }
        }
    };
    try { $parcourir($v); } catch (\Throwable $e) { return $json; }
    return $change ? (string) json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $json;
}

/** En local : textes affichés sans traduction, pour compléter les dictionnaires. */
function traduction_noter_manque(string $txt): void {
    static $vus = [];
    $t = trim(preg_replace('/\s+/u', ' ', $txt));
    if ($t === '' || isset($vus[$t]) || mb_strlen($t) > 300 || !preg_match('/\p{L}{2}/u', $t) || count($vus) > 500) return;
    $vus[$t] = 1;
    $f = __DIR__ . '/lang/manquants_en.log';
    @file_put_contents($f, ($_SERVER['SCRIPT_NAME'] ?? '') . "\t" . $t . "\n", FILE_APPEND | LOCK_EX);
}
