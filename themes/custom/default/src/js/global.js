(function (Drupal, drupalSettings, once) {
  'use strict';

  const CONSENT_COOKIE_NAME = 'lgpd_consent';
  const CONSENT_REJECTED = 'rejected';
  const CONSENT_ACCEPTED = 'accepted';

  function setFunctionalCookie(name, value, days) {
    const date = new Date();
    date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
    const expires = '; expires=' + date.toUTCString();
    document.cookie = name + '=' + encodeURIComponent(value) + expires + '; path=/; SameSite=Lax';
  }

  function getCookie(name) {
    const nameEQ = name + '=';
    const cookies = document.cookie.split(';');

    for (let index = 0; index < cookies.length; index += 1) {
      let cookieItem = cookies[index];
      while (cookieItem.charAt(0) === ' ') {
        cookieItem = cookieItem.substring(1, cookieItem.length);
      }
      if (cookieItem.indexOf(nameEQ) === 0) {
        return decodeURIComponent(cookieItem.substring(nameEQ.length, cookieItem.length));
      }
    }

    return null;
  }

  function pushConsentDenied() {
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({
      event: 'lgpd_consent_update',
      analytics_storage: 'denied',
      ad_storage: 'denied',
      ad_user_data: 'denied',
      ad_personalization: 'denied',
    });
  }

  function hasDecision() {
    const consentValue = getCookie(CONSENT_COOKIE_NAME);
    return consentValue === CONSENT_REJECTED || consentValue === CONSENT_ACCEPTED;
  }

  function hideBanner() {
    const banner = document.querySelector('#lgpd-cookie-banner');
    if (!banner) {
      return;
    }

    banner.classList.remove('is-visible');
    banner.setAttribute('hidden', 'hidden');
  }

  function showBanner() {
    const banner = document.querySelector('#lgpd-cookie-banner');
    if (!banner) {
      return;
    }
    banner.removeAttribute('hidden');
    requestAnimationFrame(() => {
      banner.classList.add('is-visible');
    });
  }

  function writeAcceptedConsent() {
    setFunctionalCookie(CONSENT_COOKIE_NAME, CONSENT_ACCEPTED, 365);
    hideBanner();
  }

  function writeRejectedConsent() {
    setFunctionalCookie(CONSENT_COOKIE_NAME, CONSENT_REJECTED, 365);
    pushConsentDenied();
    hideBanner();
  }

  function ensureBannerMarkup() {
    if (document.querySelector('#lgpd-cookie-banner')) {
      return;
    }

    const bannerElement = document.createElement('div');
    bannerElement.id = 'lgpd-cookie-banner';
    bannerElement.className = 'lgpd-cookie-banner';
    bannerElement.setAttribute('hidden', 'hidden');
    bannerElement.innerHTML = [
      '<div class="lgpd-cookie-banner__content">',
      '  <p class="lgpd-cookie-banner__text">Utilizamos cookies para melhorar sua experiência de navegação. Você pode aceitar ou rejeitar cookies não essenciais.</p>',
      '  <div class="lgpd-cookie-banner__actions">',
      '    <button type="button" class="lgpd-cookie-banner__btn lgpd-cookie-banner__btn--ghost" id="btn-rejeitar-cookies">Negar</button>',
      '    <button type="button" class="lgpd-cookie-banner__btn" id="btn-aceitar-cookies">Aceitar</button>',
      '  </div>',
      '</div>',
    ].join('');

    document.body.appendChild(bannerElement);
  }

  function blockEmbedsWithoutConsent(context) {
    const consentValue = getCookie(CONSENT_COOKIE_NAME);
    const mustBlock = !consentValue || consentValue === CONSENT_REJECTED;

    if (!mustBlock) {
      return;
    }

    once('lgpd-embed-consent-block', '.embed-requires-consent', context).forEach((iframeElement) => {
      const currentSrc = iframeElement.getAttribute('src');
      if (currentSrc) {
        iframeElement.setAttribute('data-src', currentSrc);
        iframeElement.removeAttribute('src');
      }

      iframeElement.setAttribute('data-consent-blocked', 'true');

      const parentContainer = iframeElement.parentElement;
      if (!parentContainer) {
        return;
      }

      if (!parentContainer.querySelector('.embed-consent-warning')) {
        const warningElement = document.createElement('div');
        warningElement.className = 'embed-consent-warning';
        warningElement.textContent = 'Para visualizar este conteúdo, aceite os cookies no banner de consentimento.';
        parentContainer.insertBefore(warningElement, iframeElement);
      }
    });
  }

  function enforceDeniedConsentOnLoad() {
    if (getCookie(CONSENT_COOKIE_NAME) === CONSENT_REJECTED) {
      pushConsentDenied();
      hideBanner();
    }
  }

  // ── Sidebar Painel: limita altura ao topo do rodapé ──────────────────────
  Drupal.behaviors.painelSidebarBounds = {
    attach(context) {
      once('painelSidebarBounds', '#sidebar-painel', context).forEach((sidebar) => {
        const header = document.querySelector('#header');
        const footer = document.querySelector('.site-footer-custom');
        if (!header || !footer) return;

        function update() {
          const headerRect = header.getBoundingClientRect();
          const footerRect = footer.getBoundingClientRect();
          const mainEl = document.querySelector('#main');
          const sidebarTop = Math.max(0, headerRect.bottom);
          const sidebarBottom = Math.min(window.innerHeight, footerRect.top);
          const maxH = Math.max(0, sidebarBottom - sidebarTop);
          sidebar.style.top = sidebarTop + 'px';
          sidebar.style.maxHeight = maxH + 'px';
          if (mainEl) {
            sidebar.style.left = '0px';
          }
          sidebar.style.visibility = 'visible';
        }

        window.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update, { passive: true });
        // Garante cálculo após layout completo no carregamento inicial
        requestAnimationFrame(() => requestAnimationFrame(update));
        window.addEventListener('load', update, { once: true });
      });
    },
  };

  Drupal.behaviors.defaultBannerSearchRedirect = {
    attach(context) {
      once('defaultBannerSearchRedirect', '.banner-search-card form[data-banner-search-redirect="true"]', context).forEach((form) => {
        form.addEventListener('submit', (event) => {
          const action = form.getAttribute('action') || '/estudantes';

          event.preventDefault();
          event.stopPropagation();
          if (typeof event.stopImmediatePropagation === 'function') {
            event.stopImmediatePropagation();
          }

          const formData = new FormData(form);
          const params = new URLSearchParams();

          formData.forEach((value, key) => {
            if (['form_build_id', 'form_token', 'form_id', '_triggering_element_name', '_triggering_element_value', 'op'].includes(key)) {
              return;
            }

            const normalizedValue = String(value).trim();
            if (normalizedValue !== '') {
              params.set(key, normalizedValue);
            }
          });

          const targetUrl = params.toString() ? `${action}?${params.toString()}` : action;
          window.location.assign(targetUrl);
        }, true);
      });
    },
  };

  Drupal.behaviors.defaultLgpdBanner = {
    attach(context) {
      ensureBannerMarkup();

      once('lgpd-cookie-accept-handler', '#btn-aceitar-cookies', context).forEach((acceptButton) => {
        acceptButton.addEventListener('click', (event) => {
          event.preventDefault();
          writeAcceptedConsent();
        });
      });

      once('lgpd-cookie-reject-handler', '#btn-rejeitar-cookies', context).forEach((rejectButton) => {
        rejectButton.addEventListener('click', (event) => {
          event.preventDefault();
          writeRejectedConsent();
        });
      });

      enforceDeniedConsentOnLoad();
      blockEmbedsWithoutConsent(context);

      if (!hasDecision()) {
        showBanner();
      }
    },
  };

  /**
   * Remove backdrop Bootstrap órfão (ex.: após cache clear / BigPipe) que
   * deixa a página com overlay e sem modal clicável.
   */
  function purgeOrphanModalBackdrops() {
    if (document.querySelector('.modal.show, .app-feedback-modal.show')) {
      return;
    }

    const orphans = document.querySelectorAll('.modal-backdrop');
    if (!orphans.length && !document.body.classList.contains('modal-open')) {
      return;
    }

    orphans.forEach((backdrop) => backdrop.remove());
    document.body.classList.remove('modal-open');
    document.body.style.removeProperty('overflow');
    document.body.style.removeProperty('padding-right');
  }

  Drupal.behaviors.defaultPurgeOrphanModalBackdrops = {
    attach(context) {
      if (context !== document) {
        return;
      }

      once('purge-orphan-modal-backdrops', 'body', context).forEach(() => {
        purgeOrphanModalBackdrops();
        window.addEventListener('load', purgeOrphanModalBackdrops, { once: true });
        // BigPipe / mensagem tardia: se o modal sumir e o backdrop ficar, libera.
        window.setTimeout(purgeOrphanModalBackdrops, 1500);
        window.setTimeout(purgeOrphanModalBackdrops, 4000);
      });
    },
  };

  // Acessibilidade: marca o link ativo do menu do header com aria-current="page".
  Drupal.behaviors.defaultMenuAriaCurrent = {
    attach(context) {
      once('menu-aria-current', '#header .nav-link.is-active, #header .nav-link.active', context).forEach((link) => {
        if (!link.hasAttribute('aria-current')) link.setAttribute('aria-current', 'page');
      });
    },
  };

  // Header desktop: classe is-scrolled após 16px de rolagem (compacto só >=1200px via CSS).
  Drupal.behaviors.defaultHeaderScroll = {
    attach(context) {
      once('header-scroll', '#header', context).forEach((header) => {
        let ticking = false;
        const update = () => {
          ticking = false;
          header.classList.toggle('is-scrolled', window.scrollY > 16);
        };
        window.addEventListener('scroll', () => {
          if (!ticking) { ticking = true; window.requestAnimationFrame(update); }
        }, { passive: true });
        update();
      });
    },
  };

  // Cadastros: legenda de obrigatórios (texto real), aria-required e erros ligados ao campo.
  Drupal.behaviors.defaultCadastroErrors = {
    attach(context) {
      const body = document.body;
      if (!body.classList.contains('page-cadastro-candidato') && !body.classList.contains('page-cadastro-empresa')) return;
      const link = (msg) => {
        const item = msg.closest('.js-form-item') || msg.parentElement;
        const field = item && item.querySelector('input:not([type=hidden]), select, textarea');
        if (!field) return;
        if (!msg.id) msg.id = `cadastro-erro-${Math.random().toString(36).slice(2, 8)}`;
        msg.setAttribute('role', 'alert');
        field.setAttribute('aria-invalid', 'true');
        const ids = (field.getAttribute('aria-describedby') || '').split(' ').filter(Boolean);
        if (!ids.includes(msg.id)) ids.push(msg.id);
        field.setAttribute('aria-describedby', ids.join(' '));
      };
      once('cadastro-required-note', '.cadastro-intro__text', context).forEach((text) => {
        const note = document.createElement('p');
        note.className = 'cadastro-required-note';
        note.textContent = 'Campos marcados com * são obrigatórios.';
        text.insertAdjacentElement('afterend', note);
      });
      once('cadastro-required', '.js-form-item label.form-required', context).forEach((label) => {
        const field = label.closest('.js-form-item').querySelector('input:not([type=hidden]), select, textarea');
        if (field && !field.hasAttribute('aria-required')) field.setAttribute('aria-required', 'true');
      });
      once('cadastro-errors', 'form', context).forEach((form) => {
        form.querySelectorAll('.invalid-feedback').forEach(link);
        new MutationObserver((ms) => ms.forEach((m) => m.addedNodes.forEach((n) => {
          if (n.nodeType !== 1) return;
          if (n.matches('.invalid-feedback')) link(n);
          n.querySelectorAll('.invalid-feedback').forEach(link);
        }))).observe(form, { childList: true, subtree: true });
      });
    },
  };

  // Login/recuperar senha: liga o alerta de erro aos campos.
  Drupal.behaviors.defaultAuthErrors = {
    attach(context) {
      const body = document.body;
      if (!body.classList.contains('page-user-login') && !body.classList.contains('page-user-password')) return;
      once('auth-errors', '.alert-danger[role="alert"]', context).forEach((alert, index) => {
        if (!alert.id) alert.id = `auth-erro-${index}`;
        document.querySelectorAll('#user-login-form input.form-control:not([type="submit"]), #user-pass input.form-control:not([type="submit"])').forEach((field) => {
          field.setAttribute('aria-invalid', 'true');
          const ids = (field.getAttribute('aria-describedby') || '').split(' ').filter(Boolean);
          if (!ids.includes(alert.id)) ids.push(alert.id);
          field.setAttribute('aria-describedby', ids.join(' '));
        });
      });
    },
  };
})(Drupal, drupalSettings, once);
