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
- Navegação por fragmentos: links `a[data-blog-nav]` e `.blog-pager a` dentro de `.blog-listing`; só `.blog-listing__content` é substituído. Resposta em `<div data-blog-fragment data-blog-title>`. Nas páginas de termo, `.blog-hero__title` é `<p>`.
- Compartilhamento: `https://wa.me/?text=` e `https://www.linkedin.com/sharing/share-offsite/?url=`, com `rel="noopener noreferrer"`.
- Embed: `<iframe class="embed-requires-consent" data-consent-category="functional" data-consent-src="…" title="…">`, hosts `www.youtube-nocookie.com` e `player.vimeo.com`.

## Movimento

| Alvo | Efeito |
|------|--------|
| Card | `translateY(-4px)` e sombra, 220ms ease |
| Capa | `scale(1.03)`, contêiner `overflow: hidden` |
| Pills e links | cor e fundo, 180ms ease |
| Seta | `translateX(3px)` |
| Espera do fragmento | opacidade .5 após 100ms |
| Cards após a troca | fade e `translateY(8px)` em 220ms, escalonamento de 20ms, total até 320ms |

Sob `prefers-reduced-motion: reduce`: sem transformações, animações nem rolagem suave. Hover só em `(hover: hover)`.

## Metatags de pré-visualização

Completadas por `BlogShareMetadata` em `hook_metatags_attachments_alter`, sobre os valores já resolvidos pelo Metatag, nas rotas do artigo, de `/blog` e dos termos. Cada tag aparece uma vez, salvo `article:tag`.

- Todas: `description`, `og:site_name`, `og:locale`, `og:type`, `og:url`, `og:title`, `og:description`, `og:image`, `og:image:secure_url` (só em HTTPS), `og:image:type`, `og:image:width`, `og:image:height`, `og:image:alt`, `twitter:card` (`summary_large_image`), `twitter:title`, `twitter:description`, `twitter:image`, `twitter:image:alt`.
- Artigo: `author`, `og:updated_time`, `article:published_time`, `article:modified_time` (ISO 8601), `article:author`, `article:section` e uma `article:tag` por tag publicada. O autor é o de exibição ou "Equipe Eu Sou Estágio".
- `title` ou `description` personalizados no artigo passam para `og:*` e `twitter:*` quando estes não foram personalizados.
- `og:image` personalizada descarta largura e altura herdadas. Sem capa, vale `og-share.png`; sem resumo, o subtítulo ou 160 caracteres do corpo.
- Fora: `twitter:site`, `twitter:creator`, `fb:app_id` e `article:publisher`, que dependem de contas externas.
- Nunca emitidas em respostas 403.

## JSON-LD

Um `<script type="application/ld+json">` com `@graph`, codificado com `JSON_HEX_TAG`.

- Artigo — `BlogPosting`: `headline`, `description`, `image`, `datePublished`, `dateModified`, `author` (`Person` se houver autor de exibição, senão `Organization`), `publisher` (`/#organization`), `mainEntityOfPage`, `articleSection`, `keywords`, `inLanguage: pt-BR`. `BreadcrumbList` igual à trilha visível.
- `/blog` — `CollectionPage` cujo `mainEntity` é um `Blog` com `blogPost` dos artigos da página.
- Nunca emitido em respostas 403.
