#!/usr/bin/env bash
set -euo pipefail

usage() {
    cat <<'EOF'
Usage: verify-release-archive.sh --archive <path> [--checksums <path>] [--expected-prefix <name>]

Verifies a SitePulse production release tarball and optional SHA256SUMS manifest for:
  - Checksum integrity against SHA256SUMS
  - Safe archive member paths and relative-only symlink targets
  - Presence of required application files, LICENSE, THIRD_PARTY_NOTICES.md, built assets, and Composer metadata
  - Absence of .env secrets, databases, runtime caches/logs/sessions/locks, node_modules, test artifacts, and dev packages
EOF
}

ARCHIVE=""
CHECKSUMS=""
EXPECTED_PREFIX=""

while [[ $# -gt 0 ]]; do
    case "$1" in
        --archive)
            ARCHIVE="${2:-}"
            shift 2
            ;;
        --checksums)
            CHECKSUMS="${2:-}"
            shift 2
            ;;
        --expected-prefix)
            EXPECTED_PREFIX="${2:-}"
            shift 2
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

if [[ -z "$ARCHIVE" ]]; then
    echo "Missing required argument: --archive <path>" >&2
    usage >&2
    exit 2
fi

if [[ ! -f "$ARCHIVE" ]]; then
    echo "Archive not found: $ARCHIVE" >&2
    exit 1
fi

for cmd in tar php python3; do
    if ! command -v "$cmd" >/dev/null 2>&1; then
        echo "Required command not found: $cmd" >&2
        exit 1
    fi
done

if [[ -n "$CHECKSUMS" ]]; then
    if [[ ! -f "$CHECKSUMS" ]]; then
        echo "Checksums file not found: $CHECKSUMS" >&2
        exit 1
    fi
    if ! command -v sha256sum >/dev/null 2>&1; then
        echo "Required command not found: sha256sum" >&2
        exit 1
    fi

    CHECKSUM_DIR="$(cd "$(dirname "$CHECKSUMS")" && pwd)"
    CHECKSUM_FILE="$(basename "$CHECKSUMS")"
    ARCHIVE_NAME="$(basename "$ARCHIVE")"

    if [[ "$(cd "$(dirname "$ARCHIVE")" && pwd)/$ARCHIVE_NAME" != "$CHECKSUM_DIR/$ARCHIVE_NAME" ]]; then
        echo "Archive and SHA256SUMS must reside in the same directory for verification." >&2
        exit 1
    fi

    if ! grep -Fq "  $ARCHIVE_NAME" "$CHECKSUMS" && ! grep -Fq " *$ARCHIVE_NAME" "$CHECKSUMS"; then
        echo "SHA256SUMS does not list archive $ARCHIVE_NAME." >&2
        exit 1
    fi

    (cd "$CHECKSUM_DIR" && sha256sum --strict --ignore-missing -c "$CHECKSUM_FILE")
fi

export LC_ALL=C TZ=UTC

MEMBER_COUNT="$(python3 - "$ARCHIVE" "$EXPECTED_PREFIX" <<'PY'
import json
import os
import re
import subprocess
import sys
import tarfile

archive_path = sys.argv[1]
expected_prefix = sys.argv[2]

def fail(message: str) -> None:
    sys.stderr.write(message + "\n")
    sys.exit(1)

def has_unsafe_chars(value: str) -> bool:
    for ch in value:
        code = ord(ch)
        if code < 32 or code == 127 or (0xD800 <= code <= 0xDFFF):
            return True
    return "\\" in value or "\0" in value

allowed_types = {tarfile.REGTYPE, tarfile.AREGTYPE, tarfile.DIRTYPE, tarfile.SYMTYPE}

try:
    with tarfile.open(archive_path, "r:gz", encoding="utf-8", errors="surrogateescape") as tf:
        members = tf.getmembers()
        if not members:
            fail(f"Archive is empty: {archive_path}")

        prefixes = set()
        seen_raw_normalized = {}
        member_kinds = {}
        member_objects = {}
        symlinks = []

        for member in members:
            raw_name = member.name
            if raw_name == "" or has_unsafe_chars(raw_name):
                fail(f"Unsafe path characters in archive entry: {raw_name!r}")

            if member.type not in allowed_types:
                if member.islnk():
                    fail(f"Hardlink entry forbidden in archive: {raw_name}")
                fail(f"Unsupported special tar entry type ({member.type!r}) in archive: {raw_name}")

            if raw_name.startswith("/") or raw_name.startswith("./") or raw_name == "." or "//" in raw_name:
                fail(f"Absolute or dot-relative archive entry forbidden: {raw_name}")

            if raw_name.endswith("/") and not member.isdir():
                fail(f"Non-directory archive entry cannot end with trailing slash: {raw_name}")

            normalized = raw_name[:-1] if raw_name.endswith("/") else raw_name
            segments = normalized.split("/")
            for seg in segments:
                if seg in ("", ".", ".."):
                    fail(f"Unsafe path traversal segment in archive entry: {raw_name}")

            if normalized in seen_raw_normalized:
                fail(f"Duplicate normalized archive path detected: {normalized} (previous: {seen_raw_normalized[normalized]}, current: {raw_name})")
            seen_raw_normalized[normalized] = raw_name

            prefixes.add(segments[0])
            if member.isdir():
                kind = "dir"
            elif member.issym():
                kind = "sym"
            else:
                kind = "file"

            member_kinds[normalized] = kind
            member_objects[normalized] = member
            if kind == "sym":
                symlinks.append((normalized, member.linkname))

        if len(prefixes) != 1:
            fail(f"Archive must contain exactly one top-level directory; found: {', '.join(sorted(prefixes))}")

        prefix = next(iter(prefixes))
        if expected_prefix and prefix != expected_prefix:
            fail(f"Expected top-level archive prefix {expected_prefix}, got {prefix}.")

        # Reject entries whose ancestor directory is a non-directory (file or symlink) or missing/colliding.
        for norm_path in member_kinds:
            parts = norm_path.split("/")
            for idx in range(1, len(parts)):
                ancestor = "/".join(parts[:idx])
                if ancestor in member_kinds and member_kinds[ancestor] != "dir":
                    fail(f"Archive entry {norm_path} has incompatible {member_kinds[ancestor]} ancestor: {ancestor}")

        rel_kinds = {}
        rel_objects = {}
        for norm_path, kind in member_kinds.items():
            if norm_path == prefix:
                continue
            rel = norm_path[len(prefix) + 1:]
            rel_kinds[rel] = kind
            rel_objects[rel] = member_objects[norm_path]

        forbidden_patterns = [
            ("Git metadata", re.compile(r"(^|/)\.git(/|$)")),
            ("Real .env secret file", re.compile(r"(^|/)\.env($|\.(?!example$))", re.IGNORECASE)),
            ("SQLite database file", re.compile(r"\.sqlite(3|-wal|-shm|-journal)?$", re.IGNORECASE)),
            ("Node modules directory", re.compile(r"(^|/)node_modules(/|$)")),
            ("Composer auth credentials", re.compile(r"(^|/)auth\.json$")),
            ("Vite hot dev server marker", re.compile(r"^public/hot$")),
            ("PHPUnit/coverage/test artifact", re.compile(r"(^|/)(\.phpunit\.cache|\.phpunit\.result\.cache|coverage|playwright-report|test-results)(/|$)")),
            ("Trace file", re.compile(r"\.trace$", re.IGNORECASE)),
            ("Cached Laravel PHP bootstrap file", re.compile(r"^bootstrap/cache/.+\.php$")),
            ("Runtime log output", re.compile(r"^storage/logs/(?!\.gitignore$).+")),
            ("Runtime session file", re.compile(r"^storage/framework/sessions/(?!\.gitignore$).+")),
            ("Runtime session lock path", re.compile(r"^storage/framework/session-locks(/|$)")),
            ("Laravel maintenance mode marker", re.compile(r"^storage/framework/(down|maintenance\.php)$")),
            ("Compiled Blade view cache", re.compile(r"^storage/framework/views/.+\.php$")),
            ("Runtime cache data", re.compile(r"^storage/framework/cache/data/(?!\.gitignore$).+")),
            ("Runtime testing data", re.compile(r"^storage/framework/testing/(?!\.gitignore$).+")),
            ("Private runtime storage", re.compile(r"^storage/app/private/(?!\.gitignore$).+")),
            ("Public runtime storage", re.compile(r"^storage/app/public/(?!\.gitignore$).+")),
            ("Storage private key or certificate", re.compile(r"^storage/.*\.(key|pem|p12|pfx)$", re.IGNORECASE)),
            ("Non-vendor key or certificate", re.compile(r"^(?!vendor/).*\.(key|pem|p12|pfx)$", re.IGNORECASE)),
            ("Development Composer vendor directory", re.compile(r"^vendor/(pestphp|phpunit|mockery|fakerphp|sebastian|myclabs|theseer|phar-io|fidry|staabm|brianium)(/|$)|^vendor/laravel/(pint|pail)(/|$)|^vendor/nunomaduro/collision(/|$)")),
        ]

        for rel in rel_kinds:
            for label, regex in forbidden_patterns:
                if regex.search(rel):
                    fail(f"Forbidden archive member ({label}): {rel}")

        # Validate symlinks strictly (vendor/bin/* relative targets staying inside prefix and avoiding non-dir/forbidden targets).
        for norm_sym, target in symlinks:
            rel_sym = norm_sym[len(prefix) + 1:] if norm_sym.startswith(prefix + "/") else norm_sym
            if not rel_sym.startswith("vendor/bin/"):
                fail(f"Unexpected symlink outside vendor/bin/: {norm_sym} -> {target}")
            if target == "" or has_unsafe_chars(target) or target.startswith("/") or "//" in target or target.endswith("/"):
                fail(f"Unsafe symlink target for {norm_sym}: {target!r}")

            base_parts = os.path.dirname(rel_sym).split("/") if os.path.dirname(rel_sym) else []
            resolved_parts = list(base_parts)
            for seg in target.split("/"):
                if seg in ("", "."):
                    if seg == "":
                        fail(f"Empty path segment in symlink target for {norm_sym}: {target!r}")
                    continue
                if seg == "..":
                    if not resolved_parts:
                        fail(f"Symlink escapes archive root: {norm_sym} -> {target}")
                    resolved_parts.pop()
                else:
                    resolved_parts.append(seg)

            if not resolved_parts:
                fail(f"Symlink cannot resolve to archive root: {norm_sym} -> {target}")
            resolved_rel = "/".join(resolved_parts)
            for label, regex in forbidden_patterns:
                if regex.search(resolved_rel):
                    fail(f"Symlink target resolves to forbidden path ({label}): {norm_sym} -> {resolved_rel}")
            for idx in range(1, len(resolved_parts)):
                anc = "/".join(resolved_parts[:idx])
                if anc in rel_kinds and rel_kinds[anc] != "dir":
                    fail(f"Symlink target traverses non-directory ancestor {anc}: {norm_sym} -> {target}")
            if rel_kinds.get(resolved_rel) == "sym":
                fail(f"Chained symlink target forbidden: {norm_sym} -> {target}")

        required_files = [
            "artisan",
            "composer.json",
            "composer.lock",
            ".env.example",
            "LICENSE",
            "THIRD_PARTY_NOTICES.md",
            "CHANGELOG.md",
            "README.md",
            "docs/DEPLOYMENT.md",
            "bootstrap/app.php",
            "config/sitepulse.php",
            "app/Support/SafeHttp/SafeHttpClient.php",
            "public/apple-touch-icon.png",
            "public/favicon.ico",
            "public/favicon.svg",
            "public/index.php",
            "public/build/manifest.json",
            "routes/web.php",
            "routes/console.php",
            "vendor/autoload.php",
            "vendor/composer/installed.json",
        ]
        for req in required_files:
            if rel_kinds.get(req) != "file":
                fail(f"Missing or non-regular required file in archive: {req}")

        # Validate Composer production installed.json metadata.
        installed_bytes = tf.extractfile(rel_objects["vendor/composer/installed.json"]).read()
        try:
            installed = json.loads(installed_bytes.decode("utf-8"))
        except Exception as exc:
            fail(f"Invalid vendor/composer/installed.json: {exc}")

        if not isinstance(installed, dict) or not isinstance(installed.get("packages"), list):
            fail("Invalid vendor/composer/installed.json structure.")
        if installed.get("dev") is not False or installed.get("dev-package-names") != []:
            fail("installed.json indicates dev dependencies are present.")

        dev_pkg_prefixes = (
            "pestphp/", "phpunit/", "mockery/", "fakerphp/",
            "laravel/pint", "laravel/pail", "nunomaduro/collision",
        )
        for pkg in installed["packages"]:
            pkg_name = str(pkg.get("name", "")) if isinstance(pkg, dict) else ""
            for dev_pref in dev_pkg_prefixes:
                if pkg_name == dev_pref or (dev_pref.endswith("/") and pkg_name.startswith(dev_pref)):
                    fail(f"Dev package found inside production installed.json: {pkg_name}")
        if len(installed["packages"]) < 1:
            fail("No packages found in installed.json.")

        # Validate Vite build manifest and ensure safe relative asset paths before looking them up.
        manifest_bytes = tf.extractfile(rel_objects["public/build/manifest.json"]).read()
        try:
            manifest = json.loads(manifest_bytes.decode("utf-8"))
        except Exception as exc:
            fail(f"Invalid public/build/manifest.json: {exc}")

        if not isinstance(manifest, dict):
            fail("public/build/manifest.json must be a JSON object.")

        safe_asset_re = re.compile(r"^assets/[A-Za-z0-9._-]+(/[A-Za-z0-9._-]+)*$")
        css_asset_rel = None
        for entry_key in ("resources/css/app.css", "resources/js/app.js"):
            entry = manifest.get(entry_key)
            if not isinstance(entry, dict) or not isinstance(entry.get("file"), str):
                fail(f"public/build/manifest.json missing valid entry for {entry_key}.")
            asset_file = entry["file"]
            if has_unsafe_chars(asset_file) or ".." in asset_file.split("/") or "://" in asset_file or asset_file.startswith("/"):
                fail(f"Unsafe manifest asset path for {entry_key}: {asset_file!r}")
            if not safe_asset_re.match(asset_file):
                fail(f"Unexpected manifest asset path format for {entry_key}: {asset_file!r}")
            rel_asset_path = f"public/build/{asset_file}"
            if rel_kinds.get(rel_asset_path) != "file":
                fail(f"Built manifest asset missing or non-regular file in archive: {prefix}/{rel_asset_path}")
            if entry_key == "resources/css/app.css":
                css_asset_rel = rel_asset_path

        css_bytes = tf.extractfile(rel_objects[css_asset_rel]).read()
        css_text = css_bytes.decode("utf-8", errors="replace")
        if css_text == "":
            fail("Compiled CSS asset is empty.")
        for forbidden_host in ("fonts.googleapis.com", "fonts.gstatic.com"):
            if forbidden_host in css_text:
                fail(f"External asset reference found in compiled CSS: {forbidden_host}")
        ext_url_match = re.search(r"url\(\s*['\"]?https?://(?!www\.w3\.org/)[^\s)'\"]+", css_text, re.IGNORECASE)
        if ext_url_match:
            fail(f"External URL found in compiled CSS: {ext_url_match.group(0)}")

        tar_lines = subprocess.check_output(["tar", "-tzf", archive_path], stderr=subprocess.PIPE).decode("utf-8", errors="surrogateescape").splitlines()
        if len(tar_lines) != len(members):
            fail(f"Archive listing consistency mismatch: tar returned {len(tar_lines)} entries, tarfile parsed {len(members)}.")

        print(f"{prefix}:{len(members)}")
except (tarfile.TarError, EOFError, OSError, subprocess.CalledProcessError) as exc:
    fail(f"Failed to read tar archive cleanly: {exc}")
PY
)"

DETECTED_PREFIX="${MEMBER_COUNT%%:*}"
TOTAL_MEMBERS="${MEMBER_COUNT##*:}"
echo "VERIFIED archive=${ARCHIVE} prefix=${DETECTED_PREFIX} members=${TOTAL_MEMBERS}"
