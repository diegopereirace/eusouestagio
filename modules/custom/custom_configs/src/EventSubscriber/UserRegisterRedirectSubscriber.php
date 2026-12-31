<?php

declare(strict_types=1);

namespace Drupal\custom_configs\EventSubscriber;

use Drupal\Core\Routing\LocalRedirectResponse;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Url;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Envia o registro nativo anônimo ao cadastro público de estudante.
 */
final class UserRegisterRedirectSubscriber implements EventSubscriberInterface {

  public function __construct(
    private readonly AccountProxyInterface $currentUser,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      KernelEvents::REQUEST => ['onRequest', 28],
    ];
  }

  public function onRequest(RequestEvent $event): void {
    if (!$event->isMainRequest() || $this->currentUser->isAuthenticated()) {
      return;
    }

    $request = $event->getRequest();
    if ($request->attributes->get('_route') !== 'user.register') {
      return;
    }

    $url = Url::fromRoute('custom_configs_users.candidato_registration')->toString();
    $event->setResponse(new LocalRedirectResponse($url));
  }

}
