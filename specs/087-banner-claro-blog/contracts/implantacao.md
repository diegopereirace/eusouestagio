# Contrato de implantação: troca da foto do banner

`custom_configs_update_11130` executa, nesta ordem:

1. `BlogProvisioner::ensureListingBannerStyles()` — cria os styles ausentes, independentemente da marca.
2. `BlogSeeder::replaceListingBannerImages()` — aplica a troca única autorizada por FR-018.

## `replaceListingBannerImages()`

| Situação | Ação | Marca |
|----------|------|-------|
| Marca presente | Nenhuma | Mantida |
| Nó original ausente | Não recria; informa | Gravada |
| Nó original com `field_local_exibicao` diferente de `blog` | Não altera; avisa | Gravada |
| Nó original no Blog, publicado ou não, com qualquer imagem ou sem imagem | Substitui as duas imagens e os dois `alt` | Gravada após salvar |
| Asset ausente ou falha de gravação | Exceção antes de salvar o nó | Ausente |

- A autorização de `$replace = TRUE` fica documentada no hook e vale só para as duas URIs novas.
- Os dois arquivos são materializados antes de alterar o nó.
- Outros nós `banners` não são tocados.
- Salvar o nó invalida o cache da View; a esteira termina com `drush cr`.

## `seedListingBanner()`

Cria o nó ausente com os textos atuais e as imagens novas e grava a marca. Se o nó já existe, continua sem fazer nada e sem gravar a marca.

## Edição

Mesmo formulário e mesmas permissões. O aviso não bloqueante de proporção para `blog` usa os valores do [modelo](../data-model.md).

## `verify_087_banner_blog.php` (somente leitura)

Falha se faltar um style novo, se o formato não for WebP, se faltar asset, se a marca estiver ausente ou se `BannerImageGuide` divergir para `blog` ou `internas`.

Apenas informa quando o nó original não existe ou usa outra imagem, pois isso é legítimo depois da implantação.
