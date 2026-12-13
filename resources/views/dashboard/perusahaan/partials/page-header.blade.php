{{--
    Alias lama header halaman perusahaan.

    Isi header kini satu implementasi di `dashboard.partials.page-header`; berkas
    ini hanya meneruskan variabel agar include yang sudah ada tetap berjalan.
--}}
@include('dashboard.partials.page-header', [
    'judul' => $judul,
    'breadcrumb' => $breadcrumb ?? [],
])