<?php require '../lib.php';
moi();
// basename() empêche de sortir du dossier des gammes
$f = __DIR__ . '/../data/docs/' . basename((string) ($_GET['type'] ?? '')) . '.pdf';
if (!is_file($f)) {
    http_response_code(404);
    exit('Gamme introuvable.');
}
header('Content-Type: application/pdf');
readfile($f);
