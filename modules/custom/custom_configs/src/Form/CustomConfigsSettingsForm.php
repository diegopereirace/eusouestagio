<?php

declare(strict_types=1);

namespace Drupal\custom_configs\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
/**
 * Configurações do site (Eu Sou Estágio).
 */
final class CustomConfigsSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'custom_configs_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['custom_configs.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('custom_configs.settings');

    $form['whatsapp'] = [
      '#type' => 'details',
      '#title' => $this->t('WhatsApp'),
      '#open' => TRUE,
    ];

    $form['whatsapp']['whatsapp_number'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Número para conversas'),
      '#default_value' => $config->get('whatsapp_number'),
      '#description' => $this->t('Usado em todos os links wa.me do site. Em campos Link gerenciáveis, use a URL <code>/go/whatsapp</code> (caminho interno) — o título do link vira o texto do botão; o número real é sempre este. Ex. de número: (61) 99999-9999.'),
      '#maxlength' => 32,
      '#required' => TRUE,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);
    $number = trim((string) $form_state->getValue('whatsapp_number'));
    $digits = preg_replace('/\D/', '', $number) ?? '';
    if ($digits === '' || strlen($digits) < 10) {
      $form_state->setErrorByName('whatsapp_number', $this->t('Informe um telefone válido com DDD.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('custom_configs.settings')
      ->set('whatsapp_number', trim((string) $form_state->getValue('whatsapp_number')))
      ->save();
    parent::submitForm($form, $form_state);
  }

}