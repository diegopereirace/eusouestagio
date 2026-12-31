# Data model: Login por e-mail ou nome de usuário

Nenhum field storage, field instance, tipo de conteúdo, View, permissão nova ou display é criado. `users_field_data.name` e `users_field_data.mail` permanecem. A 091 muda a interpretação do identificador no login e na recuperação.

## Conta (`user`)

| Dado | Campo | Cadastro público | Login | Recuperação | Edição de perfil |
|------|--------|------------------|-------|-------------|------------------|
| E-mail | `mail` | Obrigatório, válido, único | Identificador preferencial; sem distinguir maiúsculas | Único identificador aceito | Obrigatório, válido, único; vira o novo acesso por e-mail |
| Nome de usuário | `name` | Não aparece; gerado internamente, único, até 60 | Autentica quando o valor não for o e-mail de nenhuma conta; sem distinguir maiúsculas | Recusado | Não editável nos painéis de estudante e empresa |
| Senha | `pass` | Definida depois, pelo e-mail | Obrigatória | Link enviado ao e-mail da conta | Alteração de senha inalterada |
| Papéis | `roles` | `candidato` ou `empresa` | Destino pós-login da 077 | Sem mudança | Sem mudança |

## Resolução do identificador de login

1. Normalizar o valor digitado (`trim`).
2. Procurar conta cujo `mail` coincida, sem distinguir maiúsculas. Se houver exatamente uma, essa conta é a escolhida.
3. Se nenhum `mail` coincidir, procurar conta cujo `name` coincida, sem distinguir maiúsculas.
4. Autenticar somente essa conta com a senha informada.
5. Se o e-mail de A for o mesmo texto que o `name` de B, o passo 2 escolhe A.

Texto que parece e-mail, não pertence a nenhum `mail` e coincide com um `name`: o passo 3 autentica essa conta.

Conta ativa sem e-mail válido: o passo 3 ainda pode autenticá-la pelo nome.

## Contas novas e existentes

| Origem | `name` | `mail` |
|--------|--------|--------|
| Cadastro público de estudante ou empresa | Gerado por `AccountIdentity::internalNameFromMail()` | Informado no cadastro |
| Admin, campo nome oculto na criação | Gerado se vier vazio | Informado |
| Conta já existente | Permanece o valor gravado | Permanece; se a pessoa trocar no perfil, o login por e-mail usa o novo |

## Configuração

| Objeto | Depois da 091 |
|--------|----------------|
| `mail_login.settings` `mail_login_enabled` | `1` |
| `mail_login.settings` `mail_login_email_only` | `0` |
| `mail_login.settings` `mail_login_case_sensitive` | `0` |
| Rótulos de login | E-mail ou nome de usuário, e-mail primeiro |
| Rótulos de recuperação | E-mail |
| `user.mail` (cadastro, admin, ativação) | Instrução de acesso pelo e-mail |
| Role `moderador` | Sem `change own username` |

## Validação versus armazenamento

O banco continua aceitando `name` e `mail` como hoje. A unicidade de cada um permanece. A regra nova é só de leitura na autenticação e na recuperação.

## Fora deste modelo

Redesign do card. Redirecionamento por papel. CAPTCHA e flood. Revalidação de perfil. Reescrita de `name`.
