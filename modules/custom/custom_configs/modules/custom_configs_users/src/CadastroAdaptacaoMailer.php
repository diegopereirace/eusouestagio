<?php

declare(strict_types=1);

namespace Drupal\custom_configs_users;

use Drupal\Core\State\StateInterface;
use Drupal\Core\Url;
use Drupal\user\Entity\User;
use Drupal\user\UserDataInterface;

/**
 * Envia uma vez o aviso de adaptação às contas candidato incompletas.
 */
final class CadastroAdaptacaoMailer {

  public const STATE_PENDING = 'custom_configs_users.cadastro_adaptacao_pendente';

  public function __construct(
    private readonly StateInterface $state,
    private readonly UserDataInterface $userData,
  ) {}

  public function enqueue(): void {
    $this->state->set(self::STATE_PENDING, 1);
  }

  public function process(): string {
    if (!$this->mailThemeReady()) {
      $this->enqueue();
      return (string) t('Aviso de cadastro enfileirado para envio após o deploy.');
    }

    $lock = \Drupal::lock();
    if (!$lock->acquire('custom_configs_users.cadastro_adaptacao', 900.0)) {
      return (string) t('Envio do aviso de cadastro já em andamento.');
    }

    try {
      return $this->doProcess();
    }
    finally {
      $lock->release('custom_configs_users.cadastro_adaptacao');
    }
  }

  /**
   * Envio efetivo. Chamar só com o lock já adquirido.
   */
  private function doProcess(): string {
    $ids = \Drupal::entityQuery('user')
      ->accessCheck(FALSE)
      ->condition('roles', 'candidato')
      ->condition('status', 1)
      ->execute();

    $perfil_url = Url::fromUserInput('/painel/estudante/perfil', ['absolute' => TRUE])->toString();
    $mail_manager = \Drupal::service('plugin.manager.mail');
    $enviados = 0;
    $pulados = 0;
    $falhas = 0;

    foreach (User::loadMultiple($ids) as $user) {
      if (!EstudanteCadastroObrigatorio::isIncomplete($user)) {
        $pulados++;
        continue;
      }
      $uid = (int) $user->id();
      if ($this->userData->get('custom_configs_users', $uid, EstudanteCadastroObrigatorio::USER_DATA_MAIL)) {
        $pulados++;
        continue;
      }
      $email = trim((string) $user->getEmail());
      if ($email === '') {
        $pulados++;
        continue;
      }

      $nome = '';
      if ($user->hasField('field_nome_completo') && !$user->get('field_nome_completo')->isEmpty()) {
        $nome = trim((string) $user->get('field_nome_completo')->value);
      }
      if ($nome === '') {
        $nome = $user->getDisplayName();
      }

      $result = $mail_manager->mail(
        'custom_configs_users',
        'cadastro_adaptacao',
        $email,
        $user->getPreferredLangcode(),
        [
          'candidato_nome' => $nome,
          'perfil_url' => $perfil_url,
        ]
      );
      if (!empty($result['result'])) {
        $this->userData->set('custom_configs_users', $uid, EstudanteCadastroObrigatorio::USER_DATA_MAIL, 1);
        $enviados++;
      }
      else {
        $falhas++;
      }
    }

    if ($falhas === 0) {
      $this->state->delete(self::STATE_PENDING);
    }
    else {
      $this->enqueue();
    }

    return (string) t('Avisos enviados @enviados; contas ignoradas @pulados; falhas @falhas.', [
      '@enviados' => $enviados,
      '@pulados' => $pulados,
      '@falhas' => $falhas,
    ]);
  }

  public function processPending(): void {
    if (!$this->state->get(self::STATE_PENDING)) {
      return;
    }
    $this->process();
  }

  private function mailThemeReady(): bool {
    $registry = \Drupal::service('theme.registry')->get();
    return isset($registry['mimemail_message']);
  }

}
