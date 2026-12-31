# Contrato de validação — login por e-mail ou nome de usuário

## Login (`/user/login`)

| Entrada | Resultado |
|---------|-----------|
| E-mail da conta + senha correta | Sessão aberta; destino do papel igual ao da 077 |
| Mesmo e-mail com outra capitalização + senha correta | Sessão aberta |
| Nome de usuário da conta + senha correta, sem colidir com e-mail de outra conta | Sessão aberta |
| Mesmo nome com outra capitalização + senha correta, sem colisão | Sessão aberta |
| Identificador correto + senha errada | Acesso recusado |
| Identificador inexistente | Acesso recusado |
| Texto que é e-mail da conta A e nome da conta B + senha de A | Sessão da conta A |
| Mesma colisão + somente a senha de B | Acesso recusado |
| Texto que parece e-mail, não é `mail` de ninguém e é `name` de uma conta + senha correta | Sessão aberta |
| Conta ativa sem e-mail válido + nome e senha corretos | Sessão aberta |

O campo aceita até 254 caracteres. CAPTCHA e flood atuais permanecem. A mensagem de nome de usuário desativado da 090 deixa de aparecer.

## Recuperação (`/user/password`)

| Entrada | Resultado |
|---------|-----------|
| E-mail de conta ativa | Pedido aceito; instruções seguem para esse e-mail |
| E-mail com outra capitalização | Mesmo efeito do e-mail gravado |
| Nome de usuário de conta existente | Pedido recusado no campo; instruções não seguem por esse nome |
| Texto que não é e-mail válido | Pedido recusado no campo |
| E-mail inexistente | Sem envio; permanece a mensagem genérica atual de privacidade do core |

A recuperação não autentica e não abre sessão.

## Cadastro e disponibilidade

| Superfície | Regra |
|------------|--------|
| Cadastro estudante/empresa | E-mail válido e único. Sem campo nem validação de nome de usuário |
| Disponibilidade do cadastro de estudante | Só e-mail |
| Nome interno | Gerado se ausente; único; até 60 caracteres |

## Perfil

E-mail válido e único, exceto o da própria conta. Depois de salvar um e-mail novo, o login por e-mail usa o novo. O nome de usuário antigo, se conhecido, continua autenticando a mesma conta.
