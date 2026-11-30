# Research: Script seguro de deploy em produção

**Data**: 2026-11-29 | **Feature**: [spec.md](spec.md) | **Plan**: [plan.md](plan.md)

Spec sem `[NEEDS CLARIFICATION]`. Decisões abaixo resolvem o Technical Context e alinham o script ao runbook 016, às regras de deploy e à restrição de acesso VPS.

---

## R1 — Topologia Git no servidor: `ff-only origin main`

**Decision**: no servidor, `git fetch origin` → `git checkout main` → `git pull --ff-only origin main`. Sem merge de `origin/dev`, sem `--force`.

**Rationale**: o merge `main ← origin/dev` no runbook 016 histórico deslocava consolidação para a VPS e aumentava risco de conflito sob pressão. Com o fluxo atual, o release já está em `origin/main` antes do deploy (Assumption da spec). `ff-only` aborta se o remoto exigir merge não-fast-forward.

**Alternatives considered**: manter `git merge origin/dev` no servidor (016) — rejeitado pela spec 070; `git reset --hard origin/main` sem ff-only — apaga trabalho local não commitado sem o gate de working tree limpa; deploy por rsync/FTP — fora do contrato.

---

## R2 — Backup como portão bloqueante (inalterado vs. 016)

**Decision**: `drush sql-dump --result-file=../backups/backup_eu_sou_estagio_<ts>.sql --gzip`; validar existência, size > 0 e `gzip -t` **antes** de qualquer git/composer/drush mutável. Falha ⇒ exit ≠ 0 com zero alterações de release.

**Rationale**: FR-005 / SC-002; mesmo portão validado na 016. Destino fora do webroot evita exposição HTTP do dump.

**Alternatives considered**: dump só “best effort” depois do pull — rejeitado (janela sem ponto de restore); `pg_dump` direto — aceitável em princípio, mas `sql-dump` reutiliza credenciais do Drupal com menos parâmetros.

---

## R3 — Estado de rollback persistido com parse seguro

**Decision**: gravar `../backups/deploy-last-state.env` com `ROLLBACK_HASH`, `BACKUP_FILE`, `STARTED_AT` imediatamente após backup OK e **antes** de mutar código. `--rollback` lê com parser `KEY=value` (whitelist de chaves; SHA-1 40 hex; path absoluto sob `../backups/` e sufixo `.sql.gz`) — **nunca** `source`.

**Rationale**: FR-006/FR-012; anotações manuais se perdem. `source` permitiria RCE se o arquivo fosse adulterado no diretório de backups.

**Alternatives considered**: `source` do env — rejeitado (review de segurança); só log textual sem parse — rollback frágil; múltiplos estados empilhados — YAGNI.

---

## R4 — Lock por `flock` + PID legível

**Decision**: `flock -n` em FD fixo sobre `../backups/deploy.lock`; PID gravado no arquivo só para inspeção humana. Trap EXIT/INT/TERM libera o flock e remove o arquivo.

**Rationale**: FR-002; dois `cim`/`updb` simultâneos corrompem estado. `flock` elimina TOCTOU do padrão “checar PID → rm → echo PID”.

**Alternatives considered**: lock só por PID (`kill -0`) — rejeitado após review (race); `mkdir` atômico — válido, mas `flock` é idiomático em Linux/VPS.

---

## R5 — `--dry-run` estritamente não mutável

**Decision**: `--dry-run` executa preflight (root, git limpo, sync dir, binários) e imprime o plano de passos; **não** cria dump, lock de deploy mutável, estado, pull, composer nem drush mutáveis.

**Rationale**: FR-013 / SC-005; permite ensaio seguro antes da janela.

**Alternatives considered**: dry-run que cria dump “para medir tempo” — viola SC-005; dry-run que roda `cim --diff` — útil, mas fora do escopo mínimo desta entrega.

---

## R6 — Rollback explícito com confirmação e preflight

**Decision**: `--rollback` executa o mesmo preflight (tree limpa, sync dir, bins, SITE_BASE_URL), depois restaura `git reset --hard $ROLLBACK_HASH` → `composer install --no-dev --optimize-autoloader` → `gunzip -c $BACKUP_FILE | drush sql-cli` → `cache:rebuild` → verify HTTP 200. Exige confirmação interativa ou `--yes`. Sem auto-rollback em falha de deploy.

**Rationale**: FR-012; restore apaga mudanças editoriais da janela (RPO = início do deploy — aceito na 016). Preflight evita falhas opacas no meio do restore.

**Alternatives considered**: auto-rollback em qualquer exit ≠ 0 — rejeitado; rollback sem preflight — rejeitado após review.

---

## R7 — Ordem Drupal normativa (sem parametrizar exceção)

**Decision**: `config:import -y` → `updatedb -y` → `config:import -y` → `cache:rebuild`. Não há flag para inverter ordem (`updb` antes de `cim`).

**Rationale**: FR-009; exceção `11028` (para-empresas) já aplicada (Assumption). Parametrizar inverteria complexidade e risco operacional.

**Alternatives considered**: flag `--updb-first` — fora do escopo; detectar automaticamente bundles a remover — frágil e fora do YAGNI.

---

## R8 — Invocação Drush e workdir

**Decision**: exigir CWD/`DRUPAL_ROOT` = `/var/www/html` (default); Drush sempre via `php vendor/bin/drush.php`.

**Rationale**: FR-001; alinhado a `estagio-acesso-vps.mdc` e research R6 da 016 (bit de execução instável em `vendor/bin/drush`).

**Alternatives considered**: Drush global no PATH — dependência de ambiente; permitir qualquer workdir — aumenta chance de dump/cim no diretório errado.

---

## R9 — Verificação pós-esteira mínima (HTTP 200 obrigatório)

**Decision**: após sucesso da esteira (ou rollback), `curl -sI` (sem `-L`) em `/` e `/sobre-nos` exige **exatamente** HTTP 200. Base URL: `SITE_BASE_URL` (env) ou `drush status --fields=uri`; se vazio/`http://default` ⇒ **abort** (nunca skip). 301/302 não contam como sucesso (`/quem-somos` → 301 para `/sobre-nos` é esperado).

**Rationale**: FR-011 / SC-004; skip silencioso e aceite de redirect mascaravam site quebrado (achado de review).

**Alternatives considered**: pular curl se URI ausente — rejeitado; aceitar 301/302 — rejeitado; `-L` + código final — possível evolução, fora do mínimo atual (operador deve exportar origem HTTPS canônica).

---

## R10 — Agente sem SSH; operador humano

**Decision**: script versionado e documentado; execução remota **somente** pelo operador. Agente não usa `EUSOU_SSH_*`.

**Rationale**: regra `estagio-acesso-vps.mdc`; escopo “Fora” da spec.

**Alternatives considered**: wrapper PowerShell local que SSH — fora do escopo desta feature; CI/CD — fora.

---

## R11 — Permissões dos artefatos off-webroot

**Decision**: `umask 022` no processo (código web legível); `umask 077` pontual + `chmod 700/600` só em `../backups/` (dump, state, log). Após `composer install`, `fix_web_readable_vendor` garante `a+rX` em `vendor/`.

**Rationale**: dump contém dados de produção; reduz leitura por outros users no host.

**Alternatives considered**: confiar só no umask do operador — frágil.

---

## R12 — `--self-test` local

**Decision**: flag `--self-test` exercita exit codes de flags, parse seguro do state e falha de `http_check` sem URL — sem Drupal/VPS/SSH.

**Rationale**: review pediu cobertura mínima sem depender do agente na VPS.

**Alternatives considered**: só checklist manual — insuficiente para regressão de parse.
