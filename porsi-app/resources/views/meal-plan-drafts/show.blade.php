@extends('layouts.app')

@section('title', 'Tinjau Draf Meal Plan | Porsi')
@section('crumb', 'Review Draf v' . $draft->version)

@section('content')
    @php
        $remaining = $draft->budget_amount - $draft->estimated_total;
        $pct = $draft->budget_amount > 0 ? min(100, round(($draft->estimated_total / $draft->budget_amount) * 100)) : 0;
        $groceryBreakdown = $draft->grocery_breakdown_json ?? [];
        $pantryUsed = $draft->summary_json['pantry_used'] ?? [];
    @endphp

    <div class="mb-4">
        <a href="{{ route('meal-plans.index') }}" class="inline-flex items-center gap-1.5 min-h-[44px] text-sm font-medium text-[#55655C] hover:text-[#206B52]">
            <x-icon name="arrow-left" class="w-4 h-4" />
            <span>Kembali ke Daftar Meal Plan</span>
        </a>
    </div>

    <header class="mb-6">
        <div class="flex flex-wrap items-center gap-2 mb-2">
            <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-[#E7F0EA] text-[#206B52]">
                Draf Versi {{ $draft->version }}
            </span>
            @if ($draft->status === 'awaiting_approval')
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold bg-[#FFF8EB] text-[#8A5300] border border-[#EED5A4]">
                    <x-icon name="clock" class="w-3.5 h-3.5" />
                    <span>Menunggu persetujuan</span>
                </span>
            @elseif ($draft->status === 'committed')
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold bg-[#E7F0EA] text-[#206B52]">
                    <x-icon name="check-circle-2" class="w-3.5 h-3.5" />
                    <span>Sudah disetujui</span>
                </span>
            @else
                <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-[#FEF3F2] text-[#B42318] border border-[#F5C2BE]">
                    Status: {{ ucfirst($draft->status) }}
                </span>
            @endif
        </div>
        <h1 class="font-display font-extrabold text-2xl sm:text-3xl tracking-tight text-[#26352E]">
            Periksa Draf Meal Plan
        </h1>
        <p class="text-sm text-[#55655C] mt-1">
            Tinjau pilihan menu harian, stok pantry yang terpakai, dan estimasi belanja sebelum menyetujui rencana final.
        </p>
    </header>

    {{-- Status Callout --}}
    @if ($draft->status === 'awaiting_approval')
        <div class="mb-6 px-4 py-3.5 rounded-xl bg-white border border-[#E8ECE8] flex items-start gap-3 text-sm">
            <x-icon name="shield-check" class="w-5 h-5 text-[#206B52] mt-0.5" />
            <div>
                <div class="font-semibold text-[#26352E]">Belum disimpan sebagai rencana final.</div>
                <p class="text-xs text-[#68766E] mt-0.5">
                    Persetujuanmu diperlukan sebelum Porsi menyimpan meal plan dan membuat daftar belanja final. Kamu tetap bisa meminta revisi menu di bawah.
                </p>
            </div>
        </div>
    @elseif ($draft->status === 'committed' && $draft->mealPlan)
        <div class="mb-6 px-4 py-3.5 rounded-xl bg-[#E7F0EA] border border-[#206B52]/25 text-[#206B52] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-sm">
            <div class="flex items-center gap-2 font-semibold">
                <x-icon name="check-circle-2" class="w-5 h-5" />
                <span>Draf ini sudah disetujui dan tersimpan sebagai rencana final.</span>
            </div>
            <a href="{{ route('meal-plans.show', $draft->mealPlan) }}" class="porsi-btn-primary text-xs px-4 shrink-0">
                <span>Lihat Meal Plan Final</span>
            </a>
        </div>
    @endif

    @if (! empty($draft->warnings_json))
        <div class="mb-6 px-4 py-3.5 rounded-xl bg-[#FFF8EB] border border-[#EED5A4] text-[#8A5300] text-sm" role="note">
            <div class="font-semibold flex items-center gap-2 mb-1">
                <x-icon name="alert-triangle" class="w-4 h-4" />
                <span>Catatan pemeriksaan data</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                @foreach ($draft->warnings_json as $warn)
                    <li>{{ $warn }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-[1fr_340px] gap-6 items-start">
        <div class="space-y-6">
            {{-- Day-by-Day Draft Schedule --}}
            <section aria-labelledby="draft-menu-heading" class="porsi-surface divide-y divide-[#E8ECE8]">
                <div class="px-5 sm:px-6 py-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="draft-menu-heading" class="font-display font-bold text-base text-[#26352E]">
                            Usulan Menu {{ $draft->items->count() }} Hari
                        </h2>
                        <span class="text-xs font-semibold text-[#68766E]">Versi {{ $draft->version }}</span>
                    </div>
                    @if (! empty($draft->summary_json['rationale']))
                        <p class="mt-3 pl-3.5 border-l-2 border-[#206B52] text-xs sm:text-sm text-[#55655C] leading-relaxed">
                            {{ $draft->summary_json['rationale'] }}
                        </p>
                    @endif
                </div>

                @foreach ($draft->items as $item)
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
                                <span class="text-xs font-bold text-[#206B52]">Hari {{ $item->day_number }}</span>
                                <h3 class="font-display font-bold text-base text-[#26352E] mt-0.5">
                                    {{ $item->recipe->name }}
                                </h3>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-[#68766E] shrink-0">
                                <span class="inline-flex items-center gap-1">
                                    <x-icon name="clock" class="w-3.5 h-3.5 text-[#206B52]" />
                                    <span>{{ $item->recipe->cooking_minutes }} menit</span>
                                </span>
                                <span>{{ $item->servings }} porsi</span>
                                <span>{{ $spiceLabel }}</span>
                            </div>
                        </div>

                        @if ($item->notes)
                            <p class="text-xs text-[#206B52] mt-1.5">{{ $item->notes }}</p>
                        @endif

                        @if ($recipeIngredients->isNotEmpty())
                            <ul class="mt-3 flex flex-wrap gap-1.5">
                                @foreach ($recipeIngredients as $ri)
                                    <li class="px-2 py-0.5 rounded-md bg-[#F7F7F2] border border-[#E8ECE8] text-xs text-[#26352E] tabular-nums">
                                        {{ $ri->ingredient->name ?? 'Bahan' }}
                                        <span class="text-[#55655C]">
                                            {{ rtrim(rtrim(number_format($ri->quantity * $item->servings, 2, ',', '.'), '0'), ',') }} {{ $ri->unit }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </article>
                @endforeach
            </section>

            {{-- Pantry Ingredients Utilized --}}
            @if (! empty($pantryUsed))
                <section aria-labelledby="pantry-used-heading" class="porsi-surface p-5 sm:p-6">
                    <h2 id="pantry-used-heading" class="font-display font-bold text-base text-[#26352E] pb-3 border-b border-[#E8ECE8]">
                        Bahan Pantry yang Dimanfaatkan
                    </h2>
                    <ul class="mt-2 divide-y divide-[#E8ECE8] text-sm">
                        @foreach ($pantryUsed as $used)
                            <li class="py-2.5 flex items-center justify-between gap-3">
                                <span class="font-medium text-[#26352E]">{{ $used['name'] }}</span>
                                <span class="text-xs font-semibold text-[#206B52] tabular-nums">
                                    Dipakai {{ $used['quantity_used'] }} {{ $used['unit'] }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Revision & Reject Controls --}}
            @if ($draft->status === 'awaiting_approval')
                <section aria-labelledby="revise-heading" class="porsi-surface p-5 sm:p-6 space-y-5">
                    <div>
                        <h2 id="revise-heading" class="font-display font-bold text-base text-[#26352E]">
                            Minta Revisi atau Tolak Draf
                        </h2>
                        <p class="text-xs text-[#68766E] mt-1">
                            Meminta revisi akan menyusun versi baru (v{{ $draft->version + 1 }}) tanpa menyimpan versi saat ini.
                        </p>
                    </div>

                    <form action="{{ route('meal-plan-drafts.revise', $draft) }}" method="POST" class="space-y-3" data-loading-form>
                        @csrf
                        <div>
                            <label for="revision_instruction" class="porsi-label">Instruksi perubahan menu</label>
                            <input
                                id="revision_instruction"
                                type="text"
                                name="revision_instruction"
                                required
                                placeholder="Contoh: Ganti menu hari ke-3 dengan resep tahu atau tempe"
                                class="porsi-input"
                            >
                        </div>
                        <button
                            type="submit"
                            data-loading-btn
                            data-loading-text="Menyusun revisi v{{ $draft->version + 1 }}..."
                            class="porsi-btn-soft"
                        >
                            <x-icon name="refresh-cw" class="w-4 h-4" />
                            <span data-btn-label>Ajukan Revisi (v{{ $draft->version + 1 }})</span>
                        </button>
                    </form>

                    <div class="pt-4 border-t border-[#E8ECE8]">
                        <form
                            action="{{ route('meal-plan-drafts.reject', $draft) }}"
                            method="POST"
                            data-confirm-title="Tolak draf v{{ $draft->version }}?"
                            data-confirm-message="Draf ini akan dibatalkan dan tidak ada rencana final yang disimpan."
                            data-confirm-cta="Ya, Tolak Draf"
                        >
                            @csrf
                            <button type="submit" class="porsi-btn-danger">
                                <x-icon name="x" class="w-4 h-4" />
                                <span>Tolak Draf</span>
                            </button>
                        </form>
                    </div>
                </section>
            @endif
        </div>

        {{-- Sticky Budget & Grocery Preview + Approval CTA --}}
        <aside aria-labelledby="draft-budget-heading" class="porsi-surface p-5 sm:p-6 lg:sticky lg:top-24 space-y-5">
            <div>
                <h2 id="draft-budget-heading" class="font-display font-bold text-base text-[#26352E]">
                    Ringkasan Anggaran
                </h2>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-[#68766E]">Batas anggaran</dt>
                        <dd class="font-semibold text-[#26352E] tabular-nums">Rp{{ number_format($draft->budget_amount, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-[#68766E]">Estimasi belanja</dt>
                        <dd class="font-bold text-[#26352E] tabular-nums">Rp{{ number_format($draft->estimated_total, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-[#68766E]">Sisa anggaran</dt>
                        <dd class="font-semibold tabular-nums {{ $remaining >= 0 ? 'text-[#206B52]' : 'text-[#B42318]' }}">
                            Rp{{ number_format($remaining, 0, ',', '.') }}
                        </dd>
                    </div>
                </dl>
                <div class="mt-3 h-2 rounded-full bg-[#E8ECE8] overflow-hidden" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Persentase anggaran draf">
                    <div class="h-full rounded-full {{ $remaining >= 0 ? 'bg-[#206B52]' : 'bg-[#B42318]' }}" style="width: {{ $pct }}%"></div>
                </div>
            </div>

            <div class="pt-4 border-t border-[#E8ECE8]">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <h3 class="font-display font-bold text-sm text-[#26352E]">Perlu Dibeli ({{ count($groceryBreakdown) }})</h3>
                </div>
                @if (empty($groceryBreakdown))
                    <p class="text-xs text-[#68766E] py-2">Semua kebutuhan bahan sudah terpenuhi dari stok pantry.</p>
                @else
                    <ul class="divide-y divide-[#E8ECE8] text-xs">
                        @foreach ($groceryBreakdown as $item)
                            <li class="py-2.5 flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="font-semibold text-[#26352E]">{{ $item['name'] }}</div>
                                    <div class="text-[#68766E] tabular-nums">{{ $item['net_quantity'] }} {{ $item['unit'] }}</div>
                                </div>
                                <div class="font-semibold text-[#26352E] shrink-0 tabular-nums">
                                    @if ($item['estimated_price'] !== null)
                                        Rp{{ number_format($item['estimated_price'], 0, ',', '.') }}
                                    @else
                                        <span class="text-[#B42318]">Belum ada harga</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @if ($draft->status === 'awaiting_approval')
                <div class="pt-4 border-t border-[#E8ECE8]">
                    <button
                        id="open-approve-dialog"
                        type="button"
                        data-dialog-open="approve-draft-dialog"
                        class="porsi-btn-primary w-full py-3"
                    >
                        <x-icon name="check" class="w-4 h-4" />
                        <span>Setujui &amp; Simpan Rencana</span>
                    </button>
                    <p class="text-xs text-[#68766E] mt-2 leading-relaxed">
                        Menyimpan meal plan dan grocery list ke akunmu. Tidak ada transaksi pembelian otomatis.
                    </p>
                </div>
            @endif

            <p class="text-[11px] text-[#68766E] pt-3 border-t border-[#E8ECE8]">
                Harga dihitung dari dataset simulasi internal ({{ $draft->price_data_status }}).
            </p>
        </aside>
    </div>

    {{-- Accessible Native <dialog> for Human Approval Confirmation --}}
    @if ($draft->status === 'awaiting_approval')
        <dialog id="approve-draft-dialog" class="porsi-dialog" aria-labelledby="approve-dialog-title">
            <div class="p-6">
                <h2 id="approve-dialog-title" class="font-display font-bold text-lg text-[#26352E]">
                    Konfirmasi Persetujuan Rencana
                </h2>
                <p class="text-sm text-[#68766E] mt-2 leading-relaxed">
                    Kamu akan menyimpan <strong class="text-[#26352E]">Draf v{{ $draft->version }}</strong> dengan estimasi belanja <strong class="text-[#26352E] tabular-nums">Rp{{ number_format($draft->estimated_total, 0, ',', '.') }}</strong> sebagai meal plan final beserta daftar belanjanya.
                </p>
                <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                    <button type="button" data-dialog-close class="porsi-btn-secondary">
                        Batal
                    </button>
                    <form action="{{ route('meal-plan-drafts.approve', $draft) }}" method="POST" data-loading-form>
                        @csrf
                        <input type="hidden" name="version" value="{{ $draft->version }}">
                        <button
                            type="submit"
                            data-loading-btn
                            data-loading-text="Menyimpan rencana..."
                            class="porsi-btn-primary w-full sm:w-auto"
                        >
                            <span data-btn-label>Ya, Setujui &amp; Simpan</span>
                        </button>
                    </form>
                </div>
            </div>
        </dialog>
    @endif
@endsection
