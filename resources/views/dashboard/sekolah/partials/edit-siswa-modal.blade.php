{{--
    Modal "Edit Siswa" (desain 461x348).

    Dibuka dari menu aksi per baris tabel. Nama dan NISN diisi lebih dulu oleh
    detail-kelas.js dari data baris yang bersangkutan, lalu modalnya dibuka;
    alamat tujuannya juga diatur JS ke siswa yang dipilih.

    Email akun sengaja tidak dapat diubah di sini: alamat itu dipakai siswa
    untuk login, dan mengubahnya setiap kali nama dikoreksi akan membuat siswa
    kehilangan akses.
--}}
@php
    $kartu = 'flex w-full max-w-[461px] flex-col rounded-2xl bg-white p-6 font-inter shadow-xl';
    $judul = 'text-2xl leading-[29px] font-medium text-[#3d444e]';
    $label = 'text-base font-medium leading-[19px] text-[#3d444e]';
    $isian = 'h-10 rounded-lg border border-[#8897ad] px-3 text-sm tracking-[0.14px] text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:ring-0 focus:outline-none';
    $tombol = 'h-8 w-full max-w-[199px] cursor-pointer rounded-lg text-xs font-medium tracking-[0.12px] transition-colors';
    $tombolSekunder = $tombol . ' border border-[#8897ad] text-[#667182] hover:bg-[#f4f7fb]';
    $tombolUtama = $tombol . ' bg-[#2563eb] text-white hover:bg-[#1e4fbc]';
@endphp

<div id="edit-siswa-modal" role="dialog" aria-modal="true" aria-labelledby="edit-siswa-judul"
    data-siswa-edit @if (old('_form') === 'edit-siswa') data-galat-isian @endif
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <form method="POST" data-siswa-form tabindex="-1" class="{{ $kartu }} gap-6 focus:outline-none"
        action="{{ old('siswa_id') ? route('sekolah.siswa.update', [$kelas, old('siswa_id')]) : '' }}">
        @csrf
        @method('PUT')

        {{-- Siswa yang sedang diedit. Dikirim balik saat validasi gagal supaya
             modal yang dibuka kembali tetap mengarah ke siswa yang sama. --}}
        <input type="hidden" name="siswa_id" value="{{ old('siswa_id') }}" data-siswa-id>

        <div class="relative flex flex-col gap-4">
            <p id="edit-siswa-judul" class="{{ $judul }}">Edit Siswa</p>
            <button type="button" data-modal-close
                class="absolute -top-1 -right-1.5 flex size-6 cursor-pointer items-center justify-center"
                aria-label="Tutup dialog">
                <img src="{{ asset('assets/image/perusahaan/icon-close.svg') }}" alt="" class="size-6" width="24"
                    height="24">
            </button>
            <hr class="border-t border-[#dadfe6]">
        </div>

        <div class="flex flex-col gap-6">
            <div class="flex flex-col gap-4">
                <label for="edit-siswa-nama" class="{{ $label }}">Nama Lengkap Siswa</label>
                <input id="edit-siswa-nama" name="nama" data-siswa-edit-nama type="text" value="{{ old('nama') }}"
                    placeholder="Tulis nama lengkap siswa" autocomplete="off" class="{{ $isian }}">
                @error('nama')
                    <p class="text-xs font-medium text-[#ee0202]">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-4">
                <label for="edit-siswa-nisn" class="{{ $label }}">NISN</label>
                <input id="edit-siswa-nisn" name="nisn" data-siswa-edit-nisn type="text" inputmode="numeric"
                    maxlength="20" value="{{ old('nisn') }}" placeholder="Tulis nisn siswa" autocomplete="off"
                    class="{{ $isian }}">
                @error('nisn')
                    <p class="text-xs font-medium text-[#ee0202]">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex w-full items-center justify-center gap-[15px]">
            <button type="button" data-modal-close class="{{ $tombolSekunder }}">Batal</button>
            <button type="submit" class="{{ $tombolUtama }}">Simpan Perubahan</button>
        </div>
    </form>
</div>