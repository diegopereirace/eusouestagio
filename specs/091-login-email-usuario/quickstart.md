# Quickstart: Login por e-mail ou nome de usuário

## Preparação

Base `http://localhost:8082`. Ter:

- uma conta existente com e-mail, nome de usuário diferente do e-mail e senha conhecidos;
- um visitante anônimo;
- acesso à caixa do e-mail da conta, se a recuperação for conferida de ponta a ponta.

Confirmar `verify_mail` ligado. A 090 já está aplicada (`mail_login_email_only=1` até o `updb` da 091).

```powershell
docker compose exec -T drupal vendor/bin/drush updb -y
docker compose exec -T drupal vendor/bin/drush cr
docker compose exec -T drupal vendor/bin/drush php:script modules/custom/custom_configs/scripts/verify_091_login_email_usuario.php
```

Esperado: schema `11145`; script com `OK`. Ver [implantacao.md](contracts/implantacao.md), [ui.md](contracts/ui.md) e [validacao.md](contracts/validacao.md).

## A. Textos do login (SC-010)

1. Abrir `/user/login` em 1280px e 360px.
2. Conferir rótulo e texto de apoio: e-mail ou nome de usuário, e-mail primeiro.
3. Confirmar que o card visual não mudou.

## B. Entrar com o e-mail (SC-001, SC-006)

1. Entrar com o e-mail e a senha da conta.
2. Conferir o destino do papel da 077.
3. Sair e repetir com o e-mail em outra capitalização.

## C. Entrar com o nome de usuário (SC-002, SC-011)

1. Entrar com o nome de usuário e a senha da mesma conta.
2. Conferir o mesmo destino do papel.
3. Sair e repetir com o nome em outra capitalização.
4. Senha errada: acesso recusado.

## D. Prioridade do e-mail (SC-003)

1. No roteiro manual, só se existir (ou for preparada em ambiente local) a colisão entre e-mail de A e nome de B.
2. O texto compartilhado + senha de A abre a sessão de A.
3. O mesmo texto + só a senha de B é recusado.
4. Sem colisão no banco, o `verify_091` cobre a escolha em memória.

## E. Cadastro sem nome de usuário (SC-004, SC-005, SC-009)

1. Abrir `/cadastro/candidato` e `/cadastro/empresa`: não há Nome de usuário.
2. E-mail já usado: cadastro recusado.
3. Ler o e-mail de conta: a instrução cita o e-mail, não o nome de usuário.

## F. Recuperação (SC-007, SC-008)

1. Abrir `/user/password`: o campo pede e-mail.
2. Pedir com o e-mail da conta: instruções enviadas.
3. Pedir com o nome de usuário da mesma conta: pedido recusado; instruções não seguem por esse nome.

## G. Regressão da 090

1. Perfil de estudante e de empresa: aviso de que o e-mail é o acesso.
2. Troca válida de e-mail: o próximo login usa o e-mail novo; o nome antigo ainda entra.
3. `/user/register` anônimo continua indo a `/cadastro/candidato`.
4. Rodar também `verify_090_login_email.php` depois do ajuste da asserção dual.

## Produção

A publicação é do operador. Sem passo no admin, porque `config_ignore=*` torna o `cim` no-op e o login dual entra pelo `custom_configs_update_11145()` via `drush updb` da esteira. A conta ativa sem e-mail continua podendo entrar pelo nome de usuário.

```bash
bash scripts/deploy-prod.sh
php vendor/bin/drush.php php:script modules/custom/custom_configs/scripts/verify_091_login_email_usuario.php
```

Ver [implantacao.md](contracts/implantacao.md). O contrato de implantação cita `bash scripts/deploy-prod.sh`, `php vendor/bin/drush.php php:script modules/custom/custom_configs/scripts/verify_091_login_email_usuario.php` e o hook `11145`.

## Resultado da validação local (31/dez/2026)

Ambiente: `http://localhost:8082`, schema `11145`, `user.auth` = `LoginIdentifierAuthDecorator`.

| Roteiro | Resultado |
|---------|-----------|
| A. Textos do login (1280px e 360px) | Rótulo `E-mail ou nome de usuário`, texto de apoio com e-mail primeiro, card intacto. Em 360px o placeholder corta visualmente; rótulo e ajuda quebram com o e-mail primeiro. |
| B. Login por e-mail | E-mail da seed `empresa-seed-01` e o mesmo e-mail em outra capitalização abriram `/painel/empresa/perfil`. |
| C. Login por nome | Nome e nome em outra capitalização abriram o mesmo destino. Senha errada e nome inexistente recusaram com a mensagem genérica; a mensagem da 090 de nome desativado não apareceu. |
| D. Prioridade do e-mail | Colisão local preparada: texto compartilhado + senha da conta do e-mail abriu essa conta; o mesmo texto + só a senha da conta do nome foi recusado. Nome que parece e-mail, sem `mail` coincidente, entrou com outra capitalização. Conta ativa sem e-mail entrou pelo nome de usuário. Contas de teste da colisão foram removidas e a senha temporária da conta sem e-mail foi restaurada. |
| E. Cadastro | `/cadastro/candidato` e `/cadastro/empresa` sem Nome de usuário. E-mail já usado recusado nos dois cadastros. `user.mail` continua com `e-mail: [user:mail]`. |
| F. Recuperação | Tela pede e-mail. Pedido com e-mail (e com outra capitalização) gravou no dblog o envio das instruções. Nome de usuário recusado no campo. E-mail inexistente seguiu a mensagem genérica do core, sem envio. |
| G. Regressão 090 | Perfis de empresa e estudante avisam que o e-mail é o acesso. `/user/register` anônimo foi a `/cadastro/candidato`. Após troca de e-mail de conta de teste, o login usou o e-mail novo, o e-mail antigo foi recusado e o nome antigo ainda entrou. A conta de teste foi removida. `verify_091` e `verify_090` imprimiram `OK`. Reexecução do hook `11145` foi no-op. |

`drush cex` com `config_ignore=*` não reescreve `config/sync`. `config/sync/mail_login.settings.yml` foi gravado a partir do armazenamento ativo (sem inventar YAML à mão e sem `cex --deactivate-config-ignore`).
