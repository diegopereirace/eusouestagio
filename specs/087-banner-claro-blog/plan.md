# Implementation Plan: Banner claro na listagem do Blog

**Branch**: `main` (workflow do projeto)  
**Date**: 2026-12-29  
**Spec**: [spec.md](spec.md)  
**Pesquisa**: [research.md](research.md) · **Modelo**: [data-model.md](data-model.md) · **Contratos**: [interface](contracts/ui.md), [implantação](contracts/implantacao.md) · **Validação**: [quickstart.md](quickstart.md)

## Summary

O modificador `.blog-hero--listing` dá ao banner da listagem o fundo claro e a foto dissolvida ao lado ou abaixo do texto, sem tocar no topo dos artigos. Uma foto gerada e aprovada substitui a arte atual uma única vez, pelo hook `custom_configs_update_11130`, que também cria dois image styles 16:9.

## Technical Context

| Item | Valor |
|------|--------|
| Language/Version | PHP 8.3+ (`declare(strict_types=1)`), Drupal ^11.4, Twig, SCSS |
| Primary Dependencies | `custom_blog`, `custom_configs`, `custom_banners`, Image, Focal Point, Vite. Nenhum pacote novo |
| Storage | Nó e arquivos gerenciados; marca na State API; PostgreSQL 16 |
| Testing | `verify_087_banner_blog.php`, `BannerImageGuideTest`, regressão 085/086 e roteiro no navegador |
| Target Platform | Docker local; VPS Apache em produção |
| Project Type | Site Drupal |
| Performance Goals | LCP ≤ 2,5s no celular; CLS ≤ 0,1; sem JS, fonte ou biblioteca nova |
| Constraints | `config_ignore=*`; sem editar `core/`/`vendor/`; sem SSH pelo agente |
| Scale/Scope | 1 banner, 2 arquivos, 2 image styles, 1 template |

## Constitution Check

Não há `.specify/memory/constitution.md`; gates derivados de `.cursor/rules/`.

| Gate | Status |
|------|--------|
| SDD antes do código | PASS |
| Lógica em `modules/custom` | PASS — `custom_blog` e `custom_banners`; só apresentação no tema |
| `hook_update_N` idempotente + `drush cex` | PASS — `11130` |
| Prod-owned (071) | PASS — styles criados só se ausentes |
| Reuso de campos | PASS — nenhum campo novo |
| Seeds imutáveis (057) | PASS — exceção autorizada por FR-018, aplicada uma vez |
| Clean URLs, cache, segurança | PASS — rotas e acesso inalterados |
| PRD | PASS — dispensado na spec |

## Project Structure

```text
modules/custom/
├── custom_blog/src/
│   ├── BlogProvisioner.php                 # ensureListingBannerStyles()
│   └── BlogSeeder.php                      # replaceListingBannerImages(), seed novo
├── custom_banners/
│   ├── src/BannerImageGuide.php            # proporção própria de blog
│   └── tests/src/Unit/BannerImageGuideTest.php
└── custom_configs/
    ├── custom_configs.install              # 11130
    ├── assets/blog/banner-listagem-claro-{desktop,mobile}.webp
    └── scripts/verify_087_banner_blog.php  # novo

themes/custom/default/
├── default.theme                           # preset blog
├── src/css/components/blog.scss
├── dist/css/components/blog.css
└── templates/views/views-view--banners--block-blog.html.twig

config/sync/image.style.blog_listing_banner_desktop{,_md}.yml
```

## Implementation approach

### WS0 — Preparação
Preservar o trabalho pendente da 086, confirmar que `11130` está livre e registrar as referências do [quickstart](quickstart.md).

### WS1 — Foto (FR-010–012)
Gerar a foto em 16:9 com a composição do [modelo](data-model.md) e exportar os dois recortes WebP. Se a geração sair com menos de 1280px de largura, ampliar com reamostragem de qualidade e conferir a nitidez.

### WS2 — Styles e guia (FR-013, FR-016)
`ensureListingBannerStyles()` reaproveita a criação de styles do provisioner sem alterar `ensure()`. Atualizar `BannerImageGuide` e seu teste.

### WS3 — Substituição (FR-018–020)
`replaceListingBannerImages()`, seed atualizado e hook `11130`, conforme [implantação](contracts/implantacao.md). Injetar `StateInterface` em `BlogSeeder` por autowire. Remover os assets antigos do módulo.

### WS4 — Apresentação (FR-001–009, FR-013–017)
Preset `blog` com reserva em `internas`, template reordenado e estilos sob o modificador, conforme [interface](contracts/ui.md). `npm run build` e versionar `dist/`.

### WS5 — Verificação e aprovação
Rodar os scripts e o roteiro local. Obter a aprovação do dono do projeto antes da publicação.

### WS6 — Deploy
Na origem: `drush updb -y`, `drush cex -y --deactivate-config-ignore` (mantendo só os dois styles) e `drush cr`. Em produção, o operador executa `bash scripts/deploy-prod.sh` em `/var/www/html`.

## Riscos

| Risco | Mitigação |
|-------|-----------|
| Foto gerada com defeitos ou texto | Revisão visual e nova geração antes de aplicar |
| Rostos cortados em 768px ou 1920px | Zona segura na composição, limite de largura e conferência nas cinco larguras |
| Banner acima de 360px em 1280px | Calibrar espaçamento e tamanho do título |
| Texto desalinhado da listagem | Medir o alinhamento em cada faixa do `.container` |
| `cex` levar diferenças alheias | Manter só os dois arquivos da feature |
| `phpunit` ausente no ambiente local | O script de verificação também cobre `BannerImageGuide` |
| Imagem editorial anterior substituída | Efeito aceito em FR-018; o arquivo anterior não é apagado |

## Constitution Check (pós-desenho)

Sem violações.
