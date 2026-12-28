<?php

declare(strict_types=1);

foreach (['administrator', 'moderador', 'candidato'] as $role) {
  $ids = \Drupal::entityQuery('user')
    ->condition('roles', $role)
    ->accessCheck(FALSE)
    ->range(0, 5)
    ->execute();
  echo $role . ': ' . count($ids) . ' user(s)';
  if ($ids !== []) {
  echo ' — uids ' . implode(', ', $ids);
    foreach (\Drupal\user\Entity\User::loadMultiple($ids) as $u) {
      echo PHP_EOL . '  #' . $u->id() . ' ' . $u->getEmail() . ' status=' . (int) $u->isActive();
    }
  }
  echo PHP_EOL;
}