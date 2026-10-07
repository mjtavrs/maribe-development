<?php

const PRIVACY_PREFERENCES_COOKIE = 'maribe_privacy_preferences';
const PRIVACY_PREFERENCES_VERSION = '2026-09-11';
const PRIVACY_PREFERENCES_MAX_AGE = 31536000;

function getPrivacyPreferences()
{
    if (!isset($_COOKIE[PRIVACY_PREFERENCES_COOKIE]) || !is_string($_COOKIE[PRIVACY_PREFERENCES_COOKIE])) {
        return null;
    }

    $storedPreferences = rawurldecode($_COOKIE[PRIVACY_PREFERENCES_COOKIE]);

    if (strlen($storedPreferences) > 1024) {
        return null;
    }

    $preferences = json_decode($storedPreferences, true);

    if (!is_array($preferences)) {
        return null;
    }

    $hasCurrentVersion = isset($preferences['version'])
        && hash_equals(PRIVACY_PREFERENCES_VERSION, (string) $preferences['version']);
    $now = time();
    $hasValidExpiration = isset($preferences['expiresAt'])
        && is_int($preferences['expiresAt'])
        && $preferences['expiresAt'] > $now
        && $preferences['expiresAt'] <= $now + PRIVACY_PREFERENCES_MAX_AGE + 300;
    $hasFunctionalChoice = isset($preferences['functional'])
        && is_bool($preferences['functional']);

    if (!$hasCurrentVersion || !$hasValidExpiration || !$hasFunctionalChoice) {
        return null;
    }

    return [
        'essential' => true,
        'functional' => $preferences['functional'],
        'version' => PRIVACY_PREFERENCES_VERSION,
        'expiresAt' => (int) $preferences['expiresAt']
    ];
}

function hasFunctionalPrivacyConsent()
{
    $preferences = getPrivacyPreferences();

    return is_array($preferences) && $preferences['functional'] === true;
}
