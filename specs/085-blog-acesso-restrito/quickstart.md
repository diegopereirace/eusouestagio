# Quickstart: validação do Blog (085)

## Preparação

```powershell
docker compose exec -T drupal vendor/bin/drush updb -y
cd themes/custom/default; npm run build; cd ../../..
docker compose exec -T drupal vendor/bin/drush cr
docker compose exec -T drupal vendor/bin/drush php:script modules/custom/custom_configs/scripts/verify_085_blog.php
```

Base: `http://localhost:8082`. Tenha contas `moderador`, `administrator`, `candidato` e `empresa`.

## A. Acesso e cache

1. Como anônimo, `candidato` e `empresa`: abrir `/` e `/vagas`. "Blog" ausente no header (desktop e celular) e no rodapé.
2. Com os mesmos perfis, abrir `/blog`, uma tag, uma categoria, um artigo e `/node/{nid}`. Esperado: 403.
3. Buscar em `/search/node?keys=estágio` o título de um artigo. Nenhum resultado do Blog.
4. Como `moderador` e `administrator`: links visíveis, com "Blog" imediatamente antes de "Contato" no desktop e no celular; listagens e os 15 artigos abrem.
5. Cache: `moderador` abre `/contato`; em seguida anônimo e `candidato` abrem `/contato`. Repetir na ordem inversa após `drush cr`.

## B. Listagem

1. `/blog`: 1 destaque e 6 cards; páginas seguintes com 6 e 2.
2. Marcar `window.__blog = 1` no console e paginar. A variável persiste, o foco vai para a grade e a ordem é decrescente.
3. Desativar JavaScript e paginar: os links funcionam.
4. Trocar de categoria: a variável persiste, o banner e os atalhos não se movem, URL e título mudam e Voltar/Avançar funcionam.

## C. Artigo

1. Artigo 1 mostra banner próprio; artigo 2 mostra `banner-padrao-post`. Ambos em WebP, com `fetchpriority="high"`.
2. Copiar link, WhatsApp e LinkedIn. A aba de rede não mostra terceiros antes do clique.
3. Até 3 relacionados, sem o artigo atual.

## D. Tags e gestão

1. Como `moderador`, abrir "Blog" no painel e criar um artigo.
2. Selecionar "Entrevista" pela sugestão e digitar uma tag nova. Ambas ficam salvas.
3. Abrir `/blog/tag/estagio`: 7 artigos em 2 páginas, paginação sem recarregar.
4. Despublicar todos os artigos de uma tag de teste: mensagem de lista vazia. Remover os dados de teste.

## E. SEO, responsivo e movimento

1. Um único `<h1>` em cada tipo de página.
2. Conferir title, description, canonical, Open Graph, `twitter:*`, `author` e `article:*` (uma `article:tag` por tag). Após a liberação em produção, validar um artigo no Post Inspector do LinkedIn e no Sharing Debugger da Meta.
3. Validar o JSON-LD em validator.schema.org colando o código.
4. Revisar em 320, 360, 768 e 1280px.
5. Emular `prefers-reduced-motion: reduce`: sem deslocamentos nem fade.
6. Colar um link do YouTube sozinho em um parágrafo: o vídeo só carrega após consentimento.

## F. Idempotência e liberação

1. Editar o título de um artigo de exemplo e reexecutar `BlogProvisioner::ensure()` e `BlogSeeder::seed()`. Continuam 15 artigos e a edição permanece.
2. Liberar conforme [plan.md](plan.md) e repetir A como anônimo (esperado 200). Reativar a restrição e confirmar 403.

## Deploy em produção

Executado pelo operador em `/var/www/html`: `bash scripts/deploy-prod.sh`. Depois, `php vendor/bin/drush.php php:script modules/custom/custom_configs/scripts/verify_085_blog.php` (somente leitura).

## Registro da validação local (2026-12-29)

| Grupo | Resultado |
|-------|-----------|
| Instalação | Banco restaurado do backup pré-085; `updb` aplicou 11124–11126. `verify_085_blog.php` OK. |
| A | Anônimo, `candidato` e `empresa`: 403 nas rotas e nenhum link. `moderador` e `administrator`: 200. Os 15 artigos abrem. Links de `moderador`, `candidato` e `empresa` conferidos pela renderização dos blocos em sequência; anônimo conferido por HTTP após acesso de `moderador`. A exclusão em consultas com `node_access` (base da busca) é coberta pelo script; a busca HTTP não foi exercitada com índice atualizado. |
| B | 1 destaque + 6, 6 e 2 cards em ordem decrescente; AJAX sem recarga, foco e anúncio; links `?page=` funcionam sem JS. |
| C | Banner próprio e padrão em WebP; 3 relacionados; nenhum terceiro carregado. No navegador embutido a área de transferência foi negada e o aviso alternativo apareceu. |
| D | Gestão e formulário abertos no navegador como `administrator` (como `moderador`, só por HTTP). Autocomplete e criação de tag funcionaram; `/blog/tag/estagio` com 7 artigos e AJAX; estado vazio conferido. |
| E | H1 único, metatags e JSON-LD conferidos; JSON-LD lido como JSON, sem validador externo. Sem rolagem horizontal em 320–1280px; movimento reduzido desliga animações; embed aguarda consentimento. |
| F | Reexecução preservou a edição e os 15 artigos. Liberação deu 200 ao anônimo; reversão voltou a 403. |
| Menu | `11127` moveu "Blog" para antes de "Contato". Ordem e navegação conferidas no navegador (desktop e celular) como `administrator`. Criação do zero, reexecução e preservação de posição editada conferidas em transação revertida. Anônimo segue sem o link. |
| Fragmentos | `11128` aplicado; reexecução e preservação de visibilidade editada conferidas. Fragmento 403 para anônimo, `candidato` e `empresa` após acesso de admin. No navegador: troca sem recarga, cliques rápidos, histórico, paginação, estado vazio, falha de rede, 360px e movimento reduzido. Teclado simulado por clique com `detail = 0`. Resposta local como admin: ~770ms e 237 KB (página) → ~150ms e 6 KB (fragmento); troca em cache ~7ms. |
| Pré-visualização | 21 páginas do Blog com o conjunto completo e sem duplicatas; personalizações e alternativas cobertas pelo script. Anônimo: 403 sem tags do Blog no modo restrito e tags presentes com o Blog liberado. Sem validação externa, pois o ambiente é local. |
| Regressão | `/`, `/vagas`, `/sobre-nos`, `/taxonomy/term/1` e `/painel/moderador/vagas/lista` em 200; "Abrir Vaga" presente para admin. |
