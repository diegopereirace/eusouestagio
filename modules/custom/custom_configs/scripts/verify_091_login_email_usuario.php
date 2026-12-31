<?php

/**
 * @file
 * Verificação somente leitura da feature 091 (login por e-mail ou nome de usuário).
 *
 * Uso: drush php:script modules/custom/custom_configs/scripts/verify_091_login_email_usuario.php
 */

declare(strict_types=1);

use Drupal\Core\Form\FormState;
use Drupal\custom_configs\LoginIdentifierResolver;
use Drupal\custom_configs_users\Form\CandidatoRegistrationForm;
use Drupal\custom_configs_users\Form\EmpresaRegistrationForm;
use Drupal\user\Entity\User;
use Drupal\user\Form\UserLoginForm;
use Drupal\user\Form\UserPasswordForm;

$failures = 0;
$check = function (bool $ok, string $label) use (&$failures): void {
  if (!$ok) {
    $failures++;
    echo "FALHOU: $label\n";
  }
};

$check(\Drupal::moduleHandler()->moduleExists('mail_login'), 'mail_login habilitado');
$check((int) \Drupal::config('mail_login.settings')->get('mail_login_enabled') === 1, 'login por e-mail ligado');
$check((int) \Drupal::config('mail_login.settings')->get('mail_login_email_only') === 0, 'login dual desliga email_only');
$check((int) \Drupal::config('mail_login.settings')->get('mail_login_case_sensitive') === 0, 'identificador sem diferenciar maiúsculas');

$encontrar = static function (array $element, string $key) use (&$encontrar): ?array {
  if (isset($element[$key]) && is_array($element[$key]) && isset($element[$key]['#type'])) {
    return $element[$key];
  }
  foreach ($element as $child_key => $child) {
    if (!is_string($child_key) || $child_key === '' || $child_key[0] === '#' || !is_array($child)) {
      continue;
    }
    $found = $encontrar($child, $key);
    if ($found !== NULL) {
      return $found;
    }
  }
  return NULL;
};

$login = \Drupal::formBuilder()->getForm(UserLoginForm::class);
$login_name = $encontrar($login, 'name') ?? [];
$login_title = (string) ($login_name['#title'] ?? '');
$login_description = (string) ($login_name['#description'] ?? '');
$login_placeholder = (string) ($login_name['#attributes']['placeholder'] ?? '');
$check(str_contains($login_title, 'E-mail ou nome de usuário'), 'login mostra rótulo dual com e-mail primeiro');
$check(str_contains($login_description, 'e-mail') && str_contains($login_description, 'nome de usuário'), 'login mostra texto de apoio com e-mail primeiro');
$check(str_contains(mb_strtolower($login_placeholder), 'e-mail'), 'placeholder do login cita o e-mail');
$check((int) ($login_name['#maxlength'] ?? 0) >= 254, 'login aceita identificador de até 254 caracteres');

$pass = \Drupal::formBuilder()->getForm(UserPasswordForm::class);
$pass_name = $encontrar($pass, 'name') ?? [];
$pass_title = (string) ($pass_name['#title'] ?? '');
$check($pass_title === 'E-mail' || str_contains($pass_title, 'E-mail'), 'recuperação pede e-mail');
$check(!str_contains(mb_strtolower($pass_title), 'nome de usuário'), 'recuperação não oferece nome de usuário');

$candidato = \Drupal::classResolver()->getInstanceFromDefinition(CandidatoRegistrationForm::class);
$candidato_form = $candidato->buildForm([], new FormState());
$check($encontrar($candidato_form, 'name') === NULL, 'cadastro de estudante sem nome de usuário');

$empresa = \Drupal::classResolver()->getInstanceFromDefinition(EmpresaRegistrationForm::class);
$empresa_form = $empresa->buildForm([], new FormState());
$check($encontrar($empresa_form, 'name') === NULL, 'cadastro de empresa sem nome de usuário');

foreach (['register_no_approval_required', 'register_admin_created', 'status_activated'] as $mail_key) {
  $body = (string) \Drupal::config('user.mail')->get($mail_key . '.body');
  $check(!str_contains($body, 'usuário: [user:name]'), $mail_key . ' não instrui login por nome de usuário');
}

$resolver = \Drupal::service('custom_configs.login_identifier_resolver');
$check($resolver instanceof LoginIdentifierResolver, 'resolvedor de identificador disponível');
if ($resolver instanceof LoginIdentifierResolver) {
  $mail_account = User::create([
    'name' => 'conta-email-091',
    'mail' => 'colisao-091@example.invalid',
  ]);
  $name_account = User::create([
    'name' => 'colisao-091@example.invalid',
    'mail' => 'outra-091@example.invalid',
  ]);
  $chosen = $resolver->preferEmailAccount($mail_account, $name_account);
  $check($chosen === $mail_account, 'colisão escolhe a conta do e-mail');
}

if ($failures === 0) {
  echo "OK: feature 091\n";
}
else {
  echo "Falhas: $failures\n";
}
