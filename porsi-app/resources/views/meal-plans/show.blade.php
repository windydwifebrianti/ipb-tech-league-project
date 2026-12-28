@extends('layouts.app')

@section('title', $plan->title . ' — Porsi')
@section('crumb', 'Meal Plan Final')

@section('content')
    <div class="mb-6">
        <div class="text-[11px] uppercase tracking-widest text-[#23664F] font-extrabold">Rencana tersimpan</div>
        <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight mt-1">{{ $plan->title }}</h1>
        <p class="text-sm text-[#68756D] mt-1">Disetujui pada {{ $plan->approved_at->format('d M Y H:i') }} · {{ $plan->period_days }} hari · {{ $plan->servings }} porsi.</p>
    </div>

    <div class="p-4 rounded-xl bg-[#E8F2EC] border border-[#C6E0D0] text-[#174B3A] text-sm mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>✓ <strong>Status: Disetujui dan tersimpan.</strong> Rencana ini telah dikunci melalui persetujuan pengguna.</div>
        <a href="{{ route('meal-plans.grocery-list', $plan) }}" class="btn-primary px-4 py-2 text-xs font-bold whitespace-nowrap">Lihat Grocery List →</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-[1fr_320px] gap-6 items-start">
        <div class="space-y-4">
            @foreach ($plan->items as $item)
                <div class="porsi-card p-5">
                    <div class="text-xs font-extrabold text-[#23664F] uppercase mb-2">Hari {{ $item->day_number }}</div>
                    <div class="flex items-start gap-3">
                        <span class="w-12 h-12 rounded-xl bg-[#F6F1E7] grid place-items-center text-2xl shrink-0">{{ $item->recipe->emoji ?? '🍽️' }}</span>
                        <div class="flex-1">
                            <h2 class="font-extrabold text-base">{{ $item->recipe->name }}</h2>
                            <div class="text-xs text-[#68756D] mt-0.5">{{ $item->recipe->cooking_minutes }} menit · {{ $item->servings }} porsi</div>
                            <div class="mt-3 text-xs text-[#202923] whitespace-pre-line bg-[#F6F8F4] p-3 rounded-xl">{{ $item->recipe->instructions }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <aside class="porsi-card p-5 space-y-3">
            <h3 class="font-extrabold text-base">Ringkasan Biaya Final</h3>
            <div class="text-2xl font-extrabold">Rp{{ number_format($plan->estimated_total, 0, ',', '.') }}</div>
            <div class="text-xs text-[#68756D]">Dari anggaran Rp{{ number_format($plan->budget_amount, 0, ',', '.') }} · Status harga: <strong class="uppercase">{{ $plan->price_data_status }}</strong></div>
            <a href="{{ route('meal-plans.grocery-list', $plan) }}" class="btn-primary block text-center py-2.5 text-sm font-bold mt-3">Buka Grocery List</a>
        </aside>
    </div>
@endsection
