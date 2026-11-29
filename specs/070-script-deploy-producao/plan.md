# Implementation Plan: Script seguro de deploy em produção

**Branch**: `feat/ajustes-estilo` (workdir atual; feature ativa via `.specify/feature.json` → `specs/070-script-deploy-producao`). Scaffolding Spec Kit — `.specify/scripts/powershell/setup-plan.ps1` — **ausente** neste repo; setup executado manualmente.  
**Date**: 2026-11-29  
**Spec**: [spec.md](spec.md)  
**Input**: Especificação em `specs/070-script-deploy-producao/spec.md` (checklist OK; zero `[NEEDS CLARIFICATION]`)

## Summary

Entregar e formalizar `scripts/deploy-prod.sh` (Bash, `set -euo pipefail`) que encapsula a esteira normativa da feature 016 com gates de segurança (workdir, lock, working tree limpa, `config_sync_directory`, backup verificado), fail-fast, estado de rollback persistido e modos `--dry-run` / `--rollback` (+ `--yes`). Documentar o contrato CLI, quickstart operacional e ponte no runbook 016 como **caminho preferido** — consolidação de código na origem (`main`); no servidor apenas `pull --ff-only origin main` (sem merge de `dev`).

**Estado do código (2026-11-29):** script e docs CLI já presentes no working tree; validação remota (dry-run / deploy / rollback) permanece com o operador humano (sem SSH pelo agente).

## Technical Context

**Language/Version**: Bash 4+ (produção Linux/VPS); app Drupal 11 / PHP 8.x — **sem** módulo PHP/Twig/CSS novo nesta feature  
**Primary Dependencies**: Git, Composer 2, Drush via `php vendor/bin/drush.php`, `gzip`/`curl`; runbook [016](../016-deploy-producao-layout/contracts/deploy-runbook.md). Nenhuma dependência Composer nova.  
**Storage**: artefatos off-webroot em `/var/www/backups/` (`../backups` relativo a `/var/www/html`): dump `.sql.gz`, `deploy-last-state.env`, `deploy.lock`, `deploy_<ts>.log`  
**Testing**: checklist do [quickstart.md](quickstart.md) executado pelo operador na VPS; dry-run local contra produção **impossível** pelo agente (regra VPS)  
**Target Platform**: VPS Apache + HTTPS; app em `/var/www/html`; acesso SSH exclusivo do operador (`EUSOU_SSH_*` só no ambiente local)  
**Project Type**: automação operacional (script Bash versionado) sobre codebase Drupal 11  
**Performance Goals**: RTO de rollback ≤ 15 min (contrato 016); verificação mínima HTTP 200 em `/` e `/quem-somos`  
**Constraints**: fail-fast; sem rollback automático; sem `--force` no git; sem editar `.env` / `settings.php` / `core/`; sem merge de `dev` no servidor; sem CI/CD nesta entrega; pt-BR na documentação  
**Scale/Scope**: 1 script, 1 contrato CLI, ponte no runbook 016, 4 user stories (deploy / dry-run / rollback / abort no backup)

## Constitution Check

Não há `.specify/memory/constitution.md` neste repositório. Gates equivalentes: `.cursor/rules/estagio-*.mdc` + `drupal-deploy-configs.mdc` + `estagio-acesso-vps.mdc` + PRD.

| Gate | Status | Evidência |
|------|--------|-----------|
| SDD — spec antes do código | PASS | `spec.md` + checklist OK; plan/research/data-model/contracts |
| Sem editar `core/` / `vendor/` | PASS | FR-015; `vendor/` só via `composer install` |
| Configuration Management (`cim` → `updb` → `cim` → `cr`) | PASS | FR-009; exceção histórica `11028` assumida já aplicada |
| Backup antes de mutações | PASS | FR-005 como portão; abort com zero alterações de release |
| `.env` / credenciais fora do Git | PASS | script não lê/grava secrets; SSH vars só no host do operador |
| Clean URLs / HTTPS | PASS | verificação sob HTTPS das rotas existentes |
| Zero passo manual no admin | PASS | esteira só git/composer/drush |
| Acesso VPS — agente sem SSH | PASS | FR implícito / escopo: operador executa; agente só documenta |
| Contrib first / custom mínimo | PASS | um script Bash; nenhum módulo Drupal |

**Post-design**: gates mantidos. Trade-off consciente: topologia git no servidor passa de merge `origin/dev` (016 histórico) para `ff-only origin main` — documentado no contrato e no runbook. Sem violação injustificada.

## Design Decisions

1. **ff-only em `main`**: `git fetch` → `checkout main` → `pull --ff-only origin main`. Consolidação `dev`→`main` ocorre na origem; servidor nunca faz merge.
2. **Estado em `deploy-last-state.env`**: `ROLLBACK_HASH`, `BACKUP_FILE`, `STARTED_AT` gravados **antes** de alterar código — base do `--rollback` determinístico.
3. **Lock por `flock`** em `../backups/deploy.lock` (PID só para inspeção): impede deploys concorrentes sem TOCTOU.
4. **`--dry-run`**: só pré-voo + plano impresso; zero dump, zero mutação.
5. **`--rollback` com preflight + confirmação**: interativo por padrão; `--yes` para operador consciente; parse seguro do state.
6. **Fail-fast sem auto-rollback**: falha pós-alteração imprime hint de `--rollback`; nunca reexecuta `updb` em loop.
7. **Drush**: sempre `php vendor/bin/drush.php` a partir do Drupal root.
8. **Verificação mínima**: `curl -sI` exige HTTP **200** (sem skip; sem aceitar 301/302); `SITE_BASE_URL` se Drush URI for `http://default`.
9. **Permissões**: `umask 077` + `chmod 600/700` nos artefatos off-webroot.
10. **`--self-test`**: regressão local de flags/parse/verify-sem-URL.

## Project Structure

### Documentation (this feature)

```text
specs/070-script-deploy-producao/
├── spec.md
├── checklists/requirements.md
├── plan.md                 # este arquivo
├── research.md
├── data-model.md
├── contracts/deploy-script.md
├── quickstart.md
└── tasks.md
```

### Source Code

```text
scripts/deploy-prod.sh      # esteira + dry-run + rollback
# Ponte documental:
specs/016-deploy-producao-layout/contracts/deploy-runbook.md
```

## Phases

1. Artefatos SDD (spec, plan, research, data-model, contrato, quickstart, checklist).
2. Implementação do script (`deploy`, `--dry-run`, `--rollback`, lock, log, verify).
3. Ponte no runbook 016 + agent context (feature 070).
4. Validação pelo operador na VPS (T012/T015/T019/T022) + fecho T025; localmente `./scripts/deploy-prod.sh --self-test`.

## Complexity Tracking

| Violação / trade-off | Justificativa | Alternativa rejeitada |
|----------------------|---------------|------------------------|
| Divergência vs. merge `origin/dev` no runbook 016 | Pull ff-only em `main` reduz risco de conflito/merge no servidor; consolidação na origem | Manter merge `dev` em produção — histórico frágil e fora do fluxo Git atual |
| Comandos explícitos no contrato CLI | Stakeholder pediu script operacional reproduzível (mesmo padrão da 016) | Só prosa sem sequência — não atende SC-001 |
| Sem rollback automático | Evita restore surpresa; operador decide (FR-012) | Auto-rollback em qualquer falha — pode mascarar diagnóstico e destruir evidência |
| Verificação só HTTP 200 (2 rotas) | Portão rápido e estável; detalhes de seletores ficam no 016 | Reimplementar checklist HTML completo no script — YAGNI nesta entrega |
