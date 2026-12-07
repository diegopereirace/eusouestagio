(function (Drupal, drupalSettings, once) {
  'use strict';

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
