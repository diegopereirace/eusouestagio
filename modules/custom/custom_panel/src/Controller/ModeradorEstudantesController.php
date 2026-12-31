<?php

namespace Drupal\custom_panel\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Query\PagerSelectExtender;
use Drupal\Core\Url;
use Drupal\custom_configs\AccountIdentity;
use Drupal\custom_panel\EstudanteCadastro;
use Drupal\user\UserInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Listagem e ficha de estudantes no painel do moderador.
 */
class ModeradorEstudantesController extends ControllerBase
{

  private const PER_PAGE = 25;

  /**
   * Lista contas com papel candidato.
   */
  public function listagem(Request $request): array
  {
    $q = trim((string) $request->query->get('user', ''));
    $database = \Drupal::database();
    $select = $database->select('users_field_data', 'u');
    $select->join('user__roles', 'r', 'r.entity_id = u.uid AND r.deleted = 0');
    $schema = $database->schema();
    if ($schema->tableExists('user__field_nome_completo')) {
      $select->leftJoin('user__field_nome_completo', 'nc', 'nc.entity_id = u.uid AND nc.deleted = 0 AND nc.delta = 0');
      $select->addField('nc', 'field_nome_completo_value', 'nome');
    }
    if ($schema->tableExists('user__field_telefone')) {
      $select->leftJoin('user__field_telefone', 'tel', 'tel.entity_id = u.uid AND tel.deleted = 0 AND tel.delta = 0');
      $select->addField('tel', 'field_telefone_value', 'telefone');
    }
    if ($schema->tableExists('user__field_nome_curso')) {
      $select->leftJoin('user__field_nome_curso', 'cur', 'cur.entity_id = u.uid AND cur.deleted = 0 AND cur.delta = 0');
      $select->addField('cur', 'field_nome_curso_value', 'curso');
    }
    if ($schema->tableExists('user__field_cidade')) {
      $select->leftJoin('user__field_cidade', 'cid', 'cid.entity_id = u.uid AND cid.deleted = 0 AND cid.delta = 0');
      $select->addField('cid', 'field_cidade_value', 'cidade');
    }
    $select->addField('u', 'uid');
    $select->addField('u', 'mail');
    $select->addField('u', 'created');
    $select->addField('u', 'name', 'username');
    $select->condition('u.default_langcode', 1);
    $select->condition('r.roles_target_id', 'candidato');
    $select->distinct();
    $select->orderBy('u.created', 'DESC');
    $select->orderBy('u.uid', 'DESC');

    if ($q !== '') {
      $like = '%' . $database->escapeLike($q) . '%';
      $params = [
        ':q1' => $like,
        ':q2' => $like,
      ];
      $where = 'LOWER(u.name) LIKE LOWER(:q1) OR LOWER(u.mail) LIKE LOWER(:q2)';
      if ($schema->tableExists('user__field_nome_completo')) {
        $where .= ' OR LOWER(nc.field_nome_completo_value) LIKE LOWER(:q3)';
        $params[':q3'] = $like;
      }
      $select->where($where, $params);
    }

    /** @var \Drupal\Core\Database\Query\PagerSelectExtender $pager */
    $pager = $select->extend(PagerSelectExtender::class);
    $pager->limit(self::PER_PAGE);
    $result = $pager->execute();
    $records = $result ? $result->fetchAll() : [];
    $uids = array_map(static fn ($record): int => (int) $record->uid, $records);
    $vagas_por_uid = $this->vagasAplicadasPorEstudante($uids);
    $rows = [];
    $cache_tags = ['user_list', 'node_list:candidatura'];
    foreach ($records as $record) {
      $nome = trim((string) ($record->nome ?? ''));
      if ($nome === '') {
        $nome = trim((string) $record->mail);
      }
      $uid = (int) $record->uid;
      $cache_tags[] = 'user:' . $uid;
      foreach ($vagas_por_uid[$uid] ?? [] as $vaga) {
        $cache_tags[] = 'node:' . $vaga['nid'];
      }
      $created = (int) $record->created;
      $rows[] = [
        'nome' => $nome,
        'email' => (string) $record->mail,
        'telefone' => (string) ($record->telefone ?? ''),
        'curso' => (string) ($record->curso ?? ''),
        'cidade' => (string) ($record->cidade ?? ''),
        'vagas' => $vagas_por_uid[$uid] ?? [],
        'created' => \Drupal::service('date.formatter')->format($created, 'custom', 'd/m/Y'),
        'created_hora' => \Drupal::service('date.formatter')->format($created, 'custom', 'H:i'),
        'url' => Url::fromRoute('custom_panel.moderador_estudante_ficha', ['user' => $uid])->toString(),
      ];
    }

    return [
      'listing' => [
        '#theme' => 'custom_panel_moderador_estudantes',
        '#rows' => $rows,
        '#empty' => $q === ''
          ? $this->t('Nenhum estudante cadastrado.')
          : $this->t('Nenhum estudante encontrado para essa busca.'),
        '#filters' => ['user' => $q],
        '#form_url' => Url::fromRoute('custom_panel.moderador_estudantes_listagem')->toString(),
        '#cache' => [
          'tags' => $cache_tags,
          'contexts' => ['user', 'url.query_args'],
        ],
      ],
      'pager' => [
        '#type' => 'pager',
      ],
    ];
  }

  /**
   * Ficha de leitura do cadastro.
   */
  public function ficha(UserInterface $user): array
  {
    if (!$user->hasRole('candidato')) {
      throw new NotFoundHttpException();
    }

    $build = EstudanteCadastro::build($user);
    return [
      '#theme' => 'custom_panel_moderador_estudante',
      '#resumo' => $build['resumo'],
      '#dados' => $build['dados'],
      '#instituicoes' => $build['instituicoes'],
      '#cursos' => $build['cursos'],
      '#experiencias' => $build['experiencias'],
      '#candidaturas' => $build['candidaturas'],
      '#user' => $user,
      '#empty_label' => (string) $this->t('Não informado'),
      '#back_url' => Url::fromRoute('custom_panel.moderador_estudantes_listagem')->toString(),
      '#cache' => [
        'tags' => array_merge($user->getCacheTags(), ['node_list:candidatura']),
        'contexts' => ['user'],
        'max-age' => 0,
      ],
    ];
  }

  public function tituloFicha(UserInterface $user): string
  {
    if ($user->hasField('field_nome_completo') && !$user->get('field_nome_completo')->isEmpty()) {
      return (string) $user->get('field_nome_completo')->value;
    }
    return AccountIdentity::visibleName($user);
  }

  /**
   * Vagas em que cada estudante da página se candidatou, da mais recente.
   *
   * @param int[] $uids
   *   Uids da página atual.
   *
   * @return array<int, list<array{nid: int, titulo: string, url: string}>>
   *   Candidaturas agrupadas por uid, sem repetir a mesma vaga.
   */
  private function vagasAplicadasPorEstudante(array $uids): array
  {
    $uids = array_values(array_unique(array_filter($uids)));
    if ($uids === []) {
      return [];
    }

    $storage = $this->entityTypeManager()->getStorage('node');
    $nids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('type', 'candidatura')
      ->condition('field_candidatura_candidato', $uids, 'IN')
      ->sort('created', 'DESC')
      ->execute();

    $map = [];
    $seen = [];
    foreach ($storage->loadMultiple($nids) as $candidatura) {
      if (!$candidatura->hasField('field_candidatura_candidato') || !$candidatura->hasField('field_candidatura_vaga')) {
        continue;
      }
      $uid = (int) $candidatura->get('field_candidatura_candidato')->target_id;
      $vaga = $candidatura->get('field_candidatura_vaga')->entity;
      if ($uid === 0 || !$vaga) {
        continue;
      }
      $vaga_nid = (int) $vaga->id();
      $key = $uid . ':' . $vaga_nid;
      if (isset($seen[$key])) {
        continue;
      }
      $seen[$key] = TRUE;
      $map[$uid][] = [
        'nid' => $vaga_nid,
        'titulo' => $vaga->label(),
        'url' => Url::fromRoute('custom_panel.moderador_candidaturas_vaga', ['vaga' => $vaga_nid])->toString(),
      ];
    }

    return $map;
  }

}
