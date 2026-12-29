<?php

declare(strict_types=1);

namespace Drupal\custom_configs_users;

use Drupal\user\UserInterface;

/**
 * Campos obrigatórios do cadastro de estudante que precisam estar gravados.
 */
final class EstudanteCadastroObrigatorio {

  /**
   * @var list<string>
   */
  public const FIELDS = [
    'field_nome_curso',
    'field_rg',
    'field_numero_matricula',
  ];

  public const USER_DATA_MAIL = 'cadastro_adaptacao_aviso';

  /**
   * @return array<string, string>
   *   Machine name => rótulo.
   */
  public static function labels(): array {
    return [
      'field_nome_curso' => (string) t('Nome do curso'),
      'field_rg' => (string) t('RG'),
      'field_numero_matricula' => (string) t('Número de matrícula'),
    ];
  }

  public static function appliesTo(UserInterface $user): bool {
    if (!$user->hasRole('candidato')) {
      return FALSE;
    }
    if ($user->hasRole('administrator') || $user->hasRole('moderador')) {
      return FALSE;
    }
    return TRUE;
  }

  public static function isIncomplete(?UserInterface $user): bool {
    if (!$user instanceof UserInterface || !$user->isAuthenticated()) {
      return FALSE;
    }
    if (!self::appliesTo($user)) {
      return FALSE;
    }
    return self::missingFields($user) !== [];
  }

  /**
   * @return list<string>
   */
  public static function missingFields(UserInterface $user): array {
    $missing = [];
    foreach (self::FIELDS as $field_name) {
      if (self::fieldEmpty($user, $field_name)) {
        $missing[] = $field_name;
      }
    }
    return $missing;
  }

  /**
   * @return list<string>
   */
  public static function missingLabels(UserInterface $user): array {
    $labels = self::labels();
    $missing = [];
    foreach (self::missingFields($user) as $field_name) {
      $missing[] = $labels[$field_name] ?? $field_name;
    }
    return $missing;
  }

  public static function fieldEmpty(UserInterface $user, string $field_name): bool {
    if (!$user->hasField($field_name) || $user->get($field_name)->isEmpty()) {
      return TRUE;
    }
    return trim((string) $user->get($field_name)->value) === '';
  }

}
