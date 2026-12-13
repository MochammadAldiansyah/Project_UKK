{{--
    Kerangka kartu Profil Perusahaan: judul, lingkaran centang, badge status,
    dan tombol pensil.

    Dipakai keempat kartu (Verifikasi, Identitas, Kontak Dan Alamat, Penanggung
    Jawab PKL) supaya judul, jarak, warna status, dan badge tidak ditulis
    berulang di tiap kartu.

    Props:
    - $judul    : judul kartu
    - $selesai  : true menampilkan centang biru, false menampilkan lingkaran abu-abu
    - $bisaEdit : true menampilkan tombol pensil di kanan atas
    - $bagian   : kunci kartu (identitas / kontak / pj) untuk tautan pensil
    - $status   : App\Enums\VerificationStatus, bila kartu menampilkan badge
--}}
@props([
    'judul',
    'selesai' => false,
    'bisaEdit' => false,
    'bagian' => '',
    'status' => null,
])

<section
    {{ $attributes->class(['flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-2">
            <h2 class="text-[16px] font-bold leading-[22px] text-[#172640]">{{ $judul }}</h2>

            @if ($selesai)
                <img src="{{ asset('assets/image/lowongan/icon-circle-check.svg') }}" alt="Bagian sudah lengkap"
                    class="size-[19px] shrink-0" width="19" height="19">
            @else
                <img src="{{ asset('assets/image/lowongan/icon-circle-outline.svg') }}" alt="Bagian belum lengkap"
                    class="size-[17px] shrink-0" width="17" height="17">
            @endif
        </div>

        <div class="flex shrink-0 items-center gap-2">
            @if ($status)
                <span
                    class="inline-flex h-[25px] items-center rounded-[8px] px-[10px] text-[12px] font-medium leading-4 {{ $status->badgeClass() }}">{{ $status->label() }}</span>
            @endif

            @if ($bisaEdit)
                {{-- Tautan, bukan tombol: form kartu dirender di server agar
                     CSRF, unggahan, dan nilai lama tetap ditangani Laravel. --}}
                <a href="{{ route('perusahaan.profil', ['bagian' => $bagian]) }}" aria-label="Ubah {{ $judul }}"
                    class="flex size-[36px] items-center justify-center rounded-[8px] bg-[#fdb022] transition-colors hover:bg-[#f0a213]">
                    <img src="{{ asset('assets/image/perusahaan/icon-edit.svg') }}" alt="" class="size-[20px]"
                        width="20" height="20">
                </a>
            @endif
        </div>
    </div>

    <div class="h-px w-full bg-[#e9eef5]"></div>

    {{ $slot }}
</section>