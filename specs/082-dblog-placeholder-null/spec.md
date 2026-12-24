# Feature Specification: dblog resistente a placeholder NULL

**Feature Directory**: `specs/082-dblog-placeholder-null`  
**Created**: 2026-12-24  
**Status**: Active  
**Input**: A tela `/admin/reports/dblog` em produção cai com “O site encontrou um erro inesperado”. Em 2026-12-21 a causa foi um registro do canal `reCAPTCHA web service` com `@error = NULL`. A limpeza pontual no banco não impede o próximo log inválido de derrubar a página de novo.

## Escopo

### Inclui

- Impedir que `/admin/reports/dblog` (View `watchdog` neste site) e as telas nativas do dblog caiam quando um registro tiver placeholder `NULL` ou outro valor que `Html::escape()` recusa.
- Sanitizar placeholders na gravação do dblog, para logs novos não nascerem inválidos.
- Reparar, via `hook_update_N` idempotente, registros já gravados na tabela `watchdog`.
- Trocar a validação do reCAPTCHA v2 por um callback customizado que sempre registra mensagem textual (o contrib grava `@error = NULL` quando o código cai em `unknown-error`).

### Fora

- Alterar `core/`, `vendor/` ou `modules/contrib/`.
- Ajuste manual da chave/hostname do Google reCAPTCHA (operacional; o mismatch continua sendo logado, só deixa de derrubar o dblog).
- SSH pelo agente.

## User Stories

### US1 — Admin abre os logs (P1)

**Given** um registro `watchdog` com placeholder `NULL`, **When** o admin abre `/admin/reports/dblog`, **Then** a lista renderiza e o site não mostra o erro genérico.

### US2 — Log novo não reabre o incidente (P1)

**Given** o reCAPTCHA falha com código desconhecido, **When** o Drupal grava o watchdog, **Then** o placeholder é string e a listagem continua abrindo.

### US3 — Deploy repara o histórico (P1)

**Given** produção com registros antigos inválidos, **When** o operador roda `updb`, **Then** os placeholders `NULL` viram string e a reexecução é no-op.

## Success Criteria

- Reproduzir o `TypeError` de `Html::escape()` com `@error = NULL` e, depois da correção, a mesma linha renderiza.
- `custom_configs_update_11122` percorre `watchdog` em lote e é idempotente.
- Sem mudança em `core/` ou contrib.
