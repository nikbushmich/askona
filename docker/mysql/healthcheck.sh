#!/bin/sh
set -eu

cnf=$(mktemp)
trap 'rm -f "$cnf"' EXIT
chmod 600 "$cnf"

cat > "$cnf" <<EOF
[client]
user=${MYSQL_USER}
password=${MYSQL_PASSWORD}
host=127.0.0.1
protocol=TCP
EOF

mysql --defaults-extra-file="$cnf" --silent --skip-column-names \
    "${MYSQL_DATABASE}" -e "SELECT 1" >/dev/null
