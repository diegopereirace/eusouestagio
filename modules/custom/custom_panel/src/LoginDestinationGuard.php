<?php

declare(strict_types=1);

namespace Drupal\custom_panel;

use Drupal\Component\Utility\UrlHelper;

/**
 * Decide se um ?destination= do login deve ser honrado (feature 077).
 */
final class LoginDestinationGuard {

  /**
   * Path relativo interno ou URL absoluta do próprio site.
   */
  public static function shouldHonour(string $destination, string $base_url): bool {
    $destination = trim($destination);
    if ($destination === '') {
      return FALSE;
    }

    if (!UrlHelper::isExternal($destination)) {
      return TRUE;
    }

    try {
      return UrlHelper::externalIsLocal($destination, $base_url);
    }
    catch (\InvalidArgumentException) {
      return FALSE;
    }
  }

}
