{{--
    Modal "Detail Siswa" (desain 750x745).

    Kerangkanya statis; isinya diisi detail-kelas.js dari respons server saat
    modal dibuka. Datanya dibaca dari sumber yang sama dengan halaman Profil
    Siswa, sehingga yang dilihat sekolah selalu sama dengan yang diisi siswanya.

    Kolom yang belum diisi ditampilkan sebagai tanda kosong yang netral, bukan
    nilai karangan, karena sekolah perlu tahu bagian mana yang masih kosong.
--}}
@php
    $label = 'text-sm font-medium leading-[19px] text-[#3d444e]';
    $nilai = 'text-sm font-normal leading-[19px] text-[#6d798a] break-words';
    $kotakTanggal = 'flex h-[44px] items-center gap-2 rounded-lg border border-[#8897ad] px-3 text-sm text-[#6d798a]';
@endphp

<div id="detail-siswa-modal" role="dialog" aria-modal="true" aria-labelledby="detail-siswa-judul"
    data-siswa-detail class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div tabindex="-1"
        class="no-scrollbar flex max-h-[calc(100vh-2rem)] w-full max-w-[750px] flex-col gap-5 overflow-y-auto rounded-2xl bg-white p-6 font-inter shadow-xl focus:outline-none">

        {{-- Kepala: judul dan tombol tutup, dipisahkan garis. --}}
        <div class="flex flex-col gap-4">
            <div class="flex items-start justify-between gap-4">
                <p id="detail-siswa-judul" class="text-2xl leading-[29px] font-medium text-[#3d444e]">Detail Siswa</p>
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
            <img data-siswa-detail-avatar src="" alt="" class="hidden size-16 shrink-0 rounded-full border border-[#e9eef5] object-cover"
                width="64" height="64">
            <span data-siswa-detail-inisial aria-hidden="true"
                class="flex size-16 shrink-0 items-center justify-center rounded-full bg-[#eaf1ff] text-xl font-semibold text-[#2563eb]"></span>

            <div class="flex min-w-0 flex-col items-start gap-1">
                <p data-siswa-detail-nama class="text-lg leading-[22px] font-bold text-[#172640]">-</p>
                <p data-siswa-detail-sekolah class="text-sm leading-[18px] text-[#667182]">-</p>
                <span data-siswa-detail-kelas
                    class="hidden h-[24px] items-center rounded-[6px] bg-[#e9effd] px-[10px] text-[13px] font-medium leading-4 text-[#2563eb]"></span>
            </div>
        </div>

        {{-- Mitra PKL --}}
        <div class="flex flex-col gap-4 rounded-[15px] border border-[#e0e7f0] p-[18px]">
            <p class="text-base leading-[19px] font-bold text-[#172640]">Mitra PKL</p>
            <hr class="border-t border-[#e9eef5]">

            <p data-siswa-detail-mitra-kosong class="{{ $nilai }} hidden py-6 text-center">Siswa ini belum ditempatkan
                pada mitra PKL mana pun.</p>

            <div data-siswa-detail-mitra class="flex flex-col gap-4">
                <img data-siswa-detail-mitra-logo src="" alt=""
                    class="hidden size-[70px] shrink-0 rounded-full border border-[#e9eef5] object-cover" width="70"
                    height="70">
                <span data-siswa-detail-mitra-logo-kosong aria-hidden="true"
                    class="flex size-[70px] shrink-0 items-center justify-center rounded-full bg-[#eaf1ff]">
                    <img src="{{ asset('assets/image/perusahaan/icon-building.svg') }}" alt="" class="size-[30px]"
                        width="30" height="30">
                </span>

                <div class="grid grid-cols-1 gap-x-6 gap-y-[10px] sm:grid-cols-2">
                    <div class="flex flex-col gap-1">
                        <p class="{{ $label }}">Nama Perusahaan</p>
                        <p data-siswa-detail-mitra-nama class="{{ $nilai }}">-</p>
                    </div>
                    <div class="flex flex-col gap-1">
                        <p class="{{ $label }}">Bidang Industri</p>
                        <p data-siswa-detail-mitra-industri class="{{ $nilai }}">-</p>
                    </div>

                    <div class="flex flex-col gap-1 sm:col-span-2">
                        <p class="{{ $label }}">Alamat Lengkap Perusahaan</p>
                        <p data-siswa-detail-mitra-alamat class="{{ $nilai }}">-</p>
                    </div>

                    <div class="flex flex-col gap-1">
                        <p class="{{ $label }}">Kota</p>
                        <p data-siswa-detail-mitra-kota class="{{ $nilai }}">-</p>
                    </div>
                    <div class="flex flex-col gap-1">
                        <p class="{{ $label }}">Provinsi</p>
                        <p data-siswa-detail-mitra-provinsi class="{{ $nilai }}">-</p>
                    </div>

                    <div class="flex flex-col gap-1">
                        <p class="{{ $label }}">Kode Pos</p>
                        <p data-siswa-detail-mitra-kode-pos class="{{ $nilai }}">-</p>
                    </div>
                    <div class="flex flex-col gap-1">
                        <p class="{{ $label }}">Nomor Telepon</p>
                        <p data-siswa-detail-mitra-telepon class="{{ $nilai }}">-</p>
                    </div>

                    {{-- Durasi PKL: dua tanggal dalam kotak berikon kalender. --}}
                    <div class="flex flex-col gap-[6px] sm:col-span-2">
                        <p class="{{ $label }}">Durasi PKL</p>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="flex flex-col gap-1">
                                <p class="text-xs leading-4 text-[#6b7c93]">Tanggal Mulai :</p>
                                <div class="{{ $kotakTanggal }}">
                                    <img src="{{ asset('assets/image/icon/calendar-days-muted.svg') }}" alt=""
                                        class="size-5 shrink-0" width="20" height="20">
                                    <span data-siswa-detail-mitra-tanggal-mulai>-</span>
                                </div>
                            </div>

                            <div class="flex flex-col gap-1">
                                <p class="text-xs leading-4 text-[#6b7c93]">Tanggal Selesai :</p>
                                <div class="{{ $kotakTanggal }}">
                                    <img src="{{ asset('assets/image/icon/calendar-days-muted.svg') }}" alt=""
                                        class="size-5 shrink-0" width="20" height="20">
                                    <span data-siswa-detail-mitra-tanggal-selesai>-</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
