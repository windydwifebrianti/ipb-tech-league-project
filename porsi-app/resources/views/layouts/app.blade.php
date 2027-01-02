@php
    $isDashboard = request()->routeIs('dashboard');
    $isGrocery = request()->routeIs('grocery-list.*') || request()->routeIs('meal-plans.grocery-list');
    $isMealPlan = (request()->routeIs('meal-plans.*') && ! $isGrocery)
        || request()->routeIs('meal-plan-drafts.*')
        || request()->routeIs('agent-runs.*');
    $isPantry = request()->routeIs('pantry.*');
    $isProfile = request()->routeIs('profile.*');

    $userName = auth()->user()->name ?? 'Pengguna Demo';
    $userInitials = collect(explode(' ', trim($userName)))
        ->filter()
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->take(2)
        ->implode('') ?: 'PD';

    $navItems = [
        ['label' => 'Dashboard', 'short' => 'Beranda', 'route' => route('dashboard'), 'icon' => 'layout-dashboard', 'active' => $isDashboard],
        ['label' => 'Meal Plan', 'short' => 'Meal Plan', 'route' => route('meal-plans.index'), 'icon' => 'calendar-days', 'active' => $isMealPlan],
        ['label' => 'Pantry Saya', 'short' => 'Pantry', 'route' => route('pantry.index'), 'icon' => 'package', 'active' => $isPantry],
        ['label' => 'Grocery List', 'short' => 'Belanja', 'route' => route('grocery-list.latest'), 'icon' => 'shopping-basket', 'active' => $isGrocery],
    ];
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Porsi | Plan better. Waste less.')</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/porsi.css') }}">
    <script defer src="{{ asset('js/porsi.js') }}"></script>
</head>
<body class="min-h-dvh antialiased bg-[#F7F7F2] text-[#26352E]">
    <a href="#main-content" class="skip-link">Langsung ke konten utama</a>

    <div class="min-h-dvh lg:grid lg:grid-cols-[256px_minmax(0,1fr)]">
        {{-- Desktop Sidebar (>= 1024px) --}}
        <aside class="hidden lg:flex lg:flex-col lg:sticky lg:top-0 lg:h-dvh bg-white border-r border-[#E8ECE8] px-5 py-6">
            <a href="{{ route('dashboard') }}" class="inline-flex flex-col gap-1 px-2 py-1 rounded-lg">
                <img
                    src="{{ asset('images/porsi-logo-wordmark.png') }}"
                    alt="Porsi"
                    width="112"
                    height="33"
                    class="h-8 w-auto object-contain object-left"
                >
                <span class="text-xs text-[#68766E]">Plan better. Waste less.</span>
            </a>

            <nav aria-label="Navigasi utama" class="mt-8 flex-1 flex flex-col gap-6">
                <div>
                    <div class="px-3 mb-2 text-xs font-semibold text-[#68766E]">Perencanaan</div>
                    <ul class="space-y-1">
                        @foreach ($navItems as $item)
                            <li>
                                <a
                                    href="{{ $item['route'] }}"
                                    class="porsi-nav-link"
                                    @if ($item['active']) aria-current="page" @endif
                                >
                                    <x-icon :name="$item['icon']" class="w-[18px] h-[18px]" />
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="pt-5 border-t border-[#E8ECE8]">
                    <div class="px-3 mb-2 text-xs font-semibold text-[#68766E]">Pengaturan</div>
                    <ul class="space-y-1">
                        <li>
                            <a
                                href="{{ route('profile.edit') }}"
                                class="porsi-nav-link"
                                @if ($isProfile) aria-current="page" @endif
                            >
                                <x-icon name="user" class="w-[18px] h-[18px]" />
                                <span>Profil &amp; Batasan</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <div class="pt-5 border-t border-[#E8ECE8] space-y-3">
                <div class="flex items-center gap-3 px-2">
                    <span class="w-9 h-9 rounded-full bg-[#E7F0EA] text-[#206B52] font-display font-bold text-xs grid place-items-center shrink-0" aria-hidden="true">
                        {{ $userInitials }}
                    </span>
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-[#26352E] truncate">{{ $userName }}</div>
                        <div class="text-xs text-[#68766E]">Mode Demo Simulasi</div>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full min-h-[44px] px-3 rounded-lg flex items-center gap-2.5 text-sm font-medium text-[#B42318] hover:bg-[#FEF3F2] transition-colors">
                        <x-icon name="log-out" class="w-4 h-4" />
                        <span>Keluar dari Demo</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Tablet Navigation Drawer (768px - 1023px) --}}
        <div id="porsi-nav-backdrop" hidden class="fixed inset-0 z-40 bg-[#26352E]/40 lg:hidden" aria-hidden="true"></div>
        <aside
            id="porsi-nav-drawer"
            hidden
            role="dialog"
            aria-modal="true"
            aria-label="Menu navigasi Porsi"
            class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] bg-white border-r border-[#E8ECE8] p-5 flex flex-col lg:hidden shadow-xl"
        >
            <div class="flex items-center justify-between gap-2 pb-4 border-b border-[#E8ECE8]">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center">
                    <img
                        src="{{ asset('images/porsi-logo-wordmark.png') }}"
                        alt="Porsi"
                        width="104"
                        height="31"
                        class="h-7 w-auto object-contain"
                    >
                </a>
                <button
                    type="button"
                    data-drawer-close
                    aria-label="Tutup menu navigasi"
                    class="min-w-[44px] min-h-[44px] rounded-lg grid place-items-center text-[#26352E] hover:bg-[#F7F7F2]"
                >
                    <x-icon name="x" class="w-5 h-5" />
                </button>
            </div>

            <nav aria-label="Menu tablet" class="mt-5 flex-1 space-y-1">
                @foreach ($navItems as $item)
                    <a
                        href="{{ $item['route'] }}"
                        class="porsi-nav-link"
                        @if ($item['active']) aria-current="page" @endif
                    >
                        <x-icon :name="$item['icon']" class="w-[18px] h-[18px]" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
                <a
                    href="{{ route('profile.edit') }}"
                    class="porsi-nav-link"
                    @if ($isProfile) aria-current="page" @endif
                >
                    <x-icon name="user" class="w-[18px] h-[18px]" />
                    <span>Profil &amp; Batasan</span>
                </a>
            </nav>

            <div class="pt-4 border-t border-[#E8ECE8]">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full min-h-[44px] px-3 rounded-lg flex items-center gap-2.5 text-sm font-medium text-[#B42318] hover:bg-[#FEF3F2]">
                        <x-icon name="log-out" class="w-4 h-4" />
                        <span>Keluar dari Demo</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Shell Column --}}
        <div class="min-w-0 flex flex-col">
            {{-- Top Header: Mobile & Tablet Navigation Bar + Desktop Contextual Strip --}}
            <header class="sticky top-0 z-20 bg-[#F7F7F2]/95 border-b border-[#E8ECE8]">
                <div class="max-w-5xl w-full mx-auto h-14 md:h-16 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        {{-- Tablet Drawer Trigger (labeled "Menu" for discoverability per antislop-layoutmobile) --}}
                        <button
                            type="button"
                            data-drawer-open
                            aria-expanded="false"
                            aria-controls="porsi-nav-drawer"
                            class="hidden md:inline-flex lg:hidden items-center gap-2 min-h-[44px] px-3 rounded-lg border border-[#7E8E85] bg-white text-sm font-semibold text-[#26352E] hover:bg-[#E7F0EA] hover:border-[#206B52] hover:text-[#206B52]"
                        >
                            <x-icon name="menu" class="w-4 h-4" />
                            <span>Menu</span>
                        </button>

                        {{-- Mobile Brand Mark --}}
                        <a href="{{ route('dashboard') }}" class="md:hidden inline-flex items-center gap-2 min-h-[44px] pr-1" aria-label="Beranda Porsi">
                            <img
                                src="{{ asset('images/porsi-logo-mark.png') }}"
                                alt=""
                                width="28"
                                height="30"
                                class="h-7 w-auto object-contain"
                            >
                        </a>

                        <div class="min-w-0 flex items-center gap-2 text-sm">
                            <span class="hidden lg:inline text-[#55655C]">Porsi</span>
                            <x-icon name="chevron-right" class="hidden lg:inline w-4 h-4 text-[#55655C]" />
                            <span class="font-display font-bold text-[#26352E] truncate">@yield('crumb', 'Dashboard')</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                        @if (! request()->routeIs('meal-plans.create'))
                            <a href="{{ route('meal-plans.create') }}" class="hidden sm:inline-flex items-center gap-1.5 min-h-[44px] px-3.5 rounded-lg bg-[#E7F0EA] text-[#206B52] text-xs font-semibold hover:bg-[#d7e7dd] transition-colors">
                                <x-icon name="chef-hat" class="w-4 h-4" />
                                <span>Buat Meal Plan</span>
                            </a>
                        @endif

                        <a
                            href="{{ route('profile.edit') }}"
                            aria-label="Profil dan pengaturan {{ $userName }}"
                            class="inline-flex items-center gap-2 min-w-[44px] min-h-[44px] px-1.5 rounded-lg hover:bg-white transition-colors"
                        >
                            <span class="w-8 h-8 rounded-full bg-[#E7F0EA] text-[#206B52] font-display font-bold text-xs grid place-items-center shrink-0" aria-hidden="true">
                                {{ $userInitials }}
                            </span>
                            <span class="hidden md:inline text-sm font-semibold text-[#26352E] max-w-[140px] truncate">{{ $userName }}</span>
                        </a>
                    </div>
                </div>
            </header>

            {{-- Main Content --}}
            <main id="main-content" tabindex="-1" class="max-w-5xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-6 md:pt-8 porsi-main-pad flex-1">
                @if (session('status'))
                    <div class="mb-6 px-4 py-3.5 rounded-xl bg-[#E7F0EA] border border-[#206B52]/25 text-[#206B52] text-sm font-medium flex items-start gap-2.5" role="status" aria-live="polite">
                        <x-icon name="check-circle-2" class="w-5 h-5 mt-0.5" />
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-6 px-4 py-3.5 rounded-xl bg-[#FEF3F2] border border-[#F5C2BE] text-[#B42318] text-sm font-medium flex items-start gap-2.5" role="alert">
                        <x-icon name="alert-circle" class="w-5 h-5 mt-0.5" />
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-6 px-4 py-3.5 rounded-xl bg-[#FEF3F2] border border-[#F5C2BE] text-[#B42318] text-sm" role="alert">
                        <div class="font-semibold flex items-center gap-2 mb-1.5">
                            <x-icon name="alert-circle" class="w-4 h-4" />
                            <span>Periksa kembali isian berikut:</span>
                        </div>
                        <ul class="list-disc list-inside space-y-1 text-sm">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="hidden md:flex max-w-5xl w-full mx-auto px-6 lg:px-8 pb-8 pt-4 border-t border-[#E8ECE8] text-xs text-[#55655C] items-center justify-between gap-4">
                <span>Porsi: Plan better. Waste less.</span>
                <span>Harga bahan bersifat simulasi internal dan tidak terhubung ke transaksi pembayaran.</span>
            </footer>
        </div>
    </div>

    {{-- Mobile Bottom Navigation (< 768px): All 5 core destinations with >=44px targets and safe area --}}
    <nav aria-label="Navigasi bawah" class="md:hidden fixed bottom-0 inset-x-0 z-30 bg-white border-t border-[#E8ECE8] porsi-bottom-nav">
        <div class="grid grid-cols-5 h-16 px-1">
            @foreach ($navItems as $item)
                <a
                    href="{{ $item['route'] }}"
                    @if ($item['active']) aria-current="page" @endif
                    class="relative flex flex-col items-center justify-center gap-1 min-h-[44px] px-1 text-[11px] {{ $item['active'] ? 'text-[#206B52] font-bold' : 'text-[#55655C] font-medium' }}"
                >
                    @if ($item['active'])
                        <span class="absolute top-0 inset-x-3 h-[3px] rounded-b bg-[#206B52]" aria-hidden="true"></span>
                    @endif
                    <x-icon :name="$item['icon']" class="w-5 h-5" />
                    <span class="truncate max-w-full">{{ $item['short'] }}</span>
                </a>
            @endforeach
            <a
                href="{{ route('profile.edit') }}"
                @if ($isProfile) aria-current="page" @endif
                class="relative flex flex-col items-center justify-center gap-1 min-h-[44px] px-1 text-[11px] {{ $isProfile ? 'text-[#206B52] font-bold' : 'text-[#55655C] font-medium' }}"
            >
                @if ($isProfile)
                    <span class="absolute top-0 inset-x-3 h-[3px] rounded-b bg-[#206B52]" aria-hidden="true"></span>
                @endif
                <x-icon name="user" class="w-5 h-5" />
                <span class="truncate max-w-full">Profil</span>
            </a>
        </div>
    </nav>

    {{-- Reusable Accessible Confirmation Dialog --}}
    <dialog id="porsi-confirm-dialog" class="porsi-dialog" aria-labelledby="porsi-confirm-title">
        <div class="p-6">
            <h2 id="porsi-confirm-title" data-confirm-title class="font-display font-bold text-lg text-[#26352E]">Konfirmasi</h2>
            <p data-confirm-body class="text-sm text-[#68766E] mt-2 leading-relaxed"></p>
            <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                <button type="button" data-dialog-close class="porsi-btn-secondary">Batal</button>
                <button type="button" data-confirm-submit class="porsi-btn-danger">Ya, lanjutkan</button>
            </div>
        </div>
    </dialog>
</body>
</html>
