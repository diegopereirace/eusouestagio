# Contrato: acesso e edição

## Matriz

Vale com o Blog restrito e liberado.

| Perfil | Vê a Vitrine | Edita textos | Edita categorias excluídas |
|--------|--------------|--------------|----------------------------|
| anônimo, `candidato`, `empresa`, `content_editor`, outros | Não | Não | Não |
| `moderador` (sozinho ou com outro papel) | Sim | Sim | Não |
| `administrator` | Sim | Sim | Sim |

Acesso a `/blog`, artigos, termos, menu e rodapé segue o [contrato da 085](../../085-blog-acesso-restrito/contracts/acesso-e-rotas.md).

## Garantias

- Para o Público, o HTML da home não contém `blog-home`, `blog-card` nem a biblioteca `default/blog_home`.
- A Vitrine só é renderizada na página inicial.
- Nenhum controle abre a Vitrine ao Público.

## Rota `custom_blog.home_settings`

| Item | Valor |
|------|-------|
| Caminho | `/painel/moderador/blog/vitrine` |
| Acesso | `_role: 'moderador+administrator'`; demais perfis recebem 403 |
| Título | Vitrine do Blog na home |
| Subtítulo | Textos da seção exibida no fim da página inicial. |

## Formulário

| Campo | Elemento | Quem |
|-------|----------|------|
| Título | `textfield` obrigatório | equipe |
| Texto de apoio | `textarea` | equipe |
| Texto do link para o Blog | `textfield` obrigatório | equipe |
| Categorias fora da Vitrine | `checkboxes` com todas as categorias de `categoria_blog` | `administrator` |

- Limites em [data-model.md](../data-model.md) §1. Valor só com espaços é inválido nos campos obrigatórios.
- Para o `moderador`, o campo de categorias não é montado e o envio nunca grava `excluded_categories`.
- Após salvar: mensagem de confirmação e permanência no formulário, com links para a home e para a lista de artigos.
- Proteção CSRF padrão da Form API.

## Pontos de entrada

- `/painel/moderador/blog/lista`: botão "Vitrine da home" junto de "Novo artigo", visível mesmo sem artigos.
- `/admin/config/system/custom-blog`: link para o formulário e aviso de que a Vitrine continua restrita à equipe.
