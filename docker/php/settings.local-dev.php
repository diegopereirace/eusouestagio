<?php

/**
 * @file
 * Overrides só no Docker local (DRUPAL_DOCKER_LOCAL=1).
 *
 * Variáveis no .env / docker-compose (não commitar segredos de produção):
 * - EUSOU_LOCAL_MAIL_REROUTE: redireciona todo e-mail de saída (ex.: dieps1.0@gmail.com)
 * - EUSOU_LOCAL_ALERT_EMAIL: só alertas operacionais (alert_recipients); se reroute
 *   estiver definido, ele tem precedência para alert_recipients também.
 * - EUSOU_SMTP_PASSWORD: senha KingHost (preferível no .env após import; não commitar).
 * - EUSOU_SMTP_DEBUG=1: aumenta log_level do módulo SMTP no watchdog.
 */

if (getenv('DRUPAL_DOCKER_LOCAL') !== '1') {
  return;
}

$settings['trusted_host_patterns'] = [
  '^localhost$',
  '^127\.0\.0\.1$',
  '^.*\.localhost$',
];

$mail_port = getenv('DRUPAL_HTTP_PORT');
if (!is_string($mail_port) || preg_match('/^\d+$/', $mail_port) !== 1) {
  $mail_port = '8082';
}
$settings['mail_base_url'] = 'http://localhost:' . $mail_port;

$reroute = getenv('EUSOU_LOCAL_MAIL_REROUTE');
if (!is_string($reroute) || trim($reroute) === '') {
  $reroute = getenv('EUSOU_LOCAL_ALERT_EMAIL');
}
if (is_string($reroute) && trim($reroute) !== '') {
  $email = strtolower(trim($reroute));
  $settings['local_mail_reroute'] = $email;
  $settings['alert_recipients_override'] = [$email];
}

// SMTP: mesma receita da produção (KingHost + Mail System → SMTPMailSystem).
// Após import do dump, usuário/senha/remetente vêm do active config; aqui só
// liga o envio e garante host/porta. Senha opcional via EUSOU_SMTP_PASSWORD.
$config['smtp.settings']['smtp_on'] = TRUE;
$config['smtp.settings']['smtp_host'] = 'smtp.kinghost.net';
$config['smtp.settings']['smtp_port'] = '465';
$config['smtp.settings']['smtp_protocol'] = 'ssl';
$config['smtp.settings']['smtp_autotls'] = TRUE;
$config['smtp.settings']['smtp_username'] = 'contato@eusouestagio.com.br';
$config['smtp.settings']['smtp_from'] = 'noreply@eusouestagio.com.br';
$config['smtp.settings']['smtp_fromname'] = 'Eu Sou Estágio';
$config['smtp.settings']['smtp_allowhtml'] = TRUE;
$config['mailsystem.settings']['theme'] = 'default';
$config['mailsystem.settings']['defaults'] = [
  'sender' => 'SMTPMailSystem',
  'formatter' => 'mime_mail',
];

$smtp_pw = getenv('EUSOU_SMTP_PASSWORD');
if (is_string($smtp_pw) && $smtp_pw !== '') {
  $config['smtp.settings']['smtp_password'] = $smtp_pw;
}

if (getenv('EUSOU_SMTP_DEBUG') === '1') {
  $config['smtp.settings']['smtp_debug_level'] = 2;
  $config['smtp.settings']['log_level'] = 6;
}
else {
  $config['smtp.settings']['smtp_debug_level'] = 0;
  $config['smtp.settings']['log_level'] = 4;
}