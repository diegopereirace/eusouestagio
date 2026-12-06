# Feature Specification: Textos Legais (Termos de Uso e Política de Privacidade)

**Feature Directory**: `specs/075-textos-legais-lgpd`
**Created**: 2026-12-06
**Status**: Implementado (pendências de preenchimento jurídico abaixo)
**Predecessors**: `059-cadastro-candidato-legal` (Nodes e aliases), `074-lgpd-consentimento-cookies` (cookies)

## Escopo

### Inclui

- Redação do conteúdo de `/termos-de-uso` e `/politica-de-privacidade` (versão `1.0`, 06/12/2026) conforme LGPD (Lei 13.709/2018), Marco Civil da Internet (Lei 12.965/2014), CDC (Lei 8.078/1990) e Lei do Estágio (Lei 11.788/2008).
- Texto versionado em `modules/custom/custom_configs/assets/legal/*.html` (formato `full_html`), alinhado ao que o portal realmente coleta (PRD §3.2: candidato, empresa; webform `contato`; reCAPTCHA; ViaCEP via proxy; cookies da feature 074).
- `custom_configs_update_11107`: grava o body **somente** se vazio ou ainda placeholder do seed `11089`. Reexecução = no-op; edição editorial/jurídica posterior nunca é sobrescrita (prod-owned 071).

### Fora

- Alterar Nodes, aliases ou menus (já garantidos por `11089`).
- Alterar o fluxo de aceite do cadastro (checkbox único `field_termo`).
- Revisão jurídica final por advogado (o texto é uma base de melhores práticas, não parecer jurídico).

## Pendências para o cliente / jurídico

1. Substituir `[RAZÃO SOCIAL]` e `[00.000.000/0000-00]` (identificação do controlador) nas duas páginas, editando o Node no admin.
2. Confirmar o foro (Comarca de Fortaleza/CE, deduzido do endereço do rodapé) e o e-mail do canal de privacidade (`contato@eusousestagio.com`).
3. Validar as promessas operacionais: logs de acesso por 6 meses, resposta a solicitações em até 15 dias, eliminação de dados na exclusão da conta, idade mínima de 16 anos e ciência do responsável para 16–17 anos.
4. Recomendação: separar no cadastro de candidato um consentimento específico e destacado para dado de saúde (deficiência/CID), exigido pelo art. 11, I da LGPD.
5. Ao alterar materialmente o texto, atualizar a "Versão" e a "Última atualização" no topo e avaliar incremento da `policy_version` de cookies (074) se mudarem finalidades.

## Deploy

`git pull` → `bash scripts/deploy-prod.sh` (`updb` → `cim` → `updb` → `cim` → `cr`). Sem `drush cex` (nenhuma config estrutural alterada).

## Verificação

```text
GET /termos-de-uso → 200, título "Termos de Uso", 17 seções
GET /politica-de-privacidade → 200, título "Política de Privacidade", 13 seções
drush updb -y (2ª vez) → sem pendência; body editado no admin permanece intacto
```
