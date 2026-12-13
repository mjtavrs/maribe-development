<?php
// Inicia sessão ANTES de qualquer output
require_once __DIR__ . '/src/php/functions.php';
redirectWithoutLegacyErrorQuery();

// Detecta e define o idioma
$currentLang = getCurrentLanguage();
$langAttribute = $currentLang === 'pt' ? 'pt-br' : ($currentLang === 'en' ? 'en-US' : 'es-ES');

// Define a página atual para o header (contrato não aparece no menu, mas definimos para consistência)
$currentPage = 'contrato';
$formId = 'contract';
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
    <meta name="robots" content="noindex, follow" />

    <!-- SEO Meta Tags -->
    <meta name="author" content="Marcos Tavares" />
    <meta name="description" content="<?php echo htmlspecialchars(t('contract.metaDescription'), ENT_QUOTES, 'UTF-8'); ?>" />

    <?php
    // Open Graph Meta Tags
    require_once __DIR__ . '/src/php/openGraph.php';
    $pageTitle = t('contract.title') . ' • maribe arquitetura';
    echo generateOpenGraphTags($pageTitle, t('contract.metaDescription'), 'assets/images/public/logo_home.webp');
    
    // Canonical URL
    echo generateCanonicalTag();
    ?>

    <title><?php echo htmlspecialchars(t('contract.title'), ENT_QUOTES, 'UTF-8'); ?> • maribe arquitetura</title>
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
    ?>
</head>

<body>
    <?php include 'includes/cookiePopup.php'; ?>
    <?php include 'includes/toast.php'; ?>
    <div id="smoothOpening">
        <?php include 'includes/header.php'; ?>
        <main role="main">
            <?php
            $pageTitle = t('contract.title');
            include 'includes/pageInfo.php';
            ?>
            <div id="contractDataExplanation" class="policy-card">
                <div class="contract-explanation-header">
                    <h3><?php echo htmlspecialchars(t('contract.form.dataExplanation'), ENT_QUOTES, 'UTF-8'); ?></h3>
                </div>
                <div class="contract-explanation-content">
                    <p><?php echo htmlspecialchars(t('contract.form.dataExplanationText'), ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            </div>
            <form action="/src/php/contractForm.php" method="POST">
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
                        <input type="text" name="name" id="name" autocomplete="name" required aria-required="true" placeholder="<?php echo htmlspecialchars(t('contract.form.name'), ENT_QUOTES, 'UTF-8'); ?>" minlength="2" maxlength="<?php echo getFormFieldMaxLength($formId, 'name'); ?>">
                        <label for="name" class="floating-label"><?php echo htmlspecialchars(t('contract.form.name'), ENT_QUOTES, 'UTF-8'); ?></label>
                    </div>
                </div>
                <div class="form-field">
                    <div class="floating-label-wrapper">
                        <input type="email" name="email" id="email" placeholder="<?php echo htmlspecialchars(t('contract.form.emailPlaceholder'), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="email" required aria-required="true" maxlength="<?php echo getFormFieldMaxLength($formId, 'email'); ?>">
                        <label for="email" class="floating-label"><?php echo htmlspecialchars(t('contract.form.email'), ENT_QUOTES, 'UTF-8'); ?></label>
                    </div>
                </div>
                <div class="form-field">
                    <div class="floating-label-wrapper">
                        <input type="text" name="cpf" id="cpf" placeholder="<?php echo htmlspecialchars(t('contract.form.cpfPlaceholder'), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off" required aria-required="true" maxlength="14" inputmode="numeric">
                        <label for="cpf" class="floating-label"><?php echo htmlspecialchars(t('contract.form.cpf'), ENT_QUOTES, 'UTF-8'); ?></label>
                    </div>
                </div>
                <div class="form-field">
                    <div class="floating-label-wrapper">
                        <input type="text" name="rg" id="rg" placeholder="<?php echo htmlspecialchars(t('contract.form.rgPlaceholder'), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off" required aria-required="true" maxlength="13" inputmode="numeric">
                        <label for="rg" class="floating-label"><?php echo htmlspecialchars(t('contract.form.rg'), ENT_QUOTES, 'UTF-8'); ?></label>
                    </div>
                </div>
                <div class="form-field">
                    <div class="floating-label-wrapper">
                        <input type="text" name="projectAddress" id="projectAddress" placeholder="<?php echo htmlspecialchars(t('contract.form.projectAddressPlaceholder'), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="street-address" required aria-required="true" maxlength="<?php echo getFormFieldMaxLength($formId, 'projectAddress'); ?>">
                        <label for="projectAddress" class="floating-label"><?php echo htmlspecialchars(t('contract.form.projectAddress'), ENT_QUOTES, 'UTF-8'); ?></label>
                    </div>
                </div>
                <div class="form-field">
                    <div class="floating-label-wrapper">
                        <input type="text" name="clientAddress" id="clientAddress" placeholder="<?php echo htmlspecialchars(t('contract.form.clientAddressPlaceholder'), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="street-address" required aria-required="true" maxlength="<?php echo getFormFieldMaxLength($formId, 'clientAddress'); ?>">
                        <label for="clientAddress" class="floating-label"><?php echo htmlspecialchars(t('contract.form.clientAddress'), ENT_QUOTES, 'UTF-8'); ?></label>
                    </div>
                </div>
                <div class="form-field">
                    <label for="clientBirthDate">
                        <?php echo htmlspecialchars(t('contract.form.birthDate'), ENT_QUOTES, 'UTF-8'); ?>
                        <input type="date" name="clientBirthDate" id="clientBirthDate" required aria-required="true" min="<?php echo date('Y-m-d', strtotime('-120 years')); ?>" max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>">
                    </label>
                </div>
                <div class="form-field">
                    <div class="floating-label-wrapper">
                        <input type="text" name="paymentMethod" id="paymentMethod" placeholder="<?php echo htmlspecialchars(t('contract.form.paymentMethodPlaceholder'), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="on" required aria-required="true" maxlength="<?php echo getFormFieldMaxLength($formId, 'paymentMethod'); ?>">
                        <label for="paymentMethod" class="floating-label"><?php echo htmlspecialchars(t('contract.form.paymentMethod'), ENT_QUOTES, 'UTF-8'); ?></label>
                    </div>
                    <div class="field-hint">
                        <i class="ph-light ph-info hint-icon" aria-hidden="true"></i>
                        <span><?php echo htmlspecialchars(t('contract.form.paymentMethodExamples'), ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                </div>
                <div class="form-field privacy-field">
                    <label for="privacy" id="privacyLabel">
                        <input type="checkbox" name="privacy" id="privacy" required aria-required="true">
                        <span><?php
                                $privacyUrl = url('politica-de-privacidade', $currentLang);
                                echo t('contract.form.privacy', ['privacyUrl' => $privacyUrl]);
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
                        <?php echo htmlspecialchars(t('contract.form.submit'), ENT_QUOTES, 'UTF-8'); ?>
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
