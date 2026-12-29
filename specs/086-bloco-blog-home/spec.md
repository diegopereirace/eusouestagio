# Feature Specification: Bloco do Blog na página inicial

**Feature Directory**: `specs/086-bloco-blog-home`  
**Feature Branch**: `main`  
**Created**: 2026-12-29  
**Status**: Draft  
**Predecessors**: `003-vagas-destaque-home`, `007-como-funciona`, `060-build-assets-webperf`, `062-webperf-fonts-lcp`, `071-config-prod-owned`, `076-seo-local-fortaleza`, `085-blog-acesso-restrito`  
**Input**: User description: "Adicione um bloco de chamada para o BLOG na HOME. Pesquise online e veja a melhor forma de fazer a chamada. Posicione no melhor lugar considerando o todo e SEO. Siga o estilo do projeto. O bloco só deve estar visível para os papéis admin e moderador."

## Glossário

| Termo | Significado |
|-------|-------------|
| Equipe editorial | Usuários com o papel `administrator` ou `moderador` |
| Público | Qualquer outra pessoa: visitante anônimo, `candidato`, `empresa` e demais papéis |
| Modo de acesso do Blog | Chave da feature 085 que mantém o Blog restrito ou o libera ao Público |
| Vitrine | Seção da página inicial criada por esta feature |
| Chamada | Link da Vitrine que leva à listagem completa do Blog |
| Artigo elegível | Artigo publicado cuja categoria não está excluída da Vitrine |

## Escopo

### Inclui

- Vitrine com até 3 artigos do Blog e uma Chamada para `/blog`, no fim da página inicial.
- Visibilidade exclusiva para a Equipe editorial, em qualquer Modo de acesso do Blog.
- Seleção automática dos artigos elegíveis, com prioridade para um destaque e exclusão inicial da categoria "Para Empresas".
- Estrutura de SEO e desempenho preparada para uma eventual abertura futura.
- Ativação automática em produção.

### Fora

- Abertura da Vitrine ao Público e qualquer controle para fazê-la.
- Mudanças no acesso, nas listagens e nas páginas de artigo do Blog.
- Vitrine em outras páginas, carrossel, paginação e filtros dentro da Vitrine.
- Reordenação ou alteração das seções atuais da página inicial.

## Clarifications

### Session 2026-12-29

- Q: Como a Vitrine deve tratar artigos da categoria "Para Empresas"? → A: Ficam de fora, inclusive em destaque. O `administrator` pode alterar as categorias excluídas (FR-010 a FR-014, FR-025, FR-026).
- Q: Quem edita os textos da Vitrine e quais deles? → A: Toda a Equipe editorial (`administrator` e `moderador`) edita o título, o texto de apoio e o texto da Chamada. As categorias excluídas continuam só com o `administrator` (FR-009, FR-026).

## User Scenarios & Testing *(mandatory)*

### User Story 1 — Vitrine visível apenas para a Equipe editorial (Priority: P1)

A Equipe editorial vê a Vitrine na página inicial. O Público continua vendo a página como hoje, esteja o Blog restrito ou liberado.

**Why this priority**: a restrição de público é condição explícita da entrega.

**Independent Test**: abrir a página inicial com cada perfil, nos dois modos de acesso do Blog.

**Acceptance Scenarios**:

1. **Given** artigos elegíveis e o Blog restrito, **When** um `moderador` ou `administrator` abre a página inicial, **Then** vê a Vitrine.
2. **Given** o Blog restrito, **When** um visitante anônimo, `candidato` ou `empresa` abre a página inicial, **Then** a Vitrine não é entregue.
3. **Given** o Blog liberado ao Público, **When** o Público abre a página inicial, **Then** a Vitrine continua ausente e os links "Blog" do menu e do rodapé aparecem normalmente.
4. **Given** o Blog liberado, **When** a Equipe editorial abre a página inicial, **Then** continua vendo a Vitrine.
5. **Given** que um `moderador` acabou de abrir a página inicial, **When** alguém do Público abre a mesma página, **Then** não recebe a Vitrine; na ordem inversa, o `moderador` continua vendo-a.

---

### User Story 2 — Chegar ao Blog a partir da página inicial (Priority: P1)

Ao percorrer a página inicial, quem vê a Vitrine encontra artigos sugeridos e segue para um artigo, uma categoria ou a listagem completa.

**Why this priority**: é a função principal da Vitrine.

**Independent Test**: com os artigos de exemplo, localizar a Vitrine e usar cada tipo de link.

**Acceptance Scenarios**:

1. **Given** a página inicial, **When** a Equipe editorial rola até o fim, **Then** encontra a Vitrine depois de "Como funciona" e antes do rodapé.
2. **Given** a Vitrine, **When** exibida, **Then** mostra título, texto de apoio (quando preenchido), até 3 cards e a Chamada.
3. **Given** um card, **When** o título é acionado, **Then** abre o artigo; **When** a categoria é acionada, **Then** abre a listagem da categoria.
4. **Given** a Chamada, **When** acionada, **Then** abre `/blog`.
5. **Given** qualquer outra página do site, **When** aberta pela Equipe editorial, **Then** a Vitrine não aparece.

---

### User Story 3 — Manter a seleção de artigos atualizada (Priority: P2)

A seleção acompanha o que a Equipe editorial publica e destaca, sem manutenção separada.

**Why this priority**: evita trabalho manual e conteúdo desatualizado.

**Independent Test**: publicar, despublicar e marcar artigos como destaque, conferindo a Vitrine a cada passo.

**Acceptance Scenarios**:

1. **Given** um artigo elegível antigo marcado como destaque e outros mais recentes, **When** a Vitrine carrega, **Then** o destaque ocupa a primeira posição e os dois artigos elegíveis mais recentes ocupam as seguintes.
2. **Given** nenhum destaque elegível, **When** a Vitrine carrega, **Then** mostra os 3 artigos elegíveis mais recentes.
3. **Given** um artigo exibido, **When** despublicado, **Then** sai da Vitrine no próximo carregamento e o próximo elegível assume a vaga.
4. **Given** um novo artigo elegível, **When** a página inicial é recarregada, **Then** ele entra na primeira posição não reservada ao destaque.
5. **Given** um `administrator` ou `moderador`, **When** altera o título, o texto de apoio ou o texto da Chamada, **Then** a Vitrine passa a exibir o novo texto.
6. **Given** a configuração inicial e um artigo recente de "Para Empresas", mesmo em destaque, **When** a Vitrine carrega, **Then** esse artigo não aparece e continua disponível no Blog.
7. **Given** um `administrator`, **When** inclui ou retira uma categoria da lista de exclusão, **Then** a seleção da Vitrine reflete a mudança no próximo carregamento.

---

### User Story 4 — Experiência consistente e pronta para buscadores (Priority: P3)

A Vitrine acompanha o visual do portal e já nasce com a estrutura adequada para buscadores e carregamento leve.

**Why this priority**: enquanto a Vitrine for exclusiva da equipe, buscadores não a veem. O preparo evita retrabalho numa abertura futura.

**Independent Test**: inspecionar a Vitrine em diferentes larguras de tela e conferir links e títulos.

**Acceptance Scenarios**:

1. **Given** a Vitrine em telas de celular, tablet e desktop, **When** exibida, **Then** os cards se reorganizam sem rolagem horizontal e sem um card isolado deixando espaço vazio ao lado.
2. **Given** a página inicial com a Vitrine, **When** inspecionada, **Then** mantém o mesmo título principal e os mesmos dados para buscadores de antes.
3. **Given** os links da Vitrine, **When** a página é entregue, **Then** já estão presentes com destino e texto descritivo.

---

### Edge Cases

- Usuário com `moderador` e outro papel ao mesmo tempo: vê a Vitrine.
- Papel `content_editor` ou qualquer papel futuro: tratado como Público.
- Nenhum artigo elegível, inclusive quando todos os publicados são de categorias excluídas: a Vitrine inteira é omitida, sem espaço vazio. Com o primeiro artigo elegível, ela volta.
- Um ou dois artigos elegíveis: mostra apenas os existentes, sem vagas em branco aparentes.
- Dois ou mais destaques elegíveis: só o mais recente tem prioridade; os demais concorrem por data com os outros artigos.
- O destaque também é o artigo mais recente: aparece uma única vez.
- Destaque despublicado ou movido para uma categoria excluída: o próximo destaque elegível assume a prioridade.
- Categoria excluída renomeada: continua excluída. Categoria excluída apagada: sai da lista de exclusão.
- Lista de exclusão vazia: todos os artigos publicados são elegíveis.
- Artigos com a mesma data: a ordem é estável entre carregamentos.
- Artigo sem categoria ou sem capa: o card omite o elemento ausente. Artigo publicado sem categoria é elegível.
- Texto de apoio apagado na edição: a Vitrine omite esse texto. Título e texto da Chamada não podem ficar vazios.
- Título longo no celular: quebra de linha sem rolagem horizontal.
- Seção "Como funciona" desativada: a Vitrine permanece como última seção antes do rodapé.
- Nova implantação: não duplica a Vitrine nem desfaz edições feitas pela equipe.

## Requirements *(mandatory)*

### Functional Requirements

**Visibilidade**

- **FR-001**: A Vitrine MUST ser exibida somente para usuários com o papel `administrator` ou `moderador`.
- **FR-002**: O Público MUST NOT receber a Vitrine, seu conteúdo nem os recursos exclusivos dela.
- **FR-003**: A visibilidade da Vitrine MUST ser independente do Modo de acesso do Blog. Liberar o Blog MUST NOT exibi-la ao Público.
- **FR-004**: A Vitrine entregue à Equipe editorial MUST NOT ser reaproveitada para o Público.
- **FR-005**: Esta feature MUST NOT alterar o acesso às páginas do Blog nem aos links do menu e do rodapé.

**Posição e conteúdo**

- **FR-006**: A Vitrine MUST aparecer apenas na página inicial, como última seção de conteúdo, depois de "Como funciona" e antes do rodapé.
- **FR-007**: A Vitrine MUST ter o título inicial "Dicas de estágio e carreira" e o texto de apoio inicial "Orientações sobre currículo, entrevistas e mercado de trabalho em Fortaleza e no Ceará."
- **FR-008**: A Vitrine MUST ter uma única Chamada para `/blog`, com o texto inicial "Ver todos os artigos do Blog", à direita do título em telas largas e abaixo dos cards no celular.
- **FR-009**: A Equipe editorial (`administrator` e `moderador`) MUST poder alterar o título da Vitrine, o texto de apoio e o texto da Chamada sem nova implantação.

**Seleção**

- **FR-010**: A Vitrine MUST exibir no máximo 3 artigos, somente elegíveis e sem repetição.
- **FR-011**: Havendo artigos elegíveis em destaque, o mais recente deles MUST ocupar a primeira posição. As demais MUST ser preenchidas pelos outros artigos elegíveis mais recentes, em ordem decrescente de data.
- **FR-012**: Sem destaque elegível, a Vitrine MUST exibir os artigos elegíveis mais recentes.
- **FR-013**: Publicar, despublicar, editar, excluir ou marcar destaque, ou alterar as categorias excluídas, MUST refletir na Vitrine no próximo carregamento da página.
- **FR-014**: Sem artigos elegíveis, a Vitrine MUST ser omitida por completo.
- **FR-025**: Artigos de categorias excluídas MUST NOT aparecer na Vitrine, mesmo em destaque. Na ativação, somente "Para Empresas" MUST estar excluída.
- **FR-026**: Somente o `administrator` MUST poder alterar a lista de categorias excluídas sem nova implantação, aceitando nenhuma, uma ou várias categorias.

**Cards e visual**

- **FR-015**: Cada card MUST seguir o card do Blog, com capa, categoria clicável, título clicável, resumo, tempo de leitura e a indicação "Ler artigo →". A data de publicação MUST NOT aparecer.
- **FR-016**: Os cards MUST ficar em 3 colunas em telas largas e em 1 coluna no celular. Em larguras intermediárias, a disposição MUST NOT deixar um card isolado com espaço vazio ao lado.
- **FR-017**: A Vitrine MUST usar fundo `#EEF5FF`, a paleta do portal, a tipografia das demais seções da página inicial e títulos na mesma escala delas. A Chamada MUST seguir o estilo de "Ver todas as vagas".
- **FR-018**: O layout MUST funcionar de 320px a telas largas. Controles de toque MUST ter ao menos 44px, o foco de teclado MUST ser visível e os movimentos MUST ser desativados quando o usuário prefere menos movimento.

**SEO e desempenho**

- **FR-019**: O título da Vitrine MUST ficar um nível abaixo do título principal da página, e os títulos dos cards um nível abaixo do título da Vitrine.
- **FR-020**: Todos os links da Vitrine MUST estar presentes na página entregue, e o texto do link de cada artigo MUST ser o título do artigo.
- **FR-021**: A Vitrine MUST NOT alterar o título principal nem os dados para buscadores da página inicial, nem acrescentar dados estruturados do Blog.
- **FR-022**: As capas MUST ser entregues otimizadas, com espaço reservado e carregamento sob demanda. A Vitrine MUST NOT acrescentar fontes ou interações programadas à página inicial.

**Implantação**

- **FR-023**: A Vitrine MUST ser ativada em produção pela implantação normal, sem passos manuais.
- **FR-024**: Reexecuções MUST NOT duplicar a Vitrine nem sobrescrever edições feitas pela equipe.

### Key Entities

- **Vitrine**: seção da página inicial com título, texto de apoio, Chamada, lista de categorias excluídas e até 3 artigos elegíveis.
- **Artigo**: conteúdo já existente do Blog, com data, estado de publicação, marcação de destaque, capa, resumo e categoria.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Em 100% das verificações com visitante, `candidato` e `empresa`, com o Blog restrito e liberado, a Vitrine não é entregue.
- **SC-002**: Em 100% das verificações com `administrator` e `moderador`, havendo artigos elegíveis, a Vitrine aparece nos dois modos de acesso.
- **SC-003**: A partir da Vitrine, a pessoa chega a um artigo, a uma categoria ou à listagem do Blog com uma única ação.
- **SC-004**: 100% das alterações de publicação, destaque e categorias excluídas aparecem na Vitrine no carregamento seguinte, e nenhum artigo de categoria excluída é exibido.
- **SC-005**: Nenhuma rolagem horizontal, sobreposição ou deslocamento de layout causado pela Vitrine em 320px, 360px, 768px e 1280px.
- **SC-006**: A página inicial entregue ao Público não aumenta de tamanho por causa desta feature.
- **SC-007**: Zero passos manuais para ativar a Vitrine em produção e zero duplicatas após repetir a implantação.

## Assumptions

- A restrição por papel foi pedida sem prazo e vale até uma decisão futura de abertura.
- O benefício de SEO só ocorre se a Vitrine for aberta ao Público.
- A posição final preserva a prioridade das vagas e da apresentação institucional.
- A data é omitida para que artigos mais antigos não transmitam impressão de abandono.
- Os 3 cards têm o mesmo formato, inclusive o destaque.
- Os artigos de exemplo da feature 085 bastam para validar a Vitrine.

## Dependencies

- Blog da feature 085, incluindo artigos, destaque, categorias e card.
- Seções atuais da página inicial e governança de configuração em produção (071).

## Guardião do Escopo (PRD)

**Esta feature exige atualização do `PRD.md`**, conforme aprovado. Seções afetadas: §2.2 (linha de acesso à Vitrine), §2.3 (exceção à liberação única do Blog), §3.6 (listagem e bloco da página inicial) e §4.3 (módulo do Blog). A atualização ocorre durante a implementação.
