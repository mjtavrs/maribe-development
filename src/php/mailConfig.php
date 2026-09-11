<?php

function getMailConfig()
{
    $port = (int)getEnvValue('MAIL_SMTP_PORT', '465');
    $timeout = (int)getEnvValue('MAIL_SMTP_TIMEOUT_SECONDS', '10');
    $encryption = strtolower(getEnvValue('MAIL_SMTP_ENCRYPTION', 'ssl'));

    if (!in_array($encryption, ['ssl', 'tls'], true)) {
        $encryption = 'ssl';
    }

    return [
        'host' => getEnvValue('MAIL_SMTP_HOST', 'smtp.hostinger.com'),
        'port' => $port > 0 && $port <= 65535 ? $port : 465,
        'encryption' => $encryption,
        'username' => getEnvValue('MAIL_SMTP_USERNAME', ''),
        'password' => getEnvValue('MAIL_SMTP_PASSWORD', ''),
        'fromName' => getEnvValue('MAIL_FROM_NAME', 'Maribe Arquitetura'),
        'internalRecipient' => getEnvValue('MAIL_INTERNAL_RECIPIENT', 'maribe.arquitetura@gmail.com'),
        'replyTo' => getEnvValue('MAIL_REPLY_TO', 'contato@maribe.arq.br'),
        'timeout' => $timeout >= 5 && $timeout <= 30 ? $timeout : 10,
        'logoUrl' => getEnvValue(
            'MAIL_LOGO_URL',
            'https://maribe.arq.br/assets/images/public/maribe_horizontal.png'
        )
    ];
}

function isMailConfigValid($config)
{
    return is_array($config) &&
        !empty($config['host']) &&
        filter_var($config['username'] ?? '', FILTER_VALIDATE_EMAIL) !== false &&
        !empty($config['password']) &&
        filter_var($config['internalRecipient'] ?? '', FILTER_VALIDATE_EMAIL) !== false &&
        filter_var($config['replyTo'] ?? '', FILTER_VALIDATE_EMAIL) !== false;
}
