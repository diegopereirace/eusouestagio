# Quickstart: Script de deploy em produção

**Feature**: [spec.md](spec.md) | **Plan**: [plan.md](plan.md) | **Contrato**: [contracts/deploy-script.md](contracts/deploy-script.md)

## Pré-requisitos

1. SSH do operador (`EUSOU_SSH_HOST` / `EUSOU_SSH_KEY` só no ambiente local).
2. Workdir `/var/www/html`; `settings.php` com `config_sync_directory = 'config/sync'`.
3. Release já em `origin/main`.
4. Origem pública resolvível: Drush URI **ou** `export SITE_BASE_URL=https://<host>` (obrigatório se URI for `http://default`).
5. Script presente no servidor (após o primeiro pull que o inclui). Preferir `bash scripts/deploy-prod.sh` (evita sujar o Git com `chmod +x`); o pré-voo já restaura drift de `vendor/` e do próprio script.

```bash
cd /var/www/html
git fetch origin && git checkout main && git pull --ff-only origin main
```

## Self-test local (sem VPS)

```bash
./scripts/deploy-prod.sh --self-test
```

Valida flags conflitantes, parse seguro do estado e falha de verify sem `SITE_BASE_URL`.

## Uso

```bash
cd /var/www/html

# Se necessário (Drush URI = http://default):
# export SITE_BASE_URL=https://seu-dominio.com.br

# Pré-voo (não altera código/banco; exige SITE_BASE_URL resolvível)
./scripts/deploy-prod.sh --dry-run

# Deploy completo
./scripts/deploy-prod.sh

# Se falhar após alterações
./scripts/deploy-prod.sh --rollback
```

Logs e dumps: `/var/www/backups/` (`../backups` a partir do Drupal root), permissões `700`/`600`.

## Verificação

- Exit code 0.
- `curl -sI https://<host>/` e `/sobre-nos` → **HTTP 200** (redirect sozinho não basta; `/quem-somos` é 301 legado).
- Log recente em `../backups/deploy_*.log`.

## Referência manual

Passos manuais equivalentes: [runbook 016](../016-deploy-producao-layout/contracts/deploy-runbook.md). Preferir sempre o script.
