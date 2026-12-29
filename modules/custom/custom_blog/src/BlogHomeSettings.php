<?php

declare(strict_types=1);

namespace Drupal\custom_blog;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\taxonomy\TermInterface;

/**
 * Configuração e identificadores da Vitrine do Blog na home.
 */
final class BlogHomeSettings {

  public const CONFIG = 'custom_blog.home';
  public const DISPLAY = 'block_home';
  public const PLUGIN = 'views_block:blog-' . self::DISPLAY;
  public const BLOCK_ID = 'default_views_block__blog_block_home';
  public const LIMIT = 3;

  public const DEFAULTS = [
    'title' => 'Dicas de estágio e carreira',
    'subtitle' => 'Orientações sobre currículo, entrevistas e mercado de trabalho em Fortaleza e no Ceará.',
    'cta_label' => 'Ver todos os artigos do Blog',
  ];

  public const MAX_LENGTHS = ['title' => 80, 'subtitle' => 200, 'cta_label' => 60];

  public const CACHE_TAGS = [
    'node_list:' . BlogAccessPolicy::BUNDLE,
    'taxonomy_term_list:' . BlogAccessPolicy::CATEGORY_VID,
    'config:' . self::CONFIG,
  ];

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  public function exists(): bool {
    return !$this->configFactory->get(self::CONFIG)->isNew();
  }

  /**
   * Grava os valores iniciais somente se a configuração não existir.
   *
   * @param string[] $excluded
   *   UUIDs das categorias excluídas.
   */
  public function initialize(array $excluded): bool {
    $config = $this->configFactory->getEditable(self::CONFIG);
    if (!$config->isNew()) {
      return FALSE;
    }
    $config->setData(self::DEFAULTS + ['excluded_categories' => $this->validUuids($excluded)])->save();
    return TRUE;
  }

  /**
   * @return array{title: string, subtitle: string, cta_label: string}
   */
  public function texts(): array {
    $config = $this->configFactory->get(self::CONFIG);
    $texts = [];
    foreach (self::DEFAULTS as $key => $default) {
      $value = trim((string) $config->get($key));
      $texts[$key] = ($value === '' && $key !== 'subtitle') ? $default : $value;
    }
    return $texts;
  }

  public function saveTexts(string $title, string $subtitle, string $cta_label): void {
    $this->configFactory->getEditable(self::CONFIG)
      ->set('title', trim($title))
      ->set('subtitle', trim($subtitle))
      ->set('cta_label', trim($cta_label))
      ->save();
  }

  /**
   * @return string[]
   *   UUIDs gravados.
   */
  public function excludedUuids(): array {
    return array_values(array_map('strval', (array) $this->configFactory->get(self::CONFIG)->get('excluded_categories')));
  }

  /**
   * @return int[]
   *   IDs das categorias excluídas que ainda existem.
   */
  public function excludedIds(): array {
    return array_values(array_map(fn (TermInterface $t) => (int) $t->id(), $this->terms($this->excludedUuids())));
  }

  /**
   * @return array<string, string>
   *   Todas as categorias do Blog, por UUID.
   */
  public function categoryOptions(): array {
    $options = [];
    foreach ($this->entityTypeManager->getStorage('taxonomy_term')->loadTree(BlogAccessPolicy::CATEGORY_VID, 0, NULL, TRUE) as $term) {
      $options[$term->uuid()] = (string) $term->label();
    }
    return $options;
  }

  /**
   * @param string[] $uuids
   */
  public function saveExcluded(array $uuids): void {
    $this->configFactory->getEditable(self::CONFIG)
      ->set('excluded_categories', $this->validUuids($uuids))
      ->save();
  }

  public function forgetCategory(string $uuid): void {
    $excluded = $this->excludedUuids();
    if (in_array($uuid, $excluded, TRUE)) {
      $this->configFactory->getEditable(self::CONFIG)
        ->set('excluded_categories', array_values(array_diff($excluded, [$uuid])))
        ->save();
    }
  }

  private function validUuids(array $uuids): array {
    $valid = [];
    foreach ($this->terms($uuids) as $term) {
      $valid[] = $term->uuid();
    }
    return array_values(array_intersect(array_unique(array_map('strval', $uuids)), $valid));
  }

  /**
   * @return \Drupal\taxonomy\TermInterface[]
   */
  private function terms(array $uuids): array {
    $uuids = array_values(array_unique(array_filter(array_map('strval', $uuids))));
    if ($uuids === []) {
      return [];
    }
    return $this->entityTypeManager->getStorage('taxonomy_term')->loadByProperties([
      'vid' => BlogAccessPolicy::CATEGORY_VID,
      'uuid' => $uuids,
    ]);
  }

}
