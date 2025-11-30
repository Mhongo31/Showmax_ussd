# Deployment Guide

This document describes how to deploy the Showmax USSD application to Preprod and Production environments.

## Prerequisites

- Git repository access
- SSH access to servers
- PHP 8.2+ installed on servers
- Composer installed
- MySQL/MariaDB database
- Web server (Apache/Nginx) configured

## GitHub Actions CI/CD Setup

### 1. Configure GitHub Secrets

Go to your GitHub repository → Settings → Secrets and variables → Actions, and add the following secrets:

#### For Preprod:
- `PREPROD_HOST` - Preprod server IP or hostname
- `PREPROD_USER` - SSH username for Preprod
- `PREPROD_SSH_KEY` - Private SSH key for Preprod server
- `PREPROD_PORT` - SSH port (default: 22)
- `PREPROD_PATH` - Application path on Preprod server (e.g., `/var/www/showmax-ussd`)

#### For Production:
- `PROD_HOST` - Production server IP or hostname
- `PROD_USER` - SSH username for Production
- `PROD_SSH_KEY` - Private SSH key for Production server
- `PROD_PORT` - SSH port (default: 22)
- `PROD_PATH` - Application path on Production server (e.g., `/var/www/showmax-ussd`)

### 2. Generate SSH Key for Deployment

On your local machine:

```bash
ssh-keygen -t ed25519 -C "github-actions-deploy" -f ~/.ssh/github_actions_deploy
```

Copy the public key to your servers:

```bash
ssh-copy-id -i ~/.ssh/github_actions_deploy.pub user@preprod-server
ssh-copy-id -i ~/.ssh/github_actions_deploy.pub user@prod-server
```

Add the private key content to GitHub Secrets:
```bash
cat ~/.ssh/github_actions_deploy
# Copy the output and paste into PREPROD_SSH_KEY and PROD_SSH_KEY secrets
```

### 3. Branch Strategy

- **`preprod` branch** → Deploys to Preprod server
- **`main` or `master` branch** → Deploys to Production server

## Automatic Deployment

### Preprod Deployment

1. Push to `preprod` branch:
   ```bash
   git checkout preprod
   git merge develop  # or your feature branch
   git push origin preprod
   ```

2. GitHub Actions will automatically:
   - Run tests
   - Deploy to Preprod server
   - Run migrations
   - Clear caches
   - Reload PHP-FPM

### Production Deployment

1. Merge `preprod` to `main`:
   ```bash
   git checkout main
   git merge preprod
   git push origin main
   ```

2. GitHub Actions will automatically deploy to Production

## Manual Deployment

If you need to deploy manually, use the deployment script:

### On Preprod Server:

```bash
cd /var/www/showmax-ussd
./deploy.sh preprod
```

### On Production Server:

```bash
cd /var/www/showmax-ussd
./deploy.sh prod
```

## Server Setup

### Initial Server Configuration

1. **Clone repository:**
   ```bash
   git clone <your-repo-url> /var/www/showmax-ussd
   cd /var/www/showmax-ussd
   ```

2. **Install dependencies:**
   ```bash
   composer install --no-dev --optimize-autoloader
   ```

3. **Configure environment:**
   ```bash
   cp .env.example .env
   nano .env  # Edit with your configuration
   ```

4. **Generate application key:**
   ```bash
   php artisan key:generate
   ```

5. **Set permissions:**
   ```bash
   chmod -R 755 storage bootstrap/cache
   chown -R www-data:www-data storage bootstrap/cache
   ```

6. **Run migrations:**
   ```bash
   php artisan migrate --force
   php artisan db:seed --class=BundleSeeder
   ```

7. **Optimize application:**
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan optimize
   ```

### Environment Variables

Create `.env` file on each server with appropriate values:

```env
APP_ENV=production  # or preprod
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=showmax_ussd
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password

# Airtime API Configuration
AIRTIME_API_URL=http://10.110.17.102:8011/offersubscriptionservice/v1/activatebundle
AIRTIME_API_USERNAME=myhome
AIRTIME_API_PASSWORD=myhome@567
AIRTIME_API_TIMEOUT=30
```

## Web Server Configuration

### Nginx Configuration Example

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/showmax-ussd/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### Apache Configuration Example

```apache
<VirtualHost *:80>
    ServerName your-domain.com
    DocumentRoot /var/www/showmax-ussd/public

    <Directory /var/www/showmax-ussd/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/error.log
    CustomLog ${APACHE_LOG_DIR}/access.log combined
</VirtualHost>
```

## Database Setup

1. **Create database:**
   ```sql
   CREATE DATABASE showmax_ussd CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'ussd_user'@'localhost' IDENTIFIED BY 'strong_password';
   GRANT ALL PRIVILEGES ON showmax_ussd.* TO 'ussd_user'@'localhost';
   FLUSH PRIVILEGES;
   ```

2. **Run migrations:**
   ```bash
   php artisan migrate --force
   php artisan db:seed --class=BundleSeeder
   ```

## Monitoring & Logs

### Check Application Logs

```bash
tail -f storage/logs/laravel.log
```

### Check PHP-FPM Status

```bash
sudo systemctl status php-fpm
# or
sudo systemctl status php8.2-fpm
```

### Check Web Server Status

```bash
sudo systemctl status nginx
# or
sudo systemctl status apache2
```

## Rollback

If you need to rollback to a previous version:

```bash
cd /var/www/showmax-ussd
git log  # Find the commit hash you want to rollback to
git checkout <commit-hash>
./deploy.sh preprod  # or prod
```

## Troubleshooting

### Permission Issues

```bash
sudo chown -R www-data:www-data /var/www/showmax-ussd
sudo chmod -R 755 /var/www/showmax-ussd/storage
sudo chmod -R 755 /var/www/showmax-ussd/bootstrap/cache
```

### Cache Issues

```bash
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
php artisan optimize
```

### Database Issues

```bash
php artisan migrate:status
php artisan migrate --force
```

## Security Checklist

- [ ] Set `APP_DEBUG=false` in production
- [ ] Use strong database passwords
- [ ] Configure firewall (only allow necessary ports)
- [ ] Use HTTPS (SSL/TLS certificates)
- [ ] Keep dependencies updated
- [ ] Regular backups of database
- [ ] Secure SSH access (disable password auth, use keys only)
- [ ] Review file permissions regularly

## Backup Strategy

### Database Backup

```bash
# Daily backup script
mysqldump -u ussd_user -p showmax_ussd > backup_$(date +%Y%m%d).sql
```

### Application Backup

```bash
# Backup application files
tar -czf showmax-ussd-backup-$(date +%Y%m%d).tar.gz /var/www/showmax-ussd
```

## Support

For issues or questions, contact the development team or check the logs in `storage/logs/laravel.log`.

