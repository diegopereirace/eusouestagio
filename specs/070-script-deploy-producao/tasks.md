# Tasks: Script seguro de deploy em produção

**Feature**: [spec.md](spec.md) | **Plan**: [plan.md](plan.md)

## Phase 1 — Spec & docs

- [x] T001 Criar `spec.md`, `plan.md`, `contracts/deploy-script.md`, `quickstart.md`, checklist
- [x] T002 Atualizar runbook/quickstart da 016 apontando para o script
- [x] T003 Atualizar `.specify/feature.json` e `specify-rules.mdc` para feature 070

## Phase 2 — Implementação

- [x] T004 Implementar `scripts/deploy-prod.sh` (preflight, lock, backup, estado, git ff-only, composer, cim/updb/cim/cr, verify, log)
- [x] T005 Implementar `--dry-run` e `--rollback` (+ `--yes`)
- [x] T006 Garantir permissão executável documentada (`chmod +x`) no quickstart

## Phase 3 — Validação (operador)

- [ ] T007 Operador: `--dry-run` na VPS
- [ ] T008 Operador: deploy real quando houver release
- [ ] T009 Operador: ensaio de `--rollback` em janela controlada (opcional)
