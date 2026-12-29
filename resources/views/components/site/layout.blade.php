@props(['title', 'description'])
@use('Filament\Support\Facades\FilamentAsset')
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    <meta name="description" content="{{ $description }}">
    {{ $head ?? '' }}
    <link rel="icon" href="{{ asset('images/icon.svg') }}">
    <link rel="stylesheet" href="{{ asset('fonts/app/plus-jakarta-sans/index.css') }}">
    <link rel="stylesheet" href="{{ FilamentAsset::getStyleHref('site') }}">
</head>
<body>
    <header class="site-header">
        <div class="wrap">
            <a href="{{ route('rooms') }}">
                <picture>
                    <source srcset="{{ asset('images/logo-white.svg') }}" media="(prefers-color-scheme: dark)">
                    <img src="{{ asset('images/logo.svg') }}" alt="{{ config('app.name') }}" width="120" height="32">
                </picture>
            </a>
        </div>
    </header>

    <main class="wrap">
        {{ $slot }}
    </main>

    <footer class="site-footer">
        <div class="wrap">
            <span>{{ config('app.name') }}</span>
            <a href="{{ url('/admin') }}">Owner sign in</a>
        </div>
    </footer>
</body>
</html>
