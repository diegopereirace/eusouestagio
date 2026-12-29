# Contrato de interface: Banner claro do Blog

Vale para o display `banners:block_blog` em `/blog`, `/blog/categoria/*` e `/blog/tag/*`.

## Estrutura

```text
div.blog.blog-hero.blog-hero--listing
  div.blog-hero__content
    p.blog-hero__tag            (opcional)
    h1|p.blog-hero__title       (span opcional com o destaque)
    p.blog-hero__lead           (opcional)
    div.blog-hero__ctas > a.blog-button   (opcional)
  picture.blog-hero__media
    source[media="(min-width: 768px)"]
    img
```

- `h1` em `/blog` e `p` nas páginas de termo. `.blog-hero__title` continua sendo a classe usada por `blog.js`, que não muda.
- Etiqueta, destaque, apoio e botões vazios não geram marcação. Sem título e sem destaque, o texto é "Blog Eu Sou Estágio".
- Sem banner publicado ou sem imagem de desktop, nada é renderizado, como hoje.

## Cores

| Elemento | Cor | Contraste |
|----------|-----|-----------|
| Fundo | `#f5f7f8` | — |
| Título | `#003060` | ≈ 12:1 |
| Destaque | `#2f7d22` | 4,79:1 |
| Etiqueta | `#2c7420` | 5,39:1 |
| Sublinhado da etiqueta | 2px `#5eb344`, na largura do texto | decorativo |
| Texto de apoio | `#24425f` | ≈ 9,6:1 |
| Botão | `#0f172a` sobre `#fd7b1a`; hover `#ff9447` | ≈ 6,7:1 |
| Foco | contorno de 3px `#003060`, afastado 2px | ≈ 12:1 |

Sem `::after` escuro. Famílias, pesos e caixa alta atuais são mantidos.

## Layout

| Faixa | Comportamento |
|-------|---------------|
| < 768px | Coluna: texto e depois foto em largura total. Foto com altura `clamp(180px, 50vw, 240px)`. Dissolução de cima para baixo, opaca a partir de 30%. |
| ≥ 768px | Duas colunas iguais, `min-height: 320px`, texto centralizado na vertical. Foto à direita, com toda a altura da linha, largura de até 800px e encostada à borda direita. Dissolução da esquerda para a direita, opaca a partir de 38%. |

- A borda esquerda do texto alinha com o conteúdo do `.container`. Há respiro entre o texto e o início da foto.
- A altura cresce com o conteúdo. Sem `max-height`, reticências ou corte de texto.
- `object-fit: cover` e `object-position: center 40%`.
- Botões com `white-space: normal` e largura máxima de 100%.
- Espaçamentos, tamanho do título, fim da dissolução e `object-position` podem ser calibrados na implementação, desde que os limites abaixo sejam cumpridos.

## Limites com os textos do seed e sem botões

| Viewport | Limite |
|----------|--------|
| 1280 × 720 | Banner ≤ 360px; `.blog-pills` inteira visível |
| 360 × 740 | Foto entre 160 e 200px; `.blog-pills` inteira visível |
| 320, 360, 768, 1280, 1920 | Sem rolagem horizontal e sem interseção entre texto e foto |

## Imagem

- Desktop: `srcset` 768w e 1280w; `sizes="(min-width: 1600px) 800px, (min-width: 1120px) 50vw, 560px"`.
- Celular: `srcset` 480w e 828w; `sizes="100vw"`.
- `width` e `height` em `source` e `img`; `loading="eager"`; `fetchpriority="high"`.
- Sem imagem de celular, usar a de desktop nos cortes móveis.

## Fora do alcance

`.blog-hero--post`, `.blog a:focus-visible` fora do modificador, `.blog-button` fora do modificador e os presets `home`, `pe_ps`, `internas` e `quem_somos`.
