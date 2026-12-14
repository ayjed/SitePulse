<?php

use Illuminate\Support\Facades\File;

function runPackagingCommand(array $command, ?string $cwd = null, ?array $env = null): array
{
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $processEnv = $env;
    if ($processEnv !== null) {
        $base = $_ENV + $_SERVER;
        foreach ($base as $k => $v) {
            if (is_string($k) && is_string($v) && ! array_key_exists($k, $processEnv)) {
                $processEnv[$k] = $v;
            }
        }
        if (! isset($processEnv['PATH']) && getenv('PATH') !== false) {
            $processEnv['PATH'] = (string) getenv('PATH');
        }
    }

    $process = proc_open($command, $descriptors, $pipes, $cwd ?? base_path(), $processEnv);
    expect($process)->not->toBeFalse();

    fclose($pipes[0]);
    $stdout = (string) stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[2]);

    $exitCode = proc_close($process);

    return [$exitCode, $stdout, $stderr];
}

/**
 * Populates a minimal valid SitePulse bundle tree for archive verification tests.
 */
function populateValidMockBundleTree(string $bundleDir): void
{
    File::ensureDirectoryExists($bundleDir.'/app/Support/SafeHttp');
    File::ensureDirectoryExists($bundleDir.'/bootstrap/cache');
    File::ensureDirectoryExists($bundleDir.'/config');
    File::ensureDirectoryExists($bundleDir.'/database/migrations');
    File::ensureDirectoryExists($bundleDir.'/docs');
    File::ensureDirectoryExists($bundleDir.'/public/build/assets');
    File::ensureDirectoryExists($bundleDir.'/resources');
    File::ensureDirectoryExists($bundleDir.'/routes');
    File::ensureDirectoryExists($bundleDir.'/storage/app/private');
    File::ensureDirectoryExists($bundleDir.'/storage/app/public');
    File::ensureDirectoryExists($bundleDir.'/storage/framework/cache/data');
    File::ensureDirectoryExists($bundleDir.'/storage/framework/sessions');
    File::ensureDirectoryExists($bundleDir.'/storage/framework/testing');
    File::ensureDirectoryExists($bundleDir.'/storage/framework/views');
    File::ensureDirectoryExists($bundleDir.'/storage/logs');
    File::ensureDirectoryExists($bundleDir.'/vendor/composer');
    File::ensureDirectoryExists($bundleDir.'/vendor/bin');
    File::ensureDirectoryExists($bundleDir.'/vendor/laravel/tinker/bin');

    File::put($bundleDir.'/artisan', "#!/usr/bin/env php\n");
    File::put($bundleDir.'/composer.json', '{"name":"ayjed/sitepulse"}');
    File::put($bundleDir.'/composer.lock', '{}');
    File::put($bundleDir.'/.env.example', "APP_NAME=SitePulse\n");
    File::put($bundleDir.'/LICENSE', "MIT License\n");
    File::put($bundleDir.'/THIRD_PARTY_NOTICES.md', "# Third-Party Notices\n");
    File::put($bundleDir.'/CHANGELOG.md', "# Changelog\n");
    File::put($bundleDir.'/README.md', "# SitePulse\n");
    File::put($bundleDir.'/docs/DEPLOYMENT.md', "# Deployment\n");
    File::put($bundleDir.'/bootstrap/app.php', "<?php\n");
    File::put($bundleDir.'/bootstrap/cache/.gitignore', "*\n!.gitignore\n");
    File::put($bundleDir.'/config/sitepulse.php', "<?php return [];\n");
    File::put($bundleDir.'/app/Support/SafeHttp/SafeHttpClient.php', "<?php\n");
    File::put($bundleDir.'/public/index.php', "<?php\n");
    File::put($bundleDir.'/public/favicon.ico', 'ico');
    File::put($bundleDir.'/public/favicon.svg', '<svg></svg>');
    File::put($bundleDir.'/public/apple-touch-icon.png', 'png');
    File::put($bundleDir.'/routes/web.php', "<?php\n");
    File::put($bundleDir.'/routes/console.php', "<?php\n");
    File::put($bundleDir.'/vendor/autoload.php', "<?php\n");
    File::put($bundleDir.'/vendor/laravel/tinker/bin/tinker', "#!/usr/bin/env php\n");
    symlink('../laravel/tinker/bin/tinker', $bundleDir.'/vendor/bin/tinker');

    File::put($bundleDir.'/public/build/manifest.json', json_encode([
        'resources/css/app.css' => ['file' => 'assets/app-test.css'],
        'resources/js/app.js' => ['file' => 'assets/app-test.js'],
    ], JSON_THROW_ON_ERROR));
    File::put($bundleDir.'/public/build/assets/app-test.css', ':root { --sp-ok: 1; }');
    File::put($bundleDir.'/public/build/assets/app-test.js', 'console.log("ok");');

    File::put($bundleDir.'/vendor/composer/installed.json', json_encode([
        'dev' => false,
        'dev-package-names' => [],
        'packages' => [
            ['name' => 'laravel/framework'],
            ['name' => 'livewire/livewire'],
        ],
    ], JSON_THROW_ON_ERROR));
}

function buildMockReleaseBundle(
    string $rootDir,
    string $prefix = 'sitepulse-v0.1.0',
    ?callable $mutateTree = null,
    ?callable $mutateTarArgs = null,
): array {
    $stageParent = $rootDir.'/stage';
    $bundleDir = $stageParent.'/'.$prefix;
    $outDir = $rootDir.'/out';

    populateValidMockBundleTree($bundleDir);
    File::ensureDirectoryExists($outDir);

    if ($mutateTree !== null) {
        $mutateTree($bundleDir, $stageParent, $outDir);
    }

    $tarball = $outDir.'/'.$prefix.'.tar.gz';
    $tarArgs = ['tar', '-czf', $tarball, '-C', $stageParent, $prefix];
    if ($mutateTarArgs !== null) {
        $tarArgs = $mutateTarArgs($tarArgs, $tarball, $stageParent, $prefix);
    }

    [$tarExit, $tarOut, $tarErr] = runPackagingCommand($tarArgs);
    expect($tarExit)->toBe(0, $tarOut.$tarErr);

    $checksums = $outDir.'/SHA256SUMS';
    $digest = hash_file('sha256', $tarball);
    File::put($checksums, sprintf("%s  %s\n", $digest, basename($tarball)));

    return [$tarball, $checksums, $bundleDir];
}

/**
 * Crafts a tarball via Python's tarfile module so synthetic raw headers (duplicates, hardlinks,
 * special files, newlines, ancestor symlinks) can be appended reliably without OS root privileges.
 */
function buildCraftedTarArchive(string $rootDir, string $prefix, array $extraEntries): array
{
    $stageParent = $rootDir.'/stage';
    $bundleDir = $stageParent.'/'.$prefix;
    $outDir = $rootDir.'/out';

    populateValidMockBundleTree($bundleDir);
    File::ensureDirectoryExists($outDir);

    $tarball = $outDir.'/'.$prefix.'.tar.gz';
    $specPath = $rootDir.'/extra_entries.json';
    File::put($specPath, json_encode($extraEntries, JSON_THROW_ON_ERROR));

    $py = <<<'PY'
import io, json, os, sys, tarfile

bundle_dir, prefix, tarball, spec_path = sys.argv[1:5]
with open(spec_path, "r", encoding="utf-8") as fh:
    extras = json.load(fh)

with tarfile.open(tarball, "w:gz") as tf:
    tf.add(bundle_dir, arcname=prefix, recursive=True)
    for item in extras:
        ti = tarfile.TarInfo(name=item["name"])
        kind = item.get("type", "file")
        if kind == "dir":
            ti.type = tarfile.DIRTYPE
            ti.mode = 0o755
            tf.addfile(ti)
        elif kind == "symlink":
            ti.type = tarfile.SYMTYPE
            ti.linkname = item["target"]
            ti.mode = 0o777
            tf.addfile(ti)
        elif kind == "hardlink":
            ti.type = tarfile.LNKTYPE
            ti.linkname = item["target"]
            ti.mode = 0o644
            tf.addfile(ti)
        elif kind == "fifo":
            ti.type = tarfile.FIFOTYPE
            ti.mode = 0o644
            tf.addfile(ti)
        else:
            ti.type = tarfile.REGTYPE
            data = item.get("content", "").encode("utf-8")
            ti.size = len(data)
            ti.mode = 0o644
            tf.addfile(ti, io.BytesIO(data))
PY;

    [$exit, $out, $err] = runPackagingCommand(['python3', '-c', $py, $bundleDir, $prefix, $tarball, $specPath]);
    expect($exit)->toBe(0, $out.$err);

    $checksums = $outDir.'/SHA256SUMS';
    File::put($checksums, sprintf("%s  %s\n", hash_file('sha256', $tarball), basename($tarball)));

    return [$tarball, $checksums];
}

test('packaging scripts validate inputs safely and fail closed on invalid arguments or unsafe target directories', function () {
    $packageScript = base_path('scripts/package-release.sh');
    $verifyScript = base_path('scripts/verify-release-archive.sh');

    expect(is_file($packageScript))->toBeTrue()
        ->and(is_file($verifyScript))->toBeTrue();

    [$helpExit, $helpOut] = runPackagingCommand(['bash', $packageScript, '--help']);
    expect($helpExit)->toBe(0)
        ->and($helpOut)->toContain('Usage: package-release.sh');

    [$badVersionExit, , $badVersionErr] = runPackagingCommand([
        'bash', $packageScript, '--version', '0.1.0', '--output-dir', sys_get_temp_dir(),
    ]);
    expect($badVersionExit)->not->toBe(0)
        ->and($badVersionErr)->toContain('Invalid or missing --version');

    [$badCommitExit] = runPackagingCommand([
        'bash', $packageScript, '--version', 'v0.1.0', '--commit', '0000000000000000000000000000000000000000',
    ]);
    expect($badCommitExit)->not->toBe(0);

    [$repoOutExit, , $repoOutErr] = runPackagingCommand([
        'bash', $packageScript, '--version', 'v0.1.0', '--output-dir', base_path('docs/sub-nonexistent'),
    ]);
    expect($repoOutExit)->not->toBe(0)
        ->and($repoOutErr)->toContain('Refusing to write release archive inside repository tree')
        ->and(is_dir(base_path('docs/sub-nonexistent')))->toBeFalse();

    $gitattributes = (string) file_get_contents(base_path('.gitattributes'));
    expect($gitattributes)->not->toContain('CHANGELOG.md export-ignore');
});

test('release archive verifier accepts compliant bundles and rejects sensitive, duplicate, crafted, and unsafe archives', function () {
    $tempRoot = sys_get_temp_dir().'/sitepulse_pkg_test_'.bin2hex(random_bytes(8));
    $verifyScript = base_path('scripts/verify-release-archive.sh');

    try {
        $validDir = $tempRoot.'/valid';
        [$validTar, $validSums] = buildMockReleaseBundle($validDir);
        $validTmp = $tempRoot.'/tmp_valid';
        File::ensureDirectoryExists($validTmp);

        [$okExit, $okOut, $okErr] = runPackagingCommand([
            'bash', $verifyScript, '--archive', $validTar, '--checksums', $validSums, '--expected-prefix', 'sitepulse-v0.1.0',
        ], null, ['TMPDIR' => $validTmp]);
        expect($okExit)->toBe(0, $okOut.$okErr)
            ->and($okOut)->toContain('VERIFIED')
            ->and(array_values(array_diff(scandir($validTmp) ?: [], ['.', '..'])))->toBe([]);

        // Missing archive file must fail cleanly.
        [$missingExit] = runPackagingCommand([
            'bash', $verifyScript, '--archive', $tempRoot.'/does-not-exist.tar.gz',
        ]);
        expect($missingExit)->not->toBe(0);

        // Tree mutator exclusions (sensitive files, dev deps, escaping symlinks, manifest tampering, maintenance files, keys).
        $negativeTreeCases = [
            'real .env file' => fn (string $dir) => File::put($dir.'/.env', "APP_KEY=base64:secret\n"),
            'sqlite database' => fn (string $dir) => File::put($dir.'/database/database.sqlite', 'sqlite'),
            'session lock directory' => function (string $dir) {
                File::ensureDirectoryExists($dir.'/storage/framework/session-locks');
                File::put($dir.'/storage/framework/session-locks/e4.lock', '');
            },
            'runtime log file' => fn (string $dir) => File::put($dir.'/storage/logs/laravel.log', 'secret'),
            'stale compiled view' => fn (string $dir) => File::put($dir.'/storage/framework/views/stale.php', '<?php'),
            'cached config' => fn (string $dir) => File::put($dir.'/bootstrap/cache/config.php', '<?php return [];'),
            'maintenance down flag' => fn (string $dir) => File::put($dir.'/storage/framework/down', '{}'),
            'maintenance php view' => fn (string $dir) => File::put($dir.'/storage/framework/maintenance.php', '<?php'),
            'private pem key' => fn (string $dir) => File::put($dir.'/storage/private.pem', 'PRIVATE KEY'),
            'node_modules' => function (string $dir) {
                File::ensureDirectoryExists($dir.'/node_modules/vite');
                File::put($dir.'/node_modules/vite/index.js', '');
            },
            'playwright browser trace' => function (string $dir) {
                File::ensureDirectoryExists($dir.'/storage/app/private/browser-results');
                File::put($dir.'/storage/app/private/browser-results/trace.zip', '');
            },
            'dev dependency in installed.json' => fn (string $dir) => File::put(
                $dir.'/vendor/composer/installed.json',
                json_encode([
                    'dev' => true,
                    'dev-package-names' => ['pestphp/pest'],
                    'packages' => [['name' => 'laravel/framework'], ['name' => 'pestphp/pest']],
                ], JSON_THROW_ON_ERROR)
            ),
            'external google fonts URL in compiled css' => fn (string $dir) => File::put(
                $dir.'/public/build/assets/app-test.css',
                '@import url("https://fonts.googleapis.com/css2?family=Inter");'
            ),
            'escaping symlink target' => fn (string $dir) => symlink('../../../../etc/passwd', $dir.'/vendor/bin/escape'),
            'symlink outside vendor/bin' => fn (string $dir) => symlink('../artisan', $dir.'/public/link-artisan'),
            'unsafe manifest asset traversal path' => fn (string $dir) => File::put(
                $dir.'/public/build/manifest.json',
                json_encode([
                    'resources/css/app.css' => ['file' => '../../.env.example'],
                    'resources/js/app.js' => ['file' => 'assets/app-test.js'],
                ], JSON_THROW_ON_ERROR)
            ),
        ];

        $index = 0;
        foreach ($negativeTreeCases as $label => $mutator) {
            $index++;
            $caseDir = $tempRoot.'/neg_tree_'.$index;
            $failTmp = $tempRoot.'/tmp_neg_'.$index;
            File::ensureDirectoryExists($failTmp);
            [$tar, $sums] = buildMockReleaseBundle($caseDir, 'sitepulse-v0.1.0', $mutator);
            [$exit, $out, $err] = runPackagingCommand([
                'bash', $verifyScript, '--archive', $tar, '--checksums', $sums, '--expected-prefix', 'sitepulse-v0.1.0',
            ], null, ['TMPDIR' => $failTmp]);
            expect($exit)->not->toBe(0, "Expected verifier to reject: {$label} ({$out}{$err})")
                ->and(array_values(array_diff(scandir($failTmp) ?: [], ['.', '..'])))->toBe([], "Expected temp cleanup after failure: {$label}");
        }

        // Crafted tar-stream attacks (duplicates, trailing-slash collision, hardlinks, FIFOs, parent-symlink, newline names).
        $craftedCases = [
            'duplicate identical member path' => [
                ['name' => 'sitepulse-v0.1.0/public/index.php', 'type' => 'file', 'content' => "<?php // overwritten\n"],
            ],
            'duplicate Composer installed.json metadata' => [
                ['name' => 'sitepulse-v0.1.0/vendor/composer/installed.json', 'type' => 'file', 'content' => '{}'],
            ],
            'duplicate normalized dir with trailing slash' => [
                ['name' => 'sitepulse-v0.1.0/config/', 'type' => 'dir'],
            ],
            'file and trailing-slash dir collision' => [
                ['name' => 'sitepulse-v0.1.0/resources/views', 'type' => 'file', 'content' => 'x'],
                ['name' => 'sitepulse-v0.1.0/resources/views/', 'type' => 'dir'],
            ],
            'hardlink archive entry' => [
                ['name' => 'sitepulse-v0.1.0/public/hardlink.php', 'type' => 'hardlink', 'target' => 'sitepulse-v0.1.0/public/index.php'],
            ],
            'special FIFO archive entry' => [
                ['name' => 'sitepulse-v0.1.0/storage/pipe', 'type' => 'fifo'],
            ],
            'entry nested under symlink parent' => [
                ['name' => 'sitepulse-v0.1.0/vendor/bin/sneaky', 'type' => 'symlink', 'target' => '../..'],
                ['name' => 'sitepulse-v0.1.0/vendor/bin/sneaky/pwned.php', 'type' => 'file', 'content' => '<?php'],
            ],
            'entry nested under regular file parent' => [
                ['name' => 'sitepulse-v0.1.0/public/index.php/nested.txt', 'type' => 'file', 'content' => 'x'],
            ],
            'embedded newline in member path' => [
                ['name' => "sitepulse-v0.1.0/docs/bad\nname.md", 'type' => 'file', 'content' => 'x'],
            ],
        ];

        $cIndex = 0;
        foreach ($craftedCases as $label => $extras) {
            $cIndex++;
            $caseDir = $tempRoot.'/neg_craft_'.$cIndex;
            [$tar, $sums] = buildCraftedTarArchive($caseDir, 'sitepulse-v0.1.0', $extras);
            [$exit, $out, $err] = runPackagingCommand([
                'bash', $verifyScript, '--archive', $tar, '--checksums', $sums, '--expected-prefix', 'sitepulse-v0.1.0',
            ]);
            expect($exit)->not->toBe(0, "Expected verifier to reject crafted archive ({$label}): {$out}{$err}");
        }

        // Verify dot-relative entry rejection (leading './').
        $dotCaseDir = $tempRoot.'/dot_rel';
        [$dotTar] = buildMockReleaseBundle(
            $dotCaseDir,
            'sitepulse-v0.1.0',
            null,
            fn (array $args, string $tarball, string $stageParent, string $prefix) => [
                'tar', '-czf', $tarball, '-C', $stageParent.'/'.$prefix, '.',
            ]
        );
        [$dotExit] = runPackagingCommand(['bash', $verifyScript, '--archive', $dotTar]);
        expect($dotExit)->not->toBe(0);
    } finally {
        File::deleteDirectory($tempRoot);
    }
});

test('release archive verifier enforces strict single-entry SHA256SUMS manifest path safety', function () {
    $tempRoot = sys_get_temp_dir().'/sitepulse_sum_test_'.bin2hex(random_bytes(8));
    $verifyScript = base_path('scripts/verify-release-archive.sh');

    try {
        $dir = $tempRoot.'/bundle';
        [$tar, $sums] = buildMockReleaseBundle($dir);
        $validDigest = hash_file('sha256', $tar);
        $name = basename($tar);

        $badManifests = [
            'incorrect digest' => str_repeat('a', 64)."  {$name}\n",
            'malformed short digest' => "deadbeef  {$name}\n",
            'relative traversal path' => "{$validDigest}  ../{$name}\n",
            'dot-relative path' => "{$validDigest}  ./{$name}\n",
            'absolute path' => "{$validDigest}  {$tar}\n",
            'backslash path' => "{$validDigest}  .\\{$name}\n",
            'duplicate checksum entries' => "{$validDigest}  {$name}\n{$validDigest}  {$name}\n",
            'filename suffix spoofing' => "{$validDigest}  {$name}.evil\n",
            'filename prefix spoofing' => "{$validDigest}  evil-{$name}\n",
            'unexpected additional entry' => "{$validDigest}  {$name}\n{$validDigest}  sibling.txt\n",
            'empty checksum manifest' => '',
            'comment plus entry' => "# checksum comment\n{$validDigest}  {$name}\n",
        ];

        foreach ($badManifests as $label => $content) {
            File::put($sums, $content);
            [$exit, $out, $err] = runPackagingCommand([
                'bash', $verifyScript, '--archive', $tar, '--checksums', $sums, '--expected-prefix', 'sitepulse-v0.1.0',
            ]);
            expect($exit)->not->toBe(0, "Expected checksum rejection for '{$label}': {$out}{$err}");
        }
    } finally {
        File::deleteDirectory($tempRoot);
    }
});

test('packaging builder isolates temp dirs, protects pre-existing outputs, preserves user files on failure, and strips inherited env overrides', function () {
    $tempRoot = sys_get_temp_dir().'/sitepulse_pkg_builder_'.bin2hex(random_bytes(8));
    $packageScript = base_path('scripts/package-release.sh');
    $stubBin = $tempRoot.'/stub_bin';
    $workTmp = $tempRoot.'/tmpdir';
    File::ensureDirectoryExists($stubBin);
    File::ensureDirectoryExists($workTmp);

    $composerStub = <<<'PHP'
#!/usr/bin/env php
<?php
if (getenv('APP_KEY') !== false || getenv('DB_DATABASE') !== false) {
    fwrite(STDERR, "Inherited env override leaked into composer!\n");
    exit(1);
}
if (($argv[1] ?? '') === 'install') {
    mkdir('vendor/composer', 0755, true);
    mkdir('vendor/bin', 0755, true);
    mkdir('vendor/laravel/tinker/bin', 0755, true);
    file_put_contents('vendor/autoload.php', "<?php\n");
    file_put_contents('vendor/laravel/tinker/bin/tinker', "#!/usr/bin/env php\n");
    symlink('../laravel/tinker/bin/tinker', 'vendor/bin/tinker');
    file_put_contents('vendor/composer/installed.json', json_encode([
        'dev' => false,
        'dev-package-names' => [],
        'packages' => [['name' => 'laravel/framework']],
    ]));
}
PHP;

    $npmSuccessStub = <<<'PHP'
#!/usr/bin/env php
<?php
$cmd = $argv[1] ?? '';
if ($cmd === 'ci') {
    mkdir('node_modules', 0755, true);
    file_put_contents('storage/framework/views/stale-prebuild.php', '<?php');
} elseif ($cmd === 'run' && ($argv[2] ?? '') === 'build') {
    if (glob('storage/framework/views/*.php') !== []) {
        fwrite(STDERR, "Compiled views were not cleared before npm run build!\n");
        exit(1);
    }
    mkdir('public/build/assets', 0755, true);
    file_put_contents('public/build/manifest.json', json_encode([
        'resources/css/app.css' => ['file' => 'assets/app-mock.css'],
        'resources/js/app.js' => ['file' => 'assets/app-mock.js'],
    ]));
    file_put_contents('public/build/assets/app-mock.css', ':root { --ok: 1; }');
    file_put_contents('public/build/assets/app-mock.js', 'console.log(1);');
}
PHP;

    try {
        File::put($stubBin.'/composer', $composerStub);
        File::put($stubBin.'/npm', $npmSuccessStub);
        chmod($stubBin.'/composer', 0755);
        chmod($stubBin.'/npm', 0755);

        $stubPath = $stubBin.':'.(string) getenv('PATH');

        // 1. Successful build using default exclusive mktemp -d output directory + inherited override stripping.
        [$okExit, $okOut, $okErr] = runPackagingCommand([
            'bash', $packageScript, '--version', 'v0.1.0', '--commit', 'HEAD', '--non-release',
        ], null, [
            'PATH' => $stubPath,
            'TMPDIR' => $workTmp,
            'APP_KEY' => 'base64:leakedkey',
            'DB_DATABASE' => '/tmp/leaked.sqlite',
        ]);
        expect($okExit)->toBe(0, $okOut.$okErr)
            ->and($okOut)->toContain('PACKAGED_RELEASE_BUNDLE');

        preg_match('/^\s*archive:\s*(.+)$/m', $okOut, $m);
        $createdArchive = trim($m[1] ?? '');
        expect($createdArchive)->not->toBe('')
            ->and(is_file($createdArchive))->toBeTrue();
        $defaultOutDir = dirname($createdArchive);
        expect(fileperms($defaultOutDir) & 0777)->toBe(0700)
            ->and(glob($workTmp.'/sitepulse_pkg_work_*'))->toBe([]);

        // 2. Refusal to overwrite existing release archive or symlink in --output-dir.
        [$dupExit, , $dupErr] = runPackagingCommand([
            'bash', $packageScript, '--version', 'v0.1.0', '--commit', 'HEAD', '--output-dir', $defaultOutDir, '--non-release',
        ], null, ['PATH' => $stubPath, 'TMPDIR' => $workTmp]);
        expect($dupExit)->not->toBe(0)
            ->and($dupErr)->toContain('already exists');

        $symlinkOut = $tempRoot.'/symlink_out';
        symlink($defaultOutDir, $symlinkOut);
        [$symExit] = runPackagingCommand([
            'bash', $packageScript, '--version', 'v0.1.0', '--commit', 'HEAD', '--output-dir', $symlinkOut,
        ], null, ['PATH' => $stubPath, 'TMPDIR' => $workTmp]);
        expect($symExit)->not->toBe(0);

        // 3. Failure preserves pre-existing user files in --output-dir and cleans up temp work dirs.
        $userDir = $tempRoot.'/user_owned';
        File::ensureDirectoryExists($userDir);
        File::put($userDir.'/user-notes.txt', 'keep me');
        File::put($stubBin.'/npm', "#!/usr/bin/env bash\nexit 1\n");
        chmod($stubBin.'/npm', 0755);

        [$failExit] = runPackagingCommand([
            'bash', $packageScript, '--version', 'v0.1.0', '--commit', 'HEAD', '--output-dir', $userDir, '--non-release',
        ], null, ['PATH' => $stubPath, 'TMPDIR' => $workTmp]);
        expect($failExit)->not->toBe(0)
            ->and(File::get($userDir.'/user-notes.txt'))->toBe('keep me')
            ->and(is_file($userDir.'/sitepulse-v0.1.0-rehearsal-nonrelease.tar.gz'))->toBeFalse()
            ->and(is_file($userDir.'/SHA256SUMS'))->toBeFalse()
            ->and(glob($workTmp.'/sitepulse_pkg_work_*'))->toBe([]);
    } finally {
        File::deleteDirectory($tempRoot);
    }
});
