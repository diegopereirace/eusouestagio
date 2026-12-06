<?php

declare(strict_types=1);

namespace Drupal\Tests\custom_consent\Functional;

use Drupal\Tests\BrowserTestBase;

/**
 * Formulário administrativo de consentimento.
 *
 * @group custom_consent
 */
class ConsentSettingsFormTest extends BrowserTestBase {

  protected static $modules = ['custom_consent', 'page_cache'];

  protected $defaultTheme = 'stark';

  private const PATH = '/admin/config/system/custom-consent';

  public function testAccessRequiresPermission(): void {
    $this->drupalGet(self::PATH);
    $this->assertSession()->statusCodeEquals(403);

    $this->drupalLogin($this->drupalCreateUser(['access administration pages']));
    $this->drupalGet(self::PATH);
    $this->assertSession()->statusCodeEquals(403);

    $this->drupalLogin($this->drupalCreateUser(['administer custom consent']));
    $this->drupalGet(self::PATH);
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->fieldValueEquals('policy_version', '1.0');
  }

  public function testInvalidValuesAreRejected(): void {
    $this->drupalLogin($this->drupalCreateUser(['administer custom consent']));

    $this->drupalGet(self::PATH);
    $this->submitForm(['policy_version' => 'versao-um'], 'Save configuration');
    $this->assertSession()->pageTextContains('A versão deve seguir o formato');
    $this->assertSame('1.0', $this->config('custom_consent.settings')->get('policy_version'));

    $this->submitForm(['privacy_url' => 'https://externo.example/x'], 'Save configuration');
    $this->assertSession()->pageTextContains('caminho interno');

    $this->submitForm(['categories[analytics][services]' => 'apenas|tres|campos'], 'Save configuration');
    $this->assertSession()->pageTextContains('mínimo de 4 campos');
  }

  public function testEditedTextAppearsOnPublicPageAndPersists(): void {
    // Aquece o cache anônimo antes da edição.
    $this->drupalGet('/user/login');
    $this->assertSession()->responseContains('Sua privacidade importa');

    $admin = $this->drupalCreateUser(['administer custom consent']);
    $this->drupalLogin($admin);
    $this->drupalGet(self::PATH);
    $this->submitForm([
      'policy_version' => '1.1',
      'texts[banner_title]' => 'Título editado no admin',
      'categories[analytics][services]' => 'Google Analytics|Google|Medir uso|2 anos|_ga*, _gid',
    ], 'Save configuration');
    $this->assertSession()->pageTextContains('The configuration options have been saved.');

    $config = $this->config('custom_consent.settings');
    $this->assertSame('1.1', $config->get('policy_version'));
    $this->assertSame('Título editado no admin', $config->get('texts.banner_title'));
    $this->assertSame('Google Analytics', $config->get('categories.analytics.services.0.name'));
    $this->assertSame('_ga*, _gid', $config->get('categories.analytics.services.0.cookie_pattern'));
    // As categorias continuam fixas (4) e `necessary` preserva os serviços.
    $this->assertNotEmpty($config->get('categories.necessary.services'));

    $this->drupalLogout();
    $this->drupalGet('/user/login');
    $this->assertSession()->responseContains('Título editado no admin');
    $this->assertSession()->responseNotContains('Sua privacidade importa');
  }

}
