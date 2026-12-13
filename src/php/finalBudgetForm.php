<?php

require_once __DIR__ . '/functions.php';

$erros = [];
$errosPorCampo = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $formId = 'proposal';
    if (!hasOnlyExpectedPostFields($formId)) {
        $erros[] = 'Os dados enviados são inválidos. Recarregue a página e tente novamente.';
        redirectWithStatus('error', $erros);
    }

    $csrfToken = getPostString('csrf_token');
    $name = normalizeSingleLineText(getPostString('name'));
    $emailAddress = getPostString('email');
    $address = normalizeAddressText(getPostString('address'));
    $budgetPriority = normalizeSingleLineText(getPostString('maisImportanteNoOrcamento'));
    $hasBlueprint = getPostString('imovelTemPlantaOuNao');
    $projectScope = normalizeSingleLineText(getPostString('apartamentoCompletoOuAlgunsAmbientes'));
    $residents = normalizeSingleLineText(getPostString('quantasPessoasResidemEIdades'));
    $projectArea = trim(getPostString('tamanhoEmMetrosQuadrados'));
    $hasDemolition = getPostString('haveraDemolicaoOuConstrucaoDeParedes');
    $changesElectrical = getPostString('vaiModificarEletrica');
    $changesPlaster = getPostString('vaiModificarGesso');
    $changesFinishes = getPostString('vaiModificarRevestimentoOuBancadas');
    $reusesFurniture = getPostString('vaiAproveitarEOuModificarAlgumMovel');
    $plansCarpentry = getPostString('pensaEmFazerMoveisComMarcenariaOuPlanejados');
    $additionalInformation = getPostString('duvidasOuInformacoesAAcrescentar');
    $privacyConsent = getPostString('privacy');
    $yesNoLabels = [
        'yes' => t('proposal.form.yes'),
        'no' => t('proposal.form.no')
    ];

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
    $rateLimit = checkRateLimit('proposal_form', getClientIpAddress());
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

    // Validação e sanitização do endereço
    if (trim($address) === '') {
        $errosPorCampo["address"] = "Por favor, digite seu endereço.";
    } elseif (getCountedTextLength($address) > getFormFieldMaxLength($formId, 'address')) {
        $errosPorCampo["address"] = t('validation.maxLength', ['max' => getFormFieldMaxLength($formId, 'address')]);
    }

    // Validação do que é mais importante no orçamento
    if (trim($budgetPriority) === '') {
        $errosPorCampo["maisImportanteNoOrcamento"] = "Por favor, digite o que é mais importante no orçamento.";
    } elseif (getCountedTextLength($budgetPriority) > getFormFieldMaxLength($formId, 'maisImportanteNoOrcamento')) {
        $errosPorCampo["maisImportanteNoOrcamento"] = t('validation.maxLength', ['max' => getFormFieldMaxLength($formId, 'maisImportanteNoOrcamento')]);
    } else {
        $o_que_e_mais_importante_no_orcamento = sanitizeForEmail($budgetPriority);
    }

    // Validação se o imóvel tem planta
    $hasBlueprintLabel = getAllowedOptionLabel($hasBlueprint, $yesNoLabels);
    if ($hasBlueprintLabel === null) {
        $errosPorCampo["imovelTemPlantaOuNao"] = "Por favor, marque se o projeto possui planta.";
    } else {
        $projeto_tem_planta = sanitizeForEmail($hasBlueprintLabel);
    }

    // Validação se é apartamento completo ou alguns ambientes
    if (trim($projectScope) === '') {
        $errosPorCampo["apartamentoCompletoOuAlgunsAmbientes"] = "Por favor, informe se é o apartamento completo ou alguns ambientes.";
    } elseif (getCountedTextLength($projectScope) > getFormFieldMaxLength($formId, 'apartamentoCompletoOuAlgunsAmbientes')) {
        $errosPorCampo["apartamentoCompletoOuAlgunsAmbientes"] = t('validation.maxLength', ['max' => getFormFieldMaxLength($formId, 'apartamentoCompletoOuAlgunsAmbientes')]);
    } else {
        $apartamento_completo_ou_ambientes = sanitizeForEmail($projectScope);
    }

    // Validação de quantas pessoas residem e idades
    if (trim($residents) === '') {
        $errosPorCampo["quantasPessoasResidemEIdades"] = "Por favor, informe quantas pessoas vivem no apartamento e as idades.";
    } elseif (getCountedTextLength($residents) > getFormFieldMaxLength($formId, 'quantasPessoasResidemEIdades')) {
        $errosPorCampo["quantasPessoasResidemEIdades"] = t('validation.maxLength', ['max' => getFormFieldMaxLength($formId, 'quantasPessoasResidemEIdades')]);
    } else {
        $quantas_pessoas_vivem_no_apartamento = sanitizeForEmail($residents);
    }

    // Validação do tamanho em metros quadrados
    if (trim($projectArea) === '') {
        $errosPorCampo["tamanhoEmMetrosQuadrados"] = "Por favor, informe qual o tamanho do espaço em m².";
    } else {
        $tamanho_projeto = sanitizeForEmail($projectArea);
        // Validação básica: deve ser um número
        if (getCountedTextLength($projectArea) > getFormFieldMaxLength($formId, 'tamanhoEmMetrosQuadrados') ||
            !validateProjectArea($projectArea)) {
            $errosPorCampo["tamanhoEmMetrosQuadrados"] = "O tamanho em m² deve ser um número válido.";
        }
    }

    // Validação de demolição ou construção de paredes
    $hasDemolitionLabel = getAllowedOptionLabel($hasDemolition, $yesNoLabels);
    if ($hasDemolitionLabel === null) {
        $errosPorCampo["haveraDemolicaoOuConstrucaoDeParedes"] = "Por favor, marque se haverá demolição ou construção de paredes.";
    } else {
        $demolicao_ou_construcao_paredes = sanitizeForEmail($hasDemolitionLabel);
    }

    // Validação de modificação elétrica
    $changesElectricalLabel = getAllowedOptionLabel($changesElectrical, $yesNoLabels);
    if ($changesElectricalLabel === null) {
        $errosPorCampo["vaiModificarEletrica"] = "Por favor, marque se haverá modificação de elétrica.";
    } else {
        $modificar_eletrica = sanitizeForEmail($changesElectricalLabel);
    }

    // Validação de modificação de gesso
    $changesPlasterLabel = getAllowedOptionLabel($changesPlaster, $yesNoLabels);
    if ($changesPlasterLabel === null) {
        $errosPorCampo["vaiModificarGesso"] = "Por favor, marque se haverá modificação de gesso.";
    } else {
        $modificar_gesso = sanitizeForEmail($changesPlasterLabel);
    }

    // Validação de modificação de revestimento ou bancada
    $changesFinishesLabel = getAllowedOptionLabel($changesFinishes, $yesNoLabels);
    if ($changesFinishesLabel === null) {
        $errosPorCampo["vaiModificarRevestimentoOuBancadas"] = "Por favor, marque se haverá modificação de revestimento ou bancada.";
    } else {
        $modificar_revestimento_ou_bancada = sanitizeForEmail($changesFinishesLabel);
    }

    // Validação de aproveitar ou modificar móvel existente
    $reusesFurnitureLabel = getAllowedOptionLabel($reusesFurniture, $yesNoLabels);
    if ($reusesFurnitureLabel === null) {
        $errosPorCampo["vaiAproveitarEOuModificarAlgumMovel"] = "Por favor, marque se vai aproveitar ou modificar algum móvel existente.";
    } else {
        $vai_aproveitar_e_ou_modificar_movel_existente = sanitizeForEmail($reusesFurnitureLabel);
    }

    // Validação de móveis com marcenaria ou planejados
    $plansCarpentryLabel = getAllowedOptionLabel($plansCarpentry, $yesNoLabels);
    if ($plansCarpentryLabel === null) {
        $errosPorCampo["pensaEmFazerMoveisComMarcenariaOuPlanejados"] = "Por favor, marque se pensa em fazer móveis com marcenaria ou planejados.";
    } else {
        $pensa_em_fazer_moveis_com_marcenaria_ou_planejados = sanitizeForEmail($plansCarpentryLabel);
    }

    // Dúvidas ou informações adicionais (opcional)
    $outras_duvidas = "Sem outras dúvidas";
    $additionalInformationLimit = getFormFieldMaxLength($formId, 'duvidasOuInformacoesAAcrescentar');
    if (getCountedTextLength(trim($additionalInformation), true) > 0) {
        if (getCountedTextLength($additionalInformation, true) > $additionalInformationLimit ||
            !isMultilineTextWithinTechnicalLimits($formId, 'duvidasOuInformacoesAAcrescentar', $additionalInformation)) {
            $errosPorCampo["duvidasOuInformacoesAAcrescentar"] = t('validation.maxLength', ['max' => $additionalInformationLimit]);
        } else {
            $outras_duvidas = formatMultilineTextForEmail($additionalInformation);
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
    $email_subject = "Formulário de Proposta preenchido";

    $addressLink = buildGoogleMapsAddressLink($address);

    $mensagem_email = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Formulário de Proposta</title>
    </head>
    <body style='margin: 0; padding: 0; font-family: Arial, Helvetica, sans-serif; background-color: #f5f5f5;'>
        <table role='presentation' cellspacing='0' cellpadding='0' border='0' width='100%' style='background-color: #f5f5f5; padding: 20px 0;'>
            <tr>
                <td align='center'>
                    <table role='presentation' cellspacing='0' cellpadding='0' border='0' width='600' style='background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);'>
                        <!-- Header Image -->
                        <tr>
                            <td align='center' style='padding: 20px 0;'>
                                <img src='https://i.ibb.co/yVPy89p/formulario-De-Proposta.png' alt='Formulário de Proposta' style='max-width: 100%; height: auto; display: block;'>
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
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>o que é o mais importante para você nesse processo de orçamento de projeto?</strong> <span style='color: #3c3c3b;'>$o_que_e_mais_importante_no_orcamento</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>endereço:</strong> <span style='color: #3c3c3b;'>$addressLink</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>no caso de projeto de interiores, o imóvel tem planta?</strong> <span style='color: #3c3c3b;'>$projeto_tem_planta</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>apartamento completo? se não, quantos e quais ambientes?</strong> <span style='color: #3c3c3b;'>$apartamento_completo_ou_ambientes</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>quantas pessoas residem no imóvel e quais as idades?</strong> <span style='color: #3c3c3b;'>$quantas_pessoas_vivem_no_apartamento</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>tamanho do projeto (m²):</strong> <span style='color: #3c3c3b;'>$tamanho_projeto</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>vai ter demolição/construção de paredes?</strong> <span style='color: #3c3c3b;'>$demolicao_ou_construcao_paredes</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>vai modificar elétrica?</strong> <span style='color: #3c3c3b;'>$modificar_eletrica</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>vai modificar gesso?</strong> <span style='color: #3c3c3b;'>$modificar_gesso</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>vai modificar revestimento ou bancadas?</strong> <span style='color: #3c3c3b;'>$modificar_revestimento_ou_bancada</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>vai aproveitar e/ou modificar algum móvel já existente?</strong> <span style='color: #3c3c3b;'>$vai_aproveitar_e_ou_modificar_movel_existente</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0; border-bottom: 1px solid #e0e0e0;'>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>pensa em fazer móveis com marcenaria ou planejados?</strong> <span style='color: #3c3c3b;'>$pensa_em_fazer_moveis_com_marcenaria_ou_planejados</span></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style='padding: 10px 0;'>
                                            <p style='margin: 0 0 10px 0; font-size: 14px; color: #3c3c3b;'><strong style='color: #c56e51; font-size: 14px;'>se houver alguma dúvida ou informação a acrescentar, comente:</strong></p>
                                            <p style='margin: 0; font-size: 14px; color: #3c3c3b; line-height: 1.6;'>$outras_duvidas</p>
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
    // Se não for POST, redireciona para a página de proposta
    $erros[] = 'Método de requisição inválido.';
    redirectWithStatus('error', $erros);
}
