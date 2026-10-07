<?php

function getFormValidationRules()
{
    static $rules = [
        'contact' => [
            'fields' => [
                'name' => 100,
                'email' => 254,
                'phone' => 20,
                'subjectOther' => 100,
                'message' => 1500
            ],
            'multiline' => [
                'message' => ['maxBytes' => 12000, 'maxLineBreaks' => 50]
            ],
            'allowedPostFields' => [
                'csrf_token', 'lang', 'website', 'cf-turnstile-response',
                'name', 'email', 'phone', 'subject', 'subjectOther', 'message', 'privacy'
            ]
        ],
        'budget' => [
            'fields' => [
                'name' => 100,
                'email' => 254,
                'phone' => 20,
                'objective' => 2000
            ],
            'multiline' => [
                'objective' => ['maxBytes' => 16000, 'maxLineBreaks' => 60]
            ],
            'allowedPostFields' => [
                'csrf_token', 'lang', 'website', 'cf-turnstile-response',
                'name', 'email', 'phone', 'howYouFoundUs', 'whatAreWeWorkingOn',
                'whenToBeginTheProject', 'objective', 'privacy'
            ]
        ],
        'contract' => [
            'fields' => [
                'name' => 100,
                'email' => 254,
                'cpf' => 14,
                'rg' => 13,
                'projectAddress' => 250,
                'clientAddress' => 250,
                'clientBirthDate' => 10,
                'paymentMethod' => 120
            ],
            'multiline' => [],
            'allowedPostFields' => [
                'csrf_token', 'lang', 'website', 'cf-turnstile-response',
                'name', 'email', 'cpf', 'rg', 'projectAddress', 'clientAddress',
                'clientBirthDate', 'paymentMethod', 'privacy'
            ]
        ],
        'proposal' => [
            'fields' => [
                'name' => 100,
                'email' => 254,
                'address' => 250,
                'maisImportanteNoOrcamento' => 300,
                'apartamentoCompletoOuAlgunsAmbientes' => 200,
                'quantasPessoasResidemEIdades' => 200,
                'tamanhoEmMetrosQuadrados' => 20,
                'duvidasOuInformacoesAAcrescentar' => 1500
            ],
            'multiline' => [
                'duvidasOuInformacoesAAcrescentar' => ['maxBytes' => 12000, 'maxLineBreaks' => 50]
            ],
            'allowedPostFields' => [
                'csrf_token', 'lang', 'website', 'cf-turnstile-response',
                'name', 'email', 'address', 'maisImportanteNoOrcamento', 'imovelTemPlantaOuNao',
                'apartamentoCompletoOuAlgunsAmbientes', 'quantasPessoasResidemEIdades',
                'tamanhoEmMetrosQuadrados', 'haveraDemolicaoOuConstrucaoDeParedes',
                'vaiModificarEletrica', 'vaiModificarGesso',
                'vaiModificarRevestimentoOuBancadas', 'vaiAproveitarEOuModificarAlgumMovel',
                'pensaEmFazerMoveisComMarcenariaOuPlanejados',
                'duvidasOuInformacoesAAcrescentar', 'privacy'
            ]
        ]
    ];

    return $rules;
}

function getFormFieldMaxLength($formId, $fieldName)
{
    $rules = getFormValidationRules();
    return $rules[$formId]['fields'][$fieldName] ?? null;
}

function getPostString($fieldName, $default = '')
{
    if (!isset($_POST[$fieldName]) || !is_string($_POST[$fieldName])) {
        return $default;
    }

    return isValidUtf8($_POST[$fieldName]) ? $_POST[$fieldName] : $default;
}

function hasOnlyExpectedPostFields($formId)
{
    $rules = getFormValidationRules();
    if (!isset($rules[$formId])) {
        return false;
    }

    $allowedFields = $rules[$formId]['allowedPostFields'];
    $totalBytes = 0;

    foreach ($_POST as $fieldName => $fieldValue) {
        if (!is_string($fieldName) ||
            !in_array($fieldName, $allowedFields, true) ||
            !is_string($fieldValue) ||
            !isValidUtf8($fieldValue) ||
            strlen($fieldValue) > 20000) {
            return false;
        }

        $totalBytes += strlen($fieldValue);
        if ($totalBytes > 50000) {
            return false;
        }
    }

    return true;
}

function isValidUtf8($text)
{
    return is_string($text) && preg_match('//u', $text) === 1;
}

function getUnicodeLength($text)
{
    if (!isValidUtf8($text)) {
        return 0;
    }

    if (function_exists('mb_strlen')) {
        return mb_strlen($text, 'UTF-8');
    }

    $matchCount = preg_match_all('/./us', $text, $matches);
    return $matchCount === false ? 0 : $matchCount;
}

function getCountedTextLength($text, $ignoreLineBreaks = false)
{
    if (!isValidUtf8($text)) {
        return 0;
    }

    $countedText = $ignoreLineBreaks
        ? preg_replace('/\r\n|\r|\n|\x{2028}|\x{2029}/u', '', $text)
        : $text;
    return getUnicodeLength($countedText);
}

function normalizeSingleLineText($text)
{
    if (!isValidUtf8($text)) {
        return '';
    }

    $normalizedText = preg_replace('/\s+/u', ' ', stripslashes($text));
    return is_string($normalizedText) ? trim($normalizedText) : '';
}

function normalizeAddressText($address)
{
    $normalizedAddress = normalizeSingleLineText($address);
    $normalizedAddress = preg_replace('/\s*,\s*/u', ', ', $normalizedAddress);

    return is_string($normalizedAddress) ? trim($normalizedAddress) : '';
}

function isMultilineTextWithinTechnicalLimits($formId, $fieldName, $text)
{
    $rules = getFormValidationRules();
    $multilineRule = $rules[$formId]['multiline'][$fieldName] ?? null;
    if ($multilineRule === null || !is_string($text)) {
        return false;
    }

    $normalizedText = normalizeMultilineText($text, false);
    return strlen($text) <= $multilineRule['maxBytes'] &&
        substr_count($normalizedText, "\n") <= $multilineRule['maxLineBreaks'];
}

function normalizeMultilineText($text, $collapseBlankLines = true)
{
    if (!isValidUtf8($text)) {
        return '';
    }

    $normalizedText = preg_replace('/\r\n|\r|\n|\x{2028}|\x{2029}/u', "\n", stripslashes($text));
    $normalizedText = trim($normalizedText);

    if ($collapseBlankLines) {
        $normalizedText = preg_replace("/\n(?:[ \t]*\n){2,}/", "\n\n", $normalizedText);
    }

    return $normalizedText;
}

function formatMultilineTextForEmail($text)
{
    $normalizedText = normalizeMultilineText($text);
    return nl2br(htmlspecialchars($normalizedText, ENT_QUOTES, 'UTF-8'), false);
}

function getAllowedOptionLabel($submittedValue, $optionLabels)
{
    return is_string($submittedValue) && array_key_exists($submittedValue, $optionLabels)
        ? $optionLabels[$submittedValue]
        : null;
}

function parseIsoDate($date)
{
    if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return null;
    }

    $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    $dateErrors = DateTimeImmutable::getLastErrors();
    if ($parsedDate === false ||
        ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)) ||
        $parsedDate->format('Y-m-d') !== $date) {
        return null;
    }

    return $parsedDate;
}

function validateAdultBirthDate($date, $minimumAge = 18)
{
    $birthDate = parseIsoDate($date);
    if ($birthDate === null) {
        return false;
    }

    $today = new DateTimeImmutable('today');
    $oldestAcceptedDate = $today->modify('-120 years');
    $latestAcceptedDate = $today->modify('-' . (int)$minimumAge . ' years');

    return $birthDate >= $oldestAcceptedDate && $birthDate <= $latestAcceptedDate;
}

function formatIsoDateForDisplay($date)
{
    $parsedDate = parseIsoDate($date);

    return $parsedDate === null ? '' : $parsedDate->format('d/m/Y');
}

function validateProjectArea($area, $maximumArea = 100000)
{
    if (!is_string($area) || !preg_match('/^\d+(?:[,.]\d+)?$/', $area)) {
        return false;
    }

    $numericArea = (float)str_replace(',', '.', $area);
    return is_finite($numericArea) && $numericArea > 0 && $numericArea <= $maximumArea;
}
