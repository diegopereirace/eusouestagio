<?php

/**
 * @file
 * Dispara e-mails de notificação da feature 083 no Docker local.
 *
 * Uso:
 *   docker exec -e EUSOU_LOCAL_MAIL_REROUTE=dieps1.0@gmail.com eusouestagio-drupal \
 *     php vendor/drush/drush/drush.php php:script scripts/drush-eval/test-notification-mails-local.php
 */

declare(strict_types=1);

use Drupal\custom_configs\Mail\AlertRecipients;
use Drupal\node\NodeInterface;
use Drupal\user\UserInterface;

$mail = \Drupal::service('plugin.manager.mail');
$lang = \Drupal::languageManager()->getDefaultLanguage()->getId();
$recipients = AlertRecipients::emails();
echo 'Destinatários AlertRecipients: ' . implode(', ', $recipients) . PHP_EOL;
if ($recipients === []) {
  echo "ERRO: nenhum destinatário. Defina EUSOU_LOCAL_MAIL_REROUTE no .env e recrie o container drupal.\n";
  exit(1);
}

$to = $recipients[0];

// 1) Novo cadastro no site (sem vaga).
$candidato_uids = \Drupal::entityQuery('user')->accessCheck(FALSE)->condition('status', 1)->execute();
$candidato = NULL;
foreach ($candidato_uids as $uid) {
  $u = \Drupal\user\Entity\User::load((int) $uid);
  if ($u instanceof UserInterface && $u->hasRole('candidato')) {
    $candidato = $u;
    break;
  }
}
if (!$candidato instanceof UserInterface) {
  $candidato = \Drupal\user\Entity\User::load(14);
}
$candidato_nome = $candidato instanceof UserInterface ? $candidato->getDisplayName() : 'Estudante Teste Local';
$candidato_email = $candidato instanceof UserInterface ? (string) $candidato->getEmail() : 'teste@example.com';
$ficha_url = 'http://localhost:8082/painel/moderador/estudantes/14';
if ($candidato instanceof UserInterface && \Drupal::moduleHandler()->moduleExists('custom_panel')) {
  try {
    $ficha_url = custom_configs_mail_absolute_url(\Drupal\Core\Url::fromRoute('custom_panel.moderador_estudante_ficha', ['user' => $candidato->id()]));
  }
  catch (\Exception) {
    // localhost default.
  }
}

$params_cadastro = [
  'candidato_nome' => $candidato_nome,
  'candidato_email' => $candidato_email,
  'status' => 'Ativo',
  'perfil_url' => $ficha_url,
];

$ok1 = $mail->mail('custom_notifications', 'novo_candidato_moderadores', $to, $lang, $params_cadastro);
echo ($ok1['result'] ?? FALSE) ? "[OK] Mail novo_candidato_moderadores\n" : "[FALHA] Mail novo_candidato_moderadores\n";

// 2) Nova candidatura (com vaga).
$vaga_ids = \Drupal::entityQuery('node')->condition('type', 'vagas')->condition('status', 1)->accessCheck(FALSE)->range(0, 1)->execute();
$vaga_nid = (int) (reset($vaga_ids) ?: 0);
$vaga = $vaga_nid ? \Drupal::entityTypeManager()->getStorage('node')->load($vaga_nid) : NULL;
if ($vaga instanceof NodeInterface && $candidato instanceof UserInterface) {
  \Drupal::service('custom_candidaturas.manager')->notificarModeradores($vaga, (int) $candidato->id());
  echo "[OK] notificarModeradores() chamado para vaga nid {$vaga_nid}\n";
}
else {
  $params_cand = [
    'candidato_nome' => $candidato_nome,
    'vaga_titulo' => 'Vaga teste local',
    'vaga_url' => 'http://localhost:8082/painel/moderador/candidaturas',
    'tem_empresa' => FALSE,
    'site_name' => (string) \Drupal::config('system.site')->get('name'),
  ];
  $ok2 = $mail->mail('custom_candidaturas', 'nova_candidatura_moderadores', $to, $lang, $params_cand);
  echo ($ok2['result'] ?? FALSE) ? "[OK] Mail nova_candidatura_moderadores (fallback)\n" : "[FALHA] Mail nova_candidatura_moderadores\n";
}

// 3) Confirmação ao estudante (redirecionada pelo hook_mail_alter local).
if ($candidato instanceof UserInterface && $candidato->getEmail()) {
  $ok3 = $mail->mail(
    'custom_panel',
    'candidatura_confirmacao',
    $candidato->getEmail(),
    $lang,
    [
      'candidato_nome' => $candidato_nome,
      'vaga_titulo' => $vaga instanceof NodeInterface ? $vaga->label() : 'Vaga teste',
      'vaga_url' => $vaga instanceof NodeInterface ? custom_configs_mail_absolute_url($vaga->toUrl('canonical')) : 'http://localhost:8082/vagas',
    ]
  );
  echo ($ok3['result'] ?? FALSE) ? "[OK] Mail candidatura_confirmacao (origem: {$candidato->getEmail()})\n" : "[FALHA] Mail candidatura_confirmacao\n";
}

echo "\nConfira dieps1.0@gmail.com: assuntos com [LOCAL] e textos 'Novo cadastro no site' vs 'Nova candidatura'.\n";