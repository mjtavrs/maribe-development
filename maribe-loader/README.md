# Loading da Maribe — ciclo de 1 segundo

Este pacote contém a animação aprovada no playground, acelerada para 1.000 ms por ciclo. A logo mantém as seis cores do SVG fornecido, aparece por peças, termina na bolinha central e reinicia suavemente. O loading mostra somente o símbolo sobre o fundo desfocado.

## Arquivos

- `MaribeLoader.tsx`: componente React + TypeScript, com o SVG completo embutido e animação pela Web Animations API.
- `MaribeLoader.css`: overlay, centralização, névoa, desfoque e transição de entrada/saída.
- `preview.html`: demonstração independente; abra este arquivo no navegador para comparar a implementação com a referência visual.
- `maribe-original.svg`: SVG colorido original, preservado como referência.

Não é necessário instalar uma biblioteca de animação. O componente usa React já existente no projeto e APIs do navegador.

## Uso

Mova `MaribeLoader.tsx` e `MaribeLoader.css` para a pasta de componentes do projeto, mantendo os dois arquivos juntos. O componente importa seu CSS.

```tsx
import MaribeLoader from './components/MaribeLoader';

export function MinhaPagina({ isLoading }: { isLoading: boolean }) {
  return (
    <>
      <main aria-busy={isLoading}>
        {/* Conteúdo real da página. */}
      </main>

      <MaribeLoader
        loading={isLoading}
        durationMs={1000}
        blurPx={12}
        sizePx={278}
      />
    </>
  );
}
```

Para usar 800 ms, altere somente `durationMs={800}`. Valores intermediários, como `900`, também funcionam.

A duração é a de um ciclo da animação. A aplicação controla a permanência do overlay pela prop `loading`; quando o carregamento termina, defina-a como `false`. Não adicione um temporizador de um segundo para encerrar uma requisição que ainda está em andamento.

Mantenha o componente montado e altere sua prop `loading` para preservar a transição de saída de 200 ms. Renderizá-lo apenas com `{isLoading && <MaribeLoader ... />}` o desmontará imediatamente no fim da operação.

Se este loading bloquear a aplicação inteira, coloque-o como irmão do conteúdo principal. O estado `inert` do conteúdo, a sinalização `aria-busy` e qualquer bloqueio de rolagem devem acompanhar a estratégia já usada pela aplicação. O componente não modifica globalmente o foco, o scroll nem os atributos de outros elementos.

O tamanho `sizePx` corresponde à largura do SVG completo, incluindo as margens originais do desenho. O `viewBox` original é `0 0 1270 875`.

## Orientação para o Codex

Integre o componente de loading da Maribe neste projeto, usando `MaribeLoader.tsx`, `MaribeLoader.css` e `preview.html` como referência. Primeiro identifique o framework e o fluxo real de carregamento da página. Se o projeto usar outro framework, adapte a estrutura mantendo os mesmos paths do SVG, cores, ordem das peças, keyframes e aparência do overlay.

Use 1.000 ms como duração padrão do ciclo e preserve a possibilidade de configurar 800 ms. A animação deve permanecer em loop enquanto o carregamento real estiver ativo. Conecte a visibilidade ao estado existente de carregamento, contemplando a conclusão e o erro da operação, sem introduzir espera artificial.

Preserve os preenchimentos da marca: `#c56e51`, `#e2b79f`, `#c9d4d9`, `#e2e8eb`, `#e2af58` e `#9da882`. O desenho contém 15 peças independentes. A sequência termina no círculo central inferior. Não converta os preenchimentos em contornos e não adicione o texto visível “Carregando”.

Mantenha o símbolo centralizado, o fundo translúcido com desfoque de 12 px, a névoa discreta e a saída de 200 ms. A prévia contém uma página ilustrativa; integre apenas o loader ao site real. Os botões de pausar, concluir e repetir pertencem à demonstração.

Respeite a preferência de redução de movimento, mostrando a marca estática nesse caso. Garanta a limpeza das animações e dos listeners na desmontagem. Ajuste a importação de CSS e a camada do overlay à estrutura existente do projeto.

## Verificação

A geometria e os atributos de cor das 15 peças foram conferidos contra o SVG original. A sintaxe da animação do playground foi validada. A integração deve ser conferida no ambiente do projeto, inclusive o acionamento e o encerramento reais do loading, o tema utilizado pelo site e o comportamento em telas pequenas.
