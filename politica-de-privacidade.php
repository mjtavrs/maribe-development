<?php
require_once __DIR__ . '/src/php/functions.php';

$currentLang = getCurrentLanguage();
$langAttribute = $currentLang === 'pt' ? 'pt-br' : ($currentLang === 'en' ? 'en-US' : 'es-ES');
$currentPage = 'politica';
$lastUpdateDate = '2026-09-11';
$updateDate = formatDate($currentLang, $lastUpdateDate);
$privacySections = t('privacy.sections');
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
    <meta name="author" content="Marcos Tavares" />
    <meta name="description" content="<?php echo htmlspecialchars(t('privacy.metaDescription'), ENT_QUOTES, 'UTF-8'); ?>" />

    <?php
    require_once __DIR__ . '/src/php/openGraph.php';
    $pageTitle = t('privacy.title') . ' • maribe arquitetura';
    echo generateOpenGraphTags($pageTitle, t('privacy.metaDescription'), 'assets/images/public/logo_home.webp');
    echo generateCanonicalTag();
    ?>

    <title><?php echo htmlspecialchars(t('privacy.title'), ENT_QUOTES, 'UTF-8'); ?> • maribe arquitetura</title>
    <link rel="shortcut icon" href="/favicon.png" type="image/x-icon">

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
    <link rel="stylesheet" href="<?php echo htmlspecialchars(versionedAssetUrl('styles/pages/privacyPolicies/privacyPolicies.css'), ENT_QUOTES, 'UTF-8'); ?>" />

    <script src="<?php echo htmlspecialchars(versionedAssetUrl('src/js/cookiePopup.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    <script src="<?php echo htmlspecialchars(versionedAssetUrl('src/js/languageSelector.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>

    <?php
    echo generateLocalBusinessSchema($currentLang);

    $breadcrumbs = [
        ['name' => t('menu.home'), 'url' => url('index', $currentLang)],
        ['name' => t('privacy.title'), 'url' => url('politica-de-privacidade', $currentLang)]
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
            $pageTitle = t('privacy.title');
            $pageDescription = t('privacy.description');
            include 'includes/pageInfo.php';
            ?>
            <div id="policies">
                <span>
                    <?php echo htmlspecialchars(t('privacy.lastUpdate'), ENT_QUOTES, 'UTF-8'); ?>:
                    <?php echo htmlspecialchars($updateDate, ENT_QUOTES, 'UTF-8'); ?>
                </span>

                <?php if (is_array($privacySections)): ?>
                    <?php foreach ($privacySections as $section): ?>
                        <?php if (!is_array($section) || empty($section['title'])) continue; ?>
                        <section class="policy">
                            <h2><?php echo htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
                            <div class="policyInfo">
                                <?php foreach (($section['paragraphs'] ?? []) as $paragraph): ?>
                                    <p><?php echo htmlspecialchars($paragraph, ENT_QUOTES, 'UTF-8'); ?></p>
                                <?php endforeach; ?>

                                <?php if (!empty($section['items']) && is_array($section['items'])): ?>
                                    <ul>
                                        <?php foreach ($section['items'] as $item): ?>
                                            <li>
                                                <?php if (is_array($item)): ?>
                                                    <strong><?php echo htmlspecialchars($item['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>:</strong>
                                                    <?php echo htmlspecialchars($item['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                                                <?php else: ?>
                                                    <?php echo htmlspecialchars($item, ENT_QUOTES, 'UTF-8'); ?>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>

                                <?php if (!empty($section['closing'])): ?>
                                    <p><?php echo htmlspecialchars($section['closing'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <?php endif; ?>

                                <?php if (!empty($section['contactEmail'])): ?>
                                    <p>
                                        <strong><?php echo htmlspecialchars($section['contactLabel'] ?? '', ENT_QUOTES, 'UTF-8'); ?>:</strong>
                                        <a href="mailto:<?php echo htmlspecialchars($section['contactEmail'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php echo htmlspecialchars($section['contactEmail'], ENT_QUOTES, 'UTF-8'); ?>
                                        </a>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </section>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
        <?php include 'includes/footer.php'; ?>
    </div>
    <?php include 'includes/accessibilityWidget.php'; ?>
    <?php include 'includes/scrollToTop.php'; ?>
</body>

</html>
