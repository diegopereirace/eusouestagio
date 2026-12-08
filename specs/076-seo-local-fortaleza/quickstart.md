# Quickstart: 076 SEO local Fortaleza

## Origem

```bash
# Após o código da feature estar no branch:
docker compose exec -T drupal vendor/bin/drush updb -y
docker compose exec -T drupal vendor/bin/drush cr
```

Com `config_ignore=*`, `drush cex` **não** espelha Metatag/Views no `config/sync`. Após o `updb`, gravar bootstrap/doc a partir da config ativa (já feito na implementação):

- `metatag.metatag_defaults.front.yml`
- `metatag.metatag_defaults.global.yml`
- `views.view.vagas.yml` (`page_1` metatag extender)

Destino continua só no **updb** (não depende do YAML).

## Destino (produção)

```bash
bash scripts/deploy-prod.sh
```

Feature efetiva no **updb** (`config_ignore=*`).

## Validação

1. View Source `/` — title/description/og com Fortaleza; JSON-LD. **Por enquanto** deve haver `noindex, nofollow` (indexação adiada até go-live).
2. View Source `/vagas` — title/description locais.
3. Home: H1 + pill Fortaleza; rodapé com endereço.
4. Re-rodar PageSpeed SEO na home.
