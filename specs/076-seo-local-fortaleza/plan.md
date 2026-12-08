# Implementation Plan: SEO local Fortaleza / PageSpeed

**Branch**: `076-seo-local-fortaleza` | **Date**: 2026-12-08 | **Spec**: `specs/076-seo-local-fortaleza/spec.md`

## Summary

Liberar indexação (remover noindex do tema), aplicar title/description/OG locais via Metatag já instalado (`MetatagDefaults` + `metatag_views`), reforçar H1/copy/pill/footer, e JSON-LD fino — deploy só por `hook_update_11112` + cex na origem.

## Technical approach

| Peça | Como |
|------|------|
| Indexação | Remover bloco `robots_noindex` em `themes/custom/default/default.theme` |
| Metatag | `_custom_configs_ensure_seo_metatags()`: Entity API `MetatagDefaults` front/global; View `vagas` display `page_1` extender |
| OG | Tags `og_title`, `og_description`, `og_type`, `og_url`, `og_image` (módulo `metatag_open_graph`) |
| On-page | Twig heroes + prepend pill Fortaleza nos Block plugins + footer Contato |
| JSON-LD | `custom_configs_page_attachments` / alter na front |
| Deploy | `custom_configs_update_11112` → origem `drush cex` → destino `deploy-prod.sh` |

## Copy canônica

Ver spec / plano Cursor: titles, descriptions, H1 home.

## Complexity tracking

Sem Composer novo; sem `simple_sitemap` nesta feature.
