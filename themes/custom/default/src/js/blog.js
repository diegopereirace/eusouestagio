/**
 * @file
 * Navegação por fragmentos e cópia de link do Blog.
 */
((Drupal, once) => {
  const LINKS = 'a[data-blog-nav], .blog-pager a[href]';
  const LOADING_DELAY = 100;
  const TIMEOUT = 10000;
  const IDLE_PREFETCH_LIMIT = 8;

  const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const keyOf = (url) => url.pathname + url.search;

  function initNavigation(root) {
    const nav = root.querySelector('.blog-pills');
    let content = root.querySelector('.blog-listing__content');
    if (!nav || !content || !window.fetch || !window.history.pushState) {
      return;
    }

    const cache = new Map();
    let current = keyOf(window.location);
    let target = current;
    let ticket = 0;
    let loadingTimer;

    const live = document.createElement('div');
    live.className = 'visually-hidden';
    live.setAttribute('aria-live', 'polite');
    document.body.appendChild(live);

    const pills = () => Array.from(nav.querySelectorAll('a.blog-pill'));

    const snapshot = (listing, node, title) => ({
      title,
      data: { ...listing.dataset },
      html: node.innerHTML,
      active: listing.querySelector('.blog-pill.is-active')?.getAttribute('href') || '',
    });

    cache.set(current, { value: snapshot(root, content, document.title) });

    function load(key) {
      let entry = cache.get(key);
      if (entry) {
        return entry;
      }
      const url = new URL(key, window.location.origin);
      url.searchParams.set('_blog', 'fragmento');
      const controller = new AbortController();
      const timer = window.setTimeout(() => controller.abort(), TIMEOUT);
      entry = {};
      entry.promise = fetch(url, { credentials: 'same-origin', signal: controller.signal })
        .then((response) => {
          if (!response.ok || response.redirected) {
            throw new Error(`HTTP ${response.status}`);
          }
          return response.text();
        })
        .then((text) => {
          const template = document.createElement('template');
          template.innerHTML = text;
          const wrapper = template.content.querySelector('[data-blog-fragment]');
          const listing = wrapper?.querySelector('.blog-listing');
          const node = listing?.querySelector('.blog-listing__content');
          if (!node) {
            throw new Error('Fragmento inválido');
          }
          // Os links do pager são relativos à URL do fragmento.
          node.querySelectorAll('.blog-pager a[href]').forEach((a) => {
            const href = new URL(a.getAttribute('href'), new URL(key, window.location.origin));
            href.searchParams.delete('_blog');
            a.setAttribute('href', keyOf(href));
          });
          entry.value = snapshot(listing, node, wrapper.dataset.blogTitle);
          return entry.value;
        })
        .catch((error) => {
          cache.delete(key);
          throw error;
        })
        .finally(() => window.clearTimeout(timer));
      cache.set(key, entry);
      return entry;
    }

    const prefetch = (key) => load(key).promise?.catch(() => {});

    function markActive(href) {
      pills().forEach((pill) => {
        const on = Boolean(href) && pill.getAttribute('href') === href;
        pill.classList.toggle('is-active', on);
        if (on) {
          pill.setAttribute('aria-current', 'page');
        }
        else {
          pill.removeAttribute('aria-current');
        }
      });
    }

    function revealActive() {
      const list = nav.querySelector('ul');
      const pill = nav.querySelector('.blog-pill.is-active');
      if (pill && list.scrollWidth > list.clientWidth) {
        const offset = pill.getBoundingClientRect().left - list.getBoundingClientRect().left;
        list.scrollLeft += offset - (list.clientWidth - pill.offsetWidth) / 2;
      }
    }

    function syncHero(isTerm) {
      const title = document.querySelector('.blog-hero__title');
      const tag = isTerm ? 'P' : 'H1';
      if (!title || title.tagName === tag) {
        return;
      }
      const next = document.createElement(tag);
      Array.from(title.attributes).forEach((attr) => next.setAttribute(attr.name, attr.value));
      next.append(...title.childNodes);
      title.replaceWith(next);
    }

    function stopLoading() {
      window.clearTimeout(loadingTimer);
      root.classList.remove('is-loading');
      content.removeAttribute('aria-busy');
      content.style.minHeight = '';
    }

    function startLoading() {
      stopLoading();
      content.setAttribute('aria-busy', 'true');
      content.style.minHeight = `${content.offsetHeight}px`;
      loadingTimer = window.setTimeout(() => root.classList.add('is-loading'), LOADING_DELAY);
    }

    function render(key, page, mode) {
      stopLoading();
      const hadFocus = content.contains(document.activeElement);
      Drupal.detachBehaviors(content);
      const next = document.createElement('div');
      next.className = 'blog-listing__content is-entering';
      next.innerHTML = page.html;
      next.querySelectorAll('.blog-listing__featured, .blog-card-wrap').forEach((item, i) => {
        item.style.setProperty('--blog-i', Math.min(i, 5));
      });
      content.replaceWith(next);
      content = next;
      current = key;
      Object.assign(root.dataset, page.data);
      markActive(page.active);
      syncHero(page.data.blogTerm === '1');
      if (page.title) {
        document.title = page.title;
      }
      Drupal.attachBehaviors(content);

      const results = content.querySelector('.blog-listing__results');
      const behavior = reduceMotion() ? 'auto' : 'smooth';
      if (mode === 'page') {
        live.textContent = `Página ${page.data.blogPage} carregada.`;
        results.focus({ preventScroll: true });
        results.scrollIntoView({ behavior, block: 'start' });
        return;
      }
      live.textContent = `${page.data.blogLabel}: ${page.data.blogTotal}`;
      revealActive();
      if (mode === 'inner') {
        if (hadFocus) {
          results.focus({ preventScroll: true });
        }
        if (nav.getBoundingClientRect().top < 0) {
          nav.scrollIntoView({ behavior, block: 'start' });
        }
      }
    }

    function navigate(key, mode) {
      const mine = ++ticket;
      target = key;
      const done = (page) => {
        if (mine !== ticket) {
          return;
        }
        if (mode !== 'history' && key !== keyOf(window.location)) {
          window.history.pushState({ blog: true }, '', key);
        }
        render(key, page, mode);
      };
      const entry = load(key);
      if (entry.value) {
        done(entry.value);
        return;
      }
      const pill = pills().find((p) => keyOf(p) === key);
      if (mode !== 'page') {
        markActive(pill ? pill.getAttribute('href') : '');
      }
      startLoading();
      entry.promise.then(done, () => {
        if (mine === ticket) {
          stopLoading();
          window.location.assign(key);
        }
      });
    }

    const linkFrom = (event) => {
      const link = event.target.closest?.(LINKS);
      return link && link.origin === window.location.origin ? link : null;
    };

    root.addEventListener('click', (event) => {
      const link = linkFrom(event);
      if (!link || event.defaultPrevented || event.button !== 0
        || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
        return;
      }
      event.preventDefault();
      const key = keyOf(link);
      if (key === target) {
        return;
      }
      if (link.closest('.blog-pager')) {
        navigate(key, 'page');
      }
      else {
        navigate(key, nav.contains(link) ? 'pill' : 'inner');
      }
    });

    ['pointerover', 'focusin', 'touchstart'].forEach((type) => {
      root.addEventListener(type, (event) => {
        const link = linkFrom(event);
        if (link) {
          prefetch(keyOf(link));
        }
      }, { passive: true });
    });

    window.addEventListener('popstate', () => {
      const key = keyOf(window.location);
      if (key !== target) {
        navigate(key, 'history');
      }
    });

    revealActive();

    const connection = navigator.connection;
    if (connection?.saveData || /2g/.test(connection?.effectiveType || '')) {
      return;
    }
    const queue = pills().map(keyOf).filter((key) => key !== current).slice(0, IDLE_PREFETCH_LIMIT);
    const worker = async () => {
      while (queue.length) {
        await prefetch(queue.shift());
      }
    };
    const idle = window.requestIdleCallback || ((fn) => window.setTimeout(fn, 1200));
    const start = () => idle(() => {
      worker();
      worker();
    });
    if (document.readyState === 'complete') {
      start();
    }
    else {
      window.addEventListener('load', start, { once: true });
    }
  }

  Drupal.behaviors.blogNavigation = {
    attach(context) {
      once('blog-nav', '.blog-listing', context).forEach(initNavigation);
    },
  };

  Drupal.behaviors.blogCopy = {
    attach(context) {
      once('blog-copy', '[data-blog-copy]', context).forEach((button) => {
        const status = button.closest('section').querySelector('[data-blog-copy-status]');
        button.addEventListener('click', async () => {
          const url = button.dataset.blogCopy;
          try {
            await navigator.clipboard.writeText(url);
            status.textContent = 'Link copiado!';
          }
          catch (e) {
            status.textContent = `Não foi possível copiar. Copie manualmente: ${url}`;
          }
        });
      });
    },
  };
})(Drupal, once);
