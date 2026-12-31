<?php

declare(strict_types=1);

namespace Drupal\custom_configs;

use Drupal\user\UserAuthenticationInterface;
use Drupal\user\UserAuthInterface;
use Drupal\user\UserInterface;

/**
 * Autenticação que resolve e-mail ou nome de usuário antes da senha.
 */
final class LoginIdentifierAuthDecorator implements UserAuthInterface, UserAuthenticationInterface {

  public function __construct(
    private readonly UserAuthenticationInterface|UserAuthInterface $inner,
    private readonly LoginIdentifierResolver $resolver,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function lookupAccount($identifier): UserInterface|false {
    $account = $this->resolver->resolve((string) $identifier);
    return $account instanceof UserInterface ? $account : FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function authenticateAccount(UserInterface $account, #[\SensitiveParameter] string $password): bool {
    if ($this->inner instanceof UserAuthenticationInterface) {
      return $this->inner->authenticateAccount($account, $password);
    }

    $username = $account->getAccountName();
    return (bool) $this->inner->authenticate($username, $password);
  }

  /**
   * {@inheritdoc}
   */
  public function authenticate($username, #[\SensitiveParameter] $password) {
    $account = $this->lookupAccount($username);
    if (!$account instanceof UserInterface) {
      return FALSE;
    }
    if (!$this->authenticateAccount($account, (string) $password)) {
      return FALSE;
    }
    return $account->id();
  }

}
