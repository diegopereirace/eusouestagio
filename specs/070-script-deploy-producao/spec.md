# Feature Specification: Script seguro de deploy em produção

**Feature Directory**: `specs/070-script-deploy-producao`  
**Created**: 2026-11-29  
**Status**: Active  
**Input do usuário**: Simplificar o processo de atualização em produção de forma segura, com script Bash executável diretamente via SSH na VPS (fail-fast; rollback só sob flag explícita).

## Escopo

### Inclui

- Script Bash versionado `scripts/deploy-prod.sh` que encapsula a esteira normativa (backup → git → composer → cim → updb → cim → cr → verificação).
- Gates de segurança: root fixo, lock, working tree limpa, `config_sync_directory`, backup verificado, estado de rollback persistido.
- Modos `--dry-run` (só pré-voo) e `--rollback` (reversão explícita com confirmação).
- Documentação operacional (contrato CLI + quickstart) e ponte no runbook da feature 016.

### Fora

- Wrapper PowerShell/SSH local; CI/CD; deploy automático.
- Rollback automático em falha.
- Exceção parametrizada `updb` antes de `cim`.
- Modo manutenção / downtime planejado.
- Execução remota pelo agente de IA (acesso SSH exclusivo do operador).

## User Stories

### US1 — Deploy em um comando (P1)

**Given** o operador com SSH na VPS em `/var/www/html` e `main` já consolidada no remote, **When** executa `./scripts/deploy-prod.sh`, **Then** backup, código, composer, cim/updb/cim/cr e verificação mínima concluem em sequência com fail-fast; em sucesso as rotas `/` e `/sobre-nos` respondem HTTP 200.

### US2 — Pré-voo sem alterar (P1)

**Given** o mesmo ambiente, **When** executa `./scripts/deploy-prod.sh --dry-run`, **Then** os gates de pré-voo são avaliados e o plano de passos é impresso **sem** criar dump nem alterar código/banco.

### US3 — Rollback explícito (P1)

**Given** um deploy que falhou após alterações (estado em `../backups/deploy-last-state.env`), **When** o operador confirma `./scripts/deploy-prod.sh --rollback`, **Then** código, composer, banco e cache voltam ao ponto gravado e as rotas críticas respondem HTTP 200.

### US4 — Abort seguro no portão de backup (P1)

**Given** falha no dump (erro, vazio ou gzip inválido), **When** o script encerra, **Then** nenhuma alteração de código/banco/composer foi iniciada e a mensagem indica a causa.

## Requirements

- **FR-001**: Script exige workdir `/var/www/html` (ou `DRUPAL_ROOT` documentado) e aborta fora dele.
- **FR-002**: Lock em `../backups/deploy.lock` via `flock` impede deploys concorrentes (sem TOCTOU de PID-only).
- **FR-003**: Working tree git limpa (porcelain vazio) é pré-condição; senão abort. Drift operacional esperado de `vendor/` (pós-`composer install`/chmod) e de `scripts/deploy-prod.sh` (ex.: `chmod +x`) é auto-restaurado no pré-voo antes dessa checagem; sujeira em outros paths continua abortando.
- **FR-004**: Pré-voo valida que `config_sync_directory` resolve para `config/sync`.
- **FR-005**: Backup gzipado em `../backups/` é portão: existência, size > 0, `gzip -t`; falha ⇒ abort antes de git/composer/drush mutáveis.
- **FR-006**: Estado `ROLLBACK_HASH`, `BACKUP_FILE`, `STARTED_AT` gravado em `../backups/deploy-last-state.env` antes de alterar código; leitura no rollback por parse seguro (sem `source`).
- **FR-007**: Código via `git fetch` + `checkout main` + `pull --ff-only origin main` (sem merge de `dev` no servidor; sem `--force`).
- **FR-008**: Dependências via `composer install --no-dev --optimize-autoloader`.
- **FR-009**: Drupal: `config:import -y` → `updatedb -y` → `config:import -y` → `cache:rebuild`.
- **FR-010**: Cada passo exige exit 0; falha ⇒ parar, imprimir hash/dump e instrução de `--rollback`; não reexecutar `updb` em loop.
- **FR-011**: Verificação mínima: **somente** HTTP 200 em `/` e `/sobre-nos` (sem skip; 301/302 não bastam; `/quem-somos` é legado e responde 301). Base URL via Drush ou `SITE_BASE_URL` (HTTPS); URI ausente/`http://default` ⇒ abort.
- **FR-012**: `--rollback` roda preflight, lê o estado com parse seguro, exige confirmação explícita `RESTAURAR-BANCO` (ou `--yes`) e restaura código + banco + cache. Aviso obrigatório de perda de dados pós-backup. O modo `deploy` **nunca** restaura banco.
- **FR-018**: `config:import` no deploy sobrescreve config ativa com `config/sync` (ex.: status de blocos). Conteúdo editorial em entidades não é revertido pelo deploy normal; alterações de config só no admin de produção sem `cex` serão perdidas no próximo `cim`.
- **FR-013**: `--dry-run` não muta sistema.
- **FR-014**: Log em `../backups/deploy_<timestamp>.log` além do stdout; artefatos sensíveis com `umask 077` / `chmod 600` (dir backups `700`). `umask 077` **não** se aplica a `vendor/`/código web — após Composer, arquivos devem ser legíveis pelo usuário do Apache.
- **FR-017**: Após Composer, smoke HTTP 200 na home antes de `cim`/`updb`; se falhar, re-fix de permissões + 1 retry; ainda falhando ⇒ abort (sem mutar config/banco). Em falha ou sucesso, `fix_web_readable_vendor` deve deixar `www-data` lendo `autoload.php` e `vendor/bin/drush*` com `+x`.
- **FR-015**: Não edita `.env`, `settings.php`, `core/` nem altera `vendor/` fora do composer install.
- **FR-016**: `--self-test` valida parse de flags/estado e falha de verify sem URL, sem mutar produção.

## Success Criteria

- **SC-001**: Operador conclui deploy padrão com um único comando após SSH.
- **SC-002**: Falha de backup aborta com zero alterações de release.
- **SC-003**: Falha pós-alteração deixa instruções claras de rollback e estado recuperável em ≤ 15 min (RTO do contrato 016).
- **SC-004**: Reexecução bem-sucedida deixa site com rotas críticas HTTP 200 (verify não pode ser skipada).
- **SC-005**: `--dry-run` não cria arquivos de dump nem muda HEAD/banco.
- **SC-006**: `--self-test` exit 0 no ambiente de desenvolvimento (flags + parse seguro).

## Assumptions

- `main` no remote já contém o release a publicar (merge feito na origem).
- Operador humano executa o script; agente não usa SSH.
- Exceção histórica `updb` antes de `cim` (`11028`) já aplicada; fluxo padrão permanece cim→updb→cim.
- Diretório `../backups/` é criável pelo usuário do processo web/deploy.

## Dependencies

- Runbook normativo: `specs/016-deploy-producao-layout/contracts/deploy-runbook.md`.
- Regras: `drupal-deploy-configs.mdc`, `estagio-acesso-vps.mdc`.
