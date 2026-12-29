# Research: Banner claro na listagem do Blog (087)

## R1 — Isolamento dos estilos

- **Decision**: Adicionar o modificador `.blog-hero--listing` em `views-view--banners--block-blog.html.twig` e escrever todas as regras novas dentro dele, em `src/css/components/blog.scss`. As regras atuais de `.blog-hero` e `.blog-hero--post` ficam intactas.
- **Rationale**: `.blog-hero`, inclusive a camada escura em `::after`, é compartilhado com o topo do artigo. O modificador isola a mudança sem nova biblioteca nem nova requisição.
- **Alternatives considered**: Reescrever `.blog-hero` e mover o visual escuro para `--post` (mais risco de regressão); criar classes totalmente novas (duplicaria a tipografia); biblioteca separada (requisição extra).

## R2 — Layout sem sobreposição

- **Decision**: Celular em coluna, com o texto antes da foto também no DOM. A partir de 768px, grid de duas colunas iguais: texto à esquerda e foto à direita. A `<img>` preenche a própria célula com `object-fit: cover` e não influencia a altura. A borda esquerda do texto acompanha a do `.container` do Bootstrap.
- **Rationale**: Células separadas impedem que texto longo fique sobre a foto, e a altura vem do conteúdo.
- **Alternatives considered**: Manter a foto absoluta sob o `.container` com recuo calculado (frágil nas larguras intermediárias); `order` no CSS com a foto antes no DOM (ordem de leitura invertida).

## R3 — Altura e enquadramento em telas largas

- **Decision**: No desktop, `min-height` de 320px e espaçamentos menores que os atuais. A foto ocupa metade da largura, limitada a 800px e encostada à direita. No celular, a foto tem 180px em 360px de largura e cresce até 240px perto de 768px.
- **Rationale**: Hoje o banner tem `min-height: 400px` a partir de 1200px. Sem limite, a foto em 1920px ficaria perto de 2,8:1 e cortaria rostos. Em 360 × 740px, cabeçalho (~87px), foto (180px) e atalhos (~90px) deixam cerca de 380px para o texto.
- **Alternatives considered**: Foto sempre com 50% (corte excessivo em 1920px); altura fixa de 180px em toda a faixa móvel (faixa muito estreita em 700px).

## R4 — Dissolução

- **Decision**: `mask-image` (com `-webkit-mask-image`) em gradiente linear sobre a área da foto: da esquerda para a direita no desktop e de cima para baixo no celular. Valores iniciais em [contracts/ui.md](contracts/ui.md).
- **Rationale**: Vale para qualquer imagem e revela o fundo do próprio banner.
- **Alternatives considered**: Sobreposição em gradiente da cor do fundo (funciona, mas reintroduz uma camada); dissolução embutida no arquivo (viola FR-007).

## R5 — Cores, botões e foco

- **Decision**: Fundo `var(--hero-bg, #f5f7f8)`, título `#003060`, destaque `#2f7d22`, etiqueta `#2c7420` com sublinhado de 2px `#5eb344` e apoio `#24425f`. Os botões mantêm `.blog-button` (laranja com texto `#0f172a`) e podem quebrar linha. O foco, só neste banner, passa a `#003060`.
- **Rationale**: Todos os textos passam de 4,5:1. O foco laranja atual tem cerca de 2,4:1 sobre o fundo claro.
- **Alternatives considered**: Botão azul-marinho (desnecessário, o atual já é legível); trocar o foco de todo o `.blog` (afetaria os artigos).

## R6 — Entrega da imagem

- **Decision**: Novo preset `blog` em `_default_banner_slide_data()`. No desktop, dois image styles novos em 16:9, `blog_listing_banner_desktop` (1280×720) e `blog_listing_banner_desktop_md` (768×432), com `focal_point_scale_and_crop` e conversão WebP. No celular, reutilizar `banner_internas_mobile` (828×460) e `banner_internas_mobile_sm` (480×267) sem alterá-los. Se o style novo faltar, o preprocess usa o preset `internas`.
- **Rationale**: O corte 1800×500 desperdiça a imagem em meia tela. 16:9 é a proporção nativa da geração e um meio-termo entre 768px e 1920px. O corte móvel existente (1,8:1) é próximo de 2:1 e coincide com o `min_resolution: 828x460` do campo. A reserva evita perder o `h1`, já que `BlogPostQuery::hasListingBanner()` não verifica styles.
- **Alternatives considered**: Reutilizar `blog_card` (800×500, sem variante maior); `banner_hero_desktop_md` (1280×487, largo demais); quatro styles novos (config extra sem ganho no celular); manter `internas` (baixa resolução útil).

## R7 — Aviso de proporção no formulário

- **Decision**: Separar `blog` de `internas` em `BannerImageGuide` (`custom_banners`), com 1280×720 no desktop e 828×460 no celular. Cobrir em `BannerImageGuideTest` e no script de verificação.
- **Rationale**: Sem isso, salvar o banner com a foto nova geraria avisos pedindo 1800×500.
- **Alternatives considered**: Acrescentar o Blog às descrições dos campos (config compartilhada por todos os banners; omitido para limitar o escopo).

## R8 — Foto inicial e aprovação

- **Decision**: Gerar com IA uma foto fotorrealista em 16:9 no início da implementação e derivar dela os dois recortes. O dono do projeto aprova a foto e o banner montado no ambiente local antes da publicação.
- **Rationale**: Uma única origem mantém a mesma cena nos dois tamanhos. Ver a foto já aplicada atende FR-010 e SC-001.
- **Alternatives considered**: Duas gerações independentes (cenas diferentes); usar a foto da prévia (descartada na spec).

## R9 — Substituição única

- **Decision**: `custom_configs_update_11130` chama `BlogProvisioner::ensureListingBannerStyles()` e `BlogSeeder::replaceListingBannerImages()`. A troca localiza o nó pelo UUID `BlogProvisioner::uuid('listing-banner')`, grava os arquivos em URIs novas com `$replace = TRUE` e registra a marca `custom_blog.listing_banner_087_applied` na State API.
- **Rationale**: FR-018 é a ordem explícita exigida pela política 057. URIs novas dispensam limpar derivados e cache. A marca impede que uma reexecução desfaça edições posteriores.
- **Alternatives considered**: Comparar a URI atual, como em `_custom_configs_seed_banner_cadastro_empresa` (reverteria edições posteriores); sobrescrever a URI antiga (cache e derivados obsoletos); confiar só no número do hook (sem proteção em reexecução manual).

## R10 — Ambientes novos e arquivos antigos

- **Decision**: `seedListingBanner()` passa a criar o nó com a foto nova e grava a mesma marca. Os assets antigos saem de `assets/blog/`. Os arquivos antigos já em `public://` não são apagados.
- **Rationale**: Evita copiar a arte antiga no hook `11126` para trocá-la no `11130`. Nenhum outro código usa esses assets. Manter os arquivos em `public://` é conservador e permite recuperação.
- **Alternatives considered**: Deixar o seed antigo (arquivo inútil em ambientes novos); apagar os arquivos antigos (sem ganho relevante).

## R11 — Desempenho

- **Decision**: Manter `loading="eager"`, `fetchpriority="high"` e `width`/`height`, ajustar `sizes` à meia tela e reservar a área da foto no CSS.
- **Rationale**: A imagem já está no início do HTML. O preload da feature 062 é exclusivo da home.
- **Alternatives considered**: Preload próprio (só se a medição de SC-007 falhar).
