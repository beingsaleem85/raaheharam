# Marvelous Travel Services — Master Automated Quality & Regression Runner
$ErrorActionPreference = "Stop"

$phpPath = "D:\xamp\php\php.exe"
if (!(Test-Path $phpPath)) {
    $phpPath = "php"
}

Write-Host "=========================================================="
Write-Host "  MTS Autonomous Verification Runner"
Write-Host "=========================================================="

# 1. PHP Linting across all PHP files
Write-Host "[1/4] Running PHP Syntax Check (php -l)..."
$phpFiles = Get-ChildItem -Path . -Recurse -Include *.php | Where-Object { $_.FullName -notmatch "node_modules|backups" }
$lintFailures = 0

foreach ($file in $phpFiles) {
    $out = & $phpPath -l $file.FullName 2>&1
    if ($LASTEXITCODE -ne 0) {
        Write-Host "  SYNTAX ERROR in $($file.FullName): $out"
        $lintFailures++
    }
}

if ($lintFailures -gt 0) {
    Write-Host "PHP Linting failed with $lintFailures error(s)."
    exit 1
}
Write-Host "  All $($phpFiles.Count) PHP files passed syntax check."

# 2. Content Audit
Write-Host "[2/4] Running Content and Metadata Audit..."
& $phpPath tools/content-audit.php
if ($LASTEXITCODE -ne 0) {
    Write-Host "Content audit failed."
    exit 1
}

# 3. HTTP Routes & Security Blocks
Write-Host "[3/4] Running HTTP Route and Security Tests..."
& $phpPath tools/route-test.php
if ($LASTEXITCODE -ne 0) {
    Write-Host "Route testing failed."
    exit 1
}

# 4. Browser Headless Chrome Visual & Interactive Test
Write-Host "[4/4] Running Headless Chrome Browser and Overflow Audit..."
node tools/browser-test.js
if ($LASTEXITCODE -ne 0) {
    Write-Host "Browser audit failed."
    exit 1
}

Write-Host "=========================================================="
Write-Host "  ALL SUITES PASSED CLEANLY (100% GREEN)"
Write-Host "=========================================================="
exit 0
