# Local setup script for the internship platform.
# Run from the project root in PowerShell:
#   cd c:\MAMP\htdocs\intern
#   .\setup-local.ps1

$projectRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$envExample = Join-Path $projectRoot '.env.example'
$envFile = Join-Path $projectRoot '.env'
$logsDir = Join-Path $projectRoot 'logs'
$uploadsDir = Join-Path $projectRoot 'uploads'
$defaultDbName = 'lms_saas'

Write-Host '=== Internship Platform Local Setup ===' -ForegroundColor Cyan

if (-Not (Test-Path $envExample)) {
    Write-Error 'Missing .env.example. Please restore it before running this script.'
    exit 1
}

if (-Not (Test-Path $envFile)) {
    Copy-Item -Path $envExample -Destination $envFile
    Write-Host 'Created .env from .env.example'
} else {
    Write-Host '.env already exists; preserving current values.'
}

if (-Not (Test-Path $logsDir)) {
    New-Item -ItemType Directory -Path $logsDir | Out-Null
    Write-Host 'Created logs/'
} else {
    Write-Host 'logs/ already exists.'
}

if (-Not (Test-Path $uploadsDir)) {
    New-Item -ItemType Directory -Path $uploadsDir | Out-Null
    Write-Host 'Created uploads/'
} else {
    Write-Host 'uploads/ already exists.'
}

# Ensure SITE_URL is set for local preview.
$envContent = Get-Content $envFile -Raw
if ($envContent -match '(?m)^SITE_URL=.*$') {
    $envContent = $envContent -replace '(?m)^SITE_URL=.*$', 'SITE_URL=http://localhost/intern'
    Set-Content -Path $envFile -Value $envContent
    Write-Host 'Updated SITE_URL in .env to http://localhost/intern'
} else {
    Add-Content -Path $envFile -Value 'SITE_URL=http://localhost/intern'
    Write-Host 'Added SITE_URL to .env'
}

Write-Host ''
Write-Host 'Next step: Open .env and verify these values:' -ForegroundColor Yellow
Write-Host '  DB_HOST, DB_USER, DB_PASS, DB_NAME, SITE_URL, APP_ENV, APP_DEBUG'
Write-Host '  RAZORPAY_KEY, RAZORPAY_SECRET, ADMIN_EMAIL if you need payment or email features.'
Write-Host ''

if (Get-Command mysql.exe -ErrorAction SilentlyContinue) {
    $useMySql = Read-Host 'MySQL is installed. Create the database now? (Y/n)'
    if ($useMySql -in @('', 'Y', 'y')) {
        $dbName = Read-Host "Enter database name [$defaultDbName]"
        if (-Not $dbName) { $dbName = $defaultDbName }
        Write-Host "Creating database $dbName..."
        mysql.exe -u root -p -e "CREATE DATABASE IF NOT EXISTS \\`$dbName\\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
        Write-Host 'Database creation command finished. Verify credentials if there were errors.'

        $schemaFile = Join-Path $projectRoot 'database.sql'
        if (Test-Path $schemaFile) {
            $importSchema = Read-Host 'Import database.sql into the new database? (Y/n)'
            if ($importSchema -in @('', 'Y', 'y')) {
                Write-Host "Importing schema from database.sql into $dbName..."
                mysql.exe -u root -p $dbName < $schemaFile
                Write-Host 'Schema import finished.'
            }
        }
    }
} else {
    Write-Host 'MySQL client not found in PATH. Skipping database creation step.' -ForegroundColor Yellow
}

Write-Host ''
Write-Host 'Local setup is ready. Start MAMP and open:' -ForegroundColor Green
Write-Host '  http://localhost/intern/'
Write-Host ''
Write-Host 'Optional: use PHP built-in server for quick preview:' -ForegroundColor Cyan
Write-Host '  php -S localhost:8000'
Write-Host 'Then open: http://localhost:8000'
