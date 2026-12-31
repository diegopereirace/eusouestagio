# Feature Specification: Campos obrigatórios do cadastro de candidato

**Feature Directory**: `specs/089-fix-cadastro-obrigatorios`  
**Feature Branch**: `main`  
**Created**: 2026-12-31  
**Status**: Draft  
**Predecessors**: `059-cadastro-candidato-legal`, `083-feedback-prod-cadastro`, `088-cadastro-perfil-estudante`  
**Input**: User description: "Corrigir os campos obrigatórios de /cadastro/candidato para: Nome, e-mail, WhatsApp, senha, data de nascimento, cidade e bairro, escolaridade, instituição (só o nome), curso, semestre e turno."  
**Clarifications**: 2026-12-31 — Q1: B (senha continua sendo definida depois, pelo e-mail); Q2: B (semestre = duração do curso em semestres).

## Glossário

| Termo | Significado |
|-------|-------------|
| Visitante | Pessoa ainda sem conta de estudante, que usa o cadastro público |
| Estudante | Pessoa com conta de candidato na plataforma |
| Cadastro público | Formulário em `/cadastro/candidato` |
| Nome | Nome completo do visitante, distinto do nome de usuário |
| WhatsApp | Número de contato hoje apresentado no cadastro como Telefone |
| Instituição | Primeira instituição de ensino informada no cadastro |
| Curso | Nome do curso do estudante |
| Semestre | Duração do curso em semestres |
| Turno | Horário do curso: manhã, tarde, noite ou integral |
| Senha da conta | Senha que a pessoa define depois do cadastro, pelo e-mail enviado para acessar a conta |
| Campos obrigatórios na tela | Nome, e-mail, WhatsApp, data de nascimento, cidade, bairro, escolaridade, nome da instituição, curso, semestre e turno |
| Campos de apoio da conta | Nome de usuário e aceite dos termos |
| Campos opcionais | Demais campos que permanecem no cadastro e podem ficar vazios, inclusive o período em que o estudante está matriculado |

## Escopo

### Inclui

- Correção da lista de campos obrigatórios do Cadastro público, para o visitante conseguir criar a conta com os dados pedidos.
- Obrigatoriedade na tela de Nome, e-mail, WhatsApp, data de nascimento, cidade, bairro, escolaridade, nome da instituição, curso, semestre e turno.
- Manutenção do fluxo atual de senha: o cadastro segue enviando e-mail para a pessoa definir a senha depois.
- Instituição obrigatória somente pelo nome; endereço, número, CEP, bairro, cidade e estado da instituição podem ficar vazios.
- Permanência, como opcionais, dos demais campos atuais do cadastro, inclusive documentos, filiação, CEP, endereço, número, complemento, estado, redes sociais, período matriculado, demais dados acadêmicos, cursos extracurriculares, experiências e deficiência.
- Cursos extracurriculares e experiências: linha vazia ignorada; linha iniciada precisa ser completada, com a data de término da experiência podendo ficar vazia.
- Indicação clara, no formulário, de quais campos são obrigatórios.
- Recusa do envio quando faltar um campo obrigatório, com indicação do que falta.
- Preservação das regras já vigentes de formato, unicidade de usuário e e-mail, aceite dos termos e verificação antiabuso.

### Fora

- Edição de perfil do estudante em `/painel/estudante/perfil`.
- Cadastro e perfil de empresa.
- Volta dos campos de senha e confirmação de senha para a tela de cadastro.
- Retirada ou inclusão de outros campos no formulário.
- Redesign visual do cadastro.
- Mudança das regras de candidatura, vagas ou login.
- Obrigar contas já existentes a completar os novos campos obrigatórios.
- Apagar valores já gravados.

## Clarifications

### Session 2026-12-31

- Q: O Nome de usuário continua obrigatório no cadastro, mesmo fora da lista do pedido? → A: Sim. Nome de usuário continua obrigatório, junto com a lista do pedido e o aceite dos termos (FR-004).
- Q: Se o visitante iniciar um curso extracurricular ou uma experiência, a linha precisa ser completada? → A: Sim. Linha vazia é ignorada; linha iniciada precisa ser completada, como hoje. Na experiência, a data de término pode ficar vazia (FR-031, FR-032).

## User Scenarios & Testing *(mandatory)*

### User Story 1 — Ver no cadastro os obrigatórios pedidos (Priority: P1)

O Visitante abre o Cadastro público e identifica, de imediato, quais campos precisa preencher. Os campos obrigatórios na tela aparecem como tal. Os demais continuam visíveis e opcionais. A senha continua sendo definida depois, pelo e-mail.

**Why this priority**: o pedido é corrigir a lista de obrigatórios da página que o estudante usa para criar a conta.

**Independent Test**: abrir `/cadastro/candidato` em desktop e em celular e percorrer o formulário inteiro, conferindo as marcas de obrigatório e a ausência dos campos de senha.

**Acceptance Scenarios**:

1. **Given** o Cadastro público, **When** o Visitante percorre o formulário, **Then** Nome, e-mail, WhatsApp, data de nascimento, cidade, bairro, escolaridade, nome da instituição, curso, semestre, turno e Nome de usuário aparecem como obrigatórios.
2. **Given** o mesmo formulário, **When** o Visitante observa a área de acesso, **Then** vê o aviso de que a senha será definida depois, pelo e-mail, e não encontra campos de senha nem de confirmação de senha.
3. **Given** o mesmo formulário, **When** o Visitante observa documentos, filiação, CEP, endereço, número, complemento, estado, redes sociais, período matriculado, demais dados acadêmicos, cursos, experiências e deficiência, **Then** esses campos continuam visíveis e aparecem como opcionais.
4. **Given** a instituição de ensino, **When** o Visitante observa o bloco, **Then** só o nome da instituição aparece como obrigatório; endereço, número, CEP, bairro, cidade e estado da instituição aparecem como opcionais.
5. **Given** um celular, **When** o Visitante abre o Cadastro público, **Then** a mesma lista de obrigatórios vale e o formulário permanece utilizável.

---

### User Story 2 — Criar a conta com os campos obrigatórios preenchidos (Priority: P1)

O Visitante preenche os campos obrigatórios na tela, o nome de usuário, o e-mail e o aceite dos termos, e conclui o cadastro, mesmo deixando vazios os campos opcionais. Em seguida recebe o e-mail para definir a senha da conta.

**Why this priority**: a correção só tem valor se o envio mínimo pedido pelo cliente criar a conta.

**Independent Test**: enviar o cadastro com os obrigatórios na tela, nome de usuário, e-mail e termos, deixando o restante vazio.

**Acceptance Scenarios**:

1. **Given** todos os campos obrigatórios na tela preenchidos com valores válidos, o nome de usuário e o e-mail novos e válidos, e os termos aceitos, **When** o Visitante envia o cadastro com os campos opcionais vazios, **Then** a conta é criada.
2. **Given** a instituição só com o nome preenchido, **When** o Visitante envia o cadastro com endereço, número, CEP, bairro, cidade e estado da instituição vazios, **Then** a conta é criada.
3. **Given** o cadastro concluído, **When** o Visitante consulta o e-mail informado, **Then** recebe as instruções para definir a senha da conta.
4. **Given** um campo opcional preenchido com valor válido, **When** o Visitante envia o cadastro, **Then** esse valor é aceito junto com os obrigatórios.
5. **Given** um campo opcional preenchido com valor inválido, por exemplo um CPF incompleto, **When** o Visitante envia, **Then** o cadastro permanece aberto e o erro de formato é informado.

---

### User Story 3 — Ser impedido de enviar o cadastro incompleto (Priority: P1)

Se faltar qualquer campo obrigatório na tela, o Visitante não cria a conta e vê qual informação precisa completar.

**Why this priority**: sem essa recusa, a correção da lista de obrigatórios não se sustenta.

**Independent Test**: tentar enviar o cadastro omitindo, um de cada vez, cada campo obrigatório na tela e cada campo de apoio da conta.

**Acceptance Scenarios**:

1. **Given** o cadastro sem Nome, **When** o Visitante tenta enviar, **Then** a conta deixa de ser criada e o Nome é indicado como faltante.
2. **Given** o cadastro sem e-mail, WhatsApp, data de nascimento, cidade, bairro, escolaridade, nome da instituição, curso, semestre ou turno, **When** o Visitante tenta enviar, **Then** a conta deixa de ser criada e o campo faltante é indicado.
3. **Given** o nome de usuário vazio, o e-mail vazio ou os termos não aceitos, **When** o Visitante tenta enviar, **Then** a conta deixa de ser criada e o item faltante é indicado.
4. **Given** nome de usuário ou e-mail já usados, **When** o Visitante tenta enviar, **Then** o cadastro continua recusado, como hoje.

---

### User Story 4 — Informar a instituição só pelo nome (Priority: P1)

O Visitante informa a instituição de ensino apenas pelo nome. Completar o endereço da instituição fica opcional.

**Why this priority**: o cliente pediu explicitamente que da instituição só o nome seja obrigatório.

**Independent Test**: enviar o cadastro com o nome da primeira instituição e os demais dados dessa instituição vazios.

**Acceptance Scenarios**:

1. **Given** o nome da primeira instituição preenchido, **When** o Visitante deixa vazios endereço, número, CEP, bairro, cidade e estado dessa instituição, **Then** o cadastro é aceito.
2. **Given** o nome da primeira instituição vazio, **When** o Visitante tenta enviar, **Then** o cadastro é recusado e o nome da instituição é indicado.
3. **Given** uma instituição extra adicionada e deixada totalmente em branco, **When** o Visitante envia o cadastro, **Then** essa linha vazia é ignorada e a conta pode ser criada.
4. **Given** uma instituição extra iniciada só com o nome, **When** o Visitante envia o cadastro, **Then** a linha é aceita com o endereço da instituição vazio.

---

### User Story 5 — Completar curso extra ou experiência só se a linha for iniciada (Priority: P2)

O Visitante pode deixar cursos extracurriculares e experiências em branco. Se começar uma dessas linhas, precisa completá-la para enviar o cadastro. Na experiência, a data de término pode ficar vazia.

**Why this priority**: esses blocos continuam opcionais, mas uma linha pela metade gera dado incompleto no cadastro.

**Independent Test**: enviar o cadastro com esses blocos vazios; depois repetir o envio com uma linha de curso ou de experiência iniciada e incompleta.

**Acceptance Scenarios**:

1. **Given** cursos extracurriculares e experiências totalmente em branco, **When** o Visitante envia o cadastro com os obrigatórios preenchidos, **Then** a conta é criada.
2. **Given** um curso extracurricular iniciado e incompleto, **When** o Visitante tenta enviar, **Then** o cadastro é recusado até a linha ser completada ou deixada totalmente em branco.
3. **Given** uma experiência iniciada sem empresa, cargo, data de início, regime ou atividades, **When** o Visitante tenta enviar, **Then** o cadastro é recusado até esses dados existirem ou a linha ficar totalmente em branco.
4. **Given** uma experiência com empresa, cargo, data de início, regime e atividades preenchidos, **When** o Visitante deixa a data de término vazia e envia o cadastro, **Then** a conta é criada.

---

### Edge Cases

- WhatsApp preenchido pela metade ou fora do formato atual de telefone: o envio é recusado; o formato vigente continua valendo.
- Data de nascimento vazia: o envio é recusado. Data de nascimento preenchida: as regras atuais de data continuam valendo.
- Cidade preenchida e bairro vazio, ou o contrário: o envio é recusado e o campo faltante é indicado.
- Escolaridade, semestre ou turno sem preenchimento: o envio é recusado.
- Semestre informado em branco, só com espaços ou com valor que não represente a duração do curso: o envio é recusado conforme as regras atuais desse campo.
- Período em que está matriculado deixado em branco: o cadastro segue, porque esse campo permanece opcional.
- Primeira instituição em branco: o envio é recusado. Primeira instituição só com o nome: o envio é aceito.
- Instituição extra com algum campo preenchido e o nome vazio: o envio é recusado até o nome dessa linha existir ou a linha ficar totalmente vazia.
- Curso extracurricular ou experiência totalmente em branco: a linha é ignorada. Linha iniciada e incompleta: o envio é recusado até completar ou esvaziar a linha.
- Experiência iniciada: a data de término pode ficar vazia; empresa, cargo, data de início, regime e atividades precisam estar preenchidos.
- Campo opcional vazio: o cadastro segue. Campo opcional preenchido fora do formato: o envio é recusado.
- Previsão de formatura com só o mês ou só o ano: continua recusada; os dois vazios continuam aceitos.
- Verificação antiabuso do cadastro público, quando estiver ativa: continua exigida.
- Nome de usuário vazio: o cadastro é recusado e o campo é indicado como faltante.
- Contas já criadas com os novos obrigatórios vazios: continuam utilizáveis; o estudante segue livre para navegar.
- Visitante já autenticado que abre o cadastro: o acesso atual da página permanece.
- Pessoa que conclui o cadastro e ainda não definiu a senha pelo e-mail: o acesso continua dependendo dessa definição, como hoje.

## Requirements *(mandatory)*

### Functional Requirements

**Lista de obrigatórios**

- **FR-001**: O Cadastro público MUST exigir na tela Nome, e-mail, WhatsApp, data de nascimento, cidade, bairro, escolaridade, nome da instituição, curso, semestre e turno para concluir o envio.
- **FR-002**: O Cadastro público MUST continuar enviando e-mail para a pessoa definir a senha da conta depois do cadastro.
- **FR-003**: O Cadastro público MUST apresentar o aviso de definição posterior da senha e MUST NOT pedir senha nem confirmação de senha na tela.
- **FR-004**: O Cadastro público MUST continuar exigindo nome de usuário, e-mail válido e ainda não usado, e o aceite dos termos. O nome de usuário MUST permanecer obrigatório mesmo fora da lista do pedido.
- **FR-005**: Nome MUST corresponder ao nome completo do visitante. O nome de usuário permanece um campo próprio de acesso.
- **FR-006**: WhatsApp MUST corresponder ao número de contato hoje apresentado como Telefone no cadastro.
- **FR-007**: Semestre MUST corresponder à duração do curso em semestres.
- **FR-008**: O período em que o estudante está matriculado MUST permanecer opcional.
- **FR-009**: Turno MUST corresponder ao horário do curso.
- **FR-010**: Cidade e bairro obrigatórios MUST ser os do endereço do estudante. Cidade e bairro da instituição permanecem opcionais.

**Opcionais e instituição**

- **FR-011**: Todos os demais campos que permanecerem no Cadastro público MUST ser opcionais, inclusive CPF, RG, órgão emissor, filiação, CEP, endereço, número, complemento, estado, redes sociais, período matriculado, tipo de curso, previsão de formatura, disponibilidade, matrícula, cursos extracurriculares, experiências e deficiência. Curso extracurricular e experiência vazios MUST NOT impedir o cadastro; linha iniciada segue FR-031 e FR-032.
- **FR-012**: Da instituição de ensino, somente o nome MUST ser obrigatório.
- **FR-013**: Endereço, número, CEP, bairro, cidade e estado da instituição MUST poder ficar vazios sem impedir o cadastro.
- **FR-014**: A primeira instituição MUST ter o nome preenchido.
- **FR-015**: Uma instituição extra totalmente vazia MUST ser ignorada.
- **FR-016**: Uma instituição extra iniciada MUST exigir o nome; os demais dados dessa instituição MUST permanecer opcionais.
- **FR-017**: O Cadastro público MUST poder ser concluído com os campos opcionais vazios, desde que os obrigatórios na tela e os campos de apoio da conta estejam válidos.

**Validação e indicação**

- **FR-018**: A ausência de qualquer campo obrigatório na tela ou de qualquer campo de apoio da conta MUST impedir a criação da conta.
- **FR-019**: O formulário MUST indicar de forma visível quais campos são obrigatórios.
- **FR-020**: Quando o envio for recusado por campo obrigatório vazio, o Visitante MUST ver qual campo falta.
- **FR-021**: Quando um campo for preenchido, as regras atuais de formato e validade desse campo MUST continuar valendo.
- **FR-022**: As regras atuais de unicidade de nome de usuário e de e-mail MUST permanecer.
- **FR-023**: A verificação antiabuso do Cadastro público, quando estiver ativa, MUST continuar sendo exigida.
- **FR-024**: Se o mês ou o ano da previsão de formatura for informado, o outro MUST ser informado junto; os dois vazios MUST ser aceitos.

**Limites**

- **FR-025**: Esta feature MUST NOT alterar a obrigatoriedade da edição de perfil do estudante.
- **FR-026**: Esta feature MUST NOT alterar o cadastro de empresa.
- **FR-027**: Esta feature MUST NOT exigir que contas já existentes preencham os novos obrigatórios para continuar usando o site.
- **FR-028**: Esta feature MUST NOT redesenhar o visual do cadastro, salvo a atualização das marcas de obrigatório e do rótulo de WhatsApp.
- **FR-029**: Esta feature MUST NOT apagar valores já gravados.
- **FR-030**: A implantação MUST valer em todos os ambientes, inclusive produção, sem passo manual no painel administrativo para ativar a nova lista de obrigatórios.
- **FR-031**: Uma linha de curso extracurricular totalmente vazia MUST ser ignorada. Uma linha de curso extracurricular iniciada MUST ser completada; o envio MUST ser recusado enquanto a linha estiver pela metade.
- **FR-032**: Uma linha de experiência totalmente vazia MUST ser ignorada. Uma linha de experiência iniciada MUST ter empresa, cargo, data de início, regime e atividades; a data de término MAY ficar vazia.

### Key Entities

- **Conta de estudante**: nome de usuário, e-mail, aceite dos termos, dados pedidos no cadastro e senha definida depois, pelo e-mail.
- **Campos obrigatórios na tela**: Nome, e-mail, WhatsApp, data de nascimento, cidade, bairro, escolaridade, nome da instituição, curso, semestre e turno.
- **Senha da conta**: definida pela pessoa após o cadastro, por meio do e-mail de acesso.
- **Instituição de ensino**: bloco do cadastro em que só o nome é obrigatório.
- **Campos opcionais**: dados que o visitante pode informar no cadastro sem serem exigidos para criar a conta.
- **Curso extracurricular e experiência**: blocos opcionais; linha vazia é ignorada e linha iniciada precisa ser completada, com a data de término da experiência podendo ficar vazia.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Em 100% das aberturas conferidas do Cadastro público, em desktop e em celular, Nome, e-mail, WhatsApp, data de nascimento, cidade, bairro, escolaridade, nome da instituição, curso, semestre, turno e Nome de usuário aparecem como obrigatórios.
- **SC-002**: Em 100% das aberturas conferidas, documentos, filiação, CEP, endereço, número, complemento, estado, redes sociais, período matriculado, demais dados acadêmicos, cursos, experiências, deficiência e o endereço da instituição aparecem como opcionais.
- **SC-003**: Em 100% das aberturas conferidas, o Cadastro público mostra o aviso de definição posterior da senha e não apresenta campos de senha.
- **SC-004**: Um envio com os obrigatórios na tela, os campos de apoio da conta e os opcionais vazios cria a conta em 100% das tentativas válidas conferidas.
- **SC-005**: A omissão de qualquer obrigatório na tela impede a criação da conta e indica o campo faltante em 100% das tentativas conferidas.
- **SC-006**: Um envio com a instituição só pelo nome, sem endereço da instituição, cria a conta em 100% das tentativas válidas conferidas.
- **SC-007**: Depois de um cadastro válido, 100% das contas conferidas recebem o e-mail para definir a senha.
- **SC-008**: O visitante conclui o cadastro com os obrigatórios pedidos em menos de 3 minutos, sem precisar preencher documentos, endereço completo da instituição, período matriculado ou outros dados acadêmicos opcionais.
- **SC-009**: Contas já existentes continuam conseguindo entrar e navegar no site depois da mudança, mesmo com algum dos novos obrigatórios ainda vazio.
- **SC-010**: Zero valores já gravados de estudantes são apagados pela implantação.
- **SC-011**: Em 100% das tentativas conferidas, curso extracurricular ou experiência em branco não impede o cadastro, e linha iniciada incompleta impede o envio até ser completada ou esvaziada. Na experiência, a data de término vazia não impede o cadastro quando os demais dados da linha estão preenchidos.

## Assumptions

- Nome no pedido significa Nome completo. O nome de usuário continua obrigatório, por confirmação desta feature, porque identifica a conta no acesso.
- O aceite dos termos continua obrigatório, como nas regras legais já vigentes do cadastro.
- WhatsApp é o campo de contato hoje chamado Telefone. O rótulo visível passa a identificar esse campo como WhatsApp, para coincidir com o pedido.
- Cidade e bairro obrigatórios são os do estudante. Estado, CEP, endereço, número e complemento do estudante permanecem opcionais.
- Curso significa o nome do curso.
- Semestre significa a duração do curso em semestres, hoje apresentada como “Duração do curso (semestres)”.
- Turno significa o horário do curso.
- Senha no pedido significa que a conta precisa ter senha. Essa senha continua sendo definida depois do cadastro, pelo e-mail, como no fluxo atual.
- A edição de perfil do estudante permanece com a regra da feature 088: só o e-mail é obrigatório para salvar.
- Contas já existentes não são bloqueadas se os novos obrigatórios estiverem vazios.
- Unicidade de usuário e e-mail, formato de campos preenchidos e verificação antiabuso seguem as regras já vigentes.
- Curso extracurricular e experiência permanecem opcionais. Linha vazia é ignorada; linha iniciada precisa ser completada, como hoje. Na experiência, a data de término pode ficar vazia.
- Não há mudança visual além das marcas de obrigatório e do rótulo de WhatsApp.

## Dependencies

- Cadastro público e páginas legais da feature 059.
- Persistência e ficha do cadastro da feature 083.
- Flexibilização de obrigatórios e fim do bloqueio de navegação da feature 088.
- Fluxo atual em que o cadastro envia e-mail para a pessoa definir a senha depois.

## Guardião do Escopo (PRD)

**Esta feature exige atualização do `PRD.md`**: o cadastro público deixa de aceitar envio só com nome de usuário, e-mail e termos, e passa a exigir a lista corrigida de campos. A senha continua sendo definida depois, pelo e-mail. A atualização cirúrgica fica para a implementação.
