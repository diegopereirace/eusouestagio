<#
.SYNOPSIS
  Valida notificações de e-mail 083 no Docker local (cadastro, candidatura, confirmação).

.DESCRIPTION
  Pré-requisitos: docker compose up -d; EUSOU_LOCAL_MAIL_REROUTE e SMTP no .env;
  opcional ./scripts/test-smtp-local.ps1 antes.

  Dispara os templates sem criar usuário/vaga novos (usa dados do dump).
#>
[CmdletBinding()]
param(
    [string]$ContainerName = 'eusouestagio-drupal'
)

$ErrorActionPreference = 'Stop'
$repoRoot = Split-Path -Parent $PSScriptRoot
$port = '8082'
$envFile = Join-Path $repoRoot '.env'
if (Test-Path $envFile) {
    Get-Content $envFile | ForEach-Object {
        if ($_ -match '^\s*DRUPAL_HTTP_PORT\s*=\s*(\d+)') { $port = $Matches[1] }
        if ($_ -match '^\s*EUSOU_LOCAL_MAIL_REROUTE\s*=\s*(\S+)') { $script:Reroute = $Matches[1] }
    }
}
if (-not $script:Reroute) { $script:Reroute = 'dieps1.0@gmail.com' }

Write-Host "==> SMTP básico..." -ForegroundColor Cyan
& (Join-Path $PSScriptRoot 'test-smtp-local.ps1') -To $script:Reroute -ContainerName $ContainerName

Write-Host ""
Write-Host "==> Alertas operacionais (083)..." -ForegroundColor Cyan
docker exec -e "EUSOU_LOCAL_MAIL_REROUTE=$($script:Reroute)" $ContainerName `
  php vendor/drush/drush/drush.php php:script scripts/drush-eval/test-notification-mails-local.php

Write-Host ""
Write-Host "==> Watchdog (custom_notifications / custom_candidaturas / mail):" -ForegroundColor DarkGray
docker exec $ContainerName php vendor/drush/drush/drush.php watchdog:show --count=8 --filter=custom_notifications 2>$null
docker exec $ContainerName php vendor/drush/drush/drush.php watchdog:show --count=8 --filter=custom_candidaturas 2>$null