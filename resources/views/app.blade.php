<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />

        <title inertia>{{ config('app.name', 'SIM Madrasah MA Al-Islamiyah Danawarih') }}</title>

        <link rel="icon" href="/images/logo-madrasah.png" type="image/png" />

        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="bg-slate-50 font-sans text-slate-900 antialiased">
        @inertia
    </body>
</html>
