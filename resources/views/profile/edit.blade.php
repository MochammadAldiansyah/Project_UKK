@extends('dashboard.layouts.app')

@section('page_title', 'Profil Saya')

{{--
    Halaman profil akun untuk role non-siswa (Breeze).
    Siswa memakai halaman Profil Siswa tersendiri: `dashboard.siswa.profil`.

    Sebelumnya berkas ini memakai komponen `<x-app-layout>` yang merender
    `layouts.app` — berkas itu tidak ada sehingga halaman selalu 500. Sekarang
    memakai layout dashboard yang sama dengan halaman lain agar tampil konsisten.
--}}
@section('content')
    <div class="flex flex-col gap-6 font-inter">
        <div class="rounded-2xl border border-[#dadfe6] bg-white p-6 shadow-sm">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="rounded-2xl border border-[#dadfe6] bg-white p-6 shadow-sm">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="rounded-2xl border border-[#dadfe6] bg-white p-6 shadow-sm">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
@endsection