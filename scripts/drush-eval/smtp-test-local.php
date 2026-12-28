<?php

/**
 * @file
 * Envio de teste SMTP no Docker local. Uso:
 * docker exec eusouestagio-drupal php vendor/drush/drush/drush.php php:script scripts/drush-eval/smtp-test-local.php
 */

declare(strict_types=1);

$to = getenv('EUSOU_LOCAL_MAIL_REROUTE');
if (!is_string($to) || trim($to) === '') {
  $to = getenv('EUSOU_LOCAL_ALERT_EMAIL');
}
if (!is_string($to) || trim($to) === '') {
  $to = 'dieps1.0@gmail.com';
}
$to = trim($to);

$params = [
  'subject' => 'Teste SMTP dev Eu Sou Estágio',
  'body' => ['Se você recebeu este e-mail, o SMTP local está alinhado à produção.'],
];

$ok = \Drupal::service('plugin.manager.mail')->mail('smtp', 'smtp-test', $to, 'pt-br', $params);
echo $ok ? "SMTP test: sent to {$to}\n" : "SMTP test: failed\n";