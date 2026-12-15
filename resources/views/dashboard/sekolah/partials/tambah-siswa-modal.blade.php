{{--
    Modal "Tambah Siswa" (desain 461x480).

    Email akun siswa dibuat sistem dari nama, jadi isiannya hanya pratinjau —
    tidak bisa diketik dan belum berisi apa pun sampai data disimpan.
--}}
@php
    $kartu = 'flex w-full max-w-[461px] flex-col rounded-2xl bg-white p-6 font-inter shadow-xl';
    $judul = 'text-2xl leading-[29px] font-medium text-[#3d444e]';
    $label = 'text-base font-medium leading-[19px] text-[#3d444e]';
    $isian = 'h-10 rounded-lg border border-[#8897ad] px-3 text-sm tracking-[0.14px] text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:ring-0 focus:outline-none';
    // Kelas border ditulis ulang penuh, bukan menumpuk $isian: dua kelas border
    // berkekhususan sama membuat pemenangnya bergantung urutan CSS.
    $emailOtomatis = 'h-10 rounded-lg border border-[#2563eb] bg-[#e9effd] px-3 text-sm tracking-[0.14px] text-[#3d444e] placeholder:text-[#6d798a] cursor-default focus:ring-0 focus:outline-none';
    // Disusun di sini, bukan di atribut: `@{{` di dalam atribut adalah sintaks
    // Blade untuk mencetak kurung kurawal apa adanya, sehingga placeholder-nya
    // tampil mentah alih-alih berisi domain sekolah.
    $contohEmail = 'siswa.nama@' . \App\Support\SekolahIdentitas::domain();
    $tombol = 'h-8 w-[199px] shrink-0 cursor-pointer rounded-lg text-xs font-medium tracking-[0.12px] transition-colors';
    $tombolSekunder = $tombol . ' border border-[#8897ad] text-[#667182] hover:bg-[#f4f7fb]';
    $tombolUtama = $tombol . ' bg-[#2563eb] text-white hover:bg-[#1e4fbc]';
@endphp

<div id="tambah-siswa-modal" role="dialog" aria-modal="true" aria-labelledby="tambah-siswa-judul"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div tabindex="-1" class="{{ $kartu }} gap-6 focus:outline-none">
        <div class="relative flex flex-col gap-4">
            <p id="tambah-siswa-judul" class="{{ $judul }}">Tambah Siswa</p>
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
                <label for="siswa-nama" class="{{ $label }}">Nama Lengkap Siswa</label>
                <input id="siswa-nama" name="nama" type="text" placeholder="Tulis nama lengkap siswa"
                    autocomplete="off" class="{{ $isian }}">
            </div>

            <div class="flex flex-col gap-4">
                <label for="siswa-nisn" class="{{ $label }}">NISN</label>
                <input id="siswa-nisn" name="nisn" type="text" inputmode="numeric" maxlength="20"
                    placeholder="Tulis nisn siswa" autocomplete="off" class="{{ $isian }}">
            </div>

            <div class="flex flex-col gap-4">
                <label for="siswa-email" class="{{ $label }}">Email akun (Dibuat otomatis)</label>
                <input id="siswa-email" type="email" readonly tabindex="-1"
                    placeholder="{{ $contohEmail }}" class="{{ $emailOtomatis }}">
                <p class="text-xs text-[#6d798a]">Email dan kata sandi sementara dibuat sistem setelah disimpan.</p>
            </div>
        </div>

        <div class="flex items-center gap-[15px]">
            <button type="button" data-modal-close class="{{ $tombolSekunder }}">Batal</button>
            <button type="button" class="{{ $tombolUtama }}">Tambah Siswa</button>
        </div>
    </div>
</div>