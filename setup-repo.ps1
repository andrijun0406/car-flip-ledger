<#
.SYNOPSIS
  Creates the local folder structure, starter files, and initial Git commit for the car-flip-ledger project.
#>

param(
    [string]$BasePath = "$env:USERPROFILE\Projects",
    [string]$RepoName = "car-flip-ledger",
    [string]$DefaultBranch = "main"
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

$ProjectDir = Join-Path $BasePath $RepoName

Write-Host "Creating project at: $ProjectDir" -ForegroundColor Cyan

# 1. Create directories
$Dirs = @(
    $ProjectDir,
    (Join-Path $ProjectDir "api"),
    (Join-Path $ProjectDir "assets\css"),
    (Join-Path $ProjectDir "assets\js")
)

foreach ($dir in $Dirs) {
    if (-not (Test-Path -Path $dir)) {
        New-Item -ItemType Directory -Path $dir | Out-Null
    }
}

# 2. Create .gitignore
$GitIgnoreContent = @"
# Environment & secrets
config.php
.env
.env.*
!.env.example

# Editor & OS files
.vscode/*
!.vscode/extensions.json
!.vscode/settings.json
.DS_Store
Thumbs.db

# Logs & temp files
*.log
"@
Set-Content -Path (Join-Path $ProjectDir ".gitignore") -Value $GitIgnoreContent -Encoding UTF8

# 3. Create config.example.php
$ConfigExampleContent = @'
<?php
// Copy this file to config.php and fill in your local or Hostinger credentials.
define('DB_HOST', 'localhost');
define('DB_NAME', 'car_flip_db');
define('DB_USER', 'root');
define('DB_PASS', '');

function getDb(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}
'@
Set-Content -Path (Join-Path $ProjectDir "config.example.php") -Value $ConfigExampleContent -Encoding UTF8

# 4. Create README.md
$ReadmeContent = @"
# Car Flip Ledger

PHP + MySQL + JavaScript app for tracking used-car investments, expenses, sales, profit splits, and partner entries (Andri & Ovan).

## Local Development
1. Copy \`config.example.php\` to \`config.php\` and configure your local MySQL database.
2. Import \`database.sql\` into MySQL.
3. Run a local PHP server from the project root:
   \`\`\`bash
   php -S localhost:8000
   \`\`\`
"@
Set-Content -Path (Join-Path $ProjectDir "README.md") -Value $ReadmeContent -Encoding UTF8

# 5. Create placeholder starter files
$StarterFiles = @{
    "database.sql"            = "-- Import schema and initial data here`n"
    "index.php"               = "<?php`n// Login entry point`n"
    "dashboard.php"           = "<?php`n// Main dashboard & transaction entry shell`n"
    "api\auth.php"            = "<?php`nheader('Content-Type: application/json');`n"
    "api\transactions.php"    = "<?php`nheader('Content-Type: application/json');`n"
    "api\vehicles.php"        = "<?php`nheader('Content-Type: application/json');`n"
    "api\reports.php"         = "<?php`nheader('Content-Type: application/json');`n"
    "assets\css\app.css"      = "/* App styles */`n"
    "assets\js\api.js"        = "export const formatIDR = (n) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(n || 0));`n"
    "assets\js\entry.js"      = "// Interactive transaction entry logic`n"
    "assets\js\reports.js"    = "// Interactive reports & charts logic`n"
}

foreach ($relPath in $StarterFiles.Keys) {
    $fullPath = Join-Path $ProjectDir $relPath
    if (-not (Test-Path -Path $fullPath)) {
        Set-Content -Path $fullPath -Value $StarterFiles[$relPath] -Encoding UTF8
    }
}

# 6. Initialize Git repository & make initial commit
if (Get-Command git -ErrorAction SilentlyContinue) {
    Push-Location $ProjectDir
    try {
        if (-not (Test-Path (Join-Path $ProjectDir ".git"))) {
            git init -b $DefaultBranch | Out-Null
            Write-Host "Initialized Git repository on branch '$DefaultBranch'." -ForegroundColor Green
        }

        if (-not (git config user.name)) {
            Write-Warning "Git user.name is not set yet. Run: git config --global user.name 'Your Name'"
        }
        if (-not (git config user.email)) {
            Write-Warning "Git user.email is not set yet. Run: git config --global user.email 'you@example.com'"
        }

        git add .
        $hasChanges = git status --porcelain
        if ($hasChanges) {
            git commit -m "Initial scaffold for car-flip-ledger" | Out-Null
            Write-Host "Created initial commit." -ForegroundColor Green
        } else {
            Write-Host "No new changes to commit." -ForegroundColor Yellow
        }
    }
    finally {
        Pop-Location
    }
} else {
    Write-Warning "Git was not found in PATH. Install Git for Windows to use version control."
}

Write-Host "Done! Folder ready at: $ProjectDir" -ForegroundColor Cyan