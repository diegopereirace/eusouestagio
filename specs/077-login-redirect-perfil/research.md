# Research: 077-login-redirect-perfil

**Feature**: [spec.md](spec.md) | **Plan**: [plan.md](plan.md) | **Data**: 2026-05-12

Todas as decisões priorizam: **reuso do submit handler já existente**, **paridade com o roteador `/painel`**, e **preservação de jornadas com `destination`**.

---

## R1 — Destino explícito na URL (`destination`) vs. perfil obrigatório

**Decision**: Quando a URL de login trouxer `?destination=...` **interno** (path local, após trim), **respeitar esse destino** e não forçar o redirecionamento para o perfil. Sem destino, ou com destination **externo** (`UrlHelper::isExternal`), aplicar o redirecionamento por papel e, no caso externo, `FormState::setIgnoreDestination()` para o `RedirectResponseSubscriber` não trocar o Location por URL externa (400).

**Rationale**: Atende US3/FR-006 (clarificado em 2026-05-12 — “destino explícito **válido**”); preserva conversões; evita regressão de UX/segurança quando a query traz URL externa.

**Alternatives considered**:
- Sempre forçar perfil após login, ignorando `destination` — rejeitado: quebra o retorno à página de origem e a jornada de candidatura.
- Early-return em qualquer `destination` não vazio (sem checar externo) — rejeitado: destination externo pode resultar em 400 do core em vez do perfil.
- Forçar perfil só para candidato e respeitar destino para empresa (ou o inverso) — rejeitado: regra assimétrica, difícil de explicar e testar.

---

## R2 — Rotas canônicas da “página inicial do perfil”

**Decision**:
- Candidato → rota `custom_panel.painel_estudante_perfil` (`/painel/estudante/perfil`)
- Empresa → rota `custom_panel.painel_empresa_perfil` (`/painel/empresa/perfil`)
- Moderador/administrator (fora do escopo de mudança) → manter `custom_panel.moderador_candidaturas_listagem`

**Rationale**: São as mesmas rotas já usadas pelo login form e pelo `PanelController::index()`; a spec assume “as mesmas rotas já usadas pelo painel”, sem criar páginas novas.

**Alternatives considered**:
- Redirecionar só para `/painel` e deixar o controller decidir — rejeitado como destino final do login: funciona, mas adiciona um hop HTTP desnecessário; preferir rota final direta (mesmo destino semântico).
- Usar `custom_configs_users.empresa_perfil` (rota legada do cadastro de empresa) — rejeitado para o login do site: o painel canônico da empresa é `custom_panel.painel_empresa_perfil` (cadastro pós-registro permanece fora do escopo desta feature).

---

## R3 — Precedência quando a conta tem mais de um papel relevante

**Decision**: Ordem alinhada ao `PanelController::index()`: **empresa → candidato → moderador/administrator**. Documentada nas Assumptions da spec.

**Rationale**: Hoje `_custom_panel_login_redirect` testa `candidato` antes de `empresa`, divergindo do roteador `/painel`. Contas dual-role cairiam em destinos diferentes conforme entrassem por login vs. `/painel`. Unificar remove a inconsistência.

**Alternatives considered**:
- Manter candidato antes de empresa — rejeitado: conflita com Assumptions e com `PanelController`.
- Precedência configurável por usuário — rejeitado: fora de escopo; overengineering.

---

## R4 — Ponto de interceptação do redirecionamento

**Decision**: Continuar no submit handler `_custom_panel_login_redirect`, anexado em `custom_panel_form_user_login_form_alter()` ao formulário core `user_login_form`. Extrair a resolução papel→rota para um helper reutilizável (mesmo módulo) se necessário para espelhar `PanelController`, sem EventSubscriber novo.

**Rationale**: Já cobre o formulário de login do site (FR-003); zero dependência nova; mudança mínima e testável. Cadastros que chamam `user_login_finalize` já definem o próprio `setRedirect` e estão fora do escopo desta feature.

**Alternatives considered**:
- `hook_user_login` / evento de login do core — rejeitado: não é o caminho idiomático para `FormState::setRedirect` no login form; o destination do core já é tratado no submit.
- `KernelEvents::RESPONSE` / route subscriber global — rejeitado: escopo amplo demais, risco de afetar outros fluxos autenticados.
- Alterar também os redirects pós-cadastro (`CandidatoRegistrationForm` / `EmpresaRegistrationForm`) — rejeitado nesta feature (Fora: não é “login pela tela do site”; cadastro já aponta para perfis).

---

## R5 — Deploy / config estrutural

**Decision**: Nenhuma alteração de content type, field, view, display ou block placement. Sem `hook_update_N`, sem `drush cex`/`cim` obrigatórios. Deploy = código + `drush cr`.

**Rationale**: Feature é comportamento de Form API / redirect; `config/sync` não muda. Diretriz permanente de `drupal-deploy-configs.mdc` não se aplica (N/A).

**Alternatives considered**: nenhuma — verificação de escopo.
