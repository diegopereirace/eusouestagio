# Quickstart: Cadastro, candidaturas, alertas e painel (083)

## Origem (local / Docker)

```powershell
docker compose exec -T drupal vendor/bin/drush updb -y
docker compose exec -T drupal vendor/bin/drush cr
docker compose exec -T drupal vendor/bin/drush cex -y
```

Esperado do hook `11123`: fields de curso/matrícula/RG/cursos extracurriculares; `alert_recipients` = `contato@eusouestagio.com.br`; View page_2 de estudantes desabilitada. Reexecução = no-op.

## Diagnóstico produção (somente leitura)

A partir de `/var/www/html` (`php vendor/bin/drush.php`). Host/chave só em `EUSOU_SSH_*` local.

```bash
php vendor/bin/drush.php ev "echo implode(',', array_map(fn(\$u) => \$u->getEmail(), \Drupal\user\Entity\User::loadMultiple(\Drupal::entityQuery('user')->condition('roles','moderador')->condition('status',1)->accessCheck(FALSE)->execute())));"
php vendor/bin/drush.php ev "foreach (['field_nome_curso','field_duracao_curso','field_numero_matricula','field_cursos_extracurriculares','field_rg'] as \$f) { echo \$f.' '.(Drupal\field\Entity\FieldStorageConfig::loadByName('user', \$f) ? 'yes' : 'no').PHP_EOL; }"
php vendor/bin/drush.php ev "echo \Drupal::entityQuery('node')->condition('type','candidatura')->accessCheck(FALSE)->count()->execute();"
php vendor/bin/drush.php watchdog:show --count=20 --type=custom_notifications
```

HTML público (já conferido em 2026-12-28): `/cadastro/candidato` **tem** as seções Contato e Acadêmico.

## Produção (operador)

```bash
cd /var/www/html
./scripts/deploy-prod.sh --dry-run
./scripts/deploy-prod.sh
```

Conferir no browser (moderador): Estudantes → ficha com seções mesmo vazias; Candidaturas → Ver candidatos → Ver cadastro. Alertas em `contato@eusouestagio.com.br`.
