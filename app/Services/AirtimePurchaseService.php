<?php

namespace App\Services;

use App\Models\BundlePurchase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AirtimePurchaseService
{
    private string $apiUrl;
    private string $username;
    private string $password;

    public function __construct()
    {
        $this->apiUrl = config('ussd.airtime_api_url', 'http://10.110.17.102:8011/offersubscriptionservice/v1/activatebundle');
        $this->username = config('ussd.airtime_api_username', 'myhome');
        $this->password = config('ussd.airtime_api_password', 'myhome@567');
    }

    /**
     * Activate bundle via Airtime payment
     *
     * @param BundlePurchase $purchase
     * @param string $msisdn Phone number without + prefix
     * @return array ['success' => bool, 'message' => string, 'response' => array|null]
     */
    public function activateBundle(BundlePurchase $purchase, string $msisdn): array
    {
        try {
            // Remove + prefix from msisdn if present
            $msisdn = ltrim($msisdn, '+');

            $payload = [
                'CommonInformation' => [
                    'TransactionID' => $purchase->reference, // Use purchase reference as TransactionID
                    'SenderID' => 'TT',
                    'TypeCode' => 'packageChange',
                ],
                'RequestData' => [
                    'iname' => 'DIGITALBSS',
                    'input' => $purchase->bundle_code, // NACT ID from database
                    'paysrc' => 'CRM',
                    'msisdn' => $msisdn,
                ],
            ];

            Log::info('Airtime Purchase API Request', [
                'purchase_id' => $purchase->id,
                'reference' => $purchase->reference,
                'nact_id' => $purchase->bundle_code,
                'msisdn' => $msisdn,
                'api_url' => $this->apiUrl,
                'payload' => $payload,
            ]);

            $timeout = config('ussd.airtime_api_timeout', 30);
            
            $response = Http::withBasicAuth($this->username, $this->password)
                ->timeout($timeout)
                ->withOptions([
                    'verify' => false, // Disable SSL verification for self-signed certificates
                    'connect_timeout' => $timeout, // Connection timeout
                ])
                ->patch($this->apiUrl, $payload);

            $responseData = $response->json();
            $statusCode = $response->status();

            Log::info('Airtime Purchase API Response', [
                'purchase_id' => $purchase->id,
                'status_code' => $statusCode,
                'response' => $responseData,
            ]);

            if ($response->successful()) {
                // Update purchase status
                $purchase->update([
                    'status' => 'completed',
                    'metadata' => array_merge($purchase->metadata ?? [], [
                        'api_response' => $responseData,
                        'api_status_code' => $statusCode,
                        'activated_at' => now()->toDateTimeString(),
                    ]),
                ]);

                return [
                    'success' => true,
                    'message' => 'Bundle activated successfully',
                    'response' => $responseData,
                ];
            }

            // API call failed
            $purchase->update([
                'status' => 'failed',
                'metadata' => array_merge($purchase->metadata ?? [], [
                    'api_response' => $responseData,
                    'api_status_code' => $statusCode,
                    'failed_at' => now()->toDateTimeString(),
                ]),
            ]);

            return [
                'success' => false,
                'message' => $responseData['message'] ?? 'Failed to activate bundle',
                'response' => $responseData,
            ];

        } catch (\Exception $e) {
            Log::error('Airtime Purchase API Error', [
                'purchase_id' => $purchase->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $purchase->update([
                'status' => 'failed',
                'metadata' => array_merge($purchase->metadata ?? [], [
                    'error' => $e->getMessage(),
                    'failed_at' => now()->toDateTimeString(),
                ]),
            ]);

            return [
                'success' => false,
                'message' => 'An error occurred while processing your request',
                'response' => null,
            ];
        }
    }
}

