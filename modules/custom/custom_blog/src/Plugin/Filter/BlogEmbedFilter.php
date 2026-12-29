<?php

declare(strict_types=1);

namespace Drupal\custom_blog\Plugin\Filter;

use Drupal\Component\Utility\Html;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\filter\Attribute\Filter;
use Drupal\filter\FilterProcessResult;
use Drupal\filter\Plugin\FilterBase;
use Drupal\filter\Plugin\FilterInterface;

/**
 * Converte links de vídeo isolados em embeds e prepara mídia do artigo.
 */
#[Filter(
  id: 'custom_blog_embed',
  title: new TranslatableMarkup('Vídeos e mídia do Blog'),
  description: new TranslatableMarkup('Converte um link do YouTube ou Vimeo sozinho em um parágrafo em vídeo sujeito a consentimento.'),
  type: FilterInterface::TYPE_TRANSFORM_IRREVERSIBLE,
  weight: 20,
)]
final class BlogEmbedFilter extends FilterBase {

  public function tips($long = FALSE) {
    return $this->t('Para incorporar um vídeo do YouTube ou do Vimeo, cole o link sozinho em um parágrafo.');
  }

  public function process($text, $langcode): FilterProcessResult {
    $dom = Html::load($text);
    $xpath = new \DOMXPath($dom);

    foreach ($xpath->query('//p') as $paragraph) {
      $url = trim($paragraph->textContent);
      $src = self::embedUrl($url);
      if ($src === NULL) {
        continue;
      }
      $link = $paragraph->getElementsByTagName('a')->item(0);
      if ($link && self::embedUrl($link->getAttribute('href')) !== $src) {
        continue;
      }
      $wrapper = $dom->createElement('div');
      $wrapper->setAttribute('class', 'blog-embed');
      $iframe = $dom->createElement('iframe');
      $iframe->setAttribute('class', 'embed-requires-consent');
      $iframe->setAttribute('data-consent-category', 'functional');
      $iframe->setAttribute('data-consent-src', $src);
      $iframe->setAttribute('title', 'Vídeo incorporado');
      $iframe->setAttribute('allowfullscreen', 'allowfullscreen');
      $iframe->setAttribute('loading', 'lazy');
      $wrapper->appendChild($iframe);
      $paragraph->parentNode->replaceChild($wrapper, $paragraph);
    }

    foreach ($xpath->query('//img') as $img) {
      $img->setAttribute('loading', 'lazy');
      $img->setAttribute('decoding', 'async');
    }

    foreach ($xpath->query('//table') as $table) {
      $wrapper = $dom->createElement('div');
      $wrapper->setAttribute('class', 'blog-table');
      $wrapper->setAttribute('tabindex', '0');
      $wrapper->setAttribute('role', 'region');
      $wrapper->setAttribute('aria-label', 'Tabela');
      $table->parentNode->replaceChild($wrapper, $table);
      $wrapper->appendChild($table);
    }

    return new FilterProcessResult(Html::serialize($dom));
  }

  /**
   * Devolve a URL de incorporação permitida, ou NULL.
   */
  public static function embedUrl(string $url): ?string {
    if (!preg_match('~^https?://\S+$~i', $url)) {
      return NULL;
    }
    $parts = parse_url($url);
    if (!$parts || empty($parts['host'])) {
      return NULL;
    }
    $host = preg_replace('~^(www|m)\.~', '', strtolower($parts['host']));
    $path = trim($parts['path'] ?? '', '/');
    parse_str($parts['query'] ?? '', $query);

    $youtube = match (TRUE) {
      $host === 'youtu.be' => $path,
      $host === 'youtube.com' && $path === 'watch' => $query['v'] ?? '',
      $host === 'youtube.com' && preg_match('~^(?:shorts|embed|live)/([^/]+)$~', $path, $m) => $m[1],
      default => '',
    };
    if (is_string($youtube) && preg_match('~^[A-Za-z0-9_-]{11}$~', $youtube)) {
      return 'https://www.youtube-nocookie.com/embed/' . $youtube;
    }
    if ($host === 'vimeo.com' && preg_match('~^\d{6,12}$~', $path)) {
      return 'https://player.vimeo.com/video/' . $path . '?dnt=1';
    }
    return NULL;
  }

}
