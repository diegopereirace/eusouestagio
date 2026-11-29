/**
 * Garante nova aba em links de conversa WhatsApp (fallback client-side).
 */
((Drupal, once) => {
  const isWhatsappConversationLink = (href) => {
    if (!href) {
      return false;
    }
    if (/^https?:\/\/(wa\.me|api\.whatsapp\.com)\//i.test(href)) {
      return true;
    }
    try {
      const url = new URL(href, window.location.origin);
      return url.pathname.replace(/\/$/, '') === '/go/whatsapp';
    }
    catch (e) {
      return /^\/?go\/whatsapp\/?$/i.test(href);
    }
  };

  Drupal.behaviors.eseWhatsappLinks = {
    attach(context) {
      once('ese-whatsapp-links', 'a[href]', context).forEach((anchor) => {
        const href = anchor.getAttribute('href') || '';
        if (!isWhatsappConversationLink(href)) {
          return;
        }
        anchor.setAttribute('target', '_blank');
        anchor.setAttribute('rel', 'noopener noreferrer');
      });
    },
  };
})(Drupal, once);