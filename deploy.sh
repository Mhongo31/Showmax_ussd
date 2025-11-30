#!/bin/bash

# Deployment script for Laravel USSD Application
# Usage: ./deploy.sh [preprod|prod]

set -e

ENVIRONMENT=${1:-preprod}
BRANCH=""

if [ "$ENVIRONMENT" == "prod" ] || [ "$ENVIRONMENT" == "production" ]; then
    BRANCH="main"
    echo "🚀 Deploying to PRODUCTION..."
elif [ "$ENVIRONMENT" == "preprod" ]; then
    BRANCH="preprod"
    echo "🧪 Deploying to PREPROD..."
else
    echo "❌ Invalid environment. Use 'preprod' or 'prod'"
    exit 1
fi

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

echo -e "${YELLOW}📦 Starting deployment...${NC}"

# Check if we're in a git repository
if ! git rev-parse --git-dir > /dev/null 2>&1; then
    echo -e "${RED}❌ Not a git repository${NC}"
    exit 1
fi

# Check current branch
CURRENT_BRANCH=$(git branch --show-current)
if [ "$CURRENT_BRANCH" != "$BRANCH" ]; then
    echo -e "${YELLOW}⚠️  Warning: Current branch is '$CURRENT_BRANCH', expected '$BRANCH'${NC}"
    read -p "Continue anyway? (y/n) " -n 1 -r
    echo
    if [[ ! $REPLY =~ ^[Yy]$ ]]; then
        exit 1
    fi
fi

# Pull latest changes
echo -e "${YELLOW}📥 Pulling latest changes from $BRANCH...${NC}"
git pull origin $BRANCH

# Install/update dependencies
echo -e "${YELLOW}📦 Installing dependencies...${NC}"
composer install --no-dev --optimize-autoloader

# Run migrations
echo -e "${YELLOW}🗄️  Running database migrations...${NC}"
php artisan migrate --force

# Clear and cache config
echo -e "${YELLOW}⚙️  Optimizing configuration...${NC}"
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Clear application cache
echo -e "${YELLOW}🧹 Clearing caches...${NC}"
php artisan cache:clear
php artisan optimize

# Seed bundles if needed (idempotent)
echo -e "${YELLOW}🌱 Seeding bundles...${NC}"
php artisan db:seed --class=BundleSeeder

# Set permissions
echo -e "${YELLOW}🔐 Setting permissions...${NC}"
chmod -R 755 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache || true

# Reload PHP-FPM
echo -e "${YELLOW}🔄 Reloading PHP-FPM...${NC}"
sudo systemctl reload php-fpm 2>/dev/null || \
sudo systemctl reload php8.2-fpm 2>/dev/null || \
sudo systemctl reload php8.1-fpm 2>/dev/null || \
echo "⚠️  Could not reload PHP-FPM. Please reload manually."

echo -e "${GREEN}✅ Deployment completed successfully!${NC}"
echo -e "${GREEN}🌐 Application is live${NC}"

