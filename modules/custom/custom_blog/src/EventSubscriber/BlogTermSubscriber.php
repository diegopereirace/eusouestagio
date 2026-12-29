<?php

declare(strict_types=1);

namespace Drupal\custom_blog\EventSubscriber;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\Session\AccountInterface;
use Drupal\Component\Utility\Html;
use Drupal\custom_blog\BlogAccessPolicy;
use Drupal\taxonomy\TermInterface;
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
 */
final class BlogTermSubscriber implements EventSubscriberInterface {

  public function __construct(
    private readonly BlogAccessPolicy $policy,
    private readonly AccountInterface $currentUser,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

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

  public function onController(ControllerEvent $event): void {
    $term = $this->term($event->getRequest());
    if ($term) {
      $event->setController(fn () => $this->build($term));
    }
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
