# Panduan Deployment untuk Berbagai Platform

## 1. Deploy di VPS/Cloud Server (Ubuntu/Debian)

### Prerequisites
```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install Docker
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh

# Install Docker Compose
sudo curl -L "https://github.com/docker/compose/releases/latest/download/docker-compose-$(uname -s)-$(uname -m)" -o /usr/local/bin/docker-compose
sudo chmod +x /usr/local/bin/docker-compose

# Verifikasi installation
docker --version
docker-compose --version
```

### Deployment Steps
```bash
# Clone/copy project ke server
cd /var/www/smartdoor

# Setup environment
cp .env.example .env
nano .env  # Edit dengan credentials Anda

# Generate SSL certificates
mkdir -p nginx/ssl
openssl genrsa -out nginx/ssl/key.pem 2048
openssl req -new -x509 -key nginx/ssl/key.pem -out nginx/ssl/cert.pem -days 365

# Build dan run dengan production compose file
docker-compose -f docker-compose.prod.yml up -d --build

# Verifikasi
docker-compose -f docker-compose.prod.yml ps
```

## 2. Deploy di AWS EC2

### Launch EC2 Instance
1. AMI: Ubuntu 20.04 LTS
2. Instance Type: t3.medium (minimum)
3. Security Group: Allow ports 80, 443, 3306, 8080

### Setup
```bash
# SSH ke instance
ssh -i key.pem ubuntu@your-instance-ip

# Follow langkah-langkah VPS di atas
```

## 3. Deploy di DigitalOcean

### Create Droplet
1. OS: Ubuntu 20.04 x64
2. Size: $6/month (1GB RAM minimum)
3. Region: Pilih terdekat

### Setup
```bash
# SSH ke droplet
ssh root@your-droplet-ip

# Follow langkah-langkah VPS di atas
```

## 4. Deploy di Docker Swarm

```bash
# Initialize Swarm (pada manager node)
docker swarm init

# Deploy stack
docker stack deploy -c docker-compose.prod.yml smartdoor

# Check status
docker stack services smartdoor
```

## 5. Deploy di Kubernetes (GKE, EKS, AKS)

```bash
# Configure kubectl untuk cluster Anda
kubectl config use-context your-cluster

# Build dan push image
docker build -t gcr.io/your-project/smartdoor:latest .
docker push gcr.io/your-project/smartdoor:latest

# Update k8s/smartdoor-deployment.yaml dengan image Anda
# Deploy
kubectl apply -f k8s/smartdoor-deployment.yaml

# Check deployment
kubectl get pods -n smartdoor
```

## 6. Deploy di AWS Elastic Beanstalk

### Prepare
```bash
# Install EB CLI
pip install awsebcli

# Initialize
eb init -p docker smartdoor
eb create smartdoor-env
```

### Dockerrun.aws.json
```json
{
  "AWSEBDockerrunVersion": 2,
  "containerDefinitions": [
    {
      "name": "smartdoor-web",
      "image": "your-registry/smartdoor:latest",
      "essential": true,
      "memory": 512,
      "portMappings": [
        {
          "containerPort": 80,
          "hostPort": 80
        }
      ]
    }
  ]
}
```

### Deploy
```bash
eb deploy
```

## 7. Deploy di Heroku

### Setup
```bash
# Login ke Heroku
heroku login

# Create app
heroku create smartdoor

# Add buildpack
heroku buildpacks:add heroku/php
heroku buildpacks:add --index 1 heroku/docker
```

### Procfile
```
web: vendor/bin/heroku-php-apache2 /
```

### Deploy
```bash
git push heroku main
```

## 8. Deploy Manual (Traditional)

Jika tidak ingin menggunakan Docker:

### Requirements
- PHP 7.4+
- MySQL 5.7+
- Apache dengan mod_rewrite
- PHP extensions: mysqli, pdo, pdo_mysql

### Steps
```bash
# Copy files ke web root
cp -r . /var/www/html/smartdoor

# Set permissions
chown -R www-data:www-data /var/www/html/smartdoor
chmod -R 755 /var/www/html/smartdoor

# Edit config/koneksi.php dengan database credentials

# Setup Apache vhost
# ... (lihat bagian Apache Configuration di bawah)

# Restart Apache
sudo systemctl restart apache2
```

## Apache Configuration

```apache
<VirtualHost *:80>
    ServerName smartdoor.example.com
    ServerAlias www.smartdoor.example.com
    DocumentRoot /var/www/html/smartdoor

    <Directory /var/www/html/smartdoor>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/smartdoor_error.log
    CustomLog ${APACHE_LOG_DIR}/smartdoor_access.log combined

    # Enable HTTPS redirect
    RewriteEngine On
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</VirtualHost>

<VirtualHost *:443>
    ServerName smartdoor.example.com
    ServerAlias www.smartdoor.example.com
    DocumentRoot /var/www/html/smartdoor

    SSLEngine on
    SSLCertificateFile /etc/ssl/certs/cert.pem
    SSLCertificateKeyFile /etc/ssl/private/key.pem

    <Directory /var/www/html/smartdoor>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/smartdoor_error.log
    CustomLog ${APACHE_LOG_DIR}/smartdoor_access.log combined
</VirtualHost>
```

## Health Check

Setelah deployment, verify:

```bash
# Check if web accessible
curl -I https://smartdoor.example.com

# Check database connection
curl -I https://smartdoor.example.com/test.php

# Check logs
docker-compose logs -f web
docker-compose logs -f db

# Monitor resources
docker stats
```

## Backup Strategy

### Automated Backup
```bash
#!/bin/bash
# backup.sh

BACKUP_DIR="/backups/smartdoor"
DATE=$(date +%Y%m%d_%H%M%S)

# Backup database
docker-compose exec -T db mysqldump -u smartdoor -psmartdoor123 smartdoor_db > \
    $BACKUP_DIR/db_backup_$DATE.sql

# Backup application files
tar -czf $BACKUP_DIR/app_backup_$DATE.tar.gz /var/www/smartdoor

# Keep only last 7 backups
find $BACKUP_DIR -type f -mtime +7 -delete
```

Setup cron:
```bash
0 2 * * * /path/to/backup.sh  # Backup setiap hari jam 2 pagi
```

### Manual Backup
```bash
# Database
docker-compose exec db mysqldump -u smartdoor -psmartdoor123 smartdoor_db > backup.sql

# Restore
docker-compose exec -T db mysql -u smartdoor -psmartdoor123 smartdoor_db < backup.sql
```

## Troubleshooting

### Port Already in Use
```bash
# Find process using port
lsof -i :80
# Kill process
kill -9 PID
```

### Persistent Storage Issues
```bash
# Check Docker volumes
docker volume ls
docker volume inspect smartdoor_mysql_data

# Backup volume
docker run --rm -v smartdoor_mysql_data:/data -v $(pwd):/backup \
    alpine tar czf /backup/mysql_data.tar.gz -C /data .
```

### Permission Issues
```bash
docker-compose exec web chown -R www-data:www-data /var/www/html
docker-compose exec web chmod -R 755 /var/www/html
```

## Monitoring & Logs

```bash
# Real-time logs
docker-compose logs -f

# Specific service
docker-compose logs -f web

# Last 100 lines
docker-compose logs --tail=100 web

# Timestamps
docker-compose logs -f --timestamps web
```
