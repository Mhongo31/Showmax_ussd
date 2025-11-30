# Next Steps - Getting Started with GitHub & CI/CD

## Step 1: Initialize Git Repository (if not done)

```bash
cd C:\xampp\htdocs\Showmax_ussd

# Initialize git (if not already done)
git init

# Add all files
git add .

# Create initial commit
git commit -m "Initial commit: Showmax USSD application with CI/CD pipeline"
```

## Step 2: Create GitHub Repository

1. **Go to your company's GitHub organization**
   - Navigate to: https://github.com/your-company

2. **Create new repository**
   - Click "New repository" or "+" → "New repository"
   - Repository name: `showmax-ussd` (or your preferred name)
   - Description: "USSD application for Showmax bundle sales"
   - Visibility: Choose Private or Public (based on company policy)
   - **DO NOT** check "Initialize with README" (we already have files)
   - Click "Create repository"

## Step 3: Connect Local Repository to GitHub

```bash
# Add remote (replace with your actual repository URL)
git remote add origin https://github.com/your-company/showmax-ussd.git

# Or if using SSH:
git remote add origin git@github.com:your-company/showmax-ussd.git

# Rename branch to main (if needed)
git branch -M main

# Push to GitHub
git push -u origin main
```

## Step 4: Create Required Branches

```bash
# Create and push preprod branch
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

1. Navigate to your repository on GitHub
2. Click **Settings** (top menu)
3. Go to **Secrets and variables** → **Actions**
4. Click **"New repository secret"**

### Add Preprod Secrets:

Add these secrets one by one:

1. **PREPROD_HOST**
   - Name: `PREPROD_HOST`
   - Value: Your preprod server IP or hostname (e.g., `192.168.1.100` or `preprod.yourcompany.com`)

2. **PREPROD_USER**
   - Name: `PREPROD_USER`
   - Value: SSH username (e.g., `deploy`, `www-data`, or your server username)

3. **PREPROD_SSH_KEY**
   - Name: `PREPROD_SSH_KEY`
   - Value: Your private SSH key (see Step 6 for generating)

4. **PREPROD_PORT** (optional - defaults to 22 if not set)
   - Name: `PREPROD_PORT`
   - Value: `22` (or your SSH port)

5. **PREPROD_PATH**
   - Name: `PREPROD_PATH`
   - Value: Application path on server (e.g., `/var/www/showmax-ussd`)

### Add Production Secrets:

Repeat the same process with `PROD_` prefix:
- `PROD_HOST`
- `PROD_USER`
- `PROD_SSH_KEY`
- `PROD_PORT` (optional)
- `PROD_PATH`

## Step 6: Generate SSH Key for Deployment

### On Windows (using Git Bash or PowerShell):

```bash
# Generate SSH key
ssh-keygen -t ed25519 -C "github-actions-deploy" -f ~/.ssh/github_actions_deploy

# This will create:
# ~/.ssh/github_actions_deploy (private key - add to GitHub Secrets)
# ~/.ssh/github_actions_deploy.pub (public key - add to server)
```

**Note:** Press Enter when asked for passphrase (or set one if preferred)

### Copy Private Key to GitHub:

1. Open the private key file:
   ```bash
   # In Git Bash or PowerShell
   cat ~/.ssh/github_actions_deploy
   ```

2. Copy the entire output (including `-----BEGIN OPENSSH PRIVATE KEY-----` and `-----END OPENSSH PRIVATE KEY-----`)

3. Paste into GitHub Secret:
   - `PREPROD_SSH_KEY` (paste the key)
   - `PROD_SSH_KEY` (paste the same key, or generate separate keys for each server)

### Copy Public Key to Servers:

**On Preprod Server:**
```bash
# Copy the public key content from:
cat ~/.ssh/github_actions_deploy.pub

# On your preprod server, add to authorized_keys:
# (Replace 'user' with your server username)
echo "paste-public-key-here" >> ~/.ssh/authorized_keys
chmod 600 ~/.ssh/authorized_keys
```

**On Production Server:**
```bash
# Same process as preprod
echo "paste-public-key-here" >> ~/.ssh/authorized_keys
chmod 600 ~/.ssh/authorized_keys
```

## Step 7: Set Up Servers

### On Both Preprod and Production Servers:

```bash
# 1. Clone repository
git clone <your-repo-url> /var/www/showmax-ussd
cd /var/www/showmax-ussd

# 2. Install dependencies
composer install --no-dev --optimize-autoloader

# 3. Create .env file
cp .env.example .env
nano .env  # Edit with your configuration

# 4. Generate application key
php artisan key:generate

# 5. Set permissions
chmod +x deploy.sh
chmod -R 755 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# 6. Run migrations
php artisan migrate --force
php artisan db:seed --class=BundleSeeder

# 7. Optimize application
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

### Configure .env on Servers:

Edit `.env` file with your server-specific values:

```env
APP_ENV=preprod  # or 'production' for prod server
APP_DEBUG=false
APP_URL=http://your-server-ip-or-domain

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=showmax_ussd
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password

AIRTIME_API_URL=http://10.110.17.102:8011/offersubscriptionservice/v1/activatebundle
AIRTIME_API_USERNAME=myhome
AIRTIME_API_PASSWORD=myhome@567
AIRTIME_API_TIMEOUT=30
```

## Step 8: Test Deployment

### Test Preprod Deployment:

1. Make a small test change:
   ```bash
   git checkout preprod
   echo "# Test deployment" >> README.md
   git add README.md
   git commit -m "Test preprod deployment"
   git push origin preprod
   ```

2. **Watch the deployment:**
   - Go to GitHub → Your repository → **Actions** tab
   - You should see "Deploy to Preprod" workflow running
   - Wait for it to complete (green checkmark = success)

3. **Verify on server:**
   ```bash
   # SSH into preprod server
   ssh user@preprod-server
   cd /var/www/showmax-ussd
   git log -1  # Should show your test commit
   ```

### Test Production Deployment:

1. Merge preprod to main:
   ```bash
   git checkout main
   git merge preprod
   git push origin main
   ```

2. Watch production deployment in GitHub Actions

## Step 9: Verify Application

After deployment, test the USSD endpoint:

```bash
# Test from command line
curl -X POST http://your-server-ip/ussd \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "sessionId=TEST123" \
  -d "phoneNumber=+260971234567" \
  -d "text="
```

You should see the bundle menu.

## What Happens Next?

### Automatic Deployments:

✅ **Every push to `preprod` branch** → Auto-deploys to Preprod server
✅ **Every push to `main` branch** → Auto-deploys to Production server
✅ **Every push/PR** → Runs tests automatically

### Development Workflow:

1. **Create feature branch:**
   ```bash
   git checkout develop
   git checkout -b feature/new-feature
   ```

2. **Make changes and test locally**

3. **Commit and push:**
   ```bash
   git add .
   git commit -m "Add new feature"
   git push origin feature/new-feature
   ```

4. **Create Pull Request** to `develop` or `preprod`

5. **After testing, merge to preprod** → Auto-deploys to preprod

6. **After preprod testing, merge to main** → Auto-deploys to production

## Troubleshooting

### If GitHub Actions Fails:

1. Check **Actions** tab for error messages
2. Verify all secrets are set correctly
3. Test SSH connection manually:
   ```bash
   ssh -i ~/.ssh/github_actions_deploy user@server
   ```

### If Deployment Fails:

1. Check server logs:
   ```bash
   tail -f /var/www/showmax-ussd/storage/logs/laravel.log
   ```

2. Check permissions:
   ```bash
   ls -la /var/www/showmax-ussd
   ```

3. Manual deployment:
   ```bash
   cd /var/www/showmax-ussd
   ./deploy.sh preprod  # or prod
   ```

## Summary Checklist

- [ ] Initialize Git repository
- [ ] Create GitHub repository
- [ ] Push code to GitHub
- [ ] Create `preprod` and `develop` branches
- [ ] Generate SSH keys
- [ ] Add SSH keys to GitHub Secrets
- [ ] Add SSH keys to servers
- [ ] Set up preprod server
- [ ] Set up production server
- [ ] Test preprod deployment
- [ ] Test production deployment
- [ ] Verify USSD endpoint works

## Need Help?

- See [DEPLOYMENT.md](DEPLOYMENT.md) for detailed server setup
- See [GITHUB_SETUP.md](GITHUB_SETUP.md) for GitHub configuration
- Check GitHub Actions logs if deployment fails

