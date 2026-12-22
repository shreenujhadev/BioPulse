# BioPulse Database Backup, Retention & Recovery Guide

BioPulse stores user accounts, health assessments, saved meal plans, security tokens, and audit records in MySQL/MariaDB. Never store backup `.sql` or `.sql.gz` files inside the web root or commit them to Git.

---

## 1. Local / Self-Hosted Backup (`scripts/backup_db.sh`)

```bash
chmod +x scripts/backup_db.sh

BACKUP_DIR="$HOME/biopulse_backups" \
RETENTION_DAYS=14 \
DB_HOST=127.0.0.1 \
DB_PORT=3306 \
DB_NAME=biopulse \
DB_USER=biopulse_backup \
DB_PASS="<secret>" \
./scripts/backup_db.sh
```

What the script guarantees:
- Refuses to write inside the application directory/web root.
- Uses a temporary `0600` MySQL option file so passwords never appear in process arguments (`ps`).
- Writes compressed dumps (`biopulse_<db>_<UTC timestamp>.sql.gz`) with `0600` permissions.
- Runs `--single-transaction` for consistent InnoDB snapshots without locking active writes.
- Verifies archive integrity with `gzip -t` and rejects suspiciously tiny dumps.
- Prunes archives older than `RETENTION_DAYS` (default: 14 days).

---

## 2. Railway Production Backups (Important Note)

Railway's standard standalone MySQL template stores data on a persistent volume (`/var/lib/mysql`). **No automatic cron backup job is pre-installed inside the BioPulse container.**

Recommended production setup on Railway (choose at least one):
1. **Railway Volume Backups** *(easiest)*: Enable scheduled backups on the `MySQL` service volume inside the Railway dashboard (`MySQL → Backups`).
2. **External Scheduled `mysqldump`** *(portable off-site copy)*: Run a daily scheduled job (e.g., GitHub Actions private repo cron, a separate Railway cron service, or an external backup host) using the MySQL public proxy host/port (`MYSQL_PUBLIC_URL`) and upload the encrypted `.sql.gz` archive to private object storage (S3 / R2 / Backblaze B2 with private bucket policies).
   - Recommended minimum privilege user for backups: `SELECT, SHOW VIEW, LOCK TABLES, TRIGGER` on the BioPulse database only.

---

## 3. Recommended Retention Policy
- **Daily backups:** keep 14 days.
- **Weekly backups:** keep 4–8 weeks (in private encrypted off-site storage).
- **Pre-migration backup:** always run a manual backup before applying schema changes.

---

## 4. Restoration Procedure (Never overwrite live data blindly)

### Test restore into a separate verification database first
```bash
mysql -h <host> -P <port> -u <admin_user> -p -e "CREATE DATABASE biopulse_restore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
gunzip -c /path/to/biopulse_biopulse_<timestamp>.sql.gz | mysql -h <host> -P <port> -u <admin_user> -p biopulse_restore_test

# Verify table counts
mysql -h <host> -P <port> -u <admin_user> -p biopulse_restore_test -e "
  SELECT 'users' AS tbl, COUNT(*) AS cnt FROM users
  UNION ALL SELECT 'health_assessments', COUNT(*) FROM health_assessments
  UNION ALL SELECT 'bmi_records', COUNT(*) FROM bmi_records
  UNION ALL SELECT 'meal_plans', COUNT(*) FROM meal_plans;
"

# Drop the test database once verified
mysql -h <host> -P <port> -u <admin_user> -p -e "DROP DATABASE biopulse_restore_test;"
```

### Emergency restore to production
1. Take a snapshot of the current database first (even if partially corrupted).
2. Restore into a fresh database (`biopulse_recovered`), verify row counts and app logins.
3. Update `DB_NAME` / `MYSQLDATABASE` to point at the recovered database and redeploy.

---

## 5. Least-Privilege Database User (Production Recommendation)
Avoid connecting the web app as `root` in production where your host permits creating custom users:

```sql
CREATE USER 'biopulse_app'@'%' IDENTIFIED BY '<strong-random-password>';
GRANT SELECT, INSERT, UPDATE, DELETE ON `railway`.* TO 'biopulse_app'@'%';
FLUSH PRIVILEGES;
```
*(Run schema migrations separately with an admin/DDL user during deploys.)*
