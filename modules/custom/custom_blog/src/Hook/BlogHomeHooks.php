<?php

declare(strict_types=1);

namespace Drupal\custom_blog\Hook;

use Drupal\block\BlockInterface;
use Drupal\Component\Render\MarkupInterface;
use Drupal\Component\Utility\Html;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Block\BlockPluginInterface;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Render\Markup;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\custom_blog\BlogAccessPolicy;
use Drupal\custom_blog\BlogHomeSettings;
use Drupal\custom_blog\BlogPostPresenter;
use Drupal\custom_blog\BlogPostQuery;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\TermInterface;
use Drupal\views\Plugin\views\query\QueryPluginBase;
use Drupal\views\Plugin\views\query\Sql;
use Drupal\views\ViewExecutable;

/**
 * Hooks da Vitrine do Blog na home.
 */
final class BlogHomeHooks {

  use StringTranslationTrait;

  public function __construct(
    private readonly BlogAccessPolicy $policy,
    private readonly BlogHomeSettings $settings,
    private readonly BlogPostQuery $query,
    private readonly BlogPostPresenter $presenter,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly RouteMatchInterface $routeMatch,
    private readonly AccountInterface $currentUser,
  ) {}

  /**
   * Vale mesmo se a configuração do display ou do placement for afrouxada.
   */
  #[Hook('block_access')]
  public function blockAccess(BlockInterface $block, $operation, AccountInterface $account): AccessResultInterface {
    if ($operation !== 'view' || $block->getPluginId() !== BlogHomeSettings::PLUGIN) {
      return AccessResult::neutral();
    }
    $allowed = $this->policy->isStaff($account) && $this->isFrontPage();
    return ($allowed ? AccessResult::neutral() : AccessResult::forbidden())
      ->addCacheContexts(['user.roles', 'url.path.is_front']);
  }

  /**
   * As tags ficam no bloco porque a View vazia não passa pelo preprocess.
   */
  #[Hook('block_build_alter')]
  public function blockBuildAlter(array &$build, BlockPluginInterface $block): void {
    if ($block->getPluginId() === BlogHomeSettings::PLUGIN) {
      $this->bubble($build);
    }
  }

  #[Hook('views_query_alter')]
  public function viewsQueryAlter(ViewExecutable $view, QueryPluginBase $query): void {
    if (!$this->isHome($view) || !$query instanceof Sql) {
      return;
    }
    $nodes = $this->settings->exists() ? $this->query->homeSelection($this->settings->excludedIds()) : [];
    if ($nodes) {
      $query->addWhere(0, 'node_field_data.nid', array_map(fn (NodeInterface $n) => (int) $n->id(), $nodes), 'IN');
    }
    else {
      $query->addWhereExpression(0, '1 = 0');
    }
  }

  #[Hook('preprocess_views_view')]
  public function preprocessView(array &$variables): void {
    $view = $variables['view'];
    if ($this->isHome($view)) {
      $variables['blog_home'] = $this->presenter->home();
      $this->bubble($variables);
    }
    elseif ($view->id() === 'blog' && $view->current_display === 'page_gestao' && $this->policy->isStaff($this->currentUser)) {
      $variables['header'] = $this->withSettingsButton($variables['header'] ?: []);
    }
  }

  #[Hook('taxonomy_term_delete')]
  public function termDelete(TermInterface $term): void {
    if ($term->bundle() === BlogAccessPolicy::CATEGORY_VID) {
      $this->settings->forgetCategory($term->uuid());
    }
  }

  /**
   * Acrescenta o atalho ao cabeçalho renderizado, sem regravar a View.
   */
  private function withSettingsButton(array $header): array {
    $button = '<a class="btn btn-outline-primary" href="'
      . Html::escape(Url::fromRoute('custom_blog.home_settings')->toString()) . '">'
      . Html::escape((string) $this->t('Vitrine da home')) . '</a>';

    $current = $header['area_text_custom']['#markup'] ?? NULL;
    if ($current instanceof MarkupInterface && str_ends_with(rtrim((string) $current), '</p>')) {
      $html = substr(rtrim((string) $current), 0, -4);
      $header['area_text_custom']['#markup'] = Markup::create($html . ' ' . $button . '</p>');
      return $header;
    }
    $header['custom_blog_home'] = ['#markup' => Markup::create('<p>' . $button . '</p>'), '#weight' => 100];
    return $header;
  }

  /**
   * Mesma regra de PathMatcher::isFrontPage(), avaliada na rota atual.
   */
  private function isFrontPage(): bool {
    if (!$this->routeMatch->getRouteName()) {
      return FALSE;
    }
    $url = Url::fromRouteMatch($this->routeMatch);
    return $url->getRouteName()
      && '/' . $url->getInternalPath() === $this->configFactory->get('system.site')->get('page.front');
  }

  private function isHome(ViewExecutable $view): bool {
    return $view->id() === 'blog' && $view->current_display === BlogHomeSettings::DISPLAY;
  }

  private function bubble(array &$build): void {
    $build['#cache']['contexts'] = Cache::mergeContexts($build['#cache']['contexts'] ?? [], BlogAccessPolicy::CACHE_CONTEXTS);
    $build['#cache']['tags'] = Cache::mergeTags($build['#cache']['tags'] ?? [], BlogHomeSettings::CACHE_TAGS);
  }

}
