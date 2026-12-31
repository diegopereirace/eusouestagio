<?php

declare(strict_types=1);

namespace Drupal\custom_configs\Recaptcha;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\recaptcha_v3\Entity\ReCaptchaV3Action;
use Drupal\recaptcha_v3\ReCaptchaV3ActionInterface;
use ReCaptcha\ReCaptcha;
use ReCaptcha\RequestMethod\CurlPost;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Valida reCAPTCHA v3 e registra score e códigos omitidos pelo contrib.
 *
 * O contrib não grava score-threshold-not-met quando há fallback. Sem esse
 * registro o login falha sem causa visível no watchdog.
 */
final class RecaptchaV3SafeValidation {

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly RequestStack $requestStack,
    LoggerChannelFactoryInterface $loggerFactory,
  ) {
    $this->logger = $loggerFactory->get('recaptcha_v3');
  }

  /**
   * Canal de log do reCAPTCHA v3.
   *
   * @var \Psr\Log\LoggerInterface
   */
  private $logger;

  /**
   * Callback compatível com captcha_validate().
   */
  public function validate(mixed $solution, mixed $captcha_response, mixed $element, mixed $form_state): bool {
    if (!$form_state instanceof FormStateInterface) {
      return FALSE;
    }

    $user_input = $form_state->getUserInput();
    if (!empty($user_input['captcha_response'])) {
      $captcha_response = $user_input['captcha_response'];
    }

    $action_id = (string) $form_state->getTemporaryValue('recaptcha_v3_action_name');
    $action = ReCaptchaV3Action::load($action_id) ?? ReCaptchaV3Action::create([
      'id' => '',
      'label' => '',
      'threshold' => 1,
      'challenge' => 'default',
    ]);

    if (!class_exists(ReCaptcha::class)) {
      return FALSE;
    }

    $verification = $this->verify($action, (string) $captcha_response);
    $success = !empty($verification['success']);

    if (!$success) {
      $score = $verification['score'] ?? NULL;
      $this->logger->warning('reCAPTCHA v3 recusou o login: codes=@codes score=@score action=@action expected_action=@expected hostname=@hostname expected_hostname=@expected_hostname token_len=@token_len', [
        '@codes' => implode(',', array_map('strval', $verification['error-codes'] ?? [])),
        '@score' => $score === NULL ? 'null' : (string) $score,
        '@action' => (string) ($verification['action'] ?? ''),
        '@expected' => $action->id(),
        '@hostname' => (string) ($verification['hostname'] ?? ''),
        '@expected_hostname' => (string) ($this->requestStack->getCurrentRequest()?->getHost() ?? ''),
        '@token_len' => (string) strlen((string) $captcha_response),
      ]);
    }

    $error_message = $this->configFactory->get('recaptcha_v3.settings')->get('error_message');
    if ($success || !empty($error_message)) {
      $errors = $form_state->getErrors();
      if (isset($errors['captcha_response'])) {
        $form_state->clearErrors();
        foreach ($errors as $name => $error) {
          if ($name !== 'captcha_response') {
            $form_state->setErrorByName($name, $error);
          }
        }
      }
    }

    if (!$success && !empty($error_message)) {
      $form_state->setErrorByName('captcha_response', $error_message);
    }

    return $success;
  }

  /**
   * Consulta o Google com a action, o threshold e o hostname da config ativa.
   *
   * @return array<string, mixed>
   *   Resposta no formato de ReCaptcha\Response::toArray().
   */
  private function verify(ReCaptchaV3ActionInterface $action, string $captcha_response): array {
    $request = $this->requestStack->getCurrentRequest();
    $config = $this->configFactory->get('recaptcha_v3.settings');
    $recaptcha = new ReCaptcha($config->get('secret_key') ?: ' ', function_exists('curl_version') ? new CurlPost() : NULL);

    if ($config->get('verify_hostname') && $request) {
      $recaptcha->setExpectedHostname($request->getHost());
    }

    $response = $recaptcha
      ->setExpectedAction($action->id())
      ->setScoreThreshold($action->getThreshold())
      ->verify($captcha_response, $request?->getClientIp())
      ->toArray();

    return $response;
  }

}
