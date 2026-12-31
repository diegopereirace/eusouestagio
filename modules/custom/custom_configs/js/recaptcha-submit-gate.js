/**
 * @file
 * Segura o submit até o reCAPTCHA v3 gerar token ou o widget v2 ser resolvido.
 *
 * O script entra no <head> e escuta submit no document, antes do formulário
 * ficar interativo. Assim o gerenciador de senhas não envia o POST enquanto
 * o api.js (async/defer) ainda não gerou o token.
 */
(function () {
  'use strict';

  if (window.__eseRecaptchaSubmitGate) {
    return;
  }
  window.__eseRecaptchaSubmitGate = true;

  const WAIT_ATTR = 'data-recaptcha-gate-waiting';
  const PASS_ATTR = 'data-recaptcha-gate-pass';
  const TIMEOUT_MS = 15000;
  const POLL_MS = 50;
  const ERROR_CLASS = 'recaptcha-submit-gate-error';
  const ERROR_LOAD = 'A verificação de segurança ainda não carregou. Aguarde um instante e tente novamente.';
  const ERROR_V2 = 'Marque a caixa Não sou um robô para continuar.';

  function formHasCaptcha(form) {
    return !!(
      form.querySelector('.recaptcha-v3-token')
      || form.querySelector('.g-recaptcha')
      || form.querySelector('input[name="captcha_response"]')
      || form.querySelector('textarea[name="g-recaptcha-response"]')
    );
  }

  function v2Widget(form) {
    return form.querySelector('.g-recaptcha');
  }

  function v3TokenInput(form) {
    return form.querySelector('.recaptcha-v3-token');
  }

  function v2Response(form) {
    const field = form.querySelector('textarea[name="g-recaptcha-response"], input[name="g-recaptcha-response"]');
    return field && field.value ? field.value : '';
  }

  function submitButtons(form) {
    return Array.prototype.slice.call(
      form.querySelectorAll('input[type="submit"], button[type="submit"], button:not([type])'),
    );
  }

  function setBusy(form, busy) {
    submitButtons(form).forEach((button) => {
      if (busy) {
        button.setAttribute('aria-busy', 'true');
      }
      else {
        button.removeAttribute('aria-busy');
      }
    });
  }

  function clearError(form) {
    const existing = form.querySelector('.' + ERROR_CLASS);
    if (existing) {
      existing.remove();
    }
  }

  function showError(form, message) {
    clearError(form);
    const box = document.createElement('div');
    box.className = ERROR_CLASS + ' alert alert-danger';
    box.setAttribute('role', 'alert');
    box.textContent = message;
    const captcha = form.querySelector('.captcha, .g-recaptcha, .recaptcha-v3-token');
    if (captcha && captcha.parentNode) {
      captcha.parentNode.insertBefore(box, captcha);
    }
    else {
      form.insertBefore(box, form.firstChild);
    }
    if (typeof box.scrollIntoView === 'function') {
      box.scrollIntoView({ block: 'center', behavior: 'smooth' });
    }
  }

  function waitUntil(predicate, timeoutMs) {
    return new Promise((resolve, reject) => {
      const started = Date.now();
      const tick = () => {
        try {
          if (predicate()) {
            resolve();
            return;
          }
        }
        catch (e) {
          // Continua o polling até o timeout.
        }
        if (Date.now() - started >= timeoutMs) {
          reject(new Error('timeout'));
          return;
        }
        window.setTimeout(tick, POLL_MS);
      };
      tick();
    });
  }

  function grecaptchaReady() {
    return typeof window.grecaptcha !== 'undefined'
      && typeof window.grecaptcha.ready === 'function';
  }

  function waitForGrecaptcha() {
    return waitUntil(grecaptchaReady, TIMEOUT_MS).then(() => new Promise((resolve) => {
      window.grecaptcha.ready(() => resolve());
    }));
  }

  function isV2Rendered(widget) {
    return !!(widget && (widget.classList.contains('recaptcha-processed') || widget.querySelector('iframe')));
  }

  function prepareV2(form) {
    const widget = v2Widget(form);
    return waitForGrecaptcha()
      .then(() => waitUntil(() => isV2Rendered(widget), TIMEOUT_MS))
      .then(() => {
        if (!v2Response(form)) {
          const error = new Error('v2-unsolved');
          error.gateMessage = ERROR_V2;
          throw error;
        }
      });
  }

  function prepareV3(form) {
    const input = v3TokenInput(form);
    if (!input) {
      return Promise.reject(new Error('missing-token-input'));
    }
    const siteKey = input.getAttribute('data-recaptcha-v3-site-key');
    const action = input.getAttribute('data-recaptcha-v3-action');
    if (!siteKey) {
      return Promise.reject(new Error('missing-site-key'));
    }

    return waitForGrecaptcha().then(() => {
      if (typeof window.grecaptcha.execute !== 'function') {
        throw new Error('execute-unavailable');
      }
      return window.grecaptcha.execute(siteKey, { action: action || 'submit' });
    }).then((token) => {
      if (!token) {
        throw new Error('empty-token');
      }
      // Sem disparar change: o hidden do contrib tem #ajax.
      input.value = token;
    });
  }

  function prepareCaptcha(form) {
    if (v2Widget(form)) {
      return prepareV2(form);
    }
    if (v3TokenInput(form)) {
      return prepareV3(form);
    }
    return Promise.resolve();
  }

  function resumeSubmit(form, submitter) {
    form.setAttribute(PASS_ATTR, '1');
    if (typeof form.requestSubmit === 'function') {
      if (submitter && submitter.form === form && !submitter.disabled) {
        form.requestSubmit(submitter);
        return;
      }
      form.requestSubmit();
      return;
    }
    HTMLFormElement.prototype.submit.call(form);
  }

  function onSubmit(event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !formHasCaptcha(form)) {
      return;
    }

    if (form.getAttribute(PASS_ATTR) === '1') {
      form.removeAttribute(PASS_ATTR);
      return;
    }

    if (form.getAttribute(WAIT_ATTR) === '1') {
      event.preventDefault();
      event.stopImmediatePropagation();
      return;
    }

    event.preventDefault();
    event.stopImmediatePropagation();
    form.setAttribute(WAIT_ATTR, '1');
    setBusy(form, true);
    clearError(form);

    const submitter = event.submitter || null;

    prepareCaptcha(form).then(() => {
      form.removeAttribute(WAIT_ATTR);
      setBusy(form, false);
      resumeSubmit(form, submitter);
    }).catch((error) => {
      form.removeAttribute(WAIT_ATTR);
      setBusy(form, false);
      showError(form, (error && error.gateMessage) || ERROR_LOAD);
    });
  }

  document.addEventListener('submit', onSubmit, true);
})();
