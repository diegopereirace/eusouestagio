<?php

declare(strict_types=1);

namespace Drupal\Tests\custom_consent\Unit;

use Drupal\custom_consent\ConsentPayloadValidator;
use Drupal\Tests\UnitTestCase;

/**
 * @coversDefaultClass \Drupal\custom_consent\ConsentPayloadValidator
 * @group custom_consent
 */
class ConsentPayloadValidatorTest extends UnitTestCase {

  private const UUID = '3f6c2b7e-9a1d-4c55-8f0e-2b6d1a9c7e10';

  protected function payload(array $override = []): array {
    return $override + [
      'id' => self::UUID,
      'version' => '1.0',
      'action' => 'custom',
      'categories' => ['analytics' => TRUE, 'functional' => FALSE, 'marketing' => FALSE],
    ];
  }

  /**
   * @covers ::validate
   * @dataProvider validProvider
   */
  public function testValidPayloads(array $payload): void {
    $this->assertSame(ConsentPayloadValidator::OK, (new ConsentPayloadValidator())->validate($payload, '1.0'));
  }

  public static function validProvider(): array {
    $all = ['analytics' => TRUE, 'functional' => TRUE, 'marketing' => TRUE];
    $none = ['analytics' => FALSE, 'functional' => FALSE, 'marketing' => FALSE];
    $base = ['id' => self::UUID, 'version' => '1.0'];
    return [
      'custom parcial' => [$base + ['action' => 'custom', 'categories' => ['analytics' => TRUE, 'functional' => FALSE, 'marketing' => FALSE]]],
      'custom todas' => [$base + ['action' => 'custom', 'categories' => $all]],
      'custom nenhuma' => [$base + ['action' => 'custom', 'categories' => $none]],
      'accept_all' => [$base + ['action' => 'accept_all', 'categories' => $all]],
      'reject_non_essential' => [$base + ['action' => 'reject_non_essential', 'categories' => $none]],
      'revoke parcial' => [$base + ['action' => 'revoke', 'categories' => ['analytics' => FALSE, 'functional' => TRUE, 'marketing' => FALSE]]],
      'revoke nenhuma' => [$base + ['action' => 'revoke', 'categories' => $none]],
    ];
  }

  /**
   * @covers ::validate
   * @dataProvider invalidProvider
   */
  public function testInvalidPayloads(mixed $payload): void {
    $this->assertSame(ConsentPayloadValidator::INVALID, (new ConsentPayloadValidator())->validate($payload, '1.0'));
  }

  public static function invalidProvider(): array {
    $base = [
      'id' => self::UUID,
      'version' => '1.0',
      'action' => 'custom',
      'categories' => ['analytics' => TRUE, 'functional' => FALSE, 'marketing' => FALSE],
    ];
    $all = ['analytics' => TRUE, 'functional' => TRUE, 'marketing' => TRUE];
    $none = ['analytics' => FALSE, 'functional' => FALSE, 'marketing' => FALSE];
    return [
      'não é array' => ['texto'],
      'lista' => [[1, 2]],
      'vazio' => [[]],
      'campo extra' => [$base + ['extra' => 'x']],
      'sem id' => [array_diff_key($base, ['id' => 1])],
      'uuid inválido' => [['id' => 'abc'] + $base],
      'uuid v1' => [['id' => '3f6c2b7e-9a1d-1c55-8f0e-2b6d1a9c7e10'] + $base],
      'versão em formato inválido' => [['version' => 'abc'] + $base],
      'versão não string' => [['version' => 1.0] + $base],
      'ação fora do enum' => [['action' => 'delete'] + $base],
      'categorias com necessary' => [['categories' => $all + ['necessary' => TRUE]] + $base],
      'categoria faltando' => [['categories' => ['analytics' => TRUE, 'functional' => FALSE]] + $base],
      'categoria não booleana' => [['categories' => ['analytics' => 1, 'functional' => 0, 'marketing' => 0]] + $base],
      'categorias lista' => [['categories' => [TRUE, FALSE, FALSE]] + $base],
      'accept_all incoerente' => [['action' => 'accept_all', 'categories' => $none] + $base],
      'reject incoerente' => [['action' => 'reject_non_essential', 'categories' => $all] + $base],
      'revoke com as três true' => [['action' => 'revoke', 'categories' => $all] + $base],
    ];
  }

  /**
   * @covers ::validate
   */
  public function testStaleVersion(): void {
    $validator = new ConsentPayloadValidator();
    $this->assertSame(ConsentPayloadValidator::STALE_VERSION, $validator->validate($this->payload(), '1.1'));
  }

  /**
   * Esquema inválido vence versão antiga (400 antes de 409).
   *
   * @covers ::validate
   */
  public function testInvalidBeatsStale(): void {
    $payload = $this->payload(['action' => 'nope']);
    $this->assertSame(ConsentPayloadValidator::INVALID, (new ConsentPayloadValidator())->validate($payload, '1.1'));
  }

}
