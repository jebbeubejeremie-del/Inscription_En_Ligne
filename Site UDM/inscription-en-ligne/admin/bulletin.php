<?php
require __DIR__ . '/../lib/bootstrap.php';
admin_required();

$st = db()->prepare('SELECT bulletin_fichier, bulletin_nom_original FROM candidatures WHERE id = ?');
$st->execute([(int)($_GET['id'] ?? 0)]);
$r = $st->fetch();
$chemin = $r ? rtrim(cfg()['upload_dir'], '/') . '/' . basename($r['bulletin_fichier']) : '';
if (!$r || !is_file($chemin)) { http_response_code(404); exit('Bulletin introuvable.'); }

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="bulletin.pdf"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header('Content-Length: ' . filesize($chemin));
readfile($chemin);
