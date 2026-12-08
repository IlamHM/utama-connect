<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Poppins" rel="stylesheet">

    <!-- Scripts -->
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])

    <!-- Style -->
    <link rel="stylesheet" href="{{ asset('/assets/css/style.css')}}">
    <link rel="stylesheet" href="{{ asset('/assets/css/icon.css')}}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Material Icons -->
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">

    <!-- Custom modern styling -->
    <style>
        body {
        background-color: #F3F4F6;
        font-family: 'Inter', sans-serif;
        }
        .sidebar {
        background-color: #FFFFFF;
        border-right: 1px solid #E5E7EB;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        flex-shrink: 0;
        justify-content: space-between;
        }
        .sidebar .nav-link {
        color: #6B7280;
        border-radius: 0.5rem;
        padding: 0.75rem 1rem;
        transition: all 0.2s ease;
        }
        .sidebar .nav-link.active, .sidebar .nav-link:hover {
        background-color: #E0E7FF;
        color: #4F46E5;
        font-weight: 600;
        }
        .sidebar .user-initials {
        width: 40px;
        height: 40px;
        background-color: #4F46E5;
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        }
        main {
        background-color: #F3F4F6;
        overflow-y: auto;
        height: 100vh;
        min-width: 0;
        padding: 2rem;
        }
        .card-modern {
        background-color: #FFFFFF;
        border-radius: 0.75rem;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
    </style>
</head>
<body>
    @auth
        <div class="mb-2" id="app">
            <div class="d-flex">
                @include('layouts.sidebar')

                <main class="flex-grow-1">
                    @yield('content')
                </main>
            </div>
        </div>
    @else
        @include('layouts.navbar')
        <main class="py-4">
            <div class="d-flex">
                @yield('content')
            </div>
        </main>
    @endauth
</body>
</html>
