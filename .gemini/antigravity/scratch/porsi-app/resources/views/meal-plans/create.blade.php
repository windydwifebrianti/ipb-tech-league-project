@extends('layouts.app')

@section('title', 'Buat Meal Plan — Porsi')
@section('crumb', 'Buat Meal Plan')

@section('content')
    <div class="mb-6">
        <div class="text-[11px] uppercase tracking-widest text-[#23664F] font-extrabold">AI Meal Planning</div>
        <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight mt-1">Buat Meal Plan</h1>
        <p class="text-sm text-[#68756D] mt-1">Agen akan membaca profil, stok pantry, katalog resep, dan harga untuk menyusun draf.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 porsi-card p-6">
            <form action="{{ route('meal-plans.agent-runs.store') }}" method="POST" class="space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="budget_amount" class="block text-xs font-bold text-[#4D5C52] mb-1">Anggaran maksimal (Rp)</label>
                        <input id="budget_amount" name="budget_amount" type="number" min="10000" step="1000" value="{{ old('budget_amount', $preference->budget_amount) }}" required class="w-full border border-[#DCE3DC] rounded-xl px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="period_days" class="block text-xs font-bold text-[#4D5C52] mb-1">Durasi rencana</label>
                        <select id="period_days" name="period_days" class="w-full border border-[#DCE3DC] rounded-xl px-3.5 py-2.5 text-sm">
                            @foreach ([3, 5, 7] as $d)
                                <option value="{{ $d }}" @selected(old('period_days', $preference->period_days) == $d)>{{ $d }} hari</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="servings" class="block text-xs font-bold text-[#4D5C52] mb-1">Jumlah porsi</label>
                        <select id="servings" name="servings" class="w-full border border-[#DCE3DC] rounded-xl px-3.5 py-2.5 text-sm">
                            @foreach ([1, 2] as $s)
                                <option value="{{ $s }}" @selected(old('servings', $preference->servings) == $s)>{{ $s }} porsi</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="max_cooking_minutes" class="block text-xs font-bold text-[#4D5C52] mb-1">Maks. waktu masak</label>
                        <select id="max_cooking_minutes" name="max_cooking_minutes" class="w-full border border-[#DCE3DC] rounded-xl px-3.5 py-2.5 text-sm">
                            @foreach ([20, 30, 45, 60] as $m)
                                <option value="{{ $m }}" @selected(old('max_cooking_minutes', $preference->max_cooking_minutes) == $m)>{{ $m }} menit</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-sm font-medium text-[#202923]">
                    <input type="checkbox" name="avoid_spicy" value="1" checked class="accent-[#23664F] rounded">
                    <span>Hindari makanan pedas</span>
                </label>

                <div>
                    <label for="instruction" class="block text-xs font-bold text-[#4D5C52] mb-1">Instruksi tambahan untuk AI Agent</label>
                    <textarea id="instruction" name="instruction" rows="4" required class="w-full border border-[#DCE3DC] rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-[#23664F]">{{ old('instruction', 'Buat menu utama untuk 5 hari, satu porsi, maksimal Rp150.000. Gunakan telur, tempe, dan beras yang sudah saya punya. Hindari makanan pedas dan pilih resep dengan waktu masak maksimal 30 menit.') }}</textarea>
                    <p class="text-[11px] text-[#68756D] mt-1">Hindari memasukkan informasi medis sensitif. Alergi/pantangan dikelola di halaman Profil.</p>
                </div>

                <button type="submit" :disabled="submitting" class="btn-primary w-full py-3 text-sm font-bold cursor-pointer disabled:opacity-60">
                    <span x-show="!submitting">✳ Rencanakan dengan AI (OpenCode Go)</span>
                    <span x-show="submitting" x-cloak>Menjalankan Agen & Tool Calling...</span>
                </button>
            </form>
        </div>

        <div class="porsi-card p-5 space-y-4 h-fit">
            <h2 class="font-extrabold text-base">Konteks yang Dipakai Backend</h2>
            <div class="text-sm space-y-3">
                <div class="flex items-start gap-3 pb-3 border-b border-[#EFF1ED]">
                    <span class="text-xl">💰</span>
                    <div>
                        <div class="font-bold">Batas Anggaran</div>
                        <div class="text-xs text-[#68756D]">Rp{{ number_format($preference->budget_amount, 0, ',', '.') }}</div>
                    </div>
                </div>
                <div class="flex items-start gap-3 pb-3 border-b border-[#EFF1ED]">
                    <span class="text-xl">🥬</span>
                    <div>
                        <div class="font-bold">Stok Pantry ({{ $pantryItems->count() }})</div>
                        <div class="text-xs text-[#68756D]">
                            {{ $pantryItems->isNotEmpty() ? $pantryItems->map(fn($i) => $i->ingredient->name)->implode(', ') : 'Kosong' }}
                        </div>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="text-xl">🛡️</span>
                    <div>
                        <div class="font-bold">Alergi / Pantangan</div>
                        <div class="text-xs text-[#68756D]">
                            {{ !empty($preference->allergens_json) ? implode(', ', $preference->allergens_json) : 'Tidak ada' }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-[#FFF7E7] border border-[#F4E4BD] text-xs text-[#79591D]">
                Request dikirim dari server Laravel ke OpenCode Go (`x-opencode-session`). Jika API key/model belum diisi atau gagal, sistem tidak membuat draf palsu.
            </div>
        </div>
    </div>
@endsection
