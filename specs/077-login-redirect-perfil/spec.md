# Feature Specification: Redirecionamento pós-login para o perfil

**Feature Branch**: `077-login-redirect-perfil`

**Created**: 2026-05-12

**Status**: Draft

**Input**: User description: "Para os usuarios comuns(usuario, empresa), sempre que fizer login é preciso redirecinar para a página inicial do seu perfil"

## Clarifications

### Session 2026-05-12

- Q: Ao logar com destino explícito na URL (`destination`), o sistema deve ir ao perfil ou respeitar o destino? → A: **Respeitar o destino explícito** quando presente e seguro; sem destino, redirecionar para a página inicial do perfil conforme o papel (candidato/empresa).

## Escopo

### Inclui

- Após login bem-sucedido, usuários comuns com papel de candidato (usuário/estudante) devem ir para a página inicial do painel de perfil do estudante.
- Após login bem-sucedido, usuários com papel de empresa devem ir para a página inicial do painel de perfil da empresa.
- Garantir o comportamento em todos os caminhos de autenticação relevantes para esses papéis (formulário de login do site e fluxos equivalentes que finalizam sessão autenticada).

### Fora

- Alterar destino pós-login de moderador ou administrador (mantêm o destino já definido para o painel de moderação / área administrativa).
- Redesign visual da tela de login.
- Mudança de papéis, permissões ou estrutura de campos de perfil.
- Alteração do conteúdo editorial das páginas de perfil.

## User Scenarios & Testing *(mandatory)*

### User Story 1 — Candidato entra e cai no próprio perfil (Priority: P1)

Um candidato (usuário comum / estudante) autentica-se com credenciais válidas e, em seguida, vê a página inicial do seu perfil no painel, sem precisar navegar manualmente até lá.

**Why this priority**: É o fluxo diário do público principal da plataforma; sem isso, o login deixa o usuário “perdido” fora do painel.

**Independent Test**: Fazer login apenas com uma conta de candidato (sem `destination` na URL) e verificar a URL/página final.

**Acceptance Scenarios**:

1. **Given** um visitante não autenticado com conta de candidato, **When** conclui o login com sucesso pela tela de login do site, **Then** é levado à página inicial do perfil do estudante.
2. **Given** o mesmo login bem-sucedido, **When** a página destino carrega, **Then** o conteúdo exibido é o painel de perfil do estudante (não a home pública nem a página genérica de conta).

---

### User Story 2 — Empresa entra e cai no próprio perfil (Priority: P1)

Uma empresa autentica-se e é enviada diretamente à página inicial do perfil empresarial no painel.

**Why this priority**: Espelha o mesmo contrato do candidato para o segundo público comum da plataforma.

**Independent Test**: Fazer login apenas com uma conta de empresa (sem `destination` na URL) e verificar a URL/página final.

**Acceptance Scenarios**:

1. **Given** um visitante não autenticado com conta de empresa, **When** conclui o login com sucesso pela tela de login do site, **Then** é levado à página inicial do perfil da empresa.
2. **Given** o mesmo login bem-sucedido, **When** a página destino carrega, **Then** o conteúdo exibido é o painel de perfil da empresa.

---

### User Story 3 — Login com destino explícito na URL (Priority: P2)

Quando o login é iniciado a partir de um link que já indica para onde voltar (ex.: candidatar-se a uma vaga), o sistema precisa de uma regra clara e previsível.

**Why this priority**: Afeta jornadas de conversão (candidatura / retorno a uma página), mas é secundário ao “login direto” no formulário.

**Independent Test**: Abrir a tela de login com um destino explícito na URL, autenticar como candidato ou empresa e observar o destino final.

**Acceptance Scenarios**:

1. **Given** a tela de login aberta com um destino explícito na URL, **When** um candidato ou empresa autentica com sucesso, **Then** o sistema respeita esse destino (não força o redirecionamento para o perfil).
2. **Given** a tela de login **sem** destino explícito na URL, **When** um candidato ou empresa autentica com sucesso, **Then** o sistema redireciona para a página inicial do perfil correspondente ao papel.

---

### Edge Cases

- Usuário com mais de um papel relevante (ex.: candidato e empresa): o destino deve seguir uma ordem de precedência documentada nas Assumptions.
- Login inválido (senha errada): permanece na tela de login; nenhum redirecionamento de perfil.
- Moderador/administrador: não entram no escopo desta feature; comportamento atual permanece.
- Sessão já autenticada que acessa a tela de login: comportamento nativo do site; esta feature só redefine o destino após autenticação bem-sucedida dos papéis comuns.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Após autenticação bem-sucedida, um usuário com papel de candidato DEVE ser redirecionado para a página inicial do perfil do estudante.
- **FR-002**: Após autenticação bem-sucedida, um usuário com papel de empresa DEVE ser redirecionado para a página inicial do perfil da empresa.
- **FR-003**: O redirecionamento DEVE ocorrer sempre que o login for concluído com sucesso por esses papéis a partir do formulário de login do site (e fluxos equivalentes cobertos no plano).
- **FR-004**: Moderadores e administradores NÃO DEVEM ter o destino pós-login alterado por esta feature.
- **FR-005**: Em caso de falha de autenticação, o sistema NÃO DEVE enviar o visitante para páginas de perfil.
- **FR-006**: Quando a URL de login trouxer um destino explícito **válido** (path interno), o sistema DEVE respeitar esse destino e NÃO forçar o redirecionamento para o perfil do papel. Destination externo/inválido NÃO DEVE gerar erro 400; o sistema DEVE aplicar o redirect de perfil do papel.

### Key Entities

- **Candidato (usuário comum)**: pessoa com papel de estudante/candidato que usa o painel de perfil do estudante.
- **Empresa**: organização com papel empresarial que usa o painel de perfil da empresa.
- **Página inicial do perfil**: destino pós-login do painel correspondente ao papel (estudante ou empresa).

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Em 100% dos logins bem-sucedidos de candidato sem destino explícito na URL, o usuário chega à página inicial do perfil do estudante na mesma navegação.
- **SC-002**: Em 100% dos logins bem-sucedidos de empresa sem destino explícito na URL, o usuário chega à página inicial do perfil da empresa na mesma navegação.
- **SC-003**: Em testes manuais de regressão, moderador/administrador continuam chegando ao destino já esperado para o painel administrativo (sem regressão introduzida por esta feature).
- **SC-004**: Usuários comuns não precisam de clique extra após o login para abrir o próprio perfil (fluxo “login → perfil” em um único passo).

## Assumptions

- “Usuário” / “usuário comum” no pedido refere-se ao papel de **candidato** (estudante) já existente na plataforma; não existe papel separado chamado `usuario`.
- “Página inicial do perfil” do candidato é a home do painel do estudante; da empresa, a home do painel da empresa (as mesmas rotas já usadas pelo painel).
- Se a conta tiver candidato e empresa ao mesmo tempo, a precedência padrão é **empresa** antes de **candidato** (alinhada ao roteador do painel).
- Esta feature não cria novas páginas de perfil; apenas garante o destino pós-login.
- Há lógica parcial de redirecionamento pós-login no produto; o objetivo desta feature é torná-la completa, previsível e alinhada ao pedido de negócio para os papéis comuns.
