# Implementation Plan: Campos obrigatórios do cadastro de candidato

**Branch**: `main` (workflow do projeto; scaffolding Spec Kit — `.specify/scripts` — ausente neste repo; setup executado manualmente a partir de `.specify/feature.json` → `specs/089-fix-cadastro-obrigatorios`)  
**Date**: 2026-12-31  
**Spec**: [spec.md](spec.md) · **Briefing**: [briefing.md](briefing.md) · **Checklist**: [checklists/requirements.md](checklists/requirements.md)  
**Pesquisa**: [research.md](research.md) · **Modelo**: [data-model.md](data-model.md) · **Contratos**: [interface](contracts/ui.md), [validação](contracts/validacao.md), [implantação](contracts/implantacao.md) · **Validação**: [quickstart.md](quickstart.md)  
**Predecessors**: `059-cadastro-candidato-legal`, `083-feedback-prod-cadastro`, `088-cadastro-perfil-estudante`  
**Hook**: nenhum (`11142` permanece o último; `11143` livre)  
**Input**: Especificação em `specs/089-fix-cadastro-obrigatorios/spec.md` (checklist OK; zero `[NEEDS CLARIFICATION]`; Q1 senha posterior; Q2 semestre = duração do curso)

## Summary

O visitante volta a precisar, no cadastro público, de nome completo, WhatsApp, nascimento, cidade, bairro, escolaridade, nome da instituição, curso, duração em semestres e turno, além de usuário, e-mail e termos. A senha continua sendo definida depois, pelo e-mail. Da instituição só o nome é obrigatório. Período matriculado e os demais campos atuais seguem opcionais. A edição de perfil e as contas já existentes não mudam.

## Technical Context

| Item | Valor |
|------|--------|
| Language/Version | PHP 8.3+ (`declare(strict_types=1)` nos arquivos novos), Drupal 11, Twig, JS Drupal behavior |
| Primary Dependencies | `custom_configs_users` (`CandidatoRegistrationForm`, `CandidatoLinhaParagraph`, `forms-validation.js`). CAPTCHA já no ponto do cadastro. Nenhum pacote novo |
| Storage | Fields `user` existentes. Sem field/storage/display novo. Sem hook |
| Testing | `verify_089_fix_cadastro_obrigatorios.php` + ajuste pontual do `verify_088` no cadastro + roteiro do [quickstart](quickstart.md) |
| Target Platform | Docker local (`http://localhost:8082`); VPS Apache em produção |
| Project Type | Site Drupal — form customizado de cadastro |
| Performance Goals | Sem CSS/library nova; mesmas máscaras e o mesmo JS de validação |
| Constraints | Sem `core/`/`vendor/`; `config_ignore=*`; sem SSH pelo agente; não alterar edição de perfil nem cadastro de empresa; não revalidar contas antigas |
| Scale/Scope | 1 form, 1 helper de linha (uso só no cadastro), 1 JS, 1–2 scripts de verificação, PRD cirúrgico |

**Estado atual verificado (2026-12-31):**

- Último hook: **`custom_configs_update_11142`**. Esta feature não precisa de `11143`.
- Cadastro: `CandidatoRegistrationForm` em `/cadastro/candidato`; `#required` só em usuário e e-mail (senha só se `verify_mail` desligado).
- Local e produção: `verify_mail = 1`; senha fora da tela, com aviso de definição posterior.
- `validateForm` do cadastro aceita vazios em nome, nascimento, endereço, contato e formação; CPF/RG/previsão só com valor; termos no PHP.
- Instituição no cadastro: `CandidatoLinhaParagraph` recusa linha iniciada sem todos os campos, inclusive endereço.
- Contato na tela: rótulo “Telefone”; máscara de 11 dígitos; sem checagem PHP de telefone.
- `field_duracao_curso` é string opcional; `field_periodo_letivo` é opcional.
- JS do cadastro: usuário, e-mail, termos, CPF vazio ou 11 dígitos, e demais `[required]`.
- Edição: `CandidatoEditForm` com `#required` só no e-mail; instituição nova ainda exige linha completa.
- Field instances dos novos obrigatórios estão `required: false`; o save do form não valida a entidade.
- Navegação de conta parcial: subscriber inerte (088).

## Constitution Check

Não há `.specify/memory/constitution.md`; gates derivados de `.cursor/rules/`.

| Gate | Status | Evidência |
|------|--------|-----------|
| SDD — spec antes do código | PASS | `spec.md` + checklist; briefing usado só no plano |
| Sem `core/` / `vendor/` | PASS | `custom_configs_users`, scripts em `custom_configs` |
| Reuso / sem storages novos | PASS | `field_telefone` e demais fields atuais |
| Deploy estrutural + hook idempotente | PASS | sem estrutura nova; comportamento em código |
| Prod-owned (071) | PASS | PHP/JS sobem no deploy; `cim` não é o veículo |
| Seeds imutáveis (057) | N/A | sem arquivo/`public://` |
| Clean URLs, cache, segurança | PASS | rota igual; CAPTCHA e unicidade mantidos; `drush cr` após PHP/JS |
| PRD guardião | PASS | atualização cirúrgica na implementação (§3.2 e §10) |
| Contrib first / custom mínimo | PASS | ajuste do form já existente |

**Post-design**: gates mantidos. Sem violação. Complexidade extra só na regra de instituição do cadastro (R7) e no formato de 11 dígitos do WhatsApp (R4).

## Project Structure

### Documentation (this feature)

```text
specs/089-fix-cadastro-obrigatorios/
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
└── quickstart.md
```

### Source Code (mudanças planejadas)

```text
modules/custom/custom_configs/modules/custom_configs_users/
├── src/Form/CandidatoRegistrationForm.php
├── src/CandidatoLinhaParagraph.php          # só se o cadastro precisar de constante do nome
└── js/forms-validation.js

modules/custom/custom_configs/scripts/verify_089_fix_cadastro_obrigatorios.php
modules/custom/custom_configs/scripts/verify_088_cadastro_perfil_estudante.php  # asserções de cadastro
PRD.md
```

`CandidatoEditForm`, consulta, empresa, subscriber e mailer permanecem.

## Implementation approach

### WS0 — Preparação
Confirmar `11142` como último hook e `verify_mail` ligado. Não misturar diff de outras features. Referências do [quickstart](quickstart.md).

### WS1 — Marcas e rótulo (FR-001, FR-003, FR-006, FR-019, FR-028)
`#required` na lista da tela; rótulo WhatsApp; senha continua condicional a `verify_mail`. Ver [ui.md](contracts/ui.md) e R1–R4.

### WS2 — Recusa no servidor e no navegador (FR-018, FR-020, FR-021)
`validateForm` com `trim` nos obrigatórios; WhatsApp com 11 dígitos; JS acompanha. Manter CPF, RG, previsão, unicidade, termos e CAPTCHA (R5, R6, R8).

### WS3 — Instituição só pelo nome (FR-012–016)
Primeira linha exige nome; endereço da instituição opcional; extra vazia ignorada; extra iniciada exige nome. Edição intacta (R7). Ver [validacao.md](contracts/validacao.md).

### WS4 — Curso, experiência e limites (FR-008, FR-011, FR-025–027, FR-031, FR-032)
Período matriculado opcional. Curso e experiência como hoje. Sem mudança na edição nem nas contas antigas (R3, R9).

### WS5 — Deploy, PRD e verificação (FR-030)
Sem hook e sem `cex`. Script 089, ajuste do 088 no cadastro, `PRD.md`, `drush cr` local. Produção: operador + `scripts/deploy-prod.sh` (R10–R12).

## Riscos

| Risco | Mitigação |
|-------|-----------|
| JS aceitar WhatsApp mascarado pela metade | Checagem de 11 dígitos no PHP e no JS (R4, R6) |
| `#required` deixar passar só espaços | `trim` no `validateForm` (R5) |
| Afrouxar instituição também na edição | Mudança só no form de cadastro (R7) |
| `verify_088` falhar após aceitar instituição só com nome | Ajustar só as asserções de cadastro do 088 (R11) |
| Field `required` no admin | Não alterar instances (R10) |
| Conta antiga bloqueada | Não reativar subscriber nem revalidar perfil (R9) |
| `phpunit` ausente | Script Drush + roteiro no navegador (R11) |

## Constitution Check (pós-desenho)

Sem violações.
