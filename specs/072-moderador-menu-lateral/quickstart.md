# Quickstart: Menu lateral moderador (072)

## O que muda

Sidebar do painel moderador/admin passa a ter:

1. Candidaturas → `/painel/moderador/candidaturas`
2. Vagas → `/painel/moderador/vagas/lista`
3. Estudantes → `/painel/moderador/candidatos/lista`
4. Empresas → `/painel/moderador/empresas/lista`

## Deploy

```bash
# origem (após desenvolver)
vendor/bin/drush updb -y
vendor/bin/drush cex -y
vendor/bin/drush cr

# destino
bash scripts/deploy-prod.sh
```

Hook: `custom_configs_update_11104`.

## Validação

1. Login como `moderador`.
2. Abrir `/painel/moderador/candidaturas` — 4 links na sidebar; ativo = Candidaturas.
3. Clicar Vagas / Estudantes / Empresas — HTTP 200 e sidebar permanece.
4. Reexecutar `drush updb -y` — sem links duplicados.
