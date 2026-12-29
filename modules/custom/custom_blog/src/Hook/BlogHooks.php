<?php

declare(strict_types=1);

namespace Drupal\custom_blog\Hook;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Database\Connection;
use Drupal\Core\Database\Query\AlterableInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\custom_blog\BlogAccessPolicy;
use Drupal\custom_blog\BlogPostPresenter;
use Drupal\custom_blog\BlogPostQuery;
use Drupal\custom_blog\BlogShareMetadata;
use Drupal\custom_blog\BlogStructuredData;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\TermInterface;
use Drupal\views\Plugin\views\query\QueryPluginBase;
use Drupal\views\Plugin\views\query\Sql;
use Drupal\views\ViewExecutable;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Hooks do Blog.
 */
final class BlogHooks {

  private const LISTINGS = ['page_1', 'embed_termo'];

  public function __construct(
    private readonly BlogAccessPolicy $policy,
    private readonly BlogPostQuery $query,
    private readonly BlogPostPresenter $presenter,
    private readonly BlogStructuredData $structuredData,
    private readonly BlogShareMetadata $shareMetadata,
    private readonly Connection $database,
    private readonly RendererInterface $renderer,
    private readonly AccountInterface $currentUser,
    private readonly RouteMatchInterface $routeMatch,
    private readonly RequestStack $requestStack,
  ) {}

  #[Hook('node_access')]
  public function nodeAccess(NodeInterface $node, $operation, AccountInterface $account): AccessResultInterface {
    return $node->bundle() === BlogAccessPolicy::BUNDLE ? $this->guard($account) : AccessResult::neutral();
  }

  #[Hook('taxonomy_term_access')]
  public function termAccess(TermInterface $term, $operation, AccountInterface $account): AccessResultInterface {
    return in_array($term->bundle(), BlogAccessPolicy::VOCABULARIES, TRUE) ? $this->guard($account) : AccessResult::neutral();
  }

  #[Hook('entity_create_access')]
  public function createAccess(AccountInterface $account, array $context, $entity_bundle): AccessResultInterface {
    $type = $context['entity_type_id'] ?? '';
    $guarded = ($type === 'node' && $entity_bundle === BlogAccessPolicy::BUNDLE)
      || ($type === 'taxonomy_term' && in_array($entity_bundle, BlogAccessPolicy::VOCABULARIES, TRUE));
    if (!$guarded) {
      return AccessResult::neutral();
    }
    return $this->policy->isStaff($account)
      ? AccessResult::neutral()->addCacheContexts(['user.roles'])
      : AccessResult::forbidden()->addCacheContexts(['user.roles']);
  }

  /**
   * Busca, Views e entity queries não passam por hook_node_access().
   */
  #[Hook('query_node_access_alter')]
  public function queryAlter(AlterableInterface $query): void {
    if ($this->renderer->hasRenderContext()) {
      $build = ['#cache' => [
        'contexts' => BlogAccessPolicy::CACHE_CONTEXTS,
        'tags' => BlogAccessPolicy::CACHE_TAGS,
      ]];
      $this->renderer->render($build);
    }
    $account = $query->getMetaData('account') ?: $this->currentUser;
    if ($this->policy->canView($account)) {
      return;
    }
    $base = $query->getMetaData('base_table');
    $candidates = $base ? [$base] : ['node_field_data', 'node'];
    foreach ($candidates as $candidate) {
      foreach ($query->getTables() as $alias => $info) {
        if ($info['table'] !== $candidate) {
          continue;
        }
        if (in_array($candidate, ['node_field_data', 'node'], TRUE)) {
          $query->condition("$alias.type", BlogAccessPolicy::BUNDLE, '<>');
        }
        else {
          $sub = $this->database->select('node', 'blog_n')->fields('blog_n', ['nid'])
            ->condition('blog_n.type', BlogAccessPolicy::BUNDLE);
          $query->condition("$alias.nid", $sub, 'NOT IN');
        }
        return;
      }
    }
  }

  #[Hook('preprocess_block')]
  public function preprocessBlock(array &$variables): void {
    $id = $variables['elements']['#id'] ?? '';
    if ($id === 'default_footer') {
      $variables['can_view_blog'] = $this->policy->canView($this->currentUser);
    }
    if (in_array($id, ['default_footer', 'default_top'], TRUE)) {
      $this->bubble($variables, []);
    }
  }

  #[Hook('views_query_alter')]
  public function viewsQueryAlter(ViewExecutable $view, QueryPluginBase $query): void {
    if ($view->id() === 'blog' && $view->current_display === 'page_1' && $query instanceof Sql) {
      if ($featured = $this->query->featured()) {
        $query->addWhere(0, 'node_field_data.nid', $featured->id(), '<>');
      }
    }
  }

  #[Hook('preprocess_views_view')]
  public function preprocessView(array &$variables): void {
    $view = $variables['view'];
    if ($view->id() === 'blog' && in_array($view->current_display, self::LISTINGS, TRUE)) {
      $variables['blog_listing'] = $this->presenter->listing($view);
      $this->bubble($variables, BlogPostPresenter::CACHE_TAGS);
    }
  }

  #[Hook('preprocess_node')]
  public function preprocessNode(array &$variables): void {
    $node = $variables['node'];
    if ($node->bundle() !== BlogAccessPolicy::BUNDLE) {
      return;
    }
    if ($variables['view_mode'] === 'full') {
      $variables['blog_post'] = $this->presenter->post($node);
      $this->bubble($variables, BlogPostPresenter::CACHE_TAGS);
    }
    elseif ($variables['view_mode'] === 'teaser') {
      $variables['blog_card'] = $this->presenter->card($node);
    }
  }

  #[Hook('preprocess_page')]
  public function preprocessPage(array &$variables): void {
    $variables['is_blog_post'] = $this->routePost() !== NULL;
  }

  #[Hook('page_attachments')]
  public function pageAttachments(array &$attachments): void {
    if ($this->requestStack->getCurrentRequest()?->attributes->has('exception')) {
      return;
    }
    $post = $this->routePost();
    $is_listing = $this->routeMatch->getRouteName() === 'view.blog.page_1';
    if ((!$post && !$is_listing) || !$this->policy->canView($this->currentUser)) {
      return;
    }
    $graph = $post ? $this->structuredData->forPost($post) : $this->structuredData->forListing();
    $attachments['#attached']['html_head'][] = $this->structuredData->attachment($graph);
    $attachments['#cache']['tags'] = Cache::mergeTags($attachments['#cache']['tags'] ?? [], BlogPostPresenter::CACHE_TAGS);
  }

  #[Hook('metatags_attachments_alter')]
  public function metatagsAttachmentsAlter(array &$metatag_attachments): void {
    if ($this->requestStack->getCurrentRequest()?->attributes->has('exception') || !$this->policy->canView($this->currentUser)) {
      return;
    }
    $route = $this->routeMatch->getRouteName();
    $entity = $this->routePost();
    if ($route === 'entity.taxonomy_term.canonical') {
      $term = $this->routeMatch->getParameter('taxonomy_term');
      if ($term instanceof TermInterface && in_array($term->bundle(), BlogAccessPolicy::VOCABULARIES, TRUE)) {
        $entity = $term;
      }
    }
    if ((!$entity && $route !== 'view.blog.page_1') || ($entity && !$entity->access('view', $this->currentUser))) {
      return;
    }
    $metatag_attachments['#attached']['html_head'] = $this->shareMetadata->complete($metatag_attachments['#attached']['html_head'] ?? [], $entity);
  }

  private function routePost(): ?NodeInterface {
    if ($this->routeMatch->getRouteName() !== 'entity.node.canonical') {
      return NULL;
    }
    $node = $this->routeMatch->getParameter('node');
    return $node instanceof NodeInterface && $node->bundle() === BlogAccessPolicy::BUNDLE ? $node : NULL;
  }

  private function guard(AccountInterface $account): AccessResultInterface {
    $result = $this->policy->canView($account) ? AccessResult::neutral() : AccessResult::forbidden();
    return $result->addCacheableDependency($this->policy->cacheability());
  }

  private function bubble(array &$variables, array $tags): void {
    $variables['#cache']['contexts'] = Cache::mergeContexts($variables['#cache']['contexts'] ?? [], BlogAccessPolicy::CACHE_CONTEXTS);
    $variables['#cache']['tags'] = Cache::mergeTags($variables['#cache']['tags'] ?? [], BlogAccessPolicy::CACHE_TAGS, $tags);
  }

}
