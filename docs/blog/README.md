# Guia do Blog Eu Sou Estágio

Passo a passo para colocar o Blog no ar, publicar artigos, preparar imagens e controlar a ordem e o destaque dos conteúdos.

> **Situação atual:** o Blog sobe em modo restrito. Somente usuários logados com o papel **Administrador** ou **moderador** conseguem vê-lo.

Os prints deste guia foram feitos no ambiente de desenvolvimento. Em produção, as datas e os números internos podem ser diferentes.

## Sumário

1. [O que sobe hoje](#1-o-que-sobe-hoje)
2. [Quem pode ver e o que cada papel pode fazer](#2-quem-pode-ver-e-o-que-cada-papel-pode-fazer)
3. [Conhecendo o Blog](#3-conhecendo-o-blog)
4. [Como publicar um artigo](#4-como-publicar-um-artigo)
5. [Dimensões das imagens](#5-dimensões-das-imagens)
6. [Estilos de imagem e recorte por ponto focal](#6-estilos-de-imagem-e-recorte-por-ponto-focal)
7. [Como funciona a ordenação](#7-como-funciona-a-ordenação)
8. [Como colocar um artigo em destaque](#8-como-colocar-um-artigo-em-destaque)
9. [Categorias e tags](#9-categorias-e-tags)
10. [Vitrine do Blog na home](#10-vitrine-do-blog-na-home)
11. [Banner da listagem do Blog](#11-banner-da-listagem-do-blog)
12. [SEO e compartilhamento](#12-seo-e-compartilhamento)
13. [Como liberar o Blog ao público](#13-como-liberar-o-blog-ao-público)
14. [Dúvidas comuns](#14-dúvidas-comuns)
15. [Endereços úteis](#15-endereços-úteis)

---

## 1. O que sobe hoje

Toda a estrutura e o conteúdo inicial do Blog são criados automaticamente durante o deploy. Não é preciso cadastrar nada à mão nem copiar o banco local para produção.

### Conteúdo criado automaticamente

| Item | O que é criado |
|------|----------------|
| Artigos de exemplo | 15 artigos (nodes do tipo **Blog**), já marcados como publicados |
| Categorias | Carreira e Estágio; Currículo e Entrevistas; Mercado de Trabalho; Para Empresas; Desenvolvimento Pessoal |
| Tags | Estágio, Carreira, Primeiro emprego, Soft skills, Fortaleza, Entrevista, Gestão de estagiários e Produtividade |
| Imagens | 5 capas (uma por categoria), 3 banners de artigo, 1 banner padrão e as fotos do banner da listagem |
| Banner da listagem | "Banner - Blog", com o título "Conheça quem você é. Cresça no lugar certo." |
| Menus | Link **Blog** antes de **Contato** no menu principal, no rodapé e no menu lateral do painel |
| Vitrine da home | Seção "Dicas de estágio e carreira" no fim da página inicial |
| Estrutura | Tipo de conteúdo, campos, estilos de imagem, URLs amigáveis, metatags e permissões |

Os artigos de exemplo ficam com o status **Publicado**, mas continuam invisíveis ao público enquanto o modo restrito estiver ligado. Assim que o Blog for liberado, todos os que estiverem publicados ficam abertos.

O primeiro artigo recebe a data e a hora do deploy. Cada artigo seguinte recebe uma data 3 dias anterior à do anterior.

<details>
<summary>Ver a lista dos 15 artigos de exemplo</summary>

| # | Título | Categoria | Banner próprio | Destaque |
|---|--------|-----------|----------------|----------|
| 1 | Como conseguir o primeiro estágio mesmo sem experiência | Carreira e Estágio | Sim | Sim |
| 2 | Currículo para estágio: o que incluir e o que evitar | Currículo e Entrevistas | Não | |
| 3 | Estágio em Fortaleza: como mapear oportunidades na cidade | Mercado de Trabalho | Sim | Sim |
| 4 | Como estruturar um programa de estágio na sua empresa | Para Empresas | Não | |
| 5 | Soft skills que fazem diferença no início da carreira | Desenvolvimento Pessoal | Não | |
| 6 | Entrevista de estágio: como se preparar com confiança | Currículo e Entrevistas | Sim | |
| 7 | Estágio, jovem aprendiz ou trainee: entenda as diferenças | Carreira e Estágio | Não | |
| 8 | Setores para observar no mercado de trabalho do Ceará | Mercado de Trabalho | Não | |
| 9 | Feedback para estagiários: um guia para supervisores | Para Empresas | Sim | |
| 10 | Como organizar a rotina entre faculdade e estágio | Desenvolvimento Pessoal | Não | |
| 11 | Erros comuns em entrevistas e como evitá-los | Currículo e Entrevistas | Não | |
| 12 | Como transformar o estágio em efetivação | Carreira e Estágio | Sim | |
| 13 | Networking em Fortaleza para quem está começando | Mercado de Trabalho | Não | |
| 14 | Integração de novos estagiários nos primeiros 30 dias | Para Empresas | Não | |
| 15 | Comunicação profissional no ambiente de trabalho | Desenvolvimento Pessoal | Não | |

</details>

### Passo a passo do deploy (equipe técnica)

1. Confirme que os commits do Blog estão na branch `main` do repositório usado pelo servidor. O commit `78be91b65` inclui todas as entregas do Blog.
2. Confirme que o `settings.php` ativo em produção está alinhado a `sites/default/settings.php.prod`, em especial `$settings['config_sync_directory'] = 'config/sync'`.
3. No servidor, simule e depois execute o deploy. O script faz backup do banco, atualiza o código e aplica as atualizações `11124` a `11131`.

   ```bash
   cd /var/www/html
   bash scripts/deploy-prod.sh --dry-run
   bash scripts/deploy-prod.sh
   ```

4. Rode as verificações, que apenas leem dados. Cada uma deve terminar com `OK`.

   ```bash
   php vendor/bin/drush.php php:script modules/custom/custom_configs/scripts/verify_085_blog.php
   php vendor/bin/drush.php php:script modules/custom/custom_configs/scripts/verify_086_blog_home.php
   php vendor/bin/drush.php php:script modules/custom/custom_configs/scripts/verify_087_banner_blog.php
   ```

   A primeira deve mostrar `Artigos de exemplo presentes: 15` e `Modo restrito. OK.`

### Conferência depois do deploy

- [ ] Em uma janela anônima, o link **Blog** não aparece no menu nem no rodapé.
- [ ] Em uma janela anônima, abrir `/blog` mostra a página de acesso restrito.
- [ ] Logado como Administrador ou moderador, o link **Blog** aparece e `/blog` abre com 1 destaque e 6 cards.
- [ ] Um artigo, uma categoria e uma tag abrem normalmente.
- [ ] O painel `/painel/moderador/blog/lista` lista os 15 artigos.
- [ ] A Vitrine aparece no fim da página inicial para a equipe e fica oculta em janela anônima.

### O que fazer com os artigos de exemplo

Você pode revisar e aproveitar, substituir o conteúdo ou tirar do ar. Para tirar do ar, edite o artigo, desmarque **Publicado** e salve. Os próximos deploys preservam essas edições e não recriam artigos excluídos.

---

## 2. Quem pode ver e o que cada papel pode fazer

| O quê | Visitante, candidato e empresa | Moderador | Administrador |
|-------|--------------------------------|-----------|---------------|
| Ver o Blog no modo restrito | Não | Sim | Sim |
| Ver o Blog depois de liberado | Sim | Sim | Sim |
| Ver a Vitrine na home | Não, mesmo com o Blog liberado | Sim | Sim |
| Criar, editar, publicar e apagar artigos | Não | Sim | Sim |
| Ver e restaurar revisões | Não | Sim | Sim |
| Criar e editar categorias e tags | Não | Sim | Sim |
| Reordenar categorias | Não | Não | Sim |
| Editar os textos da Vitrine | Não | Sim | Sim |
| Escolher categorias fora da Vitrine | Não | Não | Sim |
| Liberar ou restringir o Blog | Não | Não | Sim |
| Gerenciar estilos de imagem | Não | Não | Sim |

Quem não tem acesso e abre o endereço do Blog vê esta página:

![Página de acesso restrito exibida a visitantes](img/acesso-negado.jpg)

> **Atenção:** a restrição protege as páginas. Os arquivos de imagem ficam na pasta pública e podem ser abertos por quem tiver o endereço direto do arquivo. Não envie imagens confidenciais.

---

## 3. Conhecendo o Blog

### Listagem

A página `/blog` mostra o banner, os atalhos de categoria, o artigo em destaque e a grade de artigos.

![Listagem do Blog com banner, categorias e artigo em destaque](img/blog-listagem.jpg)

### Página do artigo

No topo ficam a trilha de navegação, a categoria, o título, o subtítulo, o autor, a data e o tempo de leitura. O tempo de leitura é calculado automaticamente, na base de 200 palavras por minuto.

![Topo de um artigo no computador](img/artigo-topo.jpg)

<img src="img/artigo-mobile.jpg" alt="Topo de um artigo no celular" width="300">

Depois do texto vêm as tags, os botões de compartilhamento (copiar link, WhatsApp e LinkedIn), uma chamada fixa para as vagas e os artigos relacionados.

---

## 4. Como publicar um artigo

### Passo 1: abra o painel

Acesse `/painel/moderador/blog/lista` ou clique em **Blog** no menu lateral do painel. Nessa tela você filtra por título e status, edita, apaga e cria artigos. Clique em **Novo artigo**.

![Lista de artigos no painel](img/painel-lista.jpg)

### Passo 2: preencha o conteúdo principal

![Grupo Conteúdo principal do formulário](img/form-conteudo.jpg)

| Campo | Obrigatório | Como preencher |
|-------|-------------|----------------|
| Título | Sim | Título principal da página e base do endereço. Prefira até cerca de 70 caracteres. |
| Subtítulo | Não | Frase curta abaixo do título, só na página do artigo. |
| Resumo | Sim | Aparece nos cards e nos buscadores. O limite é 255 caracteres, mas o card mostra só 3 linhas. O ideal fica entre 120 e 160. |
| Conteúdo | Sim | Texto completo do artigo. |
| Autor de exibição | Não | Nome mostrado em "Por …". Em branco, aparece "Equipe Eu Sou Estágio". |

**Dicas para o editor de texto:**

- Use **Título 2** para as seções e **Título 3** para as subseções. O Título 1 já é o título do artigo.
- Ao colar texto do Word ou de outro site, use `Ctrl + Shift + V` para colar sem formatação e depois aplique os estilos no editor.
- Para inserir uma imagem, use o botão **Carregar imagem do computador** e preencha o texto alternativo. Imagens de outros sites coladas por endereço não são aceitas.
- Para inserir um vídeo, cole o endereço completo do YouTube ou do Vimeo **sozinho em um parágrafo**, sem outro texto na mesma linha. Exemplos: `https://www.youtube.com/watch?v=…`, `https://youtu.be/…` e `https://vimeo.com/123456789`. O vídeo só carrega depois que o visitante aceita os cookies funcionais.

### Passo 3: envie as imagens

![Grupo Mídia e banner do formulário](img/form-midia.jpg)

1. Em **Imagem de capa**, escolha o arquivo. Ela aparece nos cards e no compartilhamento.
2. Preencha o **Texto alternativo** descrevendo a imagem em uma frase. Exemplo: "Estudante preenchendo currículo em um notebook".
3. Se quiser, envie um **Banner do artigo**. O campo é opcional: em branco, o site usa o banner padrão do Blog. O melhor tamanho é **1920 × 560 px**.
4. Clique na miniatura para marcar o ponto mais importante da imagem ([veja como](#6-estilos-de-imagem-e-recorte-por-ponto-focal)).

A capa não aparece dentro da página do artigo. Se quiser a mesma foto no topo do artigo, envie-a também em **Banner do artigo**.

### Passo 4: classifique

![Grupo Classificação e SEO com a opção Destaque marcada](img/form-classificacao.jpg)

- **Categoria:** uma por artigo.
- **Tags:** comece a digitar e escolha uma sugestão. Separe várias tags com vírgula. Uma tag que ainda não existe é criada ao salvar. O número entre parênteses é só o identificador interno. Use de 2 a 4 tags.
- **Destaque:** veja a [seção 8](#8-como-colocar-um-artigo-em-destaque).
- **SEO:** opcional, veja a [seção 12](#12-seo-e-compartilhamento).

### Passo 5: revise e salve

![Opção Publicado e botões Salvar e Pré-visualizar](img/form-salvar.jpg)

- **Pré-visualizar** mostra como o artigo vai ficar antes de salvar.
- **Publicado** vem marcado. Desmarque para guardar como rascunho.
- Clique em **Salvar**.

### Editar, despublicar, apagar ou desfazer

| Ação | Como fazer |
|------|------------|
| Editar | No painel ou na página do artigo, clique em **Editar**. |
| Tirar do ar | Edite, desmarque **Publicado** e salve. |
| Apagar de vez | Use **Apagar**. A exclusão é definitiva. Na dúvida, despublique. |
| Desfazer uma edição | Abra a aba **Revisões** e reverta para a versão desejada. |

---

## 5. Dimensões das imagens

Todos os campos aceitam **JPG, JPEG, PNG e WebP**, com até **2 MB** por arquivo.

| Onde usar | Tamanho recomendado para envio | Proporção | Peso sugerido |
|-----------|-------------------------------|-----------|---------------|
| Imagem de capa | **1200 × 750 px** | 16:10 | até 300 KB |
| Banner do artigo | **1920 × 560 px** | cerca de 3,4:1 | até 400 KB |
| Imagem dentro do texto | **1200 a 1560 px de largura**, altura livre | livre | até 300 KB |
| Banner da listagem (desktop) | **1280 × 720 px** | 16:9 | até 200 KB |
| Banner da listagem (celular) | **828 × 460 px** | cerca de 1,8:1 | até 100 KB |

Os campos de capa e banner não bloqueiam imagens menores, mas o site as amplia e elas podem ficar borradas. Para ter mais folga, envie no mesmo formato em tamanho maior, como 1600 × 1000 px para a capa.

### O que o site gera a partir de cada imagem

| Imagem enviada | Estilo de imagem | Saída | Formato |
|----------------|------------------|-------|---------|
| Capa | `blog_card` | 800 × 500 | WebP |
| Capa | `blog_og` (compartilhamento) | 1200 × 630 | JPG |
| Banner do artigo | `blog_post_banner_desktop` (telas a partir de 768 px) | 1920 × 560 | WebP |
| Banner do artigo | `blog_post_banner_mobile` (telas menores que 768 px) | 828 × 480 | WebP |
| Banner da listagem, desktop | `blog_listing_banner_desktop` e `_md` | 1280 × 720 e 768 × 432 | WebP |
| Banner da listagem, celular | `banner_internas_mobile` e `_sm` | 828 × 460 e 480 × 267 | WebP ou AVIF |
| Imagem dentro do texto | Nenhum. O arquivo é usado como enviado e reduzido se passar de 1600 px | até 1600 × 1600 | Original |

### Como preparar cada imagem

**Capa.** A mesma imagem serve para o card (16:10) e para o compartilhamento, que corta 60 px em cima e 60 px embaixo de uma capa 1200 × 750 com o foco no centro. No card de destaque também há um pequeno corte. Deixe rostos e elementos importantes no miolo, com cerca de 10% de margem nas bordas.

**Banner do artigo.** Uma única imagem gera as versões de computador e de celular.

- O site aplica uma camada escura e escreve o título por cima. Trate a imagem como fundo.
- Não coloque texto, logotipo ou informação importante na imagem.
- Em uma imagem 1920 × 560, o recorte de celular aproveita só cerca de metade da largura, e a tela pode cortar ainda mais. Mantenha o assunto principal perto do centro ou marque o ponto focal.
- Em telas de notebook, as laterais também são cortadas.

**Dentro do texto.** A coluna de leitura tem 780 px de largura. Uma imagem de 1560 px fica nítida em telas de alta resolução. Como essas imagens não passam por estilo de imagem, comprima antes de enviar.

**Formato do arquivo.** Use JPG ou WebP para fotos e PNG para gráficos com transparência. Dê nomes simples aos arquivos, como `entrevista-de-estagio.jpg`.

---

## 6. Estilos de imagem e recorte por ponto focal

### Como funciona

Um **estilo de imagem** (image style) é uma receita automática. O arquivo original fica guardado e o site cria cópias no tamanho certo para cada lugar.

Os estilos do Blog usam o efeito **Focal Point Escalar e Cortar**, que funciona com os módulos Crop e Focal Point:

1. A imagem é redimensionada até preencher todo o quadro, sem distorcer.
2. O que sobra é cortado.
3. O corte tenta manter o **ponto focal** o mais perto possível do centro.

O recorte é guiado por esse ponto. Não existe uma moldura para arrastar e escolher livremente a área ou o zoom. Se precisar de um enquadramento exato, recorte a imagem antes de enviar, já no tamanho recomendado.

![Comparação entre o recorte central e o recorte guiado pelo ponto focal](img/diagrama-recorte.jpg)

### Passo a passo para definir o ponto focal

1. Envie a imagem no formulário.
2. Clique na miniatura sobre o ponto mais importante, como um rosto. A cruz branca vai para esse lugar. Por padrão ela fica no centro.
3. Clique em **Pré-visualizar**, logo abaixo da miniatura.
4. Role a faixa de miniaturas para o lado até os estilos que começam com **Blog**. Essa janela mostra todos os estilos do site que usam ponto focal.
5. Se o resultado não agradar, feche a janela, mude o ponto e confira de novo.
6. Clique em **Salvar** no fim do formulário.

![Cruz do ponto focal posicionada sobre a miniatura da capa](img/ponto-focal.jpg)

![Janela de pré-visualização dos recortes](img/focal-preview.jpg)

| Imagem | Estilos para conferir na pré-visualização |
|--------|-------------------------------------------|
| Capa | Blog card (800x500) e Blog compartilhamento (1200x630) |
| Banner do artigo | Blog banner desktop (1920x560) e Blog banner mobile (828x480) |
| Banner da listagem, desktop | Blog banner listagem desktop (1280x720) |
| Banner da listagem, celular | Banner Internas Mobile |

### Boas práticas

- **Envie na proporção recomendada.** Quando a proporção é igual à do estilo, não há o que cortar e o ponto focal não muda o resultado. Por isso, em uma capa 1200 × 750 o ponto só influencia o recorte de compartilhamento.
- **Marque o rosto principal.** Em fotos de grupo, marque o meio do grupo.
- **Evite texto dentro da imagem**, porque ele pode ser cortado em algum formato.
- **Prefira fotos horizontais.** Fotos verticais perdem grande parte da área.
- **Confira no celular** depois de salvar, principalmente o banner do artigo.
- Se o mesmo arquivo for reaproveitado em outro conteúdo, o ponto focal acompanha o arquivo.

### Para administradores

Os estilos ficam em **Configurações → Mídia → Estilos de imagens** (`/admin/config/media/image-styles`).

![Configuração do estilo Blog card](img/image-style.jpg)

Mantenha esses estilos como estão. O tema e as metatags contam com esses nomes e dimensões. Para mudar um tamanho, combine com a equipe técnica. Se uma imagem continuar desatualizada depois de uma troca, o administrador pode usar a ação **Limpar** do estilo nessa mesma tela.

---

## 7. Como funciona a ordenação

A regra geral é **do mais recente para o mais antigo**, pela data e hora do campo **Escrito em**. Se dois artigos tiverem exatamente o mesmo horário, o cadastrado por último vem primeiro. Editar um artigo não muda a posição dele.

| Lugar | Ordem | Quantidade |
|-------|-------|------------|
| `/blog` | Destaque no topo da 1ª página e os demais por data | 6 cards por página, mais o destaque |
| Página de categoria ou tag | Só por data. O destaque aparece como card comum | 6 por página |
| Vitrine da home | Um destaque primeiro e os demais por data | Até 3 |
| Artigos relacionados | Mesma categoria primeiro e, se faltar, artigos com alguma tag em comum | Até 3 |
| Lista do painel | Por data, incluindo rascunhos | 20 por página |
| Atalhos de categoria | Ordem definida na taxonomia | Só categorias com artigo publicado |

![Paginação da listagem](img/paginacao.jpg)

Nos relacionados, cada grupo segue a ordem por data. No exemplo abaixo, os dois primeiros são da mesma categoria e o terceiro completa a lista por ter tags em comum.

![Artigos relacionados no fim de um artigo](img/artigo-relacionados.jpg)

### Como mudar a posição de um artigo

Não há ordenação por arrastar. Para subir ou descer um artigo, altere a data:

1. Edite o artigo.
2. Na lateral, abra **Informações de autoria**.
3. Altere a data ou a hora em **Escrito em**.
4. Clique em **Salvar**.

![Campo Escrito em, dentro de Informações de autoria](img/form-data.jpg)

Essa também é a data exibida aos leitores. Uma data futura **não agenda** a publicação: se estiver marcado como publicado, o artigo aparece na hora.

---

## 8. Como colocar um artigo em destaque

1. Edite o artigo ou crie um novo.
2. Em **Classificação e SEO**, marque **Destaque**.
3. Confirme que **Publicado** está marcado.
4. Clique em **Salvar**.

![Card de destaque no topo da listagem](img/destaque-card.jpg)

### Regras do destaque

- **Só um artigo aparece em destaque por vez.** Se vários estiverem marcados, vence o publicado mais recente.
- Os outros artigos marcados ficam na grade, na posição normal por data, e funcionam como reserva. Se o destaque atual for despublicado ou desmarcado, o próximo assume.
- O card grande aparece só na primeira página de `/blog`, e o artigo não se repete na grade.
- Sem nenhum destaque, a listagem começa direto pela grade.
- Na Vitrine da home, o destaque mais recente de uma categoria permitida ocupa o primeiro card.

**Para destacar um artigo mais antigo:** desmarque **Destaque** em todos os artigos mais recentes que ele. A lista do painel não mostra quais artigos estão marcados, então a forma mais segura é manter apenas um destaque ativo.

---

## 9. Categorias e tags

| | Categoria | Tag |
|-|-----------|-----|
| Uso | Assunto principal | Assuntos específicos |
| Quantidade por artigo | 1, obrigatória | Várias, opcionais |
| Onde aparece | Atalhos da listagem e cards | Fim do artigo |
| Endereço | `/blog/categoria/nome` | `/blog/tag/nome` |
| Criação | Antes de usar no artigo | No próprio artigo |

![Tags no fim de um artigo](img/artigo-tags.jpg)

![Página da tag Estágio](img/pagina-tag.jpg)

### Gerenciar categorias

- **Administrador:** abra **Estrutura → Taxonomia → Categorias do Blog** (`/admin/structure/taxonomy/manage/categoria_blog/overview`). Use **+ Novo termo** para criar e arraste os itens para mudar a ordem dos atalhos. Depois clique em **Salvar**.
- **Moderador:** crie em `/admin/structure/taxonomy/manage/categoria_blog/add`. Para editar, abra a página da categoria e use a aba **Editar**.

![Lista de categorias do Blog na administração](img/categorias.jpg)

Mantenha todas as categorias no mesmo nível. Uma categoria colocada dentro de outra não aparece nos atalhos. Antes de apagar uma categoria, mova os artigos dela para outra.

### Gerenciar tags

O administrador gerencia as tags em `/admin/structure/taxonomy/manage/tags/overview`. Reaproveite as tags existentes e evite variações como "Entrevista" e "Entrevistas".

---

## 10. Vitrine do Blog na home

A Vitrine fica no fim da página inicial, antes do rodapé, e mostra até 3 artigos.

![Vitrine do Blog na página inicial](img/vitrine-home.jpg)

> A Vitrine é visível apenas para administradores e moderadores, **mesmo depois que o Blog for liberado**. Abri-la ao público exige uma alteração da equipe técnica.

### Seleção dos artigos

1. O site ignora rascunhos e artigos das categorias marcadas como fora da Vitrine. Por padrão, **Para Empresas** fica de fora.
2. O primeiro card é o destaque mais recente entre os artigos restantes.
3. Os demais cards são os artigos mais recentes.

Por isso o primeiro card da Vitrine pode ser diferente do destaque de `/blog`. Sem artigos disponíveis, a seção some.

### Editar a Vitrine

1. No painel de artigos, clique em **Vitrine da home**.
2. Edite **Título** (até 80 caracteres), **Texto de apoio** (opcional, até 200) e **Texto do link para o Blog** (até 60).
3. Se for administrador, marque as **Categorias fora da Vitrine**.
4. Clique em **Salvar**.

![Formulário da Vitrine da home](img/vitrine-form.jpg)

---

## 11. Banner da listagem do Blog

Esse é o banner claro exibido em `/blog` e nas páginas de categoria e tag.

1. Abra `/admin/content` e busque por **Banner - Blog**.
2. Clique em **Editar**.
3. Altere os campos e clique em **Salvar**.

![Formulário do banner da listagem](img/banner-form.jpg)

| Campo | O que faz no Blog |
|-------|-------------------|
| Título (primeiro campo) | Nome interno, não aparece no banner |
| Local de exibição | Mantenha **Blog** |
| Tag | Texto pequeno acima do título |
| Título (segundo campo) | Parte azul do título |
| Destaque do título | Parte verde do título |
| Texto de apoio | Parágrafo abaixo do título |
| Botão primário e secundário | Botões opcionais |
| Imagem Desktop | Foto para telas a partir de 768 px. O texto alternativo dela vale para as duas versões |
| Imagem Mobile | Foto para celular. Em branco, usa a de desktop |

O texto de ajuda desse formulário é compartilhado com outros banners e não cita o Blog. Siga os tamanhos deste guia: **1280 × 720** no desktop e **828 × 460** no celular.

- No desktop, o lado esquerdo da foto se dissolve no fundo. Posicione os rostos do centro para a direita, um pouco acima do meio.
- No celular, o topo da foto se dissolve. Mantenha os rostos na faixa central.
- Não aplique texto nem efeito de dissolução no arquivo.
- Apenas um banner é exibido. Se ele for despublicado, `/blog` mostra só o título "Blog Eu Sou Estágio".

O banner padrão dos artigos sem imagem própria não tem tela de edição. Para trocá-lo, fale com a equipe técnica.

---

## 12. SEO e compartilhamento

O SEO é preenchido automaticamente:

| Item | Valor padrão |
|------|--------------|
| Título no Google | "Título do artigo &#124; Blog Eu Sou Estágio" |
| Descrição | Resumo |
| Imagem de compartilhamento | Capa em 1200 × 630 |
| Endereço | `/blog/titulo-do-artigo` |

Para personalizar, abra **SEO → Basic tags** no formulário e altere **Título da página** ou **Descrição**. Esses valores também são usados no compartilhamento. Os demais campos podem ficar como estão.

![Campos de título e descrição de SEO](img/form-seo.jpg)

**Cuidado ao mudar o título de um artigo já divulgado.** Com a geração automática ligada, o endereço muda junto e o link antigo deixa de funcionar. Para manter o endereço, abra **Apelido de URL** na lateral (disponível para administradores), desmarque **Gerar apelidos automaticamente** e confira o caminho antes de salvar.

Enquanto o Blog estiver restrito, links compartilhados não abrem para o público e não geram prévia no WhatsApp ou no LinkedIn.

---

## 13. Como liberar o Blog ao público

1. Revise os 15 artigos de exemplo. Despublique ou apague os que não devem ir ao ar.
2. Confira o destaque, as categorias, o banner e alguns artigos no celular.
3. Como administrador, abra **Configurações → Sistema → Blog** (`/admin/config/system/custom-blog`).
4. Desmarque **Restringir o Blog à equipe editorial**.
5. Clique em **Salvar configurações**. A liberação é imediata.

![Tela para restringir ou liberar o Blog](img/liberar-blog.jpg)

6. Em uma janela anônima, confira o link no menu e no rodapé, `/blog`, um artigo e uma tag.
7. Teste a prévia de um artigo no [Post Inspector do LinkedIn](https://www.linkedin.com/post-inspector/) e no [Sharing Debugger da Meta](https://developers.facebook.com/tools/debug/).
8. Avise a equipe técnica para atualizar as seções 2.2 e 10 do `PRD.md`.

Para voltar a restringir, marque a mesma opção e salve.

---

## 14. Dúvidas comuns

| Situação | O que verificar |
|----------|-----------------|
| Não vejo o link Blog | Entre com uma conta de administrador ou moderador. |
| O artigo não aparece em `/blog` | Confira se **Publicado** está marcado e procure nas páginas seguintes. |
| Marquei Destaque e outro artigo continua no topo | Existe um destaque mais recente. Desmarque-o. |
| O artigo não aparece na Vitrine | Veja se a categoria está fora da Vitrine ou se há artigos mais recentes. |
| A categoria não aparece nos atalhos | Ela precisa estar publicada, no primeiro nível e ter ao menos um artigo publicado. |
| Mudei o ponto focal e nada mudou | A imagem já tem a proporção do estilo, ou o artigo não foi salvo. |
| A imagem ficou borrada | Envie um arquivo no tamanho recomendado ou maior. |
| O upload falhou | Use JPG, PNG ou WebP com até 2 MB. |
| O vídeo aparece como link | Deixe o endereço sozinho no parágrafo e confira se é do YouTube ou do Vimeo. |
| A imagem colada no texto sumiu | Envie o arquivo pelo botão de imagem do editor. |

---

## 15. Endereços úteis

| Página | Endereço |
|--------|----------|
| Listagem do Blog | `/blog` |
| Painel de artigos | `/painel/moderador/blog/lista` |
| Novo artigo | `/node/add/blog` |
| Vitrine da home | `/painel/moderador/blog/vitrine` |
| Categorias | `/admin/structure/taxonomy/manage/categoria_blog/overview` |
| Nova categoria | `/admin/structure/taxonomy/manage/categoria_blog/add` |
| Tags | `/admin/structure/taxonomy/manage/tags/overview` |
| Liberar ou restringir o Blog | `/admin/config/system/custom-blog` |
| Estilos de imagem | `/admin/config/media/image-styles` |
