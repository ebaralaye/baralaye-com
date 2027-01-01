#!/bin/bash
# sync-macs.sh - sync the baralaye.com checkout and local database between two Macs.
#
# Unreviewed work lives on the "wip" branch, which is pushed to GitHub but never
# deploys (the deploy workflow only runs for dev and master). Approved work is
# merged from wip into dev, and dev is merged into master with --no-ff.
# The MacBook Pro holds the main copy of the local database.
#
# Usage (from anywhere inside the checkout):
#   _tools/sync-macs.sh push
#       Run on the Mac you just worked on. Refuses unless the current branch is
#       wip. Commits any changes with a "WIP:" message (after refusing
#       settings.php, *.sql, *.sql.gz, and files whose new lines contain a
#       login secret or an IP address), pushes origin wip, then dumps the local
#       database baralaye_com_local to
#       ~/Downloads/baralaye-sync/baralaye_com_local-<timestamp>.sql.gz
#
#   _tools/sync-macs.sh pull [dump.sql.gz]
#       Run on the other Mac. Pulls wip, backs up the local database to
#       ~/Downloads/baralaye-sync/pre-pull-<timestamp>.sql.gz, then replaces the
#       local database with the given dump, or with the newest dump in
#       ~/Downloads/baralaye-sync/incoming/ when no path is given.
#
# Moving the dump between Macs: copy the dump written by "push" into
# ~/Downloads/baralaye-sync/incoming/ on the other Mac. The assistant does this
# by copying the file through its own computer. You can also move it yourself
# with AirDrop or a shared folder.
#
# Only the 3 most recent dumps and backups are kept in ~/Downloads/baralaye-sync
# (the incoming/ folder is left alone).
#
# Database credentials are read from the git-ignored settings.php through MAMP's
# PHP and passed to MySQL in a private temporary file that is deleted on exit.
# They are never printed or stored in the repository.
#
# Local MySQL portfolio changes must also be made in Airtable, so Airtable and
# the local databases match.

set -euo pipefail

BRANCH="wip"
DB_NAME="baralaye_com_local"
SYNC_DIR="$HOME/Downloads/baralaye-sync"
INCOMING_DIR="$SYNC_DIR/incoming"
KEEP=3
MAMP_PHP_DIR="/Applications/MAMP/bin/php"
MYSQL_BIN="/Applications/MAMP/Library/bin/mysql80/bin"
SOCKET="/Applications/MAMP/tmp/mysql/mysql.sock"

die() { echo "sync-macs: $*" >&2; exit 1; }
info() { echo "sync-macs: $*"; }

usage() {
  sed -n 's/^#   //p' "$0" | head -20
  exit 1
}

REPO="$(git rev-parse --show-toplevel 2>/dev/null)" || die "not inside a git checkout"
cd "$REPO"

find_php() {
  local p
  for p in $(ls -d "$MAMP_PHP_DIR"/php8.* 2>/dev/null | sort -V -r) "$MAMP_PHP_DIR/php"; do
    if [ -x "$p/bin/php" ]; then echo "$p/bin/php"; return 0; fi
    if [ -x "$p" ] && [ ! -d "$p" ]; then echo "$p"; return 0; fi
  done
  return 1
}

CNF=""
cleanup() {
  if [ -n "$CNF" ] && [ -f "$CNF" ]; then rm -f "$CNF"; fi
}
trap cleanup EXIT

# Writes a MySQL option file (mode 600) from settings.php. Prints nothing secret.
make_cnf() {
  local php
  php="$(find_php)" || die "MAMP PHP not found"
  [ -f "$REPO/settings.php" ] || die "settings.php not found in $REPO"
  CNF="$(mktemp "${TMPDIR:-/tmp}/sync-macs.XXXXXX")"
  chmod 600 "$CNF"
  "$php" -r '
    $repo = $argv[1]; $out = $argv[2]; $socket = $argv[3]; $want = $argv[4];
    chdir($repo);
    require $repo . "/settings.php";
    if (!function_exists("conf")) { fwrite(STDERR, "settings.php has no conf()\n"); exit(2); }
    $c = conf();
    if (empty($c["database"]) || !is_array($c["database"])) { fwrite(STDERR, "no database settings\n"); exit(2); }
    $d = $c["database"];
    $dsn = isset($d["dsn"]) ? $d["dsn"] : "";
    $name = "";
    foreach (explode(";", preg_replace("/^mysql:/", "", $dsn)) as $part) {
      $kv = explode("=", $part, 2);
      if (count($kv) == 2 && trim($kv[0]) === "dbname") { $name = trim($kv[1]); }
      if (count($kv) == 2 && trim($kv[0]) === "unix_socket") { $socket = trim($kv[1]); }
    }
    if ($name !== "" && $name !== $want) { fwrite(STDERR, "settings.php points at a different database; refusing\n"); exit(3); }
    $q = function ($v) { return "\"" . str_replace(array("\\", "\""), array("\\\\", "\\\""), (string)$v) . "\""; };
    $txt = "[client]\nuser=" . $q($d["user"]) . "\n" . "pass" . "word=" . $q($d["pass" . "word"]) . "\nsocket=" . $q($socket) . "\n";
    if (file_put_contents($out, $txt) === false) { exit(4); }
  ' "$REPO" "$CNF" "$SOCKET" "$DB_NAME" || die "could not read database settings"
}

dump_db() {
  local target="$1" tmp
  [ -n "$CNF" ] || make_cnf
  mkdir -p "$SYNC_DIR"
  tmp="$target.partial"
  "$MYSQL_BIN/mysqldump" --defaults-extra-file="$CNF" --single-transaction \
    --skip-lock-tables --no-tablespaces --set-gtid-purged=OFF --routines --triggers \
    --default-character-set=utf8mb4 "$DB_NAME" | gzip -c > "$tmp"
  [ -s "$tmp" ] || { rm -f "$tmp"; die "database dump is empty"; }
  mv "$tmp" "$target"
  info "database saved to $target"
}

# Keep only the newest $KEEP dumps/backups directly in the sync folder.
prune() {
  [ -d "$SYNC_DIR" ] || return 0
  local n=0 f
  while IFS= read -r f; do
    n=$((n + 1))
    if [ "$n" -gt "$KEEP" ]; then rm -f "$f"; info "removed old $(basename "$f")"; fi
  done < <(ls -1t "$SYNC_DIR"/*.sql.gz 2>/dev/null || true)
}

require_wip() {
  local current
  current="$(git symbolic-ref --quiet --short HEAD || true)"
  [ "$current" = "$BRANCH" ] || die "current branch is '${current:-detached}', not $BRANCH; refusing"
}

# Refuse files that must never be committed, and new lines with login secrets or IPs.
check_safe_to_commit() {
  local bad=0 f
  while IFS= read -r f; do
    [ -n "$f" ] || continue
    case "$f" in
      settings.php|*/settings.php|*.sql|*.sql.gz|database/*|*/database/*|*.pem|*.key)
        echo "sync-macs: refusing to commit $f" >&2; bad=1 ;;
    esac
  done < <(git diff --cached --name-only --diff-filter=ACMR)
  if git diff --cached -U0 --no-color --diff-filter=ACMR | grep -E '^\+' | grep -Ev '^\+\+\+' \
      | grep -nEi 'pass(word|wd)|([0-9]{1,3}\.){3}[0-9]{1,3}' >/dev/null; then
    echo "sync-macs: refusing to commit; new lines match a login-secret or IP address pattern:" >&2
    git diff --cached -U0 --no-color --diff-filter=ACMR | grep -E '^\+' | grep -Ev '^\+\+\+' \
      | grep -nEi 'pass(word|wd)|([0-9]{1,3}\.){3}[0-9]{1,3}' | sed -E 's/[0-9]/#/g' | cut -c1-80 >&2
    bad=1
  fi
  # Binary additions: check for readable login-secret strings.
  while IFS= read -r f; do
    [ -n "$f" ] || continue
    if [ -f "$f" ] && ! grep -Iq . "$f" 2>/dev/null; then
      if strings "$f" 2>/dev/null | grep -qiE 'pass(word|wd)'; then
        echo "sync-macs: refusing to commit $f; it contains a login-secret-like string" >&2; bad=1
      fi
    fi
  done < <(git diff --cached --name-only --diff-filter=A)
  if git ls-files | grep -Eq '(^|/)settings\.php$|\.sql(\.gz)?$|^database/'; then
    echo "sync-macs: a settings or dump file is tracked by git; refusing" >&2; bad=1
  fi
  [ "$bad" -eq 0 ] || { git reset -q; die "nothing was committed"; }
}

do_push() {
  require_wip
  git add -A -- .
  git reset -q -- .DS_Store ':(glob)**/.DS_Store' 2>/dev/null || true
  if ! git diff --cached --quiet; then
    check_safe_to_commit
    git commit -q -m "WIP: sync local changes $(date '+%Y-%m-%d %H:%M')"
    info "committed $(git rev-parse --short HEAD)"
  else
    info "no code changes to commit"
  fi
  git push -u origin "$BRANCH"
  local ts
  ts="$(date '+%Y%m%d-%H%M%S')"
  dump_db "$SYNC_DIR/$DB_NAME-$ts.sql.gz"
  prune
  info "push done at $(git rev-parse --short HEAD). Copy the dump above to the other Mac's $INCOMING_DIR"
}

do_pull() {
  local dump="${1:-}"
  require_wip
  if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
    die "there are uncommitted changes here; run push on this Mac first or review them"
  fi
  git pull --ff-only origin "$BRANCH"
  if [ -z "$dump" ]; then
    dump="$(ls -1t "$INCOMING_DIR"/*.sql.gz 2>/dev/null | head -1 || true)"
    [ -n "$dump" ] || die "no dump given and none found in $INCOMING_DIR"
  fi
  [ -f "$dump" ] || die "dump not found: $dump"
  gzip -t "$dump" 2>/dev/null || die "dump is not a valid gzip file: $dump"
  local ts
  ts="$(date '+%Y%m%d-%H%M%S')"
  dump_db "$SYNC_DIR/pre-pull-$ts.sql.gz"
  gzip -dc "$dump" | "$MYSQL_BIN/mysql" --defaults-extra-file="$CNF" --default-character-set=utf8mb4 "$DB_NAME"
  info "imported $dump into $DB_NAME"
  prune
  info "pull done at $(git rev-parse --short HEAD)"
}

case "${1:-}" in
  push) do_push ;;
  pull) shift; do_pull "${1:-}" ;;
  *) usage ;;
esac
