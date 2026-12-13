const VALID_FILTERS = new Set(['todos', 'residencial', 'comercial']);
const SEARCH_DEBOUNCE = 200;

function getPageFromUrl(url) {
    const value = Number.parseInt(url.searchParams.get('page') || '1', 10);
    return Number.isInteger(value) && value > 0 ? value : 1;
}

function isMacDevice() {
    return /Mac|iPhone|iPad|iPod/.test(navigator.platform || navigator.userAgent);
}

export function initProjectsCatalog(options) {
    const {
        projects,
        filterProjects,
        findSearchSuggestion,
        normalizeSearchInput,
        createRenderer,
        trackImageLoading,
        config
    } = options;

    const elements = {
        input: document.getElementById('projectsSearchInput'),
        clearButton: document.getElementById('projectsSearchClear'),
        helper: document.getElementById('searchKeyboardHelper'),
        filters: Array.from(document.querySelectorAll('#projectsFilters [data-filter]')),
        container: document.getElementById('projectsContainer'),
        noResults: document.getElementById('noResultsMessage'),
        resultStatus: document.getElementById('projectsResultStatus')
    };

    if (!elements.input || !elements.container || !elements.noResults || !elements.resultStatus) return;

    let debounceTimer = null;
    let state = { search: '', filter: 'todos', page: 1 };
    let renderer;

    function readUrlState() {
        const url = new URL(window.location.href);
        const filter = url.searchParams.get('filter') || 'todos';

        return {
            search: normalizeSearchInput(url.searchParams.get('search') || ''),
            filter: VALID_FILTERS.has(filter) ? filter : 'todos',
            page: getPageFromUrl(url)
        };
    }

    function writeUrl(mode = 'replace') {
        const url = new URL(window.location.href);
        const normalizedSearch = normalizeSearchInput(state.search);

        if (normalizedSearch) url.searchParams.set('search', normalizedSearch);
        else url.searchParams.delete('search');

        if (state.filter === 'todos') url.searchParams.delete('filter');
        else url.searchParams.set('filter', state.filter);

        if (state.page === 1) url.searchParams.delete('page');
        else url.searchParams.set('page', String(state.page));

        window.history[`${mode}State`]({ ...state }, '', url);
    }

    function updateControls() {
        if (elements.input.value !== state.search) elements.input.value = state.search;
        elements.clearButton?.toggleAttribute('hidden', !state.search);

        elements.filters.forEach(button => {
            const active = button.dataset.filter === state.filter;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', String(active));
        });
    }

    function render({ historyMode = null, scroll = false } = {}) {
        try {
            const results = filterProjects(projects, state);
            const suggestion = results.length === 0
                ? findSearchSuggestion(projects, state)
                : null;
            const renderedState = renderer.render(
                results,
                state.page,
                suggestion,
                Boolean(state.search)
            );

            if (state.page !== renderedState.page) state.page = renderedState.page;
            updateControls();
            if (historyMode) writeUrl(historyMode);

            if (scroll) {
                document.getElementById('projectsSearchContainer')?.scrollIntoView({
                    behavior: document.body.dataset.a11yMotion === 'reduced'
                        || window.matchMedia('(prefers-reduced-motion: reduce)').matches
                        ? 'auto'
                        : 'smooth',
                    block: 'start'
                });
            }
        } catch (error) {
            console.error('Unable to render projects catalog.', error);
            renderer.renderError();
        }
    }

    function setSearch(search, historyMode = 'replace') {
        state = { ...state, search: normalizeSearchInput(search), page: 1 };
        render({ historyMode });
    }

    renderer = createRenderer({
        container: elements.container,
        noResults: elements.noResults,
        resultStatus: elements.resultStatus,
        translations: config.translations,
        paginationTranslations: config.pagination,
        ariaTranslations: config.aria,
        altTranslations: config.alt,
        projectPath: config.projectPath,
        trackImageLoading,
        onPageChange(page) {
            if (page === state.page) return;
            window.clearTimeout(debounceTimer);
            state = { ...state, search: normalizeSearchInput(elements.input.value), page };
            render({ historyMode: 'push', scroll: true });
        },
        onSuggestion(suggestion) {
            setSearch(suggestion, 'push');
            elements.input.focus();
        }
    });

    elements.input.addEventListener('input', event => {
        window.clearTimeout(debounceTimer);
        elements.clearButton?.toggleAttribute('hidden', !event.target.value);
        debounceTimer = window.setTimeout(() => setSearch(event.target.value), SEARCH_DEBOUNCE);
    });

    elements.input.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || !elements.input.value) return;
        event.preventDefault();
        window.clearTimeout(debounceTimer);
        setSearch('');
    });

    elements.clearButton?.addEventListener('click', () => {
        window.clearTimeout(debounceTimer);
        setSearch('');
        elements.input.focus();
    });

    elements.filters.forEach(button => {
        button.addEventListener('click', () => {
            const filter = button.dataset.filter;
            if (!VALID_FILTERS.has(filter) || filter === state.filter) return;
            window.clearTimeout(debounceTimer);
            state = {
                ...state,
                search: normalizeSearchInput(elements.input.value),
                filter,
                page: 1
            };
            render({ historyMode: 'push' });
        });
    });

    document.addEventListener('keydown', event => {
        const modifierPressed = isMacDevice() ? event.metaKey : event.ctrlKey;
        const activeElement = document.activeElement;
        const isEditing = activeElement?.matches('input, textarea, select, [contenteditable="true"]');
        if (!modifierPressed || event.key.toLowerCase() !== 'k' || isEditing) return;

        event.preventDefault();
        elements.input.focus();
        elements.input.select();
    });

    function updateResponsiveText() {
        elements.input.placeholder = window.innerWidth < 768
            ? elements.input.dataset.placeholderMobile
            : elements.input.dataset.placeholderDesktop;
        if (elements.helper) {
            elements.helper.innerHTML = isMacDevice()
                ? '<kbd>⌘</kbd><span>+</span><kbd>K</kbd>'
                : '<kbd>Ctrl</kbd><span>+</span><kbd>K</kbd>';
        }
    }

    window.addEventListener('resize', updateResponsiveText);
    window.addEventListener('popstate', () => {
        window.clearTimeout(debounceTimer);
        state = readUrlState();
        render({ historyMode: 'replace' });
    });

    state = readUrlState();
    updateResponsiveText();
    render({ historyMode: 'replace' });
}
