{{--
    Daftar hari kerja (checkbox) + empat field jam.

    Dipakai bersama oleh halaman detail unit dan kedua popup (jam kerja perusahaan
    & edit unit) supaya tampilannya identik. Daftar field didefinisikan di sini
    sebagai satu sumber, sehingga pemanggil cukup mengirim nilainya.

    Props:
    - $editable        : true = field dapat diubah (dipakai popup), false = read-only
    - $nilai           : array keyed nama field, mis. ['jam_masuk_mulai' => '07:00']
    - $hariKerjaAktif  : daftar nama hari yang dicentang, mis. ['Senin', 'Selasa']

    Tanpa $nilai/$hariKerjaAktif, semua field kosong — nilainya diisi JavaScript
    saat popup dibuka, sehingga tidak ada nilai contoh yang tertulis di markup.
--}}
@php
    use App\Models\Perusahaan;

    $editable = $editable ?? false;
    $nilai = $nilai ?? [];
    $hariKerjaAktif = $hariKerjaAktif ?? [];

    // Label + nama field: urutan dan penamaannya dipakai bersama semua pemanggil.
    $fields = [
        ['label' => 'Jam Masuk', 'name' => 'jam_masuk_mulai'],
        ['label' => 'Jam Pulang', 'name' => 'jam_pulang'],
        ['label' => 'Istirahat Mulai', 'name' => 'istirahat_mulai'],
        ['label' => 'Istirahat Selesai', 'name' => 'istirahat_selesai'],
    ];
@endphp

<div class="flex flex-col gap-4">
    <p class="text-base font-medium leading-[19px] text-[#3d444e]">Hari Kerja</p>
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-7">
        @foreach (Perusahaan::HARI_KERJA_PILIHAN as $namaHari)
            <label class="flex items-center gap-2">
                {{-- Styled by the .jam-kerja-hari rule in public/assets/css/dashboard/perusahaan.css:
                     a native checkbox with the design's 27px blue tick. --}}
                <input type="checkbox" class="jam-kerja-hari" data-hari-kerja value="{{ $namaHari }}"
                    @checked(in_array($namaHari, $hariKerjaAktif, true))>
                <span class="text-base text-[#667182]">{{ $namaHari }}</span>
            </label>
        @endforeach
    </div>
</div>

<div class="grid grid-cols-1 gap-x-3.5 gap-y-4 md:grid-cols-2">
    @foreach ($fields as $field)
        <div class="flex flex-col gap-4">
            <p class="text-base font-medium leading-[19px] text-[#3d444e]">{{ $field['label'] }}</p>
            <div class="relative">
                @if ($editable)
                    {{-- Nilai diisi saat popup dibuka; tipenya time agar browser
                         menyediakan pemilih jam. --}}
                    <input type="time" data-jam-field="{{ $field['name'] }}"
                        value="{{ $nilai[$field['name']] ?? '' }}"
                        class="h-10 w-full rounded-lg border border-[#8897ad] bg-white pl-2 pr-9 text-sm tracking-[0.14px] text-[#3d444e] focus:border-[#2563eb] focus:ring-0 focus:outline-none"
                        aria-label="{{ $field['label'] }}">
                @else
                    <input type="text" value="{{ $nilai[$field['name']] ?? '-' }}" readonly
                        class="h-10 w-full rounded-lg border border-[#8897ad] bg-white pl-2 pr-9 text-sm tracking-[0.14px] text-[#667182] focus:border-[#2563eb] focus:ring-0 focus:outline-none"
                        aria-label="{{ $field['label'] }}">
                @endif
                <img src="{{ asset('assets/image/perusahaan/icon-chevrons-up-down.svg') }}" alt=""
                    class="pointer-events-none absolute inset-y-0 right-[9px] my-auto size-5" width="20"
                    height="20">
            </div>
        </div>
    @endforeach
</div>
