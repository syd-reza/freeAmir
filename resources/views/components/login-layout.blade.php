<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->isLocale('fa') ? 'rtl' : 'ltr' }}" data-theme="light" data-force-light="true">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-w-0 bg-base-200 text-base-content">
    <x-toasts />

    <main class="mx-auto flex min-h-screen min-w-0 flex-col bg-base-200 p-0">
        {{ $slot }}
    </main>
</body>

</html>
