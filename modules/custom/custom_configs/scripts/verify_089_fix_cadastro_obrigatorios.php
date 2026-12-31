<?php

/**
 * @file
 * Verificação somente leitura da feature 089 (obrigatórios do cadastro).
 *
 * Uso: drush php:script modules/custom/custom_configs/scripts/verify_089_fix_cadastro_obrigatorios.php
 */

declare(strict_types=1);

use Drupal\Core\Form\FormState;
use Drupal\custom_configs_users\Form\CandidatoRegistrationForm;
use Drupal\custom_panel\Form\CandidatoEditForm;
use Drupal\user\Entity\User;

$failures = 0;
$check = function (bool $ok, string $label) use (&$failures): void {
  if (!$ok) {
    $failures++;
    echo "FALHOU: $label\n";
  }
};

$module_path = DRUPAL_ROOT . '/' . \Drupal::service('extension.list.module')->getPath('custom_configs_users');
$panel_path = DRUPAL_ROOT . '/' . \Drupal::service('extension.list.module')->getPath('custom_panel');

$registration = (string) file_get_contents($module_path . '/src/Form/CandidatoRegistrationForm.php');
$edit_source = (string) file_get_contents($panel_path . '/src/Form/CandidatoEditForm.php');
$js = (string) file_get_contents($module_path . '/js/forms-validation.js');

$check(str_contains($registration, "#title' => \$this->t('WhatsApp')"), 'cadastro rotula o contato como WhatsApp');
$check(!preg_match("/\\['col_telefone'\\]\\['field_telefone'\\][\\s\\S]{0,180}'#title' => \\\$this->t\\('Telefone'\\)/", $registration), 'cadastro não mantém o rótulo Telefone no contato');
$check(str_contains($edit_source, "#title' => \$this->t('Telefone')"), 'edição permanece com o rótulo Telefone');
$check(str_contains($js, 'Informe um WhatsApp com 11 dígitos.'), 'JS exige WhatsApp com 11 dígitos');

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

$cadastro = \Drupal::classResolver()->getInstanceFromDefinition(CandidatoRegistrationForm::class);
$build_state = new FormState();
$built = $cadastro->buildForm([], $build_state);

$obrigatorios = [
  'name',
  'mail',
  'field_nome_completo',
  'field_telefone',
  'field_data_nascimento',
  'field_cidade',
  'field_bairro',
  'field_escolaridade',
  'inst_nome_0',
  'field_nome_curso',
  'field_duracao_curso',
  'field_horario_curso',
];
foreach ($obrigatorios as $campo) {
  $elemento = $encontrar($built, $campo);
  $check(is_array($elemento) && !empty($elemento['#required']), "cadastro marca $campo como obrigatório");
}

$opcionais = [
  'field_cpf',
  'field_rg',
  'field_orgao_emissor',
  'field_nome_mae',
  'field_cep',
  'field_endereco',
  'field_estado',
  'field_instagram',
  'field_periodo_letivo',
  'field_tipo_curso',
  'inst_endereco_0',
  'inst_cep_0',
  'curso_tipo_0',
  'exp_nome_empresa_0',
  'field_termo',
];
foreach ($opcionais as $campo) {
  $elemento = $encontrar($built, $campo);
  $check(is_array($elemento) && empty($elemento['#required']), "cadastro deixa $campo opcional");
}

$verify_mail = (bool) \Drupal::config('user.settings')->get('verify_mail');
if ($verify_mail) {
  $check($encontrar($built, 'pass') === NULL && $encontrar($built, 'pass_confirm') === NULL, 'cadastro sem senha quando verify_mail está ligado');
  $check(isset($built['section_acesso']['verify_mail_message']), 'cadastro mantém o aviso de senha posterior');
}

$tem_erro = static function (array $errors, string $name): bool {
  return array_key_exists($name, $errors);
};

$valores_minimos = static function (array $extra = []): array {
  $suffix = bin2hex(random_bytes(4));
  return $extra + [
    'name' => 'verify089' . $suffix,
    'mail' => 'verify089-' . $suffix . '@example.invalid',
    'field_termo' => 1,
    'field_nome_completo' => 'Visitante Verificacao',
    'field_telefone' => '(85) 99999-0000',
    'field_data_nascimento' => '2004-05-10',
    'field_cidade' => 'Fortaleza',
    'field_bairro' => 'Centro',
    'field_escolaridade' => 'superior',
    'field_nome_curso' => 'Administracao',
    'field_duracao_curso' => '8',
    'field_horario_curso' => 'noite',
    'inst_nome_0' => 'Faculdade',
    'field_periodo_letivo' => '',
  ];
};

$validar_cadastro = static function (array $values) use ($cadastro): array {
  $form_state = new FormState();
  $form_state->setValues($values);
  $form_state->set('num_instituicoes', 1);
  $form_state->set('num_cursos', 1);
  $form_state->set('num_experiencias', 1);
  $form = [];
  $cadastro->validateForm($form, $form_state);
  return $form_state->getErrors();
};

$minimo = $validar_cadastro($valores_minimos());
$check($minimo === [], 'cadastro aceita os obrigatórios com opcionais vazios');

$sem_nome = $validar_cadastro($valores_minimos(['field_nome_completo' => '   ']));
$check($tem_erro($sem_nome, 'field_nome_completo'), 'cadastro recusa nome completo vazio');

$sem_whatsapp = $validar_cadastro($valores_minimos(['field_telefone' => '(85) 9999']));
$check($tem_erro($sem_whatsapp, 'field_telefone'), 'cadastro recusa WhatsApp incompleto');

$sem_bairro = $validar_cadastro($valores_minimos(['field_bairro' => '']));
$check($tem_erro($sem_bairro, 'field_bairro'), 'cadastro recusa cidade sem bairro');

$sem_instituicao = $validar_cadastro($valores_minimos(['inst_nome_0' => '']));
$check($tem_erro($sem_instituicao, 'inst_nome_0'), 'cadastro recusa primeira instituição sem nome');

$periodo_vazio = $validar_cadastro($valores_minimos(['field_periodo_letivo' => '']));
$check(!$tem_erro($periodo_vazio, 'field_periodo_letivo') && $periodo_vazio === [], 'cadastro aceita período matriculado vazio');

$inst_so_nome = $validar_cadastro($valores_minimos([
  'inst_nome_0' => 'Faculdade',
  'inst_endereco_0' => '',
  'inst_numero_0' => '',
  'inst_cep_0' => '',
  'inst_bairro_0' => '',
  'inst_cidade_0' => '',
  'inst_estado_0' => '',
]));
$check($inst_so_nome === [], 'cadastro aceita instituição só com o nome');

$curso_vazio = $validar_cadastro($valores_minimos());
$check($curso_vazio === [], 'cadastro aceita curso e experiência em branco');

$curso_metade = $validar_cadastro($valores_minimos(['curso_tipo_0' => 'Idioma']));
$check($tem_erro($curso_metade, 'curso_habilidade_0') || $tem_erro($curso_metade, 'curso_tipo_0'), 'cadastro recusa curso iniciado incompleto');

$exp_sem_termino = $validar_cadastro($valores_minimos([
  'exp_nome_empresa_0' => 'Empresa',
  'exp_cargo_0' => 'Estagiario',
  'exp_data_inicio_0' => '2024-01-01',
  'exp_data_termino_0' => '',
  'exp_regime_0' => 'estagio',
  'exp_atividades_0' => 'Apoio',
]));
$check($exp_sem_termino === [], 'cadastro aceita experiência sem data de término');

$uids = \Drupal::entityTypeManager()->getStorage('user')->getQuery()
  ->accessCheck(FALSE)
  ->condition('status', 1)
  ->condition('roles', 'candidato')
  ->range(0, 1)
  ->execute();
$alvo = $uids ? User::load((int) reset($uids)) : NULL;
$check($alvo instanceof User, 'há estudante para validar a edição');

if ($alvo instanceof User) {
  $switcher = \Drupal::service('account_switcher');
  $switcher->switchTo($alvo);
  try {
    $edit_state = new FormState();
    $edit_built = \Drupal::formBuilder()->buildForm(CandidatoEditForm::class, $edit_state);
    $mail = $encontrar($edit_built, 'mail');
    $check(is_array($mail) && !empty($mail['#required']), 'edição mantém e-mail obrigatório');
    foreach (['field_nome_completo', 'field_telefone', 'field_cidade', 'field_bairro', 'field_nome_curso', 'inst_nome_0'] as $campo) {
      $elemento = $encontrar($edit_built, $campo);
      if (is_array($elemento)) {
        $check(empty($elemento['#required']), "edição deixa $campo opcional");
      }
    }
  }
  finally {
    $switcher->switchBack();
  }
}

echo $failures ? "$failures falha(s).\n" : "OK.\n";
if ($failures) {
  throw new \RuntimeException('Verificação dos obrigatórios do cadastro falhou.');
}
