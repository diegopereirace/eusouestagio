# Implementation Plan: Banners copy/CTAs editáveis

**Feature**: `067-banners-copy-editavel`

## Approach

1. Ensure/create field storages on `node` (`field_text_simple_2`, `field_link`, `field_link_2`) + instances on `banners` + form display.
2. Extend preprocess QS → `banner_copy`; PE/Estudantes → `banner_heading` do 1º slide e `ctas` em cada item de `banner_slides`.
3. Update three Twig templates to consume variables (omit empty).
4. `custom_configs_update_11097`: ensure structure + fill-if-empty seeds.
5. `drush cex` → commit config/sync; update PRD §3.6; quickstart/contract.

## Destino

`git pull` → `drush cim -y` → `drush updb -y` → `drush cim -y` → `drush cr`
