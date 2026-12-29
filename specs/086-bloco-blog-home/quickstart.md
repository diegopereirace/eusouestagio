# Quickstart: validação da Vitrine do Blog (086)

## Preparação

Base `http://localhost:8082`, com contas `administrator`, `moderador`, `candidato` e `empresa`. Antes de aplicar, salvar o HTML anônimo de `/` para comparação.

```powershell
docker compose exec -T drupal vendor/bin/drush updb -y
cd themes/custom/default; npm run build; cd ../../..
docker compose exec -T drupal vendor/bin/drush cr
docker compose exec -T drupal vendor/bin/drush php:script modules/custom/custom_configs/scripts/verify_086_blog_home.php
docker compose exec -T drupal vendor/bin/drush php:script modules/custom/custom_configs/scripts/verify_085_blog.php
```

Esperado: `11129` aplicado e os dois scripts com `OK`.

## A. Acesso (SC-001, SC-002, SC-006)

1. Conferir a [matriz](contracts/acesso-e-edicao.md) em `/` e em `/painel/moderador/blog/vitrine`.
2. Alternar a ordem: `moderador` → anônimo → `candidato`; depois `drush cr` e a ordem inversa.
3. Comparar o HTML anônimo com a referência: mesmo tamanho.
4. Liberar o Blog em `/admin/config/system/custom-blog` e repetir 1 e 2. O Público vê "Blog" no menu e no rodapé e abre `/blog`, mas não vê a Vitrine. Restaurar a restrição.
5. Como `administrator`, abrir `/vagas` e `/sobre-nos`: sem Vitrine.

## B. Navegação (SC-003)

1. A Vitrine fica depois de "Como funciona" e antes do rodapé.
2. Acionar título, capa, categoria e Chamada: artigo, artigo, categoria e `/blog`.
3. Desativar "Como funciona": a Vitrine continua por último. Reativar.

## C. Seleção e edição (SC-004)

Recarregar `/` após cada passo.

1. Estado inicial: artigos 1, 2 e 3 do seed.
2. Despublicar o artigo 1: o artigo 3 (próximo destaque) assume a frente. Remover todos os destaques: ordem por data.
3. Marcar um artigo antigo como destaque: ele vem primeiro.
4. Marcar um artigo recente de "Para Empresas": ausente na Vitrine e presente em `/blog`.
5. Como `administrator`, esvaziar a exclusão, excluir duas categorias e excluir todas. No último caso a Vitrine some; ao liberar uma categoria, volta.
6. Renomear e depois excluir uma categoria de teste excluída.
7. Como `moderador`, abrir o formulário pela lista de artigos e editar os três textos. O campo de categorias não aparece. Apagar o apoio; tentar salvar título em branco.
8. Restaurar artigos, destaques e configurações.

## D. Interface e SEO (SC-005)

1. Revisar 320, 360, 768 e 1280px com 1, 2 e 3 cards e com título longo, conforme [interface](contracts/ui.md).
2. Percorrer com Tab e emular `prefers-reduced-motion: reduce`.
3. Um `h1`, Vitrine em `h2`, cards em `h3`. Metatags e JSON-LD iguais aos de antes; nenhum `blog.js` ou fonte Inter acrescentado.
4. Regressão: `/blog` e relacionados de um artigo mantêm a data.

## E. Idempotência (SC-007)

Editar um texto, esvaziar apoio e exclusão e reexecutar:

```powershell
docker compose exec -T drupal vendor/bin/drush php:eval "echo \Drupal::service(Drupal\custom_blog\BlogProvisioner::class)->ensureHomeBlock();"
```

Esperado: edições preservadas e um único placement. Restaurar os valores.

## Exportação e deploy

```powershell
docker compose exec -T drupal vendor/bin/drush config:status
docker compose exec -T drupal vendor/bin/drush cex -y --deactivate-config-ignore
```

Manter em `config/sync` apenas `custom_blog.home.yml`, `views.view.blog.yml` e `block.block.default_views_block__blog_block_home.yml`.

Em produção, o hook `custom_configs_update_11129` ativa a Vitrine. O operador executa em `/var/www/html`:

```bash
bash scripts/deploy-prod.sh
php vendor/bin/drush.php php:script modules/custom/custom_configs/scripts/verify_086_blog_home.php
```

## Registro da validação local (2026-12-29)

### Antes da implementação

- `verify_085_blog.php`: `Artigos de exemplo presentes: 15` / `Modo restrito. OK.`
- `drush config:status`: nenhuma diferença visível com o `config_ignore` ativo.
- HTML anônimo de `/`: 60152 bytes.

### Resultados

| Cenário | Resultado |
|---------|-----------|
| A. Acesso | OK nos dois modos do Blog e nas duas ordens. HTML anônimo com 60152 bytes. Público recebe 403 na rota de edição. |
| B. Navegação | OK. Vitrine entre "Como funciona" e o rodapé; links de artigo, categoria e `/blog` funcionam. |
| C. Seleção e edição | OK em C1–C8, inclusive retorno após estado vazio, artigo sem categoria e envio forjado de categorias pelo `moderador`. |
| D. Interface e SEO | OK em 320, 360, 768 e 1280px com 1, 2 e 3 cards e textos longos. Foco visível, sem transições com movimento reduzido, metatags e JSON-LD iguais e data mantida no Blog. |
| E. Idempotência | OK. Edições preservadas e um único placement. |
| Verificação | `verify_086_blog_home.php` e `verify_085_blog.php` com `OK`. |

O peso local calculado foi 11, porque `default_ctav1vagas` (peso 10) não tem `request_path`. A Vitrine continua sendo a última seção.
