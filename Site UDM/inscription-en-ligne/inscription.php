<?php
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
require __DIR__ . '/lib/mailer.php';

$c = cfg();
$errors = [];
$old = [];
$champs = ['nom','prenom','date_naissance','lieu_naissance','sexe','nationalite','email','telephone',
           'tuteur_nom','tuteur_tel','etablissement_origine','classe_demandee','moyenne_declaree'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!empty($_POST['site_web'])) redirect('index.php'); // piège anti-robots

    foreach ($champs as $k) $old[$k] = trim((string)($_POST[$k] ?? ''));
    $old['email'] = mb_strtolower($old['email']);

    foreach (['nom' => 'Le nom', 'prenom' => 'Le prénom', 'lieu_naissance' => 'Le lieu de naissance',
              'nationalite' => 'La nationalité', 'tuteur_nom' => 'Le nom du parent ou tuteur',
              'etablissement_origine' => 'L’établissement d’origine'] as $k => $lib) {
        $len = mb_strlen($old[$k]);
        if ($len < 2 || $len > 120) $errors[$k] = "$lib est obligatoire (2 à 120 caractères).";
    }

    $d = DateTime::createFromFormat('Y-m-d', $old['date_naissance']);
    if (!$d || $d->format('Y-m-d') !== $old['date_naissance']) {
        $errors['date_naissance'] = 'Indiquez une date de naissance valide.';
    } else {
        $age = (int)$d->diff(new DateTime('today'))->y;
        if ($age < 5 || $age > 30) $errors['date_naissance'] = 'La date de naissance ne semble pas correcte.';
    }

    if (!in_array($old['sexe'], ['F', 'M'], true)) $errors['sexe'] = 'Choisissez une option.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 150) {
        $errors['email'] = 'Saisissez une adresse e-mail valide : la décision y sera envoyée.';
    }
    foreach (['telephone' => 'Le téléphone', 'tuteur_tel' => 'Le téléphone du parent ou tuteur'] as $k => $lib) {
        if (!preg_match('/^[+0-9 ().-]{8,20}$/', $old[$k])) $errors[$k] = "$lib n’est pas valide.";
    }
    if (!in_array($old['classe_demandee'], $c['classes'], true)) $errors['classe_demandee'] = 'Choisissez une classe.';

    $moy = null;
    if ($old['moyenne_declaree'] !== '') {
        $v = str_replace(',', '.', $old['moyenne_declaree']);
        if (!is_numeric($v) || $v < 0 || $v > 20) $errors['moyenne_declaree'] = 'La moyenne doit être comprise entre 0 et 20.';
        else $moy = round((float)$v, 2);
    }
    if (empty($_POST['certifie'])) $errors['certifie'] = 'Vous devez certifier l’exactitude des informations.';

    // Bulletin PDF
    $f = $_FILES['bulletin'] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
        $errors['bulletin'] = 'Joignez votre bulletin au format PDF.';
    } elseif ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        $errors['bulletin'] = 'Le fichier est trop volumineux (' . $c['max_pdf_mo'] . ' Mo maximum).';
    } elseif ($f['error'] !== UPLOAD_ERR_OK) {
        $errors['bulletin'] = 'Le téléversement a échoué. Réessayez.';
    } elseif ($f['size'] > $c['max_pdf_mo'] * 1024 * 1024) {
        $errors['bulletin'] = 'Le fichier est trop volumineux (' . $c['max_pdf_mo'] . ' Mo maximum).';
    } else {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $head = (string)file_get_contents($f['tmp_name'], false, null, 0, 5);
        if ($mime !== 'application/pdf' || $head !== '%PDF-') $errors['bulletin'] = 'Le fichier doit être un vrai document PDF.';
    }

    if (!$errors) {
        $st = db()->prepare('SELECT COUNT(*) FROM candidatures WHERE email = ? AND YEAR(created_at) = YEAR(CURDATE())');
        $st->execute([$old['email']]);
        if ((int)$st->fetchColumn() > 0) $errors['email'] = 'Un dossier existe déjà avec cette adresse e-mail.';
    }

    if (!$errors) {
        if (!is_dir($c['upload_dir'])) mkdir($c['upload_dir'], 0750, true);
        $stocke = bin2hex(random_bytes(16)) . '.pdf';
        $dest = rtrim($c['upload_dir'], '/') . '/' . $stocke;

        if (!move_uploaded_file($f['tmp_name'], $dest)) {
            $errors['bulletin'] = 'Impossible d’enregistrer le fichier. Réessayez ou contactez l’établissement.';
        } else {
            try {
                $pdo = db();
                $pdo->beginTransaction();
                $nomOriginal = mb_substr(preg_replace('/[^\p{L}\p{N}._ -]/u', '_', basename($f['name'])), 0, 190);
                $pdo->prepare('INSERT INTO candidatures
                    (nom, prenom, date_naissance, lieu_naissance, sexe, nationalite, email, telephone, tuteur_nom, tuteur_tel,
                     etablissement_origine, classe_demandee, moyenne_declaree, bulletin_fichier, bulletin_nom_original)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$old['nom'], $old['prenom'], $old['date_naissance'], $old['lieu_naissance'], $old['sexe'],
                        $old['nationalite'], $old['email'], $old['telephone'], $old['tuteur_nom'], $old['tuteur_tel'],
                        $old['etablissement_origine'], $old['classe_demandee'], $moy, $stocke, $nomOriginal]);
                $id = (int)$pdo->lastInsertId();
                $ref = 'INS-' . date('Y') . '-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT);
                $pdo->prepare('UPDATE candidatures SET reference = ? WHERE id = ?')->execute([$ref, $id]);
                $pdo->commit();

                mail_reception($old + ['reference' => $ref]);
                $_SESSION['derniere_ref'] = ['ref' => $ref, 'email' => $old['email']];
                redirect('succes.php');
            } catch (Throwable $ex) {
                if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
                @unlink($dest);
                error_log('Inscription: ' . $ex->getMessage());
                $errors['general'] = 'Une erreur technique est survenue. Réessayez dans quelques instants.';
            }
        }
    }
}

function v(string $k): string { global $old; return e($old[$k] ?? ''); }
function err(string $k): string {
    global $errors;
    return isset($errors[$k]) ? '<p class="field-error" id="err-' . e($k) . '">' . e($errors[$k]) . '</p>' : '';
}
function inv(string $k): string {
    global $errors;
    return isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="err-' . e($k) . '"' : '';
}

page_header('Inscription');
?>
<h1>Formulaire d’inscription</h1>
<p class="lead">Tous les champs sont obligatoires, sauf la moyenne du trimestre.</p>

<?php if ($errors): ?>
  <div class="alert alert-error" role="alert">
    <?= isset($errors['general']) ? e($errors['general']) : 'Le formulaire contient ' . count($errors) . ' point(s) à corriger. Ils sont signalés en rouge ci-dessous.' ?>
  </div>
<?php endif; ?>

<form class="form" method="post" enctype="multipart/form-data" novalidate id="form-inscription" data-max-mo="<?= (int)$c['max_pdf_mo'] ?>">
  <?= csrf_field() ?>
  <div class="hp" aria-hidden="true"><label>Ne pas remplir <input type="text" name="site_web" tabindex="-1" autocomplete="off"></label></div>

  <fieldset>
    <legend>Identité du candidat</legend>
    <div class="grid">
      <div class="field"><label for="nom">Nom</label>
        <input id="nom" name="nom" value="<?= v('nom') ?>" autocomplete="family-name" required<?= inv('nom') ?>><?= err('nom') ?></div>
      <div class="field"><label for="prenom">Prénom(s)</label>
        <input id="prenom" name="prenom" value="<?= v('prenom') ?>" autocomplete="given-name" required<?= inv('prenom') ?>><?= err('prenom') ?></div>
      <div class="field"><label for="date_naissance">Date de naissance</label>
        <input id="date_naissance" type="date" name="date_naissance" value="<?= v('date_naissance') ?>" required<?= inv('date_naissance') ?>><?= err('date_naissance') ?></div>
      <div class="field"><label for="lieu_naissance">Lieu de naissance</label>
        <input id="lieu_naissance" name="lieu_naissance" value="<?= v('lieu_naissance') ?>" required<?= inv('lieu_naissance') ?>><?= err('lieu_naissance') ?></div>
      <div class="field"><label for="sexe">Sexe</label>
        <select id="sexe" name="sexe" required<?= inv('sexe') ?>>
          <option value="">Choisir…</option>
          <option value="F" <?= ($old['sexe'] ?? '') === 'F' ? 'selected' : '' ?>>Féminin</option>
          <option value="M" <?= ($old['sexe'] ?? '') === 'M' ? 'selected' : '' ?>>Masculin</option>
        </select><?= err('sexe') ?></div>
      <div class="field"><label for="nationalite">Nationalité</label>
        <input id="nationalite" name="nationalite" value="<?= isset($old['nationalite']) ? v('nationalite') : 'Tchadienne' ?>" required<?= inv('nationalite') ?>><?= err('nationalite') ?></div>
    </div>
  </fieldset>

  <fieldset>
    <legend>Contacts</legend>
    <div class="grid">
      <div class="field"><label for="email">Adresse e-mail du candidat</label>
        <input id="email" type="email" name="email" value="<?= v('email') ?>" autocomplete="email" required<?= inv('email') ?>>
        <p class="hint">La décision sera envoyée à cette adresse.</p><?= err('email') ?></div>
      <div class="field"><label for="telephone">Téléphone du candidat</label>
        <input id="telephone" type="tel" name="telephone" value="<?= v('telephone') ?>" autocomplete="tel" required<?= inv('telephone') ?>><?= err('telephone') ?></div>
      <div class="field"><label for="tuteur_nom">Nom du parent ou tuteur</label>
        <input id="tuteur_nom" name="tuteur_nom" value="<?= v('tuteur_nom') ?>" required<?= inv('tuteur_nom') ?>><?= err('tuteur_nom') ?></div>
      <div class="field"><label for="tuteur_tel">Téléphone du parent ou tuteur</label>
        <input id="tuteur_tel" type="tel" name="tuteur_tel" value="<?= v('tuteur_tel') ?>" required<?= inv('tuteur_tel') ?>><?= err('tuteur_tel') ?></div>
    </div>
  </fieldset>

  <fieldset>
    <legend>Parcours scolaire</legend>
    <div class="grid">
      <div class="field"><label for="etablissement_origine">Établissement d’origine</label>
        <input id="etablissement_origine" name="etablissement_origine" value="<?= v('etablissement_origine') ?>" required<?= inv('etablissement_origine') ?>><?= err('etablissement_origine') ?></div>
      <div class="field"><label for="classe_demandee">Classe demandée</label>
        <select id="classe_demandee" name="classe_demandee" required<?= inv('classe_demandee') ?>>
          <option value="">Choisir…</option>
          <?php foreach ($c['classes'] as $cl): ?>
            <option <?= ($old['classe_demandee'] ?? '') === $cl ? 'selected' : '' ?>><?= e($cl) ?></option>
          <?php endforeach; ?>
        </select><?= err('classe_demandee') ?></div>
      <div class="field"><label for="moyenne_declaree">Moyenne du dernier trimestre (sur 20)</label>
        <input id="moyenne_declaree" name="moyenne_declaree" inputmode="decimal" value="<?= v('moyenne_declaree') ?>"<?= inv('moyenne_declaree') ?>>
        <p class="hint">Facultatif. Elle sera vérifiée sur le bulletin.</p><?= err('moyenne_declaree') ?></div>
    </div>
  </fieldset>

  <fieldset>
    <legend>Bulletin du dernier trimestre</legend>
    <div class="field">
      <label for="bulletin">Fichier PDF (<?= (int)$c['max_pdf_mo'] ?> Mo maximum)</label>
      <input id="bulletin" type="file" name="bulletin" accept="application/pdf,.pdf" required<?= inv('bulletin') ?>>
      <p class="hint" id="bulletin-info">Aucun fichier choisi. Le bulletin doit être lisible et complet.</p>
      <?= err('bulletin') ?>
      <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errors): ?>
        <p class="hint">Pour des raisons de sécurité, vous devez choisir le fichier à nouveau.</p>
      <?php endif; ?>
    </div>
  </fieldset>

  <div class="field check">
    <label><input type="checkbox" name="certifie" value="1" <?= !empty($_POST['certifie']) ? 'checked' : '' ?>> Je certifie que les informations et le bulletin fournis sont exacts.</label>
    <?= err('certifie') ?>
  </div>

  <button class="btn btn-primary btn-lg" type="submit">Envoyer mon dossier</button>
</form>
<?php page_footer(); ?>
