# Implementation Plan: Redirecionamento pós-login para o perfil

**Branch**: `077-login-redirect-perfil` (workflow do projeto; scaffolding Spec Kit — `.specify/scripts` ausente neste repo, setup executado manualmente; checkout atual pode divergir até criar a branch na implementação)
**Date**: 2026-05-12
**Spec**: [spec.md](spec.md)
**Pesquisa**: [research.md](research.md) · **Modelo**: [data-model.md](data-model.md) · **Contratos**: [contracts/](contracts/) · **Validação**: [quickstart.md](quickstart.md)
**Input**: Especificação em `specs/077-login-redirect-perfil/spec.md` (clarificação FR-006/US3 resolvida; zero `[NEEDS CLARIFICATION]`)

## Summary

Garantir que, após login bem-sucedido pelo formulário do site (`/user/login`), candidatos e empresas caiam na **página inicial do respectivo painel de perfil**, sem alterar o destino de moderadores/administradores. A base já existe em `_custom_panel_login_redirect`; esta feature **completa e alinha** essa lógica: precedência de papéis idêntica a `/painel`, contrato explícito para `destination`, e validação ponta a ponta.

## Technical Context

| Item | Valor |
|------|--------|
| Language/Version | PHP 8.3+ / Drupal 11 |
| Primary Dependencies | Core `user` + módulo custom `custom_panel`. **Nenhuma dependência Composer nova.** |
| Storage | N/A — sem fields, config estrutural ou tabelas novas |
| Testing | Roteiro manual do [quickstart.md](quickstart.md); sem suite PHPUnit dedicada nesta feature |
| Target Platform | Site público Drupal — rota `user.login` (`/user/login`) |
| Project Type | Módulo custom (`modules/custom/custom_panel`) |
| Performance Goals | Sem assets novos; redirect 302 único para a rota final (sem hop obrigatório via `/painel`) |
| Constraints | Sem `core/`/`vendor/`; sem mudar rotas/permissões do painel; FR-004 (moderador/admin intactos); pt-BR |
| Scale/Scope | Ajuste pontual do submit handler (e helper opcional de resolução papel→rota); zero `config/sync` |

**Estado atual verificado (2026-05-12):**

- `custom_panel_form_user_login_form_alter()` anexa `_custom_panel_login_redirect` ao `#submit` do login.
- Handler atual: se há `destination` na query → return (respeita destino — alinhado a FR-006).
- Sem destination: `candidato` → `painel_estudante_perfil`; `empresa` → `painel_empresa_perfil`; `moderador`/`administrator` → listagem de candidaturas.
- **Gap**: ordem `candidato` antes de `empresa` diverge de `PanelController::index()` e das Assumptions (empresa primeiro).
- Rotas canônicas confirmadas em `custom_panel.routing.yml`: `/painel/estudante/perfil`, `/painel/empresa/perfil`.
- Cadastros (`CandidatoRegistrationForm` / `EmpresaRegistrationForm`) já redirecionam após `user_login_finalize` — **fora do escopo**.

## Constitution Check

`.specify/memory/constitution.md` **não existe** neste repositório (nem `.specify/templates` e `scripts`; só `feature.json`). Gates abaixo derivados das regras de workspace (`estagio-projeto`, `estagio-fluxo-dev`, `drupal-deploy-configs`, `estagio-prd-guardian`).

| Gate | Status | Evidência |
|------|--------|-----------|
| SDD — spec antes do código | PASS | `spec.md` + checklist; clarificação FR-006 registrada |
| Sem `core/` / `vendor/` | PASS | só `modules/custom/custom_panel` |
| Deploy estrutural (`drupal-deploy-configs.mdc`) | N/A | sem fields/CT/views/placements; sem `hook_update_N`/`cex` |
| Prod-owned 071 | N/A | nenhuma config ativa editável no admin |
| Clean URLs | PASS | destinos já são rotas limpas do painel |
| Segurança / papéis | PASS | não altera `_role` das rotas; só redirect pós-auth |
| PRD guardião | N/A (confirmar na implementação) | mudança de comportamento de login; perguntar se §10/rotas ou fluxos de conta precisam nota cirúrgica |
| Reinício de cache | A executar na implementação | `drush cr` após alterar o `.module` |

**Post-design**: nenhuma violação; complexidade única (precedência dual-role) justificada em research R3.

## Design Decisions

1. **Manter o ponto de injeção** no submit `_custom_panel_login_redirect` (research R4) — não criar EventSubscriber.
2. **Corrigir precedência** para `empresa` → `candidato` → moderação (research R3), espelhando `PanelController`.
3. **Preservar early-return** quando `destination` estiver presente (research R1 / FR-006).
4. **Destinos finais diretos** nas rotas de perfil do painel (research R2), sem forçar hop por `/painel`.
5. **Opcional na implementação**: extrair helper privado `_custom_panel_resolve_post_login_route(UserInterface $user): ?string` usado pelo submit (e, se barato, espelhado no controller) para uma única fonte de verdade — sem mudar contratos públicos.
6. **Sem config / sem updb / sem cex** (research R5).
7. **Fora**: redesign do login, papéis/permissões, conteúdo do perfil, redirects de cadastro.

## Project Structure

### Documentation (this feature)

```text
specs/077-login-redirect-perfil/
├── spec.md
├── checklists/requirements.md
├── plan.md                 # este arquivo
├── research.md
├── data-model.md
├── contracts/
│   └── post-login-redirect.md
└── quickstart.md
```

### Source Code (mudanças planejadas)

```text
modules/custom/custom_panel/
  custom_panel.module          # alinhar _custom_panel_login_redirect (+ helper opcional)
  src/Controller/PanelController.php  # opcional: reutilizar helper se extraído (sem mudar comportamento de /painel)
```

Nenhum arquivo em `config/sync/` é criado ou alterado.

## Implementation approach

### WS1 — Alinhar submit de login

- Em `_custom_panel_login_redirect`: manter bypass de `destination`.
- Avaliar papéis na ordem empresa → candidato → moderador/administrator.
- `setRedirect` para as rotas do contrato [post-login-redirect.md](contracts/post-login-redirect.md).
- Atualizar comentário do handler (hoje fala em “`/painel`” de forma genérica).

### WS2 — (Opcional) Helper compartilhado

- Se extrair helper, usar a mesma precedência no submit; só refatorar `PanelController::index()` se o diff permanecer mínimo e sem regressão.

### WS3 — Cache e validação

- `drush cr` no ambiente local.
- Executar [quickstart.md](quickstart.md) (candidato, empresa, destination, falha de login, moderador).

### WS4 — PRD

- Se o PO indicar impacto de produto no fluxo “login → painel”, nota cirúrgica em `PRD.md`; caso contrário, pular.

## Phases

1. Spec/plan/research/data-model/contract/quickstart (esta entrega)
2. Ajuste de `_custom_panel_login_redirect` (+ helper opcional)
3. `drush cr` + validação quickstart
4. Tasks detalhadas via `/speckit-tasks` → implementação via `/speckit-implement`

## Complexity Tracking

| Violação / trade-off | Justificativa | Alternativa rejeitada |
|----------------------|---------------|------------------------|
| Precedência empresa > candidato (mudança vs. código atual do login) | Assumptions da spec + paridade com `/painel`; evita dual-role inconsistente | Manter candidato primeiro — rejeitado (divergência documentada) |
| Não cobrir redirects pós-cadastro nesta feature | Escopo da spec = login do site; cadastros já têm `setRedirect` próprio | Unificar todos os `user_login_finalize` agora — rejeitado (escopo) |
