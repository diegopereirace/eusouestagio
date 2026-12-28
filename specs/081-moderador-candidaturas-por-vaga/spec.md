# Feature Specification: Candidaturas do moderador agrupadas por vaga

**Feature Directory**: `specs/081-moderador-candidaturas-por-vaga`  
**Created**: 2026-12-13  
**Status**: Active  
**Input**: A triagem em `/painel/moderador/candidaturas` abre primeiro as vagas e, dentro de cada vaga, as candidaturas, com filtros, pager e a tabela no estilo das outras listagens do painel.

## Escopo

### Inclui

- `/painel/moderador/candidaturas` lista só vagas que tenham ao menos uma candidatura, 20 por página, da mais recente para a mais antiga.
- Filtro GET `q` por título da vaga ou nome da empresa (nó `empresa` ou usuário de `field_empresa_u`).
- Colunas: vaga (só o título), empresa, cidade, candidaturas (total numérico), **status** (badges com quantidade por status), data da última candidatura, ação **Ver candidatos**.
- `/painel/moderador/candidaturas/vaga/{vaga}` lista as candidaturas daquela vaga, 25 por página. `{vaga}` é o nid; a permissão é o papel, para a triagem abrir também vaga não publicada.
- Filtros GET `candidato` (nome ou e-mail) e `status`. Link **Voltar** devolve `q` e `page` da lista via `lista_q` e `lista_page`.
- Linha da candidatura: candidato com e-mail abaixo, data, badge de status, select + Salvar. O POST `/painel/moderador/candidaturas/status` permanece.
- CSS só em `.moderador-candidaturas`, no vocabulário visual da feature 073. Pager visível e centralizado.

### Fora

- Listagem da empresa (`/painel/empresa/candidaturas`).
- Campo novo, `hook_update_N` e `config/sync`.

## User Stories

### US1 — Moderador entra pela vaga (P1)

**Given** moderador/admin em `/painel/moderador/candidaturas`, **When** há candidaturas, **Then** vê vagas (não uma fila plana), com empresa, cidade, total, coluna **Status** (badges) e a data da última candidatura, e **Ver candidatos** abre só as daquela vaga.

### US2 — Paginação dos dois níveis (P1)

**Given** mais itens do que cabem na página, **When** o moderador troca de página na lista ou dentro da vaga, **Then** a página muda, o filtro permanece e **Voltar** retorna à página e à busca da lista.

### US3 — Filtros da triagem (P1)

**Given** a lista de vagas, **When** busca por título ou empresa, **Then** só entram vagas correspondentes e a paginação volta à primeira página. **Given** as candidaturas de uma vaga, **When** filtra por candidato ou status, **Then** a tabela mostra só o que combina.

## Success Criteria

- **SC-001**: A lista operacional pagina vagas, não candidaturas soltas.
- **SC-002**: Dentro da vaga, o pager usa `page` e não altera `lista_page`.
- **SC-003**: Filtrar não reenvia `page`.
- **SC-004**: Atualizar status continua pelo botão Salvar já existente.
- **SC-005**: Tabela, filtro e badge usam a paleta e o cabeçalho das listagens do moderador.
