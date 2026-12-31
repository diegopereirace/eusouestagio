# Contrato de implantação: cadastro e perfil do estudante

## O que o deploy altera

- Código dos forms, validação PHP/JS, helper da lista de anos, login, definição de senha, subscriber e mailer.
- State da fila de aviso, via hook.
- `PRD.md` (texto). Sem `config/sync` novo.

## `custom_configs_update_11142`

Idempotente.

| Situação | Ação |
|----------|------|
| State `custom_configs_users.cadastro_adaptacao_pendente` presente | Apaga a chave |
| State já ausente | No-op |
| Contas com ou sem `cadastro_adaptacao_aviso` | Não envia e-mail; não altera `user.data` |
| Valores de perfil já gravados | Não lê nem reescreve |

Não altera field config, inclusive `field_rg.required`.

## Origem (local)

```text
docker compose exec -T drupal vendor/bin/drush updb -y
docker compose exec -T drupal vendor/bin/drush cr
docker compose exec -T drupal vendor/bin/drush php:script modules/custom/custom_configs/scripts/verify_088_cadastro_perfil_estudante.php
```

`drush cex` só se a implementação descobrir mudança estrutural de config — o desenho atual não prevê.

## Destino (produção)

O operador, em `/var/www/html` (o agente não usa SSH):

```bash
bash scripts/deploy-prod.sh
php vendor/bin/drush.php php:script modules/custom/custom_configs/scripts/verify_088_cadastro_perfil_estudante.php
```

`config_ignore=*` torna o `cim` no-op sobre a config ativa; o comportamento novo entra pelo código e pelo `11142`. Sem passo no admin.

## `verify_088_cadastro_perfil_estudante.php` (somente leitura)

Falha se:

- o helper/lista de anos incluir ano anterior ao corrente ou não for até corrente + 15;
- os forms de cadastro/edição ainda montarem os seis campos retirados;
- o subscriber de cadastro incompleto ainda redirecionar;
- a fila de adaptação ainda estiver marcada para envio **depois** do `11142`;
- o hook `11142` não estiver aplicado;
- o cadastro aceitar instituição, curso ou experiência preenchidos pela metade, ou recusar esses blocos em branco;
- a edição recusar instituição já gravada sem número, CEP ou estado, ou aceitar curso novo pela metade.

Não cria usuário e não grava perfil. A validação da edição só chama `validateForm`.
