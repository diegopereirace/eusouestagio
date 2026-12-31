# Briefing técnico — 090 login por e-mail

Detalhes que não cabem na spec. Consultar no plano e na implementação.

## Decisões já tomadas

- Login por e-mail ou nome de usuário; o e-mail tem prioridade quando o valor digitado for o e-mail de uma conta.
- Cadastros de estudante e empresa sem o campo Nome de usuário.
- `users_field_data.name` continua obrigatório e único no Drupal, máximo 60 caracteres. O nome interno não pode ser cópia literal de e-mail longo.
- Contas existentes não têm o `name` reescrito.

## Abordagem

- Contrib `drupal/mail_login` 4.2.2 ou superior. Não reimplementar autenticação. Não alterar `core/` nem `vendor/`.
- Config alvo: `mail_login_enabled=1`, `mail_login_email_only=0`, `mail_login_case_sensitive=0`, rótulos em pt-BR (“E-mail ou nome de usuário”).
- Se o valor parecer e-mail e não houver conta com esse `mail`, autenticar pelo `name`. O `mail_login` 4.2.2 não faz esse retorno sozinho.
- Hook novo `11145` para ambientes em que `11143` já gravou e-mail exclusivo.
- Campo HTML do login permanece `name="name"`.
- Helper único gera `name` interno único até 60 caracteres a partir do e-mail (local-part sanitizada + sufixo se colidir).
- Hook `custom_configs_update_11143`: instalar `mail_login`, textos de `user.mail`. A config de e-mail exclusivo gravada por esse hook é corrigida no `11145`.
- Username antigo volta a autenticar; reavaliar `change own username` do moderador.
- Produção: `config_ignore=*`; YAML sozinho não aplica. Esteira `updb`.

## Superfície

- Login/alter: `custom_panel_form_user_login_form_alter`.
- Cadastros: `CandidatoRegistrationForm`, `EmpresaRegistrationForm`, `forms-validation.js`, `CandidatoDisponibilidadeController`.
- Perfil: `CandidatoEditForm`, `EmpresaEditForm`.
- Fallbacks de `getDisplayName()` / `user.name` listados no plano de conversa.
- `/user/register` anônimo → `/cadastro/candidato`.
- Admin: gerar `name` se vazio; o login aceita e-mail ou esse nome.
- Testes `drupalLogin()` podem autenticar pelo username ou pelo e-mail.

## Deploy origem

`composer require drupal/mail_login:^4.2`, habilitar, gravar config com e-mail ou username, `drush cex`, hooks 11143/11144/11145, `drush cr`.
