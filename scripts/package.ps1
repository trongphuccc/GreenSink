# Đóng gói bàn giao: mã nguồn + assets/dist đã build + database/greensink.sql + docs
# + wp-content/uploads của XAMPP (→ database/uploads/ trong zip, là ảnh mà greensink.sql trỏ tới).
# → dist_handover\GreenSink_Nhom9_Handover.zip (đường dẫn trong zip dùng '/', mở được trên mọi HĐH).
# Chạy: powershell -ExecutionPolicy Bypass -File scripts\package.ps1   (thêm -SkipExport để giữ nguyên greensink.sql)
param([switch]$SkipExport, [string]$Uploads = 'C:\xampp\htdocs\greensink\wp-content\uploads')
$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression, System.IO.Compression.FileSystem
$root = Split-Path -Parent $PSScriptRoot

if (-not $SkipExport) {
    & powershell -NoProfile -ExecutionPolicy Bypass -File (Join-Path $PSScriptRoot 'export-db.ps1')
    if ($LASTEXITCODE -ne 0) { throw 'export-db.ps1 thất bại' }
}

# Bắt buộc có để giảng viên chạy được mà không cần Node.js.
$must = @('src\themes\greensink-child\assets\dist\manifest.json', 'database\greensink.sql', 'docs\INSTALL.md')
foreach ($m in $must) { if (-not (Test-Path (Join-Path $root $m))) { throw "Thiếu $m - hãy build/export trước." } }

# Thư mục loại trừ (so theo đường dẫn tương đối, '/' ngăn cách).
$skipDirs  = @('.git', 'frontend/node_modules', '_backup_pre_batch1', 'inputs', 'dist_handover')
$skipNames = @('__pycache__', '.vite')
$skipFiles = @('database/user_images.zip', 'database/missing_real_images_by_sku.zip', 'database/batch7_photo_fixes.zip')  # zip gốc PM (ảnh đã giải nén vào database/seed/images/real/)

$outDir = Join-Path $root 'dist_handover'
$zip    = Join-Path $outDir 'GreenSink_Nhom9_Handover.zip'
New-Item -ItemType Directory -Force $outDir | Out-Null
if (Test-Path $zip) { Remove-Item $zip -Force }

$files = New-Object System.Collections.Generic.List[object]   # @(đường dẫn thật, tên trong zip)
function Add-Dir([string]$base, [string]$dir, [string]$prefix) {
    foreach ($item in Get-ChildItem -LiteralPath $dir -Force) {
        $rel = $item.FullName.Substring($base.Length + 1).Replace('\', '/')
        if ($item.PSIsContainer) {
            if ($skipDirs -contains $rel -or $skipNames -contains $item.Name -or $rel -like 'tests/preview_*') { continue }
            Add-Dir $base $item.FullName $prefix
        } elseif ($skipFiles -notcontains $rel) { $files.Add(@($item.FullName, "$prefix$rel")) }
    }
}
Add-Dir $root $root 'GreenSink_Web3D/'
# Tệp media mà greensink.sql trỏ tới (ảnh sản phẩm/showroom); bỏ log của Woo.
if (-not (Test-Path $Uploads)) { throw "Không thấy $Uploads" }
$skipDirs += 'wc-logs'
Add-Dir $Uploads $Uploads 'GreenSink_Web3D/database/uploads/'

$archive = [IO.Compression.ZipFile]::Open($zip, 'Create')
try {
    foreach ($f in $files) {
        [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, $f[0], $f[1], 'Optimal')
    }
} finally { $archive.Dispose() }

$size = (Get-Item $zip).Length / 1MB
Write-Host ("OK  {0}  ({1} tệp, {2:N1} MB)" -f $zip, $files.Count, $size)
