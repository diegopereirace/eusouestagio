<?php

declare(strict_types=1);

namespace Drupal\Tests\custom_configs\Unit;

use Drupal\custom_configs\Logger\WatchdogPlaceholderSanitizer;
use Drupal\Tests\UnitTestCase;

/**
 * @coversDefaultClass \Drupal\custom_configs\Logger\WatchdogPlaceholderSanitizer
 * @group custom_configs
 */
class WatchdogPlaceholderSanitizerTest extends UnitTestCase {

  /**
   * @covers ::sanitizeContext
   */
  public function testNullPlaceholderBecomesEmptyString(): void {
    $context = [
      'channel' => 'reCAPTCHA web service',
      '@error' => NULL,
    ];
    $sanitized = WatchdogPlaceholderSanitizer::sanitizeContext($context);
    $this->assertSame('NULL', $sanitized['@error']);
    $this->assertSame('reCAPTCHA web service', $sanitized['channel']);
  }

  /**
   * @covers ::sanitizeVariables
   */
  public function testVariablesNeedRepairDetectsNull(): void {
    $variables = ['@error' => NULL];
    $this->assertTrue(WatchdogPlaceholderSanitizer::variablesNeedRepair($variables));
    $fixed = WatchdogPlaceholderSanitizer::sanitizeVariables($variables);
    $this->assertSame(['@error' => 'NULL'], $fixed);
    $this->assertFalse(WatchdogPlaceholderSanitizer::variablesNeedRepair($fixed));
  }

  /**
   * @covers ::sanitizeValue
   */
  public function testKeepsStringsAndCastsScalars(): void {
    $this->assertSame('ok', WatchdogPlaceholderSanitizer::sanitizeValue('ok'));
    $this->assertSame('12', WatchdogPlaceholderSanitizer::sanitizeValue(12));
    $this->assertSame('1', WatchdogPlaceholderSanitizer::sanitizeValue(TRUE));
    $this->assertSame('', WatchdogPlaceholderSanitizer::sanitizeValue(['x']));
  }

}
