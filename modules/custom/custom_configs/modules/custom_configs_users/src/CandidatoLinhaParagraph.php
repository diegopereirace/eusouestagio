<?php

declare(strict_types=1);

namespace Drupal\custom_configs_users;

/**
 * Linhas opcionais de instituição, curso extracurricular e experiência.
 *
 * Linha totalmente vazia é ignorada. No cadastro, e em linha nova da edição,
 * linha iniciada precisa dos campos que completam o bloco. Na edição, linha
 * já gravada pode continuar incompleta para o perfil ainda salvar.
 */
final class CandidatoLinhaParagraph {

  public const INSTITUICAO = [
    'inst_nome_',
    'inst_endereco_',
    'inst_numero_',
    'inst_cep_',
    'inst_bairro_',
    'inst_cidade_',
    'inst_estado_',
  ];

  public const CURSO = [
    'curso_tipo_',
    'curso_habilidade_',
    'curso_nivel_',
    'curso_carga_',
  ];

  /**
   * Campos que fecham uma experiência. A data de término pode ficar vazia.
   */
  public const EXPERIENCIA_PARA_COMPLETAR = [
    'exp_nome_empresa_',
    'exp_cargo_',
    'exp_data_inicio_',
    'exp_regime_',
    'exp_atividades_',
  ];

  public const EXPERIENCIA = [
    'exp_nome_empresa_',
    'exp_cargo_',
    'exp_data_inicio_',
    'exp_data_termino_',
    'exp_regime_',
    'exp_atividades_',
  ];

  /**
   * Normaliza valor de campo, inclusive data em array do Form API.
   */
  public static function texto(mixed $value): string {
    if (is_array($value)) {
      $value = $value['date'] ?? $value['value'] ?? '';
    }
    return trim((string) $value);
  }

  /**
   * Prefixos vazios quando a linha foi iniciada e ainda não está completa.
   *
   * @param array<string, mixed> $valores
   *   Valores indexados pelo prefixo do campo, sem o índice da linha.
   * @param list<string> $todos
   *   Prefixos que contam para saber se a linha foi iniciada.
   * @param list<string> $obrigatorios_se_iniciada
   *   Prefixos exigidos quando qualquer campo de $todos está preenchido.
   *
   * @return list<string>
   *   Prefixos vazios que impedem o envio. Lista vazia se a linha está
   *   em branco ou completa.
   */
  public static function camposFaltando(array $valores, array $todos, array $obrigatorios_se_iniciada): array {
    $iniciada = FALSE;
    foreach ($todos as $prefixo) {
      if (self::texto($valores[$prefixo] ?? '') !== '') {
        $iniciada = TRUE;
        break;
      }
    }
    if (!$iniciada) {
      return [];
    }

    $faltando = [];
    foreach ($obrigatorios_se_iniciada as $prefixo) {
      if (self::texto($valores[$prefixo] ?? '') === '') {
        $faltando[] = $prefixo;
      }
    }
    return $faltando;
  }

}
