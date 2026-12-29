# Tasks: Bloco do Blog na página inicial (086)

**Input**: [spec.md](spec.md), [plan.md](plan.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/acesso-e-edicao.md](contracts/acesso-e-edicao.md), [contracts/ui.md](contracts/ui.md), [quickstart.md](quickstart.md)

**Pré-requisitos**: `plan.md` e `spec.md`. O `briefing.md` é anterior ao esclarecimento; em caso de divergência, valem `plan.md` e `research.md`.

**Convenções**: `[P]` indica tarefa paralelizável. Comandos `drush` rodam com `docker compose exec -T drupal vendor/bin/drush`. Classes PHP novas usam `declare(strict_types=1)`. `BlogAccessPolicy`, `BlogHooks`, `BlogPostQuery::featured()` e `BlogProvisioner::ensure()` permanecem inalterados.

**Verificação**: o script somente leitura `verify_086_blog_home.php` vem do plano (WS6). Cenários que alteram dados ficam no roteiro local do quickstart.

## Phase 1: Setup

**Objetivo**: confirmar o estado do ambiente e guardar a referência da home.

- [X] T001 Conferir no `git status` se há alterações pendentes em `modules/custom/custom_blog/` e `modules/custom/custom_configs/custom_configs.install`, preservá-las e confirmar que `11129` é o próximo hook livre
- [X] T002 Executar `modules/custom/custom_configs/scripts/verify_085_blog.php` e registrar o resultado e as diferenças prévias de `drush config:status` em `specs/086-bloco-blog-home/quickstart.md`
- [X] T003 [P] Salvar fora do repositório, junto do tamanho em bytes, o HTML anônimo de `/` e o `<head>` e o `h1` da home vista como `moderador`, para as comparações de `specs/086-bloco-blog-home/quickstart.md` A3 e D3

---

## Phase 2: Foundational

**Objetivo**: configuração, seleção e provisionamento usados por todas as histórias. A seleção entra aqui porque a exclusão de categorias (FR-025) e a terceira camada de acesso (R2) precisam valer desde a primeira exibição.

**Importante**: nenhuma história começa antes desta fase. O hook só é aplicado em T014, depois das proteções de acesso.

- [X] T004 [P] Declarar o schema `custom_blog.home` (`title`, `subtitle`, `cta_label` e `excluded_categories` como sequência de strings) em `modules/custom/custom_blog/config/schema/custom_blog.schema.yml`, sem criar arquivo em `config/install`
- [X] T005 [P] Criar o serviço `modules/custom/custom_blog/src/BlogHomeSettings.php` com os valores iniciais de `data-model.md` §1, verificação de existência do objeto, leitura com fallback para `title` e `cta_label` vazios, conversão dos UUIDs excluídos em IDs de `categoria_blog` (ignorando os inexistentes) e gravação separada de textos e de categorias
- [X] T006 Registrar `Drupal\custom_blog\BlogHomeSettings` em `modules/custom/custom_blog/custom_blog.services.yml`
- [X] T007 Implementar `homeSelection()` em `modules/custom/custom_blog/src/BlogPostQuery.php`: lista vazia para quem não é da equipe, exclusão na consulta com `NOT IN (...) OR IS NULL`, primeiro o destaque elegível mais recente e depois os demais elegíveis até 3, em no máximo 2 consultas, memorizando por papéis e exclusões
- [X] T008 Criar `ensureHomeBlock(): string` em `modules/custom/custom_blog/src/BlogProvisioner.php`, abortando com mensagem clara se a View `blog` não existir e gravando `custom_blog.home` só se ausente, com "Para Empresas" localizado por UUID e depois pelo nome (lista vazia e aviso se não existir)
- [X] T009 Acrescentar a `ensureHomeBlock()` em `modules/custom/custom_blog/src/BlogProvisioner.php` a criação do display `block_home` conforme `data-model.md` §2, com acesso `role` para `BlogAccessPolicy::STAFF_ROLES`, `block_hide_empty`, overrides em `defaults` e sem metatags, preservando os demais displays
- [X] T010 Completar `ensureHomeBlock()` em `modules/custom/custom_blog/src/BlogProvisioner.php` limpando o cache de plugins de bloco e criando com `create()` o placement `default_views_block__blog_block_home` em `content_full`, `<front>`, com peso calculado conforme `data-model.md` §3, e retornando o que foi criado
- [X] T011 [P] Adicionar `custom_configs_update_11129` chamando `ensureHomeBlock()` em `modules/custom/custom_configs/custom_configs.install`
- [X] T012 [P] Criar `modules/custom/custom_configs/scripts/verify_086_blog_home.php` no molde de `verify_085_blog.php`, com asserções de existência e schema de `custom_blog.home`, do display `block_home` e de um único placement do plugin `views_block:blog-block_home`

**Checkpoint**: base pronta no código; o bloco ainda não está ativo no banco.

---

## Phase 3: User Story 1 — Vitrine visível apenas para a Equipe editorial (P1) 🎯 MVP

**Objetivo**: entregar a Vitrine só a `administrator` e `moderador`, em qualquer modo de acesso do Blog.

**Teste independente**: abrir `/` com cada perfil, com o Blog restrito e liberado, alternando a ordem dos acessos.

- [X] T013 [US1] Criar `modules/custom/custom_blog/src/Hook/BlogHomeHooks.php` com `hook_block_access` para o plugin `views_block:blog-block_home`, negando o acesso quando a conta recebida não passa em `isStaff()` ou fora da página inicial, com os contextos `user.roles` e `url.path.is_front`
- [X] T014 [US1] Executar `drush updb -y` e `drush cr` para aplicar o hook de `modules/custom/custom_configs/custom_configs.install`
- [X] T015 [US1] Adicionar a `modules/custom/custom_configs/scripts/verify_086_blog_home.php` a matriz de acesso ao bloco de `contracts/acesso-e-edicao.md` (incluindo `content_editor` e `moderador` com outro papel), a negação fora da home, a seleção vazia para o Público e os contextos de cache do acesso
- [X] T016 [US1] Validar presença e ausência do bloco em `/` por perfil, nos dois modos do Blog e nas duas ordens de acesso, conforme `specs/086-bloco-blog-home/quickstart.md` A1–A4, e restaurar o modo original

**Checkpoint**: o bloco existe e está protegido. Até a US2, a equipe vê a saída padrão da View.

---

## Phase 4: User Story 2 — Chegar ao Blog a partir da página inicial (P1) 🎯 MVP

**Objetivo**: exibir título, apoio, cards e Chamada no fim da home.

**Teste independente**: com os artigos de exemplo, localizar a Vitrine e acionar os links de artigo, categoria e listagem.

- [X] T017 [P] [US2] Implementar `home()` em `modules/custom/custom_blog/src/BlogPostPresenter.php`, retornando `title`, `subtitle`, `cta` (destino fixo `view.blog.page_1`), `cards` montados com `card($node)` na ordem de `homeSelection()` e `count`
- [X] T018 [P] [US2] Adicionar a opção `hide_date`, desligada por padrão, e uma forma de omitir `data-blog-nav` nos cards da Vitrine em `themes/custom/default/templates/content/includes/blog-card.html.twig`, mantendo idêntica a saída atual nas páginas do Blog
- [X] T019 [US2] Adicionar `hook_preprocess_views_view` para `blog.block_home` em `modules/custom/custom_blog/src/Hook/BlogHomeHooks.php`, expondo `blog_home` com o contexto `user.roles` e as tags de `data-model.md` §6
- [X] T020 [US2] Criar `themes/custom/default/templates/views/views-view--blog--block-home.html.twig` com a estrutura de `contracts/ui.md`: `h2`, apoio opcional, grade com modificador de quantidade, cards com `heading: 'h3'` e `hide_date: true`, uma única Chamada após os cards e nenhuma saída sem cards
- [X] T021 [US2] Executar `drush cr` e validar posição, navegação e ausência em outras páginas conforme `specs/086-bloco-blog-home/quickstart.md` A5 e B1–B3

**Checkpoint**: Vitrine restrita e navegável.

---

## Phase 5: User Story 3 — Manter a seleção de artigos atualizada (P2)

**Objetivo**: manter a seleção sincronizada com o Blog e permitir a edição dos textos e das categorias excluídas.

**Teste independente**: publicar, despublicar e destacar artigos e editar as configurações, recarregando `/` a cada passo.

- [X] T022 [US3] Adicionar `hook_views_query_alter` em `modules/custom/custom_blog/src/Hook/BlogHomeHooks.php`, restringindo `blog.block_home` aos IDs de `homeSelection()` e forçando resultado vazio quando não houver seleção ou faltar `custom_blog.home`
- [X] T023 [US3] Adicionar `hook_block_build_alter` em `modules/custom/custom_blog/src/Hook/BlogHomeHooks.php` com o contexto `user.roles` e as tags `node_list:blog`, `taxonomy_term_list:categoria_blog` e `config:custom_blog.home`, inclusive no estado vazio
- [X] T024 [US3] Adicionar `hook_taxonomy_term_delete` em `modules/custom/custom_blog/src/Hook/BlogHomeHooks.php` para remover de `excluded_categories` o UUID de uma categoria de `categoria_blog` excluída
- [X] T025 [P] [US3] Criar `modules/custom/custom_blog/src/Form/BlogHomeSettingsForm.php` com os três campos de texto, os limites de `data-model.md` §1, rejeição de valores só com espaços nos obrigatórios, mensagem de confirmação, permanência no formulário e links para a home e a lista de artigos
- [X] T026 [US3] Adicionar em `modules/custom/custom_blog/src/Form/BlogHomeSettingsForm.php` os checkboxes "Categorias fora da Vitrine" com todos os termos de `categoria_blog`, montados e gravados somente para o papel `administrator`, revalidando o papel e os termos no `submitForm`
- [X] T027 [US3] Registrar a rota `custom_blog.home_settings` em `modules/custom/custom_blog/custom_blog.routing.yml` com `/painel/moderador/blog/vitrine`, `_role: 'moderador+administrator'`, `_title` e `_subtitle` de `contracts/acesso-e-edicao.md`
- [X] T028 [P] [US3] Acrescentar o botão "Vitrine da home" ao cabeçalho renderizado de `blog.page_gestao` em `modules/custom/custom_blog/src/Hook/BlogHomeHooks.php`, também quando a lista estiver vazia e sem regravar a View
- [X] T029 [P] [US3] Adicionar o link para `custom_blog.home_settings` e o aviso de que a Vitrine continua restrita à equipe em `modules/custom/custom_blog/src/Form/BlogSettingsForm.php`
- [X] T030 [P] [US3] Adicionar a `modules/custom/custom_configs/scripts/verify_086_blog_home.php` asserções de acesso à rota, campos do formulário por papel, coerência entre `homeSelection()` e o resultado de `block_home`, e metadados de cache do bloco
- [X] T031 [US3] Executar `drush cr`, conferir o formulário no layout do painel e validar seleção, estado vazio e edição conforme `specs/086-bloco-blog-home/quickstart.md` C1–C8, restaurando os dados

**Checkpoint**: seleção e configurações atualizam no carregamento seguinte.

---

## Phase 6: User Story 4 — Experiência consistente e pronta para buscadores (P3)

**Objetivo**: aplicar o visual do portal e garantir estrutura de SEO e carregamento leve.

**Teste independente**: inspecionar a Vitrine em 320, 360, 768 e 1280px e conferir títulos, links e `<head>`.

- [X] T032 [P] [US4] Criar `themes/custom/default/src/css/components/blog-home.scss` com fundo `#EEF5FF` em largura total, Poppins em toda a seção, respiro próximo de "Como funciona" e a tipografia de título, apoio e Chamada de `contracts/ui.md`
- [X] T033 [P] [US4] Registrar a biblioteca `blog_home` em `themes/custom/default/default.libraries.yml`, apenas com `dist/css/components/blog.css` e `dist/css/components/blog-home.css`, nessa ordem e sem dependências
- [X] T034 [US4] Implementar em `themes/custom/default/src/css/components/blog-home.scss` a grade `.blog-home__grid` por quantidade de cards e faixa de largura, as linhas horizontais (capa com cerca de 40%) e a Chamada centralizada abaixo dos cards no celular e à direita do título a partir de 768px
- [X] T035 [US4] Garantir em `themes/custom/default/src/css/components/blog-home.scss` área de toque de 44px, foco visível, quebra de textos longos e desativação de transições e deslocamentos com `prefers-reduced-motion: reduce`
- [X] T036 [US4] Anexar `default/blog_home` dentro da condição que exige cards em `themes/custom/default/templates/views/views-view--blog--block-home.html.twig`
- [X] T037 [US4] Executar `npm run build` em `themes/custom/default/` para gerar `themes/custom/default/dist/css/components/blog-home.css`, conferir que os demais arquivos de `dist/` não mudaram e rodar `drush cr`
- [X] T038 [US4] Validar larguras, teclado, movimento reduzido, hierarquia de títulos, `<head>` igual à referência de T003 e regressão da data no Blog conforme `specs/086-bloco-blog-home/quickstart.md` D1–D4

**Checkpoint**: todas as histórias concluídas.

---

## Phase 7: Acabamento e deploy

- [X] T039 Validar a idempotência de `ensureHomeBlock()` conforme `specs/086-bloco-blog-home/quickstart.md` E e restaurar os valores iniciais antes da exportação
- [X] T040 Repetir a verificação de acesso de `specs/086-bloco-blog-home/quickstart.md` A1–A4 com o template e a biblioteca finais, confirmando a ausência de `blog-home`, `blog-card` e `default/blog_home` para o Público e o mesmo tamanho do HTML anônimo de T003
- [X] T041 Executar `modules/custom/custom_configs/scripts/verify_086_blog_home.php` e `modules/custom/custom_configs/scripts/verify_085_blog.php`, esperando `OK` nos dois
- [X] T042 Exportar com `drush cex -y --deactivate-config-ignore`, mantendo em `config/sync/` apenas as mudanças de `custom_blog.home.yml`, `views.view.blog.yml` e `block.block.default_views_block__blog_block_home.yml`
- [X] T043 [P] Atualizar `PRD.md` §2.2 (Vitrine e rota de edição), §2.3 (exceção à liberação única), §3.6 (display e placement) e §4.3 (`custom_blog`)
- [X] T044 [P] Registrar os resultados da validação em `specs/086-bloco-blog-home/quickstart.md` e confirmar que a seção de deploy cita `bash scripts/deploy-prod.sh` e o número final do hook
- [X] T045 Revisar o diff de `modules/custom/custom_blog/`, `modules/custom/custom_configs/` e `themes/custom/default/`, removendo código morto e confirmando que `dist/css/components/blog-home.css` será versionado

---

## Dependências e ordem de execução

### Fases

- **Setup (Phase 1)**: sem dependências.
- **Foundational (Phase 2)**: depende do Setup e bloqueia todas as histórias.
- **US1 (Phase 3)**: depende da Phase 2.
- **US2, US3 e US4**: dependem da Phase 2 e, para validação no navegador, da ativação em T014.
- **US4**: usa o template criado em T020.
- **Acabamento (Phase 7)**: depende de todas as histórias.

```text
Setup → Foundational → US1 ─┬→ US2 → US4 ─┐
                            └→ US3 ───────┴→ Acabamento
```

### Dentro de cada história

Serviços antes dos hooks, hooks antes dos templates, implementação antes da validação. Tarefas no mesmo arquivo são sequenciais.

## Oportunidades de paralelismo

- **Setup**: T003 junto de T002.
- **Foundational**: T004 e T005; depois T011 e T012.
- **US1**: sequencial, pois a ativação depende da proteção de acesso.
- **US2**: T017 e T018.
- **US3**: T025 junto de T022–T024; depois T028, T029 e T030.
- **US4**: T032 e T033.
- **Acabamento**: T043 e T044.

### Exemplos

```text
US2: T017 BlogPostPresenter::home()        | T018 blog-card.html.twig
US3: T028 botão em page_gestao             | T029 BlogSettingsForm | T030 asserções
US4: T032 blog-home.scss                   | T033 default.libraries.yml
```

US2 e US3 alteram `BlogHomeHooks.php`; se feitas em paralelo, combinar a integração nesse arquivo.

## Estratégia de implementação

### MVP primeiro

1. Concluir Setup e Foundational.
2. Concluir US1 e US2. A US1 sozinha protege o bloco, mas ainda mostra a saída padrão da View; o MVP demonstrável é US1 + US2.
3. Parar e validar acesso e navegação no ambiente local.

### Entrega incremental

1. US3: seleção sincronizada e edição.
2. US4: visual, acessibilidade e SEO.
3. Acabamento: exportação e PRD.

A entrega em produção inclui todas as fases, porque o hook `11129` ativa a Vitrine de uma vez.
