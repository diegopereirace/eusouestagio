<?php

declare(strict_types=1);

namespace Drupal\custom_panel\Theme;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Theme\ThemeNegotiatorInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Mantém rotas /painel/* no tema front (shell do painel).
 *
 * node.settings.use_admin_theme faz /node/add|edit usarem o tema admin.
 * O alias /painel/empresa/vagas/nova → /node/add/vagas precisa continuar
 * dentro do layout com sidebar e cabeçalho do painel.
 */
final class PainelThemeNegotiator implements ThemeNegotiatorInterface {

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly RequestStack $requestStack,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function applies(RouteMatchInterface $route_match): bool {
    $request = $this->requestStack->getCurrentRequest();
    if ($request === NULL) {
      return FALSE;
    }

    $path = rawurldecode($request->getPathInfo());
    $path = rtrim($path, '/') ?: '/';

    return $path === '/painel' || str_starts_with($path, '/painel/');
  }

  /**
   * {@inheritdoc}
   */
  public function determineActiveTheme(RouteMatchInterface $route_match): ?string {
    $theme = $this->configFactory->get('system.theme')->get('default');
    return is_string($theme) && $theme !== '' ? $theme : NULL;
  }

}
