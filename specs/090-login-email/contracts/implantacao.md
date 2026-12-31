# Contrato de implantação — 090

Origem:

1. `composer require drupal/mail_login:^4.2`
2. Habilitar o módulo e gravar login só por e-mail
3. `drush cex`
4. `drush updb` (hooks 11143 e 11144)
5. `drush cr`

Produção: esteira `scripts/deploy-prod.sh`. YAML sozinho não aplica com `config_ignore=*`. Sem SSH pelo agente.

Antes do deploy, conferir contas ativas sem e-mail válido.
