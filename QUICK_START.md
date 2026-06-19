# Smart Door AES - Complete Docker & Deployment Setup

## 📋 Ringkasan File yang Dibuat

### Core Docker Files
- **Dockerfile** - Image untuk PHP 8.1 dengan Apache
- **docker-compose.yml** - Setup development (3 services: web, db, phpmyadmin)
- **docker-compose.prod.yml** - Setup production dengan Nginx reverse proxy dan load balancing

### Configuration Files
- **.env.example** - Template untuk environment variables
- **.dockerignore** - File yang diabaikan saat build Docker
- **config/php.ini** - Konfigurasi PHP
- **config/my.cnf** - Konfigurasi MySQL
- **config/koneksi.docker.php** - Koneksi database untuk Docker (menggunakan environment variables)

### Nginx Setup (Production)
- **nginx/nginx.conf** - Konfigurasi Nginx dengan SSL, load balancing, security headers
- **nginx/SSL_SETUP.md** - Panduan setup SSL/HTTPS (self-signed, Let's Encrypt, commercial)

### Kubernetes Deployment
- **k8s/smartdoor-deployment.yaml** - Complete Kubernetes manifest (2-5 replicas, auto-scaling)
- **k8s/README.md** - Panduan deploy ke Kubernetes

### Documentation
- **README.md** - Panduan quick start Docker
- **DEPLOYMENT_GUIDE.md** - Panduan lengkap untuk berbagai platform (VPS, AWS, GKE, Heroku, dll)
- **QUICK_START.md** - File ini

### Setup Scripts
- **setup.sh** - Bash script untuk Linux/Mac (auto-setup)
- **setup.bat** - Batch script untuk Windows (auto-setup)

---

## 🚀 Quick Start (5 menit)

### Option 1: Automatic Setup (Recommended)

**Linux/Mac:**
```bash
chmod +x setup.sh
./setup.sh
```

**Windows:**
```
Double-click setup.bat
atau
setup.bat
```

### Option 2: Manual Setup

**1. Copy environment template**
```bash
cp .env.example .env
```

**2. Create directories**
```bash
mkdir -p database logs/{apache,php,mysql} nginx/ssl
```

**3. Generate SSL certificate** (development)
```bash
openssl genrsa -out nginx/ssl/key.pem 2048
openssl req -new -x509 -key nginx/ssl/key.pem -out nginx/ssl/cert.pem -days 365
```

**4. Start containers**
```bash
# Development
docker-compose up -d

# Production (dengan Nginx & SSL)
docker-compose -f docker-compose.prod.yml up -d --build
```

**5. Access aplikasi**
- Web: http://localhost
- PHPMyAdmin: http://localhost:8080

---

## 📂 Struktur Project Setelah Setup

```
project-root/
├── Dockerfile
├── docker-compose.yml
├── docker-compose.prod.yml
├── .env.example
├── .dockerignore
├── setup.sh
├── setup.bat
├── README.md
├── DEPLOYMENT_GUIDE.md
├── QUICK_START.md
│
├── config/
│   ├── koneksi.php (existing)
│   ├── koneksi.docker.php (NEW)
│   ├── php.ini (NEW)
│   └── my.cnf (NEW)
│
├── nginx/ (NEW)
│   ├── nginx.conf
│   ├── SSL_SETUP.md
│   └── ssl/
│       ├── cert.pem (auto-generated)
│       └── key.pem (auto-generated)
│
├── k8s/ (NEW)
│   ├── smartdoor-deployment.yaml
│   └── README.md
│
├── database/ (NEW - untuk SQL files)
│   └── (letakkan .sql files di sini)
│
├── logs/ (NEW - automatically created)
│   ├── apache/
│   ├── php/
│   └── mysql/
│
├── api/
├── includes/
├── libs/
├── smartDoor_AES_GCM/
└── [existing files...]
```

---

## 🔧 Konfigurasi & Customization

### Change Default Credentials
Edit `.env`:
```env
MYSQL_USER=myuser
MYSQL_PASSWORD=mystrong_password123
MYSQL_DATABASE=mydb_name
```

### Change Ports
Edit `docker-compose.yml`:
```yaml
ports:
  - "8000:80"      # Web port
  - "3307:3306"    # MySQL port
  - "8081:80"      # PHPMyAdmin port (under phpmyadmin service)
```

### Add PHP Extensions
Edit `Dockerfile`:
```dockerfile
RUN docker-php-ext-install -j$(nproc) \
    gd \
    mysqli \
    pdo \
    pdo_mysql \
    zip \
    curl \
    bcmath        # Add this
    intl          # Add this
```

### Setup SSL di Production
Ikuti panduan di `nginx/SSL_SETUP.md` untuk Let's Encrypt atau commercial certificates.

---

## 📊 Container Services

### Development Setup (docker-compose.yml)

| Service | Image | Port | Akses |
|---------|-------|------|-------|
| web | PHP 8.1-Apache | 80 | http://localhost |
| db | MySQL 8.0 | 3306 | localhost:3306 |
| phpmyadmin | phpmyadmin | 8080 | http://localhost:8080 |

### Production Setup (docker-compose.prod.yml)

| Service | Image | Port | Akses |
|---------|-------|------|-------|
| nginx | Nginx:alpine | 80, 443 | https://domain |
| web | PHP 8.1-Apache (×2 replicas) | internal | via Nginx |
| db | MySQL 8.0 | internal | via Docker network |
| phpmyadmin | phpmyadmin | internal | via Nginx subdomain |

---

## 🎯 Deployment Options

### 1. Docker Compose (Recommended untuk small-medium projects)
```bash
docker-compose up -d
```
✅ Simple | ❌ Single host | ⚠️ Limited scaling

### 2. Docker Swarm (Multi-host)
```bash
docker swarm init
docker stack deploy -c docker-compose.prod.yml smartdoor
```
✅ Scalable | ✅ Multi-host | ⚠️ Less features than K8s

### 3. Kubernetes (Enterprise-grade)
```bash
kubectl apply -f k8s/smartdoor-deployment.yaml
```
✅ Highly scalable | ✅ Auto-healing | ✅ Advanced features | ❌ Complex

### 4. Cloud Platforms

**AWS EC2:**
- Jalankan setup di EC2 instance
- Gunakan RDS untuk managed database (optional)

**AWS Elastic Beanstalk:**
```bash
eb create smartdoor-env
```

**Google Cloud Run + Cloud SQL:**
- Deploy image ke Cloud Run
- Connect ke managed Cloud SQL

**DigitalOcean App Platform:**
- Push code ke GitHub
- Connect repo di App Platform

**Heroku:**
```bash
git push heroku main
```

---

## 🔒 Security Best Practices

### 1. Environment Variables
Jangan hardcode credentials. Gunakan `.env`:
```env
MYSQL_PASSWORD=strong_random_password_here
MYSQL_ROOT_PASSWORD=even_stronger_password
```

### 2. SSL/HTTPS
Update `nginx/nginx.conf` dengan domain Anda dan setup SSL certificates:
- Development: Self-signed (untuk testing)
- Production: Let's Encrypt atau commercial cert

### 3. Rate Limiting
Sudah configured di `nginx/nginx.conf`:
```nginx
limit_req zone=general burst=20 nodelay;
limit_req zone=login burst=3 nodelay;
```

### 4. Security Headers
Sudah configured:
```
X-Frame-Options: SAMEORIGIN
X-Content-Type-Options: nosniff
Strict-Transport-Security: max-age=31536000
```

### 5. Database Backups
Setup automated backup script:
```bash
# Create backup
docker-compose exec db mysqldump -u smartdoor -p smartdoor_db > backup_$(date +%Y%m%d).sql

# Restore
docker-compose exec -T db mysql -u smartdoor -p smartdoor_db < backup_name.sql
```

---

## 🐛 Troubleshooting

### Container tidak start
```bash
# Check logs
docker-compose logs -f web
docker-compose logs -f db

# Rebuild
docker-compose build --no-cache
```

### Database connection error
```bash
# Verify MySQL is running
docker-compose ps

# Check credentials di .env match dengan config

# Restart database
docker-compose restart db
```

### Port already in use
```bash
# Find process
lsof -i :80  # Linux/Mac
netstat -ano | findstr :80  # Windows

# Change port di docker-compose.yml
```

### File permission denied
```bash
docker-compose exec web chown -R www-data:www-data /var/www/html
docker-compose exec web chmod -R 755 /var/www/html
```

---

## 📈 Monitoring & Logs

### Real-time Logs
```bash
docker-compose logs -f           # All services
docker-compose logs -f web       # Specific service
docker-compose logs -f --tail=50 # Last 50 lines
```

### Resource Usage
```bash
docker stats
```

### Database Monitoring
Akses PHPMyAdmin di http://localhost:8080

---

## 🔄 Update & Maintenance

### Update Docker Image
```bash
# Pull latest base images
docker-compose pull

# Rebuild
docker-compose build --no-cache

# Restart
docker-compose up -d
```

### Update Application Code
```bash
# Pull latest code
git pull origin main

# Restart web service
docker-compose restart web
```

### Database Migrations
```bash
# Execute SQL file
docker-compose exec -T db mysql -u smartdoor -p smartdoor_db < migration.sql
```

---

## 📞 Support & Resources

### Documentation
- Docker: https://docs.docker.com
- Docker Compose: https://docs.docker.com/compose
- Kubernetes: https://kubernetes.io/docs
- Nginx: https://nginx.org/en/docs
- PHP: https://www.php.net/docs.php

### Community
- Docker Hub: https://hub.docker.com
- GitHub: https://github.com
- Stack Overflow: https://stackoverflow.com

---

## ✨ Next Steps

1. **Test di development:**
   - Run `setup.sh` atau `setup.bat`
   - Akses http://localhost
   - Test database connections

2. **Prepare untuk production:**
   - Update `.env` dengan production credentials
   - Setup SSL certificates
   - Configure domain names
   - Test health checks

3. **Deploy:**
   - Pilih platform (VPS, AWS, K8s, etc)
   - Follow deployment guide sesuai platform
   - Monitor logs dan performance

4. **Maintenance:**
   - Setup automated backups
   - Monitor resource usage
   - Keep containers updated
   - Monitor security

---

## 📝 Notes

- Default MySQL credentials (development): user=`smartdoor`, password=`smartdoor123`
- Change credentials di `.env` untuk production
- PHPMyAdmin tersedia di `http://localhost:8080`
- Nginx reverse proxy (production) handle SSL/HTTPS
- Auto-scaling configured untuk Kubernetes deployment
- Logs tersimpan di folder `logs/`

---

**Version:** 1.0  
**Last Updated:** 2024  
**Created for:** Smart Door AES Project
