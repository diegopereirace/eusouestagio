# Feature Specification: Hardening e performance de runtime em produção

**Feature Directory**: `specs/075-prod-runtime-hardening`  
**Feature Branch**: `075-prod-runtime-hardening`  
**Created**: 2026-12-08  
**Status**: Ready for implementation  
**Predecessors**: `060-build-assets-webperf`, `061-ocultar-identidade-drupal`, `070-script-deploy-producao`, `071-config-prod-owned`, `074-lgpd-consentimento-cookies`  
**Related (fora de escopo)**: `069-hardening-backup-drp` (VPS/SSH/backups/DRP)  
**Input**: "Definir melhores práticas de produção: não mostrar dados sensíveis/erros, garantir cache e carregamentos otimizados — só produção."

## Escopo

### Inclui

- Ocultar erros/warnings PHP e mensagens técnicas do Drupal na UI pública (`system.logging.error_level = hide` no ativo + override em `settings.php.prod`).
- Checklist PHP de produção: `display_errors=Off`, `expose_php=Off`, OPcache habilitado (operador na VPS).
- `trusted_host_patterns` para `eusouestagio.com.br` e `www.eusouestagio.com.br` no template de produção.
- Cache de página anônima com `system.performance.cache.page.max_age = 3600`, mantendo CSS/JS preprocess/compress ativos.
- Desinstalação idempotente de `devel` e `devel_php` em destino (necessário com `config_ignore=*`).
- Limpeza de `development_settings` (Twig debug / bins de render desabilitados).
- Runbook + script de verificação somente leitura para o operador humano na VPS.

### Fora

- Backups GFS, SSH/firewall, DRP e Compose hardening (feature `069`).
- Redis/Memcache ou CDN.
- Correção da causa raiz do warning `unknown-error` do módulo `recaptcha` (contrib) — apenas ocultação do vazamento na UI.
- Execução remota SSH pelo agente (regra `estagio-acesso-vps`).
- Alterações em `core/` ou `vendor/`.
- Ligar `reverse_proxy` sem proxy/CDN confirmado (Apache direto na VPS).

## User Scenarios & Testing *(mandatory)*

### User Story 1 — Visitante não vê erros técnicos (Priority: P1)

Como visitante anônimo, quero que falhas de formulário (CAPTCHA, usuário/e-mail duplicado) mostrem apenas mensagens de negócio em português, sem paths PHP, stack traces ou avisos do core/contrib.

**Why this priority**: O print em produção já vazou `modules/contrib/recaptcha/recaptcha.module` — superfície de ataque e má UX.

**Independent Test**: Submeter cadastro com dados inválidos/duplicados; inspecionar HTML/modal — zero `Warning:`, zero caminhos `modules/`.

**Acceptance Scenarios**:

1. **Given** produção com `settings.php` alinhado ao `.prod` e hook aplicado, **When** um formulário público gera warning PHP interno, **Then** a UI mostra só mensagens de validação de negócio e o detalhe técnico fica só no watchdog/syslog.
2. **Given** `display_errors=Off` no PHP da VPS, **When** ocorre um notice/warning, **Then** a resposta HTTP não inclui o texto bruto do PHP.

---

### User Story 2 — Cache anônimo e agregação ativos (Priority: P1)

Como operador, quero page cache com TTL de 1 h e CSS/JS agregados para visitantes anônimos, reduzindo TTFB e número de requests.

**Independent Test**: Duas requisições anônimas a `/`; segunda com `X-Drupal-Cache: HIT`; HTML com CSS/JS agregados.

**Acceptance Scenarios**:

1. **Given** hook `11111` aplicado, **When** se lê `system.performance`, **Then** `cache.page.max_age = 3600` e preprocess CSS/JS = TRUE.
2. **Given** visitante anônimo após `drush cr`, **When** faz 2 GETs em `/`, **Then** a segunda responde `X-Drupal-Cache: HIT` (ou equivalente de page cache) e `Cache-Control` reflete max-age positivo.

---

### User Story 3 — Superfície Drupal de debug fechada (Priority: P1)

Como operador de go-live, quero `devel`/`devel_php` ausentes, hosts confiáveis configurados e Twig debug off em produção.

**Independent Test**: `drush pm:list`, grep em `settings.php` ativo, ausência de marcação Twig debug no HTML.

**Acceptance Scenarios**:

1. **Given** `updb` da feature, **When** se lista módulos habilitados, **Then** `devel` e `devel_php` não estão enabled.
2. **Given** `settings.php` ativo espelhando `.prod`, **When** se inspeciona trusted hosts, **Then** apenas padrões do domínio canônico (e www) são aceitos.
3. **Given** keyvalue `development_settings`, **When** o hook roda (ou já rodou), **Then** chaves de Twig debug / cache disable estão ausentes.

---

## Requirements

### Functional

- **FR-001**: `settings.php.prod` MUST definir `error_level = hide` e `trusted_host_patterns` para o domínio canônico (+ www).
- **FR-002**: `hook_update_N` idempotente MUST garantir `error_level=hide`, `max_age=3600`, preprocess TRUE, uninstall devel/devel_php, limpar `development_settings`.
- **FR-003**: Origem MUST exportar via `drush cex` `system.performance`, `system.logging` e `core.extension` alinhados.
- **FR-004**: Runbook MUST documentar alinhamento do `settings.php` ativo, PHP ini de prod e verificação curl/drush — executado só pelo operador.
- **FR-005**: Script de check MUST ser somente leitura (asserts); não altera config nem reinicia serviços sem comando explícito do operador no runbook.

### Non-functional

- **NFR-001**: Zero vazamento de paths/stack na UI anônima após deploy.
- **NFR-002**: Page cache anônimo utilizável (HIT na 2ª request em página pública estável).
- **NFR-003**: Compatível com esteira `071` / `scripts/deploy-prod.sh` (`updb` aplica a feature com `config_ignore=*`).

## Success Criteria

- **SC-001**: Formulário público com erro não exibe `Warning:` / path de módulo.
- **SC-002**: `config:get system.logging error_level` → `hide` em prod.
- **SC-003**: `config:get system.performance cache.page.max_age` → `3600`.
- **SC-004**: 2ª request anônima a `/` com `X-Drupal-Cache: HIT`.
- **SC-005**: `devel` e `devel_php` não enabled em prod.
- **SC-006**: Reexecução do hook = no-op seguro.

## Assumptions

- Domínio canônico: `eusouestagio.com.br` (www opcional redirecionado ou também servido).
- Stack prod = Apache + mod_php na VPS; sem reverse proxy obrigatório nesta feature.
- Local permanece com `error_level=verbose` via `settings.php` (não `.prod`).
- Segredos reCAPTCHA continuam só no `settings.php` ativo (não no Git).
