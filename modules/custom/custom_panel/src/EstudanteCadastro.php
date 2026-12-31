<?php

declare(strict_types=1);

namespace Drupal\custom_panel;

use Drupal\paragraphs\Entity\Paragraph;
use Drupal\custom_configs\AccountIdentity;
use Drupal\user\UserInterface;

/**
 * Monta a ficha de leitura do cadastro do estudante para o painel.
 */
final class EstudanteCadastro {

  /**
   * @return array{resumo: array<string, mixed>, dados: array<string, string>, instituicoes: list<array<string, string>>, cursos: list<array<string, string>>, experiencias: list<array<string, string>>, candidaturas: list<array<string, mixed>>}
   */
  public static function build(UserInterface $user): array {
    $dados = [
      'nome_completo' => self::fieldVal($user, 'field_nome_completo'),
      'cpf' => self::fieldVal($user, 'field_cpf'),
      'rg' => self::fieldVal($user, 'field_rg'),
      'orgao_emissor' => self::fieldVal($user, 'field_orgao_emissor'),
      'data_nascimento' => self::fieldDate($user, 'field_data_nascimento'),
      'sexo' => self::fieldVal($user, 'field_sexo'),
      'identidade_genero' => self::fieldVal($user, 'field_identidade_genero'),
      'estado_civil' => self::fieldVal($user, 'field_estado_civil'),
      'quantidade_filhos' => self::fieldVal($user, 'field_quantidade_filhos'),
      'nacionalidade' => self::fieldVal($user, 'field_nacionalidade'),
      'estado_natal' => self::fieldVal($user, 'field_estado_natal'),
      'nome_mae' => self::fieldVal($user, 'field_nome_mae'),
      'nome_pai' => self::fieldVal($user, 'field_nome_pai'),
      'cep' => self::fieldVal($user, 'field_cep'),
      'endereco' => self::fieldVal($user, 'field_endereco'),
      'numero' => self::fieldVal($user, 'field_numero'),
      'complemento' => self::fieldVal($user, 'field_complemento'),
      'bairro' => self::fieldVal($user, 'field_bairro'),
      'cidade' => self::fieldVal($user, 'field_cidade'),
      'estado' => self::fieldVal($user, 'field_estado'),
      'telefone' => self::fieldVal($user, 'field_telefone'),
      'instagram' => self::fieldVal($user, 'field_instagram'),
      'linkedin' => self::fieldVal($user, 'field_linkedin'),
      'escolaridade' => self::fieldVal($user, 'field_escolaridade'),
      'periodo_letivo' => self::fieldVal($user, 'field_periodo_letivo'),
      'nome_curso' => self::fieldVal($user, 'field_nome_curso'),
      'tipo_curso' => self::fieldVal($user, 'field_tipo_curso'),
      'horario_curso' => self::fieldVal($user, 'field_horario_curso'),
      'duracao_curso' => self::fieldVal($user, 'field_duracao_curso'),
      'previsao_formatura' => self::fieldDate($user, 'field_previsao_formatura', 'm/Y'),
      'disponibilidade_estagio' => self::fieldVal($user, 'field_disponibilidade_estagio'),
      'numero_matricula' => self::fieldVal($user, 'field_numero_matricula'),
      'possui_deficiencia' => self::fieldVal($user, 'field_possui_deficiencia'),
      'numero_cid' => self::fieldVal($user, 'field_numero_cid'),
    ];

    $nome = $dados['nome_completo'] !== '' ? $dados['nome_completo'] : AccountIdentity::visibleName($user);
    $telefone = $dados['telefone'];
    $resumo = [
      'nome' => $nome,
      'email' => (string) $user->getEmail(),
      'telefone' => $telefone,
      'whatsapp_url' => self::whatsappUrl($telefone),
      'cidade' => trim($dados['cidade'] . ($dados['estado'] !== '' ? ' / ' . $dados['estado'] : '')),
      'curso' => $dados['nome_curso'] !== '' ? $dados['nome_curso'] : $dados['escolaridade'],
    ];

    return [
      'resumo' => $resumo,
      'dados' => $dados,
      'instituicoes' => self::paragraphs($user, 'field_instituicao_ensino', [
        'nome' => 'field_nome_instituicao',
        'endereco' => 'field_endereco',
        'numero' => 'field_numero',
        'cep' => 'field_cep',
        'bairro' => 'field_bairro',
        'cidade' => 'field_cidade',
        'estado' => 'field_estado',
      ]),
      'cursos' => self::paragraphs($user, 'field_cursos_extracurriculares', [
        'tipo' => 'field_tipo_habilidade',
        'habilidade' => 'field_habilidade',
        'nivel' => 'field_nivel',
        'carga' => 'field_carga_horaria',
      ]),
      'experiencias' => self::paragraphs($user, 'field_experiencias_profissionais', [
        'empresa' => 'field_nome_empresa',
        'cargo' => 'field_cargo',
        'data_inicio' => 'field_data_inicio',
        'data_termino' => 'field_data_termino',
        'regime' => 'field_regime_contrato',
        'atividades' => 'field_atividades',
      ]),
      'candidaturas' => self::candidaturas($user),
    ];
  }

  public static function displayOrEmpty(string $value): string {
    $value = trim($value);
    return $value !== '' ? $value : (string) t('Não informado');
  }

  public static function fieldVal($entity, string $field_name): string {
    if (!$entity || !method_exists($entity, 'hasField') || !$entity->hasField($field_name)) {
      return '';
    }
    $field = $entity->get($field_name);
    if ($field->isEmpty()) {
      return '';
    }
    $definition = $field->getFieldDefinition();
    $type = $definition->getType();
    $value = (string) $field->value;
    if ($type === 'boolean') {
      return $value === '1' ? (string) t('Sim') : (string) t('Não');
    }
    if (in_array($type, ['list_string', 'list_integer'], TRUE)) {
      $allowed = $definition->getSetting('allowed_values') ?: [];
      return (string) ($allowed[$value] ?? $value);
    }
    return $value;
  }

  public static function fieldDate($entity, string $field_name, string $format = 'd/m/Y'): string {
    if (!$entity || !method_exists($entity, 'hasField') || !$entity->hasField($field_name)) {
      return '';
    }
    $field = $entity->get($field_name);
    if ($field->isEmpty()) {
      return '';
    }
    $date = $field->date;
    if ($date) {
      return $date->format($format);
    }
    $raw = (string) $field->value;
    if ($raw === '') {
      return '';
    }
    $ts = strtotime($raw);
    return $ts ? date($format, $ts) : $raw;
  }

  /**
   * @param array<string, string> $map
   *
   * @return list<array<string, string>>
   */
  private static function paragraphs(UserInterface $user, string $field_name, array $map): array {
    $items = [];
    if (!$user->hasField($field_name)) {
      return $items;
    }
    foreach ($user->get($field_name) as $item) {
      $p = $item->entity;
      if (!$p instanceof Paragraph) {
        $p = Paragraph::load((int) $item->target_id);
      }
      if (!$p) {
        continue;
      }
      $row = [];
      foreach ($map as $key => $source) {
        $row[$key] = self::fieldVal($p, $source);
      }
      $items[] = $row;
    }
    return $items;
  }

  /**
   * @return list<array<string, mixed>>
   */
  private static function candidaturas(UserInterface $user): array {
    $labels = [
      'em_triagem' => (string) t('Em Triagem'),
      'aprovado' => (string) t('Aprovado'),
      'reprovado' => (string) t('Reprovado'),
      'lista_espera' => (string) t('Lista de Espera'),
      'entrevista_agendada' => (string) t('Entrevista Agendada'),
    ];
    $storage = \Drupal::entityTypeManager()->getStorage('node');
    $nids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('type', 'candidatura')
      ->condition('field_candidatura_candidato', (int) $user->id())
      ->sort('created', 'DESC')
      ->execute();
    $rows = [];
    foreach ($storage->loadMultiple($nids) as $candidatura) {
      $vagas = $candidatura->get('field_candidatura_vaga')->referencedEntities();
      $vaga = $vagas[0] ?? NULL;
      $status_key = (string) ($candidatura->get('field_candidatura_status')->value ?? 'em_triagem');
      $rows[] = [
        'vaga_titulo' => $vaga ? $vaga->label() : '—',
        'vaga_url' => $vaga
          ? \Drupal\Core\Url::fromRoute('custom_panel.moderador_candidaturas_vaga', ['vaga' => $vaga->id()])->toString()
          : NULL,
        'data' => \Drupal::service('date.formatter')->format($candidatura->getCreatedTime(), 'short'),
        'status_key' => $status_key,
        'status_label' => $labels[$status_key] ?? $status_key,
      ];
    }
    return $rows;
  }

  public static function whatsappUrl(string $telefone): ?string {
    $digits = preg_replace('/\D+/', '', $telefone) ?? '';
    if (strlen($digits) < 10) {
      return NULL;
    }
    if (!str_starts_with($digits, '55') && strlen($digits) <= 11) {
      $digits = '55' . $digits;
    }
    return 'https://wa.me/' . $digits;
  }

}
