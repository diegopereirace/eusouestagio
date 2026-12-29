<?php

declare(strict_types=1);

namespace Drupal\custom_blog\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\custom_blog\BlogHomeSettings;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Edição da Vitrine do Blog na home.
 */
final class BlogHomeSettingsForm extends FormBase {

  private const REQUIRED = ['title', 'cta_label'];

  public function __construct(
    private readonly BlogHomeSettings $settings,
  ) {}

  public static function create(ContainerInterface $container): static {
    return new static($container->get(BlogHomeSettings::class));
  }

  public function getFormId() {
    return 'custom_blog_home_settings';
  }

  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['#attributes']['class'][] = 'container';
    $form['#attributes']['class'][] = 'py-4';
    $form['#cache'] = ['contexts' => ['user.roles'], 'tags' => BlogHomeSettings::CACHE_TAGS];

    if (!$this->settings->exists()) {
      $form['missing'] = ['#markup' => $this->t('A Vitrine da home ainda não foi ativada.')];
      return $form;
    }

    $texts = $this->settings->texts();
    $fields = [
      'title' => ['textfield', $this->t('Título'), ''],
      'subtitle' => ['textarea', $this->t('Texto de apoio'), $this->t('Opcional. Em branco, o texto não aparece.')],
      'cta_label' => ['textfield', $this->t('Texto do link para o Blog'), $this->t('O link sempre leva à listagem do Blog.')],
    ];
    foreach ($fields as $key => [$type, $label, $description]) {
      $form[$key] = [
        '#type' => $type,
        '#title' => $label,
        '#description' => $description,
        '#default_value' => $texts[$key],
        '#required' => in_array($key, self::REQUIRED, TRUE),
        '#maxlength' => BlogHomeSettings::MAX_LENGTHS[$key],
      ];
    }
    $form['subtitle']['#rows'] = 3;

    if ($this->isAdministrator()) {
      $form['excluded_categories'] = [
        '#type' => 'checkboxes',
        '#title' => $this->t('Categorias fora da Vitrine'),
        '#description' => $this->t('Artigos das categorias marcadas não aparecem na Vitrine, mesmo em destaque. Eles continuam disponíveis no Blog.'),
        '#options' => $this->settings->categoryOptions(),
        '#default_value' => $this->settings->excludedUuids(),
      ];
    }

    $form['actions'] = ['#type' => 'actions', '#attributes' => ['class' => ['d-flex', 'flex-wrap', 'align-items-center', 'gap-2', 'mt-4']]];
    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Salvar'), '#button_type' => 'primary', '#attributes' => ['class' => ['w-auto']]];
    $form['actions']['home'] = [
      '#type' => 'link',
      '#title' => $this->t('Ver a página inicial'),
      '#url' => Url::fromRoute('<front>'),
      '#attributes' => ['class' => ['btn', 'btn-link']],
    ];
    $form['actions']['list'] = [
      '#type' => 'link',
      '#title' => $this->t('Voltar à lista de artigos'),
      '#url' => Url::fromRoute('view.blog.page_gestao'),
      '#attributes' => ['class' => ['btn', 'btn-link']],
    ];
    return $form;
  }

  public function validateForm(array &$form, FormStateInterface $form_state) {
    foreach (BlogHomeSettings::MAX_LENGTHS as $key => $max) {
      $value = $this->text($form_state, $key);
      if ($value === '' && in_array($key, self::REQUIRED, TRUE)) {
        $form_state->setErrorByName($key, $this->t('O campo @field é obrigatório.', ['@field' => $form[$key]['#title']]));
      }
      elseif (mb_strlen($value) > $max) {
        $form_state->setErrorByName($key, $this->t('O campo @field aceita até @max caracteres.', ['@field' => $form[$key]['#title'], '@max' => $max]));
      }
    }
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    if (!$this->settings->exists()) {
      return;
    }
    $this->settings->saveTexts(
      $this->text($form_state, 'title'),
      $this->text($form_state, 'subtitle'),
      $this->text($form_state, 'cta_label'),
    );
    if ($this->isAdministrator() && isset($form['excluded_categories'])) {
      $selected = array_filter((array) $form_state->getValue('excluded_categories', []));
      // saveExcluded() descarta o que não for categoria do Blog.
      $this->settings->saveExcluded(array_values($selected));
    }
    $this->messenger()->addStatus($this->t('A Vitrine da home foi atualizada.'));
    $form_state->setRedirect('custom_blog.home_settings');
  }

  private function isAdministrator(): bool {
    return in_array('administrator', $this->currentUser()->getRoles(), TRUE);
  }

  private function text(FormStateInterface $form_state, string $key): string {
    return trim((string) $form_state->getValue($key, ''));
  }

}
