# Tasks: Hardening e performance de runtime em produção

**Input**: `specs/075-prod-runtime-hardening/`  
**Hook**: `custom_configs_update_11111`  
**Branch**: `075-prod-runtime-hardening`

## Phase 1: Spec / setup

- [X] T001 Criar artefatos SDD (`spec.md`, `plan.md`, `tasks.md`, `quickstart.md`, `contracts/prod-runtime-runbook.md`, `checklists/requirements.md`)
- [X] T002 Atualizar `.specify/feature.json` e bloco Spec Kit em `.cursor/rules/specify-rules.mdc`

## Phase 2: Settings + hook

- [X] T003 Atualizar `sites/default/settings.php.prod` (hide + trusted_host_patterns + nota reverse_proxy)
- [X] T004 Implementar `custom_configs_update_11111` idempotente em `custom_configs.install`

## Phase 3: Sync + ops

- [X] T005 Aplicar `updb` na origem e `drush cex` (`system.performance`, `system.logging`, `core.extension`)
- [X] T006 Adicionar `scripts/ops/prod-runtime-check.sh` (somente leitura)
- [X] T007 Documentar passos do operador (VPS) no runbook/quickstart — validação remota é do humano

## Phase 4: Verificação local

- [X] T008 Confirmar no ambiente local pós-updb: `error_level` (settings local pode forçar verbose), `max_age=3600`, devel desabilitado se o hook rodou, reexecução no-op
