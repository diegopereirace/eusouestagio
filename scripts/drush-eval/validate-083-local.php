<?php

/**
 * @file
 * Checagens automatizadas da feature 083 no Docker local.
 *
 * docker exec eusouestagio-drupal php vendor/drush/drush/drush.php php:script scripts/drush-eval/validate-083-local.php
 */

declare(strict_types=1);

$fail = 0;
$ok = static function (string $label, bool $pass) use (&$fail): void {
  echo ($pass ? '[OK] ' : '[FALHA] ') . $label . PHP_EOL;
  if (!$pass) {
    $fail++;
  }
};

$schema = (int) \Drupal::keyValue('system.schema')->get('custom_configs');
$ok('Schema custom_configs >= 11123', $schema >= 11123);

$alerts = \Drupal\custom_configs\Mail\AlertRecipients::emails();
$ok('AlertRecipients override local (dieps1.0)', in_array('dieps1.0@gmail.com', $alerts, TRUE));

$ok('smtp_on', (bool) \Drupal::config('smtp.settings')->get('smtp_on'));
$ms = \Drupal::config('mailsystem.settings')->get('defaults');
$ok('Mail System SMTPMailSystem', ($ms['sender'] ?? '') === 'SMTPMailSystem');

$fields = ['field_nome_curso', 'field_rg', 'field_numero_matricula'];
foreach ($fields as $field) {
  $ok("Field storage user.$field", (bool) \Drupal\field\Entity\FieldStorageConfig::loadByName('user', $field));
}

$router = \Drupal::service('router.route_provider');
foreach ([
  'custom_panel.moderador_estudantes_listagem',
  'custom_panel.moderador_estudante_ficha',
  'custom_panel.moderador_candidaturas_listagem',
] as $route_name) {
  try {
    $route = $router->getRouteByName($route_name);
    $ok("Rota $route_name", $route->getPath() !== '');
  }
  catch (\Exception $e) {
    $ok("Rota $route_name", FALSE);
  }
}

$candidato_ids = \Drupal::entityQuery('user')
  ->condition('roles', 'candidato')
  ->accessCheck(FALSE)
  ->range(0, 1)
  ->execute();
$candidato_uid = (int) (reset($candidato_ids) ?: 0);
$ok('Existe estudante para ficha', $candidato_uid > 0);

$panel_ids = \Drupal::entityQuery('user')
  ->condition('roles', ['moderador', 'administrator'], 'IN')
  ->accessCheck(FALSE)
  ->range(0, 1)
  ->execute();
$panel_uid = (int) (reset($panel_ids) ?: 0);
$ok('Existe usuário moderador ou admin', $panel_uid > 0);

$cand_count = (int) \Drupal::entityQuery('node')
  ->condition('type', 'candidatura')
  ->accessCheck(FALSE)
  ->count()
  ->execute();
echo "[INFO] candidatura nodes: $cand_count\n";

if ($candidato_uid > 0) {
  $user = \Drupal\user\Entity\User::load($candidato_uid);
  $build = \Drupal\custom_panel\EstudanteCadastro::build($user);
  $ok('EstudanteCadastro resumo.nome', ($build['resumo']['nome'] ?? '') !== '');
  $ok('EstudanteCadastro dados (array)', is_array($build['dados']));
}

echo $fail === 0 ? "\nTodas as checagens passaram.\n" : "\n$fail checagem(ns) falharam.\n";
exit($fail > 0 ? 1 : 0);