# Quickstart: validar consentimento de cookies (074)

Guia de validação ponta a ponta. Contratos: [consent-log-endpoint](contracts/consent-log-endpoint.md), [gating-markup](contracts/gating-markup.md). Modelo: [data-model.md](data-model.md). O roteiro de aceite funcional completo está em [spec.md](spec.md) (§ Roteiro Objetivo de Validação de Aceite).

## Pré-requisitos

- Ambiente local: `docker compose up -d` (Drupal em `http://localhost:8082`, PostgreSQL 16).
- Tema compilado: `npm run build` em `themes/custom/default` (remove o legado do `dist/`).
- Janela anônima limpa e DevTools (Application, Network, Lighthouse).

## Aplicar a feature (origem)

```powershell
docker compose exec -T drupal vendor/bin/drush updb -y     # roda custom_configs_update_11106
docker compose exec -T drupal vendor/bin/drush cex -y      # exporta custom_consent.settings + core.extension
docker compose exec -T drupal vendor/bin/drush cr
```

Esperado: módulo `custom_consent` habilitado; tabela `custom_consent_log` existe; `/admin/config/system/custom-consent` acessível ao administrador. Reexecutar `updb` é no-op.

## Produção (executado pelo administrador humano; o agente não acessa o servidor)

Runbook em `specs/016-deploy-producao-layout/contracts/deploy-runbook.md`; a partir de `/var/www/html`:

```bash
git pull && composer install --no-dev
bash scripts/deploy-prod.sh   # updb → cim → updb → cim → cr
```

Pré-requisito: `settings.php` ativo alinhado a `settings.php.prod` (`config_sync_directory = 'config/sync'`). Nenhuma etapa manual no admin.

Atrás de Nginx/CDN, confirmar que o `settings.php` ativo define `reverse_proxy`, `reverse_proxy_addresses` e `reverse_proxy_trusted_headers` (modelo comentado em `settings.php.prod`); sem isso `getClientIp()` devolve o IP do proxy e o limite por IP do endpoint passa a ser global.

## Cenários de validação

| # | Cenário | Como verificar | Esperado |
|---|---------|----------------|----------|
| 1 | Bloqueio prévio (SC-001) | Anônimo em `/` e `/vagas`; Application > Cookies; Network | Só cookies necessários; nenhum script `text/plain` executado; banner visível |
| 2 | Simetria (SC-002) | Inspecionar os 3 botões | Mesma altura, fonte e classe `.ese-consent__btn`; contraste ≥ 4,5:1; links para `/politica-de-privacidade` e `/termos-de-uso` funcionam |
| 3 | Rejeitar | "Rejeitar não essenciais"; recarregar | Banner some e não volta; cookie `ese_consent` com `c` todas `0`; linha `reject_non_essential` no log |
| 4 | Granular | Rodapé > Preferências; só "Desempenho e Analytics" > Salvar | Só analytics autorizado; log `custom` |
| 5 | Aceitar todos | "Aceitar todos" | Serviços opcionais liberados sem recarregar; log `accept_all` v `1.0` |
| 6 | Revogar (SC-005) | Rodapé desktop e acordeão mobile > desligar tudo > Salvar | Log `revoke`; cookies não permitidos removidos em < 1 s; aviso de recarga se houver serviço ativo |
| 7 | Versão (SC-007) | Admin: `policy_version` 1.0 → 1.1; recarregar navegador com aceite 1.0 | Banner reaparece; opcionais bloqueados |
| 8 | Legado | Criar cookie `lgpd_consent=accepted`; recarregar | Cookie removido; novo banner exibido |
| 9 | Cache (SC-004) | Duas requisições anônimas a `/`, uma com `Cookie: ese_consent=…` | Mesmo `X-Drupal-Cache: HIT` e mesmo corpo HTML |
| 10 | CLS (SC-003) | Lighthouse mobile/desktop em `/`, `/vagas` | CLS = 0,00 com banner aberto |
| 11 | Teclado/leitor (SC-008) | Só `Tab`, `Shift+Tab`, `Enter`, `Espaço`, `Esc` | Ordem lógica; foco preso no modal; `Esc` devolve foco ao gatilho; axe sem violações críticas/sérias |
| 12 | Formulários e flutuantes (SC-009) | `/cadastro/candidato`, `/cadastro/empresa`, `/contato`, `/user/login` em 390 px e 1440 px | WhatsApp e selo reCAPTCHA visíveis e clicáveis; submissão funciona |
| 13 | Embed bloqueado | Inserir `iframe.embed-requires-consent` de teste | Sem `src` nem conexão ao terceiro; aviso com botões; "Permitir e carregar" carrega |
| 14 | Falha fechada | Bloquear cookies no navegador | Opcionais continuam bloqueados; navegação normal |
| 15 | Endpoint (SC-006) | `curl` conforme contrato: válido, Origin externo, JSON inválido, 11ª chamada/h com o mesmo `id` (ou 301ª por IP) | `204`, `403`, `400`, `429`; sem `Set-Cookie`; sem IP/uid/UA na tabela |
| 16 | Retenção | Reduzir `log_retention_months` em ambiente de teste, inserir linha antiga, `drush cron` | Linha expirada removida |
| 17 | Prod-owned (SC-010) | Alterar texto no admin; reexecutar `updb` + `cim` | Texto editado preservado |

## Consulta de auditoria

```powershell
docker compose exec -T drupal vendor/bin/drush sql:query "SELECT consent_uuid, policy_version, action, categories, to_timestamp(created) FROM custom_consent_log ORDER BY id DESC LIMIT 10"
```

No container local do `drupal` o `psql` não está instalado, então `sql:query` falha ali. Alternativa: um script PHP que lê `custom_consent_log` pela API de banco e roda com `drush php:script`.

## Testes automatizados

```powershell
docker compose exec -T drupal vendor/bin/phpunit -c core modules/custom/custom_consent
```

Boot do `consent.js` (Node 20+, sem dependências; roda no ambiente atual):

```powershell
node --test modules/custom/custom_consent/tests/js/consent.boot.test.mjs
```

Pré-requisito do PHPUnit: dependências de desenvolvimento do core (`drupal/core-dev`) e `SIMPLETEST_BASE_URL`/`SIMPLETEST_DB`. **No ambiente local atual o `phpunit` não está instalado** (`vendor/phpunit` ausente e sem `require-dev` no `composer.json`). Os testes foram escritos, mas **não executados** (ver "Resultado da implementação").

## Resultado da implementação (2026-12-06)

Verificado no ambiente local (Docker, `http://localhost:8082`):

- Cenários **1, 3 (parcial), 4, 6, 7, 8, 13** pelo navegador do Cursor, com os resultados descritos no `tasks.md` (T020, T026, T032, T044, T050).
- Cenário **15 (endpoint)**: `204`, `400` (JSON inválido e incoerência), `403` (Origin externo e sem Origin/Referer), `409`, `413`, `415`, `405` (GET) e `429` por `id` (11ª chamada/h), sem `Set-Cookie`. O `429` por IP (31ª chamada) só está coberto pelo teste Functional, não executado.
- Cenário **16 (retenção)**: `purge()` removeu as 2 linhas fora da retenção e manteve a recente (script via `drush php:script`).
- Cenário **17 (prod-owned)**: `custom_configs_update_11106()` reexecutado duas vezes com texto editado: texto preservado.
- Cenário **10 (CLS)**: `CLS = 0` medido com `PerformanceObserver` em `/` (390 px) e `/vagas` (~874 px).
- Validação de `ConsentPayloadValidator` (16 casos) e `ConsentLogWriter` (insert minimizado + purge) por script PHP no container; formulário admin por submissão programática (4 cenários).

**Não verificado**:

- Suíte PHPUnit (Unit, Kernel, Functional): não executada (sem `phpunit`).
- Cenário 9 (`X-Drupal-Cache: HIT`): neste ambiente local nenhuma página anônima gera HIT (inclusive páginas de core, antes da feature). Só foi confirmado que o cookie não altera o HTML nem adiciona contexto de cache.
- Cenário 11: `axe` e leitor de tela não executados; `Esc` e devolução de foco foram verificados com evento sintético (o navegador do Cursor não entrega `Esc` confiável ao `<dialog>`).
- Cenário 12: layout em 390 px verificado só em `/`; `/cadastro/candidato`, `/cadastro/empresa`, `/contato`, `/user/login` e o selo reCAPTCHA real não foram inspecionados.
- Cenário 14 (cookies bloqueados no navegador): não executado.
- Lighthouse completo; 360/414 px; `/` em 1440 px.
- Produção: comandos para o administrador humano; nada foi executado no servidor.
