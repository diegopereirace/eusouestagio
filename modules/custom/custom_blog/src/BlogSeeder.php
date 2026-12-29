<?php

declare(strict_types=1);

namespace Drupal\custom_blog;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\State\StateInterface;
use Drupal\file\FileInterface;

/**
 * Semeia termos, banners e artigos de exemplo. Conteúdo existente é mantido.
 */
final class BlogSeeder {

  public const CATEGORIES = ['Carreira e Estágio', 'Currículo e Entrevistas', 'Mercado de Trabalho', 'Para Empresas', 'Desenvolvimento Pessoal'];

  /**
   * Marca na State API de que a foto da feature 087 já foi aplicada.
   */
  public const LISTING_BANNER_STATE = 'custom_blog.listing_banner_087_applied';

  /**
   * Textos do banner da listagem.
   */
  public const LISTING_BANNER_COPY = [
    'field_titulo' => 'Conheça quem você é.',
    'field_text_simple_2' => 'Cresça no lugar certo.',
    'field_text_simple_long' => 'Autoconhecimento e desenvolvimento de competências para construir sua identidade, se sentir parte e alcançar alta performance.',
  ];

  /**
   * Textos originais (085), os únicos que a atualização pode substituir.
   */
  public const LISTING_BANNER_LEGACY_COPY = [
    'field_titulo' => 'Conteúdo para dar o',
    'field_text_simple_2' => 'próximo passo',
    'field_text_simple_long' => 'Dicas de estágio, carreira e mercado de trabalho para estudantes e empresas.',
  ];

  public const LISTING_BANNER_ALT = 'Dois jovens estagiários trabalhando em um notebook com um profissional experiente em um escritório claro';

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly ModuleExtensionList $moduleList,
    private readonly TimeInterface $time,
    private readonly StateInterface $state,
  ) {}

  public static function articleUuid(int $index): string {
    return BlogProvisioner::uuid('article:' . $index);
  }

  public function articles(): array {
    $path = $this->moduleList->getPath('custom_configs') . '/assets/blog/artigos.json';
    return json_decode((string) file_get_contents($path), TRUE, 512, JSON_THROW_ON_ERROR);
  }

  public function seed(): string {
    $this->moduleHandler->loadInclude('custom_configs', 'install');
    $this->file('banner-padrao-post.webp', BlogPostPresenter::DEFAULT_BANNER);

    $categories = [];
    foreach (self::CATEGORIES as $weight => $name) {
      $categories[$name] = $this->term(BlogAccessPolicy::CATEGORY_VID, $name, $weight);
    }
    $this->seedListingBanner();

    $nodes = $this->entityTypeManager->getStorage('node');
    $now = $this->time->getRequestTime();
    $count = 0;
    foreach ($this->articles() as $i => $article) {
      $uuid = self::articleUuid($i + 1);
      if ($nodes->loadByProperties(['uuid' => $uuid])) {
        continue;
      }
      $created = $now - ($i * 3 * 86400);
      $values = [
        'type' => BlogAccessPolicy::BUNDLE,
        'uuid' => $uuid,
        'langcode' => 'pt-br',
        'uid' => 1,
        'status' => 1,
        'promote' => 0,
        'created' => $created,
        'changed' => $created,
        'title' => $article['title'],
        'field_text_simple_2' => $article['subtitle'],
        'field_text_simple' => $article['summary'],
        'field_text_long_formatted' => ['value' => $article['body'], 'format' => 'blog_html'],
        'field_imagem' => ['target_id' => $this->file($article['cover'], 'public://blog/capas/' . $article['cover'])->id(), 'alt' => $article['alt']],
        'field_blog_categoria' => $categories[$article['category']],
        'field_tags' => array_map(fn (string $tag) => $this->term(BlogAccessPolicy::TAG_VID, $tag), $article['tags']),
        'field_blog_destaque' => (int) $article['featured'],
      ];
      if (!empty($article['banner'])) {
        $values['field_imagem_desktop'] = ['target_id' => $this->file($article['banner'], 'public://blog/banners/' . $article['banner'])->id(), 'alt' => ''];
      }
      $nodes->create($values)->save();
      $count++;
    }
    return "085: $count artigos de exemplo criados.";
  }

  /**
   * Feature 087: troca uma única vez as fotos do banner original da listagem.
   */
  public function replaceListingBannerImages(): string {
    if ($this->state->get(self::LISTING_BANNER_STATE)) {
      return '087: troca da foto do banner já aplicada.';
    }
    $this->moduleHandler->loadInclude('custom_configs', 'install');
    $found = $this->entityTypeManager->getStorage('node')->loadByProperties(['uuid' => BlogProvisioner::uuid('listing-banner')]);
    if (!$found) {
      $this->markListingBannerApplied();
      return '087: banner original não encontrado; nada foi recriado.';
    }
    $node = reset($found);
    if (!$node->hasField('field_local_exibicao') || $node->get('field_local_exibicao')->value !== 'blog') {
      $this->markListingBannerApplied();
      return '087: aviso: o banner original não é mais exibido no Blog; mantido sem alteração.';
    }
    foreach ($this->listingBannerImages(TRUE) as $field => $value) {
      $node->set($field, $value);
    }
    $node->save();
    $this->markListingBannerApplied();
    return '087: fotos do banner da listagem substituídas.';
  }

  /**
   * Troca os textos do banner original da listagem se ainda forem os da 085.
   */
  public function replaceListingBannerCopy(): string {
    $found = $this->entityTypeManager->getStorage('node')->loadByProperties(['uuid' => BlogProvisioner::uuid('listing-banner')]);
    if (!$found) {
      return 'Textos do banner do Blog: banner original não encontrado; nada foi recriado.';
    }
    $node = reset($found);
    if (!$node->hasField('field_local_exibicao') || $node->get('field_local_exibicao')->value !== 'blog') {
      return 'Textos do banner do Blog: o banner original não é mais exibido no Blog; mantido sem alteração.';
    }
    $current = [];
    foreach (array_keys(self::LISTING_BANNER_COPY) as $field) {
      $current[$field] = $node->hasField($field) ? trim((string) $node->get($field)->value) : NULL;
    }
    if ($current === self::LISTING_BANNER_COPY) {
      return 'Textos do banner do Blog: já atualizados.';
    }
    if ($current !== self::LISTING_BANNER_LEGACY_COPY) {
      return 'Textos do banner do Blog: conteúdo editado preservado.';
    }
    foreach (self::LISTING_BANNER_COPY as $field => $value) {
      $node->set($field, $value);
    }
    $node->save();
    return 'Textos do banner do Blog: atualizados.';
  }

  private function listingBannerImages(bool $replace = FALSE): array {
    $images = [];
    foreach (['desktop', 'mobile'] as $variant) {
      $name = "banner-listagem-claro-$variant.webp";
      $images["field_imagem_$variant"] = ['target_id' => $this->file($name, "public://blog/$name", $replace)->id(), 'alt' => self::LISTING_BANNER_ALT];
    }
    return $images;
  }

  private function markListingBannerApplied(): void {
    $this->state->set(self::LISTING_BANNER_STATE, $this->time->getCurrentTime());
  }

  private function seedListingBanner(): void {
    $nodes = $this->entityTypeManager->getStorage('node');
    $uuid = BlogProvisioner::uuid('listing-banner');
    if (!$this->entityTypeManager->getStorage('node_type')->load('banners') || $nodes->loadByProperties(['uuid' => $uuid])) {
      return;
    }
    $nodes->create([
      'type' => 'banners',
      'uuid' => $uuid,
      'uid' => 1,
      'status' => 1,
      'title' => 'Banner - Blog',
      'field_local_exibicao' => 'blog',
      'field_peso' => 0,
      'field_text_simple' => 'Blog Eu Sou Estágio',
    ] + self::LISTING_BANNER_COPY + $this->listingBannerImages())->save();
    $this->markListingBannerApplied();
  }

  private function term(string $vid, string $name, int $weight = 0): int {
    $storage = $this->entityTypeManager->getStorage('taxonomy_term');
    $uuid = BlogProvisioner::uuid("term:$vid:$name");
    $found = $storage->loadByProperties(['uuid' => $uuid]) ?: $storage->loadByProperties(['vid' => $vid, 'name' => $name]);
    if ($found) {
      return (int) reset($found)->id();
    }
    $term = $storage->create(['uuid' => $uuid, 'vid' => $vid, 'name' => $name, 'weight' => $weight, 'langcode' => 'pt-br']);
    $term->save();
    return (int) $term->id();
  }

  private function file(string $asset, string $uri, bool $replace = FALSE): FileInterface {
    return _custom_configs_seed_file_from_module_asset("blog/$asset", $uri, 'blog', 1, $replace)
      ?? throw new \RuntimeException("085: asset blog/$asset ausente.");
  }

}
