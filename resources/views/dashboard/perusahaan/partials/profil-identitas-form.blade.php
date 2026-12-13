{{--
    Isi form kartu "Identitas" pada langkah 1 Profil Perusahaan.

    Dipakai bersama oleh halaman penuh (pengisian pertama kali) dan tampilan
    ringkas ketika kartu dibuka lewat tombol pensil, sehingga tidak ada markup
    form yang tertulis dua kali.

    Props:
    - $perusahaan : array data perusahaan dari CompanyProfileService::formatProfile()
    - $opsi       : daftar pilihan (bidang industri berkelompok & ukuran)

    Bidang industri berupa **kolom pencarian berikon** sesuai desain: mengetik
    menyaring daftar berkelompok, dan memilih salah satu barisnya mengisi kolom.
    Nilai akhirnya tetap disimpan di isian tersembunyi `industri`.
--}}
@php
    $gayaLabel = 'text-[13px] font-medium leading-[17px] text-[#3d444e]';
    $gayaInput = 'h-[36px] w-full rounded-[6px] border border-[#94a3b8] bg-white px-3 text-[14px] leading-5 text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:outline-none';
    $gayaSelect = $gayaInput . ' appearance-none bg-[url(' . asset('assets/image/perusahaan/chevron-down.svg') . ')] bg-[length:16px_16px] bg-[right_12px_center] bg-no-repeat pr-9';

    $industriTerpilih = old('industri', $perusahaan['industri']);
    $nilaiDidirikan = old('didirikan', $perusahaan['didirikan']);
    $nilaiUkuran = old('ukuran', $perusahaan['ukuran']);
@endphp

<div class="flex flex-col gap-[18px]">
    {{-- Logo perusahaan: pratinjau bulat + tombol unggah bergaya pill. --}}
    <div class="flex flex-col items-start gap-[10px]">
        @if ($perusahaan['logo'])
            <img data-logo-preview src="{{ $perusahaan['logo'] }}" alt="Logo {{ $perusahaan['nama'] }}"
                class="size-[100px] rounded-full object-cover" width="100" height="100">
        @else
            <span data-logo-preview aria-hidden="true"
                class="flex size-[100px] items-center justify-center rounded-full bg-[#eaf1ff]">
                <img src="{{ asset('assets/image/perusahaan/icon-building.svg') }}" alt="" class="size-[42px]"
                    width="42" height="42">
            </span>
        @endif

        <label for="logo"
            class="inline-flex h-[28px] w-fit cursor-pointer items-center justify-center rounded-full bg-[#2563eb] px-[14px] text-[12px] font-medium leading-4 text-white transition-colors hover:bg-[#1e4fbc]">
            <span data-logo-label>Upload Logo Perusahaan</span>
        </label>
        <input type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/webp" class="sr-only">
        <p data-logo-nama class="hidden text-[12px] leading-4 text-[#667182]"></p>
    </div>

    <div class="grid grid-cols-1 gap-x-5 gap-y-[14px] sm:grid-cols-2">
        <div class="flex flex-col gap-[6px]">
            <label for="nama" class="{{ $gayaLabel }}">Nama Perusahaan</label>
            <input type="text" id="nama" name="nama" value="{{ old('nama', $perusahaan['nama']) }}" maxlength="150"
                placeholder="Tulis nama perusahaan" class="{{ $gayaInput }}">
        </div>

        {{-- Bidang industri: kolom pencarian berikon. --}}
        <div class="flex flex-col gap-[6px]">
            <label for="industri-cari" class="{{ $gayaLabel }}">Bidang Industri</label>
            <div data-industri-picker class="relative">
                <input type="hidden" name="industri" data-industri-value value="{{ $industriTerpilih }}">

                <div class="relative flex items-center">
                    <img src="{{ asset('assets/image/perusahaan/search.svg') }}" alt=""
                        class="pointer-events-none absolute left-3 size-4" width="16" height="16">
                    <input type="search" id="industri-cari" data-industri-cari autocomplete="off"
                        placeholder="Cari bidang industri" value="{{ $industriTerpilih }}"
                        class="{{ $gayaInput }} pl-9">
                </div>

                {{-- Daftar bidang industri, muncul saat kolom difokuskan. --}}
                <div data-industri-panel role="listbox"
                    class="absolute top-[40px] z-20 hidden max-h-[300px] w-full flex-col overflow-hidden rounded-[8px] border border-[#e0e7f0] bg-white shadow-[0px_8px_20px_0px_rgba(15,38,82,0.12)]">
                    <div class="overflow-y-auto p-[6px]">
                        @foreach ($opsi['industri'] as $grup => $daftar)
                            <div data-industri-grup>
                                <p
                                    class="px-[10px] pt-[8px] pb-[4px] text-[11px] font-semibold uppercase leading-4 tracking-[0.4px] text-[#8897ad]">
                                    {{ $grup }}</p>
                                @foreach ($daftar as $industri)
                                    <button type="button" data-industri-opsi data-nilai="{{ $industri }}"
                                        role="option" aria-selected="{{ $industri === $industriTerpilih ? 'true' : 'false' }}"
                                        class="flex w-full cursor-pointer items-center gap-2 rounded-[6px] px-[10px] py-[7px] text-left text-[13px] leading-[18px] transition-colors hover:bg-[#e9effd] {{ $industri === $industriTerpilih ? 'bg-[#e9effd] font-medium text-[#2563eb]' : 'text-[#3d444e]' }}">{{ $industri }}</button>
                                @endforeach
                            </div>
                        @endforeach

                        <p data-industri-kosong
                            class="hidden px-[10px] py-[10px] text-center text-[13px] leading-[18px] text-[#8897ad]">
                            Bidang industri tidak ditemukan.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex flex-col gap-[6px] sm:col-span-2">
            <label for="deskripsi" class="{{ $gayaLabel }}">Deskripsi Perusahaan</label>
            <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="1000"
                placeholder="Tulis deskripsi perusahaan"
                class="w-full resize-none rounded-[6px] border border-[#94a3b8] bg-white px-3 py-2 text-[14px] leading-5 text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:outline-none">{{ old('deskripsi', $perusahaan['deskripsi']) }}</textarea>
        </div>

        <div class="flex flex-col gap-[6px]">
            <label for="didirikan" class="{{ $gayaLabel }}">Tahun Didirikan</label>
            {{-- Tahun apa pun dapat dikirim: yang mengisi adalah perusahaan sendiri,
                 jadi daftar tidak dibatasi rentang tertentu. --}}
            <input type="text" id="didirikan" name="didirikan" inputmode="numeric" maxlength="4"
                value="{{ $nilaiDidirikan }}" placeholder="Pilih Tahun" data-hanya-digit
                class="{{ $gayaInput }}">
        </div>

        <div class="flex flex-col gap-[6px]">
            <label for="ukuran" class="{{ $gayaLabel }}">Ukuran Perusahaan</label>
            <select id="ukuran" name="ukuran"
                class="{{ $gayaSelect }} {{ $nilaiUkuran ? 'text-[#3d444e]' : 'text-[#8897ad]' }}">
                <option value="" disabled @selected(! $nilaiUkuran)>Pilih Jumlah Karyawan</option>
                @foreach ($opsi['ukuran'] as $ukuran)
                    <option value="{{ $ukuran }}" @selected($nilaiUkuran === $ukuran)>{{ $ukuran }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>