<?php

declare(strict_types=1);

namespace Drupal\custom_blog;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Session\AccountInterface;

/**
 * Fonte única da regra de acesso ao Blog.
 */
final class BlogAccessPolicy {

  public const CONFIG = 'custom_blog.settings';
  public const KEY = 'blog_restricted_to_staff';
  public const BUNDLE = 'blog';
  public const CATEGORY_VID = 'categoria_blog';
  public const TAG_VID = 'tags';
  public const VOCABULARIES = [self::CATEGORY_VID, self::TAG_VID];
  public const STAFF_ROLES = ['administrator', 'moderador'];
  public const CACHE_CONTEXTS = ['user.roles'];
  public const CACHE_TAGS = ['config:' . self::CONFIG];

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Qualquer valor diferente de FALSE mantém o Blog restrito.
   */
  public function isRestricted(): bool {
    return $this->configFactory->get(self::CONFIG)->get(self::KEY) !== FALSE;
  }

  public function isStaff(AccountInterface $account): bool {
    return array_intersect(self::STAFF_ROLES, $account->getRoles()) !== [];
  }

  public function canView(AccountInterface $account): bool {
    return !$this->isRestricted() || $this->isStaff($account);
  }

  public function access(AccountInterface $account): AccessResultInterface {
    return AccessResult::allowedIf($this->canView($account))
      ->addCacheableDependency($this->cacheability());
  }

  public function cacheability(): CacheableMetadata {
    return (new CacheableMetadata())
      ->setCacheContexts(self::CACHE_CONTEXTS)
      ->setCacheTags(self::CACHE_TAGS);
  }

}
