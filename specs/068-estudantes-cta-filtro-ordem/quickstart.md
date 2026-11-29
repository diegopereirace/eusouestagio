# Quickstart: 068-estudantes-cta-filtro-ordem

## Origem (dev)

```bash
drush updb -y
drush cex -y
drush cr
```

Validar em `/estudantes`:

1. CTA “Encontrar minha vaga” → `/estudantes#vagas-hero-search`.
2. Ordem: banner → filtro → Vagas de Destaque → Oportunidades → Benefícios → Jornada → CTA.

## Destino (produção)

```bash
git pull
drush cim -y
drush updb -y
drush cim -y
drush cr
```

Hook: `custom_configs_update_11100`.
