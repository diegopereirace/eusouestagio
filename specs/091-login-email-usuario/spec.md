# Feature Specification: Login por e-mail ou nome de usuário

**Feature Directory**: `specs/091-login-email-usuario`  
**Feature Branch**: `main`  
**Created**: 2026-12-31  
**Status**: Draft  
**Predecessors**: `035-refatorar-login`, `077-login-redirect-perfil`, `088-cadastro-perfil-estudante`, `089-fix-cadastro-obrigatorios`, `090-login-email`  
**Input**: User description: "o login poderá ser feito com email ou com nome de usuario, priorizando o email. cadastros de estudante e empresa continuam sem o campo Nome de usuario."

## Glossário

| Termo | Significado |
|-------|-------------|
| Visitante | Pessoa ainda sem sessão autenticada |
| Estudante | Pessoa com conta de candidato |
| Empresa | Conta com papel empresarial |
| Identificador de acesso | Valor digitado no login: o e-mail da conta ou o nome de usuário |
| E-mail de acesso | E-mail gravado na conta, identificador preferencial |
| Nome de usuário | Identificador interno da conta, usado para entrar quando a pessoa o informar. O público principal é admin ou moderador; qualquer conta que o conheça também pode usá-lo |
| Prioridade do e-mail | Se o valor digitado for o e-mail de uma conta, essa conta é a escolhida, mesmo que outra conta use o mesmo texto como nome de usuário |
| Cadastro público | Formulários em `/cadastro/candidato` e `/cadastro/empresa` |
| Recuperação de senha | Pedido em `/user/password` pelo e-mail da conta, para receber o link de redefinição |

## Escopo

### Inclui

- Login em `/user/login` com o e-mail da conta **ou** com o nome de usuário, sempre acompanhado da senha, sem distinguir maiúsculas e minúsculas em nenhum dos dois identificadores.
- Prioridade ao e-mail quando o valor digitado coincidir com o e-mail de uma conta.
- Campo de identificação do login indicando que aceita e-mail ou nome de usuário, com o e-mail citado primeiro.
- Cadastros públicos de estudante e de empresa permanecendo **sem** o campo Nome de usuário.
- Contas novas continuam recebendo um nome de usuário interno gerado pelo sistema, sem pedi-lo ao visitante.
- Contas já existentes entram pelo e-mail já gravado ou pelo nome de usuário já gravado, sem reescrever esse nome interno.
- Qualquer conta que conheça o nome de usuário pode entrar com ele; o público principal desse identificador é admin ou moderador.
- E-mails de conta de estudante e de empresa continuam instruindo o acesso só pelo e-mail.
- Recuperação de senha continua pedindo só o e-mail da conta e recusa o nome de usuário nesse pedido.
- Destino pós-login por papel, CAPTCHA, limites de tentativa e visual do card de login permanecem.

### Fora

- Aceitar o nome de usuário no pedido de recuperação de senha.
- Voltar o campo Nome de usuário aos cadastros públicos de estudante e de empresa.
- Redesign do card de login.
- Mudança do redirecionamento pós-login por papel.
- Volta da senha para a tela de cadastro.
- Alterar CAPTCHA, limites de tentativa ou o fluxo de definir senha pelo link do e-mail.
- Tornar o nome de usuário editável nos perfis de estudante e de empresa.
- Revalidar dados de perfil de contas já existentes.

## Clarifications

### Session 2026-12-31

- Q: Na recuperação de senha (`/user/password`), qual identificador a pessoa pode informar? → A: Só o e-mail da conta. Se informar o nome de usuário, o pedido é recusado.
- Q: Os e-mails de conta devem passar a citar o nome de usuário, já que o login volta a aceitá-lo? → A: Não. Qualquer conta ainda pode entrar com o nome de usuário, se o souber. Os e-mails de estudante e empresa continuam ensinando só o e-mail. Admin e moderador são o público principal desse identificador.
- Q: Na tela `/user/login`, o campo de identificação deve continuar pedindo só o e-mail? → A: Não. O campo informa que aceita e-mail ou nome de usuário e cita o e-mail primeiro.
- Q: No login pelo nome de usuário, a diferença entre maiúsculas e minúsculas deve impedir o acesso? → A: Não. O nome de usuário entra sem distinguir maiúsculas e minúsculas, como o e-mail.

## User Scenarios & Testing *(mandatory)*

### User Story 1 — Entrar com o e-mail (Priority: P1)

O Visitante abre a tela de login, informa o e-mail da conta e a senha, e entra. O e-mail continua sendo o identificador preferencial.

**Why this priority**: o pedido pede prioridade ao e-mail; é a forma que contas novas e cadastros públicos conhecem.

**Independent Test**: entrar com uma conta existente usando o e-mail e a senha válidos; conferir que o campo de identificação cita e-mail ou nome de usuário, com o e-mail primeiro.

**Acceptance Scenarios**:

1. **Given** uma conta com e-mail e senha válidos, **When** o Visitante entra com esse e-mail e senha, **Then** a sessão é aberta e o destino pós-login do papel é o mesmo de hoje.
2. **Given** a tela de login, **When** o Visitante observa o campo de identificação, **Then** o campo informa que aceita e-mail ou nome de usuário e cita o e-mail primeiro.
3. **Given** o e-mail com maiúsculas e minúsculas diferentes do gravado, **When** o Visitante entra com a senha correta, **Then** a sessão é aberta.

---

### User Story 2 — Entrar com o nome de usuário (Priority: P1)

Quem conhece o nome de usuário da conta entra informando esse nome e a senha. O público principal é admin ou moderador; estudante ou empresa que souber o nome também entra.

**Why this priority**: é o outro identificador pedido para o login, sobretudo para admin, moderador e contas antigas que já usavam esse nome.

**Independent Test**: entrar com uma conta existente usando o nome de usuário e a senha corretos, quando esse nome não for o e-mail de outra conta.

**Acceptance Scenarios**:

1. **Given** uma conta cujo nome de usuário não coincide com o e-mail de outra conta, **When** o Visitante entra com esse nome de usuário e a senha correta, **Then** a sessão é aberta e o destino pós-login do papel é o mesmo de hoje.
2. **Given** a mesma conta, **When** o Visitante informa o nome de usuário correto e uma senha errada, **Then** o acesso é recusado.
3. **Given** um nome de usuário inexistente, **When** o Visitante tenta entrar, **Then** o acesso é recusado.
4. **Given** o nome de usuário com maiúsculas e minúsculas diferentes do gravado, **When** o Visitante entra com a senha correta e esse nome não é o e-mail de outra conta, **Then** a sessão é aberta.

---

### User Story 3 — Resolver conflito dando prioridade ao e-mail (Priority: P1)

Se o texto digitado for o e-mail de uma conta e também o nome de usuário de outra, o login autentica a conta dona daquele e-mail.

**Why this priority**: sem essa regra, a prioridade ao e-mail não fica testável quando os dois identificadores colidem.

**Independent Test**: preparar ou simular a colisão e tentar o login com o texto compartilhado e a senha de cada conta.

**Acceptance Scenarios**:

1. **Given** a conta A com um e-mail e a conta B com o mesmo texto como nome de usuário, **When** o Visitante entra com esse texto e a senha da conta A, **Then** a sessão aberta é a da conta A.
2. **Given** a mesma colisão, **When** o Visitante entra com esse texto e somente a senha da conta B, **Then** o acesso é recusado.
3. **Given** um texto que parece e-mail mas não é o e-mail de nenhuma conta, e é o nome de usuário de uma conta, **When** o Visitante entra com esse texto e a senha correta dessa conta, **Then** a sessão é aberta.

---

### User Story 4 — Cadastrar-se sem nome de usuário (Priority: P1)

O Visitante cria conta de estudante ou de empresa sem informar nome de usuário. O e-mail continua obrigatório e único. Depois do cadastro, o acesso preferencial continua sendo o e-mail.

**Why this priority**: o pedido exige que os cadastros públicos continuem sem o campo Nome de usuário.

**Independent Test**: abrir os dois cadastros e concluir um cadastro de estudante sem campo de nome de usuário; em seguida entrar com o e-mail dessa conta.

**Acceptance Scenarios**:

1. **Given** o cadastro de estudante ou de empresa, **When** o Visitante percorre os dados de acesso, **Then** não encontra o campo Nome de usuário e encontra o e-mail.
2. **Given** um e-mail ainda não usado e os demais obrigatórios válidos, **When** o Visitante envia o cadastro, **Then** a conta é criada.
3. **Given** um e-mail já usado, **When** o Visitante tenta enviar, **Then** o cadastro é recusado e o e-mail é indicado.
4. **Given** o cadastro de estudante, **When** o Visitante informa um e-mail, **Then** a conferência prévia de disponibilidade verifica o e-mail e não pede nome de usuário.
5. **Given** uma conta recém-criada pelo cadastro público, **When** a pessoa entra, **Then** consegue entrar com o e-mail da conta e a senha definida.
6. **Given** o e-mail de cadastro, de conta criada pelo admin ou de conta ativada, **When** a pessoa lê as instruções de acesso, **Then** o texto ensina a entrar pelo e-mail e não pede o nome de usuário.

---

### User Story 5 — Recuperar a senha pelo e-mail (Priority: P2)

O Visitante pede a redefinição de senha informando o e-mail da conta. O nome de usuário não identifica a recuperação e o pedido com esse nome é recusado.

**Why this priority**: o pedido altera o login; a recuperação já estava alinhada ao e-mail na feature 090 e permanece assim.

**Independent Test**: solicitar recuperação com o e-mail de uma conta existente e conferir o recebimento das instruções; repetir com o nome de usuário da mesma conta e conferir a recusa.

**Acceptance Scenarios**:

1. **Given** a tela de recuperação, **When** o Visitante a observa, **Then** o campo pede o e-mail.
2. **Given** o e-mail de uma conta existente, **When** o Visitante envia o pedido, **Then** as instruções de redefinição seguem para esse e-mail.
3. **Given** o nome de usuário de uma conta existente, **When** o Visitante envia o pedido de recuperação com esse nome, **Then** o pedido é recusado e as instruções não são enviadas por esse identificador.

### Edge Cases

- E-mail com maiúsculas e minúsculas diferentes do gravado: o acesso pelo e-mail é aceito.
- Nome de usuário com maiúsculas e minúsculas diferentes do gravado: o acesso pelo nome de usuário é aceito.
- Conta antiga com nome de usuário diferente do e-mail: entra pelo e-mail ou pelo nome de usuário; o nome interno permanece.
- Conta nova cujo nome de usuário a pessoa nunca viu: entra pelo e-mail.
- Texto que é e-mail de uma conta e nome de usuário de outra: autentica a conta do e-mail.
- Texto que parece e-mail, não pertence a nenhum e-mail cadastrado e é o nome de usuário de uma conta: autentica essa conta se a senha estiver correta.
- Conta ativa sem e-mail válido: ainda pode entrar pelo nome de usuário, se a senha estiver correta.
- Cadastro administrativo de conta: o nome de usuário continua existindo para o sistema; o login aceita esse nome ou o e-mail.
- Visitante anônimo em `/user/register`: continua sendo enviado ao cadastro público de estudante.
- Troca de e-mail no perfil: o próximo login pelo e-mail usa o e-mail novo; o nome de usuário antigo, se ainda existir, continua autenticando essa conta.
- Nome de usuário informado na recuperação de senha: o pedido é recusado; a recuperação segue só pelo e-mail da conta.
- Estudante ou empresa que conheça o nome de usuário: o login com esse nome é aceito; os e-mails de conta continuam ensinando só o e-mail.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: O login MUST autenticar pelo e-mail da conta ou pelo nome de usuário, sempre com a senha correta.
- **FR-002**: Quando o valor digitado for o e-mail de uma conta, o login MUST autenticar essa conta e MUST NOT autenticar outra conta só porque esse texto é o nome de usuário dela.
- **FR-003**: Quando o valor digitado não for o e-mail de nenhuma conta, o login MUST tentar autenticar pelo nome de usuário.
- **FR-004**: O campo de identificação do login MUST informar, no rótulo e no texto de apoio visível, que aceita e-mail ou nome de usuário e MUST citar o e-mail primeiro.
- **FR-005**: A recuperação de senha MUST pedir somente o e-mail da conta e MUST recusar o nome de usuário nesse pedido.
- **FR-006**: O redirecionamento pós-login por papel e o destino interno já existentes MUST permanecer.
- **FR-007**: Os cadastros públicos de estudante e de empresa MUST continuar sem pedir e sem exigir nome de usuário.
- **FR-008**: O e-mail MUST continuar obrigatório, válido e único nesses cadastros.
- **FR-009**: A conferência prévia de disponibilidade do cadastro de estudante MUST continuar verificando o e-mail e MUST NOT voltar a pedir nome de usuário.
- **FR-010**: Contas novas dos cadastros públicos MUST receber um nome de usuário interno gerado pelo sistema, sem exibi-lo como campo do cadastro.
- **FR-011**: Contas já existentes MUST continuar acessíveis pelo e-mail já gravado e pelo nome de usuário já gravado, sem reescrever esse nome interno.
- **FR-012**: Depois de uma troca válida de e-mail no perfil, o login pelo e-mail MUST usar o e-mail novo.
- **FR-013**: Os limites atuais de tentativas de login e o CAPTCHA MUST permanecer.
- **FR-014**: Visitante anônimo que abrir o registro nativo MUST continuar sendo enviado ao cadastro público de estudante.
- **FR-015**: Textos visíveis de login, inclusive rótulo e texto de apoio do campo de identificação, MUST deixar claro que o e-mail e o nome de usuário servem para entrar, com o e-mail citado primeiro, sem devolver o campo Nome de usuário aos cadastros.
- **FR-016**: E-mails de conta de estudante e de empresa MUST continuar instruindo o acesso pelo e-mail e MUST NOT passar a pedir o nome de usuário.
- **FR-017**: O login pelo nome de usuário MUST valer para qualquer conta que o informe com a senha correta; admin e moderador são o público principal desse identificador.
- **FR-018**: O login pelo nome de usuário MUST aceitar o nome sem distinguir maiúsculas e minúsculas.

### Key Entities

- **Conta**: e-mail de acesso, nome de usuário, senha e papéis.
- **Estudante**: conta com nome completo, que pode estar vazio no cadastro parcial.
- **Empresa**: conta com nome fantasia, que pode estar vazio.
- **Identificador de login**: valor informado na tela de acesso, interpretado primeiro como e-mail e, se não houver conta com esse e-mail, como nome de usuário.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Em 100% dos logins conferidos com e-mail e senha válidos, a sessão é aberta.
- **SC-002**: Em 100% dos logins conferidos com nome de usuário válido, senha correta e sem colisão com o e-mail de outra conta, a sessão é aberta.
- **SC-003**: Em 100% das colisões conferidas entre o e-mail de uma conta e o nome de usuário de outra, o login com esse texto e a senha da conta do e-mail abre a sessão da conta do e-mail.
- **SC-004**: Em 100% das aberturas conferidas dos cadastros públicos de estudante e de empresa, o campo Nome de usuário não aparece.
- **SC-005**: Em 100% dos cadastros conferidos com e-mail repetido, a conta não é criada.
- **SC-006**: O destino pós-login por papel permanece o mesmo da feature 077.
- **SC-007**: Em 100% das aberturas conferidas da recuperação de senha, o campo pede o e-mail.
- **SC-008**: Em 100% dos pedidos conferidos de recuperação com o nome de usuário de uma conta existente, o pedido é recusado e as instruções não seguem por esse identificador.
- **SC-009**: Em 100% dos e-mails de conta conferidos de cadastro, criação pelo admin ou ativação, as instruções de acesso citam o e-mail e não pedem o nome de usuário.
- **SC-010**: Em 100% das aberturas conferidas da tela de login, o campo de identificação informa que aceita e-mail ou nome de usuário e cita o e-mail primeiro.
- **SC-011**: Em 100% dos logins conferidos com o nome de usuário em capitalização diferente da gravada, senha correta e sem colisão com o e-mail de outra conta, a sessão é aberta.

## Assumptions

- O e-mail já é único por conta na plataforma.
- O nome de usuário já é único por conta e continua existindo internamente.
- A senha continua sendo definida depois do cadastro, pelo e-mail, como nas features 088 e 089.
- Moderador e administrador entram pelo mesmo formulário de login, com e-mail ou nome de usuário; eles são o público principal do nome de usuário.
- Qualquer conta que conheça o nome de usuário pode entrar com ele, inclusive estudante e empresa.
- Contas novas dos cadastros públicos podem não conhecer o nome de usuário gerado; o e-mail permanece o identificador que elas recebem e usam.
- Os e-mails de conta continuam instruindo o acesso só pelo e-mail.
- A recuperação de senha permanece somente pelo e-mail da conta; o nome de usuário não serve para pedir a redefinição.
- A troca de e-mail no perfil, o aviso de que o e-mail é o de acesso e a reserva visível pelo e-mail, definidos na feature 090, permanecem.
- Contas de teste com e-mail em domínio local continuam podendo ser usadas nesse ambiente pelo e-mail.
- Os cadastros públicos já estão sem o campo Nome de usuário depois da feature 090; esta feature preserva esse comportamento.
