#!/usr/bin/env bash
# deploy-prod.sh — Esteira segura de deploy Drupal 11 em produção (VPS).
# Contrato: specs/070-script-deploy-producao/contracts/deploy-script.md
# Uso (na VPS): cd /var/www/html && ./scripts/deploy-prod.sh [--dry-run|--rollback] [--yes]
#
# Agente de IA NÃO deve executar este script via SSH.

set -euo pipefail
# umask permissivo no código web (Apache/www-data precisa ler vendor/).
# Artefatos sensíveis em ../backups/ recebem umask 077 / chmod 600 pontuais.
umask 022

readonly DEFAULT_DRUPAL_ROOT="/var/www/html"
DRUPAL_ROOT_SET_BY_ENV=0
if [[ -n "${DRUPAL_ROOT:-}" ]]; then
  DRUPAL_ROOT_SET_BY_ENV=1
else
  DRUPAL_ROOT="$DEFAULT_DRUPAL_ROOT"
fi

# Override opcional da origem pública (HTTPS). Capturado antes de reutilizar o nome internamente.
SITE_BASE_URL_FROM_ENV="${SITE_BASE_URL:-}"
SITE_BASE_URL=""

MODE="deploy"   # deploy | dry-run | rollback | self-test
ASSUME_YES=0
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"

BACKUPS_DIR=""
LOCK_FILE=""
STATE_FILE=""
LOG_FILE=""
ROLLBACK_HASH=""
BACKUP_FILE=""
LOCK_FD=""

usage() {
  cat <<'EOF'
Uso: ./scripts/deploy-prod.sh [--dry-run | --rollback] [--yes]
     ./scripts/deploy-prod.sh --self-test

  (sem flags)   Esteira: backup → git → composer → updb → cim → updb → cim → cr → verify
                NÃO restaura banco. cim não sobrescreve admin (config_ignore *).
  --dry-run     Só pré-voo; não altera código/banco
  --rollback    DESTRUTIVO: restaura código+banco do backup do último deploy
                (perde alterações do cliente feitas após o dump). Só sob decisão explícita.
  --yes         Confirma rollback sem prompt interativo
  --self-test   Testes locais de parse/flags/estado (sem Drupal/VPS)

Variáveis:
  DRUPAL_ROOT     Default: /var/www/html
  SITE_BASE_URL   Origem pública HTTPS (obrigatória se drush uri for vazio/http://default)
EOF
}

log() {
  local msg="[$(date '+%Y-%m-%d %H:%M:%S')] $*"
  echo "$msg"
  if [[ -n "${LOG_FILE}" && -f "$LOG_FILE" && -w "$LOG_FILE" ]]; then
    echo "$msg" >>"$LOG_FILE" || true
  elif [[ -n "${LOG_FILE}" && -n "${BACKUPS_DIR}" && -w "${BACKUPS_DIR}" ]]; then
    echo "$msg" >>"$LOG_FILE" || true
  fi
}

die() {
  log "ERRO: $*"
  exit 1
}

harden_file() {
  local f="$1"
  [[ -f "$f" ]] || return 0
  chmod 600 "$f" 2>/dev/null || true
}

print_rollback_hint() {
  log "---"
  log "Deploy interrompido. Estado gravado (se existir):"
  log "  Hash:   ${ROLLBACK_HASH:-'(não definido)'}"
  log "  Backup: ${BACKUP_FILE:-'(não definido)'}"
  log "ATENÇÃO: o deploy NORMAL NÃO restaura banco. Só --rollback faz isso."
  log "ATENÇÃO: --rollback APAGA no banco tudo que o cliente alterou DEPOIS do backup"
  log "  (conteúdo, configs no admin, usuários, etc.). Use só se o site estiver irrecuperável."
  log "Antes de rollback: tente permissões de vendor/, drush cr, logs Apache."
  log "Rollback explícito (destrutivo):"
  log "  ./scripts/deploy-prod.sh --rollback"
  log "---"
}

acquire_lock() {
  mkdir -p "$BACKUPS_DIR"
  chmod 700 "$BACKUPS_DIR" 2>/dev/null || true

  # FD fixo + flock exclusivo (evita TOCTOU do lock só por PID).
  exec 200>"$LOCK_FILE"
  LOCK_FD=200
  if ! flock -n 200; then
    local holder
    holder="$(tr -d '\r\n' <"$LOCK_FILE" 2>/dev/null || echo '?')"
    die "Outro deploy em andamento (lock holder: ${holder:-?}). Lock: $LOCK_FILE"
  fi
  # Reescreve PID para inspeção humana; o flock permanece no inode via FD 200.
  printf '%s\n' "$$" >"$LOCK_FILE"
  harden_file "$LOCK_FILE"
  trap 'release_lock' EXIT INT TERM
}

release_lock() {
  if [[ -n "${LOCK_FD:-}" ]]; then
    flock -u 200 2>/dev/null || true
    exec 200>&- 2>/dev/null || true
    LOCK_FD=""
  fi
  if [[ -n "${LOCK_FILE}" && -f "$LOCK_FILE" ]]; then
    rm -f "$LOCK_FILE"
  fi
}

drush() {
  php vendor/bin/drush.php "$@"
}

# curl imprime %{http_code}=000 e sai !=0 em timeout/DNS; o antigo `|| echo 000`
# concatenava e gerava o falso código 000000.
http_code() {
  local url="$1"
  local timeout="${2:-30}"
  local code=""
  code="$(curl -sI -o /dev/null -w '%{http_code}' --max-time "$timeout" "$url" 2>/dev/null || true)"
  if [[ "$code" =~ ^[0-9]{3}$ ]]; then
    printf '%s' "$code"
  else
    printf '000'
  fi
}

http_code_retry() {
  local url="$1"
  local attempts="${2:-5}"
  local delay="${3:-3}"
  local timeout="${4:-30}"
  local code="000"
  local i
  for ((i = 1; i <= attempts; i++)); do
    code="$(http_code "$url" "$timeout")"
    if [[ "$code" == "200" ]]; then
      printf '%s' "$code"
      return 0
    fi
    if ((i < attempts)); then
      log "HTTP $code em $url (tentativa $i/$attempts); nova tentativa em ${delay}s" >&2
      sleep "$delay"
    fi
  done
  printf '%s' "$code"
}

# Envio em massa no primeiro request HTTP estoura o --max-time da verificação.
# A esteira dispara o aviso pendente via Drush, fora do Apache.
process_pending_cadastro_mail() {
  log "=== Aviso de cadastro pendente (CLI) ==="
  local module_ok=""
  module_ok="$(drush php:eval 'echo \Drupal::moduleHandler()->moduleExists("custom_configs_users") ? "yes" : "no";' 2>/dev/null | tr -d '\r' || true)"
  if [[ "$module_ok" != "yes" ]]; then
    log "AVISO: custom_configs_users indisponível — pulando envio CLI"
    return 0
  fi

  local out=""
  if ! out="$(drush php:eval '
    if (!\Drupal::hasService("custom_configs_users.cadastro_adaptacao_mailer")) {
      echo "serviço ausente";
    }
    elseif (!(bool) \Drupal::state()->get("custom_configs_users.cadastro_adaptacao_pendente")) {
      echo "sem aviso pendente";
    }
    else {
      echo \Drupal::service("custom_configs_users.cadastro_adaptacao_mailer")->process();
    }
  ' 2>&1)"; then
    log "AVISO: envio CLI do aviso de cadastro falhou: ${out:-sem saída}"
    return 0
  fi
  log "OK aviso de cadastro: ${out:-sem saída}"
}

resolve_paths() {
  local configured_root="$DRUPAL_ROOT"

  # Sem override explícito, só aceita o caminho canônico de produção.
  if [[ "$DRUPAL_ROOT_SET_BY_ENV" -ne 1 && "$configured_root" != "$DEFAULT_DRUPAL_ROOT" ]]; then
    die "Recusando root $configured_root (esperado $DEFAULT_DRUPAL_ROOT). Exporte DRUPAL_ROOT só se for override consciente."
  fi
  if [[ "$DRUPAL_ROOT_SET_BY_ENV" -eq 1 && "$configured_root" != "$DEFAULT_DRUPAL_ROOT" ]]; then
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] AVISO: override DRUPAL_ROOT=$configured_root" >&2
  fi

  if [[ ! -d "$configured_root" ]]; then
    die "DRUPAL_ROOT inexistente: $configured_root"
  fi
  cd "$configured_root"
  DRUPAL_ROOT="$(pwd -P)"

  if [[ ! -f "$DRUPAL_ROOT/index.php" || ! -f "$DRUPAL_ROOT/composer.json" ]]; then
    die "Não parece um Drupal root válido: $DRUPAL_ROOT"
  fi
  BACKUPS_DIR="$(cd "$DRUPAL_ROOT/.." && pwd -P)/backups"
  LOCK_FILE="$BACKUPS_DIR/deploy.lock"
  STATE_FILE="$BACKUPS_DIR/deploy-last-state.env"
  LOG_FILE="$BACKUPS_DIR/deploy_${TIMESTAMP}.log"
  mkdir -p "$BACKUPS_DIR"
  chmod 700 "$BACKUPS_DIR" 2>/dev/null || true
  : >>"$LOG_FILE"
  harden_file "$LOG_FILE"
}

check_config_sync_directory() {
  local settings="$DRUPAL_ROOT/sites/default/settings.php"
  [[ -f "$settings" ]] || die "settings.php não encontrado: $settings"

  # Parse em bash puro (evita armadilhas de $ / aspas no grep -E e \s no sed GNU).
  # Aceita aspas simples ou duplas; ignora comentários # e //; tolera CRLF.
  local sync_dir="" line trimmed
  while IFS= read -r line || [[ -n "$line" ]]; do
    line="${line%$'\r'}"
    trimmed="${line#"${line%%[![:space:]]*}"}"
    case "$trimmed" in
      ''|\#*|//*|\**|/\**) continue ;;
    esac
    if [[ "$trimmed" =~ ^\$settings\[\'config_sync_directory\'\][[:space:]]*=[[:space:]]*\'([^\']+)\' ]] \
      || [[ "$trimmed" =~ ^\$settings\[\"config_sync_directory\"\][[:space:]]*=[[:space:]]*\"([^\"]+)\" ]] \
      || [[ "$trimmed" =~ ^\$settings\[\'config_sync_directory\'\][[:space:]]*=[[:space:]]*\"([^\"]+)\" ]] \
      || [[ "$trimmed" =~ ^\$settings\[\"config_sync_directory\"\][[:space:]]*=[[:space:]]*\'([^\']+)\' ]]; then
      sync_dir="${BASH_REMATCH[1]}"
    fi
  done <"$settings"

  if [[ -z "$sync_dir" ]]; then
    die "Não foi possível ler \$settings['config_sync_directory']. Alinhe settings.php a settings.php.prod (config/sync)."
  fi

  local abs
  if [[ "$sync_dir" = /* ]]; then
    abs="$sync_dir"
  else
    abs="$DRUPAL_ROOT/$sync_dir"
  fi

  if [[ "$sync_dir" == "config/sync" || "$abs" == */config/sync ]]; then
    [[ -d "$abs" ]] || die "Diretório de sync inexistente: $abs"
    log "OK config_sync_directory=$sync_dir"
    return 0
  fi

  die "config_sync_directory='$sync_dir' (esperado config/sync). Corrija settings.php antes do deploy."
}

# Impede que o settings.php ativo da VPS carregue o atalho de desempenho do Docker local
# (php storage em /var/cache/drupal-runtime e skip_permissions_hardening).
check_no_local_docker_settings() {
  local settings="$DRUPAL_ROOT/sites/default/settings.php"
  local marker
  for marker in \
    'settings.performance.php' \
    'drupal-runtime' \
    'skip_permissions_hardening' \
    'DRUPAL_DOCKER_LOCAL'
  do
    if grep -qF "$marker" "$settings"; then
      die "settings.php de produção contém ajuste só do Docker local (${marker}). Use settings.php.prod; não copie o settings.php da máquina de desenvolvimento."
    fi
  done
  log "OK settings.php sem ajustes do Docker local"
}

resolve_site_base_url() {
  local uri=""
  if [[ -n "$SITE_BASE_URL_FROM_ENV" ]]; then
    uri="$SITE_BASE_URL_FROM_ENV"
    log "OK SITE_BASE_URL via ambiente"
  else
    uri="$(drush status --fields=uri --format=string 2>/dev/null | tr -d '\r' || true)"
  fi

  if [[ -z "$uri" || "$uri" == "http://default" ]]; then
    die "SITE_BASE_URL não resolvida (drush uri vazio/http://default). Exporte SITE_BASE_URL=https://<host-publico>."
  fi

  SITE_BASE_URL="${uri%/}"
  log "OK site URI: $SITE_BASE_URL"
}

# Remove ruído recorrente de deploys anteriores (não toca arquivos rastreados).
scrub_deploy_noise() {
  # Composer sem plugins deixa pacotes Drupal em vendor/drupal/<pkg> (errado;
  # o certo é modules/contrib|themes/contrib|core). Só scaffold é versionado ali.
  if [[ -d vendor/drupal ]]; then
    local cleaned
    cleaned="$(git clean -fd -- vendor/drupal 2>&1 || true)"
    if [[ -n "$cleaned" ]]; then
      log "OK scrub leftovers untracked em vendor/drupal"
    fi
  fi
  if [[ -f index.nginx-debian.html ]]; then
    rm -f index.nginx-debian.html
    log "OK removido index.nginx-debian.html"
  fi
}

# Remove .git/index.lock órfão (crash de git/deploy anterior). Nunca remove se
# algum processo ainda mantém o arquivo aberto.
clear_stale_git_index_lock() {
  local lock="$DRUPAL_ROOT/.git/index.lock"
  [[ -e "$lock" ]] || return 0

  if command -v fuser >/dev/null 2>&1 && fuser "$lock" >/dev/null 2>&1; then
    die "Git index.lock em uso por outro processo ($lock). Finalize o outro git/deploy e tente de novo."
  fi
  if command -v lsof >/dev/null 2>&1 && lsof "$lock" >/dev/null 2>&1; then
    die "Git index.lock em uso por outro processo ($lock). Finalize o outro git/deploy e tente de novo."
  fi

  log "Removendo .git/index.lock órfão ($lock)"
  rm -f "$lock" || die "Não foi possível remover $lock"
}

# Remove do status porcelain linhas de drift operacional esperado:
# - alterações sob vendor/
# - backups settings.php.bak_* (runbook alinhamento settings; untracked)
filter_unexpected_git_dirt() {
  # stdin: git status --porcelain; stdout: linhas que ainda bloqueiam o pré-voo
  grep -vE '(^.. vendor/|sites/default/settings\.php\.bak)' || true
}

# Drift operacional esperado após composer install / chmod na VPS.
# vendor/ é reescrito pela esteira; o bit +x do próprio script não é release.
# Backups settings.php.bak_* são artefato do runbook (não bloqueiam).
# Qualquer outra sujeira continua bloqueando o pré-voo.
restore_expected_deploy_drift() {
  local vendor_dirty script_dirty
  clear_stale_git_index_lock

  vendor_dirty="$(git status --porcelain -- vendor 2>/dev/null || true)"
  if [[ -n "$vendor_dirty" ]]; then
    log "Restaurando drift operacional em vendor/ (composer/chmod da esteira anterior)..."
    git checkout -- vendor/ || die "Falha ao restaurar vendor/ para HEAD"
    git clean -fd -- vendor/ >/dev/null 2>&1 || true
    log "OK vendor/ alinhado a HEAD"
  fi

  script_dirty="$(git status --porcelain -- scripts/deploy-prod.sh 2>/dev/null || true)"
  if [[ -n "$script_dirty" ]]; then
    log "Restaurando scripts/deploy-prod.sh (ex.: chmod +x local)..."
    git checkout -- scripts/deploy-prod.sh || die "Falha ao restaurar scripts/deploy-prod.sh"
    log "OK scripts/deploy-prod.sh alinhado a HEAD"
  fi
}

# Pós-esteira: NÃO faz git checkout de vendor/ (isso remove +x dos bins e pode
# reintroduzir 500). Drift de vendor fica para o próximo pré-voo auto-restaurar.
# Sempre reafirma permissões legíveis pelo Apache.
cleanup_after_pipeline() {
  scrub_deploy_noise
  fix_web_readable_vendor
  fix_public_files_writable || true
}

preflight() {
  local context="${1:-continuar}"
  log "=== Pré-voo ==="
  log "Drupal root: $DRUPAL_ROOT"
  log "Backups:     $BACKUPS_DIR"

  command -v git >/dev/null || die "git não encontrado"
  command -v composer >/dev/null || die "composer não encontrado"
  command -v php >/dev/null || die "php não encontrado"
  command -v gzip >/dev/null || die "gzip não encontrado"
  command -v curl >/dev/null || die "curl não encontrado"
  command -v flock >/dev/null || die "flock não encontrado"

  [[ -f vendor/bin/drush.php ]] || die "vendor/bin/drush.php ausente — rode composer install antes"

  if ! git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
    die "Não é um repositório git"
  fi

  scrub_deploy_noise
  restore_expected_deploy_drift
  # git checkout de vendor/ no passo acima remove +x dos bins — reaplicar já no pré-voo.
  fix_web_readable_vendor

  local dirty unexpected
  dirty="$(git status --porcelain)"
  if [[ -n "$dirty" ]]; then
    unexpected="$(printf '%s\n' "$dirty" | filter_unexpected_git_dirt)"
    if [[ -n "$unexpected" ]]; then
      log "Working tree sujo (fora do drift operacional esperado):"
      echo "$unexpected"
      die "Working tree deve estar limpo antes de ${context} (auto: vendor/, deploy-prod.sh; ignorados: settings.php.bak_*)"
    fi
    log "OK working tree só com drift operacional (vendor/ e/ou settings.php.bak_*)"
  else
    log "OK git working tree limpo"
  fi

  check_config_sync_directory
  check_no_local_docker_settings

  if ! drush status --fields=drupal-version -n >/dev/null 2>&1; then
    if ! drush --version >/dev/null 2>&1; then
      die "Drush não invocável (php vendor/bin/drush.php)"
    fi
  fi
  log "OK Drush invocável"

  resolve_site_base_url

  # Baseline: site deve estar no ar antes de mutar (senão o operador corrige primeiro).
  if [[ "$context" == "deploy" || "$context" == "rollback" ]]; then
    process_pending_cadastro_mail
    local baseline
    baseline="$(http_code_retry "${SITE_BASE_URL%/}/")"
    if [[ "$baseline" != "200" ]]; then
      die "Site já responde $baseline em ${SITE_BASE_URL%/}/ — recuse deploy/rollback até restaurar HTTP 200"
    fi
    log "OK baseline HTTP 200 ${SITE_BASE_URL%/}/"
  fi

  log "Pré-voo OK"
}

save_state() {
  ROLLBACK_HASH="$(git rev-parse HEAD)"
  if [[ ! "$ROLLBACK_HASH" =~ ^[0-9a-f]{40}$ ]]; then
    die "HEAD não é SHA-1 esperado: $ROLLBACK_HASH"
  fi
  cat >"$STATE_FILE" <<EOF
ROLLBACK_HASH=${ROLLBACK_HASH}
BACKUP_FILE=${BACKUP_FILE}
STARTED_AT=${TIMESTAMP}
EOF
  harden_file "$STATE_FILE"
  log "Estado gravado: $STATE_FILE (hash=$ROLLBACK_HASH)"
}

# Lê KEY=value sem source (evita injeção via deploy-last-state.env).
load_state() {
  [[ -f "$STATE_FILE" ]] || die "Estado não encontrado: $STATE_FILE (nada a reverter)"
  harden_file "$STATE_FILE"

  local key value line
  ROLLBACK_HASH=""
  BACKUP_FILE=""
  local started_at=""

  while IFS= read -r line || [[ -n "$line" ]]; do
    line="${line%$'\r'}"
    [[ -z "$line" || "$line" =~ ^[[:space:]]*# ]] && continue
    if [[ ! "$line" =~ ^[A-Z_][A-Z0-9_]*= ]]; then
      die "Linha inválida em $STATE_FILE (parse seguro): $line"
    fi
    key="${line%%=*}"
    value="${line#*=}"
    case "$key" in
      ROLLBACK_HASH) ROLLBACK_HASH="$value" ;;
      BACKUP_FILE) BACKUP_FILE="$value" ;;
      STARTED_AT) started_at="$value" ;;
      *) die "Chave desconhecida em $STATE_FILE: $key" ;;
    esac
  done <"$STATE_FILE"

  [[ -n "$ROLLBACK_HASH" ]] || die "ROLLBACK_HASH ausente em $STATE_FILE"
  [[ "$ROLLBACK_HASH" =~ ^[0-9a-f]{40}$ ]] || die "ROLLBACK_HASH inválido (esperado SHA-1 40 hex): $ROLLBACK_HASH"
  [[ -n "$BACKUP_FILE" ]] || die "BACKUP_FILE ausente em $STATE_FILE"
  [[ "$BACKUP_FILE" == /* ]] || die "BACKUP_FILE deve ser caminho absoluto: $BACKUP_FILE"
  [[ "$BACKUP_FILE" == "$BACKUPS_DIR"/* ]] || die "BACKUP_FILE fora de $BACKUPS_DIR: $BACKUP_FILE"
  [[ "$BACKUP_FILE" == *.sql.gz ]] || die "BACKUP_FILE deve terminar em .sql.gz: $BACKUP_FILE"
  [[ -f "$BACKUP_FILE" ]] || die "Arquivo de backup inexistente: $BACKUP_FILE"
  [[ -n "$started_at" ]] || log "AVISO: STARTED_AT ausente em $STATE_FILE"
}

do_backup() {
  log "=== Backup (portão) ==="
  local result_base="$BACKUPS_DIR/backup_eu_sou_estagio_${TIMESTAMP}.sql"
  BACKUP_FILE="${result_base}.gz"

  # Dump/backups: restrito (não misturar com umask do código web).
  local prev_umask
  prev_umask="$(umask)"
  umask 077
  drush sql-dump --result-file="$result_base" --gzip
  umask "$prev_umask"

  [[ -f "$BACKUP_FILE" ]] || die "Dump não criado: $BACKUP_FILE"
  harden_file "$BACKUP_FILE"
  local size
  size="$(stat -c%s "$BACKUP_FILE" 2>/dev/null || stat -f%z "$BACKUP_FILE" 2>/dev/null || echo 0)"
  [[ "$size" -gt 0 ]] || die "Dump vazio: $BACKUP_FILE"

  gzip -t "$BACKUP_FILE" || die "gzip -t falhou: $BACKUP_FILE"
  log "OK backup ($size bytes): $BACKUP_FILE"
}

do_git() {
  log "=== Git (ff-only main) ==="
  git fetch origin
  git checkout main
  git pull --ff-only origin main
  log "OK HEAD=$(git rev-parse --short HEAD)"
}

# Se o script em disco mudou após o pull, o bash já carregou a versão antiga
# (funções em memória). Reinicia o processo com a esteira nova — evita cim
# antes de updb e regressão de config (ex.: WhatsApp).
maybe_reexec_after_script_update() {
  local before="$1"
  local after
  after="$(sha256sum scripts/deploy-prod.sh 2>/dev/null | awk '{print $1}')"
  if [[ -z "$before" || -z "$after" || "$before" == "$after" ]]; then
    return 0
  fi
  if [[ "${DEPLOY_SCRIPT_REEXEC:-0}" == "1" ]]; then
    log "AVISO: scripts/deploy-prod.sh mudou de novo após reexec — seguindo sem novo restart"
    return 0
  fi
  log "scripts/deploy-prod.sh atualizado no pull — reiniciando esteira com a versão nova"
  export DEPLOY_SCRIPT_REEXEC=1
  # shellcheck disable=SC2086
  exec bash scripts/deploy-prod.sh ${DEPLOY_ORIG_ARGS:-}
}

# Gate 071: não importar config se ignore=* ainda não estiver ativo (protege admin).
assert_config_ignore_ready_for_cim() {
  local enabled ignored
  enabled="$(drush pm:list --status=enabled --filter=config_ignore --format=list 2>/dev/null | tr -d '\r' || true)"
  if [[ -z "$enabled" ]]; then
    die "config_ignore não está habilitado — abortando cim para não sobrescrever config de prod. Rode updb (11103) antes."
  fi
  ignored="$(drush config:get config_ignore.settings ignored_config_entities --format=string 2>/dev/null | tr -d '\r' || true)"
  # Aceita listagens que contenham *
  if ! echo "$ignored" | grep -q '\*'; then
    die "config_ignore sem ignored=['*'] (atual: ${ignored:-vazio}) — abortando cim. Rode updb 11103 / _custom_configs_ensure_config_ignore_all."
  fi
  log "OK config_ignore ativo com ignore=*"
}

# Garante que o PHP do Apache leia o código gerado pelo Composer (root + umask errado = 500).
fix_web_readable_vendor() {
  umask 022
  # Arquivos: r-- para group/other; dirs: r-x. Não altera ownership (root ok se world-readable).
  find vendor -type d -exec chmod a+rx {} + 2>/dev/null || true
  find vendor -type f -exec chmod a+r {} + 2>/dev/null || true
  # updatedb spawna vendor/bin/drush → …/drush/drush → drush.php (precisa +x).
  chmod a+rx vendor/bin vendor/bin/* 2>/dev/null || true
  chmod a+rx vendor/drush/drush/drush 2>/dev/null || true

  [[ -f vendor/autoload.php ]] || die "vendor/autoload.php ausente"
  [[ -r vendor/autoload.php ]] || die "vendor/autoload.php ilegível (root) — Apache retornará 500"
  [[ -x vendor/bin/drush.php ]] || die "vendor/bin/drush.php sem +x — updatedb falhará (exit 126)"
  [[ -x vendor/bin/drush ]] || die "vendor/bin/drush sem +x — updatedb falhará (exit 126)"

  # Gate duro: www-data precisa ler o autoload (causa real do HTTP 500 em produção).
  if id www-data >/dev/null 2>&1; then
    if ! su -s /bin/bash www-data -c "test -r '${DRUPAL_ROOT}/vendor/autoload.php'" 2>/dev/null; then
      die "www-data não lê ${DRUPAL_ROOT}/vendor/autoload.php — corrigindo permissões falhou; abortando para não deixar o site em 500"
    fi
    log "OK www-data lê vendor/autoload.php"
  else
    log "AVISO: usuário www-data inexistente — pulando gate de leitura Apache"
  fi
  log "OK vendor/ legível pelo web server"
}

# Seed/updb como root deixa pastas 775 root:root; Apache precisa gravar o mês do field.
fix_public_files_writable() {
  local fixer="${DRUPAL_ROOT}/scripts/ops/fix-public-files-writable.sh"
  [[ -f "$fixer" ]] || die "scripts/ops/fix-public-files-writable.sh ausente"
  bash "$fixer"
  log "OK sites/default/files gravável pelo web server"
}

check_public_files_writable() {
  local fixer="${DRUPAL_ROOT}/scripts/ops/fix-public-files-writable.sh"
  [[ -f "$fixer" ]] || die "scripts/ops/fix-public-files-writable.sh ausente"
  bash "$fixer" --check
}

# Smoke HTTP após Composer (antes de cim/updb): falha cedo se o front já quebrou.
smoke_http_after_composer() {
  log "=== Smoke HTTP pós-composer ==="
  if [[ -z "$SITE_BASE_URL" ]]; then
    resolve_site_base_url
  fi
  local code
  code="$(http_code_retry "${SITE_BASE_URL%/}/" 3 2 30)"
  if [[ "$code" != "200" ]]; then
    log "Smoke falhou ($code) — reaplicando permissões de vendor/ e retentando..."
    fix_web_readable_vendor
    code="$(http_code_retry "${SITE_BASE_URL%/}/" 3 2 30)"
  fi
  if [[ "$code" != "200" ]]; then
    die "Smoke HTTP pós-composer: ${SITE_BASE_URL%/}/ → $code (exigido 200). Abortando antes de cim/updb."
  fi
  log "OK smoke HTTP $code ${SITE_BASE_URL%/}/"
}

do_composer() {
  log "=== Composer ==="
  # VPS roda a esteira como root; sem isto o Composer desativa plugins
  # (installer-paths/scaffold) e o Drush cai em EmptyBoot.
  export COMPOSER_ALLOW_SUPERUSER=1
  # Garante umask legível mesmo se o shell do operador tiver umask restritivo.
  umask 022
  composer install --no-dev --optimize-autoloader --no-interaction
  fix_web_readable_vendor
  log "OK composer install"
}

do_drupal_pipeline() {
  # Feature 071: updb ANTES do cim para ativar config_ignore('*').
  # Assim o import não sobrescreve config ativa editada no admin de prod.
  log "=== updatedb (antes do cim — prod-owned / config_ignore) ==="
  fix_web_readable_vendor
  drush updatedb -y
  # Reforço idempotente (schema já aplicado sem ignore, ou 11103 falhou parcialmente).
  drush php:eval '\Drupal::moduleHandler()->loadInclude("custom_configs", "install"); echo _custom_configs_ensure_config_ignore_all();'
  assert_config_ignore_ready_for_cim
  log "=== Config import (1ª passada; no-op se ignore=*) ==="
  drush config:import -y
  log "=== updatedb (2ª passada; hooks que dependam de allowlist futura) ==="
  fix_web_readable_vendor
  drush updatedb -y
  assert_config_ignore_ready_for_cim
  log "=== Config import (2ª passada) ==="
  drush config:import -y
  log "=== cache rebuild ==="
  drush cache:rebuild
  fix_web_readable_vendor
  log "=== arquivos públicos graváveis pelo Apache ==="
  fix_public_files_writable
  log "OK pipeline Drupal"
}

http_check() {
  local path="$1"
  if [[ -z "$SITE_BASE_URL" ]]; then
    die "SITE_BASE_URL vazia — verificação HTTP obrigatória (FR-011). Exporte SITE_BASE_URL=https://<host>."
  fi
  local url="${SITE_BASE_URL%/}${path}"

  local code
  # Sem -L: exige 200 no URL canônico (sem aceitar redirect como sucesso).
  code="$(http_code_retry "$url")"
  if [[ "$code" != "200" ]]; then
    die "Verificação HTTP falhou: $url → $code (exigido 200)"
  fi
  log "OK HTTP $code $url"
}

do_verify() {
  log "=== Verificação ==="
  if [[ -z "$SITE_BASE_URL" ]]; then
    resolve_site_base_url
  fi
  process_pending_cadastro_mail
  http_check "/"
  # Canônico pós-rename de landings (/quem-somos → 301 /sobre-nos).
  http_check "/sobre-nos"

  log "Watchdog recente (informativo):"
  drush watchdog:show --severity=3 --count=5 2>/dev/null || log "(watchdog indisponível)"
  log "Verificação OK"
}

print_plan() {
  cat <<EOF
Plano da esteira (não executado no dry-run):
  1. Backup gzip → $BACKUPS_DIR/backup_eu_sou_estagio_<ts>.sql.gz (chmod 600)
     ↑ só GRAVA dump — NÃO restaura banco neste modo
  2. Gravar estado → $STATE_FILE (parse seguro; chmod 600)
  3. git fetch + checkout main + pull --ff-only origin main
  4. composer install --no-dev --optimize-autoloader + permissões vendor/ (www-data)
  5. Smoke HTTP 200 em / (abort se 500 — evita cim/updb com site quebrado)
  6. drush updatedb -y
     ↑ ativa config_ignore('*') e hooks one-shot (071: prod-owned)
  7. drush config:import -y
     ↑ com ignore=* NÃO sobrescreve config ativa do admin
     ↑ NÃO apaga nós/usuários/conteúdo editorial do banco
  8. drush updatedb -y (2ª)
  9. drush config:import -y (2ª)
 10. drush cache:rebuild + reafirma permissões vendor/
 11. chown/chmod sites/default/files para o usuário web (upload editorial)
 12. Verificar HTTP 200 em / e /sobre-nos (SITE_BASE_URL=$SITE_BASE_URL)

  Estrutura nova em prod = hook_update_N (não depender do cim).
  Restore de banco SOMENTE com: ./scripts/deploy-prod.sh --rollback (destrutivo)
EOF
}

confirm_rollback() {
  log "=== AVISO DE PERDA DE DADOS ==="
  log "Rollback vai: git reset --hard + composer + RESTAURAR O BANCO do dump."
  log "Tudo que o cliente/editorial mudou no admin DEPOIS de ${BACKUP_FILE} será perdido."
  log "O deploy normal (sem --rollback) NUNCA restaura banco — só importa config/sync (cim)."
  if [[ "$ASSUME_YES" -eq 1 ]]; then
    log "Confirmação --yes: seguindo com rollback DESTRUTIVO"
    return 0
  fi
  if [[ ! -t 0 ]]; then
    die "Rollback exige TTY ou --yes"
  fi
  echo -n "Confirma PERDA de dados pós-backup e restore de ${BACKUP_FILE}? Digite exactly RESTAURAR-BANCO: "
  local answer
  read -r answer
  [[ "$answer" == "RESTAURAR-BANCO" ]] || die "Rollback cancelado (confirmação não confere)"
}

do_rollback() {
  log "=== Rollback ==="
  # Failures in rollback use exit 3 (contrato CLI).
  set +e
  (
    set -euo pipefail
    load_state
    confirm_rollback

    log "Revertendo código → $ROLLBACK_HASH"
    git reset --hard "$ROLLBACK_HASH"
    do_composer
    smoke_http_after_composer

    log "Restaurando banco ← $BACKUP_FILE"
    gunzip -c "$BACKUP_FILE" | drush sql-cli

    log "cache rebuild"
    drush cache:rebuild
    fix_web_readable_vendor
    fix_public_files_writable
    do_verify
    log "Rollback concluído"
  )
  local rc=$?
  set -e
  fix_web_readable_vendor || true
  if [[ $rc -ne 0 ]]; then
    log "Rollback falhou (exit $rc)"
    exit 3
  fi
}

do_deploy() {
  # Atualiza código cedo e reinicia se o próprio script mudou (Actions/SSH com script velho).
  local script_hash_before=""
  if [[ "${DEPLOY_SCRIPT_REEXEC:-0}" != "1" ]]; then
    script_hash_before="$(sha256sum scripts/deploy-prod.sh 2>/dev/null | awk '{print $1}')"
    scrub_deploy_noise
    restore_expected_deploy_drift
    do_git
    maybe_reexec_after_script_update "$script_hash_before"
  fi

  acquire_lock
  preflight "deploy"
  do_backup
  save_state

  # A partir daqui, falha ⇒ hint de rollback
  set +e
  (
    set -euo pipefail
    # Pull já feito no início (ou reexec); reforça ff-only por segurança.
    do_git
    do_composer
    smoke_http_after_composer
    do_drupal_pipeline
    do_verify
  )
  local rc=$?
  set -e
  # Sempre tenta deixar o front legível, mesmo em falha (mitiga 500 residual).
  fix_web_readable_vendor || true
  fix_public_files_writable || true
  if [[ $rc -ne 0 ]]; then
    scrub_deploy_noise || true
    print_rollback_hint
    exit 1
  fi
  cleanup_after_pipeline
  log "=== Deploy concluído com sucesso ==="
  log "Log: $LOG_FILE"
}

# --- Self-test (sem Drupal / sem VPS) -----------------------------------------

assert_eq() {
  local label="$1" expected="$2" actual="$3"
  if [[ "$expected" != "$actual" ]]; then
    echo "FAIL: $label (esperado=$expected atual=$actual)" >&2
    return 1
  fi
  echo "OK: $label"
}

run_self_tests() {
  local script_path rc tmp state backup
  script_path="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/deploy-prod.sh"
  rc=0

  echo "=== self-test: flags ==="
  set +e
  "$script_path" --dry-run --rollback >/dev/null 2>&1
  assert_eq "flags conflitantes → exit 2" "2" "$?" || rc=1
  "$script_path" --bogus >/dev/null 2>&1
  assert_eq "flag inválida → exit 2" "2" "$?" || rc=1
  "$script_path" --help >/dev/null 2>&1
  assert_eq "--help → exit 0" "0" "$?" || rc=1
  set -e

  echo "=== self-test: parse seguro de estado ==="
  tmp="$(mktemp -d)"
  BACKUPS_DIR="$tmp"
  STATE_FILE="$tmp/deploy-last-state.env"
  backup="$tmp/backup_eu_sou_estagio_test.sql.gz"
  printf 'x' | gzip -c >"$backup"
  chmod 600 "$backup"

  cat >"$STATE_FILE" <<EOF
ROLLBACK_HASH=0123456789abcdef0123456789abcdef01234567
BACKUP_FILE=${backup}
STARTED_AT=20261129_120000
EOF
  load_state
  assert_eq "ROLLBACK_HASH carregado" "0123456789abcdef0123456789abcdef01234567" "$ROLLBACK_HASH" || rc=1
  assert_eq "BACKUP_FILE carregado" "$backup" "$BACKUP_FILE" || rc=1

  cat >"$STATE_FILE" <<'EOF'
ROLLBACK_HASH=0123456789abcdef0123456789abcdef01234567
BACKUP_FILE=/tmp/x.sql.gz
STARTED_AT=x
evil=$(touch /tmp/pwned)
EOF
  set +e
  ( load_state ) >/dev/null 2>&1
  assert_eq "rejeita linha injetável" "1" "$?" || rc=1
  set -e

  cat >"$STATE_FILE" <<EOF
ROLLBACK_HASH=not-a-hash
BACKUP_FILE=${backup}
STARTED_AT=x
EOF
  set +e
  ( load_state ) >/dev/null 2>&1
  assert_eq "rejeita SHA inválido" "1" "$?" || rc=1
  set -e

  SITE_BASE_URL=""
  set +e
  ( http_check "/" ) >/dev/null 2>&1
  assert_eq "http_check sem URL → falha" "1" "$?" || rc=1
  set -e

  local refused
  refused="$(http_code "http://127.0.0.1:1/" 2)"
  assert_eq "curl recusado normaliza para 000" "000" "$refused" || rc=1

  rm -rf "$tmp"

  if [[ $rc -eq 0 ]]; then
    echo "=== self-test OK ==="
  else
    echo "=== self-test FALHOU ===" >&2
  fi
  return "$rc"
}

parse_args() {
  local saw_dry=0
  local saw_rollback=0
  while [[ $# -gt 0 ]]; do
    case "$1" in
      --dry-run)
        saw_dry=1
        MODE="dry-run"
        shift
        ;;
      --rollback)
        saw_rollback=1
        MODE="rollback"
        shift
        ;;
      --yes)
        ASSUME_YES=1
        shift
        ;;
      --self-test)
        MODE="self-test"
        shift
        ;;
      -h|--help)
        usage
        exit 0
        ;;
      *)
        usage
        exit 2
        ;;
    esac
  done
  if [[ "$saw_dry" -eq 1 && "$saw_rollback" -eq 1 ]]; then
    echo "ERRO: flags conflitantes --dry-run e --rollback" >&2
    usage
    exit 2
  fi
  if [[ "$MODE" == "self-test" && ( "$saw_dry" -eq 1 || "$saw_rollback" -eq 1 || "$ASSUME_YES" -eq 1 ) ]]; then
    echo "ERRO: --self-test não combina com outras flags" >&2
    usage
    exit 2
  fi
}

main() {
  # Preserva args para reexec após git pull atualizar este arquivo.
  DEPLOY_ORIG_ARGS=$(printf '%q ' "$@")
  export DEPLOY_ORIG_ARGS

  parse_args "$@"

  if [[ "$MODE" == "self-test" ]]; then
    run_self_tests
    exit $?
  fi

  resolve_paths
  log "Modo: $MODE | log: $LOG_FILE"

  case "$MODE" in
    dry-run)
      preflight "dry-run"
      print_plan
      if ! check_public_files_writable; then
        log "AVISO: sites/default/files ainda sem escrita web — o deploy corrige isso"
      fi
      log "Dry-run OK (nada alterado)"
      ;;
    rollback)
      acquire_lock
      preflight "rollback"
      do_rollback
      ;;
    deploy)
      do_deploy
      ;;
    *)
      exit 2
      ;;
  esac
}

main "$@"
