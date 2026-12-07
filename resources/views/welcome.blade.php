<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 text-gray-900 antialiased">
    <div class="min-h-screen flex flex-col items-center justify-center px-6">
        <div class="max-w-2xl text-center">
            <div class="text-6xl mb-4">📦</div>
            <h1 class="text-4xl font-bold mb-3">{{ config('app.name') }}</h1>
            <p class="text-lg text-gray-600 mb-8">
                Full-stack warehouse management: products, categories, suppliers,
                stock in/out movements, low-stock alerts, and role-based access.
                Built with Laravel {{ \Illuminate\Foundation\Application::VERSION }} and Livewire.
            </p>
            <div class="flex gap-4 justify-center">
                @auth
                    <a href="{{ route('dashboard') }}" class="px-6 py-3 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="px-6 py-3 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">Log in</a>
                @endauth
            </div>
            <div class="mt-8 rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm text-gray-700">
                <span class="font-semibold">Live demo login</span> &mdash; email
                <code class="font-mono">admin@example.com</code> &middot; password
                <code class="font-mono">WarehouseDemo2026</code>
            </div>
        </div>
    </div>
</body>
</html>
