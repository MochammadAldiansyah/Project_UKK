{{--
    Isi form kartu "Penanggung Jawab PKL" pada Profil Perusahaan.

    Penanggung jawab adalah orang (HRD/pembimbing) yang dihubungi sekolah,
    jadi email & nomornya terpisah dari email perusahaan.

    Props:
    - $perusahaan : array data perusahaan dari CompanyProfileService::formatProfile()
--}}
@php
    $gayaLabel = 'text-[13px] font-medium leading-[17px] text-[#3d444e]';
    $gayaInput = 'h-[36px] w-full rounded-[6px] border border-[#94a3b8] bg-white px-3 text-[14px] leading-5 text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:outline-none';
@endphp

<div class="grid grid-cols-1 gap-x-5 gap-y-[14px] sm:grid-cols-2">
    <div class="flex flex-col gap-[6px]">
        <label for="pj_nama" class="{{ $gayaLabel }}">Nama</label>
        <input type="text" id="pj_nama" name="pj_nama" maxlength="150" value="{{ old('pj_nama', $perusahaan['pj_nama']) }}"
            placeholder="Tulis Nama" class="{{ $gayaInput }}">
    </div>

    <div class="flex flex-col gap-[6px]">
        <label for="pj_jabatan" class="{{ $gayaLabel }}">Jabatan</label>
        <input type="text" id="pj_jabatan" name="pj_jabatan" maxlength="100"
            value="{{ old('pj_jabatan', $perusahaan['pj_jabatan']) }}" placeholder="HRD, dll"
            class="{{ $gayaInput }}">
    </div>

    <div class="flex flex-col gap-[6px]">
        <label for="pj_hp" class="{{ $gayaLabel }}">Nomor HP</label>
        <input type="tel" id="pj_hp" name="pj_hp" inputmode="numeric" maxlength="20"
            value="{{ old('pj_hp', $perusahaan['pj_hp']) }}" placeholder="Tulis nomor hp" data-hanya-angka
            class="{{ $gayaInput }}">
    </div>

    <div class="flex flex-col gap-[6px]">
        <label for="pj_email" class="{{ $gayaLabel }}">Email</label>
        <input type="email" id="pj_email" name="pj_email" maxlength="150"
            value="{{ old('pj_email', $perusahaan['pj_email']) }}" placeholder="Tulis Email"
            class="{{ $gayaInput }}">
    </div>
</div>