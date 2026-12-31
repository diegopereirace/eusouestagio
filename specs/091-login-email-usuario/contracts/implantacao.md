# Contrato de implantação — 091

## O que o deploy altera

- `mail_login.settings`: login por e-mail **ou** nome de usuário (`mail_login_email_only=0`), rótulos duais no login, recuperação ainda rotulada como e-mail.
- Resolvedor de identificador, decorador de `user.auth` e validadores de `/user/login` e `/user/password`.
- Textos do card de login em `custom_panel`.
- Ajuda administrativa do nome interno.
- Script `verify_091_login_email_usuario.php` e ajuste da asserção de `email_only` em `verify_090_login_email.php`.
- `PRD.md` (UC-03, dependência `mail_login`, rota `/user/login`).
- `config/sync/mail_login.settings.yml` via `drush cex` na origem.

Cadastros, geração de nome interno, fallback visível, `user.mail` e views da 090 permanecem.

## Schema

Último hook atual: `custom_configs_update_11144`. Esta feature adiciona `custom_configs_update_11145`, idempotente. Não reescreve `name` nem `mail` de contas.

## Origem (local)

```text
docker compose exec -T drupal vendor/bin/drush updb -y
docker compose exec -T drupal vendor/bin/drush cex -y
docker compose exec -T drupal vendor/bin/drush cr
docker compose exec -T drupal vendor/bin/drush php:script modules/custom/custom_configs/scripts/verify_091_login_email_usuario.php
docker compose exec -T drupal vendor/bin/drush php:script modules/custom/custom_configs/scripts/verify_090_login_email.php
```

O `cex` entra no commit só se `mail_login.settings.yml` mudar. Não editar o YAML à mão para inventar a config.

## Destino (produção)

O operador, em `/var/www/html` (o agente não usa SSH):

```bash
bash scripts/deploy-prod.sh
php vendor/bin/drush.php php:script modules/custom/custom_configs/scripts/verify_091_login_email_usuario.php
```

`config_ignore=*` torna o `cim` no-op sobre a config ativa. O hook `11145` grava o login dual no destino. Sem passo no admin.

Antes do deploy, a conta ativa sem e-mail continua podendo entrar pelo nome de usuário.

## `verify_091_login_email_usuario.php` (somente leitura)

Falha se:

- `mail_login` estiver ausente ou `mail_login_enabled` não for 1;
- `mail_login_email_only` não for 0;
- `mail_login_case_sensitive` não for 0;
- o `buildForm` do login não mostrar rótulo e texto de apoio com e-mail ou nome de usuário, e-mail primeiro;
- o `#maxlength` do login for menor que 254;
- o `buildForm` da recuperação não pedir e-mail;
- os cadastros públicos voltarem a montar Nome de usuário;
- `user.mail` de cadastro, admin ou ativação voltar a instruir `usuário: [user:name]`;
- o resolvedor, diante de um e-mail e de um nome iguais em contas distintas, não escolher a conta do e-mail.

Não cria usuário, não autentica sessão e não dispara e-mail de recuperação. A colisão pode ser simulada em memória, sem gravar conta.
