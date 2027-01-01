<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">
        <title>@yield('code') - {{ config('app.name') }}</title>

        @fonts
        @vite('resources/css/app.css')
    </head>
    <body class="grid min-h-svh place-content-center gap-2 bg-page p-4 text-center font-sans text-ink antialiased">
        <p class="text-muted">@yield('code')</p>
        <h1 class="text-2xl font-bold">@yield('message')</h1>
        <p class="mt-4"><a href="/" class="button">{{ __('Back to the panel') }}</a></p>
    </body>
</html>
