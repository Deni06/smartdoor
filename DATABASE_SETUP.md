# 🗄️ Database Setup untuk Docker

## Quick Setup (3 steps)

### Step 1: Pindahkan db.sql ke folder database
```bash
# Ganti nama atau gunakan direktori database yang sudah dibuat
cp db.sql database/01_smartdoor_init.sql
```

### Step 2: Jalankan Docker (Database otomatis diimport)
```bash
docker-compose up -d
```

**Tunggu 30 detik** hingga MySQL fully initialized.

### Step 3: Verifikasi
```bash
# Check jika database sudah ada
docker-compose exec db mysql -u smartdoor -p smartdoor_db -e "SHOW TABLES;"
```

Hasilnya seharusnya:
```
+--------------------+
| Tables_in_smartdoor_db |
+--------------------+
| door               |
| door_logs          |
| user               |
| user_access        |
+--------------------+
```

---

## 📁 Folder Structure

```
project-root/
├── docker-compose.yml
├── ...
└── database/                    ← Buat folder ini jika belum ada
    ├── 01_smartdoor_init.sql    ← Letakkan db.sql di sini
    └── 02_additional_data.sql   ← (Optional) File SQL tambahan
```

---

## 🔄 Bagaimana Docker Import Database?

### Automatic Process

1. **Pertama kali start container:**
   ```bash
   docker-compose up -d
   ```

2. **Docker melihat volume mount:**
   ```yaml
   volumes:
     - ./database:/docker-entrypoint-initdb.d
   ```

3. **MySQL container menjalankan:**
   - Buat database (dari MYSQL_DATABASE env var)
   - Execute ALL .sql files di `/docker-entrypoint-initdb.d/` (alphabetical order)
   - Files diexecute dengan user credentials dari env vars

4. **Hasilnya:**
   - Database ✅ tercipta
   - Tables ✅ terbuat
   - Sample data ✅ terimport
   - User credentials ✅ siap digunakan

---

## 📝 File Naming Convention

Untuk kontrol urutan eksekusi, gunakan prefix nomor:

```
database/
├── 01_smartdoor_init.sql       ← Main schema & tables
├── 02_foreign_keys.sql         ← Tambahan constraints
├── 03_sample_data.sql          ← Sample data
├── 04_initial_setup.sql        ← Initial configuration
└── 99_backup_original.sql      ← Keep as reference
```

**Urutan eksekusi:** 01 → 02 → 03 → 04 → 99

---

## ✏️ Customize db.sql untuk Docker

Jika file db.sql Anda sudah include CREATE DATABASE, bisa jadi error. **Solusi:**

### Option 1: Remove "CREATE DATABASE" dari db.sql

Jika file dimulai dengan:
```sql
CREATE DATABASE `ta`;
USE `ta`;
```

**Ubah menjadi:**
```sql
-- Database dibuat oleh Docker (from env vars)
-- USE smartdoor_db;
-- Langsung ke table creation:
```

### Option 2: Edit docker-compose.yml

Jika mau db.sql tetap as-is, edit file untuk skip error:

Ubah di `docker-compose.yml`:
```yaml
db:
  image: mysql:8.0
  environment:
    MYSQL_DATABASE: ta  # Match dengan database di db.sql
```

---

## 🔧 Advanced Setup

### Multiple Database Files

Jika punya data terpisah, pisahkan jadi multiple files:

```
database/
├── 01_tables.sql         (CREATE TABLE statements)
├── 02_constraints.sql    (FOREIGN KEY, INDEXES)
├── 03_user_seed.sql      (INSERT admin user)
├── 04_doors_seed.sql     (INSERT sample doors)
└── 05_access_seed.sql    (INSERT initial access rules)
```

**03_user_seed.sql example:**
```sql
USE smartdoor_db;

INSERT INTO user (email, name, password, is_admin, status, created_at, created_by)
VALUES 
  ('admin@smartdoor.com', 'Administrator', '$2y$10$...', 1, 1, NOW(), 0),
  ('guard@smartdoor.com', 'Security Guard', '$2y$10$...', 0, 1, NOW(), 1);
```

### Reset & Reimport

Jika ingin reimport database:

```bash
# Backup data (optional)
docker-compose exec db mysqldump -u smartdoor -p smartdoor_db > backup.sql

# Delete volume dan container
docker-compose down -v

# Restart (database terimport otomatis)
docker-compose up -d
```

---

## 🔍 Verify Database Import

### Check Logs
```bash
# Lihat logs MySQL saat startup
docker-compose logs db
```

Cari pesan:
```
[Entrypoint] / init process in progress ...
[Entrypoint] Executing sql files...
[Entrypoint] Finished sql initialization.
```

### Connect ke Database
```bash
# Login ke MySQL
docker-compose exec db mysql -u smartdoor -p smartdoor_db

# Di dalam MySQL:
SHOW TABLES;
SELECT COUNT(*) FROM user;
SELECT * FROM user;
```

### Check File Permissions
```bash
# Verify files readable
ls -la database/

# Should show:
# -rw-r--r-- 01_smartdoor_init.sql
# -rw-r--r-- 02_...sql
```

---

## 🆘 Troubleshooting

### Error: "Unknown database"

**Penyebab:** File db.sql memiliki `CREATE DATABASE` dengan nama berbeda

**Solusi:**
```sql
-- Ubah di db.sql dari:
CREATE DATABASE `ta`;
USE `ta`;

-- Menjadi:
USE smartdoor_db;
-- (Docker otomatis create dengan MYSQL_DATABASE env var)
```

### Error: "Access denied"

**Penyebab:** Username/password tidak match di .env

**Check:**
```bash
cat .env | grep MYSQL
```

Harus match dengan file db.sql atau Docker akan create user otomatis.

### Tables tidak tercipta

**Debug:**
```bash
# Check jika database ada
docker-compose exec db mysql -u root -p -e "SHOW DATABASES;"

# Check jika SQL files ada di folder
ls -la database/

# Check logs
docker-compose logs db
```

---

## 📊 Database Size & Performance

### Check Database Size
```bash
docker-compose exec db mysql -u smartdoor -p -e \
  "SELECT table_name, ROUND(((data_length + index_length) / 1024 / 1024), 2) \
   FROM information_schema.tables WHERE table_schema='smartdoor_db';"
```

### Optimize Tables
```bash
docker-compose exec db mysql -u smartdoor -p smartdoor_db -e \
  "OPTIMIZE TABLE user, door, door_logs, user_access;"
```

---

## 💾 Backup Strategy

### Automated Backup Script

Buat file `backup-db.sh`:

```bash
#!/bin/bash
BACKUP_DIR="./backups"
DATE=$(date +%Y%m%d_%H%M%S)

mkdir -p $BACKUP_DIR

echo "Creating backup: smartdoor_$DATE.sql"
docker-compose exec -T db mysqldump \
  -u smartdoor \
  -psmartdoor123 \
  smartdoor_db \
  > $BACKUP_DIR/smartdoor_$DATE.sql

echo "Backup selesai: $BACKUP_DIR/smartdoor_$DATE.sql"

# Keep only last 7 backups
find $BACKUP_DIR -type f -mtime +7 -delete
```

### Run Backup
```bash
chmod +x backup-db.sh
./backup-db.sh
```

### Restore from Backup
```bash
docker-compose exec -T db mysql -u smartdoor -p smartdoor_db < backups/smartdoor_20240510_143045.sql
```

---

## 🔐 Security Notes

1. **Change default credentials sebelum production:**
   ```bash
   # Edit .env
   MYSQL_USER=myuser
   MYSQL_PASSWORD=strong_password_123
   MYSQL_ROOT_PASSWORD=even_stronger_root_password
   ```

2. **Don't commit .env ke git:**
   ```bash
   echo ".env" >> .gitignore
   ```

3. **Database backups should be encrypted:**
   ```bash
   # Encrypt backup
   openssl enc -aes-256-cbc -in backup.sql -out backup.sql.enc
   
   # Decrypt backup
   openssl enc -aes-256-cbc -d -in backup.sql.enc -out backup.sql
   ```

4. **Restrict access:**
   - Database hanya accessible dari web container (Docker network)
   - Tidak expose port 3306 ke internet

---

## 📋 Database Maintenance Checklist

### Daily
- [ ] Monitor disk space
- [ ] Check for errors in logs

### Weekly
- [ ] Create backup
- [ ] Test backup restoration
- [ ] Check database size

### Monthly
- [ ] Optimize tables
- [ ] Review slow query logs
- [ ] Update statistics

### Quarterly
- [ ] Full database audit
- [ ] Security review
- [ ] Capacity planning

---

## 🎯 Best Practices

✅ **DO:**
- Backup regularly
- Use strong passwords
- Encrypt sensitive data
- Monitor performance
- Document schema changes

❌ **DON'T:**
- Expose database to internet
- Use default credentials
- Skip backups
- Ignore errors in logs
- Hardcode credentials

---

**Next Step:** Run `docker-compose up -d` dan verify database sudah terimport! ✅
