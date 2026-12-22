Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

function Read-DemoSecret([string] $Prompt) {
    $secret = Read-Host $Prompt -AsSecureString
    $pointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secret)
    try { return [Runtime.InteropServices.Marshal]::PtrToStringBSTR($pointer) }
    finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($pointer); $secret.Dispose() }
}

function Get-DemoInput([string] $Database) {
    if ($Database -cnotmatch '^(santap_team_demo|santap_demo_kit_verify_[0-9]{14})$') {
        throw 'Target database ditolak.'
    }
    $root = Split-Path -Parent $PSScriptRoot
    if (!(Test-Path -LiteralPath (Join-Path $root 'vendor/autoload.php'))) {
        throw 'Jalankan composer install sesuai lockfile terlebih dahulu.'
    }
    Get-Command php -ErrorAction Stop | Out-Null
    Write-Host "Target: MySQL 127.0.0.1:3306 / $Database (bukan Dusk)."
    $username = Read-Host 'Username MySQL lokal (gunakan akun dengan hak hanya untuk database demo jika tersedia)'
    if ([string]::IsNullOrWhiteSpace($username)) { throw 'Username wajib diisi.' }
    return @{
        database = $Database; host = '127.0.0.1'; port = 3306
        username = $username; db_password = (Read-DemoSecret 'Password MySQL lokal (boleh kosong sesuai instalasi)')
    }
}

function Set-DemoPassword([hashtable] $Payload) {
    $first = Read-DemoSecret 'Password untuk empat akun demo (minimal 8 karakter; hanya lokal)'
    $second = Read-DemoSecret 'Ulangi password akun demo'
    if ($first.Length -lt 8 -or $first -cne $second) { throw 'Password kurang dari 8 karakter atau konfirmasi berbeda.' }
    $Payload.demo_password = $first
    $first = $null; $second = $null
}

function Invoke-DemoKit([hashtable] $Payload, [string] $Action) {
    $Payload.action = $Action
    $start = New-Object System.Diagnostics.ProcessStartInfo
    $start.FileName = (Get-Command php -ErrorAction Stop).Source
    $start.Arguments = '"' + (Join-Path $PSScriptRoot 'demo-kit.php') + '"'
    $start.WorkingDirectory = Split-Path -Parent $PSScriptRoot
    $start.UseShellExecute = $false
    $start.CreateNoWindow = $true
    $start.RedirectStandardInput = $true
    $start.RedirectStandardOutput = $true
    $start.RedirectStandardError = $true
    $start.StandardOutputEncoding = New-Object System.Text.UTF8Encoding($false)
    $start.StandardErrorEncoding = New-Object System.Text.UTF8Encoding($false)
    $process = New-Object System.Diagnostics.Process
    $process.StartInfo = $start
    try {
        $process.Start() | Out-Null
        $outputTask = $process.StandardOutput.ReadToEndAsync()
        $errorTask = $process.StandardError.ReadToEndAsync()
        # .NET Framework / Windows PowerShell 5.1 has no StandardInputEncoding.
        # Write UTF-8 directly, without a BOM and without console/code-page conversion.
        $inputBytes = [System.Text.Encoding]::UTF8.GetBytes(($Payload | ConvertTo-Json -Compress))
        $process.StandardInput.BaseStream.Write($inputBytes, 0, $inputBytes.Length)
        $process.StandardInput.BaseStream.Flush()
        [Array]::Clear($inputBytes, 0, $inputBytes.Length)
        $process.StandardInput.Close()
        $process.WaitForExit()
        $outputText = $outputTask.GetAwaiter().GetResult()
        $errorText = $errorTask.GetAwaiter().GetResult()
        if ($process.ExitCode -ne 0) { throw "Demo kit berhenti: $errorText" }
        return ($outputText | ConvertFrom-Json)
    } finally { $process.Dispose() }
}

function Show-DemoResult($Result) {
    Write-Host "Berhasil: $($Result.action) / $($Result.database)"
    $Result.counts | Format-List | Out-Host
}
