[CmdletBinding()]
param([string] $Database = 'santap_team_demo')

. (Join-Path $PSScriptRoot 'demo-common.ps1')
$payload = $null
try {
    $payload = Get-DemoInput $Database
    $root = Split-Path -Parent $PSScriptRoot
    if (Test-Path -LiteralPath (Join-Path $root 'public/hot')) {
        throw 'Vite public/hot masih ada. Hentikan Vite dan periksa file hot sebelum memakai build production.'
    }
    Get-Command npm -ErrorAction Stop | Out-Null
    Push-Location $root
    try {
        & npm run build
        if ($LASTEXITCODE -ne 0) { throw 'Build gagal. Database belum dibuat.' }
    } finally { Pop-Location }
    Set-DemoPassword $payload
    Show-DemoResult (Invoke-DemoKit $payload 'setup')
    Show-DemoResult (Invoke-DemoKit $payload 'verify')
    if ($Database -ceq 'santap_team_demo') {
        Write-Host 'Opsional: arahkan .env lokal ke database kit. APP_KEY dan setting lain dipertahankan.'
        Write-Host 'Perubahan hanya DB_CONNECTION/HOST/PORT/DATABASE/USERNAME/PASSWORD. File ini tidak boleh dibagikan.'
        $answer = Read-Host 'Ketik USE santap_team_demo untuk menyetujui; Enter untuk mempertahankan .env'
        if ($answer -ceq 'USE santap_team_demo') {
            $payload.confirmation = $answer
            Show-DemoResult (Invoke-DemoKit $payload 'activate')
            Write-Host 'Jalankan php artisan serve, lalu buka http://127.0.0.1:8000'
        } else { Write-Host '.env tidak diubah. Atur koneksi secara manual sebelum menjalankan aplikasi.' }
    }
} finally {
    if ($null -ne $payload) { $payload.Clear() }
}
