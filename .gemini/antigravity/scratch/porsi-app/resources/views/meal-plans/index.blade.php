@extends('layouts.app')

@section('title', 'Daftar Meal Plan — Porsi')
@section('crumb', 'Meal Plan')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <div class="text-[11px] uppercase tracking-widest text-[#23664F] font-extrabold">Perencanaan</div>
            <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight mt-1">Meal Plan & Draf</h1>
        </div>
        <a href="{{ route('meal-plans.create') }}" class="btn-primary px-4 py-2.5 text-sm font-bold">✳ Buat Meal Plan Baru</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="porsi-card p-5">
            <h2 class="font-extrabold text-base mb-4">Meal Plan Final ({{ $mealPlans->count() }})</h2>
            @forelse ($mealPlans as $plan)
                <div class="border border-[#E3E8E2] rounded-xl p-4 mb-3 flex items-center justify-between gap-3">
                    <div>
                        <div class="font-bold text-sm">{{ $plan->title }}</div>
                        <div class="text-xs text-[#68756D]">Disetujui {{ $plan->approved_at->format('d M Y H:i') }} · Rp{{ number_format($plan->estimated_total, 0, ',', '.') }}</div>
                    </div>
                    <a href="{{ route('meal-plans.show', $plan) }}" class="btn-primary px-3.5 py-2 text-xs font-bold">Buka</a>
                </div>
            @empty
                <p class="text-sm text-[#68756D] py-6 text-center">Belum ada meal plan final yang disetujui.</p>
            @endforelse
        </div>

        <div class="porsi-card p-5">
            <h2 class="font-extrabold text-base mb-4">Riwayat Draf Terbaru ({{ $drafts->count() }})</h2>
            @forelse ($drafts as $draft)
                <div class="border border-[#E3E8E2] rounded-xl p-4 mb-3 flex items-center justify-between gap-3">
                    <div>
                        <div class="font-bold text-sm">Draf v{{ $draft->version }} <span class="text-xs font-normal text-[#68756D]">({{ $draft->status }})</span></div>
                        <div class="text-xs text-[#68756D]">Estimasi Rp{{ number_format($draft->estimated_total, 0, ',', '.') }} · {{ $draft->created_at->format('d M Y H:i') }}</div>
                    </div>
                    <a href="{{ route('meal-plan-drafts.show', $draft) }}" class="px-3.5 py-2 rounded-xl border border-[#E3E8E2] text-xs font-bold">Detail</a>
                </div>
            @empty
                <p class="text-sm text-[#68756D] py-6 text-center">Belum ada draf yang dibuat.</p>
            @endforelse
        </div>
    </div>
@endsection
