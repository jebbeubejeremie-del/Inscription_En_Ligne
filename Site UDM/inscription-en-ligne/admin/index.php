<?php
require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/layout.php';
admin_required();

$statuts = ['en_attente', 'retenu', 'non_retenu'];
$statut  = in_array($_GET['statut'] ?? '', $statuts, true) ? $_GET['statut'] : '';
$q       = trim((string)($_GET['q'] ?? ''));
$page    = max(1, (int)($_GET['page'] ?? 1));
$par     = 25;

$where = []; $params = [];
if ($statut !== '') { $where[] = 'statut = ?'; $params[] = $statut; }
if ($q !== '') {
    $where[] = '(nom LIKE ? OR prenom LIKE ? OR email LIKE ? OR reference LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
$sql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$st = db()->prepare("SELECT COUNT(*) FROM candidatures$sql"); $st->execute($params);
$total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / $par));
$page  = min($page, $pages);

$st = db()->prepare("SELECT id, reference, nom, prenom, classe_demandee, statut, notif_ok, created_at
                     FROM candidatures$sql ORDER BY created_at DESC LIMIT $par OFFSET " . (($page - 1) * $par));
$st->execute($params);
$lignes = $st->fetchAll();

$compte = array_fill_keys($statuts, 0);
foreach (db()->query('SELECT statut, COUNT(*) n FROM candidatures GROUP BY statut') as $r) $compte[$r['statut']] = (int)$r['n'];

function lien(array $extra): string {
    return '?' . http_build_query(array_filter(array_merge($_GET, $extra), fn($v) => $v !== '' && $v !== null));
}

page_header('Dossiers', '../', true);
?>
<h1>Dossiers de candidature</h1>

<div class="stats">
  <a class="stat" href="<?= e(lien(['statut' => '', 'page' => 1])) ?>"><strong><?= array_sum($compte) ?></strong> au total</a>
  <a class="stat stat-wait" href="<?= e(lien(['statut' => 'en_attente', 'page' => 1])) ?>"><strong><?= $compte['en_attente'] ?></strong> en attente</a>
  <a class="stat stat-ok" href="<?= e(lien(['statut' => 'retenu', 'page' => 1])) ?>"><strong><?= $compte['retenu'] ?></strong> retenus</a>
  <a class="stat stat-no" href="<?= e(lien(['statut' => 'non_retenu', 'page' => 1])) ?>"><strong><?= $compte['non_retenu'] ?></strong> non retenus</a>
</div>

<form class="filters" method="get">
  <label class="sr" for="q">Rechercher</label>
  <input id="q" name="q" value="<?= e($q) ?>" placeholder="Nom, prénom, e-mail ou n° de dossier">
  <label class="sr" for="statut">Statut</label>
  <select id="statut" name="statut">
    <option value="">Tous les statuts</option>
    <?php foreach ($statuts as $s): ?><option value="<?= $s ?>" <?= $statut === $s ? 'selected' : '' ?>><?= e(statut_label($s)) ?></option><?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Filtrer</button>
  <a class="btn btn-ghost" href="export.php<?= e(lien([])) ?>">Exporter en CSV</a>
</form>

<?php if (!$lignes): ?>
  <p class="empty">Aucun dossier ne correspond à cette recherche.</p>
<?php else: ?>
<div class="table-wrap">
<table>
  <thead><tr><th>Dossier</th><th>Candidat</th><th>Classe</th><th>Reçu le</th><th>Statut</th><th>E-mail</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($lignes as $l): ?>
    <tr>
      <td><?= e($l['reference']) ?></td>
      <td><?= e(mb_strtoupper($l['nom'])) ?> <?= e($l['prenom']) ?></td>
      <td><?= e($l['classe_demandee']) ?></td>
      <td><?= e(date('d/m/Y H:i', strtotime($l['created_at']))) ?></td>
      <td><span class="badge badge-<?= e($l['statut']) ?>"><?= e(statut_label($l['statut'])) ?></span></td>
      <td><?= $l['statut'] === 'en_attente' ? '—' : ($l['notif_ok'] ? 'Envoyé' : '<span class="txt-no">Échec</span>') ?></td>
      <td><a href="dossier.php?id=<?= (int)$l['id'] ?>"><?= $l['statut'] === 'en_attente' ? 'Examiner' : 'Ouvrir' ?></a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php if ($pages > 1): ?>
<nav class="pager" aria-label="Pagination">
  <?php if ($page > 1): ?><a href="<?= e(lien(['page' => $page - 1])) ?>">Page précédente</a><?php endif; ?>
  <span>Page <?= $page ?> sur <?= $pages ?></span>
  <?php if ($page < $pages): ?><a href="<?= e(lien(['page' => $page + 1])) ?>">Page suivante</a><?php endif; ?>
</nav>
<?php endif; endif; ?>
<?php page_footer('../'); ?>
