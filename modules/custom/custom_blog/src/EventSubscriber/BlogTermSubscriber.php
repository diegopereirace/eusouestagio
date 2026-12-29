<?php

declare(strict_types=1);

namespace Drupal\custom_blog\EventSubscriber;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\Security\TrustedCallbackInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Component\Utility\Html;
use Drupal\custom_blog\BlogAccessPolicy;
use Drupal\custom_blog\BlogPostPresenter;
use Drupal\metatag\MetatagManagerInterface;
use Drupal\taxonomy\TermInterface;
use Drupal\views\ViewExecutable;
use Drupal\views\Views;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Serve a listagem do Blog na rota canônica de tags e categorias.
 *
 * A rota canônica é atendida pela View taxonomy_term, que não verifica o
 * acesso ao termo; por isso a checagem acontece aqui, antes do controller.
 *
 * Com ?_blog=fragmento, as mesmas rotas devolvem só o HTML da listagem.
 * O seletor fica na URL porque o cache de página do Drupal ignora cabeçalhos.
 */
final class BlogTermSubscriber implements EventSubscriberInterface, TrustedCallbackInterface {

  public const FRAGMENT_PARAM = '_blog';
  public const FRAGMENT_VALUE = 'fragmento';

  public function __construct(
    private readonly BlogAccessPolicy $policy,
    private readonly AccountInterface $currentUser,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly RendererInterface $renderer,
    private readonly MetatagManagerInterface $metatagManager,
  ) {}

  public static function trustedCallbacks(): array {
    return ['preRenderFragment'];
  }

  public static function getSubscribedEvents(): array {
    return [
      // Depois do AccessListener (31).
      KernelEvents::REQUEST => ['onRequest', 30],
      KernelEvents::CONTROLLER => ['onController', 0],
    ];
  }

  public function onRequest(RequestEvent $event): void {
    $request = $event->getRequest();
    $term = $this->term($request);
    if (!$term) {
      return;
    }
    if (!$term->access('view', $this->currentUser)) {
      throw new AccessDeniedHttpException();
    }
    if ($request->attributes->get('_route') !== 'entity.taxonomy_term.canonical') {
      throw new NotFoundHttpException();
    }
  }

  /**
   * O evento CONTROLLER ocorre depois do AccessListener.
   */
  public function onController(ControllerEvent $event): void {
    $request = $event->getRequest();
    $term = $this->term($request);
    $is_fragment = ($request->query->all()[self::FRAGMENT_PARAM] ?? NULL) === self::FRAGMENT_VALUE;
    if ($is_fragment && ($term || $request->attributes->get('_route') === 'view.blog.page_1')) {
      $event->setController(fn () => $this->fragment($term));
    }
    elseif ($term) {
      $event->setController(fn () => $this->build($term));
    }
  }

  private function fragment(?TermInterface $term): CacheableResponse {
    $display = $term ? 'embed_termo' : 'page_1';
    $view = Views::getView('blog');
    if (!$this->policy->canView($this->currentUser) || !$view || !$view->access($display, $this->currentUser)) {
      throw new AccessDeniedHttpException();
    }
    // O parâmetro permanece na requisição: removê-lo faria o cache dinâmico
    // gravar o fragmento na chave da página completa.
    $build = [
      '#pre_render' => [[$this, 'preRenderFragment']],
      '#blog_display' => $display,
      '#blog_term' => $term,
      '#cache' => ['keys' => ['custom_blog', 'fragment', $display, (string) ($term?->id() ?? 0)]],
    ];
    $cache = CacheableMetadata::createFromRenderArray($build)
      ->merge($this->policy->cacheability())
      ->addCacheTags([...BlogPostPresenter::CACHE_TAGS, 'config:views.view.blog', 'config:metatag_defaults_list', 'config:system.site'])
      ->addCacheContexts(['url.query_args:page', 'url.query_args:' . self::FRAGMENT_PARAM, 'languages:language_interface', 'theme', 'user.permissions']);
    if ($term) {
      $cache->addCacheableDependency($term);
    }
    $cache->applyTo($build);

    $html = (string) $this->renderer->renderRoot($build);
    $html = preg_replace(['/([?&]|&amp;)' . self::FRAGMENT_PARAM . '=' . self::FRAGMENT_VALUE . '(?:&amp;|&)/', '/(?:&amp;|&)' . self::FRAGMENT_PARAM . '=' . self::FRAGMENT_VALUE . '/'], ['$1', ''], $html);
    $response = new CacheableResponse($html, 200, [
      'Content-Type' => 'text/html; charset=UTF-8',
      'X-Robots-Tag' => 'noindex',
    ]);
    $response->addCacheableDependency(CacheableMetadata::createFromRenderArray($build));
    return $response;
  }

  /**
   * Monta o fragmento apenas quando ele não está no cache.
   */
  public function preRenderFragment(array $build): array {
    $term = $build['#blog_term'];
    $view = Views::getView('blog');
    $build['view'] = $view->buildRenderable($build['#blog_display'], $term ? [$term->id()] : []);
    $build['#prefix'] = Markup::create('<div data-blog-fragment data-blog-title="' . Html::escape($this->title($term, $view)) . '">');
    $build['#suffix'] = '</div>';
    return $build;
  }

  /**
   * Mesmo título que o Metatag aplica à página completa.
   */
  private function title(?TermInterface $term, ViewExecutable $view): string {
    $entity = $term ?? $view->storage;
    $tags = metatag_get_default_tags($term) ?: [];
    if ($term) {
      $tags = $this->metatagManager->tagsFromEntity($term) + $tags;
    }
    $context = ['entity' => $entity];
    \Drupal::moduleHandler()->alter('metatags', $tags, $context);
    if (!empty($tags['title'])) {
      $raw = $this->metatagManager->generateRawElements(['title' => $tags['title']], $context['entity']);
      $value = $raw['title']['#attributes']['content'] ?? $raw['title']['#value'] ?? '';
      if ((string) $value !== '') {
        return html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
      }
    }
    return (string) ($term?->label() ?? 'Blog');
  }

  private function build(TermInterface $term): array {
    $view = Views::getView('blog');
    if (!$view || !$view->access('embed_termo', $this->currentUser)) {
      throw new AccessDeniedHttpException();
    }
    $build = $view->buildRenderable('embed_termo', [$term->id()]);
    $build['#title'] = Markup::create(Html::escape($term->label()));
    $cache = CacheableMetadata::createFromRenderArray($build)
      ->merge($this->policy->cacheability())
      ->addCacheableDependency($term)
      ->addCacheContexts(['url.query_args:page']);
    $cache->applyTo($build);
    return $build;
  }

  private function term(Request $request): ?TermInterface {
    $route = $request->attributes->get('_route');
    if (!in_array($route, ['entity.taxonomy_term.canonical', 'view.taxonomy_term.feed_1'], TRUE)) {
      return NULL;
    }
    $term = $request->attributes->get('taxonomy_term');
    if (!$term instanceof TermInterface) {
      if (!preg_match('~^/taxonomy/term/(\d+)~', $request->getPathInfo(), $m)) {
        return NULL;
      }
      $term = $this->entityTypeManager->getStorage('taxonomy_term')->load((int) $m[1]);
    }
    return $term instanceof TermInterface && in_array($term->bundle(), BlogAccessPolicy::VOCABULARIES, TRUE) ? $term : NULL;
  }

}
