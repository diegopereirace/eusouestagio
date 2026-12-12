# Data Model: 077-login-redirect-perfil

**Spec**: [spec.md](spec.md) · **Pesquisa**: [research.md](research.md)

Esta feature **não cria** entidades, fields ou tabelas. O “modelo” é o mapeamento papel → destino pós-login e as regras de validação do redirect.

## 1. Papéis relevantes (já existentes)

| Papel (machine name) | Público | Destino padrão pós-login (sem `destination`) | Escopo desta feature |
|----------------------|---------|-----------------------------------------------|----------------------|
| `candidato` | Estudante / usuário comum | `custom_panel.painel_estudante_perfil` → `/painel/estudante/perfil` | Inclui (FR-001) |
| `empresa` | Empresa | `custom_panel.painel_empresa_perfil` → `/painel/empresa/perfil` | Inclui (FR-002) |
| `moderador` | Moderação | `custom_panel.moderador_candidaturas_listagem` (comportamento atual) | Fora de mudança (FR-004) |
| `administrator` | Admin | Idem moderador no handler atual | Fora de mudança (FR-004) |

## 2. Precedência (conta com múltiplos papéis)

Ordem de avaliação (primeira combinação aplicável vence), alinhada a `PanelController::index()`:

1. `empresa`
2. `candidato`
3. `moderador` **ou** `administrator`
4. Sem papel de painel → sem redirect desta feature (destino nativo do core / conta)

## 3. Destino explícito (`destination`)

| Campo | Origem | Regra |
|-------|--------|-------|
| `destination` | Query string da requisição de login (`\Drupal::request()->query->get('destination')`) | Se **não vazio**, o handler **não** chama `setRedirect` por papel (FR-006). O core / Form API conclui o redirect para o destino informado. |
| Destino vazio / ausente | — | Aplica o mapeamento da §1 conforme §2. |

Validação de segurança do path `destination` permanece responsabilidade do Drupal core (não reimplementar nesta feature).

## 4. Estado do fluxo de autenticação

| Estado | Comportamento |
|--------|----------------|
| Credenciais inválidas | Permanece em `/user/login`; nenhum redirect de perfil (FR-005). |
| Login bem-sucedido + `destination` | Respeita destino (FR-006). |
| Login bem-sucedido sem `destination` + papel comum | Redirect para home do perfil (§1). |
| Login bem-sucedido + só moderador/admin | Mantém destino administrativo atual (FR-004). |

## 5. Relacionamentos

```text
User (roles[])
  └─► regra de precedência (§2)
        ├─► rota painel estudante
        ├─► rota painel empresa
        └─► (fora) rota listagem moderador
  └─► query destination? ──► bypass da regra de papel
```

Nenhuma persistência nova; nenhuma alteração em profile fields ou conteúdo editorial do painel.
