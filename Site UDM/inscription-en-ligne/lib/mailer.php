<?php
/**
 * Envoi d'e-mails : SMTP natif (sans dépendance) ou fonction mail().
 */

function mail_clean(string $s): string { return trim(str_replace(["\r", "\n"], ' ', $s)); }

function mail_build(string $to, string $toName, string $subject, string $html, string $text): array {
    $m = cfg()['mail'];
    $from = mail_clean($m['from_email']);
    $fromName = mail_clean($m['from_name']);
    $boundary = 'b' . bin2hex(random_bytes(12));
    $enc = fn(string $s) => '=?UTF-8?B?' . base64_encode($s) . '?=';

    $headers  = 'From: ' . $enc($fromName) . " <$from>\r\n";
    $headers .= 'To: ' . $enc(mail_clean($toName)) . ' <' . mail_clean($to) . ">\r\n";
    $headers .= 'Subject: ' . $enc(mail_clean($subject)) . "\r\n";
    $headers .= 'Date: ' . date('r') . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: multipart/alternative; boundary=\"$boundary\"";

    $body  = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
    $body .= chunk_split(base64_encode($text));
    $body .= "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
    $body .= chunk_split(base64_encode($html));
    $body .= "--$boundary--\r\n";
    return [$headers, $body, $from];
}

function smtp_read($fp): string {
    $data = '';
    while (($line = fgets($fp, 515)) !== false) {
        $data .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') break;
    }
    return $data;
}
function smtp_cmd($fp, string $cmd, array $ok): bool {
    fwrite($fp, $cmd . "\r\n");
    return in_array((int)substr(smtp_read($fp), 0, 3), $ok, true);
}

function send_mail(string $to, string $toName, string $subject, string $html, string $text): bool {
    $m = cfg()['mail'];
    [$headers, $body, $from] = mail_build($to, $toName, $subject, $html, $text);

    if (($m['mode'] ?? 'mail') !== 'smtp') {
        $h = preg_replace('/^(To|Subject): .*\r\n/m', '', $headers . "\r\n");
        return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, trim($h));
    }

    $secure = $m['smtp_secure'] ?? '';
    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $m['smtp_host'] . ':' . (int)$m['smtp_port'];
    $fp = @stream_socket_client($remote, $errno, $errstr, 15);
    if (!$fp) { error_log("SMTP: connexion impossible ($errstr)"); return false; }
    stream_set_timeout($fp, 15);

    try {
        if ((int)substr(smtp_read($fp), 0, 3) !== 220) throw new RuntimeException('Accueil SMTP invalide');
        $host = $_SERVER['SERVER_NAME'] ?? 'localhost';
        if (!smtp_cmd($fp, "EHLO $host", [250])) throw new RuntimeException('EHLO refusé');
        if ($secure === 'tls') {
            if (!smtp_cmd($fp, 'STARTTLS', [220])) throw new RuntimeException('STARTTLS refusé');
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('TLS impossible');
            if (!smtp_cmd($fp, "EHLO $host", [250])) throw new RuntimeException('EHLO (TLS) refusé');
        }
        if (!empty($m['smtp_user'])) {
            if (!smtp_cmd($fp, 'AUTH LOGIN', [334])) throw new RuntimeException('AUTH refusé');
            if (!smtp_cmd($fp, base64_encode($m['smtp_user']), [334])) throw new RuntimeException('Identifiant refusé');
            if (!smtp_cmd($fp, base64_encode($m['smtp_pass']), [235])) throw new RuntimeException('Mot de passe SMTP refusé');
        }
        if (!smtp_cmd($fp, "MAIL FROM:<$from>", [250])) throw new RuntimeException('MAIL FROM refusé');
        if (!smtp_cmd($fp, 'RCPT TO:<' . mail_clean($to) . '>', [250, 251])) throw new RuntimeException('Destinataire refusé');
        if (!smtp_cmd($fp, 'DATA', [354])) throw new RuntimeException('DATA refusé');
        fwrite($fp, $headers . "\r\n\r\n" . $body . "\r\n.\r\n");
        if ((int)substr(smtp_read($fp), 0, 3) !== 250) throw new RuntimeException('Message refusé');
        smtp_cmd($fp, 'QUIT', [221]);
        fclose($fp);
        return true;
    } catch (Throwable $ex) {
        error_log('SMTP: ' . $ex->getMessage());
        @fclose($fp);
        return false;
    }
}

/* ---------- Modèles de messages ---------- */

function mail_wrap(string $titre, string $contenuHtml): string {
    $c = cfg();
    return '<div style="font-family:Arial,Helvetica,sans-serif;background:#f6f7fb;padding:24px">'
        . '<div style="max-width:560px;margin:auto;background:#fff;border-radius:8px;overflow:hidden;border:1px solid #d8dce8">'
        . '<div style="background:#12307a;color:#fff;padding:18px 24px;font-size:18px;font-weight:bold">' . e($c['etablissement']) . '</div>'
        . '<div style="padding:24px;color:#1a2133;line-height:1.55;font-size:15px"><h2 style="margin:0 0 14px;font-size:20px">' . e($titre) . '</h2>'
        . $contenuHtml . '</div>'
        . '<div style="padding:14px 24px;background:#f6f7fb;color:#5b6479;font-size:12px">' . e($c['contact_email']) . ' · ' . e($c['contact_tel']) . '</div>'
        . '</div></div>';
}

function mail_reception(array $d): bool {
    $c = cfg();
    $titre = 'Nous avons bien reçu votre dossier';
    $html = mail_wrap($titre,
        '<p>Bonjour ' . e($d['prenom']) . ' ' . e($d['nom']) . ',</p>'
        . '<p>Votre demande d’inscription en <strong>' . e($d['classe_demandee']) . '</strong> a bien été enregistrée.</p>'
        . '<p>Numéro de dossier : <strong>' . e($d['reference']) . '</strong></p>'
        . '<p>Notre équipe va examiner votre bulletin du dernier trimestre. Vous recevrez la décision à cette même adresse e-mail.</p>');
    $text = "Bonjour {$d['prenom']} {$d['nom']},\n\nVotre demande d'inscription en {$d['classe_demandee']} est enregistrée.\nNuméro de dossier : {$d['reference']}\n\nVous recevrez la décision à cette adresse e-mail après examen de votre bulletin.\n\n{$c['etablissement']}";
    return send_mail($d['email'], $d['prenom'] . ' ' . $d['nom'], 'Dossier ' . $d['reference'] . ' reçu', $html, $text);
}

function mail_decision(array $d): bool {
    $c = cfg();
    $retenu = $d['statut'] === 'retenu';
    $motif  = trim((string)($d['motif'] ?? ''));

    if ($retenu) {
        $titre = 'Félicitations, votre candidature est retenue';
        $corps = '<p>Bonjour ' . e($d['prenom']) . ' ' . e($d['nom']) . ',</p>'
            . '<p>Après examen de votre bulletin, nous avons le plaisir de vous informer que votre candidature en <strong>'
            . e($d['classe_demandee']) . '</strong> est <strong style="color:#1f7a4d">retenue</strong>.</p>'
            . ($motif !== '' ? '<p style="background:#f6f7fb;padding:12px;border-radius:6px">' . nl2br(e($motif)) . '</p>' : '')
            . '<p>Merci de vous présenter à l’établissement avec votre numéro de dossier <strong>' . e($d['reference'])
            . '</strong> pour finaliser votre inscription.</p>';
        $text = "Bonjour {$d['prenom']} {$d['nom']},\n\nVotre candidature en {$d['classe_demandee']} est RETENUE.\n"
            . ($motif !== '' ? "\n$motif\n" : '')
            . "\nPrésentez-vous à l'établissement avec votre numéro de dossier {$d['reference']} pour finaliser l'inscription.\n\n{$c['etablissement']}";
        $sujet = 'Candidature retenue — dossier ' . $d['reference'];
    } else {
        $titre = 'Réponse à votre demande d’inscription';
        $corps = '<p>Bonjour ' . e($d['prenom']) . ' ' . e($d['nom']) . ',</p>'
            . '<p>Après examen de votre bulletin, nous sommes au regret de vous informer que votre candidature en <strong>'
            . e($d['classe_demandee']) . '</strong> n’a <strong style="color:#b3261e">pas été retenue</strong>.</p>'
            . ($motif !== '' ? '<p style="background:#f6f7fb;padding:12px;border-radius:6px">' . nl2br(e($motif)) . '</p>' : '')
            . '<p>Nous vous remercions de l’intérêt porté à notre établissement et vous souhaitons une bonne continuation.</p>';
        $text = "Bonjour {$d['prenom']} {$d['nom']},\n\nAprès examen de votre bulletin, votre candidature en {$d['classe_demandee']} n'a pas été retenue.\n"
            . ($motif !== '' ? "\n$motif\n" : '')
            . "\nNous vous remercions de l'intérêt porté à notre établissement.\n\n{$c['etablissement']}";
        $sujet = 'Réponse à votre candidature — dossier ' . $d['reference'];
    }
    return send_mail($d['email'], $d['prenom'] . ' ' . $d['nom'], $sujet, mail_wrap($titre, $corps), $text);
}
