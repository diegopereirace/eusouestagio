# Contrato: bloqueio de serviços de terceiros e API JS

Padrão obrigatório para qualquer script, pixel ou iframe não essencial (FR-002, FR-007). Valores válidos de categoria: `analytics`, `functional`, `marketing`. `necessary` não usa bloqueio.

## Script de terceiro

```html
<script type="text/plain"
        data-consent-category="analytics"
        data-consent-src="https://exemplo.com/tag.js"></script>

<script type="text/plain" data-consent-category="marketing">
  /* código inline só roda após aceite */
</script>
```

Regras: `type="text/plain"` (nunca `text/javascript` direto); URL real **só** em `data-consent-src`; ao consentir, o JS cria um `<script>` equivalente na ordem do documento.

## Iframe / mídia incorporada

```html
<iframe class="embed-requires-consent"
        data-consent-category="functional"
        data-consent-src="https://www.youtube-nocookie.com/embed/ID"
        title="Vídeo institucional"></iframe>
```

Sem consentimento: nenhum `src` presente (zero conexão ao terceiro); o módulo insere o aviso `texts.embed_blocked` com dois botões — **Permitir e carregar** (grava `custom` com a categoria ligada + estado atual das demais) e **Preferências** (abre o modal). Compatível com o seletor legado `.embed-requires-consent` (sem `data-consent-category` ⇒ `functional`).

## API JavaScript (`Drupal.customConsent`)

| Membro | Descrição |
|--------|-----------|
| `has(category)` | `true` se a categoria está autorizada **na versão vigente**; `necessary` sempre `true`. |
| `openPreferences(triggerEl?)` | Abre o modal (foco volta a `triggerEl` ao fechar). |
| `state()` | `{ decided: bool, version, categories }` (cópia; somente leitura). |

**Evento**: `document.dispatchEvent(new CustomEvent('custom-consent:change', {detail:{categories, action}}))` a cada decisão.

## Gatilho no rodapé

Qualquer elemento com `data-custom-consent-open` abre o modal (delegação de evento no `document`). No rodapé:

```html
<li><button type="button" class="footer-link-button" data-custom-consent-open>Preferências de Cookies</button></li>
```

(em ambas as listas da coluna Institucional: desktop e acordeão mobile).

## Google Consent Mode v2

`<head>` (antes de qualquer tag): `gtag('consent','default',{analytics_storage:'denied',ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',functionality_storage:'denied',personalization_storage:'denied',security_storage:'granted'})` via `window.dataLayer` (sem carregar `gtag.js`). A cada mudança: `gtag('consent','update', …)` com o mapeamento de [research.md](../research.md) R5.
