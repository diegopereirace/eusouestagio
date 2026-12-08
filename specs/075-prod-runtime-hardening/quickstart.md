# Quickstart: Hardening runtime de produção (075)

Contrato operacional: [contracts/prod-runtime-runbook.md](contracts/prod-runtime-runbook.md).  
Script de verificação (leitura): `scripts/ops/prod-runtime-check.sh`.

## Origem (local / Docker)

```powershell
docker compose exec -T drupal vendor/bin/drush updb -y
docker compose exec -T drupal vendor/bin/drush cex -y
docker compose exec -T drupal vendor/bin/drush cr
```

Com `config_ignore=['*']`, o `cex` pode reportar “identical” mesmo após o hook. O sync versionado desta feature já espelha o estado canônico (`system.performance` max_age 3600; `core.extension` sem devel). Em destino o `updb` é a fonte da verdade.

Esperado do hook `11111`:

- `system.performance` → `cache.page.max_age = 3600`, preprocess CSS/JS TRUE
- `system.logging` → `error_level = hide` (o `settings.php` local ainda pode sobrescrever para `verbose` em runtime)
- `devel` / `devel_php` desinstalados se estavam enabled
- Reexecução = no-op

Verificações:

```powershell
docker compose exec -T drupal vendor/bin/drush config:get system.performance cache.page.max_age
docker compose exec -T drupal vendor/bin/drush pm:list --status=enabled --filter=devel
```

## Produção (somente operador humano)

1. Backup + alinhar `/var/www/html/sites/default/settings.php` com o bloco de produção de `settings.php.prod` (runbook §A).
2. PHP ini: `display_errors=Off`, `expose_php=Off`, OPcache on; reiniciar Apache (runbook §B).
3. Deploy:

```bash
cd /var/www/html
bash scripts/deploy-prod.sh
```

4. Verificar:

```bash
bash scripts/ops/prod-runtime-check.sh https://eusouestagio.com.br
```

Critérios: SC-001…SC-005 do [spec.md](spec.md).

## Nota local vs prod

| Ambiente | Erros na tela | Trusted hosts | max_age |
|----------|---------------|---------------|---------|
| Local (`settings.php`) | `verbose` (override) | não exigido | 3600 após hook |
| Prod (`settings.php` ← `.prod`) | `hide` | domínio canônico | 3600 após hook |
