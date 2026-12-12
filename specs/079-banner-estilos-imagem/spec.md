# Feature Specification: Estilos de imagem e cadastro de banners

**Feature Branch**: `079-banner-estilos-imagem`  
**Created**: 2026-12-12  
**Status**: Implemented  
**Input**: Facilitar o cadastro das imagens dos banners com melhores práticas Drupal (Focal Point, image styles, responsivo), para que as artes, se seguidas as orientações, nunca sejam cortadas.

## Diagnóstico

- O corte no carrossel da home vem do CSS (`aspect-ratio: 1280/487` + `object-fit: cover` + `object-position: left 35%`) quando a arte é 16:9.
- Image styles `banner_carousel` / `banner_carousel_mobile` só fazem scale (sem proporção fixa).
- PE/PS servem arquivo original (sem WebP, sem resize).
- Campos de imagem sem descrição, resolução mínima ou limite de tamanho.

## Escopo

### Inclui

- Locais: Home, Para Empresas, Para Estudantes, Internas, Quem Somos.
- Módulo `focal_point` (+ `crop`); novos image styles com proporção fixa + WebP; srcset 1x/2x.
- Widget Focal Point no formulário de Banner; validações e guia nos campos.
- CSS alinhado à proporção dos styles; helper Twig/preprocess único.
- Guia curto de cadastro para editores.

### Fora

- Reescrita de artes editoriais existentes (design deve entregar 1920×730).
- Remoção imediata de `banner_carousel` / `banner_carousel_mobile` (aposentar após migração).
- Mudança de conteúdo/CTAs (spec 078).

## Requisitos

- **FR-001**: Proporções canônicas — Home desktop 1920×730, mobile 828×1104 (3:4); PE/PS desktop 1920×730, mobile 828×621 (4:3; era 16:10/828×518 até o hook `11117`, ampliado para os CTAs em overlay cobrirem menos a arte); Internas 1800×500 / 828×460; Quem Somos scale + WebP sem crop.
- **FR-002**: Image styles usam Focal Point Scale and Crop (exceto Quem Somos) + conversão WebP.
- **FR-003**: `<picture>` com srcset desktop (1280w/1920w) e mobile (480w/828w) e `width`/`height` do style.
- **FR-004**: Caixa CSS com a mesma proporção do style; sem hack `object-position: left 35%`.
- **FR-005**: Formulário Banner com widget Focal Point, `max_filesize` 2 MB, extensões sem GIF, descrição-guia; `min_resolution` de campo só no mobile (828×460). Desktop sem mínimo bloqueante (Quem Somos ~1200 px); tamanho por local = aviso não bloqueante.
- **FR-006**: Aviso não bloqueante se a proporção divergir >3% do esperado para o local.
- **FR-007**: Deploy via `hook_update_N` idempotente (11115+; `11117` = PE/PS mobile 4:3, styles `banner_hero_mobile_4x3`/`_sm`; os styles 16:10 nunca foram deployados e foram removidos) + `drush cex`; produção com `scripts/deploy-prod.sh`.
- **FR-008**: Documentação de cadastro em `quickstart.md` e explicação dos ajustes.

## Critérios de sucesso

- Arte na proporção correta: zero corte em 360/768/1024/1280/1440/1920 px.
- Arte fora da proporção: crop previsível ao redor do ponto focal.
- Editor vê guia e preview no admin.
- CLS estável (width/height + aspect-ratio); imagens em WebP.

## Deploy

`updb` → `cim` → `updb` → `cim` → `cr` (`scripts/deploy-prod.sh`). Feature em prod = hook (config_ignore=`*`).
