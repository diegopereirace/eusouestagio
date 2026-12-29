<?php

declare(strict_types=1);

namespace Drupal\custom_blog;

use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\TermInterface;
use Drupal\views\ViewExecutable;

/**
 * Converte artigos e listagens em dados prontos para os templates.
 */
final class BlogPostPresenter {

  public const DEFAULT_BANNER = 'public://blog/banner-padrao-post.webp';
  public const DEFAULT_AUTHOR = 'Equipe Eu Sou Estágio';
  public const CACHE_TAGS = ['node_list:blog', 'node_list:banners', 'taxonomy_term_list', 'config:block_list'];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly DateFormatterInterface $dateFormatter,
    private readonly FileUrlGeneratorInterface $fileUrlGenerator,
    private readonly BlogPostQuery $query,
    private readonly BlogHomeSettings $homeSettings,
  ) {}

  public static function readingMinutes(string $html): int {
    $text = html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $words = preg_match_all('/[\p{L}\p{N}]+(?:[-\'’][\p{L}\p{N}]+)*/u', $text);
    return max(1, (int) ceil($words / 200));
  }

  public function card(NodeInterface $node, bool $featured = FALSE): array {
    $cover = $node->get('field_imagem')->first();
    $cover_uri = $cover?->entity?->getFileUri();
    return [
      'url' => $node->toUrl()->toString(),
      'title' => $node->label(),
      'summary' => $this->value($node, 'field_text_simple'),
      'image' => $cover_uri ? [
        'url' => $this->styled('blog_card', $cover_uri),
        'alt' => (string) $cover->alt,
      ] : NULL,
      'category' => $this->term($node->get('field_blog_categoria')->entity),
      'date' => $this->date((int) $node->getCreatedTime()),
      'reading_time' => self::readingMinutes($this->value($node, 'field_text_long_formatted')) . ' min de leitura',
      'featured' => $featured,
    ];
  }

  public function post(NodeInterface $node): array {
    $data = $this->card($node);
    $banner = $node->get('field_imagem_desktop')->first();
    $banner_uri = $banner?->entity?->getFileUri();
    $uri = $banner_uri ?: self::DEFAULT_BANNER;
    $absolute = $node->toUrl('canonical', ['absolute' => TRUE])->toString();

    $breadcrumb = [
      ['label' => 'Início', 'url' => '/'],
      ['label' => 'Blog', 'url' => '/blog'],
    ];
    if ($data['category']) {
      $breadcrumb[] = $data['category'];
    }

    return $data + [
      'subtitle' => $this->value($node, 'field_text_simple_2'),
      'author' => $this->author($node) ?: self::DEFAULT_AUTHOR,
      'banner' => [
        'desktop' => $this->styled('blog_post_banner_desktop', $uri),
        'mobile' => $this->styled('blog_post_banner_mobile', $uri),
        'alt' => $banner_uri ? (string) $banner->alt : '',
      ],
      'breadcrumb' => $breadcrumb,
      'body' => $node->get('field_text_long_formatted')->view(['label' => 'hidden', 'type' => 'text_default']),
      'tags' => array_values(array_filter(array_map($this->term(...), $node->get('field_tags')->referencedEntities()))),
      'share' => [
        'url' => $absolute,
        'whatsapp' => 'https://wa.me/?text=' . rawurlencode($node->label() . ' ' . $absolute),
        'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode($absolute),
      ],
      'related' => array_map(fn (NodeInterface $n) => $this->card($n), $this->query->related($node)),
    ];
  }

  public function listing(ViewExecutable $view): array {
    $term = NULL;
    if ($view->current_display === 'embed_termo') {
      $term = $this->entityTypeManager->getStorage('taxonomy_term')->load((int) ($view->args[0] ?? 0));
    }
    $featured = (!$term && (int) $view->getCurrentPage() === 0) ? $this->query->featured() : NULL;

    $categories = [['label' => 'Todos', 'url' => '/blog', 'active' => !$term]];
    foreach ($this->query->activeCategories() as $category) {
      $categories[] = $this->term($category) + ['active' => $term && $term->id() === $category->id()];
    }

    // O destaque fica fora da contagem da View.
    $total = (int) $view->total_rows + ((!$term && $this->query->featured()) ? 1 : 0);
    return [
      'term' => $term ? [
        'is_tag' => $term->bundle() === BlogAccessPolicy::TAG_VID,
        'label' => $term->label(),
      ] : NULL,
      'show_heading' => !$term && !$this->query->hasListingBanner(),
      'total' => $total === 1 ? '1 artigo' : $total . ' artigos',
      'page' => (int) $view->getCurrentPage() + 1,
      'categories' => $categories,
      'featured' => $featured ? $this->card($featured, TRUE) : NULL,
    ];
  }

  public function home(): array {
    $texts = $this->homeSettings->texts();
    $nodes = $this->homeSettings->exists() ? $this->query->homeSelection($this->homeSettings->excludedIds()) : [];
    $cards = array_map(fn (NodeInterface $n) => $this->card($n), $nodes);
    return [
      'title' => $texts['title'],
      'subtitle' => $texts['subtitle'],
      'cta' => ['label' => $texts['cta_label'], 'url' => Url::fromRoute('view.blog.page_1')->toString()],
      'cards' => $cards,
      'count' => count($cards),
    ];
  }

  public function author(NodeInterface $node): string {
    return $this->value($node, 'field_titulo');
  }

  public function value(NodeInterface $node, string $field): string {
    return trim((string) $node->get($field)->value);
  }

  public function date(int $timestamp): array {
    return [
      'iso' => $this->dateFormatter->format($timestamp, 'custom', 'c', 'America/Fortaleza'),
      'label' => mb_strtolower($this->dateFormatter->format($timestamp, 'custom', 'j \d\e F \d\e Y', 'America/Fortaleza', 'pt-br')),
    ];
  }

  public function styled(string $style_id, string $uri, bool $absolute = FALSE): string {
    $url = $this->entityTypeManager->getStorage('image_style')->load($style_id)?->buildUrl($uri)
      ?? $this->fileUrlGenerator->generateAbsoluteString($uri);
    return $absolute ? $url : $this->fileUrlGenerator->transformRelative($url);
  }

  private function term(mixed $term): ?array {
    if (!$term instanceof TermInterface || !$term->isPublished()) {
      return NULL;
    }
    return ['label' => $term->label(), 'url' => $term->toUrl()->toString()];
  }

}
