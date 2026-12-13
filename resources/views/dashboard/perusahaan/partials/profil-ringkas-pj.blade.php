{{--
    Tampilan ringkas kartu "Penanggung Jawab PKL".

    Props:
    - $perusahaan : data perusahaan dari CompanyProfileService::formatProfile()
--}}
<dl class="grid grid-cols-1 gap-x-6 gap-y-[14px] sm:grid-cols-2">
    <x-profil-nilai label="Nama" :nilai="$perusahaan['pj_nama']" />
    <x-profil-nilai label="Jabatan" :nilai="$perusahaan['pj_jabatan']" />
    <x-profil-nilai label="Nomor HP" :nilai="$perusahaan['pj_hp']" />
    <x-profil-nilai label="Email" :nilai="$perusahaan['pj_email']" />
</dl>