<?php

declare(strict_types=1);

namespace Drupal\Tests\custom_consent\Functional;

use Drupal\custom_consent\Controller\ConsentLogController;
use Drupal\Tests\BrowserTestBase;
use Psr\Http\Message\ResponseInterface;

/**
 * Contrato de POST /api/consentimento.
 *
 * @group custom_consent
 */
class ConsentLogEndpointTest extends BrowserTestBase {

  protected static $modules = ['custom_consent'];

  protected $defaultTheme = 'stark';

  private const UUID = '3f6c2b7e-9a1d-4c55-8f0e-2b6d1a9c7e10';

  protected function validBody(array $override = []): array {
    return $override + [
      'id' => self::UUID,
      'version' => '1.0',
      'action' => 'custom',
      'categories' => ['analytics' => TRUE, 'functional' => FALSE, 'marketing' => FALSE],
    ];
  }

  protected function post(string|array $body, array $headers = []): ResponseInterface {
    $headers += [
      'Content-Type' => 'application/json',
      'Origin' => rtrim($this->baseUrl, '/'),
    ];
    return $this->getHttpClient()->request('POST', $this->buildUrl('/api/consentimento'), [
      'headers' => $headers,
      'body' => is_array($body) ? json_encode($body) : $body,
      'http_errors' => FALSE,
    ]);
  }

  protected function rowCount(): int {
    return (int) \Drupal::database()->select('custom_consent_log')->countQuery()->execute()->fetchField();
  }

  protected function randomUuid(): string {
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
  }

  public function testValidPayloadIsStoredWithoutCookies(): void {
    $response = $this->post($this->validBody());
    $this->assertSame(204, $response->getStatusCode());
    $this->assertSame('', (string) $response->getBody());
    $this->assertFalse($response->hasHeader('Set-Cookie'));
    $this->assertStringContainsString('no-store', $response->getHeaderLine('Cache-Control'));
    $this->assertSame(1, $this->rowCount());

    $row = \Drupal::database()->select('custom_consent_log', 'l')->fields('l')->execute()->fetchAssoc();
    $this->assertSame(self::UUID, $row['consent_uuid']);
    $this->assertSame('custom', $row['action']);
    $this->assertSame('{"necessary":1,"analytics":1,"functional":0,"marketing":0}', $row['categories']);
  }

  public function testInvalidJsonAndSchemaReturn400(): void {
    $response = $this->post('{nao-e-json');
    $this->assertSame(400, $response->getStatusCode());
    $this->assertSame('{"error":"invalid_payload"}', (string) $response->getBody());
    $this->assertFalse($response->hasHeader('Set-Cookie'));

    $this->assertSame(400, $this->post($this->validBody(['extra' => 1]))->getStatusCode());
    $this->assertSame(400, $this->post($this->validBody(['action' => 'delete']))->getStatusCode());
    $this->assertSame(400, $this->post($this->validBody(['action' => 'accept_all']))->getStatusCode());
    $this->assertSame(0, $this->rowCount());
  }

  public function testExternalOriginReturns403(): void {
    $response = $this->post($this->validBody(), ['Origin' => 'https://evil.example']);
    $this->assertSame(403, $response->getStatusCode());
    $this->assertFalse($response->hasHeader('Set-Cookie'));

    // Sem Origin e sem Referer também é recusado.
    $response = $this->getHttpClient()->request('POST', $this->buildUrl('/api/consentimento'), [
      'headers' => ['Content-Type' => 'application/json'],
      'body' => json_encode($this->validBody()),
      'http_errors' => FALSE,
    ]);
    $this->assertSame(403, $response->getStatusCode());
    $this->assertSame(0, $this->rowCount());
  }

  public function testRefererIsAcceptedWhenOriginIsAbsent(): void {
    $response = $this->getHttpClient()->request('POST', $this->buildUrl('/api/consentimento'), [
      'headers' => ['Content-Type' => 'application/json', 'Referer' => $this->baseUrl . '/user/login'],
      'body' => json_encode($this->validBody()),
      'http_errors' => FALSE,
    ]);
    $this->assertSame(204, $response->getStatusCode());
  }

  public function testStaleVersionReturns409(): void {
    $response = $this->post($this->validBody(['version' => '0.9']));
    $this->assertSame(409, $response->getStatusCode());
    $this->assertSame('{"error":"stale_version"}', (string) $response->getBody());
    $this->assertSame(0, $this->rowCount());
  }

  public function testBodyTooLargeReturns413(): void {
    $response = $this->post(str_repeat('a', 2048));
    $this->assertSame(413, $response->getStatusCode());
    $this->assertFalse($response->hasHeader('Set-Cookie'));
  }

  public function testWrongContentTypeReturns415(): void {
    $response = $this->post(json_encode($this->validBody()), ['Content-Type' => 'text/plain']);
    $this->assertSame(415, $response->getStatusCode());
    $this->assertSame(0, $this->rowCount());
  }

  public function testGetIsNotAllowed(): void {
    $response = $this->getHttpClient()->request('GET', $this->buildUrl('/api/consentimento'), ['http_errors' => FALSE]);
    $this->assertSame(405, $response->getStatusCode());
  }

  public function testRateLimitPerIpReturns429OnThreeHundredFirstCall(): void {
    $limit = ConsentLogController::FLOOD_IP_LIMIT;
    $this->assertSame(300, $limit);
    for ($i = 1; $i <= $limit; $i++) {
      $response = $this->post($this->validBody(['id' => $this->randomUuid()]));
      $this->assertSame(204, $response->getStatusCode(), "Chamada $i");
    }
    $response = $this->post($this->validBody(['id' => $this->randomUuid()]));
    $this->assertSame(429, $response->getStatusCode());
    $this->assertSame('3600', $response->getHeaderLine('Retry-After'));
    $this->assertSame('{"error":"rate_limited"}', (string) $response->getBody());
    $this->assertFalse($response->hasHeader('Set-Cookie'));
    $this->assertSame($limit, $this->rowCount());
  }

  public function testRateLimitPerUuidReturns429OnEleventhCall(): void {
    for ($i = 1; $i <= 10; $i++) {
      $this->assertSame(204, $this->post($this->validBody())->getStatusCode(), "Chamada $i");
    }
    $this->assertSame(429, $this->post($this->validBody())->getStatusCode());
  }

}
