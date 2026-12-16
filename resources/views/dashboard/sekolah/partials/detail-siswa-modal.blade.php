{{--
    Modal "Detail Siswa" (desain 461x400an).

    Dibuka dari menu aksi per baris tabel. Berbeda dengan baris tabel yang sudah
    membawa namanya, isi modal ini diambil dari server saat dibuka
    (detail-kelas.js), supaya yang tampil selalu data terbaru — termasuk kolom
    yang diisi siswa sendiri lewat halaman Profil Siswa.

    Kolom yang belum diisi ditampilkan sebagai tanda kosong yang netral, bukan
    nilai karangan, karena sekolah perlu tahu bagian mana yang masih kosong.
--}}
@php
    $kartu = 'flex w-full max-w-[461px] flex-col rounded-2xl bg-white p-6 font-inter shadow-xl';
    $judul = 'text-2xl leading-[29px] font-medium text-[#3d444e]';
    $label = 'text-sm font-medium leading-[19px] text-[#3d444e]';
    $nilai = 'text-sm font-normal leading-[19px] text-[#6d798a] break-words';
    $tombolTutup = 'h-8 w-[199px] shrink-0 cursor-pointer rounded-lg bg-[#2563eb] text-xs font-medium tracking-[0.12px] text-white transition-colors hover:bg-[#1e4fbc]';
@endphp

<div id="detail-siswa-modal" role="dialog" aria-modal="true" aria-labelledby="detail-siswa-judul"
    data-siswa-detail class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div tabindex="-1"
        class="{{ $kartu }} no-scrollbar max-h-[calc(100vh-2rem)] gap-6 overflow-y-auto focus:outline-none">
        <div class="relative flex flex-col gap-4">
            <p id="detail-siswa-judul" class="{{ $judul }}">Detail Siswa</p>
            <button type="button" data-modal-close
                class="absolute -top-1 -right-1.5 flex size-6 cursor-pointer items-center justify-center"
                aria-label="Tutup dialog">
                <img src="{{ asset('assets/image/perusahaan/icon-close.svg') }}" alt="" class="size-6" width="24"
                    height="24">
            </button>
            <hr class="border-t border-[#dadfe6]">
        </div>

        <div class="flex flex-col gap-4">
            @foreach ([
        'nama' => 'Nama Lengkap Siswa',
        'email' => 'Email Akun',
        'nisn' => 'NISN',
        'kelas' => 'Kelas',
        'sekolah' => 'Sekolah',
        'divisi' => 'Divisi/Kompetensi',
        'no_hp' => 'Nomor HP',
        'alamat' => 'Alamat',
        'portofolio' => 'Portofolio',
        'cv' => 'CV',
    ] as $field => $teks)
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">{{ $teks }}</p>
                    {{-- Nilainya diisi detail-kelas.js dari respons server. --}}
                    <p class="{{ $nilai }}" data-siswa-detail-{{ $field }}>-</p>
                </div>
            @endforeach
        </div>

        <div class="flex items-center justify-center gap-[15px]">
            <button type="button" data-modal-close class="{{ $tombolTutup }}">Tutup</button>
        </div>
    </div>
</div>