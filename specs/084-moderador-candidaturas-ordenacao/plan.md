# Plano: Ordenação das candidaturas do moderador

Implementação em `custom_panel` e CSS do tema `default`, sem config nova e sem `hook_update_N`.

## Summary

As duas listagens já paginam no banco e ordenam só por data. A feature lê `sort` e `order` na query, aplica `ORDER BY` antes do pager e transforma os cabeçalhos combinados em links que alternam o sentido.

## Technical Context

| Item | Valor |
|------|--------|
| Stack | PHP 8 / Drupal 11 / PostgreSQL |
| Módulos | `custom_panel`, tema `default` |
| Deploy | código + rebuild do tema + `drush cr` (sem `updb`) |
| Constraints | Sem `core/`/`vendor/`; URLs limpas; pager no banco |

## Approach

1. Lista de vagas: `sort` ∈ `vaga|empresa|cidade|total|ultima`, `order` ∈ `asc|desc`. Padrão `ultima`+`desc`. `GROUP BY v.nid` no PostgreSQL; ordenar por agregados (`MAX(...)`) para título, empresa (`COALESCE` do nó empresa ou do usuário `field_empresa_u`) e cidade.
2. Lista da vaga: consulta SQL paginada no lugar da entity query, para ordenar por nome do candidato (`field_nome_completo` ou username), curso (`field_nome_curso` ou `field_escolaridade`), status e `created`. Padrão `data`+`desc`.
3. Primeiro clique: texto em `asc`; totais e datas em `desc`. Clique na coluna ativa inverte. Parâmetro inválido = padrão.
4. Twig: cabeçalho ordenável é link; `aria-sort` na coluna ativa. Form GET leva `sort`/`order` ocultos quando não forem o padrão. **Voltar** devolve `lista_sort`/`lista_order` junto de `lista_q`/`lista_page`.
5. CSS em `css-painel.css` (rebuild `dist`) no vocabulário `.moderador-candidaturas`.
6. PRD: UC-13 e as duas rotas da seção 10.

URL padrão omite `sort` e `order`. Trocar ordem não envia `page`.

## Deploy destino

```text
git pull → composer install --no-dev → bash scripts/deploy-prod.sh
```

Não há update de banco. O `cr` da esteira publica Twig/CSS.
