@extends('landing.layouts.app')

@section('content')
    @php
        $akunAwal = old('akun') === 'perusahaan' ? 'perusahaan' : 'siswa';
    @endphp

    <div class="relative flex min-h-screen w-full items-center justify-center bg-white p-4 font-inter sm:p-6 lg:p-8">
        <div class="mx-auto grid w-full max-w-[1512px] grid-cols-1 items-start gap-8 lg:grid-cols-2">

            {{-- kolom ilustrasi --}}
            <div
                class="pointer-events-none hidden h-[918px] max-h-[calc(100vh-4rem)] select-none overflow-hidden rounded-[24px] lg:block">
                <img src="{{ asset('assets/image/component/regis_ilus.svg') }}" alt="Ilustrasi Registrasi Akun"
                    class="h-full w-full rounded-[24px] object-cover" loading="eager" fetchpriority="high">
            </div>

            {{-- kolom form register --}}
            <div class="mx-auto flex w-full max-w-[388px] flex-col pt-2 lg:pt-[30px]">
                <a href="{{ url('/') }}" class="mb-9 inline-block self-start">
                    <img src="{{ asset('assets/image/logo/logo.svg') }}" alt="Portal PKL"
                        class="h-9 select-none sm:h-10">
                </a>

                <div class="mb-6">
                    <h1 class="mb-4 font-urbanist text-[36px] leading-none font-semibold text-[#0c1421]">
                        Buat Akun Baru
                    </h1>
                    <p class="w-full text-[20px] leading-[1.6] text-[#313957] sm:w-[444px] sm:max-w-none">
                        Pilih jenis akun yang ingin Anda daftarkan untuk mulai menggunakan Portal PKL.
                    </p>
                </div>

                {{-- pilih jenis akun --}}
                <div id="akun-switch" data-akun="{{ $akunAwal }}" class="mb-6 grid grid-cols-2 gap-4">
                    <button type="button" data-akun-opsi="siswa" aria-pressed="{{ $akunAwal === 'siswa' ? 'true' : 'false' }}"
                        class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-[12px] border px-2 py-[11px] text-center transition-all {{ $akunAwal === 'siswa' ? 'border-[#2563eb] shadow-[0px_3px_12px_0px_#2563eb29]' : 'border-[#dadfe6] shadow-[0px_3px_12px_0px_#0f26520d]' }}">
                        <svg class="size-7 {{ $akunAwal === 'siswa' ? 'text-[#2563eb]' : 'text-[#667182]' }}"
                            viewBox="0 0 28 28" fill="none" aria-hidden="true">
                            <path
                                d="M14.006 14.0115C16.795 14.0115 19.0685 11.5275 19.0685 8.504C19.0685 5.504 16.8185 3.1485 14.006 3.1485C11.2285 3.1485 8.9435 5.551 8.9435 8.5275C8.955 11.539 11.2285 14.0115 14.006 14.0115ZM14.006 12.242C12.295 12.242 10.83 10.602 10.83 8.527C10.83 6.4885 12.2715 4.918 14.006 4.918C15.7635 4.918 17.1815 6.465 17.1815 8.504C17.1815 10.578 15.74 12.242 14.006 12.242ZM6.6465 24.852H21.3655C23.3105 24.852 24.2365 24.2655 24.2365 22.977C24.2365 19.906 20.369 15.465 14.006 15.465C7.6425 15.465 3.7635 19.9065 3.7635 22.9765C3.7635 24.2655 4.6895 24.852 6.6465 24.852ZM6.084 23.0815C5.779 23.0815 5.6505 22.9995 5.6505 22.7535C5.6505 20.8315 8.627 17.2335 14.0055 17.2335C19.385 17.2335 22.3495 20.8315 22.3495 22.7535C22.3495 22.9995 22.2325 23.0815 21.928 23.0815H6.084Z"
                                fill="currentColor" />
                        </svg>
                        <span class="text-[16px] leading-none font-medium tracking-[0.16px] text-[#0c1421]">Siswa</span>
                        <span class="text-[12px] leading-[15px] text-[#667182]">Daftar sebagai siswa yang akan melaksanakan
                            PKL.</span>
                    </button>

                    <button type="button" data-akun-opsi="perusahaan"
                        aria-pressed="{{ $akunAwal === 'perusahaan' ? 'true' : 'false' }}"
                        class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-[12px] border px-2 py-[11px] text-center transition-all {{ $akunAwal === 'perusahaan' ? 'border-[#2563eb] shadow-[0px_3px_12px_0px_#2563eb29]' : 'border-[#dadfe6] shadow-[0px_3px_12px_0px_#0f26520d]' }}">
                        <svg class="size-7 {{ $akunAwal === 'perusahaan' ? 'text-[#2563eb]' : 'text-[#667182]' }}"
                            viewBox="0 0 28 28" fill="none" aria-hidden="true">
                            <path
                                d="M20.4167 12.8333V3.5H7.58333V9.33333H3.5V24.5H24.5V12.8333H20.4167ZM7.58333 22.75H5.25V11.0833H7.58333V22.75ZM18.6667 22.75H9.33333V5.25H18.6667V22.75ZM22.75 22.75H20.4167V14.5833H22.75V22.75ZM12.8333 7H11.0833V9.91667H12.8333V7ZM15.1667 7H16.9167V9.91667H15.1667V7ZM12.8333 11.6667H11.0833V14.5833H12.8333V11.6667ZM15.1667 11.6667H16.9167V14.5833H15.1667V11.6667ZM12.8333 16.3333H11.0833V19.25H12.8333V16.3333ZM15.1667 16.3333H16.9167V19.25H15.1667V16.3333Z"
                                fill-rule="evenodd" clip-rule="evenodd" fill="currentColor" />
                        </svg>
                        <span class="text-[16px] leading-none font-medium tracking-[0.16px] text-[#0c1421]">Perusahaan</span>
                        <span class="text-[12px] leading-[15px] text-[#667182]">Daftar sebagai perusahaan penyedia tempat
                            PKL.</span>
                    </button>
                </div>

                <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-4" novalidate>
                    @csrf
                    <input id="register-akun" type="hidden" name="akun" value="{{ $akunAwal }}">

                    <div>
                        <label id="akun-label-nama" for="name"
                            class="mb-2 block text-[16px] leading-none text-[#0c1421]">Nama</label>
                        <div class="relative">
                            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
                                autocomplete="name" placeholder="Nama" aria-describedby="name-error"
                                class="h-12 w-full rounded-[8px] border px-4 text-[16px] text-[#0c1421] transition-all placeholder:text-[#8897ad] focus:border-[#2563eb] focus:outline-none {{ $errors->has('name') ? 'border-red-400 bg-red-50/40 ring-1 ring-red-200' : 'border-[#7a889c] bg-[#f7fbff]' }}">
                        </div>
                        @error('name')
                            <p id="name-error" class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-500">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label id="akun-label-email" for="email"
                            class="mb-2 block text-[16px] leading-none text-[#0c1421]">Email</label>
                        <div class="relative">
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required
                                autocomplete="username" placeholder="Example@email.com" aria-describedby="email-error"
                                class="h-12 w-full rounded-[8px] border px-4 text-[16px] text-[#0c1421] transition-all placeholder:text-[#8897ad] focus:border-[#2563eb] focus:outline-none {{ $errors->has('email') ? 'border-red-400 bg-red-50/40 ring-1 ring-red-200' : 'border-[#7a889c] bg-[#f7fbff]' }}">
                        </div>
                        @error('email')
                            <p id="email-error" class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-500">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="mb-2 block text-[16px] leading-none text-[#0c1421]">Password</label>
                        <div class="relative">
                            <input id="password" type="password" name="password" required autocomplete="new-password"
                                placeholder="Password" aria-describedby="password-error"
                                class="h-12 w-full rounded-[8px] border pl-4 pr-12 text-[16px] text-[#0c1421] transition-all placeholder:text-[#8897ad] focus:border-[#2563eb] focus:outline-none {{ $errors->has('password') ? 'border-red-400 bg-red-50/40 ring-1 ring-red-200' : 'border-[#7a889c] bg-[#f7fbff]' }}">
                            <button type="button" onclick="togglePassword('password', this)"
                                aria-label="Tampilkan atau sembunyikan password"
                                class="password-toggle-btn text-slate-400 hover:text-slate-600 focus:outline-none transition-colors cursor-pointer absolute inset-y-0 right-0 pr-3.5 flex items-center {{ $errors->has('password') ? 'hidden' : '' }}">
                                <svg class="icon-eye w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <svg class="icon-eye-off hidden w-4 h-4" fill="none" viewBox="0 0 24 24"
                                    stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p id="password-error" class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-500">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation"
                            class="mb-2 block text-[16px] leading-none text-[#0c1421]">Konfirmasi Password</label>
                        <div class="relative">
                            <input id="password_confirmation" type="password" name="password_confirmation" required
                                autocomplete="new-password" placeholder="Password"
                                aria-describedby="password_confirmation-error"
                                class="h-12 w-full rounded-[8px] border pl-4 pr-12 text-[16px] text-[#0c1421] transition-all placeholder:text-[#8897ad] focus:border-[#2563eb] focus:outline-none {{ $errors->has('password_confirmation') ? 'border-red-400 bg-red-50/40 ring-1 ring-red-200' : 'border-[#7a889c] bg-[#f7fbff]' }}">
                            <button type="button" onclick="togglePassword('password_confirmation', this)"
                                aria-label="Tampilkan atau sembunyikan konfirmasi password"
                                class="password-toggle-btn text-slate-400 hover:text-slate-600 focus:outline-none transition-colors cursor-pointer absolute inset-y-0 right-0 pr-3.5 flex items-center {{ $errors->has('password_confirmation') ? 'hidden' : '' }}">
                                <svg class="icon-eye w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <svg class="icon-eye-off hidden w-4 h-4" fill="none" viewBox="0 0 24 24"
                                    stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                            </button>
                        </div>
                        @error('password_confirmation')
                            <p id="password_confirmation-error"
                                class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-500">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <x-recaptcha />

                    @if ($errors->has('throttle'))
                        <p class="auth-rate-limit-warning my-2 flex items-center gap-1.5 text-xs font-medium text-red-500">
                            <svg class="size-3.5 shrink-0 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                    clip-rule="evenodd" />
                            </svg>
                            <span>{{ $errors->first('throttle') }}</span>
                        </p>
                    @endif

                    <div class="pt-2">
                        <button type="submit"
                            class="w-full cursor-pointer rounded-[12px] bg-[#2563eb] py-4 text-center text-[20px] leading-none font-medium text-white transition-colors hover:bg-[#1e4fbc] active:bg-[#3809b5]">
                            Daftar
                        </button>
                    </div>
                </form>

                <p class="mt-10 text-center text-[18px] leading-[1.6] text-[#313957]">
                    Sudah punya akun?
                    <a href="{{ route('login') }}" class="font-medium text-[#1e4ae9] hover:underline">Masuk</a>
                </p>
            </div>
        </div>
    </div>
@endsection
