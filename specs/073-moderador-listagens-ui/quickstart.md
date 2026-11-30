# Quickstart: UI listagens moderador (073)

## O que muda

Listagens Views do painel moderador (Estudantes, Empresas, Vagas):

- Filtro e ações em massa com botões/selects de largura intrínseca no desktop
- Tabelas com tipografia e espaçamento de células melhorados
- Classe `moderador-candidatos` nas displays page_2/page_3 de `user_admin_people`

## Deploy

```bash
# origem (após desenvolver)
cd themes/custom/default && npm run build && cd -
vendor/bin/drush updb -y
# Com config_ignore=* o cex não sobrescreve sync a partir da active;
# alinhar views.view.user_admin_people.yml no Git ao estado do hook (documentação/bootstrap).
vendor/bin/drush cex -y
vendor/bin/drush cr

# destino
bash scripts/deploy-prod.sh
```

Hook: `custom_configs_update_11105` (fonte operacional em prod = active via updb).

## Validação

1. Login como `moderador`.
2. Abrir `/painel/moderador/empresas/lista` — select Ação e Aplicar não full-width; tabela legível.
3. Repetir em `/painel/moderador/candidatos/lista` e `/painel/moderador/vagas/lista`.
4. Viewport &lt;768px — Filtrar pode ser full-width.
5. Cadastro de vaga no painel — selects de formulário ainda full-width.
6. Reexecutar `drush updb -y` — sem alteração indevida além do ensure da css_class.
