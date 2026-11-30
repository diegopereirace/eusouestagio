# Implementation Plan: UI das listagens do painel moderador

**Branch**: current | **Date**: 2026-11-30  
**Input**: [spec.md](spec.md)

## Summary

Polir filtros, bulk actions e tabelas das listagens Views do moderador via CSS em `css-painel.css`, garantir classe `moderador-candidatos` nas displays de pessoas, e exportar config na origem.

## Technical approach

1. Exceções CSS: `.views-exposed-form` / `.views-form` fora do chrome de formulário de node (`select` 100%, `.form-actions` com border-top).
2. Bulk inline (flex + `width: auto`); filtro com campos limitados e Filtrar intrínseco no desktop.
3. Tabelas: tipografia, padding, zebra sutil, coluna operações compacta — selectors `.view-id-user-admin-people` e `.moderador-vagas`.
4. `_custom_configs_ensure_user_admin_people_moderador_css_class()` + `custom_configs_update_11105`.
5. `npm run build` no tema; `drush cex` da View; `drush cr`.

## Deploy destino

`updb` (aplica `11105`) → `cim` (no-op sob ignore) → `cr`. Preferir `bash scripts/deploy-prod.sh`.
