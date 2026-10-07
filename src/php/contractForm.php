<?php

require_once __DIR__ . '/functions.php';

$erros = [];
$errosPorCampo = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $formId = 'contract';
    if (!hasOnlyExpectedPostFields($formId)) {
        $erros[] = 'Os dados enviados são inválidos. Recarregue a página e tente novamente.';
        redirectWithStatus('error', $erros);
    }

    $csrfToken = getPostString('csrf_token');
    $name = normalizeSingleLineText(getPostString('name'));
    $emailAddress = getPostString('email');
    $cpfValue = getPostString('cpf');
    $rgValue = getPostString('rg');
    $projectAddressValue = normalizeAddressText(getPostString('projectAddress'));
    $clientAddressValue = normalizeAddressText(getPostString('clientAddress'));
    $birthDate = getPostString('clientBirthDate');
    $paymentMethodValue = normalizeSingleLineText(getPostString('paymentMethod'));
    $privacyConsent = getPostString('privacy');

    // Validação CSRF
    if ($csrfToken === '' || !validateCSRFToken($csrfToken)) {
        $erros[] = 'Token de segurança inválido. Por favor, recarregue a página e tente novamente.';
        redirectWithStatus('error', $erros);
    }

    // Honeypot anti-bot
    if (!validateHoneypot('website')) {
        $erros[] = 'Não foi possível processar sua solicitação.';
        redirectWithStatus('error', $erros);
    }

    // Validação Cloudflare Turnstile
    if (isTurnstileEnabled()) {
        $turnstileToken = getPostString('cf-turnstile-response');
        $clientIp = getClientIpAddress();
        if (!verifyTurnstileToken($turnstileToken, $clientIp)) {
            $erros[] = 'Verificação de segurança falhou. Tente novamente.';
            redirectWithStatus('error', $erros);
        }
    }

    // Rate limit por IP
    $rateLimit = checkRateLimit('contract_form', getClientIpAddress());
    if (!$rateLimit['allowed']) {
        $waitSeconds = (int)$rateLimit['retry_after'];
        $erros[] = "Muitas tentativas em pouco tempo. Aguarde {$waitSeconds} segundos e tente novamente.";
        redirectWithStatus('error', $erros);
    }

    // Validação e sanitização do nome
    $nameLimit = getFormFieldMaxLength($formId, 'name');
    if (trim($name) === '') {
        $errosPorCampo["name"] = "Por favor, digite seu nome.";
    } else {
        $nome = sanitizeForEmail($name);

        if (getCountedTextLength(trim($name)) < 2) {
            $errosPorCampo["name"] = "O nome deve ter pelo menos 2 caracteres.";
        } elseif (getCountedTextLength($name) > $nameLimit) {
            $errosPorCampo["name"] = t('validation.maxLength', ['max' => $nameLimit]);
        }
    }

    // Validação e sanitização do email
    $emailLimit = getFormFieldMaxLength($formId, 'email');
    if (trim($emailAddress) === '') {
        $errosPorCampo["email"] = "Por favor, digite seu e-mail.";
    } elseif (getCountedTextLength($emailAddress) > $emailLimit) {
        $errosPorCampo["email"] = t('validation.maxLength', ['max' => $emailLimit]);
    } elseif (!validateEmail($emailAddress)) {
        $errosPorCampo["email"] = "Formato de e-mail inválido.";
    } else {
        $email = sanitizeInput($emailAddress);
    }

    // Validação e sanitização do CPF
    if (trim($cpfValue) === '') {
        $errosPorCampo["cpf"] = "Por favor, digite seu CPF.";
    } else {
        // Validação completa de CPF
        if (getCountedTextLength($cpfValue) > getFormFieldMaxLength($formId, 'cpf') || !validateCPF($cpfValue)) {
            $errosPorCampo["cpf"] = "CPF inválido. Por favor, verifique os dígitos informados.";
        } else {
            // Remove caracteres não numéricos para armazenar
            $cpf = preg_replace('/\D/', '', $cpfValue);
            // Formata para exibição (XXX.XXX.XXX-XX)
            $cpfFormatado = preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $cpf);
            $cpf = sanitizeForEmail($cpfFormatado);
        }
    }

    // Validação e sanitização do RG
    $rgDigits = preg_replace('/\D/', '', $rgValue);
    if (trim($rgValue) === '') {
        $errosPorCampo["rg"] = "Por favor, digite seu RG.";
    } elseif (getCountedTextLength($rgValue) > getFormFieldMaxLength($formId, 'rg') ||
        strlen($rgDigits) < 7 || strlen($rgDigits) > 9) {
        $errosPorCampo["rg"] = t('validation.rg');
    } else {
        $rg = sanitizeForEmail($rgValue);
    }

    // Validação e sanitização do endereço do projeto
    if (trim($projectAddressValue) === '') {
        $errosPorCampo["projectAddress"] = "Por favor, digite o endereço do projeto.";
    } elseif (getCountedTextLength($projectAddressValue) > getFormFieldMaxLength($formId, 'projectAddress')) {
        $errosPorCampo["projectAddress"] = t('validation.maxLength', ['max' => getFormFieldMaxLength($formId, 'projectAddress')]);
    }

    // Validação e sanitização do endereço do cliente
    if (trim($clientAddressValue) === '') {
        $errosPorCampo["clientAddress"] = "Por favor, digite seu endereço.";
    } elseif (getCountedTextLength($clientAddressValue) > getFormFieldMaxLength($formId, 'clientAddress')) {
        $errosPorCampo["clientAddress"] = t('validation.maxLength', ['max' => getFormFieldMaxLength($formId, 'clientAddress')]);
    }

    // Validação da data de nascimento
    if (trim($birthDate) === '') {
        $errosPorCampo["clientBirthDate"] = "Por favor, insira sua data de nascimento.";
    } else {
        // Validação básica de data (formato YYYY-MM-DD)
        if (!validateAdultBirthDate($birthDate)) {
            $errosPorCampo["clientBirthDate"] = "Formato de data inválido. Use o formato YYYY-MM-DD.";
        } else {
            $clientBirthDate = sanitizeForEmail(formatIsoDateForDisplay($birthDate));
        }
    }

    // Validação da forma de pagamento
    if (trim($paymentMethodValue) === '') {
        $errosPorCampo["paymentMethod"] = "Por favor, informe a forma de pagamento escolhida.";
    } elseif (getCountedTextLength($paymentMethodValue) > getFormFieldMaxLength($formId, 'paymentMethod')) {
        $errosPorCampo["paymentMethod"] = t('validation.maxLength', ['max' => getFormFieldMaxLength($formId, 'paymentMethod')]);
    } else {
        $paymentMethod = sanitizeForEmail($paymentMethodValue);
    }

    if (!hasAcceptedPrivacyPolicy($privacyConsent)) {
        $errosPorCampo["privacy"] = t('validation.privacy');
    }

    // Se houver erros, redireciona de volta ao formulário
    if (!empty($errosPorCampo)) {
        redirectWithStatus('error', $erros, $errosPorCampo);
    }

    // Prepara o email
    $hora_envio = date("d/m/Y \à\s H:i:s");
    $email_subject = "Formulário de Contrato preenchido";

    $projectAddressLink = buildGoogleMapsAddressLink($projectAddressValue);
    $clientAddressLink = buildGoogleMapsAddressLink($clientAddressValue);

    $mensagem_email = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Novo contrato</title>
    </head>
    <body style='margin: 0; padding: 0; font-family: Arial, Helvetica, sans-serif; background-color: #f5f5f5;'>
        <table role='presentation' cellspacing='0' cellpadding='0' border='0' width='100%' style='background-color: #f5f5f5; padding: 20px 0;'>
            <tr>
                <td align='center'>
                    <table role='presentation' cellspacing='0' cellpadding='0' border='0' width='600' style='background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);'>
                        <!-- Header Image -->
                        <tr>
                            <td align='center' style='padding: 20px 0;'>
                                <img src='https://i.ibb.co/MshF9WF/formulario-De-Contrato.png' alt='Formulário de Contrato' style='max-width: 100%; height: auto; display: block;'>
                            </td>
                        </tr>
                        <!-- Content -->
                        <tr>
                            <td style='padding: 0 30px 30px 30px;'>
                                <table role='presentation' cellspacing='0' cellpadding='0' border='0' width='100%'>
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>nome:</strong> <span style='color: #3c3c3b;'>$nome</span></p>
                                        </td>
                                    </tr>
                                    " . (!empty($email) ? "<tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>e-mail:</strong> <span style='color: #3c3c3b;'>$email</span></p>
                                        </td>
                                    </tr>" : "") . "
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>cpf:</strong> <span style='color: #3c3c3b;'>$cpf</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>rg:</strong> <span style='color: #3c3c3b;'>$rg</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>endereço do projeto:</strong> <span style='color: #3c3c3b;'>$projectAddressLink</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>endereço do cliente:</strong> <span style='color: #3c3c3b;'>$clientAddressLink</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>data de nascimento:</strong> <span style='color: #3c3c3b;'>$clientBirthDate</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>forma de pagamento escolhida:</strong> <span style='color: #3c3c3b;'>$paymentMethod</span></p>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                        <!-- Footer -->
                        <tr>
                            <td style='padding: 20px 30px; background-color: #fcfcfa; border-top: 1px solid #e0e0e0; border-radius: 0 0 8px 8px;'>
                                <p style='margin: 0; font-size: 12px; color: #9da882; text-align: center;'>este formulário foi enviado no dia $hora_envio</p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </body>
    </html>
    ";

    $delivery = deliverFormEmails(
        ['subject' => $email_subject, 'html' => $mensagem_email],
        $name,
        trim($emailAddress),
        getSubmittedFormLanguage()
    );

    if ($delivery['internalSent']) {
        redirectWithStatus('success');
    } else {
        $erros[] = 'Erro ao enviar a mensagem. Por favor, tente novamente mais tarde.';
        redirectWithStatus('error', $erros);
    }
} else {
    // Se não for POST, redireciona para a página de contrato
    $erros[] = 'Método de requisição inválido.';
    redirectWithStatus('error', $erros);
}
