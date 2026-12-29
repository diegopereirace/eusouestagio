# Contrato: acesso e rotas

## Matriz

| Superfície | Restrito: Público | Restrito: equipe | Liberado: Público |
|------------|-------------------|------------------|-------------------|
| `/blog` | 403 | 200 | 200 |
| `/blog/[titulo]` e `/node/{nid}` do artigo | 403 | 200 | 200 se publicado |
| `/blog/tag/[nome]`, `/blog/categoria/[nome]`, `/taxonomy/term/{tid}` | 403 | 200 | 200 |
| `/taxonomy/term/{tid}/feed` desses vocabulários | 403 ou 404 | 404 | 404 |
| Listagens com `?_blog=fragmento` (`X-Robots-Tag: noindex`) | 403 | 200 | 200 |
| `/views/ajax?view_name=blog…` | 403 | 200 | 200 |
| `/search/node`, `/node`, `/admin/content` | sem artigos | com artigos | publicados |
| Link "Blog" no header e rodapé | ausente do HTML | presente | presente |
| `/painel/moderador/blog/lista`, `/node/add/blog`, `/node/{nid}/edit`, `/node/{nid}/revisions` | 403 | 200 | 403 |
| `/admin/config/system/custom-blog` | 403 | só `administrator` | 403 |

403 é servido pela página `/acesso-negado`, mantendo o status.

## Interface `BlogAccessPolicy`

```php
public function isRestricted(): bool;
public function canView(AccountInterface $account): bool;
/** allowed ou forbidden, sempre com user.roles e config:custom_blog.settings. */
public function access(AccountInterface $account): AccessResultInterface;
```

## Cache

| Ponto | Contextos | Tags |
|-------|-----------|------|
| Acesso a node, termo e View | `user.roles` | `config:custom_blog.settings` |
| Consultas `node_access` | `user.roles` (propagado ao render context) | `config:custom_blog.settings` |
| `default_footer`, `default_top` | `user.roles` em `hook_block_build_alter` | `config:custom_blog.settings` |
| Fragmento da listagem | `user.roles`, `user.permissions`, `url.query_args:page`, `url.query_args:_blog` | os de `BlogPostPresenter::CACHE_TAGS`, `config:views.view.blog`, `config:metatag_defaults_list` |
| Destaque, pills, relacionados | `user.roles` | `node_list:blog`, `taxonomy_term_list` |
