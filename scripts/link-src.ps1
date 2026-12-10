# Gắn mã nguồn trong C:\GreenSink_Web3D\src vào XAMPP bằng junction (không cần quyền admin).
# node_modules nằm ở C:\GreenSink_Web3D\frontend nên không bao giờ lọt vào htdocs.
param([string]$WpContent = 'C:\xampp\htdocs\greensink\wp-content')

$root  = Split-Path -Parent $PSScriptRoot
$links = @{
    "$WpContent\plugins\greensink-booking" = "$root\src\plugins\greensink-booking"
    "$WpContent\themes\greensink-child"    = "$root\src\themes\greensink-child"
}
foreach ($link in $links.Keys) {
    $target = $links[$link]
    if (Test-Path $link) {
        $item = Get-Item $link -Force
        if ($item.LinkType -eq 'Junction' -and $item.Target -contains $target) { Write-Host "OK  $link"; continue }
        throw "$link đã tồn tại và không phải junction tới $target. Hãy di chuyển nó đi rồi chạy lại."
    }
    New-Item -ItemType Junction -Path $link -Target $target | Out-Null
    Write-Host "NEW $link -> $target"
}
