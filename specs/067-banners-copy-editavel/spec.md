# Feature Specification: Banners copy/CTAs editáveis

**Feature Directory**: `specs/067-banners-copy-editavel`  
**Created**: 2026-11-29  
**Status**: Active  
**Input do usuário**: Tornar gerenciáveis no conteúdo Banner as informações do banner de Sobre Nós (tag, título, lead, botões) e, após auditoria, os CTAs/H1 a11y de Para Empresas e Para Estudantes. Facilitar deploy.

## Escopo

### Inclui

- Novos fields no CT `banners` (reuso de storages `node` + storages novos `field_text_simple_2`, `field_link`, `field_link_2` em `node`).
- Twig/preprocess Quem Somos lendo copy/CTAs do node.
- Twig/preprocess PE e Estudantes: H1 a11y do **primeiro** slide (menor `field_peso`); botões lidos do **próprio node** de cada slide.
- Seed fill-if-empty via `custom_configs_update_11097` nos UUIDs canônicos.
- `drush cex` + deploy `cim` → `updb` → `cim` → `cr`.
- Atualização cirúrgica do PRD §3.6.

### Fora

- Home e banners internas/cadastro (arte-only).
- Hero estático de `/cadastro/candidato`.
- Redesign Figma / troca de bytes de imagem (política 057).

## User Stories

### US1 — Editor altera copy do banner Quem Somos (P1)

**Given** o node Banner com local Quem Somos, **When** o editor altera tag/título/lead/botões e salva, **Then** `/sobre-nos` reflete os valores sem deploy de código.

### US2 — Editor altera os botões de cada banner do carrossel (P1)

**Given** um node Banner de Para Empresas ou Para Estudantes, **When** o editor altera os links dos botões e salva, **Then** somente o slide daquele node em `/para-sua-empresa` ou `/estudantes` usa esses valores. Os demais slides mantêm os botões do próprio node. Slide sem link omite o botão. O H1 a11y da página continua no primeiro slide.

### US3 — Deploy sem passos manuais (P1)

**Given** config + hook versionados, **When** destino roda `cim` → `updb` → `cim` → `cr`, **Then** fields existem e seeds preenchem apenas campos vazios.

## Requirements

- **FR-001**: Fields no bundle `banners`: `field_text_simple` (Tag), `field_titulo` (Título/H1), `field_text_simple_2` (destaque), `field_text_simple_long` (Lead), `field_link`, `field_link_2`.
- **FR-002**: QS Twig sem strings `|t` de marketing; omit CTA se link vazio.
- **FR-003**: Cada slide do carrossel PE/Estudantes lê `field_link` e `field_link_2` do próprio node. Link vazio omite o botão. O H1 a11y da página permanece no 1º slide (menor `field_peso`).
- **FR-004**: Seed UUIDs: QS `e9f0a1b2-…`, PE 1º `a1b2c3d4-…`, Estudantes `c3d4e5f6-…`.
- **FR-005**: Deploy destino documentado; zero admin manual em produção.
