{{--
    Header kartu halaman dashboard (judul + breadcrumb + ilustrasi).

    Satu implementasi untuk seluruh role: sebelumnya markup yang sama disimpan
    di partial milik perusahaan sehingga halaman siswa harus menyalinnya.

    Props:
    - $judul      : judul halaman
    - $breadcrumb : label breadcrumb setelah "Dashboard"
--}}
@php
    $breadcrumb = $breadcrumb ?? [];
@endphp

<section
    class="relative overflow-clip rounded-2xl border border-[#dadfe6] bg-[#e9effd] px-6 py-8 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] sm:px-8">
    <div class="relative z-10 flex flex-col gap-2">
        <h1 class="pt-2 text-2xl leading-tight font-semibold tracking-[-0.9px] text-[#3d444e] sm:text-4xl">
            {{ $judul }}</h1>
        <div class="flex flex-wrap items-center gap-2 text-sm text-[#434655]">
            <span>Dashboard</span>
            @foreach ($breadcrumb as $label)
                <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                <span>{{ $label }}</span>
            @endforeach
        </div>
    </div>

    {{-- Aura samar di sudut kanan atas kartu. --}}
    <div
        class="pointer-events-none absolute -top-24 -right-10 size-[323px] rounded-full bg-[linear-gradient(10.6deg,rgba(0,74,198,0.014)_10.66%,rgba(0,74,198,0.082)_74.09%)] blur-[64px]">
    </div>

    @include('dashboard.partials.hero-illustration')
</section>