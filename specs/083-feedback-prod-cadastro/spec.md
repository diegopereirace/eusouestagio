# Feature Specification: Cadastro, candidaturas, alertas e painel do moderador

**Feature Directory**: `specs/083-feedback-prod-cadastro`  
**Created**: 2026-12-28  
**Status**: Active  
**Input**: Feedback de produção — acadêmico/contato/redes “não aparecem no cadastro”; onde ver o candidato após se candidatar; LinkedIn 6+ vs 1 no site; alertas em dargyla@homail.com devem ir para contato@eusouestagio.com.br; e-mails iguais para cadastro e candidatura. Painel do moderador precisa deixar cadastro vs candidatura óbvios.

## Escopo

### Inclui

- Ficha do estudante no painel (`/painel/moderador/estudantes/{user}`): seções sempre visíveis (vazio = “Não informado”), resumo (nome, e-mail, telefone/WhatsApp, cidade, curso) e vagas às quais se candidatou.
- Persistência dos campos do formulário de cadastro que o PHP já coleta e o sync não tem (`field_nome_curso`, `field_duracao_curso`, `field_numero_matricula`, `field_cursos_extracurriculares`, `field_rg`).
- Listagens do moderador: subtítulos cadastro vs candidatura; colunas telefone/curso; **Ver cadastro**; **Ver candidatos**. Na lista de vagas, coluna **Status** com badges (inclui Em triagem); o título da vaga e o total de candidaturas não repetem o status. Lista de estudantes no mesmo path da sidebar.
- Alertas: destinatário configurável `contato@eusouestagio.com.br`; **Novo cadastro no site** vs **Nova candidatura** (nome da vaga + candidato), disparada no apply canônico; confirmação ao estudante. A confirmação fala em candidatura em triagem (análise e aprovação da candidatura), sem tratar o fluxo como inscrição de conta nem análise de perfil.
- Preservar `?destination=` interno no cadastro de candidato (conversão pós-LinkedIn).
- `hook_update_N` idempotente (produção prod-owned).

### Fora

- Integração LinkedIn / igualar cliques da rede ao número do site.
- Trocar o e-mail público da página Contato.
- Unificar o débito `CandidaturaController` / `field_candidatos_u`.
- Gráficos, filtros novos em Vagas/Empresas, edição do estudante pelo moderador.
- Gravar host/chave SSH no Git.

## User Stories

### US1 — Moderador vê o cadastro completo (P1)

**Given** um estudante cadastrado, **When** o moderador abre a ficha pelo e-mail, pela lista de estudantes ou por **Ver cadastro** na vaga, **Then** vê contato, redes, acadêmico e demais seções no chrome do painel, mesmo se algum campo estiver vazio (“Não informado”).

### US2 — Moderador acha quem se candidatou (P1)

**Given** candidaturas no site, **When** abre Candidaturas → Ver candidatos, **Then** vê nome, e-mail, telefone, curso, status e o cadastro completo. Entende que a lista é candidatura neste site, não clique do LinkedIn.

### US3 — Dois alertas distintos (P1)

**Given** alguém só se cadastra, **When** o alerta chega, **Then** o assunto/H1 é “Novo cadastro no site”. **Given** alguém se candidata a uma vaga, **Then** chega “Nova candidatura” com nome da vaga e do candidato, para `contato@eusouestagio.com.br`.

### US4 — Destinatário operacional (P1)

**Given** a lista de alertas vazia ou apontando para o e-mail do usuário moderador, **When** o `updb` roda, **Then** os alertas de cadastro, candidatura, empresa e vaga saem só para `contato@eusouestagio.com.br`.

### US5 — Painel legível (P1)

**Given** o moderador nas telas Candidaturas, candidatos da vaga, Estudantes ou ficha, **When** lê o H1, **Then** um subtítulo de uma linha diz o que a tela lista.

## Success Criteria

- **SC-001**: Ficha no painel mostra as seções Contato e Acadêmico mesmo vazias.
- **SC-002**: Apply grava `candidatura` e dispara e-mail “Nova candidatura” com vaga + candidato; cadastro sozinho não usa esse texto.
- **SC-003**: Após `updb`, `custom_notifications.settings` `alert_recipients` contém `contato@eusouestagio.com.br` e o mail dos usuários `moderador` deixa de ser o destino.
- **SC-004**: Lista de estudantes mostra nome completo, e-mail, telefone, curso, cidade e **Ver cadastro**.
- **SC-005**: `?destination=` interno no cadastro é honrado no primeiro login após verificação (path interno apenas).
- **SC-006**: Reexecução do hook é no-op seguro.
