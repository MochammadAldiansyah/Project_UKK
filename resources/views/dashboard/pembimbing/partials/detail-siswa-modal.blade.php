{{-- Modal "Detail Siswa" untuk role guru pembimbing (data dummy). --}}
@php
    $label = 'text-sm font-medium leading-[19px] text-[#3d444e]';
    $nilai = 'text-sm font-normal leading-[19px] text-[#6d798a] break-words';
@endphp

<div id="pembimbing-detail-siswa" role="dialog" aria-modal="true" aria-labelledby="pembimbing-detail-siswa-judul"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div tabindex="-1"
        class="no-scrollbar flex max-h-[calc(100vh-2rem)] w-full max-w-[800px] flex-col gap-5 overflow-y-auto rounded-2xl bg-white p-6 font-inter shadow-xl focus:outline-none">

        {{-- Kepala: judul dan tombol tutup, dipisahkan garis. --}}
        <div class="flex flex-col gap-4">
            <div class="flex items-start justify-between gap-4">
                <p id="pembimbing-detail-siswa-judul" class="text-2xl leading-[29px] font-medium text-[#3d444e]">
                    Detail Siswa</p>
                <button type="button" data-modal-close
                    class="flex size-6 shrink-0 cursor-pointer items-center justify-center"
                    aria-label="Tutup dialog">
                    <img src="{{ asset('assets/image/perusahaan/icon-close.svg') }}" alt="" class="size-6"
                        width="24" height="24">
                </button>
            </div>
            <hr class="border-t border-[#dadfe6]">
        </div>

        {{-- Identitas: foto, nama, sekolah, dan kelas. --}}
        <div class="flex items-center gap-4">
            <span aria-hidden="true"
                class="flex size-16 shrink-0 items-center justify-center rounded-full bg-[#eaf1ff] text-xl font-semibold text-[#2563eb]">NG</span>

            <div class="flex min-w-0 flex-col items-start gap-1">
                <p class="text-xl leading-[24px] font-bold text-[#172640]">NATHAN GRISELLA</p>
                <p class="text-sm leading-[18px] text-[#667182]">SMK Antartika 1 Sidoarjo</p>
                <span
                    class="inline-flex h-[24px] items-center rounded-[6px] bg-[#e9effd] px-[10px] text-[13px] font-medium leading-4 text-[#2563eb]">XII
                    RPL 1</span>
            </div>
        </div>

        {{-- Mitra PKL --}}
        <div class="flex flex-col gap-4 rounded-[15px] border border-[#e0e7f0] p-[18px]">
            <p class="text-base leading-[19px] font-bold text-[#172640]">Mitra PKL</p>
            <hr class="border-t border-[#e9eef5]">

            <img src="{{ asset('assets/image/lowongan/arunika.png') }}" alt="Logo PT Arunika Digital Nusantara"
                class="size-[70px] shrink-0 rounded-full border border-[#e9eef5] object-cover" width="70"
                height="70">

            <div class="grid grid-cols-1 gap-x-6 gap-y-[10px] sm:grid-cols-2">
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Nama Perusahaan</p>
                    <p class="{{ $nilai }}">PT Arunika Digital Nusantara</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Bidang Industri</p>
                    <p class="{{ $nilai }}">Teknologi Informasi</p>
                </div>

                <div class="flex flex-col gap-1 sm:col-span-2">
                    <p class="{{ $label }}">Alamat Lengkap Perusahaan</p>
                    <p class="{{ $nilai }}">Jl. Raya Jemursari 76, Surabaya</p>
                </div>

                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Kota</p>
                    <p class="{{ $nilai }}">Surabaya</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Provinsi</p>
                    <p class="{{ $nilai }}">Jawa Timur</p>
                </div>

                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Kode Pos</p>
                    <p class="{{ $nilai }}">60237</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Nomor Telepon</p>
                    <p class="{{ $nilai }}">0897654321</p>
                </div>
            </div>
        </div>
    </div>
</div>
