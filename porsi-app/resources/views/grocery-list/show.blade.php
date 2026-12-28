@extends('layouts.app')

@section('title', 'Grocery List — Porsi')
@section('crumb', 'Grocery List')

@section('content')
    <div class="mb-6">
        <div class="text-[11px] uppercase tracking-widest text-[#23664F] font-extrabold">Daftar belanja</div>
        <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight mt-1">Grocery List — {{ $plan->title }}</h1>
        <p class="text-sm text-[#68756D] mt-1">Kebutuhan bersih setelah stok pantry dikurangkan. Checklist hanya menandai item, bukan melakukan pembelian.</p>
    </div>

    <div class="porsi-card p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
            <div class="font-extrabold text-base">Total Estimasi: Rp{{ number_format($plan->estimated_total, 0, ',', '.') }}</div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#FFF5DF] text-[#8B641A]">Status Data: {{ strtoupper($plan->price_data_status) }}</span>
        </div>

        @forelse ($groupedItems as $category => $items)
            <div class="mb-5 last:mb-0">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#23664F] mb-2">{{ $category }}</h2>
                <div class="divide-y divide-[#EFF1ED] border border-[#E3E8E2] rounded-xl px-4">
                    @foreach ($items as $item)
                        <div class="py-3 flex items-center justify-between gap-3 text-sm">
                            <form action="{{ route('grocery-items.toggle', $item) }}" method="POST" class="flex items-center gap-3 flex-1">
                                @csrf
                                <button type="submit" class="w-5 h-5 rounded border border-[#23664F] grid place-items-center text-xs cursor-pointer {{ $item->checked_at ? 'bg-[#23664F] text-white' : 'bg-white' }}">
                                    {{ $item->checked_at ? '✓' : '' }}
                                </button>
                                <span class="{{ $item->checked_at ? 'line-through text-[#68756D]' : 'font-semibold' }}">
                                    {{ $item->ingredient->emoji ?? '🛒' }} {{ $item->ingredient->name }} — {{ rtrim(rtrim(number_format($item->quantity, 2, ',', '.'), '0'), ',') }} {{ $item->unit }}
                                </span>
                            </form>
                            <div class="text-right">
                                <div class="font-extrabold">
                                    @if ($item->estimated_price !== null)
                                        Rp{{ number_format($item->estimated_price, 0, ',', '.') }}
                                    @else
                                        <span class="text-[#B94C43]">Missing</span>
                                    @endif
                                </div>
                                <div class="text-[10px] text-[#68756D] uppercase">{{ $item->price_status }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <p class="text-sm text-[#68756D] text-center py-6">Semua bahan sudah terpenuhi dari stok pantry!</p>
        @endforelse
    </div>
@endsection
