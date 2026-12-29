# Research: Blog com acesso inicial restrito (085)

Levantamento feito em 2026-12-29 no repositório e no ambiente local (Drupal 11.5.1, PHP 8.4). Produção não foi consultada.

## Baseline relevante

| Achado | Consequência |
|--------|--------------|
| Último update: `custom_configs_update_11123` | Novos hooks a partir de `11124` |
| Vocabulário `tags` existe, sem termos e sem nenhum campo que o use | Pode ser dedicado ao Blog |
| Não existe storage `field_tags` nem campo do tipo `metatag` | Ambos serão criados |
| `moderador` já tem `bypass node access`, `administer nodes`, `administer node published status` e CRUD em `tags` | Faltam as permissões explícitas de `blog` e `categoria_blog` |
| Existe o papel `content_editor` (sem usuários locais), com `view all revisions`, `access content overview` e edição de `tags` | Bloquear todas as operações, não só `view` |
| `/search/node` é público e só respeita consultas marcadas `node_access` | `hook_node_access()` sozinho vaza títulos na busca |
| `/taxonomy/term/{tid}` e seu feed são públicos | Proteger também os termos |
| Home é `/node` (View `frontpage`, filtra `promote`); `rss.xml` desativado | `blog` nasce com `promote = 0` |
| Header usa `drupal_menu('main')`; rodapé tem `/blog` fixo em `block--default-footer.html.twig` | Menu protegido pela rota; rodapé protegido no preprocess |
| `default_page_title` só aparece em nodes `page` | O H1 das páginas do Blog vem dos templates novos |
| `basic_html` não aceita tabelas; `full_html` não filtra HTML; Media não está instalado | Formato de texto próprio |
| `metatag` global define `og_image_width/height` 1200×630 | Imagem de compartilhamento nessa proporção |
| Tokens `--brand-*` de `style.css` (`#003060`, `#ff8a22`, `#5eb344`) diferem da paleta pedida | Tokens locais do Blog com os valores pedidos |
| Vite aceita `.scss`, mas trata todo arquivo de `src/` como entrada | Um único arquivo SCSS, sem partials |
| `vendor/bin/phpunit` não está instalado | Verificação executável via `drush php:script` |

## R1 (ADR-001) — Onde fica o código

**Decision**: novo módulo `modules/custom/custom_blog`, instalado por `custom_configs_update_11124`.

**Rationale**: `custom_configs.install` passa de 21 mil linhas. Acesso, SEO e apresentação do Blog formam um domínio coeso. Segue o precedente de `custom_consent` (11106).

**Alternatives considered**: mais funções em `custom_configs.module` (aumenta o acoplamento); submódulo de `custom_configs` (sem ganho real).

## R2 (ADR-002) — Controle de acesso centralizado

**Decision**: uma única chave `custom_blog.settings:blog_restricted_to_staff` lida somente por `BlogAccessPolicy`. Todas as camadas consultam essa política:

1. `hook_node_access()` nega qualquer operação em `blog` a quem não pode ver o Blog.
2. `hook_query_node_access_alter()` exclui nodes `blog` de busca, Views e entity queries.
3. `hook_taxonomy_term_access()` nega acesso a termos de `tags` e `categoria_blog`; `hook_entity_create_access()` reserva a criação desses termos à equipe.
4. Plugin de acesso de Views `custom_blog_access` em todos os displays públicos do Blog e em `banners:block_blog`.
5. Rodapé usa a mesma política.

**Rationale**: o pedido combina duas coisas: plugin **Role** nas Views e liberação futura por um único ajuste. Com o plugin Role, a liberação exigiria editar cada display. O plugin próprio mantém a mesma regra (somente `administrator` e `moderador` no modo restrito) e torna a chave a fonte única. **Desvio deliberado do pedido, aprovado.**

**Regras**:
- Chave ausente ou inválida ⇒ restrito.
- Para a equipe, `hook_node_access()` retorna `neutral`, preservando as regras nativas de rascunho.
- Todo resultado carrega `user.roles` e `config:custom_blog.settings`, inclusive quando permite.
- O display de gestão `/painel/moderador/blog/lista` usa o plugin **Role** nativo, porque continua restrito após a abertura.
- A conta uid 1 precisa ter o papel `administrator`; a verificação de implantação confere isso.

**Alternatives considered**:
- Plugin Role + um `hook_update_N` futuro que altera tudo: atende a letra do pedido, mas a liberação exige deploy.
- `hook_node_grants()`: ativa o sistema de grants para todo o site e exige rebuild.
- Permissão custom `view blog`: alinhada ao PRD §2.3, mas espalha a liberação por vários papéis.

## R3 (ADR-003) — Páginas de tag e categoria

**Decision**: Pathauto gera o alias sobre a rota canônica do termo (`/taxonomy/term/{tid}`). `BlogTermSubscriber` verifica o acesso ao termo no evento `REQUEST` e, no evento `CONTROLLER`, substitui o controller de `entity.taxonomy_term.canonical` pela renderização do display `embed_termo` da View `blog` para `tags` e `categoria_blog`. Os demais vocabulários seguem intactos.

**Rationale**: Pathauto só gera alias para a rota canônica. Assim, links de termo, `/taxonomy/term/{tid}` e o alias caem na mesma página protegida, e os defaults `taxonomy_term__tags` e `taxonomy_term__categoria_blog` do Metatag se aplicam sem código extra. Um único display atende os dois vocabulários filtrando por `tid` em `taxonomy_index`.

**Cuidados**: a View `taxonomy_term` não verifica acesso ao termo, então a checagem ocorre logo após o `AccessListener`; o feed `/taxonomy/term/{tid}/feed` responde 404 para esses vocabulários; o pager sem JavaScript mantém o alias atual. A abordagem foi validada na própria implementação.

**Alternatives considered**: displays `blog/tag/%` com aliases gerados por código (dispensa Pathauto e deixa `/taxonomy/term/{tid}` duplicado); adaptar a View `taxonomy_term` compartilhada (afeta cursos e benefícios).

## R4 — Reuso de campos

**Decision**: reutilizar storages genéricos, conforme `estagio-fluxo-dev`.

| Pedido | Adotado |
|--------|---------|
| `field_blog_resumo` | `field_text_simple` (255) |
| `field_imagem` | `field_imagem` |
| `field_blog_banner` | `field_imagem_desktop` |
| `field_text_long_formatted` | `field_text_long_formatted` |
| `field_blog_subtitulo` | `field_text_simple_2` |
| autor de exibição | `field_titulo` |

Novos: `field_blog_categoria`, `field_tags`, `field_blog_destaque`, `field_metatag`. Os storages parecidos (`field_regime_t`, `field_vaga_destaque`, `field_cursos_t`) têm nome de outro domínio.

**Alternatives considered**: nomes `field_blog_*` para tudo (mais legíveis, mas violam a regra de reuso); `body` com summary (o resumo ficaria escondido no widget).

## R5 — Formato de texto e embeds

**Decision**: formato `blog_html` com CKEditor 5, único permitido no campo. Um filtro `custom_blog_embed` converte um parágrafo que contenha apenas um link do YouTube ou Vimeo no iframe do contrato de `custom_consent` (`specs/074-lgpd-consentimento-cookies/contracts/gating-markup.md`).

**Rationale**: o editor só cola o link; `<iframe>` e `<script>` continuam proibidos; nenhum terceiro carrega antes do consentimento.

**Alternatives considered**: Media + oEmbed (vários módulos novos e conflito com o bloqueio prévio); liberar `full_html` (sem filtragem).

## R6 — Banner da listagem

**Decision**: opção `blog` em `field_local_exibicao`, display `block_blog` na View `banners` e placement na região `banner` em `/blog`, `/blog/categoria/*` e `/blog/tag/*` (hook `11128`, que preserva visibilidade editada). Reusa o preset `internas` de `_default_banner_slide_data()` (1800×500 e 828×460).

**Rationale**: mesmo fluxo editorial das outras páginas, sem novos image styles. O H1 de `/blog` fica no template do banner; sem banner publicado, a listagem renderiza um H1 de reserva. Nas páginas de termo o H1 é o nome do termo e o título do banner vira `<p>` com o mesmo estilo.

## R7 — Destaque e relacionados

**Decision**: `BlogPostQuery` resolve destaque, relacionados e categorias ativas com entity query (`accessCheck(TRUE)`). Em `page_1`, `hook_views_query_alter()` exclui o destaque da grade. O destaque e os relacionados usam o mesmo template de card.

**Rationale**: a regra "categoria primeiro, depois tags" e a exclusão coerente do destaque ficam em um só lugar testável.

**Alternatives considered**: attachment de Views com herança de filtros (frágil para exclusão e prioridade).

## R8 — Filtro por categoria

**Decision**: pills como links para `/blog/categoria/[nome]`, aprimorados com `fetch`. A mesma URL com `?_blog=fragmento` devolve só o HTML da listagem, servido por `BlogTermSubscriber` depois da checagem de acesso e guardado no cache de renderização. A paginação usa o mesmo mecanismo, e o `use_ajax` da View fica desligado. No navegador há cache em memória, pré-carregamento por intenção e em ociosidade, e `history.pushState`.

**Rationale**: reaproveita as páginas de categoria, gera URLs indexáveis e dispensa filtro exposto. O fragmento evita montar a página inteira. O seletor fica na URL e permanece na requisição porque os caches de página do Drupal usam a URL como chave; ele é removido apenas dos links gerados.

**Alternatives considered**: AJAX do Views com filtro exposto (URLs com query string e mais JavaScript); buscar a página inteira e recortar (mesmo custo de servidor).

## R9 — Imagens e SEO

**Decision**: `blog_card` 800×500 (16:10), `blog_post_banner_desktop` 1920×560 e `blog_post_banner_mobile` 828×480, todos com `focal_point_scale_and_crop` + conversão WebP. Adicional `blog_og` 1200×630 em JPEG para `og:image`. JSON-LD gerado em PHP, como na feature 076.

**Rationale**: 1200×630 casa com as dimensões herdadas do Metatag global; JPEG tem suporte mais amplo em prévias de compartilhamento.

O banner padrão é copiado para `public://blog/banner-padrao-post.webp` e passa pelos mesmos styles. Não é gravado no campo, para que o campo continue vazio.

## R10 — Provisionamento

**Decision**: `BlogProvisioner` e `BlogSeeder` no módulo, chamados pelos hooks de `custom_configs.install`. Config criada pela Entity/Config API com UUIDs fixos e somente se ausente.

**Rationale**: mantém o padrão do projeto sem inchar o `.install`. UUIDs fixos evitam divergência entre ambientes (precedente 11068).

**Alternatives considered**: importar do `config/sync` dentro do hook (não funciona na primeira execução na origem).

## R11 — Estilos

**Decision**: `src/css/components/blog.scss` único, com aninhamento raso, compilado para `dist/css/components/blog.css`. Laranja e verde ficam em bordas, ícones e fundos com texto escuro, pois não atingem 4.5:1 como texto sobre branco.

## R12 — Skills de apoio

Nenhum dos pacotes está instalado; os princípios foram consultados nas fontes oficiais.

- `mattpocock/skills`: `domain-modeling` (glossário e ADRs), `codebase-design` (poucas classes com interface pequena), `to-tickets` (tarefas em fatias verticais), `tdd` (verificação antes da regra de acesso), `code-review` (revisão final por padrão e por aderência à spec). Não há skill específica de Drupal ou Twig.
- `DietrichGebert/ponytail` (linha 5.x, branch `main`): reuso antes de código novo, nenhuma dependência Composer, um teste para lógica com ramificação ou segurança, sem cortar segurança nem acessibilidade.

## R13 — Posição do Blog no menu principal

**Decision**: "Blog" entra imediatamente antes de "Contato": Início → Sobre Nós → Vagas → Para Sua Empresa → Estudantes → Blog → Contato.

**Rationale**: as páginas de conversão continuam na frente e "Contato" segue encerrando o menu. A [NN/g](https://www.nngroup.com/articles/contact-us-pages/) observou que usuários procuram contato no canto superior direito. A [AGConsult](https://www.agconsult.com/en/usability-blog/contact-info-how-what-and-where/) recomenda contato como último item, e [Becky Lord Design](https://beckylord.co.uk/why-contact-should-always-be-the-last-thing-on-your-menu/) sugere o blog antes dele. O blog tem conteúdo para estudantes e empresas, então fica depois dos dois públicos. A posição é relativa a "Contato" porque os pesos de produção podem diferir.

**Alternatives considered**: depois de "Contato" (tira "Contato" do fim); antes de "Vagas" (afasta a tarefa principal); só no rodapé (reduz a visibilidade do Blog).

## R14 — Metatags de pré-visualização

**Decision**: `BlogShareMetadata` deriva as tags ausentes dos valores finais do Metatag em `hook_metatags_attachments_alter`.

**Rationale**: a prévia acompanha personalizações do editor e da configuração de produção, sem `hook_update_N` nem alteração em `config/sync`.

**Alternatives considered**: instalar `metatag_twitter_cards` e duplicar os tokens nos defaults (a prévia do X divergiria de um `og_title` personalizado e exigiria hook de deploy).
