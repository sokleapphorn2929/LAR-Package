<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Account') · {{ config('app.name', 'Laravel') }}</title>
    <link rel="stylesheet" href="{{ auth_kit()->asset('auth-kit.css') }}">
    <script type="module" src="{{ auth_kit()->asset('auth-kit.js') }}"></script>
</head>
<body>
    <a class="authkit-skip" href="#authkit-main">Skip to content</a>

    <main id="authkit-main" class="authkit-shell">
        @yield('content')
    </main>
</body>
</html>
