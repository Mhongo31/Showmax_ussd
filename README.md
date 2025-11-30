# Showmax USSD Application

A Laravel-based USSD application for selling Showmax bundles with Airtime and Mobile Money payment options.

## Features

- ✅ Full USSD menu system with pagination
- ✅ 9 different bundle options
- ✅ Airtime and Mobile Money payment methods
- ✅ Session management and purchase tracking
- ✅ Airtime Purchase API integration
- ✅ Database-driven bundle management
- ✅ Complete CI/CD pipeline with GitHub Actions

## Requirements

- PHP 8.2 or higher
- Composer
- MySQL/MariaDB
- Web server (Apache/Nginx)
- Git

## Installation

1. **Clone the repository:**
   ```bash
   git clone <repository-url>
   cd Showmax_ussd
   ```

2. **Install dependencies:**
   ```bash
   composer install
   ```

3. **Configure environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Configure database in `.env`:**
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_DATABASE=showmax_ussd
   DB_USERNAME=your_username
   DB_PASSWORD=your_password
   ```

5. **Run migrations:**
   ```bash
   php artisan migrate
   php artisan db:seed --class=BundleSeeder
   ```

6. **Start the server:**
   ```bash
   php artisan serve
   ```

## Testing

### Run Tests
```bash
php artisan test
```

### Test USSD Flow
```bash
php test_ussd.php
```

### Manual Testing with Postman

**Endpoint:** `POST http://127.0.0.1:8000/ussd`

**Request Body (x-www-form-urlencoded):**
- `sessionId`: TEST123
- `phoneNumber`: +260971234567
- `text`: (empty for first request)

## USSD Flow

1. **Initial Request** (`text=""`): Shows paginated bundle menu
2. **Select Bundle** (`text="1"`): Choose bundle (1-5 on current page)
3. **Select Payment** (`text="1*2"`): Choose payment method (1=Airtime, 2=Mobile Money)
4. **Confirm** (`text="1*2*1"`): Confirm purchase

### Pagination
- `*` (asterisk) = Next page
- `#` (hash) = Previous page

## API Integration

The application integrates with the Airtime Purchase API. When users select Airtime payment, the bundle is automatically activated via API.

**Configuration:** See `config/ussd.php` or set environment variables:
- `AIRTIME_API_URL`
- `AIRTIME_API_USERNAME`
- `AIRTIME_API_PASSWORD`

## Deployment

See [DEPLOYMENT.md](DEPLOYMENT.md) for detailed deployment instructions.

### Quick Deploy

```bash
./deploy.sh preprod  # For preprod
./deploy.sh prod     # For production
```

## Project Structure

```
Showmax_ussd/
├── app/
│   ├── Http/Controllers/
│   │   └── UssdController.php      # Main USSD handler
│   ├── Models/
│   │   ├── Bundle.php              # Bundle model
│   │   ├── BundlePurchase.php      # Purchase tracking
│   │   └── UssdSession.php         # Session management
│   └── Services/
│       └── AirtimePurchaseService.php  # API integration
├── config/
│   └── ussd.php                    # USSD configuration
├── database/
│   ├── migrations/                  # Database migrations
│   └── seeders/
│       └── BundleSeeder.php        # Bundle data
├── routes/
│   └── web.php                     # Routes
└── tests/                          # Test suite
```

## Documentation

- [DEPLOYMENT.md](DEPLOYMENT.md) - Deployment guide
- [API_INTEGRATION.md](API_INTEGRATION.md) - API integration details
- [README_TESTING.md](README_TESTING.md) - Testing guide
- [IMPLEMENTATION_SUMMARY.md](IMPLEMENTATION_SUMMARY.md) - Implementation details

## Environment Variables

Key environment variables:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=showmax_ussd
DB_USERNAME=your_username
DB_PASSWORD=your_password

AIRTIME_API_URL=http://10.110.17.102:8011/offersubscriptionservice/v1/activatebundle
AIRTIME_API_USERNAME=myhome
AIRTIME_API_PASSWORD=myhome@567
AIRTIME_API_TIMEOUT=30
```

## CI/CD

The project uses GitHub Actions for CI/CD:

- **CI Pipeline**: Runs on every push/PR (tests, code style)
- **Preprod Deployment**: Auto-deploys on push to `preprod` branch
- **Production Deployment**: Auto-deploys on push to `main`/`master` branch

See `.github/workflows/` for workflow definitions.

## Contributing

1. Create a feature branch
2. Make your changes
3. Run tests: `php artisan test`
4. Submit a pull request

## License

[Your License Here]

## Support

For issues or questions, check the logs in `storage/logs/laravel.log` or contact the development team.
