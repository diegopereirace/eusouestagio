# Data Model: Script seguro de deploy em produção

**Feature**: [spec.md](spec.md) | **Plan**: [plan.md](plan.md) | **Data**: 2026-11-29

Feature operacional: **não** cria entidades Drupal. O modelo descreve artefatos de execução do script e a máquina de estados — base do [contracts/deploy-script.md](contracts/deploy-script.md).

## Entidades

### 1. DeployRun

| Aspecto | Valor |
|---------|--------|
| Identidade | execução única do script (timestamp em log) |
| Modos | `deploy` \| `dry-run` \| `rollback` |
| Workdir | `DRUPAL_ROOT` (default `/var/www/html`) |
| Log | `../backups/deploy_<YYYYMMDD_HHMMSS>.log` |
| Exit codes | `0` sucesso; `1` falha operacional; `2` uso inválido; `3` rollback abortado |

### 2. BackupArtifact (portão)

| Aspecto | Valor |
|---------|--------|
| Path | `../backups/backup_eu_sou_estagio_<ts>.sql.gz` |
| Produção | `drush sql-dump --gzip` (somente modo `deploy`) |
| Validação | existe ∧ size > 0 ∧ `gzip -t` OK |
| Papel | RPO = início do deploy; input do rollback |
| Regra | falha ⇒ abort antes de mutações (FR-005) |

### 3. DeployState

| Campo | Tipo | Descrição |
|-------|------|-----------|
| `ROLLBACK_HASH` | string (git SHA) | `HEAD` no momento pré-mutação |
| `BACKUP_FILE` | path absoluto/relativo | dump gzip associado |
| `STARTED_AT` | ISO/local timestamp | início da janela |

| Aspecto | Valor |
|---------|--------|
| Persistência | `../backups/deploy-last-state.env` (`KEY=value`; **parse seguro**, sem `source`) |
| Momento de escrita | após backup OK, antes de `git pull` |
| Consumidor | modo `--rollback` |
| Cardinalidade | último estado sobrescreve o anterior |
| Validação na leitura | `ROLLBACK_HASH` = SHA-1 40 hex; `BACKUP_FILE` absoluto sob `../backups/` e `*.sql.gz` |
| Permissão | `0600` |

### 4. DeployLock

| Aspecto | Valor |
|---------|--------|
| Path | `../backups/deploy.lock` |
| Conteúdo | PID (inspeção); exclusão via `flock` no FD |
| Aquisição | `flock -n`; falha ⇒ abort (sem TOCTOU PID-only) |
| Liberação | trap EXIT/INT/TERM (`flock -u` + remove arquivo) |

### 5. ReleaseTarget (código)

| Aspecto | Valor |
|---------|--------|
| Branch | `main` |
| Operação | `fetch` + `checkout main` + `pull --ff-only origin main` |
| Dependências | `composer install --no-dev --optimize-autoloader` |
| Proibições | merge `dev` no servidor; `--force` |

### 6. DrupalPipeline

| Passo | Comando lógico |
|-------|----------------|
| 1 | `config:import -y` |
| 2 | `updatedb -y` |
| 3 | `config:import -y` |
| 4 | `cache:rebuild` |

Cada passo exige exit 0; falha ⇒ parar + hint de rollback (sem loop de `updb`).

### 7. VerifyProbe

| Rota | Critério |
|------|----------|
| `/` | HTTP **200** apenas (`curl -sI`, sem `-L`) |
| `/sobre-nos` | HTTP **200** apenas (canônico; `/quem-somos` → 301) |

Base: `SITE_BASE_URL` ou URI Drush; ausente/`http://default` ⇒ abort (sem skip).  
Aplicado ao fim de `deploy` e `rollback` bem-sucedidos; preflight de rollback também resolve a URI.

## Relacionamentos

```text
DeployRun (deploy)
  ├── adquire DeployLock
  ├── preflight (root, git limpo, sync dir)
  ├── cria BackupArtifact .............. portão
  ├── grava DeployState ................. hash + dump
  ├── aplica ReleaseTarget .............. ff-only main + composer
  ├── executa DrupalPipeline ............ cim → updb → cim → cr
  ├── VerifyProbe
  └── libera DeployLock

DeployRun (dry-run)
  └── preflight + plano impresso ........ sem Backup/State/mutações

DeployRun (rollback)
  ├── adquire DeployLock
  ├── preflight (tree, sync dir, bins, SITE_BASE_URL)
  ├── lê DeployState (parse seguro)
  ├── confirma (--yes ou prompt)
  ├── git reset --hard ROLLBACK_HASH
  ├── composer install
  ├── restore BackupArtifact → sql-cli
  ├── cache:rebuild
  └── VerifyProbe
```

## Máquina de estados

| Estado | Transição | Condição |
|--------|-----------|----------|
| `idle` | → `preflight` | invocação |
| `preflight` | → `aborted` | root errado / tree suja / sync dir / lock vivo / bins ausentes |
| `preflight` | → `planned` | `--dry-run` OK (fim) |
| `preflight` | → `backing_up` | modo deploy |
| `backing_up` | → `aborted` | dump inválido (nada mutado) |
| `backing_up` | → `state_saved` | gzip OK + `deploy-last-state.env` escrito |
| `state_saved` | → `code_updated` | ff-only + composer OK |
| `code_updated` | → `drupal_applied` | pipeline cim/updb/cim/cr OK |
| `drupal_applied` | → `verified` | probes HTTP 200 |
| `verified` | → `done` | lock liberado |
| qualquer após `state_saved` | → `failed_hint` | exit ≠ 0; imprime `--rollback` |
| `idle` | → `rolling_back` | `--rollback` + estado + confirmação |
| `rolling_back` | → `restored` | código+banco+cr+probes OK |
| `rolling_back` | → `aborted` | sem estado / confirmação negada / restore falhou (exit 3) |

## Regras de validação

| Regra | Enforcement |
|-------|-------------|
| Workdir fixo | abort fora de `/var/www/html` (ou `DRUPAL_ROOT` documentado) |
| Tree limpa | `git status --porcelain` vazio após auto-restore de `vendor/` e `scripts/deploy-prod.sh` |
| Sync dir | `config_sync_directory` resolve para `config/sync` |
| Backup portão | sem mutação se gzip falhar |
| Estado antes do pull | `deploy-last-state.env` pré-código |
| Fail-fast | `set -euo pipefail` + checagem explícita por passo |
| Sem secrets no Git | artefatos só em `../backups/`; script sem credenciais |
| Permissões | backups: `umask 077` / dir `700` / dump·state·log `600`; `vendor/`: `umask 022` + legível pelo Apache |
| Verify sem URI | abort (nunca skip) |

## Fora do modelo

- Entidades Drupal (nodes, blocks, config YAML) — inalteradas em estrutura por esta feature
- Conteúdo editorial criado na janela (perdido em rollback — RPO aceito)
- CI/CD, wrapper SSH local, modo manutenção
