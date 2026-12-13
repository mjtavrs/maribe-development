const localizedPageMap = {
    pt: {
        projeto: "projeto",
        projetos: "projetos",
        contato: "contato",
        orcamento: "orcamento",
        sobre: "sobre",
        contrato: "contrato",
        proposta: "proposta",
        "politica-de-privacidade": "politica-de-privacidade",
        sucesso: "sucesso",
        index: "index"
    },
    en: {
        projeto: "project",
        projetos: "projects",
        contato: "contact",
        orcamento: "budget",
        sobre: "about",
        contrato: "contract",
        proposta: "proposal",
        "politica-de-privacidade": "privacy-policy",
        sucesso: "success",
        index: "home"
    },
    es: {
        projeto: "proyecto",
        projetos: "proyectos",
        contato: "contacto",
        orcamento: "presupuesto",
        sobre: "sobre",
        contrato: "contrato",
        proposta: "propuesta",
        "politica-de-privacidade": "politica-de-privacidad",
        sucesso: "exito",
        index: "inicio"
    }
};

function normalizeAssetPath(path) {
    if (!path) return path;
    return path.startsWith("/") ? path : `/${path}`;
}

function slugify(text) {
    return String(text)
        .toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "") // remove acentos
        .replace(/[^a-z0-9]+/g, "-")     // não alfanumérico -> hífen
        .replace(/^-+|-+$/g, "");        // trim hífens
}

/**
 * Detecta o idioma atual baseado na URL
 */
function detectCurrentLanguage() {
    const pathname = window.location.pathname;
    const langMatch = pathname.match(/^\/(pt|en|es)\//);
    return langMatch ? langMatch[1] : 'pt';
}

function getLocalizedPagePath(page, lang = detectCurrentLanguage()) {
    return localizedPageMap[lang]?.[page] || page;
}

function getLocalizedUrl(page, lang = detectCurrentLanguage()) {
    return `${window.location.origin}/${lang}/${getLocalizedPagePath(page, lang)}`;
}

function normalizePathname(pathname) {
    return pathname.replace(/\/+$/, "") || "/";
}

function isPlainLeftClick(event) {
    return event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;
}

function cameFromProjectsListing(referrerUrl, fallbackUrl) {
    if (referrerUrl.origin !== fallbackUrl.origin) {
        return false;
    }

    const lang = detectCurrentLanguage();
    const referrerPath = normalizePathname(referrerUrl.pathname);
    const cleanProjectsPath = normalizePathname(fallbackUrl.pathname);
    const localizedLegacyPath = normalizePathname(`/${lang}/${getLocalizedPagePath("projetos", lang)}.php`);
    const rootLegacyPath = normalizePathname("/projetos.php");

    return referrerPath === cleanProjectsPath
        || referrerPath === localizedLegacyPath
        || referrerPath === rootLegacyPath;
}

/**
 * Obtém a descrição do projeto no idioma correto
 */
function getProjectDescription(project, lang) {
    if (typeof project.descricao === 'object' && project.descricao !== null) {
        return project.descricao[lang] || project.descricao.pt || '';
    }
    // Fallback para descrição antiga (string)
    return project.descricao || '';
}

/**
 * Gera alt text dinâmico para imagens de projetos
 * 
 * @param {string} type Tipo de alt text ('projectCover', 'projectCoverWithCity', 'projectImage', 'projectImageNumber')
 * @param {Object} project Dados do projeto
 * @param {number} imageNumber Número da imagem (para projectImageNumber)
 * @param {number} totalImages Total de imagens (para projectImageNumber)
 * @returns {string} Alt text traduzido
 */
function generateImageAltText(type, project, imageNumber = null, totalImages = null) {
    const lang = detectCurrentLanguage();
    
    // Verifica se as traduções estão disponíveis
    if (!window.altTextTranslations || !window.altTextTranslations[lang]) {
        // Fallback em português
        if (type === 'projectImageNumber' && imageNumber !== null && totalImages !== null) {
            return `Imagem ${imageNumber} de ${totalImages} do projeto ${project.titulo}`;
        } else if (type === 'projectCoverWithCity' && project.cidade) {
            return `Capa do projeto ${project.titulo} em ${project.cidade}`;
        } else if (type === 'projectCover') {
            return `Capa do projeto ${project.titulo}`;
        } else {
            return `Imagem do projeto ${project.titulo}`;
        }
    }
    
    const templates = window.altTextTranslations[lang];
    let template = '';
    
    if (type === 'projectImageNumber' && imageNumber !== null && totalImages !== null) {
        template = templates.projectImageNumber || 'Imagem :number de :total do projeto :title';
        return template.replace(':number', imageNumber).replace(':total', totalImages).replace(':title', project.titulo);
    } else if (type === 'projectCoverWithCity' && project.cidade) {
        template = templates.projectCoverWithCity || 'Capa do projeto :title em :city';
        return template.replace(':title', project.titulo).replace(':city', project.cidade);
    } else if (type === 'projectCover') {
        template = templates.projectCover || 'Capa do projeto :title';
        return template.replace(':title', project.titulo);
    } else {
        template = templates.projectImage || 'Imagem do projeto :title';
        return template.replace(':title', project.titulo);
    }
}
export function initSelectedProject(projects, trackImageLoading, imageUnavailableText) {
    // Obtém o ID do projeto da URL
    const urlParams = new URLSearchParams(window.location.search);
    const projectId = parseInt(urlParams.get("id"));
    const projectSlug = urlParams.get("name");
    
    // Só redireciona se não houver slug e também não houver um ID válido
    if ((!projectSlug || projectSlug.trim() === "") && (!projectId || isNaN(projectId))) {
        redirectToProjects();
        return;
    }
    
    // Busca o projeto pelo ID
    let project = null;
    if (projectSlug) {
        project = projects.find((p) => slugify(p.titulo) === projectSlug);
    }
    if (!project && projectId) {
        project = projects.find((p) => p.id === projectId);
    }
    
    // Valida se o projeto existe
    if (!project) {
        redirectToProjects();
        return;
    }
    
    // Valida se os elementos necessários existem no DOM
    const projectImagesContainer = document.getElementById("projectImages");
    
    // Elementos da ficha do projeto
    const projectInfoTitleElement = document.getElementById("projectInfoTitle");
    const projectInfoLocationElement = document.getElementById("projectInfoLocation");
    const projectInfoYearElement = document.getElementById("projectInfoYear");
    const projectInfoTypeElement = document.getElementById("projectInfoType");
    const projectInfoPhotosByItemElement = document.getElementById("projectInfoPhotosByItem");
    const projectInfoPhotosByElement = document.getElementById("projectInfoPhotosBy");
    const projectInfoDescriptionElement = document.getElementById("projectInfoDescription");
    
    if (!projectImagesContainer) {
        console.error("Container de imagens não encontrado no DOM");
        return;
    }
    
    if (!projectInfoTitleElement || !projectInfoLocationElement || !projectInfoYearElement || !projectInfoTypeElement || !projectInfoPhotosByItemElement || !projectInfoPhotosByElement || !projectInfoDescriptionElement) {
        console.error("Elementos da ficha do projeto não encontrados no DOM");
        return;
    }
    
    // Define o título da página
    document.title = `${project.titulo} • maribe arquitetura`;
    
    // Detecta o idioma atual da URL
    const currentLang = detectCurrentLanguage();
    
    // Traduz o tipo do projeto
    const typeTranslations = {
        'pt': {
            'residencial': 'residencial',
            'comercial': 'comercial'
        },
        'en': {
            'residencial': 'residential',
            'comercial': 'commercial'
        },
        'es': {
            'residencial': 'residencial',
            'comercial': 'comercial'
        }
    };
    
    const translatedType = typeTranslations[currentLang]?.[project.tipo] || project.tipo;
    
    // Obtém a descrição no idioma correto
    const projectDescription = getProjectDescription(project, currentLang);
    
    // Preenche a ficha do projeto
    projectInfoTitleElement.textContent = project.titulo;
    projectInfoLocationElement.textContent = project.cidade;
    projectInfoYearElement.textContent = project.ano;
    projectInfoTypeElement.textContent = translatedType;
    if (typeof project.fotosPor === "string" && project.fotosPor.trim() !== "") {
        projectInfoPhotosByElement.textContent = project.fotosPor.trim();
        projectInfoPhotosByItemElement.hidden = false;
        projectInfoPhotosByItemElement.style.display = "";
    } else {
        projectInfoPhotosByElement.textContent = "";
        projectInfoPhotosByItemElement.hidden = true;
        projectInfoPhotosByItemElement.style.display = "none";
    }
    projectInfoDescriptionElement.textContent = projectDescription;
    [
        projectInfoTitleElement,
        projectInfoLocationElement,
        projectInfoYearElement,
        projectInfoTypeElement,
        projectInfoPhotosByElement,
        projectInfoDescriptionElement
    ].forEach(element => element.classList.remove('skeleton-surface', 'skeleton-text', 'skeleton-visible'));
    projectInfoTitleElement.closest('.project-info-content')?.setAttribute('aria-busy', 'false');
    
    // Configura os botões de compartilhamento
    setupBackToProjectsLink();
    setupShareButtons(project);
    
    // Configura o lightbox com traduções dinâmicas
    const lang = detectCurrentLanguage();
    if (window.lightboxTranslations && window.lightboxTranslations[lang] && window.lightbox) {
        window.lightbox.option({
            albumLabel: window.lightboxTranslations[lang].imageCount
        });
    }
    
    // Valida se existem fotos do projeto
    if (!project.outrasFotos || project.outrasFotos.length === 0) {
        console.warn("Projeto não possui fotos", project);
        projectImagesContainer.replaceChildren();
        projectImagesContainer.setAttribute('aria-busy', 'false');
        return;
    }
    
    // Cria os elementos das imagens
    let imageIndex = 1;
    const totalImages = project.outrasFotos.length;
    
    projectImagesContainer.replaceChildren();
    project.outrasFotos.forEach((imageUrl) => {
        const normalized = normalizeAssetPath(imageUrl);
        const imageWrapper = document.createElement("div");
        const imageLink = document.createElement("a");
        imageWrapper.setAttribute('role', 'listitem');
        
        // Configura o link da imagem
        imageLink.href = normalized;
        imageLink.setAttribute("data-lightbox", "fotos");
        
        // Gera alt text dinâmico para usar como título no lightbox
        const altText = generateImageAltText('projectImageNumber', project, imageIndex, totalImages);
        imageLink.setAttribute("data-title", altText);
        imageLink.setAttribute("aria-label", altText);
        
        // Cria o elemento da imagem
        const image = document.createElement("img");
        image.src = normalized;
        image.alt = altText;
        image.title = project.titulo;
        
        // Adiciona lazy loading para melhor performance
        image.loading = "lazy";
        image.decoding = "async";
        
        // Monta a estrutura
        imageLink.appendChild(image);
        imageWrapper.appendChild(imageLink);
        projectImagesContainer.appendChild(imageWrapper);
        trackImageLoading(image, imageWrapper, () => {
            image.remove();
            imageLink.removeAttribute('href');
            imageLink.removeAttribute('data-lightbox');
            imageLink.removeAttribute('data-title');
            imageLink.removeAttribute('title');
            imageLink.removeAttribute('aria-label');
            imageLink.classList.add('project-image-unavailable');
            imageLink.setAttribute('aria-disabled', 'true');
            const errorMessage = document.createElement('span');
            errorMessage.textContent = imageUnavailableText;
            imageLink.replaceChildren(errorMessage);
        });
        
        imageIndex++;
    });
    projectImagesContainer.setAttribute('aria-busy', 'false');
}

/**
 * Redireciona para a página de projetos quando o projeto não é encontrado
 */
function redirectToProjects() {
    window.location.href = getLocalizedUrl("projetos");
}

/**
 * Gera URL sem .php no formato /pt/projeto?name=...
 */
function getCleanUrl() {
    const url = new URL(window.location.href);
    const pathname = url.pathname;
    const searchParams = url.searchParams;
    
    // Extrai o idioma da URL (pt, en, es)
    const langMatch = pathname.match(/^\/(pt|en|es)\//);
    const lang = langMatch ? langMatch[1] : 'pt';
    
    // Remove .php se existir e extrai o nome da página
    let page = pathname.replace(/^\/(pt|en|es)\//, '').replace(/\.php$/, '');
    
    // Mapeia nomes de páginas para URLs em diferentes idiomas
    const pathMap = {
        'pt': {
            'projeto': 'projeto',
            'projetos': 'projetos',
            'contato': 'contato',
            'orcamento': 'orcamento',
            'sobre': 'sobre',
            'contrato': 'contrato',
            'proposta': 'proposta',
            'politica-de-privacidade': 'politica-de-privacidade',
            'sucesso': 'sucesso',
            'index': 'index'
        },
        'en': {
            'projeto': 'project',
            'projetos': 'projects',
            'contato': 'contact',
            'orcamento': 'budget',
            'sobre': 'about',
            'contrato': 'contract',
            'proposta': 'proposal',
            'politica-de-privacidade': 'privacy-policy',
            'sucesso': 'success',
            'index': 'home'
        },
        'es': {
            'projeto': 'proyecto',
            'projetos': 'proyectos',
            'contato': 'contacto',
            'orcamento': 'presupuesto',
            'sobre': 'sobre',
            'contrato': 'contrato',
            'proposta': 'propuesta',
            'politica-de-privacidade': 'politica-de-privacidad',
            'sucesso': 'exito',
            'index': 'inicio'
        }
    };
    
    // Mapeia a página para o formato correto do idioma
    const mappedPage = pathMap[lang][page] || page;
    
    // Reconstrói a URL sem .php
    const cleanPath = `/${lang}/${mappedPage}`;
    const queryString = searchParams.toString();
    const cleanUrl = `${url.origin}${cleanPath}${queryString ? '?' + queryString : ''}`;
    
    return cleanUrl;
}

/**
 * Configura o retorno contextual para a listagem de projetos
 */
function setupBackToProjectsLink() {
    const backToProjectsLink = document.getElementById("backToProjects");

    if (!backToProjectsLink || !document.referrer) {
        return;
    }

    let fallbackUrl;
    let referrerUrl;

    try {
        fallbackUrl = new URL(backToProjectsLink.href, window.location.origin);
        referrerUrl = new URL(document.referrer);
    } catch {
        return;
    }

    if (!cameFromProjectsListing(referrerUrl, fallbackUrl)) {
        return;
    }

    backToProjectsLink.addEventListener("click", (event) => {
        if (!isPlainLeftClick(event) || window.history.length <= 1) {
            return;
        }

        event.preventDefault();
        window.history.back();
    });
}

/**
 * Configura os botões de compartilhamento
 */
function setupShareButtons(project) {
    const shareWhatsAppButton = document.getElementById("shareWhatsApp");
    const shareEmailButton = document.getElementById("shareEmail");
    const shareNativeButton = document.getElementById("shareNative");
    
    if (!shareWhatsAppButton || !shareEmailButton) {
        return;
    }
    
    // Detecta o idioma atual
    const currentLang = detectCurrentLanguage();
    
    // URL limpa sem .php
    const currentUrl = getCleanUrl();
    
    // Obtém as traduções de compartilhamento
    const translations = window.shareTranslations && window.shareTranslations[currentLang] 
        ? window.shareTranslations[currentLang] 
        : window.shareTranslations && window.shareTranslations.pt 
        ? window.shareTranslations.pt 
        : null;
    
    if (!translations) {
        console.warn("Traduções de compartilhamento não encontradas");
        return;
    }
    
    // Obtém a descrição para o email (usa o idioma atual)
    const emailDescription = getProjectDescription(project, currentLang);
    
    // Valida e obtém os templates de tradução (com fallback para português)
    const whatsAppTemplate = translations.whatsAppMessage || 
        (window.shareTranslations && window.shareTranslations.pt && window.shareTranslations.pt.whatsAppMessage) ||
        'Confira este projeto: :title - :url';
    
    const emailSubjectTemplate = translations.emailSubject || 
        (window.shareTranslations && window.shareTranslations.pt && window.shareTranslations.pt.emailSubject) ||
        'Projeto: :title';
    
    const emailBodyTemplate = translations.emailBody || 
        (window.shareTranslations && window.shareTranslations.pt && window.shareTranslations.pt.emailBody) ||
        'Confira este projeto da maribe arquitetura:\n\n:title\n:description\n\n:url';
    
    const nativeLabel = translations.nativeLabel ||
        (window.shareTranslations && window.shareTranslations.pt && window.shareTranslations.pt.nativeLabel) ||
        'Compartilhar no dispositivo';

    const nativeText = translations.nativeText ||
        (window.shareTranslations && window.shareTranslations.pt && window.shareTranslations.pt.nativeText) ||
        'Confira este projeto da maribe arquitetura.';
    
    // Substitui os placeholders nos templates de tradução
    const whatsappMessage = whatsAppTemplate
        .replace(':title', project.titulo || '')
        .replace(':url', currentUrl);
    
    const emailSubject = emailSubjectTemplate
        .replace(':title', project.titulo || '');
    
    const emailBody = emailBodyTemplate
        .replace(':title', project.titulo || '')
        .replace(':description', emailDescription || '')
        .replace(':url', currentUrl);
    
    // Link do WhatsApp - codifica apenas a mensagem completa uma vez
    shareWhatsAppButton.href = `https://wa.me/?text=${encodeURIComponent(whatsappMessage)}`;
    
    // Link de e-mail
    shareEmailButton.href = `mailto:?subject=${encodeURIComponent(emailSubject)}&body=${encodeURIComponent(emailBody)}`;

    if (!shareNativeButton) {
        return;
    }

    const mobileShareBreakpoint = window.matchMedia("(max-width: 1023px)");
    const nativeShareData = {
        title: project.titulo || '',
        text: nativeText,
        url: currentUrl
    };

    function updateNativeShareAvailability() {
        const canUseNativeShare = typeof navigator.share === "function" && mobileShareBreakpoint.matches;

        shareNativeButton.hidden = !canUseNativeShare;
        shareNativeButton.classList.toggle("is-share-native-visible", canUseNativeShare);
        shareNativeButton.setAttribute("aria-hidden", String(!canUseNativeShare));
        shareNativeButton.setAttribute("aria-label", nativeLabel);
        shareNativeButton.setAttribute("title", nativeLabel);
    }

    shareNativeButton.onclick = async function () {
        if (shareNativeButton.hidden || typeof navigator.share !== "function") {
            return;
        }

        try {
            await navigator.share(nativeShareData);
        } catch (error) {
            if (error && error.name === "AbortError") {
                return;
            }
        }
    };

    if (typeof mobileShareBreakpoint.addEventListener === "function") {
        mobileShareBreakpoint.addEventListener("change", updateNativeShareAvailability);
    } else if (typeof mobileShareBreakpoint.addListener === "function") {
        mobileShareBreakpoint.addListener(updateNativeShareAvailability);
    }

    updateNativeShareAvailability();
}
