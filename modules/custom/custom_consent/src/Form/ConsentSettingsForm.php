<?php

declare(strict_types=1);

namespace Drupal\custom_consent\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Administração de textos, categorias, serviços e versão da política.
 *
 * As quatro categorias são fixas em código: a administração edita título,
 * descrição e serviços, nunca cria ou remove categorias.
 */
class ConsentSettingsForm extends ConfigFormBase {

  public const CONFIG = 'custom_consent.settings';

  /**
   * Campos de texto: chave => [rótulo, tipo, obrigatório].
   */
  protected const TEXT_FIELDS = [
    'banner_title' => ['Título do banner', 'textfield', TRUE],
    'banner_body' => ['Texto do banner', 'textarea', TRUE],
    'btn_accept_all' => ['Botão "Aceitar todos"', 'textfield', TRUE],
    'btn_reject' => ['Botão "Rejeitar não essenciais"', 'textfield', TRUE],
    'btn_configure' => ['Botão "Configurar preferências"', 'textfield', TRUE],
    'btn_save' => ['Botão "Salvar preferências"', 'textfield', TRUE],
    'btn_close' => ['Rótulo de fechar', 'textfield', TRUE],
    'modal_title' => ['Título do modal', 'textfield', TRUE],
    'modal_intro' => ['Introdução do modal', 'textarea', TRUE],
    'footer_trigger' => ['Rótulo do gatilho do rodapé', 'textfield', FALSE],
    'reload_notice' => ['Aviso de recarga (serviço já ativo)', 'textarea', TRUE],
    'embed_blocked' => ['Aviso de conteúdo incorporado bloqueado ({category})', 'textfield', TRUE],
    'embed_allow' => ['Botão "Permitir e carregar"', 'textfield', TRUE],
    'embed_preferences' => ['Botão "Preferências" do conteúdo bloqueado', 'textfield', TRUE],
    'link_privacy' => ['Rótulo do link da política de privacidade', 'textfield', TRUE],
    'link_terms' => ['Rótulo do link dos termos de uso', 'textfield', TRUE],
    'always_active' => ['Rótulo "Sempre ativo"', 'textfield', TRUE],
    'no_services' => ['Texto de categoria sem serviços', 'textfield', TRUE],
  ];

  public const CATEGORIES = ['necessary', 'analytics', 'functional', 'marketing'];

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'custom_consent_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return [self::CONFIG];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config(self::CONFIG);

    $form['policy'] = [
      '#type' => 'details',
      '#title' => $this->t('Política e retenção'),
      '#open' => TRUE,
    ];
    $form['policy']['policy_version'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Versão da política de cookies'),
      '#description' => $this->t('Formato 1.0 ou 1.0.1. Qualquer mudança reexibe o banner para todos os visitantes.'),
      '#default_value' => $config->get('policy_version'),
      '#required' => TRUE,
      '#size' => 12,
    ];
    $form['policy']['cookie_ttl_days'] = [
      '#type' => 'number',
      '#title' => $this->t('Validade do cookie de preferência (dias)'),
      '#default_value' => $config->get('cookie_ttl_days'),
      '#min' => 1,
      '#max' => 395,
      '#required' => TRUE,
    ];
    $form['policy']['log_retention_months'] = [
      '#type' => 'number',
      '#title' => $this->t('Retenção dos comprovantes (meses)'),
      '#default_value' => $config->get('log_retention_months'),
      '#min' => 12,
      '#max' => 120,
      '#required' => TRUE,
    ];
    $form['policy']['privacy_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Caminho da política de privacidade'),
      '#default_value' => $config->get('privacy_url'),
      '#required' => TRUE,
    ];
    $form['policy']['terms_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Caminho dos termos de uso'),
      '#default_value' => $config->get('terms_url'),
      '#required' => TRUE,
    ];

    $form['texts'] = [
      '#type' => 'details',
      '#title' => $this->t('Textos do banner e do modal'),
      '#tree' => TRUE,
    ];
    foreach (self::TEXT_FIELDS as $key => [$label, $type, $required]) {
      $form['texts'][$key] = [
        '#type' => $type,
        '#title' => $label,
        '#default_value' => $config->get("texts.$key"),
        '#required' => $required,
      ];
    }

    $form['categories'] = [
      '#type' => 'container',
      '#tree' => TRUE,
    ];
    foreach (self::CATEGORIES as $id) {
      $form['categories'][$id] = [
        '#type' => 'details',
        '#title' => $this->t('Categoria: @id', ['@id' => $id]),
      ];
      $form['categories'][$id]['label'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Título'),
        '#default_value' => $config->get("categories.$id.label"),
        '#required' => TRUE,
      ];
      $form['categories'][$id]['description'] = [
        '#type' => 'textarea',
        '#title' => $this->t('Finalidade'),
        '#default_value' => $config->get("categories.$id.description"),
        '#required' => TRUE,
      ];
      $form['categories'][$id]['services'] = [
        '#type' => 'textarea',
        '#title' => $this->t('Serviços'),
        '#description' => $this->t('Uma linha por serviço: nome|fornecedor|finalidade|retenção|padrão de cookie (opcional; vários separados por vírgula, ex.: SESS*, SSESS*).'),
        '#default_value' => $this->servicesToText($config->get("categories.$id.services") ?? []),
        '#rows' => 5,
      ];
    }

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);

    if (!preg_match('/^\d+\.\d+(\.\d+)?$/', (string) $form_state->getValue('policy_version'))) {
      $form_state->setErrorByName('policy_version', $this->t('A versão deve seguir o formato 1.0 ou 1.0.1.'));
    }
    $ttl = (int) $form_state->getValue('cookie_ttl_days');
    if ($ttl < 1 || $ttl > 395) {
      $form_state->setErrorByName('cookie_ttl_days', $this->t('A validade deve ficar entre 1 e 395 dias.'));
    }
    $retention = (int) $form_state->getValue('log_retention_months');
    if ($retention < 12 || $retention > 120) {
      $form_state->setErrorByName('log_retention_months', $this->t('A retenção deve ficar entre 12 e 120 meses.'));
    }
    foreach (['privacy_url', 'terms_url'] as $field) {
      $value = (string) $form_state->getValue($field);
      if (!str_starts_with($value, '/') || str_starts_with($value, '//')) {
        $form_state->setErrorByName($field, $this->t('Informe um caminho interno iniciado por "/" (ex.: /politica-de-privacidade).'));
      }
    }

    foreach (self::CATEGORIES as $id) {
      $result = $this->parseServices((string) $form_state->getValue(['categories', $id, 'services']));
      if (is_string($result)) {
        $form_state->setErrorByName("categories][$id][services", $result);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $config = $this->config(self::CONFIG);
    $config->set('policy_version', trim((string) $form_state->getValue('policy_version')));
    $config->set('cookie_ttl_days', (int) $form_state->getValue('cookie_ttl_days'));
    $config->set('log_retention_months', (int) $form_state->getValue('log_retention_months'));
    $config->set('privacy_url', trim((string) $form_state->getValue('privacy_url')));
    $config->set('terms_url', trim((string) $form_state->getValue('terms_url')));

    foreach (array_keys(self::TEXT_FIELDS) as $key) {
      $config->set("texts.$key", trim((string) $form_state->getValue(['texts', $key])));
    }
    foreach (self::CATEGORIES as $id) {
      $config->set("categories.$id.label", trim((string) $form_state->getValue(['categories', $id, 'label'])));
      $config->set("categories.$id.description", trim((string) $form_state->getValue(['categories', $id, 'description'])));
      $services = $this->parseServices((string) $form_state->getValue(['categories', $id, 'services']));
      $config->set("categories.$id.services", is_array($services) ? $services : []);
    }
    $config->save();

    parent::submitForm($form, $form_state);
  }

  /**
   * Converte os serviços da config no formato do textarea.
   */
  protected function servicesToText(array $services): string {
    $lines = [];
    foreach ($services as $service) {
      $line = implode('|', [
        $service['name'] ?? '',
        $service['provider'] ?? '',
        $service['purpose'] ?? '',
        $service['retention'] ?? '',
      ]);
      if (!empty($service['cookie_pattern'])) {
        $line .= '|' . $service['cookie_pattern'];
      }
      $lines[] = $line;
    }
    return implode("\n", $lines);
  }

  /**
   * Interpreta o textarea de serviços.
   *
   * @return array|string
   *   Lista de serviços, ou mensagem de erro.
   */
  protected function parseServices(string $text): array|string {
    $services = [];
    foreach (preg_split('/\R/', $text) as $number => $line) {
      $line = trim($line);
      if ($line === '') {
        continue;
      }
      $fields = array_map('trim', explode('|', $line));
      if (count($fields) < 4 || count($fields) > 5 || $fields[0] === '') {
        return (string) $this->t('Linha @n inválida: use nome|fornecedor|finalidade|retenção|padrão (mínimo de 4 campos, máximo de 5).', ['@n' => $number + 1]);
      }
      $services[] = [
        'name' => $fields[0],
        'provider' => $fields[1],
        'purpose' => $fields[2],
        'retention' => $fields[3],
        'cookie_pattern' => $fields[4] ?? '',
      ];
    }
    return $services;
  }

}
