<?php

declare(strict_types=1);

namespace Drupal\Tests\custom_configs\Unit;

use Drupal\custom_configs\Mail\MailAbsoluteUrl;
use Drupal\Tests\UnitTestCase;

/**
 * @coversDefaultClass \Drupal\custom_configs\Mail\MailAbsoluteUrl
 * @group custom_configs
 */
class MailAbsoluteUrlTest extends UnitTestCase {

  /**
   * @covers ::resolveBaseUrl
   */
  public function testConfiguredBaseWins(): void {
    $base = MailAbsoluteUrl::resolveBaseUrl([
      'configured' => 'http://localhost:8082/',
      'request_host' => 'default',
      'request_base' => 'http://default',
      'docker_local' => TRUE,
      'http_port' => '8082',
    ]);
    $this->assertSame('http://localhost:8082', $base);
  }

  /**
   * @covers ::resolveBaseUrl
   */
  public function testCliDefaultFallsBackToLocalhost(): void {
    $base = MailAbsoluteUrl::resolveBaseUrl([
      'configured' => '',
      'request_host' => 'default',
      'request_base' => 'http://default',
      'docker_local' => TRUE,
      'http_port' => '',
    ]);
    $this->assertSame('http://localhost:8082', $base);
  }

  /**
   * @covers ::resolveBaseUrl
   */
  public function testCliDefaultFallsBackToProduction(): void {
    $base = MailAbsoluteUrl::resolveBaseUrl([
      'configured' => '',
      'request_host' => 'default',
      'request_base' => 'http://default',
      'docker_local' => FALSE,
      'http_port' => '',
    ]);
    $this->assertSame('https://eusouestagio.com.br', $base);
  }

  /**
   * @covers ::resolveBaseUrl
   */
  public function testUsableRequestHostIsKept(): void {
    $base = MailAbsoluteUrl::resolveBaseUrl([
      'configured' => '',
      'request_host' => 'localhost',
      'request_base' => 'http://localhost:8082',
      'docker_local' => TRUE,
      'http_port' => '8082',
    ]);
    $this->assertSame('http://localhost:8082', $base);
  }

  /**
   * @covers ::rewriteUrl
   */
  public function testRewriteReplacesDefaultHostAndKeepsPath(): void {
    $url = MailAbsoluteUrl::rewriteUrl(
      'http://default/painel/moderador/estudantes/51',
      'http://localhost:8082',
    );
    $this->assertSame('http://localhost:8082/painel/moderador/estudantes/51', $url);
  }

  /**
   * @covers ::rewriteUrl
   */
  public function testRewriteKeepsQueryOnPasswordReset(): void {
    $url = MailAbsoluteUrl::rewriteUrl(
      'http://default/user/reset/51/123/abcdef?destination=/painel',
      'https://eusouestagio.com.br',
    );
    $this->assertSame('https://eusouestagio.com.br/user/reset/51/123/abcdef?destination=/painel', $url);
  }

  /**
   * @covers ::rewriteHtmlOrigins
   */
  public function testHtmlRewriteFixesEnvelopeAndCta(): void {
    $html = '<a href="http://default/">home</a><a href="http://default/painel/moderador/estudantes/51">ficha</a>';
    $fixed = MailAbsoluteUrl::rewriteHtmlOrigins($html, 'http://localhost:8082');
    $this->assertSame(
      '<a href="http://localhost:8082/">home</a><a href="http://localhost:8082/painel/moderador/estudantes/51">ficha</a>',
      $fixed,
    );
  }

}
