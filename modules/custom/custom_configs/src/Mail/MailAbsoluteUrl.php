<?php

declare(strict_types=1);

namespace Drupal\custom_configs\Mail;

use Drupal\Core\Site\Settings;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Origem pública dos links enviados por e-mail.
 *
 * Em CLI/Drush o Drupal usa o host "default". Os CTAs precisam da URL
 * que o destinatário consegue abrir no navegador.
 */
final class MailAbsoluteUrl {

  public const PRODUCTION_BASE = 'https://eusouestagio.com.br';

  public const LOCAL_FALLBACK_PORT = '8082';

  public function __construct(
    private readonly RequestStack $requestStack,
  ) {}

  /**
   * Origem pública sem barra final.
   */
  public function baseUrl(): string {
    $request = $this->requestStack->getCurrentRequest();
    $request_host = '';
    $request_base = '';
    if ($request !== NULL) {
      $request_host = $request->getHost();
      $request_base = $request->getSchemeAndHttpHost() . $request->getBaseUrl();
    }

    $port = getenv('DRUPAL_HTTP_PORT');

    return self::resolveBaseUrl([
      'configured' => (string) Settings::get('mail_base_url', ''),
      'request_host' => $request_host,
      'request_base' => $request_base,
      'docker_local' => getenv('DRUPAL_DOCKER_LOCAL') === '1',
      'http_port' => is_string($port) ? $port : '',
    ]);
  }

  /**
   * @param array{configured?: string, request_host?: string, request_base?: string, docker_local?: bool, http_port?: string} $context
   */
  public static function resolveBaseUrl(array $context): string {
    $configured = self::normalizeBase((string) ($context['configured'] ?? ''));
    if ($configured !== '') {
      return $configured;
    }

    $request_host = strtolower(trim((string) ($context['request_host'] ?? '')));
    $request_base = self::normalizeBase((string) ($context['request_base'] ?? ''));
    if ($request_base !== '' && !self::hostIsUnusable($request_host)) {
      return $request_base;
    }

    if (!empty($context['docker_local'])) {
      $port = trim((string) ($context['http_port'] ?? ''));
      if ($port === '' || preg_match('/^\d+$/', $port) !== 1) {
        $port = self::LOCAL_FALLBACK_PORT;
      }
      return 'http://localhost:' . $port;
    }

    return self::PRODUCTION_BASE;
  }

  public function fromRoute(string $route_name, array $parameters = [], array $options = []): string {
    $options['absolute'] = FALSE;
    return $this->absolute(Url::fromRoute($route_name, $parameters, $options)->toString());
  }

  public function fromInternalPath(string $path): string {
    return $this->absolute(Url::fromUserInput($path)->toString());
  }

  public function fromUrl(Url $url): string {
    $clone = clone $url;
    return $this->absolute($clone->setAbsolute(FALSE)->toString());
  }

  public function absolute(string $path_or_url): string {
    return self::rewriteUrl($path_or_url, $this->baseUrl());
  }

  public function rewrite(string $url): string {
    return self::rewriteUrl($url, $this->baseUrl());
  }

  public function rewriteHtml(string $html): string {
    return self::rewriteHtmlOrigins($html, $this->baseUrl());
  }

  public static function rewriteUrl(string $url, string $base): string {
    $url = trim($url);
    $base = self::normalizeBase($base);
    if ($url === '' || $base === '') {
      return $url;
    }

    if (str_starts_with($url, '/')) {
      return $base . $url;
    }

    $parts = parse_url($url);
    if (!is_array($parts)) {
      return $url;
    }

    $host = strtolower((string) ($parts['host'] ?? ''));
    if ($host !== '' && !self::hostIsUnusable($host)) {
      return $url;
    }

    if ($host === '' && !isset($parts['scheme'])) {
      return $url;
    }

    $path = (string) ($parts['path'] ?? '/');
    if ($path === '') {
      $path = '/';
    }
    $query = isset($parts['query']) ? '?' . $parts['query'] : '';
    $fragment = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';

    return $base . $path . $query . $fragment;
  }

  public static function rewriteHtmlOrigins(string $html, string $base): string {
    $base = self::normalizeBase($base);
    if ($html === '' || $base === '') {
      return $html;
    }

    $rewritten = preg_replace('#https?://default(?::\d+)?#i', $base, $html);
    return is_string($rewritten) ? $rewritten : $html;
  }

  public static function hostIsUnusable(string $host): bool {
    $host = strtolower(trim($host));
    return $host === '' || $host === 'default';
  }

  private static function normalizeBase(string $base): string {
    $base = trim($base);
    if ($base === '' || preg_match('#^https?://#i', $base) !== 1) {
      return '';
    }
    $host = parse_url($base, PHP_URL_HOST);
    if (!is_string($host) || self::hostIsUnusable($host)) {
      return '';
    }
    return rtrim($base, '/');
  }

}
