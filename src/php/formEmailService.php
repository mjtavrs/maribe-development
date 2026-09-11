<?php

function getSubmittedFormLanguage()
{
    $language = getPostString('lang');
    return in_array($language, SUPPORTED_LANGUAGES, true) ? $language : DEFAULT_LANGUAGE;
}

function normalizeMailDisplayName($name)
{
    $singleLineName = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', trim(stripslashes((string)$name)));
    if (!is_string($singleLineName)) {
        return '';
    }

    $normalizedName = preg_replace('/\s+/u', ' ', $singleLineName);
    return is_string($normalizedName) ? $normalizedName : '';
}

function deliverFormEmails($notification, $visitorName, $visitorEmail, $language, $sender = null)
{
    $send = $sender ?: 'sendMailMessage';
    if (!is_callable($send)) {
        error_log('Maribe mail delivery skipped because the sender is unavailable.');
        return ['internalSent' => false, 'confirmationSent' => false];
    }

    $config = getMailConfig();
    $visitorDisplayName = normalizeMailDisplayName($visitorName);
    $internalMessage = [
        'to' => $config['internalRecipient'],
        'subject' => (string)($notification['subject'] ?? ''),
        'html' => (string)($notification['html'] ?? ''),
        'text' => (string)($notification['text'] ?? convertEmailHtmlToText($notification['html'] ?? '')),
        'replyTo' => $visitorEmail,
        'replyToName' => $visitorDisplayName
    ];

    $internalSent = (bool)call_user_func($send, $internalMessage);
    if (!$internalSent) {
        return ['internalSent' => false, 'confirmationSent' => false];
    }

    $automaticReply = buildAutomaticReplyEmail($visitorName, $language);
    $confirmationSent = (bool)call_user_func($send, [
        'to' => $visitorEmail,
        'subject' => $automaticReply['subject'],
        'html' => $automaticReply['html'],
        'text' => $automaticReply['text'],
        'replyTo' => $config['replyTo'],
        'replyToName' => $config['fromName']
    ]);

    if (!$confirmationSent) {
        error_log('Maribe automatic confirmation delivery failed after the internal notification succeeded.');
    }

    return ['internalSent' => true, 'confirmationSent' => $confirmationSent];
}
