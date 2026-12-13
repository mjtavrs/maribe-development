<?php

putenv('MARIBE_CONFIG_PATH=' . __DIR__ . '/missing-config.php');
putenv('MAIL_SMTP_USERNAME=no-reply@maribe.arq.br');
putenv('MAIL_SMTP_PASSWORD=test-only-password');
putenv('MAIL_INTERNAL_RECIPIENT=maribe.arquitetura@gmail.com');
putenv('MAIL_REPLY_TO=contato@maribe.arq.br');
ini_set('log_errors', '0');
ini_set('error_log', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null');

require_once dirname(__DIR__, 2) . '/src/php/functions.php';

function assertSameValue($expected, $actual, $message)
{
    if ($expected !== $actual) {
        throw new RuntimeException(
            $message . "\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true)
        );
    }
}

function assertTrueValue($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

assertSameValue('6.12.0', PHPMailer\PHPMailer\PHPMailer::VERSION, 'The reviewed PHPMailer version must remain explicit.');
assertSameValue('Marcos', getFirstNameForGreeting('MARCOS JOSE TAVARES DE SOUZA'), 'Uppercase names must be normalized.');
assertSameValue('Nathalia', getFirstNameForGreeting('  nathalia   ribeiro  '), 'Whitespace must be normalized.');
assertSameValue('João', getFirstNameForGreeting('JOÃO PEDRO'), 'Accented names must be normalized.');
assertSameValue('Álvaro', getFirstNameForGreeting('ÁLVARO'), 'An accented initial must be preserved.');
assertSameValue('', getFirstNameForGreeting('<script>alert(1)</script>'), 'Unsafe greeting names must use the fallback.');
assertSameValue('Makai, Muro Alto', normalizeAddressText("  Makai ,   Muro Alto\r\n"), 'Address spacing must be normalized.');
assertSameValue('Marilia Theodoro da Silva', normalizeSingleLineText('  Marilia   Theodoro  da Silva  '), 'Single-line text must collapse extra whitespace.');
assertSameValue('11/04/1983', formatIsoDateForDisplay('1983-04-11'), 'ISO dates must be displayed in Brazilian format.');
assertSameValue('', formatIsoDateForDisplay('1983-02-30'), 'Invalid dates must not be formatted.');

$mapsLink = buildGoogleMapsAddressLink('Makai , Muro Alto');
assertTrueValue(strpos($mapsLink, 'https://www.google.com/maps/search/?api=1&amp;query=Makai%2C%20Muro%20Alto') !== false, 'The Maps URL must contain an encoded normalized address.');
assertTrueValue(strpos($mapsLink, '>Makai, Muro Alto</a>') !== false, 'The Maps link label must use the normalized address.');

$unsafeMapsLink = buildGoogleMapsAddressLink("<script>alert('x')</script>, Recife");
assertTrueValue(strpos($unsafeMapsLink, '<script>') === false, 'Address HTML must be escaped.');
assertTrueValue(strpos($unsafeMapsLink, '%3Cscript%3E') !== false, 'The Maps query must URL-encode unsafe characters.');

foreach (['pt', 'en', 'es'] as $language) {
    $email = buildAutomaticReplyEmail('MARCOS JOSE TAVARES DE SOUZA', $language);
    assertTrueValue($email['subject'] !== '', "The {$language} subject must exist.");
    assertTrueValue(strpos($email['html'], 'Marcos') !== false, "The {$language} HTML must use the first name.");
    assertTrueValue(strpos($email['html'], 'JOSE') === false, "The {$language} HTML must not use the full name.");
    assertTrueValue(strpos($email['html'], 'maribe_horizontal.png') !== false, "The {$language} HTML must include the logo.");
    assertTrueValue($email['text'] !== '', "The {$language} plain-text alternative must exist.");
}

$portugueseEmail = buildAutomaticReplyEmail('Marcos Tavares', 'pt');
assertSameValue('Recebemos sua mensagem', $portugueseEmail['subject'], 'The Portuguese subject must remain concise.');
assertTrueValue(strpos($portugueseEmail['html'], 'É um prazer receber sua mensagem.') !== false, 'The Portuguese copy must include the approved welcome.');
assertTrueValue(strpos($portugueseEmail['html'], 'Faremos o possível para responder sua mensagem o mais breve possível.') !== false, 'The Portuguese copy must include the approved next step.');
assertTrueValue(strpos($portugueseEmail['html'], 'pelo e-mail informado') === false, 'The confusing Portuguese copy must remain removed.');
assertTrueValue(strpos($portugueseEmail['html'], 'sua mensagem chegou') === false, 'The removed visual title must not be rendered.');
assertTrueValue(strpos($portugueseEmail['html'], 'basta responder') === false, 'The automatic notice must not invite replies.');
assertTrueValue(strpos($portugueseEmail['html'], 'Nathalia') === false, 'The automatic reply must not name Nathalia.');
assertTrueValue(strpos($portugueseEmail['html'], '<strong') === false, 'The message must not contain bold highlights.');
assertTrueValue(strpos($portugueseEmail['html'], '#c56e51') === false, 'The message must not contain orange text.');
assertTrueValue(strpos($portugueseEmail['html'], '#9da882') === false, 'The footer must not use the previous green tone.');
assertTrueValue(strpos($portugueseEmail['html'], '#6f6f6d') !== false, 'The footer notice must use neutral gray.');
assertSameValue('We received your message', buildAutomaticReplyEmail('Marcos Tavares', 'en')['subject'], 'The English subject must remain concise.');
assertSameValue('Recibimos tu mensaje', buildAutomaticReplyEmail('Marcos Tavares', 'es')['subject'], 'The Spanish subject must remain concise.');

$sentMessages = [];
$successfulSender = function ($message) use (&$sentMessages) {
    $sentMessages[] = $message;
    return true;
};
$result = deliverFormEmails(
    ['subject' => 'Internal notification', 'html' => '<p>Message</p>'],
    'Marcos Tavares',
    'marcos@example.com',
    'pt',
    $successfulSender
);

assertSameValue(['internalSent' => true, 'confirmationSent' => true], $result, 'Both messages must report success.');
assertSameValue(2, count($sentMessages), 'The internal notification must be sent before the confirmation.');
assertSameValue('maribe.arquitetura@gmail.com', $sentMessages[0]['to'], 'The internal recipient must come from configuration.');
assertSameValue('marcos@example.com', $sentMessages[0]['replyTo'], 'The internal Reply-To must be the visitor.');
assertSameValue('Marcos Tavares', $sentMessages[0]['replyToName'], 'The internal Reply-To name must be preserved.');
assertSameValue('marcos@example.com', $sentMessages[1]['to'], 'The confirmation must be addressed to the visitor.');
assertSameValue('contato@maribe.arq.br', $sentMessages[1]['replyTo'], 'The confirmation Reply-To must be the Maribe contact address.');
assertSameValue('Marcos Bcc: test', normalizeMailDisplayName("Marcos\r\nBcc: test"), 'Control characters must not reach email headers.');

$failedCalls = 0;
$failedInternalSender = function () use (&$failedCalls) {
    $failedCalls++;
    return false;
};
$result = deliverFormEmails(
    ['subject' => 'Internal notification', 'html' => '<p>Message</p>'],
    'Marcos Tavares',
    'marcos@example.com',
    'pt',
    $failedInternalSender
);
assertSameValue(['internalSent' => false, 'confirmationSent' => false], $result, 'A failed internal notification must stop the confirmation.');
assertSameValue(1, $failedCalls, 'No confirmation may be attempted after an internal failure.');

$attempt = 0;
$failedConfirmationSender = function () use (&$attempt) {
    $attempt++;
    return $attempt === 1;
};
$result = deliverFormEmails(
    ['subject' => 'Internal notification', 'html' => '<p>Message</p>'],
    'Marcos Tavares',
    'marcos@example.com',
    'pt',
    $failedConfirmationSender
);
assertSameValue(['internalSent' => true, 'confirmationSent' => false], $result, 'A confirmation failure must not hide a successful form delivery.');

$root = dirname(__DIR__, 2);
foreach (['contato.php', 'orcamento.php', 'contrato.php', 'proposta.php'] as $formPage) {
    $source = file_get_contents($root . '/' . $formPage);
    assertTrueValue(
        preg_match('/<input\b[^\n]*type=["\']email["\'][\s\S]{0,500}?\brequired\b/i', $source) === 1,
        "{$formPage} must have a required email input."
    );
}

$rules = getFormValidationRules();
foreach (['contact', 'budget', 'contract', 'proposal'] as $formId) {
    assertSameValue(254, $rules[$formId]['fields']['email'] ?? null, "{$formId} must validate email length.");
    assertTrueValue(in_array('email', $rules[$formId]['allowedPostFields'], true), "{$formId} must allow the email field.");
}

$phpSource = file_get_contents($root . '/src/php/functions.php');
assertTrueValue(strpos($phpSource, 'function sendEmail') === false, 'The legacy mail() helper must remain removed.');

$formHandlerPaths = [
    'contact' => '/src/php/contactForm.php',
    'budget' => '/src/php/budgetForm.php',
    'contract' => '/src/php/contractForm.php',
    'proposal' => '/src/php/finalBudgetForm.php'
];
foreach ($formHandlerPaths as $formName => $formHandlerPath) {
    $formHandlerSource = file_get_contents($root . $formHandlerPath);
    assertTrueValue(
        strpos($formHandlerSource, '$name = normalizeSingleLineText(getPostString(\'name\'));') !== false,
        "The {$formName} form must normalize names."
    );
}

$contactSource = file_get_contents($root . '/src/php/contactForm.php');
assertTrueValue(
    strpos($contactSource, '$subjectOther = normalizeSingleLineText(getPostString(\'subjectOther\'));') !== false,
    'The custom contact subject must be normalized.'
);

$contractSource = file_get_contents($root . '/src/php/contractForm.php');
assertSameValue(2, substr_count($contractSource, 'buildGoogleMapsAddressLink('), 'Both contract addresses must receive explicit Maps links.');
assertTrueValue(strpos($contractSource, 'formatIsoDateForDisplay($birthDate)') !== false, 'The contract birth date must use the display formatter.');

$proposalSource = file_get_contents($root . '/src/php/finalBudgetForm.php');
assertSameValue(1, substr_count($proposalSource, 'buildGoogleMapsAddressLink('), 'The proposal address must receive an explicit Maps link.');
$proposalNormalizations = [
    '$address = normalizeAddressText(getPostString(\'address\'));',
    '$budgetPriority = normalizeSingleLineText(getPostString(\'maisImportanteNoOrcamento\'));',
    '$projectScope = normalizeSingleLineText(getPostString(\'apartamentoCompletoOuAlgunsAmbientes\'));',
    '$residents = normalizeSingleLineText(getPostString(\'quantasPessoasResidemEIdades\'));',
    '$projectArea = trim(getPostString(\'tamanhoEmMetrosQuadrados\'));'
];
foreach ($proposalNormalizations as $proposalNormalization) {
    assertTrueValue(
        strpos($proposalSource, $proposalNormalization) !== false,
        "Missing proposal normalization: {$proposalNormalization}"
    );
}

echo "All form email tests passed.\n";
