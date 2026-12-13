<?php

require_once __DIR__ . '/functions.php';

$erros = [];
$errosPorCampo = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $formId = 'contact';
    if (!hasOnlyExpectedPostFields($formId)) {
        $erros[] = 'Os dados enviados são inválidos. Recarregue a página e tente novamente.';
        redirectWithStatus('error', $erros);
    }

    $csrfToken = getPostString('csrf_token');
    $name = normalizeSingleLineText(getPostString('name'));
    $emailAddress = getPostString('email');
    $phone = getPostString('phone');
    $subjectCode = getPostString('subject');
    $subjectOther = normalizeSingleLineText(getPostString('subjectOther'));
    $message = getPostString('message');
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
    $rateLimit = checkRateLimit('contact_form', getClientIpAddress());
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

        // Validação adicional: nome deve ter pelo menos 2 caracteres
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

    $telefoneFormatado = '';
    $phoneLimit = getFormFieldMaxLength($formId, 'phone');
    if (trim($phone) === '') {
        $errosPorCampo["phone"] = t('validation.required');
    } elseif (getCountedTextLength($phone) > $phoneLimit || !validatePhone($phone)) {
        $errosPorCampo["phone"] = t('validation.phone');
    } else {
        $telefoneFormatado = sanitizeForEmail($phone);
    }

    // Validação e sanitização do assunto
    $subjectLabels = [
        'project_questions' => t('contact.form.subjectOptions.duvidasProjetos'),
        'consulting' => t('contact.form.subjectOptions.consultoria'),
        'partnerships' => t('contact.form.subjectOptions.parcerias'),
        'information' => t('contact.form.subjectOptions.informacoes'),
        'other' => t('contact.form.subjectOptions.outros')
    ];
    $subjectLabel = getAllowedOptionLabel($subjectCode, $subjectLabels);
    $subjectOtherLimit = getFormFieldMaxLength($formId, 'subjectOther');
    if ($subjectCode !== 'other' && getCountedTextLength($subjectOther) > $subjectOtherLimit) {
        $errosPorCampo["subjectOther"] = t('validation.maxLength', ['max' => $subjectOtherLimit]);
    }
    if ($subjectLabel === null) {
        $errosPorCampo["subject"] = "Por favor, selecione o assunto.";
    } else {
        $assunto = sanitizeForEmail($subjectLabel);

        // Se "Outros" foi selecionado, valida o campo subjectOther
        if ($subjectCode === 'other') {
            if (trim($subjectOther) === '') {
                $errosPorCampo["subjectOther"] = "Por favor, descreva o assunto.";
            } else {
                $assuntoOther = sanitizeForEmail($subjectOther);
                if (getCountedTextLength(trim($subjectOther)) < 3) {
                    $errosPorCampo["subjectOther"] = "O assunto deve ter pelo menos 3 caracteres.";
                } elseif (getCountedTextLength($subjectOther) > $subjectOtherLimit) {
                    $errosPorCampo["subjectOther"] = t('validation.maxLength', ['max' => $subjectOtherLimit]);
                } else {
                    // Usa o valor de subjectOther como assunto final
                    $assunto = $assuntoOther;
                }
            }
        }
    }

    // Validação e sanitização da mensagem
    $messageLimit = getFormFieldMaxLength($formId, 'message');
    $trimmedMessageLength = getCountedTextLength(trim($message), true);
    if ($trimmedMessageLength === 0) {
        $errosPorCampo["message"] = "Por favor, escreva a mensagem.";
    } else {
        $mensagem = formatMultilineTextForEmail($message);

        // Validação adicional: mensagem deve ter pelo menos 10 caracteres
        if ($trimmedMessageLength < 10) {
            $errosPorCampo["message"] = "A mensagem deve ter pelo menos 10 caracteres.";
        } elseif (getCountedTextLength($message, true) > $messageLimit ||
            !isMultilineTextWithinTechnicalLimits($formId, 'message', $message)) {
            $errosPorCampo["message"] = t('validation.maxLength', ['max' => $messageLimit]);
        }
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
    $email_subject = "Formulário de Contato preenchido";

    $mensagem_email = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Novo contato</title>
    </head>
    <body style='margin: 0; padding: 0; font-family: Arial, Helvetica, sans-serif; background-color: #f5f5f5;'>
        <table role='presentation' cellspacing='0' cellpadding='0' border='0' width='100%' style='background-color: #f5f5f5; padding: 20px 0;'>
            <tr>
                <td align='center'>
                    <table role='presentation' cellspacing='0' cellpadding='0' border='0' width='600' style='background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);'>
                        <!-- Header Image -->
                        <tr>
                            <td align='center' style='padding: 20px 0;'>
                                <img src='https://i.ibb.co/dmx7wnv/formulario-De-Contato.png' alt='Formulário de Contato' style='max-width: 100%; height: auto; display: block;'>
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
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>e-mail:</strong> <span style='color: #3c3c3b;'>$email</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>telefone:</strong> <span style='color: #3c3c3b;'>" . (!empty($telefoneFormatado) ? $telefoneFormatado : 'Não informado') . "</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>assunto:</strong> <span style='color: #3c3c3b;'>$assunto</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0;'>
                                            <p style='margin: 0 0 10px 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>mensagem:</strong></p>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b; line-height: 1.6;'>$mensagem</p>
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
    // Se não for POST, redireciona para a página de contato
    $erros[] = 'Método de requisição inválido.';
    redirectWithStatus('error', $erros);
}
