# Implementation Plan: CTA banner e ordem de blocos em /estudantes

**Feature**: `068-estudantes-cta-filtro-ordem`

## Approach

1. Alterar fragment seed em `_custom_configs_seed_banner_copy_fields` / `_custom_configs_seed_banners_copy_para_estudantes` para `vagas-hero-search`.
2. Atualizar ensures de weight: `block_3`→0, oportunidades→1, benefícios→2, jornada→3; pages dual path.
3. `custom_configs_update_11100`: retarget CTA seed + chamar ensures.
4. `drush updb` → `drush cex` → versionar `block.block.*`; atualizar PRD §3.6.

## Destino

`git pull` → `drush cim -y` → `drush updb -y` → `drush cim -y` → `drush cr`
