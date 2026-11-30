# Implementation Plan: Menu lateral do painel moderador

**Branch**: current | **Date**: 2026-11-30  
**Input**: [spec.md](spec.md)

## Summary

Expandir o menu `moderador` com quatro links operacionais, criar display View de vagas para moderador em `/painel/moderador/vagas/lista`, seed via `custom_configs_update_11104`, e modernizar CSS compartilhado `#sidebar-painel`.

## Technical approach

1. `_custom_configs_ensure_vagas_moderador_lista_display()` — cria/alinhavar `page_3` na View `vagas` (clone operacional de `page_2` sem argumento empresa; access moderador+admin; filtros type=vagas sem status só-publicado).
2. Seed idempotente dos quatro `menu_link_content` no menu `moderador` (UUID fixo; weight 0/10/20/30).
3. CSS em `themes/custom/default/src/css/style.css` + `npm run build`.
4. `drush cex` da View em origem; PRD §10; feature.json / specify-rules.

## Deploy destino

`updb` (aplica `11104`) → `cim` (no-op sob ignore) → `cr`. Preferir `bash scripts/deploy-prod.sh`.
