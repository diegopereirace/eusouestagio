<?php

declare(strict_types=1);

namespace Drupal\custom_consent\Controller;

use Drupal\Component\Utility\Crypt;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Flood\FloodInterface;
use Drupal\Core\PrivateKey;
use Drupal\Core\Site\Settings;
use Drupal\custom_consent\ConsentLogWriter;
use Drupal\custom_consent\ConsentPayloadValidator;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Receptor do comprovante de consentimento (POST /api/consentimento).
 *
 * Contrato: specs/074-lgpd-consentimento-cookies/contracts/consent-log-endpoint.md.
 */
class ConsentLogController extends ControllerBase {

  public const MAX_BODY_BYTES = 1024;
  public const FLOOD_WINDOW = 3600;
  // Teto alto de propósito: escolas, empresas e proxies reversos concentram
  // muitos visitantes legítimos em um único IP. O freio fino é por UUID.
  public const FLOOD_IP_LIMIT = 300;
  public const FLOOD_UUID_LIMIT = 10;
  public const FLOOD_IP_EVENT = 'custom_consent.log';
  public const FLOOD_UUID_EVENT = 'custom_consent.log_uuid';

  public function __construct(
    protected ConsentPayloadValidator $validator,
    protected ConsentLogWriter $writer,
    protected FloodInterface $flood,
    protected PrivateKey $privateKey,
    ConfigFactoryInterface $config_factory,
  ) {
    $this->configFactory = $config_factory;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('custom_consent.payload_validator'),
      $container->get('custom_consent.log_writer'),
      $container->get('flood'),
      $container->get('private_key'),
      $container->get('config.factory'),
    );
  }

  /**
   * Recebe e grava um comprovante minimizado.
   */
  public function log(Request $request): Response {
    // 1. Tamanho (413).
    $declared = $request->headers->get('Content-Length');
    $body = $request->getContent();
    if (($declared !== NULL && (int) $declared > self::MAX_BODY_BYTES) || strlen($body) > self::MAX_BODY_BYTES) {
      return $this->error('payload_too_large', 413);
    }

    // 2. Content-Type (415).
    $content_type = strtolower(trim(explode(';', (string) $request->headers->get('Content-Type'))[0]));
    if ($content_type !== 'application/json') {
      return $this->error('unsupported_media_type', 415);
    }

    // 3. Origin / Referer do mesmo host (403).
    if (!$this->isSameHost($request)) {
      return $this->error('forbidden', 403);
    }

    // 4. JSON (400).
    try {
      $payload = json_decode($body, TRUE, 4, JSON_THROW_ON_ERROR);
    }
    catch (\JsonException) {
      return $this->error('invalid_payload', 400);
    }

    // 5. Esquema e 6. versão (400 / 409).
    $version = (string) $this->config('custom_consent.settings')->get('policy_version');
    $result = $this->validator->validate($payload, $version);
    if ($result === ConsentPayloadValidator::INVALID) {
      return $this->error('invalid_payload', 400);
    }
    if ($result === ConsentPayloadValidator::STALE_VERSION) {
      return $this->error('stale_version', 409);
    }

    // 7. Flood: IP pseudonimizado (HMAC) e UUID do consentimento.
    $ip_id = $this->pseudonymize((string) $request->getClientIp());
    if (!$this->flood->isAllowed(self::FLOOD_IP_EVENT, self::FLOOD_IP_LIMIT, self::FLOOD_WINDOW, $ip_id)
      || !$this->flood->isAllowed(self::FLOOD_UUID_EVENT, self::FLOOD_UUID_LIMIT, self::FLOOD_WINDOW, $payload['id'])) {
      $response = $this->error('rate_limited', 429);
      $response->headers->set('Retry-After', (string) self::FLOOD_WINDOW);
      return $response;
    }
    $this->flood->register(self::FLOOD_IP_EVENT, self::FLOOD_WINDOW, $ip_id);
    $this->flood->register(self::FLOOD_UUID_EVENT, self::FLOOD_WINDOW, $payload['id']);

    // 8. Gravação (204).
    $this->writer->insert($payload);

    return $this->respond(new Response('', 204));
  }

  /**
   * Origin (ou Referer, se ausente) deve ter o mesmo host da requisição.
   */
  protected function isSameHost(Request $request): bool {
    $source = $request->headers->get('Origin');
    if ($source === NULL || $source === '' || $source === 'null') {
      $source = $request->headers->get('Referer');
    }
    if ($source === NULL || $source === '') {
      return FALSE;
    }
    $host = parse_url($source, PHP_URL_HOST);
    return is_string($host) && strcasecmp($host, $request->getHost()) === 0;
  }

  /**
   * Identificador do IP sem armazenar o IP (HMAC com segredo do site).
   */
  protected function pseudonymize(string $ip): string {
    return Crypt::hmacBase64($ip, $this->privateKey->get() . Settings::getHashSalt());
  }

  /**
   * Resposta de erro sem detalhes internos.
   */
  protected function error(string $code, int $status): JsonResponse {
    return $this->respond(new JsonResponse(['error' => $code], $status));
  }

  /**
   * Aplica cabeçalhos de não-cache e remove qualquer cookie.
   */
  protected function respond(Response $response): Response {
    $response->headers->set('Cache-Control', 'no-store, private');
    foreach ($response->headers->getCookies() as $cookie) {
      $response->headers->removeCookie($cookie->getName(), $cookie->getPath(), $cookie->getDomain());
    }
    return $response;
  }

}
