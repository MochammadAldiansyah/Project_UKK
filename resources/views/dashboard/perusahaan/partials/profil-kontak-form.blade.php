{{--
    Isi form kartu "Kontak Dan Alamat" pada Profil Perusahaan.

    Titik perusahaan memakai peta OpenStreetMap (Leaflet) yang benar-benar dapat
    digeser; koordinatnya disalin ke isian latitude/longitude. Tombol
    "Atur titik perusahaan" menampilkan kolom pencarian alamat di bawah peta.

    Kota & Provinsi berupa dropdown berisi saran. Memilih titik pada peta
    mengisi keduanya otomatis lewat pencarian balik (reverse geocoding), dan
    keduanya tetap dapat diubah manual.

    Props:
    - $perusahaan : array data perusahaan dari CompanyProfileService::formatProfile()
    - $opsi       : daftar provinsi & saran kota (WilayahIndonesia)
--}}
@php
    $gayaLabel = 'text-[13px] font-medium leading-[17px] text-[#3d444e]';
    $gayaInput = 'h-[36px] w-full rounded-[6px] border border-[#94a3b8] bg-white px-3 text-[14px] leading-5 text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:outline-none';
    $gayaSelect = $gayaInput . ' appearance-none bg-[url(' . asset('assets/image/perusahaan/chevron-down.svg') . ')] bg-[length:16px_16px] bg-[right_12px_center] bg-no-repeat pr-9';

    $nilaiAlamat = old('alamat', $perusahaan['alamat']);
    $nilaiKota = old('kota', $perusahaan['kota']);
    $nilaiProvinsi = old('provinsi', $perusahaan['provinsi']);
    $nilaiKodePos = old('kode_pos', $perusahaan['kode_pos']);
    $nilaiTelepon = old('telepon', $perusahaan['telepon']);
    $nilaiEmail = old('email', $perusahaan['email']);
    $nilaiSitus = old('situs', $perusahaan['situs']);
@endphp

<div class="flex flex-col gap-[18px]">
    <div class="flex flex-col gap-[6px]">
        <label for="alamat" class="{{ $gayaLabel }}">Alamat Lengkap Perusahaan</label>
        <textarea id="alamat" name="alamat" rows="3" maxlength="500" placeholder="Tulis alamat lengkap perusahaan"
            data-alamat-input
            class="w-full resize-none rounded-[6px] border border-[#94a3b8] bg-white px-3 py-2 text-[14px] leading-5 text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:outline-none">{{ $nilaiAlamat }}</textarea>
    </div>

    {{-- Peta: penanda digeser bebas, atau ketik alamat untuk mencarinya. --}}
    <div class="flex flex-col gap-[6px]">
        <span class="{{ $gayaLabel }}">Titik Perusahaan</span>

        <div data-peta-perusahaan data-latitude="{{ old('latitude', $perusahaan['latitude']) }}"
            data-longitude="{{ old('longitude', $perusahaan['longitude']) }}"
            class="relative h-[240px] w-full overflow-hidden rounded-[8px] border border-[#e0e7f0] bg-[#eef2f7]">
            <div data-peta-kanvas class="absolute inset-0" aria-label="Peta titik perusahaan"></div>

            {{-- Keterangan proses pencarian lokasi. --}}
            <p data-peta-status
                class="absolute left-2 top-2 hidden rounded-[6px] bg-white/90 px-2 py-1 text-[11px] leading-4 text-[#566984]">
            </p>
        </div>

        {{-- Tombol desain: teks biasa dengan ikon target, tanpa bingkai. --}}
        <button type="button" data-peta-tombol
            class="inline-flex w-fit cursor-pointer items-center gap-[6px] text-[12px] font-medium leading-4 text-[#3d444e] transition-colors hover:text-[#2563eb]">
            Atur titik perusahaan
            <img src="{{ asset('assets/image/lowongan/icon-pin.svg') }}" alt="" class="size-[14px]" width="14"
                height="14">
        </button>

        {{-- Kolom pencarian alamat, muncul setelah tombol di atas ditekan. --}}
        <div data-peta-cari-wrap class="hidden items-center gap-2">
            <div class="relative flex flex-1 items-center">
                <img src="{{ asset('assets/image/perusahaan/search.svg') }}" alt=""
                    class="pointer-events-none absolute left-3 size-4" width="16" height="16">
                <input type="search" data-peta-cari placeholder="Cari alamat di peta" autocomplete="off"
                    class="{{ $gayaInput }} pl-9">
            </div>
            <button type="button" data-peta-cari-aksi
                class="inline-flex h-[36px] shrink-0 cursor-pointer items-center rounded-[6px] bg-[#2563eb] px-[14px] text-[12px] font-medium leading-4 text-white transition-colors hover:bg-[#1e4fbc]">Cari</button>
        </div>

        <input type="hidden" name="latitude" data-latitude-input value="{{ old('latitude', $perusahaan['latitude']) }}">
        <input type="hidden" name="longitude" data-longitude-input
            value="{{ old('longitude', $perusahaan['longitude']) }}">
    </div>

    <div class="grid grid-cols-1 gap-x-5 gap-y-[14px] sm:grid-cols-2">
        {{-- Kota: saran sesuai provinsi terpilih, tetap bisa diketik bebas. --}}
        <div class="flex flex-col gap-[6px]">
            <label for="kota" class="{{ $gayaLabel }}">Kota</label>
            <input type="text" id="kota" name="kota" list="daftar-kota" maxlength="100" value="{{ $nilaiKota }}"
                placeholder="Pilih kota" data-kota-input class="{{ $gayaInput }}">
            {{-- Seluruh saran kota dirender sekali beserta provinsinya; JS
                 menyaringnya ketika provinsi berubah. --}}
            <datalist id="daftar-kota" data-kota-datalist>
                @foreach ($opsi['kota'] as $provinsi => $daftarKota)
                    @foreach ($daftarKota as $kota)
                        <option value="{{ $kota }}" data-provinsi="{{ $provinsi }}"></option>
                    @endforeach
                @endforeach
            </datalist>
        </div>

        <div class="flex flex-col gap-[6px]">
            <label for="provinsi" class="{{ $gayaLabel }}">Provinsi</label>
            <select id="provinsi" name="provinsi" data-provinsi-input
                class="{{ $gayaSelect }} {{ $nilaiProvinsi ? 'text-[#3d444e]' : 'text-[#8897ad]' }}">
                <option value="" disabled @selected(! $nilaiProvinsi)>Pilih provinsi</option>
                @foreach ($opsi['provinsi'] as $provinsi)
                    <option value="{{ $provinsi }}" @selected($nilaiProvinsi === $provinsi)>{{ $provinsi }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-col gap-[6px]">
            <label for="kode_pos" class="{{ $gayaLabel }}">Kode Pos</label>
            <input type="text" id="kode_pos" name="kode_pos" inputmode="numeric" maxlength="5"
                value="{{ $nilaiKodePos }}" placeholder="00000" data-kode-pos-input data-hanya-digit
                class="{{ $gayaInput }}">
        </div>

        <div class="flex flex-col gap-[6px]">
            <label for="telepon" class="{{ $gayaLabel }}">Nomor Telepon</label>
            <input type="tel" id="telepon" name="telepon" inputmode="numeric" maxlength="20"
                value="{{ $nilaiTelepon }}" placeholder="08xxx" data-hanya-angka class="{{ $gayaInput }}">
        </div>

        <div class="flex flex-col gap-[6px]">
            <label for="email" class="{{ $gayaLabel }}">Email Perusahaan</label>
            <input type="email" id="email" name="email" maxlength="150" value="{{ $nilaiEmail }}"
                placeholder="Tulis email perusahaan" class="{{ $gayaInput }}">
        </div>

        <div class="flex flex-col gap-[6px]">
            <label for="situs" class="{{ $gayaLabel }}">Link Situs Website (Opsional)</label>
            <input type="text" id="situs" name="situs" maxlength="255" value="{{ $nilaiSitus }}"
                placeholder="https://" class="{{ $gayaInput }}">
        </div>
    </div>
</div>