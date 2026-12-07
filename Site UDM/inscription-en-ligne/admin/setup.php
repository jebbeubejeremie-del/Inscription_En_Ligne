<?php
require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/layout.php';

if ((int)db()->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0) {
    http_response_code(403);
    exit('Installation déjà effectuée. Supprimez ce fichier (admin/setup.php) du serveur.');
}
$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id  = trim((string)($_POST['identifiant'] ?? ''));
    $nom = trim((string)($_POST['nom_complet'] ?? ''));
    $mdp = (string)($_POST['mot_de_passe'] ?? '');
    if (!preg_match('/^[A-Za-z0-9._-]{3,60}$/', $id)) $erreur = 'Identifiant : 3 à 60 caractères (lettres, chiffres, . _ -).';
    elseif ($nom === '') $erreur = 'Indiquez votre nom complet.';
    elseif (strlen($mdp) < 10) $erreur = 'Le mot de passe doit contenir au moins 10 caractères.';
    elseif ($mdp !== (string)($_POST['confirmation'] ?? '')) $erreur = 'Les deux mots de passe ne correspondent pas.';
    else {
        db()->prepare('INSERT INTO admins (identifiant, nom_complet, mot_de_passe) VALUES (?,?,?)')
            ->execute([$id, $nom, password_hash($mdp, PASSWORD_DEFAULT)]);
        flash_set('ok', 'Compte créé. Supprimez maintenant le fichier admin/setup.php du serveur, puis connectez-vous.');
        redirect('login.php');
    }
}
page_header('Créer le compte administrateur', '../', true);
?>
<section class="narrow">
  <h1>Créer le compte administrateur</h1>
  <p class="lead">Ce compte permet d’examiner les dossiers et d’envoyer les décisions.</p>
  <?php if ($erreur): ?><div class="alert alert-error" role="alert"><?= e($erreur) ?></div><?php endif; ?>
  <form class="form" method="post">
    <?= csrf_field() ?>
    <div class="field"><label for="nom_complet">Nom complet</label><input id="nom_complet" name="nom_complet" required></div>
    <div class="field"><label for="identifiant">Identifiant</label><input id="identifiant" name="identifiant" required></div>
    <div class="field"><label for="mot_de_passe">Mot de passe (10 caractères minimum)</label><input id="mot_de_passe" type="password" name="mot_de_passe" required></div>
    <div class="field"><label for="confirmation">Confirmer le mot de passe</label><input id="confirmation" type="password" name="confirmation" required></div>
    <button class="btn btn-primary" type="submit">Créer le compte</button>
  </form>
</section>
<?php page_footer('../'); ?>
