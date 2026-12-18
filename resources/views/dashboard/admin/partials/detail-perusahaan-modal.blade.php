{{--
    Modal "Detail Perusahaan" pada dashboard admin (desain 800px, tinggi mengikuti isi).

    Kerangkanya statis; angkanya tidak bergantung pada data server sehingga
    halaman dashboard admin tetap berupa slicing. Tombol "Tolak Verifikasi"
    berpindah ke modal alasan penolakan lewat `data-modal-ganti` milik
    AppShared.initModals.
--}}
@php
    $kartu = 'flex flex-col gap-[14px] rounded-[15px] border border-[#e0e7f0] bg-white p-[18px]';
    $label = 'text-sm font-medium leading-[18px] text-[#3d444e]';
    $nilai = 'text-sm font-normal leading-[18px] break-words text-[#6d798a]';
@endphp

<div id="admin-detail-perusahaan" role="dialog" aria-modal="true" aria-labelledby="admin-detail-perusahaan-judul"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div tabindex="-1"
        class="no-scrollbar flex max-h-[calc(100vh-2rem)] w-full max-w-[800px] flex-col gap-5 overflow-y-auto rounded-2xl bg-white p-6 font-inter shadow-xl focus:outline-none">

        <!-- Header -->
        <div class="relative flex flex-col gap-4">
            <p id="admin-detail-perusahaan-judul" class="text-2xl leading-[29px] font-medium text-[#3d444e]">Detail
                Perusahaan</p>
            <button type="button" data-modal-close
                class="absolute -top-1 -right-1.5 flex size-8 cursor-pointer items-center justify-center"
                aria-label="Tutup dialog">
                <img src="{{ asset('assets/image/perusahaan/icon-close.svg') }}" alt="" class="size-6" width="24"
                    height="24">
            </button>
            <hr class="border-t border-[#dadfe6]">
        </div>

        <!-- Identitas -->
        <section class="{{ $kartu }}">
            <p class="text-base leading-[19px] font-bold text-[#172640]">Identitas</p>
            <hr class="border-t border-[#e9eef5]">

            <img src="{{ asset('assets/image/lowongan/arunika.png') }}" alt="Logo PT Arunika Digital Nusantara"
                class="size-[100px] shrink-0 rounded-full border border-[#e9eef5] object-cover" width="100"
                height="100">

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
                    <p class="{{ $label }}">Deskripsi Perusahaan</p>
                    <p class="{{ $nilai }}">Perusahaan pengembang aplikasi web untuk UMKM dan lembaga pendidikan di
                        Jawa Timur.</p>
                </div>

                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Tahun Didirikan</p>
                    <p class="{{ $nilai }}">2002</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Ukuran Perusahaan</p>
                    <p class="{{ $nilai }}">11-50</p>
                </div>
            </div>
        </section>

        <!-- Verifikasi Perusahaan -->
        <section class="{{ $kartu }}">
            <p class="text-base leading-[19px] font-bold text-[#172640]">Verifikasi Perusahaan</p>
            <hr class="border-t border-[#e9eef5]">

            <div class="flex flex-col gap-1">
                <p class="{{ $label }}">Nomor NIB</p>
                <p class="{{ $nilai }}">01234567891234</p>
            </div>
            <div class="flex flex-col gap-1">
                <p class="{{ $label }}">Bentuk Usaha</p>
                <p class="{{ $nilai }}">Perseroan Terbatas (PT)</p>
            </div>

            <div class="flex items-center justify-between gap-4">
                <p class="{{ $label }}">Dokumen NIB</p>
                <a href="{{ asset('assets/image/lowongan/arunika.png') }}" target="_blank" rel="noopener"
                    class="cursor-pointer text-sm font-normal text-[#2563eb] underline underline-offset-2">Lihat</a>
            </div>
        </section>

        <!-- Kontak Dan Alamat -->
        <section class="{{ $kartu }}">
            <p class="text-base leading-[19px] font-bold text-[#172640]">Kontak Dan Alamat</p>
            <hr class="border-t border-[#e9eef5]">

            <div class="flex flex-col gap-1">
                <p class="{{ $label }}">Alamat Lengkap Perusahaan</p>
                <p class="{{ $nilai }}">Jl. Raya Jemursari 76, Surabaya</p>
            </div>

            <div class="flex flex-col gap-[6px]">
                <p class="{{ $label }}">Titik Perusahaan</p>
                <div class="overflow-clip rounded-lg border border-[#e0e7f0]">
                    <img src="{{ asset('assets/image/lowongan/map-jemursari.png') }}"
                        alt="Peta lokasi PT Arunika Digital Nusantara" class="h-[180px] w-full object-cover"
                        width="688" height="180">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-x-6 gap-y-[10px] sm:grid-cols-2">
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
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Email Perusahaan</p>
                    <p class="{{ $nilai }}">arunikadigitalnusantara@gmail.com</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Link Situs Website</p>
                    <a href="https://arunika.example.com" target="_blank" rel="noopener"
                        class="text-sm font-normal leading-[18px] text-[#2563eb] underline underline-offset-2">Situs PT
                        Arunika Digital Nusantara</a>
                </div>
            </div>
        </section>

        <!-- Penanggung Jawab PKL -->
        <section class="{{ $kartu }}">
            <p class="text-base leading-[19px] font-bold text-[#172640]">Penanggung Jawab PKL</p>
            <hr class="border-t border-[#e9eef5]">

            <div class="grid grid-cols-1 gap-x-6 gap-y-[10px] sm:grid-cols-2">
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Nama</p>
                    <p class="{{ $nilai }}">Boby Gunawan</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Jabatan</p>
                    <p class="{{ $nilai }}">HRD</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Nomor HP</p>
                    <p class="{{ $nilai }}">0877777777</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Email</p>
                    <p class="{{ $nilai }}">bobygunawoan@gmail.com</p>
                </div>
            </div>
        </section>

        <!-- Footer actions -->
        <div class="flex flex-wrap items-center justify-end gap-[10px]">
            <button type="button" data-modal-ganti="admin-tolak-verifikasi"
                class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg bg-[#ee0202] px-[18px] text-sm font-medium leading-4 text-white transition-colors hover:bg-[#c70000]">Tolak
                Verifikasi</button>
            <button type="button"
                class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg bg-[#00df52] px-[18px] text-sm font-medium leading-4 text-white transition-colors hover:bg-[#00c948]">Terima
                Verifikasi</button>
        </div>
    </div>
</div>