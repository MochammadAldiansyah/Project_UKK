{{--
    Modal "Tambah Kelas" (Figma 461x978).

    Lebar 461 dengan padding 24px menghasilkan area isian 413px — sama dengan
    ukuran input dan tombol pada desain (input 413x40, deskripsi 413x92, tombol
    199x32 dengan jarak 15px). Tinggi mengikuti isinya lalu dibatasi
    `max-h-[calc(100vh-2rem)]` supaya tetap utuh di layar pendek; batang gulirnya
    disembunyikan lewat `.no-scrollbar` (isi tetap bisa digulir).

    Form dikirim sebagai POST biasa (bukan JSON) karena halaman ini memakai alur
    redirect: setelah tersimpan, halaman dimuat ulang agar daftar kelas dan
    kartu ringkasannya ikut terbarui. Bila validasi gagal, pesan galatnya
    menempel pada kolom masing-masing dan modal dibuka kembali oleh
    `assets/js/sekolah/kelas.js`, sehingga isian yang sudah diketik tidak hilang.

    Email akun tidak diketik pengguna: nilainya dibuat server dari nama
    pembimbing (`EmailPembimbing`) dan hanya ditampilkan sebagai pratinjau.
--}}
@php
    $kolomIsian = 'h-10 rounded-lg border border-[#8897ad] px-2 text-sm tracking-[0.14px] text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:ring-0 focus:outline-none';
    $judulIsian = 'text-base font-medium leading-[19px] text-[#3d444e]';
@endphp

<div id="kelas-create" role="dialog" aria-modal="true" aria-labelledby="kelas-create-judul"
    data-kelas-modal data-email-url="{{ route('sekolah.email-pembimbing') }}"
    @if ($errors->any()) data-kelas-ada-galat="1" @endif
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <form method="POST" action="{{ route('sekolah.kelas.store') }}" tabindex="-1"
        class="no-scrollbar flex max-h-[calc(100vh-2rem)] w-full max-w-[461px] flex-col gap-6 overflow-y-auto rounded-2xl bg-white p-6 font-inter shadow-xl focus:outline-none">
        @csrf

        <div class="relative flex flex-col gap-4">
            <p id="kelas-create-judul" class="text-2xl leading-[29px] font-medium text-[#3d444e]">Tambah Kelas</p>
            <button type="button" data-modal-close
                class="absolute -top-1 -right-1.5 flex size-6 cursor-pointer items-center justify-center"
                aria-label="Tutup dialog">
                <img src="{{ asset('assets/image/perusahaan/icon-close.svg') }}" alt="" class="size-6" width="24"
                    height="24">
            </button>
            <hr class="border-t border-[#dadfe6]">
        </div>

        <div class="flex flex-col gap-6">
            {{-- Nama kelas --}}
            <div class="flex flex-col gap-4">
                <label for="kelas-nama" class="{{ $judulIsian }}">Nama Kelas</label>
                <input id="kelas-nama" name="nama" type="text" value="{{ old('nama') }}"
                    placeholder="Tulis nama kelas" class="{{ $kolomIsian }}">
                @error('nama')
                    <p class="text-xs font-medium text-[#ee0202]">{{ $message }}</p>
                @enderror
            </div>

            {{-- Tingkat kelas: dropdown bergaya desain, sama dengan filter pada
                 halaman Kelola Kelas. Nilainya wajib dipilih — tanpa pilihan,
                 validasi server akan menolaknya. --}}
            <div class="flex flex-col gap-4">
                <label for="kelas-tingkat" class="{{ $judulIsian }}">Tingkat Kelas</label>
                <x-dropdown-pilih name="tingkat" id="kelas-tingkat" :value="old('tingkat', '')"
                    placeholder="Pilih Tingkat Kelas" tampil="mengambang"
                    :options="collect(\App\Models\Kelas::TINGKAT)->mapWithKeys(fn ($t) => [$t => $t])->all()" />
                @error('tingkat')
                    <p class="text-xs font-medium text-[#ee0202]">{{ $message }}</p>
                @enderror
            </div>

            {{-- Kompetensi/Jurusan. Menggantikan kolom Deskripsi pada desain
                 lama; nama field tetap `deskripsi` supaya penyimpanan di server
                 tidak berubah. --}}
            <div class="flex flex-col gap-4">
                <label for="kelas-kompetensi" class="{{ $judulIsian }}">Kompetensi/Jurusan</label>
                @include('dashboard.sekolah.partials.jurusan-dropdown')
                @error('deskripsi')
                    <p class="text-xs font-medium text-[#ee0202]">{{ $message }}</p>
                @enderror
            </div>

            {{-- Kata sandi awal --}}
            <div class="flex flex-col gap-4">
                <label for="kelas-kata-sandi" class="{{ $judulIsian }}">Buat Kata Sandi Awal (Email Seluruh
                    Siswa)</label>
                <input id="kelas-kata-sandi" name="kata_sandi" type="text" autocomplete="new-password"
                    placeholder="Tulis Nama Pembimbing" class="{{ $kolomIsian }}">
                <p class="text-xs text-[#6d798a]">Kata Sandi ini digunakan untuk login sementara di email seluruh
                    siswa kelas ini.</p>
                @error('kata_sandi')
                    <p class="text-xs font-medium text-[#ee0202]">{{ $message }}</p>
                @enderror
            </div>

            {{-- Nama pembimbing (wali kelas) --}}
            <div class="flex flex-col gap-4">
                <label for="kelas-wali-nama" class="{{ $judulIsian }}">Nama Pembimbing/Wali Kelas</label>
                <input id="kelas-wali-nama" name="wali_nama" data-kelas-wali type="text" value="{{ old('wali_nama') }}"
                    placeholder="Tulis nama pembimbing" autocomplete="off" class="{{ $kolomIsian }}">
                @error('wali_nama')
                    <p class="text-xs font-medium text-[#ee0202]">{{ $message }}</p>
                @enderror
            </div>

            {{-- Nomor HP pembimbing --}}
            <div class="flex flex-col gap-4">
                <label for="kelas-wali-hp" class="{{ $judulIsian }}">Nomor HP Pembimbing</label>
                <input id="kelas-wali-hp" name="wali_hp" data-hanya-angka type="tel" inputmode="numeric"
                    pattern="[0-9+\-() ]*" maxlength="20" autocomplete="tel" value="{{ old('wali_hp') }}"
                    placeholder="08XXXXXXXXXX" class="{{ $kolomIsian }}">
                @error('wali_hp')
                    <p class="text-xs font-medium text-[#ee0202]">{{ $message }}</p>
                @enderror
            </div>

            {{-- Email akun guru: dibuat sistem, jadi hanya dibaca. Contohnya
                 memakai domain sekolah yang sedang berlaku, bukan ditulis tetap,
                 supaya mengikuti nama sekolah yang sudah diisi. --}}
            <div class="flex flex-col gap-4">
                <label for="kelas-wali-email" class="{{ $judulIsian }}">Email akun Guru Pembimbing (Dibuat
                    otomatis)</label>
                <input id="kelas-wali-email" data-kelas-email type="email" readonly tabindex="-1"
                    placeholder="{{ 'guru.nama@'.\App\Support\SekolahIdentitas::domain() }}"
                    class="{{ $kolomIsian }} cursor-default bg-[#f4f7fb] text-[#6d798a] focus:border-[#8897ad]">
                <p class="text-xs text-[#6d798a]">Email guru dan kata sandi awal dibuat sistem setelah disimpan.</p>
            </div>
        </div>

        <div class="flex w-full items-center justify-center gap-[15px]">
            <button type="button" data-modal-close
                class="h-8 w-full max-w-[199px] cursor-pointer rounded-lg border border-[#8897ad] text-xs font-medium tracking-[0.12px] text-[#667182] transition-colors hover:bg-[#f4f7fb]">
                Batal
            </button>
            <button type="submit"
                class="h-8 w-full max-w-[199px] cursor-pointer rounded-lg bg-[#2563eb] text-xs font-medium tracking-[0.12px] text-white transition-colors hover:bg-[#1e4fbc]">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
