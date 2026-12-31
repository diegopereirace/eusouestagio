<?php

declare(strict_types=1);

namespace Drupal\custom_configs_users\EventSubscriber;

use Drupal\Core\Session\AccountProxyInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Cadastro parcial não bloqueia mais a navegação do estudante.
 */
final class EstudanteCadastroIncompletoSubscriber implements EventSubscriberInterface {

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
    // Feature 088: RG, curso ou matrícula vazios deixam de prender o estudante.
  }

}
