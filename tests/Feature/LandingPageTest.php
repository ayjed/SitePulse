<?php

use App\Enums\MonitorStatus;
use App\Models\Monitor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('public landing renders the approved marketing page without exposing database monitors, owner pii, or external assets', function () {
    $owner = User::factory()->owner()->create([
        'name' => 'Secret Owner Name',
        'email' => 'real-owner@private.test',
    ]);

    Monitor::factory()->create([
        'user_id' => $owner->id,
        'name' => 'Secret Internal Billing',
        'url' => 'https://internal-billing.example.org/health',
        'status' => MonitorStatus::DOWN,
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->get('/');

    $queries = collect(DB::getQueryLog())
        ->pluck('query')
        ->map(static fn (string $sql): string => strtolower($sql));

    DB::disableQueryLog();

    expect($queries->filter(static fn (string $sql): bool => str_contains($sql, 'monitors') || str_contains($sql, 'users')))
        ->toBeEmpty();

    $response->assertOk()
        ->assertSee('Know when your')
        ->assertSee('websites go down.')
        ->assertSee('View on GitHub')
        ->assertSee('Owner sign in')
        ->assertSee('Uptime monitoring')
        ->assertSee('TLS certificate monitoring')
        ->assertSee('Incident alerts')
        ->assertSee('Open source and self-hosted')
        ->assertSee('MIT licensed · ayjed/SitePulse')
        ->assertSee('data-status-badge="operational"', false)
        ->assertSee('data-status-badge="pending_down"', false)
        ->assertSee('data-status-badge="down"', false)
        ->assertSee('rel="noopener noreferrer"', false)
        ->assertDontSee("Let's get started")
        ->assertDontSee('Secret Owner Name')
        ->assertDontSee('real-owner@private.test')
        ->assertDontSee('Secret Internal Billing')
        ->assertDontSee('internal-billing.example.org')
        ->assertDontSee('Alex Rivera')
        ->assertDontSee('alex@example.test')
        ->assertDontSee('/register');

    $html = $response->getContent();
    expect($html)
        ->not->toContain('fonts.googleapis.com')
        ->not->toContain('fonts.gstatic.com')
        ->not->toContain('cdn.');
});

test('public landing adjusts primary auth action when an owner is signed in without leaking monitor rows', function () {
    $owner = User::factory()->owner()->create([
        'name' => 'Signed Owner',
        'email' => 'signed@example.test',
    ]);

    Monitor::factory()->create([
        'user_id' => $owner->id,
        'name' => 'Private Admin Panel',
        'url' => 'https://admin.internal.test/',
        'status' => MonitorStatus::OPERATIONAL,
    ]);

    $this->actingAs($owner)
        ->get('/')
        ->assertOk()
        ->assertSee(route('dashboard'), false)
        ->assertDontSee('Private Admin Panel')
        ->assertDontSee('signed@example.test');
});

test('owner header shell renders responsive navigation links, active state, owner identity, and lowercase sign out button', function () {
    $owner = User::factory()->owner()->create([
        'name' => 'Pat Admin',
        'email' => 'pat@example.test',
    ]);

    $dashboardHtml = $this->actingAs($owner)->get(route('dashboard'))->assertOk()->getContent();
    expect($dashboardHtml)
        ->toContain('aria-label="Primary"')
        ->toContain('aria-controls="owner-nav-links owner-nav-account"')
        ->toContain('data-label-open="Close menu"')
        ->toContain('Pat Admin (pat@example.test)')
        ->toContain('Sign out')
        ->not->toContain('Sign Out');

    expect($dashboardHtml)->toMatch('/<a[^>]+href="'.preg_quote(route('dashboard'), '/').'"[^>]+aria-current="page"[^>]*>\s*Dashboard\s*<\/a>/s');

    $monitorsHtml = $this->actingAs($owner)->get(route('monitors.index'))->assertOk()->getContent();
    expect($monitorsHtml)->toMatch('/<a[^>]+href="'.preg_quote(route('monitors.index'), '/').'"[^>]+aria-current="page"[^>]*>\s*Monitors\s*<\/a>/s');
});
