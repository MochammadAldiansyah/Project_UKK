{{-- modal detail perusahaan --}}
@php
    $kartu = 'flex flex-col gap-[14px] rounded-[15px] border border-[#e0e7f0] bg-white p-[18px]';
    $label = 'text-sm font-medium leading-[18px] text-[#3d444e]';
    $nilai = 'text-sm font-normal leading-[18px] break-words text-[#6d798a]';
    $data = [
        'nama' => 'PT Arunika Digital Nusantara',
        'industri' => 'Teknologi Informasi',
        'deskripsi' => 'Perusahaan pengembang aplikasi web untuk UMKM dan lembaga pendidikan di Jawa Timur.',
        'didirikan' => '2002',
        'ukuran' => '11-50',
        'nib' => '01234567891234',
        'bentuk_usaha' => 'Perseroan Terbatas (PT)',
        'alamat_lengkap' => 'Jl. Raya Jemursari 76, Surabaya',
        'kota' => 'Surabaya',
        'provinsi' => 'Jawa Timur',
        'kode_pos' => '60237',
        'telepon' => '0897654321',
        'email' => 'arunikadigitalnusantara@gmail.com',
        'situs' => 'Situs PT Arunika Digital Nusantara',
        'pj_nama' => 'Boby Gunawan',
        'pj_jabatan' => 'HRD',
        'pj_hp' => '0877777777',
        'pj_email' => 'bobygunaan@gmail.com',
        'tanggal' => '10/11/2026',
        'alasan' => 'Mohon cek ulang gambar NIB karena tidak sesuai dengan nama perusahaan',
    ];
@endphp

<div id="admin-detail-perusahaan" role="dialog" aria-modal="true" aria-labelledby="admin-detail-perusahaan-judul"
    data-admin-detail-modal
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div tabindex="-1"
        class="no-scrollbar flex max-h-[calc(100vh-2rem)] w-full max-w-[800px] flex-col gap-5 overflow-y-auto rounded-2xl bg-white p-6 font-inter shadow-xl focus:outline-none">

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

        <section class="{{ $kartu }}">
            <p class="text-base leading-[19px] font-bold text-[#172640]">Identitas</p>
            <hr class="border-t border-[#e9eef5]">

            <img src="{{ asset('assets/image/lowongan/arunika.png') }}" alt="Logo {{ $data['nama'] }}"
                class="size-[100px] shrink-0 rounded-full border border-[#e9eef5] object-cover" width="100"
                height="100">

            <div class="grid grid-cols-1 gap-x-6 gap-y-[10px] sm:grid-cols-2">
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Nama Perusahaan</p>
                    <p class="{{ $nilai }}">{{ $data['nama'] }}</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Bidang Industri</p>
                    <p class="{{ $nilai }}">{{ $data['industri'] }}</p>
                </div>

                <div class="flex flex-col gap-1 sm:col-span-2">
                    <p class="{{ $label }}">Deskripsi Perusahaan</p>
                    <p class="{{ $nilai }}">{{ $data['deskripsi'] }}</p>
                </div>

                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Tahun Didirikan</p>
                    <p class="{{ $nilai }}">{{ $data['didirikan'] }}</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Ukuran Perusahaan</p>
                    <p class="{{ $nilai }}">{{ $data['ukuran'] }}</p>
                </div>
            </div>
        </section>

        <section class="{{ $kartu }}">
            <p class="text-base leading-[19px] font-bold text-[#172640]">Verifikasi Perusahaan</p>
            <hr class="border-t border-[#e9eef5]">

            <div class="flex flex-col gap-1">
                <p class="{{ $label }}">Nomor NIB</p>
                <p class="{{ $nilai }}">{{ $data['nib'] }}</p>
            </div>
            <div class="flex flex-col gap-1">
                <p class="{{ $label }}">Bentuk Usaha</p>
                <p class="{{ $nilai }}">{{ $data['bentuk_usaha'] }}</p>
            </div>

            <div class="flex items-center justify-between gap-4">
                <p class="{{ $label }}">Dokumen NIB</p>
                <a href="#" target="_blank" rel="noopener"
                    class="cursor-pointer text-sm font-normal text-[#2563eb] underline underline-offset-2">Lihat</a>
            </div>
        </section>

        <!-- Kontak Dan Alamat -->
        <section class="{{ $kartu }}">
            <p class="text-base leading-[19px] font-bold text-[#172640]">Kontak Dan Alamat</p>
            <hr class="border-t border-[#e9eef5]">

            <div class="flex flex-col gap-1">
                <p class="{{ $label }}">Alamat Lengkap Perusahaan</p>
                <p class="{{ $nilai }}">{{ $data['alamat_lengkap'] }}</p>
            </div>

            <div class="flex flex-col gap-[6px]">
                <p class="{{ $label }}">Titik Perusahaan</p>
                <div class="overflow-clip rounded-lg border border-[#e0e7f0]">
                    <img src="{{ asset('assets/image/lowongan/map-perusahaan.png') }}" alt="Peta lokasi perusahaan"
                        class="aspect-[688/160] w-full object-cover" width="688" height="160">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-x-6 gap-y-[10px] sm:grid-cols-2">
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Kota</p>
                    <p class="{{ $nilai }}">{{ $data['kota'] }}</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Provinsi</p>
                    <p class="{{ $nilai }}">{{ $data['provinsi'] }}</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Kode Pos</p>
                    <p class="{{ $nilai }}">{{ $data['kode_pos'] }}</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Nomor Telepon</p>
                    <p class="{{ $nilai }}">{{ $data['telepon'] }}</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Email Perusahaan</p>
                    <p class="{{ $nilai }}">{{ $data['email'] }}</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Link Situs Website</p>
                    <a href="#" target="_blank" rel="noopener"
                        class="text-sm font-normal leading-[18px] text-[#2563eb] underline underline-offset-2">{{ $data['situs'] }}</a>
                </div>
            </div>
        </section>

        <section class="{{ $kartu }}">
            <p class="text-base leading-[19px] font-bold text-[#172640]">Penanggung Jawab PKL</p>
            <hr class="border-t border-[#e9eef5]">

            <div class="grid grid-cols-1 gap-x-6 gap-y-[10px] sm:grid-cols-2">
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Nama</p>
                    <p class="{{ $nilai }}">{{ $data['pj_nama'] }}</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Jabatan</p>
                    <p class="{{ $nilai }}">{{ $data['pj_jabatan'] }}</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Nomor HP</p>
                    <p class="{{ $nilai }}">{{ $data['pj_hp'] }}</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Email</p>
                    <p class="{{ $nilai }}">{{ $data['pj_email'] }}</p>
                </div>
            </div>
        </section>

        <!-- status terverifikasi -->
        <section data-detail-state="terverifikasi" class="{{ $kartu }}">
            <div class="flex items-center justify-between gap-4">
                <p class="text-base leading-[19px] font-bold text-[#172640]">Status Verifikasi</p>
                <span class="rounded-lg bg-[#e6fcee] px-3 py-1 text-xs font-medium leading-4 text-[#00b242]">Diterima</span>
            </div>
            <hr class="border-t border-[#e9eef5]">
            <div class="flex flex-col gap-1">
                <p class="{{ $label }}">Tanggal Diterima</p>
                <p class="{{ $nilai }}">{{ $data['tanggal'] }}</p>
            </div>
        </section>

        <!-- status ditolak -->
        <section data-detail-state="ditolak" class="{{ $kartu }}">
            <div class="flex items-center justify-between gap-4">
                <p class="text-base leading-[19px] font-bold text-[#172640]">Status Verifikasi</p>
                <span class="rounded-lg bg-[#fde6e6] px-3 py-1 text-xs font-medium leading-4 text-[#ee0202]">Ditolak</span>
            </div>
            <hr class="border-t border-[#e9eef5]">
            <div class="grid grid-cols-1 gap-x-6 gap-y-[10px] sm:grid-cols-2">
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Tanggal Ditolak</p>
                    <p class="{{ $nilai }}">{{ $data['tanggal'] }}</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Alasan</p>
                    <p class="{{ $nilai }}">{{ $data['alasan'] }}</p>
                </div>
            </div>
        </section>

        <!-- footer actions -->
        <div data-detail-state="menunggu" class="flex flex-wrap items-center justify-end gap-[10px]">
            <button type="button" data-modal-ganti="admin-tolak-verifikasi"
                class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg bg-[#ee0202] px-[18px] text-sm font-medium leading-4 text-white transition-colors hover:bg-[#c70000]">Tolak
                Verifikasi</button>
            <button type="button"
                class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg bg-[#00df52] px-[18px] text-sm font-medium leading-4 text-white transition-colors hover:bg-[#00c948]">Terima
                Verifikasi</button>
        </div>
    </div>
</div>
