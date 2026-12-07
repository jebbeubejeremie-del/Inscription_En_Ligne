<?php
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
$c = cfg();
page_header('Inscriptions en ligne');
?>
<section class="hero">
  <div class="hero-text">
    <h1>Inscrivez-vous en ligne, recevez la réponse par e-mail.</h1>
    <p class="lead">Remplissez le formulaire, joignez votre bulletin du dernier trimestre en PDF : notre équipe examine votre dossier et vous écrit pour vous dire si votre candidature est retenue.</p>
    <p><a class="btn btn-primary btn-lg" href="inscription.php">Commencer mon inscription</a></p>
    <p class="muted">Inscriptions <?= e($c['annee_scolaire']) ?> · Comptez environ 5 minutes.</p>
  </div>
  <aside class="hero-panel" aria-label="Déroulement">
    <h2>Votre dossier, étape par étape</h2>
    <ol class="steps">
      <li><strong>Remplissez le formulaire</strong><span>Identité, contact, classe demandée.</span></li>
      <li><strong>Joignez votre bulletin</strong><span>Un seul fichier PDF, 5 Mo maximum.</span></li>
      <li><strong>Recevez la décision</strong><span>Un e-mail « retenu » ou « non retenu » après examen.</span></li>
    </ol>
  </aside>
</section>

<section class="prep">
  <h2>À préparer avant de commencer</h2>
  <ul class="plain">
    <li>Le bulletin du dernier trimestre, scanné ou photographié en PDF (lisible, toutes les pages).</li>
    <li>Une adresse e-mail que vous consultez régulièrement : c’est là que la décision sera envoyée.</li>
    <li>Le nom et le numéro de téléphone d’un parent ou tuteur.</li>
  </ul>
</section>
<?php page_footer(); ?>
