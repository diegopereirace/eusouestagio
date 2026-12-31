<?php

/**
 * @file
 * Verificação somente leitura da feature 088 (cadastro e perfil do estudante).
 *
 * Uso: drush php:script modules/custom/custom_configs/scripts/verify_088_cadastro_perfil_estudante.php
 */

use Drupal\Core\Form\FormState;
use Drupal\custom_configs_users\CandidatoLinhaParagraph;
use Drupal\custom_configs_users\Form\CandidatoRegistrationForm;
use Drupal\custom_configs_users\PrevisaoFormaturaAnos;
use Drupal\custom_panel\Form\CandidatoEditForm;
use Drupal\paragraphs\Entity\Paragraph;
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

$legacy_instituicao = [
  'inst_nome_' => 'Faculdade',
  'inst_endereco_' => 'Rua A',
  'inst_numero_' => '',
  'inst_cep_' => '',
  'inst_bairro_' => 'Centro',
  'inst_cidade_' => 'Fortaleza',
  'inst_estado_' => '',
];
$check(
  CandidatoLinhaParagraph::camposFaltando($legacy_instituicao, CandidatoLinhaParagraph::INSTITUICAO, CandidatoLinhaParagraph::INSTITUICAO) !== [],
  'helper e edição tratam instituição sem número, CEP e estado como linha incompleta'
);
$check(
  CandidatoLinhaParagraph::camposFaltando(['curso_tipo_' => 'Idioma'], CandidatoLinhaParagraph::CURSO, CandidatoLinhaParagraph::CURSO) !== [],
  'curso só com tipo é linha incompleta'
);
$experiencia_atual = [
  'exp_nome_empresa_' => 'Empresa',
  'exp_cargo_' => 'Estagiário',
  'exp_data_inicio_' => '2024-01-01',
  'exp_data_termino_' => '',
  'exp_regime_' => 'estagio',
  'exp_atividades_' => 'Apoio',
];
$check(
  CandidatoLinhaParagraph::camposFaltando($experiencia_atual, CandidatoLinhaParagraph::EXPERIENCIA, CandidatoLinhaParagraph::EXPERIENCIA_PARA_COMPLETAR) === [],
  'experiência atual sem data de término é completa'
);
$check(
  CandidatoLinhaParagraph::camposFaltando(['exp_data_inicio_' => '2024-01-01'], CandidatoLinhaParagraph::EXPERIENCIA, CandidatoLinhaParagraph::EXPERIENCIA_PARA_COMPLETAR) !== [],
  'experiência só com data é linha incompleta'
);

$tem_erro = static function (array $errors, string $prefix): bool {
  foreach (array_keys($errors) as $name) {
    if (str_starts_with((string) $name, $prefix)) {
      return TRUE;
    }
  }
  return FALSE;
};

$cadastro = \Drupal::classResolver()->getInstanceFromDefinition(CandidatoRegistrationForm::class);
$validar_cadastro = static function (array $extra) use ($cadastro): array {
  $suffix = bin2hex(random_bytes(4));
  $form_state = new FormState();
  $form_state->setValues($extra + [
    'name' => 'verify088' . $suffix,
    'mail' => 'verify088-' . $suffix . '@example.invalid',
    'field_termo' => 1,
  ]);
  $form_state->set('num_instituicoes', 1);
  $form_state->set('num_cursos', 1);
  $form_state->set('num_experiencias', 1);
  $form = [];
  $cadastro->validateForm($form, $form_state);
  return $form_state->getErrors();
};

$vazios = $validar_cadastro([]);
$check($tem_erro($vazios, 'inst_nome_0'), 'cadastro recusa primeira instituição em branco');
$check(!$tem_erro($vazios, 'curso_') && !$tem_erro($vazios, 'exp_'), 'cadastro aceita curso e experiência em branco');

$inst_so_nome = $validar_cadastro(['inst_nome_0' => 'Faculdade']);
$check(!$tem_erro($inst_so_nome, 'inst_'), 'cadastro aceita instituição só com o nome');

$curso_metade = $validar_cadastro(['curso_tipo_0' => 'Idioma']);
$check($tem_erro($curso_metade, 'curso_'), 'cadastro recusa curso preenchido pela metade');

$exp_metade = $validar_cadastro(['exp_data_inicio_0' => '2024-01-01']);
$check($tem_erro($exp_metade, 'exp_'), 'cadastro recusa experiência preenchida pela metade');

$uids = \Drupal::entityTypeManager()->getStorage('user')->getQuery()
  ->accessCheck(FALSE)
  ->condition('status', 1)
  ->condition('roles', 'candidato')
  ->execute();

$alvo = NULL;
$alvo_incompleto = FALSE;
foreach ($uids as $uid) {
  $user = User::load($uid);
  if (!$user || !$user->hasField('field_instituicao_ensino') || $user->get('field_instituicao_ensino')->isEmpty()) {
    continue;
  }
  $paragraph = $user->get('field_instituicao_ensino')->entity;
  if (!$paragraph instanceof Paragraph) {
    continue;
  }
  $incompleto = FALSE;
  foreach (['field_numero', 'field_cep', 'field_estado'] as $field_name) {
    if (!$paragraph->hasField($field_name) || $paragraph->get($field_name)->isEmpty()) {
      $incompleto = TRUE;
      break;
    }
  }
  if ($alvo === NULL) {
    $alvo = $user;
  }
  if ($incompleto) {
    $alvo = $user;
    $alvo_incompleto = TRUE;
    break;
  }
}

$check($alvo instanceof User, 'há estudante para validar a edição');

if ($alvo instanceof User) {
  $switcher = \Drupal::service('account_switcher');
  $switcher->switchTo($alvo);
  try {
    $valor_paragrafo = static function (?Paragraph $paragraph, string $field_name): string {
      if (!$paragraph || !$paragraph->hasField($field_name) || $paragraph->get($field_name)->isEmpty()) {
        return '';
      }
      return (string) $paragraph->get($field_name)->value;
    };

    $carregar = static function (User $user, string $field_name): array {
      $items = [];
      if (!$user->hasField($field_name) || $user->get($field_name)->isEmpty()) {
        return $items;
      }
      foreach ($user->get($field_name) as $item) {
        if ($item->entity instanceof Paragraph) {
          $items[] = $item->entity;
        }
      }
      return $items;
    };

    $build_state = new FormState();
    $built = \Drupal::formBuilder()->buildForm(CandidatoEditForm::class, $build_state);

    $edit_form = \Drupal::classResolver()->getInstanceFromDefinition(CandidatoEditForm::class);
    $validar_edicao = static function (array $extra) use ($edit_form, $built, $build_state, $alvo, $carregar, $valor_paragrafo): array {
      $form_state = new FormState();
      $form_state->setValue('mail', $alvo->getEmail());
      foreach (['num_instituicoes', 'num_cursos', 'num_experiencias', 'existing_inst_ids', 'existing_cursos_ids', 'existing_exp_ids'] as $key) {
        $form_state->set($key, $build_state->get($key));
      }

      $instituicoes = $carregar($alvo, 'field_instituicao_ensino');
      $num_inst = (int) ($build_state->get('num_instituicoes') ?? 1);
      for ($i = 0; $i < $num_inst; $i++) {
        $paragraph = $instituicoes[$i] ?? NULL;
        $form_state->setValue('inst_nome_' . $i, $valor_paragrafo($paragraph, 'field_nome_instituicao'));
        $form_state->setValue('inst_endereco_' . $i, $valor_paragrafo($paragraph, 'field_endereco'));
        $form_state->setValue('inst_numero_' . $i, $valor_paragrafo($paragraph, 'field_numero'));
        $form_state->setValue('inst_cep_' . $i, $valor_paragrafo($paragraph, 'field_cep'));
        $form_state->setValue('inst_bairro_' . $i, $valor_paragrafo($paragraph, 'field_bairro'));
        $form_state->setValue('inst_cidade_' . $i, $valor_paragrafo($paragraph, 'field_cidade'));
        $form_state->setValue('inst_estado_' . $i, $valor_paragrafo($paragraph, 'field_estado'));
      }

      $cursos = $carregar($alvo, 'field_cursos_extracurriculares');
      $num_cursos = (int) ($build_state->get('num_cursos') ?? 1);
      for ($i = 0; $i < $num_cursos; $i++) {
        $paragraph = $cursos[$i] ?? NULL;
        $form_state->setValue('curso_tipo_' . $i, $valor_paragrafo($paragraph, 'field_tipo_habilidade'));
        $form_state->setValue('curso_habilidade_' . $i, $valor_paragrafo($paragraph, 'field_habilidade'));
        $form_state->setValue('curso_nivel_' . $i, $valor_paragrafo($paragraph, 'field_nivel'));
        $form_state->setValue('curso_carga_' . $i, $valor_paragrafo($paragraph, 'field_carga_horaria'));
      }

      $experiencias = $carregar($alvo, 'field_experiencias_profissionais');
      $num_exp = (int) ($build_state->get('num_experiencias') ?? 1);
      for ($i = 0; $i < $num_exp; $i++) {
        $paragraph = $experiencias[$i] ?? NULL;
        $form_state->setValue('exp_nome_empresa_' . $i, $valor_paragrafo($paragraph, 'field_nome_empresa'));
        $form_state->setValue('exp_cargo_' . $i, $valor_paragrafo($paragraph, 'field_cargo'));
        $form_state->setValue('exp_data_inicio_' . $i, $valor_paragrafo($paragraph, 'field_data_inicio'));
        $form_state->setValue('exp_data_termino_' . $i, $valor_paragrafo($paragraph, 'field_data_termino'));
        $form_state->setValue('exp_regime_' . $i, $valor_paragrafo($paragraph, 'field_regime_contrato'));
        $form_state->setValue('exp_atividades_' . $i, $valor_paragrafo($paragraph, 'field_atividades'));
      }

      foreach ($extra as $name => $value) {
        if (str_starts_with($name, '#')) {
          $form_state->set(substr($name, 1), $value);
        }
        else {
          $form_state->setValue($name, $value);
        }
      }

      $form = $built;
      $edit_form->validateForm($form, $form_state);
      return $form_state->getErrors();
    };

    $erros_atuais = $validar_edicao([]);
    $check(!$tem_erro($erros_atuais, 'inst_'), 'edição aceita a instituição já gravada do estudante');
    $check(!$tem_erro($erros_atuais, 'curso_'), 'edição aceita o curso já gravado do estudante');
    $check(!$tem_erro($erros_atuais, 'exp_'), 'edição aceita a experiência já gravada do estudante');
    if ($alvo_incompleto) {
      $check(!$tem_erro($erros_atuais, 'inst_numero_') && !$tem_erro($erros_atuais, 'inst_cep_') && !$tem_erro($erros_atuais, 'inst_estado_'), 'edição salva instituição antiga sem número, CEP ou estado');
    }

    $num_cursos = (int) ($build_state->get('num_cursos') ?? 1);
    $curso_novo = $validar_edicao([
      '#num_cursos' => $num_cursos + 1,
      'curso_tipo_' . $num_cursos => 'Idioma',
    ]);
    $check($tem_erro($curso_novo, 'curso_'), 'edição recusa curso novo preenchido pela metade');
  }
  finally {
    $switcher->switchBack();
  }
}

echo $failures ? "$failures falha(s).\n" : "OK.\n";
if ($failures) {
  throw new \RuntimeException('Verificação do cadastro e perfil do estudante falhou.');
}
