# Research: Cadastro e perfil do estudante (088)

Estado conferido em 2026-12-31. Scaffolding Spec Kit (`.specify/scripts`, constitution, templates) ausente; gates derivados das regras do repositório.

## R1 — Onde retirar os seis campos

- **Decision**: Remover do `buildForm` de `CandidatoRegistrationForm` e de `CandidatoEditForm` os elementos `field_sexo`, `field_identidade_genero`, `field_estado_civil`, `field_quantidade_filhos`, `field_nacionalidade` e `field_estado_natal`, inclusive os containers de coluna. Manter field storage, field instance e valores gravados. Na edição, **não** incluir esses machine names no loop de `$simple_fields` do submit.
- **Rationale**: Os dois formulários são Form API próprios; ocultar só no Twig deixaria o POST capaz de alterar ou apagar o histórico. Hoje a edição faz `$user->set($field, $value !== '' ? $value : NULL)` para cada campo da lista: se o input sumir e o nome continuar no loop, o save gravaria `NULL` e violaria FR-004 e US2.
- **Alternatives considered**: `#access => FALSE` (o valor ainda poderia ser reenviado ou limpo); apagar as field instances (proibido por FR-033); esconder só no cadastro (a spec pede os dois formulários).

## R2 — Consulta dos valores históricos

- **Decision**: Não alterar `candidato-perfil.html.twig`, `CandidatoPerfilController`, `EstudanteCadastro` nem `custom-panel-moderador-estudante.html.twig`. A ficha do moderador continua listando os seis campos, com “Não informado” quando vazio. A consulta do próprio estudante continua mostrando o valor só quando existir.
- **Rationale**: A spec autoriza a ficha do moderador e a visualização do próprio perfil; a retirada vale para o preenchimento.
- **Alternatives considered**: Tirar os campos também da ficha (contraria FR-005); passar a ocultar valores vazios na consulta do estudante (fora do pedido).

## R3 — Lista de anos da previsão de formatura

- **Decision**: Extrair um helper compartilhado (por exemplo `PrevisaoFormaturaAnos`) em `custom_configs_users`, usado pelos dois forms. A lista vai do ano corrente até ano corrente + 15, inclusive. O ano corrente vem do request time no fuso já resolvido pelo Drupal (`America/Fortaleza` no site). Sem cron e sem config para “virar” o ano: cada abertura do formulário recalcula a lista.
- **Rationale**: Hoje os dois `getYearOptions()` fazem `$current_year - 1` … `+ 15`; em 2026 a lista começa em 2025. O horizonte futuro de 15 anos já é o atual (FR-009). Recalcular na montagem atende FR-008 e o edge case de recarregar depois da virada.
- **Alternatives considered**: Manter o ano anterior na lista (rejeitado por FR-007); job na virada de ano (desnecessário); `date('Y')` sem o fuso do site (a virada poderia atrasar ou adiantar em relação ao calendário local).

## R4 — Ano já gravado anterior ao ano corrente

- **Decision**: A lista de novas escolhas não reabre anos passados. Na edição, se o ano gravado for anterior ao ano corrente, o valor continua no banco e visível na consulta; os selects do formulário não pré-selecionam esse ano. No save, se mês e ano vierem vazios **e** o valor gravado tiver ano anterior ao corrente, preservar o valor. Se o estudante informar um par mês/ano válido da lista nova, substituir. Se informar só mês ou só ano, recusar (FR-011).
- **Rationale**: FR-007 proíbe oferecer anos anteriores. Sem essa preservação, abrir e salvar o perfil apagaria a previsão antiga só porque o ano saiu da lista.
- **Alternatives considered**: Incluir o ano gravado como opção extra (ofereceria ano anterior); limpar o campo quando o ano some da lista (apaga histórico sem pedido); mostrar o ano antigo só como texto somente leitura (muda o visual além do combinado).

## R5 — Obrigatoriedade no cadastro e na edição

- **Decision**: No cadastro, `#required` permanece só em Nome de usuário e E-mail; senha e confirmação continuam `#required` apenas quando `verify_mail` estiver desligado. O aceite dos termos segue validado no PHP, sem `#required` no checkbox, como hoje. Na edição, `#required` permanece só no E-mail. Tirar o asterisco visual da Previsão de formatura nos dois forms. A validação PHP de CPF, RG, nome completo, curso, matrícula e previsão passa a rodar só quando o campo opcional estiver preenchido. Cadastro: CPF com 11 dígitos; RG com 6 a 12 dígitos. Edição: as mesmas regras, mais o dígito verificador do CPF e nome completo com pelo menos 3 caracteres **se** preenchido.
- **Rationale**: Hoje o `#required` e o `validateForm` recusam vazios mesmo depois de um ajuste só visual. FR-012, FR-013, FR-020 e FR-021 exigem envio com os demais campos vazios; FR-017 e FR-025 mantêm o formato quando houver valor.
- **Alternatives considered**: Só remover `#required` (a validação PHP ainda bloquearia); unificar a regra de CPF entre cadastro e edição (mudaria regra vigente sem pedido); tornar `field_rg` `required: false` na config (o save programático atual não chama `$entity->validate()`; o formulário administrativo `/user/{uid}/edit` fica fora do escopo).

## R6 — Validação no navegador do cadastro

- **Decision**: Em `forms-validation.js`, a regra do CPF no cadastro de candidato aceita vazio; com valor, exige 11 dígitos. As regras de usuário, e-mail, termos e senha (quando o campo existir) permanecem. Os demais `[required]` deixam de existir quando o Form API deixar de marcá-los. Senha ausente no DOM (fluxo `verify_mail`) continua sendo ignorada por `isInputVisible`.
- **Rationale**: O JS hoje trata CPF vazio como inválido e impediria o cadastro mínimo mesmo com o PHP corrigido. A edição de perfil não anexa essa library.
- **Alternatives considered**: Remover a library (perderia a checagem de usuário/e-mail/termos); validar CPF vazio só no servidor (o submit seria bloqueado no cliente).

## R7 — Blocos de instituição, curso e experiência

- **Decision**: Nenhum campo desses blocos permanece `#required`. Linha totalmente vazia é ignorada, como o submit já faz quando não há valor. Linha com qualquer campo preenchido e outro campo que hoje era obrigatório naquela linha vazio é recusada como preenchimento pela metade.
- **Rationale**: A spec torna instituição, curso extracurricular e experiência opcionais quando em branco, e recusa campo opcional preenchido pela metade.
- **Alternatives considered**: Aceitar linha parcial (contradiz o edge case); continuar exigindo a primeira instituição (contradiz FR-013).

## R8 — Fim do bloqueio de navegação

- **Decision**: Desligar o redirecionamento de `EstudanteCadastroIncompletoSubscriber` (remover o serviço ou fazer `onRequest` retornar sem redirect). Remover o alerta `cadastro_adaptacao` de `CandidatoEditForm`. Em `custom_configs_users_user_login()` e em `custom_configs_users_user_pass_reset_submit()`, deixar de forçar `/painel/estudante/perfil` por RG, curso ou matrícula vazios; o destino volta a ser o da feature 077/083 (`destination` interno, senão o perfil normal da conta). No cadastro, remover a exigência pós-gravação de `EstudanteCadastroObrigatorio::FIELDS` e o rollback que apaga a conta se esses campos faltarem. `isIncomplete()` deixa de ser usado como trava de uso.
- **Rationale**: O subscriber redireciona GET/POST de quase todas as rotas. Login e definição de senha também desviam a conta incompleta. Sem desligar os quatro pontos, o cadastro parcial continuaria preso.
- **Alternatives considered**: Esvaziar `FIELDS` e manter o subscriber (deixaria código morto ativo no container); permitir só algumas rotas (FR-026 pede o site utilizável).

## R9 — E-mail de adaptação e fila pendente

- **Decision**: Parar o envio de `cadastro_adaptacao`: `hook_cron` não processa mais a fila; `CadastroAdaptacaoMailer::process()` / `processPending()` não enviam. Hook idempotente `custom_configs_update_11142` apaga o State `custom_configs_users.cadastro_adaptacao_pendente` **sem** disparar e-mail. Não apagar `user.data` `cadastro_adaptacao_aviso` já gravado. Não reescrever o template do e-mail, que deixa de ser disparado.
- **Rationale**: A spec pede que o aviso de preencher RG, curso ou matrícula deixe de tratar esses vazios como impedimento. A fila pode estar pendente em produção após os hooks `11132`–`11138`; um cron depois do deploy ainda mandaria “complete seu cadastro” se a fila não for encerrada.
- **Alternatives considered**: Deixar o cron enviar o restante (contradiz o fim do impedimento); novo texto de e-mail (a spec não pede campanha substituta); apagar o histórico de `user.data` (desnecessário).

## R10 — Persistência vazia e unicidade

- **Decision**: Continuar gravando campo simples só quando houver valor no cadastro; na edição, campo opcional esvaziado pelo estudante pode ser limpo, **exceto** os seis campos retirados, que o submit não toca. Vários cadastros com CPF vazio são aceitos: hoje não há checagem de CPF único. Unicidade de nome de usuário e de e-mail permanece. CAPTCHA do ponto `custom_configs_users_candidato_registration_form` permanece. `field_rg` continua `required: true` na config, porque o admin nativo está fora do escopo e o save dos forms customizados não valida a entidade.
- **Rationale**: FR-014, FR-016, FR-018 e FR-033. Mudar o `required` do RG seria alteração estrutural com efeito no admin e exigiria hook + cex sob `config_ignore=*`, sem ganho para os dois formulários desta feature.
- **Alternatives considered**: Passar a exigir CPF único (regra nova); hook para `required: false` no RG (muda o admin sem pedido).

## R11 — Deploy e verificação

- **Decision**: Sem field, display ou placement novos. Sem `drush cex` obrigatório. Produção: código + `hook_update_N` `11142` na esteira `scripts/deploy-prod.sh` (`updb` → `cim` → `updb` → `cim` → `cr`). Verificação: script somente leitura `verify_088_cadastro_perfil_estudante.php` (lista de anos, ausência dos seis campos no código dos forms, subscriber sem redirect, fila de adaptação inerte) + roteiro do [quickstart](quickstart.md) no navegador, desktop e celular. PHPUnit unitário só se o helper de anos for extraído e o binário existir; o 087 já registrou `phpunit` ausente no ambiente local.
- **Rationale**: FR-034 pede ativação em produção sem passo manual no admin. Comportamento novo sobe por código; o hook cobre só o State da fila, que `cim` não limpa.
- **Alternatives considered**: Só `drush cr` sem hook (a fila pendente poderia disparar no cron); alterar YAML de field na mão (proibido e inócuo em prod com ignore).

## R12 — PRD

- **Decision**: Na implementação, atualização cirúrgica de `PRD.md` em UC-03, UC-04, §3.2 (campos do candidato e obrigatoriedade), §5.3 (`cadastro_adaptacao`) e na nota de `/cadastro/candidato` se ainda descrever o bloqueio.
- **Rationale**: A spec marca o guardião de escopo; o PRD ainda documenta o redirect do cadastro incompleto e a obrigatoriedade de curso, RG e matrícula.
- **Alternatives considered**: Adiar o PRD (quebra a governança da feature); reescrever o capítulo de usuários (fora do recorte cirúrgico).
