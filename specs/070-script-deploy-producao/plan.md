# Implementation Plan: Script seguro de deploy em produção

**Feature Directory**: `specs/070-script-deploy-producao`  
**Created**: 2026-11-29  
**Input**: [spec.md](spec.md)

## Summary

Entregar `scripts/deploy-prod.sh` (Bash, `set -euo pipefail`) que implementa o contrato da esteira 016 com gates de segurança, fail-fast e rollback explícito (`--rollback`). Documentar CLI em `contracts/deploy-script.md` e apontar o runbook 016 para o script como caminho preferido.

## Technical Context

- **Language**: Bash (produção Linux/VPS Apache)
- **Runtime**: `/var/www/html`; Drush via `php vendor/bin/drush.php`; Composer CLI
- **Storage off-webroot**: `/var/www/backups/` (`../backups` relativo ao Drupal root)
- **Testing**: dry-run local impossível contra produção; validação por checklist do quickstart (operador)
- **Constraints**: sem SSH pelo agente; sem secrets no Git; sem merge de `dev` no servidor

## Project Structure

```text
scripts/deploy-prod.sh
specs/070-script-deploy-producao/
  spec.md
  plan.md
  tasks.md
  quickstart.md
  contracts/deploy-script.md
  checklists/requirements.md
```

## Design Decisions

1. **ff-only em `main`**: substitui o merge `origin/dev` no servidor (016 histórico) por pull seguro; consolidação ocorre na origem.
2. **Estado em env file**: `deploy-last-state.env` fora do webroot para `--rollback` determinístico.
3. **Lock por arquivo + PID**: evita dois deploys simultâneos.
4. **Confirmação no rollback**: padrão interativo; `--yes` para operador consciente.

## Complexity Tracking

Sem violações de constituição além do já aceito na 016 (processo operacional com comandos explícitos no contrato).
