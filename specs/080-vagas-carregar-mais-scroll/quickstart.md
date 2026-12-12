# Quickstart: Scroll do Carregar mais (/vagas)

## O que muda

Após clicar em **Carregar mais vagas** em `/vagas`, a página ancora no **primeiro card novo** (não no topo). Correção voltada ao Safari iOS.

## Validar localmente

1. Rebuild do tema:

```bash
cd themes/custom/default
npm run build
```

2. Limpar cache Drupal:

```bash
docker compose exec -T drupal php vendor/bin/drush.php cr
```

3. Abrir `/vagas` (DevTools mobile ou iPhone):
   - Rolar até o botão e clicar **Carregar mais vagas**.
   - Confirmar que a lista anexa (~10 cards se havia 5) e a viewport fica no 6º card (primeiro da página nova), abaixo do header sticky.
   - Confirmar que **não** sobe ao topo do documento.

## Deploy destino

Apenas tema/assets + `drush cr` (sem `updb`/`cim` para esta feature). Preferir `bash scripts/deploy-prod.sh` se for o fluxo habitual do release.
