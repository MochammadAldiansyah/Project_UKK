{{--
    Form pengajuan verifikasi perusahaan (Nomor NIB, Bentuk Usaha, Dokumen NIB).

    Satu partial dipakai dua tempat supaya isinya tidak pernah berbeda:
    1. Kartu "Verifikasi Perusahaan" pada langkah 2 saat status Belum.
    2. Modal "Ajukan Ulang Verifikasi Perusahaan" saat status Ditolak (image 23).

    Props:
    - $perusahaan  : array data perusahaan dari CompanyProfileService::formatProfile()
    - $opsi        : daftar pilihan bentuk usaha
    - $suffix      : akhiran id unik, karena form yang sama bisa tampil di dua tempat
    - $tombolLabel : teks tombol kirim

    Unggah dokumen memakai POST (bukan PUT) karena PHP tidak mengurai
    multipart/form-data pada PUT.
--}}
@php
    $gayaLabel = 'text-[13px] font-medium leading-[17px] text-[#3d444e]';
    $gayaInput = 'h-[36px] w-full rounded-[6px] border border-[#94a3b8] bg-white px-3 text-[14px] leading-5 text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:outline-none';
    $gayaSelect = $gayaInput . ' appearance-none bg-[url(' . asset('assets/image/perusahaan/chevron-down.svg') . ')] bg-[length:16px_16px] bg-[right_12px_center] bg-no-repeat pr-9';

    $dokumenUrl = $perusahaan['dokumen_nib_url'];
    $bentukTerpilih = old('bentuk_usaha', $perusahaan['bentuk_usaha']);
@endphp

<form method="POST" action="{{ route('perusahaan.profil.verifikasi') }}" enctype="multipart/form-data"
    class="flex flex-col gap-[18px]" data-verifikasi-form>
    @csrf

    <div class="flex flex-col gap-[14px]">
        <div class="flex flex-col gap-[6px]">
            <label for="nib-{{ $suffix }}" class="{{ $gayaLabel }}">Nomor NIB</label>
            <input type="text" id="nib-{{ $suffix }}" name="nib" inputmode="numeric" maxlength="13"
                value="{{ old('nib', $perusahaan['nib']) }}" placeholder="13 Digit" data-hanya-digit
                class="{{ $gayaInput }}">
        </div>

        <div class="flex flex-col gap-[6px]">
            <label for="bentuk-usaha-{{ $suffix }}" class="{{ $gayaLabel }}">Bentuk Usaha</label>
            <select id="bentuk-usaha-{{ $suffix }}" name="bentuk_usaha"
                class="{{ $gayaSelect }} {{ $bentukTerpilih ? 'text-[#3d444e]' : 'text-[#8897ad]' }}">
                <option value="" disabled @selected(! $bentukTerpilih)>Pilih bentuk usaha</option>
                @foreach ($opsi['bentuk_usaha'] as $bentuk)
                    <option value="{{ $bentuk }}" @selected($bentukTerpilih === $bentuk)>{{ $bentuk }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="flex flex-col gap-[6px]">
        <span class="{{ $gayaLabel }}">Unggah Dokumen NIB</span>

        {{-- Dokumen sudah tersimpan pada pengajuan sebelumnya: tampilkan tautan
             lihat + tombol ganti. --}}
        <div data-nib-tersimpan
            class="{{ $dokumenUrl ? 'flex' : 'hidden' }} items-center justify-between gap-3 rounded-[8px] border border-[#e0e7f0] px-[14px] py-[10px]">
            <a href="{{ $dokumenUrl }}" target="_blank" rel="noopener"
                class="min-w-0 truncate text-[13px] leading-[18px] text-[#2563eb] underline">Lihat dokumen NIB</a>
            <label for="dokumen-nib-{{ $suffix }}"
                class="inline-flex h-[28px] shrink-0 cursor-pointer items-center justify-center rounded-[6px] bg-[#2563eb] px-[14px] text-[12px] font-medium leading-4 text-white transition-colors hover:bg-[#1e4fbc]">Ganti</label>
        </div>

        {{-- Belum ada dokumen: area unggah putus-putus sesuai desain. --}}
        <label for="dokumen-nib-{{ $suffix }}" data-nib-kosong
            class="{{ $dokumenUrl ? 'hidden' : 'flex' }} cursor-pointer flex-col items-center justify-center gap-[6px] rounded-[8px] border border-dashed border-[#c3c6d7] bg-white px-4 py-[22px] text-center transition-colors hover:border-[#2563eb]">
            <img src="{{ asset('assets/image/icon/upload_image.svg') }}" alt="" class="h-[24px] w-[36px]"
                width="36" height="24">
            <span class="text-[13px] leading-[18px] text-[#3d444e]">Seret file Anda atau
                <span class="text-[#2563eb]">browse</span></span>
            <span class="text-[11px] leading-4 text-[#8897ad]">Ukuran maksimal file 10 MB</span>
        </label>

        <input type="file" id="dokumen-nib-{{ $suffix }}" name="dokumen_nib" accept=".pdf,image/jpeg,image/png"
            class="sr-only">
        <p data-nib-nama class="hidden text-[12px] leading-4 text-[#2563eb]"></p>

        @if ($dokumenUrl)
            <p class="text-[11px] leading-4 text-[#8897ad]">Biarkan kosong untuk memakai dokumen yang sudah
                diunggah.</p>
        @endif
    </div>

    <button type="submit"
        class="inline-flex h-[36px] w-fit cursor-pointer items-center justify-center rounded-[6px] bg-[#2563eb] px-[18px] text-[13px] font-medium leading-4 text-white transition-colors hover:bg-[#1e4fbc]">{{ $tombolLabel }}</button>
</form>