# Feature Specification: Config de produção nunca sobrescrita no deploy

**Feature Directory**: `specs/071-config-prod-owned`  
**Created**: 2026-11-30  
**Status**: Active  
**Input**: Em produção, edições no admin (WhatsApp, blocos, etc. — exemplos) não podem voltar ao valor do Git no próximo deploy. Regra geral para toda config ativa.

## Escopo

### Inclui

- Módulo `config_ignore` com ignore padrão `*` (toda config no import).
- Allowlist de exceções **vazia** nesta entrega.
- Hooks one-shot: instalar ignore; desligar Impact Numbers só se ainda ativo; WhatsApp só se vazio.
- Documentação da política (PRD, regra de deploy, quickstart 070/071).
- Consolidação do endurecimento do `deploy-prod.sh` (já no Git).

### Fora

- Rollback automático; espelho automático active→Git; remoção de `config/sync`.
- Exceções pontuais de ignore (exigem pedido + spec futura).

## User Stories

### US1 — Admin de prod sobrevive ao deploy (P1)

**Given** uma config alterada no admin de produção, **When** roda a esteira (`cim`/`updb`/`cim`), **Then** o valor active permanece (não reverte ao YAML do sync).

### US2 — Feature nova sobe via hook (P1)

**Given** um `hook_update_N` idempotente no release, **When** `updatedb` roda, **Then** a mudança estrutural/seed aplica uma vez; deploys seguintes são no-op seguro.

### US3 — Exemplos cobertos (P2)

**Given** WhatsApp em `custom_configs.settings` ou placement Impact Numbers desligado, **When** deploy, **Then** número e status não voltam ao Git.

## Requirements

- **FR-001**: `drupal/config_ignore` instalado e habilitado via deploy automatizado (`cim` de `core.extension` na 1ª passada **ou** `module_installer` no hook — com ignore `*`, preferir hook para garantir enable).
- **FR-002**: `config_ignore.settings` ignora `*` no import; allowlist vazia.
- **FR-003**: Em prod, `config:import` não sobrescreve active config existente.
- **FR-004**: Estrutura versionada chega a prod via `hook_update_N` / Entity API, não via reimport cega.
- **FR-005**: Disable Impact Numbers: só se `status === TRUE`; se já `FALSE`, no-op sem save.
- **FR-006**: `whatsapp_number`: hooks nunca sobrescrevem valor não vazio.
- **FR-007**: Deploy normal não restaura banco; `--rollback` continua destrutivo e explícito.

## Success Criteria

- **SC-001**: Alterar WhatsApp no admin → `cim` → valor permanece.
- **SC-002**: Bloco Impact Numbers `false` → permanece `false` após deploy.
- **SC-003**: Novo `hook_update_N` ainda executa no `updb`.
- **SC-004**: Site HTTP 200 pós-deploy (gates de vendor do script 070).

## Assumptions

- Site de produção já existe (não é bootstrap zero nesta release).
- Operador não usa `--rollback` por falha de permissão/vendor.
