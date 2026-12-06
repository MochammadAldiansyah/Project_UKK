@extends('dashboard.layouts.app')

@section('page_title', 'Pengajuan PKL')

@section('content')
    <div class="flex flex-col gap-[48px] pt-[37px] font-inter" id="pengajuan" data-step="1">

        {{-- Stepper --}}
        {{-- Garis pakai flex-1 supaya tetap nyambung di lebar layar apa pun (mobile 390px pun aman) --}}
        <div class="mx-auto w-full max-w-[645px]" role="list" aria-label="Langkah pengajuan PKL">
            <div class="relative flex items-start">
                {{-- Tiap langkah lebarnya 1/3, jadi garis bisa dipasang pakai persen:
                     dari tengah langkah A ke tengah langkah B. Otomatis pas di semua lebar layar. --}}
                <div data-line="1"
                    class="absolute top-[22px] left-[16.667%] w-[33.333%] border-t-2 border-dashed border-[#8897ad] transition-colors"
                    aria-hidden="true"></div>
                <div data-line="2"
                    class="absolute top-[22px] left-[50%] w-[33.333%] border-t-2 border-dashed border-[#8897ad] transition-colors"
                    aria-hidden="true"></div>

                @foreach (['Data Profil & Dokumen', 'Pertanyaan Perusahaan', 'Tinjau Dan Kirim'] as $i => $label)
                    <div class="relative flex flex-1 flex-col items-center gap-[9px] sm:gap-[17px]" role="listitem">
                        <span data-circle="{{ $i + 1 }}"
                            class="relative z-10 flex size-[34px] shrink-0 items-center justify-center rounded-[8px] bg-[#e9effd] text-[15px] font-medium text-[#2563eb] transition-colors sm:size-[46px] sm:text-[20px]">{{ $i + 1 }}</span>
                        <span data-label="{{ $i + 1 }}"
                            class="z-10 px-1 text-center text-[11px] leading-[14px] tracking-[0.12px] text-[#3d444e] sm:px-0 sm:text-[14px] sm:leading-5 sm:whitespace-nowrap">{{ $label }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Langkah 1: Data Profil & Dokumen --}}
        <div data-panel="1" style="display: flex" class="flex-col gap-6 lg:flex-row lg:items-start">
            <div class="flex flex-col gap-6 lg:flex-[790.667_1_0px] lg:min-w-0">
                @include('dashboard.siswa.partials.pengajuan-profil')

                <div class="flex justify-end">
                    <button type="button" data-next="2"
                        class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-[#2563eb] px-4 py-3 text-[14px] font-medium leading-4 text-white transition-colors hover:bg-[#1e4fbc]">
                        Lanjut
                        <img src="{{ asset('assets/image/lowongan/icon-arrow-right-blue.svg') }}" alt=""
                            class="size-4" width="16" height="16">
                    </button>
                </div>
            </div>

            <div class="flex flex-col gap-6 lg:flex-[383.333_1_0px] lg:min-w-0">
                @include('dashboard.siswa.partials.pengajuan-melamar')
            </div>
        </div>

        {{-- Langkah 2: Durasi & Pertanyaan Perusahaan --}}
        <div data-panel="2" style="display: none" class="flex-col gap-6 lg:flex-row lg:items-start">
            <div class="flex flex-col gap-6 lg:flex-[790.667_1_0px] lg:min-w-0">
                {{-- Pengajuan Durasi PKL --}}
                <section
                    class="flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                    <div class="flex items-center gap-2">
                        <h2 class="text-[18px] font-bold leading-[23px] text-[#172640]">Pengajuan Durasi PKL</h2>
                        <img src="{{ asset('assets/image/lowongan/icon-circle-outline.svg') }}" alt=""
                            class="size-[17px] shrink-0" width="17" height="17">
                    </div>

                    <div class="h-px w-full bg-[#e9eef5]"></div>

                    {{-- Label + input dibungkus per tanggal biar di mobile nggak numpuk dua label di atas --}}
                    <div class="grid grid-cols-1 gap-x-4 gap-y-[12px] sm:grid-cols-2 sm:gap-y-[8px]">
                        @foreach (['tanggal-mulai' => ['Tanggal Mulai', '20/11/2026'], 'tanggal-selesai' => ['Tanggal Selesai', '22/5/2027']] as $id => [$label, $nilai])
                            <div class="flex flex-col gap-[6px]">
                                <label for="{{ $id }}"
                                    class="text-[12px] font-medium leading-[15px] text-[#3d444e]">{{ $label }} :</label>
                                <div
                                    class="relative flex items-center rounded-[6px] border border-[#8897ad] bg-white px-5 py-[7px]">
                                    <img src="{{ asset('assets/image/lowongan/icon-calendar.svg') }}" alt=""
                                        class="absolute left-5 h-[19px] w-[17.1px]" width="17.1" height="19">
                                    {{-- ponytail: input teks biar format dd/mm/yyyy sama design; ganti type="date" kalau butuh datepicker --}}
                                    <input type="text" id="{{ $id }}" value="{{ $nilai }}"
                                        class="h-[21px] w-full border-none bg-transparent pl-[28px] text-[12px] font-medium leading-[21px] text-[#667182] focus:outline-none">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
                <section
                    class="flex flex-col gap-[15px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                    <div class="flex items-center gap-2">
                        <h2 class="text-[18px] font-bold leading-[23px] text-[#172640]">Pertanyaan Untuk Lowongan Ini</h2>
                        <img src="{{ asset('assets/image/lowongan/icon-circle-outline.svg') }}" alt=""
                            class="size-[17px] shrink-0" width="17" height="17">
                    </div>

                    <div class="h-px w-full bg-[#e9eef5]"></div>

                    <div class="flex flex-col gap-[13px]">
                        <p class="text-[16px] font-medium leading-[22px] text-[#3d444e]">Pilih yang sudah pernah kamu gunakan
                        </p>
                        <div class="flex flex-wrap items-center gap-x-[34px] gap-y-[12px]">
                            @foreach (['Javascript' => true, 'Laravel' => false, 'React' => false] as $alat => $terpilih)
                                <label class="flex cursor-pointer items-center gap-[9px]">
                                    <span
                                        class="flex size-[27px] shrink-0 items-center justify-center rounded-[3.2px] border border-[#ccd0e5] transition-colors has-[:checked]:border-[#306bff] has-[:checked]:bg-[#306bff] peer-focus-within:ring-2 peer-focus-within:ring-[#306bff]/40">
                                        <input type="checkbox" class="peer sr-only" @checked($terpilih)>
                                        <img src="{{ asset('assets/image/lowongan/icon-check.svg') }}" alt=""
                                            class="hidden peer-checked:block" width="18" height="18">
                                    </span>
                                    <span class="text-[16px] leading-[22px] text-[#667182]">{{ $alat }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-col gap-[3px]">
                        <label for="jawaban-1" class="text-[16px] font-medium leading-[22px] text-[#3d444e]">Bagaimana
                            kemampuan kamu membuat halaman web?</label>
                        <textarea id="jawaban-1" rows="3" placeholder="Tulis Jawaban"
                            class="h-[94px] w-full resize-none rounded-lg border border-[#8897ad] px-[9px] py-[8px] text-[14px] leading-5 tracking-[0.14px] text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:outline-none"></textarea>
                    </div>

                    <div class="flex flex-col gap-[3px]">
                        <label for="jawaban-2" class="text-[16px] font-medium leading-[22px] text-[#3d444e]">Ceritakan satu
                            proyek web yang pernah kamu buat</label>
                        <textarea id="jawaban-2" rows="3" placeholder="Tulis Jawaban"
                            class="h-[94px] w-full resize-none rounded-lg border border-[#8897ad] px-[9px] py-[8px] text-[14px] leading-5 tracking-[0.14px] text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:outline-none"></textarea>
                    </div>
                </section>

                <div class="flex items-center justify-between gap-3">
                    <button type="button" data-back="1"
                        class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-[#e9effd] px-4 py-3 text-[14px] font-medium leading-4 text-[#2563eb] transition-colors hover:bg-[#dee8fc]">
                        <img src="{{ asset('assets/image/lowongan/icon-arrow-left-blue.svg') }}" alt="" class="size-4"
                            width="16" height="16">
                        Kembali
                    </button>
                    <button type="button" data-next="3"
                        class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-[#2563eb] px-4 py-3 text-[14px] font-medium leading-4 text-white transition-colors hover:bg-[#1e4fbc]">
                        Lanjut
                        <img src="{{ asset('assets/image/lowongan/icon-arrow-right-blue.svg') }}" alt=""
                            class="size-4" width="16" height="16">
                    </button>
                </div>
            </div>

            <div class="flex flex-col gap-6 lg:flex-[383.333_1_0px] lg:min-w-0">
                @include('dashboard.siswa.partials.pengajuan-melamar')
            </div>
        </div>

        {{-- Langkah 3: Tinjau Dan Kirim --}}
        <div data-panel="3" style="display: none" class="flex-col gap-6 lg:flex-row lg:items-start">
            <div class="flex flex-col gap-6 lg:flex-[790.667_1_0px] lg:min-w-0">
                @include('dashboard.siswa.partials.pengajuan-profil')

                <section
                    class="flex flex-col gap-[15px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                    <div class="flex items-center gap-2">
                        <h2 class="text-[18px] font-bold leading-[23px] text-[#172640]">Jawaban Kamu</h2>
                        <img src="{{ asset('assets/image/lowongan/icon-circle-check.svg') }}" alt=""
                            class="size-[19px] shrink-0" width="19" height="19">
                    </div>

                    <div class="h-px w-full bg-[#e9eef5]"></div>

                    <div class="flex flex-col gap-[13px]">
                        <p class="text-[16px] font-medium leading-[22px] text-[#3d444e]">Pilih yang sudah pernah kamu gunakan
                        </p>
                        <div class="flex flex-wrap items-center gap-x-[34px] gap-y-[12px]">
                            @foreach (['Javascript' => true, 'Laravel' => false, 'React' => false] as $alat => $terpilih)
                                <div class="flex items-center gap-[9px]">
                                    <span
                                        class="flex size-[27px] shrink-0 items-center justify-center rounded-[3.2px] border {{ $terpilih ? 'border-[#306bff] bg-[#306bff]' : 'border-[#ccd0e5]' }}">
                                        @if ($terpilih)
                                            <img src="{{ asset('assets/image/lowongan/icon-check.svg') }}" alt=""
                                                class="size-[18px]" width="18" height="18">
                                        @endif
                                    </span>
                                    <span class="text-[16px] leading-[22px] text-[#667182]">{{ $alat }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-col gap-[3px]">
                        <p class="text-[16px] font-medium leading-[22px] text-[#3d444e]">Bagaimana kemampuan kamu membuat
                            halaman web?</p>
                        <p class="text-[16px] leading-[19px] tracking-[0.16px] text-[#667182]">Saya pernah membuat aplikasi
                            web dengan fitur seperti formulir, pencarian, dan data dari database, memakai HTML, CSS,
                            JavaScript, dan Git. Saya terbiasa memperbaiki bug dari masukan guru.</p>
                    </div>

                    <div class="flex flex-col gap-[3px]">
                        <p class="text-[16px] font-medium leading-[22px] text-[#3d444e]">Ceritakan satu proyek web yang
                            pernah kamu buat</p>
                        <p class="text-[16px] leading-[19px] tracking-[0.16px] text-[#667182]">Di kelas XI, kelompok saya
                            membuat website peminjaman buku perpustakaan sekolah. Bagian saya membuat halaman daftar buku
                            dan formulir peminjaman. Dari proyek ini saya belajar bekerja dalam tim dan memperbaiki bug dari
                            masukan guru.</p>
                    </div>
                </section>

                <div class="flex items-center justify-between gap-3">
                    <button type="button" data-back="2"
                        class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-[#e9effd] px-4 py-3 text-[14px] font-medium leading-4 text-[#2563eb] transition-colors hover:bg-[#dee8fc]">
                        <img src="{{ asset('assets/image/lowongan/icon-arrow-left-blue.svg') }}" alt="" class="size-4"
                            width="16" height="16">
                        Kembali
                    </button>
                    <button type="button"
                        class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-[#2563eb] px-4 py-3 text-[14px] font-medium leading-4 text-white transition-colors hover:bg-[#1e4fbc]">
                        Kirim Lamaran
                        <img src="{{ asset('assets/image/lowongan/icon-arrow-right-blue.svg') }}" alt=""
                            class="size-4" width="16" height="16">
                    </button>
                </div>
            </div>

            <div class="flex flex-col gap-6 lg:flex-[383.333_1_0px] lg:min-w-0">
                @include('dashboard.siswa.partials.pengajuan-melamar')
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/lowongan-pengajuan.js') }}"></script>
@endpush
