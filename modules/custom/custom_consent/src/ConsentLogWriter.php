<?php

declare(strict_types=1);

namespace Drupal\custom_consent;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;

/**
 * Grava e expurga os comprovantes minimizados de consentimento.
 *
 * Nunca armazena IP, user-agent, uid, e-mail ou referrer. As linhas são
 * imutáveis (somente INSERT e expurgo por retenção).
 */
class ConsentLogWriter {

  public const TABLE = 'custom_consent_log';
  public const PURGE_BATCH = 5000;

  public function __construct(
    protected Connection $database,
    protected ConfigFactoryInterface $configFactory,
    protected TimeInterface $time,
  ) {}

  /**
   * Insere um comprovante já validado.
   *
   * @param array $payload
   *   Payload validado: id, version, action, categories (3 booleanos).
   */
  public function insert(array $payload): void {
    $categories = [
      'necessary' => 1,
      'analytics' => (int) $payload['categories']['analytics'],
      'functional' => (int) $payload['categories']['functional'],
      'marketing' => (int) $payload['categories']['marketing'],
    ];

    $this->database->insert(self::TABLE)
      ->fields([
        'consent_uuid' => $payload['id'],
        'policy_version' => $payload['version'],
        'action' => $payload['action'],
        'categories' => json_encode($categories, JSON_THROW_ON_ERROR),
        'created' => $this->time->getRequestTime(),
      ])
      ->execute();
  }

  /**
   * Remove comprovantes além da retenção configurada, em lotes.
   *
   * @return int
   *   Total de linhas removidas.
   */
  public function purge(): int {
    $months = (int) $this->configFactory->get('custom_consent.settings')->get('log_retention_months');
    $months = max(12, $months ?: 60);
    $threshold = (new \DateTimeImmutable('@' . $this->time->getRequestTime()))
      ->modify("-{$months} months")
      ->getTimestamp();

    $total = 0;
    do {
      $ids = $this->database->select(self::TABLE, 'l')
        ->fields('l', ['id'])
        ->condition('created', $threshold, '<')
        ->orderBy('id')
        ->range(0, self::PURGE_BATCH)
        ->execute()
        ->fetchCol();
      if ($ids) {
        $total += (int) $this->database->delete(self::TABLE)
          ->condition('id', $ids, 'IN')
          ->execute();
      }
    } while (count($ids) === self::PURGE_BATCH);

    return $total;
  }

}
