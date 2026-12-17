{{--
    Modal konfirmasi hapus siswa (desain 461x237).

    Pemicunya menu aksi "Hapus Siswa" pada tabel; detail-kelas.js mengisi nama
    siswa serta alamat tujuannya, lalu membukanya. Penghapusan permanen, jadi
    nama siswanya ditampilkan pada kalimat konfirmasi supaya jelas siapa yang
    akan dihapus.
--}}
@php
    $tombol = 'h-[34px] w-[105px] shrink-0 cursor-pointer rounded-lg text-sm font-medium tracking-[0.12px] transition-colors';
@endphp

<div id="hapus-siswa-modal" role="dialog" aria-modal="true" aria-labelledby="hapus-siswa-judul"
    data-siswa-hapus class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <form method="POST" action="" data-siswa-form tabindex="-1"
        class="flex w-full max-w-[461px] flex-col items-center gap-2 rounded-2xl border border-[#e0e7f0] bg-white px-6 py-6 text-center shadow-xl focus:outline-none">
        @csrf
        @method('DELETE')

        <div class="flex size-[53px] shrink-0 items-center justify-center rounded-[15px] bg-[#fde6e6]">
            <img src="{{ asset('assets/image/sekolah/hapus.svg') }}" alt="" class="size-6" width="24"
                height="24">
        </div>

        <p id="hapus-siswa-judul" class="text-[20px] leading-[28px] font-bold text-[#172640]">Hapus Data Siswa?</p>
        <p class="text-sm leading-5 text-[#6b7c93]" data-siswa-hapus-nama>Apakah Anda yakin ingin menghapus data siswa
            ini? Data yang telah dihapus tidak dapat dikembalikan.</p>

        <div class="flex items-center justify-center gap-3 pt-2">
            <button type="button" data-modal-close
                class="{{ $tombol }} border border-[#8897ad] text-[#667182] hover:bg-[#f4f7fb]">Batal</button>
            <button type="submit" class="{{ $tombol }} bg-[#ee0202] text-white hover:bg-[#d00202]">Hapus
                Siswa</button>
        </div>
    </form>
</div>