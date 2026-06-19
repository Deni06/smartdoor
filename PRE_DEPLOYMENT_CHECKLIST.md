# Pre-Deployment Checklist

## Before Going Live - Verification Guide

### ✅ Application Files

- [ ] Semua source code terback-up
- [ ] `.env` file dibuat dan dikonfigurasi dengan benar
- [ ] `.env` NOT di-commit ke git (check `.gitignore`)
- [ ] Folder `database/` kosong atau berisi migration SQL files
- [ ] Folder `logs/` sudah dibuat
- [ ] `nginx/ssl/` berisi certificates (self-signed atau real)

### ✅ Docker Configuration

- [ ] `Dockerfile` sudah reviewed
- [ ] `docker-compose.yml` untuk dev sudah tested
- [ ] `docker-compose.prod.yml` untuk prod sudah reviewed
- [ ] Base images (php, mysql, nginx) verified dan updated
- [ ] Image sizes reasonable (check dengan `docker images`)
- [ ] `.dockerignore` configured dengan benar

### ✅ Database

- [ ] Database credentials di `.env` sudah aman
- [ ] Database backup strategy sudah dibuat
- [ ] SQL migrations/seeders sudah siap
- [ ] MySQL root password BUKAN default value
- [ ] Database user dengan limited privileges sudah setup

### ✅ PHP Configuration

- [ ] `config/php.ini` settings reviewed
- [ ] `memory_limit` sesuai dengan kebutuhan
- [ ] `upload_max_filesize` cukup untuk use case
- [ ] Timezone set correctly (Asia/Jakarta atau sesuai lokasi)
- [ ] Error logging configured (`error_log`)
- [ ] Session storage path accessible

### ✅ Database Connection

- [ ] `config/koneksi.php` dapat handle environment variables
- [ ] Database connection tested dengan Docker setup
- [ ] Connection pooling configured (jika diperlukan)
- [ ] Charset UTF-8 properly set
- [ ] SSL/TLS untuk database connection (jika diperlukan)

### ✅ Nginx / Web Server (Production)

- [ ] `nginx/nginx.conf` updated dengan domain names
- [ ] SSL certificates valid dan properly configured
- [ ] HTTP → HTTPS redirect working
- [ ] Security headers configured
- [ ] Rate limiting configured
- [ ] Gzip compression enabled
- [ ] Cache headers configured
- [ ] Access logs accessible
- [ ] Error logs accessible

### ✅ Security

- [ ] No hardcoded passwords di code
- [ ] `.env` file permissions restricted (600)
- [ ] SSL/TLS certificates valid (not self-signed di production)
- [ ] Security headers present
- [ ] SQL injection protection (using prepared statements)
- [ ] CSRF protection if applicable
- [ ] File upload validation implemented
- [ ] Input validation on all endpoints
- [ ] No debug mode di production

### ✅ Performance

- [ ] Database indexes optimized
- [ ] Caching strategy implemented (HTTP cache, database query cache)
- [ ] Static files configured untuk caching
- [ ] Gzip compression enabled
- [ ] Image optimization done
- [ ] Load testing performed (jika mungkin)
- [ ] Response times acceptable (< 2s untuk full page)

### ✅ Kubernetes (jika menggunakan K8s)

- [ ] Image pushed ke registry dengan proper tags
- [ ] ConfigMap reviewed dan aman
- [ ] Secrets properly encrypted
- [ ] Resource requests/limits set correctly
- [ ] Health checks (liveness & readiness probes) configured
- [ ] HPA scaling policy appropriate
- [ ] PVC storage class configured
- [ ] Ingress configured dengan SSL/TLS
- [ ] Network policies reviewed (jika applicable)

### ✅ Deployment Platform

#### Jika Docker Compose:
- [ ] docker-compose version compatible
- [ ] Volume mounts pointing ke correct paths
- [ ] Networks isolated properly
- [ ] Ports not conflicting dengan existing services

#### Jika AWS:
- [ ] Security groups configured
- [ ] IAM roles configured
- [ ] RDS backups enabled (jika using managed DB)
- [ ] CloudWatch monitoring setup
- [ ] ALB/NLB configured dengan health checks

#### Jika Kubernetes:
- [ ] Cluster kubeconfig configured
- [ ] Container image registry credentials
- [ ] Namespace properly isolated
- [ ] RBAC configured (jika needed)
- [ ] Network policies configured (jika needed)
- [ ] PersistentVolume provisioning working

#### Jika Traditional Server:
- [ ] PHP version compatible (7.4+)
- [ ] MySQL/MariaDB version compatible (5.7+)
- [ ] Apache/Nginx properly configured
- [ ] Modules enabled (mod_rewrite, etc)
- [ ] SSL certificates installed

### ✅ Monitoring & Logging

- [ ] Log aggregation setup (ELK, Splunk, etc)
- [ ] Application metrics collected (Prometheus, New Relic, etc)
- [ ] Alerts configured untuk critical errors
- [ ] Health check endpoints implemented
- [ ] Uptime monitoring configured
- [ ] Database query slow logs enabled
- [ ] Access logs rotation configured

### ✅ Backup & Recovery

- [ ] Database backup automated
- [ ] Backup tested dan restorable
- [ ] Application code backed up
- [ ] Backup storage redundant (multiple locations)
- [ ] Recovery time objective (RTO) defined
- [ ] Recovery point objective (RPO) defined
- [ ] Disaster recovery plan documented

### ✅ DNS & CDN (jika applicable)

- [ ] DNS records configured
- [ ] DNS propagation checked
- [ ] CDN configured (Cloudflare, AWS CloudFront, etc)
- [ ] SSL/TLS certificates valid di semua endpoints
- [ ] TTL values appropriate

### ✅ API & Integrations

- [ ] All external API endpoints tested
- [ ] API rate limits respected
- [ ] Error handling untuk API failures
- [ ] Timeout values configured
- [ ] Retry logic implemented
- [ ] API keys/tokens securely stored

### ✅ Testing

- [ ] Application functionality tested
- [ ] Database operations tested
- [ ] File uploads tested
- [ ] Authentication/authorization tested
- [ ] Cross-browser testing done (jika web frontend)
- [ ] Mobile responsiveness tested
- [ ] Performance tested (load testing)
- [ ] Security tested (OWASP top 10)
- [ ] Backup/restore tested

### ✅ Documentation

- [ ] README updated dengan correct instructions
- [ ] Deployment guide updated
- [ ] Troubleshooting guide complete
- [ ] Architecture diagram documented
- [ ] Database schema documented
- [ ] API endpoints documented (jika applicable)
- [ ] Environment variables documented
- [ ] Known issues documented

### ✅ Stakeholder Sign-off

- [ ] Manager/Product Owner approved
- [ ] Security team reviewed
- [ ] DevOps team reviewed
- [ ] QA testing passed
- [ ] Performance testing approved
- [ ] Budget approved untuk hosting

### ✅ Post-Deployment

- [ ] Deployment checklist reviewed
- [ ] All services verified running
- [ ] All endpoints responding
- [ ] Database connected properly
- [ ] Logs monitored for errors
- [ ] Performance metrics baseline captured
- [ ] 24/7 support on-call setup
- [ ] Rollback plan ready

---

## Pre-Deployment Test Commands

### Docker Compose Test
```bash
# Validate compose files
docker-compose config

# Build without starting
docker-compose build --no-cache

# Start and check
docker-compose up -d
docker-compose ps
docker-compose logs -f
```

### Health Checks
```bash
# Web health
curl -I http://localhost

# Database health
docker-compose exec db mysqladmin ping

# Application specific checks
curl http://localhost/api/health
curl http://localhost/test.php
```

### Security Scan
```bash
# Image scanning (jika menggunakan registry dengan scanning)
docker scan smartdoor:latest

# Dockerfile linting
docker run --rm -i hadolint/hadolint < Dockerfile
```

### Performance Baseline
```bash
# Load testing dengan Apache Bench
ab -n 1000 -c 10 http://localhost/

# atau dengan wrk
wrk -t12 -c400 -d30s http://localhost/

# Database query performance
docker-compose exec db mysql -u smartdoor -p -e "EXPLAIN SELECT ... ;"
```

---

## Rollback Plan

Jika terjadi masalah setelah deployment:

### Docker Compose
```bash
# Stop current version
docker-compose down

# Revert ke previous image
docker-compose up -d --build

# Atau restore dari backup
docker volume rm smartdoor_mysql_data
docker-compose up -d
# (restore database dari backup)
```

### Kubernetes
```bash
# Rollback deployment
kubectl rollout undo deployment/smartdoor-web -n smartdoor

# Check rollout history
kubectl rollout history deployment/smartdoor-web -n smartdoor

# Rollback to specific revision
kubectl rollout undo deployment/smartdoor-web --to-revision=2 -n smartdoor
```

### Git/Version Control
```bash
# Revert to previous commit
git revert <commit-hash>
git push origin main

# Tag production releases
git tag -a v1.0.0 -m "Production release"
git push origin v1.0.0
```

---

## Success Criteria

✅ **Deployment Success jika:**

1. Semua containers/pods running
2. Aplikasi accessible dan responsive
3. Database connected dan queries working
4. No critical errors di logs
5. Performance metrics acceptable
6. SSL/HTTPS working
7. Backups created successfully
8. Monitoring alerts functioning
9. Health checks passing
10. Team trained dan siap support

---

**Created:** 2024  
**Last Reviewed:** -  
**Next Review Date:** -  

Signature: _____________________ Date: ___________
