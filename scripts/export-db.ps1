# Xuất CSDL sạch ra database\greensink.sql bằng mysqldump của XAMPP.
# Bỏ dữ liệu phiên giỏ hàng (wp_woocommerce_sessions) và transient/cache trong wp_options.
# Chạy: powershell -ExecutionPolicy Bypass -File scripts\export-db.ps1
param(
    [string]$MysqlBin = 'C:\xampp\mysql\bin',
    [string]$Php      = 'C:\xampp\php\php.exe',
    [string]$Out      = ''
)
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
if (-not $Out) { $Out = Join-Path $root 'database\greensink.sql' }
$dump = Join-Path $MysqlBin 'mysqldump.exe'
if (-not (Test-Path $dump)) { throw "Không thấy $dump" }

# Đọc tên CSDL / tài khoản từ scripts\setup.env.php (mật khẩu đi qua biến môi trường, không lộ trên dòng lệnh).
$envFile = Join-Path $PSScriptRoot 'setup.env.php'
$json = & $Php -r "echo json_encode(require `$argv[1]);" $envFile
if ($LASTEXITCODE -ne 0) { throw 'Không đọc được setup.env.php' }
$cfg = $json | ConvertFrom-Json
$db  = $cfg.db_name
$env:MYSQL_PWD = [string]$cfg.db_pass

$prefix  = 'wp_'
$noData  = @("${prefix}woocommerce_sessions")
$options = "${prefix}options"
$common  = @("--user=$($cfg.db_user)", '--host=127.0.0.1', '--default-character-set=utf8mb4',
             '--single-transaction', '--skip-dump-date', '--hex-blob', '--add-drop-table', '--routines')

$tmp = Join-Path ([IO.Path]::GetTempPath()) ("gs-dump-" + [guid]::NewGuid())
New-Item -ItemType Directory $tmp | Out-Null
try {
    $parts = @()
    function Invoke-Dump([string]$name, [string[]]$extra) {
        $file = Join-Path $tmp "$name.sql"
        & $dump @common "--result-file=$file" @extra
        if ($LASTEXITCODE -ne 0) { throw "mysqldump lỗi ở phần '$name' (MySQL đã bật trong XAMPP chưa?)" }
        return $file
    }
    $ignore = ($noData + $options) | ForEach-Object { "--ignore-table=$db.$_" }
    $parts += Invoke-Dump 'main' (@($ignore) + $db)
    $parts += Invoke-Dump 'options' @("--where=option_name NOT LIKE '\_transient\_%' AND option_name NOT LIKE '\_site\_transient\_%'", $db, $options)
    $parts += Invoke-Dump 'schema' (@('--no-data', $db) + $noData)

    New-Item -ItemType Directory -Force (Split-Path $Out) | Out-Null
    $w = [IO.File]::Create($Out)
    try {
        $head = [Text.Encoding]::UTF8.GetBytes("-- GreenSink 3D (Nhom 9) - CSDL $db, xuat bang scripts/export-db.ps1`n-- Import: xem docs/INSTALL.md muc 'Nap CSDL co san'`n`n")
        $w.Write($head, 0, $head.Length)
        foreach ($p in $parts) { $b = [IO.File]::ReadAllBytes($p); $w.Write($b, 0, $b.Length) }
    } finally { $w.Close() }
} finally {
    Remove-Item -Recurse -Force $tmp
    Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue
}

$size = (Get-Item $Out).Length
$tables = (Select-String -Path $Out -Pattern '^CREATE TABLE' -SimpleMatch:$false).Count
Write-Host ("OK  {0}  ({1:N0} KB, {2} bảng)" -f $Out, ($size / 1KB), $tables)
