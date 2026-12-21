# Contract: Runbook — runtime de produção (075)

**Audience**: operador humano na VPS.  
**Agent**: NÃO executa SSH.  
**Root**: `/var/www/html`  
**Drush**: `php vendor/bin/drush.php <cmd>`

## Pré-requisitos

- Acesso SSH do operador (`EUSOU_SSH_*` só no ambiente local do operador — nunca no Git).
- Backup recente do banco (a esteira `deploy-prod.sh` já faz dump no início).
- Código da feature `075` já no `main` (ou branch deployada).

---

## A. Alinhar `settings.php` ativo

```bash
cd /var/www/html
cp -a sites/default/settings.php "sites/default/settings.php.bak_$(date +%Y%m%d)"
```

Comparar com o template versionado e garantir no **ativo**:

```php
$settings['config_sync_directory'] = 'config/sync';
$settings['config_ignore_storage'] = 'active';
$config['system.logging']['error_level'] = 'hide';
$settings['trusted_host_patterns'] = [
  '^eusouestagio\.com\.br$',
  '^www\.eusouestagio\.com\.br$',
];
```

**Reverse proxy**: só descomentar `$settings['reverse_proxy']` / addresses / trusted headers se houver Nginx/CDN na frente. Stack atual = Apache direto — deixar comentado.

Segredos reCAPTCHA (se ainda não estiverem):

```php
$config['recaptcha.settings']['secret_key'] = '...';
$config['recaptcha_v3.settings']['secret_key'] = '...';
```

Permissões:

```bash
chmod 444 sites/default/settings.php
chown root:www-data sites/default/settings.php   # ajuste ao usuário do site se diferente
```

---

## B. PHP (produção apenas)

Editar o `php.ini` / conf.d ativo do Apache (`php -i | grep "Loaded Configuration"`):

```ini
display_errors = Off
display_startup_errors = Off
error_reporting = E_ALL
expose_php = Off
opcache.enable = 1
```

```bash
sudo systemctl restart apache2
php -i | grep -E 'display_errors|expose_php|opcache.enable'
```

Esperado: `display_errors => Off`, `expose_php => Off`, `opcache.enable => On`.

---

## C. Deploy / aplicar hook

Preferencial:

```bash
cd /var/www/html
bash scripts/deploy-prod.sh
```

Alternativa mínima (após `git pull` + composer já feitos):

```bash
php vendor/bin/drush.php updb -y
php vendor/bin/drush.php cr
```

Hook esperado: `custom_configs_update_11111`.

---

## D. Verificação

```bash
cd /var/www/html
bash scripts/ops/prod-runtime-check.sh https://eusouestagio.com.br
```

Manual equivalente:

```bash
php vendor/bin/drush.php config:get system.logging error_level
php vendor/bin/drush.php config:get system.performance cache.page.max_age
php vendor/bin/drush.php config:get system.performance css.preprocess
php vendor/bin/drush.php pm:list --status=enabled | grep -E 'devel|page_cache|dynamic_page_cache|big_pipe' || true
bash scripts/ops/fix-public-files-writable.sh --check
curl -sI https://eusouestagio.com.br/ | grep -iE 'x-drupal-cache|cache-control|x-generator|x-powered-by'
curl -sI https://eusouestagio.com.br/ | grep -iE 'x-drupal-cache|cache-control'
```

### Esperado

| Check | Valor |
|-------|--------|
| `error_level` | `hide` |
| `cache.page.max_age` | `3600` |
| preprocess CSS/JS | `1` / true |
| devel / devel_php | ausentes (enabled) |
| 2ª request `/` | `X-Drupal-Cache: HIT` (após warm) |
| `X-Powered-By` | ausente |
| UI formulário com erro | sem `Warning:` / path `modules/` |
| `sites/default/files` | usuário web grava em todos os diretórios (`fix-public-files-writable.sh --check`) |

### UI (SC-001)

Abrir cadastro/login em janela anônima, forçar erro de negócio (e-mail já usado / CAPTCHA). Modal deve listar só mensagens em português de validação — **sem** warning PHP.
