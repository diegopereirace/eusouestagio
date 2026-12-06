<?php

declare(strict_types=1);

namespace Drupal\Tests\custom_consent\Functional;

use Drupal\Tests\BrowserTestBase;

/**
 * O cache anônimo não pode variar pelo cookie de consentimento (FR-013).
 *
 * @group custom_consent
 */
class ConsentPageCacheTest extends BrowserTestBase {

  protected static $modules = ['custom_consent', 'page_cache'];

  protected $defaultTheme = 'stark';

  protected function setUp(): void {
    parent::setUp();
    $this->config('system.performance')->set('cache.page.max_age', 300)->save();
    $this->setContainerParameter('http.response.debug_cacheability_headers', TRUE);
    $this->rebuildContainer();
  }

  public function testAnonymousPageIsIdenticalWithAndWithoutConsentCookie(): void {
    $path = '/user/login';

    $this->drupalGet($path);
    $without_cookie = $this->getSession()->getPage()->getContent();
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'MISS');
    $this->assertSession()->responseHeaderNotContains('X-Drupal-Cache-Contexts', 'cookies');
    $this->assertStringContainsString('customConsent', $without_cookie);

    $consent = rawurlencode(json_encode([
      'id' => '3f6c2b7e-9a1d-4c55-8f0e-2b6d1a9c7e10',
      'v' => '1.0',
      'ts' => 1796563876,
      'c' => ['analytics' => 1, 'functional' => 0, 'marketing' => 0],
    ]));
    $this->getSession()->setCookie('ese_consent', $consent);

    $this->drupalGet($path);
    $with_cookie = $this->getSession()->getPage()->getContent();

    // A mesma entrada de cache atende com e sem o cookie: mesmo corpo e HIT.
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'HIT');
    $this->assertSame($without_cookie, $with_cookie);
    $this->assertSession()->responseHeaderNotContains('X-Drupal-Cache-Contexts', 'cookies');
  }

  public function testNoCookieCacheContextIsAddedByTheModule(): void {
    $this->drupalGet('/user/login');
    $contexts = $this->getSession()->getResponseHeader('X-Drupal-Cache-Contexts') ?? '';
    $this->assertStringNotContainsString('cookies:ese_consent', $contexts);
    $this->assertStringNotContainsString('cookies', $contexts);
  }

}
