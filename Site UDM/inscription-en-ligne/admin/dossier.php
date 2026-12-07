<?php
require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/layout.php';
require __DIR__ . '/../lib/mailer.php';
$admin = admin_required();

$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT * FROM candidatures WHERE id = ?');
$st->execute([$id]);
$d = $st->fetch();
if (!$d) { http_response_code(404); exit('Dossier introuvable.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'decider') {
        $nouveau = $_POST['statut'] ?? '';
        $motif   = mb_substr(trim((string)($_POST['motif'] ?? '')), 0, 1500);
        if (!in_array($nouveau, ['retenu', 'non_retenu'], true)) {
            flash_set('error', 'Choisissez « Retenu » ou « Non retenu ».');
        } else {
            db()->prepare('UPDATE candidatures SET statut=?, motif=?, decide_par=?, decide_le=NOW() WHERE id=?')
                ->execute([$nouveau, $motif !== '' ? $motif : null, $admin['id'], $id]);
            $d['statut'] = $nouveau; $d['motif'] = $motif;
            $ok = mail_decision($d);
            db()->prepare('UPDATE candidatures SET notifie_le=NOW(), notif_ok=? WHERE id=?')->execute([$ok ? 1 : 0, $id]);
            flash_set($ok ? 'ok' : 'error', $ok
                ? 'Décision enregistrée et e-mail envoyé à ' . $d['email'] . '.'
                : 'Décision enregistrée, mais l’e-mail n’a pas pu être envoyé. Utilisez « Renvoyer l’e-mail » après vérification de la configuration.');
        }
    } elseif ($action === 'renvoyer' && $d['statut'] !== 'en_attente') {
        $ok = mail_decision($d);
        db()->prepare('UPDATE candidatures SET notifie_le=NOW(), notif_ok=? WHERE id=?')->execute([$ok ? 1 : 0, $id]);
        flash_set($ok ? 'ok' : 'error', $ok ? 'E-mail renvoyé à ' . $d['email'] . '.' : 'L’envoi a échoué. Vérifiez la configuration SMTP dans config.php.');
    }
    redirect('dossier.php?id=' . $id);
}

page_header('Dossier ' . $d['reference'], '../', true);
$ligne = fn(string $l, string $v) => '<div><dt>' . e($l) . '</dt><dd>' . e($v) . '</dd></div>';
?>
<p><a href="index.php">Retour à la liste</a></p>
<h1><?= e(mb_strtoupper($d['nom'])) ?> <?= e($d['prenom']) ?>
  <span class="badge badge-<?= e($d['statut']) ?>"><?= e(statut_label($d['statut'])) ?></span></h1>
<p class="muted">Dossier <?= e($d['reference']) ?> · reçu le <?= e(date('d/m/Y à H:i', strtotime($d['created_at']))) ?></p>

<div class="split">
  <div>
    <dl class="facts">
      <?= $ligne('Date de naissance', date('d/m/Y', strtotime($d['date_naissance']))) ?>
      <?= $ligne('Lieu de naissance', $d['lieu_naissance']) ?>
      <?= $ligne('Sexe', $d['sexe'] === 'F' ? 'Féminin' : 'Masculin') ?>
      <?= $ligne('Nationalité', $d['nationalite']) ?>
      <?= $ligne('E-mail', $d['email']) ?>
      <?= $ligne('Téléphone', $d['telephone']) ?>
      <?= $ligne('Parent / tuteur', $d['tuteur_nom'] . ' · ' . $d['tuteur_tel']) ?>
      <?= $ligne('Établissement d’origine', $d['etablissement_origine']) ?>
      <?= $ligne('Classe demandée', $d['classe_demandee']) ?>
      <?= $ligne('Moyenne déclarée', $d['moyenne_declaree'] !== null ? $d['moyenne_declaree'] . ' / 20' : 'Non renseignée') ?>
    </dl>

    <form class="form decision" method="post" data-confirm="Enregistrer cette décision et envoyer l’e-mail au candidat ?">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="decider">
      <fieldset>
        <legend>Décision après examen du bulletin</legend>
        <div class="choices">
          <label class="choice choice-ok"><input type="radio" name="statut" value="retenu" <?= $d['statut'] === 'retenu' ? 'checked' : '' ?>> Retenu</label>
          <label class="choice choice-no"><input type="radio" name="statut" value="non_retenu" <?= $d['statut'] === 'non_retenu' ? 'checked' : '' ?>> Non retenu</label>
        </div>
        <div class="field"><label for="motif">Message complémentaire pour le candidat (facultatif)</label>
          <textarea id="motif" name="motif" rows="4" maxlength="1500"><?= e($d['motif'] ?? '') ?></textarea>
          <p class="hint">Ce texte sera ajouté dans l’e-mail : pièces à apporter, date de rentrée, motif du refus…</p></div>
        <button class="btn btn-primary" type="submit"><?= $d['statut'] === 'en_attente' ? 'Enregistrer et notifier le candidat' : 'Modifier et notifier à nouveau' ?></button>
      </fieldset>
    </form>

    <?php if ($d['statut'] !== 'en_attente'): ?>
      <p class="muted">
        <?php if ($d['notifie_le']): ?>
          Dernier e-mail : <?= e(date('d/m/Y H:i', strtotime($d['notifie_le']))) ?> — <?= $d['notif_ok'] ? 'envoyé' : '<span class="txt-no">échec d’envoi</span>' ?>.
        <?php endif; ?>
      </p>
      <form method="post" data-confirm="Renvoyer l’e-mail de décision à <?= e($d['email']) ?> ?">
        <?= csrf_field() ?><input type="hidden" name="action" value="renvoyer">
        <button class="btn btn-ghost" type="submit">Renvoyer l’e-mail</button>
      </form>
    <?php endif; ?>
  </div>

  <div class="viewer">
    <div class="viewer-head">
      <strong>Bulletin du dernier trimestre</strong>
      <a href="bulletin.php?id=<?= (int)$d['id'] ?>" target="_blank" rel="noopener">Ouvrir dans un nouvel onglet</a>
    </div>
    <iframe title="Bulletin de <?= e($d['prenom'] . ' ' . $d['nom']) ?>" src="bulletin.php?id=<?= (int)$d['id'] ?>"></iframe>
  </div>
</div>
<?php page_footer('../'); ?>
