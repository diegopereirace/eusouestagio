/**
 * @file
 * Impede o POST dos formulários com reCAPTCHA enquanto o desafio não está pronto.
 *
 * O botão de envio fica desabilitado até o token v3 existir ou o checkbox v2
 * ser marcado. Também intercepta submit e HTMLFormElement.submit(), usados
 * por Enter e por gerenciadores de senha.
 */
(function () {
  'use strict';

  if (window.__eseRecaptchaSubmitGate) {
    return;
  }
  window.__eseRecaptchaSubmitGate = true;

  const WAIT_ATTR = 'data-recaptcha-gate-waiting';
  const PASS_ATTR = 'data-recaptcha-gate-pass';
  const ARMED_ATTR = 'data-recaptcha-gate-armed';
  const READY_ATTR = 'data-recaptcha-gate-ready';
  const DISABLED_ATTR = 'data-recaptcha-gate-disabled';
  const TIMEOUT_MS = 15000;
  const POLL_MS = 50;
  const ERROR_CLASS = 'recaptcha-submit-gate-error';
  const ERROR_LOAD = 'A verificação de segurança ainda não carregou. Aguarde um instante e tente novamente.';
  const ERROR_V2 = 'Marque a caixa Não sou um robô para continuar.';
  const nativeSubmit = HTMLFormElement.prototype.submit;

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

  function lockForm(form) {
    if (form.getAttribute(READY_ATTR) === '1') {
      return;
    }
    submitButtons(form).forEach((button) => {
      if (!button.disabled) {
        button.disabled = true;
        button.setAttribute(DISABLED_ATTR, '1');
      }
      button.setAttribute('aria-busy', 'true');
    });
  }

  function unlockForm(form) {
    submitButtons(form).forEach((button) => {
      if (button.getAttribute(DISABLED_ATTR) === '1') {
        button.disabled = false;
        button.removeAttribute(DISABLED_ATTR);
      }
      button.removeAttribute('aria-busy');
    });
    form.setAttribute(READY_ATTR, '1');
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

  function waitForV2Solved(form) {
    const widget = v2Widget(form);
    return waitForGrecaptcha()
      .then(() => waitUntil(() => isV2Rendered(widget), TIMEOUT_MS))
      .then(() => waitUntil(() => !!v2Response(form), 10 * 60 * 1000));
  }

  function shieldTokenChanges(form) {
    const input = v3TokenInput(form);
    if (!input) {
      return;
    }
    if (input.getAttribute('data-recaptcha-gate-shield') !== '1') {
      input.setAttribute('data-recaptcha-gate-shield', '1');
      // O contrib dispara change via jQuery e o hidden tem #ajax: isso
      // verificaria o token antes do POST (timeout-or-duplicate).
      input.addEventListener('change', (event) => {
        event.stopImmediatePropagation();
      }, true);
    }
    if (window.jQuery) {
      window.jQuery(input).off('change');
    }
  }

  function prepareV3(form) {
    const input = v3TokenInput(form);
    if (!input) {
      return Promise.reject(new Error('missing-token-input'));
    }
    shieldTokenChanges(form);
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
      shieldTokenChanges(form);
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

  function armCaptcha(form) {
    if (v2Widget(form)) {
      return waitForV2Solved(form);
    }
    return prepareCaptcha(form);
  }

  function resumeSubmit(form, submitter, useNative) {
    form.setAttribute(PASS_ATTR, '1');
    unlockForm(form);
    if (useNative) {
      nativeSubmit.call(form);
      return;
    }
    if (typeof form.requestSubmit === 'function') {
      if (submitter && submitter.form === form && !submitter.disabled) {
        form.requestSubmit(submitter);
        return;
      }
      form.requestSubmit();
      return;
    }
    nativeSubmit.call(form);
  }

  function runGate(form, submitter, useNative) {
    if (form.getAttribute(WAIT_ATTR) === '1') {
      return;
    }

    form.setAttribute(WAIT_ATTR, '1');
    lockForm(form);
    setBusy(form, true);
    clearError(form);

    prepareCaptcha(form).then(() => {
      form.removeAttribute(WAIT_ATTR);
      setBusy(form, false);
      resumeSubmit(form, submitter, useNative);
    }).catch((error) => {
      form.removeAttribute(WAIT_ATTR);
      setBusy(form, false);
      if (v2Widget(form) && !v2Response(form)) {
        lockForm(form);
      }
      else {
        unlockForm(form);
      }
      showError(form, (error && error.gateMessage) || ERROR_LOAD);
    });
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

    event.preventDefault();
    event.stopImmediatePropagation();
    runGate(form, event.submitter || null, false);
  }

  function armForm(form) {
    if (!(form instanceof HTMLFormElement) || !formHasCaptcha(form)) {
      return;
    }
    if (form.getAttribute(ARMED_ATTR) === '1') {
      shieldTokenChanges(form);
      return;
    }
    form.setAttribute(ARMED_ATTR, '1');
    form.setAttribute(READY_ATTR, '0');
    shieldTokenChanges(form);
    lockForm(form);
    armCaptcha(form).then(() => {
      unlockForm(form);
      clearError(form);
    }).catch((error) => {
      if (v2Widget(form)) {
        lockForm(form);
        showError(form, (error && error.gateMessage) || ERROR_V2);
        return;
      }
      unlockForm(form);
      showError(form, (error && error.gateMessage) || ERROR_LOAD);
    });
  }

  function armAll(root) {
    const scope = root && root.querySelectorAll ? root : document;
    if (scope instanceof HTMLFormElement) {
      armForm(scope);
    }
    Array.prototype.forEach.call(scope.querySelectorAll('form'), armForm);
  }

  HTMLFormElement.prototype.submit = function () {
    if (formHasCaptcha(this) && this.getAttribute(PASS_ATTR) !== '1') {
      runGate(this, null, true);
      return;
    }
    return nativeSubmit.apply(this, arguments);
  };

  document.addEventListener('submit', onSubmit, true);

  const observer = new MutationObserver(() => {
    armAll(document);
  });
  observer.observe(document.documentElement, { childList: true, subtree: true });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => armAll(document));
  }
  else {
    armAll(document);
  }

  // Drupal behaviors ligam o #ajax depois deste IIFE: reaplica o shield.
  const shieldUntil = Date.now() + 8000;
  const shieldTimer = window.setInterval(() => {
    document.querySelectorAll('form').forEach((form) => {
      if (form instanceof HTMLFormElement && v3TokenInput(form)) {
        shieldTokenChanges(form);
      }
    });
    if (Date.now() >= shieldUntil) {
      window.clearInterval(shieldTimer);
    }
  }, 250);
})();
