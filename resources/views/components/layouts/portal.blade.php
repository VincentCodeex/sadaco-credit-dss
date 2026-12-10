@props(['title' => 'Dashboard', 'subtitle' => null])
@php
    $user = auth()->user();
    $menuItems = \App\Support\PortalNavigation::menuFor($user->role);
    $unreadCount = $user->unreadNotifications()->count();
    $recentNotifications = $user->notifications()->latest()->limit(5)->get();
@endphp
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
    @livewireStyles
</head>
<body class="bg-[#f1f5f9] text-slate-800">
    {{-- Enigma Floating Boxed Top Bar --}}
    <header class="enigma-top-bar">
        <div class="enigma-top-bar__inner">
            {{-- Mobile Menu Toggle --}}
            <button type="button"
                    onclick="document.getElementById('enigma-mobile-menu').classList.toggle('hidden')"
                    class="mr-3 rounded-md p-1.5 text-white/90 hover:bg-white/10 md:hidden"
                    aria-label="Toggle Menu">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </button>

            {{-- Brand Logo --}}
            <a href="{{ \App\Support\PortalNavigation::homeRouteFor($user) }}" class="flex items-center md:w-[215px] shrink-0">
                <img src="{{ asset('images/sadaco-logo.jpg') }}" alt="SADACO Seal"
                     class="h-8 w-8 rounded-full bg-white p-0.5 object-cover shadow-xs">
                <span class="ml-3 text-base font-medium tracking-wide text-white">SADACO</span>
            </a>

            {{-- Enigma Breadcrumb --}}
            <nav aria-label="Breadcrumb" class="hidden md:flex items-center border-l border-white/15 pl-6 text-sm text-white/75 mr-auto">
                <a href="{{ \App\Support\PortalNavigation::homeRouteFor($user) }}" class="hover:text-white">{{ $user->role->label() }}</a>
                <svg class="mx-2 h-3.5 w-3.5 text-white/50" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-medium text-white">{{ $title }}</span>
            </nav>

            <div class="ml-auto flex items-center gap-3">
                {{-- Language Switcher (English, Bisaya, Filipino, Tagalog) --}}
                <x-language-switcher variant="dark" />

                {{-- Notification Bell Dropdown --}}
                <div class="relative">
                    <button type="button"
                            onclick="document.getElementById('enigma-notif-menu').classList.toggle('hidden'); document.getElementById('enigma-account-menu').classList.add('hidden')"
                            class="relative flex h-9 w-9 items-center justify-center rounded-full text-white/85 hover:bg-white/10"
                            aria-label="Notifications">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                        </svg>
                        @if ($unreadCount > 0)
                            <span class="absolute top-1.5 right-1.5 h-2 w-2 rounded-full bg-rose-500 ring-2 ring-[#064e3b]"></span>
                        @endif
                    </button>

                    <div id="enigma-notif-menu" class="hidden absolute right-0 mt-3 w-80 rounded-md bg-white p-4 shadow-xl ring-1 ring-slate-200 z-50">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                            <span class="text-sm font-medium text-slate-800">{{ __('Notifications') }}</span>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">{{ $unreadCount }} {{ __('unread') }}</span>
                        </div>
                        <div class="mt-3 max-h-64 space-y-3 overflow-y-auto">
                            @forelse ($recentNotifications as $notif)
                                <div class="rounded-md {{ $notif->read_at ? 'bg-white' : 'bg-emerald-50/50' }} p-2 text-xs">
                                    <p class="font-medium text-slate-800">{{ $notif->data['title'] ?? 'System Update' }}</p>
                                    <p class="mt-0.5 text-slate-500">{{ $notif->data['message'] ?? '' }}</p>
                                    <p class="mt-1 text-[10px] text-slate-400">{{ $notif->created_at?->diffForHumans() }}</p>
                                </div>
                            @empty
                                <p class="py-4 text-center text-xs text-slate-400">{{ __('No notifications yet.') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Account Avatar Menu --}}
                <div class="relative">
                    <button type="button"
                            onclick="document.getElementById('enigma-account-menu').classList.toggle('hidden'); document.getElementById('enigma-notif-menu').classList.add('hidden')"
                            class="flex items-center gap-2.5 rounded-full bg-white/10 py-1 pl-1 pr-3 text-left text-white hover:bg-white/15">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-amber-400 text-xs font-bold text-[#064e3b]">
                            {{ strtoupper(substr($user->name, 0, 2)) }}
                        </span>
                        <span class="hidden sm:block text-xs font-medium max-w-28 truncate">{{ $user->name }}</span>
                    </button>

                    <div id="enigma-account-menu" class="hidden absolute right-0 mt-3 w-56 rounded-md bg-[#064e3b] p-2 text-white shadow-xl z-50">
                        <div class="border-b border-white/10 px-3 py-2.5">
                            <p class="truncate text-sm font-medium">{{ $user->name }}</p>
                            <p class="truncate text-xs text-white/65">{{ $user->role->label() }} &middot; {{ $user->email }}</p>
                        </div>
                        <div class="pt-1.5">
                            @if ($user->isMember())
                                <a href="{{ route('member.profile') }}" class="flex items-center gap-2 rounded-md px-3 py-2 text-xs hover:bg-white/10">
                                    <x-nav-icon name="user" class="h-4 w-4 text-white/80" />
                                    {{ __('Profile & Notifications') }}
                                </a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2 rounded-md px-3 py-2 text-left text-xs text-white hover:bg-white/10">
                                    <svg class="h-4 w-4 text-white/80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                                    </svg>
                                    {{ __('Sign Out') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    {{-- Mobile Slide-Down Navigation --}}
    <div id="enigma-mobile-menu" class="hidden border-b border-white/10 bg-[#064e3b] px-4 py-3 text-white md:hidden">
        <ul class="space-y-1">
            @foreach ($menuItems as $item)
                @php $active = request()->routeIs($item['pattern']); @endphp
                <li>
                    <a href="{{ route($item['route']) }}"
                       class="flex items-center gap-3 rounded-md px-3 py-2.5 text-sm {{ $active ? 'bg-white/15 font-medium text-white' : 'text-white/80 hover:bg-white/10' }}">
                        <x-nav-icon :name="$item['icon']" class="h-4 w-4 shrink-0" />
                        <span>{{ __($item['label']) }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>

    {{-- Enigma Main Frame: Light Side Nav + Content Sheet --}}
    <div class="flex min-h-screen">
        <aside class="enigma-side-nav hidden md:block">
            <ul class="space-y-1">
                @foreach ($menuItems as $item)
                    @php $active = request()->routeIs($item['pattern']); @endphp
                    <li>
                        <a href="{{ route($item['route']) }}"
                           class="enigma-side-menu {{ $active ? 'enigma-side-menu--active' : '' }}">
                            <x-nav-icon :name="$item['icon']" class="h-5 w-5 shrink-0 {{ $active ? 'text-[#064e3b]' : 'text-slate-500' }}" />
                            <span class="ml-3 truncate text-sm">{{ __($item['label']) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="my-6 h-px bg-slate-300/70"></div>

            <div class="px-2">
                <div class="rounded-md bg-white/70 p-3 text-xs text-slate-600">
                    <p class="font-medium text-slate-800 truncate">{{ $user->name }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-500">{{ $user->role->label() }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="mt-2">
                    @csrf
                    <button type="submit"
                            class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                        {{ __('Sign Out') }}
                    </button>
                </form>
            </div>
        </aside>

        <main class="enigma-content">
            <div class="mb-6 flex flex-wrap items-end justify-between gap-3 intro-y">
                <div>
                    <h1 class="text-lg font-medium text-slate-800">{{ __($title) }}</h1>
                    @if ($subtitle)
                        <p class="mt-0.5 text-xs text-slate-500">{{ __($subtitle) }}</p>
                    @endif
                </div>
                <span class="rounded-md bg-white px-3 py-1.5 text-xs font-medium text-slate-600 shadow-2xs ring-1 ring-slate-200/80">
                    {{ config('sadaco.cooperative.name') }}
                </span>
            </div>

            @if (session('status'))
                <div class="mb-5 rounded-md border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-900 intro-y">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-5 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900 intro-y">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900 intro-y">
                    <p class="font-medium">{{ __('Please review the following errors:') }}</p>
                    <ul class="mt-1 list-disc pl-5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="intro-y">
                {{ $slot }}
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('click', function (e) {
            const notif = document.getElementById('enigma-notif-menu');
            const acct = document.getElementById('enigma-account-menu');
            if (notif && !notif.parentElement.contains(e.target)) notif.classList.add('hidden');
            if (acct && !acct.parentElement.contains(e.target)) acct.classList.add('hidden');
            document.querySelectorAll('[data-lang-switcher]').forEach(function (el) {
                if (!el.contains(e.target)) {
                    const menu = el.querySelector('div[id^="lang-menu-"]');
                    if (menu) menu.classList.add('hidden');
                }
            });
        });
    </script>
    @livewireScripts
</body>
</html>
