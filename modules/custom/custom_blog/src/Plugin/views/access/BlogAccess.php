<?php

declare(strict_types=1);

namespace Drupal\custom_blog\Plugin\views\access;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Cache\CacheableDependencyInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\custom_blog\BlogAccessPolicy;
use Drupal\views\Attribute\ViewsAccess;
use Drupal\views\Plugin\views\access\AccessPluginBase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Routing\Route;

/**
 * Aplica a política de acesso do Blog a um display.
 */
#[ViewsAccess(
  id: 'custom_blog_access',
  title: new TranslatableMarkup('Acesso do Blog'),
  help: new TranslatableMarkup('Segue a configuração de restrição do Blog.'),
)]
final class BlogAccess extends AccessPluginBase implements CacheableDependencyInterface {

  private BlogAccessPolicy $policy;

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = new static($configuration, $plugin_id, $plugin_definition);
    $instance->policy = $container->get(BlogAccessPolicy::class);
    return $instance;
  }

  public function access(AccountInterface $account) {
    return $this->policy->canView($account);
  }

  public function alterRouteDefinition(Route $route) {
    $route->setRequirement('_custom_access', BlogAccessPolicy::class . '::access');
  }

  public function summaryTitle() {
    return $this->t('Acesso do Blog');
  }

  public function getCacheMaxAge() {
    return Cache::PERMANENT;
  }

  public function getCacheContexts() {
    return BlogAccessPolicy::CACHE_CONTEXTS;
  }

  public function getCacheTags() {
    return BlogAccessPolicy::CACHE_TAGS;
  }

}
