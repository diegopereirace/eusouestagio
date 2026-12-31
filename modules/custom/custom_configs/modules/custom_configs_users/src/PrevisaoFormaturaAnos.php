<?php

declare(strict_types=1);

namespace Drupal\custom_configs_users;

/**
 * Lista de anos da previsão de formatura, do ano corrente até +15.
 */
final class PrevisaoFormaturaAnos {

  public const HORIZON_YEARS = 15;

  /**
   * Ano civil corrente no fuso já resolvido pelo Drupal.
   */
  public static function currentYear(): int {
    $timezone = date_default_timezone_get() ?: 'America/Fortaleza';
    $timestamp = \Drupal::hasService('datetime.time')
      ? (int) \Drupal::service('datetime.time')->getRequestTime()
      : time();

    return (int) (new \DateTimeImmutable('@' . $timestamp))
      ->setTimezone(new \DateTimeZone($timezone))
      ->format('Y');
  }

  /**
   * @return array<string, string>
   */
  public static function options(): array {
    $current = self::currentYear();
    $options = [];
    for ($year = $current; $year <= $current + self::HORIZON_YEARS; $year++) {
      $options[(string) $year] = (string) $year;
    }
    return $options;
  }

  public static function isPastYear(null|string|int $year): bool {
    $year = trim((string) $year);
    if ($year === '' || !preg_match('/^\d{4}$/', $year)) {
      return FALSE;
    }
    return (int) $year < self::currentYear();
  }

}
