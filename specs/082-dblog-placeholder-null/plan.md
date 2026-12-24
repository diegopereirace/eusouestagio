# Implementation Plan: dblog resistente a placeholder NULL

**Date**: 2026-12-24  
**Spec**: [spec.md](spec.md)  
**Hook**: `custom_configs_update_11122`

## Summary

O Drupal 11.5.1 grava placeholder `NULL` no dblog e, na leitura, `FormattableMarkup` chama `Html::escape(string)` e derruba `/admin/reports/dblog`. O módulo `recaptcha` dispara isso ao logar `unknown-error` em `$error_codes[$code]`. A correção fica em `custom_configs`: sanitizar na escrita, na leitura da UI do dblog, no `updb` e no callback de validação do reCAPTCHA.

## Technical Context

| Item | Valor |
|------|--------|
| Stack | PHP 8 / Drupal 11.5.1 |
| Módulo | `custom_configs` |
| Storage | tabela `watchdog` (conteúdo, não config) |
| Deploy | `updb` (`11122`) + `drush cr` |
| Constraints | Sem `core/`/`vendor/`/contrib; sem SSH pelo agente |

## Approach

1. `WatchdogPlaceholderSanitizer` converte `NULL`/não-string em texto seguro.
2. `SanitizingDbLog` substitui a classe de `logger.dblog`.
3. `SafeDbLogController` sanitiza na leitura das rotas nativas do dblog.
4. `SafeDblogMessage` substitui o plugin `dblog_message` da View `watchdog` (`/admin/reports/dblog`).
5. `hook_captcha_alter` aponta a validação reCAPTCHA para callback customizado.
6. Hook `11122` repara `watchdog` em lote.

## Deploy destino

```text
git pull → composer install --no-dev → bash scripts/deploy-prod.sh
```

O `updb` aplica `11122`. O `cr` reconstrói rotas e o container (`logger.dblog` + subscriber).
