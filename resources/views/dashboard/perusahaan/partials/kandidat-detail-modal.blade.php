{{--
    Modal Detail Kandidat PKL — dipicu tombol aksi (ikon mata) di daftar kandidat
    pada halaman Pengajuan PKL.

    Data dummy (slicing): belum ada backend yang mengisi detail kandidat.

    Catatan spacing: semua jarak di dalam modal diatur lewat `gap`/padding pada
    induk, BUKAN `mt-*` di elemen teks. Preflight Tailwind v4 menolkan margin
    p/h/dl/dd, jadi mt-* pada elemen-elemen itu tidak pernah terpakai.
--}}
@php
    $profil = [
        ['label' => 'Nama Lengkap', 'nilai' => 'NATHAN GRISELLA'],
        ['label' => 'NISN', 'nilai' => '000800080008'],
        ['label' => 'Kelas', 'nilai' => 'XII RPL 1'],
        ['label' => 'Sekolah', 'nilai' => 'SMK Antartika 1 Sidoarjo'],
        ['label' => 'Kompetensi Keahlian', 'nilai' => 'RPL/PPLG'],
        ['label' => 'Nomor HP', 'nilai' => '08123456789'],
        ['label' => 'Email', 'nilai' => 'nathansella@gmail.com'],
        ['label' => 'Pembimbing Sekolah', 'nilai' => 'Pak Rizal &bull; 08111111111'],
    ];

    $pertanyaan = [
        ['tanya' => 'Bagaimana kemampuan kamu membuat halaman web?', 'jawab' => 'Saya pernah membuat aplikasi web dengan fitur seperti formulir, pencarian, dan data dari database, memakai HTML, CSS, JavaScript, dan Git. Saya terbiasa memperbaiki bug dari masukan guru.'],
        ['tanya' => 'Ceritakan satu proyek web yang pernah kamu buat', 'jawab' => 'Di kelas XI, kelompok saya membuat website peminjaman buku perpustakaan sekolah. Bagian saya membuat halaman daftar buku dan formulir peminjaman. Dari proyek ini saya belajar bekerja dalam tim dan memperbaiki bug dari masukan guru.'],
    ];

    // Kepala kartu: judul + garis bawah, dipakai 4 kartu supaya konsisten.
    $kepalaKartu = 'border-b border-[#e9eef5] pb-[9px] text-xl font-bold leading-7 text-[#172640]';
@endphp

{{-- Overlay transparan gelap, disamakan dengan modal lain (izin & jurnal):
     sebelumnya bg-[#434343] solid sehingga tabel di belakang modal hilang total. --}}
<div id="kandidat-detail-modal"
    class="fixed inset-0 z-50 hidden items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-xs">
    {{-- Jangan pakai `my-auto`/`items-center` di sini: panel selalu lebih tinggi
         dari viewport, dan auto-margin pada flex item yang overflow membuat
         bagian atas panel terpotong di luar area scroll (tidak bisa dijangkau).
         Biarkan alur normal: mulai dari atas, sisa konten di-scroll ke bawah. --}}
    <div class="w-full max-w-[800px] rounded-2xl bg-white shadow-xl">

        {{-- Header --}}
        <div class="flex items-start justify-between gap-4 border-b border-[#dadfe6] px-6 pt-[22px] pb-[17px]">
            <div class="flex flex-col gap-[9px]">
                <h3 class="text-2xl font-semibold leading-7 text-[#3d444e]">Detail Kandidat PKL</h3>
                <p class="text-sm leading-[17px] text-[#667182]">Software Development</p>
            </div>
            <button type="button" data-close-kandidat-detail
                class="cursor-pointer text-[#6d798a] transition-colors hover:text-[#233b56]"
                aria-label="Tutup detail kandidat">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6L6 18M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Identitas kandidat --}}
        <div class="flex flex-wrap items-start justify-between gap-4 px-6 pt-[25px] pb-[24px]">
            <div class="flex items-center gap-[15px]">
                {{-- ponytail: repo belum punya foto kandidat; pakai inisial seperti fallback navbar --}}
                <span
                    class="flex size-[72px] shrink-0 items-center justify-center rounded-full bg-[#e9effd] text-xl font-semibold text-[#2563eb]"
                    aria-hidden="true">NG</span>
                <div class="flex min-w-0 flex-col gap-[10px]">
                    <p class="text-[26px] font-bold leading-[19px] tracking-[-0.2px] text-[#172640]">NATHAN GRISELLA</p>
                    <p class="text-[13px] font-medium leading-[13px] text-[#34445f]">SMK Antartika 1 Sidoarjo</p>
                    <span
                        class="w-fit rounded bg-[#e9effd] px-[7px] py-[4px] text-xs leading-4 text-[#3763c4]">XII RPL 1</span>
                </div>
            </div>

            <span class="shrink-0 rounded bg-[#e9effd] px-3 py-[6px] text-sm leading-[13px] text-[#3763c4]">
                Diajukan : 19/12/2026 [16:03 WIB]
            </span>
        </div>

        {{-- Data Profil --}}
        <section class="mx-6 rounded-xl border border-[#dadfe6] px-5 pt-[6px] pb-[7px]">
            <h4 class="{{ $kepalaKartu }}">Data Profil</h4>

            <dl class="grid grid-cols-1 gap-x-6 gap-y-[15px] pt-[14px] sm:grid-cols-2">
                @foreach ($profil as $item)
                    <div class="flex flex-col gap-[10px]">
                        <dt class="text-sm font-bold leading-4 text-[#3d444e]">{{ $item['label'] }}</dt>
                        <dd class="text-sm leading-4 text-[#667182]">{!! $item['nilai'] !!}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        {{-- Dokumen --}}
        <section class="mx-6 mt-[41px] rounded-xl border border-[#dadfe6] px-5 pt-[6px] pb-[8px]">
            <h4 class="{{ $kepalaKartu }}">Dokumen</h4>

            <div class="flex items-center justify-between gap-4 pt-[14px]">
                <span class="text-sm leading-4 text-[#667182]">CV</span>
                <button type="button"
                    class="cursor-pointer text-sm leading-4 text-[#2563eb] underline transition-colors hover:text-[#1e4fbc]">Lihat</button>
            </div>
        </section>

        {{-- Jawaban Pertanyaan --}}
        <section class="mx-6 mt-[41px] rounded-xl border border-[#dadfe6] px-5 pt-[6px] pb-[20px]">
            <h4 class="{{ $kepalaKartu }}">Jawaban Pertanyaan</h4>

            <div class="flex flex-col gap-[19px] pt-[14px]">
                <div class="flex flex-col gap-[17px]">
                    <p class="text-sm font-medium leading-[16px] text-[#3d444e]">Pilih yang sudah pernah kamu gunakan</p>

                    <div class="flex flex-wrap items-center gap-x-[22px] gap-y-3">
                        @foreach ([['JavaScript', true], ['Laravel', false], ['React', false]] as [$nama, $dipilih])
                            <label class="flex cursor-pointer items-center gap-[10px]">
                                <input type="checkbox" @checked($dipilih) disabled
                                    class="size-[26px] shrink-0 rounded-[4px] border-[#d0d5dd] text-[#2563eb] focus:ring-0 disabled:cursor-default disabled:opacity-100">
                                <span class="text-sm leading-4 text-[#667182]">{{ $nama }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                @foreach ($pertanyaan as $tanya)
                    <div class="flex flex-col gap-[12px]">
                        <p class="text-sm font-medium leading-[16px] text-[#3d444e]">{{ $tanya['tanya'] }}</p>
                        <p class="text-sm leading-[18px] text-[#667182]">{{ $tanya['jawab'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Keputusan --}}
        <section class="mx-6 mt-[41px] rounded-xl border border-[#dadfe6] px-5 pt-[6px] pb-[26px]">
            <h4 class="{{ $kepalaKartu }}">Keputusan</h4>

            <div class="flex flex-col gap-[8px] pt-[14px]">
                <div class="flex flex-col gap-[6px]">
                    <label for="kandidat-catatan" class="text-sm font-medium leading-[16px] text-[#3d444e]">
                        Catatan untuk Siswa (Dianjurkan mengisi apabila menolak)
                    </label>

                    <textarea id="kandidat-catatan" placeholder="Tulis Jawaban"
                        class="h-[86px] w-full resize-none rounded-lg border border-[#8897ad] px-3 py-2 text-sm leading-5 text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:ring-0 focus:outline-none"></textarea>
                </div>

                <p class="text-[13px] leading-4 text-[#959fb0]">Setelah diterima, Siswa tampil di Kelola Siswa PKL</p>
            </div>
        </section>

        {{-- Footer --}}
        <div class="flex flex-wrap items-center justify-between gap-4 px-6 pt-[16px] pb-[16px]">
            <button type="button" data-close-kandidat-detail
                class="inline-flex h-10 w-[110px] cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#e9effd] text-sm font-medium text-[#2563eb] transition-colors hover:bg-[#dee8fc]">
                <img src="{{ asset('assets/image/lowongan/icon-arrow-left-blue.svg') }}" alt="" class="size-4"
                    width="16" height="16">
                Kembali
            </button>

            <div class="flex items-center gap-[17px]">
                <button type="button"
                    class="inline-flex h-10 w-[69px] cursor-pointer items-center justify-center rounded-lg bg-[#ee0202] text-sm font-bold text-white transition-colors hover:bg-[#d10000]">Tolak</button>
                <button type="button"
                    class="inline-flex h-10 w-[79px] cursor-pointer items-center justify-center rounded-lg bg-[#00df52] text-sm font-bold text-white transition-colors hover:bg-[#00c948]">Terima</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script src="{{ asset('assets/js/lowongan/kandidat-detail-modal.js') }}"></script>
@endpush