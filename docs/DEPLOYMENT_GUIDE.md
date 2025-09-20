# SI-HUKI Deployment Guide

## 🚀 Production Deployment

### Prerequisites
- PHP 8.2+
- MySQL 8.0+ or PostgreSQL 13+
- Composer
- Node.js 18+ (for asset compilation)
- Web server (Nginx/Apache)
- SSL Certificate

### 1. Environment Configuration

#### `.env` Production Settings
```env
APP_NAME="SI-HUKI"
APP_ENV=production
APP_KEY=base64:your-generated-key
APP_DEBUG=false
APP_URL=https://yourdomain.com

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sihuki_production
DB_USERNAME=your_db_user
DB_PASSWORD=your_secure_password

# Cache & Session
CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis

# Redis (if using)
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# Mail Configuration
MAIL_MAILER=smtp
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-email@domain.com
MAIL_PASSWORD=your-email-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="${APP_NAME}"

# Payment Gateway
PAYMENT_GATEWAY_PROVIDER=midtrans
MIDTRANS_SERVER_KEY=your-server-key
MIDTRANS_CLIENT_KEY=your-client-key
MIDTRANS_IS_PRODUCTION=true

# File Storage
FILESYSTEM_DISK=local
# or for cloud storage:
# FILESYSTEM_DISK=s3
# AWS_ACCESS_KEY_ID=your-access-key
# AWS_SECRET_ACCESS_KEY=your-secret-key
# AWS_DEFAULT_REGION=us-east-1
# AWS_BUCKET=your-bucket-name

# Broadcasting (optional)
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=your-app-id
REVERB_APP_KEY=your-app-key
REVERB_APP_SECRET=your-app-secret
REVERB_HOST=0.0.0.0
REVERB_PORT=8080
REVERB_SCHEME=https
```

### 2. Server Setup

#### Install Dependencies
```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install PHP 8.2
sudo apt install php8.2-fpm php8.2-mysql php8.2-xml php8.2-mbstring php8.2-curl php8.2-zip php8.2-bcmath php8.2-redis

# Install Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Install Node.js
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt-get install -y nodejs

# Install Redis (if using)
sudo apt install redis-server
```

#### Database Setup
```bash
# Create database
mysql -u root -p
CREATE DATABASE sihuki_production CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'sihuki_user'@'localhost' IDENTIFIED BY 'secure_password';
GRANT ALL PRIVILEGES ON sihuki_production.* TO 'sihuki_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 3. Application Deployment

#### Clone and Setup
```bash
# Clone repository
git clone https://github.com/your-repo/siHuki.git /var/www/sihuki
cd /var/www/sihuki

# Install dependencies
composer install --optimize-autoloader --no-dev
npm install && npm run build

# Set permissions
sudo chown -R www-data:www-data /var/www/sihuki
sudo chmod -R 755 /var/www/sihuki
sudo chmod -R 775 /var/www/sihuki/storage
sudo chmod -R 775 /var/www/sihuki/bootstrap/cache
```

#### Laravel Configuration
```bash
# Generate application key
php artisan key:generate

# Run migrations
php artisan migrate --force

# Seed database (optional)
php artisan db:seed --force

# Create storage link
php artisan storage:link

# Clear and cache configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 4. Web Server Configuration

#### Nginx Configuration
```nginx
server {
    listen 80;
    listen [::]:80;
    server_name yourdomain.com www.yourdomain.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name yourdomain.com www.yourdomain.com;
    root /var/www/sihuki/public;

    # SSL Configuration
    ssl_certificate /path/to/your/certificate.crt;
    ssl_certificate_key /path/to/your/private.key;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers ECDHE-RSA-AES256-GCM-SHA512:DHE-RSA-AES256-GCM-SHA512:ECDHE-RSA-AES256-GCM-SHA384:DHE-RSA-AES256-GCM-SHA384;
    ssl_prefer_server_ciphers off;

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "no-referrer-when-downgrade" always;
    add_header Content-Security-Policy "default-src 'self' http: https: data: blob: 'unsafe-inline'" always;

    # Gzip Compression
    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_proxied expired no-cache no-store private must-revalidate auth;
    gzip_types text/plain text/css text/xml text/javascript application/x-javascript application/xml+rss application/json;

    # Main location block
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # PHP handling
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    # Deny access to hidden files
    location ~ /\. {
        deny all;
    }

    # Static files caching
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|pdf|doc|docx)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }

    # API rate limiting
    location /api/ {
        limit_req zone=api burst=20 nodelay;
        try_files $uri $uri/ /index.php?$query_string;
    }
}

# Rate limiting configuration
http {
    limit_req_zone $binary_remote_addr zone=api:10m rate=10r/s;
}
```

### 5. Queue and Background Jobs

#### Supervisor Configuration
```ini
[program:sihuki-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/sihuki/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/sihuki/storage/logs/worker.log
stopwaitsecs=3600
```

#### Start Supervisor
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start sihuki-worker:*
```

### 6. Monitoring and Logging

#### Log Rotation
```bash
# Create logrotate configuration
sudo nano /etc/logrotate.d/sihuki

# Add configuration
/var/www/sihuki/storage/logs/*.log {
    daily
    missingok
    rotate 14
    compress
    notifempty
    create 644 www-data www-data
    postrotate
        /bin/kill -USR1 `cat /var/run/php8.2-fpm.pid 2> /dev/null` 2> /dev/null || true
    endscript
}
```

#### Health Check Endpoint
```bash
# Test API health
curl -X GET https://yourdomain.com/api/v1/health

# Expected response
{
    "status": "ok",
    "timestamp": "2025-09-20T10:00:00Z",
    "version": "1.0"
}
```

### 7. Backup Strategy

#### Database Backup Script
```bash
#!/bin/bash
# /var/www/sihuki/scripts/backup.sh

DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/var/backups/sihuki"
DB_NAME="sihuki_production"

# Create backup directory
mkdir -p $BACKUP_DIR

# Database backup
mysqldump -u sihuki_user -p$DB_PASSWORD $DB_NAME | gzip > $BACKUP_DIR/db_backup_$DATE.sql.gz

# File backup
tar -czf $BACKUP_DIR/files_backup_$DATE.tar.gz /var/www/sihuki/storage/app

# Keep only last 7 days of backups
find $BACKUP_DIR -name "*.gz" -mtime +7 -delete

echo "Backup completed: $DATE"
```

#### Setup Cron Job
```bash
# Add to crontab
crontab -e

# Add backup job (daily at 2 AM)
0 2 * * * /var/www/sihuki/scripts/backup.sh
```

### 8. Security Checklist

- [ ] SSL certificate installed and configured
- [ ] Firewall configured (only ports 80, 443, 22)
- [ ] Database credentials secured
- [ ] Application key generated
- [ ] Debug mode disabled
- [ ] File permissions set correctly
- [ ] Rate limiting configured
- [ ] Security headers added
- [ ] Regular backups scheduled
- [ ] Monitoring and logging setup

### 9. Performance Optimization

#### PHP-FPM Configuration
```ini
; /etc/php/8.2/fpm/pool.d/www.conf
pm = dynamic
pm.max_children = 50
pm.start_servers = 5
pm.min_spare_servers = 5
pm.max_spare_servers = 35
pm.max_requests = 1000
```

#### Redis Configuration
```conf
# /etc/redis/redis.conf
maxmemory 256mb
maxmemory-policy allkeys-lru
save 900 1
save 300 10
save 60 10000
```

### 10. Deployment Script

#### Automated Deployment
```bash
#!/bin/bash
# deploy.sh

echo "Starting deployment..."

# Pull latest changes
git pull origin main

# Install/update dependencies
composer install --optimize-autoloader --no-dev
npm install && npm run build

# Run migrations
php artisan migrate --force

# Clear caches
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Restart services
sudo systemctl reload php8.2-fpm
sudo systemctl reload nginx

echo "Deployment completed successfully!"
```

### 11. Troubleshooting

#### Common Issues
1. **500 Internal Server Error**
   - Check file permissions
   - Verify .env configuration
   - Check Laravel logs

2. **Database Connection Error**
   - Verify database credentials
   - Check database server status
   - Test connection manually

3. **Queue Jobs Not Processing**
   - Check supervisor status
   - Verify Redis connection
   - Check queue worker logs

#### Useful Commands
```bash
# Check application status
php artisan about

# Clear all caches
php artisan optimize:clear

# Check queue status
php artisan queue:work --once

# Test database connection
php artisan tinker
>>> DB::connection()->getPdo();

# Check logs
tail -f /var/www/sihuki/storage/logs/laravel.log
```

---

## 🎯 **Production Checklist**

- [ ] Environment variables configured
- [ ] Database migrated and seeded
- [ ] SSL certificate installed
- [ ] Web server configured
- [ ] Queue workers running
- [ ] Backup strategy implemented
- [ ] Monitoring setup
- [ ] Security measures applied
- [ ] Performance optimized
- [ ] Documentation updated

---

*Last Updated: September 20, 2025*
