# USSD Testing Guide

## Running the Server

### Start Laravel Development Server
```bash
php artisan serve
```
This will start the server at `http://127.0.0.1:8000`

### Start on Custom Port
```bash
php artisan serve --port=8080
```

### Start on Specific Host and Port
```bash
php artisan serve --host=0.0.0.0 --port=8000
```

## Testing Methods

### Method 1: Using Test Scripts

#### Windows PowerShell:
```powershell
.\test_ussd.ps1
```

#### Linux/Mac Bash:
```bash
chmod +x test_ussd.sh
./test_ussd.sh
```

#### PHP (Any Platform):
```bash
php test_ussd.php
```

### Method 2: Using cURL Commands

#### Step 1: Get Main Menu
```bash
curl -X POST "http://127.0.0.1:8000/ussd" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "sessionId=TEST123" \
  -d "phoneNumber=+260971234567" \
  -d "text="
```

#### Step 2: Select Bundle (e.g., option 1)
```bash
curl -X POST "http://127.0.0.1:8000/ussd" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "sessionId=TEST123" \
  -d "phoneNumber=+260971234567" \
  -d "text=1"
```

#### Step 3: Select Payment Method (e.g., option 2 for Mobile Money)
```bash
curl -X POST "http://127.0.0.1:8000/ussd" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "sessionId=TEST123" \
  -d "phoneNumber=+260971234567" \
  -d "text=1*2"
```

#### Step 4: Confirm Purchase
```bash
curl -X POST "http://127.0.0.1:8000/ussd" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "sessionId=TEST123" \
  -d "phoneNumber=+260971234567" \
  -d "text=1*2*1"
```

### Method 3: Using Postman

1. Create a new POST request
2. URL: `http://127.0.0.1:8000/ussd`
3. Body type: `x-www-form-urlencoded`
4. Add fields:
   - `sessionId`: Any unique string
   - `phoneNumber`: Phone number (e.g., +260971234567)
   - `text`: USSD input (empty for first request, then "1", "1*2", "1*2*1")

## Testing Different Flows

### Test Airtime Payment:
- Step 1: `text=""` (empty)
- Step 2: `text="1"` (select bundle)
- Step 3: `text="1*1"` (select Airtime)
- Step 4: `text="1*1*1"` (confirm)

### Test Cancellation:
- Step 1: `text=""` (empty)
- Step 2: `text="1"` (select bundle)
- Step 3: `text="1*2"` (select payment)
- Step 4: `text="1*2*2"` (cancel/back)

## Production Deployment

### For Real USSD Gateway Integration:

1. **Update the endpoint URL** in your USSD gateway configuration:
   - Production URL: `https://your-domain.com/ussd`

2. **Ensure HTTPS** is enabled (USSD gateways typically require HTTPS)

3. **Configure your web server** (Apache/Nginx) to handle the route

4. **Set up environment variables** in `.env`:
   ```
   APP_ENV=production
   APP_DEBUG=false
   ```

5. **Run migrations** on production:
   ```bash
   php artisan migrate --force
   ```

6. **Test with your USSD gateway** using the same POST format

## Expected Request Format from USSD Gateway

Your USSD gateway should send POST requests with:
- `sessionId`: Unique session identifier
- `phoneNumber`: User's phone number
- `text`: User's input (can be empty)
- `serviceCode`: Optional service code (e.g., *123#)

## Monitoring

Check logs:
```bash
tail -f storage/logs/laravel.log
```

Check database:
```bash
php artisan tinker
>>> App\Models\BundlePurchase::count()
>>> App\Models\UssdSession::count()
```

