<?php

/**
 * @file
 * Overrides só no Docker local (DRUPAL_DOCKER_LOCAL=1).
 *
 * Variáveis no .env / docker-compose (não commitar segredos de produção):
 * - EUSOU_LOCAL_MAIL_REROUTE: redireciona todo e-mail de saída (ex.: dieps1.0@gmail.com)
 * - EUSOU_LOCAL_ALERT_EMAIL: só alertas operacionais (alert_recipients); se reroute
 *   estiver definido, ele tem precedência para alert_recipients também.
 */

if (getenv('DRUPAL_DOCKER_LOCAL') !== '1') {
  return;
}

$settings['trusted_host_patterns'] = [
  '^localhost$',
  '^127\.0\.0\.1$',
  '^.*\.localhost$',
];

$reroute = getenv('EUSOU_LOCAL_MAIL_REROUTE');
if (!is_string($reroute) || trim($reroute) === '') {
  $reroute = getenv('EUSOU_LOCAL_ALERT_EMAIL');
}
if (is_string($reroute) && trim($reroute) !== '') {
  $email = strtolower(trim($reroute));
  $settings['local_mail_reroute'] = $email;
  $settings['alert_recipients_override'] = [$email];
}