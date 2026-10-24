# PowerShell wrapper for make-deploy-package.php
$ErrorActionPreference = "Stop"

$phpPath = "D:\xamp\php\php.exe"
if (!(Test-Path $phpPath)) {
    $phpPath = "php"
}

& $phpPath tools/make-deploy-package.php
exit $LASTEXITCODE
