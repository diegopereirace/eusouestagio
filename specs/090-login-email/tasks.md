# Tasks: Acesso identificado pelo e-mail (090)

**Input**: spec.md, plan.md, research.md, data-model.md, contracts, quickstart.md

## Phase 1: Setup

- [ ] T001 Confirmar artefatos SDD e feature ativa `090-login-email`
- [ ] T002 Confirmar último hook `11142` e `11143` livre

## Phase 2: Foundational

- [ ] T003 Adicionar `drupal/mail_login` ^4.2 e habilitar login só por e-mail
- [ ] T004 Hook `custom_configs_update_11143` idempotente
- [ ] T005 Helper de nome interno e de nome visível

## Phase 3: User Story 1 e 2 — login e recuperação

- [ ] T006 [US1] Rótulos do login e da recuperação

## Phase 4: User Story 3 — cadastros

- [ ] T007 [US3] Remover Nome de usuário dos cadastros, JS e disponibilidade

## Phase 5: User Story 4 — perfil e admin

- [ ] T008 [US4] Aviso e unicidade do e-mail no perfil; register e admin

## Phase 6: User Story 5 — textos e fallbacks

- [ ] T009 [US5] Fallbacks de nome, `user.mail` e permissão do moderador

## Phase 7: Polish

- [ ] T010 Scripts, testes, PRD, `drush cex`/`updb`/`cr` e verificação no navegador
