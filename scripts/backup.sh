#!/usr/bin/env bash
# Backup diario do SIGIS (tarefa 10.1): dump do banco + copia de uploads/,
# com retencao de 7 dias.
#
# Em producao (Hostinger shared hosting), agendar pelo hPanel em
# Avancado > Cron Jobs (nao ha crontab de sistema em shared hosting) e
# requer SSH habilitado na conta. Exemplo de comando pro Cron Jobs:
#   sh /home/USUARIO/sigis-php/scripts/backup.sh /home/USUARIO/backups-sigis
#
# Em desenvolvimento, roda com as credenciais do .env (DB_HOST/DB_NAME/
# DB_USER/DB_PASS); em producao, le config/db.local.php automaticamente.
#
# Uso: scripts/backup.sh [diretorio_de_destino]
#
# BACKUP_MYSQLDUMP_FLAGS: flags extras pro mysqldump, se precisar (variavel
# de ambiente opcional). Util p/ desabilitar SSL ao testar contra um MySQL
# que exige SSL em conexoes TCP mas so tem certificado autoassinado (ex.:
# o container de desenvolvimento) — o nome da flag certa depende do cliente
# instalado: "--ssl-mode=DISABLED" (cliente oficial do MySQL) ou
# "--skip-ssl" (cliente MariaDB, comum em hospedagem compartilhada).

set -eu
set -o pipefail

RAIZ="$(cd "$(dirname "$0")/.." && pwd)"
DESTINO="${1:-$RAIZ/backups}"
DATA="$(date +%Y-%m-%d_%H%M%S)"

mkdir -p "$DESTINO"

CREDENCIAIS="$(php -r '
$DB_HOST = getenv("DB_HOST") ?: "localhost";
$DB_NAME = getenv("DB_NAME") ?: "sigis";
$DB_USER = getenv("DB_USER") ?: "root";
$DB_PASS = getenv("DB_PASS") ?: "";
$arquivoLocal = $argv[1];
if (is_file($arquivoLocal)) {
    require $arquivoLocal;
}
printf("%s\n%s\n%s\n%s\n", $DB_HOST, $DB_NAME, $DB_USER, $DB_PASS);
' "$RAIZ/config/db.local.php")"

DB_HOST="$(printf '%s\n' "$CREDENCIAIS" | sed -n '1p')"
DB_NAME="$(printf '%s\n' "$CREDENCIAIS" | sed -n '2p')"
DB_USER="$(printf '%s\n' "$CREDENCIAIS" | sed -n '3p')"
DB_PASS="$(printf '%s\n' "$CREDENCIAIS" | sed -n '4p')"

ARQUIVO_SQL="$DESTINO/sigis_${DATA}.sql.gz"
ARQUIVO_SQL_TMP="${ARQUIVO_SQL}.tmp"
trap 'rm -f "$ARQUIVO_SQL_TMP"' EXIT

export MYSQL_PWD="$DB_PASS"
# shellcheck disable=SC2086 # BACKUP_MYSQLDUMP_FLAGS e passado como flags soltas de proposito.
mysqldump --no-tablespaces --single-transaction ${BACKUP_MYSQLDUMP_FLAGS:-} -h "$DB_HOST" -u "$DB_USER" "$DB_NAME" | gzip > "$ARQUIVO_SQL_TMP"
unset MYSQL_PWD
mv "$ARQUIVO_SQL_TMP" "$ARQUIVO_SQL"

ARQUIVO_UPLOADS="$DESTINO/uploads_${DATA}.tar.gz"
tar -czf "$ARQUIVO_UPLOADS" -C "$RAIZ" uploads

# Retencao de 7 dias: apaga backups mais antigos que isso.
find "$DESTINO" -name 'sigis_*.sql.gz' -mtime +7 -delete
find "$DESTINO" -name 'uploads_*.tar.gz' -mtime +7 -delete

echo "Backup concluido: $ARQUIVO_SQL e $ARQUIVO_UPLOADS"
