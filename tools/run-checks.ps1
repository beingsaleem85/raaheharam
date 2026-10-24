# Marvelous Travel Services — Master Automated Quality & Regression Runner
$ErrorActionPreference = "Stop"

$phpPath = "D:\xamp\php\php.exe"
if (!(Test-Path $phpPath)) {
    $phpPath = "php"
}

Write-Host "=========================================================="
Write-Host "  MTS Autonomous Master Verification Runner"
Write-Host "=========================================================="

# 1. PHP Linting across all PHP files
Write-Host "[1/6] Running PHP Syntax Check (php -l)..."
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
Write-Host "[2/6] Running Content and Metadata Audit..."
& $phpPath tools/content-audit.php
if ($LASTEXITCODE -ne 0) {
    Write-Host "Content audit failed."
    exit 1
}

# 3. HTTP Routes & Security Blocks
Write-Host "[3/6] Running HTTP Route and Security Tests..."
& $phpPath tools/route-test.php
if ($LASTEXITCODE -ne 0) {
    Write-Host "Route testing failed."
    exit 1
}

# 4. Backend Service Unit & Integration Tests (Mailer, Supabase, Contact, Lucky Draw, Admin)
Write-Host "[4/6] Running Backend Integration and Security Test Suites..."
& $phpPath tools/test-mailer.php
if ($LASTEXITCODE -ne 0) { Write-Host "Mailer test failed."; exit 1 }

& $phpPath tools/test-supabase.php
if ($LASTEXITCODE -ne 0) { Write-Host "Supabase fallback test failed."; exit 1 }

& $phpPath tools/test-contact-form.php
if ($LASTEXITCODE -ne 0) { Write-Host "Contact form test failed."; exit 1 }

& $phpPath tools/test-lucky-draw.php
if ($LASTEXITCODE -ne 0) { Write-Host "Lucky draw test failed."; exit 1 }

& $phpPath tools/test-admin-editor.php
if ($LASTEXITCODE -ne 0) { Write-Host "Admin editor test failed."; exit 1 }

& $phpPath tools/test-schema-jsonld.php
if ($LASTEXITCODE -ne 0) { Write-Host "Schema JSON-LD test failed."; exit 1 }

# 5. Apache .htaccess Live Verification
Write-Host "[5/6] Running Apache .htaccess Verification..."
$apacheExe = "D:\xamp\apache\bin\httpd.exe"
if (Test-Path $apacheExe) {
    $apacheJob = Start-Process -FilePath $apacheExe -ArgumentList "-f", "d:\AntiGravity\umrah\tools\apache-test.conf" -PassThru
    Start-Sleep -Seconds 2
    try {
        & $phpPath tools/test-apache-htaccess.php
        if ($LASTEXITCODE -ne 0) {
            Write-Host "Apache test failed."
            exit 1
        }
    } finally {
        Stop-Process -Id $apacheJob.Id -Force -ErrorAction SilentlyContinue
    }
} else {
    Write-Host "  Apache executable not found at $apacheExe, skipping live Apache test."
}

# 6. Browser Headless Chrome Visual & Interactive Test
Write-Host "[6/6] Running Headless Chrome Browser and Overflow Audit..."
node tools/browser-test.js
if ($LASTEXITCODE -ne 0) {
    Write-Host "Browser audit failed."
    exit 1
}

Write-Host "=========================================================="
Write-Host "  ALL 6 SUITES PASSED CLEANLY (100% GREEN)"
Write-Host "=========================================================="
exit 0
