# Data Model: Consentimento de cookies LGPD (074)

**Spec**: [spec.md](spec.md) · **Pesquisa**: [research.md](research.md)

Quatro entidades da spec mapeiam para: config simples (Categoria, Serviço, Versão), cookie no navegador (Preferência Ativa) e tabela (Registro de Comprovação).

## 1. Config `custom_consent.settings` (Categoria + Serviço + Versão)

Config simples, exportável em `config/sync`, editável em `/admin/config/system/custom-consent`.

| Chave | Tipo | Default (seed `1.0`) | Regra |
|-------|------|----------------------|-------|
| `policy_version` | string | `1.0` | Regex `^\d+\.\d+(\.\d+)?$`. Qualquer mudança reexibe o banner (FR-010). |
| `cookie_ttl_days` | integer | `180` | 1–395. |
| `log_retention_months` | integer | `60` | 12–120. Usado pelo cron. |
| `privacy_url` | string | `/politica-de-privacidade` | Path interno iniciado por `/`. |
| `terms_url` | string | `/termos-de-uso` | Path interno iniciado por `/`. |
| `texts.banner_title` | string | `Sua privacidade importa` | Obrigatório. |
| `texts.banner_body` | text | Texto curto em PT-BR com links | Obrigatório. |
| `texts.btn_accept_all` | string | `Aceitar todos` | |
| `texts.btn_reject` | string | `Rejeitar não essenciais` | |
| `texts.btn_configure` | string | `Configurar preferências` | |
| `texts.btn_save` | string | `Salvar preferências` | |
| `texts.modal_title` | string | `Preferências de cookies` | |
| `texts.modal_intro` | text | Explicação de finalidade/retenção | |
| `texts.footer_trigger` | string | `Preferências de Cookies` | Rótulo do gatilho do rodapé (o Twig usa o mesmo texto fixo; valor aqui é fonte para o modal). |
| `texts.reload_notice` | string | Aviso de recarga para serviços já ativos | FR-009. |
| `texts.embed_blocked` | string | `Este conteúdo depende de cookies de {category}.` | Placeholder `{category}`. |
| `texts.embed_allow` | string | `Permitir e carregar` | |
| `texts.embed_preferences` | string | `Preferências` | Botão do aviso de conteúdo bloqueado. |
| `texts.btn_close` | string | `Fechar` | Rótulo acessível dos botões de fechar. |
| `texts.link_privacy` / `texts.link_terms` | string | `Política de Privacidade` / `Termos de Uso` | Rótulos dos links do banner (URLs em `privacy_url` / `terms_url`). |
| `texts.always_active` | string | `Sempre ativo` | Rótulo da categoria `necessary` no modal. |
| `texts.no_services` | string | `Nenhum serviço ativo hoje.` | Categoria sem serviços. |
| `categories.<id>` | mapping | ver abaixo | `<id>` ∈ `necessary`, `analytics`, `functional`, `marketing` (fixos em código). |

### `categories.<id>`

| Campo | Tipo | Regra |
|-------|------|-------|
| `label` | string | Título PT-BR (ex.: `Estritamente Necessários`). |
| `description` | text | Finalidade em linguagem clara. |
| `services` | sequence de mapping | Pode ser vazia (`analytics`/`functional`/`marketing` iniciam vazias com aviso "Nenhum serviço ativo hoje"). |

`required` e `default` **não** são config: `necessary` é sempre `required=true, default=true`; as demais `required=false, default=false` (constante em código — impede desativar a regra legal por engano).

### `services[]`

| Campo | Tipo | Regra |
|-------|------|-------|
| `name` | string | Nome do serviço/cookie exibido. |
| `provider` | string | Fornecedor/origem. |
| `purpose` | string | Finalidade. |
| `retention` | string | Prazo declarado (texto livre). |
| `cookie_pattern` | string (opcional) | Glob de nome de cookie (`SESS*`, `_ga*`); vários separados por vírgula (`SESS*, SSESS*`). Em `necessary`, define a **lista de permissão** da limpeza (research R6). |

Edição no admin: um textarea por categoria, uma linha por serviço, `nome|fornecedor|finalidade|retenção|padrão` (último campo opcional). Validação rejeita linhas com < 4 campos.

### Seed de `necessary` (1.0)

| Nome | Fornecedor | Finalidade | Retenção | Padrão |
|------|------------|------------|----------|--------|
| Sessão autenticada | Eu Sou Estágio | Manter login e proteção CSRF | Sessão do navegador | `SESS*`, `SSESS*` |
| Preferência de cookies | Eu Sou Estágio | Guardar sua escolha de consentimento | 180 dias | `ese_consent` |
| Verificação antiabuso (reCAPTCHA) | Google | Prevenir bots/fraude em login, cadastros e contato | Conforme o Google (até 6 meses) | — (cookie de terceiro) |

## 2. Cookie `ese_consent` (Preferência Ativa do Titular)

| Campo JSON | Tipo | Descrição |
|------------|------|-----------|
| `id` | UUID v4 | Identificador anônimo gerado no navegador (`crypto.randomUUID()`). Reutilizado entre ações do mesmo navegador. |
| `v` | string | Versão da política aceita. |
| `ts` | integer | Epoch em segundos (UTC) da decisão. |
| `c` | objeto | `{analytics, functional, marketing}` com `0` ou `1`. `necessary` implícito. |

**Estados**:

```text
sem cookie / v ≠ policy_version / JSON inválido  → PENDENTE (banner aberto, tudo bloqueado, limpeza das opcionais)
v = policy_version                               → DECIDIDO (banner oculto, serviços conforme `c`)
```

**Transições** (cada uma grava cookie + envia comprovante):

| Ação | Resultado em `c` |
|------|------------------|
| `accept_all` | todas `1` |
| `reject_non_essential` | todas `0` |
| `custom` | conforme seletores do modal |
| `revoke` | edição pelo rodapé que resulta em categorias opcionais **antes `1` agora `0`** (todas ou parte); se o titular só ligar categorias, a ação é `custom` |

Cookie legado `lgpd_consent` é removido incondicionalmente no primeiro carregamento (FR-001).

## 3. Tabela `custom_consent_log` (Registro de Comprovação)

`hook_schema` em `custom_consent.install`:

| Coluna | Tipo (Drupal schema) | Notas |
|--------|----------------------|-------|
| `id` | `serial`, unsigned | PK. |
| `consent_uuid` | `varchar(36)`, not null | UUID anônimo do cookie. |
| `policy_version` | `varchar(16)`, not null | |
| `action` | `varchar(24)`, not null | `accept_all` \| `reject_non_essential` \| `custom` \| `revoke`. |
| `categories` | `varchar(128)`, not null | JSON `{"necessary":1,"analytics":0,"functional":0,"marketing":0}`. |
| `created` | `int`, unsigned, not null | Epoch UTC (servidor, não confiar no cliente). |

**Índices**: `created` (expurgo), `consent_uuid` (auditoria por titular que apresente o UUID).

**Não existe**: IP, user-agent, uid, e-mail, referrer. Linhas são imutáveis (sem UPDATE; sem UI de edição).

**Expurgo**: `hook_cron` apaga `created < now - log_retention_months` em lotes de 5000.

## 4. Flood (estado transitório)

Eventos Flood API `custom_consent.log` com identificador `hmac(ip)` (30/h) e `custom_consent.log_uuid` com `consent_uuid` (10/h). Expiram em 1 h na tabela `flood` do core; nunca vão para `custom_consent_log`.

## Relacionamentos

```text
settings.policy_version ──compara──▶ cookie.v      (decide PENDENTE × DECIDIDO)
settings.categories.necessary.services[].cookie_pattern ──define──▶ lista de permissão da limpeza
cookie.id ─────────────────────────────────────────▶ custom_consent_log.consent_uuid (vínculo lógico, sem FK)
```
