# Research: Login por e-mail ou nome de usuário

Estado conferido em 2026-12-31. Scaffolding Spec Kit (`.specify/scripts`, constitution, templates, `.specify/extensions.yml`) ausente; gates derivados das regras do repositório. Local: Drupal 11.5.1, PHP 8.4, PostgreSQL, `mail_login` 4.2.2 habilitado, schema `custom_configs` = `11144`, `verify_mail = 1`. `verify_090_login_email.php` retornou OK. Contas locais: 36; zero colisão atual entre e-mail de uma conta e nome de usuário de outra; zero nome com `@`; uma conta ativa sem e-mail; zero e-mail acima de 60 caracteres; zero duplicata de `mail` ou `name` ignorando maiúsculas.

## R1 — Autenticação dual com prioridade ao e-mail

- **Decision**: Manter `drupal/mail_login` ^4.2 (já em `composer.json`, versão instalada 4.2.2). Gravar `mail_login_enabled=1`, `mail_login_email_only=0`, `mail_login_case_sensitive=0`. Complementar no custom a resolução do identificador: primeiro o e-mail da conta, sem distinguir maiúsculas; se nenhum e-mail coincidir, o nome de usuário, também sem distinguir maiúsculas. A conta dona do e-mail vence a conta que use o mesmo texto como nome.
- **Rationale**: Contrib first (PRD §4.4). A 090 deixou o login só por e-mail. A spec 091 pede os dois identificadores, com o e-mail na frente (FR-001–FR-003, FR-018). O `mail_login` 4.2.2, com `email_only=0`, tenta o nome quando o e-mail exato falha, mas: (1) se o valor parece e-mail, `lookupAccount()` não cai no nome; (2) a busca de `name` usa igualdade, e no PostgreSQL isso diferencia maiúsculas; (3) o validador do formulário busca o `mail` exato antes do nome, então um e-mail com capitalização diferente pode perder para o nome de outra conta.
- **Alternatives considered**: Só ligar `email_only=0` — insuficiente no PostgreSQL e no fallback de `lookupAccount`. Reimplementar `user.auth` inteiro — recusado; o complemento só resolve a conta e devolve a checagem de senha ao serviço já decorado. Patch em `modules/contrib/mail_login` — recusado; contrib permanece intacto.

## R2 — Onde aplicar a resolução

- **Decision**: Um resolvedor único em `custom_configs` (junto de `AccountIdentity`). Ele alimenta: (1) um decorador externo de `user.auth`, para `lookupAccount()` / autenticação fora do formulário; (2) um validador em `/user/login` que relê o valor original do POST, resolve a conta, autentica a senha e grava `uid` (e o identificador de flood) depois do validador do `mail_login` e antes de `::validateFinal`.
- **Rationale**: O formulário de login valida em três tempos: `::validateAuthentication`, `mail_login_validate_authentication`, `::validateFinal`. Corrigir só o decorador deixa o validador do contrib capaz de regravar `uid` errado. Relê o POST porque o contrib pode ter trocado o campo `name` pelo nome canônico no meio do caminho. Os pesos de `mail_login`, `custom_panel` e `custom_configs_users` são 0; a ordem dos hooks não é contrato. O validador final não depende dessa ordem.
- **Alternatives considered**: Confiar na ordem dos `hook_form_alter` — frágil. Trocar o campo `name` pelo nome canônico antes do contrib — falha se esse nome for um e-mail válido de outra conta.

## R3 — Comprimento do campo de login

- **Decision**: No alter do login, elevar `#maxlength` do campo de identificação para 254 (o mesmo teto da recuperação de senha).
- **Rationale**: `UserLoginForm` limita o campo a `USERNAME_MAX_LENGTH` (60). O e-mail da conta pode ter até 254. Sem esse ajuste, um e-mail longo não entra, o que quebra FR-001. Hoje nenhuma conta local passa de 60; a regra vale para cadastros futuros.
- **Alternatives considered**: Manter 60 — recusado; o identificador preferencial é o e-mail.

## R4 — Textos do login

- **Decision**: Rótulo `E-mail ou nome de usuário`. Texto de apoio visível: `Informe o e-mail da conta. Quem souber o nome de usuário também pode usá-lo.` Placeholder no mesmo sentido, com o e-mail citado primeiro. Gravar esses textos também em `mail_login.settings` (`mail_login_username_title` / `mail_login_username_description`) e repetir no alter de `custom_panel`, que hoje força `E-mail`.
- **Rationale**: FR-004 e FR-015 pedem rótulo e texto de apoio visíveis. Com `email_only=0`, o contrib usa o par `username_*`, não o par `email_only_*`. O alter do painel hoje zera a descrição e recoloca o rótulo da 090.
- **Alternatives considered**: Só o placeholder — a spec exige rótulo e texto de apoio. Deixar o contrib sozinho — o painel sobrescreve o formulário.

## R5 — Recuperação somente pelo e-mail

- **Decision**: Em `/user/password`, manter rótulo, descrição e placeholder de e-mail. Validação customizada: valor que não for e-mail válido é recusado com erro no campo; valor com formato de e-mail busca só o `mail`, sem distinguir maiúsculas, e nunca cai no `name`. Os títulos de recuperação em `mail_login.settings` permanecem `E-mail`, inclusive os pares `password_reset_username_*`, porque com `email_only=0` o contrib passa a ler esse par.
- **Rationale**: FR-005, SC-007 e SC-008. O core `UserPasswordForm` ainda carrega por `name` quando o `mail` falha. A 090 só trocou o rótulo. A clarificação exige recusa explícita do nome de usuário, não a mensagem genérica de privacidade do core.
- **Alternatives considered**: Ligar `email_only=1` só para a recuperação — o flag é global e desligaria o nome no login. Aceitar o nome na recuperação — fora da spec.

## R6 — Cadastros, nome interno e contas existentes

- **Decision**: Não devolver o campo Nome de usuário aos cadastros públicos. Manter `AccountIdentity::internalNameFromMail()`, o presave que gera `name` vazio, a disponibilidade só por e-mail e o redirecionamento de `/user/register` anônimo. Não reescrever `name` de contas existentes. A permissão `change own username` continua ausente no moderador. Nos perfis de estudante e de empresa, o aviso de que o e-mail é o acesso permanece.
- **Rationale**: FR-007–FR-011 e o fora de escopo da spec. A 090 já entregou essa superfície; a 091 só impede regressão.
- **Alternatives considered**: Voltar a pedir o nome no cadastro — recusado. Reexpor o nome nos perfis — recusado.

## R7 — E-mails de conta e nome visível

- **Decision**: Manter `user.mail` ensinando `e-mail: [user:mail]`. Manter o fallback visível nome completo / nome fantasia / e-mail. Ajustar só o texto administrativo do nome interno: o acesso pode ser pelo e-mail ou por esse nome.
- **Rationale**: FR-016. Admin e moderador são o público principal do nome de usuário (FR-017); o e-mail de estudante e de empresa continua sem pedir esse nome. A troca de e-mail no perfil continua valendo para o próximo login (FR-012); o nome antigo, se ainda existir, continua autenticando essa conta.
- **Alternatives considered**: Passar os e-mails a citar o nome de usuário — recusado na clarificação.

## R8 — Deploy

- **Decision**: Hook idempotente `custom_configs_update_11145`. Ambientes em que `11143`/`11144` já gravaram `email_only=1` recebem o login dual por este hook. O hook não desinstala `mail_login`, não reescreve `user.mail` já alinhado e não devolve `change own username`. Origem: `drush updb`, `drush cex` de `mail_login.settings`, `drush cr`. Produção: `scripts/deploy-prod.sh`; YAML sozinho não aplica com `config_ignore=*`.
- **Rationale**: Feature 071 e `drupal-deploy-configs.mdc`. `11143` já rodou no local; reexecutá-lo não é o veículo da 091.
- **Alternatives considered**: Editar o corpo do `11143` — ambientes que já o executaram não rodariam de novo. Aplicar só no admin — proibido como etapa de deploy.

## R9 — Verificação

- **Decision**: Script novo `verify_091_login_email_usuario.php`, somente leitura. Ajustar em `verify_090_login_email.php` a asserção `mail_login_email_only === 1` para o estado dual, para a suíte da 090 não falhar depois da 091. Cadastros sem nome de usuário, textos de e-mail e views da 090 continuam cobertos.
- **Rationale**: O verify da 090 descreve o produto anterior. A 091 muda essa regra de propósito.
- **Alternatives considered**: Deixar o verify 090 vermelho — ruído na regressão. PHPUnit — o binário não é o gate deste repositório.

## R10 — Fora do desenho

Permanecem: destino pós-login da 077, CAPTCHA, flood, card visual da 035, senha definida depois do cadastro (088/089), fallbacks de nome visível da 090, views administrativas que já mostram o e-mail.
