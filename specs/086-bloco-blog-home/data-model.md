# Data Model: Bloco do Blog na página inicial

Nenhum tipo de conteúdo, campo, vocabulário, estilo de imagem ou permissão novo.

## 1. Configuração `custom_blog.home`

| Chave | Tipo | Inicial | Validação |
|-------|------|---------|-----------|
| `title` | string | Dicas de estágio e carreira | Obrigatório após `trim`; até 80 caracteres |
| `subtitle` | string | Orientações sobre currículo, entrevistas e mercado de trabalho em Fortaleza e no Ceará. | Opcional; até 200; vazio omite o texto |
| `cta_label` | string | Ver todos os artigos do Blog | Obrigatório após `trim`; até 60 |
| `excluded_categories` | sequence de string (UUID) | UUID de "Para Empresas" | Só termos de `categoria_blog`; sem repetição; aceita lista vazia |

- Todos os textos são texto puro, escapados pelo Twig.
- O destino da Chamada é fixo: rota `view.blog.page_1` (`/blog`).
- Se `title` ou `cta_label` chegarem vazios por fora do formulário, a leitura usa o valor inicial.
- Sem o objeto de config, a Vitrine não é exibida.

### Ciclo de vida

1. **Criação**: `11129` grava os valores iniciais somente se o objeto não existir. "Para Empresas" é localizado por `BlogProvisioner::uuid('term:categoria_blog:Para Empresas')` e, na falta, pelo nome. Se não existir, a lista nasce vazia e o hook informa isso.
2. **Edição**: `BlogHomeSettingsForm`.
3. **Renomear categoria**: nada muda.
4. **Excluir categoria**: `hook_taxonomy_term_delete` remove o UUID. Na leitura, UUIDs sem termo são ignorados.
5. **Reexecução**: objeto existente fica intacto.

## 2. Display `blog.block_home`

| Opção | Valor |
|-------|-------|
| `display_plugin` / `display_title` / `block_description` | `block` / Vitrine da home / Vitrine do Blog na home |
| `access` | `role`: `administrator`, `moderador` |
| `pager` | `some`, `items_per_page: 3`, `offset: 0` |
| `use_ajax`, `use_more` | `false` |
| `block_hide_empty` | `true` |
| `header`, `footer`, `empty`, `arguments` | vazios |
| `filters` | `type = blog` e `status = 1`, próprios do display |
| `sorts`, `style`, `row`, `cache` | herdados de `default` |
| `display_extenders` | sem metatags |

As opções próprias têm `defaults.<opção>: false`. Os demais displays não são alterados.

## 3. Placement `default_views_block__blog_block_home`

| Campo | Valor |
|-------|-------|
| `uuid` | `BlogProvisioner::uuid('block:default_views_block__blog_block_home')` |
| `plugin` | `views_block:blog-block_home` |
| `theme` / `region` | `default` / `content_full` |
| `weight` | maior peso dos candidatos da home + 1; `0` sem candidatos |
| `label_display` | `'0'` |
| `visibility` | `request_path`: `<front>` |

Candidato é qualquer bloco do tema `default` em `content_full`, ativo ou não, sem `request_path`, com `request_path` negado ou que inclua `<front>`.

## 4. Artigo elegível

Node `blog` com `status = 1` e `field_blog_categoria` ausente ou fora de `excluded_categories`. Ordem: `created DESC`, `nid DESC`.

Seleção (máximo 3):

1. O primeiro elegível com `field_blog_destaque = 1`, se houver.
2. Os elegíveis seguintes, exceto o escolhido, até completar 3.

Com o seed da 085: artigos 1, 2 e 3.

## 5. Dados do template `blog_home`

| Chave | Conteúdo |
|-------|----------|
| `title`, `subtitle` | textos da config |
| `cta` | `label`, `url` |
| `cards` | 1 a 3 itens de `BlogPostPresenter::card()` |
| `count` | quantidade de cards |

## 6. Cache

| Onde | Contextos | Tags |
|------|-----------|------|
| Acesso ao bloco | `user.roles`, `url.path.is_front` | — |
| Conteúdo do bloco | `user.roles` | `node_list:blog`, `taxonomy_term_list:categoria_blog`, `config:custom_blog.home` + tags da View |
