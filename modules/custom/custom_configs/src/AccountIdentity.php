<?php

declare(strict_types=1);

namespace Drupal\custom_configs;

use Drupal\user\UserInterface;

/**
 * Identidade de acesso pelo e-mail e nome visível da conta.
 */
final class AccountIdentity {

  /**
   * Nome interno único, até 60 caracteres, derivado do e-mail.
   */
  public static function internalNameFromMail(string $mail): string {
    $mail = strtolower(trim($mail));
    $local = strstr($mail, '@', TRUE);
    if ($local === FALSE) {
      $local = $mail;
    }

    $base = preg_replace('/[^a-z0-9._-]+/', '', $local) ?? '';
    $base = trim($base, '._-');
    if ($base === '') {
      $base = 'conta';
    }
    $base = substr($base, 0, 50);

    $storage = \Drupal::entityTypeManager()->getStorage('user');
    $candidate = $base;
    $suffix = 0;
    while (self::nameTaken($storage, $candidate)) {
      $suffix++;
      $tail = '-' . $suffix;
      $candidate = substr($base, 0, 60 - strlen($tail)) . $tail;
    }

    return $candidate;
  }

  /**
   * Nome público: nome completo, nome fantasia ou e-mail.
   */
  public static function visibleName(?UserInterface $account): string {
    if (!$account) {
      return '';
    }

    if ($account->hasField('field_nome_completo') && !$account->get('field_nome_completo')->isEmpty()) {
      $nome = trim((string) $account->get('field_nome_completo')->value);
      if ($nome !== '') {
        return $nome;
      }
    }

    if ($account->hasField('field_nome_fantasia') && !$account->get('field_nome_fantasia')->isEmpty()) {
      $fantasia = trim((string) $account->get('field_nome_fantasia')->value);
      if ($fantasia !== '') {
        return $fantasia;
      }
    }

    $mail = trim((string) $account->getEmail());
    if ($mail !== '') {
      return $mail;
    }

    return (string) $account->getDisplayName();
  }

  /**
   * @param \Drupal\Core\Entity\EntityStorageInterface $storage
   */
  private static function nameTaken($storage, string $name): bool {
    $ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('name', $name)
      ->range(0, 1)
      ->execute();
    return $ids !== [];
  }

}
