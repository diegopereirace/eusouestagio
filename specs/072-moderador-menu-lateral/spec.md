# Feature Specification: Menu lateral do painel moderador

**Feature Directory**: `specs/072-moderador-menu-lateral`  
**Created**: 2026-11-30  
**Status**: Active  
**Input**: Painel de moderador — menu lateral esquerdo deve ter links úteis; estilo coerente e moderno. Escopo: Candidaturas + Vagas + Estudantes + Empresas.

## Escopo

### Inclui

- Quatro links no menu `moderador` (sidebar `/painel/*`): Candidaturas, Vagas, Estudantes, Empresas.
- Listagem de vagas do moderador em `/painel/moderador/vagas/lista` (todas as vagas; roles moderador + administrator).
- Seed/ensure deployável via `hook_update_N` idempotente.
- Refino visual compartilhado da `#sidebar-painel` (candidato/empresa/moderador).

### Fora

- Atalhos `/admin/*`, relatórios, settings, ícones por item de menu.
- Redesign completo do painel ou das listagens existentes de estudantes/empresas/candidaturas.

## User Stories

### US1 — Moderador navega pelas filas operacionais (P1)

**Given** um usuário com papel moderador (ou administrator) autenticado no painel, **When** abre qualquer página `/painel/*`, **Then** vê a sidebar com Candidaturas, Vagas, Estudantes e Empresas, cada uma levando à listagem correspondente sem sair do contexto `/painel`.

### US2 — Listagem de todas as vagas (P1)

**Given** moderador/admin, **When** acessa Vagas no menu, **Then** vê tabela com as vagas da plataforma (não filtrada pela empresa do usuário atual) e pode usar operações de edição permitidas pelo papel.

### US3 — Sidebar moderna e coerente (P2)

**Given** qualquer papel que use `#sidebar-painel`, **When** visualiza o menu, **Then** a navegação vertical tem largura legível, hover/ativo alinhados à marca (navy/laranja) e o item da rota atual fica claramente destacado.

## Requirements

- **FR-001**: Menu `moderador` contém exatamente os quatro links canônicos (rótulos e paths acima), com pesos 0/10/20/30.
- **FR-002**: Destinos: `/painel/moderador/candidaturas`, `/painel/moderador/vagas/lista`, `/painel/moderador/candidatos/lista`, `/painel/moderador/empresas/lista`.
- **FR-003**: Display View `vagas` para moderador: access roles `moderador` + `administrator`; sem argumento `field_empresa_u`; tipo `vagas`; inclui não publicadas (ou status sem filtro restritivo de só publicadas).
- **FR-004**: Seed de links e ensure da View via `hook_update_N` idempotente (reexecução = no-op seguro).
- **FR-005**: Bloco sidebar continua restrito a `/painel` + `/painel/*` e papéis moderador/administrator.
- **FR-006**: Estilo `#sidebar-painel` compartilhado: ~240px, borda direita sutil, tipografia navy, hover laranja, ativo com barra + fundo.

## Success Criteria

- **SC-001**: Moderador vê 4 links na sidebar em qualquer rota `/painel/moderador/*`.
- **SC-002**: Clique em Vagas abre listagem com HTTP 200 e sidebar persistente.
- **SC-003**: Estudante/empresa autenticados não ganham esses links (menus próprios intactos).
- **SC-004**: Reexecutar o update não duplica links nem altera conteúdo editorial divergente além do alinhamento canônico dos quatro itens.
- **SC-005**: Em viewport ≥992px, sidebar permanece legível com os quatro rótulos sem truncar de forma ilegível.

## Assumptions

- Views `user_admin_people` page_2/page_3 (estudantes/empresas) e rota custom de candidaturas já existem e permanecem.
- Produção usa `config_ignore=*`; a feature sobe pelo `updb`, não pelo `cim` sozinho.
