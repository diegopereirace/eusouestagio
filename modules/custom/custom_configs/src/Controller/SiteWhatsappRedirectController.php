<?php

declare(strict_types=1);

namespace Drupal\custom_configs\Controller;

use Drupal\custom_configs\WhatsappNumber;
use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpFoundation\TrustedRedirectResponse;

/**
 * Redireciona /go/whatsapp para o wa.me configurado no site.
 */
final class SiteWhatsappRedirectController extends ControllerBase {

  public function __construct(
    private readonly WhatsappNumber $whatsappNumber,
  ) {}

  public static function create($container): self {
    return new self(
      $container->get('custom_configs.whatsapp_number'),
    );
  }

  public function redirectToWhatsapp(): Response {
    $url = $this->whatsappNumber->getUrl();
    if ($url === '') {
      throw new NotFoundHttpException();
    }
    return new TrustedRedirectResponse($url, Response::HTTP_FOUND);
  }

}