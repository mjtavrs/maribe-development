# Contexto recente — Maribe

Atualizado em **11/10/2026**.

Este documento registra as mudanças realizadas em **10 e 11 de outubro de 2026**. Ele existe para preservar o contexto técnico quando o histórico do Cursor não estiver disponível.

## Ambiente e objetivo

- Projeto: site da Maribe.
- Hospedagem: Hostinger, com PHP e recursos limitados.
- Objetivo deste ciclo: aprimorar a busca de projetos e introduzir estados de carregamento úteis, acessíveis e leves, sem React, bibliotecas fuzzy, banco de dados ou novas requisições ao servidor.

## Como era antes

- A busca era sensível a acentos: `ape` não encontrava projetos com `apê`.
- A lógica estava dividida entre arquivos com responsabilidades duplicadas e eventos circulares.
- Busca, filtro e página não eram preservados de forma completa na URL e no histórico.
- Não havia sugestão para pequenos erros de digitação.
- A listagem e a página individual não tinham skeletons.
- Os formulários e a abertura de projetos não tinham um estado visual comum de carregamento.
- Não havia tratamento visual próprio para imagens de projeto que falhassem ao carregar.

## Implementado em 10/10/2026

### Busca de projetos

A busca foi reorganizada em três responsabilidades:

- `src/js/projectsCatalog.js`: estado da busca, eventos da interface, URL, histórico, filtros e paginação.
- `src/js/projectsSearch.js`: normalização, filtragem e sugestões por proximidade.
- `src/js/projectsRenderer.js`: cards, paginação e estados de resultado, vazio e erro.

Também foi criado `src/js/imageLoadingState.js` para centralizar os estados de carregamento e erro das imagens.

Principais melhorias:

- busca sem diferença entre maiúsculas e minúsculas;
- remoção de acentos Unicode, fazendo `ape` e `apê` produzirem o mesmo resultado;
- espaços repetidos e espaços nas extremidades são ignorados;
- consultas com várias palavras exigem que todas estejam presentes no conjunto formado por título e cidade;
- debounce de 200 ms durante a digitação;
- sugestão explícita “Você quis dizer…?” apenas quando não há resultados e a correção sugerida realmente encontra projetos;
- busca restrita a título e cidade;
- Ctrl/Cmd + K direciona o foco para a busca;
- Escape limpa a busca quando o campo está ativo;
- botão próprio para limpar somente o campo de pesquisa;
- anúncio acessível da quantidade de resultados;
- ausência de rolagem automática ao digitar ou trocar filtros;
- rolagem até os controles mantida somente ao trocar de página.

Os antigos eventos circulares `projectsSearch` e `projectsFilter` foram eliminados. Também foram removidos os arquivos antigos `src/js/projectsFilters.js` e `src/js/projectsInjector.js` após a migração de suas responsabilidades.

### URL e histórico

A página de projetos agora utiliza:

- `search` para a consulta;
- `filter` para `residencial` ou `comercial`;
- `page` para páginas posteriores à primeira.

Valores padrão são omitidos. A digitação usa `replaceState`, enquanto filtros e paginação usam `pushState`. Voltar e avançar no navegador restaura busca, filtro, página e resultados. Parâmetros inválidos e páginas fora do intervalo são corrigidos sem quebrar a interface.

### Loader da marca

O loader fornecido na pasta `maribe-loader/`, originalmente feito em React, foi adaptado para a estrutura atual do projeto:

- `includes/maribeLoader.php`: marca com as 15 peças em SVG inline;
- `styles/shared/maribeLoader.css`: apresentação, fundo, animações e redução de movimento;
- `src/js/maribeLoader.js`: controle de exibição, acessibilidade e restauração de estado.

O loader:

- aparece apenas quando a espera real ultrapassa 150 ms;
- é acionado após a validação bem-sucedida dos quatro formulários;
- é acionado no clique comum que abre um projeto;
- não aparece em formulário inválido, Ctrl/Cmd + clique, abertura em nova guia ou navegação externa;
- bloqueia interação enquanto está ativo com `inert` e `aria-busy`;
- impede envios duplicados;
- anuncia um status invisível traduzido;
- é restaurado corretamente em `pageshow`, inclusive ao voltar pelo cache de navegação;
- respeita `prefers-reduced-motion` e a redução de movimento do widget de acessibilidade.

Os formulários integrados são `contato.php`, `orcamento.php`, `proposta.php` e `contrato.php`.

### Skeletons e imagens

Foi criado `styles/shared/skeleton.css`.

Na listagem:

- seis espaços de cards são reservados inicialmente;
- a aparência do skeleton é atrasada em 150 ms para evitar flashes em conexões rápidas;
- cada capa mantém seu skeleton até terminar de carregar;
- imagens já presentes no cache aparecem imediatamente.

Na página individual:

- título, ficha e descrição reservam espaço durante a montagem;
- cada item da galeria mantém seu próprio skeleton até a imagem carregar;
- uma imagem com falha interrompe a animação, exibe uma mensagem traduzida e deixa de abrir o lightbox;
- animações desnecessárias fora da viewport são evitadas;
- redução de movimento desativa shimmer e pulsação.

### Traduções e cache

Foram acrescentadas chaves em português, inglês e espanhol para busca, resultados, sugestões, estados indisponíveis e mensagens invisíveis de carregamento.

Os módulos e suas dependências são carregados com `versionedAssetUrl()`, reduzindo o risco de a Hostinger ou o navegador manterem JavaScript e CSS antigos em cache.

## Refinamentos em 11/10/2026

### Estado vazio da busca

- A ação “Limpar busca e filtros” foi removida da interface e dos três dicionários.
- O botão que limpa somente a pesquisa continua disponível junto ao campo.
- A antiga composição de lupa e interrogações foi substituída por `assets/images/public/missing.svg`.
- A ilustração foi marcada como decorativa porque o texto visível já comunica o estado vazio.

### Correção da tradução em português

Foi corrigido o caso em que a página em português mostrava `0 proyectos encontrados`.

A causa era a variável global PHP `$translations`, que terminava apontando para o dicionário espanhol após a construção dos dados multilíngues enviados ao JavaScript. O dicionário do idioma atual passou a ser restaurado depois desse processo em `projetos.php`. A mesma proteção foi aplicada preventivamente em `projeto.php`.

### Contagem de resultados

A mensagem como `12 projetos encontrados` não é mais exibida ao abrir o catálogo nem ao usar apenas um filtro de categoria. Ela aparece somente quando existe uma pesquisa digitada, inclusive quando a pesquisa retorna zero resultados.

O status permanece disponível de maneira acessível quando é relevante, sem deixar espaço vazio na interface inicial.

### Botão “Solicitar orçamento”

O hover e o foco do botão passaram a seguir o mesmo padrão dos botões de envio dos formulários:

- preenchimento circular amarelo sobre a base vermelha;
- sombra e foco visível coerentes com o restante do site;
- comportamento adaptado quando a redução de movimento está ativa.

### Contraste e continuidade do loader

O fundo do loader recebeu uma camada cinza-quente translúcida sobre o bege e a marca ganhou uma sombra discreta. Isso melhora o contraste sem descaracterizar a paleta da Maribe.

A animação das peças também foi ajustada para começar a desmontagem antes do fim do ciclo. Isso remove a pausa estática perceptível que existia na própria animação.

Ainda pode existir um instante final em que a marca parece congelada: em uma navegação tradicional entre páginas PHP, o navegador preserva o último quadro do documento antigo enquanto conclui a troca. Remover completamente esse comportamento exigiria transformar a navegação em SPA/PJAX ou usar uma transição entre documentos, complexidade que não se justifica apenas para o loader.

## Arquivos deste ciclo

### Novos

- `includes/maribeLoader.php`
- `src/js/imageLoadingState.js`
- `src/js/maribeLoader.js`
- `src/js/projectsCatalog.js`
- `src/js/projectsRenderer.js`
- `styles/shared/maribeLoader.css`
- `styles/shared/skeleton.css`

### Modificados

- `contato.php`
- `contrato.php`
- `orcamento.php`
- `proposta.php`
- `projeto.php`
- `projetos.php`
- `src/js/formValidation.js`
- `src/js/projectsSearch.js`
- `src/js/selectedProject.js`
- `src/php/translations.php`
- `styles/pages/project/project.css`
- `styles/pages/projects/projects.css`

### Removidos

- `src/js/projectsFilters.js`
- `src/js/projectsInjector.js`

### Somente referência de desenvolvimento

- `maribe-loader/`

Essa pasta contém o protótipo recebido, incluindo arquivos React e materiais de demonstração. Ela não é usada em produção e não deve ser enviada à Hostinger.

### Alterações anteriores preservadas

Os arquivos abaixo já estavam modificados antes deste ciclo e pertencem ao trabalho anterior de formulários e e-mails:

- `src/php/budgetForm.php`
- `src/php/contactForm.php`
- `src/php/finalBudgetForm.php`
- `tests/php/formEmailTest.php`

Eles não devem ser descartados ao preparar o commit ou o envio para produção.

## Validações já executadas

- `php -l` nos arquivos PHP alterados: aprovado.
- `node --check` nos arquivos JavaScript novos ou alterados: aprovado.
- `php tests/php/formEmailTest.php`: aprovado.
- `php tests/php/privacyPreferencesTest.php`: aprovado.
- Rotas locais em português, inglês e espanhol, página individual e quatro formulários: HTTP 200.
- Busca, sugestões, traduções e galeria verificadas em navegador automatizado.
- Ausência de recursão, erro de módulos e novas requisições durante busca, filtro e paginação.
- Casos confirmados: `ape`, `apê`, `abraco`, `espaco`, `tete`, `RECIFE`, `praia carneiros`, `girasol` e `xyzabc`.

## Testes manuais ainda recomendados

Na raiz do projeto, iniciar o ambiente com:

```powershell
.\start-server.ps1
```

Depois, validar principalmente:

- loader e skeletons com cache desativado e rede limitada;
- retorno pelo botão Voltar, garantindo que o loader não permaneça preso;
- envio dos quatro formulários, usando dados claramente identificados como teste;
- URL, atualização, Voltar e Avançar com busca, filtro e paginação;
- redução de movimento pelo sistema e pelo widget de acessibilidade;
- layouts em 360 px, 768 px, 1024 px e 1368 px;
- textos e estados em português, inglês e espanhol;
- fallback de imagem quebrada, opcionalmente bloqueando uma imagem `.webp` nas ferramentas do navegador.

Ao terminar, encerrar o servidor com `Ctrl+C`.

## Implantação na Hostinger

Para levar este ciclo à produção:

1. Enviar os arquivos novos e modificados listados acima.
2. Remover da Hostinger `src/js/projectsFilters.js` e `src/js/projectsInjector.js`.
3. Confirmar que `assets/images/public/missing.svg` existe no servidor.
4. Não enviar a pasta `maribe-loader/`.
5. Não alterar nem expor valores de `maribe-config.php`.

Esta implementação não exige alteração de banco de dados nem nova dependência de servidor.

## Estado atual

- Nenhum commit foi criado por este ciclo.
- O envio desses arquivos à Hostinger ainda deve ser feito após a validação manual final.
- Nenhuma chave, senha ou configuração sensível foi registrada neste documento.
