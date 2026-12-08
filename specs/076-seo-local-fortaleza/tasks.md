# Tasks: SEO local Fortaleza / PageSpeed

**Input**: `specs/076-seo-local-fortaleza/`  
**Hook**: `custom_configs_update_11112`

## Phase 1: Spec / setup

- [X] T001 Criar artefatos SDD (`spec.md`, `plan.md`, `tasks.md`, `quickstart.md`)
- [X] T002 Atualizar `.specify/feature.json`, `specify-rules.mdc` e PRD §6.5

## Phase 2: Indexação + Metatag

- [X] T003 Remover `noindex` em `default.theme`
- [X] T004 Implementar `_custom_configs_ensure_seo_metatags()` + `custom_configs_update_11112`

## Phase 3: On-page + JSON-LD

- [X] T005 H1/copy home e `/vagas`; pill Fortaleza; endereço no rodapé
- [X] T006 JSON-LD Organization/WebSite na home (`custom_configs`)

## Phase 4: Sync + verify

- [X] T007 `drush updb` + espelho sync (bypass ignore) + `drush cr`; HTML validado (sem noindex; title/OG/JSON-LD; H1; pill Fortaleza; endereço)
