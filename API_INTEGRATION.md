# Airtime Purchase API Integration

## Overview

The USSD system now integrates with the Airtime Purchase API to automatically activate bundles when users select Airtime as their payment method.

## API Details

- **Endpoint**: `https://10.110.17.102:8012/offersubscriptionservice/v1/activatebundle`
- **Method**: PATCH
- **Authentication**: Basic Auth
  - Username: `myhome`
  - Password: `myhome@567`

## Request Format

```json
{
   "CommonInformation":{
      "TransactionID":"SHX-XXXXXXXX",
      "SenderID":"TT",
      "TypeCode":"packageChange"
   },
   "RequestData":{
      "iname":"DIGITALBSS",
      "input":"NACT_ZM_Data_6901",
      "paysrc":"CRM",
      "msisdn":"260964194825"
   }
}
```

### Request Parameters

- **TransactionID**: Automatically generated unique reference (e.g., `SHX-XXXXXXXX`)
- **input**: NACT ID from the selected bundle (e.g., `NACT_ZM_Data_6901`)
- **msisdn**: User's phone number (without + prefix)

## Implementation

### Service Class

The `AirtimePurchaseService` handles all API communication:

**Location**: `app/Services/AirtimePurchaseService.php`

**Key Methods**:
- `activateBundle(BundlePurchase $purchase, string $msisdn)`: Activates bundle via API

### Flow

1. User completes purchase with Airtime payment method
2. System creates `BundlePurchase` record with status `initiated`
3. System calls `AirtimePurchaseService::activateBundle()`
4. API request is sent with:
   - TransactionID = Purchase reference
   - NACT ID from selected bundle
   - User's phone number
5. Response is logged and purchase status updated:
   - `completed` if successful
   - `failed` if unsuccessful
6. User receives appropriate USSD message

### Configuration

API credentials are stored in `config/ussd.php`:

```php
'airtime_api_url' => env('AIRTIME_API_URL', 'https://10.110.17.102:8012/offersubscriptionservice/v1/activatebundle'),
'airtime_api_username' => env('AIRTIME_API_USERNAME', 'myhome'),
'airtime_api_password' => env('AIRTIME_API_PASSWORD', 'myhome@567'),
```

You can override these in your `.env` file:

```env
AIRTIME_API_URL=https://10.110.17.102:8012/offersubscriptionservice/v1/activatebundle
AIRTIME_API_USERNAME=myhome
AIRTIME_API_PASSWORD=myhome@567
```

## Purchase Status Tracking

The `bundle_purchases` table tracks the status:

- **initiated**: Purchase created, API call pending
- **completed**: API call successful, bundle activated
- **failed**: API call failed or error occurred

### Metadata Storage

Each purchase stores API response in `metadata` JSON field:

```json
{
  "api_response": {...},
  "api_status_code": 200,
  "activated_at": "2025-11-28 12:00:00"
}
```

## Error Handling

- All API calls are logged for debugging
- Failed requests update purchase status to `failed`
- Error details stored in purchase metadata
- User receives appropriate error message

## Testing

### Test Airtime Purchase Flow

1. Start server: `php artisan serve`
2. Complete USSD flow:
   - Select bundle
   - Choose payment method: `1` (Airtime)
   - Confirm purchase: `1`
3. Check logs: `storage/logs/laravel.log`
4. Check database:
   ```php
   $purchase = BundlePurchase::latest()->first();
   echo $purchase->status; // Should be 'completed' or 'failed'
   echo json_encode($purchase->metadata);
   ```

### Manual API Test

```bash
curl --location --request PATCH 'https://10.110.17.102:8012/offersubscriptionservice/v1/activatebundle' \
--header 'Content-Type: application/json' \
--header 'Authorization: Basic bXlob21lOm15aG9tZUA1Njc=' \
--data '{
   "CommonInformation":{
      "TransactionID":"TEST123456",
      "SenderID":"TT",
      "TypeCode":"packageChange"
   },
   "RequestData":{
      "iname":"DIGITALBSS",
      "input":"NACT_ZM_Data_6901",
      "paysrc":"CRM",
      "msisdn":"260964194825"
   }
}'
```

## Monitoring

### Check Purchase Status

```php
// In tinker
php artisan tinker

// Get all purchases
BundlePurchase::all();

// Get failed purchases
BundlePurchase::where('status', 'failed')->get();

// Get successful purchases
BundlePurchase::where('status', 'completed')->get();

// Check API response
$purchase = BundlePurchase::find(1);
$purchase->metadata['api_response'];
```

### Logs

All API requests and responses are logged in `storage/logs/laravel.log`:

- Search for: `Airtime Purchase API Request`
- Search for: `Airtime Purchase API Response`
- Search for: `Airtime Purchase API Error`

## Notes

- SSL verification is disabled for self-signed certificates (can be enabled in production)
- TransactionID is unique per purchase (uses purchase reference)
- NACT ID is automatically retrieved from the selected bundle
- Phone number is automatically formatted (removes + prefix)

