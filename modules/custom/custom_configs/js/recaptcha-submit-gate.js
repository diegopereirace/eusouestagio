/**
 * @file
 * Segura o submit até o reCAPTCHA v3 gerar token ou o widget v2 renderizar.
 *
 * O api.js do Google entra com async/defer; o contrib só preenche o hidden
 * depois de grecaptcha.execute(). Sem este gate, um Enter rápido envia
 * captcha_response vazio e o servidor recusa a verificação.
 */
((Drupal, once) => {
  'use strict';

  const WAIT_ATTR = 'data-recaptcha-gate-waiting';
  const PASS_ATTR = 'data-recaptcha-gate-pass';
  const TIMEOUT_MS = 15000;
  const POLL_MS = 50;
  const ERROR_CLASS = 'recaptcha-submit-gate-error';
  const ERROR_TEXT = 'A verificação de segurança ainda não carregou. Aguarde um instante e tente novamente.';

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

  function showError(form) {
    clearError(form);
    const box = document.createElement('div');
    box.className = ERROR_CLASS + ' alert alert-danger';
    box.setAttribute('role', 'alert');
    box.textContent = ERROR_TEXT;
    const captcha = form.querySelector('.captcha, .g-recaptcha, .recaptcha-v3-token');
    if (captcha && captcha.parentNode) {
      captcha.parentNode.insertBefore(box, captcha);
    }
    else {
      form.insertBefore(box, form.firstChild);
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
    return waitForGrecaptcha().then(() => waitUntil(() => isV2Rendered(widget), TIMEOUT_MS));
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
      // Sem trigger('change'): o hidden do contrib tem #ajax e um change
      // dispararia POST paralelo no meio do submit.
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
    form.submit();
  }

  function onSubmit(event) {
    const form = event.currentTarget;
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
    }).catch(() => {
      form.removeAttribute(WAIT_ATTR);
      setBusy(form, false);
      showError(form);
    });
  }

  Drupal.behaviors.customConfigsRecaptchaSubmitGate = {
    attach(context) {
      const scope = context && context.querySelectorAll ? context : document;
      const forms = [];
      if (scope instanceof HTMLFormElement) {
        forms.push(scope);
      }
      Array.prototype.forEach.call(scope.querySelectorAll('form'), (form) => {
        forms.push(form);
      });

      forms.forEach((form) => {
        if (!formHasCaptcha(form)) {
          return;
        }
        once('custom-configs-recaptcha-submit-gate', form).forEach((boundForm) => {
          boundForm.addEventListener('submit', onSubmit, true);
        });
      });
    },
  };

  window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
      return;
    }
    document.querySelectorAll('form[' + WAIT_ATTR + '], form[' + PASS_ATTR + ']').forEach((form) => {
      form.removeAttribute(WAIT_ATTR);
      form.removeAttribute(PASS_ATTR);
      setBusy(form, false);
    });
  });
})(Drupal, once);
