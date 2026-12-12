# Implementation Plan: Scroll do Carregar mais (/vagas)

**Feature**: `080-vagas-carregar-mais-scroll`  
**Related**: `028-vagas-lista-vertical`

## Approach

1. Patch `Drupal.AjaxCommands.prototype.scrollTop` → no-op enquanto load-more em voo.
2. Em `restorePreservedRows`: capturar `firstNew` antes do prepend; marcar `data-vagas-load-more-anchor`; `scrollIntoView` + foco + reforço rAF/timeout (iOS).
3. CSS `scroll-margin-top` no âncora.
4. Remover `setOption('use_ajax', FALSE)` de `page_1` em `default.theme`.
5. Rebuild Vite (`npm run build`) + `drush cr`.

## Files

| File | Change |
|------|--------|
| `themes/custom/default/src/js/vagas-lista-load-more.js` | scrollTop no-op + âncora firstNew |
| `themes/custom/default/dist/js/vagas-lista-load-more.js` | rebuild |
| `themes/custom/default/src/css/components/vagas-lista-vertical.css` | scroll-margin |
| `themes/custom/default/dist/css/components/vagas-lista-vertical.css` | rebuild |
| `themes/custom/default/default.theme` | remove use_ajax FALSE |

## Deploy

Somente assets + tema: `git pull` → rebuild se CI não buildar → `drush cr` (ou `scripts/deploy-prod.sh`). Sem `updb`/`cim` para esta feature.
