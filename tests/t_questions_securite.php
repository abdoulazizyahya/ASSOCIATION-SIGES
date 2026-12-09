<?php
// « Plus tard » sur les questions de sécurité : rappel après 3 semaines.
require __DIR__ . '/_amorce.php';

$_SESSION['user_id'] = 1;
unset($_SESSION['questions_securite_reportees']);
$_COOKIE = [];
ok(!questions_securite_reportees(), 'sans « Plus tard » : rappel affiché');

$_COOKIE['siges_qs_' . substr(sha1('x'), 0, 12)] = '1';   // ancien cookie de 5 ans (autre nom)
ok(!questions_securite_reportees(), 'ancien « Plus tard » définitif ignoré : rappel de nouveau affiché');

questions_securite_reporter();
ok(questions_securite_reportees(), '« Plus tard » : rappel masqué');
$fin = (int) $_COOKIE[questions_securite_cookie()];
egal(21 * 86400, $fin - time(), 'rappel masqué pour 3 semaines exactement');

unset($_SESSION['questions_securite_reportees']);   // nouvelle connexion
ok(questions_securite_reportees(), 'nouvelle connexion avant 3 semaines : toujours masqué');

$_COOKIE[questions_securite_cookie()] = (string) (time() - 60);   // 3 semaines écoulées
ok(!questions_securite_reportees(), 'après 3 semaines : rappel de nouveau affiché');
