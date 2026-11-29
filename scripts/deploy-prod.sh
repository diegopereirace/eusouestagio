#!/usr/bin/env bash
# deploy-prod.sh — Esteira segura de deploy Drupal 11 em produção (VPS).
# Contrato: specs/070-script-deploy-producao/contracts/deploy-script.md
# Uso (na VPS): cd /var/www/html && ./scripts/deploy-prod.sh [--dry-run|--rollback] [--yes]
#
# Agente de IA NÃO deve executar este script via SSH.

set -euo pipefail

readonly DEFAULT_DRUPAL_ROOT="/var/www/html"
DRUPAL_ROOT_SET_BY_ENV=0
if [[ -n "${DRUPAL_ROOT:-}" ]]; then
  DRUPAL_ROOT_SET_BY_ENV=1
else
  DRUPAL_ROOT="$DEFAULT_DRUPAL_ROOT"
fi

MODE="deploy"   # deploy | dry-run | rollback
ASSUME_YES=0
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"

BACKUPS_DIR=""
LOCK_FILE=""
STATE_FILE=""
LOG_FILE=""
ROLLBACK_HASH=""
BACKUP_FILE=""
SITE_BASE_URL=""

usage() {
  cat <<'EOF'
Uso: ./scripts/deploy-prod.sh [--dry-run | --rollback] [--yes]

  (sem flags)   Esteira completa: backup → git → composer → cim → updb → cim → cr → verify
  --dry-run     Só pré-voo; não altera código/banco
  --rollback    Restaura código+banco do último deploy (deploy-last-state.env)
  --yes         Confirma rollback sem prompt interativo

Variáveis:
  DRUPAL_ROOT   Default: /var/www/html
EOF
}

log() {
  local msg="[$(date '+%Y-%m-%d %H:%M:%S')] $*"
  echo "$msg"
  if [[ -n "${LOG_FILE}" && -w "$(dirname "$LOG_FILE")" ]]; then
    echo "$msg" >>"$LOG_FILE" || true
  fi
}

die() {
  log "ERRO: $*"
  exit 1
}

print_rollback_hint() {
  log "---"
  log "Deploy interrompido. Estado gravado (se existir):"
  log "  Hash:   ${ROLLBACK_HASH:-'(não definido)'}"
  log "  Backup: ${BACKUP_FILE:-'(não definido)'}"
  log "Para reverter explicitamente:"
  log "  ./scripts/deploy-prod.sh --rollback"
  log "---"
}

acquire_lock() {
  mkdir -p "$BACKUPS_DIR"
  if [[ -f "$LOCK_FILE" ]]; then
    local old_pid
    old_pid="$(cat "$LOCK_FILE" 2>/dev/null || true)"
    if [[ -n "$old_pid" ]] && kill -0 "$old_pid" 2>/dev/null; then
      die "Outro deploy em andamento (PID $old_pid). Lock: $LOCK_FILE"
    fi
    log "Lock órfão removido (PID $old_pid inativo)."
    rm -f "$LOCK_FILE"
  fi
  echo $$ >"$LOCK_FILE"
  trap 'release_lock' EXIT INT TERM
}

release_lock() {
  if [[ -n "${LOCK_FILE}" && -f "$LOCK_FILE" ]]; then
    local lock_pid
    lock_pid="$(cat "$LOCK_FILE" 2>/dev/null || true)"
    if [[ "$lock_pid" == "$$" ]]; then
      rm -f "$LOCK_FILE"
    fi
  fi
}

drush() {
  php vendor/bin/drush.php "$@"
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
  : >>"$LOG_FILE"
}

check_config_sync_directory() {
  local settings="$DRUPAL_ROOT/sites/default/settings.php"
  [[ -f "$settings" ]] || die "settings.php não encontrado: $settings"

  local sync_dir
  sync_dir="$(
    grep -E "settings\[['\"]config_sync_directory['\"]\]" "$settings" \
      | head -n1 \
      | sed -E "s/.*=\s*['\"]([^'\"]+)['\"].*/\1/" \
      || true
  )"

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

preflight() {
  log "=== Pré-voo ==="
  log "Drupal root: $DRUPAL_ROOT"
  log "Backups:     $BACKUPS_DIR"

  command -v git >/dev/null || die "git não encontrado"
  command -v composer >/dev/null || die "composer não encontrado"
  command -v php >/dev/null || die "php não encontrado"
  command -v gzip >/dev/null || die "gzip não encontrado"
  command -v curl >/dev/null || die "curl não encontrado"

  [[ -f vendor/bin/drush.php ]] || die "vendor/bin/drush.php ausente — rode composer install antes"

  if ! git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
    die "Não é um repositório git"
  fi

  local dirty
  dirty="$(git status --porcelain)"
  if [[ -n "$dirty" ]]; then
    log "Working tree sujo:"
    echo "$dirty"
    die "Working tree deve estar limpo antes do deploy"
  fi
  log "OK git working tree limpo"

  check_config_sync_directory

  if ! drush status --fields=drupal-version -n >/dev/null 2>&1; then
    # status pode falhar por bootstrap; tentar versão mínima
    if ! drush --version >/dev/null 2>&1; then
      die "Drush não invocável (php vendor/bin/drush.php)"
    fi
  fi
  log "OK Drush invocável"

  # Base URL para verificação HTTP (melhor esforço)
  SITE_BASE_URL="$(drush status --fields=uri --format=string 2>/dev/null | tr -d '\r' || true)"
  if [[ -z "$SITE_BASE_URL" || "$SITE_BASE_URL" == "http://default" ]]; then
    SITE_BASE_URL=""
    log "AVISO: URI do site não resolvida via Drush; verificação usará curl relativo ao host se configurado."
  else
    log "OK site URI: $SITE_BASE_URL"
  fi

  log "Pré-voo OK"
}

save_state() {
  ROLLBACK_HASH="$(git rev-parse HEAD)"
  cat >"$STATE_FILE" <<EOF
ROLLBACK_HASH=${ROLLBACK_HASH}
BACKUP_FILE=${BACKUP_FILE}
STARTED_AT=${TIMESTAMP}
EOF
  log "Estado gravado: $STATE_FILE (hash=$ROLLBACK_HASH)"
}

load_state() {
  [[ -f "$STATE_FILE" ]] || die "Estado não encontrado: $STATE_FILE (nada a reverter)"
  # shellcheck disable=SC1090
  source "$STATE_FILE"
  [[ -n "${ROLLBACK_HASH:-}" ]] || die "ROLLBACK_HASH ausente em $STATE_FILE"
  [[ -n "${BACKUP_FILE:-}" ]] || die "BACKUP_FILE ausente em $STATE_FILE"
  [[ -f "$BACKUP_FILE" ]] || die "Arquivo de backup inexistente: $BACKUP_FILE"
}

do_backup() {
  log "=== Backup (portão) ==="
  local result_base="$BACKUPS_DIR/backup_eu_sou_estagio_${TIMESTAMP}.sql"
  BACKUP_FILE="${result_base}.gz"

  drush sql-dump --result-file="$result_base" --gzip

  [[ -f "$BACKUP_FILE" ]] || die "Dump não criado: $BACKUP_FILE"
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

do_composer() {
  log "=== Composer ==="
  composer install --no-dev --optimize-autoloader --no-interaction
  log "OK composer install"
}

do_drupal_pipeline() {
  log "=== Config import (1ª passada) ==="
  drush config:import -y
  log "=== updatedb ==="
  drush updatedb -y
  log "=== Config import (2ª passada) ==="
  drush config:import -y
  log "=== cache rebuild ==="
  drush cache:rebuild
  log "OK pipeline Drupal"
}

http_check() {
  local path="$1"
  local url
  if [[ -n "$SITE_BASE_URL" ]]; then
    url="${SITE_BASE_URL%/}${path}"
  else
    # Fallback: tentar via drush php-eval / curl localhost — preferir falha explícita se sem URI
    log "AVISO: sem SITE_BASE_URL; pulando curl para $path (use drush para smoke)."
    return 0
  fi

  local code
  code="$(curl -sI -o /dev/null -w '%{http_code}' --max-time 15 "$url" || echo "000")"
  if [[ "$code" != "200" && "$code" != "301" && "$code" != "302" ]]; then
    die "Verificação HTTP falhou: $url → $code"
  fi
  log "OK HTTP $code $url"
}

do_verify() {
  log "=== Verificação ==="
  # Preferir URI do Drush; se vazia, tentar status novamente pós-cr
  if [[ -z "$SITE_BASE_URL" ]]; then
    SITE_BASE_URL="$(drush status --fields=uri --format=string 2>/dev/null | tr -d '\r' || true)"
  fi
  http_check "/"
  http_check "/quem-somos"

  log "Watchdog recente (informativo):"
  drush watchdog:show --severity=3 --count=5 2>/dev/null || log "(watchdog indisponível)"
  log "Verificação OK"
}

print_plan() {
  cat <<EOF
Plano da esteira (não executado no dry-run):
  1. Backup gzip → $BACKUPS_DIR/backup_eu_sou_estagio_<ts>.sql.gz
  2. Gravar estado → $STATE_FILE
  3. git fetch + checkout main + pull --ff-only origin main
  4. composer install --no-dev --optimize-autoloader
  5. drush config:import -y
  6. drush updatedb -y
  7. drush config:import -y
  8. drush cache:rebuild
  9. Verificar HTTP / e /quem-somos
EOF
}

confirm_rollback() {
  if [[ "$ASSUME_YES" -eq 1 ]]; then
    log "Confirmação --yes: seguindo com rollback"
    return 0
  fi
  if [[ ! -t 0 ]]; then
    die "Rollback exige TTY ou --yes"
  fi
  echo -n "Confirma rollback para ${ROLLBACK_HASH} com backup ${BACKUP_FILE}? Digite yes: "
  local answer
  read -r answer
  [[ "$answer" == "yes" ]] || die "Rollback cancelado"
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

    log "Restaurando banco ← $BACKUP_FILE"
    gunzip -c "$BACKUP_FILE" | drush sql-cli

    log "cache rebuild"
    drush cache:rebuild
    do_verify
    log "Rollback concluído"
  )
  local rc=$?
  set -e
  if [[ $rc -ne 0 ]]; then
    log "Rollback falhou (exit $rc)"
    exit 3
  fi
}

do_deploy() {
  acquire_lock
  preflight
  do_backup
  save_state

  # A partir daqui, falha ⇒ hint de rollback
  set +e
  (
    set -euo pipefail
    do_git
    do_composer
    do_drupal_pipeline
    do_verify
  )
  local rc=$?
  set -e
  if [[ $rc -ne 0 ]]; then
    print_rollback_hint
    exit 1
  fi
  log "=== Deploy concluído com sucesso ==="
  log "Log: $LOG_FILE"
}

parse_args() {
  while [[ $# -gt 0 ]]; do
    case "$1" in
      --dry-run)
        MODE="dry-run"
        shift
        ;;
      --rollback)
        MODE="rollback"
        shift
        ;;
      --yes)
        ASSUME_YES=1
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
}

main() {
  parse_args "$@"
  resolve_paths
  log "Modo: $MODE | log: $LOG_FILE"

  case "$MODE" in
    dry-run)
      preflight
      print_plan
      log "Dry-run OK (nada alterado)"
      ;;
    rollback)
      acquire_lock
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
