# Marvelous Travel Services — Master Automated Quality & Regression Runner
param(
    [switch]$Force = $false
)

$ErrorActionPreference = "Stop"

if ($Force) {
    Write-Host "WARNING: -Force flag supplied. Conflicting listeners and processes will not abort execution."
}

# 1. Guard: Check conflicting port listeners (8001, 8085, 8086, 8087)
$conflictingPorts = @(8001, 8085, 8086, 8087)
$activeListeners = @()
$netstatOut = netstat -ano | Out-String
foreach ($port in $conflictingPorts) {
    $matches = [regex]::Matches($netstatOut, "(?m)^\s*TCP\s+127\.0\.0\.1:$port\s+.*?\s+LISTENING\s+(\d+)\s*$")
    foreach ($m in $matches) {
        $lPid = $m.Groups[1].Value
        $procInfo = Get-CimInstance Win32_Process -Filter "ProcessId = $lPid" -ErrorAction SilentlyContinue
        $cmdLine = if ($procInfo.CommandLine) { $procInfo.CommandLine } else { $procInfo.Name }
        $activeListeners += "Port $port (PID: $lPid - $cmdLine)"
    }
}

if ($activeListeners.Count -gt 0) {
    Write-Host "ERROR: Conflicting port listener(s) active:"
    foreach ($l in $activeListeners) {
        Write-Host "  - $l"
    }
    if (!$Force) {
        Write-Host "Aborting run-checks."
        exit 1
    }
}

# 2. Guard: Check concurrent run-checks processes
$currentPid = $PID
$myParentPid = (Get-CimInstance Win32_Process -Filter "ProcessId = $currentPid" -ErrorAction SilentlyContinue).ParentProcessId
$otherRunners = Get-CimInstance Win32_Process -Filter "Name = 'powershell.exe'" -ErrorAction SilentlyContinue | Where-Object {
    $_.ProcessId -ne $currentPid -and $_.ProcessId -ne $myParentPid -and $_.CommandLine -match "run-checks\.ps1"
}
if ($otherRunners) {
    Write-Host "ERROR: Another run-checks.ps1 process is already running:"
    foreach ($r in $otherRunners) {
        Write-Host "  - PID $($r.ProcessId): $($r.CommandLine)"
    }
    if (!$Force) {
        Write-Host "Aborting run-checks."
        exit 1
    }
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

# 2. Fact Subject Noun & Classifier Audit with Negative Self-Test
Write-Host "[2/$TOTAL_SUITES] Running Fact Subject Noun & Classifier Audit..."
python tools/test-fact-subjects.py
if ($LASTEXITCODE -ne 0) {
    Write-Host "Fact Subject Noun audit failed."
    exit 1
}

# 3. Content and Metadata Audit
Write-Host "[3/$TOTAL_SUITES] Running Content and Metadata Audit..."
& $phpPath tools/content-audit.php
if ($LASTEXITCODE -ne 0) {
    Write-Host "Content and metadata audit failed."
    exit 1
}

# 4. Repetition and Boilerplate Audit
Write-Host "[4/$TOTAL_SUITES] Running Repetition and Boilerplate Audit..."
python tools/generate_repetition_report.py
if ($LASTEXITCODE -ne 0) {
    Write-Host "Repetition report failed."
    exit 1
}

# 5. Pre-Launch Gate Assertion Harness
Write-Host "[5/$TOTAL_SUITES] Running Pre-Launch Gate Assertion Harness..."
& $phpPath tools/test-gate.php
if ($LASTEXITCODE -ne 0) {
    Write-Host "Pre-launch gate test harness failed."
    exit 1
}

# 6. Documentation Content-Hash Staleness Suite
Write-Host "[6/$TOTAL_SUITES] Running Documentation Content-Hash Staleness Suite..."
python tools/test_generated_docs_staleness.py
if ($LASTEXITCODE -ne 0) {
    Write-Host "Documentation staleness suite failed."
    exit 1
}

# 7. Option A Deployment & Directory Layout Verification
Write-Host "[7/$TOTAL_SUITES] Running Option A Deployment & Directory Layout Verification..."
python tools/generate_deploy_layout.py --check
if ($LASTEXITCODE -ne 0) {
    Write-Host "Deploy layout generation failed."
    exit 1
}

# Start local dev server on port 8000 for integration tests
Write-Host "Starting background PHP development server on 127.0.0.1:8000..."
$serverJob = Start-Process -FilePath $phpPath -ArgumentList "-S", "127.0.0.1:8000", "-t", "public_html", "public_html/index.php" -PassThru

# Readiness poll for port 8000 (try every 250ms up to 20s)
$serverReady = $false
$startWait = Get-Date
while (((Get-Date) - $startWait).TotalSeconds -lt 20) {
    $tcpClient = New-Object System.Net.Sockets.TcpClient
    try {
        $asyncResult = $tcpClient.BeginConnect("127.0.0.1", 8000, $null, $null)
        if ($asyncResult.AsyncWaitHandle.WaitOne(250, $false) -and $tcpClient.Connected) {
            $serverReady = $true
            break
        }
    } catch {
        # ignore and retry
    } finally {
        $tcpClient.Close()
    }
    Start-Sleep -Milliseconds 250
}

if (!$serverReady) {
    Write-Host "ERROR: Dev server failed to bind to 127.0.0.1:8000 within 20 seconds."
    if ($serverJob -and !$serverJob.HasExited) {
        Stop-Process -Id $serverJob.Id -Force -ErrorAction SilentlyContinue
    }
    exit 1
}

try {
    # 8. Admin Editor Functional & Regression Suite
    Write-Host "[8/$TOTAL_SUITES] Running Admin Editor Functional & Regression Suite..."
    & $phpPath tools/test-admin-editor.php
    if ($LASTEXITCODE -ne 0) {
        Write-Host "Admin Editor tests failed."
        exit 1
    }

    # 9. JSON-LD Structured Data Schema Audit
    Write-Host "[9/$TOTAL_SUITES] Running JSON-LD Schema Validation..."
    & $phpPath tools/test-schema-jsonld.php
    if ($LASTEXITCODE -ne 0) {
        Write-Host "JSON-LD schema tests failed."
        exit 1
    }

    # 10. Admin Provisioning Routes Suite (Route A & B)
    Write-Host "[10/$TOTAL_SUITES] Running Admin Provisioning Routes Suite (Route A & B)..."
    python tools/test_admin_provisioning_routes.py
    if ($LASTEXITCODE -ne 0) {
        Write-Host "Admin Provisioning routes tests failed."
        exit 1
    }

    # 11. Production Deploy Package Build & Live Unzip Test
    Write-Host "[11/$TOTAL_SUITES] Running Deploy Package Integrity & Secret Leak Scan..."
    $testZipPath = "$env:TEMP\mts_test_deploy_$(Get-Random).zip"
    try {
        $pkgOut = & $phpPath tools/make-deploy-package.php "--output=$testZipPath"
        if ($LASTEXITCODE -ne 0) {
            Write-Host "Package creation failed: $pkgOut"
            exit 1
        }
        
        # Test Unzip and Serve (Port 8001) using custom output zip
        & $phpPath tools/test_deploy_serve.php "--zip=$testZipPath" --allow-old
        if ($LASTEXITCODE -ne 0) {
            Write-Host "Unzip-and-serve live server verification failed."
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
        
        # Readiness poll on port 8085 (try every 250ms up to 20s)
        $apacheReady = $false
        $startWait = Get-Date
        while (((Get-Date) - $startWait).TotalSeconds -lt 20) {
            $tcpClient = New-Object System.Net.Sockets.TcpClient
            try {
                $asyncResult = $tcpClient.BeginConnect("127.0.0.1", 8085, $null, $null)
                if ($asyncResult.AsyncWaitHandle.WaitOne(250, $false) -and $tcpClient.Connected) {
                    $apacheReady = $true
                    break
                }
            } catch {
                # retry
            } finally {
                $tcpClient.Close()
            }
            Start-Sleep -Milliseconds 250
        }

        if (!$apacheReady) {
            Write-Host "ERROR: Apache on port 8085 failed to become ready within 20s."
            if ($apacheJob -and !$apacheJob.HasExited) {
                Stop-Process -Id $apacheJob.Id -Force -ErrorAction SilentlyContinue
            }
            exit 1
        }

        try {
            & $phpPath tools/test-apache-htaccess.php
            if ($LASTEXITCODE -ne 0) {
                Write-Host "Apache test failed."
                exit 1
            }
        } finally {
            if ($apacheJob -and !$apacheJob.HasExited) {
                Stop-Process -Id $apacheJob.Id -Force -ErrorAction SilentlyContinue
            }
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
    if ($serverJob -and !$serverJob.HasExited) {
        Stop-Process -Id $serverJob.Id -Force -ErrorAction SilentlyContinue
    }
}

Write-Host "=========================================================="
Write-Host "  ALL $TOTAL_SUITES SUITES PASSED CLEANLY (done)"
Write-Host "=========================================================="

# Check and print any leftover processes
$leftovers = Get-Process httpd,php -ErrorAction SilentlyContinue
if ($leftovers) {
    Write-Host "Leftover processes detected:"
    $leftovers | Format-Table Id, ProcessName, StartTime
} else {
    Write-Host "Process verification: zero leftover httpd or php processes."
}

exit 0
