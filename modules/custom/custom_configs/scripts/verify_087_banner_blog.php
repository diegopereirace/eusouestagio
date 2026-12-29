<?php

/**
 * @file
 * Verificação somente leitura da feature 087 (banner claro do Blog).
 *
 * Uso: drush php:script modules/custom/custom_configs/scripts/verify_087_banner_blog.php
 */

use Drupal\custom_banners\BannerImageGuide;
use Drupal\custom_blog\BlogProvisioner;
use Drupal\custom_blog\BlogSeeder;

$failures = 0;
$check = function (bool $ok, string $label) use (&$failures): void {
  if (!$ok) {
    $failures++;
    echo "FALHOU: $label\n";
  }
};

$etm = \Drupal::entityTypeManager();

// Image styles.
foreach (['blog_listing_banner_desktop', 'blog_listing_banner_desktop_md'] as $id) {
  $style = $etm->getStorage('image_style')->load($id);
  $check($style !== NULL, "image style $id");
  if ($style) {
    $check($style->getDerivativeExtension('png') === 'webp', "formato de $id");
  }
}

// Assets.
$assets = DRUPAL_ROOT . '/' . \Drupal::service('extension.list.module')->getPath('custom_configs') . '/assets/blog/';
foreach (['desktop', 'mobile'] as $variant) {
  $check(is_readable($assets . "banner-listagem-claro-$variant.webp"), "asset banner-listagem-claro-$variant.webp");
}

// Troca única.
$check((bool) \Drupal::state()->get(BlogSeeder::LISTING_BANNER_STATE), 'marca ' . BlogSeeder::LISTING_BANNER_STATE);

// Depois da implantação, o editor pode trocar a foto ou excluir o banner.
$node = \Drupal::service('entity.repository')->loadEntityByUuid('node', BlogProvisioner::uuid('listing-banner'));
if (!$node) {
  echo "Info: banner original não existe.\n";
}
else {
  foreach (['desktop', 'mobile'] as $variant) {
    $uri = $node->get("field_imagem_$variant")->entity?->getFileUri();
    if ($uri !== "public://blog/banner-listagem-claro-$variant.webp") {
      echo "Info: imagem $variant diferente da inicial (" . ($uri ?? 'vazia') . ").\n";
    }
  }
}

// Guia de imagens do formulário.
foreach (['blog' => [1280, 720], 'internas' => [1800, 500]] as $local => $desktop) {
  $expected = ['desktop' => $desktop, 'mobile' => [828, 460]];
  $check(BannerImageGuide::recommendedPixels($local) === $expected, "dimensões de $local");
  $ratios = BannerImageGuide::expectedRatios($local);
  foreach ($expected as $variant => [$w, $h]) {
    $check(abs(($ratios[$variant] ?? 0) - $w / $h) < 0.0001, "proporção $variant de $local");
  }
}

echo $failures ? "$failures falha(s).\n" : "OK.\n";
if ($failures) {
  throw new \RuntimeException('Verificação do banner do Blog falhou.');
}
