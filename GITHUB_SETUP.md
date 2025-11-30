# GitHub Repository Setup Guide

## Step 1: Initialize Git Repository (if not already done)

```bash
cd C:\xampp\htdocs\Showmax_ussd
git init
git add .
git commit -m "Initial commit: Showmax USSD application with CI/CD"
```

## Step 2: Create GitHub Repository

1. Go to your company's GitHub organization
2. Click "New repository"
3. Name it: `showmax-ussd` (or your preferred name)
4. **DO NOT** initialize with README, .gitignore, or license (we already have these)
5. Click "Create repository"

## Step 3: Connect Local Repository to GitHub

```bash
# Add remote (replace with your actual repository URL)
git remote add origin https://github.com/your-company/showmax-ussd.git

# Or if using SSH:
git remote add origin git@github.com:your-company/showmax-ussd.git

# Push to GitHub
git branch -M main
git push -u origin main
```

## Step 4: Create Branches

```bash
# Create preprod branch
git checkout -b preprod
git push -u origin preprod

# Create develop branch (optional, for development)
git checkout -b develop
git push -u origin develop

# Go back to main
git checkout main
```

## Step 5: Configure GitHub Secrets

### Go to Repository Settings

1. Navigate to: **Settings** → **Secrets and variables** → **Actions**
2. Click **"New repository secret"**

### Add Preprod Secrets:

1. **PREPROD_HOST**
   - Name: `PREPROD_HOST`
   - Value: Your preprod server IP or hostname (e.g., `preprod.yourcompany.com`)

2. **PREPROD_USER**
   - Name: `PREPROD_USER`
   - Value: SSH username (e.g., `deploy` or `www-data`)

3. **PREPROD_SSH_KEY**
   - Name: `PREPROD_SSH_KEY`
   - Value: Your private SSH key (see below for generating)

4. **PREPROD_PORT** (optional, defaults to 22)
   - Name: `PREPROD_PORT`
   - Value: `22` (or your SSH port)

5. **PREPROD_PATH**
   - Name: `PREPROD_PATH`
   - Value: Application path (e.g., `/var/www/showmax-ussd`)

### Add Production Secrets:

Repeat the same process with `PROD_` prefix:
- `PROD_HOST`
- `PROD_USER`
- `PROD_SSH_KEY`
- `PROD_PORT` (optional)
- `PROD_PATH`

## Step 6: Generate SSH Key for Deployment

### On Windows (using Git Bash or WSL):

```bash
# Generate SSH key
ssh-keygen -t ed25519 -C "github-actions-deploy" -f ~/.ssh/github_actions_deploy

# This creates:
# ~/.ssh/github_actions_deploy (private key - add to GitHub Secrets)
# ~/.ssh/github_actions_deploy.pub (public key - add to server)
```

### Copy Public Key to Servers:

**On Preprod Server:**
```bash
# Copy the public key content and add to authorized_keys
cat github_actions_deploy.pub >> ~/.ssh/authorized_keys
# Or if deploying as different user:
sudo -u www-data mkdir -p /var/www/.ssh
sudo -u www-data cat github_actions_deploy.pub >> /var/www/.ssh/authorized_keys
```

**On Production Server:**
```bash
# Same process as preprod
cat github_actions_deploy.pub >> ~/.ssh/authorized_keys
```

### Add Private Key to GitHub:

1. Open `~/.ssh/github_actions_deploy` (the private key file)
2. Copy the entire content (including `-----BEGIN OPENSSH PRIVATE KEY-----` and `-----END OPENSSH PRIVATE KEY-----`)
3. Paste into GitHub Secret: `PREPROD_SSH_KEY` and `PROD_SSH_KEY`

## Step 7: Test SSH Connection

Before setting up GitHub Actions, test SSH access:

```bash
# Test preprod
ssh -i ~/.ssh/github_actions_deploy user@preprod-server

# Test production
ssh -i ~/.ssh/github_actions_deploy user@prod-server
```

## Step 8: Initial Server Setup

### On Both Preprod and Production Servers:

```bash
# Clone repository
git clone <your-repo-url> /var/www/showmax-ussd
cd /var/www/showmax-ussd

# Install dependencies
composer install --no-dev --optimize-autoloader

# Create .env file
cp .env.example .env
nano .env  # Edit with your configuration

# Generate key
php artisan key:generate

# Set permissions
chmod +x deploy.sh
chmod -R 755 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Run migrations
php artisan migrate --force
php artisan db:seed --class=BundleSeeder

# Optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

## Step 9: Test Deployment

### Test Preprod Deployment:

1. Make a small change (e.g., update README)
2. Commit and push to `preprod` branch:
   ```bash
   git checkout preprod
   git add .
   git commit -m "Test deployment"
   git push origin preprod
   ```
3. Go to GitHub → **Actions** tab
4. Watch the deployment workflow run
5. Check if deployment succeeded

### Test Production Deployment:

1. Merge preprod to main:
   ```bash
   git checkout main
   git merge preprod
   git push origin main
   ```
2. Watch the production deployment workflow

## Step 10: Verify Deployment

After deployment, verify:

1. **Check application is accessible:**
   ```bash
   curl http://your-server/ussd
   ```

2. **Check logs:**
   ```bash
   tail -f /var/www/showmax-ussd/storage/logs/laravel.log
   ```

3. **Test USSD endpoint:**
   ```bash
   curl -X POST http://your-server/ussd \
     -H "Content-Type: application/x-www-form-urlencoded" \
     -d "sessionId=TEST" \
     -d "phoneNumber=+260971234567" \
     -d "text="
   ```

## Troubleshooting

### GitHub Actions Fails

1. **Check Secrets:** Ensure all secrets are correctly set
2. **Check SSH Key:** Verify SSH key has correct permissions and is added to server
3. **Check Server Path:** Verify `PREPROD_PATH` and `PROD_PATH` are correct
4. **Check Server Access:** Test SSH connection manually

### Deployment Fails

1. **Check Server Logs:**
   ```bash
   tail -f /var/www/showmax-ussd/storage/logs/laravel.log
   ```

2. **Check Permissions:**
   ```bash
   ls -la /var/www/showmax-ussd
   ```

3. **Check PHP-FPM:**
   ```bash
   sudo systemctl status php-fpm
   ```

4. **Manual Deployment:**
   ```bash
   cd /var/www/showmax-ussd
   ./deploy.sh preprod  # or prod
   ```

## Branch Strategy

- **`main`/`master`**: Production code (auto-deploys to production)
- **`preprod`**: Pre-production code (auto-deploys to preprod)
- **`develop`**: Development branch (optional, for feature development)

## Workflow

1. **Development:**
   - Create feature branch from `develop`
   - Make changes and test locally
   - Create pull request to `develop`

2. **Preprod:**
   - Merge `develop` to `preprod`
   - Auto-deploys to preprod server
   - Test on preprod

3. **Production:**
   - Merge `preprod` to `main`
   - Auto-deploys to production server

## Security Notes

- Never commit `.env` files
- Keep SSH keys secure
- Use strong database passwords
- Enable firewall on servers
- Use HTTPS in production
- Regularly update dependencies

## Next Steps

1. ✅ Set up GitHub repository
2. ✅ Configure secrets
3. ✅ Set up servers
4. ✅ Test deployment
5. ✅ Monitor deployments

For detailed deployment instructions, see [DEPLOYMENT.md](DEPLOYMENT.md)

