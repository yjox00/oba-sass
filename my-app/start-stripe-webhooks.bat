@echo off
REM Stripe CLI Webhook Forwarder for Localhost
REM This script starts the Stripe CLI webhook listener

echo ========================================
echo Stripe Webhook Forwarder for Localhost
echo ========================================
echo.

REM Check if Stripe CLI is installed
where stripe >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo ERROR: Stripe CLI is not installed!
    echo.
    echo Please install it using one of these methods:
    echo 1. winget install stripe.stripe-cli
    echo 2. scoop install stripe
    echo 3. Download from: https://github.com/stripe/stripe-cli/releases/latest
    echo.
    pause
    exit /b 1
)

echo Stripe CLI is installed!
echo.

REM Determine Next.js dev port (defaults to 3000)
set "NEXT_DEV_PORT=%NEXT_DEV_PORT%"
if "%NEXT_DEV_PORT%"=="" (
    if exist ".env.local" (
        for /f "usebackq tokens=1* delims==" %%A in (`findstr /R "^NEXT_DEV_PORT" ".env.local"`) do (
            if /I "%%A"=="NEXT_DEV_PORT" (
                set "NEXT_DEV_PORT=%%B"
            )
        )
    )
)
if "%NEXT_DEV_PORT%"=="" set "NEXT_DEV_PORT=3000"
set "NEXT_DEV_PORT=%NEXT_DEV_PORT:'=%"
set "NEXT_DEV_PORT=%NEXT_DEV_PORT:"=%"
for /f "tokens=* delims= " %%P in ("%NEXT_DEV_PORT%") do set "NEXT_DEV_PORT=%%P"
if "%NEXT_DEV_PORT%"=="" set "NEXT_DEV_PORT=3000"

REM Check if user is logged in
stripe --version >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo Please login to Stripe first:
    echo   stripe login
    echo.
    pause
    exit /b 1
)

echo Starting webhook listener...
echo.
echo IMPORTANT: Copy the webhook signing secret (whsec_...) that appears below
echo and add it to your admin dashboard at /admin/settings
echo.
echo Press Ctrl+C to stop the listener
echo.
echo ========================================
echo.

REM Start the webhook listener
echo Forwarding events to http://localhost:%NEXT_DEV_PORT%/api/webhooks/stripe
stripe listen --forward-to localhost:%NEXT_DEV_PORT%/api/webhooks/stripe

pause
