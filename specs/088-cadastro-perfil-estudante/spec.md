# Feature Specification: Cadastro e perfil do estudante

**Feature Directory**: `specs/088-cadastro-perfil-estudante`  
**Feature Branch**: `main`  
**Created**: 2026-12-31  
**Status**: Draft  
**Predecessors**: `059-cadastro-candidato-legal`, `077-login-redirect-perfil`, `083-feedback-prod-cadastro`  
**Input**: User description: "Ajustar o cadastro de estudante e a edição de perfil. Remover Sexo, Identidade de gênero, Estado civil, Quantidade de filhos, Nacionalidade e Estado natal do cadastro público e da edição de perfil. A lista de anos da Previsão de formatura deve começar no ano corrente e avançar sozinha a cada virada de ano. No cadastro, só Nome de usuário, E-mail e o aceite dos termos permanecem obrigatórios. Na edição de perfil, só o E-mail permanece obrigatório. Remover o bloqueio que prende o estudante no perfil enquanto RG, nome do curso ou número de matrícula estiverem vazios. Dados já gravados dos campos removidos permanecem no banco; a ficha do moderador pode continuar exibindo o que já existir."

## Glossário

| Termo | Significado |
|-------|-------------|
| Visitante | Pessoa ainda sem conta de estudante, que usa o cadastro público |
| Estudante | Pessoa com conta de candidato na plataforma |
| Moderador | Quem consulta a ficha do estudante no painel de moderação |
| Cadastro público | Formulário em `/cadastro/candidato` |
| Edição de perfil | Formulário em que o estudante altera os próprios dados em `/painel/estudante/perfil` |
| Campos retirados | Sexo, Identidade de gênero, Estado civil, Quantidade de filhos, Nacionalidade e Estado natal |
| Cadastro parcial | Conta de estudante com um ou mais dados de perfil ainda vazios, inclusive RG, nome do curso ou número de matrícula |
| Ano corrente | Ano civil em vigor no momento em que o formulário é aberto |
| Ficha do moderador | Tela em que o moderador consulta o cadastro de um estudante |

## Escopo

### Inclui

- Retirada dos Campos retirados do Cadastro público e da Edição de perfil.
- Lista de anos da Previsão de formatura começando no Ano corrente, nos dois formulários, com avanço automático na virada de ano.
- Cadastro público enviável só com Nome de usuário, E-mail e aceite dos termos.
- Edição de perfil salvável só com E-mail preenchido.
- Fim do bloqueio que impede o estudante com Cadastro parcial de sair do perfil e usar o site.
- Preservação dos valores já gravados dos Campos retirados e manutenção da consulta desses valores na Ficha do moderador.

### Fora

- Cadastro de empresa e edição de perfil da empresa.
- Exclusão, no armazenamento, dos Campos retirados ou dos valores já salvos.
- Redesign visual dos formulários.
- Mudança das regras de candidatura, vagas, login ou cadastro de empresa.
- Obrigar o estudante a completar o perfil depois desta mudança.

## User Scenarios & Testing *(mandatory)*

### User Story 1 — Cadastrar-se sem os campos pessoais retirados (Priority: P1)

O Visitante abre o Cadastro público e não encontra Sexo, Identidade de gênero, Estado civil, Quantidade de filhos, Nacionalidade nem Estado natal. Os demais campos do formulário continuam no lugar.

**Why this priority**: é o pedido explícito do cliente sobre o formulário que o estudante vê no celular e no computador.

**Independent Test**: abrir `/cadastro/candidato` em desktop e em celular e percorrer o formulário inteiro.

**Acceptance Scenarios**:

1. **Given** o Cadastro público, **When** o Visitante percorre os Dados pessoais, **Then** não vê Sexo, Identidade de gênero, Estado civil, Quantidade de filhos, Nacionalidade nem Estado natal.
2. **Given** o mesmo formulário, **When** o Visitante observa as demais seções, **Then** Nome completo, documentos, filiação, endereço, contato, formação e demais campos que não foram retirados continuam visíveis.
3. **Given** um celular, **When** o Visitante abre o Cadastro público, **Then** os Campos retirados também não aparecem e o formulário permanece utilizável.

---

### User Story 2 — Editar o perfil sem os campos pessoais retirados (Priority: P1)

O Estudante abre a Edição de perfil e também não encontra os Campos retirados. Continua podendo atualizar os demais dados que permanecerem no formulário.

**Why this priority**: o cliente pediu a mesma retirada nos dois formulários do estudante.

**Independent Test**: entrar como estudante, abrir `/painel/estudante/perfil` em desktop e em celular e percorrer o formulário.

**Acceptance Scenarios**:

1. **Given** um Estudante autenticado, **When** abre a Edição de perfil, **Then** não vê Sexo, Identidade de gênero, Estado civil, Quantidade de filhos, Nacionalidade nem Estado natal.
2. **Given** um Estudante que já tinha valores nesses campos, **When** salva a Edição de perfil sem alterá-los, **Then** os valores antigos permanecem gravados.
3. **Given** um celular, **When** o Estudante abre a Edição de perfil, **Then** os Campos retirados não aparecem.

---

### User Story 3 — Escolher a previsão de formatura a partir do ano atual (Priority: P1)

No Cadastro público e na Edição de perfil, a lista de anos da Previsão de formatura começa no Ano corrente. Anos anteriores não aparecem. Na virada de ano, a lista passa a começar no novo ano, sem intervenção manual.

**Why this priority**: a lista atual ainda oferece anos já passados, o que o cliente pediu para corrigir.

**Independent Test**: abrir os dois formulários e conferir o primeiro e os demais anos da lista; repetir a conferência depois de uma virada de ano, ou com o Ano corrente simulado.

**Acceptance Scenarios**:

1. **Given** o Cadastro público no Ano corrente, **When** o Visitante abre a lista de anos da Previsão de formatura, **Then** o primeiro ano oferecido é o Ano corrente e nenhum ano anterior aparece.
2. **Given** a Edição de perfil no Ano corrente, **When** o Estudante abre a mesma lista, **Then** vale a mesma regra: começa no Ano corrente e não mostra anos anteriores.
3. **Given** a virada para um novo ano civil, **When** qualquer um dos dois formulários é aberto, **Then** a lista começa nesse novo ano, sem passo manual de atualização.
4. **Given** a Previsão de formatura deixada em branco, **When** o Visitante envia o cadastro ou o Estudante salva o perfil, **Then** o envio é aceito.

---

### User Story 4 — Concluir o cadastro só com usuário, e-mail e termos (Priority: P1)

O Visitante cria a conta preenchendo apenas Nome de usuário, E-mail e o aceite dos termos. Nome completo, CPF, RG, endereço, telefone, dados acadêmicos, Previsão de formatura e os demais campos do cadastro podem ficar vazios.

**Why this priority**: o cliente pediu para reduzir a barreira de entrada do estudante.

**Independent Test**: enviar `/cadastro/candidato` só com Nome de usuário, E-mail e termos aceitos, deixando o restante vazio.

**Acceptance Scenarios**:

1. **Given** o Cadastro público, **When** o Visitante observa os campos, **Then** só Nome de usuário, E-mail e o aceite dos termos aparecem como obrigatórios.
2. **Given** Nome de usuário e E-mail válidos e ainda não usados, e os termos aceitos, **When** o Visitante envia o cadastro com todos os demais campos vazios, **Then** a conta é criada.
3. **Given** o cadastro sem Nome de usuário, sem E-mail ou sem o aceite dos termos, **When** o Visitante tenta enviar, **Then** o cadastro não é concluído e o campo faltante é indicado.
4. **Given** um campo opcional preenchido com valor inválido, por exemplo um CPF incompleto, **When** o Visitante envia, **Then** o cadastro não é concluído e o erro de formato é informado.
5. **Given** um campo opcional deixado vazio, **When** o Visitante envia, **Then** a ausência desse valor não impede o cadastro.

---

### User Story 5 — Salvar o perfil só com o e-mail (Priority: P1)

Na Edição de perfil, os campos que permanecerem no formulário ficam opcionais, exceto o E-mail. O aceite dos termos não faz parte dessa tela.

**Why this priority**: o mesmo critério de opcionalidade precisa valer depois que a conta já existe.

**Independent Test**: abrir a Edição de perfil, esvaziar os campos opcionais, manter o E-mail e salvar.

**Acceptance Scenarios**:

1. **Given** a Edição de perfil, **When** o Estudante observa os campos, **Then** só o E-mail aparece como obrigatório e o aceite dos termos não é pedido.
2. **Given** o E-mail preenchido, **When** o Estudante salva com os demais campos vazios, **Then** o perfil é salvo.
3. **Given** o E-mail vazio, **When** o Estudante tenta salvar, **Then** o perfil não é salvo e o E-mail é indicado como obrigatório.
4. **Given** um campo opcional preenchido com valor inválido, **When** o Estudante salva, **Then** o perfil não é salvo e o erro de formato é informado.

---

### User Story 6 — Usar o site com cadastro parcial (Priority: P1)

O Estudante com RG, nome do curso ou número de matrícula vazios consegue sair do perfil e navegar no site. Não fica preso na Edição de perfil para completar esses dados.

**Why this priority**: sem isso, o cadastro parcial continuaria impedindo o uso normal da plataforma.

**Independent Test**: entrar com uma conta de estudante sem RG, sem nome do curso ou sem número de matrícula e abrir outras páginas do site.

**Acceptance Scenarios**:

1. **Given** um Estudante com Cadastro parcial, **When** entra na plataforma, **Then** consegue abrir outras páginas além do perfil, inclusive a página inicial, vagas e o restante do painel.
2. **Given** esse mesmo Estudante na Edição de perfil, **When** tenta sair para outra área do site, **Then** a navegação ocorre e ele não é devolvido ao perfil por falta de RG, nome do curso ou número de matrícula.
3. **Given** um Estudante com Cadastro parcial, **When** usa o site, **Then** não vê aviso de que precisa preencher RG, nome do curso ou número de matrícula para continuar.
4. **Given** um Estudante com esses três dados já preenchidos, **When** usa o site, **Then** a navegação continua livre, como para qualquer outra conta de estudante.

---

### User Story 7 — Consultar valores antigos na ficha do moderador (Priority: P2)

O Moderador continua vendo, na ficha do estudante, os valores já gravados dos Campos retirados, quando existirem. A retirada vale para o preenchimento pelo estudante, não para apagar o histórico.

**Why this priority**: o cliente pediu para não perder o que já foi informado.

**Independent Test**: abrir a ficha de um estudante que já tinha algum dos Campos retirados preenchido e conferir se o valor ainda aparece.

**Acceptance Scenarios**:

1. **Given** um estudante com valor gravado em algum dos Campos retirados, **When** o Moderador abre a ficha, **Then** esse valor continua visível.
2. **Given** um estudante sem valor nesses campos, **When** o Moderador abre a ficha, **Then** a consulta segue o padrão atual de dado não informado.
3. **Given** a implantação desta mudança, **When** os cadastros antigos são consultados, **Then** nenhum valor histórico dos Campos retirados foi apagado.

---

### Edge Cases

- Virada de ano com o formulário já aberto: ao recarregar, a lista começa no novo Ano corrente.
- Previsão de formatura já gravada com ano anterior ao Ano corrente: o valor permanece gravado e visível na consulta; a lista de novas escolhas não volta a oferecer anos anteriores.
- Só o mês ou só o ano da Previsão de formatura preenchido: o envio não é aceito até os dois estarem preenchidos ou os dois vazios.
- Nome de usuário ou E-mail já usados: o cadastro continua recusado, como hoje.
- E-mail da Edição de perfil já usado por outra conta: o salvamento continua recusado.
- Campo opcional preenchido pela metade ou fora do formato: o envio é recusado; campo opcional vazio não impede o envio.
- Instituição, curso extracurricular ou experiência deixados em branco: o cadastro e a edição seguem, porque esses blocos também deixam de ser obrigatórios.
- Conta antiga ainda sem RG, nome do curso ou número de matrícula: deixa de ser impedida de navegar.
- Verificação antiabuso do cadastro público, quando estiver ativa: continua exigida para criar a conta.
- Quando o cadastro pedir senha no próprio formulário: senha e confirmação continuam obrigatórias para criar a conta.
- Consulta do próprio perfil pelo estudante: valores já gravados dos Campos retirados podem continuar aparecendo; esses campos não voltam a ser editáveis nos dois formulários desta feature.

## Requirements *(mandatory)*

### Functional Requirements

**Campos retirados**

- **FR-001**: O Cadastro público MUST NOT exibir Sexo, Identidade de gênero, Estado civil, Quantidade de filhos, Nacionalidade nem Estado natal.
- **FR-002**: A Edição de perfil MUST NOT exibir esses mesmos seis campos.
- **FR-003**: Os demais campos atuais do Cadastro público e da Edição de perfil MUST permanecer disponíveis, salvo o aceite dos termos, que continua só no cadastro.
- **FR-004**: A retirada dos seis campos MUST NOT apagar valores já gravados.
- **FR-005**: A Ficha do moderador MUST continuar podendo exibir os valores já gravados dos Campos retirados.

**Previsão de formatura**

- **FR-006**: No Cadastro público e na Edição de perfil, a lista de anos da Previsão de formatura MUST começar no Ano corrente.
- **FR-007**: Essa lista MUST NOT oferecer anos anteriores ao Ano corrente.
- **FR-008**: A lista MUST avançar sozinha a cada virada de ano civil, sem atualização manual.
- **FR-009**: O horizonte futuro de anos já usado hoje MUST ser mantido.
- **FR-010**: A Previsão de formatura MUST ser opcional nos dois formulários.
- **FR-011**: Se o mês ou o ano for informado, o outro MUST ser informado junto; os dois vazios MUST ser aceitos.

**Obrigatoriedade no cadastro**

- **FR-012**: No Cadastro público, somente Nome de usuário, E-mail e o aceite dos termos MUST ser obrigatórios para concluir o envio.
- **FR-013**: Todos os demais campos do Cadastro público MUST ser opcionais, inclusive Nome completo, CPF, RG, endereço, telefone, dados acadêmicos, Previsão de formatura, instituição, cursos, experiências e qualquer outro campo que hoje impeça o envio quando vazio.
- **FR-014**: O Cadastro público MUST poder ser concluído com os campos opcionais vazios, desde que Nome de usuário, E-mail e o aceite dos termos estejam válidos.
- **FR-015**: A ausência de Nome de usuário, E-mail ou aceite dos termos MUST impedir a criação da conta.
- **FR-016**: As regras atuais de unicidade de Nome de usuário e de E-mail MUST permanecer.
- **FR-017**: Quando um campo opcional for preenchido, as regras atuais de formato e validade desse campo MUST continuar valendo.
- **FR-018**: A verificação antiabuso do Cadastro público, quando estiver ativa, MUST continuar sendo exigida.
- **FR-019**: Se o Cadastro público pedir senha no próprio formulário, a senha e a confirmação MUST continuar obrigatórias.

**Obrigatoriedade na edição de perfil**

- **FR-020**: Na Edição de perfil, somente o E-mail MUST ser obrigatório.
- **FR-021**: Todos os demais campos que permanecerem na Edição de perfil MUST ser opcionais.
- **FR-022**: O aceite dos termos MUST NOT fazer parte da Edição de perfil.
- **FR-023**: A Edição de perfil MUST poder ser salva com os campos opcionais vazios, desde que o E-mail esteja válido.
- **FR-024**: A ausência de E-mail MUST impedir o salvamento do perfil.
- **FR-025**: Quando um campo opcional da Edição de perfil for preenchido, as regras atuais de formato e validade desse campo MUST continuar valendo.

**Uso do site com cadastro parcial**

- **FR-026**: O Estudante MUST conseguir usar o site com Cadastro parcial.
- **FR-027**: RG, nome do curso ou número de matrícula vazios MUST NOT prender o Estudante na Edição de perfil nem impedir a navegação pelas demais páginas.
- **FR-028**: O Estudante com Cadastro parcial MUST NOT ser obrigado a completar esses dados para continuar.
- **FR-029**: O aviso que hoje pede o preenchimento de RG, nome do curso ou número de matrícula para continuar MUST deixar de aparecer.
- **FR-030**: Depois do login ou da definição de senha, o Estudante com Cadastro parcial MUST seguir o destino normal da conta, sem ser forçado ao perfil por falta desses três dados.

**Preservação e limites**

- **FR-031**: Esta feature MUST NOT alterar o cadastro de empresa.
- **FR-032**: Esta feature MUST NOT redesenhar o visual dos formulários.
- **FR-033**: Esta feature MUST NOT excluir do armazenamento os Campos retirados.
- **FR-034**: A implantação MUST valer em todos os ambientes, inclusive produção, sem passo manual no painel administrativo para ativar o novo comportamento.

### Key Entities

- **Conta de estudante**: Nome de usuário, E-mail, aceite dos termos no cadastro e os dados de perfil que o estudante pode informar depois.
- **Campos retirados**: seis dados pessoais que deixam o Cadastro público e a Edição de perfil, mas cujos valores já gravados permanecem.
- **Previsão de formatura**: mês e ano previstos para a conclusão do curso; a lista de anos passa a começar no Ano corrente.
- **Cadastro parcial**: conta utilizável mesmo com dados de perfil ainda vazios.
- **Ficha do moderador**: consulta do cadastro, inclusive valores históricos dos Campos retirados.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Em 100% das aberturas conferidas do Cadastro público e da Edição de perfil, em desktop e em celular, os seis Campos retirados não aparecem.
- **SC-002**: Em 100% das aberturas conferidas dos dois formulários, a lista de anos da Previsão de formatura começa no Ano corrente e não mostra nenhum ano anterior.
- **SC-003**: No Cadastro público, só Nome de usuário, E-mail e o aceite dos termos aparecem como obrigatórios, e um envio só com esses três itens, com os demais campos vazios, cria a conta.
- **SC-004**: Na Edição de perfil, só o E-mail aparece como obrigatório, o aceite dos termos não é pedido, e o salvamento funciona com os demais campos vazios.
- **SC-005**: Um estudante com RG, nome do curso ou número de matrícula vazios consegue sair do perfil e abrir pelo menos a página inicial, a listagem de vagas e outra área do painel, em 100% das tentativas de navegação conferidas.
- **SC-006**: Em fichas de estudantes que já tinham algum dos Campos retirados preenchido, o valor histórico continua visível para o moderador após a mudança.
- **SC-007**: Zero valores históricos dos Campos retirados são apagados pela implantação.
- **SC-008**: O visitante conclui o cadastro mínimo em menos de 2 minutos, sem precisar preencher dados pessoais, endereço ou formação.

## Assumptions

- O horizonte futuro da lista de anos permanece o atual: até 15 anos depois do Ano corrente.
- Se a Previsão de formatura já gravada tiver ano anterior ao Ano corrente, o valor continua armazenado; a lista de novas escolhas não reabre anos passados.
- Unicidade de usuário e e-mail, formato de campos preenchidos e verificação antiabuso do cadastro público seguem as regras já vigentes.
- Hoje o cadastro público não pede senha na própria tela: a senha é definida depois, por e-mail. Se essa regra mudar, senha e confirmação continuam obrigatórias.
- A consulta do próprio perfil pelo estudante pode continuar mostrando valores já gravados dos Campos retirados; a retirada pedida vale para os dois formulários de preenchimento.
- O e-mail e o aviso que hoje pedem para completar RG, nome do curso ou número de matrícula deixam de tratar esses vazios como impedimento de uso.
- A ficha do moderador pode continuar listando os Campos retirados, inclusive quando o valor estiver vazio, no padrão atual de “Não informado”.
- Não há mudança visual além da ausência dos seis campos, da lista de anos e da retirada das marcas de obrigatório dos campos que passaram a ser opcionais.

## Dependencies

- Cadastro público e páginas legais da feature 059.
- Redirecionamento pós-login da feature 077.
- Ficha do moderador e persistência do cadastro da feature 083.
- Bloqueio atual que prende o estudante no perfil enquanto RG, nome do curso ou número de matrícula estiverem vazios.

## Guardião do Escopo (PRD)

**Esta feature exige atualização do `PRD.md`**: o cadastro e a edição de perfil deixam de exigir RG, nome do curso e número de matrícula; o bloqueio de navegação do estudante incompleto deixa de valer; os seis campos pessoais deixam o preenchimento pelo estudante. A atualização cirúrgica fica para a implementação.
