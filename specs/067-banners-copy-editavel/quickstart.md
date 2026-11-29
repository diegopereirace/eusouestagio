# Quickstart: 067-banners-copy-editavel

## Origem (dev)

1. Após fields criados: `docker compose exec -T drupal vendor/bin/drush cex -y`
2. `docker compose exec -T drupal vendor/bin/drush updb -y` (roda `11097`)
3. `docker compose exec -T drupal vendor/bin/drush cr`
4. Smoke: editar Banner Quem Somos e conferir `/sobre-nos`. Em `/para-sua-empresa` e `/estudantes`, alterar os botões de um slide e confirmar que o outro slide não muda.

## Destino (produção)

```text
git pull
php vendor/bin/drush.php cim -y
php vendor/bin/drush.php updb -y
php vendor/bin/drush.php cim -y
php vendor/bin/drush.php cr
```

Detalhe: [contracts/deploy-banners-copy-editavel.md](contracts/deploy-banners-copy-editavel.md)
