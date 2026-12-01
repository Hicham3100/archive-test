param(
    [string]$PrimaryRoot = 'C:\xampp\backups\archive-test-auto',
    [string]$SecondaryRoot = 'C:\GED-Sauvegardes',
    [string]$Database = 'id_antique',
    [string]$MysqlDump = 'C:\xampp\mysql\bin\mysqldump.exe',
    [string]$AppRoot = 'C:\xampp\htdocs\archive-test'
)

$ErrorActionPreference = 'Stop'
$timestamp = Get-Date -Format 'yyyyMMdd_HHmmss'
$backupRoot = Join-Path $PrimaryRoot $timestamp
New-Item -ItemType Directory -Path $backupRoot -Force | Out-Null

try {
    $sql = Join-Path $backupRoot 'id_antique.sql'
    & $MysqlDump -u root --routines --events --triggers --single-transaction $Database -r $sql
    if ($LASTEXITCODE -ne 0) { throw "Dump MySQL échoué: $LASTEXITCODE" }

    $filesZip = Join-Path $backupRoot 'files.zip'
    Compress-Archive -LiteralPath (Get-ChildItem -LiteralPath $AppRoot -Force | Select-Object -ExpandProperty FullName) -DestinationPath $filesZip -CompressionLevel Optimal -Force

    $sqlHash = (Get-FileHash -LiteralPath $sql -Algorithm SHA256).Hash
    $zipHash = (Get-FileHash -LiteralPath $filesZip -Algorithm SHA256).Hash

    $manifest = @(
        "timestamp=$timestamp"
        "database=$Database"
        "sql=$sql"
        "files=$filesZip"
        "sql_sha256=$sqlHash"
        "files_sha256=$zipHash"
    ) -join "`r`n"
    Set-Content -LiteralPath (Join-Path $backupRoot 'manifest.txt') -Value $manifest -Encoding UTF8

    if (-not (Test-Path $SecondaryRoot)) { New-Item -ItemType Directory -Path $SecondaryRoot -Force | Out-Null }
    Copy-Item -LiteralPath $backupRoot -Destination $SecondaryRoot -Recurse -Force

    Write-Output "OK $backupRoot"
} catch {
    Write-Error $_.Exception.Message
    exit 1
}
