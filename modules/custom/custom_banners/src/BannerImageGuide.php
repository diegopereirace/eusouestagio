<?php

declare(strict_types=1);

namespace Drupal\custom_banners;

/**
 * Proporções e tamanhos recomendados dos banners por local de exibição.
 *
 * Feature 079 — fonte única para validação de formulário e testes.
 */
final class BannerImageGuide {

  /**
   * Proporções canônicas (largura/altura) por local.
   *
   * @return array{desktop?: float, mobile?: float}
   */
  public static function expectedRatios(string $local): array {
    return match ($local) {
      'home' => [
        'desktop' => 1920 / 730,
        'mobile' => 828 / 1104,
      ],
      'para_empresas', 'para_estudantes' => [
        'desktop' => 1920 / 730,
        'mobile' => 828 / 621,
      ],
      'internas' => [
        'desktop' => 1800 / 500,
        'mobile' => 828 / 460,
      ],
      'blog' => [
        'desktop' => 1280 / 720,
        'mobile' => 828 / 460,
      ],
      default => [],
    };
  }

  /**
   * Dimensões mínimas recomendadas (aviso não bloqueante) por local.
   *
   * Quem Somos não entra: arte ~1200 px sem crop e sem min_resolution de campo.
   *
   * @return array{desktop?: array{0: int, 1: int}, mobile?: array{0: int, 1: int}}
   */
  public static function recommendedPixels(string $local): array {
    return match ($local) {
      'home' => [
        'desktop' => [1920, 730],
        'mobile' => [828, 1104],
      ],
      'para_empresas', 'para_estudantes' => [
        'desktop' => [1920, 730],
        'mobile' => [828, 621],
      ],
      'internas' => [
        'desktop' => [1800, 500],
        'mobile' => [828, 460],
      ],
      'blog' => [
        'desktop' => [1280, 720],
        'mobile' => [828, 460],
      ],
      default => [],
    };
  }

}
