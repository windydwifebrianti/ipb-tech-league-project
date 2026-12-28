<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Porsi — Plan better. Waste less.')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        :root {
            --porsi-primary: #23664F;
            --porsi-primary-dark: #174B3A;
            --porsi-primary-soft: #E8F2EC;
            --porsi-accent: #F3B84B;
            --porsi-bg: #F7F7F1;
            --porsi-surface: #FFFFFF;
            --porsi-ink: #202923;
            --porsi-muted: #68756D;
            --porsi-border: #E3E8E2;
            --porsi-danger: #B94C43;
            --porsi-info: #4779A8;
        }
        body {
            background-color: var(--porsi-bg);
            color: var(--porsi-ink);
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
        }
        .porsi-card {
            background: var(--porsi-surface);
            border: 1px solid var(--porsi-border);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(25, 45, 34, 0.06);
        }
        .btn-primary {
            background-color: var(--porsi-primary);
            color: #fff;
            border-radius: 11px;
            transition: background-color 0.15s;
        }
        .btn-primary:hover {
            background-color: var(--porsi-primary-dark);
        }
    </style>
</head>
<body class="min-h-screen antialiased">
    <div class="bg-[#FFF5DC] border-b border-[#F1E4BF] text-[#77551A] text-xs text-center py-2 px-4">
        Mode MVP Porsi · Harga bahan menggunakan dataset simulasi internal (bukan harga toko aktual) · Tidak ada transaksi pembelian.
    </div>

    <div class="min-h-[calc(100vh-33px)] md:grid md:grid-cols-[248px_1fr]">
        {{-- Desktop Sidebar --}}
        <aside class="hidden md:flex flex-col bg-white border-r border-[#E3E8E2] p-5 gap-7">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-2">
                <div class="w-10 h-10 rounded-xl bg-[#23664F] text-white grid place-items-center text-xl font-extrabold">P</div>
                <div>
                    <div class="text-xl font-extrabold tracking-tight leading-none">porsi</div>
                    <div class="text-[11px] text-[#68756D]">Plan better. Waste less.</div>
                </div>
            </a>

            <div>
                <div class="text-[10px] uppercase tracking-widest text-[#98A39B] font-extrabold px-3 mb-2">Menu Utama</div>
                <nav class="grid gap-1.5 text-sm font-semibold">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->routeIs('dashboard') ? 'bg-[#E8F2EC] text-[#23664F]' : 'text-[#627067] hover:bg-[#E8F2EC]/60 hover:text-[#23664F]' }}">
                        <span>🏠</span><span>Dashboard</span>
                    </a>
                    <a href="{{ route('meal-plans.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->routeIs('meal-plans.*') || request()->routeIs('meal-plan-drafts.*') || request()->routeIs('agent-runs.*') ? 'bg-[#E8F2EC] text-[#23664F]' : 'text-[#627067] hover:bg-[#E8F2EC]/60 hover:text-[#23664F]' }}">
                        <span>🥗</span><span>Meal Plan</span>
                    </a>
                    <a href="{{ route('pantry.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->routeIs('pantry.*') ? 'bg-[#E8F2EC] text-[#23664F]' : 'text-[#627067] hover:bg-[#E8F2EC]/60 hover:text-[#23664F]' }}">
                        <span>🧺</span><span>Pantry Saya</span>
                    </a>
                    <a href="{{ route('grocery-list.latest') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->routeIs('grocery-list.*') || request()->routeIs('meal-plans.grocery-list') ? 'bg-[#E8F2EC] text-[#23664F]' : 'text-[#627067] hover:bg-[#E8F2EC]/60 hover:text-[#23664F]' }}">
                        <span>🛒</span><span>Grocery List</span>
                    </a>
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->routeIs('profile.*') ? 'bg-[#E8F2EC] text-[#23664F]' : 'text-[#627067] hover:bg-[#E8F2EC]/60 hover:text-[#23664F]' }}">
                        <span>⚙️</span><span>Profil</span>
                    </a>
                </nav>
            </div>

            <div class="mt-auto bg-[#F5F7F2] border border-[#E3E8E2] rounded-2xl p-3.5 text-xs text-[#68756D]">
                <div class="font-bold text-[#202923] mb-1">Provider AI: OpenCode Go</div>
                <p class="leading-relaxed">Agen memanggil tools backend secara nyata. Persetujuan manusia wajib sebelum finalisasi.</p>
                <form action="{{ route('logout') }}" method="POST" class="mt-3">
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-[#B94C43] hover:underline">Keluar dari Demo</button>
                </form>
            </div>
        </aside>

        {{-- Main Content --}}
        <div class="min-w-0 flex flex-col">
            <header class="h-16 bg-white/90 backdrop-blur border-b border-[#E3E8E2] px-4 md:px-8 flex items-center justify-between sticky top-0 z-10">
                <div class="flex items-center gap-2 text-sm text-[#68756D]">
                    <span class="md:hidden w-7 h-7 rounded-lg bg-[#23664F] text-white grid place-items-center font-extrabold text-sm">P</span>
                    <span class="hidden md:inline">Workspace /</span>
                    <strong class="text-[#202923]">@yield('crumb', 'Dashboard')</strong>
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 text-sm font-bold text-[#202923]">
                        <span class="hidden sm:inline">{{ auth()->user()->name ?? 'Demo User' }}</span>
                        <span class="w-8 h-8 rounded-full bg-[#FCE9BD] text-[#775219] grid place-items-center text-xs font-extrabold">DU</span>
                    </a>
                </div>
            </header>

            <main class="max-w-6xl w-full mx-auto px-4 md:px-8 py-6 pb-24 md:pb-12">
                @if (session('status'))
                    <div class="mb-5 p-3.5 rounded-xl bg-[#E8F2EC] border border-[#C6E0D0] text-[#174B3A] text-sm font-medium flex items-center gap-2" role="status">
                        <span>✓</span>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-5 p-3.5 rounded-xl bg-[#FFF0EE] border border-[#F3C6C1] text-[#B94C43] text-sm font-medium flex items-center gap-2" role="alert">
                        <span>⚠️</span>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 p-3.5 rounded-xl bg-[#FFF0EE] border border-[#F3C6C1] text-[#B94C43] text-sm" role="alert">
                        <div class="font-bold mb-1">Periksa kembali input Anda:</div>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    {{-- Mobile Bottom Navigation --}}
    <nav class="md:hidden fixed bottom-0 inset-x-0 bg-white border-t border-[#E3E8E2] h-16 px-2 flex items-center justify-around z-20 text-[11px] font-semibold">
        <a href="{{ route('dashboard') }}" class="flex flex-col items-center gap-0.5 px-2 py-1 rounded-lg {{ request()->routeIs('dashboard') ? 'text-[#23664F]' : 'text-[#68756D]' }}">
            <span class="text-base">🏠</span><span>Dashboard</span>
        </a>
        <a href="{{ route('meal-plans.index') }}" class="flex flex-col items-center gap-0.5 px-2 py-1 rounded-lg {{ request()->routeIs('meal-plans.*') || request()->routeIs('meal-plan-drafts.*') ? 'text-[#23664F]' : 'text-[#68756D]' }}">
            <span class="text-base">🥗</span><span>Meal Plan</span>
        </a>
        <a href="{{ route('pantry.index') }}" class="flex flex-col items-center gap-0.5 px-2 py-1 rounded-lg {{ request()->routeIs('pantry.*') ? 'text-[#23664F]' : 'text-[#68756D]' }}">
            <span class="text-base">🧺</span><span>Pantry</span>
        </a>
        <a href="{{ route('grocery-list.latest') }}" class="flex flex-col items-center gap-0.5 px-2 py-1 rounded-lg {{ request()->routeIs('grocery-list.*') || request()->routeIs('meal-plans.grocery-list') ? 'text-[#23664F]' : 'text-[#68756D]' }}">
            <span class="text-base">🛒</span><span>Grocery</span>
        </a>
    </nav>
</body>
</html>
