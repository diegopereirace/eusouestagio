# Contract: CLI `scripts/deploy-prod.sh`

**Feature**: [spec.md](../spec.md) | **Data**: 2026-11-29  
**Consumidor**: operador humano via SSH  
**Produtor**: processo Bash em `/var/www/html`

## Invocação

```bash
cd /var/www/html
./scripts/deploy-prod.sh              # esteira completa (NÃO restaura banco)
./scripts/deploy-prod.sh --dry-run    # pré-voo apenas
./scripts/deploy-prod.sh --rollback   # DESTRUTIVO: código + banco do dump
./scripts/deploy-prod.sh --rollback --yes
./scripts/deploy-prod.sh --self-test  # testes locais (parse/flags; sem VPS)
```

**Banco:** o modo `deploy` apenas executa `drush sql-dump` (backup). Restore via `gunzip | drush sql-cli` existe **somente** em `--rollback`. Confirmação interativa do rollback exige a frase `RESTAURAR-BANCO` (ou `--yes`).

Variáveis opcionais:

| Variável | Default / papel |
|----------|-----------------|
| `DRUPAL_ROOT` | `/var/www/html` |
| `SITE_BASE_URL` | Origem pública **HTTPS** (ex.: `https://seusite.com.br`). **Obrigatória** se `drush status` devolver URI vazio ou `http://default`. |

## Exit codes

| Code | Significado |
|------|-------------|
| 0 | Sucesso (deploy, dry-run OK, rollback OK, ou self-test OK) |
| 1 | Falha de pré-voo / backup / passo da esteira / verificação |
| 2 | Uso inválido (flags conflitantes ou desconhecidas) |
| 3 | Rollback abortado (sem estado, confirmação negada, ou restore falhou) |

## Artefatos em `../backups/`

Permissões: diretório `0700`; dump, state e log `0600` (`umask 077` **só** nesses artefatos). Código/`vendor/` usam `umask 022` + chmod legível pelo Apache após `composer install` (evitar 500 por Permission denied em `autoload.php`).

| Arquivo | Papel |
|---------|--------|
| `backup_eu_sou_estagio_<ts>.sql.gz` | Dump portão |
| `deploy-last-state.env` | `ROLLBACK_HASH`, `BACKUP_FILE`, `STARTED_AT` (parse **seguro**, sem `source`) |
| `deploy.lock` | Lock via `flock` + PID para inspeção |
| `deploy_<ts>.log` | Log da execução |

## Sequência (modo deploy)

1. Adquirir lock (`flock`)  
2. Preflight (root; auto-restaura drift de `vendor/` + `scripts/deploy-prod.sh`; `fix_web_readable_vendor`; baseline HTTP 200; sync dir; bins; **SITE_BASE_URL**)  
3. Backup + verificar gzip + `chmod 600`  
4. Gravar estado (hash HEAD atual + dump)  
5. `git fetch` → `checkout main` → `pull --ff-only origin main`  
6. `composer install --no-dev --optimize-autoloader` + `fix_web_readable_vendor` (gate `www-data` lê `autoload.php`)  
7. Smoke HTTP 200 em `/` (retry 1× com re-fix de permissões; abort antes de mutações Drupal se falhar)  
8. `drush updatedb -y` (**antes** do cim — feature 071: ativa `config_ignore=*`)  
9. `drush config:import -y` (com ignore `*` **não** sobrescreve admin/active)  
10. `drush updatedb -y` (2ª)  
11. `drush config:import -y` (2ª)  
12. `drush cache:rebuild` + re-fix de permissões  
13. `scripts/ops/fix-public-files-writable.sh` — `sites/default/files` gravável pelo usuário web (upload editorial)  
14. Verificar **HTTP 200** (somente) em `/` e `/sobre-nos` — sem skip se URI ausente; redirects **não** contam como sucesso  
15. Cleanup: scrub de ruído + `fix_web_readable_vendor` + reafirma arquivos públicos (**sem** `git checkout vendor/`)  
16. Liberar lock  

Falha em qualquer passo após o estado gravado ⇒ imprimir instrução `./scripts/deploy-prod.sh --rollback` e exit ≠ 0.

## Sequência (`--rollback`)

1. Adquirir lock  
2. Preflight (mesmo subset: tree limpa, sync dir, bins, SITE_BASE_URL)  
3. Ler `deploy-last-state.env` com parse seguro (SHA-1 40 hex; `BACKUP_FILE` absoluto sob `../backups/`, sufixo `.sql.gz`)  
4. Confirmar (`yes` / `--yes`)  
5. `git reset --hard $ROLLBACK_HASH`  
6. `composer install --no-dev --optimize-autoloader`  
7. `gunzip -c $BACKUP_FILE \| drush sql-cli`  
8. `drush cache:rebuild`  
9. Verificar rotas (HTTP 200)  

## Proibições

- `--force` no git; edição de `.env` / `settings.php` / `core/`  
- Rollback automático  
- Reexecução cega de `updatedb` em loop  
- Aceitar verificação HTTP com skip, 301 ou 302 como sucesso  
- `source` do arquivo de estado  

## Relação com 016

Este contrato **automatiza** o [runbook 016](../../016-deploy-producao-layout/contracts/deploy-runbook.md). Em divergência de detalhe histórico (merge `dev` no servidor), prevalece **ff-only em `main`** deste contrato.
