# Quickstart: dblog resistente a placeholder NULL (082)

## Origem (local / Docker)

```powershell
docker compose exec -T drupal vendor/bin/drush updb -y
docker compose exec -T drupal vendor/bin/drush cr
```

Esperado do hook `11122`: placeholders `NULL` em `watchdog` viram string; reexecução = `0` reparos.

Abrir `/admin/reports/dblog` autenticado. A lista deve renderizar mesmo com log antigo de reCAPTCHA.

## Produção (somente operador humano)

```bash
cd /var/www/html
git pull
bash scripts/deploy-prod.sh
```

Depois abrir `https://eusouestagio.com.br/admin/reports/dblog`. A página deve listar os logs, sem o erro genérico.
