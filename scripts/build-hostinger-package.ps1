param(
    [string]$AppFolderName = "eduplatform",
    [string]$OutputDirName = "dist-hostinger"
)

$ErrorActionPreference = "Stop"

$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot "..")).Path
$outputRoot = Join-Path $projectRoot $OutputDirName
$appOutput = Join-Path $outputRoot $AppFolderName
$publicOutput = Join-Path $outputRoot "public_html"

$excludeDirs = @(
    ".git",
    ".github",
    ".cursor",
    "node_modules",
    $OutputDirName
)

$excludeFiles = @(
    ".env",
    "npm-debug.log",
    "yarn-error.log"
)

function Copy-ProjectTree {
    param(
        [string]$Source,
        [string]$Destination
    )

    if (-not (Test-Path $Destination)) {
        New-Item -ItemType Directory -Path $Destination -Force | Out-Null
    }

    $xdArgs = @()
    foreach ($dir in $excludeDirs) {
        $xdArgs += (Join-Path $Source $dir)
    }

    $xfArgs = @()
    foreach ($file in $excludeFiles) {
        $xfArgs += $file
    }

    $arguments = @(
        $Source,
        $Destination,
        "/MIR",
        "/R:1",
        "/W:1",
        "/NFL",
        "/NDL",
        "/NJH",
        "/NJS",
        "/NP"
    )

    if ($xdArgs.Count -gt 0) {
        $arguments += "/XD"
        $arguments += $xdArgs
    }

    if ($xfArgs.Count -gt 0) {
        $arguments += "/XF"
        $arguments += $xfArgs
    }

    & robocopy @arguments | Out-Null
    $exitCode = $LASTEXITCODE
    if ($exitCode -ge 8) {
        throw "robocopy failed while copying project files (exit code $exitCode)."
    }
}

Write-Host "Building Hostinger package..."
Write-Host "Project root: $projectRoot"

if (Test-Path $outputRoot) {
    Remove-Item -Path $outputRoot -Recurse -Force
}

New-Item -ItemType Directory -Path $outputRoot -Force | Out-Null
Copy-ProjectTree -Source $projectRoot -Destination $appOutput

if (-not (Test-Path $publicOutput)) {
    New-Item -ItemType Directory -Path $publicOutput -Force | Out-Null
}

Copy-Item -Path (Join-Path $projectRoot "public\*") -Destination $publicOutput -Recurse -Force

Write-Host "Hostinger package ready:"
Write-Host " - $publicOutput"
Write-Host " - $appOutput"
Write-Host ""
Write-Host "Upload instructions:"
Write-Host "1) Upload contents of '$publicOutput' to Hostinger public_html."
Write-Host "2) Upload '$appOutput' as sibling folder '$AppFolderName' next to public_html."
