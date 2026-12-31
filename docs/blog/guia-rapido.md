# Guia rápido do Blog

Eu Sou Estágio · Como publicar e organizar artigos

> **Por enquanto, só moderadores e administradores veem o Blog.** O Blog já vem com 15 artigos de exemplo. Revise, aproveite ou tire do ar esses artigos antes da liberação ao público, que é feita por um administrador.

## 1. Publicar um artigo

Acesse `/painel/moderador/blog/lista` ou clique em **Blog** no menu lateral do painel. Depois clique em **Novo artigo**.

![Lista de artigos no painel](img/painel-lista.jpg)

| Campo | Como preencher |
|-------|----------------|
| **Título** * | Nome do artigo. Ele também forma o endereço da página. |
| Subtítulo | Frase curta abaixo do título. |
| **Resumo** * | Aparece no card e no Google. Use de 120 a 160 caracteres (máximo 255). |
| **Conteúdo** * | Texto do artigo. Use **Título 2** para dividir as seções. |
| Autor de exibição | Em branco, aparece "Equipe Eu Sou Estágio". |
| **Imagem de capa** * | Aparece nos cards e no compartilhamento. Preencha o **Texto alternativo** descrevendo a imagem. |
| Banner do artigo | Opcional. Em branco, o site usa o banner padrão. Melhor tamanho: **1920 × 560 px**. |
| **Categoria** * | Uma por artigo. |
| Tags | Escolha as sugestões e separe por vírgula. Tags novas são criadas ao salvar. |
| Destaque | Veja a seção 3. |
| SEO | É automático. Só altere se quiser outro título ou descrição no Google. |

\* Campo obrigatório.

- **Vídeo:** cole o link do YouTube ou do Vimeo sozinho em um parágrafo. Ele aparece para quem aceitar os cookies do site.
- **Imagem no texto:** use o botão de imagem do editor.
- **Salvar:** deixe **Publicado** marcado e clique em **Salvar**. Para guardar como rascunho, desmarque **Publicado**.
- **Editar ou tirar do ar:** clique em **Editar** na lista. Para tirar do ar, desmarque **Publicado** e salve. **Apagar** é definitivo.

## 2. Imagens e recorte

Use JPG, PNG ou WebP com até 2 MB.

| Imagem | Tamanho recomendado | Dica |
|--------|---------------------|------|
| Capa | **1200 × 750 px** | Deixe o assunto principal no centro, longe das bordas. |
| Banner do artigo | **1920 × 560 px** | O site escurece a imagem e escreve o título por cima. Não use imagem com texto. |
| Dentro do texto | **1200 px de largura** | Altura livre. Prefira arquivos de até 300 KB. |

Imagens menores podem ficar borradas. A capa não aparece dentro do artigo. Para usar a mesma foto no topo, envie-a também no banner.

### Ajustar o recorte

O site redimensiona e recorta a capa e o banner automaticamente. Você indica o que deve ser preservado:

1. Envie a imagem.
2. Clique na miniatura sobre o ponto mais importante, como um rosto. A cruz branca marca esse ponto.
3. Clique em **Pré-visualizar** e role para o lado. Para a capa, confira **Blog card** e **Blog compartilhamento**. Para o banner, confira **Blog banner desktop** e **Blog banner mobile**.
4. Clique em **Salvar**.

![Ponto de foco marcado na miniatura da imagem](img/ponto-focal.jpg)

O recorte segue esse ponto e não permite escolher livremente a área ou o zoom. Se a imagem já estiver no tamanho recomendado, o recorte de mesma proporção não muda. Para um enquadramento exato, recorte a imagem antes de enviar.

## 3. Ordem e destaque

**Ordem:** os artigos aparecem do mais recente para o mais antigo, 6 por página. Editar um artigo não muda a posição dele.

<div class="duo">

**Mudar a posição:** edite o artigo, abra **Informações de autoria**, altere a data em **Escrito em** e salve. Essa é a data que o leitor vê. Uma data futura não agenda a publicação.

![Campo Escrito em](img/form-data.jpg)

</div>

**Colocar em destaque:** edite o artigo, marque **Destaque** em **Classificação e SEO** e salve.

![Opção Destaque marcada no formulário](img/form-classificacao.jpg)

- Só um artigo fica em destaque, no topo da primeira página do Blog.
- Se houver vários marcados, vale o mais recente.
- Para destacar um artigo antigo, desmarque o destaque dos mais recentes. O mais simples é manter só um marcado.
- Nas páginas de categoria e de tag, todos os artigos seguem a ordem por data.

## 4. Vitrine da página inicial

Mostra até 3 artigos no fim da página inicial: primeiro o destaque mais recente e depois os mais novos. Por padrão, artigos de **Para Empresas** ficam de fora.

Para mudar os textos, clique em **Vitrine da home** na lista de artigos e depois em **Salvar**.

![Vitrine do Blog na página inicial](img/vitrine-home.jpg)

A Vitrine aparece apenas para moderadores e administradores, mesmo com o Blog liberado.

## 5. Dúvidas rápidas

| Pergunta | Resposta |
|----------|----------|
| O artigo não aparece. | Confira se **Publicado** está marcado e olhe as páginas seguintes. |
| Como desfazer uma edição? | Abra o artigo, vá em **Revisões** e reverta para a versão anterior. |
| Como criar uma categoria? | Acesse `/admin/structure/taxonomy/manage/categoria_blog/add`. Ela aparece no Blog quando tiver um artigo publicado. |
| Posso mudar o título depois? | Pode, mas o endereço muda e o link antigo para de funcionar. |
| Como saem os artigos relacionados? | O site escolhe até 3 da mesma categoria e completa com artigos que tenham tags em comum. |
| O que depende de um administrador? | Liberar o Blog ao público, reordenar categorias e escolher as categorias fora da Vitrine. |
