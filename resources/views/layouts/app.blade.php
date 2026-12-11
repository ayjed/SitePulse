<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">

        <title>@yield('title', config('app.name', 'SitePulse'))</title>

        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="min-h-screen bg-[var(--sp-bg-canvas)] text-[var(--sp-text-primary)] antialiased">
        @if (request()->routeIs('dashboard', 'monitors.*'))
            <div data-owner-session
                @if (session('owner_session_started')) data-session-started @endif
                data-status-url="{{ route('owner-session.status', absolute: false) }}"
                data-extend-url="{{ route('owner-session.extend', absolute: false) }}"
                data-page-token="{{ csrf_token() }}">
                @include('partials.owner-session-warning')
                <div id="owner-session-content">
                    <a href="#main-content" class="skip-link font-medium">Skip to main content</a>
                    @yield('body')
                </div>
                @include('partials.owner-session-fallback')
            </div>
        @else
            @if (request()->routeIs('login') && session('owner_session_ended'))
                <span hidden data-owner-session-ended="{{ route('owner-session.status', absolute: false) }}"></span>
            @endif
            <a href="#main-content" class="skip-link font-medium">Skip to main content</a>
            @yield('body')
        @endif
    </body>
</html>
