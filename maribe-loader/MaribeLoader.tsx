"use client";

import { useEffect, useRef, type CSSProperties } from "react";
import "./MaribeLoader.css";

export interface MaribeLoaderProps {
  /** A aplicação controla este estado de acordo com o carregamento real. */
  loading: boolean;
  /** Duração de cada ciclo, em ms. Use 800, 900 ou 1000 para a versão rápida. */
  durationMs?: number;
  /** Intensidade do desfoque aplicado ao conteúdo atrás do overlay. */
  blurPx?: number;
  /** Largura da caixa SVG, incluindo as margens internas originais da marca. */
  sizePx?: number;
  /** Classe adicional aplicada somente ao overlay. */
  className?: string;
}

// Índices baseados em 1, na ordem das 15 peças extraídas do SVG original.
// A peça 2 é o círculo e acende por último.
const PIECE_ORDER = [12, 10, 15, 14, 11, 9, 5, 6, 13, 7, 3, 4, 8, 1, 2] as const;
const EASING = "cubic-bezier(.4,0,.2,1)";

// Geometria e pintura preservadas do arquivo svgviewer-output.svg.
// Cada M absoluto inicia uma peça; não há subpaths de furos neste SVG.
const PIECES = [
  {
    "d": "M1092.5 217.16C1089.17 345.1 1085.83 473.03 1082.5 600.97C1031 577.48 979.5 553.99 928 530.5C931.83 463.83 935.67 397.17 939.5 330.5C990.5 292.72 1041.5 254.94 1092.5 217.16Z",
    "fill": "#c56e51",
    "stroke": "#c56e51",
    "strokeWidth": 0.25,
    "strokeLinejoin": "round",
    "fillRule": "evenodd"
  },
  {
    "d": "M634.75 592.52C675.87 591.79 687.76 649.26 650.73 666.25C645.71 668.55 640.03 669.72 634.5 669.7C593.88 669.52 581.78 612.99 618.61 596.14C623.63 593.84 629.24 592.61 634.75 592.52Z",
    "fill": "#c56e51",
    "stroke": "#c56e51",
    "strokeWidth": 0.25,
    "strokeLinejoin": "round",
    "fillRule": "evenodd"
  },
  {
    "d": "M902.31 184.5C852.49 258.06 802.67 331.61 752.84 405.17C752.84 351.21 752.84 297.26 752.84 243.3C802.67 223.7 852.49 204.1 902.31 184.5Z",
    "fill": "#e2b79f",
    "stroke": "#e2b79f",
    "strokeWidth": 0.25,
    "strokeLinejoin": "round",
    "fillRule": "evenodd"
  },
  {
    "d": "M907.65 206.86C907.65 303.08 907.65 399.29 907.65 495.51C858.71 471.51 809.77 447.5 760.83 423.5C809.77 351.29 858.71 279.07 907.65 206.86Z",
    "fill": "#e2b79f",
    "stroke": "#e2b79f",
    "strokeWidth": 0.25,
    "strokeLinejoin": "round",
    "fillRule": "evenodd"
  },
  {
    "d": "M501.5 273.88C516.84 276.76 532.17 279.63 547.51 282.5C562.88 314.17 578.25 345.83 593.62 377.5C584.87 380.54 574.71 380.83 565.57 382.31C545.23 385.62 524.89 389.07 504.5 392.03C497.52 393.05 490.53 394.18 483.57 395.31C480.8 395.76 477.84 397.01 475.5 395.55C484.17 354.99 492.83 314.44 501.5 273.88Z",
    "fill": "#e2b79f",
    "stroke": "#e2b79f",
    "strokeWidth": 0.25,
    "strokeLinejoin": "round",
    "fillRule": "evenodd"
  },
  {
    "d": "M726.22 429.5C698.98 468.97 671.74 508.44 644.5 547.92C603.64 501.11 562.78 454.31 521.92 407.5C528.24 406.02 535.95 408.25 542.5 408.89C557.52 410.38 572.5 412.21 587.5 413.85C617.5 417.14 647.5 420.52 677.5 423.8C692.69 425.46 711.69 426.07 726.22 429.5Z",
    "fill": "#c9d4d9",
    "stroke": "#c9d4d9",
    "strokeWidth": 0.25,
    "strokeLinejoin": "round",
    "fillRule": "evenodd"
  },
  {
    "d": "M744.5 453.03C777.37 469.9 808.4 490.4 837.64 512.91C844.97 518.55 852.06 524.45 859.15 530.38C862.5 533.18 866.5 535.96 868.95 539.5C803.69 552.17 738.43 564.83 673.16 577.5C672.21 574.86 675.18 571.56 676.59 569.1C680.84 561.7 685.23 554.37 689.46 546.96C701.78 525.34 714.5 503.95 726.93 482.39C731.41 474.62 738.89 459 744.5 453.03Z",
    "fill": "#c9d4d9",
    "stroke": "#c9d4d9",
    "strokeWidth": 0.25,
    "strokeLinejoin": "round",
    "fillRule": "evenodd"
  },
  {
    "d": "M960.4 560.5C962.36 581.13 963 601.78 963 622.5C963 633.14 963.31 643.92 962.11 654.5C956.67 655.22 951 654.22 945.5 654.02C933.82 653.6 922.16 652.9 910.5 652.18C871.52 649.78 832.45 648.86 793.5 646.21C775.52 644.98 757.49 644.61 739.5 643.55C731.78 643.1 721.92 644.38 714.78 641.5C719.02 628.39 723.26 615.28 727.5 602.16C733.23 600.33 739.45 599.76 745.37 598.68C758.05 596.36 770.75 594.11 783.43 591.76C818.08 585.34 852.78 579.05 887.46 572.8C904.12 569.8 920.79 566.83 937.43 563.73C944.58 562.4 953.31 559.28 960.4 560.5Z",
    "fill": "#c9d4d9",
    "stroke": "#c9d4d9",
    "strokeWidth": 0.25,
    "strokeLinejoin": "round",
    "fillRule": "evenodd"
  },
  {
    "d": "M511.5 445.3C541.26 477.7 571.02 510.1 600.78 542.5C585.25 586.5 569.73 630.5 554.2 674.5C541.63 627.63 529.07 580.76 516.5 533.89C467.16 530.09 417.81 526.3 368.47 522.5C416.15 496.77 463.82 471.03 511.5 445.3Z",
    "fill": "#e2e8eb",
    "stroke": "#e2e8eb",
    "strokeWidth": 0.25,
    "strokeLinejoin": "round",
    "fillRule": "evenodd"
  },
  {
    "d": "M327.5 531.97C365.64 539.81 403.78 547.66 441.92 555.5C420.13 595.5 398.34 635.5 376.55 675.5C332.77 668.17 289 660.83 245.22 653.5C272.65 612.99 300.07 572.48 327.5 531.97Z",
    "fill": "#e2e8eb",
    "stroke": "#e2e8eb",
    "strokeWidth": 0.25,
    "strokeLinejoin": "round",
    "fillRule": "evenodd"
  },
  {
    "d": "M470.5 559.71C478.83 562.38 487.17 565.06 495.5 567.74C499.26 600.33 503.02 632.91 506.78 665.5C475.18 675.83 443.59 686.17 412 696.5C431.5 650.9 451 605.3 470.5 559.71Z",
    "fill": "#e2e8eb",
    "stroke": "#e2e8eb",
    "strokeWidth": 0.25,
    "strokeLinejoin": "round",
    "fillRule": "evenodd"
  },
  {
    "d": "M271.94 178.49C271.94 304.16 271.94 429.83 271.94 555.5C245.13 568.33 218.31 581.17 191.5 594C189.4 586.26 190.26 577.54 189.82 569.5C189.01 554.52 188.76 539.48 187.8 524.5C184.94 480.23 184.65 435.78 181.8 391.5C180.36 369.2 180.18 346.81 178.76 324.5C178.29 317.18 178.24 309.83 177.78 302.5C177.51 298.28 176.11 292.74 177.18 288.62C177.88 285.93 181.64 282.98 183.47 280.96C188.54 275.36 193.42 269.57 198.44 263.92C215.98 244.19 233.79 224.51 250.71 204.24C255.99 197.91 261.54 191.71 267.05 185.59C268.48 184.01 269.97 182.47 271.34 180.84C271.78 180.31 272.15 179.63 272.66 179.16C272.98 178.87 274.19 178.55 273.76 178.48C273.16 178.37 272.38 178.9 271.94 178.49Z",
    "fill": "#e2af58",
    "stroke": "#e2af58",
    "strokeWidth": 0.25,
    "strokeLinejoin": "round",
    "fillRule": "evenodd"
  },
  {
    "d": "M716.5 305.3C721.75 339.7 727 374.1 732.25 408.5C691.58 398.17 650.9 387.83 610.22 377.5C645.65 353.43 681.07 329.36 716.5 305.3Z",
    "fill": "#e2af58",
    "stroke": "#e2af58",
    "strokeWidth": 0.25,
    "strokeLinejoin": "round",
    "fillRule": "evenodd"
  },
  {
    "d": "M457.84 245.5C457.84 311.51 457.84 377.51 457.84 443.52C403.52 399.18 349.2 354.84 294.88 310.5C296.09 293.66 297.29 276.81 298.5 259.97C351.61 255.14 404.73 250.32 457.84 245.5Z",
    "fill": "#9da882",
    "stroke": "#9da882",
    "strokeWidth": 0.25,
    "strokeLinejoin": "round",
    "fillRule": "evenodd"
  },
  {
    "d": "M295.5 329.09C346.9 372.23 398.3 415.36 449.7 458.5C397.97 468.67 346.23 478.83 294.5 489C293.05 483.6 293.83 477.18 293.83 471.5C293.83 459.84 294.12 448.16 294.16 436.5C294.25 412.83 294.37 389.16 294.99 365.5C295.3 353.52 293.84 340.93 295.5 329.09Z",
    "fill": "#9da882",
    "stroke": "#9da882",
    "strokeWidth": 0.25,
    "strokeLinejoin": "round",
    "fillRule": "evenodd"
  }
] as const;

type LoaderStyle = CSSProperties & {
  "--maribe-loader-blur": string;
  "--maribe-loader-size": string;
};

/**
 * Loader de tela inteira, sem texto visível e sem alterar as cores da marca.
 *
 * Mantenha o componente montado para que o fade de saída seja exibido:
 *   <MaribeLoader loading={isLoading} durationMs={1000} />
 *
 * A aplicação deve controlar `loading` e aplicar `aria-busy` / `inert` ao
 * conteúdo quando apropriado. Posicione este componente FORA da região inert,
 * preferencialmente como irmão do conteúdo no layout raiz. Ancestrais com
 * transform/filter/contain podem restringir um elemento position: fixed.
 * Não há temporizador artificial de carregamento, scroll-lock ou foco global.
 */
export function MaribeLoader({
  loading,
  durationMs = 1000,
  blurPx = 12,
  sizePx = 278,
  className,
}: MaribeLoaderProps) {
  const overlayRef = useRef<HTMLDivElement>(null);
  const cycleDuration = Number.isFinite(durationMs) && durationMs > 0 ? durationMs : 1000;
  const blur = Number.isFinite(blurPx) ? Math.max(0, blurPx) : 12;
  const size = Number.isFinite(sizePx) && sizePx > 0 ? sizePx : 278;

  useEffect(() => {
    const overlay = overlayRef.current;
    if (!overlay) return;

    // Todas as APIs do browser são acessadas após a montagem: seguro para SSR.
    const mediaQuery = typeof window.matchMedia === "function"
      ? window.matchMedia("(prefers-reduced-motion: reduce)")
      : null;
    const paths = Array.from(
      overlay.querySelectorAll<SVGPathElement>(".maribe-loader__piece"),
    );
    let animations: Animation[] = [];

    function cancelAnimations() {
      for (const animation of animations) animation.cancel();
      animations = [];
    }

    function synchronizeMotion() {
      cancelAnimations();
      const canAnimate = paths.every((path) => typeof path.animate === "function");
      const animate = loading && !mediaQuery?.matches && canAnimate;
      overlay!.dataset.motion = animate ? "animated" : "static";
      if (!animate) return;

      animations = paths.map((path, index) => {
        const rank = PIECE_ORDER.findIndex((piece) => piece === index + 1);
        const start = 0.055 + rank * 0.024;
        return path.animate([
          { opacity: 0.18, offset: 0 },
          { opacity: 0.18, offset: start, easing: EASING },
          { opacity: 1, offset: start + 0.13 },
          { opacity: 1, offset: 0.72, easing: EASING },
          { opacity: 0.18, offset: 0.96 },
          { opacity: 0.18, offset: 1 },
        ], {
          duration: cycleDuration,
          iterations: Infinity,
          fill: "both",
        });
      });
    }

    synchronizeMotion();
    mediaQuery?.addEventListener("change", synchronizeMotion);

    // Evita animações/listeners duplicados inclusive no React Strict Mode.
    return () => {
      mediaQuery?.removeEventListener("change", synchronizeMotion);
      cancelAnimations();
    };
  }, [loading, cycleDuration]);

  const style: LoaderStyle = {
    "--maribe-loader-blur": `${blur}px`,
    "--maribe-loader-size": `${size}px`,
  };

  return (
    <>
      <div
        ref={overlayRef}
        className={["maribe-loader", className].filter(Boolean).join(" ")}
        data-active={loading ? "true" : "false"}
        aria-hidden="true"
        style={style}
      >
        <div className="maribe-loader__haze" />
        <svg
          className="maribe-loader__logo"
          xmlns="http://www.w3.org/2000/svg"
          viewBox="0 0 1270 875"
          width="1270"
          height="875"
          preserveAspectRatio="xMidYMid meet"
          aria-hidden="true"
          focusable="false"
        >
          {PIECES.map((piece, index) => (
            <path key={index} className="maribe-loader__piece" {...piece} />
          ))}
        </svg>
      </div>
      {/* Status disponível para leitores de tela, sem legenda visível. */}
      <span className="maribe-loader__status" role="status" aria-live="polite" aria-atomic="true">
        {loading ? "Carregando conteúdo da Maribe." : ""}
      </span>
    </>
  );
}

export default MaribeLoader;
