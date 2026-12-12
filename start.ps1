# One command to set up and run Taifa Auto Works locally (Windows PowerShell).
#   .\start.ps1          -> http://127.0.0.1:8000
#   .\start.ps1 -Lan     -> also reachable from phones on your Wi-Fi
param([switch]$Lan)
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

if (-not (Get-Command php -ErrorAction SilentlyContinue)) { throw 'PHP 8.4+ is required: winget install PHP.PHP.8.4 (or see README)' }
if (-not (Get-Command composer -ErrorAction SilentlyContinue)) { throw 'Composer is required: https://getcomposer.org/Composer-Setup.exe' }

if (-not (Test-Path .env)) { Copy-Item .env.example .env; Write-Host 'Created .env from .env.example' }
if (-not (Test-Path vendor)) { composer install --no-interaction }
php bin/migrate.php
php bin/seed.php

$hostAddr = '127.0.0.1'
if ($Lan) {
    $hostAddr = '0.0.0.0'
    $ip = (Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.IPAddress -notlike '127.*' -and $_.PrefixOrigin -ne 'WellKnown' } | Select-Object -First 1).IPAddress
    Write-Host "On your phone (same Wi-Fi): http://${ip}:8000"
}
Write-Host 'Taifa Auto Works running at http://127.0.0.1:8000  (Ctrl+C to stop)'
php -S "${hostAddr}:8000" -t public public/index.php
