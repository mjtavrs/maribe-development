(function () {
    'use strict';

    const DEFAULT_COOKIE_NAME = 'maribe_privacy_preferences';
    const DEFAULT_POLICY_VERSION = '2026-09-11';
    const DEFAULT_MAX_AGE = 31536000;
    const FUNCTIONAL_STORAGE_KEYS = [
        'preferredLanguage',
        'maribeAccessibilityPreferences',
        'maribeProjectsLayout'
    ];
    const LEGACY_CONSENT_KEY = 'cookieConsent';

    const state = {
        popup: null,
        functionalCheckbox: null,
        returnFocusTo: null,
        showTimer: null
    };

    function getConfig() {
        const popup = state.popup || document.getElementById('cookiePopupContainer');
        const maxAge = Number.parseInt(popup?.dataset.maxAge || '', 10);

        return {
            cookieName: popup?.dataset.cookieName || DEFAULT_COOKIE_NAME,
            policyVersion: popup?.dataset.policyVersion || DEFAULT_POLICY_VERSION,
            maxAge: Number.isInteger(maxAge) && maxAge > 0 ? maxAge : DEFAULT_MAX_AGE
        };
    }

    function readCookie(name) {
        const cookiePrefix = `${name}=`;
        const storedCookie = document.cookie
            .split(';')
            .map(cookie => cookie.trim())
            .find(cookie => cookie.startsWith(cookiePrefix));

        if (!storedCookie) {
            return null;
        }

        try {
            return decodeURIComponent(storedCookie.slice(cookiePrefix.length));
        } catch (error) {
            return null;
        }
    }

    function getPrivacyPreferences() {
        const config = getConfig();
        const storedPreferences = readCookie(config.cookieName);

        if (!storedPreferences) {
            return null;
        }

        try {
            const preferences = JSON.parse(storedPreferences);
            const isCurrentVersion = preferences.version === config.policyVersion;
            const hasValidExpiration = Number.isInteger(preferences.expiresAt)
                && preferences.expiresAt > Math.floor(Date.now() / 1000);
            const hasFunctionalChoice = typeof preferences.functional === 'boolean';

            if (!isCurrentVersion || !hasValidExpiration || !hasFunctionalChoice) {
                return null;
            }

            return {
                essential: true,
                functional: preferences.functional,
                version: config.policyVersion,
                expiresAt: preferences.expiresAt
            };
        } catch (error) {
            return null;
        }
    }

    function isCookieAccepted(category) {
        if (category === 'essential') {
            return true;
        }

        const preferences = getPrivacyPreferences();

        return preferences !== null && preferences[category] === true;
    }

    function writePreferencesCookie(preferences) {
        const config = getConfig();
        const secureAttribute = window.location.protocol === 'https:' ? '; Secure' : '';

        document.cookie = `${config.cookieName}=${encodeURIComponent(JSON.stringify(preferences))}; Path=/; Max-Age=${config.maxAge}; SameSite=Lax${secureAttribute}`;
    }

    function deleteCookie(name) {
        const secureAttribute = window.location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = `${name}=; Path=/; Max-Age=0; SameSite=Lax${secureAttribute}`;
    }

    function removeLocalStorageKey(key) {
        try {
            window.localStorage.removeItem(key);
        } catch (error) {
            return;
        }
    }

    function clearFunctionalPreferences() {
        FUNCTIONAL_STORAGE_KEYS.forEach(removeLocalStorageKey);
        deleteCookie('preferred_language');
    }

    function dispatchPreferencesChanged(preferences) {
        window.dispatchEvent(new CustomEvent('maribe:privacy-preferences-changed', {
            detail: preferences
        }));
    }

    function savePrivacyPreferences(functional) {
        const config = getConfig();
        const preferences = {
            essential: true,
            functional: functional === true,
            version: config.policyVersion,
            expiresAt: Math.floor(Date.now() / 1000) + config.maxAge
        };

        writePreferencesCookie(preferences);

        if (!preferences.functional) {
            clearFunctionalPreferences();
        }

        dispatchPreferencesChanged(preferences);
        hidePopup();
    }

    function showPopup(options = {}) {
        if (!state.popup) {
            return;
        }

        if (state.showTimer !== null) {
            window.clearTimeout(state.showTimer);
            state.showTimer = null;
        }

        const preferences = getPrivacyPreferences();
        state.functionalCheckbox.checked = preferences?.functional === true;
        state.returnFocusTo = options.returnFocusTo || null;
        state.popup.hidden = false;
        state.popup.classList.remove('is-hiding');

        window.requestAnimationFrame(() => {
            state.popup.classList.add('is-visible');

            if (options.focusAction) {
                document.getElementById('rejectOptionalCookies')?.focus();
            }
        });
    }

    function hidePopup() {
        if (!state.popup || state.popup.hidden) {
            return;
        }

        const shouldReduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const animationDuration = shouldReduceMotion ? 0 : 260;

        state.popup.classList.remove('is-visible');
        state.popup.classList.add('is-hiding');

        window.setTimeout(() => {
            state.popup.hidden = true;
            state.popup.classList.remove('is-hiding');

            if (state.returnFocusTo && typeof state.returnFocusTo.focus === 'function') {
                state.returnFocusTo.focus();
            }

            state.returnFocusTo = null;
        }, animationDuration);
    }

    function initializeCookiePopup() {
        state.popup = document.getElementById('cookiePopupContainer');
        state.functionalCheckbox = document.getElementById('cookieFunctional');

        if (!state.popup || !state.functionalCheckbox) {
            return;
        }

        removeLocalStorageKey(LEGACY_CONSENT_KEY);

        const preferences = getPrivacyPreferences();

        if (!preferences) {
            clearFunctionalPreferences();
            state.showTimer = window.setTimeout(() => showPopup(), 800);
        }

        document.getElementById('rejectOptionalCookies')?.addEventListener('click', () => {
            state.functionalCheckbox.checked = false;
            savePrivacyPreferences(false);
        });

        document.getElementById('saveCookiePreferences')?.addEventListener('click', () => {
            savePrivacyPreferences(state.functionalCheckbox.checked);
        });

        document.getElementById('acceptOptionalCookies')?.addEventListener('click', () => {
            state.functionalCheckbox.checked = true;
            savePrivacyPreferences(true);
        });

        document.querySelectorAll('[data-open-privacy-preferences]').forEach(button => {
            button.addEventListener('click', () => {
                showPopup({
                    focusAction: true,
                    returnFocusTo: button
                });
            });
        });

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !state.popup.hidden && getPrivacyPreferences()) {
                hidePopup();
            }
        });
    }

    window.MaribePrivacy = {
        getPreferences: getPrivacyPreferences,
        isAllowed: isCookieAccepted,
        openPreferences: trigger => showPopup({
            focusAction: true,
            returnFocusTo: trigger || document.activeElement
        })
    };
    window.getCookieConsent = getPrivacyPreferences;
    window.isCookieAccepted = isCookieAccepted;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeCookiePopup);
    } else {
        initializeCookiePopup();
    }
})();
