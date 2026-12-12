<?php

namespace Drupal\custom_panel\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\custom_panel\Form\CandidatoEditForm;
use Drupal\custom_panel\Form\EmpresaEditForm;
use Drupal\user\UserInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

class PanelController extends ControllerBase
{

  /**
   * Página /painel: redireciona para a rota correta conforme a role.
   */
  public function index(): array|RedirectResponse
  {
    $user = $this->entityTypeManager()->getStorage('user')->load($this->currentUser()->id());

    if (!$user instanceof UserInterface) {
      return new RedirectResponse(Url::fromRoute('<front>')->toString());
    }

    $route = _custom_panel_resolve_post_login_route($user);
    if ($route) {
      return new RedirectResponse(Url::fromRoute($route)->toString());
    }

    // Usuários sem role de painel vão para o perfil padrão do Drupal.
    return new RedirectResponse(Url::fromRoute('user.page')->toString());
  }

  /**
   * Página /painel/estudante/perfil.
   */
  public function estudantePerfil(): array
  {
    return $this->formBuilder()->getForm(CandidatoEditForm::class);
  }

  /**
   * Página /painel/empresa/perfil.
   */
  public function empresaPerfil(): array
  {
    return $this->formBuilder()->getForm(EmpresaEditForm::class);
  }
}
