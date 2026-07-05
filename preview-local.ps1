# Quick PHP preview server for the internship platform.
# Run from the project root in PowerShell:
#   cd c:\MAMP\htdocs\intern
#   .\preview-local.ps1

$projectRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $projectRoot
Write-Host 'Starting PHP built-in server at http://localhost:8000' -ForegroundColor Cyan
Write-Host 'Press Ctrl+C to stop.'

php -S localhost:8000
