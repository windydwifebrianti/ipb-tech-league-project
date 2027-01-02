@extends('layouts.app')

@section('title', 'Dashboard | Porsi')
@section('crumb', 'Dashboard')

@section('content')
    @php
        $expiringSoonCount = $pantryItems->filter(function ($item) {
            return $item->expires_at && $item->expires_at->isBefore(now()->addDays(4)->endOfDay());
        })->count();

        $budgetDiff = $activeMealPlan ? ($preference->budget_amount - $activeMealPlan->estimated_total) : null;
    @endphp

    {{-- Page Heading --}}
    <header class="mb-6 md:mb-8 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h1 class="font-display font-extrabold text-2xl sm:text-3xl tracking-tight text-[#26352E]">
                Halo, {{ $user->name }}
            </h1>
            <p class="text-sm text-[#55655C] mt-1">
                Kelola rencana makan {{ $preference->period_days }} hari, maksimalkan stok pantry, dan jaga pengeluaran tetap sesuai anggaran.
            </p>
        </div>
        <div class="text-xs text-[#55655C] shrink-0">
            Target: <strong class="font-semibold text-[#26352E] tabular-nums">Rp{{ number_format($preference->budget_amount, 0, ',', '.') }}</strong> / {{ $preference->period_days }} hari
        </div>
    </header>

    {{-- Primary Focal Point: AI Meal Planning Agent --}}
    <section aria-labelledby="ai-planner-heading" class="rounded-xl bg-[#206B52] text-white p-6 md:p-8 mb-6 md:mb-8">
        <div class="grid grid-cols-1 lg:grid-cols-[1.35fr_0.85fr] gap-6 lg:gap-8 items-center">
            <div>
                <div class="inline-flex items-center gap-2 text-xs font-semibold text-[#E7F0EA] mb-2">
                    <x-icon name="chef-hat" class="w-4 h-4" />
                    <span>AI Meal Planning Agent</span>
                </div>
                <h2 id="ai-planner-heading" class="font-display font-bold text-xl sm:text-2xl text-white tracking-tight leading-snug">
                    Susun menu {{ $preference->period_days }} hari sesuai anggaran dan isi dapurmu.
                </h2>
                <p class="text-sm text-[#E7F0EA] mt-2 leading-relaxed max-w-xl">
                    Porsi membaca batas anggaran, pantangan alergi, dan {{ $pantryItems->count() }} bahan di pantry untuk menyiapkan draf menu plus daftar belanja bersih yang bisa kamu revisi sebelum disimpan.
                </p>
                <div class="mt-5 flex flex-wrap items-center gap-3">
                    <a
                        href="{{ route('meal-plans.create') }}"
                        class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2.5 rounded-lg bg-white text-[#206B52] font-semibold text-sm hover:bg-[#E7F0EA] active:bg-[#d7e7dd] transition-colors"
                    >
                        <x-icon name="utensils" class="w-4 h-4" />
                        <span>Buat Meal Plan dengan AI</span>
                    </a>
                    @if ($latestDraft)
                        <a
                            href="{{ route('meal-plan-drafts.show', $latestDraft) }}"
                            class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2.5 rounded-lg border border-white/50 text-white font-semibold text-sm hover:bg-[#1A5742] transition-colors"
                        >
                            <span>Lanjutkan Review Draf v{{ $latestDraft->version }}</span>
                        </a>
                    @endif
                </div>
            </div>

            <dl class="border-t lg:border-t-0 lg:border-l border-white/20 pt-5 lg:pt-0 lg:pl-7 grid grid-cols-2 lg:grid-cols-1 gap-x-5 gap-y-4 text-sm">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-0.5 lg:gap-2">
                    <dt class="text-xs lg:text-sm text-[#E7F0EA]">Batas anggaran</dt>
                    <dd class="font-display font-bold text-white tabular-nums">Rp{{ number_format($preference->budget_amount, 0, ',', '.') }}</dd>
                </div>
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-0.5 lg:gap-2">
                    <dt class="text-xs lg:text-sm text-[#E7F0EA]">Durasi &amp; porsi</dt>
                    <dd class="font-semibold text-white">{{ $preference->period_days }} hari, {{ $preference->servings }} porsi</dd>
                </div>
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-0.5 lg:gap-2">
                    <dt class="text-xs lg:text-sm text-[#E7F0EA]">Maks. waktu masak</dt>
                    <dd class="font-semibold text-white">{{ $preference->max_cooking_minutes }} menit</dd>
                </div>
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-0.5 lg:gap-2">
                    <dt class="text-xs lg:text-sm text-[#E7F0EA]">Alergi aktif</dt>
                    <dd class="font-semibold text-white lg:text-right break-words">
                        {{ ! empty($preference->allergens_json) ? implode(', ', $preference->allergens_json) : 'Tidak ada' }}
                    </dd>
                </div>
            </dl>
        </div>
    </section>

    {{-- Unified Editorial Summary Strip (replaces 3 uniform shadow KPI cards) --}}
    <section aria-label="Ringkasan anggaran dan pantry" class="porsi-surface mb-6 md:mb-8">
        <div class="grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-[#E8ECE8]">
            <div class="p-5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-[#68766E]">Anggaran {{ $preference->period_days }} hari</span>
                    <x-icon name="wallet" class="w-4 h-4 text-[#206B52]" />
                </div>
                <div class="mt-2 font-display font-bold text-2xl text-[#26352E] tabular-nums">
                    Rp{{ number_format($preference->budget_amount, 0, ',', '.') }}
                </div>
                <div class="mt-1.5 flex items-center justify-between gap-2 text-xs text-[#68766E]">
                    <span>{{ $preference->servings }} porsi, maks {{ $preference->max_cooking_minutes }} mnt</span>
                    <a href="{{ route('profile.edit') }}" class="font-semibold text-[#206B52] hover:underline">Ubah</a>
                </div>
            </div>

            <div class="p-5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-[#68766E]">Estimasi rencana aktif</span>
                    <x-icon name="calendar-days" class="w-4 h-4 text-[#206B52]" />
                </div>
                @if ($activeMealPlan)
                    <div class="mt-2 font-display font-bold text-2xl text-[#26352E] tabular-nums">
                        Rp{{ number_format($activeMealPlan->estimated_total, 0, ',', '.') }}
                    </div>
                    <div class="mt-1.5 text-xs">
                        @if ($budgetDiff >= 0)
                            <span class="font-semibold text-[#206B52] tabular-nums">Sisa Rp{{ number_format($budgetDiff, 0, ',', '.') }} dari anggaran</span>
                        @else
                            <span class="font-semibold text-[#B42318] tabular-nums">Melebihi Rp{{ number_format(abs($budgetDiff), 0, ',', '.') }}</span>
                        @endif
                    </div>
                @else
                    <div class="mt-2 font-display font-bold text-xl text-[#68766E]">Belum tersedia</div>
                    <div class="mt-1.5 text-xs text-[#68766E]">Setujui draf meal plan untuk menyimpan rencana final.</div>
                @endif
            </div>

            <div class="p-5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-[#68766E]">Stok Pantry</span>
                    <x-icon name="package" class="w-4 h-4 text-[#206B52]" />
                </div>
                <div class="mt-2 font-display font-bold text-2xl text-[#26352E] tabular-nums">
                    {{ $pantryItems->count() }} bahan
                </div>
                <div class="mt-1.5 flex items-center justify-between gap-2 text-xs">
                    @if ($expiringSoonCount > 0)
                        <span class="inline-flex items-center gap-1 font-semibold text-[#8A5300]">
                            <x-icon name="alert-triangle" class="w-3.5 h-3.5" />
                            <span>{{ $expiringSoonCount }} segera kedaluwarsa</span>
                        </span>
                    @else
                        <span class="text-[#68766E]">Otomatis mengurangi daftar belanja</span>
                    @endif
                    <a href="{{ route('pantry.index') }}" class="font-semibold text-[#206B52] hover:underline">Kelola</a>
                </div>
            </div>
        </div>
    </section>

    {{-- Asymmetric Lower Workspace: Active Plan / Draft (wider) + Pantry Preview (compact) --}}
    <div class="grid grid-cols-1 lg:grid-cols-[1.25fr_1fr] gap-6 items-start">
        {{-- Active Meal Plan or Pending Draft --}}
        <section aria-labelledby="plan-status-heading" class="porsi-surface p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-[#E8ECE8]">
                <h2 id="plan-status-heading" class="font-display font-bold text-base text-[#26352E]">Rencana Makan Terbaru</h2>
                @if ($latestDraft)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-[#FFF8EB] text-[#8A5300] border border-[#EED5A4]">
                        <x-icon name="clock" class="w-3.5 h-3.5" />
                        <span>Menunggu persetujuan (v{{ $latestDraft->version }})</span>
                    </span>
                @elseif ($activeMealPlan)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-[#E7F0EA] text-[#206B52]">
                        <x-icon name="check-circle-2" class="w-3.5 h-3.5" />
                        <span>Aktif &amp; tersimpan</span>
                    </span>
                @endif
            </div>

            @if ($latestDraft)
                @php
                    $draftPct = $latestDraft->budget_amount > 0
                        ? min(100, round(($latestDraft->estimated_total / $latestDraft->budget_amount) * 100))
                        : 0;
                @endphp
                <div class="pt-5">
                    <div class="font-display font-bold text-lg text-[#26352E]">Draf Meal Plan v{{ $latestDraft->version }}</div>
                    <p class="text-sm text-[#68766E] mt-1">
                        Estimasi belanja <strong class="text-[#26352E] tabular-nums">Rp{{ number_format($latestDraft->estimated_total, 0, ',', '.') }}</strong> dari batas anggaran Rp{{ number_format($latestDraft->budget_amount, 0, ',', '.') }}.
                    </p>

                    <div class="mt-4">
                        <div class="flex items-center justify-between text-xs text-[#68766E] mb-1.5">
                            <span>Pemakaian anggaran</span>
                            <span class="font-semibold text-[#26352E] tabular-nums">{{ $draftPct }}%</span>
                        </div>
                        <div class="h-2 rounded-full bg-[#E8ECE8] overflow-hidden" role="progressbar" aria-valuenow="{{ $draftPct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Persentase pemakaian anggaran draf">
                            <div class="h-full bg-[#206B52] rounded-full" style="width: {{ $draftPct }}%"></div>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap gap-2.5">
                        <a href="{{ route('meal-plan-drafts.show', $latestDraft) }}" class="porsi-btn-primary">
                            <span>Periksa &amp; Setujui Draf</span>
                        </a>
                        <a href="{{ route('meal-plans.index') }}" class="porsi-btn-secondary">
                            <span>Semua Riwayat</span>
                        </a>
                    </div>
                </div>
            @elseif ($activeMealPlan)
                @php
                    $planPct = $activeMealPlan->budget_amount > 0
                        ? min(100, round(($activeMealPlan->estimated_total / $activeMealPlan->budget_amount) * 100))
                        : 0;
                @endphp
                <div class="pt-5">
                    <div class="font-display font-bold text-lg text-[#26352E]">{{ $activeMealPlan->title }}</div>
                    <p class="text-sm text-[#68766E] mt-1">
                        Disetujui {{ $activeMealPlan->approved_at->format('d M Y, H:i') }} · {{ $activeMealPlan->period_days }} hari · {{ $activeMealPlan->servings }} porsi
                    </p>

                    <div class="mt-4">
                        <div class="flex items-center justify-between text-xs text-[#68766E] mb-1.5">
                            <span>Estimasi belanja bersih</span>
                            <span class="font-semibold text-[#26352E] tabular-nums">
                                Rp{{ number_format($activeMealPlan->estimated_total, 0, ',', '.') }} / Rp{{ number_format($activeMealPlan->budget_amount, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="h-2 rounded-full bg-[#E8ECE8] overflow-hidden" role="progressbar" aria-valuenow="{{ $planPct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Persentase anggaran terpakai">
                            <div class="h-full bg-[#206B52] rounded-full" style="width: {{ $planPct }}%"></div>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap gap-2.5">
                        <a href="{{ route('meal-plans.show', $activeMealPlan) }}" class="porsi-btn-primary">
                            <x-icon name="calendar-days" class="w-4 h-4" />
                            <span>Lihat Menu {{ $activeMealPlan->period_days }} Hari</span>
                        </a>
                        <a href="{{ route('meal-plans.grocery-list', $activeMealPlan) }}" class="porsi-btn-secondary">
                            <x-icon name="shopping-basket" class="w-4 h-4" />
                            <span>Buka Grocery List</span>
                        </a>
                    </div>
                </div>
            @else
                <div class="py-8 text-center">
                    <div class="w-11 h-11 rounded-full bg-[#E7F0EA] text-[#206B52] grid place-items-center mx-auto mb-3">
                        <x-icon name="calendar-days" class="w-5 h-5" />
                    </div>
                    <p class="font-display font-bold text-sm text-[#26352E]">Belum ada rencana makan aktif</p>
                    <p class="text-sm text-[#68766E] mt-1 max-w-sm mx-auto">
                        Mulai buat draf menu 5 hari agar Porsi dapat menyiapkan jadwal masak dan daftar belanja hemat.
                    </p>
                    <div class="mt-4">
                        <a href="{{ route('meal-plans.create') }}" class="porsi-btn-primary">
                            <span>Buat Meal Plan Pertama</span>
                        </a>
                    </div>
                </div>
            @endif
        </section>

        {{-- Compact Pantry Preview List --}}
        <section aria-labelledby="pantry-preview-heading" class="porsi-surface p-5 sm:p-6">
            <div class="flex items-center justify-between gap-2 pb-4 border-b border-[#E8ECE8]">
                <h2 id="pantry-preview-heading" class="font-display font-bold text-base text-[#26352E]">Bahan di Pantry</h2>
                <a href="{{ route('pantry.index') }}" class="inline-flex items-center min-h-[44px] px-2 -mr-2 text-xs font-semibold text-[#206B52] hover:underline">
                    Kelola Pantry
                </a>
            </div>

            @if ($pantryItems->isEmpty())
                <div class="py-8 text-center">
                    <p class="font-display font-bold text-sm text-[#26352E]">Pantry masih kosong</p>
                    <p class="text-sm text-[#68766E] mt-1">Catat bahan yang sudah ada di kos agar tidak dibeli dua kali.</p>
                    <div class="mt-4">
                        <a href="{{ route('pantry.index') }}" class="porsi-btn-soft">
                            <x-icon name="plus" class="w-4 h-4" />
                            <span>Tambah Bahan</span>
                        </a>
                    </div>
                </div>
            @else
                <ul class="divide-y divide-[#E8ECE8]">
                    @foreach ($pantryItems->take(5) as $item)
                        @php
                            $isExpired = $item->expires_at && $item->expires_at->isPast();
                            $isExpiringSoon = $item->expires_at && ! $isExpired && $item->expires_at->isBefore(now()->addDays(4)->endOfDay());
                        @endphp
                        <li class="py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-[#26352E] truncate">{{ $item->ingredient->name }}</div>
                                <div class="text-xs text-[#68766E] tabular-nums">
                                    {{ rtrim(rtrim(number_format($item->quantity, 2, ',', '.'), '0'), ',') }} {{ $item->unit }}
                                </div>
                            </div>
                            <div class="shrink-0 text-right">
                                @if ($isExpired)
                                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-[#B42318]">
                                        <x-icon name="alert-circle" class="w-3.5 h-3.5" />
                                        <span>Kedaluwarsa</span>
                                    </span>
                                @elseif ($isExpiringSoon)
                                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-[#8A5300] tabular-nums">
                                        <x-icon name="alert-triangle" class="w-3.5 h-3.5" />
                                        <span>{{ $item->expires_at->format('d/m/Y') }}</span>
                                    </span>
                                @elseif ($item->expires_at)
                                    <span class="text-xs text-[#68766E] tabular-nums">Exp {{ $item->expires_at->format('d/m/Y') }}</span>
                                @else
                                    <span class="text-xs text-[#68766E]">Tersedia</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>

                @if ($pantryItems->count() > 5)
                    <div class="pt-3 border-t border-[#E8ECE8] text-xs text-[#68766E]">
                        Menampilkan 5 dari {{ $pantryItems->count() }} bahan.
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
