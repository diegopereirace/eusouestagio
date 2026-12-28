# Feature Specification: Ordenação das candidaturas do moderador

**Feature Directory**: `specs/084-moderador-candidaturas-ordenacao`  
**Created**: 2026-12-28  
**Status**: Active  
**Input**: Adicionar formas de ordenação na triagem. Escopo confirmado: lista de vagas com candidaturas e lista de candidatos da vaga; clique no título da coluna; na lista de vagas, colunas Vaga, Empresa, Cidade, Candidaturas e Última.

## Escopo

### Inclui

- `/painel/moderador/candidaturas`: o moderador ordena a tabela clicando em **Vaga**, **Empresa**, **Cidade**, **Candidaturas** ou **Última**. O segundo clique na mesma coluna inverte crescente/decrescente.
- Ordem inicial da lista de vagas permanece **Última** da mais recente para a mais antiga.
- `/painel/moderador/candidaturas/vaga/{vaga}`: o mesmo gesto em **Candidato**, **Curso / escolaridade**, **Status** e **Data**. Ordem inicial permanece **Data** da mais recente para a mais antiga.
- A coluna ativa mostra o sentido da ordem. **Status** e **Ação** da lista de vagas, e **Ação** da lista da vaga, não ordenam.
- Busca/filtros, paginação e **Voltar** preservam a ordem escolhida. Trocar a ordem volta à primeira página.
- Valor inválido de ordem na URL cai no padrão da tela.

### Fora

- Listagens Estudantes, Vagas, Empresas e candidaturas da empresa.
- Seletor “Ordenar por” além do clique no cabeçalho.
- Campo novo, `hook_update_N` e `config/sync`.

## User Stories

### US1 — Moderador reordena as vagas com candidatura (P1)

**Given** moderador/admin em `/painel/moderador/candidaturas`, **When** clica em **Candidaturas**, **Then** as vagas aparecem da com mais candidaturas para a com menos, e um novo clique inverte. **When** clica em **Vaga**, **Empresa** ou **Cidade**, **Then** a lista segue A–Z e o segundo clique Z–A.

### US2 — Moderador reordena os candidatos da vaga (P1)

**Given** a lista de uma vaga, **When** clica em **Candidato**, **Curso / escolaridade**, **Status** ou **Data**, **Then** a tabela segue essa coluna e o segundo clique inverte o sentido. Sem clique, continua da candidatura mais recente para a mais antiga.

### US3 — Ordem sobrevive ao restante da triagem (P1)

**Given** uma ordem e um filtro ativos, **When** o moderador pagina, filtra de novo, abre **Ver candidatos** e usa **Voltar**, **Then** a ordem da lista de vagas permanece. Trocar a coluna ou o sentido recomeça na primeira página.

## Success Criteria

- **SC-001**: Sem parâmetros de ordem, a lista de vagas continua da última candidatura mais recente para a mais antiga.
- **SC-002**: Cada coluna combinada em US1 e US2 altera a ordem visível da tabela inteira, não só da página atual.
- **SC-003**: Filtrar não descarta a ordem; ordenar não descarta o filtro.
- **SC-004**: **Voltar** devolve busca, página e ordem da lista de vagas.
- **SC-005**: Cabeçalho ativo indica crescente ou decrescente de forma visível e acessível.
