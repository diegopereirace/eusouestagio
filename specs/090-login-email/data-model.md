# Data model: Acesso identificado pelo e-mail

| Dado | Campo | Cadastro público | Login | Edição de perfil |
|------|--------|------------------|-------|------------------|
| E-mail | `mail` | Obrigatório, válido, único | Identificador de acesso | Obrigatório, válido, único; vira o novo acesso |
| Nome de usuário | `name` | Não aparece; gerado internamente, único, até 60 | Não autentica | Não editável pelos painéis |
| Senha | `pass` | Definida depois, pelo e-mail | Obrigatória | Alteração de senha inalterada |

Contas existentes: `mail` continua o acesso; `name` permanece o valor já gravado.
