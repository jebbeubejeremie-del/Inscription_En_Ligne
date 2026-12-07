<?php
function page_header(string $titre, string $base = '', bool $admin = false): void {
    $c = cfg();
    ?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titre) ?> — <?= e($c['etablissement']) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;800&family=Source+Sans+3:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $base ?>assets/style.css">
</head>
<body class="<?= $admin ? 'is-admin' : '' ?>">
<a class="skip" href="#contenu">Aller au contenu</a>
<header class="topbar">
  <a class="brand" href="<?= $admin ? 'index.php' : $base . 'index.php' ?>">
    <span class="brand-mark" aria-hidden="true"></span>
    <span><?= e($c['etablissement']) ?><small><?= $admin ? 'Gestion des dossiers' : 'Inscriptions ' . e($c['annee_scolaire']) ?></small></span>
  </a>
  <?php if ($admin && !empty($_SESSION['admin'])): ?>
    <nav class="topnav">
      <span><?= e($_SESSION['admin']['nom']) ?></span>
      <a href="logout.php">Se déconnecter</a>
    </nav>
  <?php endif; ?>
</header>
<main id="contenu" class="wrap">
<?php foreach (flash_get() as [$t, $m]): ?>
  <div class="alert alert-<?= e($t) ?>" role="status"><?= e($m) ?></div>
<?php endforeach;
}

function page_footer(string $base = ''): void {
    $c = cfg(); ?>
</main>
<footer class="foot">
  <p><?= e($c['etablissement']) ?> · <?= e($c['contact_email']) ?> · <?= e($c['contact_tel']) ?></p>
</footer>
<script src="<?= $base ?>assets/app.js"></script>
</body>
</html>
<?php }
