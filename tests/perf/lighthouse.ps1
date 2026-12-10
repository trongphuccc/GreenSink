# Đo PC-02 (LCP Mobile <= 2,5 s) bằng Lighthouse CLI – cùng engine với PageSpeed Insights (PSI không truy cập được localhost).
# Preset mặc định của Lighthouse = Mobile (Moto G Power giả lập, throttling mô phỏng 4G chậm + CPU x4), chỉ hạng mục Performance.
# Chạy: powershell -ExecutionPolicy Bypass -File tests\perf\lighthouse.ps1 [-Runs 3]
# Kết quả: tests\perf\<trang>-<lần>.report.json + tests\perf\summary.json + tests\perf\summary.md (lấy lần có LCP trung vị).
param([int]$Runs = 3)
$ErrorActionPreference = 'Stop'
$root = Resolve-Path "$PSScriptRoot\..\.."
$lh = Join-Path $root 'frontend\node_modules\.bin\lighthouse.cmd'
if (-not (Test-Path $lh)) { throw "Chưa có Lighthouse: cd frontend; npm ci" }
$pages = [ordered]@{
  'home'    = 'http://localhost/greensink/'
  'category' = 'http://localhost/greensink/danh-muc/bon-cau/'
  'product' = 'http://localhost/greensink/san-pham/bon-cau-mot-khoi-toto-gs-bc101/'
}
$rows = @()
foreach ($name in $pages.Keys) {
  $runsData = @()
  for ($i = 1; $i -le $Runs; $i++) {
    $out = Join-Path $PSScriptRoot "$name-$i.report.json"
    & $lh $pages[$name] --only-categories=performance --output=json --output-path="$out" --quiet `
      --chrome-flags="--headless=new --no-first-run" --locale=vi | Out-Null
    if ($LASTEXITCODE -ne 0) { throw "Lighthouse lỗi ở $name lần $i" }
    $r = Get-Content $out -Raw -Encoding UTF8 | ConvertFrom-Json
    $a = $r.audits
    $runsData += [pscustomobject]@{
      page = $name; url = $pages[$name]; run = $i
      score = [math]::Round($r.categories.performance.score * 100)
      lcp_s = [math]::Round($a.'largest-contentful-paint'.numericValue / 1000, 2)
      fcp_s = [math]::Round($a.'first-contentful-paint'.numericValue / 1000, 2)
      cls = [math]::Round($a.'cumulative-layout-shift'.numericValue, 3)
      tbt_ms = [math]::Round($a.'total-blocking-time'.numericValue)
      lcp_element = ($a.'lcp-breakdown-insight'.details.items | Where-Object { $_.type -eq 'node' } | Select-Object -First 1).selector
      lighthouse = $r.lighthouseVersion; form = $r.configSettings.formFactor; throttling = $r.configSettings.throttlingMethod
      report = "tests/perf/$name-$i.report.json"
    }
    Write-Host ("{0} lần {1}: LCP {2}s · CLS {3} · TBT {4}ms · điểm {5}" -f $name, $i, $runsData[-1].lcp_s, $runsData[-1].cls, $runsData[-1].tbt_ms, $runsData[-1].score)
  }
  $median = ($runsData | Sort-Object lcp_s)[[math]::Floor(($runsData.Count - 1) / 2)]
  $median | Add-Member -NotePropertyName pass -NotePropertyValue ($median.lcp_s -le 2.5)
  $rows += $median
}
$rows | ConvertTo-Json -Depth 4 | Set-Content (Join-Path $PSScriptRoot 'summary.json') -Encoding UTF8
$stamp = Get-Date -Format 'dd/MM/yyyy HH:mm'
$md = @("# PC-02 – Lighthouse Mobile ($stamp)", '',
  "Lighthouse $($rows[0].lighthouse), formFactor=$($rows[0].form), throttling=$($rows[0].throttling) (cùng engine PSI; PSI không truy cập localhost). Trung vị LCP của $Runs lần đo/trang.", '',
  '| Trang | URL | LCP (s) | CLS | TBT (ms) | Điểm Performance | Phần tử LCP | PC-02 (LCP ≤ 2,5 s) |',
  '|---|---|---|---|---|---|---|---|')
foreach ($r in $rows) {
  $el = ($r.lcp_element -replace '\|', '\|' -replace '\s+', ' ')
  if ($el.Length -gt 90) { $el = $el.Substring(0, 90) + '…' }
  $md += "| $($r.page) | $($r.url) | $($r.lcp_s) | $($r.cls) | $($r.tbt_ms) | $($r.score) | ``$el`` | $(if ($r.pass) { 'Đạt' } else { 'Không đạt' }) |"
}
$md -join "`n" | Set-Content (Join-Path $PSScriptRoot 'summary.md') -Encoding UTF8
Write-Host ($md -join "`n")
if ($rows | Where-Object { -not $_.pass }) { exit 1 }
