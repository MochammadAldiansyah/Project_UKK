{{--
    Shared page header for every perusahaan page. Only the title and the
    breadcrumb trail change; the card, aura, and illustration are fixed.

    Props:
    - $judul      : page title
    - $breadcrumb : trailing breadcrumb labels, "Dashboard" is added automatically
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

    {{-- Faint aura in the top-right corner of the card. --}}
    <div
        class="pointer-events-none absolute -top-24 -right-10 size-[323px] rounded-full bg-[linear-gradient(10.6deg,rgba(0,74,198,0.014)_10.66%,rgba(0,74,198,0.082)_74.09%)] blur-[64px]">
    </div>

    {{-- Hero illustration. Geometry is taken verbatim from the Figma frame
         ("Frame 1686556710", node 1426:4404): a 446.33x342 box sitting 68.33px
         past the card's right edge and 98px above its top, so overflow-clip
         trims it top and bottom. The inset percentages below are relative to
         that box and match the design's own values. Hidden below lg: at narrow
         widths it would cover the title. --}}
    <div class="pointer-events-none absolute -top-[98px] -right-[68.33px] hidden h-[342px] w-[446.33px] lg:block"
        aria-hidden="true">
        <div class="absolute inset-[35.38%_1.34%_6.93%_40.4%]">
            <img src="{{ asset('assets/image/perusahaan/ring-kanan.svg') }}" alt="" class="size-full">
        </div>
        <div class="absolute inset-[19.01%_77.86%_59.07%_0]">
            <img src="{{ asset('assets/image/perusahaan/ring-kiri.svg') }}" alt="" class="size-full">
        </div>
        <div class="absolute inset-[45.03%_18.12%_52.48%_79.98%]">
            <img src="{{ asset('assets/image/perusahaan/dot1.svg') }}" alt="" class="size-full">
        </div>
        <div class="absolute inset-[31.87%_19.34%_66.96%_79.76%]">
            <img src="{{ asset('assets/image/perusahaan/dot2.svg') }}" alt="" class="size-full">
        </div>
        <img src="{{ asset('assets/image/perusahaan/dokumen.svg') }}" alt=""
            class="absolute top-[116px] left-[97px] h-[117px] w-[200px]">
        <img src="{{ asset('assets/image/perusahaan/briefcase.png') }}" alt=""
            class="absolute top-[93px] left-[102.33px] h-[149px] w-[238px] object-contain">
    </div>
</section>
