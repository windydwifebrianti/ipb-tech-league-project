@extends('layouts.app')

@section('title', 'Grocery List — Porsi')
@section('crumb', 'Grocery List')

@section('content')
    <div class="porsi-card p-10 text-center max-w-lg mx-auto">
        <div class="text-4xl mb-3">🛒</div>
        <h1 class="text-xl font-extrabold">Belum Ada Grocery List</h1>
        <p class="text-sm text-[#68756D] mt-2 mb-5">Grocery list hanya dibuat setelah kamu menyetujui draf meal plan menjadi rencana final.</p>
        <a href="{{ route('meal-plans.create') }}" class="btn-primary inline-block px-5 py-2.5 text-sm font-bold">✳ Buat Meal Plan</a>
    </div>
@endsection
