<?php

declare(strict_types=1);

namespace Drupal\custom_configs\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Entrega o service worker com escopo no site inteiro.
 */
final class RecaptchaLoginSwController extends ControllerBase {

  /**
   * Retorna o JavaScript do service worker.
   */
  public function script(): Response {
    $relative = \Drupal::service('extension.list.module')->getPath('custom_configs') . '/js/recaptcha-login-sw.js';
    $path = DRUPAL_ROOT . '/' . $relative;
    $contents = is_readable($path) ? (string) file_get_contents($path) : '';

    \Drupal::service('page_cache_kill_switch')->trigger();

    $response = new Response($contents, Response::HTTP_OK, [
      'Content-Type' => 'application/javascript; charset=utf-8',
      'Cache-Control' => 'no-cache, must-revalidate',
      'Service-Worker-Allowed' => '/',
    ]);
    $response->setPrivate();
    $response->setMaxAge(0);

    return $response;
  }

}
