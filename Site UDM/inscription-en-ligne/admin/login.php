<?php
require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/layout.php';

if (!empty($_SESSION['admin'])) redirect('index.php');

// Première installation : aucun administrateur => page de création
try {
    $nb = (int)db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
} catch (Throwable $ex) {
    exit('Base de données inaccessible. Vérifiez config.php et importez database/schema.sql.');
}
if ($nb === 0) redirect('setup.php');

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $_SESSION['essais'] = ($_SESSION['essais'] ?? 0) + 1;
    if ($_SESSION['essais'] > 8) {
        $erreur = 'Trop de tentatives. Fermez le navigateur et réessayez plus tard.';
    } else {
        $st = db()->prepare('SELECT * FROM admins WHERE identifiant = ?');
        $st->execute([trim((string)($_POST['identifiant'] ?? ''))]);
        $a = $st->fetch();
        if ($a && password_verify((string)($_POST['mot_de_passe'] ?? ''), $a['mot_de_passe'])) {
            session_regenerate_id(true);
            $_SESSION['admin'] = ['id' => (int)$a['id'], 'nom' => $a['nom_complet']];
            unset($_SESSION['essais']);
            redirect('index.php');
        }
        usleep(700000);
        $erreur = 'Identifiant ou mot de passe incorrect.';
    }
}
page_header('Connexion', '../', true);
?>
<section class="narrow">
  <h1>Connexion</h1>
  <?php if ($erreur): ?><div class="alert alert-error" role="alert"><?= e($erreur) ?></div><?php endif; ?>
  <form class="form" method="post">
    <?= csrf_field() ?>
    <div class="field"><label for="identifiant">Identifiant</label>
      <input id="identifiant" name="identifiant" autocomplete="username" required autofocus></div>
    <div class="field"><label for="mot_de_passe">Mot de passe</label>
      <input id="mot_de_passe" type="password" name="mot_de_passe" autocomplete="current-password" required></div>
    <button class="btn btn-primary" type="submit">Se connecter</button>
  </form>
</section>
<?php page_footer('../'); ?>
