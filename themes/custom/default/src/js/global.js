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
})(Drupal, drupalSettings, once);
