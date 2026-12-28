<?php

/**
 * @file
 * Valida as consultas de ordenação da feature 084.
 */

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
$select->orderBy('vaga_sort', 'ASC');
$select->orderBy('v.nid', 'DESC');
$select->range(0, 5);

echo "LISTA_VAGAS\n";
foreach ($select->execute() as $row) {
  echo $row->vaga_nid . '|' . $row->vaga_sort . '|' . $row->empresa_sort . '|' . $row->cidade_sort . '|' . $row->total . "\n";
}

$vaga_nid = (int) $database->query("SELECT field_candidatura_vaga_target_id FROM {node__field_candidatura_vaga} WHERE deleted = 0 AND delta = 0 LIMIT 1")->fetchField();
echo "VAGA_NID=$vaga_nid\n";

if ($vaga_nid > 0) {
  $inner = $database->select('node__field_candidatura_vaga', 'cv');
  $inner->join('node_field_data', 'c', 'c.nid = cv.entity_id');
  $inner->leftJoin('node__field_candidatura_candidato', 'cc', 'cc.entity_id = c.nid AND cc.deleted = 0 AND cc.delta = 0');
  $inner->leftJoin('users_field_data', 'u', 'u.uid = cc.field_candidatura_candidato_target_id AND u.default_langcode = 1');
  $inner->leftJoin('node__field_candidatura_status', 'st', 'st.entity_id = c.nid AND st.deleted = 0 AND st.delta = 0');
  $schema = $database->schema();
  if ($schema->tableExists('user__field_nome_completo')) {
    $inner->leftJoin('user__field_nome_completo', 'nc', 'nc.entity_id = u.uid AND nc.deleted = 0 AND nc.delta = 0');
  }
  if ($schema->tableExists('user__field_nome_curso')) {
    $inner->leftJoin('user__field_nome_curso', 'cur', 'cur.entity_id = u.uid AND cur.deleted = 0 AND cur.delta = 0');
  }
  if ($schema->tableExists('user__field_escolaridade')) {
    $inner->leftJoin('user__field_escolaridade', 'esc', 'esc.entity_id = u.uid AND esc.deleted = 0 AND esc.delta = 0');
  }
  $inner->addField('c', 'nid', 'candidatura_nid');
  $inner->condition('cv.deleted', 0);
  $inner->condition('cv.delta', 0);
  $inner->condition('cv.field_candidatura_vaga_target_id', $vaga_nid);
  $inner->condition('c.type', 'candidatura');
  $inner->condition('c.default_langcode', 1);
  $nome = $schema->tableExists('user__field_nome_completo')
    ? "LOWER(COALESCE(NULLIF(nc.field_nome_completo_value, ''), u.name, ''))"
    : "LOWER(COALESCE(u.name, ''))";
  $inner->addExpression($nome, 'candidato_sort');
  $inner->orderBy('candidato_sort', 'ASC');
  $inner->orderBy('c.nid', 'DESC');
  $total = (int) $inner->countQuery()->execute()->fetchField();
  echo "INNER_TOTAL=$total\n";
  foreach ($inner->execute() as $row) {
    echo $row->candidatura_nid . '|' . $row->candidato_sort . "\n";
  }
}
