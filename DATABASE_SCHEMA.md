# 📊 Smart Door AES - Database Documentation

## Database Overview

**Database Name:** `smartdoor_db` (atau sesuai `.env`)  
**Character Set:** utf8mb4 (UTF-8)  
**Engine:** InnoDB  
**Default User:** smartdoor / smartdoor123

---

## 📋 Tables Schema

### 1. **user** - User Accounts

```
id_user           : INT (Primary Key, Auto Increment)
email             : VARCHAR(100) - Unique identifier
name              : VARCHAR(100) - User full name
password          : VARCHAR(100) - Hashed password (bcrypt)
is_admin          : TINYINT(1) - 1=Admin, 0=Regular User
status            : INT - 1=Active, 0=Inactive
created_at        : DATETIME - Created timestamp
updated_at        : DATETIME - Last updated timestamp
created_by        : INT - User ID who created
updated_by        : INT - User ID who updated
```

**Default Data:**
```
id_user: 1
email: admin@example.com
name: Admin
password: (hashed - bcrypt)
is_admin: 1
status: 1
created_at: 2024-05-01 21:37:05
```

**Relationships:**
- One user can have multiple door_logs
- One user can have multiple door_access
- One user can create/update other users

---

### 2. **door** - Door/Lock Information

```
id_door           : INT (Primary Key, Auto Increment)
door_name         : VARCHAR(100) - Name of the door
location          : VARCHAR(100) - Physical location
status            : INT - 1=Locked, 0=Unlocked, 2=Error, 3=Disabled
created_at        : DATETIME - Created timestamp
updated_at        : DATETIME - Last updated timestamp
created_by        : INT - User ID who created
updated_by        : INT - User ID who updated
```

**Example:**
```
id_door: 1
door_name: Main Gate
location: Front Entrance
status: 1 (Locked)
created_by: 1 (Admin)
```

**Relationships:**
- One door can have multiple door_logs
- One door can be accessed by multiple users (via user_access)

---

### 3. **door_logs** - Access Logs

```
id_door_logs      : INT (Primary Key, Auto Increment)
id_user           : INT (Foreign Key → user.id_user)
id_door           : INT (Foreign Key → door.id_door)
action            : INT - 1=Open, 0=Close, 2=Denied, 3=Error
created_at        : DATETIME - Timestamp of action
```

**Example:**
```
id_door_logs: 101
id_user: 1
id_door: 1
action: 1 (Opened)
created_at: 2024-05-10 14:30:45
```

**Purpose:**
- Audit trail for all door access attempts
- Security monitoring
- Usage analytics

---

### 4. **user_access** - User-Door Access Control

```
id_user_access    : INT (Primary Key, Auto Increment)
id_user           : INT (Foreign Key → user.id_user)
id_door           : INT (Foreign Key → door.id_door)
```

**Example:**
```
id_user_access: 1
id_user: 2
id_door: 1
```

Meaning: User ID 2 has access to Door ID 1

**Purpose:**
- Define which users can access which doors
- Access control list (ACL)
- Many-to-many relationship

---

## 🔑 Indexes & Constraints

### Primary Keys
- `user.id_user`
- `door.id_door`
- `door_logs.id_door_logs`
- `user_access.id_user_access`

### Auto-Increment Starting Values
- `user.id_user` → Starts at 2 (1 is default admin)
- `door.id_door` → Starts at 1
- `door_logs.id_door_logs` → Starts at 1
- `user_access.id_user_access` → Starts at 1

### Missing Constraints (Recommendations)

**Add Foreign Keys untuk data integrity:**

```sql
-- User → Door Logs
ALTER TABLE door_logs 
ADD CONSTRAINT fk_door_logs_user 
FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE;

ALTER TABLE door_logs 
ADD CONSTRAINT fk_door_logs_door 
FOREIGN KEY (id_door) REFERENCES door(id_door) ON DELETE CASCADE;

-- User Access
ALTER TABLE user_access 
ADD CONSTRAINT fk_user_access_user 
FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE;

ALTER TABLE user_access 
ADD CONSTRAINT fk_user_access_door 
FOREIGN KEY (id_door) REFERENCES door(id_door) ON DELETE CASCADE;

-- User References
ALTER TABLE door 
ADD CONSTRAINT fk_door_created_by 
FOREIGN KEY (created_by) REFERENCES user(id_user);

ALTER TABLE user 
ADD CONSTRAINT fk_user_created_by 
FOREIGN KEY (created_by) REFERENCES user(id_user);
```

---

## 🔄 Data Relationships (ER Diagram)

```
┌─────────┐
│  user   │
├─────────┤
│ id_user │◄──┐
│ email   │   │
│ name    │   │
│ password│   │
│ is_admin│   │
│ status  │   │
└─────────┘   │
    ▲         │
    │         │
    │ created_by / updated_by
    │         │
┌───┴──────┐  │
│   door   │  │
├──────────┤  │
│ id_door  │  │
│ door_name│  │
│ location │  │
│ status   │──┘
└──┬───────┘
   │
   │ (1 to Many)
   │
┌──▼──────────┐
│ door_logs   │
├─────────────┤
│ id_door_logs│
│ id_user    ├────→ user
│ id_door    ├────→ door
│ action     │
│ created_at │
└─────────────┘

┌──────────────┐
│ user_access  │
├──────────────┤
│id_user_access│
│ id_user     ├────→ user (Many to Many)
│ id_door     ├────→ door
└──────────────┘
```

---

## 💾 Sample Data Queries

### Get all users and their accessible doors
```sql
SELECT u.id_user, u.name, u.email, d.id_door, d.door_name
FROM user u
LEFT JOIN user_access ua ON u.id_user = ua.id_user
LEFT JOIN door d ON ua.id_door = d.id_door
WHERE u.status = 1;
```

### Get access logs for a specific door
```sql
SELECT dl.id_door_logs, u.name, d.door_name, dl.action, dl.created_at
FROM door_logs dl
JOIN user u ON dl.id_user = u.id_user
JOIN door d ON dl.id_door = d.id_door
WHERE dl.id_door = 1
ORDER BY dl.created_at DESC;
```

### Get users with admin access
```sql
SELECT * FROM user WHERE is_admin = 1 AND status = 1;
```

### Check user's accessible doors
```sql
SELECT d.* FROM door d
JOIN user_access ua ON d.id_door = ua.id_door
WHERE ua.id_user = 2;
```

---

## 🔐 Default Credentials

| Field | Value |
|-------|-------|
| Username/Email | admin@example.com |
| Password | (Already hashed in DB) |
| User ID | 1 |
| Role | Admin (is_admin = 1) |
| Status | Active (1) |

**Password Hashing:** bcrypt ($2y$10$...)

To generate new password:
```php
$hashedPassword = password_hash('newpassword', PASSWORD_BCRYPT);
```

---

## 📝 Common Operations

### Add New Door
```sql
INSERT INTO door (door_name, location, status, created_at, created_by)
VALUES ('Office Door', 'Building A - Floor 2', 1, NOW(), 1);
```

### Add New User
```sql
INSERT INTO user (email, name, password, is_admin, status, created_at, created_by)
VALUES (
  'user@example.com',
  'John Doe',
  '$2y$10$...',
  0,
  1,
  NOW(),
  1
);
```

### Grant User Access to Door
```sql
INSERT INTO user_access (id_user, id_door)
VALUES (2, 1);
```

### Log Door Access
```sql
INSERT INTO door_logs (id_user, id_door, action, created_at)
VALUES (2, 1, 1, NOW());
```

---

## 🔄 Backup & Restore

### Export Database (Manual)
```bash
docker-compose exec db mysqldump -u smartdoor -p smartdoor_db > backup.sql
```

### Import Database (Manual)
```bash
docker-compose exec -T db mysql -u smartdoor -p smartdoor_db < backup.sql
```

### Automated Backup Script
```bash
#!/bin/bash
BACKUP_DIR="/backups"
DATE=$(date +%Y%m%d_%H%M%S)

docker-compose exec -T db mysqldump -u smartdoor -p smartdoor_db > \
  $BACKUP_DIR/smartdoor_$DATE.sql
```

---

## 🚀 Docker Auto-Import

**File location:**
```
project-root/database/smartdoor_init.sql
```

**Automatic import happens:**
1. First time Docker container starts
2. Files are placed in `/docker-entrypoint-initdb.d/`
3. MySQL executes all `.sql` files in alphabetical order
4. Only runs if database doesn't exist yet

**To reimport:**
```bash
# Delete and recreate volume
docker-compose down -v
docker-compose up -d
```

---

## 📋 SQL Schema Version

- **Version:** 1.0
- **Created:** 2024-05-01
- **Last Modified:** 2024-05-01
- **Character Set:** utf8mb4
- **Collation:** utf8mb4_general_ci / latin1_swedish_ci

---

## ⚙️ Performance Considerations

### Recommended Indexes (Performance)
```sql
-- Speed up user login
CREATE INDEX idx_user_email ON user(email);

-- Speed up door access queries
CREATE INDEX idx_door_logs_door ON door_logs(id_door);
CREATE INDEX idx_door_logs_user ON door_logs(id_user);
CREATE INDEX idx_door_logs_created ON door_logs(created_at);

-- Speed up user access queries
CREATE INDEX idx_user_access_user ON user_access(id_user);
CREATE INDEX idx_user_access_door ON user_access(id_door);
```

### Connection Pooling
For production, consider:
- Connection pool size: 20-50
- Min idle connections: 5
- Max connection lifetime: 300 seconds

---

## 🔒 Security Best Practices

1. **Password Storage**
   - Always use bcrypt or similar
   - Never store plaintext passwords
   - Use at least 10 rounds for bcrypt

2. **Access Control**
   - Use user_access table for fine-grained control
   - Implement role-based access control (RBAC)
   - Log all access attempts

3. **Audit Trail**
   - door_logs table tracks all access
   - Review logs regularly
   - Archive old logs for compliance

4. **Data Protection**
   - Enable SSL for database connections
   - Encrypt sensitive data at rest
   - Regular backups to secure location

---

## 📞 Troubleshooting

### Check if database exists
```bash
docker-compose exec db mysql -u root -p -e "SHOW DATABASES;"
```

### Check table structure
```bash
docker-compose exec db mysql -u smartdoor -p smartdoor_db -e "DESC user;"
```

### Check data
```bash
docker-compose exec db mysql -u smartdoor -p smartdoor_db -e "SELECT * FROM user;"
```

### Reset database
```bash
docker-compose down -v  # Remove volume
docker-compose up -d    # Recreate and reimport
```

---

**For questions about database schema or modifications, refer to this documentation.**
