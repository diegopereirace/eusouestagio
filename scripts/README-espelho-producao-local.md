# Espelhar banco de produção no Docker local

Objetivo: testar com dados reais **sem** alterar o PostgreSQL de produção (só leitura via dump SSH).

## Pré-requisitos

1. Docker Desktop: `docker compose up -d`
2. No **`.env` local** (copie de `.env.example`):
   - `EUSOU_SSH_HOST` e `EUSOU_SSH_KEY` (nunca commitar)
   - `EUSOU_LOCAL_MAIL_REROUTE=dieps1.0@gmail.com` — recomendado para todo e-mail de saída no container
   - ou só `EUSOU_LOCAL_ALERT_EMAIL` — alertas (`alert_recipients` / contato@ no banco importado)
3. `settings.php` local inclui `docker/php/settings.local-dev.php` quando `DRUPAL_DOCKER_LOCAL=1` (já previsto no template do repo).

## Comando

```powershell
docker compose up -d
./scripts/dump-prod-and-import-local.ps1
```

O script:

1. Roda `drush sql:dump` na VPS (`/var/www/html`, somente leitura do banco de prod)
2. Salva em `_db/dump_prod_<timestamp>.sql`
3. Recria o banco local e importa o dump
4. Roda `drush cr` no container

Apenas download do dump:

```powershell
./scripts/dump-prod-and-import-local.ps1 -SkipImport
```

## SMTP (igual à produção)

- **Mail System:** `SMTPMailSystem` + formatter `mime_mail` (`mailsystem.settings` no dump).
- **KingHost:** `smtp.kinghost.net`, porta **465**, **SSL**, usuário `contato@eusouestagio.com.br`, remetente `noreply@eusouestagio.com.br`.
- No Docker, `docker/php/settings.local-dev.php` define **`smtp_on: true`** (em produção o flag no active config pode estar `false`, mas o módulo SMTP é usado via Mail System).

Após import do dump, a **senha SMTP** vem do active config. Se precisar informar de novo (sem reimportar), use só no `.env` local:

```env
EUSOU_SMTP_PASSWORD=sua_senha_kinghost
```

Após o import, o script `dump-prod-and-import-local.ps1` chama `sync-smtp-password-to-env.ps1` (senha do dump → `.env`, sem exibir no terminal) e recria o container `drupal`.

Teste rápido:

```powershell
./scripts/test-smtp-local.ps1
```

Ou no admin: http://localhost:8082/admin/config/system/smtp/test

## E-mails no ambiente local

No banco importado, `alert_recipients` continua como em produção (`contato@eusouestagio.com.br`). Com `EUSOU_LOCAL_MAIL_REROUTE` ou `EUSOU_LOCAL_ALERT_EMAIL` no `.env`, o Drupal **ignora** esse destino no Docker e envia para o seu Gmail.

Reinicie o container após mudar o `.env`:

```powershell
docker compose up -d drupal
```

## Validar feature 083

- Login como moderador (conta de produção no dump)
- `http://localhost:8082/painel/moderador/candidatos/lista`
- Teste cadastro/candidatura e confira a caixa `dieps1.0@gmail.com` (assunto prefixado `[LOCAL]`)

## O que **não** faz

- Não sincroniza `sites/default/files` da VPS (imagens podem diferir)
- Não altera produção (dump + `rm` do arquivo temporário em `/tmp` na VPS)
- Não rode `deploy-prod.sh` contra este banco local pensando que é produção