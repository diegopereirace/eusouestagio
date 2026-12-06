/**
 * @file
 * Gestão de consentimento de cookies (LGPD) — módulo custom_consent.
 *
 * Carregado no <head>. O boot (estado, Consent Mode, limpeza do cookie legado)
 * roda de forma síncrona, antes da primeira pintura. A UI (banner, modal) é
 * montada no behavior `customConsent`.
 *
 * O PHP nunca lê o cookie `ese_consent`: o estado é decidido só aqui.
 */
(function (Drupal, drupalSettings, once) {
  'use strict';

  const cfg = drupalSettings && drupalSettings.customConsent;
  if (!cfg) {
    return;
  }

  const OPTIONAL = ['analytics', 'functional', 'marketing'];
  const COOKIE_NAME = cfg.cookieName || 'ese_consent';
  const LEGACY_COOKIE = 'lgpd_consent';
  const PENDING_KEY = 'ese_consent_pending';
  // Cookies de estado de interface do core do Drupal (legíveis por JS, sem
  // rastreio): nunca são apagados pela limpeza, para não quebrar toolbar,
  // arrastar-e-soltar do admin e detecção de JS para usuários logados.
  const UI_COOKIES = ['has_js', 'Drupal.toolbar.*', 'Drupal.tableDrag.*'];
  const UUID_RE = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;
  const root = document.documentElement;

  const DEFAULT_TEXTS = {
    banner_title: 'Sua privacidade importa',
    banner_body: 'Usamos cookies essenciais para o portal funcionar. Os demais só são ativados com a sua permissão, e você pode mudar de ideia a qualquer momento pelo rodapé.',
    btn_accept_all: 'Aceitar todos',
    btn_reject: 'Rejeitar não essenciais',
    btn_configure: 'Configurar preferências',
    btn_save: 'Salvar preferências',
    btn_close: 'Fechar',
    modal_title: 'Preferências de cookies',
    modal_intro: '',
    reload_notice: '',
    embed_blocked: 'Este conteúdo depende de cookies de {category}.',
    embed_allow: 'Permitir e carregar',
    embed_preferences: 'Preferências',
    link_privacy: 'Política de Privacidade',
    link_terms: 'Termos de Uso',
    always_active: 'Sempre ativo',
    no_services: 'Nenhum serviço ativo hoje.',
    services_label: 'Serviços',
  };

  function text(key) {
    const texts = cfg.texts || {};
    return typeof texts[key] === 'string' && texts[key] !== '' ? texts[key] : DEFAULT_TEXTS[key] || '';
  }

  // ── Consent Mode v2 ─────────────────────────────────────────────────────

  window.dataLayer = window.dataLayer || [];
  function gtag() {
    window.dataLayer.push(arguments);
  }

  function mode(granted) {
    return granted ? 'granted' : 'denied';
  }

  function consentModeValues(cats) {
    return {
      analytics_storage: mode(cats.analytics),
      functionality_storage: mode(cats.functional),
      personalization_storage: mode(cats.functional),
      ad_storage: mode(cats.marketing),
      ad_user_data: mode(cats.marketing),
      ad_personalization: mode(cats.marketing),
      security_storage: 'granted',
    };
  }

  const NONE = { analytics: false, functional: false, marketing: false };

  // ── Cookies ─────────────────────────────────────────────────────────────

  function readCookie(name) {
    const jar = document.cookie ? document.cookie.split('; ') : [];
    for (let i = 0; i < jar.length; i += 1) {
      const eq = jar[i].indexOf('=');
      const key = eq === -1 ? jar[i] : jar[i].slice(0, eq);
      if (key === name) {
        return eq === -1 ? '' : jar[i].slice(eq + 1);
      }
    }
    return null;
  }

  function writeCookie(name, value, days) {
    const expires = new Date(Date.now() + days * 86400000).toUTCString();
    document.cookie = name + '=' + value + '; expires=' + expires + '; path=/; SameSite=Lax'
      + (window.location.protocol === 'https:' ? '; Secure' : '');
  }

  function candidateDomains() {
    const host = window.location.hostname;
    const domains = [''];
    if (!host || /^[\d.]+$/.test(host) || host.indexOf(':') !== -1) {
      return domains;
    }
    const labels = host.split('.');
    for (let i = 0; i < labels.length - 1; i += 1) {
      const name = labels.slice(i).join('.');
      domains.push(name, '.' + name);
    }
    return domains;
  }

  function candidatePaths() {
    const paths = ['/'];
    const parts = window.location.pathname.split('/').filter(Boolean);
    let acc = '';
    parts.forEach((part) => {
      acc += '/' + part;
      paths.push(acc);
    });
    return paths;
  }

  function expireCookie(name) {
    const domains = candidateDomains();
    const paths = candidatePaths();
    domains.forEach((domain) => {
      paths.forEach((path) => {
        document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=' + path
          + (domain ? '; domain=' + domain : '');
      });
    });
  }

  function globToRegExp(glob) {
    return new RegExp('^' + glob.replace(/[.+?^${}()|[\]\\]/g, '\\$&').replace(/\*/g, '.*') + '$');
  }

  function patternsOf(category) {
    const patterns = [];
    (category.services || []).forEach((service) => {
      String(service.cookie_pattern || '').split(',').forEach((pattern) => {
        const trimmed = pattern.trim();
        if (trimmed !== '') {
          patterns.push(trimmed);
        }
      });
    });
    return patterns;
  }

  /**
   * Apaga cookies legíveis que não estão na lista de permissão (R6).
   *
   * Permitidos: padrões de "necessary" + padrões das categorias autorizadas.
   */
  function cleanupCookies(cats) {
    const allowed = [COOKIE_NAME].concat(UI_COOKIES);
    (cfg.categories || []).forEach((category) => {
      if (category.required || cats[category.id]) {
        patternsOf(category).forEach((pattern) => allowed.push(pattern));
      }
    });
    const matchers = allowed.map(globToRegExp);
    const jar = document.cookie ? document.cookie.split('; ') : [];
    jar.forEach((entry) => {
      const eq = entry.indexOf('=');
      const name = eq === -1 ? entry : entry.slice(0, eq);
      if (name && !matchers.some((re) => re.test(name))) {
        expireCookie(name);
      }
    });
  }

  function uuid4() {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
      return window.crypto.randomUUID();
    }
    const bytes = new Uint8Array(16);
    if (window.crypto && window.crypto.getRandomValues) {
      window.crypto.getRandomValues(bytes);
    } else {
      for (let i = 0; i < 16; i += 1) {
        bytes[i] = Math.floor(Math.random() * 256);
      }
    }
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = Array.prototype.map.call(bytes, (b) => ('0' + b.toString(16)).slice(-2)).join('');
    return hex.slice(0, 8) + '-' + hex.slice(8, 12) + '-' + hex.slice(12, 16) + '-' + hex.slice(16, 20) + '-' + hex.slice(20);
  }

  // ── Estado ──────────────────────────────────────────────────────────────

  function parseStored(raw) {
    if (!raw) {
      return null;
    }
    try {
      const data = JSON.parse(decodeURIComponent(raw));
      if (!data || typeof data !== 'object' || !UUID_RE.test(String(data.id)) || typeof data.v !== 'string'
        || typeof data.c !== 'object' || data.c === null) {
        return null;
      }
      const cats = {};
      for (let i = 0; i < OPTIONAL.length; i += 1) {
        const value = data.c[OPTIONAL[i]];
        if (value !== 0 && value !== 1) {
          return null;
        }
        cats[OPTIONAL[i]] = value === 1;
      }
      return { id: data.id, v: data.v, ts: Number(data.ts) || 0, cats };
    } catch (e) {
      return null;
    }
  }

  const stored = parseStored(readCookie(COOKIE_NAME));
  let consentId = stored ? stored.id : null;
  const state = {
    decided: !!(stored && stored.v === String(cfg.version)),
    version: String(cfg.version),
    categories: stored && stored.v === String(cfg.version) ? Object.assign({}, stored.cats) : Object.assign({}, NONE),
  };

  // Boot síncrono: remove o cookie legado, negar por padrão e aplicar o estado.
  if (readCookie(LEGACY_COOKIE) !== null) {
    expireCookie(LEGACY_COOKIE);
  }
  gtag('consent', 'default', consentModeValues(NONE));
  if (state.decided) {
    gtag('consent', 'update', consentModeValues(state.categories));
  } else {
    root.classList.add('consent-pending');
    cleanupCookies(state.categories);
  }

  function snapshot(cats) {
    return { analytics: !!cats.analytics, functional: !!cats.functional, marketing: !!cats.marketing };
  }

  function isAllowed(category) {
    return category === 'necessary' || !!state.categories[category];
  }

  function categoryLabel(id) {
    const found = (cfg.categories || []).filter((item) => item.id === id)[0];
    return found && found.label ? found.label : id;
  }

  // ── Comprovante (POST /api/consentimento) ───────────────────────────────

  function readPending() {
    try {
      return JSON.parse(window.localStorage.getItem(PENDING_KEY) || 'null');
    } catch (e) {
      return null;
    }
  }

  function writePending(payload) {
    try {
      if (payload) {
        window.localStorage.setItem(PENDING_KEY, JSON.stringify(payload));
      } else {
        window.localStorage.removeItem(PENDING_KEY);
      }
    } catch (e) {
      // Sem localStorage: o comprovante pendente é descartado.
    }
  }

  function sendLog(payload) {
    if (typeof window.fetch !== 'function') {
      return;
    }
    window.fetch(cfg.logEndpoint || '/api/consentimento', {
      method: 'POST',
      keepalive: true,
      credentials: 'omit',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    }).then((response) => {
      if (response.ok) {
        writePending(null);
      } else if (response.status === 429 || response.status >= 500) {
        writePending(payload);
      } else {
        // 4xx (exceto 429): payload inválido ou versão antiga; descarta.
        writePending(null);
      }
    }).catch(() => {
      writePending(payload);
    });
  }

  function retryPending() {
    const pending = readPending();
    if (!pending) {
      return;
    }
    if (pending.version !== state.version) {
      writePending(null);
      return;
    }
    sendLog(pending);
  }

  // ── Bloqueio e ativação de serviços ─────────────────────────────────────

  const executed = { analytics: 0, functional: 0, marketing: 0 };

  function activateScripts(context) {
    const scope = context && context.querySelectorAll ? context : document;
    const scripts = scope.querySelectorAll('script[type="text/plain"][data-consent-category]');
    Array.prototype.forEach.call(scripts, (placeholder) => {
      const category = placeholder.getAttribute('data-consent-category');
      if (OPTIONAL.indexOf(category) === -1 || !isAllowed(category) || placeholder.hasAttribute('data-consent-done')) {
        return;
      }
      const live = document.createElement('script');
      Array.prototype.forEach.call(placeholder.attributes, (attr) => {
        if (attr.name !== 'type' && attr.name !== 'data-consent-src' && attr.name !== 'data-consent-category') {
          live.setAttribute(attr.name, attr.value);
        }
      });
      const src = placeholder.getAttribute('data-consent-src');
      if (src) {
        // Preserva a ordem do documento para scripts injetados dinamicamente.
        live.async = false;
        live.src = src;
      } else {
        live.text = placeholder.textContent;
      }
      placeholder.setAttribute('data-consent-done', 'true');
      placeholder.parentNode.insertBefore(live, placeholder.nextSibling);
      executed[category] += 1;
    });
  }

  function embedCategory(iframe) {
    const category = iframe.getAttribute('data-consent-category');
    return OPTIONAL.indexOf(category) === -1 ? 'functional' : category;
  }

  function removeEmbedWarning(iframe) {
    const warning = iframe.previousElementSibling;
    if (warning && warning.classList.contains('ese-consent__embed-warning')) {
      warning.remove();
    }
  }

  function showEmbedWarning(iframe, category) {
    if (iframe.previousElementSibling && iframe.previousElementSibling.classList.contains('ese-consent__embed-warning')) {
      return;
    }
    const box = document.createElement('div');
    box.className = 'ese-consent__embed-warning';
    box.setAttribute('role', 'note');

    const message = document.createElement('p');
    message.textContent = text('embed_blocked').replace('{category}', categoryLabel(category).toLowerCase());
    box.appendChild(message);

    const allow = document.createElement('button');
    allow.type = 'button';
    allow.className = 'ese-consent__btn';
    allow.textContent = text('embed_allow');
    allow.addEventListener('click', () => {
      const next = snapshot(state.categories);
      next[category] = true;
      decide('custom', next);
    });

    const prefs = document.createElement('button');
    prefs.type = 'button';
    prefs.className = 'ese-consent__btn';
    prefs.textContent = text('embed_preferences');
    prefs.addEventListener('click', () => api.openPreferences(prefs));

    const actions = document.createElement('div');
    actions.className = 'ese-consent__embed-actions';
    actions.appendChild(allow);
    actions.appendChild(prefs);
    box.appendChild(actions);

    iframe.parentNode.insertBefore(box, iframe);
  }

  function applyEmbeds(context) {
    const scope = context && context.querySelectorAll ? context : document;
    Array.prototype.forEach.call(scope.querySelectorAll('iframe.embed-requires-consent'), (iframe) => {
      const category = embedCategory(iframe);

      // Compatibilidade com o legado (src presente ou data-src).
      if (iframe.getAttribute('src') && !iframe.hasAttribute('data-consent-src')) {
        iframe.setAttribute('data-consent-src', iframe.getAttribute('src'));
        iframe.removeAttribute('src');
      } else if (!iframe.hasAttribute('data-consent-src') && iframe.hasAttribute('data-src')) {
        iframe.setAttribute('data-consent-src', iframe.getAttribute('data-src'));
      }

      const target = iframe.getAttribute('data-consent-src');
      if (!target) {
        return;
      }

      if (isAllowed(category)) {
        if (!iframe.getAttribute('src')) {
          iframe.setAttribute('src', target);
        }
        iframe.hidden = false;
        removeEmbedWarning(iframe);
      } else {
        iframe.removeAttribute('src');
        iframe.hidden = true;
        showEmbedWarning(iframe, category);
      }
    });
  }

  // ── Decisão ─────────────────────────────────────────────────────────────

  const ui = { banner: null, modal: null, toast: null, built: false, lastTrigger: null };

  function dispatchChange(action) {
    document.dispatchEvent(new CustomEvent('custom-consent:change', {
      detail: { categories: snapshot(state.categories), action },
    }));
  }

  function showToast(message) {
    if (!ui.built || !message) {
      return;
    }
    ui.toast.querySelector('.ese-consent__toast-text').textContent = message;
    ui.toast.hidden = false;
  }

  function decide(action, requested) {
    const before = snapshot(state.categories);
    const next = snapshot(requested);
    const revokedCategories = OPTIONAL.filter((id) => before[id] && !next[id]);
    const effectiveAction = action === 'custom' && revokedCategories.length > 0 ? 'revoke' : action;

    consentId = consentId || uuid4();
    const payload = { id: consentId, v: state.version, ts: Math.floor(Date.now() / 1000), c: {} };
    OPTIONAL.forEach((id) => {
      payload.c[id] = next[id] ? 1 : 0;
    });
    const encoded = encodeURIComponent(JSON.stringify(payload));
    writeCookie(COOKIE_NAME, encoded, Number(cfg.cookieTtlDays) || 180);

    // Falha fechada: se o cookie não persistiu, mantém tudo bloqueado.
    const persisted = readCookie(COOKIE_NAME) === encoded;
    state.decided = persisted;
    state.categories = persisted ? next : snapshot(NONE);

    root.classList.remove('consent-pending');
    if (ui.built) {
      ui.banner.hidden = true;
      if (ui.modal.open) {
        ui.modal.close();
      }
    }

    gtag('consent', 'update', consentModeValues(state.categories));

    if (revokedCategories.length > 0) {
      cleanupCookies(state.categories);
    }
    activateScripts(document);
    applyEmbeds(document);
    dispatchChange(effectiveAction);

    const stillRunning = revokedCategories.some((id) => executed[id] > 0);
    if (stillRunning) {
      showToast(text('reload_notice'));
    }

    if (persisted) {
      const body = { id: consentId, version: state.version, action: effectiveAction, categories: snapshot(state.categories) };
      sendLog(body);
    }
  }

  // ── API pública ─────────────────────────────────────────────────────────

  const api = {
    has(category) {
      return isAllowed(category);
    },
    openPreferences(triggerEl) {
      ui.lastTrigger = triggerEl || document.activeElement;
      if (!ui.built) {
        buildUi();
      }
      if (!ui.built) {
        return;
      }
      renderModalState();
      if (typeof ui.modal.showModal === 'function') {
        if (!ui.modal.open) {
          ui.modal.showModal();
        }
      } else {
        ui.modal.setAttribute('open', '');
      }
      const title = ui.modal.querySelector('.ese-consent__modal-title');
      if (title) {
        title.focus();
      }
    },
    state() {
      return { decided: state.decided, version: state.version, categories: snapshot(state.categories) };
    },
  };
  Drupal.customConsent = api;

  // ── UI ──────────────────────────────────────────────────────────────────

  function el(tag, className, content) {
    const node = document.createElement(tag);
    if (className) {
      node.className = className;
    }
    if (typeof content === 'string') {
      node.textContent = content;
    }
    return node;
  }

  function button(label, handler) {
    const node = el('button', 'ese-consent__btn', label);
    node.type = 'button';
    node.addEventListener('click', handler);
    return node;
  }

  function internalLink(href, label) {
    const link = el('a', 'ese-consent__link', label);
    link.href = /^\/(?!\/)/.test(href) ? href : '/';
    return link;
  }

  function buildBanner() {
    const banner = el('div', 'ese-consent__banner');
    banner.setAttribute('role', 'dialog');
    banner.setAttribute('aria-modal', 'false');
    banner.setAttribute('aria-labelledby', 'ese-consent-banner-title');
    banner.setAttribute('aria-describedby', 'ese-consent-banner-desc');
    banner.hidden = state.decided;

    const content = el('div', 'ese-consent__content');
    const title = el('h2', 'ese-consent__title', text('banner_title'));
    title.id = 'ese-consent-banner-title';
    content.appendChild(title);

    const desc = el('p', 'ese-consent__text', text('banner_body') + ' ');
    desc.id = 'ese-consent-banner-desc';
    desc.appendChild(internalLink(cfg.privacyUrl, text('link_privacy')));
    desc.appendChild(document.createTextNode(' · '));
    desc.appendChild(internalLink(cfg.termsUrl, text('link_terms')));
    content.appendChild(desc);
    banner.appendChild(content);

    const actions = el('div', 'ese-consent__actions');
    actions.appendChild(button(text('btn_accept_all'), () => decide('accept_all', { analytics: true, functional: true, marketing: true })));
    actions.appendChild(button(text('btn_reject'), () => decide('reject_non_essential', NONE)));
    actions.appendChild(button(text('btn_configure'), (event) => api.openPreferences(event.currentTarget)));
    banner.appendChild(actions);

    return banner;
  }

  function buildServices(category) {
    const wrap = el('div', 'ese-consent__services');
    const services = category.services || [];
    if (services.length === 0) {
      wrap.appendChild(el('p', 'ese-consent__services-empty', text('no_services')));
      return wrap;
    }
    const details = el('details', 'ese-consent__details');
    details.appendChild(el('summary', null, text('services_label') + ' (' + services.length + ')'));
    const list = el('ul', 'ese-consent__service-list');
    services.forEach((service) => {
      const item = el('li');
      item.appendChild(el('strong', null, service.name || ''));
      const meta = [service.provider, service.purpose, service.retention].filter(Boolean).join(' · ');
      item.appendChild(el('span', 'ese-consent__service-meta', meta));
      list.appendChild(item);
    });
    details.appendChild(list);
    wrap.appendChild(details);
    return wrap;
  }

  function buildModal() {
    const modal = el('dialog', 'ese-consent__modal');
    modal.setAttribute('aria-labelledby', 'ese-consent-modal-title');
    modal.setAttribute('aria-modal', 'true');

    const header = el('div', 'ese-consent__modal-header');
    const title = el('h2', 'ese-consent__modal-title', text('modal_title'));
    title.id = 'ese-consent-modal-title';
    title.tabIndex = -1;
    header.appendChild(title);
    const close = el('button', 'ese-consent__close', '\u00d7');
    close.type = 'button';
    close.setAttribute('aria-label', text('btn_close'));
    close.addEventListener('click', () => closeModal());
    header.appendChild(close);
    modal.appendChild(header);

    const body = el('div', 'ese-consent__modal-body');
    body.appendChild(el('p', 'ese-consent__text', text('modal_intro')));
    (cfg.categories || []).forEach((category) => {
      const section = el('section', 'ese-consent__cat');
      const head = el('div', 'ese-consent__cat-head');
      const inputId = 'ese-consent-cat-' + category.id;

      const label = el('label', 'ese-consent__cat-label', category.label);
      label.htmlFor = inputId;
      head.appendChild(label);

      const input = el('input', 'ese-consent__switch');
      input.type = 'checkbox';
      input.id = inputId;
      input.setAttribute('role', 'switch');
      input.setAttribute('data-consent-switch', category.id);
      if (category.required) {
        input.checked = true;
        input.disabled = true;
        input.setAttribute('aria-disabled', 'true');
        head.appendChild(el('span', 'ese-consent__always', text('always_active')));
      }
      head.appendChild(input);
      section.appendChild(head);

      section.appendChild(el('p', 'ese-consent__cat-desc', category.description));
      section.appendChild(buildServices(category));
      body.appendChild(section);
    });
    modal.appendChild(body);

    const footer = el('div', 'ese-consent__modal-footer');
    footer.appendChild(button(text('btn_accept_all'), () => decide('accept_all', { analytics: true, functional: true, marketing: true })));
    footer.appendChild(button(text('btn_reject'), () => decide('reject_non_essential', NONE)));
    footer.appendChild(button(text('btn_save'), () => {
      const chosen = {};
      OPTIONAL.forEach((id) => {
        const input = modal.querySelector('[data-consent-switch="' + id + '"]');
        chosen[id] = !!(input && input.checked);
      });
      decide('custom', chosen);
    }));
    modal.appendChild(footer);

    // Devolve o foco ao acionador ao fechar (Esc, botão ou programático).
    modal.addEventListener('close', () => {
      const trigger = ui.lastTrigger;
      if (trigger && document.contains(trigger) && typeof trigger.focus === 'function') {
        trigger.focus();
      }
    });
    // Esc fecha o modal (no <dialog> nativo e no fallback sem showModal).
    modal.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        event.preventDefault();
        closeModal();
      }
    });

    return modal;
  }

  function closeModal() {
    if (typeof ui.modal.close === 'function') {
      ui.modal.close();
    } else {
      ui.modal.removeAttribute('open');
    }
  }

  function renderModalState() {
    OPTIONAL.forEach((id) => {
      const input = ui.modal.querySelector('[data-consent-switch="' + id + '"]');
      if (input) {
        input.checked = state.decided && !!state.categories[id];
      }
    });
  }

  function buildToast() {
    const toast = el('div', 'ese-consent__toast');
    toast.setAttribute('role', 'status');
    toast.hidden = true;
    toast.appendChild(el('span', 'ese-consent__toast-text'));
    const close = el('button', 'ese-consent__close', '\u00d7');
    close.type = 'button';
    close.setAttribute('aria-label', text('btn_close'));
    close.addEventListener('click', () => {
      toast.hidden = true;
    });
    toast.appendChild(close);
    return toast;
  }

  function buildUi() {
    if (ui.built || !document.body) {
      return;
    }
    const container = el('div', 'ese-consent');
    container.id = 'ese-consent-root';
    ui.banner = buildBanner();
    ui.modal = buildModal();
    ui.toast = buildToast();
    container.appendChild(ui.banner);
    container.appendChild(ui.modal);
    container.appendChild(ui.toast);
    document.body.appendChild(container);
    ui.built = true;
    trackBannerHeight();
  }

  /**
   * Publica a altura real do banner em --consent-banner-h (usada só para
   * recuar WhatsApp e selo reCAPTCHA). Sem ResizeObserver, vale o fallback CSS.
   */
  function trackBannerHeight() {
    if (typeof window.ResizeObserver !== 'function') {
      return;
    }
    const update = () => {
      if (ui.banner.hidden) {
        root.style.removeProperty('--consent-banner-h');
        return;
      }
      root.style.setProperty('--consent-banner-h', ui.banner.offsetHeight + 'px');
    };
    new window.ResizeObserver(update).observe(ui.banner);
    update();
  }

  Drupal.behaviors.customConsent = {
    attach(context) {
      once('custom-consent-ui', 'body', context).forEach(() => {
        buildUi();
        retryPending();
        // Delegação: qualquer elemento com data-custom-consent-open abre o modal.
        document.addEventListener('click', (event) => {
          const trigger = event.target.closest ? event.target.closest('[data-custom-consent-open]') : null;
          if (trigger) {
            event.preventDefault();
            api.openPreferences(trigger);
          }
        });
      });
      activateScripts(context);
      applyEmbeds(context);
    },
  };
}(Drupal, drupalSettings, once));
