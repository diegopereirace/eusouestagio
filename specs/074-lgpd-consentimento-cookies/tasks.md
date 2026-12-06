# Tasks: Gestão de Consentimento de Cookies em Conformidade com a LGPD (074)

**Input**: Design documents em `specs/074-lgpd-consentimento-cookies/`
**Pré-requisitos**: [plan.md](plan.md) (obrigatório), [spec.md](spec.md) (obrigatório para histórias), [research.md](research.md), [data-model.md](data-model.md), [contracts/](contracts/), [quickstart.md](quickstart.md)
**Branch**: `main` (workflow do projeto; spec cita `074-lgpd-consentimento-cookies`)

**Testes**: o plan.md exige testes automatizados (Unit, Kernel, Functional) para validador, writer, endpoint, cache e admin. Os testes de JS/UI seguem o roteiro manual do quickstart.md.

**Organização**: tarefas agrupadas por história de usuário (US1–US5) para permitir implementação e validação independentes.

## Formato

`- [ ] TID [P?] [US?] Descrição com caminho do arquivo`

- **[P]**: pode rodar em paralelo (arquivos diferentes, sem dependência de tarefa incompleta)
- **[USn]**: história de usuário à qual a tarefa pertence (somente fases de história)

---

## Phase 1: Setup (infraestrutura compartilhada)

**Purpose**: criar o esqueleto do módulo e fechar a decisão arquitetural antes de codar.

- [X] T001 Criar `modules/custom/custom_consent/custom_consent.info.yml` (name, type: module, package: Custom, core_version_requirement: ^11) e as pastas `src/Controller`, `src/Form`, `js`, `css`, `config/install`, `config/schema`, `tests/src/Unit`, `tests/src/Kernel`, `tests/src/Functional`
- [X] T002 [P] Criar `modules/custom/custom_consent/custom_consent.libraries.yml` (biblioteca `consent` apontando para `js/consent.js` e `css/consent.css`, com `header: true` para carregar no `<head>`, dependências `core/drupal`, `core/drupalSettings`, `core/once`) e `modules/custom/custom_consent/custom_consent.permissions.yml` (permissão `administer custom consent`)
- [X] T003 Executar o spike de risco R9 de [research.md](research.md) em branch descartável (simetria dos botões, versão da política, CLS do overlay, `X-Drupal-Cache: HIT` com/sem `ese_consent`) e registrar o resultado no próprio `research.md`. **Gate**: se `drupal/klaro` cobrir os requisitos com menos de ~150 linhas de override, reabrir o ADR (R1) antes de seguir

**Checkpoint**: esqueleto criado e decisão de arquitetura confirmada.

---

## Phase 2: Foundational (pré-requisitos bloqueantes)

**Purpose**: infraestrutura comum que todas as histórias usam (tabela, config padrão, anexação da biblioteca, estado do cookie, API JS).

**⚠️ CRÍTICO**: nenhuma história começa antes desta fase.

- [X] T004 Criar `modules/custom/custom_consent/custom_consent.install` com `hook_schema()` da tabela `custom_consent_log` (`id` serial PK unsigned; `consent_uuid` varchar(36); `policy_version` varchar(16); `action` varchar(24); `categories` varchar(128); `created` int unsigned; índices em `created` e `consent_uuid`) conforme [data-model.md](data-model.md) §3, e `hook_uninstall()`
- [X] T005 Criar `modules/custom/custom_consent/config/install/custom_consent.settings.yml` com seed `policy_version: '1.0'`, `cookie_ttl_days: 180`, `log_retention_months: 60`, `privacy_url: /politica-de-privacidade`, `terms_url: /termos-de-uso`, textos PT-BR (`texts.*`) e as 4 categorias (`necessary` com serviços seed: Sessão autenticada `SESS*, SSESS*`, Preferência de cookies `ese_consent`, Verificação antiabuso reCAPTCHA; `analytics`, `functional`, `marketing` sem serviços) conforme [data-model.md](data-model.md) §1
- [X] T006 [P] Criar `modules/custom/custom_consent/config/schema/custom_consent.schema.yml` cobrindo todas as chaves de `custom_consent.settings` (necessário para `config:inspect`)
- [X] T007 Implementar `hook_page_attachments()` em `modules/custom/custom_consent/custom_consent.module`: em rotas não admin (`router.admin_context`) anexa a biblioteca `custom_consent/consent` e `drupalSettings.customConsent` (`version`, `cookieName`, `cookieTtlDays`, `texts`, `categories`, `privacyUrl`, `termsUrl`, `logEndpoint`), com `#cache.tags = ['config:custom_consent.settings']` e **sem** `cache.contexts` de cookie (FR-013)
- [X] T008 Implementar em `modules/custom/custom_consent/js/consent.js` o boot síncrono do `<head>`: define `window.dataLayer` com `consent default` negado (Google Consent Mode v2, `security_storage` granted), remove o cookie legado `lgpd_consent` em todas as variantes de path/domain, lê e valida o cookie `ese_consent` (JSON com `id` UUID v4, `v`, `ts`, `c`), define o estado PENDENTE/DECIDIDO (`v` diferente de `policy_version` ⇒ PENDENTE) e aplica `html.consent-pending` quando pendente
- [X] T009 Implementar em `modules/custom/custom_consent/js/consent.js` a camada de estado: gravação do cookie `ese_consent` (`Path=/`, `SameSite=Lax`, `Secure` em https, validade `cookie_ttl_days`), verificação de falha fechada (cookie não persistiu ⇒ tudo bloqueado, research R4), API `Drupal.customConsent` (`has(category)`, `openPreferences(triggerEl)`, `state()`), evento `custom-consent:change` e `gtag('consent','update',…)` com o mapeamento de [research.md](research.md) R5
- [X] T010 Implementar em `modules/custom/custom_consent/js/consent.js` o `Drupal.behaviors.customConsent` (com `once`) que cria o contêiner raiz no DOM e liga a delegação de eventos para `[data-custom-consent-open]` no `document`
- [X] T011 [P] Criar `modules/custom/custom_consent/css/consent.css` com os tokens (`--consent-navy: #023C62`, `--consent-ink: #0F172A`, `--consent-accent: #FD7B1A`), tipografia Poppins, z-index do banner (1070) e a classe base única `.ese-consent__btn` para os três botões (mesma altura, fonte e borda)

**Checkpoint**: fundação pronta — o módulo instala, anexa a biblioteca, lê/valida o estado e expõe a API JS.

---

## Phase 3: User Story 1 — Escolha simétrica e bloqueio prévio no primeiro acesso (Priority: P1) 🎯 MVP

**Goal**: banner de primeiro nível simétrico, com bloqueio prévio real e remoção do aviso de fachada.

**Independent Test**: janela anônima limpa; antes de qualquer clique não há cookie/script não essencial; "Rejeitar não essenciais" e "Aceitar todos" funcionam e não reaparecem.

- [X] T012 [US1] Remover de `themes/custom/default/src/js/global.js` o `Drupal.behaviors.defaultLgpdBanner` e os helpers legados (`CONSENT_*`, `setFunctionalCookie`, `getCookie`, `pushConsentDenied`, `hasDecision`, `isAuthenticatedUser`, `hideBanner`, `showBanner`, `write*Consent`, `ensureBannerMarkup`, `blockEmbedsWithoutConsent`, `enforceDeniedConsentOnLoad`), confirmando antes com `rg` que não há outro uso
- [X] T013 [P] [US1] Remover de `themes/custom/default/src/css/style.css` as regras `.lgpd-cookie-banner*` (linhas ~3196–3364), `.lgpd-cookie-banner:not(.is-visible)` e as duas regras `body:has(#lgpd-cookie-banner…) .grecaptcha-badge`, mantendo `.grecaptcha-badge { z-index }`
- [X] T014 [US1] Rodar `npm run build` em `themes/custom/default` e confirmar que `themes/custom/default/dist/` não contém mais `lgpd-cookie-banner` nem `defaultLgpdBanner`
- [X] T015 [US1] Renderizar em `modules/custom/custom_consent/js/consent.js` o banner `role="dialog"` com `aria-modal="false"`, `aria-labelledby` e `aria-describedby`, texto `banner_body`, links para `privacy_url` e `terms_url` e os três botões `.ese-consent__btn` com o mesmo peso visual: "Aceitar todos", "Rejeitar não essenciais" e "Configurar preferências". O banner aparece apenas no estado PENDENTE, sem deslocar o conteúdo
- [X] T016 [US1] Implementar em `modules/custom/custom_consent/js/consent.js` os handlers de "Aceitar todos" (`accept_all`: todas as categorias `1`) e "Rejeitar não essenciais" (`reject_non_essential`: todas `0`). Ambos fecham o banner imediatamente, gravam o cookie, disparam `consent update` e o evento, sem aguardar rede
- [X] T017 [US1] Implementar em `modules/custom/custom_consent/js/consent.js` o bloqueio de scripts: `script[type="text/plain"][data-consent-category]` só vira `<script>` executável, na ordem do documento, quando a categoria estiver autorizada na versão vigente (copia `data-consent-src` para `src`). Sem consentimento, nunca executa (contrato [gating-markup.md](contracts/gating-markup.md))
- [X] T018 [US1] Implementar em `modules/custom/custom_consent/js/consent.js` o bloqueio de `iframe.embed-requires-consent` (categoria padrão `functional`; sem `src` no HTML; `src` vem de `data-consent-src` só após autorização) e o aviso contextual com `texts.embed_blocked`, botões "Permitir e carregar" (grava `custom` com a categoria ligada) e "Preferências" (chama `openPreferences`)
- [X] T019 [P] [US1] Estilizar em `modules/custom/custom_consent/css/consent.css` o banner de primeiro nível (desktop: cartão inferior-esquerdo `left:16px; bottom:16px; max-width:440px`; botões com fundo `#023C62`, texto branco ≥ 4,5:1, foco laranja visível) e o aviso de embed bloqueado
- [X] T020 [US1] Validar no navegador os cenários 1, 2, 3 e 8 de [quickstart.md](quickstart.md) (anônimo sem cookies não essenciais, simetria dos botões, rejeitar com recarga, cookie legado `lgpd_consent` removido)

**Checkpoint**: US1 funcional e testável sozinha. Para go-live, US2 e US3 também são necessárias (todas são P1).

---

## Phase 4: User Story 2 — Configuração granular por categorias (Priority: P1)

**Goal**: modal acessível com quatro categorias, finalidade, inventário de serviços e salvamento granular.

**Independent Test**: "Configurar preferências" → ativar só Desempenho e Analytics → "Salvar preferências" → só Analytics liberado; Marketing segue bloqueado.

- [X] T021 [US2] Implementar em `modules/custom/custom_consent/js/consent.js` o modal `<dialog>` aberto com `showModal()` (título vinculado, `aria-labelledby`, `aria-modal="true"`, textos `modal_title` e `modal_intro`), acionado por "Configurar preferências" do banner
- [X] T022 [US2] Renderizar no modal as quatro categorias a partir de `drupalSettings.customConsent.categories` (título, descrição de finalidade e inventário com nome, fornecedor, finalidade e retenção). Cada categoria tem `<input type="checkbox" role="switch">` com `<label>`. `necessary` aparece marcada e `disabled` com `aria-disabled="true"`; as demais iniciam desmarcadas ou refletem o estado atual (DECIDIDO). Lista vazia mostra "Nenhum serviço ativo hoje"
- [X] T023 [US2] Implementar em `modules/custom/custom_consent/js/consent.js` as ações do modal: "Salvar preferências" (`custom`, com `necessary` sempre `1`), e "Aceitar todos" / "Rejeitar não essenciais" também disponíveis dentro do modal (FR-006). Ao salvar, fecham modal e banner e liberam apenas os serviços autorizados sem recarregar a página
- [X] T024 [US2] Implementar em `modules/custom/custom_consent/js/consent.js` o gerenciamento de foco: ao abrir, foca o título do modal; ao fechar (evento `close`), devolve o foco ao acionador recebido em `openPreferences(triggerEl)`
- [X] T025 [P] [US2] Estilizar em `modules/custom/custom_consent/css/consent.css` o modal (grid de categorias, switches com estado de foco e contraste ≥ 4,5:1), com `overflow: auto` no corpo, cabeçalho e rodapé de ações `position: sticky`, e rolagem interna para 320–390 px e zoom 200%
- [X] T026 [US2] Validar no navegador o cenário 4 de [quickstart.md](quickstart.md) e o item 3 do roteiro de aceite da [spec.md](spec.md) (granularidade: só Analytics liberado; Marketing bloqueado; `necessary` não desativável)

**Checkpoint**: US2 funcional. US1 + US2 entregam o núcleo LGPD de primeiro acesso e configuração.

---

## Phase 5: User Story 3 — Revogação e alteração contínua pelo rodapé (Priority: P1)

**Goal**: gatilho "Preferências de Cookies" no rodapé (desktop e mobile) com revogação efetiva e limpeza de cookies.

**Independent Test**: aceitar tudo → "Preferências de Cookies" no rodapé → desmarcar → salvar → cookies não essenciais removidos e serviços bloqueados na navegação seguinte.

- [X] T027 [US3] Editar `themes/custom/default/templates/block/block--default-footer.html.twig`: adicionar `<li><button type="button" class="footer-link-button" data-custom-consent-open>Preferências de Cookies</button></li>` ao final da coluna Institucional, tanto na lista desktop quanto no acordeão mobile, sem alterar o array de `institucional_links`
- [X] T028 [US3] Estilizar `.footer-link-button` em `themes/custom/default/src/css/style.css` para parecer um link do rodapé (reutilizando o estilo de `.footer-links a`) e rodar `npm run build` em `themes/custom/default`
- [X] T029 [US3] Implementar em `modules/custom/custom_consent/js/consent.js` a revogação: ao salvar com categorias opcionais que passaram de `1` para `0`, atualizar o cookie imediatamente, bloquear os serviços desmarcados e apagar os cookies não essenciais do domínio usando a lista de permissão dos padrões de `necessary` (`SESS*`, `SSESS*`, `ese_consent`), tentando host, domínios-pai, `path=/` e caminhos ancestrais (research R6)
- [X] T030 [US3] Implementar em `modules/custom/custom_consent/js/consent.js` o aviso `texts.reload_notice` quando a revogação deixar ativo algum serviço opt-in já executado na aba (registro de serviços executados na sessão da página, FR-009)
- [X] T031 [US3] Garantir em `modules/custom/custom_consent/js/consent.js` que "Preferências de Cookies" reabre o modal refletindo o estado atual das categorias para visitante anônimo e autenticado (FR-008), incluindo o caso da transição anônimo → autenticado em `/cadastro/candidato` ou `/user/login`
- [ ] T032 [US3] Validar no navegador o cenário 6 de [quickstart.md](quickstart.md) (revogação pelo rodapé desktop e acordeão mobile; cookies removidos em menos de 1 s, SC-005; aviso de recarga quando aplicável) e a transição anônimo → autenticado
  - **Parcial**: revogação (log `revoke`, cookies não permitidos removidos, aviso de recarga) e abertura pelo acordeão mobile do rodapé verificados. **Pendente**: transição anônimo → autenticado (`/user/login`) não testada.

**Checkpoint**: US3 funcional. Todas as histórias P1 estão completas.

---

## Phase 6: User Story 4 — Comprovação de auditoria e versionamento (Priority: P2)

**Goal**: registro minimizado de cada decisão, endpoint protegido e reexibição do banner quando a versão da política muda.

**Independent Test**: executar aceitar/rejeitar/personalizar/revogar e verificar as linhas em `custom_consent_log`; alterar `policy_version` para `1.1` e confirmar a reexibição do banner.

- [X] T033 [P] [US4] Criar `modules/custom/custom_consent/tests/src/Unit/ConsentPayloadValidatorTest.php` com casos válidos e inválidos: UUID v4, `version` igual à vigente, `action` no enum, três booleanos, campo extra rejeitado, coerência (`accept_all` ⇒ três `true`; `reject_non_essential` ⇒ três `false`; `revoke` não pode ter três `true`; `custom` livre)
- [X] T034 [P] [US4] Criar `modules/custom/custom_consent/tests/src/Kernel/ConsentLogWriterTest.php` verificando que `insert()` grava somente as colunas minimizadas com `created` do servidor e que `purge()` remove linhas com `created` anterior à retenção, em lotes de 5000
- [X] T035 [US4] Implementar `modules/custom/custom_consent/src/ConsentPayloadValidator.php` com a validação estrita do contrato [consent-log-endpoint.md](contracts/consent-log-endpoint.md) (retorna resultado sem detalhes internos)
- [X] T036 [US4] Implementar `modules/custom/custom_consent/src/ConsentLogWriter.php` com `insert()` (`created = REQUEST_TIME`, sem IP/UA/uid/referrer) e `purge()` em lotes de 5000 conforme `log_retention_months`
- [X] T037 [US4] Criar `modules/custom/custom_consent/custom_consent.services.yml` registrando `custom_consent.payload_validator`, `custom_consent.log_writer` e o flood usado pelo controller
- [X] T038 [US4] Implementar `modules/custom/custom_consent/src/Controller/ConsentLogController.php` método `log()` com o pipeline: tamanho (413) → content-type (415) → Origin/Referer do mesmo host (403) → JSON (400) → validador (400) → versão (409) → Flood (IP pseudonimizado por HMAC: 30/h; `consent_uuid`: 10/h; 429 com `Retry-After: 3600`) → writer → 204. Todas as respostas com `Cache-Control: no-store, private` e sem `Set-Cookie`
- [X] T039 [US4] Criar em `modules/custom/custom_consent/custom_consent.routing.yml` a rota `custom_consent.log` (`POST /api/consentimento`, `_access: 'TRUE'`, sem exigência de CSRF token)
- [X] T040 [US4] Implementar `hook_cron()` em `modules/custom/custom_consent/custom_consent.module` chamando `ConsentLogWriter::purge()`
- [X] T041 [US4] Implementar em `modules/custom/custom_consent/js/consent.js` o envio do comprovante após cada decisão (`fetch` POST JSON com `keepalive: true`; ações `accept_all`, `reject_non_essential`, `custom`, `revoke`). Em falha de rede, 429 ou 5xx, guardar **um** payload em `localStorage['ese_consent_pending']` e reenviar no próximo carregamento; 4xx (exceto 429) descarta; a escolha local nunca espera a resposta
- [X] T042 [P] [US4] Criar `modules/custom/custom_consent/tests/src/Functional/ConsentLogEndpointTest.php` cobrindo 204 (válido), 400 (JSON/esquema), 403 (Origin externo), 409 (versão), 413, 415, 429 (31ª chamada por hora) e ausência de `Set-Cookie`
- [X] T043 [P] [US4] Criar `modules/custom/custom_consent/tests/src/Functional/ConsentPageCacheTest.php` verificando que `/` anônimo com e sem `Cookie: ese_consent=…` devolve o mesmo corpo HTML e o mesmo `X-Drupal-Cache`, e que o módulo não adiciona contexto de cache de cookie (SC-004, FR-013)
- [X] T044 [US4] Validar no navegador o cenário 7 de [quickstart.md](quickstart.md) (política `1.0` → `1.1`: banner reaparece com opcionais bloqueados) e conferir no banco as linhas de `custom_consent_log` para as ações testadas (SC-006)

**Checkpoint**: US4 funcional e auditável.

---

## Phase 7: User Story 5 — Gestão administrativa, acessibilidade e performance (Priority: P2)

**Goal**: administração dos textos e categorias, acessibilidade por teclado e leitor, e convivência com WhatsApp e reCAPTCHA sem regressão de CLS.

**Independent Test**: editar texto no admin e ver a mudança para visitantes; navegar só por teclado; medir CLS e verificar sobreposição em 390 px e 1440 px.

- [X] T045 [US5] Implementar `modules/custom/custom_consent/src/Form/ConsentSettingsForm.php` com os campos de [data-model.md](data-model.md) §1: `policy_version` (regex `^\d+\.\d+(\.\d+)?$`), `cookie_ttl_days` (1–395), `log_retention_months` (12–120), `privacy_url` e `terms_url` (paths iniciados por `/`), textos `texts.*` e uma textarea por categoria no formato `nome|fornecedor|finalidade|retenção|padrão` (mínimo de 4 campos por linha). `submitForm()` apenas grava a configuração. As categorias são fixas em código
- [X] T046 [US5] Adicionar a rota `custom_consent.settings` (`/admin/config/system/custom-consent`, permissão `administer custom consent`) em `modules/custom/custom_consent/custom_consent.routing.yml` e a entrada em `modules/custom/custom_consent/custom_consent.links.menu.yml` (Configuração do sistema)
- [X] T047 [P] [US5] Criar `modules/custom/custom_consent/tests/src/Functional/ConsentSettingsFormTest.php` cobrindo permissão de acesso, rejeição de versão inválida, edição de texto refletida na página pública e persistência da configuração
- [X] T048 [US5] Adicionar em `modules/custom/custom_consent/css/consent.css` os recuos estáticos `html.consent-pending .whatsapp-float-block` e `html.consent-pending .grecaptcha-badge` (sem medir altura em runtime, para não gerar CLS), a folha mobile com `max-height: 60vh` e scroll interno, e a ordem de z-index (banner 1070, WhatsApp 1050, selo reCAPTCHA recuado) (research R10)
- [X] T049 [US5] Revisar em `modules/custom/custom_consent/js/consent.js` a acessibilidade do banner e do modal: Tab/Shift+Tab em ordem lógica, `Esc` fecha o modal, Enter/Espaço acionam switches e botões, rótulos explícitos e foco preso enquanto o modal estiver aberto (FR-016)
- [ ] T050 [US5] Validar no navegador os cenários 10, 11 e 12 de [quickstart.md](quickstart.md): CLS = 0 em `/` e `/vagas`; navegação só por teclado e axe sem violações críticas ou sérias; WhatsApp e selo reCAPTCHA visíveis e clicáveis em `/cadastro/candidato`, `/cadastro/empresa`, `/contato` e `/user/login` em 390 px e 1440 px
  - **Parcial**: `CLS = 0` medido em `/` (390 px) e `/vagas` (~874 px); em `/` a 390 px o WhatsApp fica acima do banner sem sobreposição. **Pendente**: `axe` e leitor de tela; `/` em 1440 px; as quatro páginas de formulário e o selo reCAPTCHA real; `Esc` com tecla real (só evento sintético).

**Checkpoint**: US5 funcional. Todas as histórias completas.

---

## Phase 8: Deploy automatizado e polimento

**Purpose**: provisionamento idempotente (prod-owned 071), exportação de configuração, testes finais e documentação.

- [X] T051 Implementar `custom_configs_update_11106()` em `modules/custom/custom_configs/custom_configs.install`: se `custom_consent` não estiver instalado, chamar `module_installer->install(['custom_consent'])`; se já estiver instalado, apenas registrar no log e retornar. Nunca reescreve `custom_consent.settings` existente (FR-018, SC-010)
- [X] T052 Validar a idempotência do deploy: rodar `drush updb -y` duas vezes, editar um texto no admin, rodar `updb` e `cim` novamente, e confirmar que o texto editado foi preservado (cenário 17 de [quickstart.md](quickstart.md))
- [X] T053 Exportar a configuração na origem com `docker compose exec -T drupal vendor/bin/drush cex -y` e versionar `config/sync/custom_consent.settings.yml` e `config/sync/core.extension.yml` (sem `sites/default/files`)
- [ ] T054 Rodar a suíte automatizada com `docker compose exec -T drupal vendor/bin/phpunit -c core modules/custom/custom_consent` e os linters disponíveis nos arquivos PHP e JS alterados
  - **Parcial**: `php -l` OK em todos os `.php`/`.module`/`.install` do módulo e em `custom_configs.install`; `node --check` OK em `consent.js`. **Pendente**: o `phpunit` não está instalado neste ambiente (sem `drupal/core-dev`), então Unit/Kernel/Functional **não foram executados**. Equivalentes manuais: validador (16 casos), writer (insert/purge), endpoint por `curl` e formulário admin foram exercitados por script/`curl`. Não há `phpcs`/`eslint` disponíveis.
- [ ] T055 Executar o roteiro completo de [quickstart.md](quickstart.md) (cenários 1–17) e registrar os resultados e o que não foi verificado
  - **Parcial**: resultados e lacunas registrados em [quickstart.md](quickstart.md) § "Resultado da implementação". Não verificados: 9 (HIT), 11 (axe), 12 (formulários/reCAPTCHA), 14 (cookies bloqueados).
- [X] T056 **[GATE — autorização do Product Owner]** Atualização cirúrgica do `PRD.md` (§3.6, §4.3, §5.1, §6.4, §7 e §10), conforme o Guardião do Escopo em [spec.md](spec.md). Executar **somente** após autorização explícita; sem ela, não alterar o `PRD.md`
  - **Concluído**: PO autorizou em 2026-12-06; editadas apenas §3.6 (rodapé), §4.3, §5.1, §6.4, §7 (M7) e §10. §4.2 inalterada.
- [X] T057 Confirmar que a seção "Produção" de [quickstart.md](quickstart.md) continua correta (`scripts/deploy-prod.sh`: updb → cim → updb → cim → cr) e que os comandos de produção ficam para o administrador humano

---

## Dependências e ordem de execução

### Dependências entre fases

- **Setup (Phase 1)**: sem dependências. T003 é gate da decisão de arquitetura
- **Foundational (Phase 2)**: depende de Setup; bloqueia todas as histórias
- **US1 (P1)**: depende de Foundational. É o MVP
- **US2 (P1)**: depende de Foundational; o modal é aberto pelo botão do banner (US1), então faz mais sentido após US1
- **US3 (P1)**: depende de US2 (modal) e de Foundational
- **US4 (P2)**: depende de Foundational; o envio no cliente (T041) estende `consent.js` após US1–US3
- **US5 (P2)**: depende de US1 e US2 (banner, modal e estilos base)
- **Polish (Phase 8)**: depende das histórias desejadas; T056 depende de autorização do PO

### Dependências entre histórias

- US1 → US2 → US3 (cadeia P1 de primeiro acesso, modal e revogação)
- US4 é independente de US2/US3 no backend (T035–T040); só T041 toca `consent.js` depois de US1
- US5 depende de US1 e US2 para validar a convivência e a acessibilidade

### Dentro de cada história

- Testes (quando existirem) antes das implementações que validam
- Validação manual (T020, T026, T032, T044, T050) ao final de cada história
- Arquivos `consent.js` e `consent.css` são compartilhados entre histórias: não rodar tarefas do mesmo arquivo em paralelo

## Exemplos de execução paralela

```text
# Foundational — após T004–T005:
T006 config/schema/custom_consent.schema.yml
T011 css/consent.css (tokens)

# US1 — código de backend/tema independente de JS:
T012 themes/custom/default/src/js/global.js (remover legado)
T013 themes/custom/default/src/css/style.css (remover legado)

# US4 — testes em paralelo:
T033 tests/src/Unit/ConsentPayloadValidatorTest.php
T034 tests/src/Kernel/ConsentLogWriterTest.php
T042 tests/src/Functional/ConsentLogEndpointTest.php
T043 tests/src/Functional/ConsentPageCacheTest.php

# US5 — formulário e teste:
T045 src/Form/ConsentSettingsForm.php
T047 tests/src/Functional/ConsentSettingsFormTest.php
```

## Estratégia de implementação

### MVP (primeiro incremento)

1. Phase 1 (incluindo o gate T003) e Phase 2
2. Phase 3 (US1): banner simétrico, bloqueio prévio e remoção do legado
3. **Validar** US1 com o quickstart (cenários 1, 2, 3 e 8)

### Entrega para go-live

As histórias P1 (US1, US2 e US3) formam o núcleo legal da LGPD (Art. 7º e 8º) e devem ir juntas. Depois, US4 (auditoria e versionamento) e US5 (administração, acessibilidade e performance), seguidos de Phase 8 (deploy).

### Incremento contínuo

1. US1 → validar → US2 → validar → US3 → validar (núcleo P1 completo)
2. US4 → validar (comprovante e versão)
3. US5 → validar (admin, acessibilidade e performance)
4. Phase 8 (deploy idempotente, `cex`, suíte e roteiro completo)

## Notas

- Não há `.specify/memory/constitution.md`, `.specify/templates/` nem `.specify/scripts/` neste repositório; os gates vêm das regras de workspace (`estagio-projeto`, `drupal-deploy-configs`, `estagio-prd-guardian`)
- Nenhuma tarefa altera `core/` ou `vendor/`
- Nenhuma tarefa executa comandos no servidor de produção; o agente só roda ambiente local (Docker) e o admin humano executa `scripts/deploy-prod.sh`
- Nenhum dado pessoal (IP, UA, uid, e-mail) vai para `custom_consent_log`
- Tarefas marcadas como `[P]` são independentes entre si quanto a arquivos; `[GATE]` exige decisão ou autorização antes de prosseguir
