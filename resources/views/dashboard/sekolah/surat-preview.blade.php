@extends('dashboard.layouts.app')

@section('page_title', 'Preview Surat Pengantar')

@section('content')
    <div class="flex flex-col gap-8 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Preview Surat Pengantar',
            'breadcrumb' => ['Surat Pengantar', 'Preview Surat Pengantar'],
        ])

        <a href="{{ route('sekolah.surat-pengantar') }}"
            class="inline-flex w-fit items-center gap-2 text-sm font-normal text-[#3d444e]">
            <img src="{{ asset('assets/image/lowongan/icon-arrow-left.svg') }}" alt="" class="size-[18px] shrink-0">
            Kembali ke Surat Pengantar
        </a>

        {{-- ponytail: nama siswa masih dummy dan suratnya masih gambar
             `preview-surat.png` (slicing). Sambungkan ke siswa yang dipilih
             dan generator surat begitu backend-nya ada. --}}
        <section class="rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_#0f26520d]">
            <div class="flex items-start justify-between gap-4">
                <div class="flex flex-col">
                    <h2 class="text-[18px] leading-[23px] font-bold text-[#172640]">Surat Pengantar</h2>
                    <p class="text-[12px] leading-[19px] text-[#566984]">Nathan Grisella</p>
                </div>

                <a href="{{ route('sekolah.surat-pengantar') }}"
                    class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-[#ffae00] transition-colors hover:bg-[#e69d00]"
                    aria-label="Ubah pengaturan surat">
                    <img src="{{ asset('assets/image/perusahaan/icon-edit.svg') }}" alt="" class="size-6"
                        width="24" height="24">
                </a>
            </div>

            <div class="mt-4 h-px w-full bg-[#e9eef5]"></div>

            {{-- Gambarnya sudah memuat bingkai halaman surat sendiri. --}}
            <img src="{{ asset('assets/image/sekolah/preview-surat.png') }}" alt="Pratinjau surat pengantar"
                class="mt-4 w-full max-w-[950px]" width="950" height="1273">
        </section>
    </div>
@endsection