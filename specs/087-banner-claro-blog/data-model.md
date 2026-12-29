# Data Model: Banner claro na listagem do Blog (087)

Nenhum campo, tipo de conteúdo, View, placement ou permissão é criado ou alterado.

## Banner da listagem (nó `banners`)

Identidade do banner original: UUID `BlogProvisioner::uuid('listing-banner')` (`040cd6fc-78c5-4de0-a483-d0ac9c2e1cd4`).

| Campo | Papel | Na substituição |
|-------|-------|-----------------|
| `field_imagem_desktop` | Foto a partir de 768px; o `alt` é o usado na página | Novo `target_id` e novo `alt` |
| `field_imagem_mobile` | Foto abaixo de 768px | Novo `target_id` e novo `alt` |
| `field_text_simple` | Etiqueta | Preservado |
| `field_titulo` | Título | Preservado |
| `field_text_simple_2` | Destaque | Preservado |
| `field_text_simple_long` | Texto de apoio | Preservado |
| `field_link`, `field_link_2` | Botões | Preservados |
| `status`, `field_peso`, `field_local_exibicao`, `title` | Publicação e seleção | Preservados |

`alt` proposto: "Jovens estagiários trabalhando com um profissional experiente em um escritório claro". Ajustar à cena aprovada.

## Arquivos

| Asset em `modules/custom/custom_configs/assets/blog/` | Destino | Dimensões |
|---|---|---|
| `banner-listagem-claro-desktop.webp` | `public://blog/banner-listagem-claro-desktop.webp` | 1280×720 |
| `banner-listagem-claro-mobile.webp` | `public://blog/banner-listagem-claro-mobile.webp` | 828×460 |

- WebP, até 2 MB (limite do campo); alvo de até 200 KB no desktop e 100 KB no celular.
- Sem texto embutido e sem dissolução aplicada ao arquivo.
- Rostos principais no desktop: entre 40% e 85% da largura e entre 25% e 55% da altura.
- Rostos principais no celular: entre 15% e 85% da largura e entre 35% e 65% da altura.
- Arquivos permanentes, com uso registrado por `_custom_configs_seed_file_from_module_asset()`.

## Image styles

| ID | Efeito | Conversão | Situação |
|----|--------|-----------|----------|
| `blog_listing_banner_desktop` | `focal_point_scale_and_crop` 1280×720 | `image_convert` webp | Novo |
| `blog_listing_banner_desktop_md` | `focal_point_scale_and_crop` 768×432 | `image_convert` webp | Novo |
| `banner_internas_mobile` | 828×460 | webp | Existente, reutilizado |
| `banner_internas_mobile_sm` | 480×267 | webp | Existente, reutilizado |

Os styles novos seguem o padrão de `BlogProvisioner::ensureImageStyles()` (UUID estável, criados só se ausentes).

## Marca de substituição

| Chave (State API) | Valor |
|---|---|
| `custom_blog.listing_banner_087_applied` | Timestamp da conclusão |

```text
pendente ──troca concluída──────────────▶ concluída
pendente ──nó criado pelo seed novo─────▶ concluída
pendente ──nó ausente ou fora do Blog───▶ concluída (sem alteração)
pendente ──falha ao gravar arquivo──────▶ pendente (exceção)
concluída ──qualquer reexecução─────────▶ concluída (sem alteração)
```

Regras em [contracts/implantacao.md](contracts/implantacao.md).

## Guia de imagens (`BannerImageGuide`)

| Local | Desktop | Celular |
|-------|---------|---------|
| `blog` | 1280×720 | 828×460 |
| `internas` e demais | Sem mudança | Sem mudança |
