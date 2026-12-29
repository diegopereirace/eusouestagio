/**
 * @file
 * Paginação acessível e cópia de link do Blog.
 */
((Drupal, once) => {
  let pending = false;
  let live;

  Drupal.behaviors.blogPager = {
    attach(context) {
      if (once('blog-pager-watch', 'html').length) {
        live = document.createElement('div');
        live.className = 'visually-hidden';
        live.setAttribute('aria-live', 'polite');
        document.body.appendChild(live);
        // Captura: o Views interrompe a propagação do clique.
        document.addEventListener('click', (event) => {
          if (event.target.closest?.('.blog-pager a') && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
            pending = true;
          }
        }, true);
      }
      // O Views anexa comportamentos com a própria view como contexto.
      if (pending && context.matches?.('.blog-listing')) {
        const view = context;
        pending = false;
        const results = view.querySelector('.blog-listing__results');
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        view.classList.add('is-refreshed');
        live.textContent = `Página ${view.dataset.blogPage} carregada.`;
        // Depois do scroll padrão do Views.
        window.setTimeout(() => {
          results.focus({ preventScroll: true });
          results.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
        }, 50);
      }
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
