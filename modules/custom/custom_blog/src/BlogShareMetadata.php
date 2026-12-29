<?php

declare(strict_types=1);

namespace Drupal\custom_blog;

use Drupal\Component\Utility\Unicode;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Url;
use Drupal\metatag\MetatagManagerInterface;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\TermInterface;

/**
 * Completa as metatags de pré-visualização a partir do que o Metatag gerou.
 *
 * Valores definidos no Metatag prevalecem, exceto quando uma personalização
 * do artigo deixaria a prévia incoerente com o padrão herdado.
 */
final class BlogShareMetadata {

  private const FALLBACK_IMAGE = 'themes/custom/default/assets/images/og-share.png';
  private const IMAGE_PARTS = ['og:image:secure_url', 'og:image:type', 'og:image:width', 'og:image:height', 'og:image:alt'];
  private const MIME = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
  ];

  /**
   * Valores atuais, indexados pelo atributo name ou property.
   *
   * @var array<string, string>
   */
  private array $tags = [];

  public function __construct(
    private readonly BlogPostPresenter $presenter,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly MetatagManagerInterface $metatagManager,
  ) {}

  /**
   * @param array $head
   *   Itens de #attached html_head gerados pelo Metatag.
   * @param \Drupal\Core\Entity\ContentEntityInterface|null $entity
   *   Artigo ou termo; NULL para a listagem /blog.
   */
  public function complete(array $head, ?ContentEntityInterface $entity): array {
    $this->tags = [];
    $canonical = '';
    $title = '';
    $images = 0;
    foreach ($head as [$element, $key]) {
      $attributes = $element['#attributes'] ?? [];
      if (($attributes['rel'] ?? '') === 'canonical') {
        $canonical = (string) ($attributes['href'] ?? '');
      }
      $name = $key === 'title' ? 'title' : $this->name($attributes);
      $value = trim((string) ($attributes['content'] ?? ''));
      if ($name === '' || $value === '') {
        continue;
      }
      if ($name === 'title') {
        $title = $value;
        continue;
      }
      $images += $name === 'og:image' ? 1 : 0;
      $this->tags[$name] ??= $value;
    }
    $original = $this->tags;
    $overrides = $entity ? array_filter($this->metatagManager->tagsFromEntity($entity)) : [];
    $post = $entity instanceof NodeInterface ? $entity : NULL;
    $site = (string) ($this->configFactory->get('system.site')->get('name') ?: 'Eu Sou Estágio');

    // Título ou descrição personalizados no artigo valem também na prévia.
    if (isset($overrides['title']) && !isset($overrides['og_title']) && $title !== '') {
      $this->tags['og:title'] = $title;
    }
    if (isset($overrides['description']) && !isset($overrides['og_description']) && isset($this->tags['description'])) {
      $this->tags['og:description'] = $this->tags['description'];
    }

    $url = $entity?->toUrl('canonical', ['absolute' => TRUE])->toString()
      ?? Url::fromRoute('view.blog.page_1', [], ['absolute' => TRUE])->toString();
    $description = $post ? $this->description($post) : ($this->tags['description'] ?? $this->tags['og:description'] ?? '');

    $this->fill('description', $this->tags['og:description'] ?? $description);
    $this->fill('og:site_name', $site);
    $this->fill('og:locale', 'pt_BR');
    $this->fill('og:type', $post ? 'article' : 'website');
    $this->fill('og:url', $canonical ?: $url);
    $this->fill('og:title', $title ?: (string) ($entity?->label() ?? $site));
    $this->fill('og:description', $this->tags['description'] ?? $description);

    if ($images <= 1) {
      $this->completeImage($post, $overrides, $site);
    }
    $image = $this->tags['og:image'] ?? $this->tags['og:image:url'] ?? '';

    $this->fill('twitter:card', $image !== '' ? 'summary_large_image' : 'summary');
    $this->fill('twitter:title', $this->tags['og:title']);
    $this->fill('twitter:description', $this->tags['og:description'] ?? '');
    $this->fill('twitter:image', $image);
    $this->fill('twitter:image:alt', mb_substr($this->tags['og:image:alt'] ?? '', 0, 420));

    $extra = [];
    if ($post) {
      $author = $this->presenter->author($post) ?: BlogPostPresenter::DEFAULT_AUTHOR;
      $this->fill('author', $author);
      if ($this->tags['og:type'] === 'article') {
        $this->fill('article:published_time', $this->presenter->date((int) $post->getCreatedTime())['iso']);
        $this->fill('article:modified_time', $this->presenter->date((int) $post->getChangedTime())['iso']);
        foreach (['article:published_time', 'article:modified_time'] as $name) {
          // html_datetime omite os dois-pontos do fuso (-0300).
          $this->tags[$name] = preg_replace('/(T\d{2}:\d{2}(?::\d{2})?[+-]\d{2})(\d{2})$/', '$1:$2', $this->tags[$name]);
        }
        $this->fill('og:updated_time', $this->tags['article:modified_time']);
        $this->fill('article:author', $this->tags['author']);
        $category = $post->get('field_blog_categoria')->entity;
        if ($category instanceof TermInterface && $category->isPublished()) {
          $this->fill('article:section', (string) $category->label());
        }
        if (!isset($this->tags['article:tag'])) {
          foreach ($post->get('field_tags')->referencedEntities() as $i => $term) {
            if ($term->isPublished()) {
              $extra[] = $this->element('article:tag', (string) $term->label(), "article_tag_$i");
            }
          }
        }
      }
    }

    return $this->merge($head, $original, $extra);
  }

  private function completeImage(?NodeInterface $post, array $overrides, string $site): void {
    $custom = isset($overrides['og_image']) && isset($this->tags['og:image']);
    if ($custom) {
      // As dimensões herdadas descrevem a capa, não a imagem escolhida.
      foreach (['og_image_width' => 'og:image:width', 'og_image_height' => 'og:image:height'] as $id => $name) {
        if (!isset($overrides[$id])) {
          unset($this->tags[$name]);
        }
      }
    }
    elseif (!isset($this->tags['og:image']) && !isset($this->tags['og:image:url'])) {
      $cover = $post?->get('field_imagem')->first();
      $uri = $cover?->entity?->getFileUri();
      $this->tags = array_diff_key($this->tags, array_flip(self::IMAGE_PARTS));
      if ($uri) {
        $this->tags['og:image'] = $this->presenter->styled('blog_og', $uri, TRUE);
        $this->tags['og:image:alt'] = trim((string) $cover->alt);
      }
      else {
        $this->tags['og:image'] = Url::fromUri('base:' . self::FALLBACK_IMAGE, ['absolute' => TRUE])->toString();
        $this->tags['og:image:alt'] = $site;
      }
      $this->tags['og:image:width'] = '1200';
      $this->tags['og:image:height'] = '630';
    }

    $image = $this->tags['og:image'] ?? $this->tags['og:image:url'];
    if (str_starts_with($image, 'https://')) {
      $this->fill('og:image:secure_url', $image);
    }
    $extension = strtolower(pathinfo((string) parse_url($image, PHP_URL_PATH), PATHINFO_EXTENSION));
    $this->fill('og:image:type', self::MIME[$extension] ?? '');
    $this->fill('og:image:alt', (string) ($post?->label() ?? $site));
  }

  private function description(NodeInterface $post): string {
    $text = $this->presenter->value($post, 'field_text_simple') ?: $this->presenter->value($post, 'field_text_simple_2');
    if ($text !== '') {
      return $text;
    }
    $body = strip_tags(str_replace('<', ' <', $this->presenter->value($post, 'field_text_long_formatted')));
    $body = trim(preg_replace('/\s+/u', ' ', html_entity_decode($body, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    return (string) Unicode::truncate($body, 160, TRUE, TRUE);
  }

  private function fill(string $name, string $value): void {
    if ($value !== '' && ($this->tags[$name] ?? '') === '') {
      $this->tags[$name] = $value;
    }
  }

  /**
   * Aplica as mudanças preservando a ordem e os demais itens do Metatag.
   */
  private function merge(array $head, array $original, array $extra): array {
    $result = [];
    $pending = $this->tags;
    foreach ($head as $item) {
      $name = $item[1] === 'title' ? '' : $this->name($item[0]['#attributes'] ?? []);
      if ($name === '' || !isset($original[$name])) {
        $result[] = $item;
        continue;
      }
      if (!isset($this->tags[$name])) {
        continue;
      }
      if (isset($pending[$name]) && $this->tags[$name] !== $original[$name]) {
        $item[0]['#attributes']['content'] = $this->tags[$name];
      }
      unset($pending[$name]);
      $result[] = $item;
    }
    foreach ($pending as $name => $value) {
      $result[] = $this->element($name, $value, 'custom_blog_' . str_replace(':', '_', $name));
    }

    // As propriedades da imagem precisam vir logo depois de og:image.
    $parts = [];
    $ordered = [];
    $anchor = NULL;
    foreach ($result as $item) {
      $name = $this->name($item[0]['#attributes'] ?? []);
      if (in_array($name, self::IMAGE_PARTS, TRUE)) {
        $parts[array_search($name, self::IMAGE_PARTS, TRUE)][] = $item;
        continue;
      }
      $ordered[] = $item;
      if ($anchor === NULL && in_array($name, ['og:image', 'og:image:url'], TRUE)) {
        $anchor = count($ordered);
      }
    }
    ksort($parts);
    array_splice($ordered, $anchor ?? count($ordered), 0, array_merge(...array_values($parts ?: [[]])));
    return array_merge($ordered, $extra);
  }

  private function name(array $attributes): string {
    return (string) ($attributes['property'] ?? $attributes['name'] ?? '');
  }

  private function element(string $name, string $value, string $key): array {
    $attribute = str_starts_with($name, 'og:') || str_starts_with($name, 'article:') ? 'property' : 'name';
    return [
      ['#type' => 'html_tag', '#tag' => 'meta', '#attributes' => [$attribute => $name, 'content' => $value]],
      $key,
    ];
  }

}
