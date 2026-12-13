{{--
    Kartu "Verifikasi Perusahaan" pada tampilan ringkas.

    Menampilkan badge status, keterangan, kotak alasan penolakan (bila ditolak),
    data NIB yang dikirim, tautan dokumen, serta tombol "Ajukan Ulang" yang
    membuka modal verifikasi ulang.

    Props (dari halaman induk):
    - $perusahaan : data perusahaan
    - $status     : App\Enums\VerificationStatus
--}}
@php
    // Nama kelas lengkap dipakai langsung (tanpa `use`) karena view dikompilasi Blade.
    $gayaLabel = 'text-[13px] font-medium leading-[17px] text-[#3d444e]';
    $gayaNilai = 'text-[14px] leading-[19px] text-[#667182]';
@endphp

<x-profil-kartu judul="Verifikasi Perusahaan" :selesai="$status === \App\Enums\VerificationStatus::Terverifikasi"
    :status="$status">
    <p class="-mt-[6px] text-[12px] leading-[16px] text-[#667182]">
        {{ $status->keterangan() }}
        @if ($perusahaan['verified_at'])
            Diverifikasi pada {{ $perusahaan['verified_at']->locale('id')->translatedFormat('d F Y') }}.
        @endif
    </p>

    {{-- Alasan penolakan: hanya ada pada status Ditolak. --}}
    @if ($status === \App\Enums\VerificationStatus::Ditolak && $perusahaan['catatan_verifikasi'])
        <div class="flex flex-col gap-[4px] rounded-[8px] border border-[#e0e7f0] bg-[#fbfcfd] px-[12px] py-[10px]">
            <span class="{{ $gayaLabel }}">Alasan Penolakan</span>
            <p class="{{ $gayaNilai }}">{{ $perusahaan['catatan_verifikasi'] }}</p>
        </div>
    @endif

    <div class="flex flex-col gap-[12px]">
        <div class="flex flex-col gap-[4px]">
            <span class="{{ $gayaLabel }}">Nomor NIB</span>
            <span class="{{ $gayaNilai }}">{{ $perusahaan['nib'] ?: '-' }}</span>
        </div>

        <div class="flex flex-col gap-[4px]">
            <span class="{{ $gayaLabel }}">Bentuk Usaha</span>
            <span class="{{ $gayaNilai }}">{{ $perusahaan['bentuk_usaha'] ?: '-' }}</span>
        </div>

        <div class="flex items-center justify-between gap-3">
            <span class="{{ $gayaLabel }}">Dokumen NIB</span>
            @if ($perusahaan['dokumen_nib_url'])
                <a href="{{ $perusahaan['dokumen_nib_url'] }}" target="_blank" rel="noopener"
                    class="text-[13px] font-medium leading-[18px] text-[#2563eb] underline">Lihat</a>
            @else
                <span class="text-[13px] leading-[18px] text-[#8897ad]">Belum diunggah</span>
            @endif
        </div>
    </div>

    @if ($status === \App\Enums\VerificationStatus::Ditolak)
        <button type="button" data-verifikasi-ulang
            class="inline-flex h-[36px] w-fit cursor-pointer items-center justify-center rounded-[6px] bg-[#2563eb] px-[18px] text-[13px] font-medium leading-4 text-white transition-colors hover:bg-[#1e4fbc]">Ajukan
            Ulang</button>
    @endif
</x-profil-kartu>