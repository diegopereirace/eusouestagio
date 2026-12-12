# Implementation Plan: CTAs e navegação do banner no mobile

**Spec**: [spec.md](spec.md)

## Abordagem

1. Twig (PE e PES): remover `d-flex gap-3 flex-wrap` do container `__ctas`; o CSS base passa a definir `display: flex; flex-wrap: wrap; gap: 1rem` (desktop idêntico).
2. CSS mobile (`max-width: 767.98px`), espelhado em PE e PES:
   - `__ctas`: estático, `display: flex; gap: 0.5rem; padding: 1rem 1rem 0.75rem`.
   - `__ctas > a`: `flex: 1 1 9.5rem`; botão `min-height: 44px; font-size: 0.875rem; padding: 0.5rem 0.75rem; text-wrap: balance`; sombra do primário reduzida.
   - `.carousel-indicators`: absolute, centralizado, sempre `bottom: 0.5rem`; `__ctas` mobile em `bottom: 2.5rem` (botões 34px, 0.8125rem; arte 4:3) (acima dos dots; override em `empresas-figma.css` tem a mesma especificidade); alvo 24px; inativo `#8a94a6`.
   - `.carousel-control-prev/next`: `bottom: auto; height: 62.5vw` (acompanha o `aspect-ratio: 16/10` do `picture`).
3. Especificidade: PE tem overrides em `empresas-figma.css` (`body.path-para-empresas ...`); os overrides mobile de PE entram lá, com a mesma especificidade.
4. `npm run build` (dist versionado) + `drush cr`.

## Arquivos

- `themes/custom/default/templates/views/views-view--banners--block-para-empresas.html.twig`
- `themes/custom/default/templates/views/views-view--banners--block-para-estudantes.html.twig`
- `themes/custom/default/src/css/banner-para-empresas.css`
- `themes/custom/default/src/css/empresas-figma.css`
- `themes/custom/default/src/css/banner-para-estudantes.css`
- `themes/custom/default/dist/css/*` (build)
- `PRD.md` (uma linha)

## Verificação

Navegador em 402, 375, 360, 320px (mobile) e 768, 1024, 1280px (regressão), com 1 e 2 slides; teclado e foco visível.
