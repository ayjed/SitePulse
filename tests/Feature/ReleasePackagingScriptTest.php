<?php

use Illuminate\Support\Facades\File;

function runPackagingCommand(array $command, ?string $cwd = null): array
{
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $process = proc_open($command, $descriptors, $pipes, $cwd ?? base_path());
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
 * Builds a minimal valid archive tree inside a temporary directory and optionally mutates it before tarring.
 */
function buildMockReleaseBundle(
    string $rootDir,
    string $prefix = 'sitepulse-v0.1.0',
    ?callable $mutateTree = null,
    ?callable $mutateTarArgs = null,
): array {
    $stageParent = $rootDir.'/stage';
    $bundleDir = $stageParent.'/'.$prefix;
    $outDir = $rootDir.'/out';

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
    File::ensureDirectoryExists($outDir);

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

    [$repoOutExit, , $repoOutErr] = runPackagingCommand([
        'bash', $packageScript, '--version', 'v0.1.0', '--output-dir', base_path('docs'),
    ]);
    expect($repoOutExit)->not->toBe(0)
        ->and($repoOutErr)->toContain('Refusing to write release archive inside repository tree');

    $gitattributes = (string) file_get_contents(base_path('.gitattributes'));
    expect($gitattributes)->not->toContain('CHANGELOG.md export-ignore');
});

test('release archive verifier accepts compliant bundles with relative symlinks and rejects forbidden secrets, runtime state, dev dependencies, bad checksums, and traversal entries', function () {
    $tempRoot = sys_get_temp_dir().'/sitepulse_pkg_test_'.bin2hex(random_bytes(8));
    $verifyScript = base_path('scripts/verify-release-archive.sh');

    try {
        $validDir = $tempRoot.'/valid';
        [$validTar, $validSums] = buildMockReleaseBundle($validDir);

        [$okExit, $okOut, $okErr] = runPackagingCommand([
            'bash', $verifyScript, '--archive', $validTar, '--checksums', $validSums, '--expected-prefix', 'sitepulse-v0.1.0',
        ]);
        expect($okExit)->toBe(0, $okOut.$okErr)
            ->and($okOut)->toContain('VERIFIED');

        $tamperedSums = $validDir.'/out/SHA256SUMS';
        File::put($tamperedSums, str_repeat('0', 64).'  '.basename($validTar)."\n");
        [$sumFailExit] = runPackagingCommand([
            'bash', $verifyScript, '--archive', $validTar, '--checksums', $tamperedSums,
        ]);
        expect($sumFailExit)->not->toBe(0);

        $negativeCases = [
            'real .env file' => fn (string $dir) => File::put($dir.'/.env', "APP_KEY=base64:secret\n"),
            'sqlite database' => fn (string $dir) => File::put($dir.'/database/database.sqlite', 'sqlite'),
            'session lock directory' => function (string $dir) {
                File::ensureDirectoryExists($dir.'/storage/framework/session-locks');
                File::put($dir.'/storage/framework/session-locks/e4.lock', '');
            },
            'runtime log file' => fn (string $dir) => File::put($dir.'/storage/logs/laravel.log', 'secret'),
            'stale compiled view' => fn (string $dir) => File::put($dir.'/storage/framework/views/stale.php', '<?php'),
            'cached config' => fn (string $dir) => File::put($dir.'/bootstrap/cache/config.php', '<?php return [];'),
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
        ];

        $index = 0;
        foreach ($negativeCases as $label => $mutator) {
            $index++;
            $caseDir = $tempRoot.'/neg_'.$index;
            [$tar, $sums] = buildMockReleaseBundle($caseDir, 'sitepulse-v0.1.0', $mutator);
            [$exit, $out, $err] = runPackagingCommand([
                'bash', $verifyScript, '--archive', $tar, '--checksums', $sums, '--expected-prefix', 'sitepulse-v0.1.0',
            ]);
            expect($exit)->not->toBe(0, "Expected verifier to reject: {$label} ({$out}{$err})");
        }

        // Verify dot-relative entry rejection (simulated leading './').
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
