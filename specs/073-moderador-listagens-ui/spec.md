# Feature Specification: UI das listagens do painel moderador

**Feature Directory**: `specs/073-moderador-listagens-ui`  
**Created**: 2026-11-30  
**Status**: Active  
**Input**: Painel de moderador — filtros, ações em massa e tabelas das listagens Views com botões largos/desalinhados e células mal distribuídas.

## Escopo

### Inclui

- Polimento visual (CSS) das listagens Views em `/painel/moderador/candidatos/lista`, `/painel/moderador/empresas/lista` e `/painel/moderador/vagas/lista`.
- Filtro exposto: campos com largura coerente; botão **Filtrar** alinhado e com largura intrínseca no desktop.
- Ações em massa: select **Ação** e botão **Aplicar aos itens selecionados** em linha, largura intrínseca no desktop.
- Tabelas: tipografia, padding e alinhamento de células/headers; coluna Operações compacta à direita.
- Classe wrapper `moderador-candidatos` nas displays page_2/page_3 da View `user_admin_people` via `hook_update_N` idempotente.

### Fora

- Redesign da listagem de Candidaturas (Twig custom já existente).
- Sidebar / menu (feature 072).
- WhatsApp FAB, atalhos admin, novos campos/filters/Views.
- Alteração de comportamento de bulk actions ou permissões.

## User Stories

### US1 — Moderador filtra e aplica ações sem chrome esticado (P1)

**Given** moderador/admin em Estudantes ou Empresas, **When** vê o filtro e a barra de ações em massa no desktop, **Then** selects e botões têm largura proporcional ao conteúdo (não full-bleed), e o **Filtrar** alinha-se à base dos campos.

### US2 — Tabela legível (P1)

**Given** moderador/admin em qualquer das três listagens Views, **When** visualiza a tabela, **Then** headers e células têm tipografia legível, padding vertical confortável, alinhamento vertical ao meio e a coluna de operações fica compacta à direita.

### US3 — Mobile preserva usabilidade (P2)

**Given** viewport &lt; 768px, **When** usa filtro/bulk, **Then** submits podem ocupar 100% da largura (comportamento touch-friendly já existente), sem regressão no formulário de cadastro de vaga do painel.

## Requirements

- **FR-001**: CSS em `themes/custom/default/src/css/css-painel.css` (rebuild `dist`); escopo sob `#page-wrapper.is-painel-page` + Views do moderador.
- **FR-002**: Regras globais de `form select { width:100% }` e `.form-actions` com border-top **não** devem esticar o chrome de `.views-exposed-form` / `.views-form` nas listagens.
- **FR-003**: Bulk: layout flex em linha; select `width: auto` (max ~20rem); submit `width: auto` no desktop.
- **FR-004**: Tabelas `.view-id-user-admin-people` e `.moderador-vagas`: padding ~0.75rem 1rem, font-size ~0.9375rem, `vertical-align: middle`, operações `nowrap` / `width: 1%`.
- **FR-005**: `hook_update_N` garante `css_class` contendo `moderador-candidatos` (+ `container`) em `user_admin_people` page_2 e page_3; reexecução = no-op seguro.
- **FR-006**: Formulários de node no painel (ex.: cadastro de vaga) mantêm selects full-width.

## Success Criteria

- **SC-001**: Em desktop ≥768px, **Aplicar aos itens selecionados** e select **Ação** não ocupam 100% da área de conteúdo.
- **SC-002**: Em desktop, **Filtrar** não fica full-width nem “solto” fora do fluxo flex do filtro.
- **SC-003**: Tabelas das três listagens mostram células com padding/font consistentes e Operações coladas à direita.
- **SC-004**: `/painel/empresa/cadastro/vaga` (ou equivalente) ainda estica selects de formulário de node.
- **SC-005**: Reexecutar o update não altera editorial além de garantir a `css_class` canônica.

## Assumptions

- Views `user_admin_people` page_2/page_3 e `vagas` page_3 já existem (072).
- Produção: `config_ignore=*`; feature sobe via `updb`, não só `cim`.
- Biblioteca `default/script-painel` já carrega `css-painel.css` em `/painel/*`.
