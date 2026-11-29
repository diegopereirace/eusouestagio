# Contract: CLI `scripts/deploy-prod.sh`

**Feature**: [spec.md](../spec.md) | **Data**: 2026-11-29  
**Consumidor**: operador humano via SSH  
**Produtor**: processo Bash em `/var/www/html`

## Invocação

```bash
cd /var/www/html
./scripts/deploy-prod.sh              # esteira completa
./scripts/deploy-prod.sh --dry-run    # pré-voo apenas
./scripts/deploy-prod.sh --rollback   # restaura último estado
./scripts/deploy-prod.sh --rollback --yes
```

Variável opcional: `DRUPAL_ROOT` (default `/var/www/html`).

## Exit codes

| Code | Significado |
|------|-------------|
| 0 | Sucesso (deploy, dry-run OK, ou rollback OK) |
| 1 | Falha de pré-voo / backup / passo da esteira / verificação |
| 2 | Uso inválido (flags conflitantes) |
| 3 | Rollback abortado (sem estado, confirmação negada, ou restore falhou) |

## Artefatos em `../backups/`

| Arquivo | Papel |
|---------|--------|
| `backup_eu_sou_estagio_<ts>.sql.gz` | Dump portão |
| `deploy-last-state.env` | `ROLLBACK_HASH`, `BACKUP_FILE`, `STARTED_AT` |
| `deploy.lock` | Lock com PID |
| `deploy_<ts>.log` | Log da execução |

## Sequência (modo deploy)

1. Adquirir lock  
2. Preflight (root, git limpo, settings sync dir, drush/composer/git)  
3. Backup + verificar gzip  
4. Gravar estado (hash HEAD atual + dump)  
5. `git fetch` → `checkout main` → `pull --ff-only origin main`  
6. `composer install --no-dev --optimize-autoloader`  
7. `drush config:import -y`  
8. `drush updatedb -y`  
9. `drush config:import -y`  
10. `drush cache:rebuild`  
11. Verificar HTTP 200 em `/` e `/quem-somos`  
12. Liberar lock  

Falha em qualquer passo após o estado gravado ⇒ imprimir instrução `./scripts/deploy-prod.sh --rollback` e exit ≠ 0.

## Sequência (`--rollback`)

1. Ler `deploy-last-state.env`  
2. Confirmar (`yes` / `--yes`)  
3. `git reset --hard $ROLLBACK_HASH`  
4. `composer install --no-dev --optimize-autoloader`  
5. `gunzip -c $BACKUP_FILE \| drush sql-cli`  
6. `drush cache:rebuild`  
7. Verificar rotas  

## Proibições

- `--force` no git; edição de `.env` / `settings.php` / `core/`  
- Rollback automático  
- Reexecução cega de `updatedb` em loop  

## Relação com 016

Este contrato **automatiza** o [runbook 016](../../016-deploy-producao-layout/contracts/deploy-runbook.md). Em divergência de detalhe histórico (merge `dev` no servidor), prevalece **ff-only em `main`** deste contrato.
