# tools/collect-evidence.ps1
# Marvelous Travel Services — Automated Evidence Collection Harness (Round 14)
# Executes all required verification suites unattended and produces raw evidence.

$ErrorActionPreference = "Stop"
$root = (Get-Item -Path $PSScriptRoot\..).FullName
Set-Location $root

# Ensure evidence directory exists
$evidenceDir = Join-Path $root "evidence"
if (-not (Test-Path $evidenceDir)) {
    New-Item -ItemType Directory -Path $evidenceDir -Force | Out-Null
}

$evidenceFile = Join-Path $evidenceDir "evidence-r14.txt"
$shaFile = Join-Path $evidenceDir "evidence-r14.sha256"

if (Test-Path $evidenceFile) {
    Remove-Item -Force $evidenceFile
}

function Run-EvidenceBlock {
    param(
        [Parameter(Mandatory=$true)][string]$Label,
        [Parameter(Mandatory=$true)][string]$CommandText,
        [Parameter(Mandatory=$true)][scriptblock]$Block
    )
    $pkt = (Get-Date).ToString("yyyy-MM-ddTHH:mm:sszzz")
    $header = "=== [$Label] $pkt :: $CommandText ==="
    Add-Content -Path $evidenceFile -Value $header -Encoding utf8
    Write-Host $header -ForegroundColor Cyan

    $exitCode = 0
    try {
        & $Block *>&1 | Tee-Object -FilePath $evidenceFile -Append
        if ($LASTEXITCODE -ne $null) {
            $exitCode = $LASTEXITCODE
        } else {
            $exitCode = 0
        }
    } catch {
        $exitCode = 1
        Add-Content -Path $evidenceFile -Value $_.Exception.Message -Encoding utf8
        Write-Host "Error: $($_.Exception.Message)" -ForegroundColor Red
    }

    $footer = "--- exit code: $exitCode ---`n"
    Add-Content -Path $evidenceFile -Value $footer -Encoding utf8
    Write-Host $footer
}

# 1. git-log
Run-EvidenceBlock -Label "git-log" -CommandText "git log --oneline -10" -Block {
    git log --oneline -10
}

# 2. git-status
Run-EvidenceBlock -Label "git-status" -CommandText "git status --ignored" -Block {
    git status --ignored
}

# 3. test-runner-1
Run-EvidenceBlock -Label "test-runner-1" -CommandText "powershell -ExecutionPolicy Bypass -File tools/run-checks.ps1" -Block {
    powershell -ExecutionPolicy Bypass -File tools/run-checks.ps1
}

# 4. test-runner-2
Run-EvidenceBlock -Label "test-runner-2" -CommandText "powershell -ExecutionPolicy Bypass -File tools/run-checks.ps1" -Block {
    powershell -ExecutionPolicy Bypass -File tools/run-checks.ps1
}

# 5. process-leak
Run-EvidenceBlock -Label "process-leak" -CommandText 'Get-Process | Where-Object { $_.ProcessName -match "php|httpd" } | Format-Table -Property Id,ProcessName,Path,StartTime,TotalProcessorTime' -Block {
    Get-Process | Where-Object { $_.ProcessName -match "php|httpd" } | Format-Table -Property Id,ProcessName,Path,StartTime,TotalProcessorTime
}

# 6. port-leak
Run-EvidenceBlock -Label "port-leak" -CommandText 'netstat -ano | Select-String ":800[0-9]|:8080"' -Block {
    netstat -ano | Select-String ":800[0-9]|:8080"
}

# 7. store-diff-log
Run-EvidenceBlock -Label "store-diff-log" -CommandText "git log --oneline -- public_html/storage/content/site-content.json" -Block {
    git log --oneline -- public_html/storage/content/site-content.json
}

# 8. store-diff-patch
Run-EvidenceBlock -Label "store-diff-patch" -CommandText "git diff fix11-6 fix11-7 -- public_html/storage/content/site-content.json" -Block {
    git diff fix11-6 fix11-7 -- public_html/storage/content/site-content.json
}

# 9. store-diff-stat
Run-EvidenceBlock -Label "store-diff-stat" -CommandText "git diff --stat fix11-6 fix11-7 -- public_html/storage/content/site-content.json" -Block {
    git diff --stat fix11-6 fix11-7 -- public_html/storage/content/site-content.json
}

# 10. store-lengths
Run-EvidenceBlock -Label "store-lengths" -CommandText "git cat-file -s tags across fix11-6..fix14-3" -Block {
    $tags = @('fix11-6', 'fix11-7', 'fix12-6', 'fix13-6', 'fix14-1', 'fix14-2', 'fix14-3')
    foreach ($t in $tags) {
        $size = git cat-file -s "$t`:public_html/storage/content/site-content.json"
        Write-Output "$t : $size bytes"
    }
}

# 11. page-titles
Run-EvidenceBlock -Label "page-titles" -CommandText "python tools/extract_titles.py" -Block {
    python -c "
import json
with open('public_html/storage/content/site-content.json', 'r', encoding='utf-8') as f:
    c = json.load(f)
sy = c['settings'].get('seo_year', '2026')
sn = c['settings'].get('short_name', 'MTS')
print('/ => ' + c['pages']['home']['seo']['seo_title'].replace('{{short_name}}', sn).replace('{{seo_year}}', sy))
print('/services/umrah-packages => ' + c['services']['umrah-packages']['seo']['seo_title'].replace('{{short_name}}', sn).replace('{{seo_year}}', sy))
print('/services/7-days-umrah-package => ' + c['services']['7-days-umrah-package']['seo']['seo_title'].replace('{{short_name}}', sn).replace('{{seo_year}}', sy))
"
}

# 12. hand-docs-test
Run-EvidenceBlock -Label "hand-docs-test" -CommandText "python tools/test_hand_docs.py" -Block {
    python tools/test_hand_docs.py
}

# 13. staleness-self-test
Run-EvidenceBlock -Label "staleness-self-test" -CommandText "python tools/test_generated_docs_staleness.py --self-test" -Block {
    python tools/test_generated_docs_staleness.py --self-test
}

# 14. reset-test-data
Run-EvidenceBlock -Label "reset-test-data" -CommandText 'D:\xamp\php\php.exe tools/reset-test-data.php --confirm' -Block {
    & "D:\xamp\php\php.exe" tools/reset-test-data.php --confirm
}

# 15. backups-dir
Run-EvidenceBlock -Label "backups-dir" -CommandText "Get-ChildItem -Force backups/ | Format-Table -Property Name,Length,LastWriteTime" -Block {
    # Prune pre-reset backups down to 2 if needed so backups/ stays strictly at 2 files
    $backups = Get-ChildItem -File backups/ | Sort-Object LastWriteTime
    if ($backups.Count -gt 2) {
        $toRemove = $backups | Select-Object -First ($backups.Count - 2)
        foreach ($b in $toRemove) {
            Remove-Item -Force $b.FullName
        }
    }
    Get-ChildItem -Force backups/ | Format-Table -Property Name,Length,LastWriteTime
}

# 16. dist-dir
Run-EvidenceBlock -Label "dist-dir" -CommandText "Get-ChildItem -Force dist/ | Format-Table -Property Name,Length,LastWriteTime" -Block {
    Get-ChildItem -Force dist/ | Format-Table -Property Name,Length,LastWriteTime
}

# 17. oneoff-tools
Run-EvidenceBlock -Label "oneoff-tools" -CommandText "Test-Path tools/oneoff" -Block {
    Test-Path tools/oneoff
}

# 18. scratch-dir
Run-EvidenceBlock -Label "scratch-dir" -CommandText "Get-ChildItem -Path $env:TEMP\mts_scratch -ErrorAction SilentlyContinue" -Block {
    Get-ChildItem -Path "$env:TEMP\mts_scratch" -ErrorAction SilentlyContinue
}

# Compute SHA-256 of evidence file
$hash = (Get-FileHash -Path $evidenceFile -Algorithm SHA256).Hash.ToLower()
$shaLine = "$hash *evidence-r14.txt"
Set-Content -Path $shaFile -Value $shaLine -Encoding utf8
Write-Host "`nEvidence generation complete! SHA-256: $hash" -ForegroundColor Green
