# Quickstart: Redirecionamento pós-login — validação e deploy

**Feature**: [spec.md](spec.md) | **Plan**: [plan.md](plan.md)

Comandos: `docker compose exec -T drupal vendor/bin/drush <cmd>` a partir da raiz do projeto (ou equivalente no container ativo).

Modelo: [data-model.md](data-model.md). Contrato: [contracts/post-login-redirect.md](contracts/post-login-redirect.md).

## Pré-requisitos

1. Stack local no ar.
2. Contas de teste: **candidato**, **empresa**, **moderador** (ou administrator), com senhas conhecidas.
3. Código do handler de login atualizado e commitado na branch da feature.
4. **Nenhuma** config estrutural nova — sem `cim`/`updb` necessários (ver [research.md](research.md) R5).

---

## A) Deploy (apenas cache)

### Qualquer ambiente

```bash
git pull
docker compose exec -T drupal vendor/bin/drush cr
```

Não há `drush cex`/`cim`/`updb` nesta feature.

Em produção, preferir a esteira `scripts/deploy-prod.sh` após o `git pull` (o `cr` final cobre o registry de hooks); sem passos manuais no admin.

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

- [ ] Diff limitado a `custom_panel` (handler / helper); sem `core/`/`vendor/`
- [ ] Sem YAML novo em `config/sync` exigindo `cim` para ativar a feature
- [ ] `drush cr` após deploy
- [ ] Cenários B–F (e G se houver conta dual-role) validados
