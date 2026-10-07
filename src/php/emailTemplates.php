<?php

function escapeEmailValue($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function buildGoogleMapsAddressLink($address)
{
    $normalizedAddress = normalizeAddressText($address);
    if ($normalizedAddress === '') {
        return '';
    }

    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($normalizedAddress);

    return "<a href='" . escapeEmailValue($mapsUrl) . "' target='_blank' rel='noopener noreferrer' style='color: #1155cc; text-decoration: underline;'>" .
        escapeEmailValue($normalizedAddress) .
        '</a>';
}

function getFirstNameForGreeting($fullName)
{
    $normalizedName = preg_replace('/\s+/u', ' ', trim(stripslashes((string)$fullName)));
    if (!is_string($normalizedName) || $normalizedName === '') {
        return '';
    }

    $parts = preg_split('/\s/u', $normalizedName, 2);
    $firstName = $parts[0] ?? '';

    if (strlen($firstName) > 80 || !preg_match("/^[\p{L}\p{M}'’-]+$/u", $firstName)) {
        return '';
    }

    if (function_exists('mb_convert_case')) {
        return mb_convert_case($firstName, MB_CASE_TITLE, 'UTF-8');
    }

    $lowercaseMap = [
        'Á' => 'á', 'À' => 'à', 'Â' => 'â', 'Ã' => 'ã', 'Ä' => 'ä', 'Ç' => 'ç',
        'É' => 'é', 'È' => 'è', 'Ê' => 'ê', 'Ë' => 'ë', 'Í' => 'í', 'Ì' => 'ì',
        'Î' => 'î', 'Ï' => 'ï', 'Ñ' => 'ñ', 'Ó' => 'ó', 'Ò' => 'ò', 'Ô' => 'ô',
        'Õ' => 'õ', 'Ö' => 'ö', 'Ú' => 'ú', 'Ù' => 'ù', 'Û' => 'û', 'Ü' => 'ü'
    ];
    $uppercaseMap = array_flip($lowercaseMap);
    $lowercaseName = strtr(strtolower($firstName), $lowercaseMap);
    $firstCharacter = preg_match('/^./us', $lowercaseName, $match) ? $match[0] : '';

    $uppercaseFirstCharacter = strtr(strtoupper($firstCharacter), $uppercaseMap);

    return $uppercaseFirstCharacter . substr($lowercaseName, strlen($firstCharacter));
}

function buildAutomaticReplyEmail($fullName, $language)
{
    $config = getMailConfig();
    $firstName = getFirstNameForGreeting($fullName);
    $greetingKey = $firstName === '' ? 'email.confirmation.greetingFallback' : 'email.confirmation.greeting';
    $greeting = translateForLanguage($language, $greetingKey, ['firstName' => $firstName]);
    $subject = translateForLanguage($language, 'email.confirmation.subject');
    $preheader = translateForLanguage($language, 'email.confirmation.preheader');
    $firstParagraph = translateForLanguage($language, 'email.confirmation.body.0');
    $secondParagraph = translateForLanguage($language, 'email.confirmation.body.1');
    $closing = translateForLanguage($language, 'email.confirmation.closing');
    $signature = translateForLanguage($language, 'email.confirmation.signature');
    $footer = translateForLanguage($language, 'email.confirmation.footer');
    $logoUrl = escapeEmailValue($config['logoUrl']);

    $html = "<!DOCTYPE html>
<html lang='" . escapeEmailValue($language) . "'>
<head>
<meta charset='UTF-8'>
<meta name='viewport' content='width=device-width, initial-scale=1.0'>
<title>" . escapeEmailValue($subject) . "</title>
<style>
@media screen and (max-width: 480px) {
    .email-shell { padding: 16px 8px !important; }
    .email-header { padding: 24px 20px !important; }
    .email-logo { width: 240px !important; }
    .email-body { padding: 26px 22px !important; }
    .email-footer { padding: 18px 22px !important; }
}
</style>
</head>
<body style='margin: 0; padding: 0; background-color: #f5f5f5; font-family: Arial, Helvetica, sans-serif; color: #3c3c3b;'>
<div style='display: none; max-height: 0; overflow: hidden; opacity: 0;'>" . escapeEmailValue($preheader) . "</div>
<table role='presentation' cellspacing='0' cellpadding='0' border='0' width='100%' style='width: 100%; background-color: #f5f5f5;'>
<tr><td class='email-shell' align='center' style='padding: 24px 12px;'>
<table role='presentation' cellspacing='0' cellpadding='0' border='0' width='600' style='width: 100%; max-width: 600px; background-color: #ffffff; border-radius: 10px; overflow: hidden;'>
<tr><td class='email-header' align='center' style='padding: 28px 30px;'>
<img class='email-logo' src='{$logoUrl}' width='280' alt='Maribe Arquitetura' style='display: block; width: 280px; max-width: 100%; height: auto; border: 0;'>
</td></tr>
<tr><td class='email-body' style='padding: 30px; border-top: 1px solid #eeeeec;'>
<p style='margin: 0 0 20px 0; font-size: 17px; line-height: 1.6;'>" . escapeEmailValue($greeting) . "</p>
<p style='margin: 0 0 16px 0; font-size: 15px; line-height: 1.75;'>" . escapeEmailValue($firstParagraph) . "</p>
<p style='margin: 0 0 28px 0; font-size: 15px; line-height: 1.75;'>" . escapeEmailValue($secondParagraph) . "</p>
<p style='margin: 0; font-size: 15px; line-height: 1.7;'>" . escapeEmailValue($closing) . "<br>" . escapeEmailValue($signature) . "</p>
</td></tr>
<tr><td class='email-footer' style='padding: 20px 30px; background-color: #fafafa; border-top: 1px solid #e0e0e0; text-align: center;'>
<p style='margin: 0; color: #6f6f6d; font-size: 12px; line-height: 1.6;'>" . escapeEmailValue($footer) . "</p>
</td></tr></table></td></tr></table></body></html>";

    $text = $greeting . "\n\n" . $firstParagraph . "\n\n" . $secondParagraph . "\n\n" .
        $closing . "\n" . $signature . "\n\n" . $footer;

    return ['subject' => $subject, 'html' => $html, 'text' => $text];
}

function convertEmailHtmlToText($html)
{
    $withLineBreaks = preg_replace('/<(?:br|\/p|\/tr|\/h[1-6])\b[^>]*>/i', "\n", (string)$html);
    $plainText = html_entity_decode(strip_tags($withLineBreaks), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $plainText = preg_replace("/\n[ \t]+/", "\n", $plainText);
    $plainText = preg_replace("/\n{3,}/", "\n\n", $plainText);

    return trim($plainText);
}
