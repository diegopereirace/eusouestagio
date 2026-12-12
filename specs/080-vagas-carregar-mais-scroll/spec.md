# Feature Specification: Scroll estável do Carregar mais em /vagas

**Feature Branch**: `080-vagas-carregar-mais-scroll`  
**Created**: 2026-12-12  
**Status**: Implemented  
**Input**: No iPhone, ao clicar em "Carregar mais vagas" em `/vagas`, a página sobe ao topo. O correto é ancorar no primeiro resultado da página recém-carregada (como no Brave mobile simulado).

## Diagnóstico

- JS custom [`vagas-lista-load-more.js`](../../themes/custom/default/src/js/vagas-lista-load-more.js) preserva rows e tenta `window.scrollTo` + 1× `rAF`.
- Core Views envia `ScrollTopCommand` → `scrollIntoView` no wrapper da view antes do replace.
- Safari iOS: perda de foco do link destruído + `ScrollTop` vencem o restore frágil.
- `default_views_pre_view` força `use_ajax: FALSE` em `page_1`, conflitando com FR-008 da 028.

## Escopo

### Inclui

- Ancorar viewport no primeiro card da página AJAX recém-carregada após "Carregar mais".
- Neutralizar `scrollTop` do core só durante o load-more desta view.
- Offset de header sticky via `scroll-margin-top`.
- Remover `use_ajax: FALSE` indevido em `page_1`.

### Fora

- `views_infinite_scroll`, mudança de `items_per_page`, filtros ou sort.
- Alterações em `core/`.
- `hook_update_N` / `drush cex` (só tema/JS/CSS).

## Requisitos

- **FR-001**: Após "Carregar mais", a viewport NÃO deve ir ao topo do documento.
- **FR-002**: A viewport DEVE ancorar no primeiro card da página recém-carregada (ex.: 6º card quando a 1ª página tinha 5).
- **FR-003**: O âncora DEVE respeitar o header sticky (`scroll-margin-top` com `--header-h`).
- **FR-004**: Comportamento estável em Safari iOS e Chrome/Brave (desktop e mobile).
- **FR-005**: `use_ajax` de `vagas`/`page_1` permanece efetivamente ativo (sem override `FALSE` no tema).

## Critérios de sucesso

- Clique em "Carregar mais" anexa resultados via AJAX (lista cresce).
- Viewport centra/ancora no primeiro card novo, não no topo.
- Outras Views AJAX do site não são afetadas pelo no-op de `scrollTop`.
