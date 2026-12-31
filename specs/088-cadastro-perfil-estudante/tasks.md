# Tasks: Cadastro e perfil do estudante (088)

**Input**: [spec.md](spec.md), [plan.md](plan.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/ui.md](contracts/ui.md), [contracts/navegacao.md](contracts/navegacao.md), [contracts/implantacao.md](contracts/implantacao.md), [quickstart.md](quickstart.md)

**Pré-requisitos**: `plan.md` e `spec.md`. O `briefing.md` é anterior ao plano; em caso de divergência, valem `plan.md`, `research.md` e os contratos.

**Convenções**: `[P]` indica tarefa paralelizável. Comandos `drush` rodam com `docker compose exec -T drupal vendor/bin/drush`. Classes PHP novas usam `declare(strict_types=1)`. PHPUnit só entra se o binário existir; a cobertura obrigatória vem do script de verificação e do roteiro do quickstart.

**Nota de setup**: `.specify/scripts`, `.specify/templates` e `.specify/extensions.yml` estão ausentes neste repositório; `FEATURE_DIR` = `specs/088-cadastro-perfil-estudante` (via `.specify/feature.json`); estrutura alinhada a `specs/087-banner-claro-blog/tasks.md`.

**Fora do alcance**: cadastro e perfil de empresa; field storage, field instance, display e YAML de `field_rg`; `core/` e `vendor/`; exclusão histórica dos seis campos retirados; redesign visual; regras de candidatura, vagas e login de empresa/moderador; `candidato-perfil.html.twig`, `CandidatoPerfilController`, `EstudanteCadastro` e `custom-panel-moderador-estudante.html.twig`.

**Verificação**: `verify_088_cadastro_perfil_estudante.php` (somente leitura) e o roteiro de `quickstart.md`. Testes TDD não foram pedidos na spec.

**Campos retirados** (machine names): `field_sexo`, `field_identidade_genero`, `field_estado_civil`, `field_quantidade_filhos`, `field_nacionalidade`, `field_estado_natal`.

## Phase 1: Setup

**Objetivo**: confirmar o estado do ambiente, preservar trabalho alheio e guardar a referência anterior à mudança.

- [ ] T001 Confirmar os artefatos SDD em `specs/088-cadastro-perfil-estudante/` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/ui.md`, `contracts/navegacao.md`, `contracts/implantacao.md`, `quickstart.md`, `checklists/requirements.md`) e a feature ativa `088-cadastro-perfil-estudante` em `.specify/feature.json` e `.cursor/rules/specify-rules.mdc`
- [ ] T002 Conferir no `git status` alterações pendentes em `modules/custom/custom_configs/`, `modules/custom/custom_panel/`, `PRD.md` e `config/sync/`, preservá-las e não misturar o diff de outras features
- [ ] T003 Confirmar que o último hook em `modules/custom/custom_configs/custom_configs.install` é `custom_configs_update_11141` e que `11142` é o próximo número livre
- [ ] T004 [P] Inventariar `buildForm`, `#required`, `getYearOptions()`, `validateForm` e `submitForm` (lista `$custom_fields` e rollback de `EstudanteCadastroObrigatorio`) em `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`
- [ ] T005 [P] Inventariar `buildForm`, alerta `cadastro_adaptacao`, `#required`, `getYearOptions()`, `validateForm` e o loop `$simple_fields` de `submitForm` em `modules/custom/custom_panel/src/Form/CandidatoEditForm.php`
- [ ] T006 [P] Inventariar o redirect de `modules/custom/custom_configs/modules/custom_configs_users/src/EventSubscriber/EstudanteCadastroIncompletoSubscriber.php`, o serviço em `modules/custom/custom_configs/modules/custom_configs_users/custom_configs_users.services.yml`, `custom_configs_users_user_login()`, `custom_configs_users_user_pass_reset_submit()` e `custom_configs_users_cron()` em `modules/custom/custom_configs/modules/custom_configs_users/custom_configs_users.module`, `process()`/`processPending()` em `modules/custom/custom_configs/modules/custom_configs_users/src/CadastroAdaptacaoMailer.php` e a regra de CPF em `modules/custom/custom_configs/modules/custom_configs_users/js/forms-validation.js`
- [ ] T007 [P] Anotar o ano civil corrente, confirmar a base `http://localhost:8082` e guardar fora do repositório capturas de `/cadastro/candidato` e `/painel/estudante/perfil` em 360px e 1280px, conforme a preparação de `specs/088-cadastro-perfil-estudante/quickstart.md`
- [ ] T008 Preparar as contas do roteiro (visitante, estudante com os seis campos preenchidos, estudante sem RG/curso/matrícula, moderador) e registrar no banco local os valores atuais dos seis campos retirados dessas contas, conforme `specs/088-cadastro-perfil-estudante/quickstart.md`

**Checkpoint**: inventário alinhado ao plano; nenhuma alteração de código nesta fase.

---

## Phase 2: Foundational

**Objetivo**: congelar o escopo negativo e a superfície que as histórias não podem alterar.

**Importante**: nenhuma história começa antes desta fase. O hook `11142` só é criado e aplicado na US6.

- [ ] T009 Congelar o escopo negativo: não editar `core/` nem `vendor/`; não alterar `modules/custom/custom_configs/modules/custom_configs_users/src/Form/EmpresaRegistrationForm.php` nem o perfil da empresa; não apagar field storage, field instance nem valores dos seis campos retirados; não editar YAML de `config/sync` à mão; não mudar `field_rg` `required`; não redesenhar o visual dos formulários
- [ ] T010 [P] Confirmar que a consulta permanece intacta e listar como somente leitura `modules/custom/custom_configs/modules/custom_configs_users/templates/candidato-perfil.html.twig`, `modules/custom/custom_configs/modules/custom_configs_users/src/Controller/CandidatoPerfilController.php`, `modules/custom/custom_panel/src/EstudanteCadastro.php` e `modules/custom/custom_panel/templates/custom-panel-moderador-estudante.html.twig`
- [ ] T011 [P] Confirmar em `config/sync` ou na config ativa que `user.settings.verify_mail` continua no valor do ambiente e que o ponto CAPTCHA `custom_configs_users_candidato_registration_form` permanece no cadastro público
- [ ] T012 Confirmar que o fuso do site resolve o ano civil (America/Fortaleza) e que a lista atual em `getYearOptions()` de `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php` e `modules/custom/custom_panel/src/Form/CandidatoEditForm.php` ainda começa em ano corrente − 1 até corrente + 15, para comparar depois da US3

**Checkpoint**: escopo congelado; consulta, empresa e config de campos fora do diff; pronto para US1.

---

## Phase 3: User Story 1 — Cadastrar-se sem os campos pessoais retirados (P1) 🎯 MVP

**Objetivo**: o visitante abre o cadastro público e não encontra Sexo, Identidade de gênero, Estado civil, Quantidade de filhos, Nacionalidade nem Estado natal. Os demais campos continuam no lugar.

**Teste independente**: abrir `/cadastro/candidato` em desktop e em celular e percorrer o formulário inteiro.

- [ ] T013 [US1] Remover de `buildForm()` em `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php` os elementos e containers de coluna de `field_sexo`, `field_identidade_genero`, `field_estado_civil`, `field_quantidade_filhos`, `field_nacionalidade` e `field_estado_natal`, mantendo visíveis e na mesma ordem relativa nome completo, documentos restantes, filiação, endereço, contato, formação e termos
- [ ] T014 [US1] Retirar os seis machine names da lista `$custom_fields` de `submitForm()` em `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`, para o POST sem esses inputs não tentar gravá-los
- [ ] T015 [US1] Executar `drush cr` para recarregar `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`
- [ ] T016 [US1] Validar `specs/088-cadastro-perfil-estudante/quickstart.md` A.1 em 1280px e 360px: os seis campos ausentes; nome, documentos restantes, endereço, formação e termos visíveis; formulário utilizável no celular, conforme `specs/088-cadastro-perfil-estudante/contracts/ui.md`

**Checkpoint**: o cadastro público não exibe os campos retirados. A edição de perfil ainda pode exibi-los até a US2.

---

## Phase 4: User Story 2 — Editar o perfil sem os campos pessoais retirados (P1)

**Objetivo**: o estudante abre a edição de perfil e também não encontra os campos retirados. Salvar o perfil não apaga valores já gravados desses campos.

**Teste independente**: entrar como estudante, abrir `/painel/estudante/perfil` em desktop e em celular e percorrer o formulário.

- [ ] T017 [US2] Remover de `buildForm()` em `modules/custom/custom_panel/src/Form/CandidatoEditForm.php` os elementos e containers de coluna dos seis campos retirados, mantendo visíveis e na mesma ordem relativa os demais campos atuais da edição
- [ ] T018 [US2] Retirar os seis machine names da lista `$simple_fields` de `submitForm()` em `modules/custom/custom_panel/src/Form/CandidatoEditForm.php`, para o loop não chamar `$user->set($field, NULL)` quando o input tiver sumido
- [ ] T019 [US2] Executar `drush cr` para recarregar `modules/custom/custom_panel/src/Form/CandidatoEditForm.php`
- [ ] T020 [US2] Validar `specs/088-cadastro-perfil-estudante/quickstart.md` A.2 em 1280px e 360px: os seis campos ausentes na edição
- [ ] T021 [US2] Com o estudante de T008 que já tinha valor em algum dos seis campos, salvar `/painel/estudante/perfil` sem alterar o restante e conferir no banco local e na ficha do moderador que os valores antigos permanecem, conforme `specs/088-cadastro-perfil-estudante/quickstart.md` A.3 e FR-004

**Checkpoint**: os dois formulários de preenchimento omitem os seis campos; o save da edição não apaga o histórico.

---

## Phase 5: User Story 3 — Escolher a previsão de formatura a partir do ano atual (P1)

**Objetivo**: nos dois formulários, a lista de anos começa no ano corrente, não oferece anos anteriores e avança sozinha na virada de ano. Previsão em branco é aceita; mês e ano devem vir juntos.

**Teste independente**: abrir os dois formulários e conferir o primeiro e os demais anos da lista; repetir depois de recarregar. Deixar a previsão em branco e enviar ou salvar.

- [ ] T022 [US3] Criar `modules/custom/custom_configs/modules/custom_configs_users/src/PrevisaoFormaturaAnos.php` com `declare(strict_types=1)`, obtendo o ano civil pelo request time no fuso já resolvido pelo Drupal e devolvendo opções do ano corrente até ano corrente + 15, inclusive, sem anos anteriores
- [ ] T023 [P] [US3] Substituir `getYearOptions()` em `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php` pelo helper de T022 e usar essas opções no select `field_previsao_formatura_year`
- [ ] T024 [P] [US3] Substituir `getYearOptions()` em `modules/custom/custom_panel/src/Form/CandidatoEditForm.php` pelo mesmo helper e usar essas opções no select `field_previsao_formatura_year`
- [ ] T025 [US3] Em `getPrevisaoFormaturaParts()` de `modules/custom/custom_panel/src/Form/CandidatoEditForm.php`, se o ano gravado for anterior ao ano corrente, não pré-selecionar esse ano (nem o mês) nos selects; a consulta continua mostrando o valor gravado
- [ ] T026 [US3] Em `submitForm()` de `modules/custom/custom_panel/src/Form/CandidatoEditForm.php`, se mês e ano vierem vazios e o valor gravado tiver ano anterior ao corrente, preservar `field_previsao_formatura`; se o estudante informar um par mês/ano válido da lista nova, substituir; se ambos vazios e o ano gravado ainda estiver na lista, gravar vazio como limpeza explícita do campo opcional
- [ ] T027 [P] [US3] Em `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`, tirar o asterisco do heading da previsão, remover `#required` dos selects de mês e ano e, em `validateForm()`, aceitar os dois vazios e recusar só mês ou só ano (FR-010, FR-011)
- [ ] T028 [P] [US3] Em `modules/custom/custom_panel/src/Form/CandidatoEditForm.php`, tirar o asterisco do heading da previsão, remover `#required` dos selects de mês e ano e, em `validateForm()`, aceitar os dois vazios e recusar só mês ou só ano, inclusive quando o valor antigo de ano passado estiver preservado e os selects vazios
- [ ] T029 [US3] Executar `drush cr` para carregar `modules/custom/custom_configs/modules/custom_configs_users/src/PrevisaoFormaturaAnos.php`, `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php` e `modules/custom/custom_panel/src/Form/CandidatoEditForm.php`
- [ ] T030 [US3] Validar `specs/088-cadastro-perfil-estudante/quickstart.md` B: nos dois formulários o primeiro ano é o corrente, não há ano anterior, o último é corrente + 15; recarregar mantém a regra; previsão em branco é aceita; só mês ou só ano é recusado

**Checkpoint**: a lista de anos e a opcionalidade da previsão valem nos dois formulários.

---

## Phase 6: User Story 4 — Concluir o cadastro só com usuário, e-mail e termos (P1)

**Objetivo**: o visitante cria a conta só com nome de usuário, e-mail e aceite dos termos. Os demais campos do cadastro podem ficar vazios. Formato inválido de campo preenchido continua recusado. CAPTCHA, unicidade e senha condicional permanecem.

**Teste independente**: enviar `/cadastro/candidato` só com nome de usuário, e-mail e termos aceitos, deixando o restante vazio.

**Depende de**: US1 (sexo deixa de ser `#required`) e US3 (previsão opcional).

- [ ] T031 [US4] Em `buildForm()` de `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`, manter `#required` só em `name` e `mail`; manter senha e confirmação `#required` apenas quando `verify_mail` estiver desligado; remover `#required` de todos os demais campos, inclusive nome completo, CPF, RG, órgão, nascimento, endereço, telefone, dados acadêmicos, matrícula, disponibilidade e todas as colunas da primeira linha de instituição
- [ ] T032 [US4] Em `validateForm()` de `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`, manter usuário com mínimo de 3 caracteres, e-mail válido e único, termos aceitos e senha/confirmação só se `verify_mail` estiver desligado; validar CPF (11 dígitos) e RG (6 a 12 dígitos) só quando o valor estiver preenchido
- [ ] T033 [US4] Em `validateForm()` de `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`, ignorar linha totalmente vazia de instituição, curso extracurricular ou experiência; recusar linha com qualquer campo preenchido e outro campo que hoje era obrigatório naquela linha vazio
- [ ] T034 [US4] Em `modules/custom/custom_configs/modules/custom_configs_users/js/forms-validation.js`, na validação do cadastro de candidato, aceitar CPF vazio e, com valor, exigir 11 dígitos; manter as regras de usuário, e-mail, termos e senha quando o campo existir (`isInputVisible`)
- [ ] T035 [US4] Em `submitForm()` de `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`, remover a checagem de `EstudanteCadastroObrigatorio::FIELDS` antes de `User::create()` e o rollback que apaga a conta se RG, curso ou matrícula faltarem; continuar gravando campo simples só quando houver valor; não alterar o fluxo `verify_mail` nem o CAPTCHA já anexado ao form
- [ ] T036 [US4] Executar `drush cr` para recarregar o form de cadastro e o JS de `modules/custom/custom_configs/modules/custom_configs_users/js/forms-validation.js`
- [ ] T037 [US4] Validar `specs/088-cadastro-perfil-estudante/quickstart.md` C: só usuário, e-mail e termos aparecem obrigatórios; envio mínimo cria a conta; falta de um dos três recusa; CPF incompleto recusa; CPF vazio aceita; usuário ou e-mail já usados continuam recusados; CAPTCHA, se ativo, continua exigido; o fluxo mínimo cabe em menos de 2 minutos (SC-003, SC-008)

**Checkpoint**: o cadastro mínimo funciona. A edição ainda pode exigir campos até a US5.

---

## Phase 7: User Story 5 — Salvar o perfil só com o e-mail (P1)

**Objetivo**: na edição de perfil, só o e-mail permanece obrigatório. O aceite dos termos não faz parte dessa tela. Campos opcionais vazios não impedem o save; formato inválido de campo preenchido continua recusado.

**Teste independente**: abrir a edição de perfil, esvaziar os campos opcionais, manter o e-mail e salvar.

**Depende de**: US2 (sexo deixa de ser `#required` e o save não apaga os seis campos) e US3 (previsão opcional e preservação de ano passado).

- [ ] T038 [US5] Em `buildForm()` de `modules/custom/custom_panel/src/Form/CandidatoEditForm.php`, manter `#required` só em `mail` e remover `#required` de nome completo, CPF, RG, nascimento, curso, matrícula e de qualquer outro campo que ainda o tiver; não adicionar aceite de termos
- [ ] T039 [US5] Em `validateForm()` de `modules/custom/custom_panel/src/Form/CandidatoEditForm.php`, recusar e-mail vazio, inválido ou já usado por outra conta; validar CPF (11 dígitos e dígito verificador), RG (6 a 12 dígitos) e nome completo (mínimo de 3 caracteres) só quando preenchidos; deixar de recusar curso, matrícula e previsão vazios
- [ ] T040 [US5] Em `validateForm()` ou no save de paragraphs de `modules/custom/custom_panel/src/Form/CandidatoEditForm.php`, aceitar instituição, curso extracurricular e experiência totalmente vazios e recusar linha preenchida pela metade, no mesmo critério da US4
- [ ] T041 [US5] Executar `drush cr` para recarregar `modules/custom/custom_panel/src/Form/CandidatoEditForm.php`
- [ ] T042 [US5] Validar `specs/088-cadastro-perfil-estudante/quickstart.md` D: só o e-mail aparece obrigatório; termos não aparecem; esvaziar os opcionais e salvar funciona; e-mail vazio recusa; só o mês da previsão recusa; campo opcional com formato inválido recusa

**Checkpoint**: cadastro e edição seguem a nova obrigatoriedade.

---

## Phase 8: User Story 6 — Usar o site com cadastro parcial (P1)

**Objetivo**: o estudante com RG, nome do curso ou número de matrícula vazios sai do perfil e navega no site. Some o alerta de adaptação. Login e definição de senha seguem o destino normal. Não saem novos e-mails de adaptação.

**Teste independente**: entrar com uma conta de estudante sem RG, sem nome do curso ou sem número de matrícula e abrir outras páginas do site.

- [ ] T043 [US6] Desligar o redirect de cadastro incompleto: remover o serviço `custom_configs_users.estudante_cadastro_incompleto_subscriber` de `modules/custom/custom_configs/modules/custom_configs_users/custom_configs_users.services.yml` ou fazer `onRequest()` em `modules/custom/custom_configs/modules/custom_configs_users/src/EventSubscriber/EstudanteCadastroIncompletoSubscriber.php` retornar sem `LocalRedirectResponse`
- [ ] T044 [US6] Remover o bloco `cadastro_adaptacao` e o uso de `EstudanteCadastroObrigatorio::isIncomplete()` em `buildForm()` de `modules/custom/custom_panel/src/Form/CandidatoEditForm.php`, inclusive o `use` se ficar órfão
- [ ] T045 [P] [US6] Em `custom_configs_users_user_login()` de `modules/custom/custom_configs/modules/custom_configs_users/custom_configs_users.module`, deixar de forçar `/painel/estudante/perfil` quando `isIncomplete()`; honrar `post_login_destination` interno como nas features 077/083
- [ ] T046 [P] [US6] Em `custom_configs_users_user_pass_reset_submit()` de `modules/custom/custom_configs/modules/custom_configs_users/custom_configs_users.module`, para candidato, usar `post_login_destination` interno válido ou `custom_configs_users.candidato_perfil`, sem desvio extra ao form de edição por RG, curso ou matrícula vazios
- [ ] T047 [P] [US6] Tornar inertes `process()` e `processPending()` em `modules/custom/custom_configs/modules/custom_configs_users/src/CadastroAdaptacaoMailer.php` e fazer `custom_configs_users_cron()` em `modules/custom/custom_configs/modules/custom_configs_users/custom_configs_users.module` deixar de processar a fila; não reescrever o template do e-mail `cadastro_adaptacao`
- [ ] T048 [US6] Garantir que `EstudanteCadastroObrigatorio::isIncomplete()` em `modules/custom/custom_configs/modules/custom_configs_users/src/EstudanteCadastroObrigatorio.php` deixe de travar navegação, login, reset e gravação; a classe pode permanecer para rótulos, sem efeito de bloqueio
- [ ] T049 [US6] Adicionar `custom_configs_update_11142()` idempotente em `modules/custom/custom_configs/custom_configs.install`: se o State `custom_configs_users.cadastro_adaptacao_pendente` existir, apagar a chave sem enviar e-mail; se já estiver ausente, no-op; não alterar `user.data` `cadastro_adaptacao_aviso`; não ler nem reescrever valores de perfil; não alterar field config
- [ ] T050 [US6] Executar `drush updb -y` para aplicar `11142` em `modules/custom/custom_configs/custom_configs.install` e `drush cr` para reconstruir o container após `modules/custom/custom_configs/modules/custom_configs_users/custom_configs_users.services.yml` e o PHP desta história
- [ ] T051 [US6] Validar `specs/088-cadastro-perfil-estudante/quickstart.md` E e `specs/088-cadastro-perfil-estudante/contracts/navegacao.md`: login de conta parcial não prende no perfil; `destination` interno é respeitado; `/`, `/vagas` e outra rota do painel abrem; o alerta de adaptação não aparece; sair do perfil funciona; conta já completa continua navegando; reexecutar `updb` não recria a fila nem dispara e-mail

**Checkpoint**: cadastro parcial usa o site; a fila de aviso fica encerrada.

---

## Phase 9: User Story 7 — Consultar valores antigos na ficha do moderador (P2)

**Objetivo**: o moderador continua vendo na ficha os valores já gravados dos campos retirados. A implantação e o save do perfil não apagam o histórico.

**Teste independente**: abrir a ficha de um estudante que já tinha algum dos campos retirados preenchido e conferir se o valor ainda aparece.

**Depende de**: US2 (save da edição não zera os seis campos) e US6 (`11142` não reescreve perfil).

- [ ] T052 [US7] Conferir que o diff desta feature não altera `modules/custom/custom_panel/templates/custom-panel-moderador-estudante.html.twig`, `modules/custom/custom_panel/src/EstudanteCadastro.php`, `modules/custom/custom_configs/modules/custom_configs_users/templates/candidato-perfil.html.twig` nem `modules/custom/custom_configs/modules/custom_configs_users/src/Controller/CandidatoPerfilController.php`
- [ ] T053 [US7] Validar `specs/088-cadastro-perfil-estudante/quickstart.md` F.1 e F.2: ficha em `/painel/moderador/estudantes/{user}` mostra o valor histórico dos seis campos quando existir e “Não informado” quando vazio
- [ ] T054 [US7] Comparar no banco local, com o registro de T008, que nenhum valor histórico dos seis campos foi apagado pelo `updb`, pelo save do perfil da US2 nem pelo save mínimo da US5, conforme `specs/088-cadastro-perfil-estudante/quickstart.md` F.3 (SC-006, SC-007)
- [ ] T055 [US7] Confirmar em `modules/custom/custom_configs/modules/custom_configs_users/templates/candidato-perfil.html.twig` que valores já gravados dos seis campos ainda podem aparecer e que esses campos não voltaram a ser editáveis em `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php` nem em `modules/custom/custom_panel/src/Form/CandidatoEditForm.php`

**Checkpoint**: histórico preservado e visível na ficha do moderador.

---

## Phase 10: Acabamento, PRD e deploy

**Objetivo**: script de verificação, atualização cirúrgica do PRD, regressão e receita de produção.

- [ ] T056 Criar `modules/custom/custom_configs/scripts/verify_088_cadastro_perfil_estudante.php` no molde somente leitura de `modules/custom/custom_configs/scripts/verify_087_banner_blog.php`, falhando se `modules/custom/custom_configs/modules/custom_configs_users/src/PrevisaoFormaturaAnos.php` incluir ano anterior ao corrente ou não for até corrente + 15; se `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php` ou `modules/custom/custom_panel/src/Form/CandidatoEditForm.php` ainda montarem os seis campos retirados; se `modules/custom/custom_configs/modules/custom_configs_users/src/EventSubscriber/EstudanteCadastroIncompletoSubscriber.php` ainda redirecionar; se a fila de adaptação ainda estiver marcada para envio depois do `11142`; ou se o hook `11142` não estiver aplicado; o script não cria usuário nem grava perfil
- [ ] T057 Executar `drush php:script modules/custom/custom_configs/scripts/verify_088_cadastro_perfil_estudante.php` e esperar `OK`
- [ ] T058 Atualizar `PRD.md` de forma cirúrgica: UC-03 (fim do redirect por RG/curso/matrícula vazios), UC-04 (edição salvável só com e-mail), §3.2 (seis campos fora do preenchimento, permanecem no armazenamento; cadastro obrigatório só usuário, e-mail e termos; previsão opcional e lista a partir do ano corrente), §5.3 (`cadastro_adaptacao` deixa de ser disparado; hook `11142`) e a nota de `/cadastro/candidato` se ainda descrever o bloqueio
- [ ] T059 Validar a regressão de `specs/088-cadastro-perfil-estudante/quickstart.md` G: `/cadastro/empresa` inalterado; login de empresa e de moderador inalterados; unicidade de usuário e e-mail inalterada
- [ ] T060 Revisar o diff de `modules/custom/` e `PRD.md`, confirmando que `core/`, `vendor/`, `modules/custom/custom_configs/modules/custom_configs_users/src/Form/EmpresaRegistrationForm.php`, os templates de consulta listados em T010 e os YAML de fields em `config/sync/` ficaram intactos e que não há `drush cex` a menos que a implementação tenha descoberto mudança estrutural imprevista
- [ ] T061 Registrar os resultados da validação local em `specs/088-cadastro-perfil-estudante/quickstart.md` e confirmar que `specs/088-cadastro-perfil-estudante/contracts/implantacao.md` cita `bash scripts/deploy-prod.sh`, `php vendor/bin/drush.php php:script modules/custom/custom_configs/scripts/verify_088_cadastro_perfil_estudante.php` e o hook `11142`
- [ ] T062 Documentar em `specs/088-cadastro-perfil-estudante/quickstart.md` que a publicação em produção é do operador, sem passo no admin, porque `config_ignore=*` torna o `cim` no-op e o comportamento novo entra pelo código e pelo `11142`

---

## Dependências e ordem de execução

### Fases

- **Setup (Phase 1)**: sem dependências.
- **Foundational (Phase 2)**: depende do Setup e bloqueia todas as histórias.
- **US1 (Phase 3)**: depende da Phase 2.
- **US2 (Phase 4)**: depende da Phase 2; arquivo diferente da US1.
- **US3 (Phase 5)**: depende da Phase 2; T023/T027 compartilham o form da US1 e T024/T025/T026/T028 compartilham o form da US2 — executar depois de T013–T014 e T017–T018 se o mesmo arquivo já estiver em edição, ou em sequência US1 → US2 → US3.
- **US4 (Phase 6)**: depende da US1 e da US3 no cadastro.
- **US5 (Phase 7)**: depende da US2 e da US3 na edição.
- **US6 (Phase 8)**: T043 e T045–T047 podem começar após a Phase 2; T044 e T048–T051 dependem da US5 no form de edição e da US4 no cadastro mínimo (conta sem RG/curso/matrícula).
- **US7 (Phase 9)**: depende da US2 e da US6.
- **Acabamento (Phase 10)**: depende de todas as histórias.

```text
Setup → Foundational ─┬→ US1 → US4 ─┐
                      ├→ US2 → US5 ─┼→ US6 → US7 → Acabamento
                      └→ US3 ───────┘
```

US1 e US2 alteram arquivos diferentes e podem avançar ao mesmo tempo depois da Phase 2. US3 entra em seguida nos mesmos dois forms. US4 e US5 podem avançar em paralelo depois da US3. US6 fecha o bloqueio de navegação e a fila. US7 só confere preservação e consulta.

### Dentro de cada história

Implementação antes do `drush cr` ou do `updb`, e estes antes da validação no navegador. Tarefas no mesmo arquivo são sequenciais. T014 depende de T013. T018 depende de T017. T023 e T024 dependem de T022. T026 depende de T025. T035 depende de T031–T033. T049 depende de T047. T050 depende de T043–T049. T057 depende de T056.

## Oportunidades de paralelismo

- **Setup**: T004, T005, T006 e T007.
- **Foundational**: T010 e T011.
- **US1 e US2**: T013–T014 junto de T017–T018.
- **US3**: T023 com T024; T027 com T028.
- **US4 e US5**: depois da US3, o cadastro e a edição avançam juntos.
- **US6**: T045, T046 e T047.
- **Acabamento**: T056 pode começar quando US1–US6 tiverem o comportamento no código; T058 em paralelo com T057; o restante é sequencial.

### Exemplos

```text
US1+US2: T013 cadastro (campos)     | T017 edição (campos)
US3:     T023 cadastro (anos)      | T024 edição (anos)
US3:     T027 cadastro (previsão)  | T028 edição (previsão)
US4+US5: T031–T035 cadastro        | T038–T040 edição
US6:     T045 login                | T046 reset de senha     | T047 mailer/cron
```

## Estratégia de implementação

### MVP primeiro

1. Concluir Setup e Foundational.
2. Concluir US1: o cadastro público deixa de mostrar os seis campos.
3. Parar e validar `/cadastro/candidato` em desktop e celular.

O incremento seguinte imediato é US2, para a mesma retirada valer na edição sem apagar histórico.

### Entrega incremental

1. US3: lista de anos e previsão opcional nos dois forms.
2. US4 e US5: cadastro mínimo e edição só com e-mail.
3. US6: navegação com cadastro parcial, fim do aviso e hook `11142`.
4. US7: ficha do moderador e preservação no banco.
5. Acabamento: script de verificação, PRD, regressão e receita de produção.

O MVP publicável do pedido do cliente são as histórias P1 (US1–US6). A US7 fecha a preservação pedida. A publicação em produção ocorre depois de T062, executada pelo operador com `bash scripts/deploy-prod.sh`.
