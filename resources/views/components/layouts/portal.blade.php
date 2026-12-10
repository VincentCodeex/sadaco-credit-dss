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
    <title>{{ __($title) }} — {{ config('app.name') }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/sadaco-logo.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-[#f4f6f4] text-slate-800">
    {{-- Zoom-Proof Sticky Top Bar --}}
    <header class="sadaco-topbar">
        <div class="mx-auto flex min-h-16 max-w-[1600px] items-center gap-3 px-4 sm:px-6">
            {{-- Drawer Toggle (Mobile & High-Zoom Viewports < 1024px) --}}
            <button type="button"
                    onclick="toggleSadacoDrawer()"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-white/90 hover:bg-white/15 lg:hidden"
                    aria-label="Toggle Menu">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </button>

            {{-- Brand Logo --}}
            <a href="{{ \App\Support\PortalNavigation::homeRouteFor($user) }}" class="flex shrink-0 items-center gap-2.5">
                <img src="{{ asset('images/sadaco-logo.jpg') }}" alt="SADACO Seal"
                     class="h-9 w-9 rounded-full bg-white p-0.5 object-cover shadow-xs">
                <div class="leading-tight">
                    <span class="block text-sm font-bold tracking-wide text-white">SADACO</span>
                    <span class="hidden text-[10px] text-emerald-100/80 sm:block">{{ $user->role->label() }}</span>
                </div>
            </a>

            {{-- Breadcrumb (Desktop) --}}
            <nav aria-label="Breadcrumb" class="hidden min-w-0 items-center border-l border-white/15 pl-4 text-sm text-white/75 lg:flex">
                <span class="truncate font-medium text-white">{{ __($title) }}</span>
            </nav>

            {{-- Right Utilities --}}
            <div class="ml-auto flex shrink-0 items-center gap-2 sm:gap-3">
                <x-language-switcher variant="dark" />

                {{-- Notification Bell Dropdown --}}
                <div class="relative">
                    <button type="button"
                            onclick="document.getElementById('enigma-notif-menu').classList.toggle('hidden'); document.getElementById('enigma-account-menu').classList.add('hidden')"
                            class="relative flex h-9 w-9 items-center justify-center rounded-lg text-white/90 hover:bg-white/15"
                            aria-label="{{ __('Notifications') }}">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                        </svg>
                        @if ($unreadCount > 0)
                            <span class="absolute top-1.5 right-1.5 h-2 w-2 rounded-full bg-amber-400 ring-2 ring-[#064e3b]"></span>
                        @endif
                    </button>

                    <div id="enigma-notif-menu" class="hidden absolute right-0 mt-2 w-72 sm:w-80 rounded-xl bg-white p-4 shadow-xl ring-1 ring-slate-200 z-50">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                            <span class="text-sm font-semibold text-slate-800">{{ __('Notifications') }}</span>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">{{ $unreadCount }} {{ __('unread') }}</span>
                        </div>
                        <div class="mt-3 max-h-64 space-y-2.5 overflow-y-auto">
                            @forelse ($recentNotifications as $notif)
                                <div class="rounded-lg {{ $notif->read_at ? 'bg-white' : 'bg-emerald-50/60' }} p-2.5 text-xs">
                                    <p class="font-semibold text-slate-800">{{ $notif->data['title'] ?? 'System Update' }}</p>
                                    <p class="mt-0.5 text-slate-600">{{ $notif->data['message'] ?? '' }}</p>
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
                            class="flex items-center gap-2 rounded-full bg-white/10 py-1 pl-1 pr-2.5 text-left text-white hover:bg-white/20">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-amber-400 text-xs font-bold text-[#064e3b]">
                            {{ strtoupper(substr($user->name, 0, 2)) }}
                        </span>
                        <span class="hidden max-w-28 truncate text-xs font-medium sm:block">{{ $user->name }}</span>
                    </button>

                    <div id="enigma-account-menu" class="hidden absolute right-0 mt-2 w-56 rounded-xl bg-white p-2 text-slate-800 shadow-xl ring-1 ring-slate-200 z-50">
                        <div class="border-b border-slate-100 px-3 py-2.5">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $user->role->label() }}</p>
                            <p class="truncate text-[11px] text-slate-400">{{ $user->email }}</p>
                        </div>
                        <div class="pt-1.5 space-y-0.5">
                            @if ($user->isMember())
                                <a href="{{ route('member.profile') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                    <x-nav-icon name="user" class="h-4 w-4 text-slate-500" />
                                    {{ __('Profile & Notifications') }}
                                </a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-medium text-rose-700 hover:bg-rose-50">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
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

    {{-- Slide-Over Mobile & Zoom Drawer (< 1024px) --}}
    <div id="sadaco-drawer-backdrop"
         onclick="toggleSadacoDrawer(false)"
         class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-[1px] lg:hidden"></div>

    <aside id="sadaco-mobile-drawer"
           class="hidden fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col bg-white shadow-2xl lg:hidden">
        <div class="flex items-center justify-between border-b border-slate-100 bg-[#064e3b] px-4 py-3.5 text-white">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('images/sadaco-logo.jpg') }}" alt="SADACO Seal" class="h-8 w-8 rounded-full bg-white p-0.5 object-cover">
                <span class="text-sm font-bold tracking-wide">SADACO</span>
            </div>
            <button type="button" onclick="toggleSadacoDrawer(false)" class="rounded-lg p-1.5 text-white/80 hover:bg-white/15" aria-label="Close Menu">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto p-3">
            <ul class="space-y-1">
                @foreach ($menuItems as $item)
                    @php $active = request()->routeIs($item['pattern']); @endphp
                    <li>
                        <a href="{{ route($item['route']) }}"
                           class="sadaco-nav-item {{ $active ? 'sadaco-nav-item--active' : '' }}">
                            <x-nav-icon :name="$item['icon']" class="h-5 w-5 shrink-0 {{ $active ? 'text-[#064e3b]' : 'text-slate-400' }}" />
                            <span class="truncate">{{ __($item['label']) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="border-t border-slate-100 p-3">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="enigma-btn-outline w-full py-2 text-xs">
                    {{ __('Sign Out') }}
                </button>
            </form>
        </div>
    </aside>

    {{-- Desktop Flex Layout: Fluid Sidebar + Adaptive Centered Content --}}
    <div class="mx-auto flex min-h-[calc(100vh-4rem)] max-w-[1600px]">
        <aside class="sadaco-sidebar hidden lg:flex lg:flex-col lg:justify-between p-4">
            <nav aria-label="Portal Navigation">
                <ul class="space-y-1">
                    @foreach ($menuItems as $item)
                        @php $active = request()->routeIs($item['pattern']); @endphp
                        <li>
                            <a href="{{ route($item['route']) }}"
                               class="sadaco-nav-item {{ $active ? 'sadaco-nav-item--active' : '' }}">
                                <x-nav-icon :name="$item['icon']" class="h-5 w-5 shrink-0 {{ $active ? 'text-[#064e3b]' : 'text-slate-400' }}" />
                                <span class="truncate">{{ __($item['label']) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="mt-6 border-t border-slate-100 pt-4">
                <div class="rounded-lg bg-slate-50 p-3 text-xs">
                    <p class="truncate font-semibold text-slate-800">{{ $user->name }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-500">{{ $user->role->label() }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="mt-2">
                    @csrf
                    <button type="submit" class="enigma-btn-outline w-full py-2 text-xs">
                        {{ __('Sign Out') }}
                    </button>
                </form>
            </div>
        </aside>

        <main class="enigma-content">
            <div class="mx-auto w-full max-w-[1280px]">
                <div class="mb-6 intro-y">
                    <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ __($title) }}</h1>
                    @if ($subtitle)
                        <p class="mt-1 text-sm text-slate-600">{{ __($subtitle) }}</p>
                    @endif
                </div>

                @if (session('status'))
                    <div class="mb-5 flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-950 intro-y">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-5 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900 intro-y">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-900 intro-y">
                        <p class="font-semibold">{{ __('Please review the following errors:') }}</p>
                        <ul class="mt-1.5 list-disc space-y-0.5 pl-5 text-xs">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="intro-y">
                    {{ $slot }}
                </div>
            </div>
        </main>
    </div>

    <script>
        function toggleSadacoDrawer(forceState) {
            const drawer = document.getElementById('sadaco-mobile-drawer');
            const backdrop = document.getElementById('sadaco-drawer-backdrop');
            if (!drawer || !backdrop) return;
            const shouldOpen = typeof forceState === 'boolean' ? forceState : drawer.classList.contains('hidden');
            drawer.classList.toggle('hidden', !shouldOpen);
            backdrop.classList.toggle('hidden', !shouldOpen);
        }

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

        // Clean delegated file-input filename preview (zero inline HTML quoting issues)
        document.addEventListener('change', function (e) {
            const input = e.target;
            if (!(input instanceof HTMLInputElement) || input.type !== 'file') return;
            const targetId = input.getAttribute('data-file-target');
            if (!targetId) return;
            const labelEl = document.getElementById(targetId);
            if (!labelEl) return;
            const emptyText = input.getAttribute('data-empty-label') || 'No file selected yet';
            if (!input.files || input.files.length === 0) {
                labelEl.textContent = emptyText;
                labelEl.classList.remove('text-emerald-800', 'font-medium');
                labelEl.classList.add('text-slate-500');
            } else {
                const names = [];
                for (let i = 0; i < input.files.length; i++) {
                    names.push(input.files[i].name);
                }
                labelEl.textContent = names.join(', ');
                labelEl.classList.remove('text-slate-500');
                labelEl.classList.add('text-emerald-800', 'font-medium');
            }
        });
    </script>
    @livewireScripts
</body>
</html>
