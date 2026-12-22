[CmdletBinding()]
param([string] $Database = 'santap_team_demo')

. (Join-Path $PSScriptRoot 'demo-common.ps1')
$payload = $null
try {
    $payload = Get-DemoInput $Database
    Show-DemoResult (Invoke-DemoKit $payload 'inspect')
    Write-Host 'HENTIKAN artisan serve, queue worker, scheduler, dan semua penulisan ke database kit sebelum reset.'
    Write-Host "SEMUA data rekaman pada $Database akan dihapus dan diganti baseline. Sesi login akan dihapus."
    Write-Host 'Schema, database lain, .env, dan file upload tidak dihapus. Tidak ada pemulihan hasil rekaman melalui kit.'
    $answer = Read-Host "Ketik RESET $Database untuk melanjutkan; input lain membatalkan"
    if ($answer -cne "RESET $Database") {
        Write-Host 'Reset dibatalkan. Data tidak diubah.'
        return
    }
    $payload.confirmation = $answer
    Set-DemoPassword $payload
    Show-DemoResult (Invoke-DemoKit $payload 'reset')
    Show-DemoResult (Invoke-DemoKit $payload 'verify')
    Write-Host 'Baseline siap. Jalankan kembali php artisan serve dan login ulang.'
} finally {
    if ($null -ne $payload) { $payload.Clear() }
}
