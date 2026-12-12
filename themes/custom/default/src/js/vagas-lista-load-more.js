/**
 * @file
 * Load more estilo Figma em /vagas (View page_1).
 * Preserva rows já carregadas e anexa a próxima página via AJAX da View.
 * Loading só no botão; sem throbber fullscreen; ancora no primeiro card novo.
 */
(function (Drupal, $) {
  'use strict';

  // display_id page_1 → classe view-display-id-page_1 (underscore).
  const VIEW_SEL = '.view-id-vagas.view-display-id-page_1';
  const NEXT_SEL = `${VIEW_SEL} .vagas-lista-pager a[rel="next"]`;
  const ANCHOR_ATTR = 'data-vagas-load-more-anchor';

  /** @type {string|null} */
  let preservedRowsHtml = null;

  /** @type {number|null} */
  let preservedScrollY = null;

  /**
   * @param {HTMLElement|null} btn
   * @param {boolean} disabled
   */
  function setButtonDisabled(btn, disabled) {
    if (!btn) {
      return;
    }
    if (disabled) {
      btn.classList.add('is-disabled');
      btn.setAttribute('aria-disabled', 'true');
      btn.setAttribute('aria-busy', 'true');
      btn.setAttribute('tabindex', '-1');
    } else {
      btn.classList.remove('is-disabled');
      btn.removeAttribute('aria-disabled');
      btn.removeAttribute('aria-busy');
      btn.removeAttribute('tabindex');
    }
  }

  /**
   * Views AJAX usa progress fullscreen (loading-small.svg no centro da tela).
   * Desliga o indicador externo: o feedback fica só no botão.
   */
  function silencePagerProgress() {
    const instances = Drupal.ajax?.instances;
    if (!instances) {
      return;
    }
    instances.forEach((ajax) => {
      if (!ajax?.element?.matches?.(NEXT_SEL)) {
        return;
      }
      ajax.progress = false;
    });
  }

  /**
   * @param {number|null} scrollY
   */
  function restoreScroll(scrollY) {
    if (scrollY === null || typeof scrollY !== 'number') {
      return;
    }
    window.scrollTo(0, scrollY);
    window.requestAnimationFrame(() => {
      window.scrollTo(0, scrollY);
    });
  }

  /**
   * Ancora a viewport no primeiro card da página recém-carregada (iOS-safe).
   *
   * @param {Element|null} firstNew
   * @param {number|null} scrollYFallback
   */
  function scrollToFirstNew(firstNew, scrollYFallback) {
    if (!(firstNew instanceof HTMLElement)) {
      restoreScroll(scrollYFallback);
      return;
    }

    document.querySelectorAll(`[${ANCHOR_ATTR}]`).forEach((el) => {
      el.removeAttribute(ANCHOR_ATTR);
    });

    firstNew.setAttribute(ANCHOR_ATTR, '');
    if (!firstNew.hasAttribute('tabindex')) {
      firstNew.setAttribute('tabindex', '-1');
      firstNew.dataset.vagasLoadMoreFocus = '1';
    }

    const run = () => {
      firstNew.scrollIntoView({ block: 'start', behavior: 'auto' });
      try {
        firstNew.focus({ preventScroll: true });
      } catch (e) {
        // Alguns WebViews ignoram focus em elementos não interativos.
      }
    };

    run();
    window.requestAnimationFrame(() => {
      run();
      window.requestAnimationFrame(run);
    });
    window.setTimeout(run, 50);
    window.setTimeout(run, 120);
  }

  /**
   * @param {Element|null} viewEl
   */
  function enhancePager(viewEl) {
    if (!viewEl) {
      return;
    }

    const wrap = viewEl.querySelector('.vagas-lista-pager');
    const next = viewEl.querySelector('.vagas-lista-pager a[rel="next"]');

    if (!wrap) {
      return;
    }

    if (!next) {
      wrap.hidden = true;
      wrap.setAttribute('aria-hidden', 'true');
      return;
    }

    wrap.hidden = false;
    wrap.removeAttribute('aria-hidden');

    viewEl.querySelectorAll('.vagas-lista-pager .pagination .page-item').forEach((li) => {
      li.hidden = !li.querySelector('a[rel="next"]');
    });

    if (!next.classList.contains('vagas-lista-load-more__btn')) {
      next.classList.add('vagas-lista-load-more__btn');
      next.setAttribute('aria-label', Drupal.t('Carregar mais vagas'));
      next.innerHTML =
        '<i class="fa-solid fa-arrows-rotate" aria-hidden="true"></i>' +
        '<span>' +
        Drupal.t('Carregar mais vagas') +
        '</span>';
    }

    setButtonDisabled(next, false);
  }

  function enhanceAllPagers() {
    document.querySelectorAll(VIEW_SEL).forEach((viewEl) => {
      enhancePager(viewEl);
    });
    silencePagerProgress();
  }

  /**
   * Restaura cards da página anterior após o replace AJAX da View.
   */
  function restorePreservedRows() {
    if (!preservedRowsHtml) {
      return false;
    }

    const list = document.querySelector(`${VIEW_SEL} .vagas-lista`);
    if (!list) {
      return false;
    }

    // Pós-AJAX a lista só tem a página nova; o primeiro filho é o âncora.
    const firstNew = list.firstElementChild;
    const html = preservedRowsHtml;
    const scrollY = preservedScrollY;
    preservedRowsHtml = null;
    preservedScrollY = null;
    list.insertAdjacentHTML('afterbegin', html);

    const viewEl = list.closest('.view');
    viewEl?.classList.remove('is-loading-more');
    enhancePager(viewEl);
    scrollToFirstNew(firstNew, scrollY);
    return true;
  }

  function clearLoadingState() {
    preservedRowsHtml = null;
    preservedScrollY = null;
    document.querySelectorAll(`${VIEW_SEL}.is-loading-more`).forEach((el) => {
      el.classList.remove('is-loading-more');
      setButtonDisabled(el.querySelector('.vagas-lista-pager a[rel="next"]'), false);
    });
  }

  // Capture phase: Drupal.ajax em geral faz stopPropagation no bubble.
  document.addEventListener(
    'click',
    (event) => {
      const next = event.target.closest?.(NEXT_SEL);
      if (!next) {
        return;
      }
      const viewEl = next.closest(VIEW_SEL);
      if (!viewEl) {
        return;
      }

      // Evita cliques repetidos enquanto a página seguinte não chega.
      if (viewEl.classList.contains('is-loading-more') || next.getAttribute('aria-disabled') === 'true') {
        event.preventDefault();
        event.stopImmediatePropagation();
        return;
      }

      const list = viewEl.querySelector('.vagas-lista');
      if (list) {
        preservedRowsHtml = list.innerHTML;
        preservedScrollY = window.scrollY || window.pageYOffset || 0;
        viewEl.classList.add('is-loading-more');
        setButtonDisabled(next, true);
        silencePagerProgress();
      }
    },
    true,
  );

  function patchAjaxCommands() {
    if (Drupal.vagasListaLoadMorePatched || !Drupal.AjaxCommands?.prototype?.insert) {
      return;
    }
    Drupal.vagasListaLoadMorePatched = true;

    const originalInsert = Drupal.AjaxCommands.prototype.insert;
    Drupal.AjaxCommands.prototype.insert = function (ajax, response, status) {
      const scrollY = preservedScrollY;
      originalInsert.call(this, ajax, response, status);
      if (!preservedRowsHtml) {
        enhanceAllPagers();
        restoreScroll(scrollY);
        return;
      }
      // Síncrono após o replace: evita flash de lista curta + salto de scroll.
      restorePreservedRows();
      enhanceAllPagers();
    };

    // Core Views envia ScrollTopCommand antes do Replace; no-op só no load-more.
    const originalScrollTop = Drupal.AjaxCommands.prototype.scrollTop;
    if (typeof originalScrollTop === 'function') {
      Drupal.AjaxCommands.prototype.scrollTop = function (ajax, response, status) {
        if (preservedRowsHtml) {
          return;
        }
        return originalScrollTop.call(this, ajax, response, status);
      };
    }
  }

  $(document).on('ajaxError.vagasLoadMore', () => {
    clearLoadingState();
  });

  Drupal.behaviors.vagasListaLoadMore = {
    // Sem once no root da View: após AJAX o context costuma SER o .view.
    attach() {
      patchAjaxCommands();
      enhanceAllPagers();
      restorePreservedRows();
    },
  };
})(Drupal, jQuery);
