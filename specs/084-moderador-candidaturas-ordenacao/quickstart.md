# Quickstart: Ordenação das candidaturas do moderador (084)

## Origem (local / Docker)

```powershell
npm run build --prefix themes/custom/default
docker compose exec -T drupal vendor/bin/drush cr
```

Sem `updb`. Sem `cex`.

## Conferência

1. Login moderador/admin → `/painel/moderador/candidaturas`.
2. Sem query: ordem por **Última**, mais recente primeiro.
3. Clicar **Vaga**, **Empresa**, **Cidade**, **Candidaturas**, **Última**: a tabela reordena; segundo clique inverte; a coluna ativa indica o sentido.
4. Buscar uma vaga, ordenar, paginar se houver páginas: o filtro permanece.
5. **Ver candidatos** → ordenar por **Candidato**, **Curso / escolaridade**, **Status**, **Data**. **Voltar** devolve a ordem da lista de vagas.
6. `?sort=foo&order=bar` cai no padrão da tela.

## Produção (operador)

```bash
cd /var/www/html
./scripts/deploy-prod.sh --dry-run
./scripts/deploy-prod.sh
```
