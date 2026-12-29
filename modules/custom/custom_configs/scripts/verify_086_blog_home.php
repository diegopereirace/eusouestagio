<?php

/**
 * @file
 * Verificação somente leitura da feature 086 (Vitrine do Blog na home).
 *
 * Uso: drush php:script modules/custom/custom_configs/scripts/verify_086_blog_home.php
 */

use Drupal\Core\Form\FormState;
use Drupal\Core\Session\AnonymousUserSession;
use Drupal\Core\Session\UserSession;
use Drupal\Core\Url;
use Drupal\custom_blog\BlogAccessPolicy;
use Drupal\custom_blog\BlogHomeSettings;
use Drupal\custom_blog\BlogPostQuery;
use Drupal\custom_blog\Form\BlogHomeSettingsForm;
use Drupal\views\Views;
use Symfony\Component\HttpFoundation\Request;

$failures = 0;
$check = function (bool $ok, string $label) use (&$failures): void {
  if (!$ok) {
    $failures++;
    echo "FALHOU: $label\n";
  }
};
$finish = function () use (&$failures): void {
  echo $failures ? "$failures falha(s).\n" : "OK.\n";
  if ($failures) {
    throw new \RuntimeException('Verificação da Vitrine do Blog falhou.');
  }
};

$etm = \Drupal::entityTypeManager();
$settings = \Drupal::service(BlogHomeSettings::class);
$query = \Drupal::service(BlogPostQuery::class);
$switcher = \Drupal::service('account_switcher');
$typed = \Drupal::service('config.typed');

// Estrutura.
$check($settings->exists(), 'config custom_blog.home');
$check($typed->hasConfigSchema(BlogHomeSettings::CONFIG), 'schema de custom_blog.home');
$data = \Drupal::config(BlogHomeSettings::CONFIG)->getRawData();
foreach (array_keys(BlogHomeSettings::DEFAULTS) as $key) {
  $check(is_string($data[$key] ?? NULL), "custom_blog.home:$key");
}
$check(is_array($data['excluded_categories'] ?? NULL), 'custom_blog.home:excluded_categories');
foreach ($typed->createFromNameAndData(BlogHomeSettings::CONFIG, $data)->validate() as $v) {
  $check(FALSE, 'custom_blog.home: ' . $v->getMessage());
}

$display = $etm->getStorage('view')->load('blog')?->get('display')[BlogHomeSettings::DISPLAY] ?? NULL;
$check(($display['display_plugin'] ?? '') === 'block', 'display blog.block_home');
$options = $display['display_options'] ?? [];
$check(($options['access']['type'] ?? '') === 'role'
  && !array_diff(array_keys($options['access']['options']['role'] ?? []), BlogAccessPolicy::STAFF_ROLES), 'acesso do display restrito à equipe');
$check(!empty($options['block_hide_empty']), 'block_hide_empty');
$check(empty($options['display_extenders']['metatag_display_extender']['metatags']), 'display sem metatags');

$placements = $etm->getStorage('block')->loadByProperties(['plugin' => BlogHomeSettings::PLUGIN]);
$check(count($placements) === 1, 'um único placement (' . count($placements) . ')');
$block = reset($placements);
if (!$display || !$block) {
  $finish();
}

// Acesso.
$accounts = [
  'anonymous' => [new AnonymousUserSession(), FALSE],
  'candidato' => [new UserSession(['uid' => 900001, 'roles' => ['candidato']]), FALSE],
  'empresa' => [new UserSession(['uid' => 900002, 'roles' => ['empresa']]), FALSE],
  'content_editor' => [new UserSession(['uid' => 900003, 'roles' => ['content_editor']]), FALSE],
  'outro' => [new UserSession(['uid' => 900006, 'roles' => ['papel_futuro']]), FALSE],
  'moderador' => [new UserSession(['uid' => 900004, 'roles' => ['moderador']]), TRUE],
  'moderador+candidato' => [new UserSession(['uid' => 900007, 'roles' => ['moderador', 'candidato']]), TRUE],
  'administrator' => [new UserSession(['uid' => 900005, 'roles' => ['administrator']]), TRUE],
];

$stack = \Drupal::requestStack();
$on_path = function (string $path, callable $callback) use ($stack, $etm) {
  $request = Request::create($path);
  $request->attributes->add(\Drupal::service('router.no_access_checks')->matchRequest($request));
  $stack->push($request);
  // O cache estático de acesso não distingue rotas.
  $etm->getAccessControlHandler('block')->resetCache();
  try {
    return $callback();
  }
  finally {
    $stack->pop();
  }
};
$front = \Drupal::config('system.site')->get('page.front');
$handler = $etm->getAccessControlHandler('block');
$excluded = $settings->excludedIds();

foreach ($accounts as $role => [$account, $staff]) {
  $switcher->switchTo($account);
  try {
    $result = $on_path($front, fn () => $handler->access($block, 'view', $account, TRUE));
    $check($result->isAllowed() === $staff, "$role: acesso ao bloco na home");
    $check(!array_diff(['user.roles', 'url.path.is_front'], $result->getCacheContexts()), "$role: contextos de cache do acesso");
    $check(!$on_path('/vagas', fn () => $handler->access($block, 'view', $account)), "$role: bloco negado fora da home");
    $check((bool) Views::getView('blog')->access(BlogHomeSettings::DISPLAY, $account) === $staff, "$role: acesso ao display");
    $check(Url::fromRoute('custom_blog.home_settings')->access($account) === $staff, "$role: rota de edição");

    $selected = array_map(fn ($n) => (int) $n->id(), $query->homeSelection($excluded));
    $view = Views::getView('blog');
    $view->setDisplay(BlogHomeSettings::DISPLAY);
    $view->execute();
    $rows = array_map(fn ($row) => (int) $row->nid, $view->result);
    if ($staff) {
      $check(count($selected) <= BlogHomeSettings::LIMIT, "$role: até 3 artigos");
      $sorted = $selected;
      sort($sorted);
      sort($rows);
      $check($sorted === $rows, "$role: block_home coerente com a seleção");

      $form = \Drupal::classResolver(BlogHomeSettingsForm::class)->buildForm([], new FormState());
      $check(!array_diff(array_keys(BlogHomeSettings::DEFAULTS), array_keys($form)), "$role: campos de texto");
      $check(isset($form['excluded_categories']) === ($role === 'administrator'), "$role: campo de categorias");
    }
    else {
      $check($selected === [] && $rows === [], "$role: seleção vazia");
    }
  }
  finally {
    $switcher->switchBack();
  }
}

// Cache do bloco.
$switcher->switchTo($accounts['moderador'][0]);
try {
  $build = $on_path($front, fn () => $etm->getViewBuilder('block')->view($block));
  $check(in_array('user.roles', $build['#cache']['contexts'] ?? [], TRUE), 'contexto user.roles no bloco');
  $check(!array_diff(BlogHomeSettings::CACHE_TAGS, $build['#cache']['tags'] ?? []), 'tags de cache no bloco');
}
finally {
  $switcher->switchBack();
}

$finish();
