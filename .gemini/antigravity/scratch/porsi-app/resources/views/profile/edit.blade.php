@extends('layouts.app')

@section('title', 'Profil & Anggaran — Porsi')
@section('crumb', 'Profil & Preferensi')

@section('content')
    <div class="mb-6">
        <div class="text-[11px] uppercase tracking-widest text-[#23664F] font-extrabold">Preferensi pengguna</div>
        <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight mt-1">Profil & Batasan</h1>
        <p class="text-sm text-[#68756D] mt-1">Atur anggaran, preferensi rasa, dan alergi/pantangan sebagai hard constraint perencanaan.</p>
    </div>

    <div class="porsi-card p-6">
        <form action="{{ route('profile.update') }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="budget_amount" class="block text-xs font-bold text-[#4D5C52] mb-1.5">Batas anggaran (Rp)</label>
                    <input id="budget_amount" name="budget_amount" type="number" min="10000" step="1000" value="{{ old('budget_amount', $preference->budget_amount) }}" required class="w-full border border-[#DCE3DC] rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-[#23664F]">
                    @error('budget_amount')<p class="text-xs text-[#B94C43] mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="period_days" class="block text-xs font-bold text-[#4D5C52] mb-1.5">Periode rencana (hari)</label>
                    <select id="period_days" name="period_days" class="w-full border border-[#DCE3DC] rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-[#23664F]">
                        @foreach ([3, 5, 7] as $d)
                            <option value="{{ $d }}" @selected(old('period_days', $preference->period_days) == $d)>{{ $d }} hari</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="servings" class="block text-xs font-bold text-[#4D5C52] mb-1.5">Jumlah porsi</label>
                    <select id="servings" name="servings" class="w-full border border-[#DCE3DC] rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-[#23664F]">
                        @foreach ([1, 2] as $s)
                            <option value="{{ $s }}" @selected(old('servings', $preference->servings) == $s)>{{ $s }} porsi</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="max_cooking_minutes" class="block text-xs font-bold text-[#4D5C52] mb-1.5">Maksimal waktu memasak</label>
                    <select id="max_cooking_minutes" name="max_cooking_minutes" class="w-full border border-[#DCE3DC] rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-[#23664F]">
                        @foreach ([20, 30, 45, 60] as $m)
                            <option value="{{ $m }}" @selected(old('max_cooking_minutes', $preference->max_cooking_minutes) == $m)>{{ $m }} menit</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="preferences_text" class="block text-xs font-bold text-[#4D5C52] mb-1.5">Preferensi makanan (pisahkan koma)</label>
                    <input id="preferences_text" name="preferences_text" type="text" value="{{ old('preferences_text', implode(', ', $preference->preferences_json ?? [])) }}" placeholder="Contoh: masakan rumahan, tidak pedas" class="w-full border border-[#DCE3DC] rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-[#23664F]">
                </div>

                <div>
                    <label for="allergens_text" class="block text-xs font-bold text-[#4D5C52] mb-1.5">Alergi / pantangan keras (pisahkan koma)</label>
                    <input id="allergens_text" name="allergens_text" type="text" value="{{ old('allergens_text', implode(', ', $preference->allergens_json ?? [])) }}" placeholder="Contoh: kacang, ikan, telur" class="w-full border border-[#DCE3DC] rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-[#23664F]">
                    <p class="text-[11px] text-[#68756D] mt-1">Dipisahkan dari preferensi agar backend dapat memfilter resep secara ketat.</p>
                </div>
            </div>

            <div class="pt-2 flex items-center gap-3">
                <button type="submit" class="btn-primary px-5 py-2.5 text-sm font-bold cursor-pointer">Simpan Preferensi</button>
            </div>
        </form>

        <div class="mt-5 p-3.5 rounded-xl bg-[#FFF7E7] border border-[#F4E4BD] text-xs text-[#79591D]">
            Porsi bukan alat diagnosis atau nasihat medis. Verifikasi kembali informasi alergen dari daftar bahan yang ditampilkan.
        </div>
    </div>
@endsection
