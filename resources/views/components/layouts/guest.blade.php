@props(['title' => 'SADACO Credit Decision Support System', 'bare' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __($title) }} — {{ config('app.name') }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/sadaco-logo.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f4f6f4] text-slate-800 flex flex-col">
    @if ($bare)
        {{ $slot }}
    @else
        <header class="sadaco-topbar">
            <div class="mx-auto flex min-h-16 max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-2.5 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <img src="{{ asset('images/sadaco-logo.jpg') }}" alt="SADACO Official Seal"
                         class="h-10 w-10 shrink-0 rounded-full bg-white p-0.5 object-cover shadow-xs">
                    <div class="leading-tight">
                        <p class="text-sm font-bold tracking-wide text-white">SADACO Credit DSS</p>
                        <p class="text-[11px] text-emerald-100/80">San Agustin DAVSUR Agriculture Cooperative</p>
                    </div>
                </a>

                <nav class="flex flex-wrap items-center gap-2">
                    <x-language-switcher variant="dark" />
                    @auth
                        <a href="{{ \App\Support\PortalNavigation::homeRouteFor(auth()->user()) }}"
                           class="rounded-lg bg-amber-400 px-4 py-2 text-xs font-semibold text-emerald-950 shadow-xs transition hover:bg-amber-300">
                            {{ __('Open Portal') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-lg px-3.5 py-2 text-xs font-medium text-white/95 transition hover:bg-white/15">
                            {{ __('Sign In') }}
                        </a>
                        <a href="{{ route('register') }}" class="rounded-lg bg-amber-400 px-4 py-2 text-xs font-semibold text-emerald-950 shadow-xs transition hover:bg-amber-300">
                            {{ __('Register') }}
                        </a>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="flex-1">
            {{ $slot }}
        </main>

        <footer class="border-t border-slate-200 bg-white py-6 text-slate-600">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 text-center text-xs sm:flex-row sm:px-6 sm:text-left lg:px-8">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/sadaco-logo.jpg') }}" alt="SADACO Seal" class="h-8 w-8 rounded-full border border-slate-200 object-cover">
                    <div>
                        <p class="font-semibold text-slate-800">{{ config('sadaco.cooperative.name') }}</p>
                        <p class="text-[11px] text-slate-500">Purok 5, San Agustin, Digos City 8002, Davao del Sur</p>
                    </div>
                </div>
                <p class="text-[11px] text-slate-400">CDA Reg. No. 9520-11018448 &middot; &copy;{{ now()->format('Y') }} SADACO</p>
            </div>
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
