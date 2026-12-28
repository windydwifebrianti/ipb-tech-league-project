<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Porsi — Asisten Perencanaan Makan & Belanja</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#F7F7F1] text-[#202923] flex flex-col justify-center items-center px-4 py-10 font-sans">
    <div class="max-w-lg w-full bg-white border border-[#E3E8E2] rounded-2xl p-8 shadow-lg">
        <div class="flex items-center gap-3 mb-6">
            <div class="w-12 h-12 rounded-2xl bg-[#23664F] text-white grid place-items-center text-2xl font-extrabold">P</div>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight">porsi</h1>
                <p class="text-xs text-[#68756D]">Plan better. Waste less.</p>
            </div>
        </div>

        <h2 class="text-xl font-bold mb-2">Rencanakan menu kos 5 hari tanpa boros.</h2>
        <p class="text-sm text-[#68756D] leading-relaxed mb-6">
            Porsi membantu menyusun draf meal plan dan daftar belanja berdasarkan anggaran, pantangan/alergi, serta stok bahan yang sudah kamu miliki di pantry.
        </p>

        <div class="bg-[#FFF7E7] border border-[#F4E4BD] rounded-xl p-3.5 text-xs text-[#79591D] mb-6 space-y-1">
            <div class="font-bold">Catatan Transparansi MVP</div>
            <p>Akun demo menggunakan data sintetis dan dataset harga simulasi. Porsi tidak melakukan checkout atau pembayaran otomatis, serta tidak memberikan nasihat medis.</p>
        </div>

        @auth
            <a href="{{ route('dashboard') }}" class="block w-full text-center bg-[#23664F] hover:bg-[#174B3A] text-white font-bold py-3 px-4 rounded-xl transition">
                Buka Dashboard →
            </a>
        @else
            <form action="{{ route('demo.login') }}" method="POST">
                @csrf
                <button type="submit" class="w-full bg-[#23664F] hover:bg-[#174B3A] text-white font-bold py-3 px-4 rounded-xl transition cursor-pointer">
                    Masuk sebagai Demo
                </button>
            </form>
        @endauth
    </div>
</body>
</html>
