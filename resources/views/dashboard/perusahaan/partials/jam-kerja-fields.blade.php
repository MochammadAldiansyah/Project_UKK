{{--
    Hari Kerja checkboxes + the four time fields.

    Shared by the "Edit Jam Kerja" modal and the unit detail page so the two
    stay pixel-identical.

    Props:
    - $jamKerja  : [['label' => ..., 'nilai' => ..., 'name' => ...], ...]
    - $hariKerja : [['nama' => ..., 'aktif' => bool], ...]
    - $editable  : saat true, field menjadi input yang dapat diubah (dipakai modal)
--}}
@php
    $editable = $editable ?? false;
    $jamKerja = $jamKerja ?? [
        ['label' => 'Jam Masuk', 'nilai' => '07:00', 'name' => 'jam_masuk_mulai'],
        ['label' => 'Jam Pulang', 'nilai' => '15:00', 'name' => 'jam_pulang'],
        ['label' => 'Istirahat Mulai', 'nilai' => '12:00', 'name' => 'istirahat_mulai'],
        ['label' => 'Istirahat Selesai', 'nilai' => '13:00', 'name' => 'istirahat_selesai'],
    ];

    $hariKerja = $hariKerja ?? [
        ['nama' => 'Senin', 'aktif' => true],
        ['nama' => 'Selasa', 'aktif' => true],
        ['nama' => 'Rabu', 'aktif' => true],
        ['nama' => 'Kamis', 'aktif' => true],
        ['nama' => 'Jumat', 'aktif' => true],
        ['nama' => 'Sabtu', 'aktif' => false],
        ['nama' => 'Minggu', 'aktif' => false],
    ];
@endphp

<div class="flex flex-col gap-4">
    <p class="text-base font-medium leading-[19px] text-[#3d444e]">Hari Kerja</p>
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-7">
        @foreach ($hariKerja as $hari)
            <label class="flex items-center gap-2">
                {{-- Styled by the .jam-kerja-hari rule in public/assets/css/style.css:
                     a native checkbox with the design's 27px blue tick. --}}
                <input type="checkbox" class="jam-kerja-hari" data-hari-kerja value="{{ $hari['nama'] }}"
                    @checked($hari['aktif'])>
                <span class="text-base text-[#667182]">{{ $hari['nama'] }}</span>
            </label>
        @endforeach
    </div>
</div>

<div class="grid grid-cols-1 gap-x-3.5 gap-y-4 md:grid-cols-2">
    @foreach ($jamKerja as $jam)
        <div class="flex flex-col gap-4">
            <p class="text-base font-medium leading-[19px] text-[#3d444e]">{{ $jam['label'] }}</p>
            <div class="relative">
                @if ($editable)
                    <input type="time" data-jam-field="{{ $jam['name'] ?? '' }}" value="{{ $jam['nilai'] === '-' ? '' : $jam['nilai'] }}"
                        class="h-10 w-full rounded-lg border border-[#8897ad] bg-white pl-2 pr-9 text-sm tracking-[0.14px] text-[#3d444e] focus:border-[#2563eb] focus:ring-0 focus:outline-none"
                        aria-label="{{ $jam['label'] }}">
                @else
                    <input type="text" value="{{ $jam['nilai'] }}" readonly
                        class="h-10 w-full rounded-lg border border-[#8897ad] bg-white pl-2 pr-9 text-sm tracking-[0.14px] text-[#667182] focus:border-[#2563eb] focus:ring-0 focus:outline-none"
                        aria-label="{{ $jam['label'] }}">
                @endif
                <img src="{{ asset('assets/image/perusahaan/icon-chevrons-up-down.svg') }}" alt=""
                    class="pointer-events-none absolute inset-y-0 right-[9px] my-auto size-5" width="20"
                    height="20">
            </div>
        </div>
    @endforeach
</div>