<?php
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
if (empty($_SESSION['derniere_ref'])) redirect('index.php');
$r = $_SESSION['derniere_ref'];
page_header('Dossier envoyé');
?>
<section class="done">
  <h1>Votre dossier est envoyé</h1>
  <p class="lead">Numéro de dossier : <strong class="ref"><?= e($r['ref']) ?></strong></p>
  <p>Un e-mail de confirmation a été envoyé à <strong><?= e($r['email']) ?></strong> (pensez à vérifier les courriers indésirables).</p>
  <p>Après examen de votre bulletin, vous recevrez à cette adresse un message indiquant si votre candidature est retenue ou non.</p>
  <p><a class="btn" href="index.php">Retour à l’accueil</a></p>
</section>
<?php page_footer(); ?>
