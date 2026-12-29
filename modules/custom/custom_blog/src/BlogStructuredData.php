<?php

declare(strict_types=1);

namespace Drupal\custom_blog;

use Drupal\node\NodeInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * JSON-LD das páginas do Blog.
 */
final class BlogStructuredData {

  public function __construct(
    private readonly BlogPostPresenter $presenter,
    private readonly BlogPostQuery $query,
    private readonly RequestStack $requestStack,
  ) {}

  public function forPost(NodeInterface $node): array {
    $base = $this->base();
    $url = $node->toUrl('canonical', ['absolute' => TRUE])->toString();
    $author = $this->presenter->author($node);
    $category = $node->get('field_blog_categoria')->entity;
    $cover = $node->get('field_imagem')->entity;

    $posting = array_filter([
      '@type' => 'BlogPosting',
      '@id' => $url . '#article',
      'headline' => $node->label(),
      'description' => $this->presenter->value($node, 'field_text_simple'),
      'image' => $cover ? $this->presenter->styled('blog_og', $cover->getFileUri(), TRUE) : NULL,
      'datePublished' => $this->presenter->date((int) $node->getCreatedTime())['iso'],
      'dateModified' => $this->presenter->date((int) $node->getChangedTime())['iso'],
      'author' => $author !== ''
        ? ['@type' => 'Person', 'name' => $author]
        : ['@type' => 'Organization', 'name' => BlogPostPresenter::DEFAULT_AUTHOR, 'url' => $base . '/'],
      'publisher' => $this->publisher($base),
      'mainEntityOfPage' => $url,
      'articleSection' => $category?->label(),
      'keywords' => array_values(array_map(fn ($t) => $t->label(), $node->get('field_tags')->referencedEntities())),
      'inLanguage' => 'pt-BR',
    ]);

    $crumbs = [['Início', $base . '/'], ['Blog', $base . '/blog']];
    if ($category && $category->isPublished()) {
      $crumbs[] = [$category->label(), $category->toUrl('canonical', ['absolute' => TRUE])->toString()];
    }
    $items = [];
    foreach ($crumbs as $i => [$name, $item]) {
      $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => $item];
    }

    return $this->graph([$posting, ['@type' => 'BreadcrumbList', 'itemListElement' => $items]]);
  }

  public function forListing(): array {
    $base = $this->base();
    $posts = array_map(fn (NodeInterface $n) => [
      '@type' => 'BlogPosting',
      'headline' => $n->label(),
      'url' => $n->toUrl('canonical', ['absolute' => TRUE])->toString(),
      'datePublished' => $this->presenter->date((int) $n->getCreatedTime())['iso'],
    ], $this->query->latest(7));

    return $this->graph([[
      '@type' => 'CollectionPage',
      '@id' => $base . '/blog#page',
      'url' => $base . '/blog',
      'name' => 'Blog Eu Sou Estágio',
      'inLanguage' => 'pt-BR',
      'mainEntity' => [
        '@type' => 'Blog',
        '@id' => $base . '/blog#blog',
        'name' => 'Blog Eu Sou Estágio',
        'url' => $base . '/blog',
        'publisher' => $this->publisher($base),
        'blogPost' => $posts,
      ],
    ]]);
  }

  public function attachment(array $graph): array {
    return [
      [
        '#type' => 'html_tag',
        '#tag' => 'script',
        '#attributes' => ['type' => 'application/ld+json'],
        '#value' => json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP),
      ],
      'custom_blog_jsonld',
    ];
  }

  private function graph(array $nodes): array {
    return ['@context' => 'https://schema.org', '@graph' => $nodes];
  }

  private function publisher(string $base): array {
    return [
      '@type' => 'Organization',
      '@id' => $base . '/#organization',
      'name' => 'Eu Sou Estágio',
      'url' => $base . '/',
    ];
  }

  private function base(): string {
    $request = $this->requestStack->getCurrentRequest();
    return rtrim($request->getSchemeAndHttpHost() . $request->getBasePath(), '/');
  }

}
