# Stripe CLI Webhook Forwarder for Localhost
# This script starts the Stripe CLI webhook listener

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Stripe Webhook Forwarder for Localhost" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Check if Stripe CLI is installed
$stripeInstalled = Get-Command stripe -ErrorAction SilentlyContinue
if (-not $stripeInstalled) {
    Write-Host "ERROR: Stripe CLI is not installed!" -ForegroundColor Red
    Write-Host ""
    Write-Host "Install it with one of these methods:" -ForegroundColor Yellow
    Write-Host "1. winget install stripe.stripe-cli"
    Write-Host "2. scoop install stripe"
    Write-Host "3. https://github.com/stripe/stripe-cli/releases/latest" -ForegroundColor Cyan
    Write-Host ""
    Read-Host "Press Enter to exit"
    exit 1
}

Write-Host "✓ Stripe CLI is installed!" -ForegroundColor Green
Write-Host ""

# Determine Next.js dev port
$devPort = $env:NEXT_DEV_PORT
if (-not $devPort) {
    $envFile = Join-Path (Get-Location) ".env.local"
    if (Test-Path $envFile) {
        $line = Select-String -Path $envFile -Pattern "^\s*NEXT_DEV_PORT\s*=" -SimpleMatch | Select-Object -First 1
        if ($line) {
            $parts = $line.Line.Split("=", 2)
            if ($parts.Length -eq 2) {
                $devPort = $parts[1].Trim(" `"'")
            }
        }
    }
}
if (-not $devPort -or $devPort -eq "") { $devPort = "3000" }

# Check Stripe login
try {
    $null = stripe --version 2>&1
    Write-Host "✓ Stripe CLI is ready!" -ForegroundColor Green
} catch {
    Write-Host "Please login to Stripe first:" -ForegroundColor Yellow
    Write-Host "  stripe login" -ForegroundColor Cyan
    Write-Host ""
    Read-Host "Press Enter to exit"
    exit 1
}

Write-Host ""
Write-Host "Starting webhook listener..." -ForegroundColor Yellow
Write-Host ""
Write-Host "IMPORTANT:" -ForegroundColor Red
Write-Host "1. Copy the webhook signing secret (whsec_...) that appears below"
Write-Host "2. Go to your admin dashboard (http://localhost:$devPort/admin/settings)"
Write-Host "3. Paste it in the 'Stripe Webhook Secret' field and save" -ForegroundColor Yellow
Write-Host ""
Write-Host "Forwarding events to http://localhost:$devPort/api/webhooks/stripe" -ForegroundColor Cyan
Write-Host "Press Ctrl+C to stop the listener" -ForegroundColor Yellow
Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Start the webhook listener
stripe listen --forward-to ("localhost:{0}/api/webhooks/stripe" -f $devPort)
