const PROJECTS_PER_PAGE = 6;

function replacePlaceholders(template, values) {
    return Object.entries(values).reduce(
        (result, [key, value]) => result.replaceAll(`:${key}`, String(value)),
        template
    );
}

function slugify(value) {
    return String(value)
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

function normalizeAssetPath(path) {
    if (!path) return '';
    return path.startsWith('/') ? path : `/${path}`;
}

function isRegularNavigation(event, link) {
    return event.button === 0
        && !event.ctrlKey
        && !event.metaKey
        && !event.shiftKey
        && !event.altKey
        && link.target !== '_blank'
        && new URL(link.href, window.location.href).origin === window.location.origin;
}

export function createProjectsRenderer(options) {
    const {
        container,
        noResults,
        resultStatus,
        translations,
        paginationTranslations,
        ariaTranslations,
        altTranslations,
        projectPath,
        trackImageLoading,
        onPageChange,
        onSuggestion
    } = options;

    let paginationElement = null;

    function getProjectUrl(project) {
        return `${projectPath}?name=${encodeURIComponent(slugify(project.titulo || project.id))}`;
    }

    function getProjectAriaLabel(project) {
        const template = project.cidade
            ? ariaTranslations.viewProjectDetailsWithCity
            : ariaTranslations.viewProjectDetails;

        return replacePlaceholders(template, {
            title: project.titulo,
            city: project.cidade || ''
        });
    }

    function getProjectAlt(project) {
        const template = project.cidade
            ? altTranslations.projectCoverWithCity
            : altTranslations.projectCover;

        return replacePlaceholders(template, {
            title: project.titulo,
            city: project.cidade || ''
        });
    }

    function createProjectCard(project) {
        const article = document.createElement('article');
        article.className = 'project-item';
        article.setAttribute('role', 'listitem');
        article.setAttribute(
            'aria-label',
            replacePlaceholders(ariaTranslations.projectArticle, { title: project.titulo })
        );

        const link = document.createElement('a');
        link.href = getProjectUrl(project);
        link.setAttribute('aria-label', getProjectAriaLabel(project));
        link.addEventListener('click', event => {
            if (isRegularNavigation(event, link)) window.MaribeLoader?.show('project');
        });

        const image = document.createElement('img');
        image.src = normalizeAssetPath(project.cover);
        image.alt = getProjectAlt(project);
        image.loading = 'lazy';
        image.decoding = 'async';

        const titleBox = document.createElement('span');
        titleBox.className = 'project-card-title';
        titleBox.setAttribute('aria-hidden', 'true');

        const title = document.createElement('h4');
        title.textContent = project.titulo;
        titleBox.appendChild(title);
        link.append(image, titleBox);
        article.appendChild(link);

        trackImageLoading(image, article, () => {
            image.remove();
            titleBox.classList.add('project-card-title--fallback');
            titleBox.removeAttribute('aria-hidden');
            const errorMessage = document.createElement('span');
            errorMessage.className = 'project-card-error';
            errorMessage.textContent = translations.imageUnavailable;
            titleBox.appendChild(errorMessage);
        });

        return article;
    }

    function clearPagination() {
        paginationElement?.remove();
        paginationElement = null;
    }

    function createPagination(page, totalPages) {
        clearPagination();
        if (totalPages <= 1) return;

        const navigation = document.createElement('nav');
        navigation.id = 'projectsPagination';
        navigation.setAttribute('aria-label', paginationTranslations.navigation);

        const list = document.createElement('ul');
        list.className = 'pagination-list';

        const addButton = (label, content, targetPage, settings = {}) => {
            const item = document.createElement('li');
            const button = document.createElement('button');
            button.type = 'button';
            button.className = `pagination-button ${settings.className || ''}`.trim();
            button.setAttribute('aria-label', label);
            button.disabled = settings.disabled || false;
            if (settings.current) {
                button.classList.add('active');
                button.setAttribute('aria-current', 'page');
            }
            if (settings.html) button.innerHTML = content;
            else button.textContent = content;
            button.addEventListener('click', () => onPageChange(targetPage));
            item.appendChild(button);
            list.appendChild(item);
        };

        addButton(
            paginationTranslations.previousPage,
            '<i class="ph ph-regular ph-caret-left" aria-hidden="true"></i>',
            page - 1,
            { disabled: page === 1, html: true }
        );

        for (let number = 1; number <= totalPages; number += 1) {
            addButton(
                replacePlaceholders(paginationTranslations.goToPage, { number }),
                String(number),
                number,
                { current: number === page }
            );
        }

        addButton(
            paginationTranslations.nextPage,
            '<i class="ph ph-regular ph-caret-right" aria-hidden="true"></i>',
            page + 1,
            { disabled: page === totalPages, html: true }
        );

        navigation.appendChild(list);
        container.insertAdjacentElement('afterend', navigation);
        paginationElement = navigation;
    }

    function updateEmptyState(projects, suggestion) {
        const shouldShow = projects.length === 0;
        noResults.classList.toggle('no-results-visible', shouldShow);
        noResults.classList.toggle('no-results-hidden', !shouldShow);

        const suggestionButton = noResults.querySelector('[data-search-suggestion]');
        if (suggestionButton) {
            suggestionButton.hidden = !suggestion;
            suggestionButton.textContent = suggestion
                ? replacePlaceholders(translations.didYouMean, { suggestion })
                : '';
            suggestionButton.onclick = suggestion ? () => onSuggestion(suggestion) : null;
        }

    }

    function updateResultStatus(count, shouldShow) {
        resultStatus.hidden = !shouldShow;
        if (!shouldShow) {
            resultStatus.textContent = '';
            return;
        }

        resultStatus.textContent = count === 1
            ? translations.resultCountOne
            : replacePlaceholders(translations.resultCountMany, { count });
    }

    function render(projects, requestedPage, suggestion = null, showResultCount = false) {
        const totalPages = Math.max(1, Math.ceil(projects.length / PROJECTS_PER_PAGE));
        const page = Math.min(Math.max(requestedPage, 1), totalPages);
        const start = (page - 1) * PROJECTS_PER_PAGE;
        const visibleProjects = projects.slice(start, start + PROJECTS_PER_PAGE);

        container.setAttribute('aria-busy', 'true');
        container.replaceChildren(...visibleProjects.map(createProjectCard));
        container.setAttribute('aria-busy', 'false');
        updateEmptyState(projects, suggestion);
        updateResultStatus(projects.length, showResultCount);
        createPagination(page, totalPages);

        return { page, totalPages };
    }

    function renderError() {
        container.setAttribute('aria-busy', 'false');
        container.replaceChildren();
        clearPagination();
        resultStatus.hidden = false;
        resultStatus.textContent = translations.catalogUnavailable;
        noResults.classList.remove('no-results-hidden');
        noResults.classList.add('no-results-visible');
        const message = noResults.querySelector('.no-results-text');
        if (message) message.textContent = translations.catalogUnavailable;
    }

    return { render, renderError };
}
