# Feature Specification: CTA banner e ordem de blocos em /estudantes

**Feature Directory**: `specs/068-estudantes-cta-filtro-ordem`  
**Created**: 2026-11-29  
**Status**: Active  
**Input do usuário**: O botão “Encontrar minha vaga” deve ir ao filtro de vagas (`#vagas-hero-search`); o bloco “Vagas de Destaque” deve ficar imediatamente abaixo desse filtro.

## Escopo

### Inclui

- Retarget do CTA primário do banner Para Estudantes: fragment `main-content` → `vagas-hero-search` (`/estudantes#vagas-hero-search`).
- Reordenação em `content_full`: Vagas de Destaque (`block_3`) weight 0; oportunidades 1; benefícios 2; jornada 3; CTA 4.
- `hook_update_11100` idempotente + `drush cex` dos placements.
- Atualização cirúrgica do PRD §3.6 (ordem + âncora).

### Fora

- Redesign CSS/Twig do hero search ou cards de vagas.
- CTA secundário “Criar meu perfil”.
- Passos manuais no admin de produção.

## User Stories

### US1 — CTA ancora no filtro (P1)

**Given** a landing `/estudantes` com o banner seedado, **When** o visitante clica em “Encontrar minha vaga”, **Then** a URL é `/estudantes#vagas-hero-search` e o scroll leva à seção do filtro (não ao rodapé/`#main-content`).

### US2 — Vagas de Destaque logo abaixo do filtro (P1)

**Given** a composição pública de `/estudantes`, **When** a página renderiza, **Then** a ordem é: banner → Hero Search → Vagas de Destaque → Oportunidades → Benefícios → Jornada → CTA final.

### US3 — Deploy sem admin manual (P1)

**Given** config + hook versionados, **When** destino roda `cim` → `updb` → `cim` → `cr`, **Then** weights e âncora do seed conhecido ficam alinhados sem passos manuais.

## Requirements

- **FR-001**: Seed/helper de copy do banner Estudantes usa fragment `vagas-hero-search` no `field_link` primário.
- **FR-002**: `custom_configs_update_11100` atualiza CTA quando URI/fragment são o seed conhecido (`/estudantes` ou `/para-estudantes` + `main-content`/vazio); preserva título e links editoriais divergentes.
- **FR-003**: Ensures de placement forçam weights: `block_3`=0, oportunidades=1, benefícios=2, jornada=3; CTA permanece 4; pages dual `/para-estudantes` + `/estudantes`.
- **FR-004**: Deploy destino documentado no quickstart.
