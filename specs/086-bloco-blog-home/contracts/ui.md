# Contrato: interface da Vitrine

## Estrutura

```html
<section class="blog blog-home" aria-labelledby="blog-home-title">
  <div class="container blog-home__inner">
    <header class="blog-home__header">
      <h2 class="blog-home__title" id="blog-home-title">…</h2>
      <p class="blog-home__subtitle">…</p> <!-- omitido se vazio -->
    </header>
    <div class="blog-home__grid blog-home__grid--{1|2|3}">…cards…</div>
    <a class="blog-home__cta" href="/blog">… <i class="fa-solid fa-angle-right" aria-hidden="true"></i></a>
  </div>
</section>
```

Card: `blog-card.html.twig` com `heading: 'h3'` e `hide_date: true`. Sem `<time>`, sem selo "Destaque" e sem `data-blog-nav`. O único link para o artigo tem o título como texto; "Ler artigo →" segue `aria-hidden`.

## Disposição

| Largura | 1 card | 2 cards | 3 cards | Chamada |
|---------|--------|---------|---------|---------|
| < 768px | 1 coluna | 1 coluna | 1 coluna | abaixo dos cards, centralizada |
| 768–991px | linha horizontal | 2 colunas | 3 linhas horizontais | à direita do título |
| ≥ 992px | linha horizontal | 2 colunas | 3 colunas | à direita do título |

Linha horizontal: capa à esquerda (cerca de 40%) e texto à direita; sem capa, o texto ocupa a largura toda. Cabeçalho alinhado à esquerda.

## Visual

| Elemento | Especificação |
|----------|---------------|
| Seção | fundo `#EEF5FF` em largura total; Poppins; respiro vertical próximo de "Como funciona" |
| Título | Poppins 600, 30px/38px (26px no celular), espaçamento −0.3px, `#000` |
| Apoio | Poppins 300, 16px/24px, `#4E4E4E`, até 663px |
| Chamada | Poppins 400, 14px/20px, espaçamento 0.14px, `#002B5C`; hover `#001A3E`; sem sublinhado |
| Cards | estilo atual de `.blog-card` |

## Acessibilidade e desempenho

- Chamada e links com área de toque de pelo menos 44px; foco visível herdado de `.blog`.
- Textos longos quebram linha; sem rolagem horizontal a partir de 320px.
- `prefers-reduced-motion: reduce` desliga transições e deslocamentos.
- Capas em WebP pelo estilo `blog_card`, com `width`, `height` e `loading="lazy"`.
- Biblioteca `default/blog_home`: apenas CSS, sem dependências.
- Sem `h1`, JSON-LD, microdados ou metatags acrescentados.
