<?php

declare(strict_types=1);

namespace Drupal\custom_blog\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\custom_blog\BlogAccessPolicy;

/**
 * Liga e desliga o modo restrito do Blog.
 */
final class BlogSettingsForm extends ConfigFormBase {

  public function getFormId() {
    return 'custom_blog_settings';
  }

  protected function getEditableConfigNames() {
    return [BlogAccessPolicy::CONFIG];
  }

  public function buildForm(array $form, FormStateInterface $form_state) {
    $form[BlogAccessPolicy::KEY] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Restringir o Blog à equipe editorial'),
      '#description' => $this->t('Marcado: apenas administradores e moderadores veem o Blog. Ao desmarcar, todos os artigos publicados ficam abertos ao público imediatamente. Revise antes os artigos de exemplo.'),
      '#default_value' => $this->config(BlogAccessPolicy::CONFIG)->get(BlogAccessPolicy::KEY) !== FALSE,
    ];
    return parent::buildForm($form, $form_state);
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config(BlogAccessPolicy::CONFIG)
      ->set(BlogAccessPolicy::KEY, (bool) $form_state->getValue(BlogAccessPolicy::KEY))
      ->save();
    parent::submitForm($form, $form_state);
  }

}
