# USSD Flow Test Script for PowerShell
# This script simulates a complete USSD purchase flow

$baseUrl = "http://127.0.0.1:8000/ussd"
$sessionId = "TEST-$(Get-Date -Format 'yyyyMMddHHmmss')"
$phoneNumber = "+260971234567"

Write-Host "==========================================" -ForegroundColor Cyan
Write-Host "USSD Showmax Bundle Purchase Test" -ForegroundColor Cyan
Write-Host "==========================================" -ForegroundColor Cyan
Write-Host "Session ID: $sessionId" -ForegroundColor Yellow
Write-Host "Phone: $phoneNumber" -ForegroundColor Yellow
Write-Host ""

# Step 1: Initial request (shows main menu)
Write-Host "Step 1: Getting main menu..." -ForegroundColor Green
$body1 = @{
    sessionId = $sessionId
    phoneNumber = $phoneNumber
    text = ""
} | ConvertTo-Json
$response1 = Invoke-RestMethod -Uri $baseUrl -Method Post -Body $body1 -ContentType "application/x-www-form-urlencoded"
Write-Host $response1
Write-Host ""
Write-Host "---" -ForegroundColor Gray
Write-Host ""

# Step 2: Select bundle (option 1 - K20 bundle)
Write-Host "Step 2: Selecting bundle 1 (K20)..." -ForegroundColor Green
$body2 = @{
    sessionId = $sessionId
    phoneNumber = $phoneNumber
    text = "1"
}
$response2 = Invoke-RestMethod -Uri $baseUrl -Method Post -Body $body2 -ContentType "application/x-www-form-urlencoded"
Write-Host $response2
Write-Host ""
Write-Host "---" -ForegroundColor Gray
Write-Host ""

# Step 3: Select payment method (option 2 - Mobile Money)
Write-Host "Step 3: Selecting payment method 2 (Mobile Money)..." -ForegroundColor Green
$body3 = @{
    sessionId = $sessionId
    phoneNumber = $phoneNumber
    text = "1*2"
}
$response3 = Invoke-RestMethod -Uri $baseUrl -Method Post -Body $body3 -ContentType "application/x-www-form-urlencoded"
Write-Host $response3
Write-Host ""
Write-Host "---" -ForegroundColor Gray
Write-Host ""

# Step 4: Confirm purchase
Write-Host "Step 4: Confirming purchase..." -ForegroundColor Green
$body4 = @{
    sessionId = $sessionId
    phoneNumber = $phoneNumber
    text = "1*2*1"
}
$response4 = Invoke-RestMethod -Uri $baseUrl -Method Post -Body $body4 -ContentType "application/x-www-form-urlencoded"
Write-Host $response4
Write-Host ""
Write-Host "==========================================" -ForegroundColor Cyan
Write-Host "Test completed!" -ForegroundColor Cyan
Write-Host "==========================================" -ForegroundColor Cyan

