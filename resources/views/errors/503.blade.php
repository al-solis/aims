<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    @if (config('app.theme')) data-theme="{{ config('app.theme') }}" @endif>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="60">

    <title>Under Maintenance | {{ config('app.name', 'Guardforce Utilization, Asset & Resource Deployment System') }}
    </title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

    <!-- Styles / Scripts -->
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <link rel="stylesheet" href="{{ asset('assets/css/form-theme.css') }}">
</head>

{{-- Wallpaper with an overlay tinted by the theme's ink color --}}

<body class="min-h-screen flex flex-col items-center justify-center p-6"
    style="background-image: linear-gradient(color-mix(in srgb, var(--ft-ink) 82%, transparent), color-mix(in srgb, var(--ft-ink) 90%, transparent)), url('{{ asset('images/wallpaper.jpg') }}'); background-size: cover; background-position: center; background-attachment: fixed;">

    <main class="ft-card w-full max-w-md text-center"
        style="border: 1px solid color-mix(in srgb, var(--ft-accent) 60%, transparent);">

        <div class="ft-card-head flex items-center justify-center" style="padding: 2rem;">
            <x-application-logo class="w-auto max-w-[150px] max-h-32" />
        </div>

        <div class="ft-body" style="padding: 2rem 2rem 2.25rem;">
            <h1 class="text-3xl font-semibold leading-tight"
                style="color: var(--ft-ink); font-family: 'Cormorant Garamond', Georgia, serif;">
                {{ config('app.name', 'Guardforce Utilization, Asset & Resource Deployment System') }}
            </h1>

            <div class="ft-divider mt-6 pt-6">
                <p class="text-lg font-semibold" style="color: var(--ft-ink);">
                    System Under Maintenance
                </p>
                <p class="mt-2 text-sm" style="color: var(--ft-muted);">
                    We're making some improvements. Please check back shortly.
                </p>
            </div>
        </div>
    </main>

    <footer class="mt-6 text-xs" style="color: var(--ft-on-ink-muted);">
        &copy; {{ date('Y') }} {{ config('app.name', 'Asset and Workforce Management System') }}
        v{{ config('version.current.number') }}
    </footer>
</body>

</html>
