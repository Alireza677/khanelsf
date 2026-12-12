[CmdletBinding()]
param(
    [ValidateRange(1, 2147483647)][int]$AdminId = 1,
    [ValidateRange(1, 1440)][int]$Minutes = 60,
    [switch]$CheckOnly
)

# Operator-only launcher. Never run this script through an AI tool or a transcript.
# No credential is issued until the operator explicitly executes this script.
$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '../..')).Path
$designerRoot = 'D:\King-AI-Workspace'
$endpoint = 'http://127.0.0.1:8765/mcp/page-builder'
$expected = @{
    APP_ENV = 'local'
    DB_CONNECTION = 'mysql'
    DB_HOST = '127.0.0.1'
    DB_PORT = '3306'
    DB_DATABASE = 'noor'
    KING_MCP_ENABLED = 'true'
    KING_MCP_INSTALLATION_ID = '366d6f43-af17-4736-9c8c-7aa38a5a310a'
}
$settings = @{}
foreach ($line in Get-Content -LiteralPath (Join-Path $projectRoot '.env')) {
    if ($line -match '^\s*([A-Z_]+)\s*=\s*(.*?)\s*$') {
        $key = $Matches[1]
        $value = $Matches[2].Trim().Trim([char[]]@('"', "'"))
        if ($expected.ContainsKey($key) -or $key -in @('DB_URL', 'DB_SOCKET', 'APP_CONFIG_CACHE')) {
            if ($settings.ContainsKey($key)) { throw 'Duplicate environment setting. Recheck the local installation.' }
            $settings[$key] = $value
        }
    }
}
foreach ($key in $expected.Keys) {
    $override = [Environment]::GetEnvironmentVariable($key, 'Process')
    if ($settings[$key] -cne $expected[$key] -or ($override -and $override -cne $expected[$key])) {
        throw "Local installation check failed for $key. No credential was issued."
    }
}
foreach ($key in @('DB_URL', 'DB_SOCKET', 'APP_CONFIG_CACHE')) {
    if ($settings[$key] -or [Environment]::GetEnvironmentVariable($key, 'Process')) {
        throw 'A database or configuration override is present. Recheck before issuing a credential.'
    }
}
if ((Test-Path -LiteralPath (Join-Path $projectRoot 'bootstrap/cache/config.php')) -or
    (Test-Path -LiteralPath (Join-Path $projectRoot '.env.local')) -or
    -not (Test-Path -LiteralPath (Join-Path $designerRoot 'AGENTS.md'))) {
    throw 'Configuration cache, alternate environment, or missing workspace requires an operator check.'
}
Get-Command php, codex -ErrorAction Stop | Out-Null
# Verify the actual local database process, rather than a port-forward to a remote DB.
$listeners = @(Get-NetTCPConnection -LocalPort 3306 -State Listen -ErrorAction Stop)
if ($listeners.Count -ne 1 -or $listeners[0].LocalAddress -ne '127.0.0.1' -or
    (Get-Process -Id $listeners[0].OwningProcess).Path -ine 'C:\xampp\mysql\bin\mysqld.exe') {
    throw 'The verified loopback XAMPP database is not running. No credential was issued.'
}
try {
    Invoke-WebRequest -UseBasicParsing -Uri $endpoint -Method Post -ContentType 'application/json' -Body '{}' -TimeoutSec 10 | Out-Null
    throw 'Endpoint unexpectedly accepted an unauthenticated request.'
} catch {
    if (-not $_.Exception.Response -or [int]$_.Exception.Response.StatusCode -ne 401) {
        throw 'The MCP endpoint is not returning the expected unauthenticated status.'
    }
}

if ($CheckOnly) {
    Write-Host 'Local preflight passed. No credential was issued.'
    return
}

$previousToken = [Environment]::GetEnvironmentVariable('KING_MCP_TOKEN', 'Process')
$credentialId = $null
Push-Location $projectRoot
try {
    # Capture the one-time output in process memory; do not print or persist it.
    $issued = @(& php artisan king:mcp-token issue "--user=$AdminId" --name=codex-designer-local `
        --scope=site:read --scope=catalog:read --scope=pages:read --scope=templates:read `
        --scope=media:read --scope=actions:read --scope=links:read "--minutes=$Minutes" --no-ansi --no-interaction 2>&1)
    if ($LASTEXITCODE -ne 0) { throw 'Credential issuance failed; output withheld.' }
    $lines = @($issued | ForEach-Object { $_.ToString().Trim() })
    $tokens = @($lines | Where-Object { $_ -cmatch '^[a-f0-9]{64}$' })
    $idMatch = [regex]::Match(($lines -join "`n"), 'Credential ID:\s*(\d+);')
    if ($idMatch.Success) { $credentialId = [int]$idMatch.Groups[1].Value }
    if ($tokens.Count -ne 1 -or -not $credentialId) { throw 'Unexpected issuer response; output withheld.' }
    [Environment]::SetEnvironmentVariable('KING_MCP_TOKEN', $tokens[0], 'Process')
    $issued = $lines = $tokens = $null
    Write-Host "Credential $credentialId is available only in process memory (expires in $Minutes minutes)."
    Write-Host 'Starting a new Codex session in the independent workspace. The credential is revoked on normal exit.'
    $prompt = 'Read AGENTS.md. Use only king_page_builder MCP to read the local King CMS. Read site context and the Page block catalog first, then list pages and public media. Report in Persian. Do not edit content, read King source or its database, or inspect credentials.'
    # Other configured MCP servers remain unchanged globally; disable them only for this Designer session.
    & codex --no-daemon --cd $designerRoot --sandbox read-only `
        -c mcp_servers.node_repl.enabled=false -c mcp_servers.wordpress_akhgar.enabled=false $prompt
    if ($LASTEXITCODE -ne 0) { throw 'Codex exited unsuccessfully. Credential cleanup will run.' }
} finally {
    [Environment]::SetEnvironmentVariable('KING_MCP_TOKEN', $previousToken, 'Process')
    $issued = $lines = $tokens = $null
    if ($credentialId) {
        $revokeOutput = @(& php artisan king:mcp-token revoke "--id=$credentialId" --no-ansi --no-interaction 2>&1)
        if ($LASTEXITCODE -eq 0) { Write-Host "Credential $credentialId revoked." }
        else { Write-Warning "Revoke credential $credentialId manually; its expiry still applies." }
        $revokeOutput = $null
    }
    Pop-Location
}
