# Tasks: Campos obrigatórios do cadastro de candidato (089)

**Input**: [spec.md](spec.md), [plan.md](plan.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/ui.md](contracts/ui.md), [contracts/validacao.md](contracts/validacao.md), [contracts/implantacao.md](contracts/implantacao.md), [quickstart.md](quickstart.md)

**Pré-requisitos**: `plan.md` e `spec.md`. O `briefing.md` é anterior ao plano; em caso de divergência, valem `plan.md`, `research.md` e os contratos.

**Convenções**: `[P]` indica tarefa paralelizável. Comandos `drush` rodam com `docker compose exec -T drupal vendor/bin/drush`. Classes PHP novas usam `declare(strict_types=1)`. PHPUnit só entra se o binário existir; a cobertura obrigatória vem do script de verificação e do roteiro do quickstart.

**Nota de setup**: `.specify/scripts`, `.specify/templates` e `.specify/extensions.yml` estão ausentes neste repositório; `FEATURE_DIR` = `specs/089-fix-cadastro-obrigatorios` (via `.specify/feature.json`); estrutura alinhada a `specs/088-cadastro-perfil-estudante/tasks.md`.

**Fora do alcance**: edição `/painel/estudante/perfil` (`modules/custom/custom_panel/src/Form/CandidatoEditForm.php`); cadastro e perfil de empresa; field storage, field instance, display e YAML em `config/sync/`; `hook_update_N` (`11143` permanece livre); `core/` e `vendor/`; redesenho visual além das marcas de obrigatório e do rótulo WhatsApp; revalidar contas já existentes; reativar o subscriber, o alerta de adaptação ou o rollback do cadastro; criar `field_whatsapp`.

**Verificação**: `verify_089_fix_cadastro_obrigatorios.php` (somente leitura), ajuste pontual do `verify_088_cadastro_perfil_estudante.php` nas asserções de **cadastro**, e o roteiro de `quickstart.md`. Testes TDD não foram pedidos na spec.

**Lista de obrigatórios na tela** (machine names): `name`, `mail`, `field_nome_completo`, `field_telefone`, `field_data_nascimento`, `field_cidade`, `field_bairro`, `field_escolaridade`, `inst_nome_0`, `field_nome_curso`, `field_duracao_curso`, `field_horario_curso`. Apoio: `field_termo`. Senha (`pass` / `pass_confirm`) só quando `verify_mail` estiver desligado.

## Phase 1: Setup

**Objetivo**: confirmar o estado do ambiente, preservar trabalho alheio e guardar a referência anterior à mudança.

- [X] T001 Confirmar os artefatos SDD em `specs/089-fix-cadastro-obrigatorios/` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/ui.md`, `contracts/validacao.md`, `contracts/implantacao.md`, `quickstart.md`, `checklists/requirements.md`, `briefing.md`) e a feature ativa `089-fix-cadastro-obrigatorios` em `.specify/feature.json` e `.cursor/rules/specify-rules.mdc`
- [X] T002 Conferir no `git status` alterações pendentes em `modules/custom/custom_configs/`, `modules/custom/custom_panel/`, `PRD.md` e `config/sync/`, preservá-las e não misturar o diff de outras features
- [X] T003 Confirmar que o último hook em `modules/custom/custom_configs/custom_configs.install` é `custom_configs_update_11142` e que esta feature **não** cria `custom_configs_update_11143`
- [X] T004 [P] Inventariar em `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`: `#required` só em `name`/`mail` (senha condicional a `verify_mail`); `#title` `Telefone` de `field_telefone`; `#attributes` `novalidate`; `validateForm()`, `validateInstitutionRows()`, `validateCursoRows()`, `validateExperienciaRows()` e a lista `$custom_fields` de `submitForm()`
- [X] T005 [P] Inventariar em `modules/custom/custom_configs/modules/custom_configs_users/js/forms-validation.js` a validação do cadastro (`baseRules`, varredura de `[required]`, CPF vazio ou 11 dígitos) e a ausência de regra de 11 dígitos para `field_telefone`
- [X] T006 [P] Inventariar `CandidatoLinhaParagraph::INSTITUICAO` e `camposFaltando()` em `modules/custom/custom_configs/modules/custom_configs_users/src/CandidatoLinhaParagraph.php`, o uso da linha completa em `validateInstitutionRows()` de `modules/custom/custom_panel/src/Form/CandidatoEditForm.php`, e as asserções de cadastro em `modules/custom/custom_configs/scripts/verify_088_cadastro_perfil_estudante.php` (`instituição preenchida pela metade`, `cadastro aceita instituição, curso e experiência em branco`)
- [X] T007 [P] Confirmar a base `http://localhost:8082`, `user.settings.verify_mail` ligado e guardar fora do repositório capturas de `/cadastro/candidato` em 360px e 1280px, conforme a preparação de `specs/089-fix-cadastro-obrigatorios/quickstart.md`
- [X] T008 Preparar as contas do roteiro (visitante anônimo, estudante já cadastrado mesmo com algum dos novos obrigatórios vazio, e-mails e nomes de usuário ainda não usados) conforme `specs/089-fix-cadastro-obrigatorios/quickstart.md`

**Checkpoint**: inventário alinhado ao plano; nenhuma alteração de código nesta fase.

---

## Phase 2: Foundational

**Objetivo**: congelar o escopo negativo e a superfície que as histórias não podem alterar.

**Importante**: nenhuma história começa antes desta fase. Não há `hook_update_N` nem `drush cex` nesta feature.

- [X] T009 Congelar o escopo negativo: não editar `core/` nem `vendor/`; não alterar `modules/custom/custom_panel/src/Form/CandidatoEditForm.php` nem `modules/custom/custom_configs/modules/custom_configs_users/src/Form/EmpresaRegistrationForm.php`; não mudar `required` das field instances; não editar YAML de `config/sync/` à mão; não criar field storage; não reativar `modules/custom/custom_configs/modules/custom_configs_users/src/EventSubscriber/EstudanteCadastroIncompletoSubscriber.php`, o mailer de adaptação nem `EstudanteCadastroObrigatorio::isIncomplete()`; não redesenhar o visual do cadastro
- [X] T010 [P] Confirmar em `modules/custom/custom_panel/src/Form/CandidatoEditForm.php` que `#required` continua só no e-mail, que o rótulo de `field_telefone` permanece `Telefone` e que `validateInstitutionRows()` continua exigindo `CandidatoLinhaParagraph::INSTITUICAO` completo em linha nova
- [X] T011 [P] Confirmar que `CandidatoLinhaParagraph::INSTITUICAO` em `modules/custom/custom_configs/modules/custom_configs_users/src/CandidatoLinhaParagraph.php` permanece a lista completa dos prefixos (usada para saber se a linha foi iniciada) e que `modules/custom/custom_configs/modules/custom_configs_users/custom_configs_users.libraries.yml` continua anexando `js/forms-validation.js` sem library nova
- [X] T012 Confirmar que o ponto CAPTCHA `custom_configs_users_candidato_registration_form` permanece no cadastro público e que `$settings['disable_captcha']` continua podendo removê-lo no ambiente, sem alterar o fluxo `verify_mail` em `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`

**Checkpoint**: escopo congelado; edição, empresa, config de campos e contas antigas fora do diff; pronto para US1.

---

## Phase 3: User Story 1 — Ver no cadastro os obrigatórios pedidos (P1) 🎯 MVP

**Objetivo**: o visitante abre o Cadastro público e identifica, de imediato, quais campos precisa preencher. Os obrigatórios na tela aparecem como tal. Os demais continuam visíveis e opcionais. A senha continua sendo definida depois, pelo e-mail.

**Teste independente**: abrir `/cadastro/candidato` em desktop e em celular e percorrer o formulário inteiro, conferindo as marcas de obrigatório e a ausência dos campos de senha.

- [X] T013 [US1] Em `buildForm()` de `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`, manter `#required` => TRUE em `name` e `mail`; manter senha e confirmação `#required` só quando `verify_mail` estiver desligado; manter o aviso `verify_mail_message` quando `verify_mail` estiver ligado
- [X] T014 [US1] Em `buildForm()` de `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`, marcar `#required` => TRUE em `field_nome_completo`, `field_telefone`, `field_data_nascimento`, `field_cidade`, `field_bairro`, `field_escolaridade`, `field_nome_curso`, `field_duracao_curso`, `field_horario_curso` e somente em `inst_nome_0` (não marcar `inst_nome_1+` nem endereço/número/CEP/bairro/cidade/estado da instituição)
- [X] T015 [US1] Em `buildForm()` de `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`, alterar `#title` de `field_telefone` de `Telefone` para `WhatsApp`, mantendo o machine name `field_telefone`, a máscara `mask-phone` e o placeholder `(00) 00000-0000`; não alterar o rótulo na edição
- [X] T016 [US1] Em `buildForm()` de `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`, deixar sem `#required` os opcionais: CPF, RG, órgão emissor, filiação, CEP, endereço, número, complemento, estado do estudante, redes, `field_periodo_letivo`, tipo de curso, previsão, disponibilidade, matrícula, instituições extras, cursos, experiências e deficiência; manter o checkbox `field_termo` sem `#required`, como hoje
- [X] T017 [US1] Executar `drush cr` para recarregar `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`
- [X] T018 [US1] Validar `specs/089-fix-cadastro-obrigatorios/quickstart.md` A em 1280px e 360px, conforme `specs/089-fix-cadastro-obrigatorios/contracts/ui.md`: obrigatórios da lista visíveis; opcionais visíveis sem marca; só o nome da instituição obrigatório; contato rotulado WhatsApp; aviso de senha posterior e ausência dos campos de senha; formulário utilizável no celular (SC-001, SC-002, SC-003)

**Checkpoint**: as marcas e o rótulo WhatsApp estão na tela. O envio ainda pode aceitar vazios até a US3; instituição só com o nome ainda pode ser recusada até a US4.

---

## Phase 4: User Story 2 — Criar a conta com os campos obrigatórios preenchidos (P1)

**Objetivo**: o visitante preenche os obrigatórios na tela, o nome de usuário, o e-mail e o aceite dos termos, e conclui o cadastro, mesmo deixando vazios os campos opcionais. Em seguida recebe o e-mail para definir a senha da conta.

**Teste independente**: enviar o cadastro com os obrigatórios na tela, nome de usuário, e-mail e termos, deixando o restante vazio.

**Depende de**: US1 (marcas), US3 (recusa de vazio não pode bloquear o envio completo) e US4 (instituição só com o nome, endereço da instituição vazio).

- [X] T019 [US2] Em `submitForm()` de `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`, manter a gravação de campo simples só quando houver valor; manter senha aleatória e e-mail de definição posterior quando `verify_mail` estiver ligado; não reintroduzir rollback por campo vazio nem checagem de `EstudanteCadastroObrigatorio`
- [X] T020 [US2] Em `submitForm()` de `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`, garantir que a primeira instituição só com `inst_nome_0` preenchido ainda cria o paragraph `instituicao_ensino` (endereço vazio não impede `$wrote_inst`); linha extra totalmente vazia continua sem gerar paragraph
- [X] T021 [US2] Em `validateForm()` de `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`, manter as regras vigentes de formato quando o opcional estiver preenchido: CPF 11 dígitos, RG 6 a 12 dígitos, previsão mês e ano juntos; opcional vazio não gera erro
- [X] T022 [US2] Executar `drush cr` se `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php` tiver sido alterado nesta história
- [X] T023 [US2] Validar `specs/089-fix-cadastro-obrigatorios/quickstart.md` B: só os obrigatórios de `specs/089-fix-cadastro-obrigatorios/contracts/ui.md` + usuário, e-mail e termos, com opcionais vazios (inclusive período matriculado e endereço da instituição) criam a conta; chega o e-mail para definir a senha; opcional válido é aceito; CPF incompleto recusa o envio; o fluxo mínimo cabe em menos de 3 minutos (SC-004, SC-006, SC-007, SC-008)

**Checkpoint**: o envio mínimo corrigido cria a conta e dispara o e-mail de senha.

---

## Phase 5: User Story 3 — Ser impedido de enviar o cadastro incompleto (P1)

**Objetivo**: se faltar qualquer campo obrigatório na tela, o visitante não cria a conta e vê qual informação precisa completar.

**Teste independente**: tentar enviar o cadastro omitindo, um de cada vez, cada campo obrigatório na tela e cada campo de apoio da conta.

**Depende de**: US1 (`#required` e rótulo WhatsApp). Pode avançar em paralelo com US4 depois da US1; a validação de instituição sem nome entra na US4 e é reconferida aqui no roteiro C.

- [X] T024 [US3] Em `validateForm()` de `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`, recusar com `trim` valor vazio ou só com espaços e indicar o campo faltante (`setErrorByName`) para `field_nome_completo`, `field_bairro`, `field_cidade`, `field_nome_curso`, `field_duracao_curso`, `field_escolaridade` (incluindo `- Selecione -`), `field_horario_curso` (incluindo `- Selecione -`) e `field_data_nascimento` vazia; data preenchida segue as regras atuais do widget
- [X] T025 [US3] Em `validateForm()` de `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`, exigir `field_telefone` com exatamente 11 dígitos após remover não-dígitos; recusar vazio, só espaços ou máscara pela metade, com mensagem que identifique o WhatsApp
- [X] T026 [US3] Em `validateForm()` de `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`, manter usuário com mínimo de 3 caracteres e unicidade, e-mail válido e único, aceite dos termos, senha/confirmação só se `verify_mail` estiver desligado, e as regras de CPF, RG e previsão mês/ano
- [X] T027 [US3] Em `modules/custom/custom_configs/modules/custom_configs_users/js/forms-validation.js`, na validação do cadastro de candidato, incluir regra explícita de `field_telefone`: obrigatório e 11 dígitos (`digitsOnly`); a varredura de `[required]` passa a cobrir a lista da US1; manter usuário (≥ 3), e-mail, termos, CPF vazio ou 11 dígitos, unicidade e senha só quando o campo existir no DOM
- [X] T028 [US3] Executar `drush cr` para recarregar `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php` e `modules/custom/custom_configs/modules/custom_configs_users/js/forms-validation.js`
- [X] T029 [US3] Validar `specs/089-fix-cadastro-obrigatorios/quickstart.md` C e `specs/089-fix-cadastro-obrigatorios/contracts/validacao.md`: omissão de cada obrigatório da tela e de cada apoio (usuário, e-mail, termos) recusa e indica o campo; WhatsApp pela metade recusa; cidade sem bairro recusa; usuário ou e-mail já usados continuam recusados; CAPTCHA, se ativo, continua exigido (SC-005)

**Checkpoint**: o cadastro incompleto é recusado no servidor e no navegador.

---

## Phase 6: User Story 4 — Informar a instituição só pelo nome (P1)

**Objetivo**: o visitante informa a instituição de ensino apenas pelo nome. Completar o endereço da instituição fica opcional.

**Teste independente**: enviar o cadastro com o nome da primeira instituição e os demais dados dessa instituição vazios.

**Depende de**: US1 (marca de obrigatório só no nome). A recusa da primeira instituição sem nome também atende FR-014/FR-018 da US3.

- [X] T030 [US4] Em `validateInstitutionRows()` de `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`, exigir `inst_nome_0` mesmo com a primeira linha totalmente vazia; aceitar a primeira linha só com o nome; aceitar endereço, número, CEP, bairro, cidade e estado da instituição vazios ou parciais
- [X] T031 [US4] Em `validateInstitutionRows()` de `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`, ignorar linha extra totalmente vazia; se a linha extra estiver iniciada (`CandidatoLinhaParagraph::INSTITUICAO`), exigir só o prefixo `inst_nome_`; ajustar a mensagem para pedir o nome da instituição em vez da linha completa
- [X] T032 [P] [US4] Se o cadastro precisar de constante só do nome, adicionar em `modules/custom/custom_configs/modules/custom_configs_users/src/CandidatoLinhaParagraph.php` um prefixo do tipo `INSTITUICAO_NOME = ['inst_nome_']` **sem** alterar `INSTITUICAO` nem `camposFaltando()`; se a regra couber só no form, não criar a constante
- [X] T033 [US4] Confirmar que `validateInstitutionRows()` em `modules/custom/custom_panel/src/Form/CandidatoEditForm.php` continua passando `CandidatoLinhaParagraph::INSTITUICAO` como `$todos` e como `$obrigatorios_se_iniciada`
- [X] T034 [US4] Executar `drush cr` para recarregar `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php` (e `modules/custom/custom_configs/modules/custom_configs_users/src/CandidatoLinhaParagraph.php` se T032 tiver criado a constante)
- [X] T035 [US4] Validar `specs/089-fix-cadastro-obrigatorios/quickstart.md` D.1–D.3 e `specs/089-fix-cadastro-obrigatorios/contracts/validacao.md`: instituição só com o nome aceita; extra em branco ignorada; extra só com o nome aceita; primeira instituição sem nome recusada (SC-006)

**Checkpoint**: o cadastro aceita instituição só pelo nome; a edição permanece no contrato da 088.

---

## Phase 7: User Story 5 — Completar curso extra ou experiência só se a linha for iniciada (P2)

**Objetivo**: cursos extracurriculares e experiências podem ficar em branco. Se a linha for iniciada, precisa ser completada. Na experiência, a data de término pode ficar vazia. Período matriculado permanece opcional. Edição e contas antigas não mudam.

**Teste independente**: enviar o cadastro com esses blocos vazios; depois repetir o envio com uma linha de curso ou de experiência iniciada e incompleta.

**Depende de**: US2 (envio válido com opcionais vazios) e US3 (recusa de linha incompleta no mesmo `validateForm()`).

- [X] T036 [US5] Confirmar que `validateCursoRows()` e `validateExperienciaRows()` em `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php` continuam ignorando linha vazia, recusando linha iniciada incompleta e aceitando experiência sem `exp_data_termino_*` quando empresa, cargo, início, regime e atividades existem (FR-031, FR-032); alterar só se a 089 tiver regressão
- [X] T037 [US5] Confirmar que `field_periodo_letivo` em `buildForm()` e `validateForm()` de `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php` permanece opcional e que `field_duracao_curso` (semestre = duração do curso) é o campo obrigatório, sem validação numérica nova (R3, FR-007, FR-008)
- [X] T038 [P] [US5] Confirmar que o diff desta feature não altera `modules/custom/custom_panel/src/Form/CandidatoEditForm.php`, `modules/custom/custom_configs/modules/custom_configs_users/src/Form/EmpresaRegistrationForm.php`, `modules/custom/custom_configs/modules/custom_configs_users/src/EventSubscriber/EstudanteCadastroIncompletoSubscriber.php` nem `modules/custom/custom_configs/modules/custom_configs_users/src/EstudanteCadastroObrigatorio.php`
- [X] T039 [US5] Validar `specs/089-fix-cadastro-obrigatorios/quickstart.md` D.4–D.6: curso ou experiência em branco aceitos; curso iniciado incompleto recusado; experiência sem término com os demais dados aceita (SC-011)
- [X] T040 [US5] Validar `specs/089-fix-cadastro-obrigatorios/quickstart.md` E: estudante antigo com algum novo obrigatório vazio entra e navega; `/painel/estudante/perfil` continua só com e-mail obrigatório e salva sem completar a lista nova; `/cadastro/empresa` inalterado; valores já gravados não foram apagados (SC-009, SC-010)

**Checkpoint**: blocos opcionais e limites da feature valem no cadastro; contas antigas e edição intactas.

---

## Phase 8: Acabamento, PRD e deploy

**Objetivo**: script de verificação, ajuste do 088, atualização cirúrgica do PRD, regressão e receita de produção.

- [X] T041 Criar `modules/custom/custom_configs/scripts/verify_089_fix_cadastro_obrigatorios.php` somente leitura, no molde de `modules/custom/custom_configs/scripts/verify_088_cadastro_perfil_estudante.php`, falhando nos critérios de `specs/089-fix-cadastro-obrigatorios/contracts/implantacao.md`: `#required` da lista no cadastro; rótulo WhatsApp; ausência de senha no `buildForm` com `verify_mail`; `validateForm` recusando obrigatório vazio, instituição sem nome e WhatsApp incompleto; `validateForm` aceitando instituição só com o nome e período matriculado vazio; curso/experiência em branco aceitos e linha iniciada incompleta recusada; edição ainda só com e-mail `#required`. O script não cria usuário nem grava perfil
- [X] T042 Ajustar em `modules/custom/custom_configs/scripts/verify_088_cadastro_perfil_estudante.php` **somente** as asserções de cadastro: instituição só com o nome deixa de ser “preenchida pela metade”; primeira instituição em branco passa a ser recusada no cadastro; a asserção `CandidatoLinhaParagraph::camposFaltando(..., INSTITUICAO, INSTITUICAO)` pode permanecer se descrever o helper e a edição, não o contrato novo do cadastro; asserções da edição e dos campos retirados permanecem
- [X] T043 Executar `drush php:script modules/custom/custom_configs/scripts/verify_089_fix_cadastro_obrigatorios.php` e `drush php:script modules/custom/custom_configs/scripts/verify_088_cadastro_perfil_estudante.php` e esperar `OK` nos dois
- [X] T044 Atualizar `PRD.md` de forma cirúrgica: §3.2 (cadastro público exige a lista corrigida; senha continua definida depois pelo e-mail; edição só com e-mail; contas antigas não são revalidadas) e a nota de `/cadastro/candidato` em §10; UC-03/UC-04 permanecem
- [X] T045 Revisar o diff de `modules/custom/` e `PRD.md`, confirmando que `core/`, `vendor/`, `modules/custom/custom_panel/src/Form/CandidatoEditForm.php`, `modules/custom/custom_configs/modules/custom_configs_users/src/Form/EmpresaRegistrationForm.php`, field instances e YAML de `config/sync/` ficaram intactos, que não há `custom_configs_update_11143` em `modules/custom/custom_configs/custom_configs.install` e que não há `drush cex` a menos que a implementação tenha descoberto mudança estrutural imprevista
- [X] T046 Registrar os resultados da validação local em `specs/089-fix-cadastro-obrigatorios/quickstart.md` e confirmar que `specs/089-fix-cadastro-obrigatorios/contracts/implantacao.md` cita `bash scripts/deploy-prod.sh`, `php vendor/bin/drush.php php:script modules/custom/custom_configs/scripts/verify_089_fix_cadastro_obrigatorios.php` e a ausência de hook novo
- [X] T047 Documentar em `specs/089-fix-cadastro-obrigatorios/quickstart.md` que a publicação em produção é do operador, sem passo no admin, porque `config_ignore=*` torna o `cim` no-op e o comportamento novo entra pelo código PHP/JS e pelo `drush cr` da esteira

---

## Dependências e ordem de execução

### Fases

- **Setup (Phase 1)**: sem dependências.
- **Foundational (Phase 2)**: depende do Setup e bloqueia todas as histórias.
- **US1 (Phase 3)**: depende da Phase 2. MVP visual.
- **US3 (Phase 5)**: depende da US1 (`#required` e WhatsApp).
- **US4 (Phase 6)**: depende da US1 (marca só no nome). Independente da US3 no arquivo de validação de instituição, mas o mesmo `CandidatoRegistrationForm.php` pede sequência se as duas estiverem em edição.
- **US2 (Phase 4 na numeração da spec)**: o teste independente de envio mínimo **depende de US1, US3 e US4**. T019–T021 podem ser conferidos depois da US1; T023 só depois de US3 e US4.
- **US5 (Phase 7)**: depende da US2 e da US3.
- **Acabamento (Phase 8)**: depende de todas as histórias. T042 precisa da US4.

```text
Setup → Foundational → US1 ─┬→ US3 ─┐
                            ├→ US4 ─┼→ US2 → US5 → Acabamento
                            └───────┘
```

US1 marca a tela. US3 e US4 podem avançar em seguida no mesmo form, em sequência. US2 só fecha o envio mínimo depois que vazio é recusado e instituição só com o nome é aceita. US5 preserva curso/experiência e os limites.

### Dentro de cada história

Implementação antes do `drush cr`, e este antes da validação no navegador. Tarefas no mesmo arquivo são sequenciais. T014–T016 dependem de T013. T020 depende de T030–T031. T025 depende de T024 no mesmo `validateForm()`. T027 depende de T015 e T014 (rótulo e `[required]` no DOM). T031 depende de T030. T043 depende de T041 e T042.

## Oportunidades de paralelismo

- **Setup**: T004, T005, T006 e T007.
- **Foundational**: T010 e T011.
- **US1**: T013–T016 são o mesmo arquivo; o paralelismo real começa na validação visual.
- **US3 e US4**: T027 (JS) pode avançar junto de T030–T031 (PHP de instituição) depois da US1; T024–T026 e T030–T031 compartilham `CandidatoRegistrationForm.php` e devem ir em sequência nesse arquivo.
- **US4**: T032 em `CandidatoLinhaParagraph.php` é paralelo a T033 (somente leitura da edição).
- **US5**: T038 é conferência em arquivos que a feature não deve tocar.
- **Acabamento**: T041 e T042 em scripts diferentes; T044 em `PRD.md` em paralelo com T043.

### Exemplos

```text
Setup:   T004 form cadastro     | T005 JS            | T006 helper + verify_088
US1:     T014 #required         | (mesmo arquivo; sequencial com T013/T015/T016)
US3+US4: T027 JS WhatsApp       | T030–T031 instituição PHP
US4:     T032 constante nome    | T033 conferir edição
US5:     T036 curso/experiência | T038 edição/empresa intactas
Polish:  T041 verify_089        | T042 verify_088        | T044 PRD.md
```

## Estratégia de implementação

### MVP primeiro

1. Concluir Setup e Foundational.
2. Concluir US1: `/cadastro/candidato` mostra a lista corrigida de obrigatórios e o rótulo WhatsApp.
3. Parar e validar a tela em desktop e celular (`quickstart.md` A).

O incremento seguinte imediato é US3 + US4, para a tela marcada recusar vazio e aceitar instituição só com o nome. Sem isso, o envio mínimo da US2 ainda não fecha.

### Entrega incremental

1. US3: recusa de obrigatório vazio e WhatsApp com 11 dígitos no PHP e no JS.
2. US4: instituição só pelo nome, sem alterar a edição.
3. US2: envio mínimo cria a conta e dispara o e-mail de senha.
4. US5: curso/experiência, período opcional, contas antigas e edição.
5. Acabamento: `verify_089`, ajuste do `verify_088`, PRD, regressão e receita de produção.

O MVP publicável do pedido do cliente são as histórias P1 (US1–US4) mais a US2 de envio. A US5 fecha os blocos opcionais e os limites. A publicação em produção ocorre depois de T047, executada pelo operador com `bash scripts/deploy-prod.sh`.
