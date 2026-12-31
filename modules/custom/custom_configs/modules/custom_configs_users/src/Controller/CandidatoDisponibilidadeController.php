<?php

declare(strict_types=1);

namespace Drupal\custom_configs_users\Controller;

use Drupal\Component\Utility\EmailValidatorInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Flood\FloodInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Informa se nome de usuário e e-mail ainda podem ser usados no cadastro.
 */
final class CandidatoDisponibilidadeController extends ControllerBase {

  private const FLOOD_EVENT = 'custom_configs_users.candidato_disponibilidade';

  private const FLOOD_LIMIT = 40;

  private const FLOOD_WINDOW = 60;

  public function __construct(
    private readonly FloodInterface $flood,
    private readonly EmailValidatorInterface $emailValidator,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('flood'),
      $container->get('email.validator'),
    );
  }

  /**
   * Confere unicidade de usuário e e-mail antes do envio do cadastro.
   */
  public function check(Request $request): JsonResponse {
    $headers = [
      'Cache-Control' => 'no-store, no-cache, must-revalidate',
    ];

    $ip = (string) ($request->getClientIp() ?: 'unknown');
    if (!$this->flood->isAllowed(self::FLOOD_EVENT, self::FLOOD_LIMIT, self::FLOOD_WINDOW, $ip)) {
      return new JsonResponse(['message' => 'Muitas consultas. Tente novamente em instantes.'], 429, $headers);
    }
    $this->flood->register(self::FLOOD_EVENT, self::FLOOD_WINDOW, $ip);

    $payload = json_decode((string) $request->getContent(), TRUE);
    if (!is_array($payload)) {
      return new JsonResponse(['message' => 'Requisição inválida.'], 400, $headers);
    }

    $result = [];
    $storage = $this->entityTypeManager()->getStorage('user');

    if (array_key_exists('name', $payload)) {
      $name = trim((string) $payload['name']);
      $result['nameTaken'] = FALSE;
      if (mb_strlen($name) >= 3 && mb_strlen($name) <= 60) {
        $result['nameTaken'] = $storage->loadByProperties(['name' => $name]) !== [];
      }
    }

    if (array_key_exists('mail', $payload)) {
      $mail = trim((string) $payload['mail']);
      $result['mailTaken'] = FALSE;
      if ($mail !== '' && $this->emailValidator->isValid($mail)) {
        $result['mailTaken'] = $storage->loadByProperties(['mail' => $mail]) !== [];
      }
    }

    if ($result === []) {
      return new JsonResponse(['message' => 'Informe o nome de usuário ou o e-mail.'], 400, $headers);
    }

    return new JsonResponse($result, 200, $headers);
  }

}
