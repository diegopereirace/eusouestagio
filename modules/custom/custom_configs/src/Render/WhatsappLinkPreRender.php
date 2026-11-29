<?php

declare(strict_types=1);

namespace Drupal\custom_configs\Render;

use Drupal\Core\Security\TrustedCallbackInterface;
use Drupal\Core\Url;

/**
 * Pre-render de links: resolve /go/whatsapp e abre wa.me em nova aba.
 */
final class WhatsappLinkPreRender implements TrustedCallbackInterface {

  /**
   * {@inheritdoc}
   */
  public static function trustedCallbacks(): array {
    return ['preRender'];
  }

  /**
   * Resolve o atalho do site e força target="_blank" em links de WhatsApp.
   */
  public static function preRender(array $element): array {
    if (empty($element['#url']) || !$element['#url'] instanceof Url) {
      return $element;
    }

    /** @var \Drupal\custom_configs\WhatsappNumber $whatsapp */
    $whatsapp = \Drupal::service('custom_configs.whatsapp_number');
    /** @var \Drupal\Core\Url $url */
    $url = $element['#url'];
    $uri = $url->toUriString();
    $href = $url->toString();

    if (!$whatsapp->shouldOpenInNewTab($uri, $href)) {
      return $element;
    }

    $resolved = $whatsapp->getUrl();
    if ($resolved !== '' && $whatsapp->isSiteWhatsappLinkUri($uri)) {
      $element['#url'] = Url::fromUri($resolved);
      $href = $resolved;
    }

    $element += ['#options' => [], '#attributes' => []];
    $element['#options'] += ['attributes' => []];
    $element['#options']['attributes']['target'] = '_blank';
    $element['#options']['attributes']['rel'] = 'noopener noreferrer';
    $element['#attributes']['target'] = '_blank';
    $element['#attributes']['rel'] = 'noopener noreferrer';

    $element['#cache']['tags'][] = 'config:custom_configs.settings';

    return $element;
  }

}
