@extends('layouts.app')

@section('title', 'Pantry Saya | Porsi')
@section('crumb', 'Pantry Saya')

@section('content')
    <header class="mb-6 md:mb-8">
        <h1 class="font-display font-extrabold text-2xl sm:text-3xl tracking-tight text-[#26352E]">
            Pantry Saya
        </h1>
        <p class="text-sm text-[#55655C] mt-1">
            Catat stok bahan yang sudah tersedia di kos agar Porsi memprioritaskannya dan mengurangi daftar belanja.
        </p>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-[320px_minmax(0,1fr)] gap-6 items-start">
        {{-- Add Ingredient Form --}}
        <section aria-labelledby="add-pantry-heading" class="porsi-surface p-5 sm:p-6 lg:sticky lg:top-24">
            <h2 id="add-pantry-heading" class="font-display font-bold text-base text-[#26352E] pb-4 border-b border-[#E8ECE8]">
                Tambah Bahan
            </h2>

            <form action="{{ route('pantry.store') }}" method="POST" class="mt-4 space-y-4" data-loading-form>
                @csrf

                <div>
                    <label for="ingredient_id" class="porsi-label">Nama bahan</label>
                    <select id="ingredient_id" name="ingredient_id" required class="porsi-input">
                        <option value="">Pilih bahan dari daftar</option>
                        @foreach ($ingredients as $ing)
                            <option value="{{ $ing->id }}" @selected(old('ingredient_id') == $ing->id)>
                                {{ $ing->name }} (satuan umum: {{ $ing->default_unit }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="quantity" class="porsi-label">Jumlah</label>
                        <input
                            id="quantity"
                            name="quantity"
                            type="number"
                            inputmode="decimal"
                            step="0.1"
                            min="0.1"
                            value="{{ old('quantity', 1) }}"
                            required
                            class="porsi-input tabular-nums"
                        >
                    </div>
                    <div>
                        <label for="unit" class="porsi-label">Satuan</label>
                        <select id="unit" name="unit" required class="porsi-input">
                            @foreach ($units as $u)
                                <option value="{{ $u }}" @selected(old('unit') === $u)>{{ $u }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="expires_at" class="porsi-label">Tanggal kedaluwarsa (opsional)</label>
                    <input
                        id="expires_at"
                        name="expires_at"
                        type="date"
                        value="{{ old('expires_at') }}"
                        class="porsi-input tabular-nums"
                    >
                </div>

                <button
                    type="submit"
                    data-loading-btn
                    data-loading-text="Menambahkan bahan..."
                    class="porsi-btn-primary w-full"
                >
                    <x-icon name="plus" class="w-4 h-4" />
                    <span data-btn-label>Tambah ke Pantry</span>
                </button>
            </form>
        </section>

        {{-- Inventory List (Reflows cleanly across phone, tablet, and desktop with zero table clipping) --}}
        <section aria-labelledby="inventory-heading" class="porsi-surface p-5 sm:p-6 min-w-0">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E8ECE8]">
                <div>
                    <h2 id="inventory-heading" class="font-display font-bold text-base text-[#26352E]">
                        Daftar Stok ({{ $pantryItems->count() }})
                    </h2>
                    @if ($search !== '')
                        <p class="text-xs text-[#68766E] mt-0.5">
                            Hasil pencarian untuk <strong class="text-[#26352E]">"{{ $search }}"</strong>
                        </p>
                    @endif
                </div>

                <form action="{{ route('pantry.index') }}" method="GET" role="search" class="flex items-center gap-2 w-full sm:w-auto">
                    <label for="pantry-search" class="sr-only">Cari bahan di pantry</label>
                    <div class="relative flex-1 sm:w-52 min-w-0">
                        <input
                            id="pantry-search"
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Cari bahan..."
                            class="porsi-input py-2 text-sm"
                        >
                    </div>
                    <button type="submit" class="porsi-btn-soft px-3.5 shrink-0" aria-label="Cari bahan">
                        <x-icon name="search" class="w-4 h-4" />
                        <span class="hidden sm:inline">Cari</span>
                    </button>
                    @if ($search !== '')
                        <a href="{{ route('pantry.index') }}" class="porsi-btn-secondary px-3 shrink-0" aria-label="Reset pencarian">
                            <x-icon name="x" class="w-4 h-4" />
                        </a>
                    @endif
                </form>
            </div>

            @if ($pantryItems->isEmpty())
                @if ($search !== '')
                    <div class="py-12 text-center">
                        <div class="w-11 h-11 rounded-full bg-[#F7F7F2] text-[#55655C] grid place-items-center mx-auto mb-3">
                            <x-icon name="search" class="w-5 h-5" />
                        </div>
                        <p class="font-display font-bold text-sm text-[#26352E]">
                            Tidak ada bahan yang cocok dengan "{{ $search }}"
                        </p>
                        <p class="text-sm text-[#68766E] mt-1">
                            Coba kata kunci lain atau tampilkan kembali seluruh daftar stok pantry kamu.
                        </p>
                        <div class="mt-4">
                            <a href="{{ route('pantry.index') }}" class="porsi-btn-secondary">
                                <span>Reset Pencarian</span>
                            </a>
                        </div>
                    </div>
                @else
                    <div class="py-12 text-center">
                        <div class="w-11 h-11 rounded-full bg-[#E7F0EA] text-[#206B52] grid place-items-center mx-auto mb-3">
                            <x-icon name="package" class="w-5 h-5" />
                        </div>
                        <p class="font-display font-bold text-sm text-[#26352E]">Pantry masih kosong</p>
                        <p class="text-sm text-[#68766E] mt-1 max-w-sm mx-auto">
                            Tambahkan bahan yang sudah ada di dapur melalui formulir Tambah Bahan agar pengeluaran makan lebih hemat.
                        </p>
                    </div>
                @endif
            @else
                <ul class="divide-y divide-[#E8ECE8]">
                    @foreach ($pantryItems as $item)
                        @php
                            $isExpired = $item->expires_at && $item->expires_at->isPast();
                            $isExpiringSoon = $item->expires_at && ! $isExpired && $item->expires_at->isBefore(now()->addDays(4)->endOfDay());
                        @endphp
                        <li class="py-4 flex flex-col xl:flex-row xl:items-center justify-between gap-3.5">
                            {{-- Ingredient Identity & Expiry --}}
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-display font-bold text-sm sm:text-base text-[#26352E] break-words">
                                        {{ $item->ingredient->name }}
                                    </span>
                                    @if ($item->ingredient->category)
                                        <span class="px-2 py-0.5 rounded-md bg-[#F7F7F2] border border-[#E8ECE8] text-[11px] font-medium text-[#55655C] capitalize">
                                            {{ $item->ingredient->category }}
                                        </span>
                                    @endif
                                </div>

                                <div class="mt-1 text-xs">
                                    @if ($isExpired)
                                        <span class="inline-flex items-center gap-1 font-semibold text-[#B42318]">
                                            <x-icon name="alert-circle" class="w-3.5 h-3.5" />
                                            <span>Kedaluwarsa sejak {{ $item->expires_at->format('d/m/Y') }}</span>
                                        </span>
                                    @elseif ($isExpiringSoon)
                                        <span class="inline-flex items-center gap-1 font-semibold text-[#8A5300] tabular-nums">
                                            <x-icon name="alert-triangle" class="w-3.5 h-3.5" />
                                            <span>Segera pakai, kedaluwarsa {{ $item->expires_at->format('d/m/Y') }}</span>
                                        </span>
                                    @elseif ($item->expires_at)
                                        <span class="inline-flex items-center gap-1 text-[#68766E] tabular-nums">
                                            <x-icon name="calendar-clock" class="w-3.5 h-3.5" />
                                            <span>Kedaluwarsa {{ $item->expires_at->format('d/m/Y') }}</span>
                                        </span>
                                    @else
                                        <span class="text-[#68766E]">Tanpa tanggal kedaluwarsa</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Inline Quantity/Unit Edit + Delete (all >=44px touch targets) --}}
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <form action="{{ route('pantry.update', $item) }}" method="POST" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    @method('PUT')

                                    <label for="qty-{{ $item->id }}" class="sr-only">Jumlah {{ $item->ingredient->name }}</label>
                                    <input
                                        id="qty-{{ $item->id }}"
                                        type="number"
                                        inputmode="decimal"
                                        name="quantity"
                                        step="0.1"
                                        min="0.1"
                                        value="{{ $item->quantity }}"
                                        required
                                        class="porsi-input w-24 px-2.5 py-2 tabular-nums"
                                    >

                                    <label for="unit-{{ $item->id }}" class="sr-only">Satuan {{ $item->ingredient->name }}</label>
                                    <select id="unit-{{ $item->id }}" name="unit" class="porsi-input w-28 px-2.5 py-2">
                                        @foreach ($units as $u)
                                            <option value="{{ $u }}" @selected($item->unit === $u)>{{ $u }}</option>
                                        @endforeach
                                    </select>

                                    <button type="submit" class="porsi-btn-soft px-3.5 text-xs">
                                        <span>Simpan</span>
                                    </button>
                                </form>

                                <form
                                    action="{{ route('pantry.destroy', $item) }}"
                                    method="POST"
                                    data-confirm-title="Hapus {{ $item->ingredient->name }}?"
                                    data-confirm-message="Bahan ini akan dihapus dari daftar stok pantry kamu."
                                    data-confirm-cta="Ya, Hapus"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        aria-label="Hapus {{ $item->ingredient->name }} dari pantry"
                                        class="porsi-btn-danger min-w-[44px] px-3 text-xs"
                                    >
                                        <x-icon name="trash-2" class="w-4 h-4" />
                                        <span class="sm:sr-only">Hapus</span>
                                    </button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
