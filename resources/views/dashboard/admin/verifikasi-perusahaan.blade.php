@extends('dashboard.layouts.app')

@section('page_title', 'Verifikasi Perusahaan')

{{--
    Halaman admin: antrean pengecekan verifikasi perusahaan.

    Tab memisahkan antrean per status. Setiap baris menampilkan data yang
    dikirim perusahaan (termasuk tautan dokumen NIB) dan dua tombol keputusan;
    penolakan meminta alasan yang akan ditampilkan kembali ke perusahaan.

    Props dari AdminVerifikasiPerusahaanController:
    - $daftar : paginator berisi data perusahaan (CompanyProfileService::formatProfile)
    - $status : status yang sedang ditampilkan
    - $tab    : daftar tab (nilai & label) dari enum VerificationStatus
    - $jumlah : jumlah antrean yang masih menunggu
--}}
@section('content')
    <div class="flex flex-col gap-6 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Verifikasi Perusahaan',
            'breadcrumb' => ['Verifikasi Perusahaan'],
        ])

        @if (session('status'))
            <p role="status" class="rounded-[10px] border border-[#bbf7d0] bg-[#f0fdf4] px-4 py-3 text-sm text-[#15803d]">
                {{ session('status') }}
            </p>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-[10px] border border-[#fecaca] bg-[#fef2f2] px-4 py-3 text-sm text-[#b91c1c]">
                <ul class="flex list-inside list-disc flex-col gap-1">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Ringkasan antrean --}}
        <section
            class="flex flex-col gap-[6px] rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
            <p class="text-[14px] font-medium leading-[18px] text-[#3d444e]">Menunggu Pengecekan</p>
            <p class="text-[28px] font-semibold leading-none text-[#172640]">{{ $jumlah['menunggu'] }}</p>
            <p class="text-[12px] leading-4 text-[#8897ad]">Perusahaan yang sudah mengirim dokumen NIB dan menunggu
                keputusan.</p>
        </section>

        {{-- Tab status --}}
        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Status verifikasi">
            @foreach ($tab as $item)
                <a href="{{ route('admin.verifikasi-perusahaan', ['status' => $item['nilai']]) }}" role="tab"
                    aria-selected="{{ $status === $item['nilai'] ? 'true' : 'false' }}"
                    class="tab-pill inline-flex items-center rounded-lg px-4 py-2 text-[13px] font-medium leading-4 transition-colors">{{ $item['label'] }}</a>
            @endforeach
        </div>

        {{-- Daftar perusahaan --}}
        <section class="flex flex-col gap-4">
            @forelse ($daftar as $company)
                <article
                    class="flex flex-col gap-[14px] rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-[14px]">
                            @if ($company['logo'])
                                <img src="{{ $company['logo'] }}" alt="Logo {{ $company['nama'] }}"
                                    class="size-[48px] shrink-0 rounded-[10px] object-cover" width="48" height="48">
                            @else
                                <span aria-hidden="true"
                                    class="flex size-[48px] shrink-0 items-center justify-center rounded-[10px] bg-[#eaf1ff] text-[16px] font-semibold text-[#2563eb]">{{ $company['inisial'] }}</span>
                            @endif

                            <div class="flex min-w-0 flex-col gap-[2px]">
                                <h2 class="truncate text-[16px] font-bold leading-[22px] text-[#172640]">
                                    {{ $company['nama'] }}</h2>
                                <p class="text-[13px] leading-[18px] text-[#667182]">
                                    {{ $company['industri'] ?: 'Bidang industri belum diisi' }}</p>
                            </div>
                        </div>

                        <span
                            class="inline-flex h-[25px] shrink-0 items-center rounded-[8px] px-[10px] text-[12px] font-medium leading-4 {{ $company['status']->badgeClass() }}">{{ $company['status']->label() }}</span>
                    </div>

                    @if ($company['catatan_verifikasi'])
                        <p class="rounded-[8px] border border-[#e0e7f0] bg-[#fbfcfd] px-[12px] py-[8px] text-[13px] leading-[18px] text-[#667182]">
                            Alasan sebelumnya: {{ $company['catatan_verifikasi'] }}</p>
                    @endif

                    <dl class="grid grid-cols-1 gap-x-6 gap-y-[10px] sm:grid-cols-3">
                        <div class="flex flex-col gap-[2px]">
                            <dt class="text-[12px] font-medium leading-4 text-[#566984]">Nomor NIB</dt>
                            <dd class="text-[13px] font-semibold leading-[18px] text-[#172640]">
                                {{ $company['nib'] ?: '-' }}</dd>
                        </div>
                        <div class="flex flex-col gap-[2px]">
                            <dt class="text-[12px] font-medium leading-4 text-[#566984]">Bentuk Usaha</dt>
                            <dd class="text-[13px] font-semibold leading-[18px] text-[#172640]">
                                {{ $company['bentuk_usaha'] ?: '-' }}</dd>
                        </div>
                        <div class="flex flex-col gap-[2px]">
                            <dt class="text-[12px] font-medium leading-4 text-[#566984]">Dokumen NIB</dt>
                            <dd class="text-[13px] font-semibold leading-[18px]">
                                @if ($company['dokumen_nib_url'])
                                    <a href="{{ $company['dokumen_nib_url'] }}" target="_blank" rel="noopener"
                                        class="text-[#2563eb] underline">Lihat dokumen</a>
                                @else
                                    <span class="text-[#8897ad]">Belum diunggah</span>
                                @endif
                            </dd>
                        </div>
                        <div class="flex flex-col gap-[2px]">
                            <dt class="text-[12px] font-medium leading-4 text-[#566984]">Penanggung Jawab</dt>
                            <dd class="text-[13px] leading-[18px] text-[#172640]">
                                {{ $company['pj_nama'] ?: '-' }}
                                @if ($company['pj_jabatan'])
                                    <span class="text-[#667182]">• {{ $company['pj_jabatan'] }}</span>
                                @endif
                            </dd>
                        </div>
                        <div class="flex flex-col gap-[2px]">
                            <dt class="text-[12px] font-medium leading-4 text-[#566984]">Kontak</dt>
                            <dd class="text-[13px] leading-[18px] text-[#172640]">
                                {{ $company['email'] ?: '-' }}
                                @if ($company['telepon'])
                                    <span class="text-[#667182]">• {{ $company['telepon'] }}</span>
                                @endif
                            </dd>
                        </div>
                        <div class="flex flex-col gap-[2px]">
                            <dt class="text-[12px] font-medium leading-4 text-[#566984]">Alamat</dt>
                            <dd class="text-[13px] leading-[18px] text-[#172640]">
                                {{ $company['alamat_lengkap'] ?: '-' }}</dd>
                        </div>
                    </dl>

                    @if ($company['status'] === \App\Enums\VerificationStatus::Menunggu)
                        <div class="flex flex-wrap items-center justify-end gap-3">
                            <button type="button"
                                data-tolak data-url="{{ route('admin.verifikasi-perusahaan.putus', $company['id']) }}"
                                data-nama="{{ $company['nama'] }}"
                                class="inline-flex h-[36px] cursor-pointer items-center justify-center rounded-[6px] bg-[#fef2f2] px-[18px] text-[13px] font-medium leading-4 text-[#b91c1c] transition-colors hover:bg-[#fee2e2]">Tolak</button>

                            <form method="POST" action="{{ route('admin.verifikasi-perusahaan.putus', $company['id']) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="terverifikasi">
                                <button type="submit"
                                    class="inline-flex h-[36px] cursor-pointer items-center justify-center rounded-[6px] bg-[#2563eb] px-[18px] text-[13px] font-medium leading-4 text-white transition-colors hover:bg-[#1e4fbc]">Verifikasi</button>
                            </form>
                        </div>
                    @endif
                </article>
            @empty
                <p
                    class="rounded-[15px] border border-dashed border-[#c3c6d7] bg-white px-4 py-10 text-center text-[13px] leading-[18px] text-[#8897ad]">
                    Tidak ada perusahaan pada status ini.</p>
            @endforelse
        </section>

        @if ($daftar->hasPages())
            <div>{{ $daftar->links() }}</div>
        @endif
    </div>

    {{-- Modal alasan penolakan; diisi oleh public/assets/js/admin/verifikasi.js. --}}
    <div id="tolak-modal" role="dialog" aria-modal="true" aria-labelledby="tolak-modal-judul"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
        <form method="POST" data-tolak-panel tabindex="-1"
            class="flex w-full max-w-[560px] flex-col gap-[14px] rounded-[15px] border border-[#e0e7f0] bg-white p-6 shadow-xl focus:outline-none">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="ditolak">

            <div class="flex flex-col gap-[2px]">
                <h2 id="tolak-modal-judul" class="text-[18px] font-bold leading-[23px] text-[#172640]">Tolak Pengajuan
                    Verifikasi</h2>
                <p class="text-[13px] leading-[18px] text-[#667182]">Alasan ini ditampilkan kepada <span
                        data-tolak-nama class="font-medium text-[#172640]"></span>.</p>
            </div>

            <div class="flex flex-col gap-[6px]">
                <label for="alasan-penolakan"
                    class="text-[13px] font-medium leading-[17px] text-[#3d444e]">Alasan Penolakan</label>
                <textarea id="alasan-penolakan" name="catatan_verifikasi" rows="3" maxlength="500"
                    placeholder="Contoh: Nomor NIB tidak cocok dengan nama usaha di OSS."
                    class="w-full resize-none rounded-[6px] border border-[#8897ad] bg-white px-3 py-2 text-[14px] leading-5 text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:outline-none"></textarea>
            </div>

            <div class="flex items-center justify-end gap-[10px]">
                <button type="button" data-tolak-batal
                    class="inline-flex h-[36px] cursor-pointer items-center justify-center rounded-[6px] bg-[#e9effd] px-[18px] text-[13px] font-medium leading-4 text-[#2563eb] transition-colors hover:bg-[#dee8fc]">Batal</button>
                <button type="submit"
                    class="inline-flex h-[36px] cursor-pointer items-center justify-center rounded-[6px] bg-[#b91c1c] px-[18px] text-[13px] font-medium leading-4 text-white transition-colors hover:bg-[#991b1b]">Tolak
                    Pengajuan</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/admin/verifikasi.js') }}"></script>
@endpush