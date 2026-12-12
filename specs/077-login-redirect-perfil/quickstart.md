# Quickstart: Redirecionamento pós-login — validação e deploy

**Feature**: [spec.md](spec.md) | **Plan**: [plan.md](plan.md)

Comandos: `docker compose exec -T drupal vendor/bin/drush <cmd>` a partir da raiz do projeto (ou equivalente no container ativo).

Modelo: [data-model.md](data-model.md). Contrato: [contracts/post-login-redirect.md](contracts/post-login-redirect.md).

## Pré-requisitos

1. Stack local no ar.
2. Contas de teste: **candidato**, **empresa**, **moderador** (ou administrator), com senhas conhecidas.
3. Código do handler de login atualizado e commitado na branch da feature.
4. Código do handler atualizado. O redirect 077 em si não exige `cim`; se o deploy incluir `custom_configs_update_11114` (foto opcional), rodar a esteira com `updb`.

---

## A) Deploy (cache; updb se houver 11114)

### Qualquer ambiente

```bash
git pull
# Se o release incluir update 11114 (foto opcional): preferir scripts/deploy-prod.sh
docker compose exec -T drupal vendor/bin/drush cr
```

O redirect pós-login ativa só com código + `drush cr`. Em produção, preferir `scripts/deploy-prod.sh` após o `git pull`.

---

## B) Candidato sem destination (US1 → SC-001, SC-004)

1. Sessão anônima → abrir `/user/login` **sem** query `destination`.
2. Autenticar com conta só `candidato`.
3. **Esperado**: URL final `/painel/estudante/perfil`; conteúdo = painel de perfil do estudante (não home pública, não `/user`).

---

## C) Empresa sem destination (US2 → SC-002, SC-004)

1. Sessão anônima → `/user/login` sem `destination`.
2. Autenticar com conta só `empresa`.
3. **Esperado**: URL final `/painel/empresa/perfil`; conteúdo = painel de perfil da empresa.

---

## D) Destino explícito (US3 → FR-006)

1. Abrir `/user/login?destination=/vagas` (ou outro path interno válido).
2. Autenticar como candidato **ou** empresa.
3. **Esperado**: URL final respeita o destino informado (ex.: `/vagas`); **não** força `/painel/.../perfil`.

### D2) Destination externo (não forçar 400)

1. Abrir `/user/login?destination=https://example.com`.
2. Autenticar como candidato **ou** empresa.
3. **Esperado**: URL final = perfil do papel (`/painel/.../perfil`); **não** resposta 400 do core.

---

## E) Falha de autenticação (FR-005)

1. Em `/user/login`, enviar credenciais inválidas.
2. **Esperado**: permanece em `/user/login`; mensagem de erro; nenhum redirect para painel.

---

## F) Moderador / administrador — regressão (FR-004 → SC-003)

1. Login sem `destination` com conta `moderador` ou `administrator`.
2. **Esperado**: destino administrativo já usado hoje (listagem de candidaturas do moderador); sem regressão introduzida por esta feature.

---

## G) Dual-role (edge case / Assumptions)

1. Conta com papéis `empresa` **e** `candidato`.
2. Login sem `destination`.
3. **Esperado**: `/painel/empresa/perfil` (precedência empresa).
4. Acessar `/painel` com a mesma sessão → mesmo destino semântico (empresa).

---

## Checklist “deploy fácil”

- [x] Diff de redirect em `custom_panel` (handler / helper); sem `core/`/`vendor/` (foto opcional 11114 e polish auth são entregas adjacentes no mesmo release)
- [x] Sem YAML novo em `config/sync` exigindo `cim` para ativar o redirect
- [x] `drush cr` após deploy
- [x] Cenários B–F (+ D2 externo) validados; G coberto pelo helper `empresa+candidato`
