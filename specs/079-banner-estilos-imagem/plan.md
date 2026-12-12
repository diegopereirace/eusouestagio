# Implementation Plan: Estilos de imagem e cadastro de banners

**Branch**: `079-banner-estilos-imagem`  
**Date**: 2026-12-12  
**Spec**: [spec.md](./spec.md)  
**Validação**: [quickstart.md](./quickstart.md)

## Summary

Padronizar proporções e styles dos banners com Focal Point, srcset responsivo e CSS alinhado, para cadastro previsível sem cortes quando o editor seguir o guia.

## Technical Context

| Item | Valor |
|------|--------|
| Language/Version | PHP 8.3+ / Drupal 11 |
| Dependencies | `drupal/focal_point` (+ `drupal/crop`); Core Image |
| Storage | Image styles + field/form display via Entity API / hook_update_N |
| Testing | Manual responsivo + cadastro no admin |
| Constraints | Sem core/vendor; prod via hook (config_ignore=*) |

## Constitution Check

| Gate | Status |
|------|--------|
| Spec em `specs/079-*` | Pass |
| hook_update_N + cex | Pass (obrigatório) |
| Sem editar core/vendor | Pass |
| PRD §4.2 (nova dep) | Pass |

## Implementation outline

1. Composer: `drupal/focal_point`.
2. Hooks 11115+: instalar módulos; criar/atualizar styles; widget; validações; flush.
3. Helper `_default_banner_slide_data()`; Twig + preload LCP.
4. CSS tokens de aspect-ratio; rebuild dist.
5. quickstart + guia de cadastro; PRD §4.2.

## Deploy destino

`bash scripts/deploy-prod.sh` (updb → cim → updb → cim → cr).
