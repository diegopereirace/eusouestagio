# Plano: Candidaturas do moderador agrupadas por vaga

Implementação em `custom_panel`, sem config nova.

1. `ModeradorCandidaturasController::listagem` consulta vagas com `GROUP BY` e `PagerSelectExtender` (20 por página). Segunda query, só dos nids da página, conta status.
2. Rota `custom_panel.moderador_candidaturas_vaga` em `/painel/moderador/candidaturas/vaga/{vaga}`. Entity query das candidaturas da vaga (25 por página) e `pager.manager->createPager`.
3. Twig da lista e Twig da vaga. Filtros em GET. Voltar preserva `lista_q` / `lista_page`.
4. CSS em `themes/custom/default/src/css/css-painel.css`, rebuild do tema e `drush cr`.
5. PRD: UC-13 e a tabela de rotas da seção 10.

A listagem da empresa não muda. O POST de status não muda.
