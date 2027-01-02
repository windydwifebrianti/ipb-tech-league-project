@extends('layouts.app')

@section('title', 'Grocery List | Porsi')
@section('crumb', 'Grocery List')

@section('content')
    <section class="porsi-surface p-8 sm:p-12 text-center max-w-lg mx-auto mt-4">
        <div class="w-12 h-12 rounded-full bg-[#E7F0EA] text-[#206B52] grid place-items-center mx-auto mb-4">
            <x-icon name="shopping-basket" class="w-6 h-6" />
        </div>
        <h1 class="font-display font-bold text-xl text-[#26352E]">Belum Ada Grocery List</h1>
        <p class="text-sm text-[#68766E] mt-2 leading-relaxed">
            Daftar belanja dibuat otomatis setelah kamu menyetujui draf meal plan menjadi rencana final.
        </p>
        <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('meal-plans.create') }}" class="porsi-btn-primary">
                <x-icon name="chef-hat" class="w-4 h-4" />
                <span>Buat Meal Plan dengan AI</span>
            </a>
            <a href="{{ route('meal-plans.index') }}" class="porsi-btn-secondary">
                <span>Lihat Riwayat Draf</span>
            </a>
        </div>
    </section>
@endsection
