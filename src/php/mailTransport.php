<?php

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/lib/phpmailer/Exception.php';
require_once __DIR__ . '/lib/phpmailer/PHPMailer.php';
require_once __DIR__ . '/lib/phpmailer/SMTP.php';

function sendMailMessage($message)
{
    $config = getMailConfig();
    $recipient = trim((string)($message['to'] ?? ''));
    $replyTo = trim((string)($message['replyTo'] ?? ''));

    if (!isMailConfigValid($config) ||
        filter_var($recipient, FILTER_VALIDATE_EMAIL) === false ||
        ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL) === false)) {
        error_log('Maribe mail delivery skipped because its configuration or recipient is invalid.');
        return false;
    }

    try {
        $mailer = new PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = $config['host'];
        $mailer->Port = $config['port'];
        $mailer->SMTPAuth = true;
        $mailer->Username = $config['username'];
        $mailer->Password = $config['password'];
        $mailer->SMTPSecure = $config['encryption'] === 'tls'
            ? PHPMailer::ENCRYPTION_STARTTLS
            : PHPMailer::ENCRYPTION_SMTPS;
        $mailer->Timeout = $config['timeout'];
        $mailer->Timelimit = $config['timeout'];
        $mailer->SMTPOptions = [
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false
            ]
        ];
        $mailer->CharSet = PHPMailer::CHARSET_UTF8;
        $mailer->Encoding = PHPMailer::ENCODING_BASE64;
        $mailer->XMailer = '';
        $mailer->setFrom($config['username'], $config['fromName']);
        $mailer->Sender = $config['username'];
        $mailer->addAddress($recipient);

        if ($replyTo !== '') {
            $mailer->addReplyTo($replyTo, (string)($message['replyToName'] ?? ''));
        }

        $mailer->isHTML(true);
        $mailer->Subject = (string)($message['subject'] ?? '');
        $mailer->Body = (string)($message['html'] ?? '');
        $mailer->AltBody = (string)($message['text'] ?? '');

        return $mailer->send();
    } catch (PHPMailerException $exception) {
        error_log('Maribe SMTP delivery failed.');
        return false;
    } catch (Throwable $exception) {
        error_log('Maribe mail delivery failed unexpectedly.');
        return false;
    }
}
