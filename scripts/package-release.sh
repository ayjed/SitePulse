#!/usr/bin/env bash
set -euo pipefail

usage() {
    cat <<'EOF'
Usage: package-release.sh --version <vX.Y.Z> [--commit <git-ref>] [--output-dir <path>] [--non-release]

Builds a clean, deterministic SitePulse production release bundle from a pinned Git commit:
  1. Exports tracked files via git archive (no working-tree runtime files or .git history)
  2. Installs locked Composer runtime dependencies (--no-dev --optimize-autoloader)
  3. Installs locked npm tooling and rebuilds Vite assets after clearing compiled Blade views
  4. Removes node_modules, build-time PHP caches, and any runtime/secret artifacts
  5. Writes sitepulse-<version>[-rehearsal-nonrelease].tar.gz and SHA256SUMS
  6. Runs scripts/verify-release-archive.sh against the generated bundle and SHA256SUMS
EOF
}

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"

VERSION=""
COMMIT_REF="HEAD"
OUTPUT_DIR=""
NON_RELEASE=false

while [[ $# -gt 0 ]]; do
    case "$1" in
        --version)
            VERSION="${2:-}"
            shift 2
            ;;
        --commit)
            COMMIT_REF="${2:-}"
            shift 2
            ;;
        --output-dir)
            OUTPUT_DIR="${2:-}"
            shift 2
            ;;
        --non-release)
            NON_RELEASE=true
            shift
            ;;
        -h|--help)
            usage
            exit 0
            ;;
        *)
            echo "Unknown argument: $1" >&2
            usage >&2
            exit 2
            ;;
    esac
done

if [[ ! "$VERSION" =~ ^v[0-9]+\.[0-9]+\.[0-9]+(-[0-9A-Za-z.-]+)?$ ]]; then
    echo "Invalid or missing --version (expected vX.Y.Z format, got '${VERSION}')." >&2
    exit 2
fi

for cmd in git php composer npm tar sha256sum; do
    if ! command -v "$cmd" >/dev/null 2>&1; then
        echo "Required command not found: $cmd" >&2
        exit 1
    fi
done

COMMIT_SHA="$(git -C "$REPO_ROOT" rev-parse --verify "${COMMIT_REF}^{commit}")" || {
    echo "Unable to resolve Git commit reference: $COMMIT_REF" >&2
    exit 1
}
COMMIT_ISO="$(git -C "$REPO_ROOT" show -s --format=%cI "$COMMIT_SHA")"

ARCHIVE_BASENAME="sitepulse-${VERSION}"
if [[ "$NON_RELEASE" == true ]]; then
    ARCHIVE_BASENAME="${ARCHIVE_BASENAME}-rehearsal-nonrelease"
fi

if [[ -z "$OUTPUT_DIR" ]]; then
    OUTPUT_DIR="/tmp/${ARCHIVE_BASENAME}-$(date -u +%Y%m%dT%H%M%SZ)"
fi

mkdir -p "$OUTPUT_DIR"
OUTPUT_DIR="$(cd "$OUTPUT_DIR" && pwd)"

case "$OUTPUT_DIR" in
    "$REPO_ROOT"|"$REPO_ROOT"/*)
        echo "Refusing to write release archive inside repository tree ($OUTPUT_DIR); choose an external output directory." >&2
        exit 2
        ;;
esac

WORK_ROOT="$(mktemp -d /tmp/sitepulse_pkg_work_XXXXXX)"
trap 'rm -rf "$WORK_ROOT"' EXIT

STAGE_DIR="${WORK_ROOT}/${ARCHIVE_BASENAME}"
mkdir -p "$STAGE_DIR"

git -C "$REPO_ROOT" archive --format=tar "$COMMIT_SHA" | tar -xf - -C "$STAGE_DIR"

find "$STAGE_DIR" -maxdepth 1 -name '.env*' ! -name '.env.example' -delete

# Run build steps with inherited host configuration prefixes unset so local/CI env overrides never leak.
UNSET_VARS=(
    APP_ENV APP_KEY APP_DEBUG APP_URL APP_CONFIG_CACHE APP_ROUTES_CACHE APP_EVENTS_CACHE APP_SERVICES_CACHE APP_PACKAGES_CACHE APP_MAINTENANCE_DRIVER
    DB_CONNECTION DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD DB_URL DB_JOURNAL_MODE DB_BUSY_TIMEOUT DB_SYNCHRONOUS
    MAIL_MAILER MAIL_SCHEME MAIL_REQUIRE_TLS MAIL_HOST MAIL_PORT MAIL_USERNAME MAIL_PASSWORD MAIL_URL MAIL_TIMEOUT MAIL_FROM_ADDRESS MAIL_FROM_NAME
    CACHE_STORE SESSION_DRIVER SESSION_LIFETIME SESSION_SECURE_COOKIE SESSION_ENCRYPT SESSION_PATH SESSION_DOMAIN QUEUE_CONNECTION
    SITEPULSE_SCHEDULED_CHECKS_ENABLED SITEPULSE_ALERTS_ENABLED SITEPULSE_SCHEDULED_NOTIFICATIONS_ENABLED SITEPULSE_PRUNE_CHECKS_ENABLED
    SITEPULSE_MAX_CONCURRENCY SITEPULSE_TLS_EXPIRY_WARNING_DAYS SITEPULSE_HISTORY_RETENTION_DAYS
    VITE_APP_NAME BCRYPT_ROUNDS
)

CLEAN_ENV=(env)
for var_name in "${UNSET_VARS[@]}"; do
    CLEAN_ENV+=(-u "$var_name")
done

(
    cd "$STAGE_DIR"
    "${CLEAN_ENV[@]}" composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress
    "${CLEAN_ENV[@]}" npm ci --no-fund --no-audit
    rm -f storage/framework/views/*.php
    "${CLEAN_ENV[@]}" npm run build
)

# Clean build-only dependencies and build/runtime state while keeping directory .gitignore sentinels intact.
rm -rf \
    "$STAGE_DIR/node_modules" \
    "$STAGE_DIR/.git" \
    "$STAGE_DIR/auth.json" \
    "$STAGE_DIR/public/hot" \
    "$STAGE_DIR/.phpunit.cache" \
    "$STAGE_DIR/.phpunit.result.cache" \
    "$STAGE_DIR/coverage" \
    "$STAGE_DIR/playwright-report" \
    "$STAGE_DIR/test-results" \
    "$STAGE_DIR/storage/pail" \
    "$STAGE_DIR/storage/framework/session-locks"

rm -f \
    "$STAGE_DIR"/bootstrap/cache/*.php \
    "$STAGE_DIR"/storage/framework/views/*.php \
    "$STAGE_DIR"/storage/*.key \
    "$STAGE_DIR"/database/*.sqlite*

for runtime_dir in \
    storage/logs \
    storage/framework/sessions \
    storage/framework/cache/data \
    storage/framework/testing \
    storage/app/private \
    storage/app/public; do
    if [[ -d "$STAGE_DIR/$runtime_dir" ]]; then
        find "$STAGE_DIR/$runtime_dir" -mindepth 1 ! -name '.gitignore' -delete
    fi
done

TARBALL_NAME="${ARCHIVE_BASENAME}.tar.gz"
TARBALL_PATH="${OUTPUT_DIR}/${TARBALL_NAME}"
CHECKSUMS_PATH="${OUTPUT_DIR}/SHA256SUMS"

tar \
    --sort=name \
    --mtime="$COMMIT_ISO" \
    --owner=0 \
    --group=0 \
    --numeric-owner \
    -czf "$TARBALL_PATH" \
    -C "$WORK_ROOT" \
    "$ARCHIVE_BASENAME"

(cd "$OUTPUT_DIR" && sha256sum "$TARBALL_NAME" > SHA256SUMS)

"$SCRIPT_DIR/verify-release-archive.sh" \
    --archive "$TARBALL_PATH" \
    --checksums "$CHECKSUMS_PATH" \
    --expected-prefix "$ARCHIVE_BASENAME"

ARCHIVE_SIZE="$(wc -c < "$TARBALL_PATH" | tr -d ' ')"
MEMBER_COUNT="$(tar -tzf "$TARBALL_PATH" | wc -l | tr -d ' ')"
ARCHIVE_SHA256="$(cut -d ' ' -f 1 "$CHECKSUMS_PATH")"

cat <<EOF
PACKAGED_RELEASE_BUNDLE
  non_release: ${NON_RELEASE}
  version: ${VERSION}
  source_commit: ${COMMIT_SHA}
  archive: ${TARBALL_PATH}
  checksums: ${CHECKSUMS_PATH}
  size_bytes: ${ARCHIVE_SIZE}
  members: ${MEMBER_COUNT}
  sha256: ${ARCHIVE_SHA256}
EOF
