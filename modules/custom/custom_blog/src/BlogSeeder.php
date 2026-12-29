<?php

declare(strict_types=1);

namespace Drupal\custom_blog;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\file\FileInterface;

/**
 * Semeia termos, banners e artigos de exemplo. Conteúdo existente é mantido.
 */
final class BlogSeeder {

  public const CATEGORIES = ['Carreira e Estágio', 'Currículo e Entrevistas', 'Mercado de Trabalho', 'Para Empresas', 'Desenvolvimento Pessoal'];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly ModuleExtensionList $moduleList,
    private readonly TimeInterface $time,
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

  private function seedListingBanner(): void {
    $nodes = $this->entityTypeManager->getStorage('node');
    $uuid = BlogProvisioner::uuid('listing-banner');
    if (!$this->entityTypeManager->getStorage('node_type')->load('banners') || $nodes->loadByProperties(['uuid' => $uuid])) {
      return;
    }
    $alt = 'Ilustração do Blog Eu Sou Estágio';
    $nodes->create([
      'type' => 'banners',
      'uuid' => $uuid,
      'uid' => 1,
      'status' => 1,
      'title' => 'Banner - Blog',
      'field_local_exibicao' => 'blog',
      'field_peso' => 0,
      'field_text_simple' => 'Blog Eu Sou Estágio',
      'field_titulo' => 'Conteúdo para dar o',
      'field_text_simple_2' => 'próximo passo',
      'field_text_simple_long' => 'Dicas de estágio, carreira e mercado de trabalho para estudantes e empresas.',
      'field_imagem_desktop' => ['target_id' => $this->file('banner-listagem-desktop.webp', 'public://blog/banner-listagem-desktop.webp')->id(), 'alt' => $alt],
      'field_imagem_mobile' => ['target_id' => $this->file('banner-listagem-mobile.webp', 'public://blog/banner-listagem-mobile.webp')->id(), 'alt' => $alt],
    ])->save();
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

  private function file(string $asset, string $uri): FileInterface {
    return _custom_configs_seed_file_from_module_asset("blog/$asset", $uri, 'blog', 1)
      ?? throw new \RuntimeException("085: asset blog/$asset ausente.");
  }

}
