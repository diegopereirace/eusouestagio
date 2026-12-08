# Implementation Plan: Hardening e performance de runtime em produção

**Branch**: `075-prod-runtime-hardening`  
**Date**: 2026-12-08  
**Spec**: [spec.md](spec.md) | **Checklist**: [checklists/requirements.md](checklists/requirements.md)  
**Hook**: `custom_configs_update_11111`  
**Input**: Especificação em `specs/075-prod-runtime-hardening/spec.md`

## Summary

Endurecer o **runtime Drupal/PHP só em produção**: ocultar erros na UI, `trusted_host_patterns`, page cache `max_age=3600`, reafirmar preprocess CSS/JS, desinstalar `devel`/`devel_php`, limpar development settings — via `settings.php.prod` + hook idempotente (071) + runbook VPS para o operador.

## Technical Context

| Item | Valor |
|------|--------|
| Language/Version | PHP 8.4 / Drupal 11 |
| Primary Dependencies | `custom_configs`, core `system`, `page_cache`, `dynamic_page_cache`, `big_pipe` |
| Storage | Config `system.logging`, `system.performance`, `core.extension`; settings override |
| Testing | Manual: quickstart + `scripts/ops/prod-runtime-check.sh` |
| Target Platform | Produção VPS (`/var/www/html`); template `.prod` versionado |
| Constraints | Sem SSH pelo agente; sem `core/`/`vendor/`; `config_ignore=*`; local sem `.prod` overrides de hide/hosts |
| Hook | Próximo livre após `11110` → **`11111`** |

## Constitution Check

| Gate | Status |
|------|--------|
| SDD | PASS — spec/plan/tasks/quickstart/contract |
| Deploy automatizado (hook + cex) | PASS — `11111` + cex |
| Sem core/vendor | PASS |
| Prod-owned 071 | PASS — mudanças ativas via updb |
| VPS só operador | PASS — runbook |

## Implementation approach

1. Atualizar bloco final de [`sites/default/settings.php.prod`](../../sites/default/settings.php.prod).
2. Implementar `custom_configs_update_11111` em [`custom_configs.install`](../../modules/custom/custom_configs/custom_configs.install).
3. Aplicar na origem (`updb`). Com `config_ignore=*`, `cex` pode ser no-op — espelhar no sync `system.performance` (max_age 3600) e `core.extension` (sem devel) alinhados ao hook.
4. Publicar [contracts/prod-runtime-runbook.md](contracts/prod-runtime-runbook.md) e [`scripts/ops/prod-runtime-check.sh`](../../scripts/ops/prod-runtime-check.sh).

## Deploy destino

```text
git pull → composer install --no-dev → bash scripts/deploy-prod.sh
# (updb aplica 11111 mesmo com config_ignore=*)
```

Operador: alinhar `settings.php` ativo + PHP ini **antes ou logo após** o deploy (ver runbook).
