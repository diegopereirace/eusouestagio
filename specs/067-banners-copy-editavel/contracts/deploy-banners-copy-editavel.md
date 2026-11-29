# Deploy: banners copy/CTAs editáveis

## Pré-requisito

`settings.php` ativo alinhado a `settings.php.prod` com `$settings['config_sync_directory'] = 'config/sync'`.

## Receita destino

```text
git pull
php vendor/bin/drush.php cim -y
php vendor/bin/drush.php updb -y
php vendor/bin/drush.php cim -y
php vendor/bin/drush.php cr
```

- `cim` importa storages/instances/form display do CT `banners`.
- `updb` (`custom_configs_update_11097`) ensure defensivo + fill-if-empty nos UUIDs QS / PE 1º / Estudantes.
- 2ª `cim` cobre displays/placements que dependam de UUIDs pós-hook.
- Sem passos manuais no admin.

## Seeds (fill-if-empty)

| Local | UUID | Campos |
|---|---|---|
| quem_somos | `e9f0a1b2-c3d4-4e5f-8690-1234567890ab` | tag, 2 partes título, lead, 2 links |
| para_empresas (1º) | `a1b2c3d4-e5f6-4789-a012-34567890abcd` | título a11y + 2 links |
| para_estudantes | `c3d4e5f6-a7b8-4901-c234-567890abcdef` | título a11y + 2 links |
