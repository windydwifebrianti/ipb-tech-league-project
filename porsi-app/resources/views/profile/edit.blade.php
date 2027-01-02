@extends('layouts.app')

@section('title', 'Profil & Pengaturan | Porsi')
@section('crumb', 'Profil')

@section('content')
    @php
        $userInitials = collect(explode(' ', trim($user->name)))
            ->filter()
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('') ?: 'PD';
    @endphp

    <header class="mb-6 md:mb-8">
        <h1 class="font-display font-extrabold text-2xl sm:text-3xl tracking-tight text-[#26352E]">
            Profil &amp; Pengaturan
        </h1>
        <p class="text-sm text-[#55655C] mt-1">
            Atur anggaran, batas waktu memasak, preferensi rasa, serta alergi makanan yang selalu dipakai saat menyusun menu.
        </p>
    </header>

    <div class="max-w-3xl space-y-6">
        {{-- Account Summary + Accessible Logout (especially important on mobile) --}}
        <section aria-labelledby="account-heading" class="porsi-surface p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <span class="w-11 h-11 rounded-full bg-[#E7F0EA] text-[#206B52] font-display font-bold text-sm grid place-items-center shrink-0" aria-hidden="true">
                    {{ $userInitials }}
                </span>
                <div class="min-w-0">
                    <h2 id="account-heading" class="font-display font-bold text-base text-[#26352E] truncate">{{ $user->name }}</h2>
                    <p class="text-xs text-[#68766E] truncate">{{ $user->email }} · Akun Demo Porsi</p>
                </div>
            </div>

            <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit" class="porsi-btn-danger w-full sm:w-auto">
                    <x-icon name="log-out" class="w-4 h-4" />
                    <span>Keluar dari Demo</span>
                </button>
            </form>
        </section>

        {{-- Preferences & Dietary Restrictions Form --}}
        <section aria-labelledby="preferences-heading" class="porsi-surface p-5 sm:p-7">
            <form action="{{ route('profile.update') }}" method="POST" class="space-y-6" data-loading-form>
                @csrf
                @method('PUT')

                <div>
                    <h2 id="preferences-heading" class="font-display font-bold text-base text-[#26352E]">
                        Anggaran &amp; Jadwal Masak
                    </h2>
                    <p class="text-xs text-[#68766E] mt-0.5">Nilai bawaan ini otomatis terisi saat kamu membuat meal plan baru.</p>

                    <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="budget_amount" class="porsi-label">Batas anggaran (Rp)</label>
                            <input
                                id="budget_amount"
                                name="budget_amount"
                                type="number"
                                inputmode="numeric"
                                min="10000"
                                step="1000"
                                value="{{ old('budget_amount', $preference->budget_amount) }}"
                                required
                                class="porsi-input tabular-nums"
                                @error('budget_amount') aria-invalid="true" aria-describedby="budget-amount-error" @enderror
                            >
                            @error('budget_amount')
                                <p id="budget-amount-error" class="text-xs font-medium text-[#B42318] mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="period_days" class="porsi-label">Periode rencana</label>
                            <select id="period_days" name="period_days" class="porsi-input">
                                @foreach ([3, 5, 7] as $d)
                                    <option value="{{ $d }}" @selected(old('period_days', $preference->period_days) == $d)>{{ $d }} hari</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="servings" class="porsi-label">Jumlah porsi</label>
                            <select id="servings" name="servings" class="porsi-input">
                                @foreach ([1, 2] as $s)
                                    <option value="{{ $s }}" @selected(old('servings', $preference->servings) == $s)>{{ $s }} porsi</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="max_cooking_minutes" class="porsi-label">Maksimal waktu memasak</label>
                            <select id="max_cooking_minutes" name="max_cooking_minutes" class="porsi-input">
                                @foreach ([20, 30, 45, 60] as $m)
                                    <option value="{{ $m }}" @selected(old('max_cooking_minutes', $preference->max_cooking_minutes) == $m)>{{ $m }} menit</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="pt-6 border-t border-[#E8ECE8]">
                    <h3 class="font-display font-bold text-base text-[#26352E]">
                        Preferensi Rasa &amp; Alergi Makanan
                    </h3>
                    <p class="text-xs text-[#68766E] mt-0.5">Pisahkan beberapa pilihan dengan tanda koma.</p>

                    <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="preferences_text" class="porsi-label">Preferensi makanan</label>
                            <input
                                id="preferences_text"
                                name="preferences_text"
                                type="text"
                                value="{{ old('preferences_text', implode(', ', $preference->preferences_json ?? [])) }}"
                                placeholder="Contoh: masakan rumahan, tidak pedas"
                                class="porsi-input"
                            >
                            <p class="text-xs text-[#68766E] mt-1.5">Digunakan sebagai acuan gaya masakan sehari-hari.</p>
                        </div>

                        <div>
                            <label for="allergens_text" class="porsi-label">Alergi atau pantangan ketat</label>
                            <input
                                id="allergens_text"
                                name="allergens_text"
                                type="text"
                                value="{{ old('allergens_text', implode(', ', $preference->allergens_json ?? [])) }}"
                                placeholder="Contoh: kacang, ikan, telur"
                                class="porsi-input"
                            >
                            <p class="text-xs text-[#68766E] mt-1.5">Resep yang mengandung bahan di daftar ini akan otomatis dilewati.</p>
                        </div>
                    </div>
                </div>

                <div class="pt-2 flex items-center gap-3">
                    <button
                        type="submit"
                        data-loading-btn
                        data-loading-text="Menyimpan pengaturan..."
                        class="porsi-btn-primary px-6"
                    >
                        <x-icon name="check" class="w-4 h-4" />
                        <span data-btn-label>Simpan Pengaturan</span>
                    </button>
                </div>
            </form>

            <div class="mt-6 pt-5 border-t border-[#E8ECE8] flex items-start gap-2.5 text-xs text-[#68766E] leading-relaxed">
                <x-icon name="info" class="w-4 h-4 text-[#206B52] mt-0.5" />
                <p>Porsi bukan alat diagnosis maupun nasihat medis. Selalu periksa kembali rincian bahan pada resep jika kamu memiliki alergi berat.</p>
            </div>
        </section>
    </div>
@endsection
