<?php
// noyau/ajax/signature_position_save.php — enregistre la position/taille (en %
// du cadre) d'une signature, par type de document et par signataire, depuis la
// fenêtre « Régler la signature » (noyau/layout/footer.php) ; reinitialiser=1
// oublie le réglage (retour à l'emplacement d'origine). Cet endpoint mémorise
// seulement OÙ la signature apparaît : la décision de l'apposer appartient au
// propriétaire (SIGNATURE_CATEGORIES, fonctions.php). Relu par signature_poser().
ob_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../connexion.php';
require_once __DIR__ . '/../fonctions.php';
// Depuis le 24/10/2026 : la personne qui imprime ajuste la position.
exiger_connexion();

header('Content-Type: application/json; charset=utf-8');

function repondre(array $r, int $http = 200) {
    ob_end_clean();
    http_response_code($http);
    echo json_encode($r, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    repondre(['ok' => false, 'error' => 'Page expirée : rechargez-la puis recommencez.'], 400);
}

$type = signature_type_position(trim((string) ($_POST['type_document'] ?? '')));
$code = trim((string) ($_POST['code'] ?? 'chef_etablissement'));
if (!preg_match('/^[a-z0-9_]{1,40}$/', $type) || !preg_match('/^[a-z0-9_]{1,30}$/', $code)) {
    repondre(['ok' => false, 'error' => 'Document ou signataire inconnu.'], 400);
}

// Base secondaire : une position par signataire ; primaire : un seul signataire.
$avec_code = db_colonne_existe('signature_position', 'code_signature');
if (!$avec_code && $code !== 'chef_etablissement') repondre(['ok' => false, 'error' => 'Signataire inconnu dans cette école.'], 400);

try {
    if (($_POST['reinitialiser'] ?? '') === '1') {
        db_exec("DELETE FROM signature_position WHERE type_document=?" . ($avec_code ? ' AND code_signature=?' : ''),
                $avec_code ? [$type, $code] : [$type]);
        repondre(['ok' => true]);
    }

    $v = [];
    foreach (['x_pct', 'y_pct', 'w_pct'] as $c) {
        $n = $_POST[$c] ?? null;
        if (!is_numeric($n) || abs((float) $n) > 999 || ($c === 'w_pct' && (float) $n <= 0)) {
            repondre(['ok' => false, 'error' => 'Position hors du document.'], 400);
        }
        $v[] = round((float) $n, 3);
    }
    db_exec(
        "INSERT INTO signature_position (type_document, " . ($avec_code ? 'code_signature, ' : '') . "x_pct, y_pct, w_pct, h_pct)
         VALUES (?, " . ($avec_code ? '?, ' : '') . "?, ?, ?, NULL)
         ON DUPLICATE KEY UPDATE x_pct=VALUES(x_pct), y_pct=VALUES(y_pct), w_pct=VALUES(w_pct), h_pct=NULL",
        array_merge($avec_code ? [$type, $code] : [$type], $v)
    );
    repondre(['ok' => true]);
} catch (\Throwable $e) {
    error_log('signature_position_save : ' . $e->getMessage());
    repondre(['ok' => false, 'error' => "Le réglage n'a pas pu être enregistré."], 500);
}
