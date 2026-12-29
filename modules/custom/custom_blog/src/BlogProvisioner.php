<?php

declare(strict_types=1);

namespace Drupal\custom_blog;

use Drupal\Core\Block\BlockManagerInterface;
use Drupal\Core\Entity\EntityDisplayRepositoryInterface;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Routing\RouteBuilderInterface;
use Drupal\menu_link_content\MenuLinkContentInterface;

/**
 * Cria a estrutura do Blog. Só cria o que falta; nunca sobrescreve.
 */
final class BlogProvisioner {

  private const BANNER_HELP = 'Opcional. Se você cadastrar uma imagem aqui, ela será exibida como banner no topo deste artigo (com recorte automático pelo ponto focal). Se deixar em branco, o site exibirá automaticamente o banner padrão do Blog.';

  /**
   * Peso inicial antigo do link no menu principal (depois de Contato).
   */
  private const LEGACY_MAIN_WEIGHT = -44;

  /**
   * Páginas em que o banner da listagem aparece.
   */
  public const BANNER_PAGES = "/blog\n/blog/categoria/*\n/blog/tag/*";

  private array $created = [];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly EntityDisplayRepositoryInterface $displayRepository,
    private readonly EntityFieldManagerInterface $fieldManager,
    private readonly RouteBuilderInterface $routerBuilder,
    private readonly BlogHomeSettings $homeSettings,
    private readonly BlockManagerInterface $blockManager,
  ) {}

  /**
   * UUID estável para a mesma chave em todos os ambientes.
   */
  public static function uuid(string $key): string {
    $h = md5('custom_blog:' . $key);
    return sprintf('%s-%s-4%s-a%s-%s', substr($h, 0, 8), substr($h, 8, 4), substr($h, 13, 3), substr($h, 17, 3), substr($h, 20, 12));
  }

  public function ensure(): string {
    $this->created = [];
    $this->assertNoConflicts();
    $this->ensureFormat();
    $this->ensureTypes();
    $this->ensureImageStyles();
    $this->ensureFields();
    $this->ensureDisplays();
    $this->ensurePermissions();
    $this->ensureSeo();
    $this->ensureView();
    $this->ensureBannerDisplay();
    $this->routerBuilder->rebuild();
    $this->ensureMenuLink('main', 'internal:/blog', NULL);
    $this->ensureMenuLink('moderador', 'internal:/painel/moderador/blog/lista', 40);

    return $this->created
      ? '085: estrutura do Blog criada (' . count($this->created) . ' itens).'
      : '085: estrutura do Blog já existe.';
  }

  private function assertNoConflicts(): void {
    if ($this->entityTypeManager->getStorage('path_alias')->loadByProperties(['alias' => '/blog'])) {
      throw new \RuntimeException('085: já existe um alias /blog. Libere esse endereço antes do deploy.');
    }
    foreach ($this->entityTypeManager->getStorage('field_config')->loadMultiple() as $field) {
      $bundles = $field->getSetting('handler_settings')['target_bundles'] ?? [];
      if ($field->id() !== 'node.blog.field_tags'
        && $field->getFieldStorageDefinition()->getSetting('target_type') === 'taxonomy_term'
        && is_array($bundles) && isset($bundles[BlogAccessPolicy::TAG_VID])) {
        throw new \RuntimeException("085: o vocabulário tags já é usado por {$field->id()}.");
      }
    }
  }

  private function create(string $type, string $id, array $values): void {
    $storage = $this->entityTypeManager->getStorage($type);
    if ($storage->load($id)) {
      return;
    }
    $key = $this->entityTypeManager->getDefinition($type)->getKey('id');
    $storage->create([$key => $id, 'uuid' => self::uuid("$type:$id"), 'langcode' => 'pt-br'] + $values)->save();
    $this->created[] = "$type:$id";
  }

  private function ensureFormat(): void {
    $allowed = '<br> <p> <h2> <h3> <h4> <strong> <em> <a href> <ul> <ol start reversed> <li> <blockquote> <img src alt height width data-entity-uuid data-entity-type data-caption data-align> <table> <thead> <tbody> <tr> <td rowspan colspan> <th rowspan colspan> <caption>';
    $filters = [];
    foreach ([
      'filter_html' => ['filter', -10],
      'filter_align' => ['filter', 7],
      'filter_caption' => ['filter', 8],
      'filter_html_image_secure' => ['filter', 9],
      'editor_file_reference' => ['editor', 11],
      'custom_blog_embed' => ['custom_blog', 20],
    ] as $id => [$provider, $weight]) {
      $filters[$id] = ['id' => $id, 'provider' => $provider, 'status' => TRUE, 'weight' => $weight, 'settings' => []];
    }
    $filters['filter_html']['settings'] = ['allowed_html' => $allowed, 'filter_html_help' => TRUE, 'filter_html_nofollow' => FALSE];

    $this->create('filter_format', 'blog_html', ['name' => 'HTML do Blog', 'weight' => 5, 'filters' => $filters]);
    $this->create('editor', 'blog_html', [
      'editor' => 'ckeditor5',
      'settings' => [
        'toolbar' => ['items' => ['heading', '|', 'bold', 'italic', 'link', '|', 'bulletedList', 'numberedList', 'blockQuote', '|', 'drupalInsertImage', 'insertTable', '|', 'sourceEditing']],
        'plugins' => [
          'ckeditor5_heading' => ['enabled_headings' => ['heading2', 'heading3', 'heading4']],
          'ckeditor5_imageResize' => ['allow_resize' => TRUE],
          'ckeditor5_list' => ['properties' => ['reversed' => TRUE, 'startIndex' => TRUE], 'multiBlock' => TRUE],
          'ckeditor5_sourceEditing' => ['allowed_tags' => []],
        ],
      ],
      'image_upload' => ['status' => TRUE, 'scheme' => 'public', 'directory' => 'blog/conteudo', 'max_size' => '2 MB', 'max_dimensions' => ['width' => 1600, 'height' => 1600]],
    ]);
  }

  private function ensureTypes(): void {
    $this->create('taxonomy_vocabulary', BlogAccessPolicy::CATEGORY_VID, ['name' => 'Categorias do Blog', 'description' => 'Categorias principais dos artigos.']);
    $this->create('taxonomy_vocabulary', BlogAccessPolicy::TAG_VID, ['name' => 'Tags', 'description' => '']);
    $this->create('node_type', 'blog', [
      'name' => 'Blog',
      'description' => 'Artigo do Blog.',
      'new_revision' => TRUE,
      'preview_mode' => 1,
      'display_submitted' => FALSE,
      'third_party_settings' => ['menu_ui' => ['available_menus' => [], 'parent' => '']],
    ]);
    $this->create('base_field_override', 'node.blog.promote', [
      'field_name' => 'promote',
      'entity_type' => 'node',
      'bundle' => 'blog',
      'label' => 'Promovido para a página inicial',
      'field_type' => 'boolean',
      'default_value' => [['value' => 0]],
    ]);
  }

  private function ensureImageStyles(): void {
    foreach ([
      'blog_card' => ['Blog card', 800, 500, 'webp'],
      'blog_post_banner_desktop' => ['Blog banner desktop', 1920, 560, 'webp'],
      'blog_post_banner_mobile' => ['Blog banner mobile', 828, 480, 'webp'],
      'blog_og' => ['Blog compartilhamento', 1200, 630, 'jpg'],
    ] as $id => [$label, $w, $h, $ext]) {
      $this->createImageStyle($id, $label, $w, $h, $ext);
    }
  }

  /**
   * Feature 087: cortes 16:9 do banner da listagem no desktop.
   */
  public function ensureListingBannerStyles(): string {
    $this->created = [];
    $this->createImageStyle('blog_listing_banner_desktop', 'Blog banner listagem desktop', 1280, 720, 'webp');
    $this->createImageStyle('blog_listing_banner_desktop_md', 'Blog banner listagem desktop md', 768, 432, 'webp');
    return $this->created
      ? '087: image styles criados (' . implode(', ', $this->created) . ').'
      : '087: image styles do banner já existem.';
  }

  private function createImageStyle(string $id, string $label, int $w, int $h, string $ext): void {
    $crop = self::uuid("$id:crop");
    $convert = self::uuid("$id:convert");
    $this->create('image_style', $id, [
      'label' => "$label ({$w}x$h)",
      'effects' => [
        $crop => ['uuid' => $crop, 'id' => 'focal_point_scale_and_crop', 'weight' => 0, 'data' => ['width' => $w, 'height' => $h, 'crop_type' => 'focal_point']],
        $convert => ['uuid' => $convert, 'id' => 'image_convert', 'weight' => 1, 'data' => ['extension' => $ext]],
      ],
    ]);
  }

  private function ensureFields(): void {
    foreach ([
      'field_blog_categoria' => ['entity_reference', 1, ['target_type' => 'taxonomy_term']],
      'field_tags' => ['entity_reference', -1, ['target_type' => 'taxonomy_term']],
      'field_blog_destaque' => ['boolean', 1, []],
      'field_metatag' => ['metatag', 1, []],
    ] as $name => [$type, $cardinality, $settings]) {
      $this->create('field_storage_config', "node.$name", [
        'field_name' => $name, 'entity_type' => 'node', 'type' => $type,
        'cardinality' => $cardinality, 'settings' => $settings,
      ]);
    }

    $image = ['file_extensions' => 'png jpg jpeg webp', 'max_filesize' => '2 MB', 'alt_field' => TRUE, 'title_field' => FALSE];
    $terms = fn (string $vid, bool $auto) => [
      'handler' => 'default:taxonomy_term',
      'handler_settings' => ['target_bundles' => [$vid => $vid], 'sort' => ['field' => $auto ? 'name' : '_none', 'direction' => 'asc'], 'auto_create' => $auto],
    ];

    $fields = [
      'field_text_simple_2' => ['Subtítulo', FALSE, 'Opcional. Frase curta exibida abaixo do título.'],
      'field_text_simple' => ['Resumo', TRUE, 'Até 255 caracteres. Aparece nos cards e nos resultados de busca.'],
      'field_text_long_formatted' => ['Conteúdo', TRUE, 'Para incorporar um vídeo do YouTube ou do Vimeo, cole o link sozinho em um parágrafo.', ['allowed_formats' => ['blog_html']]],
      'field_titulo' => ['Autor de exibição', FALSE, 'Opcional. Em branco, aparece "Equipe Eu Sou Estágio".'],
      'field_imagem' => ['Imagem de capa', TRUE, 'Usada nos cards e no compartilhamento. Recomendado: 1200 × 750 px. Clique na imagem para definir o ponto focal.', $image + ['file_directory' => 'blog/capas', 'alt_field_required' => TRUE]],
      'field_imagem_desktop' => ['Banner do artigo', FALSE, self::BANNER_HELP, $image + ['file_directory' => 'blog/banners', 'alt_field_required' => FALSE]],
      'field_blog_categoria' => ['Categoria', TRUE, '', $terms(BlogAccessPolicy::CATEGORY_VID, FALSE)],
      'field_tags' => ['Tags', FALSE, 'Separe as tags por vírgula. Tags novas são criadas ao salvar.', $terms(BlogAccessPolicy::TAG_VID, TRUE)],
      'field_blog_destaque' => ['Destaque', FALSE, 'O artigo em destaque mais recente aparece no topo do Blog.', ['on_label' => 'Sim', 'off_label' => 'Não'], [['value' => 0]]],
      'field_metatag' => ['SEO', FALSE, '', ['group' => ['basic' => 'basic', 'open_graph' => 'open_graph']]],
    ];
    foreach ($fields as $name => $def) {
      $this->create('field_config', "node.blog.$name", [
        'field_name' => $name, 'entity_type' => 'node', 'bundle' => 'blog',
        'label' => $def[0], 'required' => $def[1], 'description' => $def[2],
        'settings' => $def[3] ?? [], 'default_value' => $def[4] ?? [],
      ]);
    }
    $this->fieldManager->clearCachedFieldDefinitions();
  }

  private function ensureDisplays(): void {
    $forms = $this->entityTypeManager->getStorage('entity_form_display');
    if (!$forms->load('node.blog.default')) {
      $form = $this->displayRepository->getFormDisplay('node', 'blog');
      $form->set('uuid', self::uuid('form'));
      $focal = ['type' => 'image_focal_point', 'settings' => ['preview_image_style' => 'medium', 'preview_link' => TRUE, 'offsets' => '50,50']];
      $groups = [
        'group_conteudo' => ['Conteúdo principal', [
          'title' => ['type' => 'string_textfield'],
          'field_text_simple_2' => ['type' => 'string_textfield'],
          'field_text_simple' => ['type' => 'string_textfield'],
          'field_text_long_formatted' => ['type' => 'text_textarea', 'settings' => ['rows' => 15]],
          'field_titulo' => ['type' => 'string_textfield'],
        ]],
        'group_midia' => ['Mídia e banner', ['field_imagem' => $focal, 'field_imagem_desktop' => $focal]],
        'group_classificacao' => ['Classificação e SEO', [
          'field_blog_categoria' => ['type' => 'options_select'],
          'field_tags' => ['type' => 'entity_reference_autocomplete_tags'],
          'field_blog_destaque' => ['type' => 'boolean_checkbox', 'settings' => ['display_label' => TRUE]],
          'field_metatag' => ['type' => 'metatag_firehose', 'settings' => ['sidebar' => FALSE]],
        ]],
      ];
      $weight = 0;
      foreach ($groups as $group => [$label, $components]) {
        $form->setThirdPartySetting('field_group', $group, [
          'children' => array_keys($components),
          'label' => $label,
          'region' => 'content',
          'parent_name' => '',
          'weight' => $weight++,
          'format_type' => 'details',
          'format_settings' => ['classes' => '', 'show_empty_fields' => FALSE, 'id' => '', 'label_as_html' => FALSE, 'open' => TRUE, 'description' => '', 'required_fields' => TRUE],
        ]);
        foreach ($components as $name => $component) {
          $form->setComponent($name, $component + ['weight' => $weight++, 'region' => 'content']);
        }
      }
      $form->removeComponent('promote')->removeComponent('sticky')->save();
      $this->created[] = 'form';
    }

    $views = $this->entityTypeManager->getStorage('entity_view_display');
    foreach (['default', 'full', 'teaser'] as $mode) {
      if ($views->load("node.blog.$mode")) {
        continue;
      }
      // Os templates leem os dados preparados por BlogPostPresenter.
      $display = $this->displayRepository->getViewDisplay('node', 'blog', $mode);
      $display->set('uuid', self::uuid("view:$mode"));
      foreach (array_keys($display->getComponents()) as $name) {
        $display->removeComponent($name);
      }
      $display->save();
      $this->created[] = "view:$mode";
    }
  }

  private function ensurePermissions(): void {
    $role = $this->entityTypeManager->getStorage('user_role')->load('moderador');
    if (!$role) {
      return;
    }
    $permissions = ['create blog content', 'administer node published status', 'use text format blog_html'];
    foreach (['edit', 'delete'] as $op) {
      $permissions[] = "$op any blog content";
      $permissions[] = "$op own blog content";
    }
    foreach (['view', 'revert', 'delete'] as $op) {
      $permissions[] = "$op blog revisions";
    }
    foreach (BlogAccessPolicy::VOCABULARIES as $vid) {
      foreach (['create', 'edit', 'delete'] as $op) {
        $permissions[] = "$op terms in $vid";
      }
    }
    $missing = array_filter($permissions, fn ($p) => !$role->hasPermission($p));
    if ($missing) {
      array_walk($missing, fn ($p) => $role->grantPermission($p));
      $role->save();
      $this->created[] = 'permissions';
    }
  }

  private function ensureSeo(): void {
    foreach ([
      'blog' => ['Artigos do Blog', 'node', 'blog', '/blog/[node:title]'],
      'blog_categoria' => ['Categorias do Blog', 'taxonomy_term', BlogAccessPolicy::CATEGORY_VID, '/blog/categoria/[term:name]'],
      'blog_tag' => ['Tags do Blog', 'taxonomy_term', BlogAccessPolicy::TAG_VID, '/blog/tag/[term:name]'],
    ] as $id => [$label, $entity, $bundle, $pattern]) {
      $uuid = self::uuid("pathauto:$id:criteria");
      $this->create('pathauto_pattern', $id, [
        'label' => $label,
        'type' => "canonical_entities:$entity",
        'pattern' => $pattern,
        'weight' => -5,
        'selection_criteria' => [$uuid => [
          'id' => "entity_bundle:$entity", 'negate' => FALSE, 'uuid' => $uuid,
          'context_mapping' => [$entity => $entity], 'bundles' => [$bundle => $bundle],
        ]],
      ]);
    }

    $title = '[node:title] | Blog Eu Sou Estágio';
    $this->create('metatag_defaults', 'node__blog', ['label' => 'Conteúdo: Blog', 'tags' => [
      'title' => $title,
      'description' => '[node:field_text_simple]',
      'canonical_url' => '[node:url]',
      'og_title' => $title,
      'og_description' => '[node:field_text_simple]',
      'og_type' => 'article',
      'og_url' => '[node:url]',
      'og_image' => '[node:field_imagem:blog_og:url]',
      'og_image_alt' => '[node:field_imagem:alt]',
      'og_image_width' => '1200',
      'og_image_height' => '630',
      'article_published_time' => '[node:created:html_datetime]',
      'article_modified_time' => '[node:changed:html_datetime]',
      'article_section' => '[node:field_blog_categoria]',
    ]]);
    foreach (BlogAccessPolicy::VOCABULARIES as $vid) {
      $title = 'Artigos sobre [term:name] | Blog Eu Sou Estágio';
      $description = 'Leia artigos sobre [term:name] no Blog Eu Sou Estágio, com dicas de estágio, carreira e mercado de trabalho.';
      $this->create('metatag_defaults', "taxonomy_term__$vid", ['label' => "Termo: $vid", 'tags' => [
        'title' => $title, 'description' => $description, 'canonical_url' => '[term:url]',
        'og_title' => $title, 'og_description' => $description, 'og_url' => '[term:url]',
      ]]);
    }
  }

  private function handler(string $table, string $field, string $plugin, array $extra = [], ?string $entity_field = NULL): array {
    $handler = ['id' => $field, 'table' => $table, 'field' => $field, 'plugin_id' => $plugin, 'relationship' => 'none'];
    if ($entity_field) {
      $handler += ['entity_type' => 'node', 'entity_field' => $entity_field];
    }
    return $extra + $handler;
  }

  private function ensureView(): void {
    if ($this->entityTypeManager->getStorage('view')->load('blog')) {
      return;
    }
    $t = 'node_field_data';
    $type = $this->handler($t, 'type', 'bundle', ['value' => ['blog' => 'blog'], 'group' => 1], 'type');
    $status = $this->handler($t, 'status', 'boolean', ['value' => '1', 'group' => 1, 'expose' => ['operator' => '']], 'status');
    $pager = fn (int $n) => ['type' => 'full', 'options' => [
      'items_per_page' => $n, 'quantity' => 5,
      'tags' => ['first' => '« Primeira', 'previous' => '‹ Anterior', 'next' => 'Próxima ›', 'last' => 'Última »'],
    ]];
    $title = 'Blog sobre estágio e carreira em Fortaleza | Eu Sou Estágio';
    $description = 'Dicas de estágio, currículo, entrevistas, carreira e mercado de trabalho em Fortaleza e no Ceará no Blog Eu Sou Estágio.';

    $fields = [
      'title' => $this->handler($t, 'title', 'field', ['label' => 'Título', 'type' => 'string', 'settings' => ['link_to_entity' => TRUE]], 'title'),
      'field_blog_categoria' => $this->handler('node__field_blog_categoria', 'field_blog_categoria', 'field', ['label' => 'Categoria', 'type' => 'entity_reference_label', 'settings' => ['link' => FALSE]]),
      'status' => $this->handler($t, 'status', 'field', ['label' => 'Publicado', 'type' => 'boolean', 'settings' => ['format' => 'yes-no']], 'status'),
      'created' => $this->handler($t, 'created', 'field', ['label' => 'Data', 'type' => 'timestamp', 'settings' => ['date_format' => 'custom', 'custom_date_format' => 'd/m/Y']], 'created'),
      'operations' => $this->handler('node', 'operations', 'entity_operations', ['label' => 'Ações']),
    ];
    $expose = fn (string $id, string $label) => ['exposed' => TRUE, 'expose' => ['identifier' => $id, 'label' => $label, 'operator' => '']];

    $this->create('view', 'blog', [
      'label' => 'Blog',
      'module' => 'views',
      'description' => 'Listagens do Blog (feature 085).',
      'base_table' => $t,
      'base_field' => 'nid',
      'display' => [
        'default' => ['id' => 'default', 'display_title' => 'Padrão', 'display_plugin' => 'default', 'position' => 0, 'display_options' => [
          'title' => 'Blog',
          'use_ajax' => FALSE,
          'access' => ['type' => 'custom_blog_access', 'options' => []],
          'cache' => ['type' => 'tag', 'options' => []],
          'pager' => $pager(6),
          'style' => ['type' => 'default'],
          'row' => ['type' => 'entity:node', 'options' => ['view_mode' => 'teaser']],
          'filters' => ['status' => $status, 'type' => $type],
          'sorts' => [
            'created' => $this->handler($t, 'created', 'date', ['order' => 'DESC'], 'created'),
            'nid' => $this->handler($t, 'nid', 'standard', ['order' => 'DESC'], 'nid'),
          ],
          'query' => ['type' => 'views_query', 'options' => []],
        ]],
        'page_1' => ['id' => 'page_1', 'display_title' => 'Listagem', 'display_plugin' => 'page', 'position' => 1, 'display_options' => [
          'path' => 'blog',
          'display_extenders' => ['metatag_display_extender' => ['tokenize' => FALSE, 'metatags' => [
            'title' => $title, 'description' => $description, 'canonical_url' => '[site:url]blog',
            'og_title' => $title, 'og_description' => $description, 'og_type' => 'website', 'og_url' => '[site:url]blog',
          ]]],
        ]],
        'embed_termo' => ['id' => 'embed_termo', 'display_title' => 'Por tag ou categoria', 'display_plugin' => 'embed', 'position' => 2, 'display_options' => [
          'defaults' => ['arguments' => FALSE],
          'arguments' => ['tid' => $this->handler('taxonomy_index', 'tid', 'taxonomy_index_tid', [
            'default_action' => 'not found',
            'exception' => ['value' => ''],
            'specify_validation' => TRUE,
            'validate' => ['type' => 'entity:taxonomy_term', 'fail' => 'not found'],
            'validate_options' => ['bundles' => array_combine(BlogAccessPolicy::VOCABULARIES, BlogAccessPolicy::VOCABULARIES), 'access' => TRUE, 'operation' => 'view', 'multiple' => 0],
          ])],
        ]],
        'page_gestao' => ['id' => 'page_gestao', 'display_title' => 'Gestão', 'display_plugin' => 'page', 'position' => 3, 'display_options' => [
          'path' => 'painel/moderador/blog/lista',
          'title' => 'Artigos do Blog',
          'use_ajax' => FALSE,
          'css_class' => 'css-vagas-moderador container moderador-vagas',
          'defaults' => array_fill_keys(['title', 'use_ajax', 'css_class', 'access', 'fields', 'style', 'row', 'filters', 'pager', 'header', 'empty'], FALSE),
          'access' => ['type' => 'role', 'options' => ['role' => array_combine(BlogAccessPolicy::STAFF_ROLES, BlogAccessPolicy::STAFF_ROLES)]],
          'fields' => $fields,
          'style' => ['type' => 'table', 'options' => ['columns' => array_combine(array_keys($fields), array_keys($fields))]],
          'row' => ['type' => 'fields'],
          'pager' => $pager(20),
          'filters' => [
            'type' => $type,
            'title' => $this->handler($t, 'title', 'string', ['operator' => 'contains', 'group' => 1] + $expose('titulo', 'Título'), 'title'),
            'status' => ['value' => 'All'] + $expose('status', 'Publicado') + $status,
          ],
          'header' => ['area_text_custom' => $this->handler('views', 'area_text_custom', 'text_custom', ['empty' => TRUE, 'content' => '<p><a class="btn btn-primary" href="/node/add/blog?destination=/painel/moderador/blog/lista">Novo artigo</a></p>'])],
          'empty' => ['area_text_custom' => $this->handler('views', 'area_text_custom', 'text_custom', ['empty' => TRUE, 'content' => 'Nenhum artigo encontrado.'])],
        ]],
      ],
    ]);
  }

  private function ensureBannerDisplay(): void {
    $storage = $this->entityTypeManager->getStorage('field_storage_config')->load('node.field_local_exibicao');
    $view = $this->entityTypeManager->getStorage('view')->load('banners');
    if (!$storage || !$view) {
      return;
    }
    $allowed = $storage->getSetting('allowed_values');
    if (!isset($allowed['blog'])) {
      $storage->setSetting('allowed_values', $allowed + ['blog' => 'Blog'])->save();
      $this->created[] = 'field_local_exibicao';
    }

    $displays = $view->get('display');
    $source = $displays['block_quem_somos'] ?? NULL;
    if (!$source) {
      return;
    }
    if (!isset($displays['block_blog'])) {
      $display = ['id' => 'block_blog', 'display_title' => 'Banner Blog', 'position' => count($displays)] + $source;
      $options = &$display['display_options'];
      $options['filters']['field_local_exibicao_value']['value'] = ['blog' => 'blog'];
      $options['access'] = ['type' => 'custom_blog_access', 'options' => []];
      $options['defaults']['access'] = FALSE;
      $options['css_class'] = 'css-banners-blog';
      $options['display_description'] = 'Banner do Blog — local=blog';
      $options['block_description'] = 'Banner Blog';
      unset($options);
      $displays['block_blog'] = $display;
      $view->set('display', $displays)->save();
      $this->created[] = 'block_blog';
    }

    $plugin = 'views_block:banners-block_blog';
    $this->create('block', 'default_views_block__banners_block_blog', [
      'theme' => 'default', 'region' => 'banner', 'weight' => 0, 'plugin' => $plugin,
      'settings' => ['id' => $plugin, 'label' => '', 'label_display' => '0', 'provider' => 'views'],
      'visibility' => ['request_path' => ['id' => 'request_path', 'negate' => FALSE, 'pages' => self::BANNER_PAGES]],
    ]);
  }

  /**
   * Prepara a navegação por fragmentos: banner em todas as listagens e
   * paginação sem o AJAX do Views. Visibilidade editada fica como está.
   */
  public function enableFragmentNavigation(): string {
    $changed = [];

    $block = $this->entityTypeManager->getStorage('block')->load('default_views_block__banners_block_blog');
    $visibility = $block?->getVisibility() ?? [];
    $condition = $visibility['request_path'] ?? NULL;
    if (count($visibility) === 1 && $condition && empty($condition['negate']) && trim((string) ($condition['pages'] ?? '')) === '/blog') {
      $block->setVisibilityConfig('request_path', ['pages' => self::BANNER_PAGES] + $condition)->save();
      $changed[] = 'banner';
    }

    $view = $this->entityTypeManager->getStorage('view')->load('blog');
    if ($view) {
      $displays = $view->get('display');
      $dirty = FALSE;
      foreach (['default', 'page_1', 'embed_termo'] as $id) {
        if (!empty($displays[$id]['display_options']['use_ajax'])) {
          $displays[$id]['display_options']['use_ajax'] = FALSE;
          $dirty = TRUE;
        }
      }
      if ($dirty) {
        $view->set('display', $displays)->save();
        $changed[] = 'view';
      }
    }

    return $changed
      ? '085: navegação por fragmentos preparada (' . implode(', ', $changed) . ').'
      : '085: navegação por fragmentos já preparada.';
  }

  /**
   * Cria a configuração, o display e o placement da Vitrine da home.
   */
  public function ensureHomeBlock(): string {
    $this->created = [];
    $warning = '';
    $view = $this->entityTypeManager->getStorage('view')->load('blog');
    if (!$view) {
      throw new \RuntimeException('086: a View blog não existe. Restaure a estrutura do Blog (feature 085) antes de ativar a Vitrine da home.');
    }

    if (!$this->homeSettings->exists()) {
      $terms = $this->entityTypeManager->getStorage('taxonomy_term');
      $vid = BlogAccessPolicy::CATEGORY_VID;
      $name = 'Para Empresas';
      $found = $terms->loadByProperties(['vid' => $vid, 'uuid' => self::uuid("term:$vid:$name")])
        ?: $terms->loadByProperties(['vid' => $vid, 'name' => $name]);
      $term = reset($found);
      if (!$term) {
        $warning = " Aviso: categoria \"$name\" não encontrada; nenhuma categoria foi excluída.";
      }
      $this->homeSettings->initialize($term ? [$term->uuid()] : []);
      $this->created[] = 'config';
    }

    $displays = $view->get('display');
    $id = BlogHomeSettings::DISPLAY;
    if (!isset($displays[$id])) {
      $t = 'node_field_data';
      $options = [
        'access' => ['type' => 'role', 'options' => ['role' => array_combine(BlogAccessPolicy::STAFF_ROLES, BlogAccessPolicy::STAFF_ROLES)]],
        'pager' => ['type' => 'some', 'options' => ['items_per_page' => BlogHomeSettings::LIMIT, 'offset' => 0]],
        'use_ajax' => FALSE,
        'use_more' => FALSE,
        'header' => [],
        'footer' => [],
        'empty' => [],
        'arguments' => [],
        'filters' => [
          'status' => $this->handler($t, 'status', 'boolean', ['value' => '1', 'group' => 1, 'expose' => ['operator' => '']], 'status'),
          'type' => $this->handler($t, 'type', 'bundle', ['value' => ['blog' => 'blog'], 'group' => 1], 'type'),
        ],
      ];
      $displays[$id] = ['id' => $id, 'display_title' => 'Vitrine da home', 'display_plugin' => 'block', 'position' => count($displays), 'display_options' => [
        'block_description' => 'Vitrine do Blog na home',
        'block_hide_empty' => TRUE,
        'defaults' => array_fill_keys(array_keys($options), FALSE),
      ] + $options];
      $view->set('display', $displays)->save();
      $this->created[] = 'display';
    }

    $blocks = $this->entityTypeManager->getStorage('block');
    $plugin = BlogHomeSettings::PLUGIN;
    if (!$blocks->load(BlogHomeSettings::BLOCK_ID) && !$blocks->loadByProperties(['plugin' => $plugin])) {
      $this->blockManager->clearCachedDefinitions();
      $this->create('block', BlogHomeSettings::BLOCK_ID, [
        'theme' => 'default', 'region' => 'content_full', 'weight' => $this->homeBlockWeight(), 'plugin' => $plugin,
        'settings' => ['id' => $plugin, 'label' => '', 'label_display' => '0', 'provider' => 'views'],
        'visibility' => ['request_path' => ['id' => 'request_path', 'negate' => FALSE, 'pages' => '<front>']],
      ]);
    }

    return ($this->created
      ? '086: Vitrine do Blog criada (' . implode(', ', $this->created) . ').'
      : '086: Vitrine do Blog já existe.') . $warning;
  }

  /**
   * Peso logo depois do último bloco de content_full que pode ir à home.
   */
  private function homeBlockWeight(): int {
    $weights = [];
    foreach ($this->entityTypeManager->getStorage('block')->loadByProperties(['theme' => 'default', 'region' => 'content_full']) as $block) {
      $path = $block->getVisibility()['request_path'] ?? NULL;
      $pages = array_map('trim', preg_split('/\R/', (string) ($path['pages'] ?? '')));
      if (!$path || !empty($path['negate']) || in_array('<front>', $pages, TRUE)) {
        $weights[] = (int) $block->getWeight();
      }
    }
    return $weights ? max($weights) + 1 : 0;
  }

  /**
   * Move o link "Blog" que ainda está na posição inicial antiga.
   *
   * Links reposicionados pela equipe ficam como estão.
   */
  public function repositionMainMenuLink(): string {
    $unchanged = '085: posição do Blog no menu principal mantida.';
    $found = $this->entityTypeManager->getStorage('menu_link_content')->loadByProperties(['uuid' => self::uuid('menu:main')]);
    $blog = reset($found);
    if (!$blog || $blog->getMenuName() !== 'main' || $blog->getParentId() !== '' || (int) $blog->getWeight() !== self::LEGACY_MAIN_WEIGHT) {
      return $unchanged;
    }
    $siblings = $this->mainMenuSiblings();
    $contact = $this->findContactLink($siblings);
    if (!$contact || (int) $blog->getWeight() < (int) $contact->getWeight()) {
      return $unchanged;
    }
    $blog->set('weight', $this->weightBeforeContact($contact, $siblings))->save();
    return '085: Blog posicionado antes de Contato no menu principal.';
  }

  /**
   * Links de primeiro nível do menu principal, exceto o do Blog.
   */
  private function mainMenuSiblings(): array {
    $links = $this->entityTypeManager->getStorage('menu_link_content')->loadByProperties(['menu_name' => 'main']);
    return array_filter($links, fn ($link) => $link->getParentId() === '' && $link->uuid() !== self::uuid('menu:main'));
  }

  private function findContactLink(array $siblings): ?MenuLinkContentInterface {
    foreach ($siblings as $link) {
      try {
        $path = '/' . ltrim($link->getUrlObject()->toString(), '/');
      }
      catch (\Exception) {
        $path = '';
      }
      if (in_array($path, ['/contato', '/fale-conosco'], TRUE)) {
        return $link;
      }
    }
    foreach ($siblings as $link) {
      if (mb_strtolower(trim((string) $link->getTitle())) === 'contato') {
        return $link;
      }
    }
    return NULL;
  }

  /**
   * Reserva um peso imediatamente antes de Contato.
   *
   * Sem intervalo livre, Contato e os itens seguintes avançam uma posição,
   * mantendo a ordem relativa.
   */
  private function weightBeforeContact(MenuLinkContentInterface $contact, array $siblings): int {
    $weight = (int) $contact->getWeight();
    $weights = array_map(fn ($link) => (int) $link->getWeight(), $siblings);
    if (!in_array($weight - 1, $weights, TRUE)) {
      return $weight - 1;
    }
    foreach ($siblings as $link) {
      $current = (int) $link->getWeight();
      if ($current >= $weight) {
        $link->set('weight', $current + 1)->save();
      }
    }
    return $weight;
  }

  /**
   * @param int|null $weight
   *   Peso fixo, ou NULL para posicionar antes de Contato no menu principal.
   */
  private function ensureMenuLink(string $menu, string $uri, ?int $weight): void {
    if (!$this->entityTypeManager->getStorage('menu')->load($menu)) {
      return;
    }
    $storage = $this->entityTypeManager->getStorage('menu_link_content');
    $uuid = self::uuid("menu:$menu");
    if ($storage->loadByProperties(['uuid' => $uuid]) || $storage->loadByProperties(['menu_name' => $menu, 'link__uri' => $uri])) {
      return;
    }
    if ($weight === NULL) {
      $siblings = $this->mainMenuSiblings();
      $contact = $this->findContactLink($siblings);
      $weight = $contact ? $this->weightBeforeContact($contact, $siblings) : self::LEGACY_MAIN_WEIGHT;
    }
    $storage->create(['uuid' => $uuid, 'title' => 'Blog', 'menu_name' => $menu, 'link' => ['uri' => $uri], 'weight' => $weight])->save();
    $this->created[] = "menu:$menu";
  }

}
