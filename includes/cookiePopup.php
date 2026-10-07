<?php
if (!function_exists('t')) {
    require_once __DIR__ . '/../src/php/functions.php';
}

$currentLang = function_exists('getCurrentLanguage') ? getCurrentLanguage() : 'pt';

global $translations;
if (function_exists('loadTranslations')) {
    $translations = loadTranslations($currentLang);
}

$privacyCookieName = defined('PRIVACY_PREFERENCES_COOKIE')
    ? PRIVACY_PREFERENCES_COOKIE
    : 'maribe_privacy_preferences';
$privacyPolicyVersion = defined('PRIVACY_PREFERENCES_VERSION')
    ? PRIVACY_PREFERENCES_VERSION
    : '2026-09-11';
$privacyMaxAge = defined('PRIVACY_PREFERENCES_MAX_AGE')
    ? PRIVACY_PREFERENCES_MAX_AGE
    : 31536000;
?>
<div
    id="cookiePopupContainer"
    class="cookie-popup"
    role="region"
    aria-live="polite"
    aria-labelledby="cookiePopupTitle"
    aria-describedby="cookiePopupDescription"
    data-cookie-name="<?php echo htmlspecialchars($privacyCookieName, ENT_QUOTES, 'UTF-8'); ?>"
    data-policy-version="<?php echo htmlspecialchars($privacyPolicyVersion, ENT_QUOTES, 'UTF-8'); ?>"
    data-max-age="<?php echo (int) $privacyMaxAge; ?>"
    hidden
>
    <div id="cookiePopupContent" class="cookie-popup__content">
        <header id="cookiePopupHeader" class="cookie-popup__header">
            <h2 id="cookiePopupTitle"><?php echo htmlspecialchars(t('cookiePopup.title'), ENT_QUOTES, 'UTF-8'); ?></h2>
            <p id="cookiePopupDescription" class="cookieDescription">
                <?php echo htmlspecialchars(t('cookiePopup.description'), ENT_QUOTES, 'UTF-8'); ?>
            </p>
        </header>

        <div id="cookieOptions" class="cookie-popup__options">
            <div class="cookieOption">
                <div class="cookieOptionHeader">
                    <label class="cookieToggle" for="cookieEssential">
                        <input type="checkbox" id="cookieEssential" checked disabled aria-describedby="cookieEssentialDescription">
                        <span class="cookieToggleSlider" aria-hidden="true"></span>
                    </label>
                    <div class="cookieOptionInfo">
                        <h3>
                            <label for="cookieEssential"><?php echo htmlspecialchars(t('cookiePopup.essential.title'), ENT_QUOTES, 'UTF-8'); ?></label>
                            <span class="cookieRequired"><?php echo htmlspecialchars(t('cookiePopup.essential.required'), ENT_QUOTES, 'UTF-8'); ?></span>
                        </h3>
                        <p id="cookieEssentialDescription"><?php echo htmlspecialchars(t('cookiePopup.essential.description'), ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </div>
            </div>

            <div class="cookieOption">
                <div class="cookieOptionHeader">
                    <label class="cookieToggle" for="cookieFunctional">
                        <input type="checkbox" id="cookieFunctional" aria-describedby="cookieFunctionalDescription">
                        <span class="cookieToggleSlider" aria-hidden="true"></span>
                    </label>
                    <div class="cookieOptionInfo">
                        <h3><label for="cookieFunctional"><?php echo htmlspecialchars(t('cookiePopup.functional.title'), ENT_QUOTES, 'UTF-8'); ?></label></h3>
                        <p id="cookieFunctionalDescription"><?php echo htmlspecialchars(t('cookiePopup.functional.description'), ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div id="cookiePopupActions" class="cookie-popup__actions">
            <a
                href="<?php echo function_exists('url') ? url('politica-de-privacidade', $currentLang) : '/pt/politica-de-privacidade'; ?>"
                target="_blank"
                rel="noopener noreferrer"
                class="cookiePolicyLink"
            >
                <?php echo htmlspecialchars(t('cookiePopup.privacyPolicy'), ENT_QUOTES, 'UTF-8'); ?>
                <i class="ph ph-regular ph-link" aria-hidden="true"></i>
            </a>
            <div class="cookieButtons">
                <button type="button" id="rejectOptionalCookies" class="cookieButton cookieButtonSecondary">
                    <?php echo htmlspecialchars(t('cookiePopup.rejectOptional'), ENT_QUOTES, 'UTF-8'); ?>
                </button>
                <button type="button" id="saveCookiePreferences" class="cookieButton cookieButtonSecondary">
                    <?php echo htmlspecialchars(t('cookiePopup.savePreferences'), ENT_QUOTES, 'UTF-8'); ?>
                </button>
                <button type="button" id="acceptOptionalCookies" class="cookieButton cookieButtonPrimary">
                    <?php echo htmlspecialchars(t('cookiePopup.acceptOptional'), ENT_QUOTES, 'UTF-8'); ?>
                </button>
            </div>
        </div>
    </div>
</div>
