<?php

/**
 * USSD Flow Test Script
 * Run this with: php test_ussd.php
 */

$baseUrl = 'http://127.0.0.1:8000/ussd';
$sessionId = 'TEST-' . time();
$phoneNumber = '+260971234567';

echo "==========================================\n";
echo "USSD Showmax Bundle Purchase Test\n";
echo "==========================================\n";
echo "Session ID: $sessionId\n";
echo "Phone: $phoneNumber\n\n";

// Helper function to make POST request
function makeRequest($url, $data) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/x-www-form-urlencoded'
    ]);
    $response = curl_exec($ch);
    curl_close($ch);
    return $response;
}

// Step 1: Initial request (shows main menu)
echo "Step 1: Getting main menu...\n";
$response1 = makeRequest($baseUrl, [
    'sessionId' => $sessionId,
    'phoneNumber' => $phoneNumber,
    'text' => '',
]);
echo $response1 . "\n\n";
echo "---\n\n";

// Step 2: Select bundle (option 1 - K20 bundle)
echo "Step 2: Selecting bundle 1 (K20)...\n";
$response2 = makeRequest($baseUrl, [
    'sessionId' => $sessionId,
    'phoneNumber' => $phoneNumber,
    'text' => '1',
]);
echo $response2 . "\n\n";
echo "---\n\n";

// Step 3: Select payment method (option 2 - Mobile Money)
echo "Step 3: Selecting payment method 2 (Mobile Money)...\n";
$response3 = makeRequest($baseUrl, [
    'sessionId' => $sessionId,
    'phoneNumber' => $phoneNumber,
    'text' => '1*2',
]);
echo $response3 . "\n\n";
echo "---\n\n";

// Step 4: Confirm purchase
echo "Step 4: Confirming purchase...\n";
$response4 = makeRequest($baseUrl, [
    'sessionId' => $sessionId,
    'phoneNumber' => $phoneNumber,
    'text' => '1*2*1',
]);
echo $response4 . "\n\n";
echo "==========================================\n";
echo "Test completed!\n";
echo "==========================================\n";

