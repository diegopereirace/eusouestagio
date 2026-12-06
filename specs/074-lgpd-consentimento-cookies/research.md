# Research: Consentimento de cookies LGPD (074)

**Data**: 2026-12-06 · **Spec**: [spec.md](spec.md) · **Plano**: [plan.md](plan.md)

Todas as questões abertas do Technical Context foram resolvidas abaixo. Não restou `NEEDS CLARIFICATION`.

## R1 — ADR: contrib (`klaro` / `cookies`) vs módulo custom enxuto

**Fatos verificados** (via `composer show -a` no container, 2026-12-06):

| Pacote | Versões relevantes | Requer |
|--------|--------------------|--------|
| `drupal/klaro` | 3.1.2 estável; 3.2.0-rc2 | `drupal/core ^10.2 \|\| ^11`, `drupal/klaro_js ~3.0.0` |
| `drupal/cookies` | 1.2.17 estável; 2.0.0-rc3 | `drupal/core ^10.3 \|\| ^11`, `jfeltkamp/cookiesjsr ^2` |

Não foi lido o código dos dois módulos nesta etapa; a coluna "cobre?" abaixo vem da descrição do pacote e do que a spec exige. **Validar com um spike de 1 hora antes de congelar a decisão** (ver R9).

| Requisito da spec | `klaro` | `cookies` | Custom enxuto |
|-------------------|---------|-----------|---------------|
| 4 categorias PT-BR fixas, 1ª não desativável | Parcial (apps/purposes configuráveis) | Sim (grupos) | Sim |
| Simetria de 3 botões (ANPD) no 1º nível | Depende do tema/override do Klaro | Depende do tema/override | Total controle |
| Versão da política forçando novo aceite (FR-010) | A confirmar | A confirmar | Nativo (comparação `cookie.v` × config) |
| Comprovante server-side minimizado (FR-011/012) | Não nativo | Não nativo | Nativo (tabela + endpoint) |
| Rodapé "Preferências de Cookies" (FR-008) | Sim (API JS) | Sim (API JS) | Sim |
| `CLS = 0`, cache anônimo intacto (FR-013/014) | Bundle JS/CSS de terceiros no head; a medir | Idem | Overlay fixo; sem leitura de cookie no PHP |
| Visual da marca (Poppins, `#023C62`, `#FD7B1A`) | Override pesado de CSS | Override pesado de CSS | Tokens CSS próprios |
| Nova dependência em `composer.json`/PRD §4.2 | Sim (+ `klaro_js`) | Sim (+ `cookiesjsr`) | Não |
| Superfície de manutenção | Atualizações de segurança do contrib | Idem (2.x ainda RC) | Código nosso (~400 linhas JS/PHP) |

**Decisão**: módulo custom `custom_consent`, **sem dependência contrib nova**. Contrib seguiria sendo necessário para comprovante, versão e visual; ficaria "contrib + módulo custom + override de CSS", mais código que só o custom.

**Alternativas rejeitadas**:
- `drupal/klaro` + submódulo de auditoria: híbrido dobra a superfície e ainda exige reescrever o visual.
- `drupal/cookies` 2.x: ainda RC; 1.2.x estável tem UI própria difícil de simetrizar.

**Gatilho de reversão**: se o spike R9 mostrar que `klaro` cobre simetria + versão + CLS=0 com menos de ~150 linhas de override, reabrir o ADR antes do `/speckit-tasks`.

## R2 — Onde fica o código

**Decisão**: novo módulo `modules/custom/custom_consent`, não dentro de `custom_configs`.

**Racional**: `custom_configs.install` já tem ~20 mil linhas. O módulo novo concentra schema, rota, config, JS/CSS e cron. A ativação em produção entra por **um** `custom_configs_update_11106` (instala o módulo via `module_installer`, padrão do `11103` para `config_ignore`), porque `config_ignore=*` impede que `core.extension` do Git chegue à produção.

## R3 — Biblioteca de UI/estado: JS puro, sem bundle

**Decisão**: `js/consent.js` em ES2017 puro, sem dependências além de `core/drupal`, `core/drupalSettings`, `core/once`. Carregado como biblioteca do módulo, **no `<head>`**, para decidir o estado antes da primeira pintura.

**Racional**: precisa ler o cookie e marcar `html.consent-pending` antes do primeiro paint (para o recuo de WhatsApp/selo reCAPTCHA sem `CLS`). O arquivo é pequeno, então o custo de bloquear o parser é baixo. Sem Vite/npm no módulo: build do tema só muda para **remover** o código legado.

**Modal**: elemento nativo `<dialog>` com `showModal()`. Entrega gratuitamente focus trap (conteúdo externo `inert`), fechamento por `Esc` e devolução de foco ao acionador (FR-016). Suporte: Chrome 37+, Firefox 98+, Safari 15.4+ (aceitável para o público).

**Banner**: `<div role="dialog" aria-labelledby aria-modal="false">` (não bloqueante), `<dialog>` não serve porque a navegação por trás deve seguir utilizável.

## R4 — Estado do titular: cookie próprio, nunca lido pelo PHP

**Decisão**: cookie `ese_consent`, first-party, `Path=/`, `SameSite=Lax`, `Secure` quando `https`, **não** `HttpOnly` (o JS precisa lê-lo), validade 180 dias renovada a cada decisão. Valor: JSON compacto URL-encoded `{"id","v","ts","c":{"analytics":0|1,"functional":0|1,"marketing":0|1}}`.

**Racional (FR-013)**: o cache de página do Drupal (`page_cache`) e eventual proxy só variam por cookie de sessão. Se o PHP **nunca** ler `ese_consent`, o HTML anônimo é idêntico para todos. Regra de desenho: nenhum `#cache.contexts => ['cookies:ese_consent']` e nenhum código PHP lê `$_COOKIE['ese_consent']`. Teste de regressão no quickstart.

**Alternativa rejeitada**: `localStorage` — não vai ao servidor, mas o cookie é o mecanismo documentado pela ANPD e permite compartilhar entre subdomínios no futuro.

**Falha fechada (edge case)**: se `document.cookie` não persistir (gravação → leitura diferente), o JS mantém tudo bloqueado e mostra o banner a cada página, sem quebrar a navegação.

## R5 — Bloqueio prévio e padrão de encapsulamento (FR-002, FR-007)

**Decisão**: contrato declarativo em marcação (detalhado em [contracts/gating-markup.md](contracts/gating-markup.md)):

- Script: `<script type="text/plain" data-consent-category="analytics" data-consent-src="https://…">` — o navegador não executa `text/plain`; o JS troca para `text/javascript` e injeta `src` só após consentimento.
- Iframe: `class="embed-requires-consent"` + `data-consent-category` + `data-consent-src` (compatível com o seletor legado `.embed-requires-consent` do tema atual; `src` real nunca presente no HTML).
- Evento `custom-consent:change` e `Drupal.customConsent.has(category)` para código custom.
- **Google Consent Mode v2**: `consent default` negado emitido no `<head>` (antes de qualquer tag); `consent update` a cada mudança. Mapeamento: `analytics` → `analytics_storage`; `functional` → `functionality_storage` + `personalization_storage`; `marketing` → `ad_storage` + `ad_user_data` + `ad_personalization`; `security_storage` sempre `granted`.

**Racional**: hoje não há tags de terceiros (baseline do spec), então o contrato é o entregável; nenhuma tag é inventada.

## R6 — Revogação e limpeza de cookies (FR-009, SC-005)

**Decisão**: limpeza por **lista de permissão** (fail-safe pró-privacidade): ao salvar/revogar, o JS apaga todo cookie legível em `document.cookie` cujo nome **não** case com os padrões declarados na categoria "Estritamente Necessários" (`SESS*`, `SSESS*`, `ese_consent`, …). Tenta `domain` do host e dos domínios-pai e `path` `/` + caminhos ancestrais.

**Exceção fixa em código**: cookies de estado de interface do core (`has_js`, `Drupal.toolbar.*`, `Drupal.tableDrag.*`) nunca são apagados (constante `UI_COOKIES` em `consent.js`); sem rastreio, evitam quebrar toolbar e arrastar-e-soltar para usuários logados.

**Limites declarados**: cookies `HttpOnly` e de terceiros (ex.: `_GRECAPTCHA` em `google.com`) não são acessíveis por JS; scripts já em memória só param após recarregar — o modal exibe aviso quando houver serviço opt-in ativo na aba (FR-009).

**Alternativa rejeitada**: apagar só por padrões das categorias opcionais (lista negra) — esqueceria cookies não declarados.

## R7 — Comprovante de auditoria (FR-011, FR-012)

**Decisão**: tabela `custom_consent_log` via `hook_schema` (PostgreSQL 16), endpoint `POST /api/consentimento` (JSON), limpeza em `hook_cron`.

- **Minimização**: colunas `consent_uuid`, `policy_version`, `action`, `categories`, `created` (UTC). **Sem** IP, user-agent, uid ou referrer.
- **Antiabuso**: (1) `Origin`/`Referer` precisa ter o mesmo host da requisição; (2) `Content-Type: application/json`, corpo ≤ 1 KB; (3) validação estrita de esquema (UUID v4, `version` igual à vigente, `action` em enum, três booleanos); (4) Flood API: 300 requisições/h por IP **pseudonimizado** (teto alto por causa de NAT/proxy; era 30/h) (HMAC com `private_key`/`hash_salt`, identificador expira em 1 h) e 10/h por `consent_uuid`.
- **CSRF**: não usa `_csrf_token` (anônimo sem sessão não tem token e isso criaria cookie de sessão, quebrando cache). A defesa é Origin + rate limit + validação; o endpoint só **insere** linha minimizada, sem efeito sobre dados de terceiros.
- **Resiliência no cliente**: `fetch(..., {keepalive:true})`; em falha grava **um** payload pendente em `localStorage` e reenvia no próximo carregamento. A escolha local vale imediatamente.
- **Retenção**: 60 meses (config), expurgo em lotes de 5000 por cron.

**Alternativa rejeitada**: entidade/config entity para o log — custo desnecessário; tabela simples basta e é imutável por desenho (sem UI de edição).

## R8 — Administração e provisionamento (FR-017, FR-018, prod-owned 071)

**Decisão**:

- Config simples `custom_consent.settings` (schema em `config/schema/custom_consent.schema.yml`); formulário em `/admin/config/system/custom-consent`, permissão `administer custom consent`.
- Categorias são **fixas em código** (4 ids: `necessary`, `analytics`, `functional`, `marketing`); a administração edita título, descrição, serviços e textos — não cria/remove categorias (reduz erro regulatório).
- Defaults em `config/install/custom_consent.settings.yml` do módulo: o `module_installer` grava **uma vez**; reexecuções não sobrescrevem (idempotente por construção).
- `custom_configs_update_11106` instala o módulo se ausente e não toca em settings já existentes. Em seguida `drush cex` grava `custom_consent.settings` e `core.extension` em `config/sync` (documentação/bootstrap).
- Em produção, `config_ignore=*` faz o `cim` ser no-op sobre `custom_consent.settings` depois de editado — comportamento desejado.
- Versão da política: campo em `custom_consent.settings`, validada por regex `^\d+\.\d+(\.\d+)?$`.

## R9 — Spike de risco (antes de `/speckit-tasks`)

1. Rodar `composer require drupal/klaro` em branch descartável **só** para confirmar simetria de botões, versão da política e `CLS` com o overlay padrão. Se atender com pouco override, reabrir R1.
2. Medir `CLS` do overlay fixo + recuo do WhatsApp em 390 px e 1440 px.
3. Confirmar no ambiente local que `system.performance` mantém `cache.page.max_age > 0` e que `/` anônimo devolve `X-Drupal-Cache: HIT` com e sem cookie `ese_consent`.

### Resultado do spike (2026-12-06, execução do T003)

**Veredito: ADR R1 mantido (módulo custom). Gate do T003 não acionado.**

| Item | Resultado | Como foi obtido |
|------|-----------|-----------------|
| 1. `klaro` cobre simetria + versão + comprovante com < ~150 linhas de override? | **Não confirmado por instalação.** Não rodei `composer require drupal/klaro` (alteraria `composer.json`/`composer.lock`/`vendor` do projeto). Inspecionei o pacote npm `klaro@0.7.21` (base do `klaro_js`): o gerenciador de consentimento não tem noção de versão da política (só callbacks) e não há envio de comprovante ao servidor. Versão e comprovante (FR-010/011/012) teriam de ser escritos de qualquer forma, e a simetria dos botões depende de CSS próprio. A conclusão é por análise do código-fonte, não por teste do módulo Drupal `klaro` | `npm pack klaro@0.7` + leitura de `src/consent-manager.js` e `src/utils/api.js` |
| 2. CLS do overlay fixo | **`CLS = 0` medido** com o banner aberto: `/` em 390 px (emulação) e `/vagas` em ~874 px. 0 `layout-shift` registrado nos dois. **Não medido**: Lighthouse completo, `/` em 1440 px, 360/414 px | `PerformanceObserver` (`layout-shift`, `buffered`) no navegador do Cursor |
| 3. Cache anônimo | `X-Drupal-Cache-Contexts` das páginas anônimas **não contém cookie próprio** (só `cookies:big_pipe_nojs`, do core). O HTML de `/` com e sem `Cookie: ese_consent=…` tem as mesmas diferenças que duas requisições sem cookie (6 linhas com `js-view-dom-id` aleatório de Views) ⇒ o cookie não altera o HTML. **`X-Drupal-Cache: HIT` não foi observado**: neste ambiente local nenhuma página anônima (nem `/user/password`, core puro) gera HIT, mesmo com `cache.page.max_age = 300`; a causa é anterior à feature e não foi investigada. A prova de HIT fica para `ConsentPageCacheTest` (não executado, ver quickstart) ou para o ambiente de homologação | `curl` + `http.response.debug_cacheability_headers` temporário (revertido) |

Configuração temporária usada no spike (revertida): `system.performance cache.page.max_age = 300` e `sites/default/services.yml` (ignorado pelo Git) com o parâmetro de debug de cacheabilidade.

## R10 — Layout e coexistência (FR-014, FR-015)

**Decisão**:

- Desktop (≥ 768 px): cartão fixo **inferior esquerdo** (`left:16px; bottom:16px; max-width:440px`) — não encosta no WhatsApp (inferior direito) nem no selo reCAPTCHA (inferior direito).
- Mobile (< 768 px): folha inferior de largura total; `html.consent-pending` (marcada pelo JS no `<head>` antes do paint) recua `.whatsapp-float-block` e `.grecaptcha-badge` por **offset estático em CSS** (sem medir altura em runtime ⇒ sem `CLS`). A altura máxima do banner mobile é limitada por CSS (`max-height: 60vh`, scroll interno) para o offset ser previsível.
- `z-index`: banner 1070, modal (`<dialog>` na top layer), WhatsApp mantém 1050, selo reCAPTCHA 1990 → o selo precisa recuar (regra existente `body:has(#lgpd-cookie-banner…)` é **removida** e substituída por `html.consent-pending .grecaptcha-badge`).
- Tokens CSS: `--consent-navy:#023C62`, `--consent-ink:#0F172A`, `--consent-accent:#FD7B1A`; botões com mesma classe base (`.ese-consent__btn`) — a simetria é garantida por **uma única regra de CSS**, não por três variantes.
- Contraste: branco sobre `#023C62` ≈ 11:1; `#FD7B1A` **não** é usado como fundo de botão com texto branco (≈ 2.7:1, reprova AA) — só como foco/realce.
