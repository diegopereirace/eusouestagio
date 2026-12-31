<?php

declare(strict_types=1);

namespace Drupal\custom_configs\Mail;

use Drupal\Component\Utility\Html;

/**
 * Miolo HTML dos e-mails. O invólucro (logo, cores, rodapé) fica no tema.
 */
final class MailFragmentBuilder {

  public function __construct(
    private readonly MailAbsoluteUrl $mailAbsoluteUrl,
  ) {}

  /**
   * Grava o fragmento no corpo e marca o e-mail como HTML.
   *
   * O Content-Type text/html evita o filtro de texto puro do Mime Mail.
   * O cabeçalho final (multipart) continua a cargo do formatador.
   *
   * @param array<string, mixed> $message
   * @param string[] $paragraphs
   * @param array<int, array{label?: string, value?: string, mailto?: bool}> $rows
   */
  public function apply(array &$message, string $title, array $paragraphs, array $rows = [], string $cta_url = '', string $cta_label = ''): void {
    $message['headers']['Content-Type'] = 'text/html; charset=UTF-8';
    $message['body'] = [
      $this->build($title, $paragraphs, $rows, $cta_url, $cta_label),
    ];
  }

  /**
   * @param string[] $paragraphs
   * @param array<int, array{label?: string, value?: string, mailto?: bool}> $rows
   */
  public function build(string $title, array $paragraphs, array $rows = [], string $cta_url = '', string $cta_label = ''): string {
    $html = '';
    $title = trim($title);
    if ($title !== '') {
      $html .= '<h1 style="margin:0 0 16px;font-family:Arial,Helvetica,sans-serif;font-size:20px;line-height:1.3;font-weight:700;color:#003060;">'
        . Html::escape($title) . '</h1>';
    }

    foreach ($paragraphs as $paragraph) {
      $paragraph = trim((string) $paragraph);
      if ($paragraph === '') {
        continue;
      }
      $html .= '<p style="margin:0 0 14px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.7;color:#17324d;">'
        . Html::escape($paragraph) . '</p>';
    }

    $rows_html = $this->renderRows($rows);
    if ($rows_html !== '') {
      $html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:6px 0 18px;background-color:#f5f7f8;border:1px solid #e2e8f0;border-radius:8px;">'
        . '<tr><td style="padding:16px 18px;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">'
        . $rows_html
        . '</table></td></tr></table>';
    }

    $url = $this->safeHttpUrl($this->mailAbsoluteUrl->rewrite($cta_url));
    $label = trim($cta_label);
    if ($url !== '' && $label !== '') {
      $url_safe = Html::escape($url);
      $label_safe = Html::escape($label);
      $html .= '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 12px;">'
        . '<tr><td align="center" bgcolor="#ff8a22" style="border-radius:8px;background-color:#ff8a22;">'
        . '<a href="' . $url_safe . '" target="_blank" style="display:inline-block;padding:14px 28px;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:700;line-height:1.2;color:#ffffff;text-decoration:none;border-radius:8px;">'
        . $label_safe . '</a></td></tr></table>';
      $html .= '<p style="margin:0;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.6;color:#667a8f;">'
        . 'Se o botão não abrir, copie este link:<br>'
        . '<a href="' . $url_safe . '" target="_blank" style="color:#003060;text-decoration:underline;word-break:break-all;">'
        . $url_safe . '</a></p>';
    }

    return $html;
  }

  /**
   * @param array<int, array{label?: string, value?: string, mailto?: bool}> $rows
   */
  private function renderRows(array $rows): string {
    $html = '';
    $index = 0;
    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }
      $label = trim((string) ($row['label'] ?? ''));
      $value = trim((string) ($row['value'] ?? ''));
      if ($label === '' || $value === '') {
        continue;
      }
      $padding = $index === 0 ? '0' : '10px 0 0';
      $border = $index === 0 ? '' : 'border-top:1px solid #e2e8f0;';
      $html .= '<tr><td style="padding:' . $padding . ';' . $border . '">'
        . '<span style="font-family:Arial,Helvetica,sans-serif;font-size:11px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#667a8f;">'
        . Html::escape($label) . '</span><br>'
        . '<span style="font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.5;color:#17324d;">'
        . $this->renderValue($value, !empty($row['mailto']))
        . '</span></td></tr>';
      $index++;
    }
    return $html;
  }

  private function renderValue(string $value, bool $mailto): string {
    if ($mailto) {
      $email = $this->safeEmail($value);
      if ($email !== '') {
        $safe = Html::escape($email);
        return '<a href="mailto:' . $safe . '" style="color:#003060;text-decoration:underline;">' . $safe . '</a>';
      }
    }
    return Html::escape($value);
  }

  private function safeHttpUrl(string $url): string {
    $url = trim($url);
    if ($url === '' || preg_match('/[\r\n]/', $url) === 1) {
      return '';
    }
    if (preg_match('#^https?://#i', $url) !== 1) {
      return '';
    }
    return $url;
  }

  private function safeEmail(string $email): string {
    $email = trim($email);
    $valid = filter_var($email, FILTER_VALIDATE_EMAIL);
    return is_string($valid) ? $valid : '';
  }

}
