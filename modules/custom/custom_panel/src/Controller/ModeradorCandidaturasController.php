<?php

namespace Drupal\custom_panel\Controller;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Query\PagerSelectExtender;
use Drupal\Core\Url;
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
   * Lista vagas que possuem candidaturas.
   */
  public function listagem(Request $request): array
  {
    $q = $this->queryText($request, 'q');
    $records = $this->vagasComCandidaturas($q);

    $nids = [];
    foreach ($records as $record) {
      $nids[] = (int) $record->vaga_nid;
    }

    $storage = $this->entityTypeManager()->getStorage('node');
    $vagas = $nids === [] ? [] : $storage->loadMultiple($nids);
    $contagens = $this->contagensPorStatus($nids);
    $lista_query = $this->queryLista($request, $q);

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

      $em_triagem = (int) (($contagens[$nid] ?? [])['em_triagem'] ?? 0);
      $rows[] = [
        'vaga_titulo'   => $vaga->label(),
        'vaga_url'      => Url::fromRoute('custom_panel.moderador_candidaturas_vaga', ['vaga' => $nid], ['query' => $lista_query])->toString(),
        'empresa'       => $empresa !== '' ? $empresa : '—',
        'cidade'        => $cidade !== '' ? $cidade : '—',
        'total'         => (int) $record->total,
        'ultima'        => \Drupal::service('date.formatter')->format((int) $record->ultima, 'short'),
        'status_counts' => $this->resumoStatus($contagens[$nid] ?? []),
        'em_triagem'    => $em_triagem,
      ];
    }

    return [
      'listing' => [
        '#theme'     => 'custom_panel_moderador_candidaturas',
        '#rows'      => $rows,
        '#empty'     => $q === ''
          ? $this->t('Nenhuma candidatura registrada.')
          : $this->t('Nenhuma vaga encontrada para essa busca.'),
        '#filters'   => ['q' => $q],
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
    $filtrado = $candidato !== '' || $status !== '';

    $rows = [];
    $cache_tags = Cache::mergeTags(
      ['node_list:candidatura', 'node_list:vagas'],
      $node->getCacheTags()
    );
    $vaga_meta = $this->metaDaVaga($node, $cache_tags);
    $sem_resultado = FALSE;

    $query = $this->entityTypeManager()->getStorage('node')->getQuery()
      ->accessCheck(FALSE)
      ->condition('type', 'candidatura')
      ->condition('field_candidatura_vaga', (int) $node->id());

    if ($status !== '') {
      $query->condition('field_candidatura_status', $status);
    }

    if ($candidato !== '') {
      $uids = $this->uidsPorNomeOuEmail($candidato);
      if ($uids === []) {
        $sem_resultado = TRUE;
      }
      else {
        $query->condition('field_candidatura_candidato', $uids, 'IN');
      }
    }

    if ($sem_resultado) {
      \Drupal::service('pager.manager')->createPager(0, self::CANDIDATURAS_PER_PAGE);
    }
    else {
      $total = (int) (clone $query)->count()->execute();
      $pager = \Drupal::service('pager.manager')->createPager($total, self::CANDIDATURAS_PER_PAGE);
      $page = $pager->getCurrentPage();
      $nids = $query
        ->sort('created', 'DESC')
        ->range($page * self::CANDIDATURAS_PER_PAGE, self::CANDIDATURAS_PER_PAGE)
        ->execute();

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
          'candidato_nome'  => $pessoa ? $pessoa->getDisplayName() : '—',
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

    $back_query = [];
    if ($lista_q !== '') {
      $back_query['q'] = $lista_q;
    }
    if ($lista_page !== NULL) {
      $back_query['page'] = $lista_page;
    }

    $clear_query = [];
    if ($lista_q !== '') {
      $clear_query['lista_q'] = $lista_q;
    }
    if ($lista_page !== NULL) {
      $clear_query['lista_page'] = $lista_page;
    }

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
        ],
        '#form_url'       => Url::fromRoute('custom_panel.moderador_candidaturas_vaga', ['vaga' => $node->id()])->toString(),
        '#clear_url'      => Url::fromRoute('custom_panel.moderador_candidaturas_vaga', ['vaga' => $node->id()], ['query' => $clear_query])->toString(),
        '#back_url'       => Url::fromRoute('custom_panel.moderador_candidaturas_listagem', [], ['query' => $back_query])->toString(),
        '#vaga_meta'      => $vaga_meta,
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
   * Vagas com candidatura, paginadas, da mais recente para a mais antiga.
   *
   * @return list<object>
   */
  private function vagasComCandidaturas(string $q): array
  {
    $database = \Drupal::database();
    $select = $database->select('node__field_candidatura_vaga', 'cv');
    $select->join('node_field_data', 'c', 'c.nid = cv.entity_id');
    $select->join('node_field_data', 'v', 'v.nid = cv.field_candidatura_vaga_target_id');
    $select->leftJoin('node__field_vaga_empresa', 've', 've.entity_id = v.nid AND ve.deleted = 0 AND ve.delta = 0');
    $select->leftJoin('node_field_data', 'emp', 'emp.nid = ve.field_vaga_empresa_target_id AND emp.default_langcode = 1');
    $select->leftJoin('node__field_empresa_u', 'eu', 'eu.entity_id = v.nid AND eu.deleted = 0 AND eu.delta = 0');
    $select->leftJoin('users_field_data', 'euu', 'euu.uid = eu.field_empresa_u_target_id AND euu.default_langcode = 1');
    $select->addField('v', 'nid', 'vaga_nid');
    $select->addExpression('COUNT(DISTINCT c.nid)', 'total');
    $select->addExpression('MAX(c.created)', 'ultima');
    $select->condition('cv.deleted', 0);
    $select->condition('cv.delta', 0);
    $select->condition('c.type', 'candidatura');
    $select->condition('c.default_langcode', 1);
    $select->condition('v.type', 'vagas');
    $select->condition('v.default_langcode', 1);
    $select->groupBy('v.nid');
    $select->orderBy('ultima', 'DESC');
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
        return $conta->getDisplayName();
      }
    }
    return '';
  }

  /**
   * Empresa e cidade, para o cabeçalho da vaga.
   */
  private function metaDaVaga(NodeInterface $vaga, array &$cache_tags): string
  {
    $partes = [];
    $empresa = $this->empresaDaVaga($vaga, $cache_tags);
    if ($empresa !== '') {
      $partes[] = $empresa;
    }
    $cidade = trim((string) ($vaga->get('field_cidade')->value ?? ''));
    if ($cidade !== '') {
      $partes[] = $cidade;
    }
    return implode(' · ', $partes);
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
   * @return array<string, string>
   */
  private function queryLista(Request $request, string $q): array
  {
    $query = [];
    if ($q !== '') {
      $query['lista_q'] = $q;
    }
    $page = $this->queryPagina($request, 'page');
    if ($page !== NULL) {
      $query['lista_page'] = $page;
    }
    return $query;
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
