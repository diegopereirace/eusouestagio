<?php

/**
 * @file
 * Desempenho do Drupal no Docker local (Windows).
 *
 * Este arquivo vai no Git junto com o repositório, mas não altera produção.
 * A VPS não define DRUPAL_DOCKER_LOCAL (só o docker-compose local define).
 * Sem essa variável, o include termina aqui e $settings permanece intacto.
 */

if (getenv('DRUPAL_DOCKER_LOCAL') !== '1') {
  return;
}

$settings['php_storage']['default']['directory'] = '/var/cache/drupal-runtime/php';
$settings['skip_permissions_hardening'] = TRUE;
