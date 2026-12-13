#Requires -RunAsAdministrator
<#
    Ставит проброс порта Arhive в автозапуск: при входе в систему
    пересоздаёт portproxy под актуальный IP WSL (он меняется после перезагрузки).
#>
$ErrorActionPreference = 'Stop'

$OpsDir = "C:\Users\Bhhhh\ArhiveOps"
$ScriptPath = Join-Path $OpsDir "lan-access.ps1"
$SourcePath = "\\wsl.localhost\Ubuntu\home\bhhhh\projects\arhive\ops\lan-access.ps1"
$TaskName = "Arhive LAN 8000"
$LogPath = Join-Path $OpsDir "lan-access.log"

New-Item -ItemType Directory -Force -Path $OpsDir | Out-Null
Copy-Item $SourcePath $ScriptPath -Force

$argLine = '-NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -Command "& ''{0}'' *> ''{1}''"' -f $ScriptPath, $LogPath
$action = New-ScheduledTaskAction -Execute "powershell.exe" -Argument $argLine

$trigger = New-ScheduledTaskTrigger -AtLogOn -User "$env:USERDOMAIN\$env:USERNAME"

$principal = New-ScheduledTaskPrincipal -UserId "$env:USERDOMAIN\$env:USERNAME" `
    -LogonType S4U -RunLevel Highest

$settings = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries `
    -StartWhenAvailable -ExecutionTimeLimit (New-TimeSpan -Minutes 5)

Register-ScheduledTask -TaskName $TaskName -Action $action -Trigger $trigger `
    -Principal $principal -Settings $settings -Description "Проброс порта 8000 из WSL в локальную сеть" -Force | Out-Null

Write-Host "Задача '$TaskName' зарегистрирована."
Get-ScheduledTask -TaskName $TaskName | Select-Object TaskName, State | Format-Table -AutoSize
Write-Host "Скрипт: $ScriptPath"
Write-Host "Лог:    $LogPath"
