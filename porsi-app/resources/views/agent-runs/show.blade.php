@extends('layouts.app')

@section('title', 'Proses AI Meal Planner | Porsi')
@section('crumb', 'Hasil Penyusunan AI')

@section('content')
    <div class="mb-4">
        <a href="{{ route('meal-plans.index') }}" class="inline-flex items-center gap-1.5 min-h-[44px] text-sm font-medium text-[#55655C] hover:text-[#206B52]">
            <x-icon name="arrow-left" class="w-4 h-4" />
            <span>Kembali ke Daftar Meal Plan</span>
        </a>
    </div>

    <header class="mb-6 md:mb-8">
        <h1 class="font-display font-extrabold text-2xl sm:text-3xl tracking-tight text-[#26352E]">
            @if ($run->status === 'completed')
                Draf Menu Siap Ditinjau
            @elseif ($run->status === 'failed')
                Penyusunan Menu Belum Berhasil
            @else
                Sedang Menyusun Rencana Makan
            @endif
        </h1>
        <p class="text-sm text-[#55655C] mt-1">
            Ringkasan langkah kerja agen Porsi saat membaca preferensi, stok pantry, dan katalog resep.
        </p>
    </header>

    @if ($run->status === 'failed')
        <section aria-labelledby="error-heading" class="porsi-surface border-[#F5C2BE] p-5 sm:p-6 mb-6">
            <div class="flex items-start gap-3">
                <x-icon name="alert-circle" class="w-5 h-5 text-[#B42318] mt-0.5" />
                <div class="min-w-0 flex-1">
                    <h2 id="error-heading" class="font-display font-bold text-base text-[#B42318]">
                        Proses gagal ({{ $run->error_code ?? 'ERROR' }})
                    </h2>
                    <p class="text-sm text-[#26352E] mt-1 leading-relaxed">{{ $run->error_message }}</p>
                    <p class="text-xs text-[#68766E] mt-2">
                        Porsi tidak membuat draf palsu saat layanan AI mengalami kendala. Silakan periksa pengaturan lalu coba kembali.
                    </p>
                    <div class="mt-4">
                        <a href="{{ route('meal-plans.create') }}" class="porsi-btn-primary">
                            <x-icon name="refresh-cw" class="w-4 h-4" />
                            <span>Coba Susun Lagi</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    @elseif ($run->status === 'completed' && $run->draft)
        <section aria-labelledby="ready-heading" class="rounded-xl bg-[#206B52] text-white p-5 sm:p-6 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#E7F0EA]">
                    <x-icon name="check-circle-2" class="w-4 h-4" />
                    <span>Selesai diproses</span>
                </div>
                <h2 id="ready-heading" class="font-display font-bold text-lg text-white mt-1">
                    Draf Meal Plan v{{ $run->draft->version }} menunggu persetujuanmu
                </h2>
                <p class="text-xs sm:text-sm text-[#E7F0EA] mt-1">
                    Belum ada rencana final yang disimpan sebelum kamu meninjau dan menyetujui draf ini.
                </p>
            </div>
            <a
                href="{{ route('meal-plan-drafts.show', $run->draft) }}"
                class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2.5 rounded-lg bg-white text-[#206B52] font-semibold text-sm hover:bg-[#E7F0EA] shrink-0 transition-colors"
            >
                <span>Periksa &amp; Setujui Draf</span>
            </a>
        </section>
    @endif

    <div class="space-y-6">
        {{-- Workflow Steps --}}
        <section aria-labelledby="steps-heading" class="porsi-surface p-5 sm:p-6">
            <div class="flex items-center justify-between gap-2 pb-4 border-b border-[#E8ECE8]">
                <h2 id="steps-heading" class="font-display font-bold text-base text-[#26352E]">Tahapan Penyusunan</h2>
                <span class="px-2.5 py-1 rounded-md text-xs font-semibold {{ $run->status === 'completed' ? 'bg-[#E7F0EA] text-[#206B52]' : ($run->status === 'failed' ? 'bg-[#FEF3F2] text-[#B42318]' : 'bg-[#FFF8EB] text-[#8A5300]') }}">
                    {{ $run->status === 'completed' ? 'Selesai' : ($run->status === 'failed' ? 'Gagal' : 'Berjalan') }}
                </span>
            </div>

            <ol class="mt-4 divide-y divide-[#E8ECE8]">
                @foreach ($run->steps_json ?? [] as $idx => $step)
                    @php
                        $st = $step['status'] ?? 'pending';
                        $stLabel = match ($st) {
                            'succeeded' => 'Selesai',
                            'failed' => 'Gagal',
                            default => 'Menunggu',
                        };
                    @endphp
                    <li class="py-3 flex items-center gap-3">
                        <span class="w-7 h-7 rounded-full grid place-items-center text-xs font-bold shrink-0 {{ $st === 'succeeded' ? 'bg-[#E7F0EA] text-[#206B52]' : ($st === 'failed' ? 'bg-[#FEF3F2] text-[#B42318]' : 'bg-[#F7F7F2] border border-[#7E8E85] text-[#26352E]') }}">
                            @if ($st === 'succeeded')
                                <x-icon name="check" class="w-3.5 h-3.5" />
                            @elseif ($st === 'failed')
                                <x-icon name="x" class="w-3.5 h-3.5" />
                            @else
                                {{ $idx + 1 }}
                            @endif
                        </span>
                        <span class="flex-1 text-sm font-medium text-[#26352E]">{{ $step['label'] }}</span>
                        <span class="text-xs font-medium text-[#68766E]">{{ $stLabel }}</span>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Collapsible Technical Trace (keeps transparency accessible without cluttering student flow) --}}
        <section class="porsi-surface">
            <details class="group">
                <summary class="px-5 sm:px-6 py-4 flex items-center justify-between gap-3 min-h-[44px]">
                    <div class="flex items-center gap-2 text-sm font-semibold text-[#26352E]">
                        <x-icon name="file-text" class="w-4 h-4 text-[#206B52]" />
                        <span>Detail proses &amp; audit pemanggilan alat ({{ $run->toolCalls->count() }})</span>
                    </div>
                    <x-icon name="chevron-down" class="w-4 h-4 text-[#68766E] transition-transform porsi-chevron" />
                </summary>
                <div class="px-5 sm:px-6 pb-5 pt-2 border-t border-[#E8ECE8] space-y-3">
                    <p class="text-xs text-[#68766E]">
                        ID Eksekusi: <code class="px-1.5 py-0.5 rounded bg-[#F7F7F2] text-[#26352E]">{{ $run->run_uuid }}</code>
                        · Provider: <strong class="text-[#26352E]">{{ $run->provider }}</strong>
                        @if ($run->model_id) ({{ $run->model_id }}) @endif
                    </p>

                    @if ($run->toolCalls->isEmpty())
                        <p class="text-xs text-[#68766E] py-2">Belum ada pemanggilan alat yang tercatat pada sesi ini.</p>
                    @else
                        <ul class="divide-y divide-[#E8ECE8] text-xs">
                            @foreach ($run->toolCalls as $tc)
                                <li class="py-2.5 flex items-center justify-between gap-3">
                                    <div>
                                        <span class="font-mono font-semibold text-[#206B52]">{{ $tc->tool_name }}</span>
                                        <div class="text-[#68766E] mt-0.5 tabular-nums">
                                            {{ $tc->started_at?->format('H:i:s') }} sampai {{ $tc->finished_at?->format('H:i:s') }}
                                        </div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-md font-semibold {{ $tc->status === 'succeeded' ? 'bg-[#E7F0EA] text-[#206B52]' : 'bg-[#FEF3F2] text-[#B42318]' }}">
                                        {{ $tc->status }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </details>
        </section>
    </div>
@endsection
