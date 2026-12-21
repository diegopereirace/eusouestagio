#!/usr/bin/env bash
# Garante que o usuário do Apache consiga gravar em sites/default/files.
# Uso:
#   bash scripts/ops/fix-public-files-writable.sh
#   bash scripts/ops/fix-public-files-writable.sh --check
#
# Causa típica: drush/updb como root cria pastas seed 775 root:root;
# www-data lê, mas não cria o subdiretório mensal do field (ex.: depoimentos/2026-12).
set -euo pipefail

CHECK_ONLY=0
if [[ "${1:-}" == "--check" ]]; then
  CHECK_ONLY=1
elif [[ -n "${1:-}" ]]; then
  echo "Uso: $0 [--check]" >&2
  exit 2
fi

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
FILES_DIR="${ROOT}/sites/default/files"

detect_web_user() {
  local candidate
  for candidate in www-data apache nginx httpd; do
    if id "$candidate" >/dev/null 2>&1; then
      printf '%s\n' "$candidate"
      return 0
    fi
  done
  return 1
}

# Diretório gravável pelo usuário web: dono+u, grupo+g ou other+w.
dir_writable_by_web() {
  local path="$1"
  local owner group mode
  owner="$(stat -c '%u' "$path")"
  group="$(stat -c '%g' "$path")"
  mode="$(stat -c '%a' "$path")"
  # Normaliza modos com 4 dígitos (ex.: 2775).
  mode="${mode: -3}"
  local u="${mode:0:1}"
  local g="${mode:1:1}"
  local o="${mode:2:1}"

  if [[ "$owner" == "$WEB_UID" && $((u & 2)) -ne 0 ]]; then
    return 0
  fi
  if [[ "$group" == "$WEB_GID" && $((g & 2)) -ne 0 ]]; then
    return 0
  fi
  if [[ $((o & 2)) -ne 0 ]]; then
    return 0
  fi
  return 1
}

if [[ ! -d "$FILES_DIR" ]]; then
  echo "ERRO: diretório público ausente: $FILES_DIR" >&2
  exit 1
fi

WEB_USER="$(detect_web_user || true)"
if [[ -z "$WEB_USER" ]]; then
  echo "ERRO: usuário web (www-data/apache/nginx/httpd) não encontrado" >&2
  exit 1
fi
WEB_GROUP="$(id -gn "$WEB_USER")"
WEB_UID="$(id -u "$WEB_USER")"
WEB_GID="$(id -g "$WEB_USER")"

list_unwritable_dirs() {
  local d
  find "$FILES_DIR" -type d | sort | while read -r d; do
    if ! dir_writable_by_web "$d"; then
      printf '%s\n' "$d"
    fi
  done
}

if [[ "$CHECK_ONLY" -eq 0 ]]; then
  if [[ "$(id -u)" -ne 0 ]]; then
    echo "ERRO: a correção precisa rodar como root (chown de arquivos seed)." >&2
    exit 1
  fi
  chown -R "${WEB_USER}:${WEB_GROUP}" "$FILES_DIR"
  find "$FILES_DIR" -type d -exec chmod 775 {} +
  find "$FILES_DIR" -type f -exec chmod 664 {} +
fi

UNWRITABLE="$(list_unwritable_dirs || true)"
if [[ -n "$UNWRITABLE" ]]; then
  echo "ERRO: ${WEB_USER} ainda não grava nestes diretórios:" >&2
  printf '%s\n' "$UNWRITABLE" >&2
  exit 1
fi

if ! dir_writable_by_web "$FILES_DIR"; then
  echo "ERRO: ${WEB_USER} não grava em $FILES_DIR" >&2
  exit 1
fi

echo "OK ${WEB_USER} grava em sites/default/files ($(find "$FILES_DIR" -type d | wc -l | tr -d ' ') dirs)"
