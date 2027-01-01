#!/usr/bin/env bash
# Run only inside the disposable MariaDB test server. Never use deployment credentials.
set -euo pipefail
[[ ${MYSQL_DATABASE:-} == sitepulse_test && ${MYSQL_USER:-} == sitepulse_ci ]] || exit 1
export MYSQL_PWD="${MYSQL_ROOT_PASSWORD:?}"
unset MYSQL_ROOT_PASSWORD

sql() {
    mariadb --no-defaults --protocol=socket --socket="${MYSQL_SOCKET:-/run/mysqld/mysqld.sock}" \
        --user=root --default-character-set=utf8mb4 --batch --skip-column-names "$@"
}

dump() {
    mariadb-dump --no-defaults --protocol=socket --socket="${MYSQL_SOCKET:-/run/mysqld/mysqld.sock}" \
        --user=root --default-character-set=utf8mb4 --single-transaction --skip-comments \
        --order-by-primary --hex-blob --skip-add-drop-table "$@"
}

# Refuse existing schemas. Copy only DDL and the migration ledger from the empty installation.
sql -e 'CREATE DATABASE sp_fixture CHARACTER SET utf8mb4'
trap 'sql -e "DROP DATABASE sp_fixture"' EXIT
sql -e 'CREATE DATABASE sp_restore CHARACTER SET utf8mb4'
trap 'sql -e "DROP DATABASE sp_restore; DROP DATABASE sp_fixture"' EXIT
dump --no-data sitepulse_test | sql sp_fixture
sql sp_fixture <<'SQL'
INSERT INTO migrations SELECT * FROM sitepulse_test.migrations;
INSERT INTO users (id,name,email,password,is_owner,owner_slot)
    VALUES (7,'Test owner','owner@example.test','disabled',1,1);
INSERT INTO monitors (id,user_id,name,url,status)
    VALUES (9,7,'Café 🚦','https://example.test/?a=1&b=2','down');
INSERT INTO check_results (monitor_id,status,status_code,latency_ms,checked_at) VALUES
    (9,'up',200,123,'2026-01-01 00:00:00'), (9,'down',503,NULL,'2026-01-01 00:05:00');
INSERT INTO incidents (id,monitor_id,open_monitor_id,started_at,status)
    VALUES (11,9,9,'2026-01-01 00:05:00','open');
INSERT INTO incident_notifications (monitor_id,incident_id,type,event_key,recipient,subject,delivery_status,attempts)
    VALUES (9,11,'down','incident:11:down','owner@example.test','Owner''s alert','pending',1);
SQL

# Stream the backup directly. Re-export both schemas to compare DDL, indexes and ordered rows.
dump sp_fixture | sql sp_restore
source_hash=$(dump sp_fixture | sha256sum)
restored_hash=$(dump sp_restore | sha256sum)
[[ $source_hash == "$restored_hash" ]] || { echo 'Restored dump differs' >&2; exit 1; }

# A dump comparison alone cannot detect rows omitted from both exports.
result=$(sql sp_restore <<'SQL'
SELECT COUNT(*) FROM migrations;
SELECT COUNT(*) FROM users u
JOIN monitors m ON m.user_id=u.id
JOIN check_results c ON c.monitor_id=m.id
JOIN incidents i ON i.open_monitor_id=m.id
JOIN incident_notifications n ON n.incident_id=i.id AND n.monitor_id=m.id
WHERE u.is_owner=1 AND BINARY m.name='Café 🚦' AND n.delivery_status='pending';
DELETE FROM users WHERE id=7;
SELECT (SELECT COUNT(*) FROM monitors)+(SELECT COUNT(*) FROM check_results)
    +(SELECT COUNT(*) FROM incidents)+(SELECT COUNT(*) FROM incident_notifications);
SQL
)
migrations=$(sql sitepulse_test -e 'SELECT COUNT(*) FROM migrations')
[[ $migrations -gt 0 && $result == "$migrations"$'\n2\n0' ]] || exit 1
[[ $(sql sp_fixture -e 'SELECT COUNT(*) FROM check_results') == 2 ]] || exit 1
echo 'MariaDB logical restore, relationship and cascade checks passed'
