# Quickstart: Config prod-owned (071)

## O que muda

Em **produção**, o `drush config:import` **não** reaplica o `config/sync` sobre a config ativa (`config_ignore` com `*`).

| Precisa mudar em prod | Como |
|----------------------|------|
| Número WhatsApp, blocos, views editados no admin | Editar no admin — **sobrevive** ao deploy |
| Feature estrutural nova | `hook_update_N` idempotente + código; sobe no `updb` |
| Bootstrap de ambiente zero | Ainda usa sync na instalação inicial; depois passa a prod-owned |

## Pré-requisito settings.php (prod)

No `settings.php` ativo (espelhar `settings.php.prod`):

```php
$settings['config_ignore_storage'] = 'active';
```

Assim a lista de ignore usada no `cim` é a da config ativa (hook `11103`), não um YAML antigo do sync.

## Deploy

O workflow GitHub **puxa `main` antes** de invocar o script (evita bash carregar esteira antiga com `cim` antes de `updb`). O script também se reinicia se `deploy-prod.sh` mudar no pull.

```bash
cd /var/www/html
export SITE_BASE_URL=https://eusouestagio.com.br
bash scripts/deploy-prod.sh --dry-run
bash scripts/deploy-prod.sh
```

Não use `--rollback` só porque um número/bloco “sumiu” no passado — isso restaura **banco** e apaga editorial.

### Se o WhatsApp voltou ao número do sync

O deploy antigo (script em memória antes do pull) pode ter importado `custom_configs.settings` do Git. Depois do fix:

1. Confirme ignore: `drush config:get config_ignore.settings ignored_config_entities`
2. Salve de novo o número em `/admin/config/system/ese`
3. Rode `drush cim -y` — o valor **deve permanecer**

## Verificar após o 1º deploy com 071

```bash
php vendor/bin/drush.php pm:list --filter=config_ignore --status=enabled
php vendor/bin/drush.php config:get config_ignore.settings
# Edite WhatsApp no admin, depois:
php vendor/bin/drush.php config:import -y
php vendor/bin/drush.php config:get custom_configs.settings whatsapp_number
# Deve permanecer o valor do admin
```

## Allowlist

Vazia. Exceção futura (“esta config do Git deve ganhar sempre”) = nova spec + entrada documentada.
