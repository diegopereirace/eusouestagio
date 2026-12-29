# Briefing técnico: Banner claro na listagem do Blog

Insumo para o `/speckit-plan`. Os requisitos valem conforme `spec.md`.

## Referência visual

Opção 3, "Foto em luz natural". Prévia em `C:\Users\diego\AppData\Local\Cursor\AgentStores\cursor_agent_stores\a187956e-6862-452d-9469-77689a27a3df\files\visualizations\banners-claros-blog.html`.

| Elemento | Valor | Contraste sobre `#f5f7f8` |
|----------|-------|---------------------------|
| Fundo | `#f5f7f8` (`--hero-bg`) | — |
| Título | `#003060` | alto |
| Destaque | `#2f7d22` | 4,79:1 |
| Etiqueta | `#2c7420`, sublinhado de 2px `#5eb344` | 5,39:1 |
| Texto de apoio | `#24425f` (prévia) | alto |

Dissolução da prévia: `mask-image: linear-gradient(90deg, transparent 0, #000 38%)` no desktop e `180deg` até 30% no celular.

## Estado atual

- Nó `banners` com UUID `BlogProvisioner::uuid('listing-banner')`, criado em `BlogSeeder::seedListingBanner()` com `public://blog/banner-listagem-{desktop,mobile}.webp` e alt "Ilustração do Blog Eu Sou Estágio".
- Campos: `field_text_simple` (etiqueta), `field_titulo`, `field_text_simple_2` (destaque), `field_text_simple_long`, `field_imagem_desktop`, `field_imagem_mobile`.
- `default_preprocess_views_view__banners__block_blog()` em `themes/custom/default/default.theme` usa o preset `internas` (1800×500 e 828×460).
- Template `templates/views/views-view--banners--block-blog.html.twig`.
- `.blog-hero` em `src/css/components/blog.scss` é compartilhado com `.blog-hero--post` (`node--blog--full.html.twig`). A camada escura é `.blog-hero::after`.

## Implementação sugerida

- Adicionar um modificador (ex.: `.blog-hero--listing`) e restringir a ele todos os estilos novos.
- Manter `.blog-hero__title`, usado por `src/js/blog.js`.
- O corte 1800×500 é largo demais para meia tela. Avaliar um preset próprio em `_default_banner_slide_data()` e ajustar `sizes`. Não alterar o preset `internas`. Novos image styles exigem hook e `drush cex`.
- Foto: gerar uma imagem nova com IA, fotorrealista, com estudantes ou equipe em ambiente claro, rostos afastados da borda dissolvida e resolução suficiente para desktop e celular. Obter aprovação antes de publicar.
- Assets novos em `modules/custom/custom_configs/assets/blog/`, com nomes novos, e URI nova em `public://` para evitar derivados e cache antigos. Reapontar os campos do nó original.
- `custom_configs_update_N` idempotente, próximo número livre (11130 em 2026-12-29). Registrar que a troca já ocorreu para que a reexecução não desfaça edições. Não recriar o nó ausente.
- Atualizar `BlogSeeder` para que ambientes novos já nasçam com a foto nova.
- Revisar o foco laranja de `.blog` sobre o fundo claro.
- `npm run build`, `drush updb -y`, `drush cr`. Produção: `bash scripts/deploy-prod.sh`.

## Pontos de atenção

- Em 2026-12-29 a feature 086 estava em andamento, com alterações não commitadas em `custom_blog`, `custom_configs.install` (11129) e no tema. Preservar esse trabalho.
- A foto da prévia veio de `sites/default/files/banners/banner-internas/imagem/2026-04/authentic-book-club-scene.webp`.
