# Research: Campos obrigatórios do cadastro de candidato (089)

Estado conferido em 2026-12-31. Scaffolding Spec Kit (`.specify/scripts`, constitution, templates) ausente; gates derivados das regras do repositório. Local: `user.settings.verify_mail = 1`; schema `custom_configs` = `11142`.

## R1 — Onde aplicar a lista corrigida de obrigatórios

- **Decision**: Alterar só `CandidatoRegistrationForm` (`/cadastro/candidato`). Marcar `#required` em Nome completo, WhatsApp (`field_telefone`), data de nascimento, cidade, bairro, escolaridade, nome da primeira instituição (`inst_nome_0`), nome do curso, duração do curso e horário do curso. Manter `#required` em Nome de usuário e E-mail. Senha e confirmação continuam `#required` apenas quando `verify_mail` estiver desligado. `CandidatoEditForm`, cadastro de empresa e `/user/{uid}/edit` permanecem como estão.
- **Rationale**: A spec restringe a correção ao cadastro público. Hoje o formulário só marca usuário e e-mail; o restante da lista do cliente está visível e opcional depois da 088.
- **Alternatives considered**: Mudar `required: true` nas field instances (atingiria o admin nativo e a edição de perfil, fora de FR-025/FR-026); alterar também a edição (contradiz FR-025).

## R2 — Senha fora da tela

- **Decision**: Preservar o fluxo atual: com `verify_mail` ligado, o cadastro não monta senha nem confirmação e mantém o aviso de definição posterior por e-mail. O submit continua gerando senha aleatória e disparando o e-mail de acesso. Produção e o ambiente local já estão com `verify_mail` ligado.
- **Rationale**: Clarificação Q1 = B; FR-002 e FR-003.
- **Alternatives considered**: Recolocar senha na tela (opção A da clarificação, recusada); exigir senha só no PHP sem campo visível (impossível para o visitante preencher).

## R3 — Semestre = duração do curso

- **Decision**: Tornar obrigatório `field_duracao_curso` (“Duração do curso (semestres)”). `field_periodo_letivo` permanece opcional. O campo é `string`; a regra vigente é texto livre com máximo 10 no widget. Espaço em branco conta como vazio. Não criar validação numérica nova.
- **Rationale**: Clarificação Q2 = B; FR-007, FR-008 e o edge case de semestre vazio ou só com espaços. Não há regra atual de “somente dígitos”.
- **Alternatives considered**: Exigir o período matriculado (recusado na Q2); validar duração como inteiro 1–20 (regra nova, fora do pedido).

## R4 — Rótulo WhatsApp e formato do contato

- **Decision**: No cadastro, o título de `field_telefone` passa de “Telefone” para “WhatsApp”. O machine name permanece `field_telefone`. Formato vigente do widget: máscara `(00) 00000-0000` (11 dígitos). PHP e JS recusam valor com quantidade de dígitos diferente de 11. A edição de perfil e a consulta continuam com o rótulo atual.
- **Rationale**: Premissa da spec (WhatsApp = campo hoje chamado Telefone) e FR-006/FR-021/FR-028. Hoje não há checagem PHP de telefone; a máscara aceita preenchimento parcial e o edge case exige recusar valor pela metade. A configuração do campo já se chama “Telefone/Whatsapp”; não é necessário alterar YAML.
- **Alternatives considered**: Aceitar 10 ou 11 dígitos como o WhatsApp do site (o widget do cadastro só completa 11); criar `field_whatsapp` (storage paralelo proibido); renomear o rótulo também na edição (fora do escopo).

## R5 — Validação no servidor além do `#required`

- **Decision**: Em `validateForm`, recusar texto obrigatório vazio ou só com espaços (`trim`) para nome completo, bairro, cidade, nome do curso, duração, WhatsApp, escolaridade, horário, data de nascimento e `inst_nome_0`. Data vazia é recusada; data preenchida segue o widget atual. Selects com “- Selecione -” são recusados. Mensagens indicam o campo faltante (FR-020). Formatação de CPF, RG, previsão mês/ano, unicidade e termos permanece.
- **Rationale**: O Form API `#required` não trata só espaços como vazio em todos os widgets. A spec pede recusa com indicação do campo. O cadastro usa `novalidate`, então a recusa visível depende do PHP e do JS.
- **Alternatives considered**: Confiar só no `#required` (espaços passariam); unificar a regra de CPF da edição (muda regra vigente sem pedido).

## R6 — Validação no navegador

- **Decision**: O JS atual já percorre `[required]` depois que o Form API marca os campos. Incluir regra explícita de WhatsApp: obrigatório e 11 dígitos. Manter usuário (≥ 3), e-mail, termos, CPF vazio ou 11 dígitos, unicidade e senha só quando o campo existir no DOM.
- **Rationale**: Sem a regra de dígitos, um WhatsApp mascarado pela metade passaria no cliente e só falharia no servidor, ou passaria se o PHP não checasse. A lista `[required]` cobre o restante assim que R1 estiver no form.
- **Alternatives considered**: Validar obrigatórios só no servidor (o visitante perderia o aviso imediato); reescrever a library (desnecessário).

## R7 — Instituição só pelo nome, sem alterar a edição

- **Decision**: No cadastro, a primeira instituição exige `inst_nome_0`. Endereço, número, CEP, bairro, cidade e estado da instituição são opcionais, inclusive quando preenchidos em parte. Linha extra totalmente vazia é ignorada. Linha extra iniciada exige o nome; os demais dados dessa linha continuam opcionais. Implementar essa regra só em `CandidatoRegistrationForm`. Não mudar o contrato de `CandidatoEditForm`, que continua exigindo a linha nova completa na edição. `CandidatoLinhaParagraph::INSTITUICAO` permanece a lista completa dos campos, usada para saber se a linha foi iniciada; o cadastro passa a exigir, se iniciada, só o prefixo do nome. Curso extracurricular e experiência no cadastro mantêm a regra atual (FR-031, FR-032).
- **Rationale**: Hoje o cadastro recusa instituição só com o nome, porque trata a linha iniciada como incompleta sem os demais campos. A spec 089 afrouxa só o cadastro. A edição está fora (FR-025) e o script 088 ainda verifica linha nova completa no perfil.
- **Alternatives considered**: Afrouxar também a edição (fora do pedido); aceitar primeira instituição em branco (contradiz FR-014); aceitar linha extra sem nome se outro campo estiver preenchido (contradiz o edge case).

## R8 — Termos, CAPTCHA e campos de apoio

- **Decision**: Aceite dos termos continua validado no PHP e no JS, sem `#required` no checkbox, como hoje. Nome de usuário continua obrigatório, com mínimo de 3 caracteres e unicidade. E-mail continua com formato e unicidade. O ponto CAPTCHA `custom_configs_users_candidato_registration_form` permanece; `$settings['disable_captcha']` continua podendo removê-lo no ambiente.
- **Rationale**: FR-004, FR-022, FR-023. A spec pede marca visível dos obrigatórios da lista e do nome de usuário; o checkbox já é recusado no envio, no padrão 088.
- **Alternatives considered**: Colocar `#required` no checkbox (muda o visual do aceite sem pedido explícito de asterisco); dispensar termos (quebra 059).

## R9 — Contas existentes, perfil e navegação

- **Decision**: Não revalidar contas já gravadas. Não reativar o subscriber, o alerta de adaptação nem o rollback do cadastro. A edição de perfil continua salvável só com e-mail. `EstudanteCadastroObrigatorio::isIncomplete()` permanece inerte.
- **Rationale**: FR-025, FR-027, FR-029 e SC-009. A 088 já retirou o bloqueio; esta feature só aperta o envio de cadastros novos.
- **Alternatives considered**: Exigir os novos obrigatórios no próximo login (contradiz FR-027); copiar a lista nova para a edição (contradiz FR-025).

## R10 — Config, hook e field instances

- **Decision**: Sem field storage, field instance, display ou YAML novos. `required: false` das instances permanece, inclusive `field_rg` (`required: true` só no RG). Sem `hook_update_N`: o schema atual `11142` continua o último; `11143` fica livre. Sem `drush cex`. Ativação: código + `drush cr`. Produção: esteira `scripts/deploy-prod.sh` (`updb` → `cim` → `updb` → `cim` → `cr`); com `config_ignore=*`, o comportamento entra pelo código.
- **Rationale**: FR-030 pede ativação sem passo manual no admin. A obrigatoriedade vive no form customizado; `cim` sozinho não altera PHP/JS. Não há dado de banco a popular.
- **Alternatives considered**: Hook que grava `required: true` nas instances (mudaria o admin e a edição); só `cim` do YAML (inócuo em prod com ignore e insuficiente para o form).

## R11 — Verificação e script 088

- **Decision**: Criar `verify_089_fix_cadastro_obrigatorios.php` somente leitura: `#required` da lista no código do cadastro, rótulo WhatsApp, ausência de senha no `buildForm` quando `verify_mail`, `validateForm` recusando obrigatório vazio e instituição só com nome aceita, curso/experiência em branco aceitos, linha iniciada incompleta recusada, edição ainda só com e-mail `#required`. Ajustar no script 088 apenas as asserções do **cadastro** que hoje exigem instituição completa; as asserções da **edição** permanecem. PHPUnit só se o binário existir.
- **Rationale**: Depois desta feature, `verify_088` falharia no cadastro ao recusar “instituição só com o nome”, embora a edição continue no contrato 088. O roteiro do [quickstart](quickstart.md) cobre desktop e celular.
- **Alternatives considered**: Deixar o 088 falhando (quebraria a regressão local); apagar o script 088 (perde a guarda da edição e dos campos retirados).

## R12 — PRD

- **Decision**: Na implementação, atualização cirúrgica de `PRD.md` em §3.2 (obrigatoriedade do cadastro público) e na nota de `/cadastro/candidato` (§10). UC-03/UC-04 permanecem: navegação parcial e edição só com e-mail.
- **Rationale**: A spec marca o guardião de escopo. O PRD ainda descreve cadastro mínimo com usuário, e-mail e termos (088).
- **Alternatives considered**: Adiar o PRD (quebra a governança); reescrever o capítulo de usuários.
