# Tasks: Redirecionamento pós-login para o perfil (077)

**Input**: Design documents em `specs/077-login-redirect-perfil/`
**Pré-requisitos**: [plan.md](plan.md) (obrigatório), [spec.md](spec.md) (obrigatório para histórias), [research.md](research.md), [data-model.md](data-model.md), [contracts/post-login-redirect.md](contracts/post-login-redirect.md), [quickstart.md](quickstart.md)
**Branch**: `077-login-redirect-perfil` (criar/checkout na implementação se o workspace ainda estiver em outra branch)

**Testes**: apenas roteiro manual do [quickstart.md](quickstart.md). Sem suite PHPUnit nesta feature (plan.md).

**Organização**: tarefas agrupadas por história de usuário (US1–US3) para implementação e validação independentes. Sem `hook_update_N`, sem `drush cex`/`cim` (research R5).

## Formato

`- [ ] TID [P?] [US?] Descrição com caminho do arquivo`

- **[P]**: pode rodar em paralelo (arquivos diferentes, sem dependência de tarefa incompleta)
- **[USn]**: história de usuário à qual a tarefa pertence (somente fases de história)

---

## Phase 1: Setup (prontidão)

**Purpose**: garantir branch e artefatos SDD alinhados antes de alterar código.

- [X] T001 Confirmar/criar branch `077-login-redirect-perfil` a partir da base atual e garantir que `.specify/feature.json` aponta para `specs/077-login-redirect-perfil`
- [X] T002 [P] Revisar o contrato [contracts/post-login-redirect.md](contracts/post-login-redirect.md) e o gap documentado em [plan.md](plan.md) (precedência `candidato` antes de `empresa` no handler atual) contra `modules/custom/custom_panel/custom_panel.module` e `modules/custom/custom_panel/src/Controller/PanelController.php`

**Checkpoint**: branch e contrato claros; gap de precedência confirmado no código.

---

## Phase 2: Foundational (pré-requisitos bloqueantes)

**Purpose**: manter o ponto de injeção do login e unificar a resolução papel→rota (fonte única alinhada a `/painel`).

**⚠️ CRÍTICO**: nenhuma história começa antes desta fase.

- [X] T003 Confirmar que `custom_panel_form_user_login_form_alter()` em `modules/custom/custom_panel/custom_panel.module` continua anexando `_custom_panel_login_redirect` ao `#submit` de `user_login_form` (sem EventSubscriber novo — research R4)
- [X] T004 Extrair helper privado `_custom_panel_resolve_post_login_route(\Drupal\user\UserInterface $user): ?string` em `modules/custom/custom_panel/custom_panel.module` com precedência `empresa` → `candidato` → (`moderador` \| `administrator`), retornando as rotas canônicas de [contracts/post-login-redirect.md](contracts/post-login-redirect.md) / [data-model.md](data-model.md) §2
- [X] T005 Refatorar `_custom_panel_login_redirect()` em `modules/custom/custom_panel/custom_panel.module` para: (1) early-return se `destination` na query não for vazio; (2) carregar o usuário autenticado; (3) chamar o helper e, se houver rota, `FormState::setRedirect($route)`; (4) atualizar o comentário do handler (deixar de falar só em “`/painel`” genérico)

**Checkpoint**: handler usa helper com precedência correta e bypass de `destination`; ainda sem validação de histórias.

---

## Phase 3: User Story 1 — Candidato entra e cai no próprio perfil (Priority: P1) 🎯 MVP

**Goal**: login de candidato sem `destination` leva à home do painel do estudante.

**Independent Test**: sessão anônima → `/user/login` sem query → autenticar só `candidato` → URL final `/painel/estudante/perfil` com conteúdo do painel do estudante.

- [X] T006 [US1] Garantir que o helper em `modules/custom/custom_panel/custom_panel.module` mapeia papel `candidato` (sem `empresa`) para `custom_panel.painel_estudante_perfil` (`/painel/estudante/perfil`) conforme FR-001 e contrato
- [ ] T007 [US1] Validar no navegador o cenário B de [quickstart.md](quickstart.md) (SC-001, SC-004): login candidato sem `destination` → perfil estudante, não home pública nem `/user`

**Checkpoint**: US1 funcional e testável sozinha.

---

## Phase 4: User Story 2 — Empresa entra e cai no próprio perfil (Priority: P1)

**Goal**: login de empresa sem `destination` leva à home do painel da empresa.

**Independent Test**: sessão anônima → `/user/login` sem query → autenticar só `empresa` → URL final `/painel/empresa/perfil` com conteúdo do painel da empresa.

- [X] T008 [US2] Garantir que o helper em `modules/custom/custom_panel/custom_panel.module` avalia `empresa` **antes** de `candidato` e mapeia para `custom_panel.painel_empresa_perfil` (`/painel/empresa/perfil`) conforme FR-002, Assumptions e paridade com `PanelController::index()` em `modules/custom/custom_panel/src/Controller/PanelController.php`
- [ ] T009 [US2] Validar no navegador o cenário C de [quickstart.md](quickstart.md) (SC-002, SC-004): login empresa sem `destination` → perfil empresa

**Checkpoint**: US2 funcional. US1 + US2 cobrem o MVP de papéis comuns.

---

## Phase 5: User Story 3 — Login com destino explícito na URL (Priority: P2)

**Goal**: `?destination=...` válido não é sobrescrito pelo redirect de perfil.

**Independent Test**: abrir `/user/login?destination=/vagas`, autenticar como candidato ou empresa → URL final respeita `/vagas` (não força `/painel/.../perfil`).

- [X] T010 [US3] Confirmar em `_custom_panel_login_redirect()` em `modules/custom/custom_panel/custom_panel.module` que `destination` não vazio provoca return **antes** de qualquer `setRedirect` por papel (FR-006 / research R1); não reimplementar sanitização além do core
- [ ] T011 [US3] Validar no navegador o cenário D de [quickstart.md](quickstart.md): login com `?destination=/vagas` (candidato e empresa) não força perfil; e, sem destination, o fallback por papel continua válido (aceitação 2 da US3)

**Checkpoint**: US3 funcional; jornadas com retorno explícito preservadas.

---

## Phase 6: Polish & cross-cutting

**Purpose**: edge cases, regressão de moderação, cache, documentação e escopo fechado.

- [X] T012 Validar cenário G de [quickstart.md](quickstart.md) (dual-role `empresa`+`candidato` → `/painel/empresa/perfil`) e, na mesma sessão, `/painel` com destino semântico equivalente; se o diff for mínimo e sem regressão, opcionalmente reutilizar `_custom_panel_resolve_post_login_route()` em `modules/custom/custom_panel/src/Controller/PanelController.php` (plan WS2)
- [ ] T013 [P] Validar cenários E e F de [quickstart.md](quickstart.md): falha de login permanece em `/user/login` (FR-005); moderador/administrator sem destination mantém listagem administrativa (FR-004 / SC-003)
- [ ] T014 Executar `docker compose exec -T drupal vendor/bin/drush cr` (ou equivalente) após alterar `modules/custom/custom_panel/custom_panel.module`
- [ ] T015 Confirmar com o PO se o fluxo “login → painel” exige nota cirúrgica em `PRD.md` (guardião §10/rotas ou fluxos de conta); atualizar só se indicado — caso contrário, pular
- [X] T016 [P] Atualizar a linha de Tasks em `.cursor/rules/specify-rules.mdc` para `specs/077-login-redirect-perfil/tasks.md`
- [X] T017 Revisar o checklist “deploy fácil” de [quickstart.md](quickstart.md): diff só em `custom_panel`; sem YAML novo em `config/sync`; sem alterações em `core/`/`vendor/`; cadastros (`CandidatoRegistrationForm` / `EmpresaRegistrationForm`) **não** alterados (fora de escopo)

**Checkpoint**: feature pronta para `/speckit-implement` / merge; deploy = código + `drush cr`.

---

## Dependencies & execution order

```text
Phase 1 (Setup)
    ↓
Phase 2 (Foundational) ← bloqueia todas as USs
    ↓
Phase 3 (US1 P1) ──┐
    ↓              │  (podem validar em sequência; compartilham o mesmo helper)
Phase 4 (US2 P1) ──┤
    ↓              │
Phase 5 (US3 P2) ──┘
    ↓
Phase 6 (Polish)
```

**Story completion order**: US1 → US2 → US3 (US3 depende do helper/bypass já estáveis; US1 e US2 são ambas P1 e compartilham o mesmo código).

**Bloqueios**:
- T004/T005 bloqueiam T006–T011
- T014 deve rodar após qualquer mudança no `.module` antes das validações finais no browser se o ambiente cachear hooks

---

## Parallel opportunities

- **Phase 1**: T002 pode rodar em paralelo a T001 (leitura vs. git).
- **Phase 6**: T013 (E/F) pode rodar em paralelo a T012 (G) se houver duas sessões/contas; T016 em paralelo a T015.
- **Dentro das USs**: implementação (T006/T008/T010) é sequencial no mesmo arquivo; validações manuais (T007/T009/T011) são sequenciais por conta de sessão, mas independentes entre si após o código pronto.

### Exemplo por história (após Phase 2)

```text
# US1
T006 → T007

# US2 (após ou em paralelo conceitual ao código de US1 — mesmo arquivo)
T008 → T009

# US3
T010 → T011
```

---

## Implementation strategy

### MVP (sugerido)

1. Phase 1 + Phase 2 + **US1** (T001–T007)
2. Validar quickstart B
3. Em seguida US2 (mesmo helper; T008–T009) — segundo P1 necessário para o pedido de negócio completo

### Incremental

1. MVP candidato (US1)
2. Empresa + precedência (US2 + dual-role em polish)
3. Destination (US3)
4. Regressão moderador/falha + `drush cr` + PRD/docs

### Deploy

- Sem `updb` / `cim` / `cex`
- Destino: `git pull` + `drush cr` (ou `scripts/deploy-prod.sh`)

---

## Task summary

| Métrica | Valor |
|---------|--------|
| Total de tarefas | 17 |
| Setup (Phase 1) | 2 |
| Foundational (Phase 2) | 3 |
| US1 | 2 |
| US2 | 2 |
| US3 | 2 |
| Polish | 6 |
| Paralelas marcadas [P] | T002, T013, T016 |
| Testes automatizados | 0 (não solicitados) |
| MVP | Phase 1–2 + US1 (completar US2 antes do go-live de papéis comuns) |

**Independent test criteria**:
- **US1**: login só candidato sem destination → `/painel/estudante/perfil`
- **US2**: login só empresa sem destination → `/painel/empresa/perfil`
- **US3**: login com `?destination=/vagas` → respeita `/vagas`

**Format validation**: todas as tarefas usam `- [ ]`, ID `T00N`, labels `[P]`/`[USn]` quando aplicável, e caminho de arquivo ou artefato explícito.
