<#
.SYNOPSIS
  Envia e-mail de teste SMTP no Docker local (módulo smtp, chave smtp-test).
#>
[CmdletBinding()]
param(
    [string]$To = $env:EUSOU_LOCAL_MAIL_REROUTE,
    [string]$ContainerName = 'eusouestagio-drupal'
)

$ErrorActionPreference = 'Stop'
if ([string]::IsNullOrWhiteSpace($To)) {
    $To = $env:EUSOU_LOCAL_ALERT_EMAIL
}
if ([string]::IsNullOrWhiteSpace($To)) {
    $To = 'dieps1.0@gmail.com'
}

$running = docker ps --filter "name=^/${ContainerName}$" --format '{{.Names}}'
if (-not $running) {
    throw "Container '$ContainerName' não está rodando."
}

Write-Host "==> Enviando teste SMTP para $To ..." -ForegroundColor Cyan
docker exec -e "EUSOU_LOCAL_MAIL_REROUTE=$To" $ContainerName php vendor/drush/drush/drush.php php:script scripts/drush-eval/smtp-test-local.php
Write-Host "==> Watchdog (últimas entradas smtp, se houver):" -ForegroundColor DarkGray
docker exec $ContainerName php vendor/drush/drush/drush.php watchdog:show --count=5 --filter=smtp 2>$null | Out-Null