<#
.SYNOPSIS
  Validação local da feature 083 (automático + URLs para o browser).
#>
[CmdletBinding()]
param(
    [string]$ContainerName = 'eusouestagio-drupal',
    [string]$BaseUrl = 'http://localhost:8082'
)

$ErrorActionPreference = 'Stop'
$repoRoot = Split-Path -Parent $PSScriptRoot
$port = '8082'
$envFile = Join-Path $repoRoot '.env'
if (Test-Path $envFile) {
    Get-Content $envFile | ForEach-Object {
        if ($_ -match '^\s*DRUPAL_HTTP_PORT\s*=\s*(\d+)') { $port = $Matches[1] }
    }
}
$BaseUrl = "http://localhost:$port"

Write-Host "==> Checagens Drush (083)..." -ForegroundColor Cyan
$drushOut = docker exec $ContainerName php vendor/drush/drush/drush.php php:script scripts/drush-eval/validate-083-local.php 2>&1 | Out-String
Write-Host $drushOut
if ($drushOut -notmatch 'Todas as checagens passaram') {
    throw 'Falha nas checagens automatizadas.'
}

Write-Host ""
Write-Host "==> Abra no browser (como admin/moderador):" -ForegroundColor Cyan
Write-Host "  $BaseUrl/painel/moderador/candidatos/lista"
Write-Host "  $BaseUrl/painel/moderador/estudantes/14   (exemplo de ficha)"
Write-Host "  $BaseUrl/painel/moderador/candidaturas"
Write-Host ""
Write-Host "==> Login único (admin uid 1):" -ForegroundColor Cyan
docker exec $ContainerName php vendor/drush/drush/drush.php user:login --uri=$BaseUrl --uid=1
Write-Host ""
Write-Host "==> Teste de e-mail (opcional):" -ForegroundColor Cyan
Write-Host "  ./scripts/test-smtp-local.ps1"
Write-Host "  Candidatar em uma vaga logado como candidato; inbox dieps1.0@gmail.com com [LOCAL]"