# Implementation Plan: Bloco do Blog na página inicial

**Branch**: `main` (workflow do projeto)  
**Date**: 2026-12-29  
**Spec**: [spec.md](spec.md)  
**Pesquisa**: [research.md](research.md) · **Modelo**: [data-model.md](data-model.md) · **Contratos**: [acesso e edição](contracts/acesso-e-edicao.md), [interface](contracts/ui.md) · **Validação**: [quickstart.md](quickstart.md)

## Summary

A Vitrine é o display `block_home` da View `blog`, posicionado no fim de `content_full` na página inicial. O acesso depende só dos papéis `administrator` e `moderador`. Textos e categorias excluídas ficam em `custom_blog.home` e são editados em `/painel/moderador/blog/vitrine`. O hook `custom_configs_update_11129` ativa tudo.

## Technical Context

| Item | Valor |
|------|--------|
| Language/Version | PHP 8.3+ (`declare(strict_types=1)`), Drupal ^11.4, Twig, SCSS |
| Primary Dependencies | `custom_blog`, `custom_configs`, `custom_panel` (layout do painel), Views, Block. Nenhum pacote novo |
| Storage | Config e entidades no PostgreSQL 16 |
| Testing | `verify_086_blog_home.php`, regressão com `verify_085_blog.php` e roteiro no navegador |
| Target Platform | Docker local; VPS Apache em produção |
| Project Type | Site Drupal |
| Performance Goals | No máximo 2 consultas de seleção; nenhum byte a mais para o Público; sem JS ou fonte nova |
| Constraints | `config_ignore=*`; sem editar `core/`/`vendor/`; sem SSH pelo agente |
| Scale/Scope | 1 bloco, 1 rota, 1 objeto de config |

## Constitution Check

Não há `.specify/memory/constitution.md`; gates derivados de `.cursor/rules/`.

| Gate | Status |
|------|--------|
| SDD antes do código | PASS |
| Lógica em `modules/custom` | PASS — `custom_blog` |
| `hook_update_N` idempotente + `drush cex` | PASS — `11129` |
| Prod-owned (071) | PASS — cria só o ausente |
| Reuso de campos e seeds imutáveis (057) | PASS — nenhum campo ou arquivo novo |
| Configuration API | PASS — R3 |
| Clean URLs, cache, segurança | PASS — R2, R4, R6 |
| PRD | PASS — atualização aprovada na spec |

## Project Structure

```text
modules/custom/custom_blog/
├── custom_blog.routing.yml                 # custom_blog.home_settings
├── custom_blog.services.yml
├── config/schema/custom_blog.schema.yml    # custom_blog.home
└── src/
    ├── BlogHomeSettings.php                # novo: leitura, padrões, gravação
    ├── BlogPostQuery.php                   # homeSelection()
    ├── BlogPostPresenter.php               # home()
    ├── BlogProvisioner.php                 # ensureHomeBlock()
    ├── Form/BlogHomeSettingsForm.php       # novo
    ├── Form/BlogSettingsForm.php           # link e aviso
    └── Hook/BlogHomeHooks.php              # novo

modules/custom/custom_configs/
├── custom_configs.install                  # 11129
└── scripts/verify_086_blog_home.php        # novo

themes/custom/default/
├── default.libraries.yml                   # blog_home
├── src/css/components/blog-home.scss       # novo
├── dist/css/components/blog-home.css       # novo
└── templates/
    ├── content/includes/blog-card.html.twig
    └── views/views-view--blog--block-home.html.twig  # novo

config/sync/  # custom_blog.home.yml, views.view.blog.yml,
              # block.block.default_views_block__blog_block_home.yml
PRD.md
```

## Implementation approach

### WS0 — Preparação
Conferir as alterações pendentes da 085 e o próximo número livre de hook (hoje `11129`). Registrar o tamanho do HTML anônimo e o `<head>` da home como referência.

### WS1 — Configuração e acesso (FR-001–005)
Schema e `BlogHomeSettings`. Em `BlogHomeHooks`: `hook_block_access` (R2) e `hook_block_build_alter` (R6). `BlogAccessPolicy` e `BlogHooks` ficam como estão.

### WS2 — Seleção (FR-010–014, FR-025)
`BlogPostQuery::homeSelection()` recebe as categorias excluídas e memoriza o resultado por papéis e exclusões. `hook_views_query_alter` restringe `block_home` a esses IDs (ou a nenhum). `hook_taxonomy_term_delete` limpa a lista.

### WS3 — Provisionamento (FR-006, FR-007, FR-023, FR-024)
`BlogProvisioner::ensureHomeBlock()` cria, nesta ordem e só se ausentes: config, display e placement. Limpa o cache de plugins de bloco entre o display e o placement. Aborta com mensagem clara se a View `blog` não existir. `ensure()` não muda.

### WS4 — Edição (FR-008, FR-009, FR-026)
Rota, formulário e entradas conforme [acesso e edição](contracts/acesso-e-edicao.md). O botão em `page_gestao` entra por `hook_preprocess_views_view`, sem regravar o cabeçalho salvo.

### WS5 — Apresentação (FR-015–022)
`BlogPostPresenter::home()` e template conforme [interface](contracts/ui.md). A biblioteca é anexada dentro da condição que exige cards. `npm run build` e versionar `dist/`.

### WS6 — Verificação
`verify_086_blog_home.php`, somente leitura: estrutura, schema, matriz de acesso, campos do formulário por papel, coerência da seleção e metadados de cache. Cenários que alteram dados ficam no roteiro local do [quickstart](quickstart.md).

### WS7 — Deploy e PRD
Na origem: `drush updb -y`, `drush cex -y --deactivate-config-ignore` (mantendo só os arquivos da feature), `drush cr`. Em produção, o operador executa `bash scripts/deploy-prod.sh` em `/var/www/html`.

`PRD.md`: §2.2 (Vitrine e rota de edição), §2.3 (exceção à liberação única), §3.6 (display e placement) e §4.3 (`custom_blog`).

## Riscos

| Risco | Mitigação |
|-------|-----------|
| Estado vazio preso em cache | Tags no `hook_block_build_alter` e teste de retorno da Vitrine |
| Config do display ou do placement afrouxada | Acesso reforçado em código |
| `moderador` forjar o envio das categorias | Checagem do papel também no `submitForm` |
| Regressão em `/blog` | `featured()` intacto, `hide_date` opcional e `verify_085_blog.php` |
| `cex` levar diferenças alheias | Conferir `config:status` antes e manter só os arquivos da feature |
| Produção com outra composição da home | Peso calculado no ambiente |

## Constitution Check (pós-desenho)

Sem violações. A troca do armazenamento na View por config e formulário próprios decorre do esclarecimento sobre o `moderador` (R3, R4).
