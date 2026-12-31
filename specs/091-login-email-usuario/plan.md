# Implementation Plan: Login por e-mail ou nome de usuário

**Branch**: `main` (workflow do projeto; scaffolding Spec Kit — `.specify/scripts` — ausente neste repo; setup executado manualmente a partir de `.specify/feature.json` → `specs/091-login-email-usuario`)  
**Date**: 2026-12-31  
**Spec**: [spec.md](spec.md) · **Checklist**: [checklists/requirements.md](checklists/requirements.md)  
**Pesquisa**: [research.md](research.md) · **Modelo**: [data-model.md](data-model.md) · **Contratos**: [interface](contracts/ui.md), [validação](contracts/validacao.md), [implantação](contracts/implantacao.md) · **Validação**: [quickstart.md](quickstart.md)  
**Predecessors**: `035-refatorar-login`, `077-login-redirect-perfil`, `088-cadastro-perfil-estudante`, `089-fix-cadastro-obrigatorios`, `090-login-email`  
**Hook**: `custom_configs_update_11145`  
**Input**: Especificação em `specs/091-login-email-usuario/spec.md` (checklist OK; zero `[NEEDS CLARIFICATION]`; clarificações de 2026-12-31)

## Summary

O login volta a aceitar o e-mail da conta ou o nome de usuário, com prioridade ao e-mail e sem distinguir maiúsculas. Os cadastros públicos continuam sem o campo Nome de usuário. A recuperação de senha continua só pelo e-mail e recusa o nome. Contas existentes entram pelos identificadores já gravados, sem reescrever o nome interno.

## Technical Context

| Item | Valor |
|------|--------|
| Language/Version | PHP 8.4, Drupal 11.5, Twig; PostgreSQL no local |
| Primary Dependencies | `drupal/mail_login` 4.2.2 (já instalado); `custom_configs`, `custom_configs_users`, `custom_panel` |
| Storage | Sem field novo. Config `mail_login.settings`. Hook `11145` |
| Testing | `verify_091_login_email_usuario.php` + ajuste pontual do `verify_090` + roteiro do [quickstart](quickstart.md) |
| Target Platform | Docker local (`http://localhost:8082`); VPS em produção |
| Project Type | Site Drupal — login nativo + forms customizados de cadastro/perfil |
| Performance Goals | Sem CSS/library nova; resolução por consulta de `mail` e `name` |
| Constraints | Sem `core/` / `vendor/` / patch em contrib; `config_ignore=*`; cadastros públicos sem Nome de usuário; recuperação só por e-mail |
| Scale/Scope | Login, recuperação, rótulos, hook, resolvedor, dois verifies, PRD |

**Estado atual verificado (2026-12-31):**

- Último hook: **`custom_configs_update_11144`**. Próximo livre: **`11145`**.
- `mail_login` 4.2.2 habilitado; `mail_login_email_only=1`; login e recuperação rotulados só como e-mail.
- `custom_panel_form_user_login_form_alter()` força título `E-mail`, placeholder de e-mail e descrição vazia.
- `UserLoginForm` limita o identificador a 60 caracteres; `UserPasswordForm` aceita 254.
- `UserPasswordForm` ainda carrega por `name` se o `mail` não coincidir.
- `mail_login` `lookupAccount()`: valor com cara de e-mail não cai no nome; busca de `name` diferencia maiúsculas no PostgreSQL.
- Cadastros públicos já sem Nome de usuário; `AccountIdentity` gera o nome interno; `user.mail` já instrui o e-mail.
- Local: 36 contas; zero colisão e-mail/nome; uma conta ativa sem e-mail; `verify_090` OK.

## Constitution Check

Não há `.specify/memory/constitution.md`; gates derivados de `.cursor/rules/`.

| Gate | Status | Evidência |
|------|--------|-----------|
| SDD — spec antes do código | PASS | `spec.md` + checklist; zero marcador de clarificação |
| Sem `core/` / `vendor/` | PASS | custom + config; contrib `mail_login` intacto |
| Reuso / contrib first | PASS | `mail_login` permanece; complemento mínimo no resolvedor |
| Deploy estrutural + hook idempotente | PASS | `11145` grava active config |
| Prod-owned (071) | PASS | YAML documenta; destino aplica pelo `updb` |
| Seeds imutáveis (057) | N/A | sem arquivo/`public://` |
| Clean URLs, cache, segurança | PASS | rotas iguais; CAPTCHA e flood mantidos; recusa do nome na recuperação |
| PRD guardião | PASS | atualização cirúrgica na implementação (UC-03, §4.2, §10) |

**Post-design**: gates mantidos. Sem violação. Complexidade extra só no resolvedor (R1–R2), no teto de 254 do login (R3) e na recusa do nome na recuperação (R5).

## Project Structure

### Documentation (this feature)

```text
specs/091-login-email-usuario/
├── spec.md
├── checklists/requirements.md
├── plan.md
├── research.md
├── data-model.md
├── contracts/
│   ├── ui.md
│   ├── validacao.md
│   └── implantacao.md
└── quickstart.md
```

### Source Code (mudanças planejadas)

```text
modules/custom/custom_configs/
├── custom_configs.install                          # 11145
├── custom_configs.services.yml                     # resolvedor + decorador de user.auth
├── src/AccountIdentity.php                         # permanece; resolvedor novo ao lado
└── scripts/
    ├── verify_091_login_email_usuario.php
    └── verify_090_login_email.php                  # asserção email_only

modules/custom/custom_configs/modules/custom_configs_users/
└── custom_configs_users.module                     # validadores de login e recuperação; ajuda admin

modules/custom/custom_panel/custom_panel.module     # rótulos, placeholder, maxlength, descrição
config/sync/mail_login.settings.yml                 # cex na origem
PRD.md
```

Cadastros, disponibilidade, perfis, mailer, redirect de `/user/register` e views da 090 permanecem, salvo regressão.

## Implementation approach

### WS0 — Preparação
Confirmar `11144`, `mail_login` 4.2.2 e `email_only=1`. Não misturar diff alheio. Referências do [quickstart](quickstart.md).

### WS1 — Config dual (FR-001, FR-018)
Hook `11145`: `email_only=0`, case insensitive, rótulos de login duais, rótulos de recuperação ainda `E-mail`. `drush cex` na origem. Ver R1, R4, R8.

### WS2 — Resolução com prioridade ao e-mail (FR-002, FR-003, FR-018)
Resolvedor: `mail` sem distinguir maiúsculas; senão `name` sem distinguir maiúsculas. Decorador de `user.auth` e validador final do login relendo o POST. Ver R1, R2 e [data-model.md](data-model.md).

### WS3 — Textos e teto do login (FR-004, FR-015)
Painel e config: rótulo, descrição visível, placeholder, `#maxlength` 254. Card visual intacto. Ver R3, R4 e [ui.md](contracts/ui.md).

### WS4 — Recuperação só por e-mail (FR-005)
Validação que recusa valor que não seja e-mail e nunca carrega por `name`. Ver R5 e [validacao.md](contracts/validacao.md).

### WS5 — Preservar 090 (FR-007–FR-012, FR-016)
Cadastros sem nome de usuário, geração interna, disponibilidade por e-mail, aviso no perfil, `user.mail`, fallback visível. Ajuda admin do nome interno. Ver R6, R7.

### WS6 — Deploy, PRD e verificação (FR-006, FR-013, FR-014)
`verify_091`, ajuste do `verify_090`, PRD, `updb`/`cex`/`cr` locais. Produção: operador + `scripts/deploy-prod.sh`. Ver R8–R10.

## Riscos

| Risco | Mitigação |
|-------|-----------|
| Só desligar `email_only` e o PostgreSQL recusar nome com outra capitalização | Resolvedor case-insensitive (R1, R2) |
| E-mail com outra caixa perder para o nome de outra conta | `mail` primeiro, inclusive case-insensitive (R2) |
| Validador do contrib regravar `uid` | Validador final relê o POST (R2) |
| Painel continuar rotulando só `E-mail` | Alter do login na 091 (R4) |
| Core da recuperação ainda aceitar o nome | Validação customizada (R5) |
| E-mail longo cortado em 60 caracteres | `#maxlength` 254 (R3) |
| `verify_090` falhar após o login dual | Ajustar só a asserção de `email_only` (R9) |
| Hook `11143` já executado não reaplicar config | `11145` novo (R8) |

## Constitution Check (pós-desenho)

Sem violações. Próximo comando: `/speckit-tasks`.
