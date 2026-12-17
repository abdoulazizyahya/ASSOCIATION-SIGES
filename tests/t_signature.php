<?php
// Signature numérique : la catégorie de chaque document est reconnue par son
// chemin, et la politique par défaut du propriétaire est respectée.
require __DIR__ . '/_amorce.php';
egal('bulletin', signature_categorie('/SIGES/secondaire/technique/pages/bulletins/pdf.php'), 'bulletin technique reconnu');
egal('bulletin', signature_categorie('/SIGES/primaire/pdf/bulletin_trimestriel.php'), 'bulletin primaire reconnu');
egal(null, signature_categorie('/SIGES/secondaire/commun/pages/enseignants/apercu.php'), 'documents du personnel hors politique');
foreach (SIGNATURE_DEFAUTS as $cat => $def) ok(isset(SIGNATURE_CATEGORIES[$cat]), "catégorie « $cat » décrite");
$p = signature_politique();
egal(array_keys(SIGNATURE_DEFAUTS), array_keys($p), 'politique : une décision par catégorie');
egal('billet', signature_categorie('/SIGES/secondaire/commun/pages/billets/pdf.php'), 'billet reconnu');
egal('bulletin_annuel', signature_type_position('bulletin_annuel_classe'), 'bulletins de la classe : même position que le bulletin');
egal('resultat_classe', signature_type_position('resultat_classe'), 'résultat par classe : position propre');
foreach ($p as $cat => $auto) egal($auto ? '' : 'sig-libre', signature_case_classe($cat), "case à l'impression pour « $cat » seulement si la signature n'est pas automatique");
