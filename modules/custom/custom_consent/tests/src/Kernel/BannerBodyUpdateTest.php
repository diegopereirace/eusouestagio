<?php

declare(strict_types=1);

namespace Drupal\Tests\custom_consent\Kernel;

use Drupal\KernelTests\KernelTestBase;

/**
 * Idempotência e preservação editorial de custom_configs_update_11108().
 *
 * @group custom_consent
 */
class BannerBodyUpdateTest extends KernelTestBase {

  protected static $modules = ['custom_consent'];

  private const OLD = 'Usamos cookies estritamente necessários para o funcionamento do portal. Os demais (desempenho, funcionais e marketing) só são ativados se você permitir. Você pode mudar de ideia a qualquer momento pelo rodapé.';
  private const NEW = 'Usamos cookies essenciais para o portal funcionar. Os demais só são ativados com a sua permissão, e você pode mudar de ideia a qualquer momento pelo rodapé.';

  protected function setUp(): void {
    parent::setUp();
    $this->installSchema('custom_consent', ['custom_consent_log']);
    $this->installConfig(['custom_consent']);
    require_once DRUPAL_ROOT . '/modules/custom/custom_configs/custom_configs.install';
  }

  protected function body(): string {
    return (string) $this->config('custom_consent.settings')->get('texts.banner_body');
  }

  protected function setBody(string $value): void {
    $this->config('custom_consent.settings')->set('texts.banner_body', $value)->save();
  }

  public function testReplacesOldDefaultText(): void {
    $this->setBody(self::OLD);
    custom_configs_update_11108();
    $this->assertSame(self::NEW, $this->body());
  }

  public function testReplacesEmptyText(): void {
    $this->setBody('');
    custom_configs_update_11108();
    $this->assertSame(self::NEW, $this->body());
  }

  public function testAlreadyUpdatedIsNoOp(): void {
    $this->setBody(self::NEW);
    $message = custom_configs_update_11108();
    $this->assertSame(self::NEW, $this->body());
    $this->assertStringContainsString('já está atualizado', $message);
  }

  public function testEditorialEditIsPreserved(): void {
    $custom = 'Texto editado pelo jurídico.';
    $this->setBody($custom);
    $message = custom_configs_update_11108();
    $this->assertSame($custom, $this->body());
    $this->assertStringContainsString('NÃO foi aplicado', $message);
  }

  public function testReexecutionIsIdempotent(): void {
    $this->setBody(self::OLD);
    custom_configs_update_11108();
    custom_configs_update_11108();
    $this->assertSame(self::NEW, $this->body());
  }

}
