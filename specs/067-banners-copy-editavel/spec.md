# Feature Specification: Banners copy/CTAs editáveis

**Feature Directory**: `specs/067-banners-copy-editavel`  
**Created**: 2026-11-29  
**Status**: Active  
**Input do usuário**: Tornar gerenciáveis no conteúdo Banner as informações do banner de Sobre Nós (tag, título, lead, botões) e, após auditoria, os CTAs/H1 a11y de Para Empresas e Para Estudantes. Facilitar deploy.

## Escopo

### Inclui

- Novos fields no CT `banners` (reuso de storages `node` + storages novos `field_text_simple_2`, `field_link`, `field_link_2` em `node`).
- Twig/preprocess Quem Somos lendo copy/CTAs do node.
- Twig/preprocess PE e Estudantes lendo H1 a11y + 2 CTAs do **primeiro** slide (menor `field_peso`).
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

### US2 — Editor altera CTAs de PE e Estudantes (P1)

**Given** o primeiro banner de cada local, **When** o editor altera H1 a11y ou links dos botões, **Then** o overlay em `/para-sua-empresa` e `/estudantes` usa esses valores.

### US3 — Deploy sem passos manuais (P1)

**Given** config + hook versionados, **When** destino roda `cim` → `updb` → `cim` → `cr`, **Then** fields existem e seeds preenchem apenas campos vazios.

## Requirements

- **FR-001**: Fields no bundle `banners`: `field_text_simple` (Tag), `field_titulo` (Título/H1), `field_text_simple_2` (destaque), `field_text_simple_long` (Lead), `field_link`, `field_link_2`.
- **FR-002**: QS Twig sem strings `|t` de marketing; omit CTA se link vazio.
- **FR-003**: PE/Estudantes leem copy do 1º row da View; slides seguintes podem deixar copy vazia.
- **FR-004**: Seed UUIDs: QS `e9f0a1b2-…`, PE 1º `a1b2c3d4-…`, Estudantes `c3d4e5f6-…`.
- **FR-005**: Deploy destino documentado; zero admin manual em produção.
