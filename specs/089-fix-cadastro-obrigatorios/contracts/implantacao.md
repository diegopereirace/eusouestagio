# Contrato de implantação: campos obrigatórios do cadastro de candidato

## O que o deploy altera

- Código de `CandidatoRegistrationForm`, validação PHP e `forms-validation.js`.
- Ajuste pontual das asserções de **cadastro** em `verify_088_cadastro_perfil_estudante.php` (instituição só com o nome).
- Script novo `verify_089_fix_cadastro_obrigatorios.php`.
- `PRD.md` (texto). Sem `config/sync` novo. Sem `hook_update_N`.

## Schema

O último hook aplicado permanece `custom_configs_update_11142`. Não há `11143` nesta feature. Valores de estudantes não são lidos nem reescritos.

## Origem (local)

```text
docker compose exec -T drupal vendor/bin/drush cr
docker compose exec -T drupal vendor/bin/drush php:script modules/custom/custom_configs/scripts/verify_089_fix_cadastro_obrigatorios.php
docker compose exec -T drupal vendor/bin/drush php:script modules/custom/custom_configs/scripts/verify_088_cadastro_perfil_estudante.php
```

`drush cex` só se a implementação descobrir mudança estrutural de config — o desenho atual não prevê. `updb` não é necessário para esta feature; a esteira de produção ainda o executa.

## Destino (produção)

O operador, em `/var/www/html` (o agente não usa SSH):

```bash
bash scripts/deploy-prod.sh
php vendor/bin/drush.php php:script modules/custom/custom_configs/scripts/verify_089_fix_cadastro_obrigatorios.php
```

`config_ignore=*` torna o `cim` no-op sobre a config ativa; o comportamento novo entra pelo código e pelo `drush cr` da esteira. Sem passo no admin.

## `verify_089_fix_cadastro_obrigatorios.php` (somente leitura)

Falha se:

- o cadastro não marcar como obrigatórios nome completo, WhatsApp, nascimento, cidade, bairro, escolaridade, nome da primeira instituição, curso, duração e horário;
- o rótulo visível do contato no cadastro não for WhatsApp;
- com `verify_mail` ligado, o `buildForm` do cadastro ainda montar senha;
- `validateForm` aceitar cadastro sem um dos obrigatórios da tela, com instituição sem nome, ou com WhatsApp incompleto;
- `validateForm` recusar instituição só com o nome, ou recusar período matriculado vazio;
- curso ou experiência em branco impedirem o cadastro, ou linha iniciada incompleta passar;
- a edição de perfil passar a exigir outro campo além do e-mail.

Não cria usuário e não grava perfil. A validação só chama `validateForm` / lê o código dos forms.
