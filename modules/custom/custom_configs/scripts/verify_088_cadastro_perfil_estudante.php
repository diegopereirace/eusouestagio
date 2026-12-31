<?php

/**
 * @file
 * Verificação somente leitura da feature 088 (cadastro e perfil do estudante).
 *
 * Uso: drush php:script modules/custom/custom_configs/scripts/verify_088_cadastro_perfil_estudante.php
 */

use Drupal\custom_configs_users\PrevisaoFormaturaAnos;

$failures = 0;
$check = function (bool $ok, string $label) use (&$failures): void {
  if (!$ok) {
    $failures++;
    echo "FALHOU: $label\n";
  }
};

$module_path = DRUPAL_ROOT . '/' . \Drupal::service('extension.list.module')->getPath('custom_configs_users');
$panel_path = DRUPAL_ROOT . '/' . \Drupal::service('extension.list.module')->getPath('custom_panel');

$helper = $module_path . '/src/PrevisaoFormaturaAnos.php';
$check(is_readable($helper), 'helper PrevisaoFormaturaAnos.php');

$current = PrevisaoFormaturaAnos::currentYear();
$options = PrevisaoFormaturaAnos::options();
$years = array_map('intval', array_keys($options));
$check($years !== [], 'lista de anos não vazia');
if ($years !== []) {
  $check(min($years) === $current, 'primeiro ano é o corrente');
  $check(max($years) === $current + PrevisaoFormaturaAnos::HORIZON_YEARS, 'último ano é corrente + 15');
  $check(!in_array($current - 1, $years, TRUE), 'ano anterior ausente');
}

$retired = [
  'field_sexo',
  'field_identidade_genero',
  'field_estado_civil',
  'field_quantidade_filhos',
  'field_nacionalidade',
  'field_estado_natal',
];

$registration = (string) file_get_contents($module_path . '/src/Form/CandidatoRegistrationForm.php');
$edit = (string) file_get_contents($panel_path . '/src/Form/CandidatoEditForm.php');
foreach ($retired as $field) {
  $check(!str_contains($registration, $field), "cadastro sem $field");
  $check(!str_contains($edit, $field), "edição sem $field");
}

$subscriber = (string) file_get_contents($module_path . '/src/EventSubscriber/EstudanteCadastroIncompletoSubscriber.php');
$check(!str_contains($subscriber, 'LocalRedirectResponse'), 'subscriber sem redirecionamento');
$check(!str_contains($subscriber, 'setResponse'), 'subscriber sem setResponse');

$schema = (int) \Drupal::keyValue('system.schema')->get('custom_configs');
$check($schema >= 11142, 'hook 11142 aplicado');

$pending = \Drupal::state()->get('custom_configs_users.cadastro_adaptacao_pendente');
$check($pending === NULL || $pending === FALSE || $pending === 0 || $pending === '', 'fila de adaptação não marcada para envio');

$mailer = (string) file_get_contents($module_path . '/src/CadastroAdaptacaoMailer.php');
$check(str_contains($mailer, 'Envio do aviso de adaptação encerrado.'), 'mailer inerte');

echo $failures ? "$failures falha(s).\n" : "OK.\n";
if ($failures) {
  throw new \RuntimeException('Verificação do cadastro e perfil do estudante falhou.');
}
