# Tasks: Script seguro de deploy em produção

**Input**: Artefatos de design em `specs/070-script-deploy-producao/`  
**Prerequisites**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/deploy-script.md](contracts/deploy-script.md), [quickstart.md](quickstart.md)  
**Tests**: não solicitados na spec (sem TDD)  
**Nota de setup**: `.specify/scripts` e `.specify/templates` ausentes neste repo; `FEATURE_DIR` = `specs/070-script-deploy-producao` (via `.specify/feature.json`); scaffold manual alinhado ao outline Speckit Tasks.

**Estado (2026-11-29):** implementação e docs CLI já no working tree; tarefas de código/docs marcadas `[x]`; validação remota na VPS permanece `[ ]` (operador humano — agente sem SSH).

## Format

`- [ ] T00N [P?] [USN?] Descrição com caminho de arquivo`

- **[P]**: paralelizável (arquivos distintos, sem dependência de tarefa incompleta)
- **[USn]**: obrigatório nas fases de user story; ausente em Setup / Foundational / Polish

---

## Phase 1: Setup (inicialização)

**Goal**: Confirmar feature ativa e artefatos SDD prontos para implementação.

- [x] T001 Confirmar artefatos SDD (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/deploy-script.md`, `quickstart.md`, `checklists/requirements.md`) em `specs/070-script-deploy-producao/` e feature ativa em `.specify/feature.json` + `.cursor/rules/specify-rules.mdc`
- [x] T002 [P] Garantir diretório destino do script e permissão documentada em `scripts/` e `specs/070-script-deploy-producao/quickstart.md` (`chmod +x scripts/deploy-prod.sh`)

---

## Phase 2: Foundational (bloqueia todas as user stories)

**Goal**: Contrato CLI, ponte no runbook 016 e esqueleto Bash (preflight, lock, log, exit codes) antes dos modos de execução.

**Independent test**: contrato e quickstart descrevem invocação/exit codes; script com `set -euo pipefail` resolve root, lock e log sem mutar código/banco.

- [x] T003 Congelar contrato CLI (invocação, exit codes 0/1/2/3, artefatos `../backups/`, sequências deploy/rollback, proibições) em `specs/070-script-deploy-producao/contracts/deploy-script.md`
- [x] T004 [P] Documentar quickstart operacional (pré-requisitos, dry-run, deploy, rollback, verificação) em `specs/070-script-deploy-producao/quickstart.md`
- [x] T005 [P] Ponte no runbook 016: script como caminho preferido + link ao contrato 070 em `specs/016-deploy-producao-layout/contracts/deploy-runbook.md` e `specs/016-deploy-producao-layout/quickstart.md`
- [x] T006 Implementar esqueleto Bash (`set -euo pipefail`, parse de flags, `usage`, `log`/`die`, `drush()` via `php vendor/bin/drush.php`, `resolve_paths`, `acquire_lock`/`release_lock` com PID + trap) em `scripts/deploy-prod.sh`
- [x] T007 Implementar preflight (workdir/`DRUPAL_ROOT`, tree limpa via porcelain, `config_sync_directory` → `config/sync`, bins git/composer/php) em `scripts/deploy-prod.sh`

**Checkpoint**: fundamentos prontos — user stories podem avançar em paralelo onde marcado `[P]`.

---

## Phase 3: User Story 1 — Deploy em um comando (P1) 🎯 MVP

**Story goal**: Operador em `/var/www/html` executa `./scripts/deploy-prod.sh` e conclui backup → git ff-only → composer → cim/updb/cim/cr → verify com fail-fast.

**Independent test**: na VPS, com `main` consolidada e tree limpa, um único comando exit 0; `/` e `/quem-somos` HTTP 200; log em `../backups/deploy_*.log`.

### Implementation

- [x] T008 [US1] Implementar backup portão (`drush sql-dump` gzip + size > 0 + `gzip -t`) e gravação de `deploy-last-state.env` (`ROLLBACK_HASH`, `BACKUP_FILE`, `STARTED_AT`) antes de mutar código em `scripts/deploy-prod.sh`
- [x] T009 [US1] Implementar release de código (`git fetch` → `checkout main` → `pull --ff-only origin main`) e `composer install --no-dev --optimize-autoloader` em `scripts/deploy-prod.sh`
- [x] T010 [US1] Implementar pipeline Drupal (`config:import -y` → `updatedb -y` → `config:import -y` → `cache:rebuild`) com fail-fast e hint de `--rollback` em `scripts/deploy-prod.sh`
- [x] T011 [US1] Implementar verificação mínima HTTP 200 em `/` e `/quem-somos` (`curl -sI`) e liberação do lock ao fim em `scripts/deploy-prod.sh`

### Validation (operador — sem SSH pelo agente)

- [ ] T012 [US1] Operador: executar deploy real na VPS quando houver release em `origin/main`, conforme `specs/070-script-deploy-producao/quickstart.md` (SC-001 / SC-004)

**Checkpoint**: MVP entregável — deploy em um comando (código pronto; validação remota pendente do operador).

---

## Phase 4: User Story 2 — Pré-voo sem alterar (P1)

**Story goal**: `--dry-run` avalia gates e imprime o plano sem dump, pull, composer nem drush mutáveis.

**Independent test**: `./scripts/deploy-prod.sh --dry-run` exit 0; nenhum arquivo novo `backup_*.sql.gz`; HEAD e banco inalterados (SC-005).

### Implementation

- [x] T013 [US2] Implementar modo `--dry-run` (preflight + plano impresso; zero dump/estado/mutação) em `scripts/deploy-prod.sh`
- [x] T014 [P] [US2] Alinhar documentação de dry-run ao contrato e quickstart em `specs/070-script-deploy-producao/contracts/deploy-script.md` e `specs/070-script-deploy-producao/quickstart.md`

### Validation (operador)

- [ ] T015 [US2] Operador: executar `--dry-run` na VPS e confirmar ausência de dump/mutação conforme `specs/070-script-deploy-producao/quickstart.md` (SC-005)

**Checkpoint**: pré-voo utilizável antes da janela de deploy.

---

## Phase 5: User Story 3 — Rollback explícito (P1)

**Story goal**: `--rollback` lê `deploy-last-state.env`, exige confirmação (ou `--yes`) e restaura código + composer + banco + cache + verify.

**Independent test**: após estado gravado, `--rollback` (com confirmação) restaura rotas críticas HTTP 200; RTO ≤ 15 min (SC-003).

### Implementation

- [x] T016 [US3] Implementar leitura de `deploy-last-state.env`, `confirm_rollback` (TTY ou `--yes`) e exit code 3 em abort em `scripts/deploy-prod.sh`
- [x] T017 [US3] Implementar restore (`git reset --hard $ROLLBACK_HASH` → composer → `gunzip -c | drush sql-cli` → `cache:rebuild` → VerifyProbe) em `scripts/deploy-prod.sh`
- [x] T018 [P] [US3] Documentar sequência e confirmação de rollback no contrato/quickstart em `specs/070-script-deploy-producao/contracts/deploy-script.md` e `specs/070-script-deploy-producao/quickstart.md`

### Validation (operador)

- [ ] T019 [US3] Operador: ensaio de `--rollback` em janela controlada (opcional) conforme `specs/070-script-deploy-producao/quickstart.md` (SC-003)

**Checkpoint**: rollback explícito operacional (código pronto; ensaio remoto opcional).

---

## Phase 6: User Story 4 — Abort seguro no portão de backup (P1)

**Story goal**: Falha no dump (erro, vazio ou gzip inválido) encerra sem iniciar git/composer/drush mutáveis, com mensagem clara (SC-002).

**Independent test**: simular/forçar falha de backup; confirmar exit ≠ 0, HEAD inalterado, sem `cim`/`updb`, mensagem indicando causa.

### Implementation

- [x] T020 [US4] Garantir que falha de backup aborta antes de git/composer/drush mutáveis e registra causa no log em `scripts/deploy-prod.sh` (FR-005 / SC-002)
- [x] T021 [P] [US4] Documentar portão de backup e abort com zero alterações de release em `specs/070-script-deploy-producao/contracts/deploy-script.md` e `specs/070-script-deploy-producao/data-model.md`

### Validation (operador)

- [ ] T022 [US4] Operador: na VPS, confirmar comportamento de abort no portão (ou revisar log de falha real de dump) alinhado a SC-002 e `specs/070-script-deploy-producao/quickstart.md`

**Checkpoint**: portão de backup comprovado como bloqueante.

---

## Phase 7: Polish & Cross-Cutting

**Goal**: Consistência cruzada, agent context, remediações de review e higiene documental.

- [x] T023 [P] Revisar consistência cruzada spec ↔ plan ↔ research ↔ data-model ↔ contract ↔ quickstart ↔ script (ff-only `main`, ordem cim/updb/cim/cr, exit codes) sob `specs/070-script-deploy-producao/` e `scripts/deploy-prod.sh`
- [x] T024 [P] Atualizar bloco SPECKIT em `.cursor/rules/specify-rules.mdc` para feature `070-script-deploy-producao` com caminhos `spec.md` / `plan.md` / `tasks.md`
- [x] T025a Remediações de code review em `scripts/deploy-prod.sh`: verify HTTP 200 sem skip, parse seguro do state, `flock`, `umask`/chmod, preflight no rollback, `--self-test`
- [x] T025b Alinhar contrato/spec/research/data-model/quickstart/plan às remediações (FR-011/FR-016, SITE_BASE_URL, IDs T012+)
- [ ] T025 Confirmar checklist de requirements e quickstart “deploy fácil” após validação do operador em `specs/070-script-deploy-producao/checklists/requirements.md` e `specs/070-script-deploy-producao/quickstart.md`

---

## Dependencies & Story Completion Order

```text
Phase 1 (Setup)
    ↓
Phase 2 (Foundational: contrato + esqueleto + preflight + ponte 016)
    ↓
    ├─→ Phase 3: US1 Deploy (P1) ─── MVP ───→ T012 validação operador
    ├─→ Phase 4: US2 Dry-run (P1) ──────────→ T015 validação operador
    ├─→ Phase 5: US3 Rollback (P1) ─────────→ T019 validação operador
    └─→ Phase 6: US4 Abort backup (P1) ─────→ T022 validação operador
    ↓
Phase 7 (Polish) — T025 após feedbacks T012/T015/T019/T022
```

- **US1** depende só de Foundational (MVP).
- **US2 / US3 / US4** dependem de Foundational; compartilham o mesmo `scripts/deploy-prod.sh` (implementação sequencial no arquivo; docs `[P]`).
- **US4** reutiliza o portão de backup de US1 (T008); validação pode ser independente.
- Validação remota (T012, T015, T019, T022) **não** é paralelizada pelo agente — exclusividade SSH do operador.

## Parallel Opportunities

```text
# Após T001: docs de setup
T002

# Foundational (docs em paralelo; script após contrato T003)
T004 T005   # após/com T003
T006 → T007 # sequencial no mesmo arquivo

# Por story (docs [P] após implementação da story)
US1: T008 → T009 → T010 → T011 → (T012 operador)
US2: T013 → T014 [P] → (T015 operador)
US3: T016 → T017 → T018 [P] → (T019 operador)
US4: T020 → T021 [P] → (T022 operador)

# Polish
T023 T024 em paralelo; T025 por último
```

## Implementation Strategy

### MVP (User Story 1)

1. Foundational T003–T007  
2. US1 T008–T011  
3. Operador: T012 quando houver release  

### Incremental

4. US2 dry-run (T013–T015) — ensaio seguro antes da janela  
5. US3 rollback (T016–T019) — RTO  
6. US4 abort backup (T020–T022) — SC-002  
7. Polish T023–T025  

### Nota operacional

Agente **não** executa o script via SSH (`estagio-acesso-vps.mdc`). T012/T015/T019/T022/T025 ficam com o operador humano.

---

## Summary

| Métrica | Valor |
|---------|--------|
| Total de tarefas | 25 |
| Setup | 2 (T001–T002) |
| Foundational | 5 (T003–T007) |
| US1 Deploy | 5 (T008–T012) — 4 done, 1 pending |
| US2 Dry-run | 3 (T013–T015) — 2 done, 1 pending |
| US3 Rollback | 4 (T016–T019) — 3 done, 1 pending |
| US4 Abort backup | 3 (T020–T022) — 2 done, 1 pending |
| Polish | 3 (T023–T025) — 2 done, 1 pending |
| Pendentes | T012, T015, T019, T022, T025 (validação/fecho operador); T025a/T025b done (review) |
| MVP sugerido | Phase 2 + US1 (T003–T012) |
| Paralelismo | docs `[P]` (T002/T004/T005/T014/T018/T021/T023/T024); script sequencial no mesmo arquivo |
| Formato | checklist `- [ ]`/`- [x]` + ID + `[P]?` + `[USn]?` + path — OK |
