<?php

use App\Http\Controllers\UssdController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/ussd', [UssdController::class, 'handle']);

// GET route for testing instructions
Route::get('/ussd', function () {
    return response()->json([
        'message' => 'USSD endpoint requires POST method',
        'instructions' => [
            'method' => 'POST',
            'url' => url('/ussd'),
            'required_fields' => [
                'sessionId' => 'string (required)',
                'phoneNumber' => 'string (required)',
                'text' => 'string (optional) - USSD input text',
                'serviceCode' => 'string (optional)',
            ],
            'example_request' => [
                'sessionId' => 'TEST123',
                'phoneNumber' => '+260971234567',
                'text' => '',
            ],
            'testing_flow' => [
                '1. Initial request: text="" (empty)',
                '2. Select bundle: text="1"',
                '3. Select payment: text="1*2" (2 = Mobile Money)',
                '4. Confirm: text="1*2*1" (1 = Confirm)',
            ],
        ],
    ], 405);
});
