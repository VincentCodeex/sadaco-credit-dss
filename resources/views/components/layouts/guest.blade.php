@props(['title' => 'SADACO Credit Decision Support System', 'bare' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ config('app.name') }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/sadaco-logo.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f1f5f9] text-slate-800 flex flex-col">
    @if ($bare)
        {{ $slot }}
    @else
        <header class="bg-[#064e3b] text-white shadow-sm">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <img src="{{ asset('images/sadaco-logo.jpg') }}" alt="SADACO Official Seal"
                         class="h-10 w-10 rounded-full bg-white p-0.5 object-cover">
                    <div>
                        <p class="text-sm font-medium tracking-wide text-white">SADACO Credit DSS</p>
                        <p class="text-xs text-white/70">San Agustin DAVSUR Agriculture Cooperative</p>
                    </div>
                </a>

                <nav class="flex items-center gap-2.5">
                    <x-language-switcher variant="dark" />
                    @auth
                        <a href="{{ \App\Support\PortalNavigation::homeRouteFor(auth()->user()) }}"
                           class="rounded-md bg-white px-4 py-2 text-xs font-medium text-[#064e3b] shadow-xs hover:bg-slate-100">
                            {{ __('Open Portal') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-md px-3.5 py-2 text-xs font-medium text-white/90 hover:bg-white/10">
                            {{ __('Sign In') }}
                        </a>
                        <a href="{{ route('register') }}" class="rounded-md bg-white px-4 py-2 text-xs font-medium text-[#064e3b] shadow-xs hover:bg-slate-100">
                            {{ __('Register') }}
                        </a>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="flex-1">
            {{ $slot }}
        </main>

        <footer class="border-t border-slate-200 bg-white py-5 text-center text-xs text-slate-500">
            <p class="font-medium text-slate-700">{{ config('sadaco.cooperative.name') }} &middot; {{ config('sadaco.cooperative.address') }}</p>
            <p class="mt-1">Integrated Credit Decision Support System (XGBoost + SHAP) &amp; Pre-/Post-Harvest Facilities Management</p>
        </footer>
    @endif

    <script>
        document.addEventListener('click', function (e) {
            document.querySelectorAll('[data-lang-switcher]').forEach(function (el) {
                if (!el.contains(e.target)) {
                    const menu = el.querySelector('div[id^="lang-menu-"]');
                    if (menu) menu.classList.add('hidden');
                }
            });
        });
    </script>
</body>
</html>
