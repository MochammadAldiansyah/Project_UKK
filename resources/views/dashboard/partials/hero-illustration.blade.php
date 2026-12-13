{{--
    Ilustrasi hero pada kartu header dashboard (perusahaan & siswa).

    Geometri diambil apa adanya dari frame Figma: kotak 446.33x342 yang diposisikan
    68.33px melewati tepi kanan kartu dan 98px di atas tepinya, sehingga
    overflow-clip kartu memotong bagian atas dan bawahnya. Persentase inset di
    bawah relatif terhadap kotak tersebut dan mengikuti nilai desain.

    Dipakai bersama agar perusahaan dan siswa memakai ilustrasi yang sama persis
    tanpa menduplikasi markup.
--}}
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
