# Briefing técnico: Bloco do Blog na home

Insumo para o `/speckit-plan`. Os requisitos valem conforme `spec.md`.

## Pedido original

"Adicione um bloco de chamada para o BLOG na HOME. Pesquise online e veja a melhor forma de fazer a chamada. Use bloco gerenciável ou bloco de view. Posicione no melhor lugar considerando o todo e SEO. Siga o estilo do projeto"

Complemento: "atualize o plano para que o bloco só esteja visivel para os papeis admin e moderador".

## Pesquisa e decisão

Bloco de view. Um bloco gerenciável estático geraria um único link; a view liga a home aos artigos, atualiza-se sozinha e tem acesso próprio por papel.

- [Orbit Media](https://www.orbitmedia.com/blog/what-to-put-on-your-homepage/): blog perto do fim da home, depois da oferta e das provas; curadoria preserva o foco temático; evitar datas antigas.
- [Google Search Central](https://developers.google.com/search/docs/crawling-indexing/links-crawlable): `<a href>` rastreável e texto âncora descritivo.
- [Kite](https://kite.ai/how-to/how-to-show-your-latest-blog-posts-on-your-homepage): 3 cards, título temático, link para a listagem, datas só com publicação frequente.
- [Blog teaser section](https://design-system.antonyuk.org/sections/library/blog-teaser/): marcação de artigo pertence à página do post.

## Ordem atual da home

`banners` (`banner`) → busca e `vagas-block_1` (`highlighted`) → `content_full`: `default_nossosdiferenciais` (-4), `default_nossametodologia` (-3), `default_oquefazemos` (-2), `default_comofunciona` (-1) → rodapé `#023C62`.

## Implementação sugerida

- `BlogProvisioner`: novo método público idempotente, pois `ensureView()` retorna cedo quando a view existe. Usar `create()` para UUID estável.
- Display `block_home` na view `blog`: pager `some` com 3 itens, `use_ajax: false`, sem `empty`, overrides em `defaults`.
- Acesso sobrescrito para `role` com `BlogAccessPolicy::STAFF_ROLES`, como em `page_gestao`. Não herdar `custom_blog_access`.
- Título e CTA editáveis na view (ex.: `title` do display e `use_more`/`use_more_always`/`link_display`/`more_link_text`, ou área de texto).
- Placement `default_views_block__blog_block_home`, região `content_full`, `<front>`, peso calculado a partir de `default_comofunciona` no ambiente (local: 0).
- `custom_configs_update_N` em `modules/custom/custom_configs/custom_configs.install`, próximo número livre (11129 em 2026-12-29).
- `BlogPostQuery`: seleção híbrida com `featured()` + recentes excluindo o destaque. Garantir que o limite de 3 e a invalidação por `node_list:blog` continuem corretos.
- `BlogPostPresenter` e `BlogHooks`: montar os cards no preprocess do display, checar `isStaff()` e propagar `user.roles` e tags de conteúdo.
- `templates/views/views-view--blog--block-home.html.twig` com `h2` e cards `h3`. Em `blog-card.html.twig`, opção para ocultar a data sem mudar o padrão. Não passar `featured`, que ativa o layout horizontal.
- Um único CTA no HTML, reposicionado por CSS. Referência visual: `.link--primary` e `#vagas-home-header`.
- Estilos em `src/css/components/blog.scss`; biblioteca só de CSS em `default.libraries.yml`, sem `blog.js` e sem `default/fonts_inter`; corpo em Poppins; `npm run build`.
- Script de verificação em `modules/custom/custom_configs/scripts/`, no molde de `verify_085_blog.php`.
- Local: `drush updb -y`, `drush cex -y`, `drush cr`. Produção: `bash scripts/deploy-prod.sh`.

## Pontos de atenção

- Em 2026-12-29 havia alterações não commitadas em `custom_blog` e `custom_configs.install` (hook 11128), e a home local exibia `Undefined array key "_blog"` em `BlogTermSubscriber::onController()`. Preservar esse trabalho e reconferir antes de implementar.
- Conferir `drush config:status` antes do `cex` para não exportar diferenças alheias.
- `moderador` não administra Views; a curadoria dele ocorre por `field_blog_destaque`.

## Roteiro de validação

- Blog restrito e liberado: presença para `administrator` e `moderador`, ausência para anônimo, `candidato` e `empresa`, alternando a ordem dos acessos.
- Com o Blog liberado, `/blog`, menu e rodapé seguem disponíveis ao público. Restaurar o estado original.
- Publicar, despublicar, destacar, lista vazia e menos de 3 artigos.
- Navegador em 320, 360, 768 e 1280px; cliques em cards, categorias e CTA; regressão em `/blog` e no artigo.
