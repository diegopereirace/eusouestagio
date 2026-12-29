# Data Model: Blog (085)

UUIDs determinísticos gerados por `BlogProvisioner::uuid($key)` (MD5 de `custom_blog:$key` em formato UUID), iguais em todos os ambientes.

## 1. Config `custom_blog.settings`

| Chave | Tipo | Padrão |
|-------|------|--------|
| `blog_restricted_to_staff` | bool | `true` |

Editável em `/admin/config/system/custom-blog` (`administer site configuration`).

## 2. Node `blog`

`display_submitted: false`, `new_revision: true`, `promote` padrão 0, sem menus disponíveis.

| Rótulo | Campo | Tipo | Obrig. | Regras |
|--------|-------|------|--------|--------|
| Título | `title` | string | sim | H1 |
| Subtítulo | `field_text_simple_2` | string 255 | não | |
| Resumo | `field_text_simple` | string 255 | sim | widget `string_textfield` |
| Conteúdo | `field_text_long_formatted` | text_long | sim | só `blog_html` |
| Imagem de capa | `field_imagem` | image | sim | alt obrigatório; `png jpg jpeg webp`; 2 MB; `image_focal_point`; `public://blog/capas` |
| Banner do artigo | `field_imagem_desktop` | image | não | alt opcional; mesmas extensões e widget; `public://blog/banners`; ajuda de FR-004 |
| Categoria | `field_blog_categoria` | ER 1 → `categoria_blog` | sim | `options_select` |
| Tags | `field_tags` | ER ilimitado → `tags` | não | `entity_reference_autocomplete_tags`, `auto_create: true` |
| Destaque | `field_blog_destaque` | boolean | não | padrão 0 |
| Autor de exibição | `field_titulo` | string 255 | não | vazio ⇒ "Equipe Eu Sou Estágio" |
| SEO | `field_metatag` | metatag | não | grupos basic e open_graph |
| Data | `created` | timestamp | sim | formato `j \d\e F \d\e Y`, `America/Fortaleza` |

Grupos do formulário (`details`):

- **Conteúdo principal**: `title`, `field_text_simple_2`, `field_text_simple`, `field_text_long_formatted`, `field_titulo`.
- **Mídia e banner**: `field_imagem`, `field_imagem_desktop`.
- **Classificação e SEO**: `field_blog_categoria`, `field_tags`, `field_blog_destaque`, `field_metatag`.

View displays: `default`, `full` e `teaser`, sem componentes; os templates leem os dados de `BlogPostPresenter`.

## 3. Taxonomias

- `categoria_blog` ("Categorias do Blog"): Carreira e Estágio; Currículo e Entrevistas; Mercado de Trabalho; Para Empresas; Desenvolvimento Pessoal.
- `tags`: existente; passa a ser exclusivo do Blog.

## 4. Formato `blog_html`

Tags: `p br h2 h3 h4 strong em a[href] ul ol[start reversed] li blockquote img table thead tbody tr th td caption`. Filtros: `filter_html`, `filter_align`, `filter_caption`, `filter_html_image_secure`, `editor_file_reference`, `custom_blog_embed` (embeds, imagens lazy e contêiner de tabelas). Upload de imagens em `public://blog/conteudo`.

## 5. Permissões de `moderador`

`create blog content`, `edit any|own blog content`, `delete any|own blog content`, `view|revert|delete blog revisions`, `administer node published status`, `create|edit|delete terms in categoria_blog`, `create|edit|delete terms in tags`, `use text format blog_html`. `administrator` é `is_admin`.

## 6. Image styles

| ID | Tamanho | Saída |
|----|---------|-------|
| `blog_card` | 800×500 | WebP |
| `blog_post_banner_desktop` | 1920×560 | WebP |
| `blog_post_banner_mobile` | 828×480 | WebP |
| `blog_og` | 1200×630 | JPEG |

## 7. Pathauto

| ID | Entidade | Padrão |
|----|----------|--------|
| `blog` | node `blog` | `/blog/[node:title]` |
| `blog_categoria` | term `categoria_blog` | `/blog/categoria/[term:name]` |
| `blog_tag` | term `tags` | `/blog/tag/[term:name]` |

## 8. View `blog`

Base `node_field_data`; `type = blog`; ordem `created DESC`, `nid DESC`; cache `tag`.

| Display | Caminho | Acesso | Comportamento |
|---------|---------|--------|---------------|
| `page_1` | `blog` | `custom_blog_access` | publicados; teaser; 6/página; `use_ajax: false` (navegação por fragmentos); exclui o destaque |
| `embed_termo` | via rota do termo | `custom_blog_access` | publicados; argumento `tid`; mesma grade e pager |
| `page_gestao` | `painel/moderador/blog/lista` | Role `administrator`, `moderador` | todos os status; tabela com título, categoria, status, data e editar; filtro por título e status; ação "Novo artigo" |

## 9. Metatag

`node__blog`: `title` e `og_title` = `[node:title] | Blog Eu Sou Estágio`; `description` e `og_description` = `[node:field_text_simple]`; `canonical_url` e `og_url` = `[node:url]`; `og_type` = `article`; `og_image` = `[node:field_imagem:blog_og:url]`; `og_image_alt` = `[node:field_imagem:alt]`; `og_image_width` 1200; `og_image_height` 630; `article_published_time` = `[node:created:html_datetime]`; `article_modified_time` = `[node:changed:html_datetime]`; `article_section` = `[node:field_blog_categoria]`. As demais tags de pré-visualização são derivadas em tempo de execução ([contrato](contracts/ui-e-seo.md)).

`taxonomy_term__tags` e `taxonomy_term__categoria_blog`: `title` = `Artigos sobre [term:name] | Blog Eu Sou Estágio`; `canonical_url` = `[term:url]`; descrição com o nome do termo.

`page_1` (extender): título "Blog sobre estágio e carreira em Fortaleza | Eu Sou Estágio"; descrição sobre estágio, carreira e mercado de trabalho em Fortaleza/CE; canônica `[site:url]blog`.

## 10. Menus e banner

| Item | Destino | Peso |
|------|---------|------|
| `main` → "Blog" | `internal:/blog` | Calculado para ficar imediatamente antes de Contato. Sem intervalo livre, Contato e os itens seguintes avançam 1 (local: Blog -45, Contato -44). Sem Contato: -44. O hook `11127` só move o link que ainda está em -44 e depois de Contato |
| `moderador` → "Blog" | `internal:/painel/moderador/blog/lista` | 40 |

Banner: node `banners`, `field_local_exibicao = blog`; placement `default_views_block__banners_block_blog`, região `banner`, em `/blog`, `/blog/categoria/*` e `/blog/tag/*`. O hook `11128` amplia a visibilidade apenas se ela ainda for exatamente `/blog`.

## 11. Seed

Corpo de cada artigo: 400–700 palavras, ao menos 2 `h2`, uma lista e um `blockquote`. `created` = momento da implantação menos 3 dias × índice. Autor vazio.

| # | Título | Categoria | Tags | Banner | Destaque |
|---|--------|-----------|------|--------|----------|
| 1 | Como conseguir o primeiro estágio mesmo sem experiência | Carreira | Estágio, Primeiro emprego, Currículo | sim | sim |
| 2 | Currículo para estágio: o que incluir e o que evitar | Currículo | Currículo, Estágio, Primeiro emprego | não | |
| 3 | Estágio em Fortaleza: como mapear oportunidades na cidade | Mercado | Fortaleza, Estágio, Carreira | sim | sim |
| 4 | Como estruturar um programa de estágio na sua empresa | Empresas | Gestão de estagiários, Estágio, Carreira | não | |
| 5 | Soft skills que fazem diferença no início da carreira | Desenvolvimento | Soft skills, Carreira, Primeiro emprego | não | |
| 6 | Entrevista de estágio: como se preparar com confiança | Currículo | Entrevista, Estágio, Soft skills | sim | |
| 7 | Estágio, jovem aprendiz ou trainee: entenda as diferenças | Carreira | Carreira, Primeiro emprego | não | |
| 8 | Setores para observar no mercado de trabalho do Ceará | Mercado | Fortaleza, Carreira | não | |
| 9 | Feedback para estagiários: um guia para supervisores | Empresas | Gestão de estagiários, Soft skills | sim | |
| 10 | Como organizar a rotina entre faculdade e estágio | Desenvolvimento | Produtividade, Estágio | não | |
| 11 | Erros comuns em entrevistas e como evitá-los | Currículo | Entrevista, Primeiro emprego | não | |
| 12 | Como transformar o estágio em efetivação | Carreira | Carreira, Estágio, Soft skills | sim | |
| 13 | Networking em Fortaleza para quem está começando | Mercado | Fortaleza, Carreira, Soft skills | não | |
| 14 | Integração de novos estagiários nos primeiros 30 dias | Empresas | Gestão de estagiários, Entrevista | não | |
| 15 | Comunicação profissional no ambiente de trabalho | Desenvolvimento | Soft skills, Produtividade, Primeiro emprego | sim | |

Contagens: Estágio 7; Carreira 6; Primeiro emprego 6; Soft skills 6; Fortaleza, Entrevista e Gestão de estagiários 3; Produtividade 2.

## 12. Assets em `modules/custom/custom_configs/assets/blog/`

| Arquivo | Tamanho | Limite |
|---------|---------|--------|
| `banner-padrao-post.webp` | 1920×560 | 200 KB |
| `banner-listagem-desktop.webp` | 1800×500 | 200 KB |
| `banner-listagem-mobile.webp` | 828×460 | 100 KB |
| `capa-01.webp` … `capa-05.webp` (uma por categoria) | 1200×750 | 120 KB |
| `banner-post-01.webp` … `banner-post-03.webp` | 1920×560 | 200 KB |
| `artigos.json` | textos dos 15 artigos | — |

Idempotência: termo existente por UUID ou nome é reutilizado; node existente por UUID não é tocado. Arquivos via `_custom_configs_seed_file_from_module_asset()` com `$replace = FALSE`.
