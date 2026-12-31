# Contrato de UI — login por e-mail ou nome de usuário

Card e layout da 035 permanecem. Mudam o identificador aceito e os textos do campo.

## `/user/login`

- Campo de identificação (`name="name"`) com rótulo **E-mail ou nome de usuário**.
- Texto de apoio visível abaixo do campo, citando o e-mail primeiro e informando que o nome de usuário também entra.
- Placeholder no mesmo sentido, com o e-mail citado primeiro.
- `#maxlength` 254, para caber o e-mail da conta.
- Senha, botão, CAPTCHA e link “Esqueceu a senha?” inalterados.
- Sem menção de que o nome de usuário foi desativado.

## `/user/password`

- Campo pede **E-mail**.
- Texto de apoio continua dizendo que as instruções seguem para o e-mail da conta.
- Placeholder pede o e-mail.
- O nome de usuário não aparece como identificador aceito.

## Cadastros públicos

- `/cadastro/candidato` e `/cadastro/empresa`: seção de acesso sem Nome de usuário; e-mail permanece.
- Conferência prévia do cadastro de estudante continua só no e-mail.

## Perfis e admin

- Perfis de estudante e de empresa: e-mail com o aviso de que é o acesso; nome de usuário continua fora desses formulários.
- Criação administrativa: nome interno pode permanecer oculto; se visível na edição, a ajuda diz que o acesso pode ser pelo e-mail ou por esse nome.
- Topo, fichas e reserva de nome: nome da pessoa ou da empresa; se vazio, e-mail.

## E-mails de conta

Cadastro, criação pelo admin e ativação continuam ensinando `e-mail: [user:mail]` e não pedem o nome de usuário.

## Viewports

Desktop (~1280px) e celular (~360px): o rótulo e o texto de apoio cabem no card, sem cortar o e-mail citado primeiro.
