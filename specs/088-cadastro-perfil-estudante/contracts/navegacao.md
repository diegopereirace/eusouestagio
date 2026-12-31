# Contrato de navegação e sessão: cadastro parcial

## Navegação autenticada

Estudante com `field_rg`, `field_nome_curso` ou `field_numero_matricula` vazio:

- Abre a home, `/vagas`, o perfil e as demais rotas do painel do candidato.
- Sair de `/painel/estudante/perfil` não devolve a essa rota por causa desses vazios.
- Logout, login, recuperação e definição de senha seguem as rotas atuais.

O subscriber deixa de emitir `LocalRedirectResponse` para o perfil.

## Login

`/user/login` sem `destination` válido: home do perfil do papel, como na feature 077.

`?destination=` interno: respeitado, inclusive para conta parcial.

Conta parcial **não** tem o destination sobrescrito para `/painel/estudante/perfil`.

## Definição de senha

Após `/user/reset/...` de um candidato:

- Com `post_login_destination` interno válido: esse destino.
- Sem destination: destino atual de candidato completo (`custom_configs_users.candidato_perfil`), o mesmo de uma conta com RG/curso/matrícula preenchidos.
- Sem desvio extra para o formulário de edição.

## Cadastro

- Sucesso com `verify_mail`: mensagem atual e redirect `<front>`.
- Sucesso sem `verify_mail`: login e destination interno, senão `/painel/estudante/perfil`.
- Conta mínima (usuário + e-mail + termos) **não** é apagada por falta de RG, curso ou matrícula.

## Aviso por e-mail

Nenhum novo `cadastro_adaptacao` é enviado depois desta feature. Destinatários que já receberam o aviso antigo não recebem outro por causa deste deploy.
