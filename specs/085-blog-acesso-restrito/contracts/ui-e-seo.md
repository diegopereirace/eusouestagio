# Contrato: interface e SEO

## Variáveis Twig

Montadas em PHP; os templates só exibem.

`blog_card`: `url`, `title`, `summary`, `image` (url, alt, 800, 500), `category` (label, url) ou `null`, `date` (iso, label), `reading_time`, `featured`.

`blog_post`: campos do card mais `subtitle`, `author`, `banner` (desktop, mobile, alt, is_default), `breadcrumb` (lista label/url), `body`, `tags`, `share` (url, whatsapp, linkedin), `related`.

`blog_listing`: `heading`, `term` (tipo, label) ou `null`, `total`, `categories` (label, url, active), `featured` ou `null`.

## Marcação

- Um `<h1>` por página; títulos de card em `<h2>` na listagem e `<h3>` nos relacionados.
- Card sem links aninhados. "Ler artigo →" é decorativo (`aria-hidden`, `tabindex="-1"`), pois repete o link do título.
- Banner: `<picture>` com `<source media="(min-width: 768px)">`; `<img loading="eager" fetchpriority="high">`.
- Demais imagens: `loading="lazy" decoding="async"`.
- Paginação: região `aria-live="polite"` persistente fora do trecho substituído; foco vai para o início da grade (`tabindex="-1"`).
- Compartilhamento: `https://wa.me/?text=` e `https://www.linkedin.com/sharing/share-offsite/?url=`, com `rel="noopener noreferrer"`.
- Embed: `<iframe class="embed-requires-consent" data-consent-category="functional" data-consent-src="…" title="…">`, hosts `www.youtube-nocookie.com` e `player.vimeo.com`.

## Movimento

| Alvo | Efeito |
|------|--------|
| Card | `translateY(-4px)` e sombra, 220ms ease |
| Capa | `scale(1.03)`, contêiner `overflow: hidden` |
| Pills e links | cor e fundo, 180ms ease |
| Seta | `translateX(3px)` |
| Grade após AJAX | fade-in até 250ms |

Sob `prefers-reduced-motion: reduce`: sem transformações, animações nem rolagem suave. Hover só em `(hover: hover)`.

## JSON-LD

Um `<script type="application/ld+json">` com `@graph`, codificado com `JSON_HEX_TAG`.

- Artigo — `BlogPosting`: `headline`, `description`, `image`, `datePublished`, `dateModified`, `author` (`Person` se houver autor de exibição, senão `Organization`), `publisher` (`/#organization`), `mainEntityOfPage`, `articleSection`, `keywords`, `inLanguage: pt-BR`. `BreadcrumbList` igual à trilha visível.
- `/blog` — `CollectionPage` cujo `mainEntity` é um `Blog` com `blogPost` dos artigos da página.
- Nunca emitido em respostas 403.
