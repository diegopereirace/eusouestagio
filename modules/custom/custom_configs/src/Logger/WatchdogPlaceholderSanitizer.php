<?php

declare(strict_types=1);

namespace Drupal\custom_configs\Logger;

use Drupal\Component\Render\MarkupInterface;

/**
 * Normaliza placeholders do watchdog para a leitura do dblog não cair.
 *
 * O Drupal 11 ainda grava NULL/bool no serialize, mas Html::escape() exige
 * string. Um único registro inválido derruba /admin/reports/dblog.
 */
final class WatchdogPlaceholderSanitizer {

  /**
   * Sanitiza o contexto PSR-3 antes de gravar no dblog.
   */
  public static function sanitizeContext(array $context): array {
    foreach ($context as $key => $value) {
      if (!is_string($key) || $key === '') {
        continue;
      }
      $prefix = $key[0];
      if ($prefix !== '@' && $prefix !== '%' && $prefix !== ':') {
        continue;
      }
      $context[$key] = self::sanitizeValue($value);
    }
    return $context;
  }

  /**
   * Sanitiza o array já desserializado de watchdog.variables.
   */
  public static function sanitizeVariables(array $variables): array {
    foreach ($variables as $key => $value) {
      $variables[$key] = self::sanitizeValue($value);
    }
    return $variables;
  }

  /**
   * Converte um placeholder para valor seguro em FormattableMarkup.
   */
  public static function sanitizeValue(mixed $value): mixed {
    if ($value instanceof MarkupInterface || is_string($value)) {
      return $value;
    }
    if ($value === NULL) {
      return 'NULL';
    }
    if (is_scalar($value) || $value instanceof \Stringable) {
      return (string) $value;
    }
    return '';
  }

  /**
   * Indica se o array serializado precisa de reparo.
   */
  public static function variablesNeedRepair(array $variables): bool {
    foreach ($variables as $value) {
      if (self::sanitizeValue($value) !== $value) {
        return TRUE;
      }
    }
    return FALSE;
  }

}
