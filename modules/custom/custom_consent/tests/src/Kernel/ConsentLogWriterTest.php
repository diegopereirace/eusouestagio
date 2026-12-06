<?php

declare(strict_types=1);

namespace Drupal\Tests\custom_consent\Kernel;

use Drupal\KernelTests\KernelTestBase;

/**
 * @coversDefaultClass \Drupal\custom_consent\ConsentLogWriter
 * @group custom_consent
 */
class ConsentLogWriterTest extends KernelTestBase {

  protected static $modules = ['custom_consent'];

  protected function setUp(): void {
    parent::setUp();
    $this->installSchema('custom_consent', ['custom_consent_log']);
    $this->installConfig(['custom_consent']);
  }

  /**
   * @covers ::insert
   */
  public function testInsertStoresOnlyMinimizedColumns(): void {
    $writer = $this->container->get('custom_consent.log_writer');
    $writer->insert([
      'id' => '3f6c2b7e-9a1d-4c55-8f0e-2b6d1a9c7e10',
      'version' => '1.0',
      'action' => 'custom',
      'categories' => ['analytics' => TRUE, 'functional' => FALSE, 'marketing' => TRUE],
    ]);

    $database = $this->container->get('database');
    $row = $database->select('custom_consent_log', 'l')->fields('l')->execute()->fetchAssoc();

    $this->assertSame(['id', 'consent_uuid', 'policy_version', 'action', 'categories', 'created'], array_keys($row));
    $this->assertSame('3f6c2b7e-9a1d-4c55-8f0e-2b6d1a9c7e10', $row['consent_uuid']);
    $this->assertSame('1.0', $row['policy_version']);
    $this->assertSame('custom', $row['action']);
    $this->assertSame(
      ['necessary' => 1, 'analytics' => 1, 'functional' => 0, 'marketing' => 1],
      json_decode($row['categories'], TRUE),
    );
    $this->assertEqualsWithDelta(\Drupal::time()->getRequestTime(), (int) $row['created'], 5);

    // O esquema não tem colunas de identificação.
    foreach (['ip', 'user_agent', 'uid', 'referrer', 'email'] as $forbidden) {
      $this->assertFalse($database->schema()->fieldExists('custom_consent_log', $forbidden), $forbidden);
    }
  }

  /**
   * @covers ::purge
   */
  public function testPurgeRemovesRowsOlderThanRetention(): void {
    $database = $this->container->get('database');
    $now = \Drupal::time()->getRequestTime();
    $retention_months = (int) $this->config('custom_consent.settings')->get('log_retention_months');
    $old = $now - (($retention_months + 2) * 31 * 86400);
    $recent = $now - (30 * 86400);

    foreach ([$old, $old - 100, $recent] as $created) {
      $database->insert('custom_consent_log')->fields([
        'consent_uuid' => '3f6c2b7e-9a1d-4c55-8f0e-2b6d1a9c7e10',
        'policy_version' => '1.0',
        'action' => 'accept_all',
        'categories' => '{}',
        'created' => $created,
      ])->execute();
    }

    $removed = $this->container->get('custom_consent.log_writer')->purge();

    $this->assertSame(2, $removed);
    $remaining = $database->select('custom_consent_log', 'l')->fields('l', ['created'])->execute()->fetchCol();
    $this->assertSame([(string) $recent], array_map('strval', $remaining));
  }

}
