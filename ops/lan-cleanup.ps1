#Requires -RunAsAdministrator
<#
    Убирает всё, что настраивалось для доступа по локальной сети:
    проброс порта, правила файрвола (Windows и Hyper-V), задачу автозапуска.
#>
$ErrorActionPreference = 'Continue'

$Port = 8000
$FwName = "Arhive $Port"
$HyperVName = "ArhiveWsl$Port"
$TaskName = "Arhive LAN 8000"
$OpsDir = "C:\Users\Bhhhh\ArhiveOps"

Write-Host "1. Проброс порта…"
netsh interface portproxy delete v4tov4 listenaddress=0.0.0.0 listenport=$Port | Out-Null
Write-Host "   удалён"

Write-Host "2. Правила файрвола…"
Remove-NetFirewallRule -DisplayName $FwName -ErrorAction SilentlyContinue
Write-Host "   '$FwName'"
if (Get-Command Remove-NetFirewallHyperVRule -ErrorAction SilentlyContinue) {
    Remove-NetFirewallHyperVRule -Name $HyperVName -ErrorAction SilentlyContinue
    Write-Host "   '$HyperVName'"
}

Write-Host "3. Задача автозапуска…"
Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false -ErrorAction SilentlyContinue
Write-Host "   '$TaskName'"

Write-Host "4. Служебная папка…"
if (Test-Path $OpsDir) {
    Remove-Item $OpsDir -Recurse -Force -ErrorAction SilentlyContinue
    Write-Host "   $OpsDir удалена"
}

Write-Host ""
Write-Host "=== Осталось ==="
netsh interface portproxy show v4tov4
Get-NetFirewallRule -DisplayName $FwName -ErrorAction SilentlyContinue | Select-Object DisplayName
Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue | Select-Object TaskName
Write-Host "(пусто = всё убрано)"
