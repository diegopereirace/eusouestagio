# Feature Specification: Banner claro na listagem do Blog

**Feature Directory**: `specs/087-banner-claro-blog`  
**Feature Branch**: `main`  
**Created**: 2026-12-29  
**Status**: Draft  
**Predecessors**: `057-seed-arquivos-imutaveis`, `060-build-assets-webperf`, `062-webperf-fonts-lcp`, `067-banners-copy-editavel`, `071-config-prod-owned`, `079-banner-estilos-imagem`, `085-blog-acesso-restrito`  
**Input**: User description: "Trocar o banner da listagem do blog (/blog, categorias e tags) por uma versão clara: fundo #f5f7f8, título azul-marinho #003060, destaque do título em verde #2f7d22 e etiqueta verde #2c7420 com sublinhado. À direita, uma foto clara de estudantes ou equipe que se dissolve no fundo. No celular, a foto fica abaixo do texto. Remover a camada escura apenas da listagem, mantendo o topo dos artigos como está. Manter os textos atuais e a edição de texto e imagem pelo admin. A nova imagem deve substituir a atual também em produção."

## Glossário

| Termo | Significado |
|-------|-------------|
| Banner da listagem | Faixa no topo de `/blog` e das páginas de categoria e de tag do Blog |
| Leitor | Qualquer pessoa autorizada a ver o Blog pelas regras de acesso vigentes |
| Editor do banner | Quem já tem permissão para editar o Banner da listagem na administração |
| Etiqueta | Texto curto acima do título |
| Destaque | Trecho final do título exibido em outra cor |
| Texto de apoio | Frase abaixo do título |
| Topo do artigo | Faixa com imagem e título no início da página de cada artigo |

## Escopo

### Inclui

- Visual claro do Banner da listagem, com foto à direita em telas largas e abaixo do texto no celular.
- Nova foto inicial, aplicada também em produção.
- Preservação dos textos, da edição e do comportamento atuais do banner.

### Fora

- Mudanças no Topo do artigo, nas capas e nos cards.
- Mudanças nos banners da página inicial e das demais páginas.
- Reescrita dos textos do banner e alteração das regras de acesso ao Blog.
- Carrossel e banners diferentes por categoria.

## Clarifications

### Session 2026-12-29

- Q: De onde virá a foto inicial do banner? → A: Será gerada uma foto nova, sob medida para o banner, sujeita a aprovação (FR-010).
- Q: A mudança exige atualização do `PRD.md`? → A: Não.
- Q: E se a imagem do banner original já tiver sido trocada em produção antes da implantação? → A: É substituída pela nova foto em qualquer caso, uma única vez (FR-018).
- Q: Que cena a foto gerada deve mostrar? → A: Jovens estagiários trabalhando com um profissional mais experiente em um escritório claro (FR-010).
- Q: Quanto espaço o banner deve ocupar com os textos atuais? → A: Até 360px no desktop e foto de cerca de 180px no celular, com os atalhos de categoria visíveis sem rolagem (FR-008, SC-004).

## User Scenarios & Testing *(mandatory)*

### User Story 1 — Ver um banner claro alinhado à página inicial (Priority: P1)

O Leitor abre a listagem do Blog e encontra um banner claro, com texto escuro e uma foto de jovens estagiários trabalhando com um profissional mais experiente, na mesma linha visual da página inicial.

**Why this priority**: é o objetivo da feature, pedido pelo dono do projeto.

**Independent Test**: abrir `/blog`, uma categoria e uma tag em desktop e celular.

**Acceptance Scenarios**:

1. **Given** uma tela de desktop, **When** o Leitor abre `/blog`, **Then** vê o banner com fundo claro, texto à esquerda e foto à direita, cuja borda esquerda se dissolve no fundo.
2. **Given** um celular, **When** o Leitor abre `/blog`, **Then** vê o texto primeiro e a foto logo abaixo, com a borda superior dissolvida no fundo.
3. **Given** o banner exibido, **When** o Leitor observa o texto, **Then** o título é azul-marinho, o Destaque é verde e a Etiqueta é verde com sublinhado.
4. **Given** `/blog`, **When** o Leitor escolhe uma categoria ou abre uma tag, **Then** o mesmo banner claro continua visível.
5. **Given** o banner implantado, **When** o Leitor abre um artigo, com imagem própria ou padrão, **Then** o Topo do artigo tem a mesma aparência de antes.

---

### User Story 2 — Receber a nova foto em produção sem passos manuais (Priority: P1)

A implantação normal troca a imagem escura atual pela nova foto em todos os ambientes, inclusive produção.

**Why this priority**: sem a troca, o visual claro estrearia com a ilustração escura antiga.

**Independent Test**: implantar sobre um ambiente que tenha o banner atual e conferir a foto em desktop e celular.

**Acceptance Scenarios**:

1. **Given** o banner atual em produção, **When** a implantação termina, **Then** a nova foto aparece em desktop e celular, sem intervenção na administração.
2. **Given** textos do banner já editados em um ambiente, **When** a implantação ocorre, **Then** esses textos permanecem iguais.
3. **Given** que o Editor do banner trocou a foto depois da implantação, **When** há uma nova implantação, **Then** a foto escolhida por ele é mantida.

---

### User Story 3 — Continuar editando o banner (Priority: P2)

O Editor do banner segue alterando textos e imagens pelo mesmo caminho de hoje.

**Why this priority**: preserva uma capacidade existente.

**Independent Test**: editar cada texto e cada imagem e conferir o resultado em `/blog`.

**Acceptance Scenarios**:

1. **Given** o Editor do banner, **When** altera a Etiqueta, o título, o Destaque ou o Texto de apoio, **Then** o banner mostra o novo conteúdo com o visual claro.
2. **Given** o Editor do banner, **When** envia outra imagem, **Then** ela ocupa a área da foto e recebe a mesma dissolução no fundo.
3. **Given** o Editor do banner, **When** cadastra um botão de ação, **Then** o botão aparece junto ao texto e continua legível.

---

### Edge Cases

- Título ou Texto de apoio longos: o banner cresce em altura, sem cortar texto e sem colocá-lo sobre a foto.
- Etiqueta, Destaque ou Texto de apoio vazios: o elemento é omitido, incluindo o sublinhado da Etiqueta. Com título e Destaque vazios, vale o título reserva atual.
- Imagem de celular ausente: a imagem de desktop é usada também no celular, como hoje.
- Imagem enviada com proporção diferente: preenche a área da foto sem distorção.
- Falha no carregamento da foto: o texto continua legível sobre o fundo claro.
- Banner despublicado ou sem imagem: segue o comportamento atual, e `/blog` mantém seu título principal.
- Banner original excluído antes da implantação: não é recriado.
- Outro banner cadastrado para o Blog além do original: recebe o visual claro, mas mantém a própria imagem.
- A foto original já havia sido trocada em produção antes da implantação: é substituída uma única vez pela nova foto.

## Requirements *(mandatory)*

### Functional Requirements

**Aparência**

- **FR-001**: O Banner da listagem MUST ter fundo `#F5F7F8` e ocupar toda a largura da página, sem a camada escura atual.
- **FR-002**: O título MUST usar `#003060` e o Destaque `#2F7D22`.
- **FR-003**: A Etiqueta MUST usar `#2C7420`, com um sublinhado verde decorativo.
- **FR-004**: O Texto de apoio MUST usar um tom escuro de azul com contraste mínimo de 4,5:1 sobre o fundo.
- **FR-005**: Em telas a partir de 768px, o texto MUST ficar à esquerda e a foto à direita, com a borda esquerda da foto dissolvida no fundo.
- **FR-006**: Em telas abaixo de 768px, a foto MUST ficar abaixo do texto, ocupando toda a largura, com a borda superior dissolvida no fundo.
- **FR-007**: A dissolução MUST ser aplicada pelo próprio banner a qualquer imagem cadastrada, sem depender de tratamento prévio do arquivo.
- **FR-008**: O texto MUST permanecer sobre o fundo liso, e a altura do banner MUST acompanhar o conteúdo. Com os textos atuais e sem botões, o banner MUST ter no máximo 360px de altura em um desktop de 1280px, e a foto MUST ter cerca de 180px de altura (entre 160px e 200px) em um celular de 360px.
- **FR-009**: Os botões de ação opcionais MUST continuar disponíveis, com contraste mínimo de 4,5:1 e foco de teclado visível.

**Foto**

- **FR-010**: A foto inicial MUST mostrar jovens estagiários trabalhando com um profissional mais experiente em um escritório bem iluminado, sem texto embutido. A imagem MUST ser gerada sob medida para o banner e aprovada antes da publicação.
- **FR-011**: O enquadramento MUST manter visíveis os rostos principais em desktop e celular.
- **FR-012**: A descrição alternativa da foto inicial MUST corresponder à nova imagem.
- **FR-013**: A foto MUST ser entregue otimizada para o espaço que ocupa, com espaço reservado e carregamento prioritário.

**Preservação**

- **FR-014**: O mesmo banner MUST aparecer em `/blog` e nas páginas de categoria e de tag, permanecendo no lugar durante a troca de categoria.
- **FR-015**: O título do banner MUST continuar sendo o título principal apenas em `/blog`. Nas páginas de categoria e de tag, o título principal MUST continuar sendo o nome do assunto.
- **FR-016**: Textos, imagens e botões MUST continuar editáveis pelo Editor do banner, sem mudança de permissões.
- **FR-017**: O Topo do artigo, os demais banners do site e as regras de acesso ao Blog MUST permanecer inalterados.

**Implantação**

- **FR-018**: A implantação normal MUST substituir, uma única vez e em todos os ambientes, as imagens de desktop e de celular do banner original pela nova foto, mesmo que já tenham sido alteradas antes dessa implantação. Esta é uma autorização explícita de substituição.
- **FR-019**: A implantação MUST preservar os textos, os botões e o estado de publicação do banner.
- **FR-020**: Implantações posteriores MUST NOT desfazer alterações feitas depois da substituição nem duplicar o banner.

### Key Entities

- **Banner da listagem**: conteúdo já existente com Etiqueta, título, Destaque, Texto de apoio, botões opcionais e imagens para desktop e celular.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: O dono do projeto aprova o novo banner em desktop e celular antes da publicação.
- **SC-002**: Todo o texto do banner atinge contraste de pelo menos 4,5:1 sobre o fundo.
- **SC-003**: Nenhuma rolagem horizontal, texto cortado ou texto sobre a foto em 320px, 360px, 768px, 1280px e 1920px.
- **SC-004**: Com os textos atuais, os atalhos de categoria aparecem sem rolar a página em um celular de 360 × 740px e em um desktop de 1280 × 720px, respeitando as alturas de FR-008.
- **SC-005**: O banner claro aparece em 100% das listagens verificadas (`/blog`, categoria e tag), e o Topo do artigo não apresenta diferença visual.
- **SC-006**: Zero passos manuais para a nova foto aparecer em produção e zero edições posteriores perdidas em nova implantação.
- **SC-007**: O conteúdo principal de `/blog` aparece em até 2,5 segundos em condições de referência de celular, sem deslocamento perceptível causado pela foto.

## Assumptions

- O conceito escolhido é a opção 3, "Foto em luz natural", apresentada em 2026-12-29.
- A foto de referência usada na prévia é mais escura que o desejado e não será a foto final.
- A tipografia atual do banner é mantida.
- O sublinhado da Etiqueta é decorativo e não indica um link.

## Dependencies

- Blog e Banner da listagem da feature 085.
- Disponibilidade da foto inicial aprovada.

## Guardião do Escopo (PRD)

**Esta feature não exige atualização do `PRD.md`**, conforme decidido.
