<?php

declare(strict_types=1);

namespace Drupal\custom_configs_users\EventSubscriber;

use Drupal\Core\Routing\LocalRedirectResponse;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Url;
use Drupal\custom_configs_users\EstudanteCadastroObrigatorio;
use Drupal\user\Entity\User;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Mantém o estudante no perfil enquanto curso, RG ou matrícula estiverem vazios.
 */
final class EstudanteCadastroIncompletoSubscriber implements EventSubscriberInterface {

  /**
   * @var list<string>
   */
  private const ALLOWED_ROUTES = [
    'custom_panel.painel_estudante_perfil',
    'custom_configs_users.candidato_alterar_senha',
    'user.logout',
    'user.logout.http',
    'user.login',
    'user.pass',
    'user.reset',
    'user.reset.login',
    'user.reset.form',
    'system.ajax',
    'system.csrftoken',
  ];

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
    if (!$event->isMainRequest()) {
      return;
    }

    $request = $event->getRequest();
    if (!$request->isMethod('GET') && !$request->isMethod('HEAD') && !$request->isMethod('POST')) {
      return;
    }

    if (!$this->currentUser->isAuthenticated()) {
      return;
    }

    $route = (string) $request->attributes->get('_route', '');
    if ($route === '' || in_array($route, self::ALLOWED_ROUTES, TRUE)) {
      return;
    }

    $path = $request->getPathInfo();
    if (str_starts_with($path, '/user/logout') || str_starts_with($path, '/user/reset')) {
      return;
    }

    $user = User::load((int) $this->currentUser->id());
    if (!EstudanteCadastroObrigatorio::isIncomplete($user)) {
      return;
    }

    $url = Url::fromRoute('custom_panel.painel_estudante_perfil')->toString();
    $response = new LocalRedirectResponse($url);
    $response->getCacheableMetadata()
      ->setCacheMaxAge(0)
      ->addCacheContexts(['user', 'session']);
    $event->setResponse($response);
  }

}
