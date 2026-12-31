# Implementation Plan: Acesso identificado pelo e-mail

**Branch**: `main`  
**Date**: 2026-12-31  
**Spec**: [spec.md](spec.md) · **Briefing**: [briefing.md](briefing.md) · **Checklist**: [checklists/requirements.md](checklists/requirements.md)  
**Pesquisa**: [research.md](research.md) · **Modelo**: [data-model.md](data-model.md) · **Contratos**: [ui](contracts/ui.md), [validação](contracts/validacao.md), [implantação](contracts/implantacao.md) · **Validação**: [quickstart.md](quickstart.md)  
**Predecessors**: `035-refatorar-login`, `077-login-redirect-perfil`, `088-cadastro-perfil-estudante`, `089-fix-cadastro-obrigatorios`  
**Hook**: `custom_configs_update_11143`  
**Input**: Especificação em `specs/090-login-email/spec.md`

## Summary

O login e a recuperação de senha aceitam e-mail ou nome de usuário, com prioridade ao e-mail. Os cadastros públicos deixam de pedir nome de usuário. O Drupal continua gravando um nome interno único. Contas existentes entram pelo e-mail já salvo ou pelo nome de usuário já gravado.

## Technical Context

| Item | Valor |
|------|--------|
| Language/Version | PHP 8.3+, Drupal 11, Twig, JS |
| Primary Dependencies | `drupal/mail_login` ^4.2 (mínimo 4.2.2); `custom_panel`, `custom_configs_users`, `custom_configs` |
| Storage | Sem field novo. Config `mail_login.settings`. Hooks 11143 e 11144 |
| Testing | Script `verify_090_login_email.php` + roteiro do quickstart |
| Target Platform | Docker local; VPS em produção |
| Constraints | Sem `core/`/`vendor/`; `config_ignore=*`; contrib first |
| Scale/Scope | Login, dois cadastros, dois perfis, fallbacks de nome, PRD |

## Constitution Check

| Gate | Status |
|------|--------|
| SDD — spec antes do código | PASS |
| Sem `core/` / `vendor/` | PASS |
| Deploy estrutural + hook idempotente | PASS — 11143 e 11144 |
| Prod-owned (071) | PASS — hook grava active config |
| Contrib first | PASS — mail_login |
| PRD guardião | PASS — atualização cirúrgica |

## Project Structure

```text
specs/090-login-email/
├── spec.md
├── briefing.md
├── checklists/requirements.md
├── plan.md
├── research.md
├── data-model.md
├── contracts/
│   ├── ui.md
│   ├── validacao.md
│   └── implantacao.md
├── tasks.md
└── quickstart.md
```
