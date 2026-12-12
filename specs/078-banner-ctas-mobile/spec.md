# Feature Specification: CTAs e navegação do banner no mobile

**Feature Branch**: `078-banner-ctas-mobile`

**Created**: 2026-12-12

**Status**: Draft

**Input**: "O banner na versão mobile de /para-sua-empresa e /estudantes está com botões muito grandes e a navegação do carrossel está por cima de um botão. Repensar a exibição somente para telas pequenas, em todas as páginas com o mesmo tipo de banner (dois botões), seguindo o estilo do projeto."

## Diagnóstico (produção, viewport 402px)

- Os dois CTAs ficam empilhados em largura total (371x44px cada, faixa de 104px). Causa: o container usa `d-flex gap-3 flex-wrap` no Twig; `.gap-3` é `!important` (16px) e anula o `gap: 0.75rem` do CSS mobile, então a soma dos dois botões excede o espaço útil e eles quebram de linha.
- Os dots (`.carousel-indicators`, `position: absolute; bottom: 0.75rem`) caem sobre o botão secundário, porque os CTAs ficam dentro do `.carousel-item`, abaixo da arte.
- As setas ocupam a altura total do carrossel (arte + CTAs) e ficam fora do centro da arte.

## Escopo

### Inclui

- Banners com carrossel e dois CTAs: `block_para_empresas` (`/para-sua-empresa`, `/para-empresas`) e `block_para_estudantes` (`/estudantes`, `/para-estudantes`).
- Somente viewport até `767.98px`.

### Fora

- Desktop e tablet (768px ou mais).
- Banner da Home (sem CTAs), `block_1/2/3` (só imagem) e Quem Somos (layout texto + imagem, sem carrossel).
- Alteração de conteúdo, campos, config ou banco (apenas Twig e CSS).

## Requisitos

- **FR-001**: No mobile, os dois CTAs ficam na mesma linha, com larguras iguais, abaixo da arte; um CTA único ocupa a linha inteira; em telas muito estreitas (cerca de 320px) empilham.
- **FR-002**: Cada botão tem altura mínima de 34px (acima do mínimo de 24px da WCAG 2.5.8), fonte 0.8125rem, padding compacto (`0.25rem 0.5rem`) e sombra reduzida; cores, raio e fonte seguem o estilo atual. Os CTAs ficam em `bottom: 2.5rem` sobre a arte 4:3 (828×621, spec 079), ocupando ~25% inferiores.
- **FR-003**: Os dots ficam sempre centralizados no bottom da arte (`bottom: 0.5rem`), com alvo de toque de 24px e contraste mínimo de 3:1 nos dois fundos (claro e navy). Os CTAs ficam acima dos dots (`bottom: 3rem`), então nunca há sobreposição, com ou sem botões.
- **FR-004**: As setas ficam ancoradas verticalmente à altura da arte (16/10), nunca sobre os botões.
- **FR-005**: Nenhum elemento de navegação se sobrepõe aos botões.
- **FR-006**: O layout base dos CTAs deixa de depender das utilitárias Bootstrap `d-flex gap-3 flex-wrap` (definido no CSS).
- **FR-007**: Desktop e tablet permanecem visualmente idênticos.

## Critérios de sucesso

- A 402, 375 e 360px: botões lado a lado, 44px de altura, sem sobreposição.
- A 320px: botões empilhados sem sobreposição.
- A 768, 1024 e 1280px: sem diferença visual em relação ao estado anterior.

## Deploy

Somente Twig e CSS: sem `hook_update_N` nem `drush cex`. Build do tema + `drush cr`; em produção `scripts/deploy-prod.sh`.
