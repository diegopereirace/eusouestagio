<?php

declare(strict_types=1);

namespace Drupal\custom_configs\Plugin\views\field;

use Drupal\Component\Render\FormattableMarkup;
use Drupal\custom_configs\Logger\WatchdogPlaceholderSanitizer;
use Drupal\dblog\Plugin\views\field\DblogMessage;
use Drupal\views\ResultRow;

/**
 * Renderiza a mensagem do watchdog sem cair em placeholder inválido.
 *
 * A tela /admin/reports/dblog deste site é a View watchdog, não o controller
 * nativo do dblog.
 */
final class SafeDblogMessage extends DblogMessage {

  /**
   * {@inheritdoc}
   */
  public function render(ResultRow $values) {
    $value = $this->getValue($values);

    if ($this->options['replace_variables']) {
      $variables = @unserialize((string) $this->getvalue($values, 'variables'));
      if (!is_array($variables)) {
        $variables = [];
      }
      $variables = WatchdogPlaceholderSanitizer::sanitizeVariables($variables);
      return new FormattableMarkup($value, $variables);
    }

    return $this->sanitizeValue($value);
  }

}
