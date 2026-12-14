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
  5. Writes sitepulse-<version>[-rehearsal-nonrelease].tar.gz and SHA256SUMS after verification succeeds
  6. Runs scripts/verify-release-archive.sh against the staged bundle and SHA256SUMS before placement
EOF
}

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"

VERSION=""
COMMIT_REF="HEAD"
OUTPUT_DIR=""
HAS_EXPLICIT_OUTPUT=false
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
            HAS_EXPLICIT_OUTPUT=true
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

if [[ -z "$COMMIT_REF" ]]; then
    echo "Commit reference must not be empty." >&2
    exit 2
fi

for cmd in git php composer npm tar sha256sum python3; do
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
TARBALL_NAME="${ARCHIVE_BASENAME}.tar.gz"

CREATED_DEFAULT_OUTPUT=false
PUBLISH_SUCCESS=false
WORK_ROOT=""

cleanup() {
    if [[ -n "${WORK_ROOT:-}" && -d "$WORK_ROOT" ]]; then
        rm -rf "$WORK_ROOT"
    fi
    if [[ "$CREATED_DEFAULT_OUTPUT" == true && "$PUBLISH_SUCCESS" != true && -n "${OUTPUT_DIR:-}" && -d "$OUTPUT_DIR" ]]; then
        rm -rf "$OUTPUT_DIR"
    fi
}
trap cleanup EXIT INT TERM

if [[ "$HAS_EXPLICIT_OUTPUT" == true ]]; then
    if [[ -z "$OUTPUT_DIR" ]]; then
        echo "Explicit --output-dir must not be empty." >&2
        exit 2
    fi

    OUTPUT_DIR="$(python3 - "$OUTPUT_DIR" "$REPO_ROOT" "$TARBALL_NAME" <<'PY'
import os
import sys

raw_out, repo_root, tarball_name = sys.argv[1:4]
abs_out = os.path.abspath(raw_out)
repo_real = os.path.realpath(repo_root)

if os.path.islink(abs_out):
    sys.stderr.write(f"Refusing symlinked output directory: {abs_out}\n")
    sys.exit(2)

# Resolve nearest existing ancestor to reject repo-tree output targets before creating directories.
probe = abs_out
tail = []
while not os.path.lexists(probe):
    parent = os.path.dirname(probe)
    if parent == probe:
        break
    tail.append(os.path.basename(probe))
    probe = parent

if os.path.islink(probe):
    sys.stderr.write(f"Refusing symlinked output path ancestor: {probe}\n")
    sys.exit(2)

if not os.path.isdir(probe):
    sys.stderr.write(f"Output path parent is not a directory: {probe}\n")
    sys.exit(2)

resolved_out = os.path.realpath(probe)
for part in reversed(tail):
    resolved_out = os.path.join(resolved_out, part)

if resolved_out == repo_real or resolved_out.startswith(repo_real + os.sep):
    sys.stderr.write(f"Refusing to write release archive inside repository tree ({resolved_out}); choose an external output directory.\n")
    sys.exit(2)

if os.path.lexists(abs_out):
    if not os.path.isdir(abs_out):
        sys.stderr.write(f"Output path exists and is not a directory: {abs_out}\n")
        sys.exit(2)
    if not os.access(abs_out, os.W_OK | os.X_OK):
        sys.stderr.write(f"Output directory is not writable: {abs_out}\n")
        sys.exit(2)
    for existing_name in (tarball_name, "SHA256SUMS"):
        target = os.path.join(abs_out, existing_name)
        if os.path.lexists(target):
            sys.stderr.write(f"Refusing to overwrite existing output file (target already exists): {target}\n")
            sys.exit(2)
else:
    if not os.access(probe, os.W_OK | os.X_OK):
        sys.stderr.write(f"Output ancestor directory is not writable: {probe}\n")
        sys.exit(2)

print(resolved_out)
PY
)"
else
    umask 077
    CREATED_DEFAULT_OUTPUT=true
    OUTPUT_DIR="$(mktemp -d "${TMPDIR:-/tmp}/${ARCHIVE_BASENAME}.XXXXXX")"
    chmod 0700 "$OUTPUT_DIR"
fi

umask 077
WORK_ROOT="$(mktemp -d "${TMPDIR:-/tmp}/sitepulse_pkg_work_XXXXXX")"
chmod 0700 "$WORK_ROOT"

STAGE_DIR="${WORK_ROOT}/${ARCHIVE_BASENAME}"
DIST_DIR="${WORK_ROOT}/dist"
mkdir -p "$STAGE_DIR" "$DIST_DIR"
chmod 0700 "$STAGE_DIR" "$DIST_DIR"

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
    "$STAGE_DIR"/database/*.sqlite* \
    "$STAGE_DIR/storage/framework/down" \
    "$STAGE_DIR/storage/framework/maintenance.php"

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

STAGED_TARBALL="${DIST_DIR}/${TARBALL_NAME}"
STAGED_CHECKSUMS="${DIST_DIR}/SHA256SUMS"

LC_ALL=C TZ=UTC tar \
    --sort=name \
    --mtime="$COMMIT_ISO" \
    --owner=0 \
    --group=0 \
    --numeric-owner \
    -czf "$STAGED_TARBALL" \
    -C "$WORK_ROOT" \
    "$ARCHIVE_BASENAME"

(cd "$DIST_DIR" && sha256sum "$TARBALL_NAME" > SHA256SUMS)

"$SCRIPT_DIR/verify-release-archive.sh" \
    --archive "$STAGED_TARBALL" \
    --checksums "$STAGED_CHECKSUMS" \
    --expected-prefix "$ARCHIVE_BASENAME"

# Place verified artifacts atomically using O_EXCL only after all verification succeeds.
python3 - "$STAGED_TARBALL" "$STAGED_CHECKSUMS" "$OUTPUT_DIR" "$TARBALL_NAME" <<'PY'
import os
import shutil
import sys

src_tar, src_sum, out_dir, tar_name = sys.argv[1:5]

if os.path.islink(out_dir):
    sys.stderr.write(f"Refusing symlinked output directory: {out_dir}\n")
    sys.exit(1)

os.makedirs(out_dir, mode=0o755, exist_ok=True)
if os.path.islink(out_dir) or not os.path.isdir(out_dir):
    sys.stderr.write(f"Invalid destination directory: {out_dir}\n")
    sys.exit(1)

def write_exclusive(src_path: str, dst_path: str) -> None:
    fd = os.open(dst_path, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o644)
    try:
        with os.fdopen(fd, "wb") as out_fh, open(src_path, "rb") as in_fh:
            shutil.copyfileobj(in_fh, out_fh)
            out_fh.flush()
            os.fsync(out_fh.fileno())
    except Exception:
        try:
            os.unlink(dst_path)
        except OSError:
            pass
        raise

write_exclusive(src_tar, os.path.join(out_dir, tar_name))
write_exclusive(src_sum, os.path.join(out_dir, "SHA256SUMS"))
PY

PUBLISH_SUCCESS=true

TARBALL_PATH="${OUTPUT_DIR}/${TARBALL_NAME}"
CHECKSUMS_PATH="${OUTPUT_DIR}/SHA256SUMS"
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
