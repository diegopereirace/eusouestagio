<?php

/**
 * @file
 * Verificação somente leitura da feature 090 (login por e-mail).
 *
 * Uso: drush php:script modules/custom/custom_configs/scripts/verify_090_login_email.php
 */

declare(strict_types=1);

use Drupal\Core\Form\FormState;
use Drupal\custom_configs\AccountIdentity;
use Drupal\custom_configs_users\Form\CandidatoRegistrationForm;
use Drupal\custom_configs_users\Form\EmpresaRegistrationForm;

$failures = 0;
$check = function (bool $ok, string $label) use (&$failures): void {
  if (!$ok) {
    $failures++;
    echo "FALHOU: $label\n";
  }
};

$check(\Drupal::moduleHandler()->moduleExists('mail_login'), 'mail_login habilitado');
$check((int) \Drupal::config('mail_login.settings')->get('mail_login_enabled') === 1, 'login por e-mail ligado');
$check((int) \Drupal::config('mail_login.settings')->get('mail_login_email_only') === 0, 'login por e-mail ou nome de usuário');
$check((int) \Drupal::config('mail_login.settings')->get('mail_login_case_sensitive') === 0, 'e-mail sem diferenciar maiúsculas');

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

$candidato = \Drupal::classResolver()->getInstanceFromDefinition(CandidatoRegistrationForm::class);
$candidato_form = $candidato->buildForm([], new FormState());
$check($encontrar($candidato_form, 'name') === NULL, 'cadastro de estudante sem nome de usuário');
$check(is_array($encontrar($candidato_form, 'mail')), 'cadastro de estudante mantém e-mail');

$empresa = \Drupal::classResolver()->getInstanceFromDefinition(EmpresaRegistrationForm::class);
$empresa_form = $empresa->buildForm([], new FormState());
$check($encontrar($empresa_form, 'name') === NULL, 'cadastro de empresa sem nome de usuário');
$check(is_array($encontrar($empresa_form, 'mail')), 'cadastro de empresa mantém e-mail');

$generated = AccountIdentity::internalNameFromMail('Nome.Longo+' . str_repeat('x', 80) . '@example.invalid');
$check($generated !== '' && strlen($generated) <= 60, 'nome interno cabe em 60 caracteres');

$role = \Drupal\user\Entity\Role::load('moderador');
$check($role && !$role->hasPermission('change own username'), 'moderador sem change own username');

$body = (string) \Drupal::config('user.mail')->get('register_no_approval_required.body');
$check(!str_contains($body, 'usuário: [user:name]'), 'e-mail de cadastro não instrui login por nome de usuário');

$people = \Drupal\views\Entity\View::load('user_admin_people');
$people_fields = $people ? ($people->getDisplay('default')['display_options']['fields'] ?? []) : [];
$check(isset($people_fields['mail']) && empty($people_fields['mail']['exclude']), 'listagem de pessoas mostra o e-mail');

foreach (['who_s_online', 'who_s_new'] as $view_id) {
  $view = \Drupal\views\Entity\View::load($view_id);
  $fields = $view ? ($view->getDisplay('default')['display_options']['fields'] ?? []) : [];
  $check(isset($fields['mail']) && empty($fields['mail']['exclude']), $view_id . ' mostra o e-mail');
}

if ($failures === 0) {
  echo "OK: feature 090\n";
}
else {
  echo "Falhas: $failures\n";
}
