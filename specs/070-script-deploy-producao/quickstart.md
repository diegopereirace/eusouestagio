# Quickstart: Script de deploy em produção

**Feature**: [spec.md](spec.md) | **Contrato**: [contracts/deploy-script.md](contracts/deploy-script.md)

## Pré-requisitos

1. SSH do operador (`EUSOU_SSH_HOST` / `EUSOU_SSH_KEY` só no ambiente local).
2. Workdir `/var/www/html`; `settings.php` com `config_sync_directory = 'config/sync'`.
3. Release já em `origin/main`.
4. Script presente no servidor (após o primeiro pull que o inclui):

```bash
cd /var/www/html
git fetch origin && git checkout main && git pull --ff-only origin main
chmod +x scripts/deploy-prod.sh
```

## Uso

```bash
cd /var/www/html

# Pré-voo (não altera nada)
./scripts/deploy-prod.sh --dry-run

# Deploy completo
./scripts/deploy-prod.sh

# Se falhar após alterações
./scripts/deploy-prod.sh --rollback
```

Logs e dumps: `/var/www/backups/` (`../backups` a partir do Drupal root).

## Verificação

- Exit code 0.
- `curl -sI https://<host>/` e `/quem-somos` → HTTP 200.
- Log recente em `../backups/deploy_*.log`.

## Referência manual

Passos manuais equivalentes: [runbook 016](../016-deploy-producao-layout/contracts/deploy-runbook.md). Preferir sempre o script.
