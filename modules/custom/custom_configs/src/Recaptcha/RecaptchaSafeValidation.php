<?php

declare(strict_types=1);

namespace Drupal\custom_configs\Recaptcha;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslationInterface;
use ReCaptcha\ReCaptcha;
use ReCaptcha\RequestMethod;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Validação reCAPTCHA v2 com log textual (o contrib pode gravar @error NULL).
 */
final class RecaptchaSafeValidation {

  use StringTranslationTrait;

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly RequestStack $requestStack,
    private readonly ?RequestMethod $requestMethod,
    LoggerChannelFactoryInterface $logger_factory,
    TranslationInterface $string_translation,
  ) {
    $this->logger = $logger_factory->get('reCAPTCHA web service');
    $this->stringTranslation = $string_translation;
  }

  /**
   * Logger do canal reCAPTCHA.
   *
   * @var \Psr\Log\LoggerInterface
   */
  private $logger;

  /**
   * Callback compatível com captcha_validate().
   */
  public function validate(mixed $solution, mixed $response, mixed $element, mixed $form_state): bool {
    if ($this->requestMethod === NULL || !class_exists(ReCaptcha::class)) {
      return FALSE;
    }

    $config = $this->configFactory->get('recaptcha.settings');
    $request = $this->requestStack->getCurrentRequest();
    if ($request === NULL) {
      return FALSE;
    }

    $recaptcha_response = $request->request->get('g-recaptcha-response');
    $recaptcha_secret_key = $config->get('secret_key');
    if (empty($recaptcha_response) || empty($recaptcha_secret_key)) {
      return FALSE;
    }

    $recaptcha = new ReCaptcha($recaptcha_secret_key, $this->requestMethod);
    if ($config->get('verify_hostname')) {
      $recaptcha->setExpectedHostname($request->getHost());
    }

    $resp = $recaptcha->verify(
      (string) $recaptcha_response,
      (string) $request->getClientIp()
    );

    if ($resp->isSuccess()) {
      return TRUE;
    }

    $error_codes = [
      'action-mismatch' => $this->t('Expected action did not match.'),
      'apk_package_name-mismatch' => $this->t('Expected APK package name did not match.'),
      'bad-response' => $this->t('Did not receive a 200 from the service.'),
      'bad-request' => $this->t('The request is invalid or malformed.'),
      'connection-failed' => $this->t('Could not connect to service.'),
      'invalid-input-response' => $this->t('The response parameter is invalid or malformed.'),
      'invalid-input-secret' => $this->t('The secret parameter is invalid or malformed.'),
      'invalid-json' => $this->t('The json response is invalid or malformed.'),
      'missing-input-response' => $this->t('The response parameter is missing.'),
      'missing-input-secret' => $this->t('The secret parameter is missing.'),
      'hostname-mismatch' => $this->t('Expected hostname did not match.'),
    ];
    $info_codes = [
      'challenge-timeout' => $this->t('Challenge timeout.'),
      'score-threshold-not-met' => $this->t('Score threshold not met.'),
      'timeout-or-duplicate' => $this->t('The challenge response timed out or was already verified.'),
      'unknown-error' => $this->t('Not a success, but no error codes received!'),
    ];

    foreach ($resp->getErrorCodes() as $code) {
      $code = (string) $code;
      if (isset($info_codes[$code])) {
        $this->logger->info('@info', ['@info' => (string) $info_codes[$code]]);
        continue;
      }
      if (isset($error_codes[$code])) {
        $message = (string) $error_codes[$code];
      }
      else {
        $message = (string) $info_codes['unknown-error'] . ' (' . $code . ')';
      }
      $this->logger->error('@error', ['@error' => $message]);
    }

    return FALSE;
  }

}
