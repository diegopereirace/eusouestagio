#!/bin/sh
# Copia core, vendor e modules/contrib para volumes locais do container.
# O bind mount do Windows usa 9p; o PHP deixa de reler ~18 mil arquivos por ele.
set -eu
set -o pipefail

SYNC_VERSION=1
WEB=/opt/drupal/web
LOCK="$WEB/composer.lock"
RUNTIME=/var/cache/drupal-runtime
STAMP_DIR="$RUNTIME/stamps"

log() {
  printf 'dev-sync: %s\n' "$1"
}

lock_hash() {
  if [ -f "$LOCK" ]; then
    sha256sum "$LOCK" | awk 'NR==1 {print $1}'
  else
    printf 'missing'
  fi
}

current_stamp() {
  printf '%s:%s\n' "$SYNC_VERSION" "$(lock_hash)"
}

require_volume() {
  dest=$1
  if ! mountpoint -q "$dest"; then
    log "ERRO: $dest nao e um volume dedicado. Nada foi apagado."
    exit 1
  fi
}

sync_from_host() {
  src=$1
  dest=$2
  name=$3

  if [ ! -d "$src" ]; then
    log "origem ausente, pulando $name"
    return 0
  fi

  require_volume "$dest"
  mkdir -p "$STAMP_DIR"

  stamp_file="$STAMP_DIR/$name.stamp"
  current=$(current_stamp)
  if [ -f "$stamp_file" ] && [ "$(cat "$stamp_file")" = "$current" ] && [ -n "$(ls -A "$dest" 2>/dev/null)" ]; then
    log "$name ja esta no volume local"
    return 0
  fi

  log "copiando $name para o volume local"
  started=$(date +%s)
  find "$dest" -mindepth 1 -delete
  tar -C "$src" -cf - . | tar -C "$dest" -xf -
  printf '%s\n' "$current" > "$stamp_file"
  log "$name pronto em $(( $(date +%s) - started ))s"
}

write_stamps() {
  current=$(current_stamp)
  mkdir -p "$STAMP_DIR"
  for name in core vendor contrib; do
    printf '%s\n' "$current" > "$STAMP_DIR/$name.stamp"
  done
}

sync_back_tree() {
  src=$1
  dest=$2
  name=$3
  if [ ! -d "$src" ] || [ ! -d "$dest" ]; then
    log "devolucao ignorada para $name"
    return 0
  fi
  log "devolvendo $name para o projeto no Windows"
  cp -a "$src/." "$dest/"
}

sync_back_all() {
  sync_back_tree "$WEB/vendor" /opt/sync/vendor vendor
  sync_back_tree "$WEB/core" /opt/sync/core core
  sync_back_tree "$WEB/modules/contrib" /opt/sync/modules-contrib contrib
  write_stamps
  log "projeto no Windows atualizado"
}

install_composer_wrapper() {
  real=
  if [ -x /usr/local/bin/composer.real ]; then
    real=/usr/local/bin/composer.real
  elif [ -x /usr/local/bin/composer ] && ! grep -q 'dev-entrypoint wrapper' /usr/local/bin/composer 2>/dev/null; then
    mv /usr/local/bin/composer /usr/local/bin/composer.real
    real=/usr/local/bin/composer.real
  elif [ -x /usr/bin/composer ]; then
    real=/usr/bin/composer
  else
    log "composer nao encontrado; seguindo sem espelho para o Windows"
    return 0
  fi

  cat > /usr/local/bin/composer << EOF
#!/bin/sh
# dev-entrypoint wrapper
set -eu
case "\${1:-}" in
  install|update|require|remove|create-project)
    "$real" "\$@"
    status=\$?
    if [ "\$status" -eq 0 ]; then
      /bin/sh /opt/dev-entrypoint.sh --sync-back
    fi
    exit "\$status"
    ;;
esac
exec "$real" "\$@"
EOF
  chmod 755 /usr/local/bin/composer
}

if [ "${1:-}" = "--sync-back" ]; then
  sync_back_all
  exit 0
fi

sync_from_host /opt/sync/core "$WEB/core" core
sync_from_host /opt/sync/vendor "$WEB/vendor" vendor
sync_from_host /opt/sync/modules-contrib "$WEB/modules/contrib" contrib

mkdir -p "$RUNTIME/opcache" "$RUNTIME/php" "$STAMP_DIR"
chmod 1777 "$RUNTIME/opcache" "$RUNTIME/php"

install_composer_wrapper

# Bind do Windows + drush como root deixam seed 775 root:root; Apache local
# precisa gravar em sites/default/files (upload de depoimento, logo, banner…).
if [ -f /var/www/html/scripts/ops/fix-public-files-writable.sh ]; then
  bash /var/www/html/scripts/ops/fix-public-files-writable.sh || log "aviso: nao foi possivel ajustar sites/default/files"
fi

exec docker-php-entrypoint "$@"
