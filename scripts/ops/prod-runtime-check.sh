#!/usr/bin/env bash
# Feature 075 — verificação somente leitura do runtime de produção.
# Uso: bash scripts/ops/prod-runtime-check.sh [BASE_URL]
# Não altera config, não reinicia serviços, não faz deploy.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT"

BASE_URL="${1:-https://eusouestagio.com.br}"
BASE_URL="${BASE_URL%/}"

DRUSH=(php vendor/bin/drush.php)
if [[ ! -f vendor/bin/drush.php ]]; then
  echo "FAIL: vendor/bin/drush.php não encontrado em $ROOT" >&2
  exit 1
fi

PASS=0
FAIL=0

ok() { echo "OK  $*"; PASS=$((PASS + 1)); }
bad() { echo "FAIL $*"; FAIL=$((FAIL + 1)); }

echo "== 075 prod-runtime-check =="
echo "Root: $ROOT"
echo "URL:  $BASE_URL"
echo

# --- Drupal config ---
ERR_LEVEL="$("${DRUSH[@]}" config:get system.logging error_level --format=string 2>/dev/null || true)"
if [[ "$ERR_LEVEL" == "hide" ]]; then
  ok "system.logging.error_level=hide"
else
  bad "system.logging.error_level esperado 'hide', obtido '${ERR_LEVEL:-<vazio>}'"
fi

MAX_AGE="$("${DRUSH[@]}" config:get system.performance cache.page.max_age --format=string 2>/dev/null || true)"
if [[ "$MAX_AGE" == "3600" ]]; then
  ok "system.performance.cache.page.max_age=3600"
else
  bad "cache.page.max_age esperado 3600, obtido '${MAX_AGE:-<vazio>}'"
fi

CSS_PP="$("${DRUSH[@]}" config:get system.performance css.preprocess --format=string 2>/dev/null || true)"
JS_PP="$("${DRUSH[@]}" config:get system.performance js.preprocess --format=string 2>/dev/null || true)"
if [[ "$CSS_PP" == "1" || "$CSS_PP" == "true" ]] && [[ "$JS_PP" == "1" || "$JS_PP" == "true" ]]; then
  ok "css/js.preprocess ativos"
else
  bad "preprocess css='$CSS_PP' js='$JS_PP' (esperados true)"
fi

ENABLED="$("${DRUSH[@]}" pm:list --status=enabled --format=list 2>/dev/null || true)"
if echo "$ENABLED" | grep -Eq '^devel(_php)?$'; then
  bad "devel e/ou devel_php ainda enabled"
else
  ok "devel/devel_php não enabled"
fi

for mod in page_cache dynamic_page_cache big_pipe; do
  if echo "$ENABLED" | grep -Eq "^${mod}$"; then
    ok "módulo $mod enabled"
  else
    bad "módulo $mod NÃO enabled"
  fi
done

# --- settings.php hints (existência de chaves; não imprime secrets) ---
SETTINGS="sites/default/settings.php"
if [[ -f "$SETTINGS" ]]; then
  if grep -q "error_level.*=.*'hide'" "$SETTINGS" || grep -q 'error_level.*=.*"hide"' "$SETTINGS"; then
    ok "settings.php ativo contém error_level hide"
  else
    bad "settings.php ativo sem override error_level=hide (alinhar ao .prod)"
  fi
  if grep -q "trusted_host_patterns" "$SETTINGS" && ! grep -q "^#.*trusted_host_patterns" "$SETTINGS"; then
    # Aceita se há linha ativa (não só comentário scaffold).
    if grep -E "^\s*\\\$settings\['trusted_host_patterns'\]" "$SETTINGS" >/dev/null; then
      ok "settings.php ativo define trusted_host_patterns"
    else
      bad "trusted_host_patterns não ativo em settings.php"
    fi
  else
    bad "trusted_host_patterns ausente/comentado em settings.php ativo"
  fi
else
  bad "sites/default/settings.php não encontrado"
fi

# --- HTTP cache warm ---
if command -v curl >/dev/null 2>&1; then
  HDR1="$(mktemp)"
  HDR2="$(mktemp)"
  curl -sS -D "$HDR1" -o /dev/null "$BASE_URL/" || true
  curl -sS -D "$HDR2" -o /dev/null "$BASE_URL/" || true

  if grep -qiE '^x-powered-by:' "$HDR2"; then
    bad "header X-Powered-By presente (expose_php?)"
  else
    ok "sem X-Powered-By"
  fi

  CACHE_LINE="$(grep -iE '^x-drupal-cache:' "$HDR2" || true)"
  if echo "$CACHE_LINE" | grep -qi 'HIT'; then
    ok "X-Drupal-Cache HIT na 2ª request"
  elif echo "$CACHE_LINE" | grep -qi 'MISS'; then
    bad "X-Drupal-Cache ainda MISS na 2ª request (confira max_age / cookies / auth)"
  else
    # Pode estar atrás de proxy que stripa o header; Cache-Control ainda ajuda.
    CC="$(grep -iE '^cache-control:' "$HDR2" || true)"
    if echo "$CC" | grep -Eq 'max-age=[1-9]'; then
      ok "Cache-Control com max-age>0 (header X-Drupal-Cache ausente)"
    else
      bad "sem X-Drupal-Cache HIT nem Cache-Control max-age>0"
    fi
  fi
  rm -f "$HDR1" "$HDR2"
else
  bad "curl não disponível; pulei checks HTTP"
fi

# --- arquivos públicos graváveis pelo Apache ---
FIXER="$ROOT/scripts/ops/fix-public-files-writable.sh"
if [[ -f "$FIXER" ]]; then
  if bash "$FIXER" --check >/dev/null 2>&1; then
    ok "sites/default/files gravável pelo usuário web"
  else
    bad "sites/default/files com diretório sem escrita web (rode scripts/ops/fix-public-files-writable.sh)"
  fi
else
  bad "scripts/ops/fix-public-files-writable.sh ausente"
fi

echo
echo "Resultado: $PASS ok, $FAIL fail"
if [[ "$FAIL" -gt 0 ]]; then
  exit 1
fi
exit 0
