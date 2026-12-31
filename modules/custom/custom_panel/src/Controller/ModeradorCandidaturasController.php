<?php

namespace Drupal\custom_panel\Controller;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Query\PagerSelectExtender;
use Drupal\Core\Database\Query\SelectInterface;
use Drupal\Core\Url;
use Drupal\custom_configs\AccountIdentity;
use Drupal\custom_panel\EstudanteCadastro;
use Drupal\node\NodeInterface;
use Drupal\user\UserInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Painel do moderador para gestão de candidaturas, agrupadas por vaga.
 */
class ModeradorCandidaturasController extends ControllerBase
{

  private const VAGAS_PER_PAGE = 20;

  private const CANDIDATURAS_PER_PAGE = 25;

  private const STATUS_LABELS = [
    'em_triagem'          => 'Em Triagem',
    'aprovado'            => 'Aprovado',
    'reprovado'           => 'Reprovado',
    'lista_espera'        => 'Lista de Espera',
    'entrevista_agendada' => 'Entrevista Agendada',
  ];

  /**
   * Colunas ordenáveis da lista de vagas e o sentido do primeiro clique.
   */
  private const LISTA_SORTS = [
    'vaga'    => 'ASC',
    'empresa' => 'ASC',
    'cidade'  => 'ASC',
    'total'   => 'DESC',
    'ultima'  => 'DESC',
  ];

  /**
   * Colunas ordenáveis das candidaturas da vaga e o sentido do primeiro clique.
   */
  private const VAGA_SORTS = [
    'candidato' => 'ASC',
    'curso'     => 'ASC',
    'status'    => 'ASC',
    'data'      => 'DESC',
  ];

  /**
   * Lista vagas que possuem candidaturas.
   */
  public function listagem(Request $request): array
  {
    $q = $this->queryText($request, 'q');
    $ordem = $this->queryOrdem($request, self::LISTA_SORTS, 'ultima');
    $records = $this->vagasComCandidaturas($q, $ordem['sort'], $ordem['order']);

    $nids = [];
    foreach ($records as $record) {
      $nids[] = (int) $record->vaga_nid;
    }

    $storage = $this->entityTypeManager()->getStorage('node');
    $vagas = $nids === [] ? [] : $storage->loadMultiple($nids);
    $contagens = $this->contagensPorStatus($nids);
    $lista_query = $this->queryLista($request, $q, $ordem);

    $rows = [];
    $cache_tags = ['node_list:candidatura', 'node_list:vagas'];
    foreach ($records as $record) {
      $nid = (int) $record->vaga_nid;
      $vaga = $vagas[$nid] ?? NULL;
      if (!$vaga instanceof NodeInterface) {
        continue;
      }
      $empresa = $this->empresaDaVaga($vaga, $cache_tags);
      $cidade = trim((string) ($vaga->get('field_cidade')->value ?? ''));
      $cache_tags = Cache::mergeTags($cache_tags, $vaga->getCacheTags());

      $rows[] = [
        'vaga_titulo'   => $vaga->label(),
        'vaga_url'      => Url::fromRoute('custom_panel.moderador_candidaturas_vaga', ['vaga' => $nid], ['query' => $lista_query])->toString(),
        'empresa'       => $empresa !== '' ? $empresa : '—',
        'cidade'        => $cidade !== '' ? $cidade : '—',
        'total'         => (int) $record->total,
        'ultima'        => \Drupal::service('date.formatter')->format((int) $record->ultima, 'short'),
        'status_counts' => $this->resumoStatus($contagens[$nid] ?? []),
      ];
    }

    $filter_query = [];
    if ($q !== '') {
      $filter_query['q'] = $q;
    }

    return [
      'listing' => [
        '#theme'     => 'custom_panel_moderador_candidaturas',
        '#rows'      => $rows,
        '#empty'     => $q === ''
          ? $this->t('Nenhuma candidatura registrada.')
          : $this->t('Nenhuma vaga encontrada para essa busca.'),
        '#filters'   => [
          'q'     => $q,
          'sort'  => $this->ordemNaQuery($ordem, 'ultima', self::LISTA_SORTS)['sort'] ?? '',
          'order' => $this->ordemNaQuery($ordem, 'ultima', self::LISTA_SORTS)['order'] ?? '',
        ],
        '#sorts'     => $this->cabecalhosOrdenaveis(
          'custom_panel.moderador_candidaturas_listagem',
          [],
          $filter_query,
          self::LISTA_SORTS,
          'ultima',
          $ordem
        ),
        '#form_url'  => Url::fromRoute('custom_panel.moderador_candidaturas_listagem')->toString(),
        '#cache'     => [
          'tags'     => $cache_tags,
          'contexts' => ['user', 'url.query_args'],
        ],
      ],
      'pager' => [
        '#type' => 'pager',
      ],
    ];
  }

  /**
   * Candidaturas de uma vaga.
   */
  public function candidaturasDaVaga($vaga, Request $request): array
  {
    $node = $this->findVaga((int) $vaga);
    if ($node === NULL) {
      throw new NotFoundHttpException();
    }

    $candidato = $this->queryText($request, 'candidato');
    $status = $this->queryStatus($request);
    $lista_q = $this->queryText($request, 'lista_q');
    $lista_page = $this->queryPagina($request, 'lista_page');
    $lista_ordem = $this->queryOrdemLista($request);
    $ordem = $this->queryOrdem($request, self::VAGA_SORTS, 'data');
    $filtrado = $candidato !== '' || $status !== '';

    $rows = [];
    $cache_tags = Cache::mergeTags(
      ['node_list:candidatura', 'node_list:vagas'],
      $node->getCacheTags()
    );
    $sem_resultado = FALSE;
    $uids = [];

    if ($candidato !== '') {
      $uids = $this->uidsPorNomeOuEmail($candidato);
      if ($uids === []) {
        $sem_resultado = TRUE;
      }
    }

    if ($sem_resultado) {
      \Drupal::service('pager.manager')->createPager(0, self::CANDIDATURAS_PER_PAGE);
    }
    else {
      $select = $this->candidaturasDaVagaSelect((int) $node->id(), $status, $uids, $ordem['sort'], $ordem['order']);
      $total = (int) $select->countQuery()->execute()->fetchField();
      $pager = \Drupal::service('pager.manager')->createPager($total, self::CANDIDATURAS_PER_PAGE);
      $page = $pager->getCurrentPage();
      $select->range($page * self::CANDIDATURAS_PER_PAGE, self::CANDIDATURAS_PER_PAGE);
      $nids = array_map('intval', $select->execute()->fetchCol());

      $storage = $this->entityTypeManager()->getStorage('node');
      foreach ($storage->loadMultiple($nids) as $candidatura) {
        $candidatos = $candidatura->get('field_candidatura_candidato')->referencedEntities();
        /** @var \Drupal\user\UserInterface|null $pessoa */
        $pessoa = !empty($candidatos) ? $candidatos[0] : NULL;
        $status_key = $candidatura->get('field_candidatura_status')->value ?? 'em_triagem';
        if ($pessoa instanceof UserInterface) {
          $cache_tags = Cache::mergeTags($cache_tags, $pessoa->getCacheTags());
        }
        $cache_tags = Cache::mergeTags($cache_tags, $candidatura->getCacheTags());
        $email = $pessoa ? (string) $pessoa->getEmail() : '';
        $telefone = $pessoa ? EstudanteCadastro::fieldVal($pessoa, 'field_telefone') : '';
        $curso = $pessoa ? $this->cursoOuEscolaridade($pessoa) : '—';
        $cadastro_url = $pessoa
          ? Url::fromRoute('custom_panel.moderador_estudante_ficha', ['user' => $pessoa->id()])->toString()
          : NULL;

        $rows[] = [
          'candidatura_nid' => $candidatura->id(),
          'candidato_nome'  => $pessoa ? AccountIdentity::visibleName($pessoa) : '—',
          'candidato_email' => $email,
          'candidato_telefone' => $telefone !== '' ? $telefone : '—',
          'curso'           => $curso,
          'cadastro_url'    => $cadastro_url,
          'data'            => \Drupal::service('date.formatter')->format($candidatura->getCreatedTime(), 'short'),
          'status_key'      => $status_key,
          'status_label'    => $this->t(self::STATUS_LABELS[$status_key] ?? $status_key),
        ];
      }
    }

    $status_options = [];
    foreach (self::STATUS_LABELS as $key => $label) {
      $status_options[$key] = $this->t($label);
    }

    $lista_query = $this->queryListaDeVolta($lista_q, $lista_page, $lista_ordem);
    $back_query = [];
    if ($lista_q !== '') {
      $back_query['q'] = $lista_q;
    }
    if ($lista_page !== NULL) {
      $back_query['page'] = $lista_page;
    }
    $lista_ordem_query = $this->ordemNaQuery($lista_ordem, 'ultima', self::LISTA_SORTS);
    if ($lista_ordem_query !== []) {
      $back_query['sort'] = $lista_ordem_query['sort'];
      $back_query['order'] = $lista_ordem_query['order'];
    }

    $clear_query = $lista_query;
    $filter_query = $clear_query;
    if ($candidato !== '') {
      $filter_query['candidato'] = $candidato;
    }
    if ($status !== '') {
      $filter_query['status'] = $status;
    }

    $ordem_query = $this->ordemNaQuery($ordem, 'data', self::VAGA_SORTS);

    if ($rows === [] && $filtrado) {
      $empty = $this->t('Nenhuma candidatura encontrada para esses filtros.');
    }
    else {
      $empty = $this->t('Nenhuma candidatura registrada nesta vaga.');
    }

    return [
      'listing' => [
        '#theme'          => 'custom_panel_moderador_candidaturas_vaga',
        '#rows'           => $rows,
        '#empty'          => $empty,
        '#status_options' => $status_options,
        '#update_url'     => Url::fromRoute('custom_panel.moderador_candidaturas_status')->toString(),
        '#filters'        => [
          'candidato'  => $candidato,
          'status'     => $status,
          'lista_q'    => $lista_q,
          'lista_page' => $lista_page ?? '',
          'lista_sort' => $lista_query['lista_sort'] ?? '',
          'lista_order'=> $lista_query['lista_order'] ?? '',
          'sort'       => $ordem_query['sort'] ?? '',
          'order'      => $ordem_query['order'] ?? '',
        ],
        '#sorts'          => $this->cabecalhosOrdenaveis(
          'custom_panel.moderador_candidaturas_vaga',
          ['vaga' => $node->id()],
          $filter_query,
          self::VAGA_SORTS,
          'data',
          $ordem
        ),
        '#form_url'       => Url::fromRoute('custom_panel.moderador_candidaturas_vaga', ['vaga' => $node->id()])->toString(),
        '#clear_url'      => Url::fromRoute('custom_panel.moderador_candidaturas_vaga', ['vaga' => $node->id()], ['query' => $clear_query])->toString(),
        '#back_url'       => Url::fromRoute('custom_panel.moderador_candidaturas_listagem', [], ['query' => $back_query])->toString(),
        '#cache'          => [
          'tags'     => $cache_tags,
          'contexts' => ['user', 'url.query_args'],
        ],
      ],
      'pager' => [
        '#type' => 'pager',
      ],
    ];
  }

  /**
   * Título da página de candidaturas da vaga.
   */
  public function tituloVaga($vaga): string
  {
    $node = $this->findVaga((int) $vaga);
    if ($node === NULL) {
      return (string) $this->t('Candidaturas');
    }
    return $node->label();
  }

  /**
   * AJAX: atualiza o status de uma candidatura.
   */
  public function atualizarStatus(Request $request): JsonResponse
  {
    $nid    = (int) $request->request->get('nid');
    $status = (string) $request->request->get('status');

    if (!$nid || !array_key_exists($status, self::STATUS_LABELS)) {
      return new JsonResponse(['error' => 'Dados inválidos.'], 400);
    }

    $candidatura = $this->entityTypeManager()->getStorage('node')->load($nid);
    if (!$candidatura || $candidatura->bundle() !== 'candidatura') {
      return new JsonResponse(['error' => 'Candidatura não encontrada.'], 404);
    }

    $candidatura->set('field_candidatura_status', $status);
    $candidatura->save();

    return new JsonResponse([
      'status'  => 'ok',
      'message' => $this->t('Status atualizado com sucesso.'),
    ]);
  }

  /**
   * Vagas com candidatura, paginadas.
   *
   * @return list<object>
   */
  private function vagasComCandidaturas(string $q, string $sort, string $order): array
  {
    $database = \Drupal::database();
    $select = $database->select('node__field_candidatura_vaga', 'cv');
    $select->join('node_field_data', 'c', 'c.nid = cv.entity_id');
    $select->join('node_field_data', 'v', 'v.nid = cv.field_candidatura_vaga_target_id');
    $select->leftJoin('node__field_vaga_empresa', 've', 've.entity_id = v.nid AND ve.deleted = 0 AND ve.delta = 0');
    $select->leftJoin('node_field_data', 'emp', 'emp.nid = ve.field_vaga_empresa_target_id AND emp.default_langcode = 1');
    $select->leftJoin('node__field_empresa_u', 'eu', 'eu.entity_id = v.nid AND eu.deleted = 0 AND eu.delta = 0');
    $select->leftJoin('users_field_data', 'euu', 'euu.uid = eu.field_empresa_u_target_id AND euu.default_langcode = 1');
    $select->leftJoin('node__field_cidade', 'cid', 'cid.entity_id = v.nid AND cid.deleted = 0 AND cid.delta = 0');
    $select->addField('v', 'nid', 'vaga_nid');
    $select->addExpression('COUNT(DISTINCT c.nid)', 'total');
    $select->addExpression('MAX(c.created)', 'ultima');
    $select->addExpression('MAX(LOWER(v.title))', 'vaga_sort');
    $select->addExpression("MAX(LOWER(COALESCE(emp.title, euu.name, '')))", 'empresa_sort');
    $select->addExpression("MAX(LOWER(COALESCE(cid.field_cidade_value, '')))", 'cidade_sort');
    $select->condition('cv.deleted', 0);
    $select->condition('cv.delta', 0);
    $select->condition('c.type', 'candidatura');
    $select->condition('c.default_langcode', 1);
    $select->condition('v.type', 'vagas');
    $select->condition('v.default_langcode', 1);
    $select->groupBy('v.nid');

    $direction = $order === 'asc' ? 'ASC' : 'DESC';
    $sort_map = [
      'vaga'    => 'vaga_sort',
      'empresa' => 'empresa_sort',
      'cidade'  => 'cidade_sort',
      'total'   => 'total',
      'ultima'  => 'ultima',
    ];
    $select->orderBy($sort_map[$sort] ?? 'ultima', $direction);
    $select->orderBy('v.nid', 'DESC');

    if ($q !== '') {
      $like = '%' . $database->escapeLike($q) . '%';
      $select->where(
        'LOWER(v.title) LIKE LOWER(:candidaturas_q1) OR LOWER(emp.title) LIKE LOWER(:candidaturas_q2) OR LOWER(euu.name) LIKE LOWER(:candidaturas_q3)',
        [
          ':candidaturas_q1' => $like,
          ':candidaturas_q2' => $like,
          ':candidaturas_q3' => $like,
        ]
      );
    }

    /** @var \Drupal\Core\Database\Query\PagerSelectExtender $pager */
    $pager = $select->extend(PagerSelectExtender::class);
    $pager->limit(self::VAGAS_PER_PAGE);
    $result = $pager->execute();
    if ($result === NULL) {
      return [];
    }
    return $result->fetchAll();
  }

  /**
   * Consulta paginável das candidaturas de uma vaga.
   *
   * @param int[] $uids
   *   Uids do filtro de candidato; vazio = sem filtro de pessoa.
   */
  private function candidaturasDaVagaSelect(int $vaga_nid, string $status, array $uids, string $sort, string $order): SelectInterface
  {
    $database = \Drupal::database();
    $schema = $database->schema();
    $select = $database->select('node__field_candidatura_vaga', 'cv');
    $select->join('node_field_data', 'c', 'c.nid = cv.entity_id');
    $select->leftJoin('node__field_candidatura_candidato', 'cc', 'cc.entity_id = c.nid AND cc.deleted = 0 AND cc.delta = 0');
    $select->leftJoin('users_field_data', 'u', 'u.uid = cc.field_candidatura_candidato_target_id AND u.default_langcode = 1');
    $select->leftJoin('node__field_candidatura_status', 'st', 'st.entity_id = c.nid AND st.deleted = 0 AND st.delta = 0');
    if ($schema->tableExists('user__field_nome_completo')) {
      $select->leftJoin('user__field_nome_completo', 'nc', 'nc.entity_id = u.uid AND nc.deleted = 0 AND nc.delta = 0');
    }
    if ($schema->tableExists('user__field_nome_curso')) {
      $select->leftJoin('user__field_nome_curso', 'cur', 'cur.entity_id = u.uid AND cur.deleted = 0 AND cur.delta = 0');
    }
    if ($schema->tableExists('user__field_escolaridade')) {
      $select->leftJoin('user__field_escolaridade', 'esc', 'esc.entity_id = u.uid AND esc.deleted = 0 AND esc.delta = 0');
    }
    $select->addField('c', 'nid', 'candidatura_nid');
    $select->condition('cv.deleted', 0);
    $select->condition('cv.delta', 0);
    $select->condition('cv.field_candidatura_vaga_target_id', $vaga_nid);
    $select->condition('c.type', 'candidatura');
    $select->condition('c.default_langcode', 1);

    if ($status !== '') {
      $select->condition('st.field_candidatura_status_value', $status);
    }
    if ($uids !== []) {
      $select->condition('cc.field_candidatura_candidato_target_id', $uids, 'IN');
    }

    $direction = $order === 'asc' ? 'ASC' : 'DESC';
    switch ($sort) {
      case 'candidato':
        $nome = $schema->tableExists('user__field_nome_completo')
          ? "LOWER(COALESCE(NULLIF(nc.field_nome_completo_value, ''), u.name, ''))"
          : "LOWER(COALESCE(u.name, ''))";
        $select->addExpression($nome, 'candidato_sort');
        $select->orderBy('candidato_sort', $direction);
        break;

      case 'curso':
        $curso_parts = [];
        if ($schema->tableExists('user__field_nome_curso')) {
          $curso_parts[] = "NULLIF(cur.field_nome_curso_value, '')";
        }
        if ($schema->tableExists('user__field_escolaridade')) {
          $curso_parts[] = "NULLIF(esc.field_escolaridade_value, '')";
        }
        $curso_expr = $curso_parts === []
          ? "''"
          : 'LOWER(COALESCE(' . implode(', ', $curso_parts) . ", ''))";
        $select->addExpression($curso_expr, 'curso_sort');
        $select->orderBy('curso_sort', $direction);
        break;

      case 'status':
        $select->addExpression($this->statusSortExpression(), 'status_sort');
        $select->orderBy('status_sort', $direction);
        break;

      default:
        $select->orderBy('c.created', $direction);
        break;
    }
    $select->orderBy('c.nid', 'DESC');

    return $select;
  }

  /**
   * Ordena o status pelo rótulo visível em português.
   */
  private function statusSortExpression(): string
  {
    $whens = [];
    foreach (self::STATUS_LABELS as $key => $label) {
      $whens[] = "WHEN '" . $key . "' THEN '" . $label . "'";
    }
    return 'CASE COALESCE(st.field_candidatura_status_value, \'em_triagem\') ' . implode(' ', $whens) . " ELSE '' END";
  }

  /**
   * Contagem de candidaturas por status, só das vagas da página.
   *
   * @param int[] $vaga_nids
   *   Nids das vagas.
   *
   * @return array<int, array<string, int>>
   */
  private function contagensPorStatus(array $vaga_nids): array
  {
    if ($vaga_nids === []) {
      return [];
    }

    $select = \Drupal::database()->select('node__field_candidatura_vaga', 'cv');
    $select->join('node_field_data', 'c', 'c.nid = cv.entity_id');
    $select->leftJoin('node__field_candidatura_status', 'st', 'st.entity_id = c.nid AND st.deleted = 0 AND st.delta = 0');
    $select->addField('cv', 'field_candidatura_vaga_target_id', 'vaga_nid');
    $select->addField('st', 'field_candidatura_status_value', 'status_key');
    $select->addExpression('COUNT(DISTINCT c.nid)', 'total');
    $select->condition('cv.deleted', 0);
    $select->condition('cv.delta', 0);
    $select->condition('c.type', 'candidatura');
    $select->condition('c.default_langcode', 1);
    $select->condition('cv.field_candidatura_vaga_target_id', $vaga_nids, 'IN');
    $select->groupBy('cv.field_candidatura_vaga_target_id');
    $select->groupBy('st.field_candidatura_status_value');

    $map = [];
    foreach ($select->execute() as $row) {
      $nid = (int) $row->vaga_nid;
      $key = $row->status_key ?: 'em_triagem';
      $map[$nid][$key] = ($map[$nid][$key] ?? 0) + (int) $row->total;
    }
    return $map;
  }

  /**
   * @param array<string, int> $counts
   *   Totais por chave de status.
   *
   * @return list<array{key: string, label: \Drupal\Core\StringTranslation\TranslatableMarkup, count: int}>
   */
  private function resumoStatus(array $counts): array
  {
    $items = [];
    foreach (self::STATUS_LABELS as $key => $label) {
      if (empty($counts[$key])) {
        continue;
      }
      $items[] = [
        'key'   => $key,
        'label' => $this->t($label),
        'count' => $counts[$key],
      ];
    }
    return $items;
  }

  /**
   * Nome da empresa da vaga, com fallback no usuário vinculado.
   */
  private function empresaDaVaga(NodeInterface $vaga, array &$cache_tags): string
  {
    if ($vaga->hasField('field_vaga_empresa') && !$vaga->get('field_vaga_empresa')->isEmpty()) {
      $empresa = $vaga->get('field_vaga_empresa')->entity;
      if ($empresa instanceof NodeInterface) {
        $cache_tags = Cache::mergeTags($cache_tags, $empresa->getCacheTags());
        return $empresa->label();
      }
    }
    if ($vaga->hasField('field_empresa_u') && !$vaga->get('field_empresa_u')->isEmpty()) {
      $conta = $vaga->get('field_empresa_u')->entity;
      if ($conta instanceof UserInterface) {
        $cache_tags = Cache::mergeTags($cache_tags, $conta->getCacheTags());
        return AccountIdentity::visibleName($conta);
      }
    }
    return '';
  }

  /**
   * @return int[]
   */
  private function uidsPorNomeOuEmail(string $termo): array
  {
    $database = \Drupal::database();
    $like = '%' . $database->escapeLike($termo) . '%';
    $ids = $database->select('users_field_data', 'u')
      ->fields('u', ['uid'])
      ->where(
        'LOWER(u.name) LIKE LOWER(:candidaturas_u1) OR LOWER(u.mail) LIKE LOWER(:candidaturas_u2)',
        [
          ':candidaturas_u1' => $like,
          ':candidaturas_u2' => $like,
        ]
      )
      ->execute()
      ->fetchCol();
    return array_values(array_map('intval', $ids));
  }

  /**
   * Parâmetros que a página da vaga devolve à lista.
   *
   * @param array{sort: string, order: string} $ordem
   *   Ordem atual da lista de vagas.
   *
   * @return array<string, string>
   */
  private function queryLista(Request $request, string $q, array $ordem): array
  {
    return $this->queryListaDeVolta($q, $this->queryPagina($request, 'page'), $ordem);
  }

  /**
   * Query da lista de vagas para Voltar / hidden fields.
   *
   * @param array{sort: string, order: string} $ordem
   *   Ordem da lista de vagas.
   *
   * @return array<string, string>
   */
  private function queryListaDeVolta(string $q, ?string $page, array $ordem): array
  {
    $query = [];
    if ($q !== '') {
      $query['lista_q'] = $q;
    }
    if ($page !== NULL) {
      $query['lista_page'] = $page;
    }
    $lista = $this->ordemNaQuery($ordem, 'ultima', self::LISTA_SORTS);
    if ($lista !== []) {
      $query['lista_sort'] = $lista['sort'];
      $query['lista_order'] = $lista['order'];
    }
    return $query;
  }

  /**
   * Links e estado dos cabeçalhos ordenáveis.
   *
   * @param array<string, mixed> $route_params
   *   Parâmetros da rota.
   * @param array<string, string> $query_base
   *   Filtros que a ordenação deve preservar.
   * @param array<string, string> $allowed
   *   Coluna => sentido do primeiro clique.
   * @param array{sort: string, order: string} $current
   *   Ordem atual.
   *
   * @return array<string, array{url: string, active: bool, aria: string, icon: string}>
   */
  private function cabecalhosOrdenaveis(string $route, array $route_params, array $query_base, array $allowed, string $default_sort, array $current): array
  {
    $headers = [];
    foreach ($allowed as $key => $primeiro) {
      $next_order = $key === $current['sort']
        ? ($current['order'] === 'asc' ? 'desc' : 'asc')
        : strtolower($primeiro);
      $query = $query_base;
      unset($query['page'], $query['sort'], $query['order']);
      $proxima = ['sort' => $key, 'order' => $next_order];
      $na_query = $this->ordemNaQuery($proxima, $default_sort, $allowed);
      if ($na_query !== []) {
        $query['sort'] = $na_query['sort'];
        $query['order'] = $na_query['order'];
      }
      $active = $key === $current['sort'];
      $headers[$key] = [
        'url'    => Url::fromRoute($route, $route_params, ['query' => $query])->toString(),
        'active' => $active,
        'aria'   => $active ? ($current['order'] === 'asc' ? 'ascending' : 'descending') : 'none',
        'icon'   => $active ? ($current['order'] === 'asc' ? '↑' : '↓') : '↕',
      ];
    }
    return $headers;
  }

  /**
   * @param array<string, string> $allowed
   *   Colunas permitidas.
   *
   * @return array{sort: string, order: string}
   */
  private function queryOrdem(Request $request, array $allowed, string $default_sort): array
  {
    $sort = $this->queryText($request, 'sort');
    $order = strtolower($this->queryText($request, 'order'));
    if (!isset($allowed[$sort])) {
      return [
        'sort'  => $default_sort,
        'order' => strtolower($allowed[$default_sort]),
      ];
    }
    if ($order !== 'asc' && $order !== 'desc') {
      $order = strtolower($allowed[$sort]);
    }
    return [
      'sort'  => $sort,
      'order' => $order,
    ];
  }

  /**
   * Ordem da lista de vagas trazida de volta pela página da vaga.
   *
   * @return array{sort: string, order: string}
   */
  private function queryOrdemLista(Request $request): array
  {
    $sort = $this->queryText($request, 'lista_sort');
    $order = strtolower($this->queryText($request, 'lista_order'));
    if (!isset(self::LISTA_SORTS[$sort])) {
      return [
        'sort'  => 'ultima',
        'order' => 'desc',
      ];
    }
    if ($order !== 'asc' && $order !== 'desc') {
      $order = strtolower(self::LISTA_SORTS[$sort]);
    }
    return [
      'sort'  => $sort,
      'order' => $order,
    ];
  }

  /**
   * Omite sort/order quando coincidem com o padrão da tela.
   *
   * @param array{sort: string, order: string} $ordem
   *   Ordem atual.
   * @param array<string, string> $allowed
   *   Colunas permitidas.
   *
   * @return array{sort?: string, order?: string}
   */
  private function ordemNaQuery(array $ordem, string $default_sort, array $allowed): array
  {
    $default_order = strtolower($allowed[$default_sort]);
    if ($ordem['sort'] === $default_sort && $ordem['order'] === $default_order) {
      return [];
    }
    return [
      'sort'  => $ordem['sort'],
      'order' => $ordem['order'],
    ];
  }

  private function findVaga(int $nid): ?NodeInterface
  {
    if ($nid < 1) {
      return NULL;
    }
    $node = $this->entityTypeManager()->getStorage('node')->load($nid);
    if (!$node instanceof NodeInterface || $node->bundle() !== 'vagas') {
      return NULL;
    }
    return $node;
  }

  private function queryText(Request $request, string $key): string
  {
    $value = $request->query->get($key);
    if (!is_string($value)) {
      return '';
    }
    $value = trim($value);
    if (mb_strlen($value) > 120) {
      $value = mb_substr($value, 0, 120);
    }
    return $value;
  }

  private function queryStatus(Request $request): string
  {
    $status = $this->queryText($request, 'status');
    if ($status === '' || !array_key_exists($status, self::STATUS_LABELS)) {
      return '';
    }
    return $status;
  }

  private function queryPagina(Request $request, string $key): ?string
  {
    $page = $request->query->get($key);
    if (!is_scalar($page) || !preg_match('/^\d+$/', (string) $page)) {
      return NULL;
    }
    if ((string) $page === '0') {
      return NULL;
    }
    return (string) $page;
  }

  private function cursoOuEscolaridade(UserInterface $user): string
  {
    $curso = EstudanteCadastro::fieldVal($user, 'field_nome_curso');
    if ($curso !== '') {
      return $curso;
    }
    $escolaridade = EstudanteCadastro::fieldVal($user, 'field_escolaridade');
    return $escolaridade !== '' ? $escolaridade : '—';
  }

}
