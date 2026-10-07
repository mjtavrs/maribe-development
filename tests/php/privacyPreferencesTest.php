<?php

require_once __DIR__ . '/../../src/php/privacyPreferences.php';
require __DIR__ . '/../../src/php/translations.php';
require_once __DIR__ . '/../../src/php/i18n.php';

function assertPrivacyPreference($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

function setPrivacyPreferenceFixture(array $preferences)
{
    $_COOKIE[PRIVACY_PREFERENCES_COOKIE] = rawurlencode(json_encode($preferences));
}

$validPreferences = [
    'essential' => true,
    'functional' => true,
    'version' => PRIVACY_PREFERENCES_VERSION,
    'expiresAt' => time() + 3600
];

setPrivacyPreferenceFixture($validPreferences);
assertPrivacyPreference(hasFunctionalPrivacyConsent(), 'valid functional permission should be accepted');

$validPreferences['functional'] = false;
setPrivacyPreferenceFixture($validPreferences);
assertPrivacyPreference(!hasFunctionalPrivacyConsent(), 'an explicit rejection should be respected');

$validPreferences['functional'] = true;
$validPreferences['expiresAt'] = time() - 1;
setPrivacyPreferenceFixture($validPreferences);
assertPrivacyPreference(getPrivacyPreferences() === null, 'expired preferences should be rejected');

$validPreferences['expiresAt'] = time() + 3600;
$validPreferences['version'] = 'outdated';
setPrivacyPreferenceFixture($validPreferences);
assertPrivacyPreference(getPrivacyPreferences() === null, 'outdated policy choices should be rejected');

$validPreferences['version'] = PRIVACY_PREFERENCES_VERSION;
$validPreferences['expiresAt'] = (string) (time() + 3600);
setPrivacyPreferenceFixture($validPreferences);
assertPrivacyPreference(getPrivacyPreferences() === null, 'non-integer expiration values should be rejected');

$validPreferences['expiresAt'] = time() + PRIVACY_PREFERENCES_MAX_AGE + 3600;
setPrivacyPreferenceFixture($validPreferences);
assertPrivacyPreference(getPrivacyPreferences() === null, 'expiration values beyond the policy limit should be rejected');

$_COOKIE[PRIVACY_PREFERENCES_COOKIE] = 'invalid-json';
assertPrivacyPreference(getPrivacyPreferences() === null, 'malformed preferences should fail safely');

unset($_COOKIE[PRIVACY_PREFERENCES_COOKIE]);
assertPrivacyPreference(getPrivacyPreferences() === null, 'missing preferences should default to no optional permission');

$requiredPolicySections = [
    'controller',
    'data',
    'purposes',
    'sharing',
    'access',
    'retention',
    'rights',
    'technologies',
    'security',
    'externalLinks',
    'changes'
];

foreach (['pt', 'en', 'es'] as $language) {
    $languageTranslations = $allTranslations[$language] ?? [];
    $policySections = $languageTranslations['privacy']['sections'] ?? [];

    foreach ($requiredPolicySections as $section) {
        assertPrivacyPreference(
            isset($policySections[$section]['title']),
            "{$language} translation should include the {$section} policy section"
        );
    }

    assertPrivacyPreference(
        isset($languageTranslations['cookiePopup']['rejectOptional']),
        "{$language} translation should include the explicit rejection action"
    );
    assertPrivacyPreference(
        isset($languageTranslations['footer']['privacyPreferences']),
        "{$language} translation should include the footer preference action"
    );
}

$_COOKIE = ['preferred_language' => 'en'];
$_SESSION = [];
$_SERVER['REQUEST_URI'] = '/';
unset($_SERVER['HTTP_ACCEPT_LANGUAGE']);
assertPrivacyPreference(detectLanguage() === 'pt', 'language cookies should be ignored without functional permission');
assertPrivacyPreference(!isset($_COOKIE['preferred_language']), 'unauthorized language cookies should be cleared');

setPrivacyPreferenceFixture([
    'essential' => true,
    'functional' => true,
    'version' => PRIVACY_PREFERENCES_VERSION,
    'expiresAt' => time() + 3600
]);
$_COOKIE['preferred_language'] = 'en';
$_SESSION = [];
assertPrivacyPreference(detectLanguage() === 'en', 'authorized language preferences should be honored');

echo "Privacy preference tests passed.\n";
