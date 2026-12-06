# Implementation Plan: Gestão de consentimento de cookies (LGPD)

**Branch**: `main` (workflow do projeto; spec cita `074-lgpd-consentimento-cookies`)  
**Date**: 2026-12-06  
**Spec**: [spec.md](spec.md)  
**Pesquisa**: [research.md](research.md) · **Modelo**: [data-model.md](data-model.md) · **Contratos**: [contracts/](contracts/) · **Validação**: [quickstart.md](quickstart.md)

## Summary

Substituir o banner de fachada (`defaultLgpdBanner` em `themes/custom/default/src/js/global.js` + `.lgpd-cookie-banner*` em `style.css`) por um módulo custom `custom_consent` **sem dependência contrib nova** (ADR em [research.md](research.md) R1): JS puro no `<head>` que lê o cookie `ese_consent`, bloqueia scripts/iframes `type="text/plain"` até o aceite, mostra banner simétrico (3 botões com uma única classe CSS), modal nativo `<dialog>` com 4 categorias fixas, gatilho no rodapé, versão da política administrável e comprovante minimizado em tabela própria via `POST /api/consentimento` (Flood + Origin). O PHP **nunca** lê o cookie de consentimento, preservando o cache anônimo. Provisionamento: `config/install` do módulo + `custom_configs_update_11106` idempotente + `drush cex`.

## Technical Context

| Item | Valor |
|------|--------|
| Language/Version | PHP 8.3+ / Drupal 11.4 · JS ES2017 puro (sem bundler no módulo) |
| Primary Dependencies | Core apenas (`flood`, `database`, `config`, `cron`). Sem pacote `composer` novo |
| Storage | Config simples `custom_consent.settings`; tabela `custom_consent_log` (PostgreSQL 16); cookie `ese_consent` no navegador |
| Testing | Roteiro manual do [quickstart.md](quickstart.md) + testes Kernel/Functional PHPUnit do endpoint, cron e settings (a detalhar em `tasks.md`) |
| Target Platform | Web público (anônimo + autenticado); admin routes excluídas do banner |
| Performance Goals | `CLS = 0`; `X-Drupal-Cache: HIT` idêntico com/sem cookie; `consent.js` único, sem requisições de rede no boot (orçamento ≈ 12 KB sem minificar) |
| Constraints | Sem `core/`/`vendor/`; PHP não lê `ese_consent`; sem IP/uid/UA no log; sem SSH de produção pelo agente |
| Scale/Scope | 1 módulo, 1 tabela, 1 rota, 1 form admin, 1 biblioteca JS+CSS, edição do rodapé Twig, remoção do legado no tema |

## Constitution Check

`.specify/memory/constitution.md` **não existe** neste repositório (nem `.specify/templates` e `scripts`; só `feature.json`). Gates abaixo derivados das regras de workspace (`estagio-projeto`, `estagio-fluxo-dev`, `drupal-deploy-configs`, `estagio-prd-guardian`).

| Gate | Status |
|------|--------|
| SDD — spec antes do código | PASS |
| Sem `core/` / `vendor/` | PASS |
| Estrutura → `hook_update_N` idempotente + `drush cex` | PASS — `custom_configs_update_11106` + `cex` (§Deploy) |
| Prod-owned 071 (não sobrescrever admin) | PASS — defaults só em `config/install`; update não toca settings existentes |
| Performance / cache anônimo | PASS **condicionado** ao spike R9 (HIT com/sem cookie) |
| Clean URLs | PASS — `/api/consentimento`, `/admin/config/system/custom-consent` |
| Segurança de dados (minimização) | PASS — log sem PII; Flood com IP pseudonimizado e expirável |
| Contrib first | **Desvio justificado** — contrib avaliado e rejeitado (R1); gatilho de reversão definido |
| PRD guardião | **Pendente de autorização do PO** (ver abaixo) |

## Project Structure

```text
modules/custom/custom_consent/
├── custom_consent.info.yml            # core_version_requirement ^11
├── custom_consent.install             # hook_schema (custom_consent_log), hook_uninstall
├── custom_consent.module              # hook_page_attachments, hook_cron, hook_theme (se necessário)
├── custom_consent.routing.yml         # /api/consentimento, /admin/config/system/custom-consent
├── custom_consent.permissions.yml     # administer custom consent
├── custom_consent.services.yml        # custom_consent.log_writer
├── custom_consent.libraries.yml       # consent (head), consent.css
├── custom_consent.links.menu.yml      # entrada em Configuração do sistema
├── config/install/custom_consent.settings.yml
├── config/schema/custom_consent.schema.yml
├── src/Controller/ConsentLogController.php
├── src/Form/ConsentSettingsForm.php
├── src/ConsentLogWriter.php           # insert + purge (testável)
├── src/ConsentPayloadValidator.php    # validação estrita (testável)
├── js/consent.js
├── css/consent.css
└── tests/src/{Unit,Kernel,Functional}/...

config/sync/custom_consent.settings.yml        # via drush cex
config/sync/core.extension.yml                 # via drush cex
modules/custom/custom_configs/custom_configs.install   # +update_11106
themes/custom/default/templates/block/block--default-footer.html.twig  # gatilho
themes/custom/default/src/js/global.js         # remove defaultLgpdBanner + helpers
themes/custom/default/src/css/style.css        # remove .lgpd-cookie-banner*, ajusta .grecaptcha-badge/.whatsapp
themes/custom/default/dist/**                  # rebuild (npm run build)
PRD.md                                         # §3.6, §4.3, §5.1, §6.4, §7, §10 (cirúrgico)
```

## Implementation approach

### WS1 — Remoção do legado (FR-001)

- `global.js`: remover `CONSENT_*`, `setFunctionalCookie`, `getCookie`, `pushConsentDenied`, `hasDecision`, `isAuthenticatedUser`, `hideBanner`, `showBanner`, `write*Consent`, `ensureBannerMarkup`, `blockEmbedsWithoutConsent`, `enforceDeniedConsentOnLoad`, `Drupal.behaviors.defaultLgpdBanner`. Confirmar com `rg` que `getCookie`/`setFunctionalCookie` não têm outro uso antes de apagar.
- `style.css`: remover `.lgpd-cookie-banner*`, `body:has(#lgpd-cookie-banner…) .grecaptcha-badge` (2 ocorrências) e `.lgpd-cookie-banner:not(.is-visible)`; manter `.grecaptcha-badge{z-index}`.
- Rebuild do tema e commit de `dist/` (já versionado). O cookie `lgpd_consent` é apagado pelo novo JS.
- Remover `.embed-consent-warning` do CSS do tema se existir; o novo estilo vive em `consent.css`.

### WS2 — Módulo `custom_consent` (back-end)

- `hook_page_attachments`: em rotas **não admin** anexa `custom_consent/consent` e `drupalSettings.customConsent` (versão, TTL, textos, categorias, URLs, endpoint) com `#cache.tags = config:custom_consent.settings`. **Sem** `cache contexts` de cookie.
- `ConsentLogController::log()`: aplica o contrato [consent-log-endpoint.md](contracts/consent-log-endpoint.md): tamanho → content-type → Origin → JSON → `ConsentPayloadValidator` → Flood (IP HMAC + UUID) → `ConsentLogWriter::insert()` → `204`. Respostas com `no-store`.
- `hook_cron`: `ConsentLogWriter::purge()` em lotes de 5000, retenção da config.
- `ConsentSettingsForm`: campos de [data-model.md](data-model.md) §1; textarea por categoria no formato `nome|fornecedor|finalidade|retenção|padrão`; validação de versão e linhas. Em `submitForm` só grava a config (ela mesma invalida o cache por tag).
- Schema da config obrigatório (`custom_consent.schema.yml`) para `config:inspect`.

### WS3 — Front-end (`consent.js` / `consent.css`)

- **Boot síncrono (head)**: remove `lgpd_consent`; define `window.dataLayer` + `consent default` negado; lê/valida `ese_consent`; se PENDENTE, aplica `html.consent-pending` imediatamente e dispara limpeza de cookies não permitidos (R6).
- **Behavior `customConsent`** (`DOMContentLoaded`): monta banner e `<dialog>` a partir de `drupalSettings`; liga `[data-custom-consent-open]` por delegação; ativa serviços conforme o estado (`text/plain` → script, `data-consent-src` → `src`).
- **Ações** (`accept_all`, `reject_non_essential`, `custom`, `revoke`) → grava cookie → `consent update` → evento `custom-consent:change` → envia comprovante (contrato) → limpeza se houve revogação → exibe `reload_notice` quando houver serviço opt-in já executado.
- **Acessibilidade**: banner `role="dialog"` não modal com `aria-labelledby`/`aria-describedby`; modal em `<dialog>`; seletores como `<input type="checkbox" role="switch">` com `<label>`; a categoria `necessary` com `checked disabled aria-disabled`; foco inicial no título do modal, retorno ao acionador no `close`.
- **CSS**: `.ese-consent__btn` única para os 3 botões (mesma altura, fonte, contraste ≥ 4,5:1 — texto branco sobre `#023C62`, borda 2 px igual); laranja `#FD7B1A` só em foco/realce. Desktop: cartão inferior-esquerdo; mobile: folha inferior com `max-height:60vh` e recuo estático de `.whatsapp-float-block`/`.grecaptcha-badge` via `html.consent-pending` (ver [research.md](research.md) R10).
- Tela 320–390 px / zoom 200%: corpo do modal com `overflow:auto`; cabeçalho e rodapé de ações `position: sticky`.

### WS4 — Rodapé (FR-008)

Em `block--default-footer.html.twig`, adicionar após o loop de `institucional_links` (lista desktop e acordeão mobile) um `<li>` com `<button type="button" class="footer-link-button" data-custom-consent-open>`; estilizar para parecer link (reutilizar `.footer-links a`). Sem alterar o array de links (que é só `href`).

### WS5 — Deploy automatizado (FR-018, SC-010)

1. `custom_configs_update_11106()`: se `custom_consent` não instalado → `module_installer->install(['custom_consent'])` (cria tabela + grava `config/install` **uma vez**); caso já instalado → no-op com mensagem. Nunca reescreve `custom_consent.settings` existente.
2. Na origem: `drush cex` e commit de `config/sync/custom_consent.settings.yml` + `core.extension.yml`.
3. Esteira prod (`scripts/deploy-prod.sh`): `updb` → `cim` → `updb` → `cim` → `cr`. Com `config_ignore=*`, o `cim` não altera `core.extension`/settings ativos; o `updb` instala o módulo. Bootstrap de ambiente novo: `cim` clássico instala o módulo pelo `core.extension`.
4. Após `cr`, o primeiro `GET /` já serve o novo JS (aggregation/asset cache invalidados).
5. Execução local pelo agente: `docker compose exec -T drupal vendor/bin/drush updb -y`, `cex -y`, `cr` (regra de reinício). **Sem acesso ao servidor de produção** — comandos de prod ficam no quickstart para o administrador humano.

### WS6 — PRD (guardião)

A spec classifica a feature como estrutural. **Antes da implementação** perguntar ao PO (pergunta já registrada em `spec.md`). Se autorizado: edição cirúrgica de `PRD.md` §3.6 (gatilho no rodapé), §4.3 (módulo `custom_consent`), §5.1 (`POST /api/consentimento`), §6.4 (LGPD), §7 (M7), §10 (rotas). §4.2 **não muda** (sem contrib novo).

### WS7 — Testes automatizados (a detalhar em tasks)

- Unit: `ConsentPayloadValidator` (casos válidos/inválidos, coerência por ação).
- Kernel: `ConsentLogWriter` (insert/purge por retenção), schema da config.
- Functional: `POST /api/consentimento` — `204`, `400`, `403` (Origin externo), `409`, `413`, `415`, `429`; resposta sem `Set-Cookie`; página anônima com e sem cookie `ese_consent` devolve mesmo corpo e `X-Drupal-Cache`.
- Manual (quickstart): bloqueio, simetria, revogação/limpeza, versionamento, WCAG, CLS, convivência com WhatsApp/reCAPTCHA.

## Riscos e pontos em aberto

| Risco | Mitigação |
|-------|-----------|
| Reimplementar um CMP (superfície própria) | Escopo mínimo; contrato de marcação documentado; reversão a `klaro` se o spike R9 mostrar cobertura barata |
| JS no `<head>` bloqueante | Arquivo único pequeno; sem rede; boot só lê cookie |
| `<dialog>` em navegadores antigos | Safari ≥ 15.4/Firefox ≥ 98; fallback = banner continua operável e bloqueio permanece (falha fechada) |
| Recuo de WhatsApp/reCAPTCHA no mobile com altura estática | `max-height:60vh` + validação a 360/390/414 px; ajustar valor no CSS |
| Flood grava IP pseudonimizado | HMAC com salt do site, expira em 1 h; documentado na política de privacidade (não alterada por esta feature) |
| Cookies de terceiros e `HttpOnly` não apagáveis por JS | Declarado em R6 e no `reload_notice` |
| Texto jurídico do banner/inventário | Seed é proposta técnica; revisão jurídica do cliente fica fora do escopo e é editável no admin |
| Não verificado nesta etapa | Código de `klaro`/`cookies` (só metadados do composer); `CLS` real; `X-Drupal-Cache` — todos no spike R9 e quickstart |

## Constitution Check (pós-desenho)

| Gate | Status |
|------|--------|
| Cache anônimo (FR-013) | PASS no desenho (sem leitura PHP do cookie); validar no quickstart §6 |
| Config nova à mão | Só `config/install` do módulo (defaults) — `config/sync` vem de `drush cex` |
| Prod-owned 071 | PASS — update não reaplica seed |
| Seeds de arquivos (057) | N/A — sem arquivos/assets |
| Complexidade | Módulo novo justificado em R1/R2; sem abstrações além de Validator + Writer testáveis |
