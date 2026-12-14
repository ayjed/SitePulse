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

for cmd in tar php; do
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

LIST_FILE="$(mktemp)"
VERBOSE_FILE="$(mktemp)"
INSTALLED_FILE="$(mktemp)"
MANIFEST_FILE="$(mktemp)"
CSS_FILE="$(mktemp)"
trap 'rm -f "$LIST_FILE" "$VERBOSE_FILE" "$INSTALLED_FILE" "$MANIFEST_FILE" "$CSS_FILE"' EXIT

tar -tzf "$ARCHIVE" > "$LIST_FILE"
tar -tvzf "$ARCHIVE" > "$VERBOSE_FILE"

if [[ ! -s "$LIST_FILE" ]]; then
    echo "Archive is empty: $ARCHIVE" >&2
    exit 1
fi

DETECTED_PREFIX="$(php -r '
$list = file($argv[1], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$verbose = file($argv[2], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$expectedPrefix = $argv[3];

if (!is_array($list) || $list === []) {
    fwrite(STDERR, "Archive has no entries.\n");
    exit(1);
}

$prefixes = [];
$entries = [];

foreach ($list as $rawPath) {
    if ($rawPath === "" || str_contains($rawPath, "\0") || str_contains($rawPath, "\\")) {
        fwrite(STDERR, "Unsafe path characters in archive entry: {$rawPath}\n");
        exit(1);
    }

    if (str_starts_with($rawPath, "/") || str_starts_with($rawPath, "./") || $rawPath === ".") {
        fwrite(STDERR, "Absolute or dot-relative archive entry forbidden: {$rawPath}\n");
        exit(1);
    }

    $normalized = rtrim($rawPath, "/");
    $segments = explode("/", $normalized);
    foreach ($segments as $segment) {
        if ($segment === "" || $segment === "." || $segment === "..") {
            fwrite(STDERR, "Unsafe path traversal segment in archive entry: {$rawPath}\n");
            exit(1);
        }
    }

    $prefixes[$segments[0]] = true;
    $entries[$normalized] = true;
}

if (count($prefixes) !== 1) {
    fwrite(STDERR, "Archive must contain exactly one top-level directory; found: " . implode(", ", array_keys($prefixes)) . "\n");
    exit(1);
}

$prefix = array_key_first($prefixes);
if ($expectedPrefix !== "" && $prefix !== $expectedPrefix) {
    fwrite(STDERR, "Expected top-level archive prefix {$expectedPrefix}, got {$prefix}.\n");
    exit(1);
}

foreach ($verbose as $line) {
    $type = $line[0] ?? "";
    if (!in_array($type, ["-", "d", "l"], true)) {
        fwrite(STDERR, "Unsupported tar entry type ({$type}) in archive: {$line}\n");
        exit(1);
    }

    if ($type === "l") {
        if (!preg_match("/\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}\s+(.+?)\s->\s(.+)$/", $line, $m)) {
            fwrite(STDERR, "Could not parse symlink entry: {$line}\n");
            exit(1);
        }

        $linkPath = ltrim($m[1], "/");
        $target = $m[2];

        if (str_starts_with($target, "/")) {
            fwrite(STDERR, "Absolute symlink target forbidden: {$linkPath} -> {$target}\n");
            exit(1);
        }

        $relLink = str_starts_with($linkPath, $prefix . "/") ? substr($linkPath, strlen($prefix) + 1) : $linkPath;
        if (!str_starts_with($relLink, "vendor/bin/")) {
            fwrite(STDERR, "Unexpected symlink outside vendor/bin/: {$linkPath} -> {$target}\n");
            exit(1);
        }

        $parts = explode("/", dirname($relLink));
        if ($parts === ["."]) {
            $parts = [];
        }
        foreach (explode("/", $target) as $seg) {
            if ($seg === "" || $seg === ".") {
                continue;
            }
            if ($seg === "..") {
                if ($parts === []) {
                    fwrite(STDERR, "Symlink escapes archive root: {$linkPath} -> {$target}\n");
                    exit(1);
                }
                array_pop($parts);
            } else {
                $parts[] = $seg;
            }
        }
    }
}

$relativePaths = [];
foreach (array_keys($entries) as $path) {
    if ($path === $prefix) {
        continue;
    }
    $relativePaths[] = substr($path, strlen($prefix) + 1);
}
$relativeSet = array_flip($relativePaths);

$requiredFiles = [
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
];

foreach ($requiredFiles as $required) {
    if (!isset($relativeSet[$required])) {
        fwrite(STDERR, "Missing required file in archive: {$required}\n");
        exit(1);
    }
}

$forbiddenRegexes = [
    "Git metadata" => "#(^|/)\.git(/|$)#",
    "Real .env secret file" => "#(^|/)\.env($|\.(?!example$))#i",
    "SQLite database file" => "#\.sqlite(3|-wal|-shm|-journal)?$#i",
    "Node modules directory" => "#(^|/)node_modules(/|$)#",
    "Composer auth credentials" => "#(^|/)auth\.json$#",
    "Vite hot dev server marker" => "#^public/hot$#",
    "PHPUnit/coverage/test artifact" => "#(^|/)(\.phpunit\.cache|\.phpunit\.result\.cache|coverage|playwright-report|test-results)(/|$)#",
    "Trace file" => "#\.trace$#i",
    "Cached Laravel PHP bootstrap file" => "#^bootstrap/cache/.+\.php$#",
    "Runtime log output" => "#^storage/logs/(?!\.gitignore$).+#",
    "Runtime session file" => "#^storage/framework/sessions/(?!\.gitignore$).+#",
    "Runtime session lock path" => "#^storage/framework/session-locks(/|$)#",
    "Compiled Blade view cache" => "#^storage/framework/views/.+\.php$#",
    "Runtime cache data" => "#^storage/framework/cache/data/(?!\.gitignore$).+#",
    "Runtime testing data" => "#^storage/framework/testing/(?!\.gitignore$).+#",
    "Private runtime storage" => "#^storage/app/private/(?!\.gitignore$).+#",
    "Public runtime storage" => "#^storage/app/public/(?!\.gitignore$).+#",
    "Storage cryptographic key" => "#^storage/.*\.key$#",
    "Development Composer vendor directory" => "#^vendor/(pestphp|phpunit|mockery|fakerphp)/|^vendor/laravel/(pint|pail)/|^vendor/nunomaduro/collision/#",
];

foreach ($relativePaths as $rel) {
    foreach ($forbiddenRegexes as $label => $regex) {
        if (preg_match($regex, $rel) === 1) {
            fwrite(STDERR, "Forbidden archive member ({$label}): {$rel}\n");
            exit(1);
        }
    }
}

echo $prefix;
' "$LIST_FILE" "$VERBOSE_FILE" "$EXPECTED_PREFIX")"

tar -xOf "$ARCHIVE" "${DETECTED_PREFIX}/vendor/composer/installed.json" > "$INSTALLED_FILE"
tar -xOf "$ARCHIVE" "${DETECTED_PREFIX}/public/build/manifest.json" > "$MANIFEST_FILE"

php -r '
$installed = json_decode((string) file_get_contents($argv[1]), true);
if (!is_array($installed) || !isset($installed["packages"]) || !is_array($installed["packages"])) {
    fwrite(STDERR, "Invalid vendor/composer/installed.json.\n");
    exit(1);
}
if (($installed["dev"] ?? true) !== false || ($installed["dev-package-names"] ?? ["invalid"]) !== []) {
    fwrite(STDERR, "installed.json indicates dev dependencies are present.\n");
    exit(1);
}
$devNames = [
    "pestphp/",
    "phpunit/",
    "mockery/",
    "fakerphp/",
    "laravel/pint",
    "laravel/pail",
    "nunomaduro/collision",
];
foreach ($installed["packages"] as $pkg) {
    $name = (string) ($pkg["name"] ?? "");
    foreach ($devNames as $prefix) {
        if ($name === $prefix || (str_ends_with($prefix, "/") && str_starts_with($name, $prefix))) {
            fwrite(STDERR, "Dev package found inside production installed.json: {$name}\n");
            exit(1);
        }
    }
}
if (count($installed["packages"]) < 1) {
    fwrite(STDERR, "No packages found in installed.json.\n");
    exit(1);
}

$manifest = json_decode((string) file_get_contents($argv[2]), true);
if (!is_array($manifest) || !isset($manifest["resources/css/app.css"]["file"], $manifest["resources/js/app.js"]["file"])) {
    fwrite(STDERR, "public/build/manifest.json missing expected CSS or JS entry.\n");
    exit(1);
}

$entries = array_flip(file($argv[3], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
$prefix = $argv[4];
foreach (["resources/css/app.css", "resources/js/app.js"] as $entryKey) {
    $assetRel = $prefix . "/public/build/" . ltrim((string) $manifest[$entryKey]["file"], "/");
    if (!isset($entries[$assetRel])) {
        fwrite(STDERR, "Built manifest asset missing from archive: {$assetRel}\n");
        exit(1);
    }
}
echo (string) $manifest["resources/css/app.css"]["file"];
' "$INSTALLED_FILE" "$MANIFEST_FILE" "$LIST_FILE" "$DETECTED_PREFIX" > "${CSS_FILE}.name"

CSS_REL="${DETECTED_PREFIX}/public/build/$(cat "${CSS_FILE}.name")"
tar -xOf "$ARCHIVE" "$CSS_REL" > "$CSS_FILE"

php -r '
$css = (string) file_get_contents($argv[1]);
if ($css === "") {
    fwrite(STDERR, "Compiled CSS asset is empty.\n");
    exit(1);
}
foreach (["fonts.googleapis.com", "fonts.gstatic.com"] as $forbidden) {
    if (str_contains($css, $forbidden)) {
        fwrite(STDERR, "External asset reference found in compiled CSS: {$forbidden}\n");
        exit(1);
    }
}
if (preg_match("/url\(\s*[\x27\x22]?https?:\/\/(?!www\.w3\.org\/)/i", $css, $m) === 1) {
    fwrite(STDERR, "External URL found in compiled CSS: {$m[0]}\n");
    exit(1);
}
' "$CSS_FILE"

rm -f "${CSS_FILE}.name"
echo "VERIFIED archive=${ARCHIVE} prefix=${DETECTED_PREFIX} members=$(wc -l < "$LIST_FILE")"
