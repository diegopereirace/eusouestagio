# Research: Bloco do Blog na página inicial

Insumo: [briefing.md](briefing.md). As referências de produto (Orbit Media, Google Search Central, Kite) estão lá. O briefing é anterior à sessão de esclarecimento; R3 e R4 substituem as sugestões que ficaram incompatíveis.

## R1 — Bloco de View

- **Decision**: display `block_home` na View `blog`, posicionado pelo placement `default_views_block__blog_block_home`.
- **Rationale**: atende ao pedido original ("bloco gerenciável ou bloco de view"), reaproveita filtros e ordenação da 085 e, com `block_hide_empty`, some por completo sem resultados (FR-014).
- **Alternatives considered**: bloco de conteúdo estático (só um link, manutenção manual); plugin de bloco próprio (foge das duas opções pedidas).

## R2 — Acesso independente do modo do Blog

- **Decision**: três camadas, todas baseadas apenas em `BlogAccessPolicy::STAFF_ROLES` / `isStaff()`:
  1. acesso do display sobrescrito para o plugin nativo `role`;
  2. `hook_block_access` nega o plugin `views_block:blog-block_home` a quem não é da equipe e fora da página inicial;
  3. a consulta da Vitrine devolve lista vazia para quem não é da equipe.
- **Rationale**: `custom_blog_access` abriria a Vitrine junto com o Blog (FR-003). As camadas em código mantêm FR-001 e FR-006 mesmo se a config for editada, e avaliam a conta recebida, o que `ViewsBlockBase::blockAccess()` não faz. A biblioteca CSS só é anexada quando há cards, então o Público não a recebe (FR-002).
- **Alternatives considered**: só a condição `user_role` no placement (removível no admin); novo plugin de acesso do Views (duplicaria o `role` nativo).

## R3 — Armazenamento das configurações

- **Decision**: objeto de config próprio `custom_blog.home`, criado pelo hook `11129` apenas quando não existe. Categorias excluídas guardadas por UUID.
- **Rationale**: o `moderador` precisa editar os textos (FR-009) e não administra Views. Separar de `custom_blog.settings` evita invalidar o cache de acesso do Blog a cada edição. A existência do objeto marca a inicialização, preservando texto de apoio apagado e lista de exclusão vazia (FR-024). UUID sobrevive à renomeação e é estável entre ambientes no `config/sync`.
- **Por que fora de `config/install`**: num deploy que aplica 085 e 086 juntos, o `11124` instalaria o objeto antes de o `11126` criar "Para Empresas".
- **Alternatives considered**: título e `more_link_text` da View (exigiria `administer views`); novo tipo de bloco de conteúdo (campos, permissões e controle por campo para quatro valores); State API (foge do padrão de Configuration API).

## R4 — Formulário de edição

- **Decision**: `BlogHomeSettingsForm` em `/painel/moderador/blog/vitrine`, com `_role: 'moderador+administrator'`. O campo de categorias excluídas só existe e só é gravado para quem tem o papel `administrator`.
- **Rationale**: reaproveita o layout e o padrão de acesso do painel. A checagem por papel atende "somente o `administrator`" sem criar permissões.
- **Entradas**: botão acrescentado em tempo de execução ao cabeçalho de `page_gestao` e link em `/admin/config/system/custom-blog`. O formulário continua acessível com a Vitrine vazia, o que um atalho apenas dentro dela não garantiria.
- **Alternatives considered**: abrir `BlogSettingsForm` ao `moderador` (mistura com a liberação do Blog); novo item no menu lateral (mais um seed e mais um item para uso eventual).

## R5 — Seleção dos artigos

- **Decision**: novo método `BlogPostQuery::homeSelection()`, com a exclusão aplicada na própria consulta. `featured()` permanece intacto. Em `hook_views_query_alter`, `block_home` fica restrito aos IDs selecionados; o preprocess monta os cards na ordem da seleção.
- **Rationale**: filtrar depois de `featured()` perderia o próximo destaque elegível. Manter a View alinhada à seleção faz o estado vazio funcionar. O grupo `NOT IN (...) OR IS NULL` preserva artigos sem categoria.
- **Alternatives considered**: ordenar por `field_blog_destaque` na View (prioriza todos os destaques); filtros da View (IDs de termo variam e o admin teria de editar a View).

## R6 — Cache

- **Decision**: `hook_block_build_alter` acrescenta ao bloco `node_list:blog`, `taxonomy_term_list:categoria_blog` e `config:custom_blog.home`. O acesso varia por `user.roles` e `url.path.is_front`.
- **Rationale**: quando a View está vazia, o preprocess não roda; sem as tags no bloco, o estado vazio ficaria preso em cache (FR-013).
- **Alternatives considered**: `max-age: 0` (custo desnecessário e placeholder via BigPipe).

## R7 — Posição

- **Decision**: região `content_full`, `<front>`, peso = maior peso entre os blocos da região que podem aparecer na home + 1 (local: 0).
- **Rationale**: `content_full` é a última região de conteúdo antes do rodapé. Considerar todos os blocos da home cobre produção com pesos diferentes e "Como funciona" ausente ou desativada.
- **Alternatives considered**: peso fixo; `default_comofunciona + 1` isolado.

## R8 — Layout responsivo

- **Decision**: grade própria `.blog-home__grid`, com o número de cards num modificador.
  - < 768px: 1 coluna.
  - 768–991px: 2 cards lado a lado; 1 ou 3 cards empilhados em linhas horizontais de largura total.
  - ≥ 992px: tantas colunas quanto cards; card único em linha horizontal.
- **Rationale**: `.blog-grid` usa 2 colunas no tablet e deixaria o terceiro card isolado. Em cada largura todos os cards têm o mesmo formato.
- **Alternatives considered**: 3 colunas já em 768px (cards estreitos demais); centralizar o terceiro card (mantém espaço vazio).

## R9 — Chamada única

- **Decision**: um `<a>` depois dos cards no DOM; a partir de 768px o CSS grid o leva para a direita do título.
- **Rationale**: FR-008 pede uma única Chamada. O ponto de troca é o mesmo de "Ver todas as vagas".
- **Alternatives considered**: duplicar o link como em `vagas` (viola FR-008).

## R10 — Estilos e tipografia

- **Decision**: biblioteca `default/blog_home` só com `blog.css` e o novo `blog-home.css`. Fonte Poppins em toda a Vitrine. Título e apoio seguem `.nd-header__*`; a Chamada replica os valores de `.link--primary`.
- **Rationale**: `default/blog` traz `blog.js` e `fonts_inter` (FR-022). Um arquivo separado deixa o CSS das páginas do Blog intacto, e as regras de `.link--primary` estão presas a seletores de `vagas`. Alterar `style.css` mudaria o CSS entregue ao Público (SC-006).
- **Alternatives considered**: acrescentar as regras em `blog.scss`; extrair um partial (o `vite.config.mjs` trata todo `.scss` como entrada).

## R11 — Card

- **Decision**: opção `hide_date` em `blog-card.html.twig`, desligada por padrão. Cards montados com `card($node)` sem `featured`.
- **Rationale**: reaproveita capa WebP 800×500, `loading="lazy"`, área clicável e área de toque de 44px já existentes.
- **Alternatives considered**: copiar o template (divergência futura).

## R12 — SEO

- **Decision**: `h2` na Vitrine, `h3` nos cards, nenhum extender de metatag e nenhuma mudança em `pageAttachments` ou `metatagsAttachmentsAlter`.
- **Rationale**: a home já tem um `h1` (`.hero-search__title`) e as seções usam `h2`. Os hooks de SEO da 085 só atuam nas rotas do Blog.
