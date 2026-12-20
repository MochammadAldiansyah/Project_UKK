{{--
    Dropdown Kompetensi/Jurusan yang dipakai modal Tambah Kelas dan Edit Detail
    Kelas.

    Memakai kontrak `[data-pilih]` yang sama dengan dropdown lain (lihat
    `components/dropdown-pilih.blade.php`), ditambah kotak pencarian dan
    pengelompokan bidang keahlian. Nilai yang dikirim lewat input tersembunyi
    bernama `deskripsi`, sehingga kontrak server tidak berubah.

    Props:
    - $id      : id pemicu, dipakai label `for` (bawaan `kelas-kompetensi`)
    - $nilai   : nilai terpilih; bawaannya `old('deskripsi')`
--}}
@props([
    'id' => 'kelas-kompetensi',
    'nilai' => null,
])

@php
    $nilai = (string) ($nilai ?? old('deskripsi', ''));
@endphp

<div data-pilih class="relative w-full">
    <input type="hidden" name="deskripsi" value="{{ $nilai }}" data-pilih-value>

    <button type="button" id="{{ $id }}" data-pilih-trigger aria-haspopup="listbox"
        class="relative z-10 flex h-10 w-full cursor-pointer items-center justify-between gap-2 rounded-lg border border-[#8897ad] bg-white px-2 text-left text-sm tracking-[0.14px] focus:border-[#2563eb] focus:outline-none">
        <span data-pilih-label class="{{ $nilai ? 'text-[#3d444e]' : 'text-[#8897ad]' }}">{{ $nilai ?: 'Pilih Kompetensi/Jurusan' }}</span>
        <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt="" class="size-4 shrink-0" width="16"
            height="16" data-pilih-chevron>
    </button>

    {{-- Panel melayang di atas isian berikutnya, bukan mendorongnya turun. --}}
    <div data-pilih-panel role="listbox" tabindex="-1"
        class="absolute top-full left-0 z-20 w-full overflow-hidden rounded-b-lg border border-[#8897ad] bg-white shadow-[0px_8px_20px_0px_rgba(15,38,82,0.12)]">
        <div class="flex max-h-[360px] flex-col overflow-y-auto">
            <div class="sticky top-0 z-10 border-b border-[#e0e7f0] bg-white p-2">
                <label class="flex h-8 items-center gap-2 rounded-lg border border-[#dde6f1] bg-[#f8fafd] px-3">
                    <img src="{{ asset('assets/image/perusahaan/search.svg') }}" alt="" class="size-4" width="16"
                        height="16">
                    <input type="search" data-pilih-cari placeholder="Cari Kompetensi/Jurusan"
                        class="w-full border-0 bg-transparent p-0 text-sm text-[#3d444e] placeholder:text-[#8897ad] focus:ring-0 focus:outline-none">
                </label>
            </div>

            <div data-pilih-grup>
                <p class="bg-[#f8fafd] px-3 py-2 text-xs font-bold tracking-[0.14px] text-[#172640]">TEKNOLOGI INFORMASI</p>
                <button type="button" data-pilih-opsi data-nilai="Pengembangan Perangkat Lunak dan Gim (PPLG)" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Pengembangan Perangkat Lunak dan Gim (PPLG)</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Jaringan Komputer dan Telekomunikasi (TJKT)" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Jaringan Komputer dan Telekomunikasi (TJKT)</button>
                <button type="button" data-pilih-opsi data-nilai="Sistem Informatika, Jaringan, dan Aplikasi (SIJA)" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Sistem Informatika, Jaringan, dan Aplikasi (SIJA)</button>
            </div>

            <div data-pilih-grup>
                <p class="bg-[#f8fafd] px-3 py-2 text-xs font-bold tracking-[0.14px] text-[#172640]">TEKNOLOGI MANUFAKTUR DAN REKAYASA</p>
                <button type="button" data-pilih-opsi data-nilai="Teknik Pemesinan (TPM)" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Pemesinan (TPM)</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Pengelasan" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Pengelasan</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Fabrikasi Logam dan Manufaktur (TFLM)" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Fabrikasi Logam dan Manufaktur (TFLM)</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Kendaraan Ringan (TKR)" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Kendaraan Ringan (TKR)</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Alat Berat" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Alat Berat</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Bodi Otomotif" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Bodi Otomotif</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Instalasi Tenaga Listrik (TITL)" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Instalasi Tenaga Listrik (TITL)</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Otomasi Industri (TOI)" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Otomasi Industri (TOI)</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Elektronika Industri (TEI)" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Elektronika Industri (TEI)</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Audio Video" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Audio Video</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Pendingin dan Tata Udara (TPTU)" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Pendingin dan Tata Udara (TPTU)</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Mekatronika" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Mekatronika</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Pesawat Udara" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Pesawat Udara</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Kimia Industri" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Kimia Industri</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Tekstil" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Tekstil</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Grafika" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Grafika</button>
            </div>

            <div data-pilih-grup>
                <p class="bg-[#f8fafd] px-3 py-2 text-xs font-bold tracking-[0.14px] text-[#172640]">TEKNOLOGI KONSTRUKSI DAN BANGUNAN</p>
                <button type="button" data-pilih-opsi data-nilai="Desain Pemodelan dan Informasi Bangunan (DPIB)" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Desain Pemodelan dan Informasi Bangunan (DPIB)</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Konstruksi dan Perumahan" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Konstruksi dan Perumahan</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Konstruksi Gedung, Sanitasi, dan Perawatan" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Konstruksi Gedung, Sanitasi, dan Perawatan</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Survei dan Pemetaan (Geospasial)" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Survei dan Pemetaan (Geospasial)</button>
                <button type="button" data-pilih-opsi data-nilai="Desain Interior dan Teknik Furnitur" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Desain Interior dan Teknik Furnitur</button>
            </div>

            <div data-pilih-grup>
                <p class="bg-[#f8fafd] px-3 py-2 text-xs font-bold tracking-[0.14px] text-[#172640]">ENERGI DAN PERTAMBANGAN</p>
                <button type="button" data-pilih-opsi data-nilai="Teknik Ketenagalistrikan" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Ketenagalistrikan</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Energi Terbarukan" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Energi Terbarukan</button>
                <button type="button" data-pilih-opsi data-nilai="Geologi Pertambangan" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Geologi Pertambangan</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Produksi Minyak dan Gas" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Produksi Minyak dan Gas</button>
            </div>

            <div data-pilih-grup>
                <p class="bg-[#f8fafd] px-3 py-2 text-xs font-bold tracking-[0.14px] text-[#172640]">BISNIS DAN MANAJEMEN</p>
                <button type="button" data-pilih-opsi data-nilai="Akuntansi dan Keuangan Lembaga (AKL)" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Akuntansi dan Keuangan Lembaga (AKL)</button>
                <button type="button" data-pilih-opsi data-nilai="Manajemen Perkantoran dan Layanan Bisnis (MPLB)" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Manajemen Perkantoran dan Layanan Bisnis (MPLB)</button>
                <button type="button" data-pilih-opsi data-nilai="Bisnis Digital dan Pemasaran" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Bisnis Digital dan Pemasaran</button>
                <button type="button" data-pilih-opsi data-nilai="Bisnis Ritel" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Bisnis Ritel</button>
                <button type="button" data-pilih-opsi data-nilai="Manajemen Logistik" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Manajemen Logistik</button>
                <button type="button" data-pilih-opsi data-nilai="Perbankan dan Keuangan Mikro" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Perbankan dan Keuangan Mikro</button>
            </div>

            <div data-pilih-grup>
                <p class="bg-[#f8fafd] px-3 py-2 text-xs font-bold tracking-[0.14px] text-[#172640]">PARIWISATA</p>
                <button type="button" data-pilih-opsi data-nilai="Perhotelan (dan Layanan Pariwisata)" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Perhotelan (dan Layanan Pariwisata)</button>
                <button type="button" data-pilih-opsi data-nilai="Kuliner (Tata Boga)" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Kuliner (Tata Boga)</button>
                <button type="button" data-pilih-opsi data-nilai="Usaha Perjalanan Wisata" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Usaha Perjalanan Wisata</button>
                <button type="button" data-pilih-opsi data-nilai="Tata Kecantikan" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Tata Kecantikan</button>
                <button type="button" data-pilih-opsi data-nilai="Tata Busana" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Tata Busana</button>
            </div>

            <div data-pilih-grup>
                <p class="bg-[#f8fafd] px-3 py-2 text-xs font-bold tracking-[0.14px] text-[#172640]">SENI DAN INDUSTRI KREATIF</p>
                <button type="button" data-pilih-opsi data-nilai="Desain Komunikasi Visual (DKV)" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Desain Komunikasi Visual (DKV)</button>
                <button type="button" data-pilih-opsi data-nilai="Animasi" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Animasi</button>
                <button type="button" data-pilih-opsi data-nilai="Broadcasting dan Perfilman" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Broadcasting dan Perfilman</button>
                <button type="button" data-pilih-opsi data-nilai="Desain Produk dan Kriya Kreatif (batik, kayu, keramik, logam, kulit)" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Desain Produk dan Kriya Kreatif (batik, kayu, keramik, logam, kulit)</button>
                <button type="button" data-pilih-opsi data-nilai="Seni Musik, Seni Tari, Seni Karawitan, Seni Teater" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Seni Musik, Seni Tari, Seni Karawitan, Seni Teater</button>
            </div>

            <div data-pilih-grup>
                <p class="bg-[#f8fafd] px-3 py-2 text-xs font-bold tracking-[0.14px] text-[#172640]">KESEHATAN DAN PEKERJAAN SOSIAL</p>
                <button type="button" data-pilih-opsi data-nilai="Asisten Keperawatan" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Asisten Keperawatan</button>
                <button type="button" data-pilih-opsi data-nilai="Farmasi Klinis dan Komunitas" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Farmasi Klinis dan Komunitas</button>
                <button type="button" data-pilih-opsi data-nilai="Teknologi Laboratorium Medik" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknologi Laboratorium Medik</button>
                <button type="button" data-pilih-opsi data-nilai="Keperawatan Sosial" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Keperawatan Sosial</button>
            </div>

            <div data-pilih-grup>
                <p class="bg-[#f8fafd] px-3 py-2 text-xs font-bold tracking-[0.14px] text-[#172640]">AGRIBISNIS DAN AGROTEKNOLOGI</p>
                <button type="button" data-pilih-opsi data-nilai="Agribisnis Tanaman Pangan dan Hortikultura (ATPH)" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Agribisnis Tanaman Pangan dan Hortikultura (ATPH)</button>
                <button type="button" data-pilih-opsi data-nilai="Agribisnis Ternak" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Agribisnis Ternak</button>
                <button type="button" data-pilih-opsi data-nilai="Agribisnis Pengolahan Hasil Pertanian" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Agribisnis Pengolahan Hasil Pertanian</button>
                <button type="button" data-pilih-opsi data-nilai="Kehutanan" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Kehutanan</button>
            </div>

            <div data-pilih-grup>
                <p class="bg-[#f8fafd] px-3 py-2 text-xs font-bold tracking-[0.14px] text-[#172640]">KEMARITIMAN</p>
                <button type="button" data-pilih-opsi data-nilai="Nautika Kapal Niaga" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Nautika Kapal Niaga</button>
                <button type="button" data-pilih-opsi data-nilai="Teknik Perkapalan" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center border-b border-[#e0e7f0] px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Teknik Perkapalan</button>
                <button type="button" data-pilih-opsi data-nilai="Agribisnis Perikanan" role="option" aria-selected="false" class="flex w-full shrink-0 cursor-pointer items-center px-3 py-2.5 text-left text-sm tracking-[0.14px] text-[#3d444e] transition-colors hover:bg-[#e9effd] hover:text-[#2563eb] focus:bg-[#e9effd] focus:text-[#2563eb] focus:outline-none">Agribisnis Perikanan</button>
            </div>
        </div>
    </div>
</div>