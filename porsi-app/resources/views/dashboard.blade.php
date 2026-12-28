@extends('layouts.app')

@section('title', 'Dashboard — Porsi')
@section('crumb', 'Dashboard')

@section('content')
    <div class="mb-6">
        <div class="text-[11px] uppercase tracking-widest text-[#23664F] font-extrabold">Rencanakan lebih cerdas</div>
        <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight mt-1">Halo, {{ $user->name }} 👋</h1>
        <p class="text-sm text-[#68756D] mt-1">Atur menu {{ $preference->period_days }} hari, manfaatkan bahan pantry, dan jaga pengeluaran makan tetap terkendali.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="porsi-card p-5">
            <div class="flex items-center justify-between text-xs font-semibold text-[#68756D]">
                <span>Anggaran {{ $preference->period_days }} hari</span>
                <span class="w-8 h-8 rounded-lg bg-[#E8F2EC] grid place-items-center text-base">💰</span>
            </div>
            <div class="text-2xl font-extrabold mt-2">Rp{{ number_format($preference->budget_amount, 0, ',', '.') }}</div>
            <div class="text-xs text-[#68756D] mt-1">{{ $preference->servings }} porsi · maks {{ $preference->max_cooking_minutes }} menit</div>
        </div>

        <div class="porsi-card p-5">
            <div class="flex items-center justify-between text-xs font-semibold text-[#68756D]">
                <span>Estimasi rencana aktif</span>
                <span class="w-8 h-8 rounded-lg bg-[#E8F2EC] grid place-items-center text-base">🧾</span>
            </div>
            @if ($activeMealPlan)
                <div class="text-2xl font-extrabold mt-2">Rp{{ number_format($activeMealPlan->estimated_total, 0, ',', '.') }}</div>
                <div class="text-xs text-[#68756D] mt-1">Status data: <span class="font-bold uppercase">{{ $activeMealPlan->price_data_status }}</span></div>
            @else
                <div class="text-2xl font-extrabold mt-2 text-[#68756D]">Belum ada</div>
                <div class="text-xs text-[#68756D] mt-1">Setujui draf untuk menyimpan final</div>
            @endif
        </div>

        <div class="porsi-card p-5">
            <div class="flex items-center justify-between text-xs font-semibold text-[#68756D]">
                <span>Stok pantry</span>
                <span class="w-8 h-8 rounded-lg bg-[#E8F2EC] grid place-items-center text-base">🥬</span>
            </div>
            <div class="text-2xl font-extrabold mt-2">{{ $pantryItems->count() }} bahan</div>
            <div class="text-xs text-[#68756D] mt-1">Dipakai untuk mengurangi belanja</div>
        </div>
    </div>

    <div class="rounded-2xl p-6 md:p-7 text-white flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6" style="background: linear-gradient(120deg, #1B5741, #2B7B5D);">
        <div>
            <div class="text-[11px] uppercase tracking-widest text-[#CCE6D6] font-extrabold">AI Meal Planning Agent</div>
            <h2 class="text-xl md:text-2xl font-extrabold mt-1">Menu hemat, belanja lebih terarah.</h2>
            <p class="text-sm text-[#DCECE2] mt-1 mb-4">Biarkan agen Porsi menyusun draf menu dari anggaran, pantangan, dan stok pantry kamu.</p>
            <a href="{{ route('meal-plans.create') }}" class="inline-flex items-center gap-2 bg-white text-[#23664F] font-bold text-sm px-4 py-2.5 rounded-xl hover:bg-[#F7F7F1] transition">
                <span>✳</span><span>Buat Meal Plan dengan AI</span>
            </a>
        </div>
        <div class="text-5xl md:text-6xl select-none">🥗</div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="porsi-card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-extrabold text-base">Status Rencana Terbaru</h3>
                @if ($latestDraft)
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#FFF5DF] text-[#8B641A]">Menunggu Persetujuan (v{{ $latestDraft->version }})</span>
                @elseif ($activeMealPlan)
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#E8F2EC] text-[#23664F]">Disetujui & Tersimpan</span>
                @endif
            </div>

            @if ($latestDraft)
                <div class="border border-[#E3E8E2] rounded-xl p-4 mb-3">
                    <div class="font-bold text-sm">Draf Meal Plan v{{ $latestDraft->version }}</div>
                    <div class="text-xs text-[#68756D] mt-1">Estimasi: Rp{{ number_format($latestDraft->estimated_total, 0, ',', '.') }} dari anggaran Rp{{ number_format($latestDraft->budget_amount, 0, ',', '.') }}</div>
                    <div class="mt-3 flex gap-2">
                        <a href="{{ route('meal-plan-drafts.show', $latestDraft) }}" class="btn-primary text-xs font-bold px-3.5 py-2">Periksa & Setujui Draf</a>
                    </div>
                </div>
            @elseif ($activeMealPlan)
                <div class="border border-[#E3E8E2] rounded-xl p-4">
                    <div class="font-bold text-sm">{{ $activeMealPlan->title }}</div>
                    <div class="text-xs text-[#68756D] mt-1">Disetujui {{ $activeMealPlan->approved_at->format('d M Y H:i') }} · Estimasi Rp{{ number_format($activeMealPlan->estimated_total, 0, ',', '.') }}</div>
                    <div class="mt-3 flex gap-2">
                        <a href="{{ route('meal-plans.show', $activeMealPlan) }}" class="btn-primary text-xs font-bold px-3.5 py-2">Lihat Menu Final</a>
                        <a href="{{ route('meal-plans.grocery-list', $activeMealPlan) }}" class="px-3.5 py-2 rounded-xl border border-[#E3E8E2] text-xs font-bold text-[#202923]">Grocery List</a>
                    </div>
                </div>
            @else
                <div class="text-center py-6 text-sm text-[#68756D]">
                    Belum ada draf atau meal plan aktif. Klik <strong>Buat Meal Plan dengan AI</strong> untuk memulai.
                </div>
            @endif
        </div>

        <div class="porsi-card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-extrabold text-base">Bahan di Pantry</h3>
                <a href="{{ route('pantry.index') }}" class="text-xs font-bold text-[#23664F] hover:underline">Kelola Pantry →</a>
            </div>
            @forelse ($pantryItems->take(5) as $item)
                <div class="flex items-center justify-between py-2.5 border-b border-[#EFF1ED] last:border-0 text-sm">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-[#F6F1E7] grid place-items-center text-lg">{{ $item->ingredient->emoji ?? '🧺' }}</span>
                        <div>
                            <div class="font-bold">{{ $item->ingredient->name }}</div>
                            <div class="text-xs text-[#68756D]">{{ rtrim(rtrim(number_format($item->quantity, 2, ',', '.'), '0'), ',') }} {{ $item->unit }}</div>
                        </div>
                    </div>
                    @if ($item->expires_at)
                        <span class="text-[11px] text-[#68756D]">Exp: {{ $item->expires_at->format('d/m/Y') }}</span>
                    @endif
                </div>
            @empty
                <div class="text-center py-6 text-sm text-[#68756D]">
                    Pantry masih kosong. <a href="{{ route('pantry.index') }}" class="text-[#23664F] font-bold underline">Tambah bahan pertama</a>.
                </div>
            @endforelse
        </div>
    </div>
@endsection
