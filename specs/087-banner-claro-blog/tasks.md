# Tasks: Banner claro na listagem do Blog (087)

**Input**: [spec.md](spec.md), [plan.md](plan.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/ui.md](contracts/ui.md), [contracts/implantacao.md](contracts/implantacao.md), [quickstart.md](quickstart.md)

**Pré-requisitos**: `plan.md` e `spec.md`. O `briefing.md` é anterior ao esclarecimento; em caso de divergência, valem `plan.md` e `research.md`.

**Convenções**: `[P]` indica tarefa paralelizável. Comandos `drush` rodam com `docker compose exec -T drupal vendor/bin/drush`. O build do tema é `npm run build` em `themes/custom/default/`. Todas as regras novas de CSS ficam sob `.blog-hero--listing`.

**Fora do alcance**: `.blog-hero` base, `.blog-hero--post`, `.blog a:focus-visible` e `.blog-button` fora do modificador, os presets `home`, `pe_ps`, `internas` e `quem_somos`, `BlogProvisioner::ensure()`, `src/js/blog.js`, permissões e regras de acesso. O `PRD.md` não muda.

**Verificação**: `verify_087_banner_blog.php` (somente leitura) e `BannerImageGuideTest` vêm do plano. Cenários que alteram dados ficam no roteiro local do quickstart.

## Phase 1: Setup

**Objetivo**: preservar o trabalho pendente e guardar as referências anteriores à mudança.

- [X] T001 Conferir no `git status` as alterações pendentes da feature 086 em `modules/custom/custom_blog/`, `modules/custom/custom_configs/custom_configs.install`, `themes/custom/default/` e `config/sync/`, preservá-las e confirmar que `11130` é o próximo hook livre
- [X] T002 Executar `modules/custom/custom_configs/scripts/verify_085_blog.php` e `modules/custom/custom_configs/scripts/verify_086_blog_home.php` e registrar o resultado e as diferenças prévias de `drush config:status` em `specs/087-banner-claro-blog/quickstart.md`
- [X] T003 [P] Salvar fora do repositório capturas e estilos computados do topo de um artigo com imagem própria e de outro com a padrão, em 360 e 1280px, e anotar os textos do banner, conforme a preparação de `specs/087-banner-claro-blog/quickstart.md`

---

## Phase 2: Foundational

**Objetivo**: produzir a foto e preparar os image styles usados pelas histórias.

**Importante**: nenhuma história começa antes desta fase. O hook `11130` só é criado e aplicado na US2.

- [X] T004 [P] Gerar com IA uma foto fotorrealista 16:9 de jovens estagiários trabalhando com um profissional mais experiente em um escritório bem iluminado, sem texto embutido, com os rostos principais entre 40% e 85% da largura e entre 25% e 55% da altura, e guardar o original fora do repositório para os recortes de `modules/custom/custom_configs/assets/blog/`
- [X] T005 [P] Extrair o corpo do laço de `ensureImageStyles()` para um método privado em `modules/custom/custom_blog/src/BlogProvisioner.php`, mantendo idênticos os styles, UUIDs e efeitos criados por `ensure()`
- [X] T006 Revisar a foto de T004 em busca de defeitos visuais ou texto e gerá-la de novo se necessário; se tiver menos de 1280px de largura, ampliar com reamostragem de qualidade e conferir a nitidez antes de gravar em `modules/custom/custom_configs/assets/blog/`
- [X] T007 [P] Exportar `modules/custom/custom_configs/assets/blog/banner-listagem-claro-desktop.webp` em 1280×720, com alvo de até 200 KB e sem dissolução no arquivo
- [X] T008 [P] Recortar da mesma foto `modules/custom/custom_configs/assets/blog/banner-listagem-claro-mobile.webp` em 828×460, com alvo de até 100 KB, sem dissolução e com os rostos principais entre 15% e 85% da largura e entre 35% e 65% da altura
- [X] T009 Criar `ensureListingBannerStyles(): string` em `modules/custom/custom_blog/src/BlogProvisioner.php`, zerando `$this->created`, criando só se ausentes `blog_listing_banner_desktop` (1280×720) e `blog_listing_banner_desktop_md` (768×432) com `focal_point_scale_and_crop` e conversão WebP, e retornando o que foi criado
- [X] T010 [P] Criar `modules/custom/custom_configs/scripts/verify_087_banner_blog.php` no molde de `verify_085_blog.php`, falhando se faltar algum dos dois styles novos, se a saída deles não for WebP ou se faltar algum dos dois assets novos
- [X] T011 Criar os styles no ambiente local com `drush php:eval`, chamando `ensureListingBannerStyles()` de `modules/custom/custom_blog/src/BlogProvisioner.php`, para que a US1 possa ser validada antes do hook

**Checkpoint**: assets prontos e styles disponíveis no ambiente local. O banner ainda usa a imagem antiga.

---

## Phase 3: User Story 1 — Ver um banner claro alinhado à página inicial (P1) 🎯 MVP

**Objetivo**: exibir o banner claro com a foto dissolvida ao lado ou abaixo do texto em todas as listagens.

**Teste independente**: abrir `/blog`, uma categoria e uma tag em desktop e celular.

- [X] T012 [P] [US1] Adicionar o preset `blog` em `_default_banner_slide_data()` de `themes/custom/default/default.theme`, com `blog_listing_banner_desktop` (1280×720), `blog_listing_banner_desktop_md` (768×432), `banner_internas_mobile` (828×460) e `banner_internas_mobile_sm` (480×267)
- [X] T013 [P] [US1] Reorganizar `themes/custom/default/templates/views/views-view--banners--block-blog.html.twig` conforme `contracts/ui.md`: adicionar `blog-hero--listing`, remover `container` de `.blog-hero__content`, mover `picture` para depois do texto e usar `sizes="(min-width: 1600px) 800px, (min-width: 1120px) 50vw, 560px"` no `source`, preservando condicionais, alternância `h1`/`p`, título reserva, dimensões, `loading` e `fetchpriority`
- [X] T014 [P] [US1] Criar o bloco `.blog-hero--listing` em `themes/custom/default/src/css/components/blog.scss` com fundo `var(--hero-bg, #f5f7f8)`, sem o `::after` escuro, título `#003060`, destaque `#2f7d22`, etiqueta `#2c7420` com sublinhado de 2px `#5eb344` na largura do texto e apoio `#24425f`, mantendo famílias, pesos e caixa alta
- [X] T015 [US1] Usar o preset `blog` em `default_preprocess_views_view__banners__block_blog()` de `themes/custom/default/default.theme`, recorrendo a `internas` se algum dos dois styles novos não existir
- [X] T016 [US1] Implementar o layout móvel sob `.blog-hero--listing` em `themes/custom/default/src/css/components/blog.scss`: coluna com texto e depois foto em largura total, espaçamento transferido da raiz para `.blog-hero__content`, `.blog-hero__media` fora do posicionamento absoluto com altura `clamp(180px, 50vw, 240px)`, `object-fit: cover` e `object-position: center 40%`
- [X] T017 [US1] Implementar o layout a partir de 768px sob `.blog-hero--listing` em `themes/custom/default/src/css/components/blog.scss`: duas colunas iguais, `min-height: 320px` também acima de 1200px, texto centralizado na vertical e com respiro até a foto, e foto à direita com toda a altura da linha, até 800px de largura, encostada à borda e sem influenciar a altura
- [X] T018 [US1] Alinhar a borda esquerda do texto de `.blog-hero--listing` ao conteúdo do `.container` em cada faixa de largura do Bootstrap, em `themes/custom/default/src/css/components/blog.scss`
- [X] T019 [US1] Aplicar `mask-image` e `-webkit-mask-image` à área da foto de `.blog-hero--listing` em `themes/custom/default/src/css/components/blog.scss`, de cima para baixo e opaca a partir de 30% no celular, e da esquerda para a direita e opaca a partir de 38% no desktop
- [X] T020 [US1] Executar o build para atualizar `themes/custom/default/dist/css/components/blog.css` e rodar `drush cr`
- [X] T021 [US1] Validar cores, contraste, alturas, visibilidade de `.blog-pills`, enquadramento dos rostos e falha de carregamento conforme `specs/087-banner-claro-blog/quickstart.md` A1–A4, calibrando os valores permitidos em `contracts/ui.md`; enquanto a US2 não tiver trocado a imagem, avaliar o enquadramento substituindo apenas no navegador as fontes da `<img>` pelos assets novos
- [X] T022 [US1] Validar navegação entre categorias, acesso direto a categoria e tag, `h1` único e regressão do topo dos artigos e dos demais banners em relação a T003, conforme `specs/087-banner-claro-blog/quickstart.md` B1–B4

**Checkpoint**: visual claro aplicado só às listagens.

---

## Phase 4: User Story 2 — Receber a nova foto em produção sem passos manuais (P1) 🎯 MVP

**Objetivo**: trocar uma única vez as imagens do banner original pela implantação normal.

**Teste independente**: implantar sobre um ambiente que tenha o banner atual e conferir a foto em desktop e celular.

- [X] T023 [US2] Injetar `StateInterface` no construtor de `modules/custom/custom_blog/src/BlogSeeder.php` (resolvido por autowire), declarar constantes para a marca `custom_blog.listing_banner_087_applied` e para o `alt` de `data-model.md`, ajustado à cena, e aceitar `$replace = FALSE` no método privado `file()`
- [X] T024 [US2] Implementar `replaceListingBannerImages(): string` em `modules/custom/custom_blog/src/BlogSeeder.php` conforme `contracts/implantacao.md`: sair se a marca existir; carregar `custom_configs.install`; localizar o nó por `BlogProvisioner::uuid('listing-banner')`; gravar a marca e informar se o nó faltar ou se `field_local_exibicao` não for `blog`
- [X] T025 [US2] Completar `replaceListingBannerImages()` em `modules/custom/custom_blog/src/BlogSeeder.php` materializando os dois arquivos em `public://blog/banner-listagem-claro-{desktop,mobile}.webp` com `$replace = TRUE` antes de alterar o nó, trocando apenas `target_id` e `alt` de `field_imagem_desktop` e `field_imagem_mobile` e gravando o timestamp na marca após salvar
- [X] T026 [US2] Atualizar `seedListingBanner()` em `modules/custom/custom_blog/src/BlogSeeder.php` para criar o nó com os mesmos textos, os assets novos e o novo `alt`, gravando a marca após salvar e mantendo o retorno sem efeito quando o nó já existe
- [X] T027 [P] [US2] Adicionar `custom_configs_update_11130` em `modules/custom/custom_configs/custom_configs.install`, chamando `ensureListingBannerStyles()` e depois `replaceListingBannerImages()` e documentando que FR-018 autoriza `$replace = TRUE` somente para as duas URIs novas
- [X] T028 [P] [US2] Adicionar a `modules/custom/custom_configs/scripts/verify_087_banner_blog.php` a falha quando a marca estiver ausente e uma saída apenas informativa quando o nó original não existir ou usar outra imagem
- [X] T029 [P] [US2] Remover `modules/custom/custom_configs/assets/blog/banner-listagem-desktop.webp` e `modules/custom/custom_configs/assets/blog/banner-listagem-mobile.webp` após confirmar que nenhum código os referencia, preservando os arquivos antigos em `public://`
- [X] T030 [US2] Executar `drush cr` para reconstruir o container, `drush updb -y` para aplicar o hook de `modules/custom/custom_configs/custom_configs.install` e `drush cr` novamente, conferindo em `/blog` a nova foto e os textos anotados em T003
- [X] T031 [US2] Validar os casos de substituição e idempotência de `specs/087-banner-claro-blog/quickstart.md` D1–D5, além do nó com `field_local_exibicao` diferente de `blog`, em transação revertida ou sobre backup do banco local, e restaurar o estado

**Checkpoint**: a foto nova chega pela implantação e edições posteriores são preservadas.

---

## Phase 5: User Story 3 — Continuar editando o banner (P2)

**Objetivo**: manter a edição de textos, imagens e botões funcionando bem no visual claro.

**Teste independente**: editar cada texto e cada imagem e conferir o resultado em `/blog`.

- [X] T032 [P] [US3] Separar `blog` de `internas` em `expectedRatios()` e `recommendedPixels()` de `modules/custom/custom_banners/src/BannerImageGuide.php`, com 1280×720 no desktop e 828×460 no celular
- [X] T033 [P] [US3] Cobrir em `modules/custom/custom_banners/tests/src/Unit/BannerImageGuideTest.php` as proporções e dimensões de `blog` e a manutenção de `internas`
- [X] T034 [P] [US3] Adicionar a `modules/custom/custom_configs/scripts/verify_087_banner_blog.php` asserções de `BannerImageGuide` para `blog` e `internas`
- [X] T035 [P] [US3] Garantir sob `.blog-hero--listing` em `themes/custom/default/src/css/components/blog.scss` o crescimento com textos longos e a quebra de palavras sem espaços (`min-width: 0` na coluna e `overflow-wrap: anywhere`), sem `max-height`, reticências ou corte
- [X] T036 [US3] Estilizar sob `.blog-hero--listing` em `themes/custom/default/src/css/components/blog.scss` os botões com `white-space: normal` e `max-width: 100%`, mantendo as cores de `.blog-button`, e o foco com contorno de 3px `#003060` afastado 2px
- [X] T037 [US3] Executar o build para atualizar `themes/custom/default/dist/css/components/blog.css` e rodar `drush cr`
- [X] T038 [US3] Executar `modules/custom/custom_banners/tests/src/Unit/BannerImageGuideTest.php` se o `phpunit` estiver disponível; caso contrário, registrar em `specs/087-banner-claro-blog/quickstart.md` que a cobertura veio de `verify_087_banner_blog.php`
- [X] T039 [US3] Validar a edição pelo formulário conforme `specs/087-banner-claro-blog/quickstart.md` C1–C7, incluindo o contraste dos botões, e restaurar os valores

**Checkpoint**: todas as histórias concluídas.

---

## Phase 6: Acabamento, aprovação e deploy

- [ ] T040 Medir LCP e CLS de `/blog` conforme `specs/087-banner-claro-blog/quickstart.md` E, esperando LCP ≤ 2,5s e CLS ≤ 0,1, e restaurar a restrição de acesso
- [X] T041 Executar `verify_087_banner_blog.php`, `verify_085_blog.php` e `verify_086_blog_home.php` em `modules/custom/custom_configs/scripts/`, esperando `OK` nos três
- [X] T042 Exportar com `drush cex -y --deactivate-config-ignore`, mantendo em `config/sync/` apenas `image.style.blog_listing_banner_desktop.yml` e `image.style.blog_listing_banner_desktop_md.yml` além das alterações prévias de T001
- [X] T043 Revisar o diff de `modules/custom/` e `themes/custom/default/`, confirmando que os itens fora do alcance e o trabalho da 086 ficaram intactos, que só `dist/css/components/blog.css` mudou no build e que ele e os assets novos serão versionados
- [X] T044 Registrar os resultados da validação em `specs/087-banner-claro-blog/quickstart.md` e confirmar que a seção de deploy cita `bash scripts/deploy-prod.sh` e o número final do hook
- [X] T045 Apresentar a foto e o banner em desktop e celular ao dono do projeto (`specs/087-banner-claro-blog/quickstart.md` A5) e registrar a aprovação antes da publicação; se a foto mudar, refazer T006–T008, ajustar o `alt`, reaplicar só no ambiente local e repetir as validações afetadas

---

## Dependências e ordem de execução

### Fases

- **Setup (Phase 1)**: sem dependências.
- **Foundational (Phase 2)**: depende do Setup e bloqueia todas as histórias.
- **US1 (Phase 3)**: depende da Phase 2.
- **US2 (Phase 4)**: depende da Phase 2 e pode ser feita antes da US1.
- **US3 (Phase 5)**: T032–T034 dependem só da Phase 2; T035–T039 dependem do layout da US1.
- **Acabamento (Phase 6)**: depende de todas as histórias.

```text
Setup → Foundational ─┬→ US1 → US3 ─┐
                      └→ US2 ───────┴→ Acabamento
```

### Dentro de cada história

Implementação antes do build ou do `updb`, e estes antes da validação. Tarefas no mesmo arquivo são sequenciais. T009 depende de T005, T010 de T007 e T008, e T011 de T009.

## Oportunidades de paralelismo

- **Setup**: T003 junto de T002.
- **Foundational**: T004 e T005; T008 junto de T007; T009 junto de T006–T008; T010 junto de T011.
- **US1**: T012, T013 e T014.
- **US2**: T027, T028 e T029.
- **US3**: T032, T033, T034 e T035.
- **Acabamento**: sequencial, terminando na aprovação.

### Exemplos

```text
US1: T012 default.theme        | T013 template Twig         | T014 blog.scss
US2: T027 hook 11130           | T028 script de verificação | T029 assets antigos
US3: T032 BannerImageGuide     | T033 teste unitário        | T034 asserções | T035 blog.scss
```

US1 e US2 alteram arquivos diferentes e podem avançar ao mesmo tempo. US1 e US3 compartilham `blog.scss`.

## Estratégia de implementação

### MVP primeiro

1. Concluir Setup e Foundational.
2. Concluir US1 e US2. A US1 sozinha mostra o visual claro com a arte escura antiga; o MVP publicável é US1 + US2.
3. Parar e validar aparência e substituição no ambiente local.

### Entrega incremental

1. US3: guia de proporção, casos de borda da edição, botões e foco.
2. Acabamento: desempenho, exportação e aprovação do dono do projeto.

A publicação em produção ocorre depois de T045, executada pelo operador com `bash scripts/deploy-prod.sh`.
