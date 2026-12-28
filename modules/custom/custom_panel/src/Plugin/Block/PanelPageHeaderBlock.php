<?php

namespace Drupal\custom_panel\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Controller\TitleResolverInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Provides the painel page header block.
 *
 * Displays the current route's page title as a styled header.
 * To set a custom title on a specific route, define _title or _title_callback
 * in that route's routing.yml.
 *
 * @Block(
 *   id = "custom_panel_page_header",
 *   admin_label = @Translation("Painel: cabeçalho da página"),
 *   category = @Translation("Custom Panel"),
 * )
 */
class PanelPageHeaderBlock extends BlockBase implements ContainerFactoryPluginInterface
{

  /**
   * @var \Drupal\Core\Controller\TitleResolverInterface
   */
  protected TitleResolverInterface $titleResolver;

  /**
   * @var \Drupal\Core\Routing\RouteMatchInterface
   */
  protected RouteMatchInterface $routeMatch;

  /**
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected RequestStack $requestStack;

  /**
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected AccountInterface $currentUser;

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    TitleResolverInterface $title_resolver,
    RouteMatchInterface $route_match,
    RequestStack $request_stack,
    AccountInterface $current_user,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->titleResolver = $title_resolver;
    $this->routeMatch = $route_match;
    $this->requestStack = $request_stack;
    $this->currentUser = $current_user;
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static
  {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('title_resolver'),
      $container->get('current_route_match'),
      $container->get('request_stack'),
      $container->get('current_user'),
    );
  }

  /**
   * Resolve the display label for the current user's primary role.
   */
  protected function resolveRoleLabel(): string
  {
    $roles = $this->currentUser->getRoles(TRUE);
    if (in_array('administrator', $roles)) {
      return (string) t('Administrador');
    }
    if (in_array('moderador', $roles)) {
      return (string) t('Moderador');
    }
    if (in_array('empresa', $roles)) {
      return (string) t('Empresa');
    }
    if (in_array('candidato', $roles)) {
      return (string) t('Estudante');
    }
    return (string) t('Usuário');
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array
  {
    $route = $this->routeMatch->getRouteObject();
    if (!$route) {
      return [];
    }

    $request = $this->requestStack->getCurrentRequest();
    $title = $this->titleResolver->getTitle($request, $route);

    // Alias limpo de criação de vaga: título amigável no cabeçalho do painel.
    $request_path = $request ? rtrim(rawurldecode($request->getPathInfo()), '/') ?: '/' : '';
    if ($request_path === '/painel/empresa/vagas/nova') {
      $title = $this->t('Nova Vaga');
    }

    $painel_url = Url::fromRoute('custom_panel.painel')->toString();

    return [
      '#theme' => 'custom_panel_page_header',
      '#title' => $title,
      '#subtitle' => $route->getDefault('_subtitle'),
      '#role_label' => $this->resolveRoleLabel(),
      '#painel_url' => $painel_url,
      '#cache' => [
        'contexts' => ['url.path', 'user.roles'],
      ],
    ];
  }
}
