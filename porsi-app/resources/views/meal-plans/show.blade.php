@extends('layouts.app')

@section('title', $plan->title . ' | Porsi')
@section('crumb', 'Meal Plan Final')

@section('content')
    @php
        $remaining = $plan->budget_amount - $plan->estimated_total;
        $pct = $plan->budget_amount > 0 ? min(100, round(($plan->estimated_total / $plan->budget_amount) * 100)) : 0;
        $groceryCount = $plan->groceryItems->count();
    @endphp

    <div class="mb-4">
        <a href="{{ route('meal-plans.index') }}" class="inline-flex items-center gap-1.5 min-h-[44px] text-sm font-medium text-[#55655C] hover:text-[#206B52]">
            <x-icon name="arrow-left" class="w-4 h-4" />
            <span>Kembali ke Daftar Meal Plan</span>
        </a>
    </div>

    <header class="mb-6 md:mb-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-[#E7F0EA] text-[#206B52] mb-2">
                <x-icon name="check-circle-2" class="w-3.5 h-3.5" />
                <span>Disetujui &amp; Tersimpan</span>
            </div>
            <h1 class="font-display font-extrabold text-2xl sm:text-3xl tracking-tight text-[#26352E]">
                {{ $plan->title }}
            </h1>
            <p class="text-sm text-[#55655C] mt-1">
                Disetujui {{ $plan->approved_at->format('d M Y, H:i') }} · {{ $plan->period_days }} hari · {{ $plan->servings }} porsi per makan
            </p>
        </div>

        <a href="{{ route('meal-plans.grocery-list', $plan) }}" class="porsi-btn-primary shrink-0">
            <x-icon name="shopping-basket" class="w-4 h-4" />
            <span>Buka Grocery List ({{ $groceryCount }} item)</span>
        </a>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-[1fr_300px] gap-6 items-start">
        {{-- 5-Day Editorial Meal Schedule --}}
        <section aria-labelledby="schedule-heading" class="porsi-surface divide-y divide-[#E8ECE8]">
            <div class="px-5 sm:px-6 py-4 flex items-center justify-between gap-2">
                <h2 id="schedule-heading" class="font-display font-bold text-base text-[#26352E]">
                    Jadwal Menu {{ $plan->items->count() }} Hari
                </h2>
                <span class="text-xs text-[#68766E]">Klik langkah masak untuk melihat detail</span>
            </div>

            @foreach ($plan->items as $item)
                @php
                    $spiceLabel = match ($item->recipe->spice_level) {
                        'none' => 'Tidak pedas',
                        'mild' => 'Pedas ringan',
                        'spicy' => 'Pedas',
                        default => ucfirst((string) $item->recipe->spice_level),
                    };
                    $recipeIngredients = $item->recipe->ingredients ?? collect();
                @endphp
                <article class="p-5 sm:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="inline-block text-xs font-bold text-[#206B52] mb-1">
                                Hari {{ $item->day_number }}
                            </span>
                            <h3 class="font-display font-bold text-base sm:text-lg text-[#26352E]">
                                {{ $item->recipe->name }}
                            </h3>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-[#68766E] shrink-0 sm:pt-1">
                            <span class="inline-flex items-center gap-1">
                                <x-icon name="clock" class="w-3.5 h-3.5 text-[#206B52]" />
                                <span>{{ $item->recipe->cooking_minutes }} menit</span>
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <x-icon name="users" class="w-3.5 h-3.5 text-[#206B52]" />
                                <span>{{ $item->servings }} porsi</span>
                            </span>
                            <span>{{ $spiceLabel }}</span>
                        </div>
                    </div>

                    @if ($item->recipe->description)
                        <p class="text-sm text-[#68766E] mt-2 leading-relaxed">
                            {{ $item->recipe->description }}
                        </p>
                    @endif

                    @if ($recipeIngredients->isNotEmpty())
                        <div class="mt-3.5">
                            <div class="text-xs font-semibold text-[#26352E] mb-1.5">Bahan utama</div>
                            <ul class="flex flex-wrap gap-1.5">
                                @foreach ($recipeIngredients as $ri)
                                    <li class="px-2.5 py-1 rounded-md bg-[#F7F7F2] border border-[#E8ECE8] text-xs text-[#26352E] tabular-nums">
                                        {{ $ri->ingredient->name ?? 'Bahan' }}
                                        <span class="text-[#55655C]">
                                            {{ rtrim(rtrim(number_format($ri->quantity * $item->servings, 2, ',', '.'), '0'), ',') }} {{ $ri->unit }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <details class="mt-4 group">
                        <summary class="inline-flex items-center gap-1.5 min-h-[44px] text-xs font-semibold text-[#206B52] hover:underline">
                            <x-icon name="chevron-down" class="w-4 h-4 transition-transform porsi-chevron" />
                            <span>Lihat cara memasak</span>
                        </summary>
                        <div class="mt-2 pl-4 border-l-2 border-[#E7F0EA] text-sm text-[#26352E] whitespace-pre-line leading-relaxed">
                            {{ $item->recipe->instructions }}
                        </div>
                    </details>
                </article>
            @endforeach
        </section>

        {{-- Cost Summary Aside --}}
        <aside aria-labelledby="cost-summary-heading" class="porsi-surface p-5 sm:p-6 lg:sticky lg:top-24 space-y-5">
            <div>
                <h2 id="cost-summary-heading" class="font-display font-bold text-base text-[#26352E]">
                    Ringkasan Biaya
                </h2>
                <div class="mt-3 font-display font-extrabold text-2xl sm:text-3xl text-[#26352E] tabular-nums">
                    Rp{{ number_format($plan->estimated_total, 0, ',', '.') }}
                </div>
                <p class="text-xs text-[#68766E] mt-1">
                    Estimasi belanja bersih setelah dikurangi stok pantry.
                </p>
            </div>

            <dl class="space-y-2.5 pt-4 border-t border-[#E8ECE8] text-sm">
                <div class="flex items-center justify-between gap-2">
                    <dt class="text-[#68766E]">Batas anggaran</dt>
                    <dd class="font-semibold text-[#26352E] tabular-nums">Rp{{ number_format($plan->budget_amount, 0, ',', '.') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="text-[#68766E]">Sisa anggaran</dt>
                    <dd class="font-semibold tabular-nums {{ $remaining >= 0 ? 'text-[#206B52]' : 'text-[#B42318]' }}">
                        Rp{{ number_format($remaining, 0, ',', '.') }}
                    </dd>
                </div>
                <div class="pt-1">
                    <div class="h-2 rounded-full bg-[#E8ECE8] overflow-hidden" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Persentase anggaran terpakai">
                        <div class="h-full rounded-full {{ $remaining >= 0 ? 'bg-[#206B52]' : 'bg-[#B42318]' }}" style="width: {{ $pct }}%"></div>
                    </div>
                </div>
            </dl>

            <div class="space-y-2.5 pt-2">
                <a href="{{ route('meal-plans.grocery-list', $plan) }}" class="porsi-btn-primary w-full">
                    <x-icon name="shopping-basket" class="w-4 h-4" />
                    <span>Buka Grocery List</span>
                </a>
                <a href="{{ route('meal-plans.create') }}" class="porsi-btn-secondary w-full">
                    <span>Susun Rencana Baru</span>
                </a>
            </div>

            <p class="text-xs text-[#68766E] pt-3 border-t border-[#E8ECE8] leading-relaxed">
                Estimasi dihitung dari dataset harga simulasi internal ({{ $plan->price_data_status }}).
            </p>
        </aside>
    </div>
@endsection
