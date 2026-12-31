<?php

declare(strict_types=1);

namespace Drupal\custom_configs;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\user\UserInterface;

/**
 * Resolve o identificador de login: e-mail primeiro, depois nome de usuário.
 */
final class LoginIdentifierResolver {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly Connection $connection,
  ) {}

  /**
   * Devolve a conta do identificador, ou NULL se nenhuma coincidir.
   *
   * Não autentica senha. O e-mail vence o nome quando os dois coincidem.
   */
  public function resolve(string $identifier): ?UserInterface {
    $identifier = trim($identifier);
    if ($identifier === '') {
      return NULL;
    }

    $by_mail = $this->loadUniqueByField('mail', $identifier);
    if ($by_mail instanceof UserInterface) {
      return $by_mail;
    }
    if ($by_mail === FALSE) {
      return NULL;
    }

    $by_name = $this->loadUniqueByField('name', $identifier);
    return $by_name instanceof UserInterface ? $by_name : NULL;
  }

  /**
   * Prioridade do e-mail quando o texto coincide com contas distintas.
   */
  public function preferEmailAccount(?UserInterface $mail_account, ?UserInterface $name_account): ?UserInterface {
    return $mail_account ?? $name_account;
  }

  /**
   * Busca case-insensitive.
   *
   * @return \Drupal\user\UserInterface|false|null
   *   Conta única, FALSE se houver mais de uma coincidência, NULL se nenhuma.
   */
  private function loadUniqueByField(string $field, string $value): UserInterface|false|null {
    $uids = $this->connection->select('users_field_data', 'u')
      ->fields('u', ['uid'])
      ->condition('u.uid', 0, '>')
      ->where('LOWER(u.' . $field . ') = LOWER(:value)', [':value' => $value])
      ->execute()
      ->fetchCol();

    $uids = array_values(array_unique(array_map('intval', $uids)));
    if ($uids === []) {
      return NULL;
    }
    if (count($uids) !== 1) {
      return FALSE;
    }

    $account = $this->entityTypeManager->getStorage('user')->load($uids[0]);
    return $account instanceof UserInterface ? $account : NULL;
  }

}
