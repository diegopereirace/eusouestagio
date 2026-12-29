# Feature Specification: Blog do Eu Sou Estágio com acesso inicial restrito

**Feature Directory**: `specs/085-blog-acesso-restrito`  
**Feature Branch**: `085-blog-acesso-restrito`  
**Created**: 2026-12-29  
**Status**: Approved  
**Predecessors**: `008-rodape-redesign`, `057-seed-arquivos-imutaveis`, `060-build-assets-webperf`, `065-rodape-abrir-vaga-permissao`, `067-banners-copy-editavel`, `071-config-prod-owned`, `072-moderador-menu-lateral`, `074-lgpd-consentimento-cookies`, `076-seo-local-fortaleza`, `079-banner-estilos-imagem`  
**Input**: User description: "Criar a funcionalidade completa de Blog (`/blog` e páginas internas de artigos), com acesso inicialmente restrito a `administrator` e `moderador` e 15 artigos de exemplo."

## Glossário

| Termo | Significado |
|-------|-------------|
| Equipe editorial | Usuários com o papel `administrator` ou `moderador` |
| Público | Qualquer outra pessoa: visitante anônimo, `candidato`, `empresa` e demais papéis |
| Modo restrito | Fase de validação em que só a Equipe editorial vê o Blog |
| Leitor | Quem tem acesso ao Blog no modo vigente |
| Capa | Imagem obrigatória do artigo, usada no card e no compartilhamento |
| Banner do artigo | Imagem opcional no topo da página do artigo; na ausência, vale o banner padrão |

## Escopo

### Inclui

- Cadastro de artigos com categorias e tags, em formulário organizado por assunto.
- Modo restrito ativo na entrega, com liberação futura ao Público por uma única ação.
- Listagem principal `/blog` e listagens por tag e por categoria.
- Página de leitura do artigo, com compartilhamento e artigos relacionados.
- Base de SEO e desempenho pronta para a abertura ao Público.
- 15 artigos de exemplo e ativação automática em produção.

### Fora

- Comentários, curtidas, newsletter e busca textual dentro do Blog.
- Página de autor, agendamento de publicação e fluxo de aprovação em etapas.
- Bloco de artigos na página inicial.
- Sitemap XML (já fora do escopo na feature 076).
- A abertura ao Público em si, que é uma decisão posterior.

## Clarifications

### Session 2026-12-29

- Q: Layout da listagem? → A: Opção A, destaque horizontal + grade de 3 colunas.
- Q: Layout do artigo? → A: Opção A, coluna única, com atenção obrigatória ao responsivo e a telas pequenas.
- Q: Desvios técnicos de acesso e reaproveitamento de campos (R2 e R4)? → A: Aprovados.
- Q: Atualizar o `PRD.md`? → A: Sim, junto com a implementação.
- Q: Onde fica "Blog" no menu principal? → A: Imediatamente antes de "Contato" (R13), conforme pedido para pesquisar e implementar a melhor posição.
- Q: Como navegar entre categorias? → A: Sem recarregar a página, o mais rápido possível e com um efeito sutil. O banner aprovado permanece em todas as listagens (FR-022, FR-024, FR-026, FR-027).
- Q: O que o compartilhamento precisa oferecer? → A: Todas as informações necessárias para que redes sociais e mensageiros montem a pré-visualização do link (FR-049).

## User Scenarios & Testing *(mandatory)*

### User Story 1 — Blog visível apenas para a Equipe editorial (Priority: P1)

Durante a validação, a Equipe editorial navega pelo Blog inteiro, enquanto o Público não vê links nem consegue abrir nenhuma página do Blog.

**Why this priority**: o conteúdo de validação não pode aparecer para visitantes, estudantes ou empresas.

**Independent Test**: percorrer as mesmas páginas como cada papel e comparar links e respostas.

**Acceptance Scenarios**:

1. **Given** o modo restrito, **When** um visitante anônimo, `candidato` ou `empresa` abre qualquer página do site, **Then** o link "Blog" não aparece no menu principal nem no rodapé.
2. **Given** o modo restrito, **When** o Público acessa diretamente `/blog`, `/blog/tag/…`, `/blog/categoria/…` ou um artigo, **Then** recebe acesso negado (403).
3. **Given** o modo restrito, **When** um `moderador` ou `administrator` navega, **Then** vê o link "Blog" no menu e no rodapé e abre todas as páginas do Blog.
4. **Given** que um `moderador` acabou de abrir a página inicial, **When** um visitante anônimo abre a mesma página, **Then** o link "Blog" continua oculto; na ordem inversa, o `moderador` continua vendo o link.
5. **Given** o modo restrito, **When** o Público usa a busca do site ou endereços alternativos de conteúdo, **Then** nenhum artigo, tag ou categoria do Blog é exposto.

---

### User Story 2 — Cadastrar e manter artigos (Priority: P1)

A Equipe editorial cria, edita, publica e despublica artigos a partir do painel.

**Why this priority**: sem cadastro autônomo o Blog depende de desenvolvimento.

**Independent Test**: criar um artigo completo como `moderador` e conferi-lo na listagem.

**Acceptance Scenarios**:

1. **Given** um `moderador` no painel, **When** escolhe o item "Blog" do menu lateral, **Then** vê a lista de gestão com artigos publicados e despublicados e a ação para criar um novo.
2. **Given** o formulário de artigo, **When** falta título, resumo, capa, texto alternativo da capa, conteúdo ou categoria, **Then** o salvamento é impedido com indicação do campo.
3. **Given** o campo de banner, **When** o formulário abre, **Then** um texto de ajuda informa que o campo é opcional e que, vazio, o site usa o banner padrão.
4. **Given** o campo de tags, **When** o editor digita parte de uma tag existente, **Then** recebe sugestões; **When** digita uma tag nova e salva, **Then** a tag é criada.
5. **Given** um artigo publicado, **When** o editor o despublica, **Then** ele sai de todas as listagens e dos relacionados.

---

### User Story 3 — Navegar pela listagem do Blog (Priority: P1)

O Leitor abre `/blog`, percorre os artigos do mais recente ao mais antigo e filtra por categoria.

**Why this priority**: é a porta de entrada do Blog.

**Independent Test**: com os 15 artigos de exemplo, navegar por todas as páginas da listagem.

**Acceptance Scenarios**:

1. **Given** os 15 artigos de exemplo, **When** o Leitor abre `/blog`, **Then** vê o banner da listagem, os atalhos de categoria e os cards.
2. **Given** mais artigos do que cabem em uma página, **When** o Leitor troca de página, **Then** só a grade é atualizada, a tela volta ao início da grade e leitores de tela são avisados da mudança.
3. **Given** um card, **When** exibido, **Then** mostra capa, categoria clicável, título clicável, resumo, data, tempo de leitura e "Ler artigo →".
4. **Given** o atalho de uma categoria, **When** acionado, **Then** só a listagem é trocada pela daquela categoria, o banner e os atalhos ficam no lugar e o endereço passa a ser o da categoria.

---

### User Story 4 — Ler um artigo (Priority: P1)

O Leitor abre um artigo e encontra um cabeçalho claro e um texto confortável de ler.

**Why this priority**: é onde o conteúdo entrega valor.

**Independent Test**: abrir um artigo com banner próprio e outro sem.

**Acceptance Scenarios**:

1. **Given** um artigo com banner próprio, **When** aberto, **Then** o topo mostra essa imagem recortada em torno do ponto focal.
2. **Given** um artigo sem banner, **When** aberto, **Then** o topo mostra o banner padrão do Blog.
3. **Given** qualquer artigo, **When** aberto, **Then** o cabeçalho mostra a trilha `Início > Blog > Categoria`, a categoria, o título único da página, a data e o tempo de leitura.
4. **Given** um artigo com tags, **When** o Leitor clica em uma delas, **Then** abre a listagem daquela tag.

---

### User Story 5 — Explorar artigos por tag ou categoria (Priority: P2)

O Leitor encontra todos os artigos de um mesmo assunto.

**Why this priority**: amplia a descoberta, mas depende das listagens e dos artigos.

**Independent Test**: abrir uma tag presente em 7 artigos e conferir o conjunto e a paginação.

**Acceptance Scenarios**:

1. **Given** uma tag usada em 7 artigos, **When** o Leitor abre sua página, **Then** vê somente esses 7 artigos, distribuídos em 2 páginas.
2. **Given** a página de uma tag, **When** aberta, **Then** mostra o nome da tag, a quantidade de artigos e "← Ver todos os artigos do Blog".
3. **Given** uma tag ou categoria sem artigos publicados, **When** aberta, **Then** mostra uma mensagem amigável e o caminho de volta para `/blog`.
4. **Given** a página de uma categoria, **When** aberta, **Then** segue o mesmo comportamento da página de tag.

---

### User Story 6 — Compartilhar e continuar lendo (Priority: P2)

Ao fim da leitura, o Leitor compartilha o artigo ou segue para outro relacionado.

**Why this priority**: aumenta alcance e permanência depois que a leitura básica funciona.

**Independent Test**: usar cada opção de compartilhamento e conferir os relacionados.

**Acceptance Scenarios**:

1. **Given** um artigo, **When** o Leitor usa "Copiar link", **Then** o endereço é copiado e uma confirmação é anunciada.
2. **Given** um artigo, **When** o Leitor escolhe WhatsApp ou LinkedIn, **Then** o serviço abre com o link do artigo; antes do clique, nenhuma conexão com esses serviços ocorre.
3. **Given** artigos da mesma categoria ou com tags em comum, **When** a página carrega, **Then** até 3 relacionados aparecem, sem repetir o artigo atual.
4. **Given** nenhum artigo relacionado, **When** a página carrega, **Then** a seção é omitida.
5. **Given** o Blog liberado, **When** o link de um artigo é compartilhado, **Then** a página informa título, descrição, imagem, endereço, nome do site e dados do artigo para a pré-visualização.
6. **Given** um título ou descrição personalizados para buscadores, **When** o editor não definiu outro valor para o compartilhamento, **Then** a pré-visualização usa o valor personalizado.

---

### User Story 7 — SEO pronto e liberação futura (Priority: P2)

O `administrator` encontra o SEO preparado e libera o Blog ao Público com uma única ação.

**Why this priority**: evita retrabalho no lançamento.

**Independent Test**: inspecionar os metadados e alternar o modo em ambiente de teste.

**Acceptance Scenarios**:

1. **Given** um artigo, **When** inspecionado, **Then** tem endereço legível, título e descrição para buscadores, dados de compartilhamento e dados estruturados válidos.
2. **Given** o modo restrito, **When** o `administrator` desativa a restrição, **Then** o Público passa a ver os links e a ler os artigos publicados, sem nenhuma outra alteração.
3. **Given** o Blog liberado, **When** a restrição é reativada, **Then** o Público volta a ficar sem acesso imediatamente.
4. **Given** o Blog liberado, **When** o Público tenta criar ou editar artigos, **Then** o acesso continua negado.

---

### Edge Cases

- Usuário com `moderador` e outro papel ao mesmo tempo: tem acesso.
- Papel `content_editor` ou qualquer papel futuro: tratado como Público.
- Dois ou mais artigos em destaque: o mais recente ocupa a posição de destaque; os demais seguem na grade.
- Nenhum artigo em destaque: a área de destaque é omitida.
- Títulos, tags ou categorias repetidos: cada um recebe um endereço único.
- Título de artigo igual a "Tag" ou "Categoria": não conflita com as listagens.
- Categoria excluída depois de usada: o artigo abre sem categoria e a trilha termina em "Blog".
- Subtítulo, tags ou autor vazios: o elemento é omitido ou usa o padrão definido.
- Texto muito curto: tempo de leitura mínimo de 1 minuto.
- Página de paginação inexistente: não exibe erro técnico.
- Tabela larga ou título longo no celular: a página não ganha rolagem horizontal.
- Capa indisponível ou resumo ausente: a pré-visualização usa a imagem padrão do site e o subtítulo ou o início do texto.
- Navegador sem permissão de cópia: o Leitor recebe orientação para copiar manualmente.
- Nova implantação: não duplica artigos, não recria alterações editoriais e não reativa a restrição já desligada.

## Requirements *(mandatory)*

### Functional Requirements

**Conteúdo**

- **FR-001**: O sistema MUST oferecer um tipo de conteúdo "Blog" com título, resumo, capa, conteúdo e categoria obrigatórios.
- **FR-002**: O resumo MUST aceitar até 255 caracteres e servir de descrição padrão para buscadores.
- **FR-003**: Capa e banner MUST aceitar PNG, JPG e WebP e permitir definir o ponto focal. A capa MUST exigir texto alternativo.
- **FR-004**: O banner do artigo MUST ser opcional e exibir no formulário: "Opcional. Se você cadastrar uma imagem aqui, ela será exibida como banner no topo deste artigo (com recorte automático pelo ponto focal). Se deixar em branco, o site exibirá automaticamente o banner padrão do Blog."
- **FR-005**: O conteúdo MUST aceitar subtítulos de níveis 2 a 4, listas, citações, links, imagens, tabelas e vídeos do YouTube e do Vimeo, e MUST rejeitar código executável.
- **FR-006**: Vídeos incorporados MUST carregar somente após o consentimento de cookies do visitante.
- **FR-007**: Cada artigo MUST ter exatamente uma categoria. Categorias iniciais: Carreira e Estágio, Currículo e Entrevistas, Mercado de Trabalho, Para Empresas, Desenvolvimento Pessoal.
- **FR-008**: Cada artigo MAY ter várias tags, com sugestão das existentes e criação automática das novas ao salvar.
- **FR-009**: O artigo MUST ter subtítulo opcional, marcação de destaque (desligada por padrão) e nome de autor de exibição opcional.
- **FR-010**: Sem autor de exibição, o sistema MUST mostrar "Equipe Eu Sou Estágio". O nome de usuário da conta MUST NOT aparecer ao Leitor.
- **FR-011**: O tempo de leitura MUST ser calculado automaticamente a 200 palavras por minuto, arredondado para cima, mínimo 1, no formato "4 min de leitura".
- **FR-012**: Datas MUST aparecer em português (ex.: "29 de dezembro de 2026").
- **FR-013**: O formulário MUST agrupar os campos em "Conteúdo principal", "Mídia e banner" e "Classificação e SEO", com opção de personalizar título e descrição para buscadores.

**Acesso**

- **FR-014**: Na entrega, o modo restrito MUST estar ativo.
- **FR-015**: No modo restrito, somente a Equipe editorial MUST conseguir ver artigos, listagens, tags e categorias do Blog. Os demais MUST receber 403 no acesso direto.
- **FR-016**: No modo restrito, os links "Blog" do menu principal (desktop e celular) e do rodapé MUST aparecer apenas para a Equipe editorial.
- **FR-017**: No modo restrito, busca do site, feeds, endereços alternativos e outras listagens MUST NOT expor conteúdo do Blog ao Público.
- **FR-018**: O conteúdo entregue a um perfil MUST NOT ser reaproveitado para outro perfil.
- **FR-019**: A Equipe editorial MUST poder criar, editar, publicar, despublicar e excluir artigos, categorias e tags.
- **FR-020**: O menu lateral do painel MUST ganhar o item "Blog" para uma lista de gestão, preservando os itens atuais.
- **FR-021**: O `administrator` MUST poder ligar e desligar o modo restrito em um único ponto, com efeito imediato em todas as superfícies. Na falta dessa configuração, o Blog MUST permanecer restrito.

**Listagens**

- **FR-022**: `/blog` e as páginas de tag e categoria MUST exibir o mesmo banner, com imagem e texto editáveis pela Equipe editorial. Nas páginas de termo, o título principal é o nome do termo.
- **FR-023**: As listagens MUST mostrar apenas artigos publicados, do mais recente ao mais antigo, 6 por página.
- **FR-024**: A troca de página MUST ocorrer sem recarregar a página, levar ao início da grade, mover o foco e anunciar a mudança. Os links de página MUST funcionar também sem esse recurso e o endereço MUST acompanhar a página exibida.
- **FR-025**: O card MUST conter capa, categoria clicável, título clicável, resumo limitado a 3 linhas, data, tempo de leitura e "Ler artigo →".
- **FR-026**: `/blog` MUST oferecer atalhos para as categorias com ao menos um artigo publicado. Dentro das listagens, atalhos, categoria do card e links de volta MUST trocar só o conteúdo, sem recarregar a página, atualizando endereço e título e respeitando Voltar/Avançar. O foco MUST permanecer no atalho acionado e a mudança MUST ser anunciada. Os links MUST funcionar sem esse recurso e em caso de falha.
- **FR-027**: As páginas de tag e categoria MUST listar exclusivamente os artigos daquele termo, com a mesma grade e paginação, cabeçalho compacto abaixo dos atalhos identificando o termo, total de artigos, link "← Ver todos os artigos do Blog" e mensagem para lista vazia.

**Artigo**

- **FR-028**: O topo do artigo MUST usar o banner próprio ou, na ausência dele, um único banner padrão, com versões para desktop e celular e contraste mínimo WCAG AA para o texto sobreposto.
- **FR-029**: O cabeçalho MUST conter trilha `Início > Blog > Categoria`, categoria, título, subtítulo (se houver), autor, data e tempo de leitura.
- **FR-030**: O corpo MUST ter largura de leitura confortável e estilo próprio para títulos, parágrafos, listas, citações, imagens e tabelas.
- **FR-031**: Tags e categoria do artigo MUST levar às respectivas listagens.
- **FR-032**: O artigo MUST oferecer "Copiar link", WhatsApp e LinkedIn sem rastreadores nem recursos de terceiros carregados na página.
- **FR-033**: O artigo MUST sugerir até 3 relacionados, priorizando a mesma categoria e completando com tags em comum, excluindo o atual.

**SEO e desempenho**

- **FR-034**: Endereços MUST seguir `/blog/[titulo]`, `/blog/categoria/[nome]` e `/blog/tag/[nome]`.
- **FR-035**: O artigo MUST publicar título "[Título] | Blog Eu Sou Estágio", descrição, endereço canônico, tipo artigo, capa como imagem de compartilhamento e datas de publicação e modificação.
- **FR-036**: `/blog` MUST ter título e descrição voltados a estágio, carreira e mercado de trabalho em Fortaleza/CE. Páginas de termo MUST usar "Artigos sobre [termo] | Blog Eu Sou Estágio" e endereço canônico próprio.
- **FR-037**: O artigo MUST publicar dados estruturados de postagem de blog e de trilha de navegação; `/blog` MUST publicar dados estruturados da coleção de artigos.
- **FR-038**: Cada página do Blog MUST ter exatamente um título principal.
- **FR-039**: Imagens MUST ser entregues em formato otimizado e com dimensões reservadas. O banner do topo MUST carregar com prioridade; as demais imagens, sob demanda.

**Visual**

- **FR-040**: O Blog MUST usar a paleta e a tipografia do portal: `#023C62`, `#0F172A`, `#FD7B1A`, `#58A83C`, `#EEF5FF`, `#F8FAFC`, `#FFFFFF`, `#4E4E4E` e `#45464D`. Citações MUST ter borda laranja.
- **FR-041**: O layout MUST funcionar de 320px a telas largas. Em telas pequenas, o texto do cabeçalho do artigo MUST permanecer inteiro e legível, os controles de toque MUST ter ao menos 44px e tabelas largas MUST rolar apenas dentro da própria área.
- **FR-042**: Interações MUST ter movimentos sutis (elevação do card, leve zoom da capa, transição em links e deslocamento da seta, surgimento suave ao paginar), desativados quando o usuário prefere menos movimento.
- **FR-043**: O layout implementado MUST ser o aprovado entre as opções da seção "Propostas de layout".

**Exemplos e implantação**

- **FR-044**: A implantação MUST criar 15 artigos de exemplo em português, publicados, com conteúdo estruturado.
- **FR-045**: Os exemplos MUST cobrir as 5 categorias (3 cada), ter ao menos uma tag em 7 artigos e outras em 3 ou mais, 6 com banner próprio e 9 sem, 2 em destaque e datas escalonadas nas semanas anteriores à implantação.
- **FR-046**: Toda a funcionalidade MUST ser ativada em produção pela implantação normal, sem passos manuais.
- **FR-047**: Reexecuções MUST NOT duplicar conteúdo nem sobrescrever edições feitas pela equipe.
- **FR-048**: Na implantação, o link "Blog" do menu principal (desktop e celular) MUST ficar imediatamente antes de "Contato", preservando a ordem relativa dos demais itens.

**Pré-visualização de links**

- **FR-049**: Artigos, `/blog` e páginas de termo MUST publicar os dados de pré-visualização usados por redes sociais e mensageiros (Open Graph e cartões do X/Twitter): título, descrição, tipo, endereço, nome do site, idioma e imagem grande com formato, dimensões e texto alternativo. O artigo MUST incluir autor, datas, categoria e tags. Valores personalizados pelo editor MUST prevalecer. Respostas de acesso negado MUST NOT expor esses dados.

### Key Entities

- **Artigo**: texto editorial com resumo, capa, banner opcional, uma categoria, várias tags, destaque, autor de exibição, datas e estado de publicação.
- **Categoria**: agrupamento principal e controlado dos artigos.
- **Tag**: assunto livre associado a vários artigos.
- **Banner da listagem**: imagem e texto editáveis do topo de `/blog`.
- **Modo de acesso**: chave única que define se o Blog está restrito ou público.

## Propostas de layout

As recomendações abaixo orientam o plano. A escolha final precisa ser registrada antes da implementação.

### Listagem `/blog`

| Opção | Composição | Prós | Contras |
|-------|------------|------|---------|
| **A — Editorial com destaque (recomendada)** | Banner compacto, atalhos de categoria, 1 destaque horizontal e grade de 3 colunas | Dá uso ao campo de destaque; hierarquia clara; aparência de portal editorial | Ocupa mais altura no topo; o destaque sai da grade |
| B — Grade limpa | Banner, atalhos de categoria e grade uniforme de 3 colunas; destacados vêm primeiro com selo | Mais simples e previsível; 6 + 6 + 3 artigos | Pouca hierarquia; o destaque quase não se diferencia |
| C — Mosaico | 1 destaque grande ao lado de 2 médios, seguidos da grade | Forte impacto visual no desktop | Complexo no celular; exige várias proporções de imagem |

Na opção A, o destaque aparece só na primeira página e fica fora da grade. Com 15 artigos: 1 destaque + 14 na grade (6, 6 e 2).

### Artigo

| Opção | Composição | Prós | Contras |
|-------|------------|------|---------|
| **A — Coluna única (recomendada)** | Banner de ponta a ponta, texto centralizado com até 780px, chamada para vagas ao final e relacionados | Foco na leitura; igual no celular e no desktop; não repete os relacionados | Menos espaço para chamadas durante a leitura |
| B — Grade 8/4 com lateral fixa | Texto à esquerda; à direita, recentes, categorias e chamada | Chamada sempre visível; parecido com a página de vaga | Repete os relacionados; no celular a lateral vai para o fim |
| C — Coluna única com sumário lateral | Texto central e índice das seções ao lado em telas largas | Ajuda em textos longos | Pouco útil em textos curtos; mais manutenção |

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Em 100% das verificações com visitante, `candidato` e `empresa` no modo restrito, nenhum link ou conteúdo do Blog é exposto.
- **SC-002**: 100% dos 15 artigos e de suas listagens abrem para `moderador` e `administrator`.
- **SC-003**: Um `moderador` publica um artigo completo em até 5 minutos, sem ajuda técnica.
- **SC-004**: A troca de página da listagem é percebida em até 1 segundo.
- **SC-005**: O conteúdo principal do artigo aparece em até 2,5 segundos em conexão móvel típica.
- **SC-006**: 100% das páginas do Blog passam na validação de dados estruturados e têm um único título principal.
- **SC-007**: Nenhuma rolagem horizontal nem sobreposição em 320px, 360px, 768px e 1280px.
- **SC-008**: O `administrator` libera ou restringe o Blog em menos de 1 minuto.
- **SC-009**: Zero passos manuais para ativar o Blog em produção e zero duplicatas após repetir a implantação.

## Assumptions

- O resumo usa 255 caracteres, próximo dos 260 sugeridos, para aproveitar um campo já existente.
- Categoria e conteúdo são obrigatórios para garantir navegação e leitura consistentes.
- Vídeos incorporados se limitam a YouTube e Vimeo.
- Os 15 exemplos também são criados em produção, pois o modo restrito os protege. Antes da abertura, a equipe deve revisá-los ou removê-los.
- Os exemplos trazem orientações gerais e não citam estatísticas, leis específicas ou empresas reais.
- As imagens de exemplo são ilustrações originais na paleta da marca, salvo se a equipe fornecer fotos licenciadas.
- Os arquivos de imagem, isoladamente, continuam acessíveis a quem conhecer o endereço exato do arquivo. A restrição protege páginas, listagens e links.
- Enquanto restrito, links compartilhados só abrem para a Equipe editorial, e os serviços externos não conseguem montar a pré-visualização.

## Dependencies

- Recursos já existentes do portal para endereços amigáveis, SEO, ponto focal, agrupamento de formulário e banners.
- Consentimento de cookies (074), governança de configuração em produção (071) e menu do painel (072).
- Aprovação desta especificação e das opções de layout.

## Guardião do Escopo (PRD)

**Esta feature exige atualização do `PRD.md`.** Ela cria tipo de conteúdo, campos, taxonomia, listagens, rotas, regras de acesso e um módulo próprio. Seções afetadas: §2.2, §2.3, §3.1, §3.1.1b, §3.4, §3.6, §4.3, §6.5 e §10. A atualização ocorre durante a implementação, após aprovação.
