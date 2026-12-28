<#
.SYNOPSIS
  Copia a senha SMTP do active config (dump de produção) para EUSOU_SMTP_PASSWORD no .env local.

.DESCRIPTION
  Só altera o .env se EUSOU_SMTP_PASSWORD ainda não estiver definido ou estiver vazio.
  Não imprime a senha no terminal. Depois rode: docker compose up -d drupal
#>
[CmdletBinding()]
param(
    [string]$ContainerName = 'eusouestagio-drupal'
)

$ErrorActionPreference = 'Stop'
$repoRoot = Split-Path -Parent $PSScriptRoot
$envFile = Join-Path $repoRoot '.env'
if (-not (Test-Path $envFile)) {
    throw ".env não encontrado em $envFile"
}

$content = Get-Content $envFile -Raw
if ($content -match '(?m)^\s*EUSOU_SMTP_PASSWORD\s*=\s*\S') {
    Write-Host "EUSOU_SMTP_PASSWORD já definido no .env; nada a fazer." -ForegroundColor Green
    exit 0
}

$running = docker ps --filter "name=^/${ContainerName}$" --format '{{.Names}}'
if (-not $running) {
    throw "Container '$ContainerName' não está rodando."
}

$pw = docker exec $ContainerName php vendor/drush/drush/drush.php config:get smtp.settings smtp_password --format=string 2>$null
$pw = ($pw | Out-String).Trim()
if ($pw -eq '') {
    throw "Senha SMTP vazia no banco local. Importe o dump de produção ou defina EUSOU_SMTP_PASSWORD manualmente no .env."
}

$line = "EUSOU_SMTP_PASSWORD=$pw"
if ($content -match '(?m)^\s*EUSOU_SMTP_PASSWORD\s*=') {
    $newContent = [regex]::Replace($content, '(?m)^\s*EUSOU_SMTP_PASSWORD\s*=.*$', $line)
}
else {
    $newContent = $content.TrimEnd() + "`r`n`r`n$line`r`n"
}

Set-Content -Path $envFile -Value $newContent -NoNewline
Write-Host "EUSOU_SMTP_PASSWORD gravado no .env (valor oculto). Rode: docker compose up -d drupal" -ForegroundColor Green