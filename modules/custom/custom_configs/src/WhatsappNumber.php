<?php

declare(strict_types=1);

namespace Drupal\custom_configs;

use Drupal\Core\Config\ConfigFactoryInterface;

/**
 * Número canônico de WhatsApp do site (links wa.me).
 */
final class WhatsappNumber {

  /**
   * URI estável para campos Link (não muda ao trocar o número no admin).
   */
  public const LINK_URI = 'internal:/go/whatsapp';

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Valor exibível (ex.: (61) 99999-9999).
   */
  public function getDisplay(): string {
    return trim((string) $this->configFactory->get('custom_configs.settings')->get('whatsapp_number'));
  }

  /**
   * Apenas dígitos, com DDI 55 quando aplicável (padrão wa.me).
   */
  public function getWaMeDigits(): string {
    $raw = $this->getDisplay();
    if ($raw === '') {
      return '';
    }
    $digits = preg_replace('/\D/', '', $raw) ?? '';
    if ($digits === '') {
      return '';
    }
    if (strlen($digits) === 10 || strlen($digits) === 11) {
      $digits = '55' . $digits;
    }
    return $digits;
  }

  /**
   * URL wa.me para abrir conversa; vazio se número não configurado.
   */
  public function getUrl(): string {
    $digits = $this->getWaMeDigits();
    return $digits !== '' ? 'https://wa.me/' . $digits : '';
  }

  /**
   * Dígitos para href tel: (sem forçar DDI).
   */
  public function getTelDigits(): string {
    $raw = $this->getDisplay();
    if ($raw === '') {
      return '';
    }
    return preg_replace('/\D/', '', $raw) ?? '';
  }

  /**
   * Indica se o valor do campo Link aponta para o WhatsApp central do site.
   */
  public function isSiteWhatsappLinkUri(?string $uri): bool {
    if ($uri === NULL) {
      return FALSE;
    }
    $uri = trim($uri);
    if ($uri === '') {
      return FALSE;
    }
    if ($uri === self::LINK_URI || $uri === 'internal:/go/whatsapp/') {
      return TRUE;
    }
    if (strtolower($uri) === 'route:custom_configs.site_whatsapp') {
      return TRUE;
    }
    return FALSE;
  }

}