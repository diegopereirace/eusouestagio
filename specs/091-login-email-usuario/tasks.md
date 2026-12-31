# Tasks: Login por e-mail ou nome de usuário (091)

**Input**: [spec.md](spec.md), [plan.md](plan.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/ui.md](contracts/ui.md), [contracts/validacao.md](contracts/validacao.md), [contracts/implantacao.md](contracts/implantacao.md), [quickstart.md](quickstart.md)

**Pré-requisitos**: `plan.md` e `spec.md`. Em divergência, valem `plan.md`, `research.md` e os contratos.

**Convenções**: `[P]` indica tarefa paralelizável. Comandos `drush` rodam com `docker compose exec -T drupal vendor/bin/drush`. Classes PHP novas usam `declare(strict_types=1)`. PHPUnit não é o gate deste repositório; a cobertura obrigatória vem do script de verificação e do roteiro do quickstart.

**Nota de setup**: `.specify/scripts`, `.specify/templates` e `.specify/extensions.yml` estão ausentes neste repositório; `FEATURE_DIR` = `specs/091-login-email-usuario` (via `.specify/feature.json`); estrutura alinhada a `specs/089-fix-cadastro-obrigatorios/tasks.md`.

**Fora do alcance**: `core/` e `vendor/`; patch em `modules/contrib/mail_login/`; field storage, field instance, View, permissão ou display novos; devolver o campo Nome de usuário aos cadastros públicos; tornar o nome de usuário editável nos perfis; aceitar o nome na recuperação de senha; redesign do card de login; mudança do destino pós-login da 077; CAPTCHA, flood ou fluxo de definir senha; reescrever `users_field_data.name` ou `users_field_data.mail` de contas existentes; editar YAML de `config/sync/` à mão.

**Verificação**: `verify_091_login_email_usuario.php` (somente leitura), ajuste pontual do `verify_090_login_email.php` na asserção de `mail_login_email_only`, e o roteiro de `quickstart.md`. Testes TDD não foram pedidos na spec.

**Textos-alvo**: login — rótulo `E-mail ou nome de usuário`; texto de apoio visível `Informe o e-mail da conta. Quem souber o nome de usuário também pode usá-lo.`; placeholder no mesmo sentido, e-mail primeiro. Recuperação — rótulo, descrição e placeholder de e-mail, iguais à 090.

**Classes novas (nomes travados)**: `Drupal\custom_configs\LoginIdentifierResolver` em `modules/custom/custom_configs/src/LoginIdentifierResolver.php`; `Drupal\custom_configs\LoginIdentifierAuthDecorator` em `modules/custom/custom_configs/src/LoginIdentifierAuthDecorator.php`.

## Phase 1: Setup

**Objetivo**: confirmar o estado do ambiente, preservar trabalho alheio e guardar a referência anterior à mudança.

- [X] T001 Confirmar os artefatos SDD em `specs/091-login-email-usuario/` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/ui.md`, `contracts/validacao.md`, `contracts/implantacao.md`, `quickstart.md`, `checklists/requirements.md`) e a feature ativa `091-login-email-usuario` em `.specify/feature.json` e `.cursor/rules/specify-rules.mdc`
- [X] T002 Conferir no `git status` alterações pendentes em `modules/custom/custom_configs/`, `modules/custom/custom_panel/`, `PRD.md` e `config/sync/`, preservá-las e não misturar o diff de outras features
- [X] T003 Confirmar que o último hook em `modules/custom/custom_configs/custom_configs.install` é `custom_configs_update_11144` e que `custom_configs_update_11145` está livre
- [X] T004 [P] Confirmar `mail_login` 4.2.2 habilitado, `mail_login.settings` com `mail_login_enabled=1` e `mail_login_email_only=1` em `config/sync/mail_login.settings.yml`, e inventariar `lookupAccount()` em `modules/contrib/mail_login/src/AuthDecorator.php` e `mail_login_validate_authentication()` em `modules/contrib/mail_login/mail_login.module` (somente leitura; contrib intacto)
- [X] T005 [P] Inventariar em `modules/custom/custom_panel/custom_panel.module` o alter do login (`custom_panel_form_user_login_form_alter()`: título `E-mail`, placeholder de e-mail, descrição vazia, `#maxlength` herdado de 60) e o alter da recuperação (`custom_panel_form_user_pass_alter()`: rótulo `E-mail`)
- [X] T006 [P] Inventariar `_custom_configs_users_prepare_account_identity_fields()`, o presave de nome interno e a ausência de alter de login/recuperação em `modules/custom/custom_configs/modules/custom_configs_users/custom_configs_users.module`; confirmar que `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php` e `modules/custom/custom_configs/modules/custom_configs_users/src/Form/EmpresaRegistrationForm.php` geram `name` com `AccountIdentity::internalNameFromMail()` sem campo visível
- [X] T007 [P] Inventariar as asserções de `modules/custom/custom_configs/scripts/verify_090_login_email.php` (em especial `mail_login_email_only === 1`, cadastros sem `name` e `user.mail` sem `usuário: [user:name]`) e o estado de `modules/custom/custom_configs/custom_configs.services.yml` e `modules/custom/custom_configs/src/AccountIdentity.php`
- [X] T008 [P] Confirmar a base `http://localhost:8082`, `user.settings.verify_mail` ligado e guardar fora do repositório capturas de `/user/login` e `/user/password` em 360px e 1280px, conforme a preparação de `specs/091-login-email-usuario/quickstart.md`
- [X] T009 Preparar as contas do roteiro (visitante anônimo; conta existente com e-mail, nome de usuário diferente do e-mail e senha conhecidos; caixa do e-mail se a recuperação for conferida de ponta a ponta; colisão só se for preparada no local) conforme `specs/091-login-email-usuario/quickstart.md`

**Checkpoint**: inventário alinhado ao plano; nenhuma alteração de código nesta fase.

---

## Phase 2: Foundational

**Objetivo**: congelar o escopo negativo e entregar a resolução do identificador, o hook dual e os serviços que todas as histórias de login usam.

**Importante**: nenhuma história começa antes desta fase. O resolvedor é pré-requisito de US1 (e-mail sem distinguir maiúsculas), US2 (nome sem distinguir maiúsculas) e US3 (prioridade do e-mail).

- [X] T010 Congelar o escopo negativo: não editar `core/` nem `vendor/`; não patchar `modules/contrib/mail_login/`; não devolver Nome de usuário em `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php` nem em `modules/custom/custom_configs/modules/custom_configs_users/src/Form/EmpresaRegistrationForm.php`; não editar YAML de `config/sync/` à mão; não reescrever `name`/`mail` de contas; não alterar `_custom_panel_login_redirect` nem `LoginDestinationGuard` em `modules/custom/custom_panel/`
- [X] T011 [P] Confirmar que `modules/custom/custom_configs/src/AccountIdentity.php` (`internalNameFromMail()`, `visibleName()`), o aviso de e-mail em `modules/custom/custom_panel/src/Form/CandidatoEditForm.php` e `modules/custom/custom_panel/src/Form/EmpresaEditForm.php`, e o redirect de `/user/register` em `modules/custom/custom_configs/src/EventSubscriber/UserRegisterRedirectSubscriber.php` permanecem o contrato da 090
- [X] T012 Criar `modules/custom/custom_configs/src/LoginIdentifierResolver.php` (`Drupal\custom_configs\LoginIdentifierResolver`): `trim` do valor; procurar `mail` sem distinguir maiúsculas e, se houver exatamente uma conta, escolhê-la; se nenhum `mail` coincidir, procurar `name` sem distinguir maiúsculas; devolver a conta ou `NULL`; na colisão, o e-mail vence o nome; texto que parece e-mail, não é `mail` de ninguém e coincide com um `name` autentica essa conta; conta ativa sem e-mail válido ainda pode ser achada pelo nome. Não autenticar senha neste arquivo
- [X] T013 Criar `modules/custom/custom_configs/src/LoginIdentifierAuthDecorator.php` (`Drupal\custom_configs\LoginIdentifierAuthDecorator`) implementando `UserAuthInterface` e `UserAuthenticationInterface`: `lookupAccount()` usa o resolvedor; `authenticate()` e `authenticateAccount()` devolvem a checagem de senha ao serviço interno já decorado pelo `mail_login`; não reimplementar flood, CAPTCHA nem `lookupAccount()` do contrib
- [X] T014 Declarar `mail_login` e `drupal:user` em `modules/custom/custom_configs/custom_configs.info.yml` e registrar em `modules/custom/custom_configs/custom_configs.services.yml` o resolvedor (`custom_configs.login_identifier_resolver`) e o decorador de `user.auth` (`decorates: user.auth`, argumentos com o serviço interno, o resolvedor e dependências necessárias), envolvendo o `user.auth` já decorado pelo `mail_login`
- [X] T015 Em `modules/custom/custom_configs/modules/custom_configs_users/custom_configs_users.module`, adicionar `hook_form_user_login_form_alter()` com validador final que relê o valor original do POST (o contrib pode ter trocado `name` pelo nome canônico), resolve a conta pelo resolvedor, autentica a senha e grava `uid` e o identificador de flood depois de `mail_login_validate_authentication` e antes de `::validateFinal`; não depender da ordem dos `hook_form_alter` de `mail_login`, `custom_panel` e `custom_configs_users`
- [X] T016 Adicionar o hook idempotente `custom_configs_update_11145()` em `modules/custom/custom_configs/custom_configs.install`: gravar em `mail_login.settings` `mail_login_enabled=1`, `mail_login_email_only=0`, `mail_login_case_sensitive=0`, `mail_login_override_login_labels=1`, rótulos de login `mail_login_username_title='E-mail ou nome de usuário'` e `mail_login_username_description='Informe o e-mail da conta. Quem souber o nome de usuário também pode usá-lo.'`, recuperação `mail_login_password_reset_username_title='E-mail'` e descrição de recuperação já vigente; não desinstalar `mail_login`; não reescrever `user.mail` já alinhado; não devolver `change own username` ao moderador; não reescrever `name`/`mail`; reexecução = no-op seguro se o estado já estiver gravado
- [X] T017 Executar `drush updb -y`, `drush cex -y` (só para documentar `config/sync/mail_login.settings.yml` se o export mudar; não inventar YAML) e `drush cr`, e confirmar schema `11145` e `mail_login_email_only=0`
- [X] T018 [P] Confirmar que `modules/contrib/mail_login/src/AuthDecorator.php`, `modules/contrib/mail_login/mail_login.module` e `modules/contrib/mail_login/mail_login.services.yml` não entram no diff

**Checkpoint**: login dual gravado pelo hook; resolvedor e validador final ativos; cadastros da 090 intactos; pronto para US1.

---

## Phase 3: User Story 1 — Entrar com o e-mail (P1) 🎯 MVP

**Objetivo**: o Visitante abre a tela de login, informa o e-mail da conta e a senha, e entra. O e-mail continua o identificador preferencial. O campo informa que aceita e-mail ou nome de usuário, com o e-mail primeiro.

**Teste independente**: entrar com uma conta existente usando o e-mail e a senha válidos; conferir que o campo de identificação cita e-mail ou nome de usuário, com o e-mail primeiro; repetir com outra capitalização do e-mail.

**Depende de**: Phase 2 (resolvedor, validador final, hook `11145`).

- [X] T019 [US1] Em `custom_panel_form_user_login_form_alter()` de `modules/custom/custom_panel/custom_panel.module`, trocar o título do campo `name` para `E-mail ou nome de usuário`, gravar o texto de apoio visível `Informe o e-mail da conta. Quem souber o nome de usuário também pode usá-lo.`, o placeholder no mesmo sentido com o e-mail primeiro, e `#maxlength` 254; manter classes Bootstrap, library `default/login_card` e `_custom_panel_login_redirect`
- [X] T020 [US1] Em `custom_panel_form_user_login_form_alter()` de `modules/custom/custom_panel/custom_panel.module`, manter senha, botão, CAPTCHA e o rótulo `Esqueceu a senha?` de `custom_panel_menu_local_tasks_alter()` inalterados; não redesenhar o card
- [X] T021 [US1] Executar `drush cr` para recarregar `modules/custom/custom_panel/custom_panel.module`, `modules/custom/custom_configs/custom_configs.services.yml` e `modules/custom/custom_configs/modules/custom_configs_users/custom_configs_users.module`
- [X] T022 [US1] Validar `specs/091-login-email-usuario/quickstart.md` A e B e `specs/091-login-email-usuario/contracts/ui.md` / `specs/091-login-email-usuario/contracts/validacao.md` em 1280px e 360px: rótulo e texto de apoio com e-mail primeiro; card visual intacto; login com o e-mail e a senha abre a sessão no destino do papel da 077; o mesmo e-mail em outra capitalização também entra (SC-001, SC-006, SC-010)

**Checkpoint**: o e-mail continua autenticando, inclusive com outra capitalização; a tela já anuncia os dois identificadores.

---

## Phase 4: User Story 2 — Entrar com o nome de usuário (P1)

**Objetivo**: quem conhece o nome de usuário da conta entra informando esse nome e a senha. O público principal é admin ou moderador; estudante ou empresa que souber o nome também entra. A capitalização do nome não impede o acesso.

**Teste independente**: entrar com uma conta existente usando o nome de usuário e a senha corretos, quando esse nome não for o e-mail de outra conta.

**Depende de**: Phase 2 (resolvedor e validador final). Os textos da US1 já devem estar no card.

- [X] T023 [US2] Confirmar em `modules/custom/custom_configs/src/LoginIdentifierResolver.php` que, quando o valor não for o `mail` de nenhuma conta, a busca cai no `name` sem distinguir maiúsculas; senha errada e nome inexistente não autenticam; a mensagem da 090 de nome de usuário desativado deixa de aparecer
- [X] T024 [US2] Confirmar em `modules/custom/custom_configs/modules/custom_configs_users/custom_configs_users.module` que o validador final do login, após reler o POST, autentica pelo nome resolvido e recusa senha errada, sem regravar `uid` a partir do validador do contrib
- [X] T025 [US2] Validar `specs/091-login-email-usuario/quickstart.md` C e `specs/091-login-email-usuario/contracts/validacao.md`: nome + senha corretos abrem a sessão no mesmo destino do papel; nome em outra capitalização entra; senha errada e nome inexistente recusam (SC-002, SC-011)

**Checkpoint**: o nome de usuário autentica, inclusive com outra capitalização, quando não colide com o e-mail de outra conta.

---

## Phase 5: User Story 3 — Resolver conflito dando prioridade ao e-mail (P1)

**Objetivo**: se o texto digitado for o e-mail de uma conta e também o nome de usuário de outra, o login autentica a conta dona daquele e-mail.

**Teste independente**: preparar ou simular a colisão e tentar o login com o texto compartilhado e a senha de cada conta. Sem colisão no banco, o `verify_091` cobre a escolha em memória.

**Depende de**: Phase 2 (resolvedor). US1 e US2 já conferiram os caminhos sem colisão.

- [X] T026 [US3] Confirmar em `modules/custom/custom_configs/src/LoginIdentifierResolver.php` e no decorador `modules/custom/custom_configs/src/LoginIdentifierAuthDecorator.php` que um texto igual ao `mail` de A e ao `name` de B escolhe A, inclusive com capitalização diferente do e-mail gravado; a senha de B sozinha não abre B
- [X] T027 [US3] Confirmar que o validador final em `modules/custom/custom_configs/modules/custom_configs_users/custom_configs_users.module` relê o POST original e regrava `uid` da conta do e-mail depois de `mail_login_validate_authentication` em `modules/contrib/mail_login/mail_login.module` (somente leitura do contrib)
- [X] T028 [US3] Validar `specs/091-login-email-usuario/quickstart.md` D e `specs/091-login-email-usuario/contracts/validacao.md`: texto compartilhado + senha de A abre A; o mesmo texto + só a senha de B é recusado; texto que parece e-mail, não é `mail` de ninguém e é `name` de uma conta, com a senha correta, abre essa conta (SC-003)

**Checkpoint**: a prioridade do e-mail vale na colisão e no fallback quando o texto só coincide com um nome.

---

## Phase 6: User Story 4 — Cadastrar-se sem nome de usuário (P1)

**Objetivo**: o Visitante cria conta de estudante ou de empresa sem informar nome de usuário. O e-mail continua obrigatório e único. Depois do cadastro, o acesso preferencial continua sendo o e-mail. Os e-mails de conta continuam ensinando só o e-mail.

**Teste independente**: abrir os dois cadastros e concluir um cadastro de estudante sem campo de nome de usuário; em seguida entrar com o e-mail dessa conta.

**Depende de**: Phase 2 (congelar o escopo da 090). Pode avançar em paralelo com US5 depois da Phase 2; o login pelo e-mail da conta nova depende da US1.

- [X] T029 [US4] Confirmar que `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php` e `modules/custom/custom_configs/modules/custom_configs_users/src/Form/EmpresaRegistrationForm.php` continuam sem campo `name` visível, com e-mail obrigatório, válido e único, e com nome interno gerado por `AccountIdentity::internalNameFromMail()` em `modules/custom/custom_configs/src/AccountIdentity.php`
- [X] T030 [P] [US4] Confirmar que `modules/custom/custom_configs/modules/custom_configs_users/src/Controller/CandidatoDisponibilidadeController.php` continua verificando só o e-mail e que `modules/custom/custom_configs/src/EventSubscriber/UserRegisterRedirectSubscriber.php` continua enviando visitante anônimo de `/user/register` a `/cadastro/candidato`
- [X] T031 [US4] Em `_custom_configs_users_prepare_account_identity_fields()` de `modules/custom/custom_configs/modules/custom_configs_users/custom_configs_users.module`, manter o nome interno oculto na criação e, na edição administrativa em que o campo aparece, ajustar a ajuda para dizer que o acesso pode ser pelo e-mail ou por esse nome; manter o aviso de que o e-mail é o acesso; não reexpor o nome nos perfis de `modules/custom/custom_panel/src/Form/CandidatoEditForm.php` e `modules/custom/custom_panel/src/Form/EmpresaEditForm.php`
- [X] T032 [P] [US4] Confirmar que `user.mail` (cadastro, criação pelo admin, ativação) e `_custom_configs_users_account_mail_copy()` em `modules/custom/custom_configs/modules/custom_configs_users/custom_configs_users.module` continuam instruindo `e-mail: [user:mail]` e não passam a pedir o nome de usuário
- [X] T033 [US4] Executar `drush cr` se `modules/custom/custom_configs/modules/custom_configs_users/custom_configs_users.module` tiver sido alterado nesta história
- [X] T034 [US4] Validar `specs/091-login-email-usuario/quickstart.md` E e `specs/091-login-email-usuario/contracts/ui.md`: cadastros sem Nome de usuário; e-mail já usado recusado; conta nova entra pelo e-mail; e-mail de conta cita o e-mail e não pede o nome (SC-004, SC-005, SC-009)

**Checkpoint**: cadastros, disponibilidade, mails e contas novas permanecem no contrato da 090; o nome interno só muda a ajuda administrativa.

---

## Phase 7: User Story 5 — Recuperar a senha pelo e-mail (P2)

**Objetivo**: o Visitante pede a redefinição de senha informando o e-mail da conta. O nome de usuário não identifica a recuperação e o pedido com esse nome é recusado.

**Teste independente**: solicitar recuperação com o e-mail de uma conta existente e conferir o recebimento das instruções; repetir com o nome de usuário da mesma conta e conferir a recusa.

**Depende de**: Phase 2 (hook grava rótulos de recuperação `E-mail` mesmo com `email_only=0`). Independente de US2 e US3 no código da recuperação.

- [X] T035 [US5] Em `custom_panel_form_user_pass_alter()` de `modules/custom/custom_panel/custom_panel.module`, manter rótulo `E-mail`, descrição de que as instruções seguem para o e-mail da conta e placeholder de e-mail; o nome de usuário não aparece como identificador aceito
- [X] T036 [US5] Em `modules/custom/custom_configs/modules/custom_configs_users/custom_configs_users.module`, adicionar `hook_form_user_pass_alter()` com validação que recusa valor que não seja e-mail válido, com erro no campo; valor com formato de e-mail busca só o `mail`, sem distinguir maiúsculas; nunca carrega conta por `name`; não deixa o core em `core/modules/user/src/Form/UserPasswordForm.php` cair no `name` depois de um `mail` sem coincidência
- [X] T037 [US5] Confirmar que o hook `custom_configs_update_11145()` em `modules/custom/custom_configs/custom_configs.install` deixou `mail_login_password_reset_username_title` e `mail_login_password_reset_email_only_title` como `E-mail`, porque com `email_only=0` o contrib lê o par `password_reset_username_*`
- [X] T038 [US5] Executar `drush cr` para recarregar `modules/custom/custom_panel/custom_panel.module` e `modules/custom/custom_configs/modules/custom_configs_users/custom_configs_users.module`
- [X] T039 [US5] Validar `specs/091-login-email-usuario/quickstart.md` F e `specs/091-login-email-usuario/contracts/validacao.md`: a tela pede e-mail; pedido com e-mail de conta ativa envia instruções; pedido com o nome de usuário é recusado no campo e as instruções não seguem por esse nome; e-mail inexistente permanece a mensagem genérica de privacidade do core (SC-007, SC-008)

**Checkpoint**: a recuperação continua só pelo e-mail; o nome de usuário é recusado de forma explícita.

---

## Phase 8: Acabamento, PRD e deploy

**Objetivo**: script de verificação, ajuste do `verify_090`, atualização cirúrgica do PRD, regressão da 090 e receita de produção.

- [X] T040 Criar `modules/custom/custom_configs/scripts/verify_091_login_email_usuario.php` somente leitura, no molde de `modules/custom/custom_configs/scripts/verify_090_login_email.php`, falhando nos critérios de `specs/091-login-email-usuario/contracts/implantacao.md`: `mail_login` presente e `mail_login_enabled=1`; `mail_login_email_only=0`; `mail_login_case_sensitive=0`; `buildForm` do login com rótulo e texto de apoio e-mail ou nome de usuário, e-mail primeiro; `#maxlength` do login ≥ 254; `buildForm` da recuperação pedindo e-mail; cadastros públicos sem Nome de usuário; `user.mail` de cadastro, admin ou ativação sem `usuário: [user:name]`; resolvedor, diante de e-mail e nome iguais em contas distintas, escolhe a conta do e-mail. O script não cria usuário, não autentica sessão e não dispara e-mail de recuperação; a colisão pode ser simulada em memória
- [X] T041 Ajustar em `modules/custom/custom_configs/scripts/verify_090_login_email.php` **somente** a asserção `mail_login_email_only === 1` para o estado dual (`=== 0`); cadastros sem nome de usuário, textos de e-mail, permissão do moderador e views da 090 continuam cobertos
- [X] T042 Executar `drush php:script modules/custom/custom_configs/scripts/verify_091_login_email_usuario.php` e `drush php:script modules/custom/custom_configs/scripts/verify_090_login_email.php` e esperar `OK` nos dois
- [X] T043 Validar `specs/091-login-email-usuario/quickstart.md` G: aviso de que o e-mail é o acesso nos perfis; troca válida de e-mail faz o próximo login usar o e-mail novo e o nome antigo ainda entra; `/user/register` anônimo continua indo a `/cadastro/candidato`
- [X] T044 Atualizar `PRD.md` de forma cirúrgica: UC-03 (login em `/user/login` por e-mail ou nome de usuário, prioridade ao e-mail, feature **091**); dependência `drupal/mail_login` em §4.2 (login dual, recuperação só por e-mail); rota `/user/login` em §10. Cadastros sem nome de usuário e destino da 077 permanecem
- [X] T045 Revisar o diff de `modules/custom/`, `PRD.md` e `config/sync/mail_login.settings.yml`, confirmando que `core/`, `vendor/` e `modules/contrib/mail_login/` ficaram intactos, que não há field novo, que o hook é `custom_configs_update_11145` em `modules/custom/custom_configs/custom_configs.install` e que o YAML não foi editado à mão
- [X] T046 Registrar os resultados da validação local em `specs/091-login-email-usuario/quickstart.md` e confirmar que `specs/091-login-email-usuario/contracts/implantacao.md` cita `bash scripts/deploy-prod.sh`, `php vendor/bin/drush.php php:script modules/custom/custom_configs/scripts/verify_091_login_email_usuario.php` e o hook `11145`
- [X] T047 Documentar em `specs/091-login-email-usuario/quickstart.md` que a publicação em produção é do operador, sem passo no admin, porque `config_ignore=*` torna o `cim` no-op e o login dual entra pelo `custom_configs_update_11145()` via `drush updb` da esteira; a conta ativa sem e-mail continua podendo entrar pelo nome de usuário

---

## Dependências e ordem de execução

### Fases

- **Setup (Phase 1)**: sem dependências.
- **Foundational (Phase 2)**: depende do Setup e bloqueia todas as histórias. T12–T16 são o núcleo compartilhado do login.
- **US1 (Phase 3)**: depende da Phase 2. MVP do identificador preferencial e dos textos do card.
- **US2 (Phase 4)**: depende da Phase 2 e dos textos da US1 no card.
- **US3 (Phase 5)**: depende da Phase 2; a conferência de colisão fecha depois de US1 e US2.
- **US4 (Phase 6)**: depende da Phase 2. Independente de US5. O login da conta recém-criada depende da US1.
- **US5 (Phase 7)**: depende da Phase 2 (rótulos de recuperação no hook). Pode avançar em paralelo com US1–US4.
- **Acabamento (Phase 8)**: depende de todas as histórias. T041 precisa do hook dual da Phase 2. T040 precisa do resolvedor, dos textos e da recuperação.

```text
Setup → Foundational ─┬→ US1 → US2 → US3 ─┐
                      ├→ US4 ─────────────┼→ Acabamento
                      └→ US5 ─────────────┘
```

US1, US2 e US3 compartilham o resolvedor da Phase 2 e devem ir nessa ordem na validação. US4 e US5 podem avançar depois da Phase 2, em paralelo com o trio de login se o mesmo `custom_configs_users.module` não estiver em edição.

### Dentro de cada história

Implementação antes do `drush cr`, e este antes da validação no navegador. Tarefas no mesmo arquivo são sequenciais. T013 depende de T012. T014 depende de T012 e T013. T015 depende de T012. T016 pode começar depois de T003, mas T017 depende de T016. T019 depende de T017 (config dual) para o card não ser sobrescrito pelo painel antigo. T024 depende de T015. T027 depende de T015 e T026. T036 depende de T016. T042 depende de T040 e T041.

## Oportunidades de paralelismo

- **Setup**: T004, T005, T006, T007 e T008.
- **Foundational**: T011 e T018 são conferências somente leitura; T012 (classe nova) pode começar junto do inventário depois de T010.
- **US1**: T019 e T020 são o mesmo arquivo; o paralelismo real está na validação visual depois do `drush cr`.
- **US4**: T030 e T032 são conferências em arquivos que a história não deve reabrir.
- **US4 e US5**: depois da Phase 2, T029–T032 (preservação 090) e T035–T036 (recuperação) tocam superfícies diferentes; T031 e T036 compartilham `custom_configs_users.module` e, nesse arquivo, vão em sequência.
- **US5 e US1**: T035 (recuperação no painel) e T019 (login no painel) compartilham `custom_panel.module` e devem ir em sequência nesse arquivo.
- **Acabamento**: T040 e T041 em scripts diferentes; T044 em `PRD.md` em paralelo com T042.

### Exemplos

```text
Setup:        T004 mail_login     | T005 painel          | T006 users module
Foundational: T012 resolvedor     | T018 contrib intacto
US1 + US5:    T019 textos login   | (mesmo custom_panel.module; sequencial com T035)
US4:          T030 disponibilidade| T032 user.mail
US4 + US5:    T031 ajuda admin    | T036 recusa do nome  (mesmo .module; sequencial)
Polish:       T040 verify_091     | T041 verify_090      | T044 PRD.md
```

## Estratégia de implementação

### MVP primeiro

1. Concluir Setup e Foundational (resolvedor, decorador, validador final, hook `11145`).
2. Concluir US1: `/user/login` continua autenticando pelo e-mail e o campo já cita e-mail ou nome de usuário, com o e-mail primeiro.
3. Parar e validar a tela e o login por e-mail em desktop e celular (`quickstart.md` A e B).

O incremento seguinte imediato é US2 + US3, para o nome autenticar sem maiúsculas e o e-mail vencer a colisão. Sem o resolvedor da Phase 2, US1 com capitalização diferente e US2 no PostgreSQL ainda falham.

### Entrega incremental

1. US2: login pelo nome de usuário, inclusive com outra capitalização.
2. US3: prioridade do e-mail na colisão.
3. US4: cadastros, mails e ajuda administrativa; contas novas entram pelo e-mail.
4. US5: recuperação só pelo e-mail, com recusa explícita do nome.
5. Acabamento: `verify_091`, ajuste do `verify_090`, PRD, regressão e receita de produção.

O MVP publicável do pedido do cliente são as histórias P1 (US1–US4). A US5 fecha a recuperação, que a clarificação manteve só pelo e-mail. A publicação em produção ocorre depois de T047, executada pelo operador com `bash scripts/deploy-prod.sh`.
