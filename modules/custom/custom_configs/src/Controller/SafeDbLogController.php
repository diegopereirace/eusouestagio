<?php

declare(strict_types=1);

namespace Drupal\custom_configs\Controller;

use Drupal\custom_configs\Logger\WatchdogPlaceholderSanitizer;
use Drupal\dblog\Controller\DbLogController;

/**
 * Lê o dblog sem cair quando watchdog.variables traz placeholder inválido.
 */
final class SafeDbLogController extends DbLogController {

  /**
   * {@inheritdoc}
   */
  public function formatMessage($row) {
    if (isset($row->variables) && is_string($row->variables)) {
      $variables = @unserialize($row->variables);
      if (is_array($variables) && WatchdogPlaceholderSanitizer::variablesNeedRepair($variables)) {
        $row->variables = serialize(WatchdogPlaceholderSanitizer::sanitizeVariables($variables));
      }
    }
    return parent::formatMessage($row);
  }

}
