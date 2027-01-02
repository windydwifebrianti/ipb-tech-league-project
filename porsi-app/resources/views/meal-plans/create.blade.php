@extends('layouts.app')

@section('title', 'Buat Meal Plan | Porsi')
@section('crumb', 'Buat Meal Plan')

@section('content')
    <div class="mb-4">
        <a href="{{ route('meal-plans.index') }}" class="inline-flex items-center gap-1.5 min-h-[44px] text-sm font-medium text-[#55655C] hover:text-[#206B52]">
            <x-icon name="arrow-left" class="w-4 h-4" />
            <span>Kembali ke Meal Plan</span>
        </a>
    </div>

    <header class="mb-6 md:mb-8">
        <h1 class="font-display font-extrabold text-2xl sm:text-3xl tracking-tight text-[#26352E]">
            Buat Meal Plan dengan AI
        </h1>
        <p class="text-sm text-[#55655C] mt-1 max-w-2xl">
            Atur anggaran dan preferensi masak untuk rencana ini. Porsi akan menyusun draf menu harian serta menghitung kebutuhan belanja bersih dari stok pantry kamu.
        </p>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-[1.45fr_0.85fr] gap-6 items-start">
        {{-- Planning Brief Form --}}
        <section aria-labelledby="planner-form-heading" class="porsi-surface p-5 sm:p-7">
            <h2 id="planner-form-heading" class="font-display font-bold text-base text-[#26352E] pb-4 border-b border-[#E8ECE8]">
                Parameter Perencanaan
            </h2>

            <form action="{{ route('meal-plans.agent-runs.store') }}" method="POST" class="mt-5 space-y-5" data-loading-form>
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="budget_amount" class="porsi-label">Anggaran maksimal (Rp)</label>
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
                            @error('budget_amount') aria-invalid="true" aria-describedby="budget-error" @enderror
                        >
                        @error('budget_amount')
                            <p id="budget-error" class="text-xs font-medium text-[#B42318] mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="period_days" class="porsi-label">Durasi rencana</label>
                        <select id="period_days" name="period_days" class="porsi-input">
                            @foreach ([3, 5, 7] as $d)
                                <option value="{{ $d }}" @selected(old('period_days', $preference->period_days) == $d)>{{ $d }} hari</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="servings" class="porsi-label">Jumlah porsi per makan</label>
                        <select id="servings" name="servings" class="porsi-input">
                            @foreach ([1, 2] as $s)
                                <option value="{{ $s }}" @selected(old('servings', $preference->servings) == $s)>{{ $s }} porsi</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="max_cooking_minutes" class="porsi-label">Batas waktu memasak</label>
                        <select id="max_cooking_minutes" name="max_cooking_minutes" class="porsi-input">
                            @foreach ([20, 30, 45, 60] as $m)
                                <option value="{{ $m }}" @selected(old('max_cooking_minutes', $preference->max_cooking_minutes) == $m)>Maksimal {{ $m }} menit</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pt-1">
                    <label for="avoid_spicy" class="inline-flex items-center gap-3 min-h-[44px] text-sm font-medium text-[#26352E]">
                        <input
                            id="avoid_spicy"
                            type="checkbox"
                            name="avoid_spicy"
                            value="1"
                            @checked(old('avoid_spicy', true))
                            class="w-5 h-5 rounded border-[#7E8E85] accent-[#206B52]"
                        >
                        <span>Hindari makanan pedas</span>
                    </label>
                </div>

                <div>
                    <label for="instruction" class="porsi-label">Catatan atau permintaan khusus</label>
                    <textarea
                        id="instruction"
                        name="instruction"
                        rows="4"
                        required
                        aria-describedby="instruction-help"
                        class="porsi-input leading-relaxed"
                    >{{ old('instruction', 'Buat menu utama untuk 5 hari, satu porsi, maksimal Rp150.000. Gunakan telur, tempe, dan beras yang sudah saya punya. Hindari makanan pedas dan pilih resep dengan waktu masak maksimal 30 menit.') }}</textarea>
                    <p id="instruction-help" class="text-xs text-[#68766E] mt-1.5">
                        Tulis preferensi menu atau bahan yang ingin diprioritaskan. Untuk alergi makanan, atur di halaman <a href="{{ route('profile.edit') }}" class="font-semibold text-[#206B52] underline">Profil</a> agar selalu disaring otomatis.
                    </p>
                </div>

                <div class="pt-2">
                    <button
                        type="submit"
                        data-loading-btn
                        data-loading-text="Menyusun draf menu dan menghitung anggaran..."
                        class="porsi-btn-primary w-full py-3 text-sm"
                    >
                        <x-icon name="chef-hat" class="w-4 h-4" />
                        <span data-btn-label>Susun Draf Meal Plan dengan AI</span>
                    </button>
                </div>
            </form>
        </section>

        {{-- Context Guardrails Summary --}}
        <aside aria-labelledby="context-heading" class="porsi-surface p-5 sm:p-6 space-y-5">
            <div class="pb-4 border-b border-[#E8ECE8]">
                <h2 id="context-heading" class="font-display font-bold text-base text-[#26352E]">
                    Acuan yang Digunakan
                </h2>
                <p class="text-xs text-[#68766E] mt-0.5">Data berikut ikut dibaca saat menyusun menu.</p>
            </div>

            <dl class="divide-y divide-[#E8ECE8] text-sm">
                <div class="pb-4 flex items-start gap-3">
                    <x-icon name="wallet" class="w-4 h-4 text-[#206B52] mt-0.5" />
                    <div class="min-w-0 flex-1">
                        <dt class="font-semibold text-[#26352E]">Anggaran profil</dt>
                        <dd class="text-xs text-[#68766E] mt-0.5 tabular-nums">
                            Rp{{ number_format($preference->budget_amount, 0, ',', '.') }} untuk {{ $preference->period_days }} hari
                        </dd>
                    </div>
                </div>

                <div class="py-4 flex items-start gap-3">
                    <x-icon name="package" class="w-4 h-4 text-[#206B52] mt-0.5" />
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <dt class="font-semibold text-[#26352E]">Stok pantry ({{ $pantryItems->count() }})</dt>
                            <a href="{{ route('pantry.index') }}" class="text-xs font-semibold text-[#206B52] hover:underline">Ubah</a>
                        </div>
                        <dd class="text-xs text-[#68766E] mt-1 leading-relaxed">
                            {{ $pantryItems->isNotEmpty() ? $pantryItems->map(fn($i) => $i->ingredient->name)->implode(', ') : 'Belum ada stok tercatat.' }}
                        </dd>
                    </div>
                </div>

                <div class="pt-4 flex items-start gap-3">
                    <x-icon name="shield-alert" class="w-4 h-4 text-[#206B52] mt-0.5" />
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <dt class="font-semibold text-[#26352E]">Alergi &amp; pantangan</dt>
                            <a href="{{ route('profile.edit') }}" class="text-xs font-semibold text-[#206B52] hover:underline">Atur</a>
                        </div>
                        <dd class="text-xs text-[#68766E] mt-1">
                            {{ ! empty($preference->allergens_json) ? implode(', ', $preference->allergens_json) : 'Tidak ada alergi tercatat.' }}
                        </dd>
                    </div>
                </div>
            </dl>

            <div class="pt-4 border-t border-[#E8ECE8] flex items-start gap-2.5 text-xs text-[#68766E] leading-relaxed">
                <x-icon name="shield-check" class="w-4 h-4 text-[#206B52] mt-0.5" />
                <p>Hasil AI selalu disimpan sebagai draf sementara terlebih dahulu. Tidak ada meal plan final yang dibuat tanpa persetujuanmu.</p>
            </div>
        </aside>
    </div>
@endsection
