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
