@extends('layouts.app')

@section('title', 'Pantry Saya — Porsi')
@section('crumb', 'Pantry Saya')

@section('content')
    <div class="mb-6">
        <div class="text-[11px] uppercase tracking-widest text-[#23664F] font-extrabold">Persediaan bahan</div>
        <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight mt-1">Pantry Saya</h1>
        <p class="text-sm text-[#68756D] mt-1">Catat stok bahan yang sudah dimiliki agar Porsi menguranginya dari daftar belanja.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="porsi-card p-5 h-fit">
            <h2 class="font-extrabold text-base mb-4">Tambah Bahan</h2>
            <form action="{{ route('pantry.store') }}" method="POST" class="space-y-3.5">
                @csrf
                <div>
                    <label for="ingredient_id" class="block text-xs font-bold text-[#4D5C52] mb-1">Bahan (katalog terkontrol)</label>
                    <select id="ingredient_id" name="ingredient_id" required class="w-full border border-[#DCE3DC] rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-[#23664F]">
                        <option value="">-- Pilih bahan --</option>
                        @foreach ($ingredients as $ing)
                            <option value="{{ $ing->id }}" @selected(old('ingredient_id') == $ing->id)>{{ $ing->emoji }} {{ $ing->name }} (default: {{ $ing->default_unit }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="quantity" class="block text-xs font-bold text-[#4D5C52] mb-1">Jumlah</label>
                        <input id="quantity" name="quantity" type="number" step="0.1" min="0.1" value="{{ old('quantity', 1) }}" required class="w-full border border-[#DCE3DC] rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-[#23664F]">
                    </div>
                    <div>
                        <label for="unit" class="block text-xs font-bold text-[#4D5C52] mb-1">Satuan</label>
                        <select id="unit" name="unit" required class="w-full border border-[#DCE3DC] rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-[#23664F]">
                            @foreach ($units as $u)
                                <option value="{{ $u }}" @selected(old('unit') === $u)>{{ $u }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="expires_at" class="block text-xs font-bold text-[#4D5C52] mb-1">Tanggal kedaluwarsa (opsional)</label>
                    <input id="expires_at" name="expires_at" type="date" value="{{ old('expires_at') }}" class="w-full border border-[#DCE3DC] rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-[#23664F]">
                </div>

                <button type="submit" class="btn-primary w-full py-2.5 text-sm font-bold cursor-pointer">＋ Tambah ke Pantry</button>
            </form>
        </div>

        <div class="lg:col-span-2 porsi-card p-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <h2 class="font-extrabold text-base">Daftar Stok ({{ $pantryItems->count() }})</h2>
                <form action="{{ route('pantry.index') }}" method="GET" class="flex gap-2">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari bahan..." class="border border-[#DCE3DC] rounded-xl px-3 py-1.5 text-xs focus:outline-none focus:border-[#23664F]">
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-[#EDF3EE] text-[#23664F] text-xs font-bold cursor-pointer">Cari</button>
                </form>
            </div>

            @if ($pantryItems->isEmpty())
                <div class="text-center py-10 text-sm text-[#68756D]">
                    <div class="text-3xl mb-2">🧺</div>
                    <p>Belum ada bahan di pantry. Tambahkan bahan pertamamu melalui form di samping.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-[11px] uppercase text-[#68756D] border-b border-[#E3E8E2]">
                                <th class="py-2.5 pr-3">Bahan</th>
                                <th class="py-2.5 pr-3">Jumlah & Satuan</th>
                                <th class="py-2.5 pr-3">Kedaluwarsa</th>
                                <th class="py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pantryItems as $item)
                                <tr class="border-b border-[#EFF1ED] last:border-0">
                                    <td class="py-3 pr-3 font-bold">
                                        {{ $item->ingredient->emoji }} {{ $item->ingredient->name }}
                                    </td>
                                    <td class="py-3 pr-3">
                                        <form action="{{ route('pantry.update', $item) }}" method="POST" class="flex items-center gap-1.5">
                                            @csrf
                                            @method('PUT')
                                            <input type="number" name="quantity" step="0.1" min="0.1" value="{{ $item->quantity }}" class="w-20 border border-[#DCE3DC] rounded-lg px-2 py-1 text-xs">
                                            <select name="unit" class="border border-[#DCE3DC] rounded-lg px-2 py-1 text-xs">
                                                @foreach ($units as $u)
                                                    <option value="{{ $u }}" @selected($item->unit === $u)>{{ $u }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#EDF3EE] text-[#23664F] text-xs font-bold cursor-pointer">Simpan</button>
                                        </form>
                                    </td>
                                    <td class="py-3 pr-3 text-xs text-[#68756D]">
                                        {{ $item->expires_at ? $item->expires_at->format('d/m/Y') : '-' }}
                                    </td>
                                    <td class="py-3 text-right">
                                        <form action="{{ route('pantry.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus bahan ini dari pantry?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#FFF0EE] text-[#B94C43] text-xs font-bold cursor-pointer">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
