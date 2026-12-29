# Tasks: Blog com acesso inicial restrito (085)

**Input**: [spec.md](spec.md), [plan.md](plan.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/](contracts/), [quickstart.md](quickstart.md)

`[P]` = paralelizável. Caminhos relativos citados após um caminho completo partem da mesma raiz (`modules/custom/custom_blog/` ou `themes/custom/default/`).

## Phase 1: Setup

- [X] T001 Obter aprovação da spec, das opções de layout e dos desvios R2/R4; registrar em `specs/085-blog-acesso-restrito/spec.md`
- [X] T002 Confirmar que `11124` está livre em `modules/custom/custom_configs/custom_configs.install` e fazer backup do banco local
- [X] T003 Validar a substituição do controller de `entity.taxonomy_term.canonical` com display embed e pager AJAX; registrar em `specs/085-blog-acesso-restrito/research.md`

## Phase 2: Foundational

- [X] T004 Criar `custom_blog.info.yml`, `custom_blog.services.yml`, `config/install/custom_blog.settings.yml` e `config/schema/custom_blog.schema.yml` em `modules/custom/custom_blog/`
- [X] T005 Criar o esqueleto de asserções em `modules/custom/custom_configs/scripts/verify_085_blog.php`
- [X] T006 Implementar `modules/custom/custom_blog/src/BlogAccessPolicy.php` com falha fechada
- [X] T007 Implementar `modules/custom/custom_blog/src/Plugin/views/access/BlogAccess.php`
- [X] T008 Adicionar `custom_configs_update_11124` (instala o módulo) em `modules/custom/custom_configs/custom_configs.install`
- [X] T009 [P] Implementar `modules/custom/custom_blog/src/Plugin/Filter/BlogEmbedFilter.php` com allowlist de hosts e IDs
- [X] T010 Em `modules/custom/custom_blog/src/BlogProvisioner.php`, checar conflitos (alias `/blog`, uso prévio de `tags`) e criar formato, vocabulários, node type, campos, image styles e permissões
- [X] T011 Em `modules/custom/custom_blog/src/BlogProvisioner.php`, criar form display com grupos e view displays `full` e `teaser`
- [X] T012 Em `modules/custom/custom_blog/src/BlogProvisioner.php`, criar Pathauto, Metatag e a View `blog`
- [X] T013 Adicionar `custom_configs_update_11125` em `modules/custom/custom_configs/custom_configs.install`

**Checkpoint**: estrutura criada e protegida antes de qualquer conteúdo.

## Phase 3: US1 — Acesso restrito (P1)

- [X] T014 [US1] Escrever as asserções da matriz de acesso em `modules/custom/custom_configs/scripts/verify_085_blog.php`
- [X] T015 [US1] Implementar `node_access`, `taxonomy_term_access`, `entity_create_access` e `query_node_access_alter` em `modules/custom/custom_blog/src/Hook/BlogHooks.php`
- [X] T016 [US1] Implementar `modules/custom/custom_blog/src/EventSubscriber/BlogTermSubscriber.php`, bloqueando o feed
- [X] T017 [US1] Adicionar `user.roles` e a cache tag em `default_footer` e `default_top` e expor `can_view_blog` em `modules/custom/custom_blog/src/Hook/BlogHooks.php`
- [X] T018 [US1] Condicionar o link "Blog" em `themes/custom/default/templates/block/block--default-footer.html.twig`
- [X] T019 [US1] Criar os links dos menus `main` e `moderador` em `modules/custom/custom_blog/src/BlogProvisioner.php`

## Phase 4: Seed e US2 — Gestão (P1)

- [X] T020 [P] Gerar os WebP de `modules/custom/custom_configs/assets/blog/` dentro dos limites de `data-model.md` §12
- [X] T021 [P] Redigir os 15 artigos em `modules/custom/custom_configs/assets/blog/artigos.json`
- [X] T022 Implementar `modules/custom/custom_blog/src/BlogSeeder.php` (termos, arquivos, banner padrão, banner da listagem, artigos)
- [X] T023 Adicionar `custom_configs_update_11126` em `modules/custom/custom_configs/custom_configs.install`
- [X] T024 Adicionar asserções de distribuição do seed em `modules/custom/custom_configs/scripts/verify_085_blog.php`
- [X] T025 [US2] Conferir o formulário e `/painel/moderador/blog/lista` como `moderador`; corrigir em `modules/custom/custom_blog/src/BlogProvisioner.php`

## Phase 5: US3 — Listagem (P1)

- [X] T026 [US3] Implementar destaque e categorias ativas em `modules/custom/custom_blog/src/BlogPostQuery.php` e a exclusão na query em `src/Hook/BlogHooks.php`
- [X] T027 [US3] Implementar dados de card, listagem e tempo de leitura (contagem Unicode) em `modules/custom/custom_blog/src/BlogPostPresenter.php`
- [X] T028 [US3] Adicionar opção `blog`, display `block_blog` e placement em `modules/custom/custom_blog/src/BlogProvisioner.php`
- [X] T029 [P] [US3] Incluir `blog` em `modules/custom/custom_banners/src/BannerImageGuide.php`
- [X] T030 [US3] Ligar preprocess de cards e listagem em `modules/custom/custom_blog/src/Hook/BlogHooks.php` e do banner em `themes/custom/default/default.theme`
- [X] T031 [P] [US3] Criar `node--blog--teaser.html.twig` e `includes/blog-card.html.twig` em `themes/custom/default/templates/content/`
- [X] T032 [P] [US3] Criar `views-view--blog--page-1.html.twig`, `includes/blog-listing.html.twig` e `views-view--banners--block-blog.html.twig` em `themes/custom/default/templates/views/`
- [X] T033 [US3] Registrar a library `blog` em `themes/custom/default/default.libraries.yml`
- [X] T034 [US3] Estilizar listagem, pills, destaque e cards em `themes/custom/default/src/css/components/blog.scss`
- [X] T035 [P] [US3] Implementar foco, anúncio e rolagem da paginação em `themes/custom/default/src/js/blog.js`

## Phase 6: US4 — Artigo (P1)

- [X] T036 [US4] Implementar dados do artigo e fallback do banner em `modules/custom/custom_blog/src/BlogPostPresenter.php`
- [X] T037 [US4] Ligar o preprocess do artigo em `modules/custom/custom_blog/src/Hook/BlogHooks.php` e a largura total em `themes/custom/default/templates/layout/page.html.twig`
- [X] T038 [US4] Criar `themes/custom/default/templates/content/node--blog--full.html.twig`
- [X] T039 [US4] Estilizar banner, overlay e corpo rico em `themes/custom/default/src/css/components/blog.scss`

## Phase 7: US5 — Tags e categorias (P2)

- [X] T040 [US5] Completar cabeçalho, total e estado vazio em `modules/custom/custom_blog/src/BlogPostPresenter.php` e `themes/custom/default/templates/views/includes/blog-listing.html.twig`
- [X] T041 [US5] Criar `themes/custom/default/templates/views/views-view--blog--embed-termo.html.twig`

## Phase 8: US6 — Compartilhar e relacionados (P2)

- [X] T042 [US6] Implementar relacionados em `modules/custom/custom_blog/src/BlogPostQuery.php`
- [X] T043 [US6] Adicionar compartilhamento e relacionados em `themes/custom/default/templates/content/node--blog--full.html.twig`
- [X] T044 [P] [US6] Implementar cópia de link com confirmação em `themes/custom/default/src/js/blog.js`

## Phase 9: US7 — SEO e liberação (P2)

- [X] T045 [US7] Implementar `modules/custom/custom_blog/src/BlogStructuredData.php` e anexar em `src/Hook/BlogHooks.php`
- [X] T046 [P] [US7] Criar `src/Form/BlogSettingsForm.php`, `custom_blog.routing.yml` e `custom_blog.links.menu.yml` em `modules/custom/custom_blog/`

## Phase 10: Acabamento

- [X] T047 Adicionar microinterações e `prefers-reduced-motion` em `themes/custom/default/src/css/components/blog.scss`
- [X] T048 Rodar `npm run build` em `themes/custom/default/` e `drush cr`
- [X] T049 Restaurar o backup de T002, rodar `drush updb -y` para provar a instalação do zero, depois `drush cex -y` e revisar `config/sync/`

## Phase 11: Validação

- [X] T050 Executar `modules/custom/custom_configs/scripts/verify_085_blog.php`
- [X] T051 Validar acesso como anônimo, `candidato`, `empresa`, `moderador` e `administrator` (quickstart A1–A4) e registrar em `specs/085-blog-acesso-restrito/quickstart.md`
- [X] T052 Validar isolamento de cache (A5) em `specs/085-blog-acesso-restrito/quickstart.md`
- [X] T053 Validar paginação AJAX, contagem e ordem (B) em `specs/085-blog-acesso-restrito/quickstart.md`
- [X] T054 Validar banner próprio, banner padrão, compartilhamento e relacionados (C) em `specs/085-blog-acesso-restrito/quickstart.md`
- [X] T055 Validar autocomplete, criação de tag e listagem por tag (D) em `specs/085-blog-acesso-restrito/quickstart.md`
- [X] T056 Validar H1, metatags, JSON-LD, 360/768/1280px, movimento reduzido e embeds (E) em `specs/085-blog-acesso-restrito/quickstart.md`
- [X] T057 Validar idempotência e liberação/reversão (F) em `specs/085-blog-acesso-restrito/quickstart.md`
- [X] T058 Regressão: home, `/vagas`, `/sobre-nos`, `/taxonomy/term/1`, link "Abrir Vaga" e painel; registrar em `specs/085-blog-acesso-restrito/quickstart.md`
- [X] T059 Revisar o diff (padrões e aderência à spec), removendo código morto em `modules/custom/custom_blog/` e `themes/custom/default/`
- [X] T060 Com autorização, atualizar `PRD.md` §2.2, §2.3, §3.1, §3.1.1b, §3.4, §3.6, §4.3, §6.5 e §10

## Phase 12: Posição no menu (FR-048)

- [X] T061 Calcular a posição do link "Blog" antes de "Contato" em `modules/custom/custom_blog/src/BlogProvisioner.php`
- [X] T062 Adicionar `custom_configs_update_11127` em `modules/custom/custom_configs/custom_configs.install` e validar o menu

## Phase 13: Navegação por fragmentos (FR-022, FR-024, FR-026, FR-027)

- [X] T063 Servir `?_blog=fragmento` em `modules/custom/custom_blog/src/EventSubscriber/BlogTermSubscriber.php` e otimizar `BlogPostQuery.php`
- [X] T064 Adicionar `custom_configs_update_11128` e exportar `config/sync/`
- [X] T065 Reorganizar `blog-listing.html.twig` e manter H1 único em `views-view--banners--block-blog.html.twig`
- [X] T066 Implementar navegação e transição em `themes/custom/default/src/js/blog.js` e `src/css/components/blog.scss`
- [X] T067 Ampliar `verify_085_blog.php` e validar

## Phase 14: Metatags de pré-visualização (FR-049)

- [X] T068 Criar `modules/custom/custom_blog/src/BlogShareMetadata.php` e ligá-lo em `src/Hook/BlogHooks.php`
- [X] T069 Ampliar `verify_085_blog.php` e validar as metatags nas páginas do Blog

## Dependências

T001 → T002–T003 → Phase 2 → US1 → Seed/US2 → US3 → US4 → (US5, US6, US7) → Phases 10–11. MVP interno: até US4. A entrega em produção inclui todas as fases.
