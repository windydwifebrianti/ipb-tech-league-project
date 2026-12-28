@extends('layouts.app')

@section('title', 'Periksa Draf Meal Plan — Porsi')
@section('crumb', 'Review Draf v' . $draft->version)

@section('content')
    <div class="mb-5">
        <div class="text-[11px] uppercase tracking-widest text-[#23664F] font-extrabold">Review sebelum finalisasi · Versi {{ $draft->version }}</div>
        <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight mt-1">Periksa Draf Meal Plan</h1>
        <p class="text-sm text-[#68756D] mt-1">Tinjau menu harian, penggunaan stok pantry, kebutuhan belanja, serta sumber & status harga sebelum menyetujui.</p>
    </div>

    @if ($draft->status === 'awaiting_approval')
        <div class="p-4 rounded-xl bg-[#F0F5F0] border border-[#DCE9DF] text-[#202923] text-sm mb-6 flex items-start gap-3">
            <span class="text-lg">🛡️</span>
            <div>
                <div class="font-extrabold">Draf — belum disimpan sebagai rencana final.</div>
                <p class="text-xs text-[#43634F] mt-0.5">Persetujuanmu diperlukan sebelum Porsi membuat meal plan dan grocery list final. Model AI tidak memiliki akses finalisasi.</p>
            </div>
        </div>
    @elseif ($draft->status === 'committed' && $draft->mealPlan)
        <div class="p-4 rounded-xl bg-[#E8F2EC] border border-[#C6E0D0] text-[#174B3A] text-sm mb-6 flex items-center justify-between">
            <div><strong>✓ Draf ini sudah disetujui dan difinalisasi.</strong></div>
            <a href="{{ route('meal-plans.show', $draft->mealPlan) }}" class="btn-primary px-4 py-2 text-xs font-bold">Lihat Meal Plan Final →</a>
        </div>
    @else
        <div class="p-4 rounded-xl bg-[#FFF0EE] border border-[#F3C6C1] text-[#B94C43] text-sm mb-6">
            Status draf ini adalah <strong>{{ $draft->status }}</strong> dan tidak lagi menunggu persetujuan.
        </div>
    @endif

    @if (! empty($draft->warnings_json))
        <div class="p-4 rounded-xl bg-[#FFF7E7] border border-[#F4E4BD] text-[#79591D] text-xs mb-6 space-y-1">
            <div class="font-bold">Peringatan & Catatan Data:</div>
            <ul class="list-disc list-inside">
                @foreach ($draft->warnings_json as $warn)
                    <li>{{ $warn }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-[1fr_340px] gap-6 items-start">
        <div class="space-y-5">
            <div class="porsi-card p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-extrabold text-base">Menu {{ $draft->items->count() }} Hari</h2>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-[#EDF3EE] text-[#23664F]">Versi {{ $draft->version }}</span>
                </div>

                @if (! empty($draft->summary_json['rationale']))
                    <p class="text-xs text-[#68756D] bg-[#F6F8F4] p-3 rounded-xl mb-4">{{ $draft->summary_json['rationale'] }}</p>
                @endif

                <div class="space-y-3">
                    @foreach ($draft->items as $item)
                        <div class="border border-[#E3E8E2] rounded-xl p-4">
                            <div class="text-[11px] font-extrabold text-[#23664F] uppercase mb-1.5">Hari {{ $item->day_number }}</div>
                            <div class="flex items-start gap-3">
                                <span class="w-11 h-11 rounded-xl bg-[#F6F1E7] grid place-items-center text-2xl shrink-0">{{ $item->recipe->emoji ?? '🍽️' }}</span>
                                <div class="flex-1">
                                    <div class="font-bold text-sm">{{ $item->recipe->name }}</div>
                                    <div class="text-xs text-[#68756D] mt-0.5">{{ $item->recipe->cooking_minutes }} menit · {{ $item->servings }} porsi · {{ $item->recipe->spice_level === 'none' ? 'Tidak pedas' : ucfirst($item->recipe->spice_level) }}</div>
                                    @if ($item->notes)
                                        <div class="text-xs text-[#43634F] mt-1">{{ $item->notes }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            @if (! empty($draft->summary_json['pantry_used']))
                <div class="porsi-card p-5">
                    <h2 class="font-extrabold text-base mb-3">Bahan yang Diambil dari Pantry</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                        @foreach ($draft->summary_json['pantry_used'] as $used)
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-[#F6F8F4] border border-[#E3E8E2]">
                                <span class="font-bold">{{ $used['emoji'] ?? '🧺' }} {{ $used['name'] }}</span>
                                <span class="text-[#23664F] font-bold">-{{ $used['quantity_used'] }} {{ $used['unit'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($draft->status === 'awaiting_approval')
                <div class="porsi-card p-5">
                    <h2 class="font-extrabold text-base mb-2">Minta Revisi atau Tolak</h2>
                    <p class="text-xs text-[#68756D] mb-3">Revisi akan membuat versi baru (v{{ $draft->version + 1 }}) dan membatalkan persetujuan versi ini.</p>
                    <form action="{{ route('meal-plan-drafts.revise', $draft) }}" method="POST" class="space-y-3">
                        @csrf
                        <input type="text" name="revision_instruction" required placeholder="Contoh: Ganti menu hari ke-3 dengan resep tahu atau tempe" class="w-full border border-[#DCE3DC] rounded-xl px-3.5 py-2.5 text-sm">
                        <div class="flex flex-wrap gap-3">
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#EDF3EE] text-[#23664F] text-xs font-bold cursor-pointer">↻ Ubah Rencana (Buat Revisi)</button>
                        </div>
                    </form>

                    <form action="{{ route('meal-plan-drafts.reject', $draft) }}" method="POST" class="mt-4 pt-4 border-t border-[#EFF1ED]" onsubmit="return confirm('Tolak draf ini? Tidak akan ada meal plan final yang disimpan.')">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#FFF0EE] text-[#B94C43] text-xs font-bold cursor-pointer">Tolak Draf</button>
                    </form>
                </div>
            @endif
        </div>

        <aside class="porsi-card p-5 space-y-4">
            <h2 class="font-extrabold text-base">Ringkasan Anggaran</h2>

            @php
                $remaining = $draft->budget_amount - $draft->estimated_total;
                $pct = $draft->budget_amount > 0 ? min(100, round(($draft->estimated_total / $draft->budget_amount) * 100)) : 0;
            @endphp

            <div class="bg-[#F6F8F4] rounded-xl p-4 space-y-2 text-xs">
                <div class="flex justify-between">
                    <span class="text-[#68756D]">Anggaran</span>
                    <strong>Rp{{ number_format($draft->budget_amount, 0, ',', '.') }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#68756D]">Estimasi belanja</span>
                    <strong>Rp{{ number_format($draft->estimated_total, 0, ',', '.') }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#68756D]">Sisa anggaran</span>
                    <strong class="{{ $remaining >= 0 ? 'text-[#23664F]' : 'text-[#B94C43]' }}">Rp{{ number_format($remaining, 0, ',', '.') }}</strong>
                </div>
                <div class="h-2 bg-[#E3E8E2] rounded-full overflow-hidden mt-2">
                    <div class="h-full bg-[#23664F]" style="width: {{ $pct }}%"></div>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-2">
                    <h3 class="font-extrabold text-sm">Perlu Dibeli</h3>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#FFF5DF] text-[#8B641A]">{{ strtoupper($draft->price_data_status) }}</span>
                </div>
                <div class="divide-y divide-[#EFF1ED] text-xs">
                    @foreach ($draft->grocery_breakdown_json ?? [] as $item)
                        <div class="py-2.5 flex items-start justify-between gap-2">
                            <div>
                                <div class="font-bold">{{ $item['emoji'] ?? '🛒' }} {{ $item['name'] }}</div>
                                <div class="text-[#68756D]">{{ $item['net_quantity'] }} {{ $item['unit'] }} · <span class="uppercase">{{ $item['price_status'] }}</span></div>
                            </div>
                            <div class="font-extrabold whitespace-nowrap">
                                @if ($item['estimated_price'] !== null)
                                    Rp{{ number_format($item['estimated_price'], 0, ',', '.') }}
                                @else
                                    <span class="text-[#B94C43]">Missing</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($draft->status === 'awaiting_approval')
                <div x-data="{ confirmOpen: false }">
                    <button type="button" @click="confirmOpen = true" class="btn-primary w-full py-3 text-sm font-bold cursor-pointer">
                        ✓ Setujui dan Simpan
                    </button>
                    <p class="text-[11px] text-[#68756D] mt-2">Aksi ini hanya menyimpan meal plan & grocery list internal, bukan melakukan pembelian.</p>

                    <div x-show="confirmOpen" x-cloak class="fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
                        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
                            <h3 class="font-extrabold text-lg">Konfirmasi Persetujuan</h3>
                            <p class="text-sm text-[#68756D] mt-2">
                                Kamu akan menyetujui <strong>Draf v{{ $draft->version }}</strong> dengan estimasi belanja <strong>Rp{{ number_format($draft->estimated_total, 0, ',', '.') }}</strong> sebagai rencana final.
                            </p>
                            <div class="mt-5 flex justify-end gap-3">
                                <button type="button" @click="confirmOpen = false" class="px-4 py-2 rounded-xl border border-[#E3E8E2] text-xs font-bold cursor-pointer">Batal</button>
                                <form action="{{ route('meal-plan-drafts.approve', $draft) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="version" value="{{ $draft->version }}">
                                    <button type="submit" class="btn-primary px-4 py-2 text-xs font-bold cursor-pointer">Ya, Setujui & Simpan</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </aside>
    </div>
@endsection
