# Feature Specification: SEO local Fortaleza / PageSpeed

**Feature Directory**: `specs/076-seo-local-fortaleza`  
**Feature Branch**: `076-seo-local-fortaleza`  
**Created**: 2026-12-08  
**Status**: Ready for implementation  
**Predecessors**: `061-ocultar-identidade-drupal`, `062-webperf-fonts-lcp`, `071-config-prod-owned`  
**Input**: PageSpeed SEO ~69; melhorar SEO técnico e local (vagas de estágio em Fortaleza, Ceará) via Metatag já instalado e fluxo hook_update + cex.

## Escopo

### Inclui

- Remover `noindex, nofollow` temporário do tema (`default.theme`).
- Metatag front/global (+ OG via `metatag_open_graph`) e metatags da View `/vagas` (`metatag_views`) com termos locais Fortaleza/Ceará — via `_custom_configs_ensure_seo_metatags()` + `hook_update_N`.
- On-page: H1/copy home e `/vagas`, pill Fortaleza, endereço no rodapé.
- JSON-LD fino Organization/WebSite na home (`custom_configs`), sem `schema_metatag`.
- `drush cex` na origem; deploy destino só por `updb` (`config_ignore=*`).

### Fora

- `simple_sitemap` / linha Sitemap em `robots.txt`.
- `schema_metatag`, `metatag_twitter`, JobPosting por vaga.
- Landing dedicada `/vagas-estagio-fortaleza`.
- Passos manuais no admin de produção.
- Injeção paralela de title/description/OG no tema.

## User Scenarios & Testing *(mandatory)*

### User Story 1 — Home indexável no PSI (Priority: P1)

Como visitante/crawler, quero que a home não bloqueie indexação, para o PageSpeed SEO passar o audit “isn't blocked from indexing”.

**Acceptance Scenarios**:

1. **Given** tema atualizado, **When** View Source da home, **Then** não há `<meta name="robots" content="noindex, nofollow">`.

### User Story 2 — Metadados locais via Metatag (Priority: P1)

Como buscador, quero title/description/OG da home e de `/vagas` com “vagas de estágio” + Fortaleza/Ceará.

**Acceptance Scenarios**:

1. **Given** `updb` 11112, **When** View Source da home, **Then** `<title>` e `meta description` / `og:*` batem com os textos canônicos da feature.
2. **Given** mesma atualização, **When** View Source de `/vagas`, **Then** title/description/OG locais via extender Metatag Views.

### User Story 3 — Sinais on-page locais (Priority: P2)

Como estudante em Fortaleza, vejo H1/copy e atalho de cidade alinhados ao serviço local.

**Acceptance Scenarios**:

1. **Given** home, **When** leio o hero, **Then** há um H1 com Fortaleza/Ceará e pill “Fortaleza” para `/vagas?cidade=Fortaleza&estado=CE`.
2. **Given** rodapé, **When** olho Contato, **Then** aparece o endereço `Fortaleza, CE` (campo seed).

## Requirements

- **FR-001**: Remover injeção `robots_noindex` em `default_page_attachments_alter`.
- **FR-002**: Helper `_custom_configs_ensure_seo_metatags()` + `custom_configs_update_11112` idempotente aplica MetatagDefaults front/global e View `vagas` `page_1`.
- **FR-003**: Head SEO (title, description, og_*) MUST vir só do Metatag (módulos já habilitados).
- **FR-004**: Twig home/vagas: H1 + copy Fortaleza; pill Fortaleza; footer exibe `field_text_simple_2`.
- **FR-005**: JSON-LD Organization/LocalBusiness + WebSite/SearchAction na home via `custom_configs`.
- **FR-006**: Origem exporta com `drush cex`; destino aplica via `updb` (esteira 071).

## Success Criteria

- **SC-001**: PSI SEO da home sobe (sem falha de noindex).
- **SC-002**: Home e `/vagas` emitem title/description/OG com termos Fortaleza/Ceará.
- **SC-003**: Reexecução do hook = no-op seguro.
- **SC-004**: Zero passo manual no admin de produção.
