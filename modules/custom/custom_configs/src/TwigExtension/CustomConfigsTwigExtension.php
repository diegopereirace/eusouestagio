<?php

declare(strict_types=1);

namespace Drupal\custom_configs\TwigExtension;

use Drupal\Core\Url;
use Drupal\custom_configs\WhatsappNumber;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Funções Twig do módulo custom_configs.
 */
final class CustomConfigsTwigExtension extends AbstractExtension {

  public function __construct(
    private readonly WhatsappNumber $whatsappNumber,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function getFunctions(): array {
    return [
      new TwigFunction('ese_whatsapp_url', [$this, 'whatsappUrl']),
      new TwigFunction('ese_whatsapp_display', [$this, 'whatsappDisplay']),
      new TwigFunction('ese_whatsapp_digits', [$this, 'whatsappDigits']),
      new TwigFunction('ese_whatsapp_tel_digits', [$this, 'whatsappTelDigits']),
      new TwigFunction('ese_whatsapp_link_uri', [$this, 'whatsappLinkUri']),
      new TwigFunction('ese_link_href', [$this, 'linkHref']),
      new TwigFunction('ese_is_site_whatsapp_link', [$this, 'isSiteWhatsappLink']),
      new TwigFunction('ese_whatsapp_link_attrs', [$this, 'whatsappLinkAttrs'], ['is_safe' => ['html']]),
    ];
  }

  public function whatsappUrl(): string {
    return $this->whatsappNumber->getUrl();
  }

  public function whatsappDisplay(): string {
    return $this->whatsappNumber->getDisplay();
  }

  public function whatsappDigits(): string {
    return $this->whatsappNumber->getWaMeDigits();
  }

  public function whatsappTelDigits(): string {
    return $this->whatsappNumber->getTelDigits();
  }

  public function whatsappLinkUri(): string {
    return WhatsappNumber::LINK_URI;
  }

  /**
   * Resolve href para templates que leem field_link.*.uri manualmente.
   */
  public function linkHref(?string $uri): string {
    if ($uri === NULL || trim($uri) === '') {
      return '';
    }
    $uri = trim($uri);
    if ($this->whatsappNumber->isSiteWhatsappLinkUri($uri)) {
      return $this->whatsappNumber->getUrl();
    }
    try {
      return Url::fromUri($uri)->toString();
    }
    catch (\Exception) {
      return '';
    }
  }

  public function isSiteWhatsappLink(?string $uri): bool {
    return $this->whatsappNumber->isSiteWhatsappLinkUri($uri);
  }

  public function whatsappLinkAttrs(?string $uri): string {
    $href = $this->linkHref($uri);
    return $this->whatsappNumber->getNewTabAttributes($uri, $href !== '' ? $href : NULL);
  }

}