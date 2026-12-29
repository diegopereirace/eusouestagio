<?php

declare(strict_types=1);

namespace Drupal\custom_configs_users\EventSubscriber;

use Drupal\custom_configs_users\CadastroAdaptacaoMailer;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Dispara o aviso enfileirado no primeiro request após o deploy.
 */
final class CadastroAdaptacaoMailSubscriber implements EventSubscriberInterface {

  public function __construct(
    private readonly CadastroAdaptacaoMailer $mailer,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      KernelEvents::REQUEST => ['onRequest', 0],
    ];
  }

  public function onRequest(RequestEvent $event): void {
    if (!$event->isMainRequest()) {
      return;
    }
    $this->mailer->processPending();
  }

}
