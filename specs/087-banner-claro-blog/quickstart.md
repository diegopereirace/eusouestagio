# Quickstart: validação do banner claro do Blog (087)

## Preparação

Base `http://localhost:8082`, com uma conta `administrator`. Antes de aplicar, registrar capturas e estilos computados do topo de um artigo com imagem própria e de outro com a padrão, em 360 e 1280px, e anotar os textos do banner.

```powershell
cd themes/custom/default; npm run build; cd ../../..
docker compose exec -T drupal vendor/bin/drush updb -y
docker compose exec -T drupal vendor/bin/drush cr
docker compose exec -T drupal vendor/bin/drush php:script modules/custom/custom_configs/scripts/verify_087_banner_blog.php
docker compose exec -T drupal vendor/bin/drush php:script modules/custom/custom_configs/scripts/verify_085_blog.php
docker compose exec -T drupal vendor/bin/drush php:script modules/custom/custom_configs/scripts/verify_086_blog_home.php
```

Esperado: `11130` aplicado e os três scripts com `OK`.

## A. Aparência (SC-001–SC-004)

1. Conferir cores, layout e limites de [ui.md](contracts/ui.md) em 320, 360, 768, 1280 e 1920px.
2. Medir o contraste de cada texto.
3. Conferir que os rostos principais estão visíveis e fora da faixa mais transparente.
4. Bloquear a imagem no navegador: o texto segue legível e a área da foto mantém o tamanho.
5. Apresentar desktop e celular ao dono do projeto.

Se a foto for trocada depois do `updb` local, reaplicar **somente no ambiente local**:

```powershell
docker compose exec -T drupal vendor/bin/drush state:delete custom_blog.listing_banner_087_applied
docker compose exec -T drupal vendor/bin/drush php:eval "echo \Drupal::service(Drupal\custom_blog\BlogSeeder::class)->replaceListingBannerImages();"
docker compose exec -T drupal vendor/bin/drush image:flush --all
docker compose exec -T drupal vendor/bin/drush cr
```

## B. Navegação e regressão (SC-005)

1. Abrir `/blog`, escolher uma categoria, voltar e avançar: o banner não recarrega e há sempre um único `h1`.
2. Abrir diretamente uma categoria e uma tag.
3. Comparar o topo dos dois artigos com a referência.
4. Abrir a home e uma página interna com banner: sem mudanças.

## C. Edição

Salvar o banner pelo formulário em cada passo e conferir `/blog`.

1. Salvar sem mudanças: nenhum aviso de proporção.
2. Alterar os quatro textos; depois usar textos longos e uma palavra sem espaços.
3. Esvaziar etiqueta, destaque e apoio; depois título e destaque.
4. Enviar imagens quadrada e panorâmica.
5. Cadastrar dois botões, um com rótulo longo, e percorrê-los com Tab.
6. Despublicar o banner: `/blog` mantém um `h1`. Republicar.
7. Restaurar os valores.

## D. Substituição e idempotência (SC-006)

Executar os casos de [implantacao.md](contracts/implantacao.md) em transação revertida ou sobre um backup do banco local:

1. Sem a marca, com imagem e textos editados: só imagens e `alt` mudam.
2. Sem a marca e com o banner despublicado: imagens trocadas e banner ainda despublicado.
3. Sem a marca e com o nó excluído: nada é recriado. Repetir com outro banner do Blog presente: ele mantém a imagem.
4. Com a marca e uma imagem editada: reexecutar `replaceListingBannerImages()` não muda nada.
5. `seed()` sem o nó: cria o banner com a foto nova e grava a marca.

## E. Desempenho (SC-007)

Com o Blog liberado localmente e o cache aquecido, medir `/blog` como anônimo no Lighthouse (modo celular): LCP ≤ 2,5s e CLS ≤ 0,1. Restaurar a restrição.

## Exportação e deploy

```powershell
docker compose exec -T drupal vendor/bin/drush cex -y --deactivate-config-ignore
```

Manter em `config/sync` apenas `image.style.blog_listing_banner_desktop.yml` e `image.style.blog_listing_banner_desktop_md.yml`.

Após a aprovação, o operador executa em `/var/www/html`:

```bash
bash scripts/deploy-prod.sh
php vendor/bin/drush.php php:script modules/custom/custom_configs/scripts/verify_087_banner_blog.php
```

O hook `custom_configs_update_11130` cria os styles e troca a foto. Para desfazer a troca em produção, o editor envia outra imagem pelo formulário do banner.

## Resultados (2026-12-29)

### Antes da mudança

- `verify_085_blog.php`: 15 artigos de exemplo, modo restrito, `OK`. `verify_086_blog_home.php`: `OK`.
- Schema de `custom_configs` em `11129`.
- `drush config:status`: sem diferenças (com `config_ignore` ativo). Comparando diretamente `config.storage.sync` e `config.storage`, há divergências locais prévias: `devel.*`, `system.menu.devel`, `core.extension`, `core.menu.static_menu_link_overrides`, `custom_configs.settings`, `custom_consent.settings`, `system.site`, `smtp.*`, `metatag.metatag_defaults.{front,global}`, `filter.format.{basic_html,restricted_html}`, `user.role.{candidato,moderador}`, `views.view.{empresa_vagas,frontpage,vagas}`, `crop.type.focal_point`, os styles `banner_hero_*`, `banner_internas*` e `banner_quem_somos`, campos de usuário (`field_rg`, `field_numero_matricula`, `field_nome_curso`, `field_duracao_curso`, `field_cursos_extracurriculares`), campos `body`, campos e displays de `candidatura` e displays de `curso`, `page`, `basic`, `user` e `quem_somos`.
- Textos do banner (nó 104): "Blog Eu Sou Estágio", "Conteúdo para dar o", "próximo passo" e "Dicas de estágio, carreira e mercado de trabalho para estudantes e empresas.", sem botões.
- Referências em `%TEMP%\ese087` (`pre-*.png` e `pre.json`): `/blog/entrevista-de-estagio-como-se-preparar-com-confianca` (imagem própria), `/blog/curriculo-para-estagio-o-que-incluir-e-o-que-evitar` (padrão), `/`, `/cadastro/empresa` e `/para-empresas`, em 360 e 1280px.

### Depois da mudança

- **Foto**: gerada pelo dono do projeto em serviço externo (2688×1512), pois o gerador integrado falhou. Assets de 72 KB (desktop) e 38 KB (celular).
- **Calibração**: no desktop, `object-position: 90% 40%` e dissolução opaca a partir de 24% entre 768 e 1199px (38% a partir de 1200px).
- **A1–A4**: em 320, 360, 768, 1280 e 1920px, sem rolagem horizontal, corte ou sobreposição, e texto alinhado ao `.container`. Banner com 320px em 1280×720 e foto com 180px em 360×740; `.blog-pills` visível nos dois. Contraste: título 12,28:1, destaque 4,79:1, etiqueta 5,39:1, apoio 9,68:1. Com a imagem bloqueada, a área mantém o tamanho.
- **B1–B4**: banner preservado ao trocar de categoria, voltar e avançar, sempre com um `h1`. Topo dos dois artigos idêntico em estilos e pixels. Demais banners com os mesmos estilos (diferenças só de animação do carrossel).
- **C1–C7**: validados pelo formulário. Sem aviso de proporção com a foto nova. Botões com 6,82:1 e foco de 3px `#003060`. No desktop, o foco foi conferido em botões inseridos no DOM com a mesma marcação. Valores restaurados.
- **D1–D5**: aprovados em transações revertidas, incluindo nó fora do Blog e asset ausente.
- **E (pendente)**: Lighthouse celular com LCP de 3,8–3,9s e CLS de 0,001. A foto tem 18 KB e atende às recomendações de descoberta do LCP. Com a foto bloqueada, o LCP foi 3,9s; bloqueando o logo (228 KB) e o Font Awesome (225 KB), caiu para 3,0s. Um preload próprio não resolveria, e esses recursos globais estão fora do escopo. Restrição de acesso restaurada.
- **Testes**: `phpunit` indisponível no ambiente local; a cobertura de `BannerImageGuide` veio de `verify_087_banner_blog.php`. Os três scripts terminaram com `OK`.
- **Observação**: na primeira geração do derivado AVIF de `banner_internas_mobile`, uma de duas requisições simultâneas recebeu resposta vazia, que ficou no cache do navegador de teste. O style é preexistente e não foi alterado.
- **Exportação**: `drush cex -y --deactivate-config-ignore --destination=/tmp/cex087`, copiando só os dois styles.
- **A5**: foto e banner em desktop e celular aprovados pelo dono do projeto em 2026-12-29.
