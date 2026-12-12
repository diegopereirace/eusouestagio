# Contract: Redirecionamento pós-login (papéis comuns)

**Feature**: 077-login-redirect-perfil  
**Consumidor**: formulário core `user_login_form` (`/user/login`) via submit `_custom_panel_login_redirect`  
**Modelo**: [data-model.md](../data-model.md)

## Entrada

| Entrada | Tipo | Obrigatório |
|---------|------|-------------|
| Sessão autenticada após submit bem-sucedido | `AccountInterface` / uid atual | Sim |
| Papéis do usuário | `roles[]` Drupal | Sim |
| `destination` na query da requisição de login | string path interno | Não |

## Saída (redirect)

| Condição | Redirect | HTTP |
|----------|----------|------|
| `destination` interno (path local **ou** URL absoluta do próprio host, trim não vazio) | **Não** sobrescrever; core/Form API usa o destination | 302 (destino informado) |
| `destination` externo/inválido para o core | `setIgnoreDestination()` + rota do papel (evita 400 do subscriber) | 302 (perfil/painel) |
| Sem `destination` + role `empresa` | Rota `custom_panel.painel_empresa_perfil` (`/painel/empresa/perfil`) | 302 |
| Sem `destination` + role `candidato` (e sem `empresa`) | Rota `custom_panel.painel_estudante_perfil` (`/painel/estudante/perfil`) | 302 |
| Sem `destination` + só `moderador`/`administrator` | Rota `custom_panel.moderador_candidaturas_listagem` (inalterada por esta feature) | 302 |
| Sem `destination` + nenhum papel acima | Sem `setRedirect` desta feature | Destino nativo do core |

## Precedência de papéis

`empresa` > `candidato` > (`moderador` \| `administrator`)

Deve ser idêntica à lógica de `PanelController::index()` para `/painel`.

## Não-objetivos deste contrato

- Cadastro (`CandidatoRegistrationForm` / `EmpresaRegistrationForm`) — redirects próprios.
- Alterar permissões das rotas de painel (`_role` em `custom_panel.routing.yml`).
- Sanitização completa de `destination` (honra path interno e URL same-host via `UrlHelper::isExternal` + `externalIsLocal`; o core continua responsável pelo restante).

## Critérios de conformidade (aceitação)

1. Login candidato sem query → URL final `/painel/estudante/perfil` e formulário de perfil do estudante.
2. Login empresa sem query → URL final `/painel/empresa/perfil` e formulário de perfil da empresa.
3. Login com `?destination=/vagas` (path interno) ou `?destination=https://<mesmo-host>/vagas` → URL final respeita `/vagas`, não o perfil.
4. Login com `?destination=https://evil.example` (ou URL externa) → cai no perfil do papel (não 400).
5. Login inválido → permanece em `/user/login`.
6. Login moderador/admin sem destination → continua no destino administrativo já esperado (sem regressão).
