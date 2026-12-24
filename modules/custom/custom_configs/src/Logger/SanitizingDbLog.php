<?php

declare(strict_types=1);

namespace Drupal\custom_configs\Logger;

use Drupal\dblog\Logger\DbLog;

/**
 * Grava watchdog com placeholders sempre renderizáveis.
 */
final class SanitizingDbLog extends DbLog {

  /**
   * {@inheritdoc}
   */
  public function log($level, string|\Stringable $message, array $context = []): void {
    parent::log($level, $message, WatchdogPlaceholderSanitizer::sanitizeContext($context));
  }

}
