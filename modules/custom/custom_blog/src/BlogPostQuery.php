<?php

declare(strict_types=1);

namespace Drupal\custom_blog;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\Query\QueryInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\TermInterface;

/**
 * Consultas de artigos publicados do Blog.
 */
final class BlogPostQuery {

  /**
   * Resultados já calculados nesta requisição, por conjunto de papéis.
   */
  private array $memo = [];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly Connection $database,
    private readonly CacheBackendInterface $cache,
    private readonly AccountInterface $currentUser,
    private readonly BlogAccessPolicy $policy,
  ) {}

  /**
   * Artigo publicado mais recente marcado como destaque.
   */
  public function featured(): ?NodeInterface {
    $key = 'featured:' . $this->roles();
    if (!array_key_exists($key, $this->memo)) {
      $ids = $this->published()->condition('field_blog_destaque', 1)->range(0, 1)->execute();
      $this->memo[$key] = $this->load($ids)[0] ?? NULL;
    }
    return $this->memo[$key];
  }

  /**
   * Seleção da Vitrine: o destaque elegível mais recente e os demais por data.
   *
   * @param int[] $excluded
   *   IDs das categorias fora da Vitrine.
   *
   * @return \Drupal\node\NodeInterface[]
   */
  public function homeSelection(array $excluded): array {
    if (!$this->policy->isStaff($this->currentUser)) {
      return [];
    }
    $excluded = array_values(array_unique(array_map('intval', $excluded)));
    sort($excluded);
    $key = 'home:' . $this->roles() . ':' . implode(',', $excluded);
    if (!array_key_exists($key, $this->memo)) {
      $eligible = function () use ($excluded): QueryInterface {
        $query = $this->published();
        if ($excluded) {
          $query->condition($query->orConditionGroup()
            ->condition('field_blog_categoria', $excluded, 'NOT IN')
            ->notExists('field_blog_categoria'));
        }
        return $query;
      };
      $ids = array_values($eligible()->condition('field_blog_destaque', 1)->range(0, 1)->execute());
      $rest = $eligible()->range(0, BlogHomeSettings::LIMIT - count($ids));
      if ($ids) {
        $rest->condition('nid', $ids[0], '<>');
      }
      $this->memo[$key] = $this->load([...$ids, ...array_values($rest->execute())]);
    }
    return $this->memo[$key];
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
    $cid = 'custom_blog:active_categories:' . $this->roles();
    $cached = $this->cache->get($cid);
    if ($cached) {
      $ids = $cached->data;
    }
    else {
      $query = $this->database->select('node_field_data', 'n');
      $query->join('node__field_blog_categoria', 'c', 'c.entity_id = n.nid AND c.langcode = n.langcode AND c.deleted = 0');
      $used = $query->fields('c', ['field_blog_categoria_target_id'])
        ->distinct()
        ->condition('n.type', BlogAccessPolicy::BUNDLE)
        ->condition('n.status', 1)
        ->addTag('node_access')
        ->addMetaData('op', 'view')
        ->execute()
        ->fetchCol();
      $used = array_flip(array_map('intval', $used));
      $ids = [];
      if ($used) {
        foreach ($storage->loadTree(BlogAccessPolicy::CATEGORY_VID, 0, 1, TRUE) as $term) {
          if ($term instanceof TermInterface && $term->isPublished() && isset($used[(int) $term->id()])) {
            $ids[] = (int) $term->id();
          }
        }
      }
      $this->cache->set($cid, $ids, CacheBackendInterface::CACHE_PERMANENT, [
        'node_list:blog',
        'taxonomy_term_list:' . BlogAccessPolicy::CATEGORY_VID,
        ...BlogAccessPolicy::CACHE_TAGS,
      ]);
    }
    return $ids ? array_values($storage->loadMultiple($ids)) : [];
  }

  /**
   * Indica se o banner da listagem será exibido.
   */
  public function hasListingBanner(): bool {
    return $this->memo['banner:' . $this->roles()] ??= $this->computeListingBanner();
  }

  private function computeListingBanner(): bool {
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

  private function roles(): string {
    $roles = $this->currentUser->getRoles();
    sort($roles);
    return implode(',', $roles);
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
