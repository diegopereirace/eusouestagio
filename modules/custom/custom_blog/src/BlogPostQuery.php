<?php

declare(strict_types=1);

namespace Drupal\custom_blog;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\Query\QueryInterface;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\TermInterface;

/**
 * Consultas de artigos publicados do Blog.
 */
final class BlogPostQuery {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Artigo publicado mais recente marcado como destaque.
   */
  public function featured(): ?NodeInterface {
    $ids = $this->published()->condition('field_blog_destaque', 1)->range(0, 1)->execute();
    return $this->load($ids)[0] ?? NULL;
  }

  /**
   * @return \Drupal\node\NodeInterface[]
   */
  public function latest(int $limit): array {
    return $this->load($this->published()->range(0, $limit)->execute());
  }

  /**
   * Mesma categoria primeiro; completa com tags em comum.
   *
   * @return \Drupal\node\NodeInterface[]
   */
  public function related(NodeInterface $node, int $limit = 3): array {
    $exclude = [(int) $node->id()];
    $ids = [];
    foreach (['field_blog_categoria', 'field_tags'] as $field) {
      $terms = array_column($node->get($field)->getValue(), 'target_id');
      $remaining = $limit - count($ids);
      if ($terms === [] || $remaining <= 0) {
        continue;
      }
      $found = $this->published()
        ->condition($field, $terms, 'IN')
        ->condition('nid', $exclude, 'NOT IN')
        ->range(0, $remaining)
        ->execute();
      $found = array_map('intval', array_values($found));
      $ids = [...$ids, ...$found];
      $exclude = [...$exclude, ...$found];
    }
    return $this->load($ids);
  }

  /**
   * Categorias com ao menos um artigo publicado.
   *
   * @return \Drupal\taxonomy\TermInterface[]
   */
  public function activeCategories(): array {
    $storage = $this->entityTypeManager->getStorage('taxonomy_term');
    $active = [];
    foreach ($storage->loadTree(BlogAccessPolicy::CATEGORY_VID, 0, 1, TRUE) as $term) {
      if ($term instanceof TermInterface && $term->isPublished()
        && $this->published()->condition('field_blog_categoria', $term->id())->range(0, 1)->execute()) {
        $active[] = $term;
      }
    }
    return $active;
  }

  /**
   * Indica se o banner da listagem, que contém o H1, será exibido.
   */
  public function hasListingBanner(): bool {
    $block = $this->entityTypeManager->getStorage('block')->load('default_views_block__banners_block_blog');
    return $block && $block->status() && (bool) $this->entityTypeManager->getStorage('node')->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'banners')
      ->condition('status', 1)
      ->condition('field_local_exibicao', 'blog')
      ->exists('field_imagem_desktop')
      ->range(0, 1)
      ->execute();
  }

  private function published(): QueryInterface {
    return $this->entityTypeManager->getStorage('node')->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', BlogAccessPolicy::BUNDLE)
      ->condition('status', 1)
      ->sort('created', 'DESC')
      ->sort('nid', 'DESC');
  }

  /**
   * @return \Drupal\node\NodeInterface[]
   */
  private function load(array $ids): array {
    return $ids ? array_values($this->entityTypeManager->getStorage('node')->loadMultiple($ids)) : [];
  }

}
