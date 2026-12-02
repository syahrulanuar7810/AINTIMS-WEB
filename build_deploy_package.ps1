# build_deploy_package.ps1
# This script stages the AINTIMSystem project, excludes development, documentation, and AI files (*.md),
# and packages it into a deployment ZIP file.

$ProjectRoot = Get-Item .
$TimeStamp = Get-Date -Format "yyyyMMdd_HHmmss"
$StagingDir = Join-Path $env:TEMP "AINTIMSystem_deploy_$TimeStamp"
$ZipPath = Join-Path $ProjectRoot.FullName "AINTIMSystem_Production_Deploy.zip"

Write-Host "Staging files to $StagingDir..." -ForegroundColor Cyan

# Ensure staging dir is empty
if (Test-Path $StagingDir) {
    Remove-Item -Path $StagingDir -Recurse -Force -ErrorAction SilentlyContinue
}
New-Item -ItemType Directory -Path $StagingDir -Force | Out-Null

# Robocopy options
# /E   - Copy subdirectories, including Empty ones.
# /XD  - Exclude Directories matching these names/paths.
# /XF  - Exclude Files matching these names/paths/wildcards.
$ExcludeDirs = @(
    ".git", ".gemini", ".vscode", ".sixth", ".agents", "documentation", "tests", "extracted_skill", "AINHRMISCode", "UI",
    "storage\logs", "storage\framework\cache", "storage\framework\sessions", "storage\framework\views", "bootstrap\cache"
)
$ExcludeFiles = @(
    "*.md", "*.xlsx", "*.xls", "*.csv", "mysql_error.log", "ojt_sync.log", "*.txt", "*.zip", "*.ps1",
    "check_*.php", "debug_*.php", "compare.php", "create_test_users.php",
    "phpunit.xml", ".phpunit.result.cache", "vb6-to-laravel-migration.skill",
    "TEE-Menu-Flow.png", "TEE_Flow.png"
)

# Execute robocopy with correct parameter array expansion
$RoboArgs = @(
    $ProjectRoot.FullName,
    $StagingDir,
    "/E",
    "/XD"
) + $ExcludeDirs + @(
    "/XF"
) + $ExcludeFiles + @(
    "/R:2", "/W:2", "/NP"
)

Write-Host "Running Robocopy..."
& robocopy @RoboArgs | Out-Null

# Post-staging strict cleanup: Remove any residual .md, .gemini, .agents, AI, and dev files
Write-Host "Cleaning up residual AI, documentation, and dev files from staging..." -ForegroundColor Yellow

$UnwantedDirNames = @(".git", ".gemini", ".vscode", ".sixth", ".agents", "documentation", "tests", "extracted_skill", "scratch")
foreach ($dirName in $UnwantedDirNames) {
    Get-ChildItem -Path $StagingDir -Recurse -Directory -Filter $dirName -ErrorAction SilentlyContinue | Remove-Item -Recurse -Force -ErrorAction SilentlyContinue
}

$UnwantedFilePatterns = @("*.md", "*.xlsx", "*.xls", "*.csv", "mysql_error.log", "ojt_sync.log", "*.txt", "*.zip", "*.ps1", "check_*.php", "debug_*.php", "compare.php", "create_test_users.php", "phpunit.xml", ".phpunit.result.cache")
foreach ($pattern in $UnwantedFilePatterns) {
    Get-ChildItem -Path $StagingDir -Recurse -File -Filter $pattern -ErrorAction SilentlyContinue | Remove-Item -Force -ErrorAction SilentlyContinue
}

# Recreate empty Laravel storage and bootstrap/cache directory structures in the staging area
$StorageDirs = @(
    "storage\logs",
    "storage\framework\cache\data",
    "storage\framework\sessions",
    "storage\framework\views",
    "bootstrap\cache"
)

foreach ($dir in $StorageDirs) {
    $fullPath = Join-Path $StagingDir $dir
    if (-not (Test-Path $fullPath)) {
        New-Item -ItemType Directory -Path $fullPath -Force | Out-Null
    }
}

# Copy .env.production as .env into staging so deployment has .env ready out-of-the-box
if (Test-Path (Join-Path $ProjectRoot.FullName ".env.production")) {
    Copy-Item -Path (Join-Path $ProjectRoot.FullName ".env.production") -Destination (Join-Path $StagingDir ".env") -Force
}

# Remove existing ZIP if it exists
if (Test-Path $ZipPath) {
    Remove-Item -Path $ZipPath -Force
}

# Compress the staging directory
Write-Host "Creating zip package at $ZipPath..." -ForegroundColor Green
Add-Type -AssemblyName System.IO.Compression.FileSystem
[System.IO.Compression.ZipFile]::CreateFromDirectory($StagingDir, $ZipPath)

# Clean up staging directory
Start-Sleep -Seconds 1
Remove-Item -Path $StagingDir -Recurse -Force -ErrorAction SilentlyContinue

Write-Host "Deployment package created successfully!" -ForegroundColor Green
Write-Host "Package location: $ZipPath" -ForegroundColor Yellow
