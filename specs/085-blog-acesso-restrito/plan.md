# Implementation Plan: Blog com acesso inicial restrito

**Branch**: `main` (workflow do projeto)  
**Date**: 2026-12-29  
**Spec**: [spec.md](spec.md)  
**Pesquisa e ADRs**: [research.md](research.md) · **Modelo**: [data-model.md](data-model.md) · **Contratos**: [contracts/](contracts/) · **Validação**: [quickstart.md](quickstart.md)

## Summary

Módulo `custom_blog` concentra acesso, consultas, apresentação e SEO do Blog. A estrutura usa recursos nativos e contrib já instalados (node, taxonomy, Views, Pathauto, Metatag, Focal Point, Field Group). Uma única chave controla o modo restrito em todas as camadas. Três hooks em `custom_configs.install` instalam o módulo, criam a estrutura e semeiam o conteúdo.

**Gate**: spec, layouts (opção A nos dois) e desvios R2 e R4 aprovados em 2026-12-29.

## Technical Context

| Item | Valor |
|------|--------|
| Language/Version | PHP 8.3+ (`declare(strict_types=1)`), Drupal ^11.4, Twig, SCSS, JS puro |
| Primary Dependencies | `pathauto`, `token`, `metatag` (+ `open_graph`, `views`), `focal_point`, `field_group`, `twig_tweak`, `custom_consent`, `custom_banners`. Nenhum pacote novo |
| Storage | Entidades e config no PostgreSQL 16; arquivos em `public://blog/` |
| Testing | Script de asserções `verify_085_blog.php` + roteiro no navegador |
| Target Platform | Docker local; VPS Apache em produção |
| Performance Goals | LCP ≤ 2,5s; assets do Blog só nas rotas do Blog; cache anônimo preservado após abertura |
| Constraints | `config_ignore=*`; sem editar `core/`/`vendor/`; sem SSH pelo agente |

## Constitution Check

Não há `.specify/memory/constitution.md`; gates derivados de `.cursor/rules/`.

| Gate | Status |
|------|--------|
| SDD antes do código | PASS — gate de aprovação em T001 |
| Código em `modules/custom` | PASS |
| `hook_update_N` idempotente + `drush cex` | PASS — 11124–11128 |
| Prod-owned (071) e seeds imutáveis (057) | PASS — cria só o ausente |
| Reuso de storages | PASS — R4 |
| Clean URLs, cache, segurança | PASS |
| PRD | PASS — atualização autorizada |

## Project Structure

```text
modules/custom/custom_blog/
├── custom_blog.info.yml
├── custom_blog.services.yml
├── custom_blog.routing.yml
├── custom_blog.links.menu.yml
├── config/install/custom_blog.settings.yml
├── config/schema/custom_blog.schema.yml
└── src/
    ├── BlogAccessPolicy.php
    ├── BlogPostQuery.php
    ├── BlogPostPresenter.php
    ├── BlogStructuredData.php
    ├── BlogShareMetadata.php
    ├── BlogProvisioner.php
    ├── BlogSeeder.php
    ├── EventSubscriber/BlogTermSubscriber.php
    ├── Form/BlogSettingsForm.php
    ├── Hook/BlogHooks.php
    └── Plugin/
        ├── Filter/BlogEmbedFilter.php
        └── views/access/BlogAccess.php

modules/custom/custom_configs/
├── custom_configs.install            # 11124–11128
├── assets/blog/
└── scripts/verify_085_blog.php

themes/custom/default/
├── default.theme
├── default.libraries.yml             # library `blog`
├── src/css/components/blog.scss
├── src/js/blog.js
└── templates/
    ├── block/block--default-footer.html.twig
    ├── layout/page.html.twig
    ├── content/node--blog--full.html.twig
    ├── content/node--blog--teaser.html.twig
    ├── content/includes/blog-card.html.twig
    ├── views/views-view--blog--page-1.html.twig
    ├── views/views-view--blog--embed-termo.html.twig
    ├── views/includes/blog-listing.html.twig
    └── views/views-view--banners--block-blog.html.twig
```

## Implementation approach

### WS1 — Acesso (FR-014–021)
Conforme [R2](research.md) e [contrato](contracts/acesso-e-rotas.md). O módulo é instalado antes de existir qualquer node `blog`. Em `query_node_access_alter`, respeitar `account` e `base_table` dos metadados e usar subconsulta `NOT IN (SELECT nid FROM node WHERE type = 'blog')` pela API de consultas. O rodapé segue o padrão da 065 com a variável `can_view_blog`.

### WS2 — Estrutura (FR-001–013)
`BlogProvisioner` cria tudo de [data-model.md](data-model.md) §2–§10 em ordem de dependência e reconstrói o router antes de criar os links de menu.

### WS3 — Listagens (FR-022–027)
Layout planejado: **opção A**. O destaque é renderizado no cabeçalho da View apenas na página 0. Os templates de `page_1` e `embed_termo` incluem o mesmo `blog-listing.html.twig`; `page_gestao` mantém o template padrão. `blog.js` trata foco, anúncio e rolagem após `ajaxSuccess` do Views.

### WS4 — Artigo (FR-028–033)
Layout planejado: **opção A**. Em `page.html.twig`, rotas do artigo usam contêiner de largura total para o banner; o conteúdo volta a um contêiner interno. Chamada final fixa para `/vagas`.

### WS5 — SEO (FR-034–039, FR-049)
Metatag e Pathauto por config; JSON-LD por `hook_page_attachments` e complemento das metatags de pré-visualização por `hook_metatags_attachments_alter` (R14), somente quando o acesso é permitido.

### WS6 — Visual (FR-040–043)
Prefixo `.blog-`, mobile first: 1 coluna, 2 a partir de 768px, 3 a partir de 992px. `npm run build` e versionar `dist/`.

### WS7 — Deploy (FR-044–048)

| Hook | Ação |
|------|------|
| `custom_configs_update_11124` | Instala `custom_blog` |
| `custom_configs_update_11125` | `BlogProvisioner::ensure()` |
| `custom_configs_update_11126` | `BlogSeeder::seed()` |
| `custom_configs_update_11127` | `BlogProvisioner::repositionMainMenuLink()` (FR-048) |
| `custom_configs_update_11128` | `BlogProvisioner::enableFragmentNavigation()` (FR-022, FR-026) |

Na origem: `drush updb -y`, `drush cex -y --deactivate-config-ignore` (mantendo só os arquivos da feature), `drush cr`. Em produção, o operador executa `bash scripts/deploy-prod.sh` em `/var/www/html`.

### WS8 — PRD
Atualização cirúrgica das seções listadas na spec, após autorização.

## Como liberar o Blog ao público

1. Revisar, substituir ou despublicar os 15 artigos de exemplo.
2. Como `administrator`, abrir `/admin/config/system/custom-blog` e desmarcar "Restringir o Blog à equipe editorial". Alternativa para o operador: `php vendor/bin/drush.php config:set custom_blog.settings blog_restricted_to_staff 0 -y`.
3. Em janela anônima, conferir o link no header e no rodapé, `/blog`, um artigo e uma tag.
4. Atualizar o `PRD.md` §2.2 e §10.

A invalidação é automática pela cache tag. Para reverter, marcar a opção de novo. Deploys posteriores não alteram a escolha.

## Riscos

| Risco | Mitigação |
|-------|-----------|
| Vazamento por superfície não mapeada | Filtro na camada de consulta + matriz no script de verificação |
| Substituição do controller de termos | Checagem de acesso no `REQUEST` e regressão em termo de outro vocabulário |
| `tags` em uso na produção | `11125` aborta se outro campo referenciar o vocabulário |
| Alias `/blog` já ocupado em produção | `11125` aborta com mensagem clara |
| `content_editor` tem permissão de criar `tags` | `hook_entity_create_access` nega criação em `tags` e `categoria_blog` a quem não é da equipe |
| Imagens em `public://` acessíveis por URL direta | Risco aceito e registrado na spec |
| Artigos de exemplo irem ao ar | Aviso no formulário de liberação |

## Constitution Check (pós-desenho)

Sem violações. Os dois desvios em relação ao pedido original (plugin de acesso próprio e nomes de campos reutilizados) estão justificados em R2 e R4.
