# Implementation Plan: Cadastro, candidaturas, alertas e painel do moderador

**Date**: 2026-12-28  
**Spec**: [spec.md](spec.md)  
**Hook**: `custom_configs_update_11123`

## Summary

Produção: o form `/cadastro/candidato` já tem Contato e Acadêmico; o moderador abre `/user/{uid}` e seções vazias somem. Apply não dispara alerta de candidatura; destinatário é o `mail` do papel `moderador`. Esta feature cria ficha e listagens no painel, persiste fields faltantes, configura `alert_recipients` e dispara os dois e-mails.

## Technical Context

| Item | Valor |
|------|--------|
| Stack | PHP 8 / Drupal 11 |
| Módulos | `custom_configs`, `custom_configs_users`, `custom_notifications`, `custom_candidaturas`, `custom_panel`, tema `default` |
| Deploy | `updb` (`11123`) via `scripts/deploy-prod.sh` + `drush cr` |
| Constraints | Sem `core/`/`vendor/`; sem IP/chave no Git; `config_ignore=*` em prod |

## Approach

1. Fields user via Entity API no hook `11123` + submit `hasField`.
2. Config `custom_notifications.settings.alert_recipients`; envios usam só essa lista.
3. `VagasAplicadasController::apply()` chama `notificarModeradores` + `candidatura_confirmacao`.
4. Rotas ficha e listagem de estudantes; View `user_admin_people` page_2 desabilitada (mesmo path).
5. Subtítulo no `PanelPageHeaderBlock` via `_subtitle` da rota.
6. `user.data` + `hook_user_login` para destination interno pós-cadastro.

## Deploy destino

```text
git pull → composer install --no-dev → bash scripts/deploy-prod.sh
```
