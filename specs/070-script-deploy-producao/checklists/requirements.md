# Specification Quality Checklist: Script seguro de deploy em produção

**Purpose**: Validate specification completeness and quality before planning  
**Created**: 2026-11-29  
**Feature**: [spec.md](../spec.md)

## Content Quality

- [x] Focused on operator value (deploy seguro em um comando)
- [x] All mandatory sections completed
- [x] Scope bounded (sem CI/CD, sem auto-rollback)

## Requirement Completeness

- [x] No [NEEDS CLARIFICATION] markers remain
- [x] Requirements are testable and unambiguous
- [x] Success criteria are measurable
- [x] Acceptance scenarios defined (US1–US4)
- [x] Edge cases: backup fail, concurrent lock, dirty tree, rollback confirm
- [x] Dependencies and assumptions identified

## Feature Readiness

- [x] Functional requirements map to script behavior
- [x] User scenarios cover deploy, dry-run, rollback, abort
- [x] Aligns with runbook 016 gates

## Notes

- Numeração da feature: **070** (069 já reservada a `069-hardening-backup-drp`).
- Natureza operacional: comandos aparecem no contrato CLI por solicitação explícita do stakeholder (mesmo padrão da 016).
- Pós-review (2026-11-29): FR-011 endurecido (HTTP 200 sem skip); FR-016 `--self-test`; lock `flock`; parse seguro do state; `SITE_BASE_URL`; permissões 700/600.
