<?php

use App\Enums\MonitorStatus;
use App\Models\Monitor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;

uses(RefreshDatabase::class);

test('branded favicon assets exist with valid non-empty binary and SVG payloads and are linked in the app layout', function () {
    $icoPath = public_path('favicon.ico');
    $svgPath = public_path('favicon.svg');
    $appleTouchPath = public_path('apple-touch-icon.png');

    expect(is_file($icoPath))->toBeTrue()
        ->and(filesize($icoPath))->toBeGreaterThan(500)
        ->and(is_file($svgPath))->toBeTrue()
        ->and(is_file($appleTouchPath))->toBeTrue()
        ->and(filesize($appleTouchPath))->toBeGreaterThan(500);

    $icoHeader = substr((string) file_get_contents($icoPath), 0, 6);
    $headerValues = unpack('vreserved/vtype/vcount', $icoHeader);
    expect($headerValues)->toBe(['reserved' => 0, 'type' => 1, 'count' => 3]);

    $svgContent = (string) file_get_contents($svgPath);
    expect($svgContent)
        ->toContain('viewBox="0 0 32 32"')
        ->toContain('#10B981')
        ->toContain('#0F172A')
        ->toContain('#FAFAF9');

    $pngSignature = substr((string) file_get_contents($appleTouchPath), 0, 8);
    expect($pngSignature)->toBe("\x89PNG\r\n\x1a\n");

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('favicon.ico', false)
        ->assertSee('favicon.svg', false)
        ->assertSee('apple-touch-icon.png', false);
});

test('sitepulse logo component preserves exact symbol geometry, variants, and tagline visibility', function () {
    $exactPath = 'M69 1.5C65 -0.5 61 -0.5 57 1.5L7 25.5C2 27.5 0 30.5 0 35.5V58.5C0 62.5 2 64.5 6 66.5L51 86.5C55 88.5 58 88.5 60 82.5L65 61.5L69 76.5L91 87.5L51 106.5L7 85.5C3 83.5 0 84.5 0 89.5V102.5C0 110.5 3 114.5 9 117.5L42 131.5C49 134.5 55 134.5 62 131.5L111 107.5C116 105.5 118 102.5 118 97.5V77.5C118 72.5 116 69.5 111 67.5L69 47.5C65 45.5 62 47.5 61 52.5L56 73.5L51 58.5C50 55.5 48 54.5 45 53.5L29 46.5L71 27.5L113 46.5C117 48.5 118 47.5 118 43.5V31.5C118 23.5 115 18.5 108 15.5L69 1.5Z';

    $navHtml = Blade::render('<x-sitepulse-logo variant="horizontal" size="sm" />');
    expect($navHtml)
        ->toContain('viewBox="0 0 118 135"')
        ->toContain($exactPath)
        ->toContain('fill="#10B981"')
        ->toContain('SitePulse')
        ->not->toContain('Know when your websites go down.');

    $taglineHtml = Blade::render('<x-sitepulse-logo variant="horizontal" size="lg" :show-tagline="true" />');
    expect($taglineHtml)->toContain('Know when your websites go down.');

    $symbolHtml = Blade::render('<x-sitepulse-logo variant="symbol" label="SitePulse emblem" />');
    expect($symbolHtml)
        ->toContain('role="img"')
        ->toContain('aria-label="SitePulse emblem"')
        ->not->toContain('>SitePulse<');

    $monoDark = Blade::render('<x-sitepulse-logo variant="monochrome-dark" />');
    expect($monoDark)->toContain('fill="#0F172A"')->toContain('text-[#0F172A]');

    $monoLight = Blade::render('<x-sitepulse-logo variant="monochrome-light" />');
    expect($monoLight)->toContain('fill="#FAFAF9"')->toContain('text-[#FAFAF9]');
});

test('semantic css and built production bundle use offline self-hosted fonts, light/dark tokens, and accessibility media queries', function () {
    $sourceCss = (string) file_get_contents(resource_path('css/app.css'));

    expect($sourceCss)
        ->toContain("@import '@fontsource/inter/latin-400.css'")
        ->toContain("@import '@fontsource/inter/latin-500.css'")
        ->toContain("@import '@fontsource/inter/latin-600.css'")
        ->toContain("@import '@fontsource/inter/latin-700.css'")
        ->toContain("@import '@fontsource/roboto-mono/latin-400.css'")
        ->toContain('--sp-bg-canvas: var(--sp-brand-stone)')
        ->toContain('--sp-brand-stone: #FAFAF9')
        ->toContain('--sp-brand-midnight-slate: #0F172A')
        ->toContain('--sp-action-danger-bg: #B91C1C')
        ->toContain('--sp-action-danger-border: #991B1B')
        ->toContain('--sp-status-success-hover: #D1FAE5')
        ->toContain('--sp-status-success-active: #C7F6DF')
        ->toContain('--sp-status-success-hover: #063F31')
        ->toContain('--sp-status-warning-hover: #FEF3C7')
        ->toContain('--sp-badge-bg: #F1F5F9')
        ->toContain('--sp-badge-bg: #243042')
        ->toContain('@media (prefers-color-scheme: dark)')
        ->toContain('@media (forced-colors: active)')
        ->toContain('@media (prefers-reduced-motion: reduce)')
        ->not->toContain('fonts.googleapis.com')
        ->not->toContain('fonts.bunny.net');

    $manifestPath = public_path('build/manifest.json');
    expect(is_file($manifestPath))->toBeTrue();

    $manifest = json_decode((string) file_get_contents($manifestPath), true, flags: JSON_THROW_ON_ERROR);
    $cssEntry = $manifest['resources/css/app.css']['file'] ?? null;
    expect($cssEntry)->toBeString();

    $compiledCss = (string) file_get_contents(public_path('build/'.$cssEntry));
    expect($compiledCss)
        ->toContain('inter-latin-400-normal')
        ->toContain('inter-latin-500-normal')
        ->toContain('inter-latin-600-normal')
        ->toContain('inter-latin-700-normal')
        ->toContain('roboto-mono-latin-400-normal')
        ->toContain('--sp-status-success-hover:#d1fae5')
        ->toContain('--sp-action-danger-border:#991b1b')
        ->toContain('--sp-badge-dot-operational:#059669')
        ->toContain('--sp-badge-dot-operational:#10b981')
        ->not->toContain('fonts.googleapis.com')
        ->not->toContain('fonts.bunny.net');
});

test('all six monitoring status badges render uniformly across dashboard, monitor index, and monitor detail without altering enum backing values', function () {
    $owner = User::factory()->owner()->create();
    $monitors = collect(MonitorStatus::cases())->map(fn (MonitorStatus $status) => Monitor::factory()->for($owner)->create([
        'name' => 'Monitor '.$status->name,
        'status' => $status,
        'is_active' => $status !== MonitorStatus::PAUSED,
    ]));

    expect(array_map(static fn (MonitorStatus $s): string => $s->value, MonitorStatus::cases()))
        ->toBe(['unknown', 'operational', 'pending_down', 'down', 'pending_recovery', 'paused']);

    $expectedLabels = [
        'unknown' => 'Not checked',
        'operational' => 'Operational',
        'pending_down' => 'Degraded',
        'down' => 'Down',
        'pending_recovery' => 'Down · recovering',
        'paused' => 'Paused',
    ];

    $dashboard = $this->actingAs($owner)->get(route('dashboard'))->assertOk();
    $index = $this->actingAs($owner)->get(route('monitors.index'))->assertOk();

    foreach ($monitors as $monitor) {
        $label = $expectedLabels[$monitor->status->value];
        $marker = 'data-status-badge="'.$monitor->status->value.'"';

        $dashboard->assertSee($marker, false)->assertSee($label);
        $index->assertSee($marker, false)->assertSee($label);
        $this->actingAs($owner)->get(route('monitors.show', $monitor))
            ->assertOk()
            ->assertSee($marker, false)
            ->assertSee($label);
    }
});
