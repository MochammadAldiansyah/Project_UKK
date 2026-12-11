{{-- Kartu satu pengajuan PKL. Parameter: $kartu --}}
@php
    $badge = [
        'Diterima' => 'bg-[#e6fcee] text-[#00b242]',
        'Ditolak' => 'bg-[#fde6e6] text-[#ee0202]',
        'Dalam Proses' => 'bg-[#e9effd] text-[#2563eb]',
    ][$kartu['status']] ?? 'bg-[#e9effd] text-[#2563eb]';
@endphp

<article class="flex flex-col gap-2 overflow-clip rounded-lg border border-[#e0e7f0] bg-white p-4">
    <div class="flex flex-col gap-[14px] sm:flex-row sm:items-start">
        <div class="flex size-[64px] shrink-0 items-center justify-center overflow-clip rounded-[11px] bg-[#eaf1ff]">
            @if ($kartu['logo'])
                <img src="{{ $kartu['logo'] }}" alt="Logo {{ $kartu['perusahaan'] }}" class="size-full object-cover">
            @else
                <span class="text-lg font-semibold text-[#2563eb]" aria-hidden="true">{{ $kartu['inisial'] }}</span>
            @endif
        </div>
        <div class="flex min-w-0 flex-1 flex-col gap-[3px]">
            <p class="text-[18px] font-bold leading-[23px] text-[#172640]">{{ $kartu['posisi'] }}</p>
            <p class="text-[13px] font-semibold leading-[18px] text-[#34445f]">{{ $kartu['perusahaan'] }}</p>
            <p class="text-xs leading-[17px] text-[#566984]">{{ $kartu['industri'] }}</p>
        </div>
        <span
            class="inline-flex shrink-0 items-center justify-center self-start rounded-lg px-4 py-2 text-xs font-medium leading-4 tracking-[0.12px] {{ $badge }}">{{ $kartu['status'] }}</span>
    </div>

    <div class="h-px w-full bg-[#e9eef5]"></div>

    <div class="grid grid-cols-1 gap-x-2 gap-y-[10px] sm:grid-cols-3">
        <div class="flex flex-col gap-[10px]">
            @foreach ([['Posisi PKL', $kartu['posisi']], ['Tempat Kerja', $kartu['mode']]] as [$label, $nilai])
                <div class="flex flex-col gap-[2px]">
                    <dt class="text-xs font-medium leading-4 text-[#566984]">{{ $label }}</dt>
                    <dd class="text-[13px] font-semibold leading-[19px] text-[#172640]">{{ $nilai }}</dd>
                </div>
            @endforeach
        </div>
        <div class="flex flex-col gap-[10px]">
            @foreach ([['Lokasi PKL', $kartu['lokasi']], ['Kompetensi Keahlian', $kartu['jurusan']]] as [$label, $nilai])
                <div class="flex flex-col gap-[2px]">
                    <dt class="text-xs font-medium leading-4 text-[#566984]">{{ $label }}</dt>
                    <dd class="text-[13px] font-semibold leading-[19px] text-[#172640]">{{ $nilai }}</dd>
                </div>
            @endforeach
        </div>
        <div class="flex flex-col gap-[2px]">
            <dt class="text-xs font-medium leading-4 text-[#566984]">Tanggal Pengajuan</dt>
            <dd class="text-[13px] font-semibold leading-[19px] text-[#172640]">{{ $kartu['tanggal'] }}</dd>
        </div>
    </div>

    @if ($kartu['status'] === 'Ditolak' && ! empty($kartu['catatan_perusahaan']))
        <p class="rounded-lg bg-[#fde6e6] px-3 py-2 text-xs leading-[17px] text-[#6b0101]">
            Alasan penolakan: {{ $kartu['catatan_perusahaan'] }}
        </p>
    @endif
</article>