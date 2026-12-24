<?php

declare(strict_types=1);

namespace Drupal\custom_configs;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;
use Drupal\custom_configs\Logger\SanitizingDbLog;

/**
 * Troca o logger dblog pela versão que sanitiza placeholders.
 */
final class CustomConfigsServiceProvider extends ServiceProviderBase {

  /**
   * {@inheritdoc}
   */
  public function alter(ContainerBuilder $container): void {
    if ($container->hasDefinition('logger.dblog')) {
      $container->getDefinition('logger.dblog')->setClass(SanitizingDbLog::class);
    }
  }

}
