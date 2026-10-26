# Marvelous Travel Services — Master Automated Quality & Regression Runner
$ErrorActionPreference = "Stop"

# Guard: Refuse to start if another run-checks process or conflicting port listeners are active
$conflictingPorts = @(8001, 8085, 8086, 8087)
$activeListeners = @()
$netstatOut = netstat -ano
foreach ($port in $conflictingPorts) {
    if ($netstatOut -match "127\.0\.0\.1:$port\s+.*LISTENING") {
        $activeListeners += $port
    }
}
if ($activeListeners.Count -gt 0) {
    Write-Host ("ERROR: Conflicting port listener(s) active on port(s): " + ($activeListeners -join ', ') + ". Aborting run-checks.")
    exit 1
}

$currentPid = $PID
$myParentPid = (Get-CimInstance Win32_Process -Filter "ProcessId = $currentPid" -ErrorAction SilentlyContinue).ParentProcessId
$otherRunners = Get-CimInstance Win32_Process -Filter "Name = 'powershell.exe'" -ErrorAction SilentlyContinue | Where-Object {
    $_.ProcessId -ne $currentPid -and $_.ProcessId -ne $myParentPid -and $_.CommandLine -match "run-checks\.ps1"
}
if ($otherRunners) {
    $rPids = ($otherRunners | ForEach-Object { $_.ProcessId }) -join ', '
    Write-Host ("ERROR: Another run-checks.ps1 process is already running (PID: " + $rPids + "). Aborting.")
    exit 1
}

$phpPath = "D:\xamp\php\php.exe"
if (!(Test-Path $phpPath)) {
    $phpPath = "php"
}

Write-Host "=========================================================="
Write-Host "  MTS Autonomous Master Verification Runner"
Write-Host "=========================================================="

$TOTAL_SUITES = 16

# 1. PHP Linting across all PHP files
Write-Host "[1/$TOTAL_SUITES] Running PHP Syntax Check (php -l)..."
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

# 2. Fact Subject Noun Audit & Negative Classifier Self-Tests
Write-Host "[2/$TOTAL_SUITES] Running Fact Subject Noun & Classifier Audit..."
python tools/test-fact-subjects.py
if ($LASTEXITCODE -ne 0) {
    Write-Host "Fact subject noun audit failed."
    exit 1
}

# 3. Content Audit & SAR Amount Rules
Write-Host "[3/$TOTAL_SUITES] Running Content and Metadata Audit..."
& $phpPath tools/content-audit.php
if ($LASTEXITCODE -ne 0) {
    Write-Host "Content audit failed."
    exit 1
}

# 4. Rendered Public HTML Linter
Write-Host "[4/$TOTAL_SUITES] Running Rendered Public HTML Linter..."
& $phpPath tools/lint-render.php
if ($LASTEXITCODE -ne 0) {
    Write-Host "Rendered HTML linter failed."
    exit 1
}

# 5. Clock and Timezone Synchronization
Write-Host "[5/$TOTAL_SUITES] Running Clock & Timezone Synchronization Suite..."
python tools/test-clock-sync.py
if ($LASTEXITCODE -ne 0) {
    Write-Host "Clock sync audit failed."
    exit 1
}

# 6. Generated Documents Staleness Audit
Write-Host "[6/$TOTAL_SUITES] Running Generated Documents Staleness Suite..."
python tools/test_generated_docs_staleness.py
if ($LASTEXITCODE -ne 0) {
    Write-Host "Generated documents staleness check failed."
    exit 1
}

# 7. Pre-Launch Gate Test Harness
Write-Host "[7/$TOTAL_SUITES] Running Pre-Launch Gate Test Harness..."
& $phpPath tools/test-gate.php
if ($LASTEXITCODE -ne 0) {
    Write-Host "Gate test harness failed."
    exit 1
}

# Start local PHP server on port 8000 for route and browser tests
$serverJob = Start-Process -FilePath $phpPath -ArgumentList "-S", "127.0.0.1:8000", "-t", "public_html", "public_html/index.php" -PassThru
Start-Sleep -Seconds 2

try {
    # 8. HTTP Routes & Security Blocks
    Write-Host "[8/$TOTAL_SUITES] Running HTTP Route and Security Tests..."
    & $phpPath tools/route-test.php "http://127.0.0.1:8000"
    if ($LASTEXITCODE -ne 0) {
        Write-Host "Route testing failed."
        exit 1
    }

    # 9. Backend Service Unit & Integration Tests (Mailer, Supabase, Contact, Lucky Draw, Admin)
    Write-Host "[9/$TOTAL_SUITES] Running Backend Integration and Security Test Suites..."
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

    # 10. Admin Provisioning Routes (Route A & Route B)
    Write-Host "[10/$TOTAL_SUITES] Running Admin Provisioning Routes Suite (Route A & B)..."
    python tools/test_admin_provisioning_routes.py
    if ($LASTEXITCODE -ne 0) {
        Write-Host "Admin provisioning routes test failed."
        exit 1
    }

    # 11. Deploy Package Zero-Byte & $2y$ Secret Leak Scan (Fresh Isolated Build)
    Write-Host "[11/$TOTAL_SUITES] Running Deploy Package Integrity & Secret Leak Scanner..."
    $testZipPath = "$env:TEMP\mts-deploy-check-suite.zip"
    & $phpPath tools/make-deploy-package.php --output="$testZipPath"
    if ($LASTEXITCODE -ne 0) {
        Write-Host "Deploy packaging failed."
        exit 1
    }
    try {
        & $phpPath tools/test_deploy_serve.php --zip="$testZipPath"
        if ($LASTEXITCODE -ne 0) {
            Write-Host "Deploy package test failed."
            exit 1
        }
    } finally {
        if (Test-Path "$testZipPath") {
            Remove-Item -Force "$testZipPath"
        }
    }

    # 12. Apache .htaccess Live Verification (Port 8085)
    Write-Host "[12/$TOTAL_SUITES] Running Apache .htaccess Verification..."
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

    # 13. Apache Dual Deployment Modes (Ports 8086 & 8087)
    Write-Host "[13/$TOTAL_SUITES] Running Apache Dual Deployment Modes (Option A & None)..."
    if (Test-Path $apacheExe) {
        & $phpPath tools/test-apache-deploy-modes.php
        if ($LASTEXITCODE -ne 0) {
            Write-Host "Apache deploy modes test failed."
            exit 1
        }
    } else {
        Write-Host "  Apache executable not found, skipping Apache deploy modes test."
    }

    # 14. Browser Headless Chrome Visual & Interactive Test
    Write-Host "[14/$TOTAL_SUITES] Running Headless Chrome Browser and Overflow Audit..."
    node tools/browser-test.js
    if ($LASTEXITCODE -ne 0) {
        Write-Host "Browser audit failed."
        exit 1
    }

    # 15. Documentation & Storage Format Linter
    Write-Host "[15/$TOTAL_SUITES] Running Documentation & Store Linter..."
    python tools/lint_docs.py
    if ($LASTEXITCODE -ne 0) {
        Write-Host "Documentation linter failed."
        exit 1
    }

    # 16. Hand-Written Documentation Truth & Store Synchronization Suite
    Write-Host "[16/$TOTAL_SUITES] Running Hand-Written Documentation Truth Suite..."
    python tools/test_hand_docs.py
    if ($LASTEXITCODE -ne 0) {
        Write-Host "Hand-written documentation truth suite failed."
        exit 1
    }
} finally {
    Stop-Process -Id $serverJob.Id -Force -ErrorAction SilentlyContinue
}

Write-Host "=========================================================="
Write-Host "  ALL $TOTAL_SUITES SUITES PASSED CLEANLY (done)"
Write-Host "=========================================================="
exit 0
