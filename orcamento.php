<?php
// Inicia sessão ANTES de qualquer output
require_once __DIR__ . '/src/php/functions.php';
redirectWithoutLegacyErrorQuery();

// Detecta e define o idioma
$currentLang = getCurrentLanguage();
$langAttribute = $currentLang === 'pt' ? 'pt-br' : ($currentLang === 'en' ? 'en-US' : 'es-ES');

// Define a página atual para o header
$currentPage = 'orcamento';
$formId = 'budget';
$hasServerErrors = hasFormErrors($formId);
$turnstileEnabled = isTurnstileEnabled();
$turnstileSiteKey = getTurnstileSiteKey();
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($langAttribute, ENT_QUOTES, 'UTF-8'); ?>">

<head>
    <link rel="stylesheet" type="text/css" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/light/style.css" />
    <link rel="stylesheet" type="text/css" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/regular/style.css" />
    <link rel="stylesheet" type="text/css" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/bold/style.css" />

    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="robots" content="index, follow" />

    <!-- SEO Meta Tags -->
    <meta name="author" content="Marcos Tavares" />
    <meta name="description" content="<?php echo htmlspecialchars(t('budget.metaDescription'), ENT_QUOTES, 'UTF-8'); ?>" />
    <meta name="keywords" content="arquitetura, residencial, comercial, urbanismo, recife, pernambuco, maribe, escritório, consultoria, arquitetura residencial, arquitetura infantil, neuroarquitetura" />

    <?php
    // Open Graph Meta Tags
    require_once __DIR__ . '/src/php/openGraph.php';
    $pageTitle = t('budget.title') . ' • maribe arquitetura';
    echo generateOpenGraphTags($pageTitle, t('budget.metaDescription'), 'assets/images/public/logo_home.webp');
    
    // Canonical URL
    echo generateCanonicalTag();
    ?>

    <title><?php echo htmlspecialchars(t('budget.title'), ENT_QUOTES, 'UTF-8'); ?> • maribe arquitetura</title>
    <link rel="shortcut icon" href="/favicon.png" type="image/x-icon">

    <!-- Styles -->
    <link rel="stylesheet" href="/styles/shared/variables.css" />
    <link rel="stylesheet" href="/styles/shared/base.css" />
    <link rel="stylesheet" href="/styles/shared/animations.css" />
    <link rel="stylesheet" href="/styles/shared/scrollbar.css" />
    <link rel="stylesheet" href="/styles/shared/header.css" />
    <link rel="stylesheet" href="<?php echo htmlspecialchars(versionedAssetUrl('styles/shared/footer.css'), ENT_QUOTES, 'UTF-8'); ?>" />
    <link rel="stylesheet" href="/styles/shared/pageInfo.css" />
    <link rel="stylesheet" href="/styles/shared/separator.css" />
    <link rel="stylesheet" href="<?php echo htmlspecialchars(versionedAssetUrl('styles/shared/cookiePopup.css'), ENT_QUOTES, 'UTF-8'); ?>" />
    <link rel="stylesheet" href="<?php echo htmlspecialchars(versionedAssetUrl('styles/shared/forms.css'), ENT_QUOTES, 'UTF-8'); ?>" />
    <link rel="stylesheet" href="<?php echo htmlspecialchars(versionedAssetUrl('styles/shared/maribeLoader.css'), ENT_QUOTES, 'UTF-8'); ?>" />
    <link rel="stylesheet" href="/styles/shared/toast.css" />
    <link rel="stylesheet" href="/styles/shared/scrollToTop.css" />
    <link rel="stylesheet" href="/styles/shared/accessibilityWidget.css" />
    <link rel="stylesheet" href="/styles/shared/contractDataExplanation.css" />

    <!-- Scripts -->
    <script>
        window.formValidationState = <?php echo json_encode([
            'formId' => $formId,
            'hasServerErrors' => $hasServerErrors
        ], JSON_UNESCAPED_SLASHES); ?>;
        window.validationTranslations = <?php echo json_encode([
            'required' => t('validation.required'),
            'email' => t('validation.email'),
            'phone' => t('validation.phone'),
            'cpf' => t('validation.cpf'),
            'rg' => t('validation.rg'),
            'privacy' => t('validation.privacy'),
            'formError' => t('validation.formError'),
            'subjectOther' => t('validation.subjectOther'),
            'minLength' => t('validation.minLength'),
            'maxLength' => t('validation.maxLength'),
            'characterCount' => t('validation.characterCount'),
            'numericGreaterThanZero' => t('validation.numericGreaterThanZero'),
            'selectOption' => t('validation.selectOption'),
            'submitGenericError' => t('validation.submitGenericError'),
            'toastErrorTitle' => t('toast.error.title')
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    </script>
    <script src="<?php echo htmlspecialchars(versionedAssetUrl('src/js/maribeLoader.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    <script type="module" src="<?php echo htmlspecialchars(versionedAssetUrl('src/js/formValidation.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    <script src="<?php echo htmlspecialchars(versionedAssetUrl('src/js/cookiePopup.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    <script src="<?php echo htmlspecialchars(versionedAssetUrl('src/js/toast.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    <script src="/src/js/floatingLabel.js"></script>
    <script src="<?php echo htmlspecialchars(versionedAssetUrl('src/js/languageSelector.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    <?php if ($turnstileEnabled && !empty($turnstileSiteKey)): ?>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <?php endif; ?>
    
    <?php
    // Schema.org JSON-LD
    echo generateLocalBusinessSchema($currentLang);
    
    // Breadcrumb Schema
    $breadcrumbs = [
        ['name' => function_exists('t') ? t('menu.home') : 'início', 'url' => url('index', $currentLang)],
        ['name' => function_exists('t') ? t('menu.budget') : 'orçamento', 'url' => url('orcamento', $currentLang)]
    ];
    echo generateBreadcrumbSchema($breadcrumbs);
    ?>
</head>

<body>
    <?php include 'includes/cookiePopup.php'; ?>
    <?php include 'includes/toast.php'; ?>
    <div id="smoothOpening">
        <?php include 'includes/header.php'; ?>
        <main role="main">
            <?php
            $pageTitle = t('budget.title');
            $pageDescription = t('budget.description');
            include 'includes/pageInfo.php';
            ?>
            <form action="/src/php/budgetForm.php" method="POST">
                <?php
                $csrfToken = generateCSRFToken();
                ?>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="lang" value="<?php echo htmlspecialchars($currentLang, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="visually-hidden" aria-hidden="true">
                    <label for="website">Website</label>
                    <input type="text" name="website" id="website" tabindex="-1" autocomplete="off">
                </div>
                <div class="form-field">
                    <div class="floating-label-wrapper">
                        <input type="text" name="name" id="name" placeholder="<?php echo htmlspecialchars(t('budget.form.namePlaceholder'), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="name" required aria-required="true" minlength="2" maxlength="<?php echo getFormFieldMaxLength($formId, 'name'); ?>">
                        <label for="name" class="floating-label"><?php echo htmlspecialchars(t('budget.form.name'), ENT_QUOTES, 'UTF-8'); ?></label>
                    </div>
                </div>
                <div class="form-field">
                    <div class="floating-label-wrapper">
                        <input type="email" name="email" id="email" placeholder="<?php echo htmlspecialchars(t('budget.form.emailPlaceholder'), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="email" required aria-required="true" maxlength="<?php echo getFormFieldMaxLength($formId, 'email'); ?>">
                        <label for="email" class="floating-label"><?php echo htmlspecialchars(t('budget.form.email'), ENT_QUOTES, 'UTF-8'); ?></label>
                    </div>
                </div>
                <div class="form-field">
                    <div class="floating-label-wrapper">
                        <input type="tel" name="phone" id="phone" placeholder="<?php echo htmlspecialchars(t('budget.form.phonePlaceholder'), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="tel" maxlength="<?php echo getFormFieldMaxLength($formId, 'phone'); ?>" pattern="\(?[0-9]{2}\)? ?[0-9]{4,5}-?[0-9]{4}" inputmode="numeric" required aria-required="true">
                        <label for="phone" class="floating-label"><?php echo htmlspecialchars(t('budget.form.phone'), ENT_QUOTES, 'UTF-8'); ?></label>
                    </div>
                    <div class="field-hint">
                        <i class="ph-light ph-info hint-icon" aria-hidden="true"></i>
                        <span><?php echo htmlspecialchars(t('budget.form.phoneHint'), ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                </div>
                <div class="twoColumnsInForm">
                    <fieldset>
                        <legend><?php echo htmlspecialchars(t('budget.form.howYouFoundUs'), ENT_QUOTES, 'UTF-8'); ?></legend>
                        <div>
                            <input type="radio" name="howYouFoundUs" id="instagram" value="instagram" required aria-required="true">
                            <label for="instagram"><?php echo htmlspecialchars(t('budget.form.howYouFoundUsOptions.instagram'), ENT_QUOTES, 'UTF-8'); ?></label>
                        </div>
                        <div>
                            <input type="radio" name="howYouFoundUs" id="indicacao" value="referral" required aria-required="true">
                            <label for="indicacao"><?php echo htmlspecialchars(t('budget.form.howYouFoundUsOptions.indicacao'), ENT_QUOTES, 'UTF-8'); ?></label>
                        </div>
                        <div>
                            <input type="radio" name="howYouFoundUs" id="visitaAProjetado" value="visited_project" required aria-required="true">
                            <label for="visitaAProjetado"><?php echo htmlspecialchars(t('budget.form.howYouFoundUsOptions.visitaAProjetado'), ENT_QUOTES, 'UTF-8'); ?></label>
                        </div>
                    </fieldset>
                    <fieldset>
                        <legend><?php echo htmlspecialchars(t('budget.form.whatAreWeWorkingOn'), ENT_QUOTES, 'UTF-8'); ?></legend>
                        <div>
                            <input type="radio" name="whatAreWeWorkingOn" id="interioresResidencialCompleto" value="full_residential_interiors" required aria-required="true">
                            <label for="interioresResidencialCompleto"><?php echo htmlspecialchars(t('budget.form.whatAreWeWorkingOnOptions.interioresResidencialCompleto'), ENT_QUOTES, 'UTF-8'); ?></label>
                        </div>
                        <div>
                            <input type="radio" name="whatAreWeWorkingOn" id="interioresAlgunsAmbientes" value="selected_rooms" required aria-required="true">
                            <label for="interioresAlgunsAmbientes"><?php echo htmlspecialchars(t('budget.form.whatAreWeWorkingOnOptions.interioresAlgunsAmbientes'), ENT_QUOTES, 'UTF-8'); ?></label>
                        </div>
                        <div>
                            <input type="radio" name="whatAreWeWorkingOn" id="interioresComercialCompleto" value="full_commercial_interiors" required aria-required="true">
                            <label for="interioresComercialCompleto"><?php echo htmlspecialchars(t('budget.form.whatAreWeWorkingOnOptions.interioresComercialCompleto'), ENT_QUOTES, 'UTF-8'); ?></label>
                        </div>
                        <div>
                            <input type="radio" name="whatAreWeWorkingOn" id="projetoDeArquitetura" value="architectural_project" required aria-required="true">
                            <label for="projetoDeArquitetura"><?php echo htmlspecialchars(t('budget.form.whatAreWeWorkingOnOptions.projetoDeArquitetura'), ENT_QUOTES, 'UTF-8'); ?></label>
                        </div>
                    </fieldset>
                </div>
                <div class="twoColumnsInForm">
                    <fieldset>
                        <legend><?php echo htmlspecialchars(t('budget.form.whenToBeginTheProject'), ENT_QUOTES, 'UTF-8'); ?></legend>
                        <div>
                            <input type="radio" name="whenToBeginTheProject" id="escolhendoMeuNovoLar" value="choosing_home" required aria-required="true">
                            <label for="escolhendoMeuNovoLar"><?php echo htmlspecialchars(t('budget.form.whenToBeginTheProjectOptions.escolhendoMeuNovoLar'), ENT_QUOTES, 'UTF-8'); ?></label>
                        </div>
                        <div>
                            <input type="radio" name="whenToBeginTheProject" id="aguardandoAsChaves" value="waiting_for_keys" required aria-required="true">
                            <label for="aguardandoAsChaves"><?php echo htmlspecialchars(t('budget.form.whenToBeginTheProjectOptions.aguardandoAsChaves'), ENT_QUOTES, 'UTF-8'); ?></label>
                        </div>
                        <div>
                            <input type="radio" name="whenToBeginTheProject" id="estouSemPressa" value="no_rush" required aria-required="true">
                            <label for="estouSemPressa"><?php echo htmlspecialchars(t('budget.form.whenToBeginTheProjectOptions.estouSemPressa'), ENT_QUOTES, 'UTF-8'); ?></label>
                        </div>
                        <div>
                            <input type="radio" name="whenToBeginTheProject" id="estouApressado" value="urgent" required aria-required="true">
                            <label for="estouApressado"><?php echo htmlspecialchars(t('budget.form.whenToBeginTheProjectOptions.estouApressado'), ENT_QUOTES, 'UTF-8'); ?></label>
                        </div>
                    </fieldset>
                    <div class="form-field">
                        <label for="objective">
                            <span><?php echo htmlspecialchars(t('budget.form.objective'), ENT_QUOTES, 'UTF-8'); ?></span>
                            <textarea name="objective" id="objective" rows="5" placeholder="<?php echo htmlspecialchars(t('budget.form.objectivePlaceholder'), ENT_QUOTES, 'UTF-8'); ?>" required aria-required="true" data-min-characters="10" data-character-limit="<?php echo getFormFieldMaxLength($formId, 'objective'); ?>" aria-describedby="objectiveHint objectiveCounter"></textarea>
                        </label>
                        <div class="field-support">
                            <div class="field-hint" id="objectiveHint">
                                <i class="ph-light ph-info hint-icon" aria-hidden="true"></i>
                                <span><?php echo htmlspecialchars(t('budget.form.objectiveHint'), ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <span class="character-counter" id="objectiveCounter" data-character-counter-for="objective"></span>
                        </div>
                    </div>
                </div>
                <div class="form-field privacy-field">
                    <label for="privacy" id="privacyLabel">
                        <input type="checkbox" name="privacy" id="privacy" required aria-required="true">
                        <span><?php
                                $privacyUrl = url('politica-de-privacidade', $currentLang);
                                echo t('budget.form.privacy', ['privacyUrl' => $privacyUrl]);
                                ?></span>
                    </label>
                </div>
                <?php if ($turnstileEnabled && !empty($turnstileSiteKey)): ?>
                <div class="cf-turnstile"
                    data-sitekey="<?php echo htmlspecialchars($turnstileSiteKey, ENT_QUOTES, 'UTF-8'); ?>"
                    data-theme="light"></div>
                <?php endif; ?>
                <div id="buttonContainer">
                    <button type="submit" class="primary-action-button">
                        <?php echo htmlspecialchars(t('budget.form.submit'), ENT_QUOTES, 'UTF-8'); ?>
                    </button>
                </div>
            </form>
        </main>
        <?php include 'includes/footer.php'; ?>
    </div>
    <?php include 'includes/maribeLoader.php'; ?>
    <?php include 'includes/accessibilityWidget.php'; ?>
    <?php include 'includes/scrollToTop.php'; ?>
</body>

</html>
