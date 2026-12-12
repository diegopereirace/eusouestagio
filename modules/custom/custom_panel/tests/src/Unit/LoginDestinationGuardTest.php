<?php

declare(strict_types=1);

namespace Drupal\Tests\custom_panel\Unit;

use Drupal\custom_panel\LoginDestinationGuard;
use Drupal\Tests\UnitTestCase;

/**
 * @coversDefaultClass \Drupal\custom_panel\LoginDestinationGuard
 * @group custom_panel
 */
class LoginDestinationGuardTest extends UnitTestCase {

  private const BASE = 'https://eusouestagio.local/';

  /**
   * @covers ::shouldHonour
   * @dataProvider providerDestinations
   */
  public function testShouldHonour(string $destination, bool $expected): void {
    $this->assertSame(
      $expected,
      LoginDestinationGuard::shouldHonour($destination, self::BASE),
    );
  }

  /**
   * @return array<string, array{0: string, 1: bool}>
   */
  public static function providerDestinations(): array {
    return [
      'empty' => ['', FALSE],
      'whitespace' => ['   ', FALSE],
      'relative path' => ['/vagas', TRUE],
      'relative with query' => ['/painel?tab=1', TRUE],
      'same host absolute' => ['https://eusouestagio.local/vagas', TRUE],
      'same host with path base' => ['https://eusouestagio.local/user', TRUE],
      'external evil' => ['https://evil.example/phish', FALSE],
      'protocol relative external' => ['//evil.example/x', FALSE],
    ];
  }

}
