# Implementation Plan: Cadastro e perfil do estudante

**Branch**: `main` (workflow do projeto; scaffolding Spec Kit — `.specify/scripts` — ausente neste repo; setup executado manualmente a partir de `.specify/feature.json` → `specs/088-cadastro-perfil-estudante`)  
**Date**: 2026-12-31  
**Spec**: [spec.md](spec.md) · **Briefing**: [briefing.md](briefing.md) · **Checklist**: [checklists/requirements.md](checklists/requirements.md)  
**Pesquisa**: [research.md](research.md) · **Modelo**: [data-model.md](data-model.md) · **Contratos**: [interface](contracts/ui.md), [navegação](contracts/navegacao.md), [implantação](contracts/implantacao.md) · **Validação**: [quickstart.md](quickstart.md)  
**Predecessors**: `059-cadastro-candidato-legal`, `077-login-redirect-perfil`, `083-feedback-prod-cadastro`  
**Hook**: `custom_configs_update_11142` (limpa a fila `cadastro_adaptacao_pendente` sem enviar e-mail)  
**Input**: Especificação em `specs/088-cadastro-perfil-estudante/spec.md` (checklist OK; zero `[NEEDS CLARIFICATION]`)

## Summary

O visitante cria a conta de estudante só com usuário, e-mail e termos; o estudante edita o perfil só com e-mail obrigatório. Sexo, identidade de gênero, estado civil, filhos, nacionalidade e estado natal saem dos dois formulários e permanecem gravados para a ficha do moderador. A lista de anos da previsão de formatura passa a começar no ano corrente. Some o bloqueio que prendia a conta sem RG, curso ou matrícula, e deixa de sair o aviso de adaptação.

## Technical Context

| Item | Valor |
|------|--------|
| Language/Version | PHP 8.3+ (`declare(strict_types=1)` nos arquivos novos), Drupal 11, Twig, JS Drupal behavior |
| Primary Dependencies | `custom_configs_users` (`CandidatoRegistrationForm`, login/reset, mailer, subscriber), `custom_panel` (`CandidatoEditForm`), CAPTCHA já no ponto do cadastro. Nenhum pacote novo |
| Storage | Fields `user` existentes; State da fila de aviso. Sem field/storage/display novo |
| Testing | `verify_088_cadastro_perfil_estudante.php` + roteiro do [quickstart](quickstart.md); PHPUnit só se o helper de anos existir e o binário estiver disponível |
| Target Platform | Docker local (`http://localhost:8082`); VPS Apache em produção |
| Project Type | Site Drupal — forms customizados |
| Performance Goals | Sem CSS/JS/library nova; lista de anos calculada na montagem do form |
| Constraints | Sem `core/`/`vendor/`; `config_ignore=*`; sem SSH pelo agente; não apagar valores históricos; não alterar cadastro de empresa |
| Scale/Scope | 2 forms, 1 JS de cadastro, login/reset, subscriber, mailer/cron, 1 hook de State, PRD cirúrgico |

**Estado atual verificado (2026-12-31):**

- Último hook: **`custom_configs_update_11141`** → próximo livre **`11142`**.
- Cadastro: `CandidatoRegistrationForm` em `/cadastro/candidato`; edição: `CandidatoEditForm` em `/painel/estudante/perfil`.
- Seis campos ainda montados nos dois forms; `field_sexo` está `#required` nos dois.
- `getYearOptions()`: `for ($year = $current_year - 1; $year <= $current_year + 15; $year++)`.
- Cadastro `#required`: usuário, e-mail, senha condicional, nome, CPF, RG, órgão, nascimento, sexo, endereço completo, telefone, instituição (todas as colunas da linha), escolaridade, período, curso, tipo, horário, mês/ano da previsão, disponibilidade, matrícula.
- Edição `#required`: e-mail, nome, CPF, RG, nascimento, sexo, curso, mês/ano, matrícula.
- `validateForm` do cadastro recusa CPF/RG/previsão vazios; o da edição recusa também curso, matrícula e nome curto. JS do cadastro exige CPF com 11 dígitos mesmo vazio.
- Submit da edição percorre os seis campos e grava `NULL` se o valor vier vazio — risco de apagar histórico se o input sumir e o loop permanecer.
- Bloqueio: `EstudanteCadastroIncompletoSubscriber` + `hook_user_login` + submit do reset de senha + alerta no form + rollback no cadastro se RG/curso/matrícula faltarem.
- `user.settings.verify_mail`: cadastro sem senha na tela.
- `field_rg` `required: true` na config; save programático dos forms customizados não chama validação de entidade.
- Consulta: `candidato-perfil.html.twig` e ficha do moderador ainda exibem os seis campos.
- Fila: `CadastroAdaptacaoMailer` + `hook_cron`; hooks `11132`–`11138` já trataram envio/reenvio.

## Constitution Check

Não há `.specify/memory/constitution.md`; gates derivados de `.cursor/rules/`.

| Gate | Status | Evidência |
|------|--------|-----------|
| SDD — spec antes do código | PASS | `spec.md` + checklist; briefing usado só no plano |
| Sem `core/` / `vendor/` | PASS | `custom_configs_users`, `custom_panel`, script em `custom_configs` |
| Reuso / sem storages novos | PASS | fields atuais; nada criado |
| Deploy estrutural + hook idempotente | PASS | sem estrutura nova; `11142` só limpa State da fila |
| Prod-owned (071) | PASS | comportamento em código; `cim` não é o veículo |
| Seeds imutáveis (057) | N/A | sem arquivo/`public://` |
| Clean URLs, cache, segurança | PASS | rotas iguais; CAPTCHA e unicidade mantidos; `drush cr` após PHP/services/JS |
| PRD guardião | PASS | atualização cirúrgica na implementação (UC-03/04, §3.2, §5.3) |
| Contrib first / custom mínimo | PASS | ajuste dos forms já existentes |

**Post-design**: gates mantidos. Sem violação. Complexidade extra só na preservação de previsão com ano passado (R4) e na fila de e-mail (R9).

## Project Structure

### Documentation (this feature)

```text
specs/088-cadastro-perfil-estudante/
├── spec.md
├── briefing.md
├── checklists/requirements.md
├── plan.md
├── research.md
├── data-model.md
├── contracts/
│   ├── ui.md
│   ├── navegacao.md
│   └── implantacao.md
└── quickstart.md
```

### Source Code (mudanças planejadas)

```text
modules/custom/custom_configs/modules/custom_configs_users/
├── src/Form/CandidatoRegistrationForm.php
├── src/PrevisaoFormaturaAnos.php          # novo helper compartilhado
├── src/EventSubscriber/EstudanteCadastroIncompletoSubscriber.php
├── src/CadastroAdaptacaoMailer.php
├── src/EstudanteCadastroObrigatorio.php   # deixa de travar uso/gravação
├── custom_configs_users.module            # login, reset, cron
├── custom_configs_users.services.yml      # subscriber, se removido
└── js/forms-validation.js

modules/custom/custom_panel/src/Form/CandidatoEditForm.php
modules/custom/custom_configs/custom_configs.install   # 11142
modules/custom/custom_configs/scripts/verify_088_cadastro_perfil_estudante.php
PRD.md
```

Consulta (`candidato-perfil`, ficha do moderador, `EstudanteCadastro`) permanece. Empresa permanece.

## Implementation approach

### WS0 — Preparação
Confirmar `11142` livre. Não misturar diff de outras features. Referências do [quickstart](quickstart.md).

### WS1 — Campos retirados (FR-001–005, FR-033)
Remover os seis inputs dos dois forms. No submit da edição, não gravar esses machine names. Consulta intacta. Ver [ui.md](contracts/ui.md) e R1–R2.

### WS2 — Anos da previsão (FR-006–011)
Helper com ano corrente … +15; forms e validação mês/ano; preservação de ano passado no save da edição (R3–R4).

### WS3 — Opcionalidade (FR-012–025)
Baixar `#required`, asterisco da previsão, `validateForm` só com valor, JS do CPF, linhas vazias de paragraph, recusa de linha pela metade (R5–R7). Manter CAPTCHA, unicidade e senha condicional.

### WS4 — Cadastro parcial (FR-026–030)
Desligar redirect, alerta, desvio de login/reset e rollback do cadastro. Encerrar envios e fila (R8–R9). Contrato em [navegacao.md](contracts/navegacao.md).

### WS5 — Deploy, PRD e verificação (FR-031–034)
Hook `11142`, script de verificação, `PRD.md`, `updb` + `cr` locais. Produção: operador + `scripts/deploy-prod.sh`. Sem `cex` previsto.

## Riscos

| Risco | Mitigação |
|-------|-----------|
| Save da edição apagar os seis campos | Tirar os nomes do loop de submit (R1) |
| JS do cadastro recusar CPF vazio | Afrouxar só a regra do candidato (R6) |
| Save da edição apagar previsão com ano passado | Preservar valor quando os selects vierem vazios (R4) |
| Cron reenviar “complete seu cadastro” | `11142` + mailer/cron inertes (R9) |
| Conta mínima apagada no submit | Remover rollback por `EstudanteCadastroObrigatorio` (R8) |
| `field_rg` required no admin | Fora de escopo; forms customizados não validam a entidade (R10) |
| `phpunit` ausente | Script Drush + roteiro no navegador (R11) |

## Constitution Check (pós-desenho)

Sem violações.
