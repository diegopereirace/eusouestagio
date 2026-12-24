<?php

declare(strict_types=1);

namespace Drupal\custom_configs\Routing;

use Drupal\Core\Routing\RouteSubscriberBase;
use Drupal\custom_configs\Controller\SafeDbLogController;
use Symfony\Component\Routing\RouteCollection;

/**
 * Usa o controller do dblog que sanitiza placeholders na leitura.
 */
final class DblogRouteSubscriber extends RouteSubscriberBase {

  /**
   * {@inheritdoc}
   */
  protected function alterRoutes(RouteCollection $collection): void {
    $map = [
      'dblog.overview' => SafeDbLogController::class . '::overview',
      'dblog.event' => SafeDbLogController::class . '::eventDetails',
      'dblog.page_not_found' => SafeDbLogController::class . '::topLogMessages',
      'dblog.access_denied' => SafeDbLogController::class . '::topLogMessages',
      'dblog.search' => SafeDbLogController::class . '::topLogMessages',
    ];
    foreach ($map as $name => $controller) {
      $route = $collection->get($name);
      if ($route) {
        $route->setDefault('_controller', $controller);
      }
    }
  }

}
