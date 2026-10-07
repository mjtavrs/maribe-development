(function () {
    'use strict';

    const SUPPORTED_LANGUAGES = new Set(['pt', 'en', 'es']);
    const LANGUAGE_COOKIE_MAX_AGE = 31536000;

    function hasFunctionalPermission() {
        return typeof window.isCookieAccepted === 'function'
            && window.isCookieAccepted('functional');
    }

    function saveLanguagePreference(language) {
        if (!SUPPORTED_LANGUAGES.has(language) || !hasFunctionalPermission()) {
            return;
        }

        const secureAttribute = window.location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = `preferred_language=${language}; Path=/; Max-Age=${LANGUAGE_COOKIE_MAX_AGE}; SameSite=Lax${secureAttribute}`;
    }

    function getCurrentDocumentLanguage() {
        const language = document.documentElement.lang.slice(0, 2).toLowerCase();
        return SUPPORTED_LANGUAGES.has(language) ? language : null;
    }

    function initializeLanguageSelectors() {
        const containers = document.querySelectorAll(
            '#languageSelectorContainer, #languageSelectorContainerMobile, .language-selector-mobile'
        );

        containers.forEach(container => {
            const button = container.querySelector('.language-button, #languageButton');
            const dropdown = container.querySelector('.language-dropdown-menu, #languageDropdown');
            const wrapper = container.querySelector('.language-dropdown');

            if (!button || !dropdown || !wrapper) {
                return;
            }

            button.addEventListener('click', event => {
                event.stopPropagation();
                const shouldOpen = button.getAttribute('aria-expanded') !== 'true';
                button.setAttribute('aria-expanded', String(shouldOpen));
                wrapper.classList.toggle('active', shouldOpen);
            });

            document.addEventListener('click', event => {
                if (!wrapper.contains(event.target)) {
                    button.setAttribute('aria-expanded', 'false');
                    wrapper.classList.remove('active');
                }
            });

            document.addEventListener('keydown', event => {
                if (event.key !== 'Escape' || button.getAttribute('aria-expanded') !== 'true') {
                    return;
                }

                button.setAttribute('aria-expanded', 'false');
                wrapper.classList.remove('active');
                button.focus();
            });

            dropdown.querySelectorAll('.language-option').forEach(option => {
                option.addEventListener('click', () => {
                    const languageMatch = option.getAttribute('href')?.match(/\/(pt|en|es)\//);

                    if (languageMatch) {
                        saveLanguagePreference(languageMatch[1]);
                    }

                    button.setAttribute('aria-expanded', 'false');
                    wrapper.classList.remove('active');
                });
            });
        });
    }

    window.addEventListener('maribe:privacy-preferences-changed', event => {
        if (event.detail?.functional !== true) {
            return;
        }

        const currentLanguage = getCurrentDocumentLanguage();

        if (currentLanguage) {
            saveLanguagePreference(currentLanguage);
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeLanguageSelectors);
    } else {
        initializeLanguageSelectors();
    }
})();
