<?php
require __DIR__ . '/../lib/bootstrap.php';
admin_required();

$statut = in_array($_GET['statut'] ?? '', ['en_attente', 'retenu', 'non_retenu'], true) ? $_GET['statut'] : '';
$sql = 'SELECT reference, nom, prenom, date_naissance, sexe, email, telephone, classe_demandee, etablissement_origine,
               moyenne_declaree, statut, decide_le, notifie_le, created_at FROM candidatures'
     . ($statut ? ' WHERE statut = ?' : '') . ' ORDER BY created_at DESC';
$st = db()->prepare($sql);
$st->execute($statut ? [$statut] : []);

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="candidatures-' . date('Y-m-d') . '.csv"');
echo "\xEF\xBB\xBF"; // BOM pour Excel
$out = fopen('php://output', 'w');
fputcsv($out, ['Dossier','Nom','Prénom','Naissance','Sexe','E-mail','Téléphone','Classe','Établissement d\'origine','Moyenne','Statut','Décision le','Notifié le','Reçu le'], ';');
$neutre = fn($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
while ($r = $st->fetch()) {
    $r['statut'] = statut_label($r['statut']);
    fputcsv($out, array_map($neutre, array_values($r)), ';');
}
