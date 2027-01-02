@extends('layouts.app')

@section('title', 'Grocery List | Porsi')
@section('crumb', 'Grocery List')

@section('content')
    @php
        $totalItems = $plan->groceryItems->count();
        $checkedItems = $plan->groceryItems->whereNotNull('checked_at')->count();
        $checkedPct = $totalItems > 0 ? round(($checkedItems / $totalItems) * 100) : 0;
        $checkedSpend = $plan->groceryItems
            ->whereNotNull('checked_at')
            ->sum(fn ($item) => (int) ($item->estimated_price ?? 0));
        $remainingSpend = max(0, (int) $plan->estimated_total - (int) $checkedSpend);

        $categoryLabels = [
            'protein' => 'Protein',
            'sayur' => 'Sayuran',
            'karbohidrat' => 'Karbohidrat & Bahan Pokok',
            'bumbu' => 'Bumbu Dapur',
            'lainnya' => 'Lainnya',
        ];
    @endphp

    <div class="mb-4">
        <a href="{{ route('meal-plans.show', $plan) }}" class="inline-flex items-center gap-1.5 min-h-[44px] text-sm font-medium text-[#55655C] hover:text-[#206B52]">
            <x-icon name="arrow-left" class="w-4 h-4" />
            <span>Lihat Menu: {{ $plan->title }}</span>
        </a>
    </div>

    <header class="mb-6 md:mb-8">
        <h1 class="font-display font-extrabold text-2xl sm:text-3xl tracking-tight text-[#26352E]">
            Grocery List
        </h1>
        <p class="text-sm text-[#55655C] mt-1">
            Daftar belanja bersih untuk <strong class="font-semibold text-[#26352E]">{{ $plan->title }}</strong> setelah dikurangi stok pantry kamu.
        </p>
    </header>

    {{-- Total Spending & Shopping Progress Summary --}}
    <section aria-label="Ringkasan belanja" class="porsi-surface mb-6">
        <div class="grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-[#E8ECE8]">
            <div class="p-5">
                <div class="text-xs font-semibold text-[#68766E]">Total estimasi belanja</div>
                <div class="mt-1.5 font-display font-extrabold text-2xl text-[#26352E] tabular-nums">
                    Rp{{ number_format($plan->estimated_total, 0, ',', '.') }}
                </div>
                <div class="mt-1 text-xs text-[#68766E]">
                    Dari anggaran Rp{{ number_format($plan->budget_amount, 0, ',', '.') }}
                </div>
            </div>

            <div class="p-5">
                <div class="flex items-center justify-between text-xs font-semibold text-[#68766E]">
                    <span>Progres belanja</span>
                    <span class="text-[#206B52] tabular-nums">{{ $checkedItems }} dari {{ $totalItems }} item</span>
                </div>
                <div class="mt-3 h-2.5 rounded-full bg-[#E8ECE8] overflow-hidden" role="progressbar" aria-valuenow="{{ $checkedPct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres item belanja yang sudah dicentang">
                    <div class="h-full bg-[#206B52] rounded-full transition-all" style="width: {{ $checkedPct }}%"></div>
                </div>
                <div class="mt-2 text-xs text-[#68766E] tabular-nums">
                    {{ $checkedPct }}% selesai dibeli
                </div>
            </div>

            <div class="p-5">
                <div class="text-xs font-semibold text-[#68766E]">Sisa estimasi belum dibeli</div>
                <div class="mt-1.5 font-display font-bold text-2xl text-[#206B52] tabular-nums">
                    Rp{{ number_format($remainingSpend, 0, ',', '.') }}
                </div>
                <div class="mt-1 text-xs text-[#68766E] tabular-nums">
                    Sudah ditandai: Rp{{ number_format($checkedSpend, 0, ',', '.') }}
                </div>
            </div>
        </div>
    </section>

    {{-- Category-Grouped Shopping Checklist --}}
    @if ($groupedItems->isEmpty())
        <section class="porsi-surface p-8 sm:p-10 text-center">
            <div class="w-11 h-11 rounded-full bg-[#E7F0EA] text-[#206B52] grid place-items-center mx-auto mb-3">
                <x-icon name="check-circle-2" class="w-5 h-5" />
            </div>
            <h2 class="font-display font-bold text-base text-[#26352E]">Semua bahan sudah ada di pantry</h2>
            <p class="text-sm text-[#68766E] mt-1">
                Kamu tidak perlu membeli bahan tambahan untuk menjalankan rencana makan ini.
            </p>
        </section>
    @else
        <div class="space-y-6">
            @foreach ($groupedItems as $category => $items)
                @php
                    $catTitle = $categoryLabels[strtolower((string) $category)] ?? ucfirst((string) $category);
                    $catChecked = $items->whereNotNull('checked_at')->count();
                @endphp
                <section aria-labelledby="cat-{{ \Illuminate\Support\Str::slug($category) }}" class="porsi-surface overflow-hidden">
                    <div class="px-5 sm:px-6 py-3.5 bg-[#F7F7F2]/70 border-b border-[#E8ECE8] flex items-center justify-between gap-2">
                        <h2 id="cat-{{ \Illuminate\Support\Str::slug($category) }}" class="font-display font-bold text-sm text-[#26352E]">
                            {{ $catTitle }}
                        </h2>
                        <span class="text-xs font-medium text-[#55655C] tabular-nums">
                            {{ $catChecked }}/{{ $items->count() }} dibeli
                        </span>
                    </div>

                    <ul class="divide-y divide-[#E8ECE8]">
                        @foreach ($items as $item)
                            @php
                                $isChecked = (bool) $item->checked_at;
                                $qtyText = rtrim(rtrim(number_format($item->quantity, 2, ',', '.'), '0'), ',') . ' ' . $item->unit;
                            @endphp
                            <li class="px-3 sm:px-5 py-1.5 flex items-center justify-between gap-3 {{ $isChecked ? 'bg-[#F7F7F2]/50' : '' }}">
                                <form action="{{ route('grocery-items.toggle', $item) }}" method="POST" class="flex-1 min-w-0">
                                    @csrf
                                    <button
                                        type="submit"
                                        aria-pressed="{{ $isChecked ? 'true' : 'false' }}"
                                        aria-label="{{ $isChecked ? 'Batalkan status sudah dibeli untuk ' : 'Tandai sudah dibeli: ' }}{{ $item->ingredient->name }}, {{ $qtyText }}"
                                        class="w-full min-h-[48px] px-2 py-2 rounded-lg flex items-center gap-3 text-left hover:bg-[#F7F7F2] transition-colors"
                                    >
                                        <span
                                            class="w-5 h-5 rounded-md border flex items-center justify-center shrink-0 transition-colors {{ $isChecked ? 'bg-[#206B52] border-[#206B52] text-white' : 'bg-white border-[#7E8E85]' }}"
                                            aria-hidden="true"
                                        >
                                            @if ($isChecked)
                                                <x-icon name="check" class="w-3.5 h-3.5" />
                                            @endif
                                        </span>

                                        <span class="min-w-0 flex-1">
                                            <span class="block text-sm break-words {{ $isChecked ? 'line-through text-[#68766E]' : 'font-semibold text-[#26352E]' }}">
                                                {{ $item->ingredient->name }}
                                            </span>
                                            <span class="block text-xs text-[#68766E] tabular-nums">
                                                {{ $qtyText }}
                                                @if ($isChecked)
                                                    · Sudah dibeli
                                                @endif
                                            </span>
                                        </span>
                                    </button>
                                </form>

                                <div class="pr-2 text-right shrink-0">
                                    @if ($item->estimated_price !== null)
                                        <div class="text-sm font-semibold tabular-nums {{ $isChecked ? 'text-[#68766E] line-through' : 'text-[#26352E]' }}">
                                            Rp{{ number_format($item->estimated_price, 0, ',', '.') }}
                                        </div>
                                    @else
                                        <div class="inline-flex items-center gap-1 text-xs font-semibold text-[#B42318]">
                                            <x-icon name="alert-circle" class="w-3.5 h-3.5" />
                                            <span>Harga belum ada</span>
                                        </div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>

        <p class="mt-5 text-xs text-[#55655C] flex items-start gap-2">
            <x-icon name="info" class="w-4 h-4 text-[#206B52] mt-0.5" />
            <span>
                Checklist ini membantu mencatat status belanja secara manual dan tidak terhubung ke sistem pembayaran. Harga menggunakan dataset simulasi internal ({{ $plan->price_data_status }}).
            </span>
        </p>
    @endif
@endsection
