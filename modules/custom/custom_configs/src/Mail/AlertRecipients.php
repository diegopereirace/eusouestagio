<?php

declare(strict_types=1);

namespace Drupal\custom_configs\Mail;

use Drupal\Core\Site\Settings;

/**
 * Destinatários dos alertas operacionais (cadastro, candidatura, vaga, empresa).
 */
final class AlertRecipients {

  public const CONFIG_NAME = 'custom_notifications.settings';

  public const DEFAULT_EMAIL = 'contato@eusouestagio.com.br';

  /**
   * @return list<string>
   */
  public static function emails(): array {
    $override = Settings::get('alert_recipients_override');
    if (is_array($override) && $override !== []) {
      return self::normalizeList($override);
    }

    $raw = \Drupal::config(self::CONFIG_NAME)->get('alert_recipients');
    $emails = [];
    if (is_array($raw)) {
      return self::normalizeList($raw);
    }
    return [];
  }

  /**
   * @param array<mixed> $raw
   *
   * @return list<string>
   */
  private static function normalizeList(array $raw): array {
    $emails = [];
    foreach ($raw as $item) {
      $email = strtolower(trim((string) $item));
      if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $emails[$email] = $email;
      }
    }
    return array_values($emails);
  }

}
