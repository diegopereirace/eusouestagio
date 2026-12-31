# Feature Specification: Acesso identificado pelo e-mail

**Feature Directory**: `specs/090-login-email`  
**Feature Branch**: `main`  
**Created**: 2026-12-31  
**Status**: Draft  
**Predecessors**: `035-refatorar-login`, `077-login-redirect-perfil`, `088-cadastro-perfil-estudante`, `089-fix-cadastro-obrigatorios`  
**Input**: User description: "preciso que o acesso do usuario seja identificado pelo email." Clarifications: login somente com e-mail; cadastros de estudante e empresa sem o campo Nome de usuário.

## Glossário

| Termo | Significado |
|-------|-------------|
| Visitante | Pessoa ainda sem sessão autenticada |
| Estudante | Pessoa com conta de candidato |
| Empresa | Conta com papel empresarial |
| Identificador de acesso | E-mail da conta, usado para entrar e para recuperar a senha |
| Nome de usuário | Identificador interno da conta, que deixa de ser pedido e deixa de autenticar |
| Cadastro público | Formulários em `/cadastro/candidato` e `/cadastro/empresa` |
| Recuperação de senha | Pedido em `/user/password` para receber o link de redefinição |

## Escopo

### Inclui

- Login em `/user/login` somente com o e-mail da conta e a senha.
- Recusa do nome de usuário antigo como forma de entrar.
- Recuperação de senha pedindo o e-mail da conta.
- Retirada do campo Nome de usuário dos cadastros públicos de estudante e de empresa.
- Unicidade do e-mail no cadastro, conferida também antes do envio do cadastro de estudante.
- Troca de e-mail no perfil de estudante e de empresa, passando a ser o novo identificador de acesso, com aviso na tela.
- Textos de acesso, e-mails de conta e reservas de nome nas telas sem expor o nome de usuário interno.
- Contas já existentes entram com o e-mail já gravado, sem reescrever o nome de usuário interno.

### Fora

- Redesign do card de login.
- Mudança do redirecionamento pós-login por papel.
- Volta da senha para a tela de cadastro.
- Revalidar dados de perfil de contas já existentes.
- Alterar CAPTCHA, limites de tentativa ou o fluxo de definir senha pelo link do e-mail.

## User Scenarios & Testing *(mandatory)*

### User Story 1 — Entrar com o e-mail (Priority: P1)

O Visitante abre a tela de login, informa o e-mail da conta e a senha, e entra. O nome de usuário antigo não autentica.

**Why this priority**: é o pedido de identificar o acesso pelo e-mail.

**Independent Test**: entrar com uma conta existente usando o e-mail; repetir com o nome de usuário antigo da mesma conta.

**Acceptance Scenarios**:

1. **Given** uma conta com e-mail e senha válidos, **When** o Visitante entra com esse e-mail e senha, **Then** a sessão é aberta e o destino pós-login do papel é o mesmo de hoje.
2. **Given** a mesma conta, **When** o Visitante informa o nome de usuário antigo e a senha correta, **Then** o acesso é recusado.
3. **Given** a tela de login, **When** o Visitante observa o campo de identificação, **Then** o campo pede o e-mail e não menciona nome de usuário.

---

### User Story 2 — Recuperar a senha pelo e-mail (Priority: P1)

O Visitante pede a redefinição de senha informando o e-mail da conta.

**Why this priority**: a recuperação precisa usar o mesmo identificador do login.

**Independent Test**: solicitar recuperação com o e-mail de uma conta existente e conferir o recebimento das instruções.

**Acceptance Scenarios**:

1. **Given** a tela de recuperação, **When** o Visitante a observa, **Then** o campo pede o e-mail.
2. **Given** o e-mail de uma conta existente, **When** o Visitante envia o pedido, **Then** as instruções de redefinição seguem para esse e-mail.

---

### User Story 3 — Cadastrar-se sem nome de usuário (Priority: P1)

O Visitante cria conta de estudante ou de empresa sem informar nome de usuário. O e-mail continua obrigatório e único.

**Why this priority**: se o acesso é o e-mail, o cadastro não deve pedir outro identificador.

**Independent Test**: abrir os dois cadastros e concluir um cadastro de estudante sem campo de nome de usuário.

**Acceptance Scenarios**:

1. **Given** o cadastro de estudante ou de empresa, **When** o Visitante percorre os dados de acesso, **Then** não encontra o campo Nome de usuário e encontra o e-mail.
2. **Given** um e-mail ainda não usado e os demais obrigatórios válidos, **When** o Visitante envia o cadastro, **Then** a conta é criada.
3. **Given** um e-mail já usado, **When** o Visitante tenta enviar, **Then** o cadastro é recusado e o e-mail é indicado.
4. **Given** o cadastro de estudante, **When** o Visitante informa um e-mail, **Then** a conferência prévia de disponibilidade verifica o e-mail e não pede nome de usuário.

---

### User Story 4 — Trocar o e-mail de acesso no perfil (Priority: P2)

Estudante ou empresa altera o e-mail no próprio perfil. O novo e-mail passa a ser o de acesso, se ainda não pertencer a outra conta.

**Why this priority**: o e-mail deixa de ser só contato e passa a ser a credencial.

**Independent Test**: salvar um e-mail novo e único no perfil e entrar com ele; tentar salvar o e-mail de outra conta.

**Acceptance Scenarios**:

1. **Given** o perfil de estudante ou de empresa, **When** a pessoa observa o e-mail, **Then** vê o aviso de que esse e-mail é o de acesso.
2. **Given** um e-mail novo e ainda não usado, **When** a pessoa salva o perfil, **Then** o próximo login usa o e-mail novo.
3. **Given** o e-mail de outra conta, **When** a pessoa tenta salvar, **Then** a alteração é recusada.

---

### User Story 5 — Ver o nome da pessoa, não o identificador interno (Priority: P2)

Nas telas e nos e-mails, a reserva de nome usa o nome da pessoa ou da empresa. Se esse nome estiver vazio, usa o e-mail. O nome de usuário interno não aparece como nome público.

**Why this priority**: o identificador interno deixa de ser amigável depois que o cadastro deixa de pedi-lo.

**Independent Test**: abrir o topo autenticado, a ficha e um e-mail de conta de um cadastro sem nome completo, e conferir que aparece o e-mail.

**Acceptance Scenarios**:

1. **Given** uma conta com nome completo ou nome fantasia, **When** a pessoa autenticada vê o topo ou a ficha, **Then** o nome exibido é o da pessoa ou da empresa.
2. **Given** uma conta sem esse nome, **When** a tela ou o e-mail precisa de uma reserva, **Then** aparece o e-mail da conta.

## Edge Cases

- E-mail com maiúsculas e minúsculas diferentes do gravado: o acesso é aceito.
- Conta antiga com nome de usuário diferente do e-mail: entra pelo e-mail; o nome interno permanece.
- Conta ativa sem e-mail válido: deixa de conseguir entrar pelo formulário de login.
- Cadastro administrativo de conta: o acesso continua sendo o e-mail; o nome de usuário interno pode ser gerado.
- Visitante anônimo em `/user/register`: é enviado ao cadastro público de estudante.
- Nome de usuário de uma conta igual ao e-mail de outra: o login pelo e-mail autentica a conta dona desse e-mail.

## Requirements *(mandatory)*

- **FR-001**: O login MUST autenticar somente pelo e-mail da conta e pela senha.
- **FR-002**: O nome de usuário MUST deixar de autenticar no formulário de login.
- **FR-003**: O campo de identificação do login MUST pedir o e-mail.
- **FR-004**: A recuperação de senha MUST pedir o e-mail da conta.
- **FR-005**: O redirecionamento pós-login por papel e o destino interno já existentes MUST permanecer.
- **FR-006**: Os cadastros públicos de estudante e de empresa MUST deixar de pedir e de exigir nome de usuário.
- **FR-007**: O e-mail MUST continuar obrigatório, válido e único nesses cadastros.
- **FR-008**: A conferência prévia de disponibilidade do cadastro de estudante MUST verificar o e-mail e MUST deixar de verificar nome de usuário.
- **FR-009**: A troca de e-mail no perfil de estudante e de empresa MUST exigir e-mail válido e único, e MUST avisar que o e-mail é o de acesso.
- **FR-010**: Depois de trocar o e-mail, o acesso MUST usar o e-mail novo.
- **FR-011**: Textos de e-mail de conta MUST deixar de instruir o login pelo nome de usuário.
- **FR-012**: Quando faltar nome completo ou nome fantasia, a reserva visível MUST ser o e-mail da conta.
- **FR-013**: Contas já existentes MUST continuar acessíveis pelo e-mail já gravado, sem reescrever o nome de usuário interno.
- **FR-014**: Os limites atuais de tentativas de login e o CAPTCHA MUST permanecer.
- **FR-015**: Visitante anônimo que abrir o registro nativo MUST ser enviado ao cadastro público de estudante.

## Success Criteria *(mandatory)*

- **SC-001**: Em 100% dos logins conferidos com e-mail e senha válidos, a sessão é aberta.
- **SC-002**: Em 100% das tentativas conferidas com o nome de usuário antigo e a senha correta, o acesso é recusado.
- **SC-003**: Em 100% das aberturas conferidas dos cadastros públicos, o campo Nome de usuário não aparece.
- **SC-004**: Em 100% dos cadastros conferidos com e-mail repetido, a conta não é criada.
- **SC-005**: Depois de uma troca válida de e-mail, o login com o e-mail novo funciona e o login com o e-mail antigo é recusado.
- **SC-006**: O destino pós-login por papel permanece o mesmo da feature 077.

## Assumptions

- O e-mail já é único por conta na plataforma.
- A senha continua sendo definida depois do cadastro, pelo e-mail, como nas features 088 e 089.
- Moderador e administrador também entram pelo e-mail da própria conta.
- Contas de teste com e-mail em domínio local continuam podendo ser usadas nesse ambiente pelo e-mail.
- O identificador interno da conta continua existindo para o sistema, sem ser pedido ao visitante.

## Key Entities

- **Conta**: e-mail de acesso, senha, papéis e nome interno usado só pelo sistema.
- **Estudante**: conta com nome completo, que pode estar vazio no cadastro parcial.
- **Empresa**: conta com nome fantasia, que pode estar vazio.
