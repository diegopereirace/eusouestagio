# Tasks: Estilos de imagem e cadastro de banners

- [x] T001 Criar artefatos SDD e registrar feature em `.specify/feature.json`
- [x] T002 `composer require drupal/focal_point` e atualizar PRD §4.2
- [x] T003 Hook `custom_configs_update_11115`: instalar crop/focal_point; criar styles hero/internas/quem_somos; migrar banner_internas para focal_point; flush
- [x] T004 Form display Focal Point + min_resolution/max_filesize/descrições + aviso de proporção em `custom_banners.module`
- [x] T005 Helper único de slides + Twig home/PE/PS/internas/quem somos + preload LCP
- [x] T006 CSS aspect-ratio alinhado (remover object-position hack) + rebuild dist
- [x] T007 `drush cex --deactivate-config-ignore` (só artefatos 079) / `drush cr`
- [x] T008 quickstart.md + explicação de cadastro e ajustes
- [x] T010 PE/PS mobile 16:10 → 4:3 (828×621): styles `banner_hero_mobile_4x3(_sm)`, hook `11117`, guide/teste/theme/CSS, quickstart e PDF (`gerar-pdf-orientacoes.py`)
- [x] T009 Code review: liberar desktop sem min_resolution; hook `11116`; srcset internas; preload LCP art-direction; destination same-host; testes unitários; quickstart overlay PE/PS
