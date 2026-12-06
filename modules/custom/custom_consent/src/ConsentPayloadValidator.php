<?php

declare(strict_types=1);

namespace Drupal\custom_consent;

/**
 * Validação estrita do comprovante de consentimento (contrato do endpoint).
 *
 * Não expõe detalhes internos: devolve apenas um código de resultado.
 */
final class ConsentPayloadValidator {

  public const OK = 'ok';
  public const INVALID = 'invalid';
  public const STALE_VERSION = 'stale_version';

  public const ACTIONS = ['accept_all', 'reject_non_essential', 'custom', 'revoke'];
  public const OPTIONAL_CATEGORIES = ['analytics', 'functional', 'marketing'];

  private const UUID_V4 = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i';
  private const VERSION_FORMAT = '/^\d+\.\d+(\.\d+)?$/';

  /**
   * Valida o payload decodificado.
   *
   * @param mixed $payload
   *   Resultado de json_decode(..., TRUE).
   * @param string $current_version
   *   Versão vigente de custom_consent.settings:policy_version.
   *
   * @return string
   *   Uma das constantes OK, INVALID ou STALE_VERSION.
   */
  public function validate(mixed $payload, string $current_version): string {
    if (!is_array($payload) || array_is_list($payload)) {
      return self::INVALID;
    }

    // Campo extra ou ausente => inválido.
    $keys = array_keys($payload);
    sort($keys);
    if ($keys !== ['action', 'categories', 'id', 'version']) {
      return self::INVALID;
    }

    if (!is_string($payload['id']) || !preg_match(self::UUID_V4, $payload['id'])) {
      return self::INVALID;
    }
    if (!is_string($payload['version']) || !preg_match(self::VERSION_FORMAT, $payload['version'])) {
      return self::INVALID;
    }
    if (!is_string($payload['action']) || !in_array($payload['action'], self::ACTIONS, TRUE)) {
      return self::INVALID;
    }

    $categories = $payload['categories'];
    if (!is_array($categories) || array_is_list($categories)) {
      return self::INVALID;
    }
    $category_keys = array_keys($categories);
    sort($category_keys);
    if ($category_keys !== self::OPTIONAL_CATEGORIES) {
      return self::INVALID;
    }
    foreach ($categories as $value) {
      if (!is_bool($value)) {
        return self::INVALID;
      }
    }

    $granted = count(array_filter($categories));
    $coherent = match ($payload['action']) {
      'accept_all' => $granted === 3,
      'reject_non_essential' => $granted === 0,
      'revoke' => $granted < 3,
      default => TRUE,
    };
    if (!$coherent) {
      return self::INVALID;
    }

    if ($payload['version'] !== $current_version) {
      return self::STALE_VERSION;
    }

    return self::OK;
  }

}
