#Requires -Version 5.1
<#
.SYNOPSIS
    Проброс порта Laravel-приложения из WSL2 в локальную сеть Windows (чек-ап A1).

.DESCRIPTION
    WSL2 живёт за NAT: приложение на 0.0.0.0:8000 внутри WSL снаружи не видно.
    Скрипт создаёт проброс 0.0.0.0:8000 -> <IP WSL>:8000 и правило файрвола.
    IP WSL меняется при перезапуске, поэтому после перезагрузки ПК скрипт нужно
    запустить снова (или поставить в Планировщик задач на «при входе»).

.PARAMETER Remove
    Удалить проброс и правило файрвола.

.PARAMETER Status
    Только показать текущее состояние, ничего не менять.

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File .\lan-access.ps1

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File .\lan-access.ps1 -Status
#>
[CmdletBinding()]
param(
    [switch]$Remove,
    [switch]$Status
)

$ErrorActionPreference = 'Stop'
$Port = 8000
$RuleName = "Arhive $Port"
$Distro = 'Ubuntu'

function Test-Admin {
    $identity = [Security.Principal.WindowsIdentity]::GetCurrent()
    $principal = New-Object Security.Principal.WindowsPrincipal($identity)
    return $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
}

function Get-WslIp {
    $raw = (& wsl.exe -d $Distro -- hostname -I 2>$null) -join ' '
    $ip = ($raw -split '\s+' | Where-Object { $_ -match '^\d+\.\d+\.\d+\.\d+$' } | Select-Object -First 1)
    if (-not $ip) { throw "Не удалось получить IP WSL. Проверьте, что дистрибутив '$Distro' запущен: wsl -d $Distro -- hostname -I" }
    return $ip
}

function Show-Status {
    Write-Host "=== Пробросы портов (portproxy) ===" -ForegroundColor Cyan
    netsh interface portproxy show v4tov4

    Write-Host "`n=== Правило файрвола '$RuleName' ===" -ForegroundColor Cyan
    $rule = Get-NetFirewallRule -DisplayName $RuleName -ErrorAction SilentlyContinue
    if ($rule) {
        $rule | Select-Object DisplayName, Enabled, Direction, Action | Format-Table -AutoSize
    } else {
        Write-Host "правило не создано" -ForegroundColor Yellow
    }

    Write-Host "=== Служба IP Helper (нужна для portproxy) ===" -ForegroundColor Cyan
    $svc = Get-Service iphlpsvc -ErrorAction SilentlyContinue
    if ($svc) {
        Write-Host ("{0} / {1}" -f $svc.Name, $svc.Status)
    } else {
        Write-Host "служба iphlpsvc не найдена" -ForegroundColor Yellow
    }

    Write-Host "`n=== Проверка приложения ===" -ForegroundColor Cyan
    try { $wslIp = Get-WslIp; Write-Host "IP WSL: $wslIp" } catch { Write-Host $_.Exception.Message -ForegroundColor Yellow; $wslIp = $null }

    foreach ($url in @("http://127.0.0.1:$Port/", "http://localhost:$Port/")) {
        try {
            $code = (Invoke-WebRequest -Uri $url -TimeoutSec 4 -UseBasicParsing).StatusCode
            Write-Host ("{0} -> {1}" -f $url, $code) -ForegroundColor Green
        } catch {
            Write-Host ("{0} -> недоступно" -f $url) -ForegroundColor Yellow
        }
    }

    # Берём адрес интерфейса, через который идёт маршрут по умолчанию:
    # иначе первым попадается виртуальный адаптер WSL (192.168.160.1).
    $route = Get-NetRoute -DestinationPrefix '0.0.0.0/0' -ErrorAction SilentlyContinue |
        Sort-Object RouteMetric | Select-Object -First 1
    $lanIp = if ($route) {
        Get-NetIPAddress -AddressFamily IPv4 -InterfaceIndex $route.InterfaceIndex -ErrorAction SilentlyContinue |
            Select-Object -First 1 -ExpandProperty IPAddress
    }

    if ($lanIp) {
        try {
            $code = (Invoke-WebRequest -Uri "http://${lanIp}:$Port/" -TimeoutSec 4 -UseBasicParsing).StatusCode
            Write-Host ("http://{0}:{1}/ -> {2} (с этой машины)" -f $lanIp, $Port, $code) -ForegroundColor Green
        } catch {
            Write-Host ("http://{0}:{1}/ -> недоступно с этой машины" -f $lanIp, $Port) -ForegroundColor Yellow
        }
        Write-Host "`nПроверьте с ДРУГОЙ машины сети: http://${lanIp}:${Port}/" -ForegroundColor Cyan
    }
}

Write-Host "Arhive: доступ по локальной сети (порт $Port)" -ForegroundColor White

if ($Status) {
    Show-Status
    exit 0
}

if (-not (Test-Admin)) {
    Write-Host "Нужны права администратора: запустите PowerShell «от имени администратора»." -ForegroundColor Red
    exit 1
}

if ($Remove) {
    Write-Host "Удаляю проброс на порт $Port…" -ForegroundColor Yellow
    netsh interface portproxy delete v4tov4 listenaddress=0.0.0.0 listenport=$Port | Out-Null

    $rule = Get-NetFirewallRule -DisplayName $RuleName -ErrorAction SilentlyContinue
    if ($rule) {
        Remove-NetFirewallRule -DisplayName $RuleName
        Write-Host "правило файрвола '$RuleName' удалено" -ForegroundColor Yellow
    }

    Show-Status
    exit 0
}

$wslIp = Get-WslIp
Write-Host "IP WSL: $wslIp" -ForegroundColor Cyan

$svc = Get-Service iphlpsvc -ErrorAction SilentlyContinue
if ($svc -and $svc.Status -ne 'Running') {
    Write-Host "Запускаю службу IP Helper…" -ForegroundColor Yellow
    Start-Service iphlpsvc
}

Write-Host "Настраиваю проброс 0.0.0.0:$Port -> ${wslIp}:$Port" -ForegroundColor Cyan
netsh interface portproxy delete v4tov4 listenaddress=0.0.0.0 listenport=$Port 2>$null | Out-Null
netsh interface portproxy add v4tov4 listenaddress=0.0.0.0 listenport=$Port connectaddress=$wslIp connectport=$Port | Out-Null

$rule = Get-NetFirewallRule -DisplayName $RuleName -ErrorAction SilentlyContinue
if (-not $rule) {
    New-NetFirewallRule -DisplayName $RuleName -Direction Inbound -Protocol TCP -LocalPort $Port -Action Allow -Profile Private, Domain | Out-Null
    Write-Host "правило файрвола '$RuleName' создано (профили Private, Domain)" -ForegroundColor Green
} else {
    Write-Host "правило файрвола '$RuleName' уже есть" -ForegroundColor Green
}

Write-Host ""
Show-Status
Write-Host "`nГотово. Если WSL перезапустится, скрипт нужно выполнить заново (IP WSL изменится)." -ForegroundColor Yellow
