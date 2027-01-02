@extends('layouts.app')

@section('title', 'Meal Plan | Porsi')
@section('crumb', 'Meal Plan')

@section('content')
    <header class="mb-6 md:mb-8 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="font-display font-extrabold text-2xl sm:text-3xl tracking-tight text-[#26352E]">
                Meal Plan &amp; Draf
            </h1>
            <p class="text-sm text-[#55655C] mt-1">
                Kelola rencana makan yang sudah disetujui atau tinjau draf hasil susunan AI.
            </p>
        </div>
        <a href="{{ route('meal-plans.create') }}" class="porsi-btn-primary shrink-0">
            <x-icon name="chef-hat" class="w-4 h-4" />
            <span>Buat Meal Plan Baru</span>
        </a>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-[1.25fr_1fr] gap-6 items-start">
        {{-- Approved Final Meal Plans --}}
        <section aria-labelledby="final-plans-heading" class="porsi-surface p-5 sm:p-6">
            <div class="flex items-center justify-between gap-2 pb-4 border-b border-[#E8ECE8]">
                <h2 id="final-plans-heading" class="font-display font-bold text-base text-[#26352E]">
                    Rencana Final Tersimpan
                </h2>
                <span class="text-xs font-semibold text-[#68766E] tabular-nums">{{ $mealPlans->count() }} rencana</span>
            </div>

            @if ($mealPlans->isEmpty())
                <div class="py-10 text-center">
                    <div class="w-11 h-11 rounded-full bg-[#E7F0EA] text-[#206B52] grid place-items-center mx-auto mb-3">
                        <x-icon name="calendar-days" class="w-5 h-5" />
                    </div>
                    <p class="font-display font-bold text-sm text-[#26352E]">Belum ada rencana makan final</p>
                    <p class="text-sm text-[#68766E] mt-1 max-w-sm mx-auto">
                        Buat draf menu dengan AI lalu setujui agar tersimpan di sini bersama daftar belanjanya.
                    </p>
                    <div class="mt-4">
                        <a href="{{ route('meal-plans.create') }}" class="porsi-btn-primary">
                            <span>Mulai Buat Meal Plan</span>
                        </a>
                    </div>
                </div>
            @else
                <ul class="divide-y divide-[#E8ECE8]">
                    @foreach ($mealPlans as $plan)
                        <li class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="min-w-0">
                                <div class="font-display font-bold text-sm sm:text-base text-[#26352E] truncate">
                                    {{ $plan->title }}
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-[#68766E]">
                                    <span>{{ $plan->period_days }} hari · {{ $plan->servings }} porsi</span>
                                    <span>Disetujui {{ $plan->approved_at->format('d M Y, H:i') }}</span>
                                    <span class="font-semibold text-[#26352E] tabular-nums">
                                        Rp{{ number_format($plan->estimated_total, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <a href="{{ route('meal-plans.show', $plan) }}" class="porsi-btn-primary text-xs px-3.5">
                                    <span>Lihat Menu</span>
                                </a>
                                <a href="{{ route('meal-plans.grocery-list', $plan) }}" class="porsi-btn-secondary text-xs px-3.5">
                                    <span>Belanja</span>
                                </a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Draft History --}}
        <section aria-labelledby="draft-history-heading" class="porsi-surface p-5 sm:p-6">
            <div class="flex items-center justify-between gap-2 pb-4 border-b border-[#E8ECE8]">
                <h2 id="draft-history-heading" class="font-display font-bold text-base text-[#26352E]">
                    Riwayat Draf AI
                </h2>
                <span class="text-xs font-semibold text-[#68766E] tabular-nums">{{ $drafts->count() }} terbaru</span>
            </div>

            @if ($drafts->isEmpty())
                <div class="py-10 text-center">
                    <p class="font-display font-bold text-sm text-[#26352E]">Belum ada riwayat draf</p>
                    <p class="text-sm text-[#68766E] mt-1">
                        Draf menu yang disusun agen AI akan muncul di sini untuk kamu tinjau atau revisi.
                    </p>
                </div>
            @else
                <ul class="divide-y divide-[#E8ECE8]">
                    @foreach ($drafts as $draft)
                        @php
                            $draftDays = $draft->request_json['period_days'] ?? 5;
                            $statusMap = [
                                'awaiting_approval' => ['label' => 'Menunggu persetujuan', 'class' => 'bg-[#FFF8EB] text-[#8A5300] border-[#EED5A4]', 'icon' => 'clock'],
                                'committed' => ['label' => 'Disetujui', 'class' => 'bg-[#E7F0EA] text-[#206B52] border-transparent', 'icon' => 'check-circle-2'],
                                'rejected' => ['label' => 'Ditolak', 'class' => 'bg-[#FEF3F2] text-[#B42318] border-[#F5C2BE]', 'icon' => 'x'],
                                'superseded' => ['label' => 'Diganti revisi', 'class' => 'bg-[#F7F7F2] text-[#55655C] border-[#E8ECE8]', 'icon' => 'refresh-cw'],
                            ];
                            $st = $statusMap[$draft->status] ?? ['label' => ucfirst($draft->status), 'class' => 'bg-[#F7F7F2] text-[#55655C] border-[#E8ECE8]', 'icon' => 'info'];
                        @endphp
                        <li class="py-4 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-display font-bold text-sm text-[#26352E]">
                                        Draf {{ $draftDays }} Hari (v{{ $draft->version }})
                                    </span>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[11px] font-semibold {{ $st['class'] }}">
                                        <x-icon :name="$st['icon']" class="w-3 h-3" />
                                        <span>{{ $st['label'] }}</span>
                                    </span>
                                </div>
                                <div class="mt-1 text-xs text-[#68766E] tabular-nums">
                                    Estimasi Rp{{ number_format($draft->estimated_total, 0, ',', '.') }} · {{ $draft->created_at->format('d M Y, H:i') }}
                                </div>
                            </div>
                            <a
                                href="{{ route('meal-plan-drafts.show', $draft) }}"
                                class="{{ $draft->status === 'awaiting_approval' ? 'porsi-btn-soft' : 'porsi-btn-secondary' }} text-xs px-3.5 shrink-0"
                            >
                                <span>{{ $draft->status === 'awaiting_approval' ? 'Tinjau' : 'Detail' }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
