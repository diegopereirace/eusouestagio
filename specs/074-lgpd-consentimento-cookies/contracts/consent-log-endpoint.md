# Contrato: `POST /api/consentimento`

Receptor do comprovante de consentimento (FR-011, FR-012). Rota `custom_consent.log`.

## Requisição

| Item | Valor |
|------|-------|
| Método | `POST` apenas |
| `Content-Type` | `application/json` (qualquer outro → `415`) |
| Tamanho máx. do corpo | 1024 bytes (acima → `413`) |
| Autenticação | Nenhuma (anônimo e autenticado) |
| CSRF token | **Não usado** (research R7) |
| Origin | `Origin` ou, se ausente, `Referer` deve ter o mesmo host da requisição; senão `403` |

```json
{
  "id": "3f6c2b7e-9a1d-4c55-8f0e-2b6d1a9c7e10",
  "version": "1.0",
  "action": "custom",
  "categories": { "analytics": true, "functional": false, "marketing": false }
}
```

### Validação (estrita; campo extra → `400`)

| Campo | Regra |
|-------|-------|
| `id` | UUID v4 (regex canônica). |
| `version` | Igual a `custom_consent.settings:policy_version`; senão `409`. |
| `action` | `accept_all` \| `reject_non_essential` \| `custom` \| `revoke`. |
| `categories` | Exatamente `analytics`, `functional`, `marketing`, todos booleanos. `necessary` é gravado como `1` pelo servidor. |
| Coerência | `accept_all` ⇒ as três `true`; `reject_non_essential` ⇒ as três `false`; `revoke` ⇒ não pode ter as três `true` (o servidor não guarda estado anterior, então não valida mais que isso); `custom` ⇒ qualquer combinação. |

## Respostas

| Status | Quando | Corpo |
|--------|--------|-------|
| `204` | Gravado | vazio |
| `400` | JSON inválido ou esquema violado | `{"error":"invalid_payload"}` (sem detalhes internos) |
| `403` | Origin/Referer de outro host | `{"error":"forbidden"}` |
| `409` | Versão diferente da vigente | `{"error":"stale_version"}` (cliente recarrega estado) |
| `413` / `415` | Tamanho / tipo | `{"error":"…"}` |
| `429` | Flood (300/h por IP pseudonimizado ou 10/h por `id`) | `{"error":"rate_limited"}` + `Retry-After: 3600` |

**Nota sobre o limite por IP**: o teto de 300/h é deliberadamente alto, pois escolas, empresas e proxies reversos concentram muitos visitantes legítimos em um único IP; o freio fino é o limite por `id`. Para que `getClientIp()` devolva o IP real do visitante atrás de Nginx/CDN, o `settings.php` ativo precisa definir `reverse_proxy`, `reverse_proxy_addresses` e `reverse_proxy_trusted_headers` (ver `settings.php.prod`); sem isso todos os visitantes dividem o mesmo contador.

Todas as respostas: `Cache-Control: no-store, private`. Nenhuma resposta ecoa dados enviados.

## Efeito

Uma `INSERT` em `custom_consent_log` (ver [data-model.md](../data-model.md) §3) com `created = REQUEST_TIME` do servidor.

## Comportamento do cliente

- `fetch(url, {method:'POST', keepalive:true, headers:{'Content-Type':'application/json'}, body})`.
- Falha de rede, `429` ou `5xx`: guarda **um** payload em `localStorage['ese_consent_pending']` e reenvia no próximo carregamento (uma tentativa por carregamento). `4xx` ≠ `429`: descarta.
- A escolha local nunca espera a resposta.
