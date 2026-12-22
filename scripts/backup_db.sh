#!/usr/bin/env bash
# scripts/backup_db.sh — Secure gzipped MySQL/MariaDB backup stored OUTSIDE public web directories.
# Usage:
#   BACKUP_DIR="$HOME/biopulse_backups" DB_HOST=127.0.0.1 DB_PORT=3306 DB_NAME=biopulse DB_USER=root DB_PASS="" ./scripts/backup_db.sh
#
# Never prints passwords; writes files with mode 0600; supports optional retention pruning (RETENTION_DAYS=14).

set -euo pipefail

BACKUP_DIR="${BACKUP_DIR:-$HOME/biopulse_backups}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
DB_HOST="${DB_HOST:-${MYSQLHOST:-127.0.0.1}}"
DB_PORT="${DB_PORT:-${MYSQLPORT:-3306}}"
DB_NAME="${DB_NAME:-${MYSQLDATABASE:-biopulse}}"
DB_USER="${DB_USER:-${MYSQLUSER:-root}}"
DB_PASS="${DB_PASS:-${MYSQLPASSWORD:-}}"
MYSQLDUMP_BIN="${MYSQLDUMP_BIN:-mysqldump}"
MYSQL_SOCKET="${MYSQL_SOCKET:-}"

# Guard: never store backups inside the web repository directory
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
mkdir -p "${BACKUP_DIR}"
BACKUP_REAL="$(cd "${BACKUP_DIR}" && pwd)"
case "${BACKUP_REAL}/" in
  "${APP_ROOT}/"*)
    echo "[backup] ERROR: BACKUP_DIR must be outside the web root (${APP_ROOT})." >&2
    exit 1
    ;;
esac

chmod 700 "${BACKUP_REAL}"
TIMESTAMP="$(date -u +%Y%m%dT%H%M%SZ)"
OUT_FILE="${BACKUP_REAL}/biopulse_${DB_NAME}_${TIMESTAMP}.sql.gz"
TMP_CNF="$(mktemp)"
chmod 600 "${TMP_CNF}"
trap 'rm -f "${TMP_CNF}"' EXIT

{
  echo "[client]"
  echo "user=${DB_USER}"
  if [[ -n "${DB_PASS}" ]]; then
    echo "password=${DB_PASS}"
  fi
  if [[ -n "${MYSQL_SOCKET}" ]]; then
    echo "socket=${MYSQL_SOCKET}"
  else
    echo "host=${DB_HOST}"
    echo "port=${DB_PORT}"
  fi
} > "${TMP_CNF}"

"${MYSQLDUMP_BIN}" --defaults-extra-file="${TMP_CNF}" \
  --single-transaction \
  --routines \
  --triggers \
  --quick \
  --no-tablespaces \
  "${DB_NAME}" | gzip -9 > "${OUT_FILE}"

chmod 600 "${OUT_FILE}"

# Basic integrity check: ensure gzip archive is readable and non-empty
gzip -t "${OUT_FILE}"
BYTES="$(wc -c < "${OUT_FILE}" | tr -d ' ')"
if [[ "${BYTES}" -lt 200 ]]; then
  echo "[backup] ERROR: Backup file looks unexpectedly small (${BYTES} bytes)." >&2
  exit 1
fi

echo "[backup] OK: ${OUT_FILE} (${BYTES} bytes)"

# Prune backups older than RETENTION_DAYS
if [[ "${RETENTION_DAYS}" =~ ^[0-9]+$ ]] && [[ "${RETENTION_DAYS}" -gt 0 ]]; then
  find "${BACKUP_REAL}" -maxdepth 1 -name "biopulse_${DB_NAME}_*.sql.gz" -type f -mtime +"${RETENTION_DAYS}" -delete
fi
