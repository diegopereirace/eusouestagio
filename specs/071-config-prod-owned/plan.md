# Implementation Plan: Config prod-owned

**Branch**: `main` | **Date**: 2026-11-30  
**Input**: [spec.md](spec.md)

## Summary

Instalar `config_ignore` com `*`, garantir enable + settings via `hook_update_N` (porque o próprio `cim` passará a ignorar sync), endurecer helpers do Impact Numbers/WhatsApp, atualizar docs/regras. Esteira mantém `cim`→`updb`→`cim`→`cr` semanticamente no-op no import.

## Technical approach

1. Composer `drupal/config_ignore`.
2. `custom_configs_update_11103`: install module + set ignored `['*']` idempotente.
3. Soften `_custom_configs_ensure_impact_numbers_placement` for existing disabled blocks (no rewrite).
4. Docs: PRD, `drupal-deploy-configs.mdc`, quickstarts 070/071, feature.json / specify-rules.

## Deploy destino

`git pull` → `bash scripts/deploy-prod.sh` (sem rollback).  
`updb` aplica `11103` (+ `11101`/`11102` se pendentes).
