@extends('layouts.app')

@section('title', 'Agent Activity — Porsi')
@section('crumb', 'Agent Activity')

@section('content')
    <div class="mb-6">
        <div class="text-[11px] uppercase tracking-widest text-[#23664F] font-extrabold">Agent Activity Log</div>
        <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight mt-1">
            @if ($run->status === 'completed')
                Perencanaan Selesai
            @elseif ($run->status === 'failed')
                Perencanaan Gagal
            @else
                Porsi Sedang Bekerja
            @endif
        </h1>
        <p class="text-sm text-[#68756D] mt-1">Run ID: <code class="bg-white px-2 py-0.5 rounded border border-[#E3E8E2] text-xs">{{ $run->run_uuid }}</code> · Provider: <strong>{{ $run->provider }}</strong> @if($run->model_id) ({{ $run->model_id }}) @endif</p>
    </div>

    @if ($run->status === 'failed')
        <div class="porsi-card p-6 border-l-4 border-l-[#B94C43] mb-6">
            <div class="flex items-start gap-3">
                <span class="text-2xl">⚠️</span>
                <div class="flex-1">
                    <h2 class="font-extrabold text-base text-[#B94C43]">Eksekusi Agen Gagal ({{ $run->error_code ?? 'ERROR' }})</h2>
                    <p class="text-sm text-[#202923] mt-1">{{ $run->error_message }}</p>
                    <p class="text-xs text-[#68756D] mt-2">Sesuai aturan Porsi, sistem tidak membuat draf palsu ketika provider AI gagal atau belum dikonfigurasi.</p>
                    <div class="mt-4 flex gap-3">
                        <a href="{{ route('meal-plans.create') }}" class="btn-primary px-4 py-2 text-xs font-bold">↻ Coba Lagi</a>
                    </div>
                </div>
            </div>
        </div>
    @elseif ($run->status === 'completed' && $run->draft)
        <div class="porsi-card p-5 bg-[#E8F2EC] border-[#C6E0D0] mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="font-extrabold text-[#174B3A]">✓ Draf Meal Plan v{{ $run->draft->version }} Siap Ditinjau</div>
                <p class="text-xs text-[#23664F] mt-0.5">Draf berstatus <code>awaiting_approval</code>. Belum ada rencana final yang disimpan sebelum persetujuanmu.</p>
            </div>
            <a href="{{ route('meal-plan-drafts.show', $run->draft) }}" class="btn-primary px-5 py-2.5 text-sm font-bold whitespace-nowrap">
                Periksa & Setujui Draf →
            </a>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="porsi-card p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-extrabold text-base">Tahapan Workflow</h2>
                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $run->status === 'completed' ? 'bg-[#E8F2EC] text-[#23664F]' : ($run->status === 'failed' ? 'bg-[#FFF0EE] text-[#B94C43]' : 'bg-[#FFF5DF] text-[#8B641A]') }}">
                    {{ ucfirst($run->status) }}
                </span>
            </div>

            <div class="space-y-3">
                @foreach ($run->steps_json ?? [] as $idx => $step)
                    @php
                        $st = $step['status'] ?? 'pending';
                    @endphp
                    <div class="flex items-center gap-3">
                        <span class="w-7 h-7 rounded-full grid place-items-center text-xs font-bold {{ $st === 'succeeded' ? 'bg-[#E4F2E9] text-[#23664F]' : ($st === 'failed' ? 'bg-[#FFF0EE] text-[#B94C43]' : 'bg-[#EFF2EF] text-[#829087]') }}">
                            {{ $st === 'succeeded' ? '✓' : ($st === 'failed' ? '!' : $idx + 1) }}
                        </span>
                        <div class="flex-1 text-sm font-semibold">{{ $step['label'] }}</div>
                        <span class="text-[11px] text-[#68756D]">{{ $st }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="porsi-card p-5">
            <h2 class="font-extrabold text-base mb-4">Audit Log Tool Calls ({{ $run->toolCalls->count() }})</h2>
            @forelse ($run->toolCalls as $tc)
                <div class="border border-[#E3E8E2] rounded-xl p-3 mb-2.5 text-xs">
                    <div class="flex items-center justify-between font-bold">
                        <span class="font-mono text-[#23664F]">{{ $tc->tool_name }}</span>
                        <span class="px-2 py-0.5 rounded-full {{ $tc->status === 'succeeded' ? 'bg-[#E8F2EC] text-[#23664F]' : 'bg-[#FFF0EE] text-[#B94C43]' }}">{{ $tc->status }}</span>
                    </div>
                    <div class="text-[#68756D] mt-1">
                        Waktu: {{ $tc->started_at?->format('H:i:s') }} – {{ $tc->finished_at?->format('H:i:s') }}
                    </div>
                </div>
            @empty
                <div class="text-sm text-[#68756D] py-6 text-center">Belum ada tool call yang dieksekusi pada run ini.</div>
            @endforelse
        </div>
    </div>
@endsection
