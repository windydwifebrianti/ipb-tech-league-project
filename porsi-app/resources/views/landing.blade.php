<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Porsi | Plan better. Waste less.</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/porsi.css') }}">
    <script defer src="{{ asset('js/porsi.js') }}"></script>
</head>
<body class="min-h-dvh antialiased bg-[#F7F7F2] text-[#26352E] flex flex-col">
    <a href="#main-content" class="skip-link">Langsung ke konten utama</a>

    <header class="w-full max-w-5xl mx-auto px-5 sm:px-8 pt-6 pb-4 flex items-center justify-between gap-4">
        <a href="{{ route('landing') }}" class="inline-flex items-center">
            <img
                src="{{ asset('images/porsi-logo-wordmark.png') }}"
                alt="Porsi"
                width="120"
                height="36"
                fetchpriority="high"
                class="h-8 sm:h-9 w-auto object-contain"
            >
        </a>
        <span class="text-xs sm:text-sm font-medium text-[#55655C]">Plan better. Waste less.</span>
    </header>

    <main id="main-content" tabindex="-1" class="flex-1 w-full max-w-5xl mx-auto px-5 sm:px-8 py-8 sm:py-14 flex items-center">
        <div class="w-full grid grid-cols-1 lg:grid-cols-[1.2fr_0.9fr] gap-10 lg:gap-14 items-start">
            {{-- Left Editorial Introduction --}}
            <div>
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl lg:text-[2.65rem] tracking-tight leading-[1.15] text-[#26352E]">
                    Rencanakan menu kos 5 hari tanpa boros.
                </h1>
                <p class="mt-4 text-base text-[#55655C] leading-relaxed max-w-xl">
                    Porsi menyusun rencana makan harian dan daftar belanja bersih sesuai batas anggaran, alergi makanan, waktu masak, serta bahan yang sudah tersedia di pantry kamu.
                </p>

                <dl class="mt-8 divide-y divide-[#E8ECE8] border-y border-[#E8ECE8] max-w-xl">
                    <div class="py-4 flex items-start gap-3.5">
                        <x-icon name="calendar-days" class="w-5 h-5 text-[#206B52] mt-0.5" />
                        <div>
                            <dt class="font-display font-bold text-sm text-[#26352E]">Jadwal makan terukur</dt>
                            <dd class="text-sm text-[#55655C] mt-0.5">Pilihan menu rumahan dengan durasi masak dan porsi yang cocok untuk rutinitas kuliah.</dd>
                        </div>
                    </div>
                    <div class="py-4 flex items-start gap-3.5">
                        <x-icon name="package" class="w-5 h-5 text-[#206B52] mt-0.5" />
                        <div>
                            <dt class="font-display font-bold text-sm text-[#26352E]">Prioritaskan stok pantry</dt>
                            <dd class="text-sm text-[#55655C] mt-0.5">Bahan yang sudah ada di dapur otomatis dikurangkan dari daftar belanja agar tidak mubazir.</dd>
                        </div>
                    </div>
                    <div class="py-4 flex items-start gap-3.5">
                        <x-icon name="shield-check" class="w-5 h-5 text-[#206B52] mt-0.5" />
                        <div>
                            <dt class="font-display font-bold text-sm text-[#26352E]">Kontrol penuh di tanganmu</dt>
                            <dd class="text-sm text-[#55655C] mt-0.5">Setiap draf yang disusun agen AI harus kamu tinjau dan setujui lebih dulu sebelum disimpan.</dd>
                        </div>
                    </div>
                </dl>
            </div>

            {{-- Right Focused Entry Panel --}}
            <section aria-labelledby="entry-heading" class="porsi-surface p-6 sm:p-8">
                <div class="flex items-center gap-3 pb-5 border-b border-[#E8ECE8]">
                    <img
                        src="{{ asset('images/porsi-logo-mark.png') }}"
                        alt=""
                        width="40"
                        height="43"
                        class="w-10 h-auto object-contain shrink-0"
                    >
                    <div>
                        <h2 id="entry-heading" class="font-display font-bold text-lg text-[#26352E]">Mulai dengan Akun Demo</h2>
                        <p class="text-xs text-[#68766E]">Langsung coba alur perencanaan, pantry, dan daftar belanja.</p>
                    </div>
                </div>

                <div class="mt-5 text-sm text-[#68766E] leading-relaxed">
                    <p>Akun demo sudah dilengkapi contoh anggaran Rp150.000 untuk 5 hari dan stok awal pantry (telur, tempe, beras) agar kamu bisa langsung menguji seluruh fitur.</p>
                </div>

                <div class="mt-6">
                    @auth
                        <a href="{{ route('dashboard') }}" class="porsi-btn-primary w-full py-3 text-sm">
                            <span>Buka Dashboard</span>
                        </a>
                    @else
                        <form action="{{ route('demo.login') }}" method="POST" data-loading-form>
                            @csrf
                            <button
                                type="submit"
                                data-loading-btn
                                data-loading-text="Memasuki akun demo..."
                                class="porsi-btn-primary w-full py-3 text-sm"
                            >
                                <span data-btn-label>Masuk sebagai Demo</span>
                            </button>
                        </form>
                    @endauth
                </div>

                <div class="mt-6 pt-5 border-t border-[#E8ECE8] flex items-start gap-2.5 text-xs text-[#68766E] leading-relaxed">
                    <x-icon name="info" class="w-4 h-4 text-[#206B52] mt-0.5" />
                    <p>
                        <strong class="font-semibold text-[#26352E]">Catatan transparansi:</strong>
                        Data akun demo dan estimasi harga bahan menggunakan dataset simulasi internal. Porsi tidak memproses transaksi pembelian otomatis dan bukan pengganti nasihat medis.
                    </p>
                </div>
            </section>
        </div>
    </main>

    <footer class="w-full max-w-5xl mx-auto px-5 sm:px-8 py-6 border-t border-[#E8ECE8] text-xs text-[#55655C] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <span>Porsi. Plan better. Waste less.</span>
        <span>Perencanaan makan praktis untuk mahasiswa kos.</span>
    </footer>
</body>
</html>
