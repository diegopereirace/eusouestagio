<?php

/**
 * @file
 * Verificação somente leitura da feature 085 (Blog).
 *
 * Uso: drush php:script modules/custom/custom_configs/scripts/verify_085_blog.php
 */

use Drupal\Core\Session\AnonymousUserSession;
use Drupal\Core\Session\UserSession;
use Drupal\Core\Url;
use Drupal\custom_blog\BlogAccessPolicy;
use Drupal\custom_blog\BlogPostPresenter;
use Drupal\custom_blog\BlogPostQuery;
use Drupal\custom_blog\BlogSeeder;
use Drupal\custom_blog\BlogProvisioner;
use Drupal\custom_blog\BlogShareMetadata;
use Drupal\custom_blog\EventSubscriber\BlogTermSubscriber;
use Drupal\custom_blog\Plugin\Filter\BlogEmbedFilter;
use Drupal\views\Views;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;

$failures = 0;
$check = function (bool $ok, string $label) use (&$failures): void {
  if (!$ok) {
    $failures++;
    echo "FALHOU: $label\n";
  }
};

$policy = \Drupal::service(BlogAccessPolicy::class);
$etm = \Drupal::entityTypeManager();
$nodes = $etm->getStorage('node');
$switcher = \Drupal::service('account_switcher');
$restricted = $policy->isRestricted();

// Regras puras.
$check(BlogPostPresenter::readingMinutes('') === 1, 'leitura mínima');
$check(BlogPostPresenter::readingMinutes('<p>' . str_repeat('ação ', 201) . '</p>') === 2, 'leitura com acentos');
$check(BlogEmbedFilter::embedUrl('https://youtu.be/dQw4w9WgXcQ') === 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', 'embed youtube');
$check(BlogEmbedFilter::embedUrl('https://vimeo.com/123456789') !== NULL, 'embed vimeo');
$check(BlogEmbedFilter::embedUrl('https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ') === NULL, 'embed host falso');
$check(BlogEmbedFilter::embedUrl('javascript:alert(1)') === NULL, 'embed javascript');

// Estrutura.
$editor = $etm->getStorage('editor')->load('blog_html');
$check($editor !== NULL, 'editor blog_html');
if ($editor) {
  foreach (\Drupal::service('config.typed')->createFromNameAndData('editor.editor.blog_html', $editor->toArray())->validate() as $v) {
    $check(FALSE, 'editor: ' . $v->getMessage());
  }
}
$html = (string) check_markup('<h1>x</h1><script>alert(1)</script><iframe src="https://evil.test"></iframe><p><a href="https://youtu.be/dQw4w9WgXcQ">https://youtu.be/dQw4w9WgXcQ</a></p><table><tr><td>a</td></tr></table>', 'blog_html');
$check(!str_contains($html, '<script') && !str_contains($html, 'evil.test') && !str_contains($html, '<h1'), 'filtro remove HTML inseguro');
$check(str_contains($html, 'data-consent-src') && !preg_match('/<iframe[^>]*\ssrc=/', $html), 'embed sem src');
$check(str_contains($html, 'blog-table'), 'tabela responsiva');

foreach (['blog_card' => 'webp', 'blog_post_banner_desktop' => 'webp', 'blog_post_banner_mobile' => 'webp', 'blog_og' => 'jpg'] as $id => $ext) {
  $check(str_ends_with((string) $etm->getStorage('image_style')->load($id)?->getDerivativeExtension('png'), $ext), "formato de $id");
}

// Navegação por fragmentos.
foreach (['page_1', 'embed_termo'] as $display) {
  $view = Views::getView('blog');
  $view->setDisplay($display);
  $check(!$view->ajaxEnabled(), "$display sem AJAX do Views");
}
$pages = $etm->getStorage('block')->load('default_views_block__banners_block_blog')?->getVisibility()['request_path']['pages'] ?? '';
$check(trim($pages) !== '/blog', 'banner ampliado para as listagens (' . str_replace("\n", ' ', BlogProvisioner::BANNER_PAGES) . ')');

$admin = $etm->getStorage('user')->load(1);
$check($admin && $policy->isStaff($admin), 'uid 1 tem papel administrator');

// Seed.
$articles = \Drupal::service(BlogSeeder::class)->articles();
$check(count($articles) === 15, '15 artigos no seed');
$check(!array_diff(BlogSeeder::CATEGORIES, array_column($articles, 'category')), 'todas as categorias usadas');
$check(max(array_count_values(array_merge(...array_column($articles, 'tags')))) > 6, 'tag com mais de uma página');
$with_banner = count(array_filter(array_column($articles, 'banner')));
$check($with_banner > 0 && $with_banner < 15, 'artigos com e sem banner');
$check((bool) array_filter(array_column($articles, 'featured')), 'há destaque');
foreach ($articles as $i => $article) {
  $check(mb_strlen($article['summary']) <= 255, "resumo do artigo $i");
}

$seeded = [];
foreach (array_keys($articles) as $i) {
  $found = $nodes->loadByProperties(['uuid' => BlogSeeder::articleUuid($i + 1)]);
  if ($found) {
    $seeded[] = reset($found);
  }
}
echo 'Artigos de exemplo presentes: ' . count($seeded) . "\n";
$check((bool) $etm->getStorage('file')->loadByProperties(['uri' => BlogPostPresenter::DEFAULT_BANNER]), 'banner padrão');

$sample = $seeded[0] ?? NULL;
if ($sample) {
  $term = $sample->get('field_tags')->entity ?? $sample->get('field_blog_categoria')->entity;
  $check(str_starts_with($sample->toUrl()->toString(), '/blog/'), 'alias do artigo');
  $accounts = [
    'anonymous' => new AnonymousUserSession(),
    'candidato' => new UserSession(['uid' => 900001, 'roles' => ['candidato']]),
    'empresa' => new UserSession(['uid' => 900002, 'roles' => ['empresa']]),
    'content_editor' => new UserSession(['uid' => 900003, 'roles' => ['content_editor']]),
    'moderador' => new UserSession(['uid' => 900004, 'roles' => ['moderador']]),
    'administrator' => new UserSession(['uid' => 900005, 'roles' => ['administrator']]),
  ];
  foreach ($accounts as $role => $account) {
    $staff = in_array($role, BlogAccessPolicy::STAFF_ROLES, TRUE);
    $expected = $staff || !$restricted;
    $switcher->switchTo($account);
    try {
      $check($sample->access('view', $account) === $expected, "$role: ver artigo");
      $check($term->access('view', $account) === $expected, "$role: ver termo");
      $check(Url::fromRoute('view.blog.page_1')->access($account) === $expected, "$role: rota /blog");
      $check((bool) Views::getView('blog')->access('embed_termo', $account) === $expected, "$role: embed_termo");
      $check((bool) Views::getView('banners')->access('block_blog', $account) === $expected, "$role: banner");
      $check(Url::fromRoute('view.blog.page_gestao')->access($account) === $staff, "$role: gestão");
      $check($etm->getAccessControlHandler('node')->createAccess('blog', $account) === $staff, "$role: criar artigo");
      $listed = (bool) $nodes->getQuery()->accessCheck(TRUE)->condition('nid', $sample->id())->execute();
      $check($listed === $expected, "$role: entity query");
      $view = Views::getView('content');
      $view->setDisplay('page_1');
      $view->setExposedInput(['type' => 'blog']);
      $view->execute();
      $check(($view->result !== []) === $expected, "$role: view content");
      $check((bool) \Drupal::service(BlogPostQuery::class)->activeCategories() === $expected, "$role: categorias ativas");
      if (!$expected) {
        $check(!$sample->access('view all revisions', $account), "$role: revisões");
        $routes = [
          ['/blog', ['_route' => 'view.blog.page_1']],
          ['/taxonomy/term/' . $term->id(), ['_route' => 'entity.taxonomy_term.canonical', 'taxonomy_term' => $term]],
        ];
        foreach ($routes as [$path, $attributes]) {
          $request = Request::create($path, 'GET', [BlogTermSubscriber::FRAGMENT_PARAM => BlogTermSubscriber::FRAGMENT_VALUE]);
          $request->attributes->add($attributes);
          $event = new ControllerEvent(\Drupal::service('http_kernel'), fn () => NULL, $request, HttpKernelInterface::MAIN_REQUEST);
          \Drupal::service(BlogTermSubscriber::class)->onController($event);
          try {
            ($event->getController())();
            $check(FALSE, "$role: fragmento $path");
          }
          catch (AccessDeniedHttpException) {
          }
        }
      }
    }
    finally {
      $switcher->switchBack();
    }
  }

  $switcher->switchTo($accounts['moderador']);
  $related = \Drupal::service(BlogPostQuery::class)->related($sample);
  $switcher->switchBack();
  $check(count($related) <= 3, 'até 3 relacionados');
  foreach ($related as $r) {
    $check($r->id() !== $sample->id(), 'relacionado exclui o atual');
  }

  // Metatags de pré-visualização.
  $manager = \Drupal::service('metatag.manager');
  $share = function (?object $entity, ?array $raw = NULL) use ($manager): array {
    $raw ??= $entity ? $manager->tagsFromEntityWithDefaults($entity) : [];
    $head = $manager->generateElements($raw, $entity)['#attached']['html_head'] ?? [];
    $found = [];
    foreach (\Drupal::service(BlogShareMetadata::class)->complete($head, $entity) as [$element]) {
      $a = $element['#attributes'];
      if ($name = $a['property'] ?? $a['name'] ?? NULL) {
        $found[$name][] = (string) $a['content'];
      }
    }
    return $found;
  };
  $required = ['og:title', 'og:type', 'og:url', 'og:site_name', 'og:locale', 'og:image', 'og:image:type', 'og:image:width', 'og:image:height', 'og:image:alt', 'twitter:card', 'twitter:title', 'twitter:image', 'twitter:image:alt'];
  $clone = clone $sample;
  $clone->set('field_metatag', NULL);
  $clone->set('field_titulo', NULL);
  foreach (['artigo' => $clone, 'termo' => $term, 'listagem' => NULL] as $label => $entity) {
    $meta = $share($entity);
    foreach ($required as $name) {
      $check(count($meta[$name] ?? []) === 1, "$label: uma tag $name");
    }
    $check(($meta['twitter:image'] ?? 0) === ($meta['og:image'] ?? 1), "$label: twitter:image igual a og:image");
    $check(($meta['twitter:title'] ?? 0) === ($meta['og:title'] ?? 1), "$label: twitter:title igual a og:title");
  }
  $meta = $share($clone);
  foreach (['description', 'og:description', 'twitter:description', 'og:updated_time', 'article:published_time', 'article:modified_time'] as $name) {
    $check(count($meta[$name] ?? []) === 1, "artigo: uma tag $name");
  }
  $check(($meta['og:image:type'][0] ?? '') === 'image/jpeg', 'artigo: capa em JPEG');
  $check(($meta['author'][0] ?? '') === BlogPostPresenter::DEFAULT_AUTHOR, 'artigo: autor padrão');
  $check((bool) preg_match('/[+-]\d{2}:\d{2}$|Z$/', $meta['article:published_time'][0] ?? ''), 'artigo: data ISO 8601');
  $published_tags = array_filter($clone->get('field_tags')->referencedEntities(), fn ($t) => $t->isPublished());
  $check(count($meta['article:tag'] ?? []) === count($published_tags), 'artigo: uma article:tag por tag');

  $clone->set('field_metatag', json_encode(['title' => 'Título & "teste"', 'description' => 'Descrição própria', 'og_image' => 'https://example.com/foto.png']));
  $meta = $share($clone);
  $check(($meta['og:title'][0] ?? '') === 'Título & "teste"' && ($meta['twitter:title'][0] ?? '') === 'Título & "teste"', 'título personalizado na prévia');
  $check(($meta['og:description'][0] ?? '') === 'Descrição própria', 'descrição personalizada na prévia');
  $check(($meta['og:image:secure_url'][0] ?? '') === 'https://example.com/foto.png' && ($meta['og:image:type'][0] ?? '') === 'image/png', 'imagem personalizada com HTTPS e MIME');
  $check(!isset($meta['og:image:width']), 'imagem personalizada sem dimensões herdadas');

  $clone->set('field_metatag', NULL);
  $clone->set('field_imagem', NULL);
  $clone->set('field_text_simple', NULL);
  $meta = $share($clone);
  $check(str_ends_with($meta['og:image'][0] ?? '', 'og-share.png'), 'sem capa: imagem padrão');
  $check(!empty($meta['og:description'][0]), 'sem resumo: descrição alternativa');
}

echo ($restricted ? 'Modo restrito. ' : 'Modo público. ') . ($failures ? "$failures falha(s).\n" : "OK.\n");
if ($failures) {
  throw new \RuntimeException('Verificação do Blog falhou.');
}
