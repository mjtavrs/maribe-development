<?php
// Inicia sessão ANTES de qualquer output
require_once __DIR__ . '/src/php/functions.php';

// Detecta e define o idioma
$currentLang = getCurrentLanguage();
$langAttribute = $currentLang === 'pt' ? 'pt-br' : ($currentLang === 'en' ? 'en-US' : 'es-ES');

// Define a página atual para o header
$currentPage = 'projetos';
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
    <meta name="description" content="<?php echo htmlspecialchars(t('projects.metaDescription'), ENT_QUOTES, 'UTF-8'); ?>" />
    <meta name="keywords" content="arquitetura, residencial, comercial, urbanismo, recife, pernambuco, maribe, escritório, consultoria, arquitetura residencial, arquitetura infantil, neuroarquitetura" />

    <?php
    // Open Graph Meta Tags
    require_once __DIR__ . '/src/php/openGraph.php';
    $pageTitle = t('projects.title') . ' • maribe arquitetura';
    echo generateOpenGraphTags($pageTitle, t('projects.metaDescription'), 'assets/images/public/logo_home.webp');
    
    // Canonical URL
    echo generateCanonicalTag();
    ?>

    <title><?php echo htmlspecialchars(t('projects.title'), ENT_QUOTES, 'UTF-8'); ?> • maribe arquitetura</title>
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
    <link rel="stylesheet" href="/styles/shared/forms.css" />
    <link rel="stylesheet" href="/styles/shared/toast.css" />
    <link rel="stylesheet" href="/styles/shared/scrollToTop.css" />
    <link rel="stylesheet" href="/styles/shared/accessibilityWidget.css" />
    <link rel="stylesheet" href="/styles/shared/contractDataExplanation.css" />
    <link rel="stylesheet" href="<?php echo htmlspecialchars(versionedAssetUrl('styles/shared/skeleton.css'), ENT_QUOTES, 'UTF-8'); ?>" />
    <link rel="stylesheet" href="<?php echo htmlspecialchars(versionedAssetUrl('styles/shared/maribeLoader.css'), ENT_QUOTES, 'UTF-8'); ?>" />
    <link rel="stylesheet" href="<?php echo htmlspecialchars(versionedAssetUrl('styles/pages/projects/projects.css'), ENT_QUOTES, 'UTF-8'); ?>" />

    <!-- Scripts -->
    <script>
        // Passa as traduções de paginação para o JavaScript
        window.paginationTranslations = {
            pt: {
                navigation: <?php 
                    $translations = loadTranslations('pt');
                    echo json_encode($translations['projects']['pagination']['navigation'] ?? 'Navegação de páginas', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                previousPage: <?php 
                    $translations = loadTranslations('pt');
                    echo json_encode($translations['projects']['pagination']['previousPage'] ?? 'Página anterior', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                nextPage: <?php 
                    $translations = loadTranslations('pt');
                    echo json_encode($translations['projects']['pagination']['nextPage'] ?? 'Próxima página', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                goToPage: <?php 
                    $translations = loadTranslations('pt');
                    echo json_encode($translations['projects']['pagination']['goToPage'] ?? 'Ir para página :number', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>
            },
            en: {
                navigation: <?php 
                    $translations = loadTranslations('en');
                    echo json_encode($translations['projects']['pagination']['navigation'] ?? 'Page navigation', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                previousPage: <?php 
                    $translations = loadTranslations('en');
                    echo json_encode($translations['projects']['pagination']['previousPage'] ?? 'Previous page', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                nextPage: <?php 
                    $translations = loadTranslations('en');
                    echo json_encode($translations['projects']['pagination']['nextPage'] ?? 'Next page', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                goToPage: <?php 
                    $translations = loadTranslations('en');
                    echo json_encode($translations['projects']['pagination']['goToPage'] ?? 'Go to page :number', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>
            },
            es: {
                navigation: <?php 
                    $translations = loadTranslations('es');
                    echo json_encode($translations['projects']['pagination']['navigation'] ?? 'Navegación de páginas', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                previousPage: <?php 
                    $translations = loadTranslations('es');
                    echo json_encode($translations['projects']['pagination']['previousPage'] ?? 'Página anterior', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                nextPage: <?php 
                    $translations = loadTranslations('es');
                    echo json_encode($translations['projects']['pagination']['nextPage'] ?? 'Página siguiente', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                goToPage: <?php 
                    $translations = loadTranslations('es');
                    echo json_encode($translations['projects']['pagination']['goToPage'] ?? 'Ir a la página :number', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>
            }
        };
        
        // Passa as traduções de aria labels para o JavaScript
        window.ariaLabelTranslations = {
            pt: {
                viewProjectDetails: <?php 
                    $translations = loadTranslations('pt');
                    echo json_encode($translations['projects']['ariaLabels']['viewProjectDetails'] ?? 'Ver detalhes do projeto :title', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                viewProjectDetailsWithCity: <?php 
                    $translations = loadTranslations('pt');
                    echo json_encode($translations['projects']['ariaLabels']['viewProjectDetailsWithCity'] ?? 'Ver detalhes do projeto :title em :city', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                projectArticle: <?php 
                    $translations = loadTranslations('pt');
                    echo json_encode($translations['projects']['ariaLabels']['projectArticle'] ?? 'Projeto :title', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>
            },
            en: {
                viewProjectDetails: <?php 
                    $translations = loadTranslations('en');
                    echo json_encode($translations['projects']['ariaLabels']['viewProjectDetails'] ?? 'View details of project :title', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                viewProjectDetailsWithCity: <?php 
                    $translations = loadTranslations('en');
                    echo json_encode($translations['projects']['ariaLabels']['viewProjectDetailsWithCity'] ?? 'View details of project :title in :city', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                projectArticle: <?php 
                    $translations = loadTranslations('en');
                    echo json_encode($translations['projects']['ariaLabels']['projectArticle'] ?? 'Project :title', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>
            },
            es: {
                viewProjectDetails: <?php 
                    $translations = loadTranslations('es');
                    echo json_encode($translations['projects']['ariaLabels']['viewProjectDetails'] ?? 'Ver detalles del proyecto :title', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                viewProjectDetailsWithCity: <?php 
                    $translations = loadTranslations('es');
                    echo json_encode($translations['projects']['ariaLabels']['viewProjectDetailsWithCity'] ?? 'Ver detalles del proyecto :title en :city', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                projectArticle: <?php 
                    $translations = loadTranslations('es');
                    echo json_encode($translations['projects']['ariaLabels']['projectArticle'] ?? 'Proyecto :title', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>
            }
        };
        
        // Passa as traduções de alt text para o JavaScript
        window.altTextTranslations = {
            pt: {
                projectCover: <?php 
                    $translations = loadTranslations('pt');
                    echo json_encode($translations['projects']['altText']['projectCover'] ?? 'Capa do projeto :title', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                projectCoverWithCity: <?php 
                    $translations = loadTranslations('pt');
                    echo json_encode($translations['projects']['altText']['projectCoverWithCity'] ?? 'Capa do projeto :title em :city', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                projectImage: <?php 
                    $translations = loadTranslations('pt');
                    echo json_encode($translations['projects']['altText']['projectImage'] ?? 'Imagem do projeto :title', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                projectImageNumber: <?php 
                    $translations = loadTranslations('pt');
                    echo json_encode($translations['projects']['altText']['projectImageNumber'] ?? 'Imagem :number de :total do projeto :title', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>
            },
            en: {
                projectCover: <?php 
                    $translations = loadTranslations('en');
                    echo json_encode($translations['projects']['altText']['projectCover'] ?? 'Cover of project :title', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                projectCoverWithCity: <?php 
                    $translations = loadTranslations('en');
                    echo json_encode($translations['projects']['altText']['projectCoverWithCity'] ?? 'Cover of project :title in :city', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                projectImage: <?php 
                    $translations = loadTranslations('en');
                    echo json_encode($translations['projects']['altText']['projectImage'] ?? 'Image of project :title', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                projectImageNumber: <?php 
                    $translations = loadTranslations('en');
                    echo json_encode($translations['projects']['altText']['projectImageNumber'] ?? 'Image :number of :total of project :title', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>
            },
            es: {
                projectCover: <?php 
                    $translations = loadTranslations('es');
                    echo json_encode($translations['projects']['altText']['projectCover'] ?? 'Portada del proyecto :title', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                projectCoverWithCity: <?php 
                    $translations = loadTranslations('es');
                    echo json_encode($translations['projects']['altText']['projectCoverWithCity'] ?? 'Portada del proyecto :title en :city', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                projectImage: <?php 
                    $translations = loadTranslations('es');
                    echo json_encode($translations['projects']['altText']['projectImage'] ?? 'Imagen del proyecto :title', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>,
                projectImageNumber: <?php 
                    $translations = loadTranslations('es');
                    echo json_encode($translations['projects']['altText']['projectImageNumber'] ?? 'Imagen :number de :total del proyecto :title', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                ?>
            }
        };
    </script>
    <?php $translations = loadTranslations($currentLang); ?>
    <script src="<?php echo htmlspecialchars(versionedAssetUrl('src/js/languageSelector.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    <script src="<?php echo htmlspecialchars(versionedAssetUrl('src/js/maribeLoader.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    <script type="module" src="<?php echo htmlspecialchars(versionedAssetUrl('src/js/projectsLayoutToggle.js'), ENT_QUOTES, 'UTF-8'); ?>" defer></script>
    <script type="module">
        import projects from <?php echo json_encode(versionedAssetUrl('src/js/projectsData.js'), JSON_UNESCAPED_SLASHES); ?>;
        import {
            filterProjects,
            findSearchSuggestion,
            normalizeSearchInput
        } from <?php echo json_encode(versionedAssetUrl('src/js/projectsSearch.js'), JSON_UNESCAPED_SLASHES); ?>;
        import { createProjectsRenderer } from <?php echo json_encode(versionedAssetUrl('src/js/projectsRenderer.js'), JSON_UNESCAPED_SLASHES); ?>;
        import { initProjectsCatalog } from <?php echo json_encode(versionedAssetUrl('src/js/projectsCatalog.js'), JSON_UNESCAPED_SLASHES); ?>;
        import { trackImageLoading } from <?php echo json_encode(versionedAssetUrl('src/js/imageLoadingState.js'), JSON_UNESCAPED_SLASHES); ?>;

        const currentLanguage = <?php echo json_encode($currentLang, JSON_UNESCAPED_SLASHES); ?>;
        initProjectsCatalog({
            projects,
            filterProjects,
            findSearchSuggestion,
            normalizeSearchInput,
            createRenderer: createProjectsRenderer,
            trackImageLoading,
            config: {
                projectPath: <?php echo json_encode(url('projeto', $currentLang), JSON_UNESCAPED_SLASHES); ?>,
                translations: <?php echo json_encode([
                    'clearSearch' => t('projects.clearSearch'),
                    'resultCountOne' => t('projects.resultCountOne'),
                    'resultCountMany' => t('projects.resultCountMany'),
                    'didYouMean' => t('projects.didYouMean'),
                    'catalogUnavailable' => t('projects.catalogUnavailable'),
                    'imageUnavailable' => t('projects.imageUnavailable')
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
                pagination: window.paginationTranslations[currentLanguage],
                aria: window.ariaLabelTranslations[currentLanguage],
                alt: window.altTextTranslations[currentLanguage]
            }
        });
    </script>
    <script src="<?php echo htmlspecialchars(versionedAssetUrl('src/js/cookiePopup.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    
    <?php
    // Schema.org JSON-LD
    echo generateLocalBusinessSchema($currentLang);
    echo generateWebSiteSchema($currentLang);
    
    // Breadcrumb Schema
    $breadcrumbs = [
        ['name' => function_exists('t') ? t('menu.home') : 'início', 'url' => url('index', $currentLang)],
        ['name' => function_exists('t') ? t('projects.title') : 'projetos', 'url' => url('projetos', $currentLang)]
    ];
    echo generateBreadcrumbSchema($breadcrumbs);
    ?>
</head>

<body>
    <?php include 'includes/cookiePopup.php'; ?>
    <div id="smoothOpening">
        <?php include 'includes/header.php'; ?>
        <main role="main">
            <?php
            $pageTitle = t('projects.title');
            $pageDescription = t('projects.description');
            include 'includes/pageInfo.php';
            ?>
            <div id="projectsSearchContainer">
                <div id="projectsSearchControls">
                    <div id="projectsSearchWrapper">
                        <i class="ph ph-regular ph-magnifying-glass" id="searchIcon"></i>
                        <label for="projectsSearchInput" class="visually-hidden">
                            <?php echo htmlspecialchars(t('projects.searchLabel'), ENT_QUOTES, 'UTF-8'); ?>
                        </label>
                        <input 
                            type="text" 
                            id="projectsSearchInput" 
                            data-placeholder-desktop="<?php echo htmlspecialchars(t('projects.searchPlaceholder'), ENT_QUOTES, 'UTF-8'); ?>"
                            data-placeholder-mobile="<?php echo htmlspecialchars(t('projects.searchPlaceholderMobile'), ENT_QUOTES, 'UTF-8'); ?>"
                            placeholder="<?php echo htmlspecialchars(t('projects.searchPlaceholder'), ENT_QUOTES, 'UTF-8'); ?>"
                            autocomplete="off"
                        >
                        <button
                            type="button"
                            id="projectsSearchClear"
                            class="projects-search-clear"
                            aria-label="<?php echo htmlspecialchars(t('projects.clearSearch'), ENT_QUOTES, 'UTF-8'); ?>"
                            title="<?php echo htmlspecialchars(t('projects.clearSearch'), ENT_QUOTES, 'UTF-8'); ?>"
                            hidden
                        >
                            <i class="ph ph-regular ph-x" aria-hidden="true"></i>
                        </button>
                        <span id="searchKeyboardHelper" class="search-helper"></span>
                    </div>
                    <div id="projectsLayoutToggle" role="group" aria-label="<?php echo htmlspecialchars(t('projects.layoutLabel', 'Visualização dos projetos'), ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="button" class="layout-toggle-button active" data-projects-layout="2" aria-pressed="true" aria-label="<?php echo htmlspecialchars(t('projects.layoutTwoColumns', 'Visualização em duas colunas'), ENT_QUOTES, 'UTF-8'); ?>" title="<?php echo htmlspecialchars(t('projects.layoutTwoColumns', 'Visualização em duas colunas'), ENT_QUOTES, 'UTF-8'); ?>">
                            <svg stroke="currentColor" fill="currentColor" stroke-width="0" viewBox="0 0 256 256" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M104,40H56A16,16,0,0,0,40,56v48a16,16,0,0,0,16,16h48a16,16,0,0,0,16-16V56A16,16,0,0,0,104,40Zm0,64H56V56h48v48Zm96-64H152a16,16,0,0,0-16,16v48a16,16,0,0,0,16,16h48a16,16,0,0,0,16-16V56A16,16,0,0,0,200,40Zm0,64H152V56h48v48Zm-96,32H56a16,16,0,0,0-16,16v48a16,16,0,0,0,16,16h48a16,16,0,0,0,16-16V152A16,16,0,0,0,104,136Zm0,64H56V152h48v48Zm96-64H152a16,16,0,0,0-16,16v48a16,16,0,0,0,16,16h48a16,16,0,0,0,16-16V152A16,16,0,0,0,200,136Zm0,64H152V152h48v48Z"></path></svg>
                        </button>
                        <button type="button" class="layout-toggle-button" data-projects-layout="3" aria-pressed="false" aria-label="<?php echo htmlspecialchars(t('projects.layoutThreeColumns', 'Visualização em três colunas'), ENT_QUOTES, 'UTF-8'); ?>" title="<?php echo htmlspecialchars(t('projects.layoutThreeColumns', 'Visualização em três colunas'), ENT_QUOTES, 'UTF-8'); ?>">
                            <svg stroke="currentColor" fill="currentColor" stroke-width="0" viewBox="0 0 320 256" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M88,40H40A16,16,0,0,0,24,56v48a16,16,0,0,0,16,16H88a16,16,0,0,0,16-16V56A16,16,0,0,0,88,40Zm0,64H40V56H88v48Zm96-64H136a16,16,0,0,0-16,16v48a16,16,0,0,0,16,16h48a16,16,0,0,0,16-16V56A16,16,0,0,0,184,40Zm0,64H136V56h48v48Zm96-64H232a16,16,0,0,0-16,16v48a16,16,0,0,0,16,16h48a16,16,0,0,0,16-16V56A16,16,0,0,0,280,40Zm0,64H232V56h48v48ZM88,136H40a16,16,0,0,0-16,16v48a16,16,0,0,0,16,16H88a16,16,0,0,0,16-16V152A16,16,0,0,0,88,136Zm0,64H40V152H88v48Zm96-64H136a16,16,0,0,0-16,16v48a16,16,0,0,0,16,16h48a16,16,0,0,0,16-16V152A16,16,0,0,0,184,136Zm0,64H136V152h48v48Zm96-64H232a16,16,0,0,0-16,16v48a16,16,0,0,0,16,16h48a16,16,0,0,0,16-16V152A16,16,0,0,0,280,136Zm0,64H232V152h48v48Z"></path></svg>
                        </button>
                    </div>
                </div>
                <div id="projectsFilters" role="group" aria-label="<?php echo htmlspecialchars(t('projects.filtersLabel', 'Filtros de projetos'), ENT_QUOTES, 'UTF-8'); ?>">
                    <button type="button" class="filter-button active" data-filter="todos" aria-pressed="true">
                        <?php echo htmlspecialchars(t('projects.filterAll', 'todos'), ENT_QUOTES, 'UTF-8'); ?>
                    </button>
                    <button type="button" class="filter-button" data-filter="residencial" aria-pressed="false">
                        <?php echo htmlspecialchars(t('projects.filterResidential', 'residencial'), ENT_QUOTES, 'UTF-8'); ?>
                    </button>
                    <button type="button" class="filter-button" data-filter="comercial" aria-pressed="false">
                        <?php echo htmlspecialchars(t('projects.filterCommercial', 'comercial'), ENT_QUOTES, 'UTF-8'); ?>
                    </button>
                </div>
            </div>
            <p id="projectsResultStatus" class="projects-result-status" role="status" aria-live="polite" aria-atomic="true" hidden></p>
            <h2 id="projectsListHeading" class="visually-hidden"><?php echo htmlspecialchars(t('projects.listHeading', 'Lista de projetos'), ENT_QUOTES, 'UTF-8'); ?></h2>
            <div id="projectsContainer" class="projects-layout-2" role="list" aria-labelledby="projectsListHeading" aria-busy="true">
                <?php for ($skeletonIndex = 0; $skeletonIndex < 6; $skeletonIndex++): ?>
                    <div class="project-card-skeleton skeleton-surface skeleton-visible" aria-hidden="true"></div>
                <?php endfor; ?>
            </div>
            <div id="noResultsMessage" class="no-results-hidden">
                <div class="no-results-icon-wrapper">
                    <img
                        src="<?php echo htmlspecialchars(versionedAssetUrl('assets/images/public/missing.svg'), ENT_QUOTES, 'UTF-8'); ?>"
                        class="no-results-illustration"
                        width="240"
                        height="240"
                        alt=""
                        aria-hidden="true"
                    >
                </div>
                <p class="no-results-text"><?php echo t('projects.noResultsMessage'); ?></p>
                <button type="button" class="no-results-suggestion" data-search-suggestion hidden></button>
                <a href="<?php echo htmlspecialchars(url('orcamento', $currentLang), ENT_QUOTES, 'UTF-8'); ?>" class="no-results-button">
                    <?php echo htmlspecialchars(t('projects.requestBudget'), ENT_QUOTES, 'UTF-8'); ?>
                </a>
            </div>
        </main>
        <?php include 'includes/footer.php'; ?>
    </div>
    <?php include 'includes/maribeLoader.php'; ?>
    <?php include 'includes/accessibilityWidget.php'; ?>
    <?php include 'includes/scrollToTop.php'; ?>
</body>

</html>
