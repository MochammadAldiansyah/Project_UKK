{{--
    Tampilan ringkas kartu "Identitas".

    Props:
    - $perusahaan : data perusahaan dari CompanyProfileService::formatProfile()
--}}
<div class="flex flex-col gap-[18px]">
    {{-- Logo 100x100 bulat, dengan placeholder gedung seperti pada form. --}}
    @if ($perusahaan['logo'])
        <img src="{{ $perusahaan['logo'] }}" alt="Logo {{ $perusahaan['nama'] }}"
            class="size-[100px] rounded-full border border-[#e9eef5] object-cover" width="100" height="100">
    @else
        <span aria-hidden="true" class="flex size-[100px] items-center justify-center rounded-full bg-[#eaf1ff]">
            <img src="{{ asset('assets/image/perusahaan/icon-building.svg') }}" alt="" class="size-[42px]"
                width="42" height="42">
        </span>
    @endif

    <dl class="grid grid-cols-1 gap-x-6 gap-y-[14px] sm:grid-cols-2">
        <x-profil-nilai label="Nama Perusahaan" :nilai="$perusahaan['nama']" />
        <x-profil-nilai label="Bidang Industri" :nilai="$perusahaan['industri']" />
        <x-profil-nilai label="Deskripsi Perusahaan" :nilai="$perusahaan['deskripsi']" penuh />
        <x-profil-nilai label="Tahun Didirikan" :nilai="$perusahaan['didirikan']" />
        <x-profil-nilai label="Ukuran Perusahaan" :nilai="$perusahaan['ukuran']" />
    </dl>
</div>